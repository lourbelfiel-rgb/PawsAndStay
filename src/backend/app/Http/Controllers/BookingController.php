<?php

namespace App\Http\Controllers;

use Carbon\CarbonImmutable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BookingController
{
    public function index(Request $request): Response
    {
        $bookings = DB::table('bookings')->where('user_id', $request->user()->id)->orderByDesc('date')->orderByDesc('time')->get();

        return Inertia::render('Dashboard', ['bookings' => $this->withDetails($bookings), 'today' => today()->toDateString(), 'serverNow' => now()->toIso8601String()]);
    }

    public function create(Request $request, ProfileController $profile): Response|RedirectResponse
    {
        $ids = collect(explode(',', (string) ($request->query('services') ?? $request->query('service', ''))))->map(fn ($id) => (int) $id)->filter()->unique();
        if ($ids->isEmpty() || DB::table('services')->where('active', true)->whereIn('id', $ids)->doesntExist()) {
            return redirect('/services');
        }

        return Inertia::render('Checkout', ['today' => today()->toDateString(), ...$profile->details($request)]);
    }

    public function availability(Request $request): array
    {
        $data = $request->validate(['date' => ['required', 'date_format:Y-m-d'], 'booking' => ['nullable', 'integer']]);
        $except = $data['booking'] ?? null;
        if ($except !== null) {
            abort_unless(DB::table('bookings')->where('id', $except)->where('user_id', $request->user()->id)->exists(), 404);
        }

        return ['bookedTimes' => DB::table('booking_slots')->where('date', $data['date'])->when($except, fn ($query) => $query->where('booking_id', '!=', $except))->pluck('time'), 'today' => today()->toDateString(), 'currentTime' => now()->format('H:i')];
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'services' => ['required', 'array', 'min:1', 'max:100'],
            'services.*' => ['required', 'integer', 'distinct', 'exists:services,id'],
            'extra' => ['nullable', 'array'],
            'extra.*' => ['integer', 'between:0,8'],
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'time' => ['required', 'date_format:H:i', 'regex:/^(?:(?:0[89]|1[0-7]):(?:00|30)|18:00)$/'],
            'notes' => ['nullable', 'string', 'max:500'],
            'address_id' => ['required', 'integer', Rule::exists('addresses', 'id')->where('user_id', $request->user()->id)],
            'payment_method' => ['required', 'in:Cash,GCash,PayPal,Google Pay,Apple Pay,Card'],
            'card_brand' => ['required_if:payment_method,Card', 'nullable', 'in:Visa,Mastercard,American Express,Discover,JCB'],
            'save_card' => ['nullable', 'boolean'],
            'card_holder' => ['nullable', 'required_if:save_card,1', 'string', 'min:2', 'max:60'],
            'card_expiry' => ['nullable', 'required_if:save_card,1', 'regex:/^(0[1-9]|1[0-2]) ?\/ ?[0-9]{2}$/'],
            'card_last4' => ['required_if:payment_method,Card', 'nullable', 'regex:/^[0-9]{4}$/'],
            'billing_line1' => ['required_if:payment_method,Card', 'nullable', 'string', 'max:255'],
            'billing_city' => ['required_if:payment_method,Card', 'nullable', 'string', 'max:100'],
            'billing_province' => ['required_if:payment_method,Card', 'nullable', 'string', 'max:100'],
            'billing_postal' => ['nullable', 'string', 'max:10'],
            'billing_country' => ['required_if:payment_method,Card', 'nullable', 'string', 'max:60'],
            'gcash_reference' => ['nullable', 'regex:/^[0-9]{15}$/'],
            'receipt' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png', 'dimensions:min_width=1,min_height=1', 'max:5120'],
        ]);
        if ($data['date'] === today()->toDateString() && $data['time'] <= now()->format('H:i')) {
            throw ValidationException::withMessages(['time' => 'Choose a future time.']);
        }
        $receipt = $request->file('receipt')?->store('receipts', 'local');
        if ($data['payment_method'] === 'Card' && $request->boolean('save_card')) {
            ProfileController::storeCard($request->user()->id, $data);
        }
        $online = $data['payment_method'] !== 'Cash';
        $card = $data['payment_method'] === 'Card';
        try {
            DB::transaction(function () use ($data, $request, $receipt, $online, $card): void {
                $services = DB::table('services')->where('active', true)->whereIn('id', $data['services'])->lockForUpdate()->get();
                if ($services->count() !== count(array_unique($data['services']))) {
                    throw ValidationException::withMessages(['services' => 'One of the selected services is no longer available.']);
                }
                $address = DB::table('addresses')->where('id', $data['address_id'])->where('user_id', $request->user()->id)->lockForUpdate()->first();
                if (! $address) {
                    throw ValidationException::withMessages(['address_id' => 'Choose a saved address.']);
                }
                $extra = $data['extra'] ?? [];
                $blocks = fn ($service): int => $service->time_based ? (int) ($extra[$service->id] ?? $extra[(string) $service->id] ?? 0) : 0;
                $total = $services->sum(fn ($service) => $service->price + $blocks($service) * $service->overtime_rate);
                $id = DB::table('bookings')->insertGetId([
                    'user_id' => $request->user()->id, 'service_id' => $services->first()->id,
                    'price' => $services->first()->price, 'total_price' => $total,
                    'date' => $data['date'], 'time' => $data['time'], 'notes' => $data['notes'] ?? '',
                    'visit_address' => ProfileController::addressText($address), 'latitude' => $address->latitude, 'longitude' => $address->longitude,
                    'payment_method' => $data['payment_method'], 'payment_status' => $online ? 'Paid' : 'Pending',
                    'gcash_reference' => $data['gcash_reference'] ?? null,
                    'payment_receipt' => $receipt, 'status' => 'Pending Confirmation', 'created_at' => now()->utc(),
                ]);
                DB::table('booking_slots')->insert(['booking_id' => $id, 'date' => $data['date'], 'time' => $data['time']]);
                foreach ($services as $service) {
                    DB::table('booking_services')->insert(['booking_id' => $id, 'service_id' => $service->id, 'service_price' => $service->price + $blocks($service) * $service->overtime_rate, 'extra_blocks' => $blocks($service), 'included_minutes' => $service->included_minutes + $blocks($service) * 30, 'overtime_rate' => $service->overtime_rate]);
                }
                DB::table('payments')->insert([
                    'booking_id' => $id, 'user_id' => $request->user()->id, 'payment_method' => $data['payment_method'],
                    'amount' => $total, 'payment_status' => $online ? 'Paid' : 'Pending',
                    'payment_date' => $online ? now()->utc() : null,
                    'gcash_reference' => $data['gcash_reference'] ?? null,
                    'card_brand' => $card ? $data['card_brand'] : null, 'card_last4' => $card ? $data['card_last4'] : null,
                    'billing_address' => $card ? implode(', ', array_filter([$data['billing_line1'], $data['billing_city'], $data['billing_province'], $data['billing_postal'] ?? '', $data['billing_country']])) : null,
                    'created_at' => now()->utc(), 'updated_at' => now()->utc(),
                ]);
            }, 3);
        } catch (\Throwable $exception) {
            if ($receipt) {
                Storage::disk('local')->delete($receipt);
            }
            if ($exception instanceof UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['time' => 'This time is already booked. Choose another.']);
            }
            throw $exception;
        }

        return redirect('/dashboard')->with('message', 'Visit requested.');
    }

    public function cancel(Request $request, int $booking): RedirectResponse
    {
        $data = $request->validate(['reason' => [Rule::requiredIf(fn () => $request->boolean('request_refund')), 'nullable', 'string', 'max:1000'], 'request_refund' => ['sometimes', 'boolean']]);
        DB::transaction(function () use ($request, $booking, $data): void {
            $row = DB::table('bookings')->where('id', $booking)->where('user_id', $request->user()->id)->lockForUpdate()->first();
            abort_unless($row !== null, 404);
            abort_unless(self::canCancel($row), 409);
            if ($request->boolean('request_refund')) {
                $this->requestRefund($row, $data['reason'], '');
            }
            self::cancelVisit($row, $data['reason'] ?? '', 'client');
        }, 3);

        return back()->with('message', $request->boolean('request_refund') ? 'Visit cancelled. Refund requested.' : 'Visit cancelled.');
    }

    public function receipt(Request $request, int $booking): StreamedResponse
    {
        $row = DB::table('bookings')->where('id', $booking)->first();
        abort_unless($row && (Auth::guard('admin')->check() || $row->user_id === $request->user()?->id), 404);
        abort_unless($row->payment_receipt && Storage::disk('local')->exists($row->payment_receipt), 404);

        return Storage::disk('local')->download($row->payment_receipt, 'receipt-'.$booking.'.'.pathinfo($row->payment_receipt, PATHINFO_EXTENSION), ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function refund(Request $request, int $booking): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:1000'], 'client_message' => ['nullable', 'string', 'max:1000']]);
        DB::transaction(function () use ($data, $request, $booking): void {
            $row = DB::table('bookings')->where('id', $booking)->where('user_id', $request->user()->id)->lockForUpdate()->first();
            abort_unless($row !== null, 404);
            $this->requestRefund($row, $data['reason'], $data['client_message'] ?? '');
            if (self::canCancel($row)) {
                self::cancelVisit($row, $data['reason'], 'client');
            }
        }, 3);

        return back()->with('message', 'Refund requested.');
    }

    public static function canCancel(object $booking): bool
    {
        return in_array($booking->status, ['Pending', 'Pending Confirmation', 'Confirmed'], true) && $booking->started_at === null;
    }

    public static function canRefund(object $booking, ?object $payment, ?object $refund): bool
    {
        return ($booking->status === 'Cancelled' || self::canCancel($booking)) && $booking->started_at === null
            && $payment !== null && in_array($payment->payment_status, ['Paid', 'Confirmed'], true) && $payment->amount > 0
            && ($refund === null || in_array($refund->status, ['Rejected', 'Cancelled'], true));
    }

    public static function canAdminRefund(?object $payment, ?object $refund): bool
    {
        return $payment !== null && in_array($payment->payment_status, ['Paid', 'Confirmed'], true) && $payment->amount > 0
            && ($refund === null || in_array($refund->status, ['Rejected', 'Cancelled'], true));
    }

    public static function cancelVisit(object $booking, string $reason, string $actor): void
    {
        $payment = DB::table('payments')->where('booking_id', $booking->id)->first();
        $unpaid = $payment && ! in_array($payment->payment_status, ['Paid', 'Confirmed', 'Refunded'], true);
        DB::table('bookings')->where('id', $booking->id)->update([
            'status' => 'Cancelled', 'cancelled_at' => now()->utc(), 'cancelled_by' => $actor, 'cancellation_reason' => $reason, 'client_notified' => false,
            ...($unpaid ? ['payment_status' => 'Cancelled'] : []),
        ]);
        if ($unpaid) {
            DB::table('payments')->where('booking_id', $booking->id)->update(['payment_status' => 'Cancelled', 'updated_at' => now()->utc()]);
        }
        DB::table('booking_services')->where('booking_id', $booking->id)->update(['status' => 'Cancelled']);
        DB::table('booking_slots')->where('booking_id', $booking->id)->delete();
    }

    private function requestRefund(object $booking, string $reason, string $message): void
    {
        $payment = DB::table('payments')->where('booking_id', $booking->id)->where('user_id', $booking->user_id)->lockForUpdate()->first();
        $refund = DB::table('refunds')->where('booking_id', $booking->id)->orderByDesc('id')->first();
        abort_unless(self::canRefund($booking, $payment, $refund), 409);
        DB::table('refunds')->insert([
            'booking_id' => $booking->id, 'payment_id' => $payment->id, 'user_id' => $booking->user_id,
            'refund_amount' => $payment->amount, 'gcash_reference' => $payment->gcash_reference,
            'reason' => $reason, 'client_message' => $message, 'status' => 'Pending', 'admin_note' => '',
            'requested_at' => now()->utc(), 'updated_at' => now()->utc(), 'client_seen_status' => 'Pending',
        ]);
    }

    public function reschedule(Request $request, int $booking): RedirectResponse
    {
        $data = $request->validate(['date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'], 'time' => ['required', 'date_format:H:i', 'regex:/^(?:(?:0[89]|1[0-7]):(?:00|30)|18:00)$/']]);
        if ($data['date'] === today()->toDateString() && $data['time'] <= now()->format('H:i')) {
            throw ValidationException::withMessages(['time' => 'Choose a future time.']);
        }
        try {
            $changed = DB::transaction(function () use ($request, $booking, $data): bool {
                $row = DB::table('bookings')->where('id', $booking)->where('user_id', $request->user()->id)->lockForUpdate()->first();
                abort_unless($row !== null, 404);
                abort_unless(self::canCancel($row), 409);
                abort_if(DB::table('refunds')->where('booking_id', $booking)->whereIn('status', ['Pending', 'Accepted', 'Processing'])->exists(), 409);
                if ($row->date === $data['date'] && substr($row->time, 0, 5) === $data['time']) {
                    return false;
                }
                DB::table('booking_slots')->updateOrInsert(['booking_id' => $booking], $data);
                DB::table('bookings')->where('id', $booking)->update([...$data, 'status' => 'Pending Confirmation', 'confirmed_at' => null, 'rescheduled_at' => now()->utc(), 'client_notified' => false]);
                DB::table('booking_services')->where('booking_id', $booking)->update(['status' => 'Pending']);

                return true;
            }, 3);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['time' => 'This time is already booked. Choose another.']);
        }

        return back()->with('message', $changed ? 'Schedule saved. Awaiting confirmation.' : 'Schedule unchanged.');
    }

    public function calendar(Request $request, int $booking): HttpResponse
    {
        $row = DB::table('bookings')->where('id', $booking)->where('user_id', $request->user()->id)->first();
        abort_unless($row !== null, 404);
        $names = DB::table('booking_services')->join('services', 'services.id', '=', 'booking_services.service_id')->where('booking_id', $booking)->pluck('services.name')->implode(', ');
        $escape = fn (string $value): string => str_replace(['\\', "\r", "\n", ';', ','], ['\\\\', '', '\\n', '\\;', '\\,'], $value);
        $start = CarbonImmutable::parse($row->date.' '.$row->time, config('app.timezone'))->utc()->format('Ymd\THis\Z');
        $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Paws and Stay//Visits//EN', 'CALSCALE:GREGORIAN', 'BEGIN:VEVENT', 'UID:visit-'.$booking.'@pawsandstay.local', 'DTSTAMP:'.now()->utc()->format('Ymd\THis\Z'), 'DTSTART:'.$start, 'SUMMARY:'.$escape('Paws & Stay: '.$names), 'LOCATION:'.$escape($row->visit_address ?? ''), 'DESCRIPTION:'.$escape('Visit #'.$booking.' · '.$row->status), 'STATUS:'.($row->status === 'Cancelled' ? 'CANCELLED' : ($row->status === 'Pending Confirmation' || $row->status === 'Pending' ? 'TENTATIVE' : 'CONFIRMED')), 'END:VEVENT', 'END:VCALENDAR'];
        // Calendar lines fold at 75 octets without splitting UTF-8 characters.
        $folded = array_map(function (string $line): string {
            $parts = [];
            while ($line !== '') {
                $part = mb_strcut($line, 0, 74, 'UTF-8');
                $parts[] = $part;
                $line = substr($line, strlen($part));
            }

            return implode("\r\n ", $parts);
        }, $lines);

        return response(implode("\r\n", $folded)."\r\n", 200, ['Content-Type' => 'text/calendar; charset=utf-8', 'Content-Disposition' => 'attachment; filename="visit-'.$booking.'.ics"', 'Cache-Control' => 'private, no-store']);
    }

    public function acknowledge(Request $request, int $booking): RedirectResponse
    {
        abort_unless(DB::table('bookings')->where('id', $booking)->where('user_id', $request->user()->id)->exists(), 404);
        DB::table('bookings')->where('id', $booking)->update(['client_notified' => 1]);
        $refund = DB::table('refunds')->where('booking_id', $booking)->orderByDesc('id')->first();
        if ($refund) {
            DB::table('refunds')->where('id', $refund->id)->update(['client_seen_status' => $refund->status]);
        }

        return back();
    }

    public function withDetails(Collection $bookings): Collection
    {
        $ids = $bookings->pluck('id');
        $services = DB::table('booking_services')->join('services', 'services.id', '=', 'booking_services.service_id')->whereIn('booking_id', $ids)->select('booking_services.id', 'booking_id', 'service_id', 'services.name', 'services.art', 'service_price', 'booking_services.status', 'booking_services.started_at', 'booking_services.completed_at', 'booking_services.included_minutes', 'booking_services.extra_blocks', 'booking_services.overtime_rate', 'booking_services.overtime_minutes', 'booking_services.overtime_amount')->orderBy('booking_services.id')->get()->groupBy('booking_id');
        $refunds = DB::table('refunds')->whereIn('booking_id', $ids)->orderByDesc('id')->get()->unique('booking_id')->keyBy('booking_id');
        $payments = DB::table('payments')->whereIn('booking_id', $ids)->get()->keyBy('booking_id');

        return $bookings->map(fn ($booking) => [...(array) $booking, 'services' => $services->get($booking->id, []), 'refund' => $refunds->get($booking->id), 'can_cancel' => self::canCancel($booking), 'can_reschedule' => self::canCancel($booking) && ! in_array($refunds->get($booking->id)?->status, ['Pending', 'Accepted', 'Processing'], true), 'can_admin_refund' => self::canAdminRefund($payments->get($booking->id), $refunds->get($booking->id)), 'can_refund' => self::canRefund($booking, $payments->get($booking->id), $refunds->get($booking->id)), 'card_label' => $payments->get($booking->id)?->card_brand ? $payments->get($booking->id)->card_brand.' ending '.$payments->get($booking->id)->card_last4 : null, 'overtime_amount' => (int) ($payments->get($booking->id)?->extra_amount ?? 0), 'overtime_paid' => $payments->get($booking->id)?->extra_paid_at !== null, 'paid_amount' => in_array($payments->get($booking->id)?->payment_status, ['Paid', 'Confirmed'], true) ? $payments->get($booking->id)->amount : 0]);
    }
}
