<?php

namespace App\Http\Middleware;

use App\Support\Locale;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Choisit la langue de la réponse.
 *
 * Ordre : le paramètre `?lang=`, puis l'en-tête `Accept-Language`, puis
 * l'espagnol. Une valeur inconnue est ignorée plutôt que refusée — une
 * préférence de langue n'est pas une donnée métier, et renvoyer 422 sur
 * `?lang=en` casserait la navigation pour une faute de frappe.
 */
class SetApiLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        app()->setLocale($this->resoudre($request));

        $reponse = $next($request);

        // Indique aux caches que la réponse dépend de la langue demandée : sans
        // cet en-tête, un cache intermédiaire servirait la version espagnole à
        // un visiteur qui a demandé le français.
        $reponse->headers->set('Content-Language', app()->getLocale());
        $reponse->headers->set('Vary', 'Accept-Language', false);

        return $reponse;
    }

    private function resoudre(Request $request): string
    {
        $demandee = $request->query('lang');

        if (Locale::estSupportee(is_string($demandee) ? $demandee : null)) {
            return $demandee;
        }

        // getPreferredLanguage rend toujours une des valeurs proposées, la
        // première si l'en-tête est absent ou ne correspond à rien.
        return $request->getPreferredLanguage(Locale::SUPPORTEES) ?? Locale::PRINCIPALE;
    }
}
