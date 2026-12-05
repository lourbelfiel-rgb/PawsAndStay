<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia;

beforeEach(function (): void {
    config(['app.url' => 'https://preview.tunnelmole.net']);
});

it('serves tunnel pages without redirecting to themselves when TLS metadata is missing', function (): void {
    $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1']);
    foreach (['/', '/login', '/services', '/register'] as $path) {
        $this->get('http://preview.tunnelmole.net'.$path)->assertOk()->assertHeader('Cache-Control', 'max-age=0, no-store, private');
    }
});

it('uses HTTPS for guest redirects and intended navigation with incorrect upstream TLS metadata', function (): void {
    $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])->withHeaders(['X-Forwarded-Proto' => 'http', 'X-Forwarded-Port' => '8000']);
    $this->get('http://preview.tunnelmole.net/dashboard')->assertRedirect('https://preview.tunnelmole.net/login');
    $owner = User::create(['first_name' => 'Tunnel', 'last_name' => 'Owner', 'email' => 'tunnel@example.test', 'phone' => '09876543015', 'address' => '', 'pw_hash' => Hash::make('Password1!')]);
    $this->post('http://preview.tunnelmole.net/login', ['email' => $owner->email, 'password' => 'Password1!'])->assertRedirect('https://preview.tunnelmole.net/dashboard');
    $this->get('http://preview.tunnelmole.net/dashboard')->assertOk()->assertInertia(fn (AssertableInertia $page) => $page->component('Dashboard', false)->where('auth.user.id', $owner->id));
    $this->get('http://preview.tunnelmole.net/login')->assertRedirect('https://preview.tunnelmole.net/dashboard');
    $this->post('http://preview.tunnelmole.net/logout')->assertRedirect('https://preview.tunnelmole.net');
    $this->get('http://preview.tunnelmole.net/login')->assertOk();
});

it('sets secure session cookies on public tunnel responses without TLS metadata', function (): void {
    $response = $this->withServerVariables(['REMOTE_ADDR' => '::1'])->get('http://preview.tunnelmole.net/login')->assertOk();
    $cookies = collect($response->headers->getCookies())->keyBy(fn ($cookie) => $cookie->getName());
    expect($cookies->get(config('session.cookie'))->isSecure())->toBeTrue();
    expect($cookies->get('XSRF-TOKEN')->isSecure())->toBeTrue();
});

it('keeps localhost development on HTTP and does not rewrite other public hosts', function (): void {
    $this->withServerVariables(['REMOTE_ADDR' => '127.0.0.1'])->get('http://localhost/dashboard')->assertRedirect('http://localhost/login');
    $this->get('http://another.example/dashboard')->assertRedirect('http://another.example/login');
});

it('does not override scheme metadata from an untrusted connection', function (): void {
    $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.8'])->withHeaders(['X-Forwarded-Proto' => 'https'])->get('http://preview.tunnelmole.net/dashboard')->assertRedirect('http://preview.tunnelmole.net/login');
});
