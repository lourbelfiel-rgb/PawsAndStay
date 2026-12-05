<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

class AuthController
{
    public function login(Request $request): Response
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate(['email' => ['required', 'email', 'max:190'], 'password' => ['required', 'string', 'max:4096'], 'remember' => ['boolean']]);
        $guard = $request->is('admin/*') ? 'admin' : 'web';
        $auth = Auth::guard($guard);
        if ($auth->getProvider()->retrieveByCredentials(['email' => $data['email']]) === null) {
            throw ValidationException::withMessages(['email' => 'No account found with this email.']);
        }
        if (! $auth->attempt(['email' => $data['email'], 'password' => $data['password']], $request->boolean('remember'))) {
            throw ValidationException::withMessages(['password' => 'Incorrect password.']);
        }
        $request->session()->regenerate();
        Inertia::clearHistory();
        if ($guard === 'web') {
            DB::table('logins')->insert(['user_id' => Auth::id(), 'at' => now()->utc()]);
        }

        return Inertia::location(redirect()->intended($guard === 'admin' ? '/admin' : '/dashboard'));
    }

    public function register(Request $request): Response
    {
        $request->merge(['email' => strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            ...collect($this->profileRules())->except('address')->all(),
            'phone' => ['required', 'regex:/^[0-9]{11}$/', 'unique:users,phone'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'password' => ['required', 'confirmed', 'max:72', Password::min(8)->numbers()->symbols()],
        ], [
            'phone.unique' => 'This phone number is already registered.',
            'email.unique' => 'This email is already registered.',
        ]);
        $user = User::create([...collect($data)->except('password')->all(), 'address' => '', 'pw_hash' => Hash::make($data['password'])]);
        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        Inertia::clearHistory();

        return Inertia::location(redirect('/dashboard'));
    }

    public function profile(Request $request): RedirectResponse
    {
        $request->user()->update($request->validate($this->profileRules()));

        return back()->with('message', 'Profile saved.');
    }

    public function logout(Request $request): Response
    {
        Auth::guard('web')->logout();
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        Inertia::clearHistory();

        return Inertia::location(redirect('/'));
    }

    private function profileRules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'regex:/^[0-9]{11}$/'],
            'address' => ['required', 'string', 'max:255'],
        ];
    }
}
