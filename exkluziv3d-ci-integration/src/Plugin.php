<?php

namespace Exkluziv3D\CIIntegration;

use Exkluziv3D\CIIntegration\Api\ApiClient;
use Exkluziv3D\CIIntegration\Logging\Logger;
use Exkluziv3D\CIIntegration\Orders\OrderDataFactory;
use Exkluziv3D\CIIntegration\Orders\OrderSync;
use Exkluziv3D\CIIntegration\Queue\QueueHandler;
use Exkluziv3D\CIIntegration\Settings\Settings;
use Exkluziv3D\CIIntegration\Support\CronScheduler;
use Exkluziv3D\CIIntegration\Webhooks\WebhookController;

class Plugin {
	public static function boot(): void {
		$instance = new self();
		$instance->register();
	}

	public function register(): void {
		$settings = new Settings();
		$options  = $settings->getOptions();
		$logger   = new Logger( null, $options['debug'] === 'yes' );

		$apiClient      = new ApiClient( $options['api_base_url'], $options['api_token'], $options['webhook_secret'], $logger, (int) $options['timeout'] );
		$queueHandler   = new QueueHandler( $apiClient, $logger, (int) $options['max_retries'] );
		$orderSync      = new OrderSync( $apiClient, $queueHandler, new OrderDataFactory(), $logger, $options['enabled'] === 'yes' );
		$webhookControl = new WebhookController( $options['webhook_secret'], $logger );

		add_filter( 'cron_schedules', [ CronScheduler::class, 'addSchedules' ] );
		add_filter( 'woocommerce_integrations', [ $this, 'registerIntegration' ] );
		add_action( 'rest_api_init', [ $webhookControl, 'registerRoutes' ] );
		add_action( 'woocommerce_payment_complete', [ $orderSync, 'sync' ] );
		add_action( 'woocommerce_order_status_processing', [ $orderSync, 'sync' ] );
		add_action( 'exkluziv_ci_retry_cron', [ $queueHandler, 'processQueue' ] );
	}

	public function registerIntegration( array $integrations ): array {
		$integrations[] = '\Exkluziv\Integration\Settings';
		return $integrations;
	}
}
