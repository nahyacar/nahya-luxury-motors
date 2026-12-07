<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AdminUserSeeder::class,
            Yad2CatalogSeeder::class,
            CatalogSeeder::class,
            CustomerSeeder::class,
            SaleSeeder::class,
        ]);
    }
}
