<?php

namespace Database\Seeders;

use App\Enums\Station;
use App\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['Mains', Station::Kitchen],
            ['Soups', Station::Kitchen],
            ['Small plates', Station::Kitchen],
            ['Pizza', Station::Kitchen],
            ['Drinks', Station::Bar],
            ['Catering', Station::Kitchen],
            ['Demo tax item', Station::Kitchen],
        ];

        foreach ($categories as $i => [$name, $station]) {
            Category::updateOrCreate(
                ['name' => $name],
                ['slug' => Str::slug($name), 'station' => $station->value, 'sort_order' => $i, 'is_active' => true],
            );
        }
    }
}
