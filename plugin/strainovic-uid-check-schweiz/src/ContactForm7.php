<?php
declare(strict_types=1);

namespace StrainovicIT\UidCheck;

/**
 * Contact Form 7: jedes Textfeld mit dem Namen «uid» wird geprüft, etwa [text uid placeholder "CHE-123.456.789"].
 *
 * Das Ergebnis der laufenden Übermittlung steht anderen Plugins über den Filter BERICHT_FILTER zur Verfügung
 * (etwa einem Connector, der die Anfrage an ein CRM gibt): apply_filters('strainovic_uid_check_schweiz_cf7_report', null)
 * liefert null (kein UID-Feld oder leer) oder ein Array mit festen englischen Schlüsseln, siehe bericht().
 */
final class ContactForm7
{
    public const BERICHT_FILTER = 'strainovic_uid_check_schweiz_cf7_report';

    /** @var callable(): int */
    private $jetzt;
    /** @var array<string, mixed>|null */
    private ?array $bericht = null;

    /** @param callable(): int|null $jetzt Uhr für den Zeitpunkt der Prüfung, Standard time() */
    public function __construct(private readonly Pruefung $pruefung, ?callable $jetzt = null)
    {
        $this->jetzt = $jetzt ?? 'time';
    }

    public function registrieren(): void
    {
        add_filter('wpcf7_validate_text', [$this, 'validieren'], 20, 2);
        add_filter('wpcf7_validate_text*', [$this, 'validieren'], 20, 2);
        add_filter(self::BERICHT_FILTER, [$this, 'bericht']);
    }

    /**
     * @param object $ergebnis WPCF7_Validation, nur invalidate() wird genutzt
     * @param object $tag WPCF7_FormTag
     * @return object
     */
    public function validieren($ergebnis, $tag)
    {
        if (($tag->name ?? '') !== 'uid') {
            return $ergebnis;
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- CF7 prüft das Formular selbst
        $wert = isset($_POST['uid']) ? sanitize_text_field(wp_unslash((string) $_POST['uid'])) : '';
        // frisch: der Bericht nennt den Zeitpunkt der Prüfung, also gilt die Antwort des Registers von jetzt
        $pruefung = $this->pruefung->pruefen($wert, true);
        $this->bericht = $this->berichtAus($pruefung, $wert);
        if (!$pruefung->ok) {
            $ergebnis->invalidate($tag, Meldung::text($pruefung));
        }

        return $ergebnis;
    }

    /**
     * Prüfbericht der laufenden Übermittlung (Callback des Filters BERICHT_FILTER).
     *
     * Schlüssel: uid (CHE-123.456.789), status (active, deleted, not_listed, unverified = Register nicht erreicht),
     * register_reached (bool), checked_at (ISO 8601 UTC), company (null oder name, legal_form als eCH-0097-Code,
     * street, postcode, city, canton, vat_registered).
     *
     * @param mixed $vorgabe Wert anderer Filter, wird ohne eigenen Bericht durchgereicht
     * @return array<string, mixed>|mixed
     */
    public function bericht($vorgabe = null)
    {
        return $this->bericht ?? $vorgabe;
    }

    /** @return array<string, mixed>|null */
    private function berichtAus(Ergebnis $e, string $eingabe): ?array
    {
        $uid = $e->firma?->uid ?? $e->uid ?? Uid::parse($eingabe);
        if ($uid === null || $e->grund === Ergebnis::FORMAT) {
            return null;
        }
        $f = $e->firma;
        $status = match (true) {
            $e->ungeprueft => 'unverified',
            $f === null => 'not_listed',
            $f->aktiv() => 'active',
            default => 'deleted',
        };

        return [
            'uid' => $uid->formatiert(),
            'status' => $status,
            'register_reached' => !$e->ungeprueft,
            'checked_at' => gmdate('Y-m-d\TH:i:s\Z', ($this->jetzt)()),
            'company' => $f === null ? null : [
                'name' => $f->name,
                'legal_form' => $f->rechtsform,
                'street' => $f->strasse,
                'postcode' => $f->plz,
                'city' => $f->ort,
                'canton' => $f->kanton,
                'vat_registered' => $f->mwstPflichtig,
            ],
        ];
    }
}
