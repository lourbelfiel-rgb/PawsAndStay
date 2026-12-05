<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->string('card_brand', 30)->nullable();
            $table->string('card_last4', 4)->nullable();
            $table->text('billing_address')->nullable();
        });
        Schema::table('users', function (Blueprint $table): void {
            $table->string('avatar')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('payments', fn (Blueprint $table) => $table->dropColumn(['card_brand', 'card_last4', 'billing_address']));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('avatar'));
    }
};
