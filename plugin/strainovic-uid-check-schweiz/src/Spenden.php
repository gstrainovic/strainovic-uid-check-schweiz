<?php
declare(strict_types=1);

namespace StrainovicIT\UidCheck;

/**
 * Link «Spenden» unter der eigenen Zeile auf der Plugin-Seite (plugin_row_meta), die Stelle, die wordpress.org
 * für solche Hinweise erlaubt; kein Banner, keine Admin-Notice.
 */
final class Spenden
{
    private const BASIS = 'https://www.strainovic-it.ch/';

    /** Spendenseite in der Sprache des Admins; Deutsch ohne Präfix, sonst /fr/, /it/, /en/. */
    public static function url(string $locale): string
    {
        $praefix = match (Sprache::datei($locale)) {
            'de_CH', 'de_DE' => '',
            'fr_FR' => 'fr/',
            'it_IT' => 'it/',
            default => 'en/',
        };

        return self::BASIS . $praefix . 'spenden/';
    }

    /**
     * @param list<string> $links
     * @return list<string>
     */
    public static function zeilenLinks(array $links, string $datei, string $eigeneDatei): array
    {
        if ($datei !== $eigeneDatei) {
            return $links;
        }
        $links[] = '<a href="' . esc_url(self::url(determine_locale())) . '" target="_blank" rel="noopener">'
            . esc_html__('Donate', 'strainovic-uid-check-schweiz') . '</a>';

        return $links;
    }
}
