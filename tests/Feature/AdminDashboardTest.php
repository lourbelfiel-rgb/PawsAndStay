<?php

use App\Models\Admin;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia;

beforeEach(function (): void {
    $this->owner = User::create(['first_name' => 'Dash', 'last_name' => 'Owner', 'email' => 'dash@example.test', 'phone' => '09123456789', 'address' => '', 'pw_hash' => Hash::make('Password1!')]);
    $this->staff = Admin::create(['email' => 'dash-staff@example.test', 'pw_hash' => Hash::make('Password1!')]);
    $address = DB::table('addresses')->insertGetId(['user_id' => $this->owner->id, 'label' => 'Home', 'line1' => '1 Main Street', 'city' => 'Talibon', 'province' => 'Bohol', 'latitude' => 10.149, 'longitude' => 124.326, 'is_default' => true]);
    $this->actingAs($this->owner)->post('/bookings', ['services' => [1], 'date' => today()->addDay()->toDateString(), 'time' => '10:00', 'address_id' => $address, 'payment_method' => 'GCash'])->assertRedirect('/dashboard');
    $this->visit = DB::table('bookings')->first();
});

it('shows the booking detail page to staff only', function (): void {
    $this->get("/admin/bookings/{$this->visit->id}")->assertRedirect();
    $this->actingAs($this->staff, 'admin')->get("/admin/bookings/{$this->visit->id}")->assertInertia(fn (AssertableInertia $page) => $page->component('AdminBooking', false)->where('booking.id', $this->visit->id)->where('booking.can_admin_refund', true)->has('refunds', 0));
});

it('lets staff start a refund and walk it to sent', function (): void {
    $this->actingAs($this->staff, 'admin')->post("/admin/bookings/{$this->visit->id}/refunds", ['reason' => 'Staff unavailable', 'cancel_visit' => true])->assertSessionHasNoErrors();
    $refund = DB::table('refunds')->first();
    expect($refund->status)->toBe('Accepted')->and($refund->initiated_by)->toBe('admin')->and($refund->refund_amount)->toBe(DB::table('payments')->first()->amount);
    $this->assertDatabaseHas('bookings', ['id' => $this->visit->id, 'status' => 'Cancelled']);
    $this->post("/admin/bookings/{$this->visit->id}/refunds", ['reason' => 'Again'])->assertSessionHasErrors('reason');
    $this->patch("/admin/refunds/{$refund->id}", ['status' => 'Processing'])->assertSessionHasNoErrors();
    $this->patch("/admin/refunds/{$refund->id}", ['status' => 'Refunded'])->assertSessionHasNoErrors();
    $this->assertDatabaseHas('payments', ['booking_id' => $this->visit->id, 'payment_status' => 'Refunded']);
});

it('allows a goodwill refund after the visit has been completed', function (): void {
    $this->actingAs($this->staff, 'admin')->patch("/admin/bookings/{$this->visit->id}", ['status' => 'Confirmed', 'payment_status' => 'Paid']);
    $item = DB::table('booking_services')->first()->id;
    $this->patch("/admin/bookings/{$this->visit->id}/services/{$item}", ['status' => 'In progress']);
    $this->patch("/admin/bookings/{$this->visit->id}/services/{$item}", ['status' => 'Completed']);
    $this->post("/admin/bookings/{$this->visit->id}/refunds", ['reason' => 'Service complaint'])->assertSessionHasNoErrors();
    $refund = DB::table('refunds')->first();
    $this->patch("/admin/refunds/{$refund->id}", ['status' => 'Processing'])->assertSessionHasNoErrors();
    $this->patch("/admin/refunds/{$refund->id}", ['status' => 'Refunded'])->assertSessionHasNoErrors();
    $this->assertDatabaseHas('bookings', ['id' => $this->visit->id, 'status' => 'Completed', 'payment_status' => 'Refunded']);
});

it('rejects refunds for unpaid visits', function (): void {
    $address = DB::table('addresses')->first()->id;
    $this->actingAs($this->owner)->post('/bookings', ['services' => [1], 'date' => today()->addDays(2)->toDateString(), 'time' => '11:00', 'address_id' => $address, 'payment_method' => 'Cash']);
    $id = DB::table('bookings')->orderByDesc('id')->first()->id;
    $this->actingAs($this->staff, 'admin')->post("/admin/bookings/{$id}/refunds", ['reason' => 'No payment'])->assertSessionHasErrors('reason');
});
