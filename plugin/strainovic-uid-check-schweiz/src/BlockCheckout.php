<?php
declare(strict_types=1);

namespace StrainovicIT\UidCheck;

/**
 * UID-Feld im Checkout-Block von WooCommerce (Standard seit WooCommerce 8.3). Der Block liest den klassischen
 * Filter woocommerce_billing_fields nicht, darum eigene Registrierung über die API für zusätzliche Checkout-Felder.
 * Ort «contact»: der Wert wird auch im Kundenkonto gespeichert und bei der nächsten Bestellung vorausgefüllt.
 */
final class BlockCheckout
{
    public const FELD = 'strainovic-uid-check-schweiz/uid';

    public function __construct(private readonly Pruefung $pruefung)
    {
    }

    public function registrieren(): void
    {
        add_action('woocommerce_init', [$this, 'feldRegistrieren']);
        add_filter('woocommerce_sanitize_additional_field', [$this, 'bereinigen'], 10, 2);
        add_action('woocommerce_validate_additional_field', [$this, 'validieren'], 10, 3);
    }

    public function feldRegistrieren(): void
    {
        if (!function_exists('woocommerce_register_additional_checkout_field')) {
            return;
        }
        woocommerce_register_additional_checkout_field([
            'id' => self::FELD,
            'label' => __('Company UID (CHE-123.456.789)', 'strainovic-uid-check-schweiz'),
            'optionalLabel' => __('Company UID (CHE-123.456.789, optional)', 'strainovic-uid-check-schweiz'),
            'location' => 'contact',
            'type' => 'text',
            'required' => false,
            'attributes' => [
                'title' => 'CHE-123.456.789',
                'autocomplete' => 'off',
                'maxLength' => 30,
            ],
        ]);
    }

    public function bereinigen(mixed $wert, string $feld): mixed
    {
        if ($feld !== self::FELD || !is_string($wert)) {
            return $wert;
        }
        $uid = Uid::parse($wert);

        return $uid === null ? trim($wert) : $uid->formatiert();
    }

    /** @param object $fehler WP_Error, nur add() wird genutzt */
    public function validieren($fehler, string $feld, mixed $wert): void
    {
        if ($feld !== self::FELD) {
            return;
        }
        $ergebnis = $this->pruefung->pruefen(is_string($wert) ? $wert : '');
        if (!$ergebnis->ok) {
            $fehler->add('strainovic_uid_check_schweiz_ungueltig', esc_html(Meldung::text($ergebnis)));
        }
    }
}
