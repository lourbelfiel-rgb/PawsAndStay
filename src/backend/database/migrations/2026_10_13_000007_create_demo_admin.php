<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

return new class extends Migration
{
    public function up(): void
    {
        $email = strtolower((string) env('ADMIN_EMAIL', app()->isProduction() ? '' : 'admin@pawsandstay.test'));
        $password = (string) env('ADMIN_PASSWORD', app()->isProduction() ? '' : 'PawsAdmin#2026');
        if ($email === '' || $password === '' || DB::table('admins')->where('email', $email)->exists()) {
            return;
        }
        DB::table('admins')->insert(['email' => $email, 'pw_hash' => Hash::make($password), 'created_at' => now()]);
    }

    public function down(): void
    {
        DB::table('admins')->where('email', strtolower((string) env('ADMIN_EMAIL', 'admin@pawsandstay.test')))->delete();
    }
};
