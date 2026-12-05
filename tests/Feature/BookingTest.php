<?php

use App\Models\Admin;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

beforeEach(function (): void {
    $this->user = User::create(['first_name' => 'Test', 'last_name' => 'Owner', 'email' => 'owner@example.test', 'phone' => '09123456789', 'address' => 'Talibon', 'pw_hash' => Hash::make('Password1!')]);
    $address = DB::table('addresses')->insertGetId(['user_id' => $this->user->id, 'label' => 'Home', 'line1' => '123 Main Street', 'city' => 'Talibon', 'province' => 'Bohol', 'is_default' => true]);
    $this->payload = ['services' => [1, 4], 'date' => today()->addDay()->toDateString(), 'time' => '10:00', 'notes' => '', 'payment_method' => 'Cash', 'address_id' => $address];
});

it('renders real services through Inertia', function (): void {
    $this->get('/')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->component('Home', false)->has('services', 12));
});

it('requires authentication to book and protects administration', function (): void {
    $this->post('/bookings', $this->payload)->assertRedirect('/login');
    $this->actingAs($this->user)->get('/admin')->assertRedirect('/admin/login');
});

it('preserves legacy bcrypt authentication and remembers login', function (): void {
    $this->post('/login', ['email' => $this->user->email, 'password' => 'Password1!', 'remember' => true])->assertRedirect('/dashboard');
    $this->assertAuthenticatedAs($this->user);
    expect($this->user->fresh()->remember_token)->not->toBeNull();
});

it('validates registration and hashes passwords', function (): void {
    $this->post('/register', ['email' => 'invalid'])->assertSessionHasErrors(['first_name', 'password']);
    $this->post('/register', ['first_name' => 'New', 'last_name' => 'Owner', 'email' => 'new@example.test', 'phone' => '09987654321', 'password' => 'StrongPass1!', 'password_confirmation' => 'StrongPass1!'])->assertRedirect('/dashboard');
    expect(Hash::check('StrongPass1!', User::where('email', 'new@example.test')->first()->pw_hash))->toBeTrue();
    $this->assertDatabaseHas('users', ['email' => 'new@example.test', 'address' => '']);
    $this->assertAuthenticatedAs(User::where('email', 'new@example.test')->first());
});

it('uses server prices and atomically prevents double booking', function (): void {
    $this->actingAs($this->user)->post('/bookings', [...$this->payload, 'total_price' => 1])->assertRedirect('/dashboard');
    $this->assertDatabaseHas('bookings', ['total_price' => 1400]);
    $this->assertDatabaseHas('payments', ['amount' => 1400]);
    $this->post('/bookings', $this->payload)->assertSessionHasErrors('time');
    $this->assertDatabaseCount('bookings', 1);
    $this->assertDatabaseCount('payments', 1);
    $this->assertDatabaseCount('booking_services', 2);
});

it('validates dates services and opening hours', function (): void {
    $this->actingAs($this->user)->post('/bookings', [...$this->payload, 'date' => '2026-02-30', 'time' => '07:00', 'services' => [999]])->assertSessionHasErrors(['date', 'time', 'services.0']);
    $this->assertDatabaseCount('bookings', 0);
});

it('cancels owned bookings and frees their slot', function (): void {
    $this->actingAs($this->user)->post('/bookings', $this->payload);
    $id = DB::table('bookings')->value('id');
    $this->post("/bookings/{$id}/cancel")->assertRedirect();
    $this->assertDatabaseHas('bookings', ['id' => $id, 'status' => 'Cancelled']);
    $this->assertDatabaseCount('booking_slots', 0);
    $this->post('/bookings', $this->payload)->assertRedirect('/dashboard');
});

it('does not allow another customer to cancel or download receipts', function (): void {
    $this->actingAs($this->user)->post('/bookings', $this->payload);
    $id = DB::table('bookings')->value('id');
    $other = User::create(['first_name' => 'Other', 'last_name' => 'Owner', 'email' => 'other@example.test', 'phone' => '09123456789', 'address' => 'Bohol', 'pw_hash' => Hash::make('Password1!')]);
    $this->actingAs($other)->post("/bookings/{$id}/cancel")->assertNotFound();
    $this->get("/bookings/{$id}/receipt")->assertNotFound();
});

it('stores GCash receipts privately and permits owner downloads', function (): void {
    Storage::fake('local');
    $file = UploadedFile::fake()->createWithContent('receipt.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII='));
    $this->actingAs($this->user)->post('/bookings', [...$this->payload, 'payment_method' => 'GCash', 'gcash_reference' => '123456789012345', 'receipt' => $file])->assertRedirect('/dashboard');
    $booking = DB::table('bookings')->first();
    Storage::disk('local')->assertExists($booking->payment_receipt);
    expect($booking->payment_receipt)->toStartWith('receipts/');
    $this->get("/bookings/{$booking->id}/receipt")->assertDownload();
});

it('rejects spoofed receipts', function (): void {
    $this->actingAs($this->user)->post('/bookings', [...$this->payload, 'payment_method' => 'GCash', 'receipt' => UploadedFile::fake()->createWithContent('receipt.png', '<script>alert(1)</script>')])->assertSessionHasErrors('receipt');
});

it('runs the refund state machine and updates payment and slot records', function (): void {
    $this->actingAs($this->user)->post('/bookings', $this->payload);
    $booking = DB::table('bookings')->first();
    DB::table('bookings')->where('id', $booking->id)->update(['status' => 'Confirmed', 'payment_status' => 'Paid', 'payment_method' => 'GCash']);
    DB::table('payments')->where('booking_id', $booking->id)->update(['payment_method' => 'GCash', 'payment_status' => 'Paid', 'gcash_reference' => '123456789012345']);
    $this->post("/bookings/{$booking->id}/refund", ['reason' => 'Travel cancelled'])->assertRedirect();
    $this->post("/bookings/{$booking->id}/refund", ['reason' => 'Duplicate'])->assertConflict();
    $refund = DB::table('refunds')->value('id');
    $admin = Admin::create(['email' => 'staff@example.test', 'pw_hash' => Hash::make('StrongPassword1!')]);
    $this->actingAs($admin, 'admin')->patch("/admin/refunds/{$refund}", ['status' => 'Refunded'])->assertSessionHasErrors('status');
    foreach (['Accepted', 'Processing', 'Refunded'] as $status) {
        $this->patch("/admin/refunds/{$refund}", ['status' => $status])->assertRedirect();
    }
    $this->assertDatabaseHas('payments', ['booking_id' => $booking->id, 'payment_status' => 'Refunded']);
    $this->assertDatabaseHas('bookings', ['id' => $booking->id, 'status' => 'Cancelled']);
    $this->assertDatabaseCount('booking_slots', 0);
    $this->patch("/admin/bookings/{$booking->id}", ['status' => 'Confirmed', 'payment_status' => 'Refunded'])->assertSessionHasErrors('status');
    $this->delete("/admin/bookings/{$booking->id}")->assertConflict();
});

it('rate limits login attempts', function (): void {
    for ($i = 0; $i < 10; $i++) {
        $this->post('/login', ['email' => 'nobody@example.test', 'password' => 'invalid']);
    }
    $this->post('/login', ['email' => 'nobody@example.test', 'password' => 'invalid'])->assertStatus(429);
});

it('does not collect an address during registration', function (): void {
    $this->post('/register', ['first_name' => 'New', 'last_name' => 'Owner', 'email' => 'noaddress@example.test', 'phone' => '09987654321', 'address' => 'Do not store this', 'password' => 'StrongPass1!', 'password_confirmation' => 'StrongPass1!'])->assertRedirect('/dashboard');
    $this->assertDatabaseHas('users', ['email' => 'noaddress@example.test', 'address' => '']);
});

it('preserves HTTPS for redirects behind the local tunnel', function (): void {
    $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])->withHeaders(['X-Forwarded-Proto' => 'https', 'X-Forwarded-Port' => '443'])->get('http://localhost/book')->assertRedirect('https://localhost/login');
});
