<?php

use App\Models\Admin;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia;

beforeEach(function (): void {
    $this->owner = User::create(['first_name' => 'Auth', 'last_name' => 'Owner', 'email' => 'auth-owner@example.test', 'phone' => '09123456789', 'address' => '', 'pw_hash' => Hash::make('Password1!')]);
    $this->signup = ['first_name' => 'New', 'last_name' => 'Owner', 'email' => 'auth-new@example.test', 'phone' => '09987654321', 'password' => 'Password1!', 'password_confirmation' => 'Password1!'];
});

it('reports an unknown email beside the email field', function (): void {
    $this->post('/login', ['email' => 'missing@example.test', 'password' => 'Password1!'])->assertSessionHasErrors(['email' => 'No account found with this email.']);
    $this->assertGuest('web');
});

it('reports an incorrect password beside the password field', function (): void {
    $this->post('/login', ['email' => $this->owner->email, 'password' => 'WrongPassword1!'])->assertSessionHasErrors(['password' => 'Incorrect password.']);
    $this->assertGuest('web');
});

it('rejects an already registered phone without creating another user', function (): void {
    $this->post('/register', [...$this->signup, 'phone' => $this->owner->phone])->assertSessionHasErrors(['phone' => 'This phone number is already registered.']);
    $this->assertDatabaseCount('users', 1);
    $this->assertGuest('web');
});

it('rejects an already registered email without creating another user', function (): void {
    $this->post('/register', [...$this->signup, 'email' => $this->owner->email])->assertSessionHasErrors(['email' => 'This email is already registered.']);
    $this->assertDatabaseCount('users', 1);
});

it('signs in after registration and exposes the new authenticated state', function (): void {
    $this->post('/register', $this->signup)->assertRedirect('/dashboard');
    $new = User::where('email', $this->signup['email'])->firstOrFail();
    $this->assertAuthenticatedAs($new, 'web');
    $this->get('/dashboard')->assertInertia(fn (AssertableInertia $page) => $page->component('Dashboard', false)->where('auth.user.id', $new->id));
    expect($new->address)->toBe('');
});

it('honors an intended booking destination after login', function (): void {
    $this->get('/book')->assertRedirect('/login');
    $this->post('/login', ['email' => strtoupper($this->owner->email), 'password' => 'Password1!'])->assertRedirect('/book');
    $this->assertAuthenticatedAs($this->owner, 'web');
});

it('clears both guards and exposes guest state after logout', function (): void {
    $staff = Admin::create(['email' => 'auth-staff@example.test', 'pw_hash' => Hash::make('Password1!')]);
    Auth::guard('web')->login($this->owner);
    Auth::guard('admin')->login($staff);
    $this->post('/logout')->assertRedirect('/');
    $this->assertGuest('web');
    $this->assertGuest('admin');
    $this->get('/')->assertInertia(fn (AssertableInertia $page) => $page->component('Home', false)->where('auth.user', null)->where('auth.admin', false));
});

it('redirects authenticated customers away from login and signup', function (): void {
    $this->actingAs($this->owner)->get('/login')->assertRedirect('/dashboard');
    $this->get('/register')->assertRedirect('/dashboard');
});

it('includes fresh auth state even in a partial homepage response', function (): void {
    $this->actingAs($this->owner)->withHeaders([
        'X-Inertia' => 'true',
        'X-Inertia-Version' => hash_file('sha256', public_path('assets/manifest.json')),
        'X-Inertia-Partial-Component' => 'Home',
        'X-Inertia-Partial-Data' => 'services',
    ])->get('/')->assertOk()->assertJsonPath('props.auth.user.id', $this->owner->id);
});


it('uses fresh server navigation for Inertia login and logout', function (): void {
    $this->withHeaders(['X-Inertia' => 'true'])->post('/login', ['email' => $this->owner->email, 'password' => 'Password1!'])->assertStatus(409)->assertHeader('X-Inertia-Location', url('/dashboard'));
    $this->assertAuthenticatedAs($this->owner, 'web');
    $this->post('/logout')->assertStatus(409)->assertHeader('X-Inertia-Location', url('/'));
    $this->assertGuest('web');
});

it('uses fresh server navigation for Inertia signup', function (): void {
    $this->withHeaders(['X-Inertia' => 'true'])->post('/register', $this->signup)->assertStatus(409)->assertHeader('X-Inertia-Location', url('/dashboard'));
    $this->assertAuthenticated('web');
});

it('does not cache session state or require history encryption', function (): void {
    $this->get('/')->assertHeader('Cache-Control', 'max-age=0, no-store, private');
    expect(config('inertia.history.encrypt'))->toBeFalse();
});


it('rate limits one account without blocking a different account', function (): void {
    for ($i = 0; $i < 10; $i++) {
        $this->post('/login', ['email' => 'missing-one@example.test', 'password' => 'WrongPassword1!']);
    }
    $this->post('/login', ['email' => 'missing-one@example.test', 'password' => 'WrongPassword1!'])->assertStatus(429);
    $this->post('/login', ['email' => 'missing-two@example.test', 'password' => 'WrongPassword1!'])->assertSessionHasErrors(['email' => 'No account found with this email.']);
});
