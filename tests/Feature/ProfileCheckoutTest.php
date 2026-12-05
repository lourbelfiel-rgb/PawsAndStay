<?php

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia;

beforeEach(function (): void {
    $this->owner = User::create(['first_name' => 'Profile', 'last_name' => 'Owner', 'email' => 'profile@example.test', 'phone' => '09123456789', 'address' => '', 'pw_hash' => Hash::make('Password1!')]);
    $this->address = ['label' => 'Home', 'line1' => '123 Main Street', 'line2' => '', 'barangay' => 'Poblacion', 'city' => 'Talibon', 'province' => 'Bohol', 'postal_code' => '6325', 'latitude' => 10.149, 'longitude' => 124.326, 'is_default' => false];
    $this->visit = ['services' => [4], 'date' => today()->addDay()->toDateString(), 'time' => '11:00', 'payment_method' => 'Cash'];
});

it('edits a profile without collecting an address or changing email', function (): void {
    $this->actingAs($this->owner)->put('/profile', ['first_name' => 'Updated', 'last_name' => 'Owner', 'phone' => '09987654321', 'email' => 'ignored@example.test', 'address' => 'Ignored'])->assertRedirect();
    $this->assertDatabaseHas('users', ['id' => $this->owner->id, 'first_name' => 'Updated', 'email' => 'profile@example.test', 'address' => '']);
});

it('saves pins and maintains exactly one default address across edits and deletion', function (): void {
    $first = $this->actingAs($this->owner)->postJson('/addresses', $this->address)->assertOk()->json('address.id');
    $second = $this->postJson('/addresses', [...$this->address, 'label' => 'Family', 'line1' => '456 Side Street'])->assertOk()->json('address.id');
    $this->assertDatabaseHas('addresses', ['id' => $first, 'latitude' => 10.149, 'is_default' => true]);
    $this->putJson("/addresses/{$first}", $this->address)->assertOk();
    expect(DB::table('addresses')->where('user_id', $this->owner->id)->where('is_default', true)->count())->toBe(1);
    $this->patchJson("/addresses/{$second}/default")->assertOk();
    $this->assertDatabaseHas('addresses', ['id' => $second, 'is_default' => true]);
    $this->deleteJson("/addresses/{$second}")->assertOk();
    $this->assertDatabaseHas('addresses', ['id' => $first, 'is_default' => true]);
    $this->deleteJson("/addresses/{$first}")->assertOk();
    $this->assertDatabaseHas('users', ['id' => $this->owner->id, 'address' => '']);
});

it('validates address fields and coordinates while allowing a manually entered address', function (): void {
    $this->actingAs($this->owner)->postJson('/addresses', [...$this->address, 'line1' => '', 'latitude' => 100, 'longitude' => -181])->assertUnprocessable()->assertJsonValidationErrors(['line1', 'latitude', 'longitude']);
    $this->postJson('/addresses', [...$this->address, 'longitude' => null])->assertUnprocessable()->assertJsonValidationErrors('longitude');
    $this->postJson('/addresses', [...$this->address, 'latitude' => null, 'longitude' => null])->assertOk();
});

it('never exposes or modifies another customer address', function (): void {
    $id = $this->actingAs($this->owner)->postJson('/addresses', $this->address)->json('address.id');
    $other = User::create(['first_name' => 'Other', 'last_name' => 'Owner', 'email' => 'other-profile@example.test', 'phone' => '09987654321', 'address' => '', 'pw_hash' => Hash::make('Password1!')]);
    $this->actingAs($other)->get('/profile')->assertInertia(fn (AssertableInertia $page) => $page->component('Profile', false)->has('addresses', 0));
    $this->putJson("/addresses/{$id}", $this->address)->assertNotFound();
    $this->patchJson("/addresses/{$id}/default")->assertNotFound();
    $this->deleteJson("/addresses/{$id}")->assertNotFound();
    $this->post('/bookings', [...$this->visit, 'address_id' => $id])->assertSessionHasErrors('address_id');
    $this->assertDatabaseCount('bookings', 0);
});

it('requires an address and snapshots it for a visit even after editing and deleting it', function (): void {
    $this->actingAs($this->owner)->post('/bookings', $this->visit)->assertSessionHasErrors('address_id');
    $id = $this->postJson('/addresses', $this->address)->json('address.id');
    $this->post('/bookings', [...$this->visit, 'address_id' => $id, 'total_price' => 1])->assertRedirect('/dashboard');
    $this->putJson("/addresses/{$id}", [...$this->address, 'line1' => 'New house'])->assertOk();
    $this->deleteJson("/addresses/{$id}")->assertOk();
    $this->assertDatabaseHas('bookings', ['user_id' => $this->owner->id, 'total_price' => 600, 'visit_address' => '123 Main Street, Poblacion, Talibon, Bohol, 6325', 'latitude' => 10.149, 'longitude' => 124.326]);
});

it('sends checkout without a selection back to services', function (): void {
    $this->actingAs($this->owner)->get('/checkout')->assertRedirect('/services');
});

it('accepts wallet payment methods', function (): void {
    $id = DB::table('addresses')->insertGetId(['user_id' => $this->owner->id, 'label' => 'Home', 'line1' => '1 Lane', 'barangay' => 'Poblacion', 'city' => 'Talibon', 'province' => 'Bohol', 'is_default' => 1, 'created_at' => now(), 'updated_at' => now()]);
    foreach (['PayPal', 'Google Pay', 'Apple Pay'] as $index => $method) {
        $this->actingAs($this->owner)->post('/bookings', [...$this->visit, 'time' => ['09:00', '10:00', '11:00'][$index], 'address_id' => $id, 'payment_method' => $method])->assertSessionHasNoErrors();
    }
    expect(DB::table('payments')->where('payment_status', 'Paid')->whereIn('payment_method', ['PayPal', 'Google Pay', 'Apple Pay'])->count())->toBe(3);
});

it('simulates a card payment and keeps only the brand and last four digits', function (): void {
    $id = DB::table('addresses')->insertGetId(['user_id' => $this->owner->id, 'label' => 'Home', 'line1' => '1 Lane', 'barangay' => 'Poblacion', 'city' => 'Talibon', 'province' => 'Bohol', 'is_default' => 1, 'created_at' => now(), 'updated_at' => now()]);
    $card = ['card_brand' => 'Visa', 'card_last4' => '4242', 'billing_line1' => '1 Lane', 'billing_city' => 'Talibon', 'billing_province' => 'Bohol', 'billing_postal' => '6325', 'billing_country' => 'Philippines'];
    $this->actingAs($this->owner)->post('/bookings', [...$this->visit, 'address_id' => $id, 'payment_method' => 'Card'])->assertSessionHasErrors(['card_brand', 'card_last4', 'billing_line1']);
    $this->post('/bookings', [...$this->visit, ...$card, 'address_id' => $id, 'payment_method' => 'Card'])->assertSessionHasNoErrors();
    $this->assertDatabaseHas('payments', ['payment_method' => 'Card', 'payment_status' => 'Paid', 'card_brand' => 'Visa', 'card_last4' => '4242']);
});

it('stores and removes a profile photo', function (): void {
    Storage::fake('local');
    $this->actingAs($this->owner)->post('/profile/avatar', ['avatar' => UploadedFile::fake()->image('me.jpg', 300, 300)])->assertRedirect();
    $path = DB::table('users')->where('id', $this->owner->id)->value('avatar');
    Storage::disk('local')->assertExists($path);
    $this->get('/profile/avatar')->assertOk();
    $this->post('/profile/avatar', ['avatar' => UploadedFile::fake()->createWithContent('x.jpg', '<script>')])->assertSessionHasErrors('avatar');
    $this->delete('/profile/avatar')->assertRedirect();
    Storage::disk('local')->assertMissing($path);
});

it('replaces the old book page with checkout and keeps selected service links', function (): void {
    $this->actingAs($this->owner)->get('/book?service=4')->assertRedirect('/checkout?service=4');
    $this->get('/checkout?service=4')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->component('Checkout', false)->has('addresses', 0)->has('services', 12));
});

it('rejects unconnected online methods and payment status supplied by the browser', function (): void {
    $id = $this->actingAs($this->owner)->postJson('/addresses', $this->address)->json('address.id');
    $this->post('/bookings', [...$this->visit, 'address_id' => $id, 'payment_method' => 'Bitcoin'])->assertSessionHasErrors('payment_method');
    $this->assertDatabaseCount('bookings', 0);
    $this->post('/bookings', [...$this->visit, 'address_id' => $id, 'payment_status' => 'Paid'])->assertRedirect('/dashboard');
    $this->assertDatabaseHas('payments', ['payment_status' => 'Pending']);
});

it('limits saved addresses and protects address endpoints from guests', function (): void {
    $this->postJson('/addresses', $this->address)->assertUnauthorized();
    $this->actingAs($this->owner);
    for ($index = 0; $index < 10; $index++) {
        $this->postJson('/addresses', [...$this->address, 'label' => "House {$index}"])->assertOk();
    }
    $this->postJson('/addresses', $this->address)->assertUnprocessable()->assertJsonValidationErrors('address');
    $this->assertDatabaseCount('addresses', 10);
});

it('saves, replaces and removes reusable billing details', function (): void {
    $card = ['card_holder' => 'Test Owner', 'card_brand' => 'Visa', 'card_last4' => '4242', 'card_expiry' => '12 / 40', 'billing_line1' => '1 Lane', 'billing_city' => 'Talibon', 'billing_province' => 'Bohol', 'billing_postal' => '6325', 'billing_country' => 'Philippines'];
    $this->actingAs($this->owner)->put('/profile/card', $card)->assertRedirect();
    $this->assertDatabaseHas('saved_cards', ['user_id' => $this->owner->id, 'last4' => '4242', 'expiry' => '12/40']);
    $this->put('/profile/card', [...$card, 'card_brand' => 'Mastercard', 'card_last4' => '5454'])->assertRedirect();
    expect(DB::table('saved_cards')->count())->toBe(1);
    $this->put('/profile/card', [...$card, 'card_expiry' => '01 / 20'])->assertSessionHasErrors('card_expiry');
    $this->delete('/profile/card')->assertRedirect();
    expect(DB::table('saved_cards')->count())->toBe(0);
});
