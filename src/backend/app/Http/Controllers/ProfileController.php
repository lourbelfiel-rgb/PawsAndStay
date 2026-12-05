<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response as HttpResponse;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController
{
    public function index(Request $request): Response
    {
        return Inertia::render('Profile', $this->details($request));
    }

    public function details(Request $request): array
    {
        return [
            'addresses' => DB::table('addresses')->where('user_id', $request->user()->id)->orderByDesc('is_default')->orderBy('id')->get(),
            'savedCard' => DB::table('saved_cards')->where('user_id', $request->user()->id)->first(),
        ];
    }

    public function update(Request $request): RedirectResponse
    {
        $request->user()->update($request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'regex:/^[0-9]{11}$/', Rule::unique('users', 'phone')->ignore($request->user()->id)],
        ], ['phone.unique' => 'This phone number is already registered.']));

        return back()->with('message', 'Profile saved.');
    }

    public static function cardRules(): array
    {
        return [
            'card_holder' => ['required', 'string', 'min:2', 'max:60'],
            'card_brand' => ['required', 'in:Visa,Mastercard,American Express,Discover,JCB'],
            'card_last4' => ['required', 'regex:/^[0-9]{4}$/'],
            'card_expiry' => ['required', 'regex:/^(0[1-9]|1[0-2]) ?\/ ?[0-9]{2}$/'],
            'billing_line1' => ['required', 'string', 'max:255'],
            'billing_city' => ['required', 'string', 'max:100'],
            'billing_province' => ['required', 'string', 'max:100'],
            'billing_postal' => ['nullable', 'string', 'max:10'],
            'billing_country' => ['required', 'string', 'max:60'],
        ];
    }

    public static function storeCard(int $user, array $data): void
    {
        [$month, $year] = array_map('intval', preg_split('/\s*\/\s*/', $data['card_expiry']));
        if (2000 + $year < now()->year || (2000 + $year === now()->year && $month < now()->month)) {
            throw ValidationException::withMessages(['card_expiry' => 'This card has expired.']);
        }
        DB::table('saved_cards')->upsert([[
            'user_id' => $user, 'holder' => $data['card_holder'], 'brand' => $data['card_brand'], 'last4' => $data['card_last4'],
            'expiry' => sprintf('%02d/%02d', $month, $year), 'billing_line1' => $data['billing_line1'], 'billing_city' => $data['billing_city'],
            'billing_province' => $data['billing_province'], 'billing_postal' => $data['billing_postal'] ?? '', 'billing_country' => $data['billing_country'],
            'created_at' => now(), 'updated_at' => now(),
        ]], ['user_id'], ['holder', 'brand', 'last4', 'expiry', 'billing_line1', 'billing_city', 'billing_province', 'billing_postal', 'billing_country', 'updated_at']);
    }

    public function saveCard(Request $request): RedirectResponse
    {
        self::storeCard($request->user()->id, $request->validate(self::cardRules()));

        return back()->with('message', 'Billing details saved.');
    }

    public function deleteCard(Request $request): RedirectResponse
    {
        DB::table('saved_cards')->where('user_id', $request->user()->id)->delete();

        return back()->with('message', 'Billing details removed.');
    }

    public function avatar(Request $request): HttpResponse
    {
        $path = $request->user()->avatar;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'private, max-age=86400', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function storeAvatar(Request $request): RedirectResponse
    {
        $request->validate(['avatar' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072', 'dimensions:min_width=64,min_height=64']]);
        $old = $request->user()->avatar;
        $path = $request->file('avatar')->store('avatars', 'local');
        DB::table('users')->where('id', $request->user()->id)->update(['avatar' => $path]);
        if ($old) {
            Storage::disk('local')->delete($old);
        }

        return back()->with('message', 'Photo updated.');
    }

    public function deleteAvatar(Request $request): RedirectResponse
    {
        $old = $request->user()->avatar;
        DB::table('users')->where('id', $request->user()->id)->update(['avatar' => null]);
        if ($old) {
            Storage::disk('local')->delete($old);
        }

        return back()->with('message', 'Photo removed.');
    }

    public function saveAddress(Request $request, ?int $address = null): JsonResponse
    {
        $user = $request->user()->id;
        if ($address !== null) {
            abort_unless(DB::table('addresses')->where('user_id', $user)->where('id', $address)->exists(), 404);
        }
        $data = $request->validate([
            'label' => ['required', 'string', 'max:40'],
            'line1' => ['required', 'string', 'max:255'],
            'line2' => ['nullable', 'string', 'max:255'],
            'barangay' => ['nullable', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:100'],
            'province' => ['required', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'latitude' => ['nullable', 'required_with:longitude', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'required_with:latitude', 'numeric', 'between:-180,180'],
            'is_default' => ['required', 'boolean'],
        ]);
        foreach (['line2', 'barangay', 'postal_code'] as $field) {
            $data[$field] = $data[$field] ?? '';
        }
        $id = DB::transaction(function () use ($data, $user, $address): int {
            DB::table('users')->where('id', $user)->lockForUpdate()->first();
            if ($address === null && DB::table('addresses')->where('user_id', $user)->count() >= 10) {
                throw ValidationException::withMessages(['address' => 'You can save up to 10 addresses.']);
            }
            if ($address !== null) {
                abort_unless(DB::table('addresses')->where('user_id', $user)->where('id', $address)->exists(), 404);
            }
            $data['is_default'] = $data['is_default'] || ! DB::table('addresses')->where('user_id', $user)->when($address, fn ($query) => $query->where('id', '!=', $address))->where('is_default', true)->exists();
            if ($data['is_default']) {
                DB::table('addresses')->where('user_id', $user)->update(['is_default' => false]);
            }
            if ($address !== null) {
                DB::table('addresses')->where('id', $address)->where('user_id', $user)->update([...$data, 'updated_at' => now()]);
            } else {
                $address = DB::table('addresses')->insertGetId([...$data, 'user_id' => $user, 'created_at' => now(), 'updated_at' => now()]);
            }
            $this->syncLegacyAddress($user);

            return $address;
        });

        return response()->json(['address' => DB::table('addresses')->where('user_id', $user)->where('id', $id)->first()]);
    }

    public function defaultAddress(Request $request, int $address): JsonResponse
    {
        $user = $request->user()->id;
        DB::transaction(function () use ($user, $address): void {
            DB::table('users')->where('id', $user)->lockForUpdate()->first();
            abort_unless(DB::table('addresses')->where('user_id', $user)->where('id', $address)->exists(), 404);
            DB::table('addresses')->where('user_id', $user)->update(['is_default' => false]);
            DB::table('addresses')->where('user_id', $user)->where('id', $address)->update(['is_default' => true]);
            $this->syncLegacyAddress($user);
        });

        return response()->json(['addresses' => $this->details($request)['addresses']]);
    }

    public function deleteAddress(Request $request, int $address): JsonResponse
    {
        $user = $request->user()->id;
        DB::transaction(function () use ($user, $address): void {
            DB::table('users')->where('id', $user)->lockForUpdate()->first();
            abort_unless(DB::table('addresses')->where('user_id', $user)->where('id', $address)->delete() > 0, 404);
            if (! DB::table('addresses')->where('user_id', $user)->where('is_default', true)->exists()) {
                $next = DB::table('addresses')->where('user_id', $user)->orderBy('id')->value('id');
                if ($next) {
                    DB::table('addresses')->where('id', $next)->update(['is_default' => true]);
                }
            }
            $this->syncLegacyAddress($user);
        });

        return response()->json(['addresses' => $this->details($request)['addresses']]);
    }

    public static function addressText(object $address): string
    {
        return implode(', ', array_filter([$address->line1, $address->line2, $address->barangay, $address->city, $address->province, $address->postal_code]));
    }

    private function syncLegacyAddress(int $user): void
    {
        $address = DB::table('addresses')->where('user_id', $user)->where('is_default', true)->first();
        DB::table('users')->where('id', $user)->update(['address' => $address ? mb_substr(self::addressText($address), 0, 255) : '']);
    }
}
