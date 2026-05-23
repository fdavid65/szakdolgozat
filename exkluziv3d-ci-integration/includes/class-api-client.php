<?php
namespace Exkluziv\Integration;

defined( 'ABSPATH' ) || exit;

class Api_Client {
	private $client;

	public function __construct( $settings, Logger $logger ) {
		$this->client = new \Exkluziv3D\CIIntegration\Api\ApiClient(
			(string) ( $settings['api_base_url'] ?? '' ),
			(string) ( $settings['api_token'] ?? '' ),
			(string) ( $settings['webhook_secret'] ?? '' ),
			new \Exkluziv3D\CIIntegration\Logging\Logger( null, true )
		);
	}

	public function send_order( $payload ) {
		$result = $this->client->sendOrder( $payload );
		return $result->isSuccess() ? true : new \WP_Error( 'api_error', (string) $result->getErrorMessage(), [ 'status' => $result->getStatusCode() ] );
	}
}