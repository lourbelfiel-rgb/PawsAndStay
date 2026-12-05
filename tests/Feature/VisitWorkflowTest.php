<?php

use App\Models\Admin;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia;

beforeEach(function (): void {
    $this->owner = User::create(['first_name' => 'Visit', 'last_name' => 'Owner', 'email' => 'visits@example.test', 'phone' => '09123456789', 'address' => '', 'pw_hash' => Hash::make('Password1!')]);
    $this->staff = Admin::create(['email' => 'visit-staff@example.test', 'pw_hash' => Hash::make('Password1!')]);
    $address = DB::table('addresses')->insertGetId(['user_id' => $this->owner->id, 'label' => 'Home', 'line1' => '123 Main Street', 'city' => 'Talibon', 'province' => 'Bohol', 'is_default' => true]);
    $this->payload = ['services' => [1, 4, 5], 'date' => today()->addDay()->toDateString(), 'time' => '10:00', 'address_id' => $address, 'payment_method' => 'Cash'];
    $this->actingAs($this->owner)->post('/bookings', $this->payload)->assertRedirect('/dashboard');
    $this->visit = DB::table('bookings')->first();
    $this->items = DB::table('booking_services')->where('booking_id', $this->visit->id)->orderBy('id')->get();
});

it('books three services in one visit with server prices and shared scheduling', function (): void {
    $this->assertDatabaseHas('bookings', ['id' => $this->visit->id, 'total_price' => 1750, 'time' => '10:00']);
    $this->assertDatabaseCount('booking_services', 3);
    $this->assertDatabaseCount('booking_slots', 1);
    $this->assertDatabaseHas('payments', ['booking_id' => $this->visit->id, 'amount' => 1750]);
    $this->get('/dashboard')->assertInertia(fn (AssertableInertia $page) => $page->component('Dashboard', false)->has('bookings.0.services', 3)->where('bookings.0.can_cancel', true)->where('bookings.0.can_reschedule', true)->where('bookings.0.can_refund', false)->where('bookings.0.services.0.status', 'Pending'));
});

it('supports separate bookings for different start times', function (): void {
    $this->post('/bookings', [...$this->payload, 'time' => '11:00'])->assertRedirect('/dashboard');
    $this->assertDatabaseCount('bookings', 2);
    $this->assertDatabaseCount('booking_services', 6);
    $this->assertDatabaseCount('booking_slots', 2);
});

it('tracks each service and completes the visit only when all three finish', function (): void {
    $id = $this->visit->id;
    $this->actingAs($this->staff, 'admin')->patch("/admin/bookings/{$id}", ['status' => 'Confirmed', 'payment_status' => 'Pending'])->assertRedirect();
    foreach ($this->items as $index => $item) {
        $this->patch("/admin/bookings/{$id}/services/{$item->id}", ['status' => 'In progress'])->assertRedirect();
        $this->patch("/admin/bookings/{$id}/services/{$item->id}", ['status' => 'Completed'])->assertRedirect();
        $this->assertDatabaseHas('bookings', ['id' => $id, 'status' => $index === 2 ? 'Completed' : 'In progress']);
        expect(DB::table('booking_slots')->count())->toBe($index === 2 ? 0 : 1);
    }
    $this->assertDatabaseCount('payments', 1);
    expect(DB::table('bookings')->where('id', $id)->value('started_at'))->not->toBeNull();
    expect(DB::table('bookings')->where('id', $id)->value('completed_at'))->not->toBeNull();
    $this->actingAs($this->owner)->get('/dashboard')->assertInertia(fn (AssertableInertia $page) => $page->where('bookings.0.can_cancel', false)->where('bookings.0.can_reschedule', false)->where('bookings.0.services.2.status', 'Completed'));
});

it('requires confirmation and a started service before completion', function (): void {
    $id = $this->visit->id;
    $item = $this->items[0]->id;
    $this->actingAs($this->staff, 'admin')->patch("/admin/bookings/{$id}/services/{$item}", ['status' => 'In progress'])->assertSessionHasErrors('status');
    $this->patch("/admin/bookings/{$id}", ['status' => 'Confirmed', 'payment_status' => 'Pending']);
    $this->patch("/admin/bookings/{$id}/services/{$item}", ['status' => 'Completed'])->assertSessionHasErrors('status');
    $this->assertDatabaseHas('booking_services', ['id' => $item, 'status' => 'Scheduled']);
});

it('cancels unpaid visits and closes their payment record without creating a refund', function (): void {
    $id = $this->visit->id;
    $this->post("/bookings/{$id}/cancel", ['reason' => 'Changed plans'])->assertRedirect();
    $this->assertDatabaseHas('bookings', ['id' => $id, 'status' => 'Cancelled', 'cancellation_reason' => 'Changed plans', 'payment_status' => 'Cancelled']);
    $this->assertDatabaseHas('payments', ['booking_id' => $id, 'payment_status' => 'Cancelled']);
    $this->assertDatabaseCount('refunds', 0);
    $this->assertDatabaseCount('booking_slots', 0);
});

it('cancels a paid visit and requests its full refund atomically', function (): void {
    $id = $this->visit->id;
    $this->actingAs($this->staff, 'admin')->patch("/admin/bookings/{$id}", ['status' => 'Confirmed', 'payment_status' => 'Paid']);
    $this->actingAs($this->owner)->post("/bookings/{$id}/cancel", ['request_refund' => true])->assertSessionHasErrors('reason');
    $this->assertDatabaseHas('bookings', ['id' => $id, 'status' => 'Confirmed']);
    $this->post("/bookings/{$id}/cancel", ['reason' => 'Travel cancelled', 'request_refund' => true, 'refund_amount' => 1])->assertRedirect();
    $this->assertDatabaseHas('bookings', ['id' => $id, 'status' => 'Cancelled', 'payment_status' => 'Paid']);
    $this->assertDatabaseHas('refunds', ['booking_id' => $id, 'refund_amount' => 1750, 'status' => 'Pending']);
    $this->assertDatabaseCount('booking_slots', 0);
    $this->post("/bookings/{$id}/refund", ['reason' => 'Duplicate'])->assertConflict();
    $this->assertDatabaseCount('refunds', 1);
    $this->get('/dashboard')->assertInertia(fn (AssertableInertia $page) => $page->where('bookings.0.can_refund', false)->where('bookings.0.paid_amount', 1750)->where('bookings.0.refund.status', 'Pending'));
});

it('keeps refund eligibility after a paid cancellation without a refund request', function (): void {
    $id = $this->visit->id;
    $this->actingAs($this->staff, 'admin')->patch("/admin/bookings/{$id}", ['status' => 'Confirmed', 'payment_status' => 'Confirmed']);
    $this->actingAs($this->owner)->post("/bookings/{$id}/cancel")->assertRedirect();
    $this->get('/dashboard')->assertInertia(fn (AssertableInertia $page) => $page->where('bookings.0.can_refund', true));
    $this->post("/bookings/{$id}/refund", ['reason' => 'Please refund the cancelled visit'])->assertRedirect();
    $this->assertDatabaseHas('refunds', ['booking_id' => $id, 'status' => 'Pending', 'refund_amount' => 1750]);
});

it('does not cancel an unpaid visit when an invalid refund is requested', function (): void {
    $id = $this->visit->id;
    $this->post("/bookings/{$id}/cancel", ['reason' => 'Invalid refund', 'request_refund' => true])->assertConflict();
    $this->assertDatabaseHas('bookings', ['id' => $id, 'status' => 'Pending Confirmation']);
    $this->assertDatabaseCount('booking_slots', 1);
    $this->assertDatabaseCount('refunds', 0);
});

it('records a manual cash refund through review and processing without a second payout request', function (): void {
    $id = $this->visit->id;
    $this->actingAs($this->staff, 'admin')->patch("/admin/bookings/{$id}", ['status' => 'Confirmed', 'payment_status' => 'Paid']);
    $this->actingAs($this->owner)->post("/bookings/{$id}/cancel", ['reason' => 'Cancelled', 'request_refund' => true]);
    $refund = DB::table('refunds')->value('id');
    $this->actingAs($this->staff, 'admin')->patch("/admin/refunds/{$refund}", ['status' => 'Refunded'])->assertSessionHasErrors('status');
    foreach (['Accepted', 'Processing', 'Refunded'] as $status) {
        $this->patch("/admin/refunds/{$refund}", ['status' => $status, 'admin_note' => 'Processed manually'])->assertRedirect();
    }
    $this->assertDatabaseHas('bookings', ['id' => $id, 'payment_status' => 'Refunded']);
    $this->assertDatabaseHas('payments', ['booking_id' => $id, 'payment_status' => 'Refunded']);
    $this->actingAs($this->owner)->post("/bookings/{$id}/refund", ['reason' => 'Another refund'])->assertConflict();
});

it('blocks cancellation rescheduling and cancellation refunds once a service starts', function (): void {
    $id = $this->visit->id;
    $item = $this->items[0]->id;
    $this->actingAs($this->staff, 'admin')->patch("/admin/bookings/{$id}", ['status' => 'Confirmed', 'payment_status' => 'Paid']);
    $this->patch("/admin/bookings/{$id}/services/{$item}", ['status' => 'In progress']);
    $this->actingAs($this->owner)->post("/bookings/{$id}/cancel")->assertConflict();
    $this->put("/bookings/{$id}/schedule", ['date' => today()->addDays(2)->toDateString(), 'time' => '11:00'])->assertConflict();
    $this->post("/bookings/{$id}/refund", ['reason' => 'Started visit'])->assertConflict();
    $this->assertDatabaseCount('booking_slots', 1);
    $this->assertDatabaseCount('refunds', 0);
});

it('reschedules all services together and keeps their address prices and payment', function (): void {
    $id = $this->visit->id;
    $this->actingAs($this->staff, 'admin')->patch("/admin/bookings/{$id}", ['status' => 'Confirmed', 'payment_status' => 'Paid']);
    $date = today()->addDays(2)->toDateString();
    $this->actingAs($this->owner)->put("/bookings/{$id}/schedule", ['date' => $date, 'time' => '11:30', 'total_price' => 1])->assertRedirect();
    $this->assertDatabaseHas('bookings', ['id' => $id, 'date' => $date, 'time' => '11:30', 'status' => 'Pending Confirmation', 'confirmed_at' => null, 'total_price' => 1750, 'payment_status' => 'Paid', 'visit_address' => '123 Main Street, Talibon, Bohol']);
    expect(DB::table('booking_services')->where('booking_id', $id)->pluck('status')->unique()->all())->toBe(['Pending']);
    $this->assertDatabaseHas('booking_slots', ['booking_id' => $id, 'date' => $date, 'time' => '11:30']);
    $this->assertDatabaseMissing('booking_slots', ['date' => $this->visit->date, 'time' => '10:00']);
    $this->assertDatabaseCount('payments', 1);
    $this->get("/availability?date={$date}&booking={$id}")->assertJsonPath('bookedTimes', []);
    $this->get("/availability?date={$date}")->assertJsonPath('bookedTimes', ['11:30']);
});

it('rolls back a conflicting reschedule and preserves the original slot and confirmation', function (): void {
    $id = $this->visit->id;
    $this->post('/bookings', [...$this->payload, 'time' => '11:00']);
    $this->actingAs($this->staff, 'admin')->patch("/admin/bookings/{$id}", ['status' => 'Confirmed', 'payment_status' => 'Pending']);
    $this->actingAs($this->owner)->put("/bookings/{$id}/schedule", ['date' => $this->visit->date, 'time' => '11:00'])->assertSessionHasErrors('time');
    $this->assertDatabaseHas('bookings', ['id' => $id, 'time' => '10:00', 'status' => 'Confirmed']);
    $this->assertDatabaseHas('booking_slots', ['booking_id' => $id, 'time' => '10:00']);
    $this->assertDatabaseCount('booking_slots', 2);
    $this->put("/bookings/{$id}/schedule", ['date' => $this->visit->date, 'time' => '10:00'])->assertSessionHas('message', 'Schedule unchanged.');
    $this->assertDatabaseHas('bookings', ['id' => $id, 'status' => 'Confirmed']);
});

it('validates future schedules and thirty-minute start times', function (): void {
    $id = $this->visit->id;
    $this->put("/bookings/{$id}/schedule", ['date' => today()->subDay()->toDateString(), 'time' => '10:15'])->assertSessionHasErrors(['date', 'time']);
    $this->post('/bookings', [...$this->payload, 'time' => '12:15'])->assertSessionHasErrors('time');
    $this->travelTo(today()->setHour(10));
    $this->put("/bookings/{$id}/schedule", ['date' => today()->toDateString(), 'time' => '10:00'])->assertSessionHasErrors('time');
});

it('protects customer actions calendar exports and individual staff service updates', function (): void {
    $id = $this->visit->id;
    $other = User::create(['first_name' => 'Other', 'last_name' => 'Owner', 'email' => 'other-visits@example.test', 'phone' => '09987654321', 'address' => '', 'pw_hash' => Hash::make('Password1!')]);
    $this->actingAs($other)->post("/bookings/{$id}/cancel")->assertNotFound();
    $this->post("/bookings/{$id}/refund", ['reason' => 'Not mine'])->assertNotFound();
    $this->put("/bookings/{$id}/schedule", ['date' => $this->visit->date, 'time' => '12:00'])->assertNotFound();
    $this->get("/bookings/{$id}/calendar")->assertNotFound();
    $this->get("/availability?date={$this->visit->date}&booking={$id}")->assertNotFound();
    $this->patch("/admin/bookings/{$id}/services/{$this->items[0]->id}", ['status' => 'In progress'])->assertRedirect('/admin/login');
    $this->actingAs($this->owner)->post('/bookings', [...$this->payload, 'time' => '11:00']);
    $second = DB::table('booking_services')->where('booking_id', '!=', $id)->value('id');
    $this->actingAs($this->staff, 'admin')->patch("/admin/bookings/{$id}/services/{$second}", ['status' => 'In progress'])->assertNotFound();
});

it('exports a private calendar event at the Philippine appointment time with safe UTF-8 folding', function (): void {
    $id = $this->visit->id;
    DB::table('bookings')->where('id', $id)->update(['visit_address' => str_repeat('Ñ', 90).", Talibon\r\nATTENDEE:injected"]);
    $response = $this->get("/bookings/{$id}/calendar")->assertOk()->assertHeader('Content-Type', 'text/calendar; charset=utf-8');
    $text = $response->getContent();
    $unfolded = str_replace("\r\n ", '', $text);
    expect($unfolded)->toContain('DTSTART:'.str_replace('-', '', $this->visit->date).'T020000Z', 'SUMMARY:Paws & Stay: Home Safety Audit', 'STATUS:TENTATIVE');
    expect($text)->not->toContain("\r\nATTENDEE:");
    foreach (explode("\r\n", $text) as $line) {
        expect(strlen($line))->toBeLessThanOrEqual(75);
        expect(mb_check_encoding($line, 'UTF-8'))->toBeTrue();
    }
});

it('prevents reopening a cancelled visit and clearing a paid payment record', function (): void {
    $id = $this->visit->id;
    $this->actingAs($this->staff, 'admin')->patch("/admin/bookings/{$id}", ['status' => 'Confirmed', 'payment_status' => 'Paid']);
    $this->patch("/admin/bookings/{$id}", ['status' => 'Confirmed', 'payment_status' => 'Pending'])->assertSessionHasErrors('payment_status');
    $this->actingAs($this->owner)->post("/bookings/{$id}/cancel");
    $this->actingAs($this->staff, 'admin')->patch("/admin/bookings/{$id}", ['status' => 'Confirmed', 'payment_status' => 'Paid'])->assertSessionHasErrors('status');
    $this->assertDatabaseHas('payments', ['booking_id' => $id, 'payment_status' => 'Paid']);
});
