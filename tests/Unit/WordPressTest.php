<?php
declare(strict_types=1);

namespace StrainovicIT\UidCheck\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use StrainovicIT\UidCheck\ContactForm7;
use StrainovicIT\UidCheck\Pruefung;
use StrainovicIT\UidCheck\UidRegister;
use StrainovicIT\UidCheck\WooCommerce;
use StrainovicIT\UidCheck\WpTransport;

final class WordPressTest extends TestCase
{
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

    private static function pruefung(string $fixture): Pruefung
    {
        $body = (string) file_get_contents(__DIR__ . '/../fixtures/' . $fixture);
        return new Pruefung(new UidRegister(fn () => ['status' => 200, 'body' => $body]), fn () => null, function (): void {});
    }

    public function test_woocommerce_haengt_sich_ein(): void
    {
        $woo = new WooCommerce(self::pruefung('getbyuid-aktiv-mwst.xml'));
        $woo->registrieren();
        self::assertNotFalse(has_filter('woocommerce_billing_fields', [$woo, 'felder']));
        self::assertNotFalse(has_action('woocommerce_after_checkout_validation', [$woo, 'validieren']));
        self::assertNotFalse(has_filter('woocommerce_process_checkout_field_billing_uid', [$woo, 'formatieren']));
    }

    public function test_woocommerce_setzt_uid_feld_hinter_firma(): void
    {
        $woo = new WooCommerce(self::pruefung('getbyuid-aktiv-mwst.xml'));
        $felder = $woo->felder(['billing_first_name' => ['priority' => 10], 'billing_company' => ['priority' => 30], 'billing_country' => ['priority' => 40]]);
        self::assertArrayHasKey('billing_uid', $felder);
        self::assertSame(31, $felder['billing_uid']['priority']);
        self::assertSame('UID (Swiss business identification number)', $felder['billing_uid']['label']);
        self::assertFalse($felder['billing_uid']['required']);
    }

    public function test_woocommerce_meldet_geloeschte_firma(): void
    {
        $woo = new WooCommerce(self::pruefung('getbyuid-geloescht.xml'));
        $fehler = new class {
            public array $meldungen = [];
            public function add(string $code, string $meldung): void { $this->meldungen[] = [$code, $meldung]; }
        };
        $woo->validieren(['billing_uid' => 'CHE-102.600.559'], $fehler);
        self::assertCount(1, $fehler->meldungen);
        self::assertSame('The company with the UID CHE-102.600.559 is deleted in the UID register.', $fehler->meldungen[0][1]);
    }

    public function test_woocommerce_laesst_aktive_und_leere_durch(): void
    {
        $woo = new WooCommerce(self::pruefung('getbyuid-aktiv-mwst.xml'));
        $fehler = new class {
            public array $meldungen = [];
            public function add(string $code, string $meldung): void { $this->meldungen[] = $meldung; }
        };
        $woo->validieren(['billing_uid' => 'CHE-353.272.857'], $fehler);
        $woo->validieren(['billing_uid' => ''], $fehler);
        $woo->validieren([], $fehler);
        self::assertSame([], $fehler->meldungen);
    }

    public function test_woocommerce_speichert_einheitliches_format(): void
    {
        $woo = new WooCommerce(self::pruefung('getbyuid-aktiv-mwst.xml'));
        self::assertSame('CHE-353.272.857', $woo->formatieren('che 353272857 mwst'));
        self::assertSame('irgendwas', $woo->formatieren('irgendwas'));
    }

    public function test_cf7_prueft_nur_uid_felder(): void
    {
        Functions\when('wp_unslash')->returnArg();
        Functions\when('sanitize_text_field')->alias('trim');
        $cf7 = new ContactForm7(self::pruefung('getbyuid-geloescht.xml'));
        $ergebnis = new class {
            public array $fehler = [];
            public function invalidate($tag, string $meldung): void { $this->fehler[] = $meldung; }
        };
        $_POST = ['uid' => 'CHE-102.600.559', 'firma' => 'CHE-102.600.559'];
        $cf7->validieren($ergebnis, (object) ['name' => 'firma', 'basetype' => 'text']);
        self::assertSame([], $ergebnis->fehler, 'Feld heisst nicht uid');
        $cf7->validieren($ergebnis, (object) ['name' => 'uid', 'basetype' => 'text']);
        self::assertSame(['The company with the UID CHE-102.600.559 is deleted in the UID register.'], $ergebnis->fehler);
        $_POST = [];
    }

    public function test_cf7_haengt_sich_ein(): void
    {
        $cf7 = new ContactForm7(self::pruefung('getbyuid-aktiv-mwst.xml'));
        $cf7->registrieren();
        self::assertNotFalse(has_filter('wpcf7_validate_text', [$cf7, 'validieren']));
        self::assertNotFalse(has_filter('wpcf7_validate_text*', [$cf7, 'validieren']));
        self::assertNotFalse(has_filter('strainovic_uid_check_schweiz_cf7_report', [$cf7, 'bericht']));
    }

    /** Andere Plugins (etwa ein Formular-zu-CRM-Connector) holen das Prüfergebnis der laufenden Übermittlung. */
    public function test_cf7_stellt_pruefbericht_der_uebermittlung_bereit(): void
    {
        Functions\when('wp_unslash')->returnArg();
        Functions\when('sanitize_text_field')->alias('trim');
        $abfragen = 0;
        $body = (string) file_get_contents(__DIR__ . '/../fixtures/getbyuid-aktiv-mwst.xml');
        $register = new UidRegister(function () use (&$abfragen, $body): array {
            $abfragen++;
            return ['status' => 200, 'body' => $body];
        });
        // Zwischenspeicher hält einen alten Eintrag: für den Bericht wird trotzdem frisch gefragt
        $alt = (new Pruefung($register, fn () => null, function (): void {}))->pruefen('CHE-353.272.857')->firma;
        $abfragen = 0;
        $pruefung = new Pruefung($register, fn () => $alt, function (): void {});
        $cf7 = new ContactForm7($pruefung, fn () => 1791201780);
        $ergebnis = new class {
            public function invalidate($tag, string $meldung): void {}
        };

        self::assertNull($cf7->bericht(null), 'vor der Prüfung gibt es keinen Bericht');
        $_POST = ['uid' => 'che353272857'];
        $cf7->validieren($ergebnis, (object) ['name' => 'uid', 'basetype' => 'text']);
        $_POST = [];

        self::assertSame(1, $abfragen);
        self::assertSame([
            'uid' => 'CHE-353.272.857',
            'status' => 'active',
            'register_reached' => true,
            'checked_at' => '2026-10-05T12:03:00Z',
            'company' => [
                'name' => 'Swisscom Broadcast AG',
                'legal_form' => $alt->rechtsform,
                'street' => $alt->strasse,
                'postcode' => $alt->plz,
                'city' => $alt->ort,
                'canton' => $alt->kanton,
                'vat_registered' => $alt->mwstPflichtig,
            ],
        ], $cf7->bericht(null));
    }

    public function test_cf7_bericht_bei_registerausfall_und_leerem_feld(): void
    {
        Functions\when('wp_unslash')->returnArg();
        Functions\when('sanitize_text_field')->alias('trim');
        $pruefung = new Pruefung(new UidRegister(fn () => ['status' => 503, 'body' => '']), fn () => null, function (): void {});
        $cf7 = new ContactForm7($pruefung, fn () => 1791201780);
        $ergebnis = new class {
            public function invalidate($tag, string $meldung): void {}
        };
        $_POST = ['uid' => 'CHE-353.272.857'];
        $cf7->validieren($ergebnis, (object) ['name' => 'uid', 'basetype' => 'text']);
        self::assertSame(['uid' => 'CHE-353.272.857', 'status' => 'unverified', 'register_reached' => false,
            'checked_at' => '2026-10-05T12:03:00Z', 'company' => null], $cf7->bericht(null));

        $_POST = ['uid' => ''];
        $cf7->validieren($ergebnis, (object) ['name' => 'uid', 'basetype' => 'text']);
        self::assertNull($cf7->bericht(null), 'leeres UID-Feld: kein Bericht');
        $_POST = [];
    }

    public function test_transport_nutzt_wp_remote_post(): void
    {
        Functions\expect('wp_remote_post')->once()->andReturnUsing(function (string $url, array $args) {
            self::assertSame(UidRegister::ENDPUNKT, $url);
            self::assertSame('text/xml; charset=utf-8', $args['headers']['Content-Type']);
            self::assertSame('<x/>', $args['body']);
            self::assertLessThanOrEqual(10, $args['timeout']);
            return ['response' => ['code' => 200], 'body' => '<ok/>'];
        });
        Functions\when('is_wp_error')->justReturn(false);
        Functions\when('wp_remote_retrieve_response_code')->alias(fn ($r) => $r['response']['code']);
        Functions\when('wp_remote_retrieve_body')->alias(fn ($r) => $r['body']);

        $antwort = (new WpTransport())(UidRegister::ENDPUNKT, ['Content-Type: text/xml; charset=utf-8', 'SOAPAction: "x"'], '<x/>');
        self::assertSame(['status' => 200, 'body' => '<ok/>'], $antwort);
    }

    public function test_transport_meldet_netzfehler_als_status_0(): void
    {
        Functions\when('wp_remote_post')->justReturn('fehler');
        Functions\when('is_wp_error')->justReturn(true);
        self::assertSame(['status' => 0, 'body' => ''], (new WpTransport())('u', [], ''));
    }
}
