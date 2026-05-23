<?php
namespace Exkluziv\Integration;

defined( 'ABSPATH' ) || exit;

class Webhook_Controller {
	private $controller;

	public function __construct( $settings, Logger $logger ) {
		$this->controller = new \Exkluziv3D\CIIntegration\Webhooks\WebhookController(
			(string) ( $settings['webhook_secret'] ?? '' ),
			new \Exkluziv3D\CIIntegration\Logging\Logger()
		);
	}

	public function register_routes() {
		$this->controller->registerRoutes();
	}

	/**
	 * Custom permission callback to validate HMAC signature
	 */
	public function check_permission( \WP_REST_Request $request ) {
		return $this->controller->checkPermission( $request );
	}

	public function handle_status_update( \WP_REST_Request $request ) {
		return $this->controller->handleRequest( $request );
	}
}