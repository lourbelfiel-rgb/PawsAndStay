<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            foreach (DB::table('services')->get(['id', 'art']) as $service) {
                if (preg_match('/^[a-zA-Z0-9_-]+$/', $service->art)) {
                    DB::table('services')->where('id', $service->id)->update(['art' => '/images/'.$service->art.'.webp']);
                }
            }

            foreach ([
                ['name' => 'Dog Walking', 'price' => 250, 'descr' => 'A 30-minute neighbourhood walk, fresh water, and a photo update.', 'art' => '/images/walking.webp'],
                ['name' => 'Nail Care', 'price' => 300, 'descr' => 'An at-home nail trim and gentle paw clean for your pet.', 'art' => '/images/nails.webp'],
                ['name' => 'Feeding Visit', 'price' => 200, 'descr' => 'A drop-in visit for meals, fresh water, and a clean feeding area.', 'art' => '/images/feeding.webp'],
            ] as $service) {
                if (! DB::table('services')->where('name', $service['name'])->exists()) {
                    DB::table('services')->insert($service);
                }
            }
        });
    }

    public function down(): void
    {
        // Preserve service records and booking references when rolling back.
    }
};
