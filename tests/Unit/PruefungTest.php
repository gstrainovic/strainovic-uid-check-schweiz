<?php
declare(strict_types=1);

namespace StrainovicIT\UidCheck\Tests\Unit;

use PHPUnit\Framework\TestCase;
use StrainovicIT\UidCheck\Ergebnis;
use StrainovicIT\UidCheck\Pruefung;
use StrainovicIT\UidCheck\UidRegister;

final class PruefungTest extends TestCase
{
    /** @var array<string, mixed> */
    private array $cache = [];
    private int $abfragen = 0;

    private function pruefung(string $fixtureOderFehler): Pruefung
    {
        $transport = function () use ($fixtureOderFehler): array {
            $this->abfragen++;
            if ($fixtureOderFehler === 'ausfall') {
                return ['status' => 503, 'body' => ''];
            }
            return ['status' => 200, 'body' => (string) file_get_contents(__DIR__ . '/../fixtures/' . $fixtureOderFehler)];
        };
        $lesen = fn (string $k) => $this->cache[$k] ?? null;
        $schreiben = function (string $k, $v): void { $this->cache[$k] = $v; };

        return new Pruefung(new UidRegister($transport), $lesen, $schreiben);
    }

    public function test_leeres_feld_ist_kein_fehler(): void
    {
        $e = $this->pruefung('getbyuid-aktiv-mwst.xml')->pruefen('  ');
        self::assertTrue($e->ok);
        self::assertNull($e->firma);
        self::assertSame(0, $this->abfragen);
    }

    public function test_falsches_format_ohne_abfrage(): void
    {
        $e = $this->pruefung('getbyuid-aktiv-mwst.xml')->pruefen('CHE-353.272.858');
        self::assertFalse($e->ok);
        self::assertSame(Ergebnis::FORMAT, $e->grund);
        self::assertSame('The UID is invalid. Expected format: CHE-123.456.789.', $e->meldung);
        self::assertSame(0, $this->abfragen);
    }

    public function test_aktive_firma_ist_ok_und_wird_zwischengespeichert(): void
    {
        $p = $this->pruefung('getbyuid-aktiv-mwst.xml');
        $e = $p->pruefen('CHE-353.272.857');
        self::assertTrue($e->ok);
        self::assertSame('Swisscom Broadcast AG', $e->firma->name);
        $p->pruefen('che353272857');
        self::assertSame(1, $this->abfragen, 'zweite Prüfung kommt aus dem Zwischenspeicher');
    }

    public function test_frische_pruefung_fragt_das_register_trotz_zwischenspeicher(): void
    {
        $p = $this->pruefung('getbyuid-aktiv-mwst.xml');
        $p->pruefen('CHE-353.272.857');
        $e = $p->pruefen('CHE-353.272.857', true);
        self::assertTrue($e->ok);
        self::assertSame('Swisscom Broadcast AG', $e->firma->name);
        self::assertSame(2, $this->abfragen, 'frisch heisst: Register fragen, nicht den Speicher lesen');
        self::assertArrayHasKey('uidcs_353272857', $this->cache, 'das frische Ergebnis wird trotzdem abgelegt');
    }

    public function test_geloeschte_firma_wird_abgelehnt(): void
    {
        $e = $this->pruefung('getbyuid-geloescht.xml')->pruefen('CHE-102.600.559');
        self::assertFalse($e->ok);
        self::assertSame(Ergebnis::GELOESCHT, $e->grund);
        self::assertSame('CHE-102.600.559', $e->uid?->formatiert());
        self::assertSame('The company with the UID CHE-102.600.559 is deleted in the UID register.', $e->meldung);
    }

    public function test_unbekannte_uid_wird_abgelehnt(): void
    {
        $e = $this->pruefung('getbyuid-unbekannt.xml')->pruefen('CHE-102.600.559');
        self::assertFalse($e->ok);
        self::assertSame(Ergebnis::UNBEKANNT, $e->grund);
        self::assertSame('CHE-102.600.559', $e->uid?->formatiert());
        self::assertSame('The UID CHE-102.600.559 is not listed in the UID register.', $e->meldung);
    }

    public function test_registerausfall_blockiert_nicht(): void
    {
        $p = $this->pruefung('ausfall');
        $e = $p->pruefen('CHE-102.600.559');
        self::assertTrue($e->ok, 'Prüfziffer stimmt, Register nicht erreichbar: Bestellung nicht verhindern');
        self::assertTrue($e->ungeprueft);
        self::assertSame([], $this->cache, 'Ausfälle nicht zwischenspeichern');
    }
}
