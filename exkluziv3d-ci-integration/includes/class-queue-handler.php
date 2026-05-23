<?php
namespace Exkluziv\Integration;

defined( 'ABSPATH' ) || exit;

class Queue_Handler {
	private $queue;

	public function __construct( Api_Client $client, Logger $logger ) {
		$this->queue = new \Exkluziv3D\CIIntegration\Queue\QueueHandler(
			new \Exkluziv3D\CIIntegration\Api\ApiClient( '', '', '', new \Exkluziv3D\CIIntegration\Logging\Logger() ),
			new \Exkluziv3D\CIIntegration\Logging\Logger()
		);
	}

	public function add_to_queue( $payload ) {
		if ( isset( $payload['id'] ) && ! isset( $payload['order_id'] ) ) {
			$payload['order_id'] = $payload['id'];
		}
		$this->queue->enqueue( $payload );
	}

	public function process_queue() {
		$this->queue->processQueue();
	}
}