<?php
declare(strict_types=1);

namespace StrainovicIT\UidCheck\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use StrainovicIT\UidCheck\Ergebnis;
use StrainovicIT\UidCheck\Meldung;
use StrainovicIT\UidCheck\Uid;

final class MeldungTest extends TestCase
{
    /** @var list<array{0: string, 1: string}> */
    private array $aufrufe = [];

    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
        $uebersetzung = [
            'The UID is invalid. Expected format: CHE-123.456.789.' => 'Die UID ist ungültig. Erwartet wird die Form CHE-123.456.789.',
            'The UID %1$s is not listed in the UID register.' => 'Die UID %1$s ist nicht im UID-Register eingetragen.',
            'The company with the UID %1$s is deleted in the UID register.' => 'Die Firma mit der UID %1$s ist im UID-Register gelöscht.',
        ];
        Functions\when('__')->alias(function (string $text, string $domain) use ($uebersetzung): string {
            $this->aufrufe[] = [$text, $domain];
            return $uebersetzung[$text] ?? $text;
        });
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        parent::tearDown();
    }

    public function test_uebersetzt_jeden_grund_mit_eingesetzter_uid(): void
    {
        $uid = Uid::parse('CHE-102.600.559');
        self::assertSame('Die UID ist ungültig. Erwartet wird die Form CHE-123.456.789.', Meldung::text(new Ergebnis(false, 'x', null, false, Ergebnis::FORMAT)));
        self::assertSame('Die UID CHE-102.600.559 ist nicht im UID-Register eingetragen.', Meldung::text(new Ergebnis(false, 'x', null, false, Ergebnis::UNBEKANNT, $uid)));
        self::assertSame('Die Firma mit der UID CHE-102.600.559 ist im UID-Register gelöscht.', Meldung::text(new Ergebnis(false, 'x', null, false, Ergebnis::GELOESCHT, $uid)));
        self::assertSame(['strainovic-uid-check-schweiz'],array_values(array_unique(array_column($this->aufrufe, 1))));
    }

    public function test_ohne_fehler_keine_meldung(): void
    {
        self::assertSame('', Meldung::text(new Ergebnis(true)));
        self::assertSame([], $this->aufrufe);
    }

    public function test_unbekannter_grund_faellt_auf_kernmeldung_zurueck(): void
    {
        self::assertSame('Eigene Meldung', Meldung::text(new Ergebnis(false, 'Eigene Meldung')));
    }
}
