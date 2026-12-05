<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            Schema::create('users', function (Blueprint $table): void {
                $table->id();
                $table->string('first_name');
                $table->string('last_name');
                $table->string('email')->unique();
                $table->string('phone');
                $table->string('address');
                $table->string('pw_hash');
                $table->timestamp('created_at')->useCurrent();
            });
        }
        if (! Schema::hasTable('admins')) {
            Schema::create('admins', function (Blueprint $table): void {
                $table->id();
                $table->string('email')->unique();
                $table->string('pw_hash');
                $table->timestamp('created_at')->useCurrent();
            });
        }
        foreach (['users', 'admins'] as $name) {
            if (! Schema::hasColumn($name, 'remember_token')) {
                Schema::table($name, fn (Blueprint $table) => $table->rememberToken());
            }
        }
        if (! Schema::hasTable('services')) {
            Schema::create('services', function (Blueprint $table): void {
                $table->id();
                $table->string('name');
                $table->unsignedInteger('price');
                $table->text('descr');
                $table->string('art');
            });
        }
        if (! Schema::hasTable('bookings')) {
            Schema::create('bookings', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('service_id')->nullable()->constrained()->nullOnDelete();
                $table->unsignedInteger('price')->nullable();
                $table->unsignedInteger('total_price')->default(0);
                $table->date('date')->index();
                $table->string('time', 8);
                $table->text('notes');
                $table->string('payment_method')->default('Cash');
                $table->string('payment_status')->default('Pending');
                $table->string('gcash_reference')->nullable();
                $table->string('payment_receipt')->nullable();
                $table->string('status')->default('Pending Confirmation')->index();
                $table->boolean('client_notified')->default(false);
                $table->timestamp('created_at')->useCurrent();
                $table->timestamp('confirmed_at')->nullable();
                $table->timestamp('cancelled_at')->nullable();
                $table->string('cancelled_by')->nullable();
            });
        }
        if (! Schema::hasTable('booking_services')) {
            Schema::create('booking_services', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
                $table->foreignId('service_id')->constrained();
                $table->unsignedInteger('service_price');
            });
        }
        if (! Schema::hasTable('payments')) {
            Schema::create('payments', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('booking_id')->unique()->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('payment_method');
                $table->unsignedInteger('amount');
                $table->string('payment_status')->default('Pending');
                $table->string('gcash_reference')->nullable();
                $table->timestamp('payment_date')->nullable();
                $table->timestamps();
            });
        }
        if (! Schema::hasTable('refunds')) {
            Schema::create('refunds', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('booking_id')->constrained()->cascadeOnDelete();
                $table->foreignId('payment_id')->constrained()->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->unsignedInteger('refund_amount')->default(0);
                $table->string('gcash_reference')->nullable();
                $table->text('reason');
                $table->text('client_message');
                $table->string('status')->default('Pending')->index();
                $table->text('admin_note');
                $table->timestamp('requested_at');
                $table->timestamp('approved_at')->nullable();
                $table->timestamp('updated_at');
                $table->timestamp('processed_at')->nullable();
                $table->foreignId('processed_by')->nullable()->constrained('admins')->nullOnDelete();
                $table->timestamp('refunded_at')->nullable();
                $table->string('client_seen_status')->nullable();
            });
        }
        if (! Schema::hasTable('logins')) {
            Schema::create('logins', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->timestamp('at')->index();
            });
        }
        Schema::create('booking_slots', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('booking_id')->unique()->constrained()->cascadeOnDelete();
            $table->date('date');
            $table->string('time', 5);
            $table->unique(['date', 'time']);
        });
        foreach (DB::table('bookings')->whereIn('status', ['Pending', 'Pending Confirmation', 'Confirmed'])->get() as $booking) {
            DB::table('booking_slots')->insert(['booking_id' => $booking->id, 'date' => $booking->date, 'time' => substr($booking->time, 0, 5)]);
        }
        $services = [
            [1, 'Home Safety Audit', 800, 'Room-by-room walkthrough to flag pet hazards, with a written report.', 'audit'],
            [2, 'Pet-Proof Installation', 1500, 'Safety gates, cat balconies, or non-slip flooring, installed.', 'proof'],
            [3, 'Camera Setup', 1500, 'Pet-facing camera installed and linked to your phone.', 'camera'],
            [4, 'In-Home Pet Sitting', 600, 'Feeding, walks, and playtime at your pet’s own home.', 'sitting'],
            [5, 'Pet Wellness Check', 350, 'Daily health check with a same-day update.', 'wellness'],
        ];
        foreach ($services as [$id, $name, $price, $descr, $art]) {
            if (! DB::table('services')->where('id', $id)->exists()) {
                DB::table('services')->insert(compact('id', 'name', 'price', 'descr', 'art'));
            }
        }
    }
};
