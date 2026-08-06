<?php

namespace Tests\Feature\Auth;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    private const PASSWORD = 'MotDePasse123!';

    /**
     * @return array<string, string>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name'                  => 'Awa Diallo',
            'email'                 => 'awa@example.test',
            'password'              => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
        ], $overrides);
    }

    // ---------------------------------------------------------------- register

    public function test_un_visiteur_peut_creer_un_compte(): void
    {
        $response = $this->postJson('/api/auth/register', $this->payload());

        $response->assertCreated()
            ->assertJsonStructure(['token', 'user' => ['id', 'name', 'email', 'role']])
            ->assertJsonPath('user.email', 'awa@example.test');

        $this->assertNotEmpty($response->json('token'));
        $this->assertDatabaseHas('users', ['email' => 'awa@example.test']);
    }

    public function test_le_role_admin_ne_peut_pas_etre_injecte_a_l_inscription(): void
    {
        $this->postJson('/api/auth/register', $this->payload(['role' => 'admin']))
            ->assertCreated()
            ->assertJsonPath('user.role', 'client');

        $this->assertSame(UserRole::Client, User::firstWhere('email', 'awa@example.test')->role);
    }

    public function test_le_mot_de_passe_n_est_jamais_renvoye(): void
    {
        $response = $this->postJson('/api/auth/register', $this->payload());

        $this->assertArrayNotHasKey('password', $response->json('user'));
    }

    public function test_le_mot_de_passe_est_hache_en_base(): void
    {
        $this->postJson('/api/auth/register', $this->payload())->assertCreated();

        $this->assertNotSame(self::PASSWORD, User::firstWhere('email', 'awa@example.test')->password);
    }

    public function test_un_email_deja_pris_est_refuse(): void
    {
        User::factory()->create(['email' => 'awa@example.test']);

        $this->postJson('/api/auth/register', $this->payload())
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_un_mot_de_passe_trop_court_est_refuse(): void
    {
        $this->postJson('/api/auth/register', $this->payload([
            'password'              => 'abc',
            'password_confirmation' => 'abc',
        ]))->assertUnprocessable()->assertJsonValidationErrors(['password']);
    }

    public function test_une_confirmation_differente_est_refusee(): void
    {
        $this->postJson('/api/auth/register', $this->payload([
            'password_confirmation' => 'PasLeMeme123!',
        ]))->assertUnprocessable()->assertJsonValidationErrors(['password']);
    }

    // ------------------------------------------------------------------- login

    public function test_un_compte_existant_peut_se_connecter(): void
    {
        $user = User::factory()->create(['password' => self::PASSWORD]);

        $response = $this->postJson('/api/auth/login', [
            'email'    => $user->email,
            'password' => self::PASSWORD,
        ]);

        $response->assertOk()->assertJsonStructure(['token', 'user' => ['id', 'email', 'role']]);
        $this->assertNotEmpty($response->json('token'));
    }

    public function test_un_mauvais_mot_de_passe_est_refuse(): void
    {
        $user = User::factory()->create(['password' => self::PASSWORD]);

        $this->postJson('/api/auth/login', [
            'email'    => $user->email,
            'password' => 'mauvais-mot-de-passe',
        ])->assertUnprocessable()->assertJsonValidationErrors(['email']);
    }

    /**
     * Un email inconnu et un mauvais mot de passe doivent produire exactement
     * la même erreur, sinon la réponse permet d'énumérer les comptes existants.
     */
    public function test_un_email_inconnu_produit_la_meme_erreur_qu_un_mauvais_mot_de_passe(): void
    {
        $user = User::factory()->create(['password' => self::PASSWORD]);

        $inconnu = $this->postJson('/api/auth/login', [
            'email'    => 'jamais-vu@example.test',
            'password' => self::PASSWORD,
        ])->assertUnprocessable();

        $mauvais = $this->postJson('/api/auth/login', [
            'email'    => $user->email,
            'password' => 'mauvais-mot-de-passe',
        ])->assertUnprocessable();

        $this->assertSame($inconnu->json('errors'), $mauvais->json('errors'));
    }

    // ----------------------------------------------------------------- session

    public function test_me_renvoie_l_utilisateur_courant(): void
    {
        $user = User::factory()->create();

        $this->getJson('/api/auth/me', $this->bearer($user))
            ->assertOk()
            ->assertJsonPath('data.email', $user->email)
            ->assertJsonPath('data.role', 'client');
    }

    public function test_me_est_refuse_sans_jeton(): void
    {
        $this->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_me_est_refuse_avec_un_jeton_invalide(): void
    {
        $this->getJson('/api/auth/me', ['Authorization' => 'Bearer jeton-bidon'])
            ->assertUnauthorized();
    }

    public function test_le_logout_revoque_le_jeton_utilise(): void
    {
        $user    = User::factory()->create();
        $entetes = $this->bearer($user);

        $this->postJson('/api/auth/logout', [], $entetes)->assertOk();

        $this->assertSame(0, $user->tokens()->count());

        $this->forgetAuth();
        $this->getJson('/api/auth/me', $entetes)->assertUnauthorized();
    }

    public function test_le_logout_ne_revoque_que_le_jeton_courant(): void
    {
        $user    = User::factory()->create();
        $premier = $this->bearer($user);
        $second  = $this->bearer($user);

        $this->postJson('/api/auth/logout', [], $premier)->assertOk();

        $this->forgetAuth();
        $this->getJson('/api/auth/me', $premier)->assertUnauthorized();

        $this->forgetAuth();
        $this->getJson('/api/auth/me', $second)->assertOk();
    }
}
