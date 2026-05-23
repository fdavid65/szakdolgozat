<?php
namespace Exkluziv\Integration;

defined( 'ABSPATH' ) || exit;

class Plugin {
	public function run() {
		\Exkluziv3D\CIIntegration\Plugin::boot();
	}

	public function register_integration( $integrations ) {
		$integrations[] = 'Exkluziv\Integration\Settings';
		return $integrations;
	}
}