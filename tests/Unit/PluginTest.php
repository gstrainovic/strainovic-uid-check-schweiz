<?php
declare(strict_types=1);

namespace StrainovicIT\UidCheck\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use StrainovicIT\UidCheck\Plugin;

final class PluginTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Monkey\setUp();
    }

    protected function tearDown(): void
    {
        $this->addToAssertionCount(\Mockery::getContainer()->mockery_getExpectationCount());
        Monkey\tearDown();
        parent::tearDown();
    }

    public function test_hauptdatei_startet_bei_plugins_loaded(): void
    {
        if (!defined('ABSPATH')) {
            define('ABSPATH', '/tmp/');
        }
        Functions\when('plugin_basename')->justReturn('strainovic-uid-check-schweiz/strainovic-uid-check-schweiz.php');
        require __DIR__ . '/../../plugin/strainovic-uid-check-schweiz/strainovic-uid-check-schweiz.php';
        self::assertNotFalse(has_action('plugins_loaded', [Plugin::class, 'starten']));
        // Spendenlink in der Plugin-Liste direkt aus der Hauptdatei, damit er auch neben dem Pro-Add-on erscheint
        self::assertNotFalse(has_filter('plugin_row_meta'));
    }

    public function test_bindet_woocommerce_und_cf7_nur_wenn_vorhanden(): void
    {
        Functions\when('get_transient')->justReturn(false);
        Plugin::starten();
        self::assertFalse(has_filter('woocommerce_billing_fields'), 'ohne WooCommerce kein Checkout-Feld');
        self::assertFalse(has_filter('wpcf7_validate_text'));
    }

    public function test_laedt_uebersetzungen_auf_init_und_bei_sprachwechsel(): void
    {
        Functions\when('get_transient')->justReturn(false);
        Plugin::starten();
        self::assertSame(-1, has_action('init', [Plugin::class, 'uebersetzungenLaden']), 'vor woocommerce_init (init, Priorität 0)');
        self::assertNotFalse(has_action('change_locale', [Plugin::class, 'uebersetzungenLaden']));
    }

    public function test_laedt_mitgelieferte_datei_der_sprachvariante(): void
    {
        Functions\when('determine_locale')->justReturn('fr_CA');
        Functions\when('is_textdomain_loaded')->justReturn(false);
        Functions\expect('unload_textdomain')->never();
        Functions\expect('load_textdomain')->once()->with('strainovic-uid-check-schweiz', \Mockery::on(
            fn (string $pfad): bool => str_ends_with($pfad, '/languages/strainovic-uid-check-schweiz-fr_FR.mo') && is_file($pfad)
        ), 'fr_CA')->andReturn(true);
        Plugin::uebersetzungenLaden();
    }

    public function test_plugin_locale_filter_wird_beachtet(): void
    {
        Functions\when('determine_locale')->justReturn('en_US');
        Functions\when('is_textdomain_loaded')->justReturn(false);
        \Brain\Monkey\Filters\expectApplied('plugin_locale')->once()->with('en_US', 'strainovic-uid-check-schweiz')->andReturn('it_CH');
        Functions\expect('load_textdomain')->once()->with('strainovic-uid-check-schweiz', \Mockery::on(
            fn (string $pfad): bool => str_ends_with($pfad, '/languages/strainovic-uid-check-schweiz-it_IT.mo')
        ), 'it_CH')->andReturn(true);
        Plugin::uebersetzungenLaden();
    }

    public function test_englisch_entlaedt_alte_sprache_und_laedt_nichts(): void
    {
        Functions\when('determine_locale')->justReturn('en_GB');
        Functions\when('is_textdomain_loaded')->justReturn(true);
        Functions\expect('unload_textdomain')->once()->with('strainovic-uid-check-schweiz', true)->andReturn(true);
        Functions\expect('load_textdomain')->never();
        Plugin::uebersetzungenLaden();
    }

    public function test_zwischenspeicher_liest_transient_false_als_leer(): void
    {
        Functions\when('get_transient')->justReturn(false);
        self::assertNull(Plugin::cacheLesen('uidcs_1'));
        Functions\expect('set_transient')->once()->with('uidcs_1', 'unbekannt', 86400)->andReturn(true);
        Plugin::cacheSchreiben('uidcs_1', 'unbekannt');
    }
}
