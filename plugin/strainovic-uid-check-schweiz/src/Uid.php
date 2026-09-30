<?php
declare(strict_types=1);

namespace StrainovicIT\UidCheck;

/**
 * Schweizer Unternehmens-Identifikationsnummer (UID), Format CHE-123.456.789.
 * Die letzte Ziffer ist eine Prüfziffer nach Modulo 11 mit den Gewichten 5, 4, 3, 2, 7, 6, 5, 4.
 */
final class Uid
{
    private const GEWICHTE = [5, 4, 3, 2, 7, 6, 5, 4];

    private function __construct(private readonly string $ziffern)
    {
    }

    /** Liest eine UID aus einer Benutzereingabe, mit oder ohne Trenner und Zusatz MWST/TVA/IVA. */
    public static function parse(string $eingabe): ?self
    {
        $s = strtoupper(trim($eingabe));
        $s = preg_replace('/\s*(MWST|TVA|IVA|HR|RC|RI)$/', '', $s) ?? '';
        if (!preg_match('/^CHE[\s.\-]*(\d{3})[\s.]*(\d{3})[\s.]*(\d{3})$/', $s, $m)) {
            return null;
        }
        $ziffern = $m[1] . $m[2] . $m[3];

        return self::pruefzifferStimmt($ziffern) ? new self($ziffern) : null;
    }

    public static function pruefzifferStimmt(string $ziffern): bool
    {
        $summe = 0;
        foreach (self::GEWICHTE as $i => $gewicht) {
            $summe += (int) $ziffern[$i] * $gewicht;
        }
        $pruefziffer = 11 - ($summe % 11);
        if ($pruefziffer === 11) {
            $pruefziffer = 0;
        }

        return $pruefziffer !== 10 && $pruefziffer === (int) $ziffern[8];
    }

    public function ziffern(): string
    {
        return $this->ziffern;
    }

    public function formatiert(): string
    {
        return sprintf('CHE-%s.%s.%s', substr($this->ziffern, 0, 3), substr($this->ziffern, 3, 3), substr($this->ziffern, 6, 3));
    }
}
