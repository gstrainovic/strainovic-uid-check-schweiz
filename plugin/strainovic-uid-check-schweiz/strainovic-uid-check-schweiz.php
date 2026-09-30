<?php
/**
 * Plugin Name:       Strainovic UID Check Schweiz
 * Plugin URI:        https://www.strainovic-it.ch/uid-check/
 * Description:       Validates the Swiss business identification number (UID, CHE-123.456.789) in WooCommerce checkout and Contact Form 7 forms against the federal UID register.
 * Version:           0.2.2
 * Requires at least: 6.4
 * Requires PHP:      8.1
 * Author:            Strainovic IT
 * Author URI:        https://www.strainovic-it.ch/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       strainovic-uid-check-schweiz
 * Domain Path:       /languages
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

spl_autoload_register(static function (string $klasse): void {
    $praefix = 'StrainovicIT\\UidCheck\\';
    if (str_starts_with($klasse, $praefix)) {
        $datei = __DIR__ . '/src/' . str_replace('\\', '/', substr($klasse, strlen($praefix))) . '.php';
        if (is_file($datei)) {
            require_once $datei;
        }
    }
});

add_action('plugins_loaded', [StrainovicIT\UidCheck\Plugin::class, 'starten']);
add_filter('plugin_row_meta', static fn (array $links, string $datei): array => StrainovicIT\UidCheck\Spenden::zeilenLinks($links, $datei, plugin_basename(__FILE__)), 10, 2);
