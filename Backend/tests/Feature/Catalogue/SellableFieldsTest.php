<?php

namespace Tests\Feature\Catalogue;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SellableFieldsTest extends TestCase
{
    use RefreshDatabase;

    // ------------------------------------------------------------ price.current

    public function test_le_prix_de_vente_est_expose_a_part_de_la_fourchette(): void
    {
        $produit = Product::factory()->create([
            'price_min' => 10000,
            'price_max' => 15000,
            'price'     => 12000,
        ]);

        $this->getJson("/api/products/{$produit->id}")
            ->assertOk()
            ->assertJsonPath('data.price.min', $this->montant(10000))
            ->assertJsonPath('data.price.max', $this->montant(15000))
            ->assertJsonPath('data.price.current', $this->montant(12000));
    }

    /**
     * L'état réel du catalogue : une fourchette d'affichage sans prix de vente.
     * `current` doit valoir null, pas se rabattre sur `price_min` — vendre au
     * plancher d'une fourchette serait une décision commerciale déguisée en
     * détail technique.
     */
    public function test_sans_prix_de_vente_current_vaut_null(): void
    {
        $produit = Product::factory()->create(['price_min' => 10000, 'price_max' => 15000, 'price' => null]);

        $this->getJson("/api/products/{$produit->id}")
            ->assertOk()
            ->assertJsonPath('data.price.current', null)
            ->assertJsonPath('data.orderable', false);
    }

    // --------------------------------------------------------------- orderable

    public function test_un_article_avec_prix_et_en_stock_est_commandable(): void
    {
        $produit = Product::factory()->create(['price' => 9000, 'in_stock' => true, 'stock_quantity' => null]);

        $this->getJson("/api/products/{$produit->id}")
            ->assertOk()
            ->assertJsonPath('data.orderable', true);
    }

    public function test_un_article_en_rupture_n_est_pas_commandable(): void
    {
        $produit = Product::factory()->create(['price' => 9000, 'in_stock' => false]);

        $this->getJson("/api/products/{$produit->id}")
            ->assertOk()
            ->assertJsonPath('data.orderable', false);
    }

    /**
     * `in_stock` peut rester à true par oubli alors que le compteur est vide :
     * c'est le compteur qui tranche quand il est suivi.
     */
    public function test_un_stock_suivi_epuise_rend_l_article_non_commandable(): void
    {
        $produit = Product::factory()->create(['price' => 9000, 'in_stock' => true, 'stock_quantity' => 0]);

        $this->getJson("/api/products/{$produit->id}")
            ->assertOk()
            ->assertJsonPath('data.orderable', false);
    }

    public function test_une_declinaison_herite_du_prix_du_produit_et_devient_commandable(): void
    {
        $produit  = Product::factory()->create(['price' => 7500]);
        $variante = ProductVariant::factory()->for($produit)->create(['price' => null, 'in_stock' => true]);

        $this->getJson("/api/products/{$produit->id}")
            ->assertOk()
            ->assertJsonPath('data.variants.0.price.current', $this->montant(7500))
            ->assertJsonPath('data.variants.0.orderable', true);
    }

    public function test_le_prix_de_la_declinaison_prime_dans_la_fiche(): void
    {
        $produit = Product::factory()->create(['price' => 7500]);
        ProductVariant::factory()->for($produit)->create(['price' => 21000]);

        $this->getJson("/api/products/{$produit->id}")
            ->assertOk()
            ->assertJsonPath('data.variants.0.price.current', $this->montant(21000));
    }

    // -------------------------------------------------- confidentialité du stock

    /**
     * Publier son inventaire renseignerait la concurrence sur les volumes
     * écoulés. Le front dispose d'`orderable`, qui suffit à décider de l'état du
     * bouton d'ajout au panier.
     */
    public function test_les_quantites_de_stock_ne_sont_pas_publiques(): void
    {
        $produit = Product::factory()->create(['price' => 9000, 'stock_quantity' => 42]);
        ProductVariant::factory()->for($produit)->create(['stock_quantity' => 17]);

        $donnees = $this->getJson("/api/products/{$produit->id}")->assertOk()->json('data');

        $this->assertArrayNotHasKey('stock_quantity', $donnees);
        $this->assertArrayNotHasKey('stock_quantity', $donnees['variants'][0]);
    }

    public function test_un_client_connecte_ne_voit_pas_davantage_le_stock(): void
    {
        $produit = Product::factory()->create(['price' => 9000, 'stock_quantity' => 42]);

        $donnees = $this->getJson("/api/products/{$produit->id}", $this->bearer(User::factory()->create()))
            ->assertOk()->json('data');

        $this->assertArrayNotHasKey('stock_quantity', $donnees);
    }

    public function test_un_administrateur_voit_les_quantites(): void
    {
        $produit = Product::factory()->create(['price' => 9000, 'stock_quantity' => 42]);
        ProductVariant::factory()->for($produit)->create(['stock_quantity' => 17]);

        $donnees = $this->getJson("/api/products/{$produit->id}", $this->bearer(User::factory()->admin()->create()))
            ->assertOk()->json('data');

        $this->assertSame(42, $donnees['stock_quantity']);
        $this->assertSame(17, $donnees['variants'][0]['stock_quantity']);
    }

    // ------------------------------------------------------- saisie par l'admin

    /**
     * Sans ces deux champs dans les règles de validation, `validated()` les
     * écarterait : un administrateur ne pourrait jamais renseigner de prix, et
     * rien ne serait commandable.
     */
    public function test_un_administrateur_peut_saisir_le_prix_et_le_stock_d_un_produit(): void
    {
        $enAdmin = $this->bearer(User::factory()->admin()->create());

        $this->postJson('/api/admin/products', [
            'category_id'    => Category::factory()->create()->id,
            'code'           => 'SB-VENTE',
            'name'           => 'Article vendable',
            'price'          => 13500,
            'stock_quantity' => 25,
        ], $enAdmin)
            ->assertCreated()
            ->assertJsonPath('data.price.current', $this->montant(13500))
            ->assertJsonPath('data.orderable', true)
            ->assertJsonPath('data.stock_quantity', 25);

        $this->assertDatabaseHas('products', ['code' => 'SB-VENTE', 'stock_quantity' => 25]);
    }

    public function test_un_administrateur_peut_saisir_le_prix_d_une_declinaison(): void
    {
        $enAdmin = $this->bearer(User::factory()->admin()->create());
        $produit = Product::factory()->create();

        $this->postJson("/api/admin/products/{$produit->id}/variants", [
            'variant_name'   => 'Grand format',
            'price'          => 18000,
            'stock_quantity' => 6,
        ], $enAdmin)
            ->assertCreated()
            ->assertJsonPath('data.price.current', $this->montant(18000))
            ->assertJsonPath('data.orderable', true);

        $this->assertDatabaseHas('product_variants', ['variant_name' => 'Grand format', 'stock_quantity' => 6]);
    }

    public function test_un_prix_negatif_est_refuse(): void
    {
        $enAdmin = $this->bearer(User::factory()->admin()->create());

        $this->postJson('/api/admin/products', [
            'category_id' => Category::factory()->create()->id,
            'code'        => 'SB-NEG',
            'name'        => 'Prix négatif',
            'price'       => -100,
        ], $enAdmin)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['price']);
    }
}
