<?php

namespace Exkluziv3D\CIIntegration\Tests\Unit;

use Brain\Monkey\Functions;
use Exkluziv3D\CIIntegration\Settings\Settings;
use Exkluziv3D\CIIntegration\Tests\BaseTestCase;

class SettingsTest extends BaseTestCase {
	public function testDefaultsAreCorrect(): void {
		$settings = new Settings();
		$this->assertSame( 'no', $settings->defaults()['enabled'] );
		$this->assertSame( '', $settings->defaults()['api_base_url'] );
		$this->assertSame( '', $settings->defaults()['api_token'] );
		$this->assertSame( '', $settings->defaults()['webhook_secret'] );
		$this->assertSame( 'no', $settings->defaults()['debug'] );
	}

	public function testSanitizesApiEndpointAndToken(): void {
		Functions\when( 'esc_url_raw' )->alias(
			static function ( $value ) {
				return $value;
			}
		);
		Functions\when( 'sanitize_text_field' )->alias(
			static function ( $value ) {
				return trim( (string) $value );
			}
		);
		Functions\when( 'absint' )->alias(
			static function ( $value ) {
				return abs( (int) $value );
			}
		);
		$settings = new Settings();
		$data     = $settings->sanitize(
			[
				'api_base_url' => 'https://api.example.com/',
				'api_token'    => '  token  ',
				'webhook_secret' => '  webhook  ',
				'enabled'      => 'yes',
				'timeout'      => '-20',
				'max_retries'  => '7',
				'debug'        => 'invalid',
			]
		);
		$this->assertSame( 'https://api.example.com', $data['api_base_url'] );
		$this->assertSame( 'token', $data['api_token'] );
		$this->assertSame( 'webhook', $data['webhook_secret'] );
		$this->assertSame( 'yes', $data['enabled'] );
		$this->assertSame( 'no', $data['debug'] );
		$this->assertSame( 20, $data['timeout'] );
		$this->assertSame( 7, $data['max_retries'] );
	}

	public function testInvalidEndpointFallsBackToDefault(): void {
		Functions\when( 'esc_url_raw' )->justReturn( '' );
		Functions\when( 'sanitize_text_field' )->alias(
			static function ( $value ) {
				return $value;
			}
		);
		Functions\when( 'absint' )->justReturn( 0 );
		$settings = new Settings();
		$data     = $settings->sanitize( [ 'api_base_url' => 'not-a-url' ] );
		$this->assertSame( '', $data['api_base_url'] );
	}

	public function testCheckboxConversionSupportsBooleanAndYesNo(): void {
		$settings = new Settings();
		$this->assertSame( 'yes', $settings->sanitizeCheckbox( true ) );
		$this->assertSame( 'yes', $settings->sanitizeCheckbox( 'yes' ) );
		$this->assertSame( 'no', $settings->sanitizeCheckbox( false ) );
		$this->assertSame( 'no', $settings->sanitizeCheckbox( 'no' ) );
	}

	public function testGetOptionsMergesDefaultsWithStoredValues(): void {
		Functions\when( 'get_option' )->justReturn( [ 'enabled' => 'yes', 'api_token' => 'token' ] );
		Functions\when( 'esc_url_raw' )->alias(
			static function ( $value ) {
				return $value;
			}
		);
		Functions\when( 'sanitize_text_field' )->alias(
			static function ( $value ) {
				return $value;
			}
		);
		Functions\when( 'absint' )->alias(
			static function ( $value ) {
				return (int) $value;
			}
		);
		$options = ( new Settings() )->getOptions();
		$this->assertSame( 'yes', $options['enabled'] );
		$this->assertSame( 'token', $options['api_token'] );
		$this->assertArrayHasKey( 'timeout', $options );
	}
}
