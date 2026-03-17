<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Room;
use Illuminate\Database\Seeder;

class RoomSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        Room::query()->upsert([
            [
                'number' => '101',
                'type' => 'single',
                'price_per_night' => 80.00,
                'is_available' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'number' => '102',
                'type' => 'single',
                'price_per_night' => 85.00,
                'is_available' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'number' => '201',
                'type' => 'double',
                'price_per_night' => 120.00,
                'is_available' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'number' => '202',
                'type' => 'double',
                'price_per_night' => 130.00,
                'is_available' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'number' => '301',
                'type' => 'suite',
                'price_per_night' => 220.00,
                'is_available' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ], ['number'], ['type', 'price_per_night', 'is_available', 'updated_at']);
    }
}
