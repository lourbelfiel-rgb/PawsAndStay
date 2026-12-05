<?php

use App\Models\Admin;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia;

beforeEach(function (): void {
    $this->owner = User::create(['first_name' => 'Over', 'last_name' => 'Time', 'email' => 'over@example.test', 'phone' => '09123456789', 'address' => '', 'pw_hash' => Hash::make('Password1!')]);
    $this->staff = Admin::create(['email' => 'over-staff@example.test', 'pw_hash' => Hash::make('Password1!')]);
    $address = DB::table('addresses')->insertGetId(['user_id' => $this->owner->id, 'label' => 'Home', 'line1' => '1 Main', 'city' => 'Talibon', 'province' => 'Bohol', 'is_default' => true]);
    DB::table('services')->where('id', 1)->update(['included_minutes' => 30, 'overtime_rate' => 100]);
    $this->actingAs($this->owner)->post('/bookings', ['services' => [1], 'date' => today()->addDay()->toDateString(), 'time' => '10:00', 'address_id' => $address, 'payment_method' => 'Card', 'card_brand' => 'Visa', 'card_last4' => '4242', 'billing_line1' => '1 Main', 'billing_city' => 'Talibon', 'billing_province' => 'Bohol', 'billing_country' => 'Philippines'])->assertRedirect('/dashboard');
    $this->visit = DB::table('bookings')->first();
    $this->item = DB::table('booking_services')->first();
});

function runVisit(object $test, int $minutes): void
{
    $id = $test->visit->id;
    $test->actingAs($test->staff, 'admin')->patch("/admin/bookings/{$id}", ['status' => 'Confirmed', 'payment_status' => 'Paid'])->assertRedirect();
    $test->patch("/admin/bookings/{$id}/services/{$test->item->id}", ['status' => 'In progress'])->assertRedirect();
    DB::table('booking_services')->where('id', $test->item->id)->update(['started_at' => now()->utc()->subMinutes($minutes)]);
    $test->patch("/admin/bookings/{$id}/services/{$test->item->id}", ['status' => 'Completed'])->assertRedirect();
}

it('snapshots included time and overtime rate when booking', function (): void {
    $this->assertDatabaseHas('booking_services', ['id' => $this->item->id, 'included_minutes' => 30, 'overtime_rate' => 100]);
});

it('adds no overtime when the service finishes within its included time', function (): void {
    runVisit($this, 25);
    $this->assertDatabaseHas('payments', ['booking_id' => $this->visit->id, 'extra_amount' => 0]);
});

it('charges each started 30 minutes past the included time', function (): void {
    runVisit($this, 50);
    $this->assertDatabaseHas('booking_services', ['id' => $this->item->id, 'overtime_minutes' => 20, 'overtime_amount' => 100]);
    $this->assertDatabaseHas('payments', ['booking_id' => $this->visit->id, 'amount' => 250, 'extra_amount' => 100, 'payment_status' => 'Paid']);
    $this->actingAs($this->owner)->get('/dashboard')->assertInertia(fn (AssertableInertia $page) => $page->where('bookings.0.overtime_amount', 100)->where('bookings.0.overtime_paid', false));
});

it('lets staff mark overtime collected', function (): void {
    runVisit($this, 70);
    $this->post("/admin/bookings/{$this->visit->id}/overtime")->assertRedirect();
    expect(DB::table('payments')->first()->extra_paid_at)->not->toBeNull();
    $this->post("/admin/bookings/{$this->visit->id}/overtime")->assertRedirect();
});

it('rejects collecting overtime when there is none', function (): void {
    $this->actingAs($this->staff, 'admin')->post("/admin/bookings/{$this->visit->id}/overtime")->assertStatus(409);
});

it('saves included minutes and overtime rate on services', function (): void {
    $this->actingAs($this->staff, 'admin')->patch('/admin/services/1', ['name' => 'Dog Walking', 'descr' => 'Walk', 'price' => 250, 'included_minutes' => 45, 'overtime_rate' => 80, 'art' => '/images/walking.webp'])->assertRedirect();
    $this->assertDatabaseHas('services', ['id' => 1, 'included_minutes' => 45, 'overtime_rate' => 80]);
});

it('shows every payment to staff only', function (): void {
    $this->actingAs($this->owner)->get('/admin')->assertRedirect();
    $this->actingAs($this->staff, 'admin')->get('/admin')->assertInertia(fn (AssertableInertia $page) => $page->has('payments', 1)->where('payments.0.card_last4', '4242')->where('payments.0.payment_status', 'Paid'));
});

it('lets a client attach an image to chat and keeps it private', function (): void {
    Storage::fake('local');
    $this->actingAs($this->owner)->post('/chat', ['message' => '', 'attachment' => UploadedFile::fake()->image('dog.png')], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('mode', 'human')->assertJsonPath('messages.0.attachment.image', true);
    $message = DB::table('chat_messages')->whereNotNull('attachment')->first();
    Storage::disk('local')->assertExists($message->attachment);
    $this->get("/chat/attachments/{$message->id}")->assertOk();
    $other = User::create(['first_name' => 'No', 'last_name' => 'Peek', 'email' => 'peek@example.test', 'phone' => '09123456780', 'address' => '', 'pw_hash' => Hash::make('Password1!')]);
    $this->actingAs($other)->get("/chat/attachments/{$message->id}")->assertNotFound();
    $this->actingAs($this->staff, 'admin')->get("/admin/chats/attachments/{$message->id}")->assertOk();
});

it('rejects unsupported chat files and lets staff attach a PDF', function (): void {
    Storage::fake('local');
    $this->actingAs($this->owner)->postJson('/chat', ['message' => 'hi', 'attachment' => UploadedFile::fake()->create('run.exe', 10)])->assertUnprocessable();
    $this->postJson('/chat', ['message' => 'Get me through support'])->assertOk();
    $thread = DB::table('chat_threads')->value('id');
    $this->actingAs($this->staff, 'admin')->post("/admin/chats/{$thread}", ['message' => 'Here is the guide', 'attachment' => UploadedFile::fake()->create('guide.pdf', 20, 'application/pdf')], ['Accept' => 'application/json'])->assertOk()->assertJsonFragment(['image' => false]);
});
