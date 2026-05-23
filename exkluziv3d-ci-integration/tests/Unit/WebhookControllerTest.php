<?php

namespace Exkluziv3D\CIIntegration\Tests\Unit;

use Brain\Monkey\Functions;
use Exkluziv3D\CIIntegration\Logging\Logger;
use Exkluziv3D\CIIntegration\Tests\BaseTestCase;
use Exkluziv3D\CIIntegration\Webhooks\WebhookController;

class WebhookControllerTest extends BaseTestCase {
	public function testRegistersRestRoute(): void {
		Functions\expect( 'register_rest_route' )->once()->with( 'exkluziv/v1', '/order-status', \Mockery::type( 'array' ) );
		$controller = new WebhookController( 'secret', new Logger( static function () {} ) );
		$controller->registerRoutes();
		$this->assertTrue( true );
	}

	public function testRejectsMissingSecret(): void {
		$controller = new WebhookController( '', new Logger( static function () {} ) );
		$this->assertFalse( $controller->isValidSignature( '{}', 'sig' ) );
	}

	public function testRejectsInvalidSecret(): void {
		$controller = new WebhookController( 'secret', new Logger( static function () {} ) );
		$this->assertFalse( $controller->isValidSignature( '{}', 'wrong' ) );
	}

	public function testAcceptsValidSecret(): void {
		$controller = new WebhookController( 'secret', new Logger( static function () {} ) );
		$signature  = hash_hmac( 'sha256', '{"a":1}', 'secret' );
		$this->assertTrue( $controller->isValidSignature( '{"a":1}', $signature ) );
	}

	public function testInvalidPayloadRejected(): void {
		$controller = new WebhookController( 'secret', new Logger( static function () {} ) );
		$result     = $controller->handlePayload( [ 'id' => 1 ] );
		$this->assertFalse( $result['success'] );
		$this->assertSame( 400, $result['status'] );
	}

	public function testUnknownEventTypeHandled(): void {
		$order = \Mockery::mock();
		$order->shouldReceive( 'get_meta' )->andReturn( '' );
		Functions\when( 'wc_get_order' )->justReturn( $order );
		Functions\when( 'absint' )->alias( static fn( $v ) => (int) $v );
		Functions\when( 'sanitize_text_field' )->alias( static fn( $v ) => (string) $v );
		$controller = new WebhookController( 'secret', new Logger( static function () {} ) );
		$result     = $controller->handlePayload( [ 'id' => 10, 'status' => 'shipped', 'event_type' => 'unknown' ] );
		$this->assertFalse( $result['success'] );
		$this->assertSame( 'Unknown event type', $result['message'] );
	}

	public function testAcceptsValidPayload(): void {
		$order = \Mockery::mock();
		$order->shouldReceive( 'get_meta' )->andReturn( '' );
		$order->shouldReceive( 'update_status' )->once();
		$order->shouldReceive( 'save' )->once();
		Functions\when( 'wc_get_order' )->justReturn( $order );
		Functions\when( 'absint' )->alias(
			static function ( $value ) {
				return (int) $value;
			}
		);
		Functions\when( 'sanitize_text_field' )->alias(
			static function ( $value ) {
				return $value;
			}
		);

		$controller = new WebhookController( 'secret', new Logger( static function () {} ) );
		$result     = $controller->handlePayload( [ 'id' => 10, 'status' => 'shipped' ] );
		$this->assertTrue( $result['success'] );
		$this->assertSame( 200, $result['status'] );
	}

	public function testMissingOrderHandled(): void {
		Functions\when( 'wc_get_order' )->justReturn( null );
		Functions\when( 'absint' )->alias( static fn( $v ) => (int) $v );
		$controller = new WebhookController( 'secret', new Logger( static function () {} ) );
		$result     = $controller->handlePayload( [ 'id' => 999, 'status' => 'hold' ] );
		$this->assertFalse( $result['success'] );
		$this->assertSame( 404, $result['status'] );
	}

	public function testDuplicateWebhookIsIdempotent(): void {
		$order = \Mockery::mock();
		$order->shouldReceive( 'get_meta' )->with( '_exkluziv_webhook_event_id' )->andReturn( 'evt-1' );
		Functions\when( 'wc_get_order' )->justReturn( $order );
		Functions\when( 'absint' )->alias( static fn( $v ) => (int) $v );
		Functions\when( 'sanitize_text_field' )->alias( static fn( $v ) => (string) $v );
		$controller = new WebhookController( 'secret', new Logger( static function () {} ) );
		$result     = $controller->handlePayload( [ 'id' => 10, 'status' => 'manufacturing', 'event_id' => 'evt-1' ] );
		$this->assertTrue( $result['success'] );
		$this->assertSame( 'Already processed', $result['message'] );
	}

	public function testHandleRequestReturnsExpectedResponseShape(): void {
		$request = new class() {
			public function get_json_params(): array { return [ 'id' => 1, 'status' => 'manufacturing' ]; }
		};
		$order = \Mockery::mock();
		$order->shouldReceive( 'get_meta' )->andReturn( '' );
		$order->shouldReceive( 'update_status' )->once();
		$order->shouldReceive( 'save' )->once();
		Functions\when( 'wc_get_order' )->justReturn( $order );
		Functions\when( 'absint' )->alias( static fn( $v ) => (int) $v );
		Functions\when( 'sanitize_text_field' )->alias( static fn( $v ) => (string) $v );
		Functions\when( 'rest_ensure_response' )->alias( static fn( $v ) => $v );
		$controller = new WebhookController( 'secret', new Logger( static function () {} ) );
		$response   = $controller->handleRequest( $request );
		$this->assertArrayHasKey( 'success', $response );
		$this->assertArrayHasKey( 'status', $response );
	}
}
