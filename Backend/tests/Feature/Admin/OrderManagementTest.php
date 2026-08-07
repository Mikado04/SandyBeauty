<?php

namespace Tests\Feature\Admin;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderManagementTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<string, string> */
    private array $enAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->enAdmin = $this->bearer(User::factory()->admin()->create());
    }

    // -------------------------------------------------------------------- liste

    public function test_un_administrateur_voit_toutes_les_commandes(): void
    {
        Order::factory()->count(4)->create();

        $this->getJson('/api/admin/orders', $this->enAdmin)
            ->assertOk()
            ->assertJsonCount(4, 'data');
    }

    public function test_un_client_n_accede_pas_a_la_liste_administrative(): void
    {
        Order::factory()->create();

        $this->getJson('/api/admin/orders', $this->bearer(User::factory()->create()))
            ->assertForbidden();
    }

    public function test_la_liste_se_filtre_par_statut(): void
    {
        Order::factory()->count(2)->withStatus(OrderStatus::Pending)->create();
        Order::factory()->withStatus(OrderStatus::Delivered)->create();

        $this->getJson('/api/admin/orders?status=delivered', $this->enAdmin)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status', 'delivered');
    }

    public function test_un_statut_inconnu_est_refuse(): void
    {
        $this->getJson('/api/admin/orders?status=inexistant', $this->enAdmin)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);
    }

    /**
     * Référence, nom et téléphone : les trois éléments dont dispose un
     * administrateur quand un client appelle pour suivre sa commande.
     */
    public function test_la_recherche_couvre_la_reference_le_nom_et_le_telephone(): void
    {
        $cible = Order::factory()->create([
            'customer_name'  => 'Awa Diallo',
            'customer_phone' => '+240 01 99 88 77',
        ]);
        Order::factory()->create(['customer_name' => 'Autre Personne', 'customer_phone' => '+240 05 00 00 00']);

        foreach ([$cible->reference, 'Awa', '99 88'] as $terme) {
            $this->getJson('/api/admin/orders?q=' . urlencode($terme), $this->enAdmin)
                ->assertOk()
                ->assertJsonCount(1, 'data')
                ->assertJsonPath('data.0.id', $cible->id);
        }
    }

    // ----------------------------------------------------------------- statuts

    public function test_une_commande_en_attente_peut_etre_confirmee(): void
    {
        $commande = Order::factory()->withStatus(OrderStatus::Pending)->create();

        $this->putJson("/api/admin/orders/{$commande->id}", ['status' => 'confirmed'], $this->enAdmin)
            ->assertOk()
            ->assertJsonPath('data.status', 'confirmed')
            ->assertJsonPath('data.status_label', 'Confirmée');

        $this->assertNotNull($commande->fresh()->confirmed_at);
    }

    public function test_le_cycle_complet_est_praticable(): void
    {
        $commande = Order::factory()->withStatus(OrderStatus::Pending)->create();

        foreach (['confirmed', 'shipped', 'delivered'] as $statut) {
            $this->forgetAuth();
            $this->putJson("/api/admin/orders/{$commande->id}", ['status' => $statut], $this->enAdmin)
                ->assertOk()
                ->assertJsonPath('data.status', $statut);
        }

        $this->assertTrue($commande->fresh()->status->estFinal());
    }

    /**
     * Le cycle est à sens unique : laisser repasser « livrée » en « en attente »
     * rendrait l'historique incompréhensible et fausserait la reprise de stock.
     */
    public function test_un_retour_en_arriere_est_refuse(): void
    {
        $commande = Order::factory()->withStatus(OrderStatus::Delivered)->create();

        $this->putJson("/api/admin/orders/{$commande->id}", ['status' => 'pending'], $this->enAdmin)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['status']);

        $this->assertSame(OrderStatus::Delivered, $commande->fresh()->status);
    }

    public function test_une_commande_annulee_n_evolue_plus(): void
    {
        $commande = Order::factory()->withStatus(OrderStatus::Cancelled)->create();

        foreach (['confirmed', 'shipped', 'delivered'] as $statut) {
            $this->forgetAuth();
            $this->putJson("/api/admin/orders/{$commande->id}", ['status' => $statut], $this->enAdmin)
                ->assertUnprocessable();
        }
    }

    public function test_une_expedition_ne_peut_plus_etre_annulee(): void
    {
        $commande = Order::factory()->withStatus(OrderStatus::Shipped)->create();

        $this->putJson("/api/admin/orders/{$commande->id}", ['status' => 'cancelled'], $this->enAdmin)
            ->assertUnprocessable();
    }

    /**
     * Un double clic dans l'interface d'administration est un cas normal.
     */
    public function test_reappliquer_le_meme_statut_ne_provoque_pas_d_erreur(): void
    {
        $commande = Order::factory()->withStatus(OrderStatus::Confirmed)->create();

        $this->putJson("/api/admin/orders/{$commande->id}", ['status' => 'confirmed'], $this->enAdmin)
            ->assertOk()
            ->assertJsonPath('data.status', 'confirmed');
    }

    public function test_un_client_ne_change_pas_le_statut_de_sa_commande(): void
    {
        $client   = User::factory()->create();
        $commande = Order::factory()->for($client)->withStatus(OrderStatus::Pending)->create();

        $this->putJson("/api/admin/orders/{$commande->id}", ['status' => 'delivered'], $this->bearer($client))
            ->assertForbidden();

        $this->assertSame(OrderStatus::Pending, $commande->fresh()->status);
    }

    // ------------------------------------------------------- reprise de stock

    public function test_annuler_rend_le_stock_suivi(): void
    {
        $variante = ProductVariant::factory()->create(['stock_quantity' => 7]);
        $commande = Order::factory()->withStatus(OrderStatus::Pending)->create();

        OrderItem::factory()->for($commande)->create([
            'product_id'         => $variante->product_id,
            'product_variant_id' => $variante->id,
            'quantity'           => 3,
        ]);

        $this->putJson("/api/admin/orders/{$commande->id}", ['status' => 'cancelled'], $this->enAdmin)
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');

        $this->assertSame(10, $variante->fresh()->stock_quantity);
        $this->assertNotNull($commande->fresh()->cancelled_at);
    }

    /**
     * `stock_quantity` à null signifie « non suivi » : il n'y a aucun compteur à
     * créditer, et surtout il ne faut pas en créer un.
     */
    public function test_annuler_ne_cree_pas_de_stock_la_ou_il_n_est_pas_suivi(): void
    {
        $variante = ProductVariant::factory()->create(['stock_quantity' => null]);
        $commande = Order::factory()->withStatus(OrderStatus::Pending)->create();

        OrderItem::factory()->for($commande)->create([
            'product_id'         => $variante->product_id,
            'product_variant_id' => $variante->id,
            'quantity'           => 3,
        ]);

        $this->putJson("/api/admin/orders/{$commande->id}", ['status' => 'cancelled'], $this->enAdmin)
            ->assertOk();

        $this->assertNull($variante->fresh()->stock_quantity);
    }

    /**
     * L'article a disparu du catalogue : il n'y a plus rien à créditer, et
     * l'annulation ne doit pas planter pour autant.
     */
    public function test_annuler_fonctionne_meme_si_l_article_a_ete_retire_du_catalogue(): void
    {
        $produit  = Product::factory()->create(['stock_quantity' => 5]);
        $commande = Order::factory()->withStatus(OrderStatus::Pending)->create();

        OrderItem::factory()->for($commande)->create([
            'product_id'         => $produit->id,
            'product_variant_id' => null,
            'quantity'           => 2,
        ]);

        $produit->delete();

        $this->putJson("/api/admin/orders/{$commande->id}", ['status' => 'cancelled'], $this->enAdmin)
            ->assertOk()
            ->assertJsonPath('data.status', 'cancelled');
    }

    public function test_le_stock_du_produit_est_rendu_quand_il_n_y_a_pas_de_declinaison(): void
    {
        $produit  = Product::factory()->create(['stock_quantity' => 4]);
        $commande = Order::factory()->withStatus(OrderStatus::Pending)->create();

        OrderItem::factory()->for($commande)->create([
            'product_id'         => $produit->id,
            'product_variant_id' => null,
            'quantity'           => 2,
        ]);

        $this->putJson("/api/admin/orders/{$commande->id}", ['status' => 'cancelled'], $this->enAdmin)
            ->assertOk();

        $this->assertSame(6, $produit->fresh()->stock_quantity);
    }
}
