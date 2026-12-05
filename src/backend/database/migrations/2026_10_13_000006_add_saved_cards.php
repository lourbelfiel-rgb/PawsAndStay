<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saved_cards', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('holder', 60);
            $table->string('brand', 30);
            $table->string('last4', 4);
            $table->string('expiry', 7);
            $table->string('billing_line1');
            $table->string('billing_city', 100);
            $table->string('billing_province', 100);
            $table->string('billing_postal', 10)->default('');
            $table->string('billing_country', 60);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_cards');
    }
};
