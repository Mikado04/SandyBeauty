<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductWriteTest extends TestCase
{
    use RefreshDatabase;

    private Category $categorie;

    /** @var array<string, string> */
    private array $enAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->enAdmin   = $this->bearer(User::factory()->admin()->create());
        $this->categorie = Category::factory()->create();
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $remplacements = []): array
    {
        return array_merge([
            'category_id' => $this->categorie->id,
            'code'        => 'SB-TEST-1',
            'name'        => 'Crème hydratante éclat',
        ], $remplacements);
    }

    // ---------------------------------------------------------------- création

    public function test_un_admin_peut_creer_un_produit(): void
    {
        $reponse = $this->postJson('/api/admin/products', $this->payload([
            'format'      => '50 ml',
            'pao_months'  => 12,
            'price_min'   => 5000,
            'price_max'   => 7500,
            'description' => 'Une description.',
            'sort_order'  => 3,
        ]), $this->enAdmin);

        $reponse->assertCreated()
            ->assertJsonPath('data.name', 'Crème hydratante éclat')
            ->assertJsonPath('data.format', '50 ml')
            ->assertJsonPath('data.pao_months', 12)
            ->assertJsonPath('data.category.id', $this->categorie->id)
            ->assertJsonPath('data.collection.id', $this->categorie->collection_id);

        $this->assertSame(5000.0, (float) $reponse->json('data.price.min'));
        $this->assertSame(7500.0, (float) $reponse->json('data.price.max'));
        $this->assertDatabaseHas('products', ['code' => 'SB-TEST-1']);
    }

    public function test_le_slug_est_deduit_du_nom(): void
    {
        $this->postJson('/api/admin/products', $this->payload(), $this->enAdmin)
            ->assertCreated()
            ->assertJsonPath('data.slug', 'creme-hydratante-eclat');
    }

    /**
     * price_currency, in_stock et sort_order ont leur valeur par défaut définie
     * en base, pas dans le modèle : sans un refresh() côté contrôleur, la
     * réponse de création les renverrait à null alors que la lecture ultérieure
     * donnerait FCFA / true / 0.
     */
    public function test_les_valeurs_par_defaut_de_la_base_figurent_dans_la_reponse(): void
    {
        $this->postJson('/api/admin/products', $this->payload(), $this->enAdmin)
            ->assertCreated()
            ->assertJsonPath('data.price.currency', 'FCFA')
            ->assertJsonPath('data.in_stock', true);
    }

    /**
     * Le contrat promet une seule forme d'objet produit. Si l'écriture et la
     * lecture divergent, le front doit gérer deux vérités.
     */
    public function test_la_reponse_d_ecriture_est_identique_a_la_lecture_publique(): void
    {
        $ecriture = $this->postJson('/api/admin/products', $this->payload(), $this->enAdmin)
            ->assertCreated()
            ->json('data');

        $lecture = $this->getJson("/api/products/{$ecriture['id']}")->assertOk()->json('data');

        foreach ($ecriture as $cle => $valeur) {
            $this->assertSame($valeur, $lecture[$cle] ?? null, "Le champ « $cle » diffère entre écriture et lecture.");
        }
    }

    // -------------------------------------------------------------- validation

    public function test_les_champs_obligatoires_sont_exiges(): void
    {
        $this->postJson('/api/admin/products', [], $this->enAdmin)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['category_id', 'code', 'name']);
    }

    public function test_un_code_deja_pris_est_refuse(): void
    {
        Product::factory()->for($this->categorie)->create(['code' => 'SB-TEST-1']);

        $this->postJson('/api/admin/products', $this->payload(), $this->enAdmin)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code']);
    }

    public function test_une_categorie_inexistante_est_refusee(): void
    {
        $this->postJson('/api/admin/products', $this->payload(['category_id' => 999999]), $this->enAdmin)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['category_id']);
    }

    public function test_un_prix_max_inferieur_au_min_est_refuse(): void
    {
        $this->postJson('/api/admin/products', $this->payload([
            'price_min' => 9000,
            'price_max' => 3000,
        ]), $this->enAdmin)->assertUnprocessable()->assertJsonValidationErrors(['price_max']);
    }

    /**
     * Un prix plancher sans plafond est un cas légitime : la règle de cohérence
     * ne doit pas se déclencher quand price_max est absent.
     */
    public function test_un_prix_minimum_seul_est_accepte(): void
    {
        $this->postJson('/api/admin/products', $this->payload(['price_min' => 4000]), $this->enAdmin)
            ->assertCreated();
    }

    public function test_un_pao_hors_bornes_est_refuse(): void
    {
        $this->postJson('/api/admin/products', $this->payload(['pao_months' => 500]), $this->enAdmin)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['pao_months']);
    }

    public function test_un_slug_deja_pris_est_refuse(): void
    {
        Product::factory()->for($this->categorie)->create(['slug' => 'deja-pris']);

        $this->postJson('/api/admin/products', $this->payload(['slug' => 'deja-pris']), $this->enAdmin)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['slug']);
    }

    // ------------------------------------------------------------ modification

    public function test_une_modification_partielle_preserve_les_autres_champs(): void
    {
        $produit = Product::factory()->for($this->categorie)->create([
            'name'       => 'Ancien nom',
            'format'     => '30 ml',
            'pao_months' => 6,
        ]);

        $this->putJson("/api/admin/products/{$produit->id}", ['name' => 'Nouveau nom'], $this->enAdmin)
            ->assertOk()
            ->assertJsonPath('data.name', 'Nouveau nom')
            ->assertJsonPath('data.format', '30 ml')
            ->assertJsonPath('data.pao_months', 6);
    }

    /**
     * Régénérer le slug à chaque renommage casserait les URLs publiques déjà
     * partagées.
     */
    public function test_le_slug_n_est_pas_regenere_a_la_modification(): void
    {
        $produit = Product::factory()->for($this->categorie)->create(['slug' => 'slug-origine']);

        $this->putJson("/api/admin/products/{$produit->id}", ['name' => 'Tout autre nom'], $this->enAdmin)
            ->assertOk()
            ->assertJsonPath('data.slug', 'slug-origine');
    }

    public function test_un_produit_peut_conserver_son_propre_code(): void
    {
        $produit = Product::factory()->for($this->categorie)->create(['code' => 'SB-GARDE']);

        $this->putJson("/api/admin/products/{$produit->id}", ['code' => 'SB-GARDE'], $this->enAdmin)
            ->assertOk();
    }

    public function test_le_code_d_un_autre_produit_est_refuse(): void
    {
        $produit = Product::factory()->for($this->categorie)->create();
        $autre   = Product::factory()->for($this->categorie)->create(['code' => 'SB-AUTRE']);

        $this->putJson("/api/admin/products/{$produit->id}", ['code' => 'SB-AUTRE'], $this->enAdmin)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['code']);
    }

    public function test_modifier_un_produit_inexistant_renvoie_404(): void
    {
        $this->putJson('/api/admin/products/999999', ['name' => 'Fantôme'], $this->enAdmin)
            ->assertNotFound();
    }

    // -------------------------------------------------------------- suppression

    public function test_la_suppression_retire_le_produit(): void
    {
        $produit = Product::factory()->for($this->categorie)->create();

        $reponse = $this->deleteJson("/api/admin/products/{$produit->id}", [], $this->enAdmin);

        $reponse->assertNoContent();
        $this->assertSame('', $reponse->getContent());
        $this->assertDatabaseMissing('products', ['id' => $produit->id]);
    }

    public function test_supprimer_deux_fois_renvoie_404(): void
    {
        $produit = Product::factory()->for($this->categorie)->create();

        $this->deleteJson("/api/admin/products/{$produit->id}", [], $this->enAdmin)->assertNoContent();
        $this->deleteJson("/api/admin/products/{$produit->id}", [], $this->enAdmin)->assertNotFound();
    }
}
