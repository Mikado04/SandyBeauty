<?php

namespace App\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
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
    }
}
