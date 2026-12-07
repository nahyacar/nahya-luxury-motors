<?php

namespace App\Console\Commands;

use App\Services\Yad2CatalogImporter;
use Illuminate\Console\Command;

class ImportYad2Catalog extends Command
{
    protected $signature = 'catalog:import-yad2';

    protected $description = 'Import the Yad2 Israel brand and model catalogue snapshot';

    public function handle(Yad2CatalogImporter $importer): int
    {
        $result = $importer->import();

        $this->info("Imported {$result['brands']} brands and {$result['models']} models from the Yad2 catalogue.");
        $this->line('Existing cars were left untouched.');

        return self::SUCCESS;
    }
}
