<?php

namespace Exkluziv3D\CIIntegration\Settings;

class Settings {
	public const OPTION_KEY = 'woocommerce_exkluziv_ci_settings';

	public function defaults(): array {
		return [
			'enabled'        => 'no',
			'api_base_url'   => '',
			'api_token'      => '',
			'webhook_secret' => '',
			'debug'          => 'no',
			'timeout'        => 15,
			'max_retries'    => 5,
		];
	}

	public function getOptions(): array {
		$options = function_exists( 'get_option' ) ? get_option( self::OPTION_KEY, [] ) : [];
		if ( ! is_array( $options ) ) {
			$options = [];
		}

		return array_merge( $this->defaults(), $this->sanitize( $options ) );
	}

	public function sanitize( array $raw ): array {
		$defaults = $this->defaults();

		$apiBaseUrl = isset( $raw['api_base_url'] ) ? rtrim( esc_url_raw( (string) $raw['api_base_url'] ), '/' ) : '';
		return [
			'enabled'        => $this->sanitizeCheckbox( $raw['enabled'] ?? $defaults['enabled'] ),
			'api_base_url'   => $apiBaseUrl !== '' ? $apiBaseUrl : $defaults['api_base_url'],
			'api_token'      => isset( $raw['api_token'] ) ? sanitize_text_field( (string) $raw['api_token'] ) : '',
			'webhook_secret' => isset( $raw['webhook_secret'] ) ? sanitize_text_field( (string) $raw['webhook_secret'] ) : '',
			'debug'          => $this->sanitizeCheckbox( $raw['debug'] ?? $defaults['debug'] ),
			'timeout'        => isset( $raw['timeout'] ) ? absint( $raw['timeout'] ) : (int) $defaults['timeout'],
			'max_retries'    => isset( $raw['max_retries'] ) ? absint( $raw['max_retries'] ) : (int) $defaults['max_retries'],
		];
	}

	public function sanitizeCheckbox( $value ): string {
		return in_array( $value, [ true, 1, '1', 'true', 'yes' ], true ) ? 'yes' : 'no';
	}
}
