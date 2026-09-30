<?php
declare(strict_types=1);

namespace StrainovicIT\UidCheck;

/**
 * Öffentliche Abfrage des UID-Registers des Bundesamts für Statistik (PublicServices, ohne Login,
 * https://www.uid-wse.admin.ch/V5.0/PublicServices.svc). Der Transport ist austauschbar: im Plugin
 * wp_remote_post, in Tests eine Attrappe.
 */
final class UidRegister
{
    public const ENDPUNKT = 'https://www.uid-wse.admin.ch/V5.0/PublicServices.svc';
    private const AKTION = 'http://www.uid.admin.ch/xmlns/uid-wse/IPublicServices/GetByUID';

    /** @var callable(string, list<string>, string): array{status: int, body: string} */
    private $transport;

    /** @param callable(string, list<string>, string): array{status: int, body: string} $transport */
    public function __construct(callable $transport)
    {
        $this->transport = $transport;
    }

    public function abfragen(Uid $uid): ?Firma
    {
        $anfrage = '<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/"'
            . ' xmlns:uid="http://www.uid.admin.ch/xmlns/uid-wse" xmlns:ech="http://www.ech.ch/xmlns/eCH-0097/5">'
            . '<soapenv:Header/><soapenv:Body><uid:GetByUID><uid:uid>'
            . '<ech:uidOrganisationIdCategorie>CHE</ech:uidOrganisationIdCategorie>'
            . '<ech:uidOrganisationId>' . $uid->ziffern() . '</ech:uidOrganisationId>'
            . '</uid:uid></uid:GetByUID></soapenv:Body></soapenv:Envelope>';
        $headers = ['Content-Type: text/xml; charset=utf-8', 'SOAPAction: "' . self::AKTION . '"'];

        $antwort = ($this->transport)(self::ENDPUNKT, $headers, $anfrage);

        return self::lesen($uid, $antwort['status'], $antwort['body']);
    }

    private static function lesen(Uid $uid, int $status, string $body): ?Firma
    {
        $dom = new \DOMDocument();
        $geladen = $body !== '' && @$dom->loadXML($body, LIBXML_NONET);
        $xp = $geladen ? new \DOMXPath($dom) : null;

        if ($xp !== null) {
            $fault = self::text($xp, '//*[local-name()="Fault"]/*[local-name()="faultstring"]');
            if ($fault !== '') {
                // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- interne Meldung, wird nie ausgegeben
                throw new UidRegisterFehler('UID-Register: ' . $fault);
            }
        }
        if ($status !== 200 || $xp === null) {
            // phpcs:ignore WordPress.Security.EscapeOutput.ExceptionNotEscaped -- interne Meldung, wird nie ausgegeben
            throw new UidRegisterFehler('UID-Register nicht erreichbar (HTTP ' . $status . ')');
        }

        $org = $xp->query('//*[local-name()="organisationType"]')->item(0);
        if ($org === null) {
            return null;
        }
        $in = static fn (string $pfad): string => self::text($xp, $pfad, $org);
        $strasse = trim($in('.//*[local-name()="address"]/*[local-name()="street"]') . ' '
            . $in('.//*[local-name()="address"]/*[local-name()="houseNumber"]'));

        return new Firma(
            uid: $uid,
            name: $in('.//*[local-name()="organisationName"]'),
            rechtsform: $in('.//*[local-name()="legalForm"]'),
            strasse: $strasse,
            plz: $in('.//*[local-name()="address"]/*[local-name()="swissZipCode"]'),
            ort: $in('.//*[local-name()="address"]/*[local-name()="town"]'),
            kanton: $in('.//*[local-name()="address"]/*[local-name()="cantonAbbreviation"]'),
            status: (int) $in('.//*[local-name()="uidregStatusEnterpriseDetail"]'),
            mwstPflichtig: $in('.//*[local-name()="vatStatus"]') === '2'
                && $in('.//*[local-name()="vatEntryStatus"]') !== '2',
        );
    }

    private static function text(\DOMXPath $xp, string $pfad, ?\DOMNode $kontext = null): string
    {
        $knoten = $xp->query($pfad, $kontext)->item(0);

        return $knoten === null ? '' : trim($knoten->textContent);
    }
}
