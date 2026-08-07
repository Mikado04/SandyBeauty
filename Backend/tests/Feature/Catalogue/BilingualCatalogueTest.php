<?php

namespace Tests\Feature\Catalogue;

use App\Models\Category;
use App\Models\CompanyInfo;
use App\Models\Product;
use App\Models\ProductCollection;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BilingualCatalogueTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Un produit traduit dans les deux langues.
     *
     * Rappel du schéma : la colonne sans suffixe porte le français (le contenu
     * d'origine), `_es` porte l'espagnol.
     */
    private function produitBilingue(array $remplacements = []): Product
    {
        return Product::factory()->create(array_merge([
            'name'        => 'Gel Facial',
            'name_es'     => 'Gel Facial Español',
            'description' => 'Description française',
            'description_es' => 'Descripción española',
        ], $remplacements));
    }

    // ------------------------------------------------------- choix de la langue

    /**
     * Sandy Beauty S.L. vend en Guinée Équatoriale : l'espagnol est servi par
     * défaut, sans que le front ait à le demander.
     */
    public function test_l_espagnol_est_servi_par_defaut(): void
    {
        $produit = $this->produitBilingue();

        $this->getJson("/api/products/{$produit->id}")
            ->assertOk()
            ->assertJsonPath('data.name', 'Gel Facial Español')
            ->assertJsonPath('data.description', 'Descripción española');
    }

    public function test_le_parametre_lang_impose_le_francais(): void
    {
        $produit = $this->produitBilingue();

        $this->getJson("/api/products/{$produit->id}?lang=fr")
            ->assertOk()
            ->assertJsonPath('data.name', 'Gel Facial')
            ->assertJsonPath('data.description', 'Description française');
    }

    public function test_l_en_tete_accept_language_est_respecte(): void
    {
        $produit = $this->produitBilingue();

        $this->getJson("/api/products/{$produit->id}", ['Accept-Language' => 'fr'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Gel Facial');
    }

    /**
     * `lang` prime sur l'en-tête : un sélecteur de langue dans l'interface doit
     * l'emporter sur la configuration du navigateur.
     */
    public function test_le_parametre_prime_sur_l_en_tete(): void
    {
        $produit = $this->produitBilingue();

        $this->getJson("/api/products/{$produit->id}?lang=fr", ['Accept-Language' => 'es'])
            ->assertOk()
            ->assertJsonPath('data.name', 'Gel Facial');
    }

    /**
     * Une langue inconnue n'est pas une erreur : renvoyer 422 sur `?lang=en`
     * casserait la navigation pour une faute de frappe.
     */
    public function test_une_langue_inconnue_retombe_sur_l_espagnol(): void
    {
        $produit = $this->produitBilingue();

        $this->getJson("/api/products/{$produit->id}?lang=de")
            ->assertOk()
            ->assertJsonPath('data.name', 'Gel Facial Español');
    }

    public function test_la_reponse_annonce_sa_langue(): void
    {
        $produit = $this->produitBilingue();

        $this->getJson("/api/products/{$produit->id}")
            ->assertOk()
            ->assertHeader('Content-Language', 'es');

        $this->getJson("/api/products/{$produit->id}?lang=fr")
            ->assertOk()
            ->assertHeader('Content-Language', 'fr');
    }

    // ------------------------------------------------------------------- repli

    /**
     * Le cas réel aujourd'hui : les 37 produits n'ont aucune traduction
     * espagnole. Servir une fiche sans nom serait pire que la servir en français.
     */
    public function test_sans_traduction_espagnole_le_francais_est_servi(): void
    {
        $produit = $this->produitBilingue(['name_es' => null, 'description_es' => null]);

        $this->getJson("/api/products/{$produit->id}")
            ->assertOk()
            ->assertJsonPath('data.name', 'Gel Facial')
            ->assertJsonPath('data.description', 'Description française');
    }

    public function test_le_repli_fonctionne_aussi_dans_l_autre_sens(): void
    {
        $produit = $this->produitBilingue(['name' => '', 'description' => null]);

        $this->getJson("/api/products/{$produit->id}?lang=fr")
            ->assertOk()
            ->assertJsonPath('data.name', 'Gel Facial Español')
            ->assertJsonPath('data.description', 'Descripción española');
    }

    public function test_une_traduction_faite_seulement_de_blancs_ne_compte_pas(): void
    {
        $produit = $this->produitBilingue(['name_es' => '   ']);

        $this->getJson("/api/products/{$produit->id}")
            ->assertOk()
            ->assertJsonPath('data.name', 'Gel Facial');
    }

    // ------------------------------------------------- toutes les ressources

    public function test_les_declinaisons_sont_traduites_specs_comprises(): void
    {
        $produit = $this->produitBilingue();
        ProductVariant::factory()->for($produit)->create([
            'variant_name'    => 'Peau sèche',
            'variant_name_es' => 'Piel seca',
            'specs'           => ['type_peau' => 'Sèche'],
            'specs_es'        => ['tipo_piel' => 'Seca'],
        ]);

        $this->getJson("/api/products/{$produit->id}")
            ->assertOk()
            ->assertJsonPath('data.variants.0.variant_name', 'Piel seca')
            ->assertJsonPath('data.variants.0.specs.tipo_piel', 'Seca');

        $this->getJson("/api/products/{$produit->id}?lang=fr")
            ->assertOk()
            ->assertJsonPath('data.variants.0.variant_name', 'Peau sèche')
            ->assertJsonPath('data.variants.0.specs.type_peau', 'Sèche');
    }

    public function test_les_collections_et_categories_sont_traduites(): void
    {
        $collection = ProductCollection::factory()->create([
            'name'    => 'Soins Éclat',
            'name_es' => 'Cuidados Resplandor',
            'slug'    => 'soins-eclat',
        ]);
        Category::factory()->for($collection, 'collection')->create([
            'name'    => 'Sérums',
            'name_es' => 'Sueros',
        ]);

        $this->getJson('/api/collections')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Cuidados Resplandor');

        $this->getJson('/api/categories?lang=fr')
            ->assertOk()
            ->assertJsonPath('data.0.name', 'Sérums');
    }

    public function test_les_infos_societe_sont_traduites(): void
    {
        CompanyInfo::factory()->create([
            'tagline'    => 'La beauté au naturel',
            'tagline_es' => 'La belleza al natural',
        ]);

        $this->getJson('/api/company-info')
            ->assertOk()
            ->assertJsonPath('data.tagline', 'La belleza al natural');

        $this->getJson('/api/company-info?lang=fr')
            ->assertOk()
            ->assertJsonPath('data.tagline', 'La beauté au naturel');
    }

    // ------------------------------------------------------------- recherche

    /**
     * La recherche couvre les deux langues quelle que soit celle demandée : une
     * cliente qui tape un mot français doit trouver la fiche même en espagnol,
     * tant que les traductions sont incomplètes.
     */
    public function test_la_recherche_couvre_les_deux_langues(): void
    {
        $this->produitBilingue(['code' => 'SB-BIL', 'name' => 'Crème Éclat', 'name_es' => 'Crema Resplandor']);

        $this->getJson('/api/products?q=Resplandor')
            ->assertOk()
            ->assertJsonPath('meta.total', 1);

        $this->getJson('/api/products?q=Crème')
            ->assertOk()
            ->assertJsonPath('meta.total', 1);
    }

    // ------------------------------------------- valeurs brutes pour l'admin

    /**
     * Le piège que ce bloc évite : un formulaire d'administration alimenté par
     * les champs traduits afficherait le français là où l'espagnol manque, et
     * l'enregistrerait comme traduction espagnole au premier envoi.
     */
    public function test_un_administrateur_voit_les_valeurs_brutes_sans_repli(): void
    {
        $produit = $this->produitBilingue(['name_es' => null]);

        $donnees = $this->getJson("/api/products/{$produit->id}", $this->bearer(User::factory()->admin()->create()))
            ->assertOk()
            ->json('data');

        $this->assertSame('Gel Facial', $donnees['name'], 'Le champ servi applique le repli.');
        $this->assertSame('Gel Facial', $donnees['translations']['name']['fr']);
        $this->assertNull($donnees['translations']['name']['es'], 'Le brut ne doit pas replier.');
    }

    public function test_les_traductions_brutes_ne_sont_pas_publiques(): void
    {
        $produit = $this->produitBilingue();

        $donnees = $this->getJson("/api/products/{$produit->id}")->assertOk()->json('data');

        $this->assertArrayNotHasKey('translations', $donnees);
    }

    // ------------------------------------------------------ écriture par l'admin

    public function test_un_administrateur_peut_saisir_les_deux_langues(): void
    {
        $enAdmin = $this->bearer(User::factory()->admin()->create());

        $reponse = $this->postJson('/api/admin/products', [
            'category_id'    => Category::factory()->create()->id,
            'code'           => 'SB-BILINGUE',
            'name'           => 'Huile de Massage',
            'name_es'        => 'Aceite de Masaje',
            'description'    => 'Texte français',
            'description_es' => 'Texto español',
        ], $enAdmin)->assertCreated();

        $this->assertDatabaseHas('products', [
            'code'    => 'SB-BILINGUE',
            'name_es' => 'Aceite de Masaje',
        ]);

        $reponse->assertJsonPath('data.translations.name.es', 'Aceite de Masaje')
            ->assertJsonPath('data.translations.name.fr', 'Huile de Massage');
    }

    // --------------------------------------------------------------- commandes

    /**
     * Le libellé est figé dans la langue où la commande a été passée : une
     * cliente ayant commandé en espagnol doit relire sa commande en espagnol,
     * même si la fiche est ensuite consultée en français.
     */
    public function test_la_commande_fige_le_libelle_dans_la_langue_du_client(): void
    {
        $produit  = $this->produitBilingue(['price' => 9000]);
        $variante = ProductVariant::factory()->for($produit)->create([
            'variant_name'    => 'Peau sèche',
            'variant_name_es' => 'Piel seca',
            'price'           => 12000,
        ]);

        $commande = $this->postJson('/api/orders', [
            'items'            => [['product_id' => $produit->id, 'product_variant_id' => $variante->id, 'quantity' => 1]],
            'customer_phone'   => '+240 222 146 938',
            'delivery_address' => 'Malabo',
        ], $this->bearer(User::factory()->create()))
            ->assertCreated()
            ->json('data');

        $this->assertSame('Gel Facial Español', $commande['items'][0]['product_name']);
        $this->assertSame('Piel seca', $commande['items'][0]['variant_name']);
    }
}
