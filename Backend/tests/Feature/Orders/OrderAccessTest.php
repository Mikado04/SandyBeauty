<?php

namespace Tests\Feature\Orders;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_client_ne_voit_que_ses_propres_commandes(): void
    {
        $client = User::factory()->create();
        Order::factory()->count(2)->for($client)->create();
        Order::factory()->count(3)->create();

        $this->getJson('/api/orders', $this->bearer($client))
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }

    /**
     * 404 et non 403 : confirmer l'existence d'une commande qu'on n'a pas le droit
     * de voir laisserait énumérer les identifiants et déduire le volume d'activité
     * de la boutique.
     */
    public function test_la_commande_d_un_autre_est_introuvable_et_non_interdite(): void
    {
        $intrus   = User::factory()->create();
        $commande = Order::factory()->create();

        $this->getJson("/api/orders/{$commande->id}", $this->bearer($intrus))
            ->assertNotFound();
    }

    public function test_un_client_lit_sa_propre_commande(): void
    {
        $client   = User::factory()->create();
        $commande = Order::factory()->for($client)->create();
        OrderItem::factory()->count(2)->for($commande)->create();

        $this->getJson("/api/orders/{$commande->id}", $this->bearer($client))
            ->assertOk()
            ->assertJsonPath('data.id', $commande->id)
            ->assertJsonCount(2, 'data.items');
    }

    public function test_un_administrateur_lit_n_importe_quelle_commande(): void
    {
        $commande = Order::factory()->create();

        $this->getJson("/api/orders/{$commande->id}", $this->bearer(User::factory()->admin()->create()))
            ->assertOk()
            ->assertJsonPath('data.id', $commande->id);
    }

    public function test_la_liste_exige_une_authentification(): void
    {
        Order::factory()->create();

        $this->getJson('/api/orders')->assertUnauthorized();
    }

    public function test_les_commandes_sont_listees_de_la_plus_recente_a_la_plus_ancienne(): void
    {
        $client = User::factory()->create();

        $ancienne = Order::factory()->for($client)->create();
        $recente  = Order::factory()->for($client)->create();

        $this->getJson('/api/orders', $this->bearer($client))
            ->assertOk()
            ->assertJsonPath('data.0.id', $recente->id)
            ->assertJsonPath('data.1.id', $ancienne->id);
    }

    /**
     * Le contrat retire `meta.links` de toutes les collections paginées : la
     * pagination des commandes doit suivre la même forme que celle du catalogue.
     */
    public function test_la_pagination_suit_la_forme_du_contrat(): void
    {
        $client = User::factory()->create();
        Order::factory()->count(3)->for($client)->create();

        $reponse = $this->getJson('/api/orders', $this->bearer($client))->assertOk();

        $reponse->assertJsonStructure(['data', 'meta' => ['current_page', 'per_page', 'last_page', 'total']]);
        $this->assertArrayNotHasKey('links', $reponse->json('meta'));
        $this->assertArrayNotHasKey('links', $reponse->json());
    }

    public function test_le_nombre_de_lignes_accompagne_chaque_commande_de_la_liste(): void
    {
        $client   = User::factory()->create();
        $commande = Order::factory()->for($client)->create();
        OrderItem::factory()->count(3)->for($commande)->create();

        $this->getJson('/api/orders', $this->bearer($client))
            ->assertOk()
            ->assertJsonPath('data.0.items_count', 3);
    }
}
