<?php

namespace App\Console\Commands;

use App\Models\Category;
use App\Models\CompanyInfo;
use App\Models\Product;
use App\Models\ProductCollection;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use Illuminate\Console\Command;
use Illuminate\Database\Eloquent\Model;

class ExportCatalog extends Command
{
    protected $signature = 'catalog:export {--path= : Fichier de sortie (défaut : db/catalog-data.json)}';

    protected $description = 'Exporte le catalogue vers un instantané JSON portable, rejouable sur n\'importe quel moteur';

    /**
     * Ordre imposé par les clés étrangères : un parent avant ses enfants.
     *
     * `users` est délibérément absent — l'instantané est versionné dans le dépôt
     * et contient donc uniquement des données de catalogue, jamais de comptes
     * ni d'empreintes de mots de passe.
     *
     * @var array<string, class-string<Model>>
     */
    private const TABLES = [
        'collections'      => ProductCollection::class,
        'categories'       => Category::class,
        'products'         => Product::class,
        'product_variants' => ProductVariant::class,
        'product_images'   => ProductImage::class,
        'company_info'     => CompanyInfo::class,
    ];

    public function handle(): int
    {
        $chemin = $this->option('path') ?: dirname(base_path()) . '/db/catalog-data.json';

        $donnees = [];
        $lignes  = [];

        foreach (self::TABLES as $table => $modele) {
            $enregistrements = $modele::query()->orderBy('id')->get()
                // Les horodatages ne sont exposés par aucun endpoint : les exclure
                // évite un diff Git à chaque export sans rien perdre.
                ->map(fn (Model $m) => $m->makeHidden(['created_at', 'updated_at'])->attributesToArray())
                ->all();

            $donnees[$table] = $enregistrements;
            $lignes[]        = [$table, count($enregistrements)];
        }

        $json = json_encode(
            $donnees,
            JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR
        );

        if (! is_dir(dirname($chemin))) {
            mkdir(dirname($chemin), 0755, true);
        }

        file_put_contents($chemin, $json . PHP_EOL);

        $this->table(['table', 'lignes'], $lignes);
        $this->info(sprintf('Écrit dans %s (%s Ko)', $chemin, number_format(strlen($json) / 1024, 1)));

        return self::SUCCESS;
    }
}
