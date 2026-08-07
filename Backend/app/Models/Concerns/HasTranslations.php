<?php

namespace App\Models\Concerns;

use App\Support\Locale;

/**
 * Champs disponibles en espagnol et en français.
 *
 * Chaque champ traduisible existe en deux colonnes : `name` pour le français,
 * `name_es` pour l'espagnol. Ce trait choisit la bonne selon la langue courante
 * de l'application, posée par le middleware SetApiLocale.
 */
trait HasTranslations
{
    /**
     * Valeur du champ dans la langue courante.
     *
     * Repli systématique sur l'autre langue quand la traduction demandée est
     * vide : le contenu espagnol n'est pas encore saisi, et servir une fiche
     * produit sans nom serait pire que la servir en français. Le repli
     * disparaîtra de lui-même à mesure que les traductions arrivent.
     */
    public function traduire(string $champ, ?string $langue = null): mixed
    {
        $langue ??= app()->getLocale();

        if (! Locale::estSupportee($langue)) {
            $langue = Locale::PRINCIPALE;
        }

        $demandee = $champ . Locale::suffixe($langue);
        $secours  = $champ . Locale::suffixe(Locale::repli($langue));

        $valeur = $this->{$demandee};

        return $this->traductionRemplie($valeur) ? $valeur : $this->{$secours};
    }

    /**
     * Les deux versions d'un champ, pour l'administration.
     *
     * L'interface d'administration doit voir ce qui est réellement saisi, sans
     * repli : sinon un champ espagnol vide apparaîtrait rempli et personne ne
     * saurait qu'il reste à traduire.
     *
     * @return array<string, mixed>
     */
    public function traductions(string $champ): array
    {
        return [
            Locale::SECONDAIRE => $this->{$champ},
            Locale::PRINCIPALE => $this->{$champ . '_es'},
        ];
    }

    private function traductionRemplie(mixed $valeur): bool
    {
        if ($valeur === null) {
            return false;
        }

        if (is_string($valeur)) {
            return trim($valeur) !== '';
        }

        if (is_array($valeur)) {
            return $valeur !== [];
        }

        return true;
    }
}
