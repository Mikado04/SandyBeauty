<?php

namespace Tests;

use App\Models\User;
use Closure;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * En-tête d'authentification portant un vrai jeton Sanctum.
     *
     * On passe par createToken() plutôt que par Sanctum::actingAs() pour que les
     * tests traversent la vraie validation de jeton. C'est ce qui permet de
     * vérifier la révocation au logout et après une réinitialisation de mot de
     * passe — Sanctum::actingAs() court-circuiterait précisément ce chemin.
     *
     * @return array<string, string>
     */
    protected function bearer(User $user): array
    {
        return ['Authorization' => 'Bearer ' . $user->createToken('test')->plainTextToken];
    }

    /**
     * Oublie les gardes d'authentification déjà résolues.
     *
     * Toutes les requêtes d'un même test partagent une seule instance
     * d'application : le garde Sanctum conserve en cache l'utilisateur résolu à
     * la première requête. Sans ce reset, une requête postérieure à la
     * révocation d'un jeton resterait authentifiée — et un test qui vérifie la
     * révocation passerait à tort.
     *
     * À appeler dès qu'un test invalide un jeton puis refait une requête.
     * Volontairement explicite : le placer d'office dans call() effacerait
     * l'utilisateur posé par actingAs().
     */
    protected function forgetAuth(): void
    {
        $this->app['auth']->forgetGuards();
    }

    /**
     * Comparateur de montant, à passer à assertJsonPath().
     *
     * `json_encode(12000.0)` produit « 12000 » — sans JSON_PRESERVE_ZERO_FRACTION,
     * la décimale nulle disparaît. Le décodage rend donc un entier, et une
     * comparaison stricte avec `12000.0` échoue sur le type alors que la valeur
     * est juste. Ce comparateur vérifie l'égalité numérique, pas la représentation.
     *
     * @return \Closure(mixed): bool
     */
    protected function montant(float $attendu): Closure
    {
        return fn (mixed $valeur): bool => is_numeric($valeur) && (float) $valeur === $attendu;
    }
}
