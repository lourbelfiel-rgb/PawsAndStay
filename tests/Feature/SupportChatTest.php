<?php

use App\Models\Admin;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

beforeEach(function (): void {
    $this->owner = User::create(['first_name' => 'Chat', 'last_name' => 'Owner', 'email' => 'chat@example.test', 'phone' => '09123456789', 'address' => '', 'pw_hash' => Hash::make('Password1!')]);
    $this->staff = Admin::create(['email' => 'chat-staff@example.test', 'pw_hash' => Hash::make('Password1!')]);
});

it('requires a signed-in client', function (): void {
    $this->postJson('/chat', ['message' => 'hello'])->assertUnauthorized();
});

it('answers keyword questions automatically', function (): void {
    $this->actingAs($this->owner)->postJson('/chat', ['message' => 'How much are your rates?'])->assertOk()->assertJsonPath('mode', 'bot')->assertJsonCount(2, 'messages');
    expect(DB::table('chat_messages')->where('sender', 'bot')->value('body'))->toContain('Dog Walking');
});

it('hands unknown questions to staff', function (): void {
    $this->actingAs($this->owner)->postJson('/chat', ['message' => 'My dog ate something strange'])->assertJsonPath('mode', 'human');
    expect(DB::table('chat_threads')->first()->staff_unread)->toBe(1);
});

it('hands over on request', function (): void {
    $this->actingAs($this->owner)->postJson('/chat', ['message' => 'Get me through support'])->assertJsonPath('mode', 'human');
});

it('lets staff reply and close', function (): void {
    $this->actingAs($this->owner)->postJson('/chat', ['message' => 'Get me through support']);
    $id = DB::table('chat_threads')->value('id');
    $this->actingAs($this->staff, 'admin')->getJson('/admin/chats')->assertJsonPath('waiting', 1);
    $this->postJson("/admin/chats/{$id}", ['message' => 'Hi, how can I help?'])->assertOk();
    $this->actingAs($this->owner)->getJson('/chat')->assertJsonPath('unread', true);
    $this->getJson('/chat?open=1')->assertJsonPath('unread', false)->assertJsonFragment(['sender' => 'staff']);
    $this->actingAs($this->staff, 'admin')->postJson("/admin/chats/{$id}/close")->assertOk();
    $this->actingAs($this->owner)->postJson('/chat', ['message' => 'hello'])->assertJsonPath('mode', 'bot');
    $this->assertDatabaseCount('chat_threads', 2);
});

it('keeps chats private to staff', function (): void {
    $this->getJson('/admin/chats')->assertUnauthorized();
});
