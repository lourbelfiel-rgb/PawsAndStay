<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('rescheduled_at')->nullable();
            $table->text('cancellation_reason')->nullable();
        });
        Schema::table('booking_services', function (Blueprint $table): void {
            $table->string('status')->default('Pending');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
        });
        foreach (DB::table('bookings')->get() as $booking) {
            $status = match ($booking->status) {
                'Confirmed' => 'Scheduled',
                'In progress', 'Completed', 'Cancelled' => $booking->status,
                default => 'Pending',
            };
            DB::table('booking_services')->where('booking_id', $booking->id)->update(['status' => $status]);
        }
    }

    public function down(): void
    {
        Schema::table('booking_services', fn (Blueprint $table) => $table->dropColumn(['status', 'started_at', 'completed_at']));
        Schema::table('bookings', fn (Blueprint $table) => $table->dropColumn(['started_at', 'completed_at', 'rescheduled_at', 'cancellation_reason']));
    }
};
