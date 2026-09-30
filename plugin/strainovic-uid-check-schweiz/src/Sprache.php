<?php
declare(strict_types=1);

namespace StrainovicIT\UidCheck;

/**
 * Bildet die Sprache der Seite auf eine mitgelieferte Übersetzung in languages/ ab.
 * de_CH und de_CH_informal nutzen de_CH, übrige deutsche Varianten de_DE, jede französische fr_FR,
 * jede italienische it_IT. Für alle anderen Sprachen gibt es keine Datei, dann bleiben die englischen Quelltexte.
 */
final class Sprache
{
    public static function datei(string $locale): ?string
    {
        if (preg_match('/^de_CH(_|$)/', $locale)) {
            return 'de_CH';
        }
        if (preg_match('/^(de|fr|it)(_|$)/', $locale, $m)) {
            return ['de' => 'de_DE', 'fr' => 'fr_FR', 'it' => 'it_IT'][$m[1]];
        }

        return null;
    }
}
