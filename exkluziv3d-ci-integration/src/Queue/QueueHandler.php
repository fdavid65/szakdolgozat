<?php

namespace Exkluziv3D\CIIntegration\Queue;

use Exkluziv3D\CIIntegration\Api\ApiClientInterface;
use Exkluziv3D\CIIntegration\Logging\Logger;

class QueueHandler {
	public const OPTION_KEY = 'exkluziv_ci_retry_queue';
	public const LOCK_KEY = 'exkluziv_ci_retry_lock';
	private ApiClientInterface $apiClient;
	private Logger $logger;
	private int $maxRetries;

	public function __construct( ApiClientInterface $apiClient, Logger $logger, int $maxRetries = 5 ) {
		$this->apiClient  = $apiClient;
		$this->logger     = $logger;
		$this->maxRetries = $maxRetries;
	}

	public function enqueue( array $payload ): void {
		if ( empty( $payload ) ) {
			$this->logger->warning( 'Queue enqueue called with empty payload.' );
			return;
		}

		$queue                  = get_option( self::OPTION_KEY, [] );
		$queueId = isset( $payload['order_id'] ) ? (string) $payload['order_id'] : 'queue_' . uniqid( '', false );
		$queue[ $queueId ] = [
			'payload'  => $payload,
			'attempts' => 0,
			'status'   => 'queued',
			'queue_id' => $queueId,
		];
		update_option( self::OPTION_KEY, $queue, false );
	}

	public function processQueue(): void {
		if ( get_transient( self::LOCK_KEY ) ) {
			return;
		}
		set_transient( self::LOCK_KEY, 1, 60 );

		$queue = get_option( self::OPTION_KEY, [] );
		if ( empty( $queue ) || ! is_array( $queue ) ) {
			delete_transient( self::LOCK_KEY );
			return;
		}

		foreach ( $queue as $id => &$item ) {
			if ( ! isset( $item['payload'] ) || ! is_array( $item['payload'] ) ) {
				$item['status'] = 'failed';
				$this->logger->warning( 'Malformed queue item ' . $id );
				continue;
			}

			$response = $this->apiClient->sendOrder( $item['payload'] );
			if ( $response->isSuccess() ) {
				$item['status'] = 'processed';
				$this->markOrderSyncedFromPayload( $item['payload'], $response );
				continue;
			}

			$item['attempts'] = (int) $item['attempts'] + 1;
			$item['status']   = $item['attempts'] >= $this->maxRetries ? 'failed' : 'queued';
			$this->logger->warning( 'Queue retry failed for order ' . $id );
		}
		unset( $item );

		update_option( self::OPTION_KEY, $queue, false );
		delete_transient( self::LOCK_KEY );
	}

	/**
	 * @param array<string, mixed> $payload
	 */
	private function markOrderSyncedFromPayload( array $payload, $response ): void {
		$orderId = isset( $payload['order_id'] ) ? absint( $payload['order_id'] ) : 0;
		if ( $orderId <= 0 || ! function_exists( 'wc_get_order' ) ) {
			return;
		}

		$order = wc_get_order( $orderId );
		if ( ! $order ) {
			return;
		}

		$body = $response->getBody();
		if ( is_array( $body ) && ! empty( $body['external_id'] ) ) {
			$order->update_meta_data( '_exkluziv_external_id', sanitize_text_field( (string) $body['external_id'] ) );
		}
		if ( is_array( $body ) && ! empty( $body['status'] ) ) {
			$order->update_meta_data( '_exkluziv_external_status', sanitize_text_field( (string) $body['status'] ) );
		}

		$order->update_meta_data( '_exkluziv_synced', current_time( 'mysql' ) );
		$order->add_order_note( 'Manufacturing sync succeeded via retry queue.' );
		$order->save();
	}
}
