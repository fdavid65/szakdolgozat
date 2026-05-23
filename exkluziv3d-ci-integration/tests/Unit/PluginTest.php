<?php

namespace Exkluziv3D\CIIntegration\Tests\Unit;

use Brain\Monkey\Functions;
use Exkluziv3D\CIIntegration\Plugin;
use Exkluziv3D\CIIntegration\Tests\BaseTestCase;

class PluginTest extends BaseTestCase {
	public function testRegisterAddsAdminAndWooCommerceHooks(): void {
		$registeredActions = [];
		$registeredFilters = [];
		Functions\when( 'get_option' )->justReturn( [ 'debug' => 'no', 'enabled' => 'yes' ] );
		Functions\when( 'esc_url_raw' )->alias( static fn( $v ) => $v );
		Functions\when( 'sanitize_text_field' )->alias( static fn( $v ) => $v );
		Functions\when( 'absint' )->alias( static fn( $v ) => (int) $v );
		Functions\when( 'add_filter' )->alias(
			static function ( $hook ) use ( &$registeredFilters ) {
				$registeredFilters[] = $hook;
				return true;
			}
		);
		Functions\when( 'add_action' )->alias(
			static function ( $hook ) use ( &$registeredActions ) {
				$registeredActions[] = $hook;
				return true;
			}
		);

		$plugin = new Plugin();
		$plugin->register();
		$this->assertContains( 'cron_schedules', $registeredFilters );
		$this->assertContains( 'woocommerce_integrations', $registeredFilters );
		$this->assertContains( 'rest_api_init', $registeredActions );
		$this->assertContains( 'woocommerce_payment_complete', $registeredActions );
		$this->assertContains( 'woocommerce_order_status_processing', $registeredActions );
		$this->assertContains( 'exkluziv_ci_retry_cron', $registeredActions );
	}

	public function testBootDoesNotThrowInAutoloadEnvironment(): void {
		Functions\when( 'get_option' )->justReturn( [ 'debug' => 'no', 'enabled' => 'yes' ] );
		Functions\when( 'esc_url_raw' )->alias( static fn( $v ) => $v );
		Functions\when( 'sanitize_text_field' )->alias( static fn( $v ) => $v );
		Functions\when( 'absint' )->alias( static fn( $v ) => (int) $v );
		Functions\when( 'add_filter' )->justReturn( true );
		Functions\when( 'add_action' )->justReturn( true );
		Plugin::boot();
		$this->assertTrue( true );
	}
}
