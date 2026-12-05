<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            foreach ([
                ['name' => 'Cat Companion Visit', 'price' => 350, 'descr' => 'A calm drop-in for your cat, with feeding, fresh water, gentle play, and a litter check.', 'art' => '/images/cat-visit.jpg'],
                ['name' => 'Puppy Check-In', 'price' => 400, 'descr' => 'A 30-minute visit for a meal, a toilet break, gentle play, and company between your puppy’s naps.', 'art' => '/images/puppy-visit.jpg'],
                ['name' => 'Coat Brushing', 'price' => 350, 'descr' => 'A gentle at-home brush-out to remove loose fur and keep your pet’s coat comfortable. No clipping or haircutting.', 'art' => '/images/coat-brushing.jpg'],
                ['name' => 'Litter & Bedding Refresh', 'price' => 200, 'descr' => 'A litter scoop and refill, feeding-area tidy, and a refresh of your pet’s bedding using supplies you provide.', 'art' => '/images/litter-care.jpg'],
            ] as $service) {
                if (! DB::table('services')->where('name', $service['name'])->exists()) {
                    DB::table('services')->insert($service);
                }
            }
        });
    }

    public function down(): void
    {
        // Retain service records so existing bookings keep their references.
    }
};
