<?php

namespace Tests\Feature\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlaceOrderTest extends TestCase
{
    use RefreshDatabase;

    private User $client;

    /** @var array<string, string> */
    private array $enClient;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client   = User::factory()->create(['name' => 'Awa Diallo', 'email' => 'awa@example.test']);
        $this->enClient = $this->bearer($this->client);
    }

    /**
     * Un article vendable : prix unitaire renseigné et en stock. Les factories du
     * catalogue ne posent que `price_min` / `price_max` — la fourchette
     * d'affichage — donc `price` est null par défaut, ce qui reflète l'état réel
     * du catalogue.
     */
    private function varianteVendable(array $attributs = []): ProductVariant
    {
        return ProductVariant::factory()
            ->for(Product::factory()->create(['name' => 'Sérum Éclat', 'code' => 'SB-001']))
            ->create(array_merge(['variant_name' => 'Peau sèche', 'price' => 12000, 'in_stock' => true], $attributs));
    }

    /**
     * @param  array<int, array<string, mixed>>  $lignes
     * @return array<string, mixed>
     */
    private function payload(array $lignes, array $remplacements = []): array
    {
        return array_merge([
            'items'            => $lignes,
            'customer_phone'   => '+240 01 02 03 04',
            'delivery_address' => 'Malabo II, Buena Esperanza',
        ], $remplacements);
    }

    // ------------------------------------------------------------------- accès

    public function test_commander_exige_une_authentification(): void
    {
        $variante = $this->varianteVendable();

        $this->postJson('/api/orders', $this->payload([
            ['product_id' => $variante->product_id, 'product_variant_id' => $variante->id, 'quantity' => 1],
        ]))->assertUnauthorized();

        $this->assertSame(0, Order::count());
    }

    // ------------------------------------------------------------ cas nominal

    public function test_un_client_peut_passer_commande(): void
    {
        $variante = $this->varianteVendable();

        $reponse = $this->postJson('/api/orders', $this->payload([
            ['product_id' => $variante->product_id, 'product_variant_id' => $variante->id, 'quantity' => 2],
        ]), $this->enClient);

        $reponse->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.status_label', 'En attente de confirmation')
            ->assertJsonPath('data.total', $this->montant(24000))
            ->assertJsonPath('data.currency', 'FCFA')
            ->assertJsonPath('data.items.0.unit_price', $this->montant(12000))
            ->assertJsonPath('data.items.0.quantity', 2)
            ->assertJsonPath('data.items.0.line_total', $this->montant(24000))
            ->assertJsonPath('data.items.0.product_name', 'Sérum Éclat')
            ->assertJsonPath('data.items.0.variant_name', 'Peau sèche');

        $this->assertDatabaseHas('orders', ['user_id' => $this->client->id, 'total' => 24000.00]);
    }

    public function test_la_reference_est_lisible_et_unique(): void
    {
        $variante = $this->varianteVendable();
        $ligne    = ['product_id' => $variante->product_id, 'product_variant_id' => $variante->id, 'quantity' => 1];

        $premiere = $this->postJson('/api/orders', $this->payload([$ligne]), $this->enClient)
            ->assertCreated()->json('data.reference');

        $seconde = $this->postJson('/api/orders', $this->payload([$ligne]), $this->enClient)
            ->assertCreated()->json('data.reference');

        $this->assertMatchesRegularExpression('/^SB-\d{4}-\d{6}$/', $premiere);
        $this->assertNotSame($premiere, $seconde);
    }

    public function test_le_nom_et_le_courriel_sont_repris_du_compte(): void
    {
        $variante = $this->varianteVendable();

        $this->postJson('/api/orders', $this->payload([
            ['product_id' => $variante->product_id, 'product_variant_id' => $variante->id, 'quantity' => 1],
        ]), $this->enClient)
            ->assertCreated()
            ->assertJsonPath('data.customer.name', 'Awa Diallo')
            ->assertJsonPath('data.customer.email', 'awa@example.test');
    }

    // ------------------------------------------------- l'argent vient du serveur

    /**
     * Le test le plus important du lot : un client qui envoie ses propres prix ne
     * doit pas les voir appliqués. La requête ne porte que des identifiants et des
     * quantités, tout montant est relu en base.
     */
    public function test_les_prix_envoyes_par_le_client_sont_ignores(): void
    {
        $variante = $this->varianteVendable(['price' => 12000]);

        $this->postJson('/api/orders', $this->payload([
            [
                'product_id'         => $variante->product_id,
                'product_variant_id' => $variante->id,
                'quantity'           => 1,
                'unit_price'         => 1,
                'line_total'         => 1,
            ],
        ], ['total' => 1]), $this->enClient)
            ->assertCreated()
            ->assertJsonPath('data.total', $this->montant(12000))
            ->assertJsonPath('data.items.0.unit_price', $this->montant(12000));
    }

    public function test_une_variante_sans_prix_propre_herite_de_celui_du_produit(): void
    {
        $produit  = Product::factory()->create(['price' => 8000]);
        $variante = ProductVariant::factory()->for($produit)->create(['price' => null]);

        $this->postJson('/api/orders', $this->payload([
            ['product_id' => $produit->id, 'product_variant_id' => $variante->id, 'quantity' => 1],
        ]), $this->enClient)
            ->assertCreated()
            ->assertJsonPath('data.items.0.unit_price', $this->montant(8000));
    }

    public function test_le_prix_de_la_variante_prime_sur_celui_du_produit(): void
    {
        $produit  = Product::factory()->create(['price' => 8000]);
        $variante = ProductVariant::factory()->for($produit)->create(['price' => 15000]);

        $this->postJson('/api/orders', $this->payload([
            ['product_id' => $produit->id, 'product_variant_id' => $variante->id, 'quantity' => 1],
        ]), $this->enClient)
            ->assertCreated()
            ->assertJsonPath('data.items.0.unit_price', $this->montant(15000));
    }

    /**
     * 86 % du catalogue réel n'a aucun prix : le refus doit être explicite et
     * nommer l'article, sinon l'erreur est incompréhensible côté client.
     */
    public function test_un_article_sans_prix_est_refuse(): void
    {
        $variante = $this->varianteVendable(['price' => null]);

        $this->postJson('/api/orders', $this->payload([
            ['product_id' => $variante->product_id, 'product_variant_id' => $variante->id, 'quantity' => 1],
        ]), $this->enClient)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['items.0.quantity'])
            ->assertJsonFragment(['« Sérum Éclat — Peau sèche » n\'a pas de prix : cet article n\'est pas vendable en ligne.']);

        $this->assertSame(0, Order::count());
    }

    // ------------------------------------------------------------------- stock

    public function test_un_article_en_rupture_est_refuse(): void
    {
        $variante = $this->varianteVendable(['in_stock' => false]);

        $this->postJson('/api/orders', $this->payload([
            ['product_id' => $variante->product_id, 'product_variant_id' => $variante->id, 'quantity' => 1],
        ]), $this->enClient)->assertUnprocessable();

        $this->assertSame(0, Order::count());
    }

    public function test_le_stock_suivi_est_decremente(): void
    {
        $variante = $this->varianteVendable(['stock_quantity' => 10]);

        $this->postJson('/api/orders', $this->payload([
            ['product_id' => $variante->product_id, 'product_variant_id' => $variante->id, 'quantity' => 3],
        ]), $this->enClient)->assertCreated();

        $this->assertSame(7, $variante->fresh()->stock_quantity);
    }

    public function test_une_quantite_superieure_au_stock_est_refusee(): void
    {
        $variante = $this->varianteVendable(['stock_quantity' => 2]);

        $this->postJson('/api/orders', $this->payload([
            ['product_id' => $variante->product_id, 'product_variant_id' => $variante->id, 'quantity' => 5],
        ]), $this->enClient)
            ->assertUnprocessable()
            ->assertJsonFragment(['Il ne reste que 2 unité(s) de « Sérum Éclat — Peau sèche ».']);

        $this->assertSame(2, $variante->fresh()->stock_quantity, 'Le stock ne doit pas bouger sur un refus.');
        $this->assertSame(0, Order::count());
    }

    /**
     * `stock_quantity` à null signifie « stock non suivi » : seul `in_stock`
     * décide, et aucun compteur ne doit être touché.
     */
    public function test_un_stock_non_suivi_n_est_jamais_decremente(): void
    {
        $variante = $this->varianteVendable(['stock_quantity' => null]);

        $this->postJson('/api/orders', $this->payload([
            ['product_id' => $variante->product_id, 'product_variant_id' => $variante->id, 'quantity' => 50],
        ]), $this->enClient)->assertCreated();

        $this->assertNull($variante->fresh()->stock_quantity);
    }

    /**
     * Deux lignes du même article passeraient chacune le contrôle de stock alors
     * que leur somme le dépasse. Les quantités doivent être additionnées avant
     * vérification, sinon la commande survend.
     */
    public function test_deux_lignes_du_meme_article_sont_fusionnees_avant_controle(): void
    {
        $variante = $this->varianteVendable(['stock_quantity' => 4]);
        $ligne    = ['product_id' => $variante->product_id, 'product_variant_id' => $variante->id];

        $this->postJson('/api/orders', $this->payload([
            $ligne + ['quantity' => 3],
            $ligne + ['quantity' => 3],
        ]), $this->enClient)
            ->assertUnprocessable()
            ->assertJsonFragment(['Il ne reste que 4 unité(s) de « Sérum Éclat — Peau sèche ».']);

        $this->assertSame(4, $variante->fresh()->stock_quantity);
    }

    public function test_deux_lignes_du_meme_article_ne_forment_qu_une_seule_ligne(): void
    {
        $variante = $this->varianteVendable(['stock_quantity' => 10]);
        $ligne    = ['product_id' => $variante->product_id, 'product_variant_id' => $variante->id];

        $this->postJson('/api/orders', $this->payload([
            $ligne + ['quantity' => 2],
            $ligne + ['quantity' => 3],
        ]), $this->enClient)
            ->assertCreated()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.quantity', 5)
            ->assertJsonPath('data.total', $this->montant(60000));

        $this->assertSame(5, $variante->fresh()->stock_quantity);
    }

    // -------------------------------------------------------------- validation

    /**
     * Les 37 produits du catalogue ont tous des déclinaisons : commander « le
     * produit » sans préciser laquelle serait ambigu à la préparation.
     */
    public function test_un_produit_a_declinaisons_exige_qu_on_en_choisisse_une(): void
    {
        $variante = $this->varianteVendable();

        $this->postJson('/api/orders', $this->payload([
            ['product_id' => $variante->product_id, 'quantity' => 1],
        ]), $this->enClient)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['items.0.product_variant_id']);
    }

    public function test_un_produit_sans_declinaison_se_commande_directement(): void
    {
        $produit = Product::factory()->create(['price' => 5000]);

        $this->postJson('/api/orders', $this->payload([
            ['product_id' => $produit->id, 'quantity' => 2],
        ]), $this->enClient)
            ->assertCreated()
            ->assertJsonPath('data.items.0.variant_name', null)
            ->assertJsonPath('data.total', $this->montant(10000));
    }

    public function test_une_declinaison_d_un_autre_produit_est_refusee(): void
    {
        $variante  = $this->varianteVendable();
        $etrangere = ProductVariant::factory()->create(['price' => 9000]);

        $this->postJson('/api/orders', $this->payload([
            ['product_id' => $variante->product_id, 'product_variant_id' => $etrangere->id, 'quantity' => 1],
        ]), $this->enClient)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['items.0.product_variant_id']);
    }

    public function test_une_selection_vide_est_refusee(): void
    {
        $this->postJson('/api/orders', $this->payload([]), $this->enClient)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['items']);
    }

    public function test_le_telephone_et_l_adresse_sont_obligatoires(): void
    {
        $variante = $this->varianteVendable();

        $this->postJson('/api/orders', [
            'items' => [['product_id' => $variante->product_id, 'product_variant_id' => $variante->id, 'quantity' => 1]],
        ], $this->enClient)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['customer_phone', 'delivery_address']);
    }

    public function test_une_quantite_hors_bornes_est_refusee(): void
    {
        $variante = $this->varianteVendable();
        $ligne    = ['product_id' => $variante->product_id, 'product_variant_id' => $variante->id];

        foreach ([0, -1, 100] as $quantite) {
            $this->postJson('/api/orders', $this->payload([$ligne + ['quantity' => $quantite]]), $this->enClient)
                ->assertUnprocessable()
                ->assertJsonValidationErrors(['items.0.quantity']);
        }
    }

    // --------------------------------------------------------------- instantané

    /**
     * Une commande est un engagement : elle ne doit pas se réécrire parce que le
     * catalogue a bougé.
     */
    public function test_la_commande_ne_bouge_pas_quand_le_produit_change(): void
    {
        $variante = $this->varianteVendable(['price' => 12000]);

        $commandeId = $this->postJson('/api/orders', $this->payload([
            ['product_id' => $variante->product_id, 'product_variant_id' => $variante->id, 'quantity' => 1],
        ]), $this->enClient)->assertCreated()->json('data.id');

        $variante->product->update(['name' => 'Nom totalement différent']);
        $variante->update(['price' => 99000, 'variant_name' => 'Autre déclinaison']);

        $this->forgetAuth();
        $this->getJson("/api/orders/$commandeId", $this->enClient)
            ->assertOk()
            ->assertJsonPath('data.items.0.product_name', 'Sérum Éclat')
            ->assertJsonPath('data.items.0.variant_name', 'Peau sèche')
            ->assertJsonPath('data.items.0.unit_price', $this->montant(12000))
            ->assertJsonPath('data.total', $this->montant(12000));
    }

    public function test_la_commande_survit_a_la_suppression_du_produit(): void
    {
        $variante = $this->varianteVendable();
        $produit  = $variante->product;

        $commandeId = $this->postJson('/api/orders', $this->payload([
            ['product_id' => $produit->id, 'product_variant_id' => $variante->id, 'quantity' => 1],
        ]), $this->enClient)->assertCreated()->json('data.id');

        $produit->delete();

        $this->forgetAuth();
        $this->getJson("/api/orders/$commandeId", $this->enClient)
            ->assertOk()
            ->assertJsonPath('data.items.0.product_name', 'Sérum Éclat')
            ->assertJsonPath('data.items.0.product_id', null)
            ->assertJsonPath('data.items.0.still_in_catalogue', false)
            ->assertJsonPath('data.total', $this->montant(12000));
    }

    public function test_une_commande_nait_en_attente_de_confirmation(): void
    {
        $variante = $this->varianteVendable();

        $this->postJson('/api/orders', $this->payload([
            ['product_id' => $variante->product_id, 'product_variant_id' => $variante->id, 'quantity' => 1],
        ]), $this->enClient)->assertCreated();

        $this->assertSame(OrderStatus::Pending, Order::firstOrFail()->status);
        $this->assertNull(Order::firstOrFail()->confirmed_at);
    }
}
