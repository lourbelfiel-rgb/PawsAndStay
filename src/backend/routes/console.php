<?php

use App\Models\Admin;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

Artisan::command('app:admin {email}', function (): void {
    $email = strtolower($this->argument('email'));
    $password = $this->secret('Password (12+ characters, number and symbol)');
    Validator::make(compact('email', 'password'), [
        'email' => ['required', 'email', 'max:190', 'unique:admins,email'],
        'password' => ['required', 'max:72', Password::min(12)->numbers()->symbols()],
    ])->validate();
    Admin::create(['email' => $email, 'pw_hash' => Hash::make($password)]);
    $this->info('Administrator created.');
})->purpose('Create an administrator');
