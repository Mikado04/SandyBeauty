<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
        ResetPassword::createUrlUsing(function ($user, string $token) {
            return config('app.frontend_url')
                . '/reinitialiser-mot-de-passe'
                . '?token=' . $token
                . '&email=' . urlencode($user->email);
        });

        AnonymousResourceCollection::macro('paginationInformation', function ($request, $paginated, $default) {
            unset($default['links'], $default['meta']['links']);

            return $default;
        });

        $this->declarerLimitesDeDebit();
    }

    /**
     * Limiteurs appliqués aux groupes de routes de routes/api.php.
     *
     * Les plafonds viennent de config/api.php : la lecture a lieu à chaque
     * requête, donc un test peut les abaisser sans redémarrer l'application.
     */
    private function declarerLimitesDeDebit(): void
    {
        // Catalogue public : pas d'utilisateur authentifié, la clé est l'IP.
        RateLimiter::for('catalogue', fn (Request $request) => Limit::perMinute(
            config('api.rate_limits.catalogue')
        )->by($request->ip()));

        // Écritures d'administration : comptées par compte. Deux administrateurs
        // derrière la même sortie internet ne doivent pas se pénaliser l'un
        // l'autre. Repli sur l'IP pour les requêtes non authentifiées, qui seront
        // de toute façon rejetées en 401 par le middleware d'authentification.
        RateLimiter::for('admin', fn (Request $request) => Limit::perMinute(
            config('api.rate_limits.admin')
        )->by($request->user()?->id ?: $request->ip()));

        // Espace client : même raisonnement que pour l'administration, la clé est
        // le compte. Un quota par IP pénaliserait plusieurs clients partageant une
        // connexion — un cybercafé, un réseau mobile derrière un NAT.
        RateLimiter::for('client', fn (Request $request) => Limit::perMinute(
            config('api.rate_limits.client')
        )->by($request->user()?->id ?: $request->ip()));
    }
}
