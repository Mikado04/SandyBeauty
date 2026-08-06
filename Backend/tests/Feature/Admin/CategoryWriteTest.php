<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductCollection;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CategoryWriteTest extends TestCase
{
    use RefreshDatabase;

    private ProductCollection $collection;

    /** @var array<string, string> */
    private array $enAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->enAdmin    = $this->bearer(User::factory()->admin()->create());
        $this->collection = ProductCollection::factory()->create();
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $remplacements = []): array
    {
        return array_merge([
            'collection_id' => $this->collection->id,
            'name'          => 'Sérums Visage',
        ], $remplacements);
    }

    // ---------------------------------------------------------------- création

    public function test_un_admin_peut_creer_une_categorie(): void
    {
        $this->postJson('/api/admin/categories', $this->payload([
            'icon'       => '🧴',
            'sort_order' => 1,
        ]), $this->enAdmin)
            ->assertCreated()
            ->assertJsonPath('data.name', 'Sérums Visage')
            ->assertJsonPath('data.slug', 'serums-visage')
            ->assertJsonPath('data.icon', '🧴')
            ->assertJsonPath('data.collection_id', $this->collection->id)
            ->assertJsonPath('data.products_count', 0);

        $this->assertDatabaseHas('categories', ['slug' => 'serums-visage']);
    }

    public function test_les_champs_obligatoires_sont_exiges(): void
    {
        $this->postJson('/api/admin/categories', [], $this->enAdmin)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['collection_id', 'name']);
    }

    public function test_une_collection_inexistante_est_refusee(): void
    {
        $this->postJson('/api/admin/categories', $this->payload(['collection_id' => 999999]), $this->enAdmin)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['collection_id']);
    }

    public function test_un_slug_deja_pris_est_refuse(): void
    {
        Category::factory()->for($this->collection, 'collection')->create(['slug' => 'serums-visage']);

        $this->postJson('/api/admin/categories', $this->payload(), $this->enAdmin)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['slug']);
    }

    // ------------------------------------------------------------ modification

    public function test_une_modification_partielle_preserve_le_slug_et_les_autres_champs(): void
    {
        $categorie = Category::factory()->for($this->collection, 'collection')->create([
            'slug' => 'slug-origine',
            'icon' => '💧',
        ]);

        $this->putJson("/api/admin/categories/{$categorie->id}", ['name' => 'Nouveau nom'], $this->enAdmin)
            ->assertOk()
            ->assertJsonPath('data.name', 'Nouveau nom')
            ->assertJsonPath('data.slug', 'slug-origine')
            ->assertJsonPath('data.icon', '💧');
    }

    public function test_une_categorie_peut_changer_de_collection(): void
    {
        $categorie = Category::factory()->for($this->collection, 'collection')->create();
        $autre     = ProductCollection::factory()->create();

        $this->putJson("/api/admin/categories/{$categorie->id}", ['collection_id' => $autre->id], $this->enAdmin)
            ->assertOk()
            ->assertJsonPath('data.collection_id', $autre->id);
    }

    /**
     * `categories.products_count` est une colonne dénormalisée que rien ne met à
     * jour. L'API doit toujours servir le décompte calculé — c'est ce que fait
     * loadCount('products') côté contrôleur. Sans lui, la valeur périmée sortirait.
     */
    public function test_le_decompte_de_produits_est_calcule_et_non_lu_dans_la_colonne(): void
    {
        $categorie = Category::factory()->for($this->collection, 'collection')->create();
        Product::factory()->count(2)->for($categorie)->create();

        DB::table('categories')->where('id', $categorie->id)->update(['products_count' => 999]);

        $this->putJson("/api/admin/categories/{$categorie->id}", ['sort_order' => 4], $this->enAdmin)
            ->assertOk()
            ->assertJsonPath('data.products_count', 2);
    }

    public function test_la_reponse_d_ecriture_est_identique_a_la_lecture_publique(): void
    {
        $ecriture = $this->postJson('/api/admin/categories', $this->payload(), $this->enAdmin)
            ->assertCreated()
            ->json('data');

        $liste  = $this->getJson('/api/categories?collection=' . $this->collection->slug)->assertOk()->json('data');
        $lecture = collect($liste)->firstWhere('id', $ecriture['id']);

        $this->assertNotNull($lecture, 'La catégorie créée est absente de la liste publique.');

        foreach ($ecriture as $cle => $valeur) {
            $this->assertSame($valeur, $lecture[$cle] ?? null, "Le champ « $cle » diffère entre écriture et lecture.");
        }
    }

    // ------------------------------------------------------------- suppression

    /**
     * products.category_id est en cascadeOnDelete : sans garde côté contrôleur,
     * un seul DELETE effacerait tous les produits de la catégorie.
     */
    public function test_une_categorie_contenant_des_produits_ne_peut_pas_etre_supprimee(): void
    {
        $categorie = Category::factory()->for($this->collection, 'collection')->create();
        Product::factory()->count(2)->for($categorie)->create();

        $this->deleteJson("/api/admin/categories/{$categorie->id}", [], $this->enAdmin)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['category']);

        $this->assertDatabaseHas('categories', ['id' => $categorie->id]);
        $this->assertSame(2, Product::where('category_id', $categorie->id)->count());
    }

    public function test_une_categorie_vide_peut_etre_supprimee(): void
    {
        $categorie = Category::factory()->for($this->collection, 'collection')->create();

        $this->deleteJson("/api/admin/categories/{$categorie->id}", [], $this->enAdmin)->assertNoContent();

        $this->assertDatabaseMissing('categories', ['id' => $categorie->id]);
    }

    public function test_supprimer_une_categorie_inexistante_renvoie_404(): void
    {
        $this->deleteJson('/api/admin/categories/999999', [], $this->enAdmin)->assertNotFound();
    }
}
