<?php
declare(strict_types=1);

namespace StrainovicIT\UidCheck;

final class Ergebnis
{
    /** Format oder Prüfziffer falsch */
    public const FORMAT = 'format';
    /** Nicht im UID-Register eingetragen */
    public const UNBEKANNT = 'unbekannt';
    /** Im UID-Register gelöscht */
    public const GELOESCHT = 'geloescht';

    public function __construct(
        public readonly bool $ok,
        /** englische Meldung ohne WordPress; im Plugin übersetzt Meldung::text() anhand von $grund */
        public readonly string $meldung = '',
        public readonly ?Firma $firma = null,
        /** Prüfziffer stimmt, das Register war aber nicht erreichbar */
        public readonly bool $ungeprueft = false,
        public readonly string $grund = '',
        public readonly ?Uid $uid = null,
    ) {
    }
}
