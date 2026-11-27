<?php

namespace Database\Seeders;

use App\Models\DiningTable;
use Illuminate\Database\Seeder;

class DiningTableSeeder extends Seeder
{
    /** Demo floor: 12 tables (8 x 4 seats, 4 x 3 seats) laid out on a 4-column grid. Replace with the real plan. */
    public function run(): void
    {
        for ($i = 0; $i < 12; $i++) {
            DiningTable::updateOrCreate(
                ['name' => 'Table '.($i + 1)],
                [
                    'section' => 'Main floor',
                    'seats' => $i < 8 ? 4 : 3,
                    'pos_x' => ($i % 4) * 160,
                    'pos_y' => intdiv($i, 4) * 140,
                    'is_active' => true,
                ],
            );
        }
    }
}
