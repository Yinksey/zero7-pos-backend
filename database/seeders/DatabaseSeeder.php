<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Every seeder is idempotent (safe to run repeatedly with `php artisan db:seed`).
     * Order matters: roles before users, tax rates and categories before the menu.
     */
    public function run(): void
    {
        $this->call([
            RolePermissionSeeder::class,
            UserSeeder::class,
            SettingSeeder::class,
            TaxRateSeeder::class,
            CategorySeeder::class,
            MenuSeeder::class,
            DiningTableSeeder::class,
            StockSeeder::class,
        ]);
    }
}
