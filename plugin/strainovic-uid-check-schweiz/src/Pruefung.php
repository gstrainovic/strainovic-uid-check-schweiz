<?php
declare(strict_types=1);

namespace StrainovicIT\UidCheck;

/**
 * Prüft eine eingegebene UID: Format und Prüfziffer lokal, Existenz und Status im UID-Register.
 * Ergebnisse des Registers werden einen Tag zwischengespeichert (im Plugin als Transient).
 * Ist das Register nicht erreichbar, gilt eine UID mit korrekter Prüfziffer als in Ordnung,
 * damit ein Ausfall beim Bund keine Bestellung verhindert.
 */
final class Pruefung
{
    /** @var callable(string): mixed */
    private $lesen;
    /** @var callable(string, mixed): void */
    private $schreiben;

    /**
     * @param callable(string): mixed $lesen Zwischenspeicher lesen, null wenn leer
     * @param callable(string, mixed): void $schreiben Zwischenspeicher schreiben
     */
    public function __construct(private readonly UidRegister $register, callable $lesen, callable $schreiben)
    {
        $this->lesen = $lesen;
        $this->schreiben = $schreiben;
    }

    /**
     * @param bool $frisch true: das Register fragen statt den Zwischenspeicher zu lesen (das Ergebnis wird trotzdem
     *                     abgelegt), wenn der Zeitpunkt der Prüfung weitergegeben wird
     */
    public function pruefen(string $eingabe, bool $frisch = false): Ergebnis
    {
        if (trim($eingabe) === '') {
            return new Ergebnis(true);
        }
        $uid = Uid::parse($eingabe);
        if ($uid === null) {
            return new Ergebnis(false, 'The UID is invalid. Expected format: CHE-123.456.789.', null, false, Ergebnis::FORMAT);
        }

        $schluessel = 'uidcs_' . $uid->ziffern();
        $gespeichert = $frisch ? null : ($this->lesen)($schluessel);
        if ($gespeichert === 'unbekannt') {
            $firma = null;
        } elseif ($gespeichert instanceof Firma) {
            $firma = $gespeichert;
        } else {
            try {
                $firma = $this->register->abfragen($uid);
            } catch (UidRegisterFehler) {
                return new Ergebnis(true, '', null, true);
            }
            ($this->schreiben)($schluessel, $firma ?? 'unbekannt');
        }

        if ($firma === null) {
            return new Ergebnis(false, sprintf('The UID %s is not listed in the UID register.', $uid->formatiert()), null, false, Ergebnis::UNBEKANNT, $uid);
        }
        if (!$firma->aktiv()) {
            return new Ergebnis(false, sprintf('The company with the UID %s is deleted in the UID register.', $uid->formatiert()), $firma, false, Ergebnis::GELOESCHT, $uid);
        }

        return new Ergebnis(true, '', $firma);
    }
}
