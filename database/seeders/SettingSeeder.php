<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            ['receipt', 'business_name', 'Zero7 Restaurant & Bar'],
            ['receipt', 'business_address', 'Hornchurch, Essex'],
            ['receipt', 'vat_number', null],                            // set before issuing real receipts
            ['receipt', 'receipt_footer', 'New Beginnings. Perfect Meals.'],
            ['sales', 'default_service_charge_bps', 0],
            ['sales', 'service_charge_tax_rate_code', 'STD20'],         // rate used for VAT on service charge
        ];

        // firstOrCreate: re-seeding never overwrites values the owner has edited.
        foreach ($defaults as [$group, $key, $value]) {
            Setting::firstOrCreate(['key' => $key], ['group' => $group, 'value' => $value]);
        }
    }
}
