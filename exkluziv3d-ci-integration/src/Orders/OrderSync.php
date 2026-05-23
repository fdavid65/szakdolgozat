<?php

namespace Exkluziv3D\CIIntegration\Orders;

use Exkluziv3D\CIIntegration\Api\ApiClientInterface;
use Exkluziv3D\CIIntegration\Logging\Logger;
use Exkluziv3D\CIIntegration\Queue\QueueHandler;

class OrderSync {
	private ApiClientInterface $apiClient;
	private QueueHandler $queueHandler;
	private OrderDataFactory $factory;
	private Logger $logger;
	private bool $enabled;

	public function __construct( ApiClientInterface $apiClient, QueueHandler $queueHandler, OrderDataFactory $factory, Logger $logger, bool $enabled = true ) {
		$this->apiClient    = $apiClient;
		$this->queueHandler = $queueHandler;
		$this->factory      = $factory;
		$this->logger       = $logger;
		$this->enabled      = $enabled;
	}

	public function sync( int $orderId ): bool {
		if ( ! $this->enabled ) {
			return false;
		}

		if ( $orderId <= 0 ) {
			return false;
		}

		$order = wc_get_order( $orderId );
		if ( ! $order ) {
			return false;
		}

		if ( $order->get_meta( '_exkluziv_synced' ) ) {
			return true;
		}

		$payload = null;

		try {
			$payload  = $this->factory->createFromOrder( $order );
			$response = $this->apiClient->sendOrder( $payload );
		} catch ( \Throwable $exception ) {
			$this->logger->error( 'Order sync exception: ' . $exception->getMessage() );
			if ( is_array( $payload ) && ! empty( $payload ) ) {
				$this->queueHandler->enqueue( $payload );
				$order->add_order_note( 'Manufacturing Sync Failed. Added to retry queue.' );
			}
			return false;
		}

		if ( $response->isSuccess() ) {
			$body = $response->getBody();
			if ( is_array( $body ) && ! empty( $body['external_id'] ) ) {
				$order->update_meta_data( '_exkluziv_external_id', sanitize_text_field( (string) $body['external_id'] ) );
			}
			if ( is_array( $body ) && ! empty( $body['status'] ) ) {
				$order->update_meta_data( '_exkluziv_external_status', sanitize_text_field( (string) $body['status'] ) );
			}
			$order->update_meta_data( '_exkluziv_synced', current_time( 'mysql' ) );
			$order->add_order_note( 'Sent to Manufacturing System.' );
			$order->save();
			$this->logger->info( 'Order synced successfully.' );
			return true;
		}

		$this->queueHandler->enqueue( $payload );
		$order->add_order_note( 'Manufacturing Sync Failed. Added to retry queue.' );
		$this->logger->error( 'Order sync failed: ' . (string) $response->getErrorMessage() );

		return false;
	}
}
