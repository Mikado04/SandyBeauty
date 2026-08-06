<?php

namespace Tests\Feature\Admin;

use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ProductImageWriteTest extends TestCase
{
    use RefreshDatabase;

    private Product $produit;

    /** @var array<string, string> */
    private array $enAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        // Disque simulé : aucun fichier n'est écrit dans storage/app/public.
        //
        // On lui repasse explicitement l'`url` du vrai disque : Storage::fake()
        // remplace la configuration et perd cette clé, ce qui ferait renvoyer des
        // URL relatives. Sans ça, le test « l'URL est absolue » ne testerait que
        // le comportement du faux disque, pas la promesse du contrat.
        Storage::fake('public', ['url' => config('filesystems.disks.public.url')]);

        $this->enAdmin = $this->bearer(User::factory()->admin()->create());
        $this->produit = Product::factory()->create();
    }

    /**
     * Envoi multipart : postJson() encoderait le corps en JSON, ce qui ne peut
     * pas transporter un fichier. D'où post() et l'en-tête Accept ajouté à la
     * main pour que les erreurs de validation reviennent en JSON.
     */
    private function envoyer(array $champs = [], ?UploadedFile $fichier = null): TestResponse
    {
        return $this->post(
            "/api/admin/products/{$this->produit->id}/images",
            array_merge(['image' => $fichier ?? UploadedFile::fake()->image('serum.jpg')], $champs),
            array_merge($this->enAdmin, ['Accept' => 'application/json'])
        );
    }

    // ------------------------------------------------------------------- envoi

    public function test_un_admin_peut_envoyer_une_image(): void
    {
        $reponse = $this->envoyer(['alt' => 'Sérum hydratant sur fond clair'])->assertCreated();

        $reponse->assertJsonPath('data.alt', 'Sérum hydratant sur fond clair')
            ->assertJsonStructure(['data' => ['id', 'url', 'alt', 'is_primary', 'variant_id']]);

        $image = ProductImage::firstOrFail();
        Storage::disk('public')->assertExists($image->path);
        $this->assertStringStartsWith('produits/', $image->path);
    }

    /**
     * Le contrat promet des URL absolues directement utilisables dans `src`.
     */
    public function test_l_url_renvoyee_est_absolue(): void
    {
        $url = $this->envoyer()->assertCreated()->json('data.url');

        $this->assertStringStartsWith(config('app.url'), $url);
    }

    /**
     * Le stockage est un détail d'implémentation : le front ne doit jamais voir
     * le chemin interne, sinon il pourrait le reconstruire à la main et un
     * changement de disque le casserait.
     */
    public function test_le_chemin_interne_n_est_jamais_expose(): void
    {
        $donnees = $this->envoyer()->assertCreated()->json('data');

        $this->assertArrayNotHasKey('path', $donnees);
    }

    // -------------------------------------------------- règle du visuel principal

    /**
     * primaryImage() se rabat sur la première image par sort_order même si
     * aucune n'est marquée : le site public afficherait donc un visuel alors que
     * l'administration dirait « aucun principal ». On promeut d'office.
     */
    public function test_la_premiere_image_devient_principale_d_office(): void
    {
        $this->envoyer()->assertCreated()->assertJsonPath('data.is_primary', true);
    }

    public function test_la_deuxieme_image_n_est_pas_principale(): void
    {
        $this->envoyer()->assertCreated();
        $this->envoyer()->assertCreated()->assertJsonPath('data.is_primary', false);
    }

    public function test_un_seul_visuel_principal_par_produit(): void
    {
        $premiere = $this->envoyer()->assertCreated()->json('data.id');
        $seconde  = $this->envoyer(['is_primary' => true])->assertCreated()->json('data.id');

        $this->assertFalse(ProductImage::findOrFail($premiere)->is_primary);
        $this->assertTrue(ProductImage::findOrFail($seconde)->is_primary);
        $this->assertSame(1, ProductImage::where('product_id', $this->produit->id)
            ->where('is_primary', true)->count());
    }

    public function test_designer_une_principale_par_put_retire_le_drapeau_des_autres(): void
    {
        $premiere = ProductImage::factory()->for($this->produit)->primary()->create();
        $seconde  = ProductImage::factory()->for($this->produit)->create();

        $this->putJson("/api/admin/images/{$seconde->id}", ['is_primary' => true], $this->enAdmin)
            ->assertOk()
            ->assertJsonPath('data.is_primary', true);

        $this->assertFalse($premiere->fresh()->is_primary);
    }

    // -------------------------------------------------------------- validation

    public function test_un_fichier_qui_n_est_pas_une_image_est_refuse(): void
    {
        $this->envoyer([], UploadedFile::fake()->create('facture.pdf', 100, 'application/pdf'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['image']);

        $this->assertSame(0, ProductImage::count());
    }

    public function test_un_fichier_trop_lourd_est_refuse(): void
    {
        $this->envoyer([], UploadedFile::fake()->image('enorme.jpg')->size(5000))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['image']);
    }

    public function test_l_image_est_obligatoire_a_la_creation(): void
    {
        $this->postJson("/api/admin/products/{$this->produit->id}/images", [], $this->enAdmin)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['image']);
    }

    /**
     * Remplacer le fichier d'une image existante laisserait l'ancien orphelin
     * sur le disque : on refuse explicitement plutôt que d'ignorer le champ.
     */
    public function test_remplacer_le_fichier_par_un_put_est_refuse(): void
    {
        $image = ProductImage::factory()->for($this->produit)->create();

        $this->put("/api/admin/images/{$image->id}", [
            'image' => UploadedFile::fake()->image('autre.jpg'),
        ], array_merge($this->enAdmin, ['Accept' => 'application/json']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['image']);
    }

    /**
     * Sans cette règle, une image du produit A pourrait être rattachée à une
     * variante du produit B : le front changerait de visuel en sélectionnant une
     * déclinaison qui n'a rien à voir.
     */
    public function test_une_variante_d_un_autre_produit_est_refusee(): void
    {
        $etrangere = ProductVariant::factory()->create();

        $this->envoyer(['product_variant_id' => $etrangere->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['product_variant_id']);
    }

    public function test_une_variante_du_meme_produit_est_acceptee(): void
    {
        $variante = ProductVariant::factory()->for($this->produit)->create();

        $this->envoyer(['product_variant_id' => $variante->id])
            ->assertCreated()
            ->assertJsonPath('data.variant_id', $variante->id);
    }

    // ------------------------------------------------------------ modification

    public function test_les_metadonnees_peuvent_etre_modifiees(): void
    {
        $image = ProductImage::factory()->for($this->produit)->create(['alt' => 'Ancien texte']);

        $this->putJson("/api/admin/images/{$image->id}", [
            'alt'        => 'Nouveau texte alternatif',
            'sort_order' => 5,
        ], $this->enAdmin)
            ->assertOk()
            ->assertJsonPath('data.alt', 'Nouveau texte alternatif');

        $this->assertSame(5, $image->fresh()->sort_order);
    }

    // ------------------------------------------------------------- suppression

    public function test_la_suppression_retire_la_ligne_et_le_fichier(): void
    {
        $this->envoyer()->assertCreated();
        $image = ProductImage::firstOrFail();

        Storage::disk('public')->assertExists($image->path);

        $this->deleteJson("/api/admin/images/{$image->id}", [], $this->enAdmin)->assertNoContent();

        $this->assertDatabaseMissing('product_images', ['id' => $image->id]);
        Storage::disk('public')->assertMissing($image->path);
    }

    public function test_supprimer_la_principale_promeut_la_suivante(): void
    {
        $principale = ProductImage::factory()->for($this->produit)->primary()->create(['sort_order' => 0]);
        $suivante   = ProductImage::factory()->for($this->produit)->create(['sort_order' => 1]);

        $this->deleteJson("/api/admin/images/{$principale->id}", [], $this->enAdmin)->assertNoContent();

        $this->assertTrue($suivante->fresh()->is_primary);
    }

    /**
     * La cascade SQL efface les lignes sans déclencher d'événement Eloquent :
     * sans le hook sur Product, les fichiers resteraient sur le disque à jamais.
     */
    public function test_supprimer_un_produit_efface_aussi_les_fichiers_de_ses_images(): void
    {
        $this->envoyer()->assertCreated();
        $this->envoyer()->assertCreated();

        $chemins = ProductImage::where('product_id', $this->produit->id)->pluck('path');
        $this->assertCount(2, $chemins);

        $this->deleteJson("/api/admin/products/{$this->produit->id}", [], $this->enAdmin)->assertNoContent();

        $this->assertSame(0, ProductImage::where('product_id', $this->produit->id)->count());

        foreach ($chemins as $chemin) {
            Storage::disk('public')->assertMissing($chemin);
        }
    }

    // --------------------------------------------------- cohérence avec le front

    public function test_l_image_apparait_a_l_identique_dans_la_fiche_publique(): void
    {
        $ecriture = $this->envoyer(['alt' => 'Visuel principal'])->assertCreated()->json('data');

        $fiche = $this->getJson("/api/products/{$this->produit->id}")->assertOk()->json('data');

        $lecture = collect($fiche['images'])->firstWhere('id', $ecriture['id']);
        $this->assertNotNull($lecture, 'L\'image créée est absente de la fiche produit.');
        $this->assertSame($ecriture, $lecture);

        // `image` (singulier) est le visuel principal de la fiche.
        $this->assertSame($ecriture['url'], $fiche['image']['url']);
    }
}
