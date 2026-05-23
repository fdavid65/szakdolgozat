<?php

namespace Exkluziv3D\CIIntegration\Api;

use Exkluziv3D\CIIntegration\Logging\Logger;

class ApiClient implements ApiClientInterface {
	private string $baseUrl;
	private string $token;
	private string $secret;
	private Logger $logger;
	private int $timeout;

	public function __construct( string $baseUrl, string $token, string $secret, Logger $logger, int $timeout = 15 ) {
		$this->baseUrl = rtrim( $baseUrl, '/' );
		$this->token   = $token;
		$this->secret  = $secret;
		$this->logger  = $logger;
		$this->timeout = $timeout > 0 ? $timeout : 15;
	}

	public function sendOrder( array $orderData ): ApiResponse {
		if ( $this->baseUrl === '' || $this->token === '' ) {
			return ApiResponse::failure( null, 'Missing API configuration' );
		}

		$url  = $this->baseUrl . '/orders';
		$body = wp_json_encode( $orderData );
		if ( ! is_string( $body ) ) {
			return ApiResponse::failure( null, 'Unable to encode payload' );
		}

		$args = [
			'timeout' => $this->timeout,
			'body'    => $body,
			'headers' => [
				'Content-Type'  => 'application/json',
				'Authorization' => 'Bearer ' . $this->token,
				'X-Signature'   => hash_hmac( 'sha256', $body, $this->secret ),
			],
		];

		$this->logger->info( 'Sending order payload to API endpoint.' );
		$response = wp_remote_post( $url, $args );

		if ( is_wp_error( $response ) ) {
			return ApiResponse::failure( null, $response->get_error_message() );
		}

		$statusCode = (int) wp_remote_retrieve_response_code( $response );
		$rawBody    = wp_remote_retrieve_body( $response );
		$decoded    = json_decode( (string) $rawBody, true );

		if ( $statusCode < 200 || $statusCode >= 300 ) {
			return ApiResponse::failure( $statusCode, 'HTTP error response', $decoded ?? $rawBody );
		}

		return ApiResponse::success( $statusCode, $decoded ?? $rawBody );
	}
}
