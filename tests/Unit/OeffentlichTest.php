<?php
declare(strict_types=1);

namespace StrainovicIT\UidCheck\Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Das öffentliche Repo gstrainovic/strainovic-uid-check-schweiz spiegelt nur die Basisversion (bin-oeffentlich.sh).
 * Pro-Plugin, Akquise, Validierung, Video und Kundenmaterial bleiben in diesem privaten Repo.
 */
final class OeffentlichTest extends TestCase
{
    private const WURZEL = __DIR__ . '/../..';

    protected function setUp(): void
    {
        if (!is_file(self::WURZEL . '/oeffentlich/pfade.txt')) {
            self::markTestSkipped('öffentlicher Spiegel: Prüfung läuft nur im privaten Repo');
        }
    }

    /** @return list<string> Pfade aus git ls-files, wie bin-oeffentlich.sh sie mit git archive auswählt */
    private static function dateien(): array
    {
        $pfade = array_values(array_filter(
            file(self::WURZEL . '/oeffentlich/pfade.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [],
            static fn (string $z): bool => !str_starts_with($z, '#'),
        ));
        $befehl = 'git -C ' . escapeshellarg(self::WURZEL) . ' ls-files -- ' . implode(' ', array_map('escapeshellarg', $pfade));
        exec($befehl, $dateien, $status);
        self::assertSame(0, $status, $befehl);

        return $dateien;
    }

    /** Private Muster aus einer Datei, die nie gespiegelt wird; sonst stünden sie in diesem Test selbst im Spiegel. */
    private static function privat(): string
    {
        $namen = file(self::WURZEL . '/oeffentlich/nicht-oeffentlich.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
        self::assertNotEmpty($namen);

        return '/' . implode('|', array_map(static fn (string $n): string => preg_quote($n, '/'), $namen)) . '/i';
    }

    public function testNurDieBasisversionWirdGespiegelt(): void
    {
        $dateien = self::dateien();
        self::assertContains('plugin/strainovic-uid-check-schweiz/strainovic-uid-check-schweiz.php', $dateien);
        self::assertContains('tests/Unit/UidTest.php', $dateien);
        foreach ($dateien as $datei) {
            self::assertDoesNotMatchRegularExpression(self::privat(), $datei);
            self::assertDoesNotMatchRegularExpression('/\/Pro\/|versand|zielfirmen|todo|AGENTS|CLAUDE|landingpage|validierung|video\/|live|\.zip$/i', $datei);
        }
    }

    public function testOeffentlicheErsatzdateien(): void
    {
        foreach (['README.md', 'LICENSE', 'composer.json', 'docker-compose.yml', 'gitignore'] as $datei) {
            self::assertFileExists(self::WURZEL . '/oeffentlich/' . $datei);
        }
        foreach (['README.md', 'composer.json', 'docker-compose.yml', 'gitignore'] as $datei) {
            self::assertDoesNotMatchRegularExpression(self::privat(), (string) file_get_contents(self::WURZEL . '/oeffentlich/' . $datei), $datei);
        }
        self::assertStringContainsString('GNU GENERAL PUBLIC LICENSE', (string) file_get_contents(self::WURZEL . '/oeffentlich/LICENSE'));
    }

    public function testKeinePrivatenAngabenImGespiegeltenCode(): void
    {
        foreach (self::dateien() as $datei) {
            self::assertDoesNotMatchRegularExpression(self::privat(), (string) file_get_contents(self::WURZEL . '/' . $datei), $datei);
        }
    }
}
