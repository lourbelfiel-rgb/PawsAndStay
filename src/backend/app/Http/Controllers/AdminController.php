<?php

namespace App\Http\Controllers;

use App\Models\Admin;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AdminController
{
    public function index(BookingController $bookings): Response
    {
        return Inertia::render('Admin', [
            'services' => DB::table('services')->orderByDesc('active')->orderBy('id')->get()->map(fn ($row) => [...(array) $row, 'active' => (bool) $row->active, 'booked' => DB::table('booking_services')->where('service_id', $row->id)->count()]),
            'canUpload' => is_writable(public_path('images')),
            'images' => collect(glob(public_path('images').'/*.{webp,png,jpg,jpeg}', GLOB_BRACE))->map(fn ($file) => '/images/'.basename($file))->sort()->values(),
            'bookings' => $bookings->withDetails(DB::table('bookings')->join('users', 'users.id', '=', 'bookings.user_id')->select('bookings.*', 'users.first_name', 'users.last_name', 'users.email', 'users.phone')->orderByDesc('date')->orderByDesc('time')->get()),
            'payments' => DB::table('payments')->join('bookings', 'bookings.id', '=', 'payments.booking_id')->join('users', 'users.id', '=', 'payments.user_id')->select('payments.id', 'payments.booking_id', 'payments.payment_method', 'payments.payment_status', 'payments.amount', 'payments.extra_amount', 'payments.extra_paid_at', 'payments.payment_date', 'payments.gcash_reference', 'payments.card_brand', 'payments.card_last4', 'payments.created_at', 'bookings.status as visit_status', 'bookings.date', 'bookings.payment_receipt', 'users.first_name', 'users.last_name', 'users.email')->orderByDesc('payments.id')->get()->map(fn ($row) => [...(array) $row, 'payment_receipt' => $row->payment_receipt !== null]),
            'today' => today()->toDateString(),
            'chats' => AdminChatController::threads(),
            'users' => DB::table('users')->select('id', 'first_name', 'last_name', 'email', 'phone', 'address', 'created_at')->orderByDesc('id')->get(),
            'admins' => Admin::all(['id', 'email']),
            'logins' => DB::table('logins')->join('users', 'users.id', '=', 'logins.user_id')->select('users.email', 'logins.at')->orderByDesc('logins.id')->limit(15)->get(),
            'acceptedToday' => DB::table('bookings')->whereBetween('confirmed_at', [today()->utc(), today()->addDay()->utc()])->count(),
        ]);
    }

    public function show(BookingController $bookings, int $booking): Response
    {
        $row = DB::table('bookings')->join('users', 'users.id', '=', 'bookings.user_id')->where('bookings.id', $booking)->select('bookings.*', 'users.first_name', 'users.last_name', 'users.email', 'users.phone', 'users.created_at as client_since')->first();
        abort_if($row === null, 404);
        $payment = DB::table('payments')->where('booking_id', $booking)->first();

        return Inertia::render('AdminBooking', [
            'booking' => $bookings->withDetails(collect([$row]))->first(),
            'payment' => $payment,
            'refunds' => DB::table('refunds')->where('booking_id', $booking)->orderByDesc('id')->get(),
            'clientVisits' => DB::table('bookings')->where('user_id', $row->user_id)->count(),
            'clientSpent' => (int) DB::table('payments')->where('user_id', $row->user_id)->whereIn('payment_status', ['Paid', 'Confirmed'])->sum('amount'),
        ]);
    }

    public function issueRefund(Request $request, int $booking): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000'], 'client_message' => ['nullable', 'string', 'max:1000'], 'cancel_visit' => ['sometimes', 'boolean']]);
        DB::transaction(function () use ($data, $booking, $request): void {
            $row = DB::table('bookings')->where('id', $booking)->lockForUpdate()->first();
            abort_unless($row !== null, 404);
            $payment = DB::table('payments')->where('booking_id', $booking)->lockForUpdate()->first();
            $latest = DB::table('refunds')->where('booking_id', $booking)->orderByDesc('id')->first();
            if (! BookingController::canAdminRefund($payment, $latest)) {
                throw ValidationException::withMessages(['reason' => 'Only a paid visit without an open or completed refund can be refunded.']);
            }
            DB::table('refunds')->insert([
                'booking_id' => $booking, 'payment_id' => $payment->id, 'user_id' => $row->user_id,
                'refund_amount' => $payment->amount, 'gcash_reference' => $payment->gcash_reference,
                'reason' => $data['reason'], 'client_message' => $data['client_message'] ?? '', 'status' => 'Accepted', 'admin_note' => '',
                'requested_at' => now()->utc(), 'approved_at' => now()->utc(), 'updated_at' => now()->utc(),
                'client_seen_status' => null, 'initiated_by' => 'admin', 'processed_by' => Auth::guard('admin')->id(),
            ]);
            DB::table('bookings')->where('id', $booking)->update(['client_notified' => false]);
            if ($request->boolean('cancel_visit') && BookingController::canCancel($row)) {
                BookingController::cancelVisit($row, $data['reason'], 'admin');
            }
        }, 3);

        return back()->with('message', 'Refund started. Mark it sent once the money has left your account.');
    }

    public function booking(Request $request, int $booking): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', 'in:Pending Confirmation,Confirmed,In progress,Completed,Cancelled'], 'payment_status' => ['required', 'in:Pending,Paid,Confirmed,Cancelled,Refunded']]);
        try {
            DB::transaction(function () use ($data, $booking): void {
                $row = DB::table('bookings')->where('id', $booking)->lockForUpdate()->first();
                abort_unless($row !== null, 404);
                if (($row->payment_status === 'Refunded') !== ($data['payment_status'] === 'Refunded')) {
                    throw ValidationException::withMessages(['payment_status' => 'Refunded payments can only be changed through the refund workflow.']);
                }
                if ($row->payment_status === 'Refunded' && $data['status'] !== 'Cancelled' && $data['status'] !== ($row->status === 'Pending' ? 'Pending Confirmation' : $row->status)) {
                    throw ValidationException::withMessages(['status' => 'A refunded visit cannot be reopened.']);
                }
                $current = $row->status === 'Pending' ? 'Pending Confirmation' : $row->status;
                $transitions = ['Pending Confirmation' => ['Confirmed', 'Cancelled'], 'Confirmed' => ['In progress', 'Completed', 'Cancelled'], 'In progress' => ['Completed'], 'Completed' => [], 'Cancelled' => []];
                if ($data['status'] !== $current && ! in_array($data['status'], $transitions[$current] ?? [], true)) {
                    throw ValidationException::withMessages(['status' => 'That visit transition is not allowed.']);
                }
                if (in_array($data['status'], ['In progress', 'Completed'], true) && DB::table('refunds')->where('booking_id', $booking)->whereIn('status', ['Pending', 'Accepted', 'Processing'])->exists()) {
                    throw ValidationException::withMessages(['status' => 'Resolve the refund request before starting this visit.']);
                }
                $payment = DB::table('payments')->where('booking_id', $booking)->lockForUpdate()->first();
                abort_unless($payment !== null, 409, 'This visit is missing its payment record.');
                if (in_array($payment->payment_status, ['Paid', 'Confirmed'], true) && ! in_array($data['payment_status'], ['Paid', 'Confirmed'], true)) {
                    throw ValidationException::withMessages(['payment_status' => 'Use the refund workflow for a paid visit.']);
                }
                DB::table('payments')->where('booking_id', $booking)->update([
                    'payment_status' => $data['payment_status'], 'updated_at' => now()->utc(),
                    'payment_date' => in_array($data['payment_status'], ['Paid', 'Confirmed'], true) ? ($payment->payment_date ?? now()->utc()) : $payment->payment_date,
                ]);
                if ($data['status'] === 'Cancelled') {
                    if ($current !== 'Cancelled') {
                        BookingController::cancelVisit($row, 'Cancelled by staff.', 'admin');
                    } else {
                        DB::table('bookings')->where('id', $booking)->update(['payment_status' => $data['payment_status']]);
                    }

                    return;
                }
                $active = in_array($data['status'], ['Pending Confirmation', 'Confirmed', 'In progress'], true);
                if ($active && ! DB::table('booking_slots')->where('booking_id', $booking)->exists()) {
                    DB::table('booking_slots')->insert(['booking_id' => $booking, 'date' => $row->date, 'time' => substr($row->time, 0, 5)]);
                } elseif (! $active) {
                    DB::table('booking_slots')->where('booking_id', $booking)->delete();
                }
                DB::table('bookings')->where('id', $booking)->update([
                    ...$data,
                    'confirmed_at' => $data['status'] === 'Confirmed' ? ($row->confirmed_at ?? now()->utc()) : $row->confirmed_at,
                    'started_at' => in_array($data['status'], ['In progress', 'Completed'], true) ? ($row->started_at ?? now()->utc()) : $row->started_at,
                    'completed_at' => $data['status'] === 'Completed' ? ($row->completed_at ?? now()->utc()) : $row->completed_at,
                    'client_notified' => $data['status'] !== $current ? false : $row->client_notified,
                ]);
                if ($data['status'] !== $current) {
                    $serviceStatus = match ($data['status']) {
                        'Confirmed' => 'Scheduled', 'In progress' => 'In progress', 'Completed' => 'Completed', default => 'Pending'
                    };
                    foreach (DB::table('booking_services')->where('booking_id', $booking)->get() as $item) {
                        DB::table('booking_services')->where('id', $item->id)->update([
                            'status' => $serviceStatus,
                            'started_at' => in_array($serviceStatus, ['In progress', 'Completed'], true) ? ($item->started_at ?? now()->utc()) : $item->started_at,
                            'completed_at' => $serviceStatus === 'Completed' ? ($item->completed_at ?? now()->utc()) : $item->completed_at,
                        ]);
                    }
                }
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['status' => 'This time is already booked.']);
        }

        return back()->with('message', 'Visit saved.');
    }

    public function progress(Request $request, int $booking, int $item): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', 'in:Scheduled,In progress,Completed']]);
        DB::transaction(function () use ($booking, $item, $data): void {
            $visit = DB::table('bookings')->where('id', $booking)->lockForUpdate()->first();
            abort_unless($visit !== null, 404);
            $service = DB::table('booking_services')->where('booking_id', $booking)->where('id', $item)->lockForUpdate()->first();
            abort_unless($service !== null, 404);
            if (! in_array($visit->status, ['Confirmed', 'In progress'], true)) {
                throw ValidationException::withMessages(['status' => 'Confirm the visit before updating its services.']);
            }
            if (DB::table('refunds')->where('booking_id', $booking)->whereIn('status', ['Pending', 'Accepted', 'Processing'])->exists()) {
                throw ValidationException::withMessages(['status' => 'Resolve the refund request before starting this visit.']);
            }
            $transitions = ['Scheduled' => ['In progress'], 'In progress' => ['Completed'], 'Completed' => []];
            if ($data['status'] !== $service->status && ! in_array($data['status'], $transitions[$service->status] ?? [], true)) {
                throw ValidationException::withMessages(['status' => 'Start the service before completing it.']);
            }
            DB::table('booking_services')->where('id', $item)->update([
                'status' => $data['status'],
                'started_at' => in_array($data['status'], ['In progress', 'Completed'], true) ? ($service->started_at ?? now()->utc()) : $service->started_at,
                'completed_at' => $data['status'] === 'Completed' ? ($service->completed_at ?? now()->utc()) : $service->completed_at,
            ]);
            if ($data['status'] === 'Completed') {
                self::chargeOvertime($booking, $item);
            }
            $statuses = DB::table('booking_services')->where('booking_id', $booking)->pluck('status');
            $complete = $statuses->every(fn ($status) => $status === 'Completed');
            $started = $statuses->contains(fn ($status) => in_array($status, ['In progress', 'Completed'], true));
            DB::table('bookings')->where('id', $booking)->update([
                'status' => $complete ? 'Completed' : ($started ? 'In progress' : 'Confirmed'),
                'started_at' => $started ? ($visit->started_at ?? now()->utc()) : $visit->started_at,
                'completed_at' => $complete ? ($visit->completed_at ?? now()->utc()) : null,
                'client_notified' => false,
            ]);
            if ($complete) {
                DB::table('booking_slots')->where('booking_id', $booking)->delete();
            }
        }, 3);

        return back()->with('message', 'Progress saved.');
    }

    /** Bills each started 30 minutes beyond the service's included time at its overtime rate. */
    private static function chargeOvertime(int $booking, int $item): void
    {
        $service = DB::table('booking_services')->where('id', $item)->first();
        if ($service->started_at === null || $service->completed_at === null || $service->overtime_rate === null || $service->included_minutes === null) {
            return;
        }
        $minutes = max(0, (int) ceil((strtotime($service->completed_at.' UTC') - strtotime($service->started_at.' UTC')) / 60));
        $over = max(0, $minutes - $service->included_minutes);
        DB::table('booking_services')->where('id', $item)->update(['overtime_minutes' => $over, 'overtime_amount' => (int) ceil($over / 30) * $service->overtime_rate]);
        $extra = (int) DB::table('booking_services')->where('booking_id', $booking)->sum('overtime_amount');
        DB::table('payments')->where('booking_id', $booking)->update(['extra_amount' => $extra, 'extra_paid_at' => null, 'updated_at' => now()->utc()]);
    }

    public function collectOvertime(int $booking): RedirectResponse
    {
        $payment = DB::table('payments')->where('booking_id', $booking)->first();
        abort_if($payment === null, 404);
        abort_if($payment->extra_amount <= 0, 409, 'There is no overtime to collect.');
        DB::table('payments')->where('booking_id', $booking)->update(['extra_paid_at' => $payment->extra_paid_at ?? now()->utc(), 'updated_at' => now()->utc()]);

        return back()->with('message', 'Overtime marked as collected.');
    }

    public function addService(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'descr' => ['required', 'string', 'max:255'],
            'price' => ['required', 'integer', 'between:1,1000000'],
            'included_minutes' => ['nullable', 'integer', 'between:5,720'],
            'overtime_rate' => ['nullable', 'integer', 'between:0,100000'],
            'time_based' => ['nullable', 'boolean'],
            'art' => ['nullable', 'string', 'max:255', 'regex:~^/images/[a-zA-Z0-9_-]+\.(?:webp|png|jpe?g)$~'],
            'image' => ['nullable', 'file', 'mimes:webp,png,jpg,jpeg', 'max:4096'],
        ]);
        if ($request->hasFile('image') && ! is_writable(public_path('images'))) {
            throw ValidationException::withMessages(['image' => 'Uploads are not available on this host. Pick an image from the library.']);
        }
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $name = 'service-'.bin2hex(random_bytes(6)).'.'.$file->guessExtension();
            $file->move(public_path('images'), $name);
            $data['art'] = '/images/'.$name;
        }
        if (empty($data['art']) || ! is_file(public_path($data['art']))) {
            throw ValidationException::withMessages(['art' => 'Choose or upload an image for this service.']);
        }
        if (DB::table('services')->whereRaw('lower(name) = ?', [mb_strtolower($data['name'])])->where('active', true)->exists()) {
            throw ValidationException::withMessages(['name' => 'A service with this name already exists.']);
        }
        DB::table('services')->insert(['name' => $data['name'], 'descr' => $data['descr'], 'price' => $data['price'], 'included_minutes' => $data['included_minutes'] ?? 60, 'overtime_rate' => $data['overtime_rate'] ?? (int) (round($data['price'] / 20) * 10), 'time_based' => (bool) ($data['time_based'] ?? false), 'art' => $data['art'], 'active' => true]);

        return back()->with('message', 'Service added.');
    }

    public function removeService(int $service): RedirectResponse
    {
        $row = DB::table('services')->where('id', $service)->first();
        abort_if($row === null, 404);
        if (DB::table('booking_services')->where('service_id', $service)->exists()) {
            DB::table('services')->where('id', $service)->update(['active' => false]);

            return back()->with('message', 'Service removed from the catalog. Past bookings keep it.');
        }
        DB::table('services')->where('id', $service)->delete();

        return back()->with('message', 'Service deleted.');
    }

    public function restoreService(int $service): RedirectResponse
    {
        abort_unless(DB::table('services')->where('id', $service)->exists(), 404);
        DB::table('services')->where('id', $service)->update(['active' => true]);

        return back()->with('message', 'Service restored.');
    }

    public function service(Request $request, int $service): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100'], 'descr' => ['required', 'string', 'max:255'], 'price' => ['required', 'integer', 'between:1,1000000'], 'included_minutes' => ['nullable', 'integer', 'between:5,720'], 'overtime_rate' => ['nullable', 'integer', 'between:0,100000'],
            'time_based' => ['nullable', 'boolean'], 'art' => ['required', 'string', 'max:255', 'regex:~^/images/[a-zA-Z0-9_-]+\.(?:webp|png|jpe?g)$~']]);
        if (! is_file(public_path($data['art']))) {
            throw ValidationException::withMessages(['art' => 'Choose an existing image in /images/.']);
        }
        abort_unless(DB::table('services')->where('id', $service)->exists(), 404);
        DB::table('services')->where('id', $service)->update(array_filter($data, fn ($value) => $value !== null));

        return back()->with('message', 'Service saved.');
    }

    public function refund(Request $request, int $refund): RedirectResponse
    {
        $data = $request->validate(['status' => ['required', 'in:Pending,Accepted,Rejected,Cancelled,Processing,Refunded'], 'admin_note' => ['nullable', 'string', 'max:1000']]);
        DB::transaction(function () use ($data, $refund): void {
            $row = DB::table('refunds')->where('id', $refund)->lockForUpdate()->first();
            abort_unless($row !== null, 404);
            $visit = DB::table('bookings')->where('id', $row->booking_id)->lockForUpdate()->first();
            if ($row->initiated_by !== 'admin' && in_array($data['status'], ['Accepted', 'Processing', 'Refunded'], true) && ($visit === null || $visit->started_at !== null || in_array($visit->status, ['In progress', 'Completed'], true))) {
                throw ValidationException::withMessages(['status' => 'A started visit cannot use the cancellation refund workflow.']);
            }
            $transitions = ['Pending' => ['Accepted', 'Rejected', 'Cancelled'], 'Accepted' => ['Processing'], 'Processing' => ['Refunded'], 'Rejected' => [], 'Cancelled' => [], 'Refunded' => []];
            if ($data['status'] !== $row->status && ! in_array($data['status'], $transitions[$row->status], true)) {
                throw ValidationException::withMessages(['status' => 'That refund transition is not allowed.']);
            }
            if (in_array($data['status'], ['Rejected', 'Cancelled'], true) && empty($data['admin_note'])) {
                throw ValidationException::withMessages(['admin_note' => 'Enter a reason before rejecting or cancelling.']);
            }
            DB::table('refunds')->where('id', $refund)->update([
                'status' => $data['status'], 'admin_note' => $data['admin_note'] ?? '', 'updated_at' => now()->utc(),
                'approved_at' => $data['status'] === 'Accepted' ? ($row->approved_at ?? now()->utc()) : $row->approved_at,
                'processed_at' => $data['status'] === 'Processing' ? ($row->processed_at ?? now()->utc()) : $row->processed_at,
                'refunded_at' => $data['status'] === 'Refunded' ? ($row->refunded_at ?? now()->utc()) : $row->refunded_at,
                'processed_by' => Auth::guard('admin')->id(),
            ]);
            if ($data['status'] === 'Refunded') {
                DB::table('payments')->where('id', $row->payment_id)->update(['payment_status' => 'Refunded', 'updated_at' => now()->utc()]);
                DB::table('bookings')->where('id', $row->booking_id)->update(['payment_status' => 'Refunded']);
                if (BookingController::canCancel($visit)) {
                    BookingController::cancelVisit($visit, $row->reason, 'admin');
                }
                DB::table('booking_slots')->where('booking_id', $row->booking_id)->delete();
            }
        }, 3);

        return back()->with('message', 'Refund saved.');
    }

    public function storeAdmin(Request $request): RedirectResponse
    {
        $request->merge(['email' => strtolower((string) $request->input('email'))]);
        $data = $request->validate(['email' => ['required', 'email', 'max:190', 'unique:admins,email'], 'password' => ['required', 'max:72', Password::min(12)->numbers()->symbols()]]);
        Admin::create(['email' => $data['email'], 'pw_hash' => Hash::make($data['password'])]);

        return back()->with('message', 'Administrator added.');
    }

    public function destroy(int $booking): RedirectResponse
    {
        DB::transaction(function () use ($booking): void {
            abort_unless(DB::table('bookings')->where('id', $booking)->lockForUpdate()->first() !== null, 404);
            $payment = DB::table('payments')->where('booking_id', $booking)->first();
            abort_if(($payment && ($payment->payment_date !== null || in_array($payment->payment_status, ['Paid', 'Confirmed', 'Refunded'], true))) || DB::table('refunds')->where('booking_id', $booking)->exists(), 409, 'Bookings with payment or refund history must be retained.');
            DB::table('bookings')->where('id', $booking)->delete();
        }, 3);

        return back()->with('message', 'Booking deleted.');
    }
}
