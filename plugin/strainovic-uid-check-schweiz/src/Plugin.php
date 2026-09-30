<?php
declare(strict_types=1);

namespace StrainovicIT\UidCheck;

final class Plugin
{
    public const VERSION = '0.2.2';
    public const DOMAIN = 'strainovic-uid-check-schweiz';
    private const DAUER = 86400;

    public static function starten(): void
    {
        // Priorität -1: vor woocommerce_init (init, Priorität 0), wo das Feld des Checkout-Blocks seine Texte holt
        add_action('init', [self::class, 'uebersetzungenLaden'], -1);
        add_action('change_locale', [self::class, 'uebersetzungenLaden']);

        $pruefung = new Pruefung(new UidRegister(new WpTransport()), [self::class, 'cacheLesen'], [self::class, 'cacheSchreiben']);

        if (class_exists('WooCommerce')) {
            (new WooCommerce($pruefung))->registrieren();
            (new BlockCheckout($pruefung))->registrieren();
        }
        if (defined('WPCF7_VERSION')) {
            (new ContactForm7($pruefung))->registrieren();
        }
    }

    /**
     * Lädt die mitgelieferte Übersetzung zur Sprache der Seite oder des Benutzers (languages/, siehe Sprache::datei()).
     * Läuft auch bei switch_to_locale(), etwa für Mails in der Sprache des Kunden.
     */
    public static function uebersetzungenLaden(): void
    {
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core-Filter, wie in load_plugin_textdomain()
        $locale = (string) apply_filters('plugin_locale', determine_locale(), self::DOMAIN);
        if (is_textdomain_loaded(self::DOMAIN)) {
            unload_textdomain(self::DOMAIN, true);
        }
        $datei = Sprache::datei($locale);
        if ($datei !== null) {
            load_textdomain(self::DOMAIN, dirname(__DIR__) . '/languages/' . self::DOMAIN . '-' . $datei . '.mo', $locale);
        }
    }

    public static function cacheLesen(string $schluessel): mixed
    {
        $wert = get_transient($schluessel);

        return $wert === false ? null : $wert;
    }

    public static function cacheSchreiben(string $schluessel, mixed $wert): void
    {
        set_transient($schluessel, $wert, self::DAUER);
    }
}
