<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    private const ANCIEN = 'MotDePasse123!';
    private const NOUVEAU = 'NouveauMotDePasse456!';

    /**
     * Déclenche la demande de réinitialisation et récupère le jeton en clair
     * depuis la notification interceptée.
     */
    private function demanderJeton(User $user): string
    {
        $this->postJson('/api/auth/forgot-password', ['email' => $user->email])->assertOk();

        $jeton = null;
        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use (&$jeton) {
            $jeton = $notification->token;

            return true;
        });

        $this->assertNotNull($jeton, 'Aucun jeton de réinitialisation n\'a été émis.');

        return $jeton;
    }

    // ------------------------------------------------------- mot de passe oublié

    public function test_une_demande_envoie_une_notification(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->postJson('/api/auth/forgot-password', ['email' => $user->email])->assertOk();

        Notification::assertSentTo($user, ResetPassword::class);
    }

    /**
     * Le lien doit viser le front, pas l'API : c'est le front qui affiche le
     * formulaire de saisie du nouveau mot de passe.
     */
    public function test_le_lien_pointe_vers_le_front_avec_le_jeton_et_l_email(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->postJson('/api/auth/forgot-password', ['email' => $user->email])->assertOk();

        Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
            $url = $notification->toMail($user)->actionUrl;

            $this->assertStringStartsWith(
                config('app.frontend_url') . '/reinitialiser-mot-de-passe',
                $url
            );
            $this->assertStringContainsString('token=' . $notification->token, $url);
            $this->assertStringContainsString('email=' . urlencode($user->email), $url);

            return true;
        });
    }

    /**
     * Répondre 404 sur un email inconnu permettrait d'énumérer les comptes.
     */
    public function test_un_email_inconnu_renvoie_200_sans_rien_envoyer(): void
    {
        Notification::fake();

        $this->postJson('/api/auth/forgot-password', ['email' => 'jamais-vu@example.test'])
            ->assertOk();

        Notification::assertNothingSent();
    }

    public function test_la_demande_est_limitee_a_trois_par_minute(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        for ($i = 0; $i < 3; $i++) {
            $this->postJson('/api/auth/forgot-password', ['email' => $user->email])->assertOk();
        }

        $this->postJson('/api/auth/forgot-password', ['email' => $user->email])
            ->assertStatus(429);
    }

    // ------------------------------------------------------- réinitialisation

    public function test_un_jeton_valide_change_le_mot_de_passe(): void
    {
        Notification::fake();
        $user  = User::factory()->create(['password' => self::ANCIEN]);
        $jeton = $this->demanderJeton($user);

        $this->postJson('/api/auth/reset-password', [
            'token'                 => $jeton,
            'email'                 => $user->email,
            'password'              => self::NOUVEAU,
            'password_confirmation' => self::NOUVEAU,
        ])->assertOk();

        $this->assertTrue(Hash::check(self::NOUVEAU, $user->fresh()->password));
    }

    public function test_l_ancien_mot_de_passe_ne_fonctionne_plus(): void
    {
        Notification::fake();
        $user  = User::factory()->create(['password' => self::ANCIEN]);
        $jeton = $this->demanderJeton($user);

        $this->postJson('/api/auth/reset-password', [
            'token'                 => $jeton,
            'email'                 => $user->email,
            'password'              => self::NOUVEAU,
            'password_confirmation' => self::NOUVEAU,
        ])->assertOk();

        $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => self::ANCIEN])
            ->assertUnprocessable();

        $this->postJson('/api/auth/login', ['email' => $user->email, 'password' => self::NOUVEAU])
            ->assertOk();
    }

    /**
     * Un mot de passe réinitialisé signifie souvent un compte compromis : les
     * sessions ouvertes ailleurs doivent tomber.
     */
    public function test_les_jetons_emis_avant_le_reset_sont_revoques(): void
    {
        Notification::fake();
        $user    = User::factory()->create(['password' => self::ANCIEN]);
        $entetes = $this->bearer($user);
        $jeton   = $this->demanderJeton($user);

        $this->getJson('/api/auth/me', $entetes)->assertOk();

        $this->postJson('/api/auth/reset-password', [
            'token'                 => $jeton,
            'email'                 => $user->email,
            'password'              => self::NOUVEAU,
            'password_confirmation' => self::NOUVEAU,
        ])->assertOk();

        $this->assertSame(0, $user->tokens()->count());

        $this->forgetAuth();
        $this->getJson('/api/auth/me', $entetes)->assertUnauthorized();
    }

    public function test_un_jeton_invalide_est_refuse(): void
    {
        $user = User::factory()->create(['password' => self::ANCIEN]);

        $this->postJson('/api/auth/reset-password', [
            'token'                 => 'jeton-invalide',
            'email'                 => $user->email,
            'password'              => self::NOUVEAU,
            'password_confirmation' => self::NOUVEAU,
        ])->assertUnprocessable()->assertJsonValidationErrors(['email']);

        $this->assertTrue(Hash::check(self::ANCIEN, $user->fresh()->password));
    }

    public function test_un_jeton_n_est_pas_rejouable(): void
    {
        Notification::fake();
        $user  = User::factory()->create(['password' => self::ANCIEN]);
        $jeton = $this->demanderJeton($user);

        $corps = [
            'token'                 => $jeton,
            'email'                 => $user->email,
            'password'              => self::NOUVEAU,
            'password_confirmation' => self::NOUVEAU,
        ];

        $this->postJson('/api/auth/reset-password', $corps)->assertOk();
        $this->postJson('/api/auth/reset-password', $corps)->assertUnprocessable();
    }

    public function test_le_nouveau_mot_de_passe_doit_respecter_les_regles(): void
    {
        Notification::fake();
        $user  = User::factory()->create(['password' => self::ANCIEN]);
        $jeton = $this->demanderJeton($user);

        $this->postJson('/api/auth/reset-password', [
            'token'                 => $jeton,
            'email'                 => $user->email,
            'password'              => 'abc',
            'password_confirmation' => 'abc',
        ])->assertUnprocessable()->assertJsonValidationErrors(['password']);
    }
}
