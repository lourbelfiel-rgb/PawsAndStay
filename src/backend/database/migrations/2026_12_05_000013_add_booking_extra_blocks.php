<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('booking_services', function (Blueprint $table): void {
            // Extra 30-minute blocks the client bought up front at checkout.
            $table->unsignedTinyInteger('extra_blocks')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('booking_services', fn (Blueprint $table) => $table->dropColumn('extra_blocks'));
    }
};
