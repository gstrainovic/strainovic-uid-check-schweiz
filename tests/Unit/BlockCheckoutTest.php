<?php
declare(strict_types=1);

namespace StrainovicIT\UidCheck\Tests\Unit;

use Brain\Monkey;
use Brain\Monkey\Functions;
use PHPUnit\Framework\TestCase;
use StrainovicIT\UidCheck\BlockCheckout;
use StrainovicIT\UidCheck\Pruefung;
use StrainovicIT\UidCheck\UidRegister;

final class BlockCheckoutTest extends TestCase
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

    private static function block(string $fixture): BlockCheckout
    {
        $body = (string) file_get_contents(__DIR__ . '/../fixtures/' . $fixture);
        return new BlockCheckout(new Pruefung(new UidRegister(fn () => ['status' => 200, 'body' => $body]), fn () => null, function (): void {}));
    }

    private static function fehlerSammler(): object
    {
        return new class {
            public array $meldungen = [];
            public function add(string $code, string $meldung): void { $this->meldungen[] = [$code, $meldung]; }
        };
    }

    public function test_haengt_sich_ein(): void
    {
        $b = self::block('getbyuid-aktiv-mwst.xml');
        $b->registrieren();
        self::assertNotFalse(has_action('woocommerce_init', [$b, 'feldRegistrieren']));
        self::assertNotFalse(has_action('woocommerce_validate_additional_field', [$b, 'validieren']));
        self::assertNotFalse(has_filter('woocommerce_sanitize_additional_field', [$b, 'bereinigen']));
    }

    public function test_registriert_feld_im_kontaktbereich(): void
    {
        $registriert = null;
        Functions\when('woocommerce_register_additional_checkout_field')->alias(function (array $feld) use (&$registriert): void { $registriert = $feld; });
        self::block('getbyuid-aktiv-mwst.xml')->feldRegistrieren();
        self::assertSame(BlockCheckout::FELD, $registriert['id']);
        self::assertSame('strainovic-uid-check-schweiz/uid', $registriert['id']);
        self::assertSame('contact', $registriert['location']);
        self::assertSame('text', $registriert['type']);
        self::assertFalse($registriert['required']);
        self::assertSame('Company UID (CHE-123.456.789)', $registriert['label']);
        self::assertSame('Company UID (CHE-123.456.789, optional)', $registriert['optionalLabel']);
        self::assertSame('CHE-123.456.789', $registriert['attributes']['placeholder'] ?? $registriert['attributes']['title']);
    }

    public function test_bereinigt_nur_eigenes_feld(): void
    {
        $b = self::block('getbyuid-aktiv-mwst.xml');
        self::assertSame('CHE-353.272.857', $b->bereinigen('che353272857 mwst', BlockCheckout::FELD));
        self::assertSame('che353272857', $b->bereinigen('che353272857', 'anderes/feld'));
        self::assertSame('irgendwas', $b->bereinigen('irgendwas', BlockCheckout::FELD));
    }

    public function test_meldet_geloeschte_firma(): void
    {
        $fehler = self::fehlerSammler();
        self::block('getbyuid-geloescht.xml')->validieren($fehler, BlockCheckout::FELD, 'CHE-102.600.559');
        self::assertCount(1, $fehler->meldungen);
        self::assertSame('strainovic_uid_check_schweiz_ungueltig', $fehler->meldungen[0][0]);
        self::assertSame('The company with the UID CHE-102.600.559 is deleted in the UID register.', $fehler->meldungen[0][1]);
    }

    public function test_ignoriert_fremde_felder_und_leere_eingabe(): void
    {
        $fehler = self::fehlerSammler();
        $b = self::block('getbyuid-geloescht.xml');
        $b->validieren($fehler, 'anderes/feld', 'CHE-102.600.559');
        $b->validieren($fehler, BlockCheckout::FELD, '');
        self::assertSame([], $fehler->meldungen);
    }
}
