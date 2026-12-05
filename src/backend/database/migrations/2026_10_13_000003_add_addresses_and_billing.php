<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('addresses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('label', 40)->default('Home');
            $table->string('line1');
            $table->string('line2')->default('');
            $table->string('barangay', 100)->default('');
            $table->string('city', 100);
            $table->string('province', 100);
            $table->string('postal_code', 10)->default('');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });
        foreach (DB::table('users')->where('address', '!=', '')->get() as $user) {
            DB::table('addresses')->insert(['user_id' => $user->id, 'label' => 'Home', 'line1' => $user->address, 'line2' => '', 'barangay' => '', 'city' => 'Talibon', 'province' => 'Bohol', 'postal_code' => '', 'is_default' => true, 'created_at' => now(), 'updated_at' => now()]);
        }
        Schema::table('bookings', function (Blueprint $table): void {
            $table->text('visit_address')->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
        });
        // Preserve the address for existing visits before profiles can change.
        foreach (DB::table('bookings')->join('users', 'users.id', '=', 'bookings.user_id')->select('bookings.id', 'users.address')->get() as $booking) {
            DB::table('bookings')->where('id', $booking->id)->update(['visit_address' => $booking->address]);
        }
    }

    public function down(): void
    {
        Schema::table('bookings', fn (Blueprint $table) => $table->dropColumn(['visit_address', 'latitude', 'longitude']));
        Schema::dropIfExists('addresses');
    }
};
