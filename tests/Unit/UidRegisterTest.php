<?php
declare(strict_types=1);

namespace StrainovicIT\UidCheck\Tests\Unit;

use PHPUnit\Framework\TestCase;
use StrainovicIT\UidCheck\Uid;
use StrainovicIT\UidCheck\UidRegister;
use StrainovicIT\UidCheck\UidRegisterFehler;

final class UidRegisterTest extends TestCase
{
    private static function fixture(string $name): string
    {
        return (string) file_get_contents(__DIR__ . '/../fixtures/' . $name);
    }

    /** @return array{0: UidRegister, 1: \ArrayObject} */
    private static function register(string $antwort, int $status = 200): array
    {
        $aufrufe = new \ArrayObject();
        $transport = static function (string $url, array $headers, string $body) use ($antwort, $status, $aufrufe): array {
            $aufrufe[] = ['url' => $url, 'headers' => $headers, 'body' => $body];
            return ['status' => $status, 'body' => $antwort];
        };

        return [new UidRegister($transport), $aufrufe];
    }

    public function test_liest_aktive_firma_mit_mwst(): void
    {
        [$register, $aufrufe] = self::register(self::fixture('getbyuid-aktiv-mwst.xml'));
        $firma = $register->abfragen(Uid::parse('CHE-353.272.857'));

        self::assertNotNull($firma);
        self::assertSame('Swisscom Broadcast AG', $firma->name);
        self::assertTrue($firma->aktiv());
        self::assertTrue($firma->mwstPflichtig);
        self::assertSame('CHE-353.272.857', $firma->uid->formatiert());
        self::assertNotSame('', $firma->ort);
        self::assertMatchesRegularExpression('/^\d{4}$/', $firma->plz);

        self::assertCount(1, $aufrufe);
        self::assertStringContainsString('<ech:uidOrganisationId>353272857</ech:uidOrganisationId>', $aufrufe[0]['body']);
        self::assertContains('SOAPAction: "http://www.uid.admin.ch/xmlns/uid-wse/IPublicServices/GetByUID"', $aufrufe[0]['headers']);
    }

    public function test_liest_geloeschte_firma_mit_adresse(): void
    {
        [$register] = self::register(self::fixture('getbyuid-geloescht.xml'));
        $firma = $register->abfragen(Uid::parse('CHE-102.600.559'));

        self::assertNotNull($firma);
        self::assertFalse($firma->aktiv());
        self::assertSame('Software AG in Liquidation', $firma->name);
        self::assertSame('Elzweg 20', $firma->strasse);
        self::assertSame('4900', $firma->plz);
        self::assertSame('Langenthal', $firma->ort);
        self::assertSame('BE', $firma->kanton);
        self::assertSame('0106', $firma->rechtsform);
        self::assertFalse($firma->mwstPflichtig);
    }

    public function test_unbekannte_uid_ergibt_null(): void
    {
        [$register] = self::register(self::fixture('getbyuid-unbekannt.xml'));
        self::assertNull($register->abfragen(Uid::parse('CHE-102.600.559')));
    }

    public function test_serverfehler_wirft_fehler(): void
    {
        [$register] = self::register('<html>Service Unavailable</html>', 503);
        $this->expectException(UidRegisterFehler::class);
        $register->abfragen(Uid::parse('CHE-102.600.559'));
    }

    public function test_soap_fault_wirft_fehler(): void
    {
        [$register] = self::register('<s:Envelope xmlns:s="http://schemas.xmlsoap.org/soap/envelope/"><s:Body><s:Fault><faultcode>s:Client</faultcode><faultstring>Request_limit_exceeded</faultstring></s:Fault></s:Body></s:Envelope>', 500);
        $this->expectException(UidRegisterFehler::class);
        $this->expectExceptionMessage('Request_limit_exceeded');
        $register->abfragen(Uid::parse('CHE-102.600.559'));
    }
}
