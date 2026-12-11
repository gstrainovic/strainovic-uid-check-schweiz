#!/usr/bin/env bash
# End-to-End gegen ein echtes WordPress mit WooCommerce und Contact Form 7, echte Abfragen beim UID-Register.
set -euo pipefail
cd "$(dirname "$0")"
wp() { docker compose exec -T cli wp "$@"; }
until docker compose exec -T wp test -f /var/www/html/wp-config.php; do sleep 2; done
until docker compose exec -T cli wp db query "SELECT 1" >/dev/null 2>&1; do sleep 2; done
wp core is-installed 2>/dev/null || wp core install --url=http://localhost:8089 --title=UID-Test --admin_user=admin --admin_password=admin --admin_email=test@example.com --skip-email
wp plugin is-installed woocommerce || wp plugin install woocommerce --activate
# Ordner statt «wp plugin is-installed» und --skip-plugins: Ist WooCommerce 11.3 geladen, hält WP-CLI 3.0.1 jedes
# Plugin und Sprachpaket für installiert und überspringt die Installation still
docker compose exec -T cli test -d wp-content/plugins/contact-form-7 || wp plugin install contact-form-7 --skip-plugins
wp plugin activate woocommerce contact-form-7 strainovic-uid-check-schweiz --skip-plugins
# Basisversion allein prüfen: Erweiterungen (weitere strainovic-uid-check-*) deaktivieren, sie haben eigene Tests
for p in $(wp plugin list --field=name --status=active | tr -d '\r' | grep '^strainovic-uid-check-' | grep -v '^strainovic-uid-check-schweiz$'); do
  wp plugin deactivate "$p" >/dev/null
done
# Sprachpakete für WordPress und WooCommerce, damit die Seite rundum in der Sprache ist; Grundsprache der Suite ist de_CH
wp language core install de_CH fr_FR it_IT --skip-plugins >/dev/null
wp language plugin install --all de_CH fr_FR it_IT >/dev/null
wp site switch-language de_CH >/dev/null
wp transient delete --all >/dev/null
wp eval-file - <<'PHP'
<?php
$fail = 0;
$check = function (string $name, bool $ok) use (&$fail) { echo ($ok ? "OK   " : "FAIL ") . $name . "\n"; if (!$ok) $fail++; };

$felder = apply_filters('woocommerce_billing_fields', ['billing_company' => ['priority' => 30]]);
$check('Checkout-Feld billing_uid vorhanden: ' . ($felder['billing_uid']['label'] ?? '-'), ($felder['billing_uid']['label'] ?? '') === 'UID (Unternehmens-Identifikationsnummer)');

$lauf = function (string $uid): array { $e = new WP_Error(); do_action('woocommerce_after_checkout_validation', ['billing_uid' => $uid], $e); return $e->get_error_messages(); };
$check('aktive Firma (Swisscom Broadcast AG) geht durch', $lauf('CHE-353.272.857') === []);
$m = $lauf('CHE-102.600.559');
$check('gelöschte Firma wird abgelehnt: ' . ($m[0] ?? '-'), count($m) === 1 && str_contains($m[0], 'gelöscht'));
$m = $lauf('CHE-353.272.858');
$check('falsche Prüfziffer wird abgelehnt', count($m) === 1 && str_contains($m[0], 'ungültig'));
$check('leeres Feld geht durch', $lauf('') === []);
$check('Ergebnis im Transient', get_transient('uidcs_353272857') !== false);
$check('Formatierung', apply_filters('woocommerce_process_checkout_field_billing_uid', 'che353272857 mwst') === 'CHE-353.272.857');
$check('CF7-Filter aktiv', has_filter('wpcf7_validate_text') !== false);
exit($fail);
PHP

# Je Sprache: Seitensprache umstellen, Feldbeschriftung und Meldung in dieser Sprache (Ausgabe von WooCommerce zum Vergleich)
fail=0
for spec in "en_US|UID (Swiss business identification number)|is deleted in the UID register" \
            "fr_FR|IDE (numéro d’identification des entreprises)|est radiée du registre IDE" \
            "it_IT|IDI (numero d’identificazione delle imprese)|è cancellata dal registro IDI" \
            "de_CH|UID (Unternehmens-Identifikationsnummer)|ist im UID-Register gelöscht"; do
  IFS='|' read -r sprache feld meldung <<<"$spec"
  wp site switch-language "$sprache" >/dev/null
  if wp eval '$args = ["'"$feld"'", "'"$meldung"'"];
    $felder = apply_filters("woocommerce_billing_fields", ["billing_company" => ["priority" => 30]]);
    $e = new WP_Error(); do_action("woocommerce_after_checkout_validation", ["billing_uid" => "CHE-102.600.559"], $e);
    $m = $e->get_error_messages()[0] ?? "-";
    echo "     " . get_locale() . ": " . $felder["billing_uid"]["label"] . " / " . $m . " / WooCommerce: " . __("Place order", "woocommerce") . "\n";
    exit(($felder["billing_uid"]["label"] === $args[0] && str_contains($m, $args[1])) ? 0 : 1);
  '; then echo "OK   Sprache $sprache"; else echo "FAIL Sprache $sprache"; fail=$((fail+1)); fi
done
[ "$fail" = 0 ] || exit "$fail"
./block-checkout.sh
