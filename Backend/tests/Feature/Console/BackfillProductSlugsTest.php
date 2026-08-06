<?php

namespace Tests\Feature\Console;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductCollection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BackfillProductSlugsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * La gamme est retrouvée par son slug plutôt que recréée : deux produits de
     * la même gamme doivent partager la même collection, sinon l'index unique
     * sur collections.slug saute.
     */
    private function produit(string $nom, string $code, ?string $gamme = null, ?string $slug = null): Product
    {
        $collection = $gamme !== null
            ? ProductCollection::firstOrCreate(['slug' => $gamme], ['name' => $gamme])
            : ProductCollection::factory()->create();

        return Product::factory()
            ->for(Category::factory()->for($collection, 'collection'))
            ->create(['name' => $nom, 'code' => $code, 'slug' => $slug]);
    }

    public function test_un_produit_sans_slug_en_recoit_un_deduit_de_son_nom(): void
    {
        $produit = $this->produit('Sérum Hydratant', 'SB-001');

        $this->artisan('catalog:backfill-slugs')->assertSuccessful();

        $this->assertSame('serum-hydratant', $produit->fresh()->slug);
    }

    public function test_un_slug_existant_n_est_jamais_touche(): void
    {
        $produit = $this->produit('Sérum Hydratant', 'SB-001', slug: 'un-slug-choisi-a-la-main');

        $this->artisan('catalog:backfill-slugs')->assertSuccessful();

        $this->assertSame('un-slug-choisi-a-la-main', $produit->fresh()->slug);
    }

    /**
     * Le cas réel du catalogue : les deux gammes portent les mêmes noms de
     * produits. Les deux doivent être suffixées, sinon celle aux `id` les plus
     * bas raflerait le slug court par simple effet d'ordre d'insertion.
     */
    public function test_deux_homonymes_sont_tous_deux_suffixes_par_leur_gamme(): void
    {
        $premier = $this->produit('Gel Facial', 'BEF-001', 'bella');
        $second  = $this->produit('Gel Facial', 'SNF-001', 'natur');

        $this->artisan('catalog:backfill-slugs')->assertSuccessful();

        $this->assertSame('gel-facial-bella', $premier->fresh()->slug);
        $this->assertSame('gel-facial-natur', $second->fresh()->slug);
    }

    public function test_un_produit_sans_homonyme_garde_un_slug_court(): void
    {
        $produit = $this->produit('Huile de Massage', 'BEA-001', 'bella');

        $this->artisan('catalog:backfill-slugs')->assertSuccessful();

        $this->assertSame('huile-de-massage', $produit->fresh()->slug);
    }

    /**
     * Str::slug supprime la barre oblique sans séparateur : « Fragrance/Parfum »
     * donnerait « fragranceparfum », illisible et mauvais pour le référencement.
     */
    public function test_les_separateurs_deviennent_des_tirets(): void
    {
        $produit = $this->produit('Fragrance/Parfum', 'BEE-004');

        $this->artisan('catalog:backfill-slugs')->assertSuccessful();

        $this->assertSame('fragrance-parfum', $produit->fresh()->slug);
    }

    public function test_le_mode_simulation_n_ecrit_rien(): void
    {
        $produit = $this->produit('Sérum Hydratant', 'SB-001');

        $this->artisan('catalog:backfill-slugs', ['--dry-run' => true])->assertSuccessful();

        $this->assertNull($produit->fresh()->slug);
    }

    /**
     * L'index unique sur products.slug ne pardonne pas : un slug déjà porté par
     * un autre produit doit être contourné, pas provoquer une erreur SQL.
     */
    public function test_un_slug_deja_pris_par_un_autre_produit_est_contourne(): void
    {
        $this->produit('Autre Produit', 'SB-000', slug: 'serum-hydratant');
        $nouveau = $this->produit('Sérum Hydratant', 'SB-001');

        $this->artisan('catalog:backfill-slugs')->assertSuccessful();

        $this->assertSame('serum-hydratant-2', $nouveau->fresh()->slug);
    }

    public function test_la_commande_est_idempotente(): void
    {
        $produit = $this->produit('Sérum Hydratant', 'SB-001');

        $this->artisan('catalog:backfill-slugs')->assertSuccessful();
        $premier = $produit->fresh()->slug;

        $this->artisan('catalog:backfill-slugs')
            ->expectsOutputToContain('Tous les produits ont déjà un slug')
            ->assertSuccessful();

        $this->assertSame($premier, $produit->fresh()->slug);
    }

    public function test_tous_les_slugs_generes_sont_uniques(): void
    {
        foreach (['bella', 'natur'] as $gamme) {
            foreach (['Gel Facial', 'Crème Corps', 'Savon Corps'] as $i => $nom) {
                $this->produit($nom, strtoupper($gamme) . '-00' . $i, $gamme);
            }
        }

        $this->artisan('catalog:backfill-slugs')->assertSuccessful();

        $slugs = Product::pluck('slug');

        $this->assertCount(6, $slugs);
        $this->assertSame($slugs->count(), $slugs->unique()->count(), 'Des slugs sont en doublon.');
        $this->assertTrue($slugs->every(fn (?string $s) => $s !== null));
    }
}
