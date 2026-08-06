<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Limitation de débit
    |--------------------------------------------------------------------------
    |
    | Requêtes autorisées par minute. Les limiteurs correspondants sont déclarés
    | dans AppServiceProvider et appliqués aux groupes de routes de routes/api.php.
    |
    | Ces valeurs sont volontairement en configuration plutôt qu'en dur : elles
    | doivent pouvoir être resserrées en production, élargies en développement, et
    | abaissées dans les tests — sans quoi vérifier qu'un 429 finit par tomber
    | exigerait d'envoyer 121 requêtes.
    |
    */

    'rate_limits' => [

        // Catalogue public : aucune authentification, donc la seule clé possible
        // est l'adresse IP. Plafond large, pour ne gêner ni une navigation
        // normale ni le rechargement à chaud du front en développement.
        'catalogue' => (int) env('RATE_LIMIT_CATALOGUE', 120),

        // Écritures d'administration : comptées par compte et non par IP.
        'admin' => (int) env('RATE_LIMIT_ADMIN', 60),

        // Espace client (consultation et passage de commande) : compté par compte.
        // Plus serré que le catalogue, car chaque appel écrit ou lit des données
        // personnelles, mais assez large pour une navigation normale.
        'client' => (int) env('RATE_LIMIT_CLIENT', 40),

    ],

];
