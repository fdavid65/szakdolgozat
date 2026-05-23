<?php
namespace Exkluziv\Integration;

defined( 'ABSPATH' ) || exit;

class Order_Sync {
	private $sync;

	public function __construct( $settings, Api_Client $client, Queue_Handler $queue, Logger $logger ) {
		$this->sync = new \Exkluziv3D\CIIntegration\Orders\OrderSync(
			new \Exkluziv3D\CIIntegration\Api\ApiClient(
				(string) ( $settings['api_base_url'] ?? '' ),
				(string) ( $settings['api_token'] ?? '' ),
				(string) ( $settings['webhook_secret'] ?? '' ),
				new \Exkluziv3D\CIIntegration\Logging\Logger()
			),
			new \Exkluziv3D\CIIntegration\Queue\QueueHandler(
				new \Exkluziv3D\CIIntegration\Api\ApiClient(
					(string) ( $settings['api_base_url'] ?? '' ),
					(string) ( $settings['api_token'] ?? '' ),
					(string) ( $settings['webhook_secret'] ?? '' ),
					new \Exkluziv3D\CIIntegration\Logging\Logger()
				),
				new \Exkluziv3D\CIIntegration\Logging\Logger()
			),
			new \Exkluziv3D\CIIntegration\Orders\OrderDataFactory(),
			new \Exkluziv3D\CIIntegration\Logging\Logger()
		);
	}

	public function handle_payment_complete( $order_id ) {
		$this->sync->sync( (int) $order_id );
	}

	public function handle_status_change( $order_id ) {
		$this->sync->sync( (int) $order_id );
	}
}