<?php

namespace App\Support;

/**
 * Langues du catalogue.
 *
 * Sandy Beauty S.L. vend en Guinée Équatoriale : l'espagnol est la langue
 * principale, le français la seconde.
 */
final class Locale
{
    /** Langue servie par défaut, et repli quand `lang` est inconnue. */
    public const PRINCIPALE = 'es';

    public const SECONDAIRE = 'fr';

    /** @var array<int, string> */
    public const SUPPORTEES = [self::PRINCIPALE, self::SECONDAIRE];

    /**
     * Suffixe de colonne portant la traduction.
     *
     * Le français n'a pas de suffixe : le contenu d'origine a été rédigé en
     * français, ses colonnes sont donc les colonnes historiques.
     */
    public static function suffixe(string $langue): string
    {
        return $langue === self::PRINCIPALE ? '_es' : '';
    }

    public static function estSupportee(?string $langue): bool
    {
        return $langue !== null && in_array($langue, self::SUPPORTEES, true);
    }

    /**
     * L'autre langue, celle qui sert de repli.
     */
    public static function repli(string $langue): string
    {
        return $langue === self::PRINCIPALE ? self::SECONDAIRE : self::PRINCIPALE;
    }
}
