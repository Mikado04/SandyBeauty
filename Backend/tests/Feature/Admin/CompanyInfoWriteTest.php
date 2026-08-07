<?php

namespace Tests\Feature\Admin;

use App\Models\CompanyInfo;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompanyInfoWriteTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<string, string> */
    private array $enAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->enAdmin = $this->bearer(User::factory()->admin()->create());
    }

    /**
     * Sur une base fraîche, le premier PUT doit créer la ligne plutôt que de
     * renvoyer 404 : sinon il faudrait la semer à la main avant toute
     * utilisation de l'interface d'administration.
     *
     * Le 200 attendu est un garde-fou, pas un détail : Laravel répond 201 de
     * lui-même quand le modèle rendu vient d'être créé. Le contrat n'expose
     * qu'un seul statut pour cette opération, quel que soit l'état de la base.
     */
    public function test_le_premier_put_cree_la_ligne_et_repond_200(): void
    {
        $this->assertSame(0, CompanyInfo::count());

        $this->putJson('/api/admin/company-info', [
            'name'    => 'Sandy Beauty',
            'tagline' => 'La beauté au naturel',
            'phone_1' => '+240 01 23 45 67',
            'email'   => 'contact@sandybeauty.test',
            'website' => 'https://sandybeauty.test',
        ], $this->enAdmin)
            ->assertOk()
            ->assertJsonPath('data.name', 'Sandy Beauty')
            ->assertJsonPath('data.tagline', 'La beauté au naturel');

        $this->assertSame(1, CompanyInfo::count());
    }

    public function test_le_nom_est_obligatoire_quand_la_ligne_n_existe_pas(): void
    {
        $this->putJson('/api/admin/company-info', ['tagline' => 'Sans nom'], $this->enAdmin)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name']);

        $this->assertSame(0, CompanyInfo::count());
    }

    public function test_une_mise_a_jour_partielle_est_permise_ensuite(): void
    {
        CompanyInfo::factory()->create(['name' => 'Sandy Beauty', 'tagline' => 'Ancien slogan']);

        $this->putJson('/api/admin/company-info', ['tagline' => 'Nouveau slogan'], $this->enAdmin)
            ->assertOk()
            ->assertJsonPath('data.name', 'Sandy Beauty')
            ->assertJsonPath('data.tagline', 'Nouveau slogan');
    }

    public function test_le_put_reste_un_singleton(): void
    {
        CompanyInfo::factory()->create();

        $this->putJson('/api/admin/company-info', ['name' => 'Premier appel'], $this->enAdmin)->assertOk();
        $this->putJson('/api/admin/company-info', ['name' => 'Second appel'], $this->enAdmin)->assertOk();

        $this->assertSame(1, CompanyInfo::count());
        $this->assertSame('Second appel', CompanyInfo::first()->name);
    }

    public function test_un_email_invalide_est_refuse(): void
    {
        CompanyInfo::factory()->create();

        $this->putJson('/api/admin/company-info', ['email' => 'pas-un-email'], $this->enAdmin)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_une_url_invalide_est_refusee(): void
    {
        CompanyInfo::factory()->create();

        $this->putJson('/api/admin/company-info', ['website' => 'pas-une-url'], $this->enAdmin)
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['website']);
    }

    public function test_la_modification_est_visible_sur_la_route_publique(): void
    {
        CompanyInfo::factory()->create();

        $ecriture = $this->putJson('/api/admin/company-info', [
            'name'    => 'Sandy Beauty Malabo',
            'address' => 'Malabo II, Buena Esperanza',
        ], $this->enAdmin)->assertOk()->json('data');

        $lecture = $this->getJson('/api/company-info')->assertOk()->json('data');

        $this->assertSame($ecriture, $lecture);
    }
}
