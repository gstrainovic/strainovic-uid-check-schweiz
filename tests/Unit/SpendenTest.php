<?php
declare(strict_types=1);

namespace StrainovicIT\UidCheck\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use StrainovicIT\UidCheck\Spenden;

/** Link «Spenden» unter der Zeile des Plugins in der Plugin-Liste, Spendenseite in der Sprache des Admins. */
final class SpendenTest extends TestCase
{
    private const DATEI = 'strainovic-uid-check-schweiz/strainovic-uid-check-schweiz.php';

    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
        Functions\stubTranslationFunctions();
        Functions\stubEscapeFunctions();
    }

    protected function tearDown(): void
    {
        Monkey\tearDown();
        parent::tearDown();
    }

    /** @return iterable<string, array{string, string}> */
    public static function sprachen(): iterable
    {
        yield 'de_CH' => ['de_CH', 'https://www.strainovic-it.ch/spenden/'];
        yield 'de_DE' => ['de_DE', 'https://www.strainovic-it.ch/spenden/'];
        yield 'fr_CH' => ['fr_CH', 'https://www.strainovic-it.ch/fr/spenden/'];
        yield 'it_IT' => ['it_IT', 'https://www.strainovic-it.ch/it/spenden/'];
        yield 'en_US' => ['en_US', 'https://www.strainovic-it.ch/en/spenden/'];
        yield 'es_ES' => ['es_ES', 'https://www.strainovic-it.ch/en/spenden/'];
    }

    #[DataProvider('sprachen')]
    public function test_spendenseite_in_der_sprache_des_admins(string $locale, string $url): void
    {
        self::assertSame($url, Spenden::url($locale));
    }

    public function test_link_unter_der_eigenen_zeile(): void
    {
        Functions\when('determine_locale')->justReturn('fr_FR');
        $links = Spenden::zeilenLinks(['Version 0.2.2'], self::DATEI, self::DATEI);

        self::assertCount(2, $links);
        self::assertSame('Version 0.2.2', $links[0]);
        self::assertStringContainsString('href="https://www.strainovic-it.ch/fr/spenden/"', $links[1]);
        self::assertStringContainsString('>Donate<', $links[1]);
        self::assertStringContainsString('target="_blank"', $links[1]);
    }

    public function test_fremde_zeilen_bleiben_unveraendert(): void
    {
        self::assertSame(['Version 9.0'], Spenden::zeilenLinks(['Version 9.0'], 'woocommerce/woocommerce.php', self::DATEI));
    }
}
