<?php

namespace App\Console\Commands;

use App\Models\Product;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class BackfillProductSlugs extends Command
{
    protected $signature = 'catalog:backfill-slugs {--dry-run : Affiche ce qui serait écrit, sans rien modifier}';

    protected $description = 'Génère le slug des produits qui n\'en ont pas, à partir de leur nom';

    public function handle(): int
    {
        $simulation = (bool) $this->option('dry-run');

        $produits = Product::with('category.collection')
            ->whereNull('slug')
            ->orderBy('id')
            ->get();

        if ($produits->isEmpty()) {
            $this->info('Tous les produits ont déjà un slug. Rien à faire.');

            return self::SUCCESS;
        }

        // Slugs déjà attribués, pour ne pas heurter l'index unique.
        $pris = array_fill_keys(Product::whereNotNull('slug')->pluck('slug')->all(), true);

        $bases = $produits->mapWithKeys(fn (Product $p) => [$p->id => $this->baseSlug($p->name)]);

        // Les deux gammes portent les mêmes noms de produits. Si on ne suffixait
        // que les doublons rencontrés en second, la gamme aux `id` les plus bas
        // raflerait les slugs courts par simple effet d'ordre d'insertion. On
        // suffixe donc *tous* les homonymes, ce qui traite les gammes à égalité.
        $partages = array_fill_keys(
            $bases->countBy()->filter(fn (int $n) => $n > 1)->keys()->all(),
            true
        );

        $lignes    = [];
        $suffixees = 0;

        foreach ($produits as $produit) {
            $base = $bases[$produit->id];
            $slug = $base;

            if (isset($partages[$base])) {
                $gamme = $produit->category?->collection?->slug;
                // Le code produit sert de repli si le produit est orphelin de gamme.
                $slug = $base . '-' . ($gamme ?: Str::slug($produit->code));
                $suffixees++;
            }

            $candidat = $slug;
            $rang     = 2;
            while (isset($pris[$candidat])) {
                $candidat = $slug . '-' . $rang++;
            }

            $pris[$candidat] = true;
            $lignes[]        = [$produit->id, $produit->code, Str::limit($produit->name, 28), $candidat];

            if (! $simulation) {
                $produit->update(['slug' => $candidat]);
            }
        }

        $this->table(['id', 'code', 'nom', 'slug généré'], $lignes);
        $this->line(sprintf(
            '%d produit(s) · %d homonyme(s) suffixé(s) par leur gamme',
            count($lignes),
            $suffixees
        ));

        if ($simulation) {
            $this->warn('Simulation : aucune écriture. Relancez sans --dry-run pour appliquer.');
        } else {
            $this->info('Slugs enregistrés.');
        }

        return self::SUCCESS;
    }

    /**
     * Str::slug supprime les barres obliques sans les remplacer : « Fragrance/Parfum »
     * donnerait « fragranceparfum ». On transforme d'abord ces séparateurs en espaces.
     */
    private function baseSlug(string $nom): string
    {
        return Str::slug(str_replace(['/', '\\', '+', '&'], ' ', $nom));
    }
}
