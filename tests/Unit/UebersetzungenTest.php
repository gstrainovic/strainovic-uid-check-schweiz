<?php
declare(strict_types=1);

namespace StrainovicIT\UidCheck\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Vollständigkeit der mitgelieferten Übersetzungen: jeder Text aus dem Quelltext steht in der .pot,
 * jede .po übersetzt jeden Text mit denselben Platzhaltern, und die .mo entspricht der .po.
 * Gilt für die Basisversion und das Pro-Plugin (je eigene Text Domain = Slug).
 */
final class UebersetzungenTest extends TestCase
{
    /** Jedes Plugin unter plugin/ (im öffentlichen Spiegel nur die Basisversion). */
    private static function vorhandene(): array
    {
        return array_map('basename', glob(__DIR__ . '/../../plugin/*', GLOB_ONLYDIR) ?: []);
    }

    private static function ordner(string $slug): string
    {
        return __DIR__ . '/../../plugin/' . $slug;
    }

    public static function plugins(): array
    {
        return array_combine(self::vorhandene(), array_map(fn (string $s): array => [$s], self::vorhandene()));
    }

    public static function sprachen(): array
    {
        $faelle = [];
        foreach (self::vorhandene() as $slug) {
            foreach (['de_DE', 'de_CH', 'fr_FR', 'it_IT'] as $sprache) {
                $faelle["$slug $sprache"] = [$slug, $sprache];
            }
        }

        return $faelle;
    }

    /** @return array<string, string> msgid => msgstr, ohne Kopfeintrag */
    private static function po(string $datei): array
    {
        self::assertFileExists($datei);
        $eintraege = [];
        $id = $str = null;
        $feld = null;
        $abschliessen = function () use (&$id, &$str, &$eintraege): void {
            if ($id !== null && $id !== '') {
                $eintraege[$id] = (string) $str;
            }
            $id = $str = null;
        };
        foreach (file($datei, FILE_IGNORE_NEW_LINES) as $zeile) {
            if (preg_match('/^msgid "(.*)"$/', $zeile, $m)) {
                $abschliessen();
                $id = stripcslashes($m[1]);
                $feld = 'id';
            } elseif (preg_match('/^msgstr "(.*)"$/', $zeile, $m)) {
                $str = stripcslashes($m[1]);
                $feld = 'str';
            } elseif (preg_match('/^"(.*)"$/', $zeile, $m)) {
                if ($feld === 'id') {
                    $id .= stripcslashes($m[1]);
                } elseif ($feld === 'str') {
                    $str .= stripcslashes($m[1]);
                }
            } elseif (str_starts_with($zeile, 'msgid_plural') || str_starts_with($zeile, 'msgctxt')) {
                self::fail('Plural und Kontext liest dieser Test nicht, bitte Test erweitern: ' . $zeile);
            }
        }
        $abschliessen();

        return $eintraege;
    }

    /** @return array<string, string> msgid => msgstr aus einer .mo (GNU-Format), ohne Kopfeintrag */
    private static function mo(string $datei): array
    {
        self::assertFileExists($datei);
        $daten = (string) file_get_contents($datei);
        $magie = unpack('V', substr($daten, 0, 4))[1];
        self::assertSame(0x950412de, $magie, 'nur Little-Endian-.mo');
        [, $anzahl, $originale, $uebersetzungen] = array_values(unpack('V4', substr($daten, 4, 16)));
        $lesen = function (int $tabelle, int $i) use ($daten): string {
            ['l' => $laenge, 'o' => $offset] = unpack('Vl/Vo', substr($daten, $tabelle + 8 * $i, 8));
            return substr($daten, $offset, $laenge);
        };
        $eintraege = [];
        for ($i = 0; $i < $anzahl; $i++) {
            $id = $lesen($originale, $i);
            if ($id !== '') {
                $eintraege[$id] = $lesen($uebersetzungen, $i);
            }
        }

        return $eintraege;
    }

    /** @return list<string> */
    private static function platzhalter(string $text): array
    {
        preg_match_all('/%(?:\d+\$)?[sd]/', $text, $m);
        $liste = $m[0];
        sort($liste);

        return $liste;
    }

    #[DataProvider('plugins')]
    public function test_pot_enthaelt_jeden_text_aus_dem_quelltext(string $slug): void
    {
        $pot = self::po(self::ordner($slug) . '/languages/' . $slug . '.pot');
        $gefunden = 0;
        foreach (glob(self::ordner($slug) . '/src/*.php') as $datei) {
            $code = (string) file_get_contents($datei);
            preg_match_all("/(?:__|esc_html__|esc_attr__|_x|_e|esc_html_e)\\(\\s*'((?:[^'\\\\]|\\\\.)*)'\\s*,\\s*'([^']*)'/", $code, $m, PREG_SET_ORDER);
            foreach ($m as [, $text, $domain]) {
                self::assertSame($slug, $domain, basename($datei) . ': falsche Text Domain');
                self::assertArrayHasKey(stripslashes($text), $pot, basename($datei) . ': Text fehlt in der .pot, wp i18n make-pot laufen lassen');
                $gefunden++;
            }
        }
        self::assertGreaterThanOrEqual(6, $gefunden);
    }

    #[DataProvider('sprachen')]
    public function test_po_uebersetzt_jeden_text_mit_denselben_platzhaltern(string $slug, string $sprache): void
    {
        $pot = self::po(self::ordner($slug) . '/languages/' . $slug . '.pot');
        $po = self::po(self::ordner($slug) . '/languages/' . $slug . '-' . $sprache . '.po');
        self::assertNotEmpty($pot);
        foreach (array_keys($pot) as $id) {
            self::assertArrayHasKey($id, $po, "{$sprache}: fehlt «{$id}»");
            self::assertNotSame('', $po[$id], "{$sprache}: leer «{$id}»");
            self::assertSame(self::platzhalter($id), self::platzhalter($po[$id]), "{$sprache}: Platzhalter in «{$id}»");
        }
        self::assertSame([], array_diff(array_keys($po), array_keys($pot)), "$sprache: veraltete Einträge, .po mit der .pot abgleichen");
    }

    #[DataProvider('sprachen')]
    public function test_mo_entspricht_der_po(string $slug, string $sprache): void
    {
        $basis = self::ordner($slug) . '/languages/' . $slug . '-' . $sprache;
        $po = self::po($basis . '.po');
        $mo = self::mo($basis . '.mo');
        ksort($po);
        ksort($mo);
        self::assertSame($po, $mo, "{$sprache}: .mo neu bauen (./bin-uebersetzungen.sh)");
    }

    #[DataProvider('plugins')]
    public function test_schweizer_deutsch_ohne_scharfes_s(string $slug): void
    {
        foreach (self::po(self::ordner($slug) . '/languages/' . $slug . '-de_CH.po') as $text) {
            self::assertStringNotContainsString('ß', $text);
        }
    }

    /** de_DE ist auf translate.wordpress.org der informelle Zweig (du), «Sie» gehört nur nach de_DE formal und de_CH. */
    public function test_deutschland_deutsch_der_basis_duzt(): void
    {
        foreach (self::po(self::ordner('strainovic-uid-check-schweiz') . '/languages/strainovic-uid-check-schweiz-de_DE.po') as $id => $text) {
            self::assertDoesNotMatchRegularExpression('/\b(Sie|Ihr|Ihre|Ihren|Ihrem|Ihrer|Ihres)\b/u', $text, "de_DE siezt in «{$id}»");
        }
    }

    /** it_IT duzt wie die WordPress-Übersetzung: keine Höflichkeitsform mit «voi» (Installatelo, vostro, potete). */
    #[DataProvider('plugins')]
    public function test_italienisch_duzt(string $slug): void
    {
        foreach (self::po(self::ordner($slug) . '/languages/' . $slug . '-it_IT.po') as $id => $text) {
            self::assertDoesNotMatchRegularExpression(
                '/\b\w+(?:ate|ete|ite)(?:lo|la|li|le|ne|vi)\b|\bvostr[oaie]\b|\b(?:voi|potete|dovete|avete|siete)\b/iu',
                $text,
                "it_IT mit Voi-Form in «{$id}»",
            );
        }
    }

    /**
     * Style Guide der Polyglots: Pluginnamen werden nie übersetzt. Der Eintrag «Plugin Name of the plugin» bleibt
     * englisch, und jeder Satz, der den Namen eines Plugins des Repos (Basis oder Pro) nennt, nennt ihn unverändert.
     */
    #[DataProvider('sprachen')]
    public function test_pluginname_bleibt_unuebersetzt(string $slug, string $sprache): void
    {
        $po = self::po(self::ordner($slug) . '/languages/' . $slug . '-' . $sprache . '.po');
        $name = self::pluginname($slug);

        self::assertSame($name, $po[$name] ?? null, "{$sprache}: Pluginname übersetzt");
        foreach ($po as $id => $text) {
            foreach (self::vorhandene() as $anderes) {
                // voll und ohne «Strainovic», wie im Menü
                foreach ([self::pluginname($anderes), (string) preg_replace('/^Strainovic (IT )?/', '', self::pluginname($anderes))] as $n) {
                    if (str_contains($id, $n)) {
                        self::assertStringContainsString($n, $text, "{$sprache}: «{$n}» übersetzt in «{$id}»");
                    }
                }
            }
        }
    }

    private static function pluginname(string $slug): string
    {
        $kopf = (string) file_get_contents(self::ordner($slug) . '/' . $slug . '.php');
        self::assertMatchesRegularExpression('/^ \* Plugin Name:\s+(.+)$/m', $kopf, "{$slug}: Plugin Name fehlt");
        preg_match('/^ \* Plugin Name:\s+(.+)$/m', $kopf, $m);

        return trim($m[1]);
    }

    #[DataProvider('plugins')]
    public function test_plugin_kopf_nennt_domain_path(string $slug): void
    {
        $kopf = (string) file_get_contents(self::ordner($slug) . '/' . $slug . '.php');
        self::assertMatchesRegularExpression('/^ \* Text Domain:\s+' . preg_quote($slug, '/') . '$/m', $kopf);
        self::assertMatchesRegularExpression('/^ \* Domain Path:\s+\/languages$/m', $kopf);
    }
}
