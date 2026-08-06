<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CatalogSeeder extends Seeder
{
    /**
     * Ordre imposé par les clés étrangères : un parent avant ses enfants.
     *
     * @var array<int, string>
     */
    private const TABLES = [
        'collections',
        'categories',
        'products',
        'product_variants',
        'product_images',
        'company_info',
    ];

    /**
     * Importe l'instantané JSON du catalogue.
     *
     * Remplace l'ancien chargement de `db/catalog-data.sql` via DB::unprepared() :
     * ce dump utilisait des identifiants entre accents graves, donc de la syntaxe
     * MySQL, et échouait sur SQLite. Le développement et les tests ne pouvaient
     * pas se passer d'un serveur MySQL. Le fichier .sql est conservé dans le
     * dépôt à titre d'archive, mais il n'est plus lu.
     *
     * L'import est en `upsert` sur l'`id`, donc rejouable sans rien détruire :
     * les lignes absentes de l'instantané sont laissées en place plutôt
     * qu'effacées. Pour repartir d'une base vierge, utiliser `migrate:fresh --seed`.
     */
    public function run(): void
    {
        $chemin = dirname(base_path()) . '/db/catalog-data.json';

        if (! file_exists($chemin)) {
            $this->command?->error("Instantané introuvable : {$chemin}");
            $this->command?->line('Générez-le depuis une base peuplée avec : php artisan catalog:export');

            return;
        }

        $donnees    = json_decode(file_get_contents($chemin), true, 512, JSON_THROW_ON_ERROR);
        $horodatage = now();

        Schema::withoutForeignKeyConstraints(function () use ($donnees, $horodatage) {
            foreach (self::TABLES as $table) {
                $lignes = $donnees[$table] ?? [];

                if ($lignes === []) {
                    continue;
                }

                $lignes = array_map(function (array $ligne) use ($horodatage): array {
                    foreach ($ligne as $cle => $valeur) {
                        // Les colonnes JSON (product_variants.specs) reviennent en
                        // tableau : la couche requête attend une chaîne.
                        if (is_array($valeur)) {
                            $ligne[$cle] = json_encode($valeur, JSON_UNESCAPED_UNICODE);
                        }
                    }

                    return $ligne + ['created_at' => $horodatage, 'updated_at' => $horodatage];
                }, $lignes);

                foreach (array_chunk($lignes, 100) as $paquet) {
                    DB::table($table)->upsert($paquet, ['id']);
                }

                $this->command?->line(sprintf('  %-18s %d ligne(s)', $table, count($lignes)));
            }
        });

        $this->command?->info('Catalogue importé.');
    }
}
