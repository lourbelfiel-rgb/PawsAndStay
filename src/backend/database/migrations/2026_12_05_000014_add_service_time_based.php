<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('services', function (Blueprint $table): void {
            // Time-based services let clients add extra time at checkout.
            $table->boolean('time_based')->default(false);
        });
        DB::table('services')->whereIn('name', ['Dog Walking', 'In-Home Pet Sitting', 'Cat Companion Visit'])->update(['time_based' => true]);
    }

    public function down(): void
    {
        Schema::table('services', fn (Blueprint $table) => $table->dropColumn('time_based'));
    }
};
