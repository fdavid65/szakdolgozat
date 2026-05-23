<?php
/**
 * Plugin Name:       WooCommerce Számlázz.hu Automata Számlázás
 * Description:       WooCommerce összekötés a Számlázz.hu rendszerével. Admin dashboarddal, limit figyeléssel, felfüggesztéssel és e-mail tesztelő modullal.
 * Version:           4.3.0
 * Author:            Farkas Dávid Zsolt
 * Author URI:        https://fdavid.hu
 * License:           GPL-2.0+
 * Text Domain:       wc-szamlazz-pro
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

$autoloader = __DIR__ . '/vendor/autoload.php';

if ( file_exists( $autoloader ) ) {
    require_once $autoloader;
    \WCSzamlazzAuto\Plugin::boot();
    return;
}

add_action(
    'admin_notices',
    static function (): void {
        echo '<div class="notice notice-error"><p><strong>' .
            esc_html__( 'WC Számlázz.hu hiba:', 'wc-szamlazz-pro' ) .
            '</strong> ' .
            esc_html__( 'A vendor/autoload.php hiányzik. Futtasd a composer install vagy composer dump-autoload parancsot.', 'wc-szamlazz-pro' ) .
            '</p></div>';
    }
);