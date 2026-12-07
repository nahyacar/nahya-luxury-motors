<?php

namespace Database\Seeders;

use App\Services\Yad2CatalogImporter;
use Illuminate\Database\Seeder;

class Yad2CatalogSeeder extends Seeder
{
    public function run(): void
    {
        app(Yad2CatalogImporter::class)->import();
    }
}
