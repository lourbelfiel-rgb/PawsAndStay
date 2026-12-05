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
            $table->unsignedSmallInteger('included_minutes')->default(60);
            $table->unsignedInteger('overtime_rate')->default(100);
        });
        Schema::table('booking_services', function (Blueprint $table): void {
            $table->unsignedSmallInteger('included_minutes')->nullable();
            $table->unsignedInteger('overtime_rate')->nullable();
            $table->unsignedInteger('overtime_minutes')->default(0);
            $table->unsignedInteger('overtime_amount')->default(0);
        });
        Schema::table('payments', function (Blueprint $table): void {
            $table->unsignedInteger('extra_amount')->default(0);
            $table->timestamp('extra_paid_at')->nullable();
        });
        // Default rate: half the service price for each extra 30 minutes.
        foreach (DB::table('services')->get(['id', 'price']) as $service) {
            DB::table('services')->where('id', $service->id)->update(['overtime_rate' => max(10, (int) (round($service->price / 20) * 10))]);
        }
    }

    public function down(): void
    {
        Schema::table('payments', fn (Blueprint $table) => $table->dropColumn(['extra_amount', 'extra_paid_at']));
        Schema::table('booking_services', fn (Blueprint $table) => $table->dropColumn(['included_minutes', 'overtime_rate', 'overtime_minutes', 'overtime_amount']));
        Schema::table('services', fn (Blueprint $table) => $table->dropColumn(['included_minutes', 'overtime_rate']));
    }
};
