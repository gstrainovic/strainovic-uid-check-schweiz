<?php
declare(strict_types=1);

namespace StrainovicIT\UidCheck\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use StrainovicIT\UidCheck\Sprache;

final class SpracheTest extends TestCase
{
    public static function varianten(): array
    {
        return [
            'de_CH' => ['de_CH', 'de_CH'],
            'de_CH_informal' => ['de_CH_informal', 'de_CH'],
            'de_DE' => ['de_DE', 'de_DE'],
            'de_DE_formal' => ['de_DE_formal', 'de_DE'],
            'de_AT' => ['de_AT', 'de_DE'],
            'fr_FR' => ['fr_FR', 'fr_FR'],
            'fr_BE' => ['fr_BE', 'fr_FR'],
            'fr_CA' => ['fr_CA', 'fr_FR'],
            'it_IT' => ['it_IT', 'it_IT'],
            'it_CH' => ['it_CH', 'it_IT'],
            'en_US' => ['en_US', null],
            'en_GB' => ['en_GB', null],
            'es_ES' => ['es_ES', null],
            'leer' => ['', null],
            'nur Sprache ohne Land' => ['fr', 'fr_FR'],
            'ähnlicher Präfix' => ['dsb_DE', null],
        ];
    }

    #[DataProvider('varianten')]
    public function test_bildet_seitensprache_auf_mitgelieferte_datei_ab(string $locale, ?string $datei): void
    {
        self::assertSame($datei, Sprache::datei($locale));
    }
}
