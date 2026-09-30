<?php
declare(strict_types=1);

namespace StrainovicIT\UidCheck;

/** UID-Feld im WooCommerce-Checkout: hinter dem Firmennamen, freiwillig, geprüft wenn ausgefüllt. */
final class WooCommerce
{
    public function __construct(private readonly Pruefung $pruefung)
    {
    }

    public function registrieren(): void
    {
        add_filter('woocommerce_billing_fields', [$this, 'felder']);
        add_action('woocommerce_after_checkout_validation', [$this, 'validieren'], 10, 2);
        add_filter('woocommerce_process_checkout_field_billing_uid', [$this, 'formatieren']);
    }

    /**
     * @param array<string, array<string, mixed>> $felder
     * @return array<string, array<string, mixed>>
     */
    public function felder(array $felder): array
    {
        $prioritaet = (int) ($felder['billing_company']['priority'] ?? 30) + 1;
        $felder['billing_uid'] = [
            'label' => __('UID (Swiss business identification number)', 'strainovic-uid-check-schweiz'),
            'placeholder' => 'CHE-123.456.789',
            'required' => false,
            'class' => ['form-row-wide'],
            'priority' => $prioritaet,
        ];

        return $felder;
    }

    /**
     * @param array<string, mixed> $daten
     * @param object $fehler WP_Error aus WooCommerce, nur add() wird genutzt
     */
    public function validieren(array $daten, $fehler): void
    {
        $ergebnis = $this->pruefung->pruefen((string) ($daten['billing_uid'] ?? ''));
        if (!$ergebnis->ok) {
            $fehler->add('validation', esc_html(Meldung::text($ergebnis)));
        }
    }

    public function formatieren(string $wert): string
    {
        $uid = Uid::parse($wert);

        return $uid === null ? $wert : $uid->formatiert();
    }
}
