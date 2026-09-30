<?php
declare(strict_types=1);

namespace StrainovicIT\UidCheck\Tests\Unit;

use PHPUnit\Framework\TestCase;
use StrainovicIT\UidCheck\Plugin;

/**
 * Plugin-Kopf und readme.txt nach den Vorgaben von wordpress.org: Name, Slug, Version, Eigentümer und
 * Offenlegung des externen Dienstes stimmen überein.
 */
final class PluginKopfTest extends TestCase
{
    private const SLUG = 'strainovic-uid-check-schweiz';
    private const PLUGIN = __DIR__ . '/../../plugin/' . self::SLUG;

    private static function kopf(): string
    {
        return (string) file_get_contents(self::PLUGIN . '/' . self::SLUG . '.php');
    }

    private static function readme(): string
    {
        return (string) file_get_contents(self::PLUGIN . '/readme.txt');
    }

    public function test_hauptdatei_traegt_namen_und_version(): void
    {
        self::assertMatchesRegularExpression('/^ \* Plugin Name:\s+Strainovic UID Check Schweiz$/m', self::kopf());
        self::assertMatchesRegularExpression('/^ \* Version:\s+' . preg_quote(Plugin::VERSION, '/') . '$/m', self::kopf());
        self::assertMatchesRegularExpression('/^ \* Plugin URI:\s+https:\/\/www\.strainovic-it\.ch\/uid-check\/$/m', self::kopf());
        self::assertStringNotContainsString('zefix-uid-check', self::readme(), 'readme verlinkt die alte Produktseite');
        self::assertSame('0.2.2', Plugin::VERSION);
        self::assertSame(self::SLUG, Plugin::DOMAIN);
    }

    public function test_readme_name_version_und_eigentuemer(): void
    {
        $readme = self::readme();
        self::assertStringStartsWith("=== Strainovic UID Check Schweiz ===\n", $readme);
        self::assertMatchesRegularExpression('/^Contributors: gstrainovic$/m', $readme);
        self::assertMatchesRegularExpression('/^Donate link: https:\/\/www\.strainovic-it\.ch\/spenden\/$/m', $readme);
        self::assertMatchesRegularExpression('/^Stable tag: ' . preg_quote(Plugin::VERSION, '/') . '$/m', $readme);
        self::assertStringContainsString('= ' . Plugin::VERSION . ' =', $readme, 'Changelog-Eintrag zur Version');
    }

    public function test_readme_legt_externen_dienst_offen(): void
    {
        self::assertMatchesRegularExpression('/^== External services ==$/m', self::readme());
        preg_match('/== External services ==(.*?)\n== /s', self::readme(), $m);
        $abschnitt = $m[1] ?? '';
        self::assertStringContainsString(\StrainovicIT\UidCheck\UidRegister::ENDPUNKT, $abschnitt);
        self::assertMatchesRegularExpression('/Terms of use:\s+https:\/\//', $abschnitt);
        self::assertMatchesRegularExpression('/Privacy policy:\s+https:\/\//', $abschnitt);
    }
}
