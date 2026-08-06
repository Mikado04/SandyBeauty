<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\CompanyInfo;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiSurfaceTest extends TestCase
{
    use RefreshDatabase;

    /**
     * `GET /api/user` venait du squelette Laravel. Elle renvoyait le modèle brut
     * au lieu de passer par UserResource — donc `email_verified_at`, `created_at`
     * et `updated_at` en plus — n'était documentée nulle part, et faisait doublon
     * avec `/auth/me`.
     */
    public function test_la_route_scaffoldee_user_a_ete_retiree(): void
    {
        $this->getJson('/api/user', $this->bearer(User::factory()->create()))
            ->assertNotFound();
    }

    public function test_auth_me_reste_la_seule_facon_de_lire_son_compte(): void
    {
        $utilisateur = User::factory()->create();

        $this->getJson('/api/auth/me', $this->bearer($utilisateur))
            ->assertOk()
            // UserResource n'expose que ces quatre champs, et rien de plus.
            ->assertJsonPath('data', [
                'id'    => $utilisateur->id,
                'name'  => $utilisateur->name,
                'email' => $utilisateur->email,
                'role'  => 'client',
            ]);
    }

    // ------------------------------------------------------- limitation de débit

    public function test_le_catalogue_public_est_limite_en_debit(): void
    {
        config(['api.rate_limits.catalogue' => 3]);
        CompanyInfo::factory()->create();

        for ($i = 0; $i < 3; $i++) {
            $this->getJson('/api/products')->assertOk();
        }

        $this->getJson('/api/products')->assertStatus(429);
    }

    /**
     * Le plafond est partagé par toutes les routes du catalogue : un client qui
     * martèle `/collections` ne doit pas garder un quota intact sur `/products`.
     */
    public function test_le_plafond_du_catalogue_couvre_toutes_ses_routes(): void
    {
        config(['api.rate_limits.catalogue' => 3]);
        CompanyInfo::factory()->create();

        $this->getJson('/api/products')->assertOk();
        $this->getJson('/api/collections')->assertOk();
        $this->getJson('/api/categories')->assertOk();

        $this->getJson('/api/company-info')->assertStatus(429);
    }

    public function test_les_ecritures_admin_sont_limitees_en_debit(): void
    {
        config(['api.rate_limits.admin' => 2]);

        $enAdmin   = $this->bearer(User::factory()->admin()->create());
        $categorie = Category::factory()->create();

        foreach ([1, 2] as $n) {
            $this->forgetAuth();
            $this->postJson('/api/admin/products', [
                'category_id' => $categorie->id,
                'code'        => "SB-00$n",
                'name'        => "Produit $n",
            ], $enAdmin)->assertCreated();
        }

        $this->forgetAuth();
        $this->postJson('/api/admin/products', [
            'category_id' => $categorie->id,
            'code'        => 'SB-003',
            'name'        => 'Produit 3',
        ], $enAdmin)->assertStatus(429);
    }

    /**
     * Le compteur admin est indexé sur l'identifiant du compte, pas sur l'IP :
     * deux administrateurs derrière la même sortie internet — cas courant dans un
     * bureau — ne doivent pas se pénaliser l'un l'autre.
     */
    public function test_le_plafond_admin_est_par_compte_et_non_par_adresse_ip(): void
    {
        config(['api.rate_limits.admin' => 1]);

        $premier = $this->bearer(User::factory()->admin()->create());
        $second  = $this->bearer(User::factory()->admin()->create());

        $this->forgetAuth();
        $this->putJson('/api/admin/company-info', ['name' => 'Premier'], $premier)->assertOk();

        $this->forgetAuth();
        $this->putJson('/api/admin/company-info', ['name' => 'Encore'], $premier)->assertStatus(429);

        // Même IP, autre compte : quota intact.
        $this->forgetAuth();
        $this->putJson('/api/admin/company-info', ['name' => 'Second'], $second)->assertOk();
    }

    /**
     * La limitation ne doit pas se substituer à l'authentification : une requête
     * sans jeton reste un 401, pas un 429 déguisé.
     */
    public function test_la_limitation_ne_masque_pas_le_401(): void
    {
        config(['api.rate_limits.admin' => 1]);

        $this->postJson('/api/admin/products', ['name' => 'Tentative'])->assertUnauthorized();
        $this->postJson('/api/admin/products', ['name' => 'Tentative'])->assertUnauthorized();
    }

    /**
     * Le contrat annonce ces en-têtes au front pour qu'il sache quand réessayer
     * au lieu de deviner. La promesse doit être vérifiée, pas supposée.
     */
    public function test_un_429_porte_les_en_tetes_permettant_de_reessayer(): void
    {
        config(['api.rate_limits.catalogue' => 1]);

        $this->getJson('/api/products')
            ->assertOk()
            ->assertHeader('X-RateLimit-Limit', 1)
            ->assertHeader('X-RateLimit-Remaining', 0);

        $refus = $this->getJson('/api/products')->assertStatus(429);

        $this->assertNotNull($refus->headers->get('Retry-After'), 'Retry-After absent du 429.');
        $this->assertNotNull($refus->headers->get('X-RateLimit-Reset'), 'X-RateLimit-Reset absent du 429.');
        $this->assertGreaterThan(0, (int) $refus->headers->get('Retry-After'));
    }

    public function test_les_plafonds_par_defaut_restent_confortables(): void
    {
        // Garde-fou contre un resserrage accidentel qui casserait le front.
        $this->assertGreaterThanOrEqual(60, config('api.rate_limits.catalogue'));
        $this->assertGreaterThanOrEqual(30, config('api.rate_limits.admin'));
    }

    // ------------------------------------------------------ résolution par slug

    public function test_un_produit_est_accessible_par_son_id_et_par_son_slug(): void
    {
        $produit = Product::factory()->create(['slug' => 'gel-facial-sandy-natur']);

        $parId   = $this->getJson("/api/products/{$produit->id}")->assertOk()->json('data');
        $parSlug = $this->getJson('/api/products/gel-facial-sandy-natur')->assertOk()->json('data');

        $this->assertSame($parId, $parSlug);
    }

    public function test_un_slug_inconnu_renvoie_404(): void
    {
        Product::factory()->create(['slug' => 'gel-facial']);

        $this->getJson('/api/products/slug-qui-n-existe-pas')->assertNotFound();
    }

    public function test_un_identifiant_inexistant_renvoie_404(): void
    {
        $this->getJson('/api/products/999999')->assertNotFound();
    }

    public function test_un_produit_sans_slug_reste_accessible_par_son_id(): void
    {
        $produit = Product::factory()->create(['slug' => null]);

        $this->getJson("/api/products/{$produit->id}")
            ->assertOk()
            ->assertJsonPath('data.slug', null);
    }

    /**
     * La liaison est portée par le modèle : les routes d'administration en
     * bénéficient aussi, sans code supplémentaire.
     */
    public function test_les_routes_admin_acceptent_aussi_le_slug(): void
    {
        $produit = Product::factory()->create(['slug' => 'creme-corps-bella']);
        $enAdmin = $this->bearer(User::factory()->admin()->create());

        $this->putJson('/api/admin/products/creme-corps-bella', ['name' => 'Renommé'], $enAdmin)
            ->assertOk()
            ->assertJsonPath('data.id', $produit->id)
            ->assertJsonPath('data.name', 'Renommé');
    }
}
