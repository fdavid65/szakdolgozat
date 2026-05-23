<?php
namespace Exkluziv\Integration;

defined( 'ABSPATH' ) || exit;

/**
 * Class Settings
 * Adds settings to WooCommerce > Settings > Integration
 */
class Settings extends \WC_Integration {

	public function __construct() {
		$this->id                 = 'exkluziv_ci';
		$this->method_title       = __( 'Manufacturing System', 'exkluziv-ci' );
		$this->method_description = __( 'Configuration for CodeIgniter 4 Manufacturing Backend.', 'exkluziv-ci' );

		// Load the settings.
		$this->init_form_fields();
		$this->init_settings();

		// Save settings hook
		add_action( 'woocommerce_update_options_integration_' . $this->id, [ $this, 'process_admin_options' ] );
	}

	public function init_form_fields() {
		$this->form_fields = [
			'enabled' => [
				'title'   => __( 'Enable/Disable', 'exkluziv-ci' ),
				'type'    => 'checkbox',
				'label'   => __( 'Enable Manufacturing Sync', 'exkluziv-ci' ),
				'default' => 'no',
			],
			'api_base_url' => [
				'title'       => __( 'CI4 Base URL', 'exkluziv-ci' ),
				'type'        => 'text',
				'description' => __( 'E.g., https://factory.exkluziv.com', 'exkluziv-ci' ),
				'desc_tip'    => true,
				'default'     => '',
			],
			'api_token' => [
				'title'       => __( 'Bearer Token', 'exkluziv-ci' ),
				'type'        => 'password',
				'description' => __( 'API Token for authentication.', 'exkluziv-ci' ),
				'default'     => '',
			],
			'webhook_secret' => [
				'title'       => __( 'Webhook Secret', 'exkluziv-ci' ),
				'type'        => 'password',
				'description' => __( 'HMAC Shared Secret for signature verification.', 'exkluziv-ci' ),
				'default'     => '',
			],
			'debug' => [
				'title'   => __( 'Debug Log', 'exkluziv-ci' ),
				'type'    => 'checkbox',
				'label'   => __( 'Enable logging to WooCommerce > Status > Logs', 'exkluziv-ci' ),
				'default' => 'no',
			],
		];
	}

	public function process_admin_options() {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return false;
		}

		return parent::process_admin_options();
	}
}