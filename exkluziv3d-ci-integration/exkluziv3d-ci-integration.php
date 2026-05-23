<?php
/**
 * Plugin Name: Exkluziv3D Integration
 * Description: Integrates WooCommerce with CodeIgniter 4 Manufacturing Backend via REST API.
 * Version: 1.1.0
 * Author: Farkas Dávid Zsolt
 * Text Domain: exkluziv-ci
 * Requires at least: 6.0
 * Requires PHP: 7.4
 */

defined( 'ABSPATH' ) || exit;

define( 'EXKLUZIV_CI_VERSION', '1.1.0' );
define( 'EXKLUZIV_CI_PATH', plugin_dir_path( __FILE__ ) );

$autoload = EXKLUZIV_CI_PATH . 'vendor/autoload.php';

if ( file_exists( $autoload ) ) {
	require_once $autoload;
}

if ( ! file_exists( $autoload ) ) {
	// Fallback autoload keeps production behavior if Composer is not installed.
	spl_autoload_register(
		static function ( $class ) {
			$prefix = 'Exkluziv3D\\CIIntegration\\';
			if ( strncmp( $class, $prefix, strlen( $prefix ) ) !== 0 ) {
				return;
			}

			$relative = str_replace( '\\', '/', substr( $class, strlen( $prefix ) ) );
			$file     = EXKLUZIV_CI_PATH . 'src/' . $relative . '.php';
			if ( file_exists( $file ) ) {
				require_once $file;
			}
		}
	);

	add_action(
		'admin_notices',
		static function () {
			if ( ! current_user_can( 'manage_options' ) ) {
				return;
			}

			echo '<div class="notice notice-warning"><p>' .
				esc_html__( 'Exkluziv3D CI Integration: Composer autoload not found. Running fallback autoloader; install dependencies for development and tests.', 'exkluziv-ci' ) .
				'</p></div>';
		}
	);
}

$cronSchedulerFile = EXKLUZIV_CI_PATH . 'src/Support/CronScheduler.php';
if ( ! class_exists( '\Exkluziv3D\CIIntegration\Support\CronScheduler' ) && file_exists( $cronSchedulerFile ) ) {
	require_once $cronSchedulerFile;
}

if ( class_exists( '\Exkluziv3D\CIIntegration\Support\CronScheduler' ) ) {
	register_activation_hook( __FILE__, [ '\Exkluziv3D\CIIntegration\Support\CronScheduler', 'activate' ] );
	register_deactivation_hook( __FILE__, [ '\Exkluziv3D\CIIntegration\Support\CronScheduler', 'deactivate' ] );
}

add_action(
	'plugins_loaded',
	static function () {
		if ( ! class_exists( '\WooCommerce' ) ) {
			return;
		}

		\Exkluziv3D\CIIntegration\Plugin::boot();
	}
);