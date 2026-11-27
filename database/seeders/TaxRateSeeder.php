<?php

namespace Database\Seeders;

use App\Models\TaxRate;
use Illuminate\Database\Seeder;

class TaxRateSeeder extends Seeder
{
    /**
     * Example rates only. approved_at stays null until the accountant signs off the tax matrix.
     */
    public function run(): void
    {
        $rates = [
            ['STD20', 'Standard rate 20%', 2000],
            ['ZERO', 'Zero rate 0%', 0],
        ];

        foreach ($rates as [$code, $name, $bps]) {
            TaxRate::updateOrCreate(
                ['code' => $code],
                ['name' => $name, 'rate_bps' => $bps, 'is_active' => true],
            );
        }
    }
}
