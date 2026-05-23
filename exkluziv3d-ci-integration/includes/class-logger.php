<?php
namespace Exkluziv\Integration;

defined( 'ABSPATH' ) || exit;

class Logger {
	private $logger;

	public function __construct() {
		$options = get_option( 'woocommerce_exkluziv_ci_settings', [] );
		$enabled = isset( $options['debug'] ) && $options['debug'] === 'yes';
		$this->logger = new \Exkluziv3D\CIIntegration\Logging\Logger( null, $enabled );
	}

	public function log( $message, $level = 'info' ) {
		if ( $level === 'error' ) {
			$this->logger->error( (string) $message );
			return;
		}
		$this->logger->info( (string) $message );
	}

	public function error( $message ) {
		$this->logger->error( (string) $message );
	}
}