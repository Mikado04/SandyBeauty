<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\CompanyInfo;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductCollection;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Toutes les routes d'écriture du catalogue, avec des identifiants réels.
     *
     * Sur un id inexistant, SubstituteBindings répondrait 404 avant que le
     * middleware `admin` ait pu répondre 403 — le test ne prouverait rien.
     *
     * @return array<int, array{0: string, 1: string}>
     */
    private function routesAdmin(): array
    {
        $collection = ProductCollection::factory()->create();
        $categorie  = Category::factory()->for($collection, 'collection')->create();
        $produit    = Product::factory()->for($categorie)->create();
        $variante   = ProductVariant::factory()->for($produit)->create();
        $image      = ProductImage::factory()->for($produit)->create();
        $commande   = Order::factory()->create();

        return [
            ['POST', '/api/admin/products'],
            ['PUT', "/api/admin/products/{$produit->id}"],
            ['DELETE', "/api/admin/products/{$produit->id}"],
            ['POST', '/api/admin/categories'],
            ['PUT', "/api/admin/categories/{$categorie->id}"],
            ['DELETE', "/api/admin/categories/{$categorie->id}"],
            ['POST', '/api/admin/collections'],
            ['PUT', "/api/admin/collections/{$collection->id}"],
            ['DELETE', "/api/admin/collections/{$collection->id}"],
            ['POST', "/api/admin/products/{$produit->id}/variants"],
            ['PUT', "/api/admin/variants/{$variante->id}"],
            ['DELETE', "/api/admin/variants/{$variante->id}"],
            ['POST', "/api/admin/products/{$produit->id}/images"],
            ['PUT', "/api/admin/images/{$image->id}"],
            ['DELETE', "/api/admin/images/{$image->id}"],
            ['PUT', '/api/admin/company-info'],
            ['PUT', "/api/admin/orders/{$commande->id}"],
        ];
    }

    /**
     * Garde-fou structurel.
     *
     * Une route d'écriture posée par erreur hors de son groupe reste
     * fonctionnelle et ne casse aucun autre test : elle est simplement ouverte
     * trop largement. Ce test est le seul filet contre cette classe d'erreur.
     *
     * Deux règles distinctes, depuis l'arrivée des commandes : toute écriture
     * exige une authentification, et seules celles sous `/admin` exigent en plus
     * le rôle administrateur. `POST /orders` est une écriture légitime de client.
     */
    public function test_toute_ecriture_exige_une_authentification(): void
    {
        $exposees = [];

        foreach ($this->routesDEcriture() as $uri => $donnees) {
            if (! in_array('auth:sanctum', $donnees['middlewares'], true)) {
                $exposees[] = $uri . ' [' . implode(', ', $donnees['middlewares']) . ']';
            }
        }

        $this->assertSame([], $exposees, "Écritures accessibles sans jeton :\n" . implode("\n", $exposees));
    }

    public function test_toute_ecriture_sous_admin_exige_le_role_administrateur(): void
    {
        $exposees = [];

        foreach ($this->routesDEcriture() as $uri => $donnees) {
            if (! str_starts_with($donnees['chemin'], 'api/admin/')) {
                continue;
            }

            if (! in_array('admin', $donnees['middlewares'], true)) {
                $exposees[] = $uri . ' [' . implode(', ', $donnees['middlewares']) . ']';
            }
        }

        $this->assertSame([], $exposees, "Écritures admin sans contrôle de rôle :\n" . implode("\n", $exposees));
    }

    /**
     * Toutes les routes d'écriture de l'API, hors authentification — publique par
     * nature.
     *
     * @return array<string, array{chemin: string, middlewares: array<int, string>}>
     */
    private function routesDEcriture(): array
    {
        $routes = [];

        foreach (Route::getRoutes()->getRoutes() as $route) {
            $verbes = array_intersect($route->methods(), ['POST', 'PUT', 'PATCH', 'DELETE']);

            if ($verbes === [] || ! str_starts_with($route->uri(), 'api/')) {
                continue;
            }

            if (str_starts_with($route->uri(), 'api/auth/')) {
                continue;
            }

            $routes[implode('|', $verbes) . ' ' . $route->uri()] = [
                'chemin'      => $route->uri(),
                'middlewares' => $route->gatherMiddleware(),
            ];
        }

        $this->assertNotEmpty($routes, 'Aucune route d\'écriture trouvée : le test ne prouverait rien.');

        return $routes;
    }

    public function test_toutes_les_routes_admin_refusent_un_visiteur_anonyme(): void
    {
        $statuts = [];

        foreach ($this->routesAdmin() as [$verbe, $uri]) {
            $statuts["$verbe $uri"] = $this->json($verbe, $uri, ['name' => 'Tentative'])->getStatusCode();
        }

        $this->assertSame(array_fill_keys(array_keys($statuts), 401), $statuts);
    }

    public function test_toutes_les_routes_admin_refusent_un_client_authentifie(): void
    {
        $client  = User::factory()->create();
        $entetes = $this->bearer($client);
        $statuts = [];

        foreach ($this->routesAdmin() as [$verbe, $uri]) {
            $this->forgetAuth();
            $statuts["$verbe $uri"] = $this->json($verbe, $uri, ['name' => 'Tentative'], $entetes)->getStatusCode();
        }

        $this->assertSame(array_fill_keys(array_keys($statuts), 403), $statuts);
    }

    public function test_un_client_ne_detruit_rien_en_essayant(): void
    {
        $client = User::factory()->create();
        $routes = $this->routesAdmin();

        foreach ($routes as [$verbe, $uri]) {
            $this->forgetAuth();
            $this->json($verbe, $uri, ['name' => 'Tentative'], $this->bearer($client));
        }

        $this->assertSame(1, ProductCollection::count());
        $this->assertSame(1, Category::count());
        $this->assertSame(1, Product::count());
        $this->assertSame(1, ProductVariant::count());
        $this->assertSame(1, ProductImage::count());
    }

    public function test_les_lectures_publiques_restent_ouvertes(): void
    {
        CompanyInfo::factory()->create();
        ProductCollection::factory()
            ->has(Category::factory()->has(Product::factory()->count(2)), 'categories')
            ->create();

        $this->getJson('/api/collections')->assertOk();
        $this->getJson('/api/categories')->assertOk();
        $this->getJson('/api/products')->assertOk();
        $this->getJson('/api/company-info')->assertOk();
    }
}
