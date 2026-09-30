<?php
declare(strict_types=1);

namespace StrainovicIT\UidCheck;

/** Meldung einer Prüfung in der Sprache der Seite (WordPress-Schicht zu Pruefung). */
final class Meldung
{
    public static function text(Ergebnis $ergebnis): string
    {
        if ($ergebnis->ok) {
            return '';
        }
        $uid = $ergebnis->uid?->formatiert() ?? '';

        return match ($ergebnis->grund) {
            Ergebnis::FORMAT => __('The UID is invalid. Expected format: CHE-123.456.789.', 'strainovic-uid-check-schweiz'),
            /* translators: %1$s: UID in the format CHE-123.456.789 */
            Ergebnis::UNBEKANNT => sprintf(__('The UID %1$s is not listed in the UID register.', 'strainovic-uid-check-schweiz'), $uid),
            /* translators: %1$s: UID in the format CHE-123.456.789 */
            Ergebnis::GELOESCHT => sprintf(__('The company with the UID %1$s is deleted in the UID register.', 'strainovic-uid-check-schweiz'), $uid),
            default => $ergebnis->meldung,
        };
    }
}
