<?php
declare(strict_types=1);

namespace StrainovicIT\UidCheck\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use StrainovicIT\UidCheck\Uid;

final class UidTest extends TestCase
{
    public static function gueltige(): array
    {
        return [
            'formatiert' => ['CHE-102.600.559', '102600559'],
            'ohne Trenner' => ['CHE102600559', '102600559'],
            'klein und mit MWST-Zusatz' => ['che-353.272.857 MWST', '353272857'],
            'mit TVA-Zusatz und Leerzeichen' => [' CHE 353 272 857 TVA ', '353272857'],
            'Punkte statt Bindestrich' => ['CHE.353.272.857', '353272857'],
        ];
    }

    #[DataProvider('gueltige')]
    public function test_erkennt_gueltige_uid(string $eingabe, string $ziffern): void
    {
        $uid = Uid::parse($eingabe);
        self::assertNotNull($uid);
        self::assertSame($ziffern, $uid->ziffern());
    }

    public function test_formatiert_einheitlich(): void
    {
        self::assertSame('CHE-353.272.857', Uid::parse('che353272857')->formatiert());
    }

    public static function ungueltige(): array
    {
        return [
            'falsche Prüfziffer' => ['CHE-102.600.558'],
            'zu kurz' => ['CHE-102.600.55'],
            'zu lang' => ['CHE-102.600.5599'],
            'kein Präfix' => ['102.600.559'],
            'fremdes Präfix' => ['DEU-102.600.559'],
            'Buchstaben' => ['CHE-10A.600.559'],
            'leer' => [''],
            'Prüfsumme ergibt 10' => ['CHE-100.010.000'],
        ];
    }

    #[DataProvider('ungueltige')]
    public function test_weist_ungueltige_ab(string $eingabe): void
    {
        self::assertNull(Uid::parse($eingabe));
    }
}
