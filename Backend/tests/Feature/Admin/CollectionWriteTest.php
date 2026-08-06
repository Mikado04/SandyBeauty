<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\ProductCollection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CollectionWriteTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<string, string> */
    private array $enAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->enAdmin = $this->bearer(User::factory()->admin()->create());
    }

    // ---------------------------------------------------------------- création

    public function test_un_admin_peut_creer_une_collection(): void
    {
        $this->postJson('/api/admin/collections', [
            'name'              => 'Soins Éclat Naturel',
            'positioning'       => 'Haut de gamme accessible',
            'packaging'         => 'Flacon verre ambré',
            'price_positioning' => '12 000 - 20 000 FCFA',
            'sort_order'        => 2,
        ], $this->enAdmin)
            ->assertCreated()
            ->assertJsonPath('data.name', 'Soins Éclat Naturel')
            ->assertJsonPath('data.slug', 'soins-eclat-naturel')
            ->assertJsonPath('data.packaging', 'Flacon verre ambré')
            ->assertJsonPath('data.price_positioning', '12 000 - 20 000 FCFA');

        $this->assertDatabaseHas('collections', ['slug' => 'soins-eclat-naturel']);
    }

    /**
     * ProductCollectionResource expose categories_count via whenCounted() : sans
     * loadCount() côté contrôleur, la clé disparaît purement et simplement de la
     * réponse d'écriture, alors qu'elle est présente en lecture.
     */
    public function test_le_decompte_de_categories_est_present_des_la_creation(): void
    {
        $reponse = $this->postJson('/api/admin/collections', ['name' => 'Nouvelle'], $this->enAdmin)
            ->assertCreated();

        $this->assertArrayHasKey('categories_count', $reponse->json('data'));
        $reponse->assertJsonPath('data.categories_count', 0);
    }

    public function test_le_decompte_de_categories_suit_les_ajouts(): void
    {
        $collection = ProductCollection::factory()->create();
        Category::factory()->count(3)->for($collection, 'collection')->create();

        $this->putJson("/api/admin/collections/{$collection->id}", ['sort_order' => 1], $this->enAdmin)
            ->assertOk()
            ->assertJsonPath('data.categories_count', 3);
    }

    public function test_le_nom_est_obligatoire(): void
    {
        $this->postJson('/api/admin/collections', [], $this->enAdmin)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);
    }

    public function test_un_slug_deja_pris_est_refuse(): void
    {
        ProductCollection::factory()->create(['slug' => 'soins-eclat-naturel']);

        $this->postJson('/api/admin/collections', ['name' => 'Soins Éclat Naturel'], $this->enAdmin)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['slug']);
    }

    // ------------------------------------------------------------ modification

    public function test_une_modification_partielle_preserve_le_slug_et_les_autres_champs(): void
    {
        $collection = ProductCollection::factory()->create([
            'slug'      => 'slug-origine',
            'packaging' => 'Flacon verre ambré',
        ]);

        $this->putJson("/api/admin/collections/{$collection->id}", ['name' => 'Nouveau nom'], $this->enAdmin)
            ->assertOk()
            ->assertJsonPath('data.name', 'Nouveau nom')
            ->assertJsonPath('data.slug', 'slug-origine')
            ->assertJsonPath('data.packaging', 'Flacon verre ambré');
    }

    public function test_une_collection_peut_conserver_son_propre_slug(): void
    {
        $collection = ProductCollection::factory()->create(['slug' => 'a-garder']);

        $this->putJson("/api/admin/collections/{$collection->id}", ['slug' => 'a-garder'], $this->enAdmin)
            ->assertOk();
    }

    public function test_la_reponse_d_ecriture_a_la_meme_forme_que_la_lecture_publique(): void
    {
        $ecriture = $this->postJson('/api/admin/collections', ['name' => 'Comparaison'], $this->enAdmin)
            ->assertCreated()
            ->json('data');

        $liste   = $this->getJson('/api/collections')->assertOk()->json('data');
        $lecture = collect($liste)->firstWhere('id', $ecriture['id']);

        $this->assertNotNull($lecture, 'La collection créée est absente de la liste publique.');
        $this->assertSame(array_keys($ecriture), array_keys($lecture));

        foreach ($ecriture as $cle => $valeur) {
            $this->assertSame($valeur, $lecture[$cle] ?? null, "Le champ « $cle » diffère entre écriture et lecture.");
        }
    }

    // ------------------------------------------------------------- suppression

    /**
     * La cascade est en chaîne : collection -> catégories -> produits. Sans
     * garde, un DELETE pourrait effacer un pan entier du catalogue.
     */
    public function test_une_collection_contenant_des_categories_ne_peut_pas_etre_supprimee(): void
    {
        $collection = ProductCollection::factory()->create();
        Category::factory()->count(2)->for($collection, 'collection')->create();

        $this->deleteJson("/api/admin/collections/{$collection->id}", [], $this->enAdmin)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['collection']);

        $this->assertDatabaseHas('collections', ['id' => $collection->id]);
        $this->assertSame(2, Category::where('collection_id', $collection->id)->count());
    }

    public function test_une_collection_vide_peut_etre_supprimee(): void
    {
        $collection = ProductCollection::factory()->create();

        $this->deleteJson("/api/admin/collections/{$collection->id}", [], $this->enAdmin)->assertNoContent();

        $this->assertDatabaseMissing('collections', ['id' => $collection->id]);
    }

    public function test_supprimer_une_collection_inexistante_renvoie_404(): void
    {
        $this->deleteJson('/api/admin/collections/999999', [], $this->enAdmin)->assertNotFound();
    }
}
