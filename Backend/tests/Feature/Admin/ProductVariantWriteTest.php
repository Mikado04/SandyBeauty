<?php

namespace Tests\Feature\Admin;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductVariantWriteTest extends TestCase
{
    use RefreshDatabase;

    private Product $produit;

    /** @var array<string, string> */
    private array $enAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->enAdmin = $this->bearer(User::factory()->admin()->create());
        $this->produit = Product::factory()->create();
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $remplacements = []): array
    {
        return array_merge([
            'variant_name' => 'Peau sèche',
            'formulation'  => 'Texture riche',
            'specs'        => ['type_peau' => 'Sèche', 'benefice_cle' => 'Nutrition intense'],
        ], $remplacements);
    }

    private function creer(array $remplacements = []): array
    {
        return $this->postJson(
            "/api/admin/products/{$this->produit->id}/variants",
            $this->payload($remplacements),
            $this->enAdmin
        )->assertCreated()->json('data');
    }

    // ---------------------------------------------------------------- création

    public function test_un_admin_peut_ajouter_une_variante_a_un_produit(): void
    {
        $this->postJson("/api/admin/products/{$this->produit->id}/variants", $this->payload([
            'variant_code' => 'V-001',
            'price_min'    => 10000,
            'price_max'    => 12000,
            'sort_order'   => 2,
        ]), $this->enAdmin)
            ->assertCreated()
            ->assertJsonPath('data.variant_name', 'Peau sèche')
            ->assertJsonPath('data.variant_code', 'V-001')
            ->assertJsonPath('data.formulation', 'Texture riche')
            ->assertJsonPath('data.specs.type_peau', 'Sèche');

        $this->assertDatabaseHas('product_variants', [
            'product_id'   => $this->produit->id,
            'variant_code' => 'V-001',
        ]);
    }

    /**
     * ProductVariantResource lit la devise sur le produit parent, pas sur la
     * variante : une variante n'a pas de colonne price_currency.
     */
    public function test_la_devise_est_heritee_du_produit_parent(): void
    {
        $this->produit->update(['price_currency' => 'EUR']);

        $variante = $this->creer();

        $this->assertSame('EUR', $variante['price']['currency']);
    }

    public function test_les_valeurs_par_defaut_de_la_base_figurent_dans_la_reponse(): void
    {
        $variante = $this->creer();

        $this->assertTrue($variante['in_stock'], 'in_stock devrait valoir true par défaut.');
    }

    public function test_une_variante_sans_specs_renvoie_un_tableau_vide(): void
    {
        $variante = $this->creer(['specs' => null]);

        $this->assertSame([], $variante['specs']);
    }

    public function test_ajouter_une_variante_a_un_produit_inexistant_renvoie_404(): void
    {
        $this->postJson('/api/admin/products/999999/variants', $this->payload(), $this->enAdmin)
            ->assertNotFound();
    }

    // -------------------------------------------------------------- validation

    public function test_le_nom_de_variante_est_obligatoire(): void
    {
        $this->postJson("/api/admin/products/{$this->produit->id}/variants", [], $this->enAdmin)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['variant_name']);
    }

    /**
     * Le contrat décrit specs comme un dictionnaire clé -> chaîne, à afficher
     * tel quel. Rien ne l'appliquait avant cette règle : une valeur imbriquée
     * aurait été stockée puis renvoyée au front, qui ne sait pas l'afficher.
     */
    public function test_une_spec_qui_n_est_pas_une_chaine_est_refusee(): void
    {
        $this->postJson("/api/admin/products/{$this->produit->id}/variants", $this->payload([
            'specs' => ['type_peau' => ['valeur', 'imbriquee']],
        ]), $this->enAdmin)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['specs.type_peau']);
    }

    public function test_un_prix_max_inferieur_au_min_est_refuse(): void
    {
        $this->postJson("/api/admin/products/{$this->produit->id}/variants", $this->payload([
            'price_min' => 15000,
            'price_max' => 9000,
        ]), $this->enAdmin)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['price_max']);
    }

    // ------------------------------------------------------------ modification

    public function test_une_modification_partielle_preserve_les_autres_champs(): void
    {
        $variante = ProductVariant::factory()->for($this->produit)->create([
            'variant_name' => 'Ancien nom',
            'formulation'  => 'Texture légère',
        ]);

        $this->putJson("/api/admin/variants/{$variante->id}", ['variant_name' => 'Nouveau nom'], $this->enAdmin)
            ->assertOk()
            ->assertJsonPath('data.variant_name', 'Nouveau nom')
            ->assertJsonPath('data.formulation', 'Texture légère');
    }

    public function test_les_specs_peuvent_etre_remplacees(): void
    {
        $variante = ProductVariant::factory()->for($this->produit)->create([
            'specs' => ['type_peau' => 'Mixte'],
        ]);

        $this->putJson("/api/admin/variants/{$variante->id}", [
            'specs' => ['type_peau' => 'Grasse', 'texture' => 'Gel'],
        ], $this->enAdmin)
            ->assertOk()
            ->assertJsonPath('data.specs.type_peau', 'Grasse')
            ->assertJsonPath('data.specs.texture', 'Gel');
    }

    public function test_modifier_une_variante_inexistante_renvoie_404(): void
    {
        $this->putJson('/api/admin/variants/999999', ['variant_name' => 'Fantôme'], $this->enAdmin)
            ->assertNotFound();
    }

    // ------------------------------------------------------------- suppression

    public function test_la_suppression_retire_la_variante_sans_toucher_au_produit(): void
    {
        $variante = ProductVariant::factory()->for($this->produit)->create();

        $this->deleteJson("/api/admin/variants/{$variante->id}", [], $this->enAdmin)->assertNoContent();

        $this->assertDatabaseMissing('product_variants', ['id' => $variante->id]);
        $this->assertDatabaseHas('products', ['id' => $this->produit->id]);
    }

    /**
     * Une variante n'a pas d'existence propre : contrairement aux catégories et
     * collections, la cascade est ici le comportement voulu, pas un accident.
     */
    public function test_supprimer_un_produit_emporte_ses_variantes(): void
    {
        ProductVariant::factory()->count(3)->for($this->produit)->create();

        $this->deleteJson("/api/admin/products/{$this->produit->id}", [], $this->enAdmin)->assertNoContent();

        $this->assertSame(0, ProductVariant::where('product_id', $this->produit->id)->count());
    }

    // --------------------------------------------------- cohérence avec le front

    public function test_la_variante_apparait_a_l_identique_dans_la_fiche_publique(): void
    {
        $ecriture = $this->creer(['price_min' => 10000, 'price_max' => 12000]);

        $fiche   = $this->getJson("/api/products/{$this->produit->id}")->assertOk()->json('data');
        $lecture = collect($fiche['variants'])->firstWhere('id', $ecriture['id']);

        $this->assertNotNull($lecture, 'La variante créée est absente de la fiche produit.');
        $this->assertSame(array_keys($ecriture), array_keys($lecture));

        foreach ($ecriture as $cle => $valeur) {
            $this->assertSame($valeur, $lecture[$cle] ?? null, "Le champ « $cle » diffère entre écriture et lecture.");
        }
    }
}
