<?php
declare(strict_types=1);

namespace StrainovicIT\UidCheck;

/**
 * Contact Form 7: jedes Textfeld mit dem Namen «uid» wird geprüft, etwa [text uid placeholder "CHE-123.456.789"].
 */
final class ContactForm7
{
    public function __construct(private readonly Pruefung $pruefung)
    {
    }

    public function registrieren(): void
    {
        add_filter('wpcf7_validate_text', [$this, 'validieren'], 20, 2);
        add_filter('wpcf7_validate_text*', [$this, 'validieren'], 20, 2);
    }

    /**
     * @param object $ergebnis WPCF7_Validation, nur invalidate() wird genutzt
     * @param object $tag WPCF7_FormTag
     * @return object
     */
    public function validieren($ergebnis, $tag)
    {
        if (($tag->name ?? '') !== 'uid') {
            return $ergebnis;
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- CF7 prüft das Formular selbst
        $wert = isset($_POST['uid']) ? sanitize_text_field(wp_unslash((string) $_POST['uid'])) : '';
        $pruefung = $this->pruefung->pruefen($wert);
        if (!$pruefung->ok) {
            $ergebnis->invalidate($tag, Meldung::text($pruefung));
        }

        return $ergebnis;
    }
}
