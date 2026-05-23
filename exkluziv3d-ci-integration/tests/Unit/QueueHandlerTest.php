<?php

namespace Exkluziv3D\CIIntegration\Tests\Unit;

use Brain\Monkey\Functions;
use Exkluziv3D\CIIntegration\Api\ApiClientInterface;
use Exkluziv3D\CIIntegration\Api\ApiResponse;
use Exkluziv3D\CIIntegration\Logging\Logger;
use Exkluziv3D\CIIntegration\Queue\QueueHandler;
use Exkluziv3D\CIIntegration\Tests\BaseTestCase;

class QueueHandlerTest extends BaseTestCase {
	public function testEnqueueEmptyPayloadIsHandled(): void {
		Functions\expect( 'update_option' )->never();
		Functions\when( 'get_option' )->justReturn( [] );
		$handler = new QueueHandler( \Mockery::mock( ApiClientInterface::class ), new Logger( static function () {} ) );
		$handler->enqueue( [] );
		$this->assertTrue( true );
	}

	public function testEnqueueStoresQueueItem(): void {
		Functions\when( 'get_option' )->justReturn( [] );
		$captured = [];
		Functions\when( 'update_option' )->alias(
			static function ( $key, $value ) use ( &$captured ) {
				$captured = $value;
				return true;
			}
		);
		$handler = new QueueHandler( \Mockery::mock( ApiClientInterface::class ), new Logger( static function () {} ) );
		$handler->enqueue( [ 'order_id' => 1 ] );
		$this->assertArrayHasKey( '1', $captured );
		$this->assertSame( 'queued', $captured['1']['status'] );
	}

	public function testGeneratedQueueItemIdExistsWhenOrderIdMissing(): void {
		Functions\when( 'get_option' )->justReturn( [] );
		$captured = [];
		Functions\when( 'update_option' )->alias(
			static function ( $key, $value ) use ( &$captured ) {
				$captured = $value;
				return true;
			}
		);
		$handler = new QueueHandler( \Mockery::mock( ApiClientInterface::class ), new Logger( static function () {} ) );
		$handler->enqueue( [ 'foo' => 'bar' ] );
		$key = array_key_first( $captured );
		$this->assertNotNull( $key );
		$this->assertStringStartsWith( 'queue_', (string) $key );
		$this->assertSame( (string) $key, $captured[ $key ]['queue_id'] );
	}

	public function testProcessEmptyQueueDoesNothing(): void {
		Functions\when( 'get_transient' )->justReturn( false );
		Functions\when( 'set_transient' )->justReturn( true );
		Functions\when( 'get_option' )->justReturn( [] );
		Functions\expect( 'delete_transient' )->once();
		$handler = new QueueHandler( \Mockery::mock( ApiClientInterface::class ), new Logger( static function () {} ) );
		$handler->processQueue();
		$this->assertTrue( true );
	}

	public function testProcessSuccessfulItemMarksProcessed(): void {
		$order = \Mockery::mock();
		$order->shouldReceive( 'update_meta_data' )->once()->with( '_exkluziv_synced', '2026-01-01 12:00:00' );
		$order->shouldReceive( 'add_order_note' )->once()->with( 'Manufacturing sync succeeded via retry queue.' );
		$order->shouldReceive( 'save' )->once();
		Functions\when( 'wc_get_order' )->alias(
			static function ( $orderId ) use ( $order ) {
				return $orderId === 8 ? $order : null;
			}
		);
		Functions\when( 'current_time' )->justReturn( '2026-01-01 12:00:00' );
		Functions\when( 'absint' )->alias( static fn( $v ) => (int) $v );

		$api = \Mockery::mock( ApiClientInterface::class );
		$api->shouldReceive( 'sendOrder' )->once()->andReturn( ApiResponse::success( 200 ) );
		Functions\when( 'get_transient' )->justReturn( false );
		Functions\when( 'set_transient' )->justReturn( true );
		Functions\when( 'delete_transient' )->justReturn( true );
		Functions\when( 'get_option' )->justReturn(
			[ '8' => [ 'payload' => [ 'order_id' => 8 ], 'attempts' => 0, 'status' => 'queued' ] ]
		);
		$captured = [];
		Functions\when( 'update_option' )->alias(
			static function ( $key, $value ) use ( &$captured ) {
				$captured = $value;
				return true;
			}
		);
		$handler = new QueueHandler( $api, new Logger( static function () {} ) );
		$handler->processQueue();
		$this->assertSame( 'processed', $captured['8']['status'] );
	}

	public function testFailedProcessingIncrementsRetryCount(): void {
		$api = \Mockery::mock( ApiClientInterface::class );
		$api->shouldReceive( 'sendOrder' )->andReturn( new ApiResponse( false, 500, null, 'error' ) );
		Functions\when( 'get_transient' )->justReturn( false );
		Functions\when( 'set_transient' )->justReturn( true );
		Functions\when( 'delete_transient' )->justReturn( true );
		Functions\when( 'get_option' )->justReturn(
			[ '5' => [ 'payload' => [ 'order_id' => 5 ], 'attempts' => 0, 'status' => 'queued' ] ]
		);
		$captured = [];
		Functions\when( 'update_option' )->alias(
			static function ( $key, $value ) use ( &$captured ) {
				$captured = $value;
				return true;
			}
		);
		$handler = new QueueHandler( $api, new Logger( static function () {} ) );
		$handler->processQueue();
		$this->assertSame( 1, $captured['5']['attempts'] );
	}

	public function testMaxRetryReachedMarksFailed(): void {
		$api = \Mockery::mock( ApiClientInterface::class );
		$api->shouldReceive( 'sendOrder' )->andReturn( ApiResponse::failure( 500, 'err' ) );
		Functions\when( 'get_transient' )->justReturn( false );
		Functions\when( 'set_transient' )->justReturn( true );
		Functions\when( 'delete_transient' )->justReturn( true );
		Functions\when( 'get_option' )->justReturn(
			[ '9' => [ 'payload' => [ 'order_id' => 9 ], 'attempts' => 4, 'status' => 'queued' ] ]
		);
		$captured = [];
		Functions\when( 'update_option' )->alias(
			static function ( $key, $value ) use ( &$captured ) {
				$captured = $value;
				return true;
			}
		);
		$handler = new QueueHandler( $api, new Logger( static function () {} ), 5 );
		$handler->processQueue();
		$this->assertSame( 'failed', $captured['9']['status'] );
	}

	public function testLockActiveSkipsProcessing(): void {
		Functions\when( 'get_transient' )->justReturn( 1 );
		Functions\expect( 'set_transient' )->never();
		Functions\expect( 'update_option' )->never();
		$api = \Mockery::mock( ApiClientInterface::class );
		$api->shouldNotReceive( 'sendOrder' );
		$handler = new QueueHandler( $api, new Logger( static function () {} ) );
		$handler->processQueue();
		$this->assertTrue( true );
	}

	public function testLockCreatedAndDeleted(): void {
		Functions\when( 'get_transient' )->justReturn( false );
		Functions\expect( 'set_transient' )->once();
		Functions\expect( 'delete_transient' )->once();
		Functions\when( 'get_option' )->justReturn( [] );
		$handler = new QueueHandler( \Mockery::mock( ApiClientInterface::class ), new Logger( static function () {} ) );
		$handler->processQueue();
		$this->assertTrue( true );
	}

	public function testMalformedQueueItemHandled(): void {
		Functions\when( 'get_transient' )->justReturn( false );
		Functions\when( 'set_transient' )->justReturn( true );
		Functions\when( 'delete_transient' )->justReturn( true );
		Functions\when( 'get_option' )->justReturn( [ 'x' => [ 'attempts' => 0, 'status' => 'queued' ] ] );
		$captured = [];
		Functions\when( 'update_option' )->alias(
			static function ( $key, $value ) use ( &$captured ) {
				$captured = $value;
				return true;
			}
		);
		$api = \Mockery::mock( ApiClientInterface::class );
		$api->shouldNotReceive( 'sendOrder' );
		$handler = new QueueHandler( $api, new Logger( static function () {} ) );
		$handler->processQueue();
		$this->assertSame( 'failed', $captured['x']['status'] );
	}
}
