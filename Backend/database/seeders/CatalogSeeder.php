<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class CatalogSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $path = dirname(base_path()) . '/db/catalog-data.sql';

        if(!file_exists($path)){
            $this->command->error("Fichier introuvable : {$path}");
            return;
        }
        DB::unprepared(file_get_contents($path));

        $this->command->info('Catalogue importe. ');
    }
}
