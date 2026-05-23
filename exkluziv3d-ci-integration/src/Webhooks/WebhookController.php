<?php

namespace Exkluziv3D\CIIntegration\Webhooks;

use Exkluziv3D\CIIntegration\Logging\Logger;

class WebhookController {
	private string $secret;
	private Logger $logger;

	public function __construct( string $secret, Logger $logger ) {
		$this->secret = $secret;
		$this->logger = $logger;
	}

	public function registerRoutes(): void {
		register_rest_route(
			'exkluziv/v1',
			'/order-status',
			[
				'methods'             => 'POST',
				'callback'            => [ $this, 'handleRequest' ],
				'permission_callback' => [ $this, 'checkPermission' ],
			]
		);
	}

	public function checkPermission( $request ): bool {
		$signature = (string) $request->get_header( 'x_signature' );
		return $this->isValidSignature( (string) $request->get_body(), $signature );
	}

	public function isValidSignature( string $body, string $signature ): bool {
		if ( $this->secret === '' || $signature === '' ) {
			return false;
		}

		return hash_equals( hash_hmac( 'sha256', $body, $this->secret ), $signature );
	}

	public function handlePayload( array $payload ): array {
		if ( empty( $payload['id'] ) || empty( $payload['status'] ) ) {
			return [ 'success' => false, 'status' => 400, 'message' => 'Missing ID or status' ];
		}

		$order = wc_get_order( absint( $payload['id'] ) );
		if ( ! $order ) {
			return [ 'success' => false, 'status' => 404, 'message' => 'Order not found' ];
		}

		$eventId = isset( $payload['event_id'] ) ? sanitize_text_field( (string) $payload['event_id'] ) : '';
		if ( $eventId !== '' && $order->get_meta( '_exkluziv_webhook_event_id' ) === $eventId ) {
			return [ 'success' => true, 'status' => 200, 'message' => 'Already processed' ];
		}

		$eventType = isset( $payload['event_type'] ) ? sanitize_text_field( (string) $payload['event_type'] ) : 'order.status_updated';
		if ( $eventType !== 'order.status_updated' ) {
			return [ 'success' => false, 'status' => 400, 'message' => 'Unknown event type' ];
		}

		$map       = [ 'manufacturing' => 'processing', 'shipped' => 'completed', 'hold' => 'on-hold' ];
		$ciStatus  = strtolower( (string) $payload['status'] );
		$wooStatus = $map[ $ciStatus ] ?? 'processing';
		$order->update_status( $wooStatus, 'Updated via manufacturing webhook.' );

		if ( $eventId !== '' ) {
			$order->update_meta_data( '_exkluziv_webhook_event_id', $eventId );
		}
		$order->save();

		return [ 'success' => true, 'status' => 200, 'message' => 'Processed' ];
	}

	public function handleRequest( $request ) {
		$result = $this->handlePayload( (array) $request->get_json_params() );
		return rest_ensure_response(
			[
				'success' => $result['success'],
				'message' => $result['message'],
				'status'  => $result['status'],
			]
		);
	}
}
