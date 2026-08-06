<?php

namespace Tests\Feature\Console;

use App\Models\Category;
use App\Models\CompanyInfo;
use App\Models\Product;
use App\Models\ProductCollection;
use App\Models\ProductVariant;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CatalogSnapshotTest extends TestCase
{
    use RefreshDatabase;

    private function chemin(): string
    {
        return dirname(base_path()) . '/db/catalog-data.json';
    }

    /**
     * @return array<string, array<int, array<string, mixed>>>
     */
    private function instantane(): array
    {
        $chemin = $this->chemin();

        $this->assertFileExists($chemin, 'L\'instantané du catalogue est absent du dépôt.');

        return json_decode(file_get_contents($chemin), true, 512, JSON_THROW_ON_ERROR);
    }

    /**
     * Le test central : l'instantané se recharge sur SQLite. C'est ce qui rend le
     * développement et les tests indépendants d'un serveur MySQL.
     */
    public function test_l_instantane_se_recharge_integralement(): void
    {
        $attendu = $this->instantane();

        $this->seed(CatalogSeeder::class);

        $this->assertSame(count($attendu['collections']), ProductCollection::count());
        $this->assertSame(count($attendu['categories']), Category::count());
        $this->assertSame(count($attendu['products']), Product::count());
        $this->assertSame(count($attendu['product_variants']), ProductVariant::count());
        $this->assertSame(count($attendu['company_info']), CompanyInfo::count());

        // Garde-fou contre un instantané vidé par erreur.
        $this->assertGreaterThan(30, Product::count(), 'L\'instantané semble incomplet.');
    }

    public function test_les_relations_sont_coherentes_apres_import(): void
    {
        $this->seed(CatalogSeeder::class);

        $this->assertSame(0, Product::doesntHave('category')->count(), 'Des produits sont orphelins de catégorie.');
        $this->assertSame(0, Category::doesntHave('collection')->count(), 'Des catégories sont orphelines de collection.');
        $this->assertSame(0, ProductVariant::doesntHave('product')->count(), 'Des variantes sont orphelines de produit.');
    }

    /**
     * `specs` est une colonne JSON : l'instantané la porte en tableau, la base en
     * chaîne. Une erreur d'encodage à l'import donnerait une chaîne littérale
     * là où le front attend un dictionnaire.
     */
    public function test_les_specs_sont_relues_comme_des_dictionnaires(): void
    {
        $this->seed(CatalogSeeder::class);

        $variante = ProductVariant::whereNotNull('specs')->firstOrFail();

        $this->assertIsArray($variante->specs);
        $this->assertNotEmpty($variante->specs);

        foreach ($variante->specs as $cle => $valeur) {
            $this->assertIsString($cle);
            $this->assertIsString($valeur, "specs[$cle] devrait être une chaîne.");
        }
    }

    public function test_les_accents_survivent_a_l_aller_retour(): void
    {
        $this->seed(CatalogSeeder::class);

        $textes = ProductCollection::pluck('positioning')
            ->merge(Product::pluck('name'))
            ->filter()
            ->all();

        foreach ($textes as $texte) {
            $this->assertTrue(mb_check_encoding($texte, 'UTF-8'), "Encodage cassé : $texte");
        }

        // Le catalogue est en français : sans accent nulle part, c'est le signe
        // d'un aller-retour qui a mangé les caractères non ASCII.
        $this->assertTrue(
            collect($textes)->contains(fn (string $t) => preg_match('/[éèêàçîôù]/u', $t) === 1),
            'Aucun accent retrouvé dans le catalogue : encodage suspect.'
        );
    }

    public function test_l_import_est_rejouable_sans_dupliquer(): void
    {
        $this->seed(CatalogSeeder::class);
        $apresPremier = Product::count();

        $this->seed(CatalogSeeder::class);

        $this->assertSame($apresPremier, Product::count());
        $this->assertSame($apresPremier, Product::distinct()->count('id'));
    }

    /**
     * L'instantané est versionné dans le dépôt : il ne doit jamais contenir de
     * comptes utilisateurs ni d'empreintes de mots de passe.
     */
    public function test_l_instantane_ne_contient_aucune_donnee_de_compte(): void
    {
        $instantane = $this->instantane();

        $this->assertArrayNotHasKey('users', $instantane);

        $brut = file_get_contents($this->chemin());
        $this->assertStringNotContainsString('password', $brut);
        $this->assertStringNotContainsString('remember_token', $brut);
    }
}
