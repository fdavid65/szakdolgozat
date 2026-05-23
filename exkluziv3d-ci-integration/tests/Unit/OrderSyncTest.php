<?php

namespace Exkluziv3D\CIIntegration\Tests\Unit;

use Brain\Monkey\Functions;
use Exkluziv3D\CIIntegration\Api\ApiClientInterface;
use Exkluziv3D\CIIntegration\Api\ApiResponse;
use Exkluziv3D\CIIntegration\Logging\Logger;
use Exkluziv3D\CIIntegration\Orders\OrderDataFactory;
use Exkluziv3D\CIIntegration\Orders\OrderSync;
use Exkluziv3D\CIIntegration\Queue\QueueHandler;
use Exkluziv3D\CIIntegration\Tests\BaseTestCase;

class OrderSyncTest extends BaseTestCase {
	private function makeLoggerCounter( int &$infoCount, int &$errorCount ): Logger {
		return new Logger(
			static function ( $level ) use ( &$infoCount, &$errorCount ) {
				if ( $level === 'info' ) {
					$infoCount++;
				}
				if ( $level === 'error' ) {
					$errorCount++;
				}
			}
		);
	}

	public function testEmptyOrderIdDoesNothing(): void {
		$sync = new OrderSync(
			\Mockery::mock( ApiClientInterface::class ),
			\Mockery::mock( QueueHandler::class ),
			new OrderDataFactory(),
			new Logger( static function () {} )
		);
		$this->assertFalse( $sync->sync( 0 ) );
	}

	public function testDisabledSyncDoesNothing(): void {
		$sync = new OrderSync(
			\Mockery::mock( ApiClientInterface::class ),
			\Mockery::mock( QueueHandler::class ),
			\Mockery::mock( OrderDataFactory::class ),
			new Logger( static function () {} ),
			false
		);
		$this->assertFalse( $sync->sync( 10 ) );
	}

	public function testMissingOrderSkipsApiCall(): void {
		Functions\when( 'wc_get_order' )->justReturn( null );
		$api = \Mockery::mock( ApiClientInterface::class );
		$api->shouldNotReceive( 'sendOrder' );
		$sync = new OrderSync(
			$api,
			\Mockery::mock( QueueHandler::class ),
			\Mockery::mock( OrderDataFactory::class ),
			new Logger( static function () {} )
		);
		$this->assertFalse( $sync->sync( 1 ) );
	}

	public function testAlreadySyncedOrderSkipsApiCall(): void {
		$order = \Mockery::mock();
		$order->shouldReceive( 'get_meta' )->with( '_exkluziv_synced' )->andReturn( 'yes' );
		Functions\when( 'wc_get_order' )->justReturn( $order );
		$api = \Mockery::mock( ApiClientInterface::class );
		$api->shouldNotReceive( 'sendOrder' );
		$sync = new OrderSync(
			$api,
			\Mockery::mock( QueueHandler::class ),
			\Mockery::mock( OrderDataFactory::class ),
			new Logger( static function () {} )
		);
		$this->assertTrue( $sync->sync( 5 ) );
	}

	public function testSuccessfulSyncSavesMetadataAndOrderNote(): void {
		$order = \Mockery::mock();
		$order->shouldReceive( 'get_meta' )->andReturn( '' );
		$order->shouldReceive( 'update_meta_data' )->times( 3 );
		$order->shouldReceive( 'add_order_note' )->once()->with( 'Sent to Manufacturing System.' );
		$order->shouldReceive( 'save' )->once();
		Functions\when( 'wc_get_order' )->justReturn( $order );
		Functions\when( 'current_time' )->justReturn( '2026-01-01 12:00:00' );
		Functions\when( 'sanitize_text_field' )->alias( static fn( $v ) => $v );

		$factory = \Mockery::mock( OrderDataFactory::class );
		$factory->shouldReceive( 'createFromOrder' )->andReturn( [ 'order_id' => 99 ] );
		$api = \Mockery::mock( ApiClientInterface::class );
		$api->shouldReceive( 'sendOrder' )->andReturn(
			new ApiResponse( true, 200, [ 'external_id' => 'x-1', 'status' => 'created' ] )
		);
		$queue = \Mockery::mock( QueueHandler::class );

		$info = 0;
		$error = 0;
		$sync = new OrderSync( $api, $queue, $factory, $this->makeLoggerCounter( $info, $error ) );
		$this->assertTrue( $sync->sync( 99 ) );
		$this->assertSame( 1, $info );
		$this->assertSame( 0, $error );
	}

	public function testFailedApiResponseLogsErrorAndQueuesPayload(): void {
		$order = \Mockery::mock();
		$order->shouldReceive( 'get_meta' )->andReturn( '' );
		$order->shouldReceive( 'add_order_note' )->once();
		Functions\when( 'wc_get_order' )->justReturn( $order );
		$factory = \Mockery::mock( OrderDataFactory::class );
		$factory->shouldReceive( 'createFromOrder' )->andReturn( [ 'order_id' => 12 ] );
		$api = \Mockery::mock( ApiClientInterface::class );
		$api->shouldReceive( 'sendOrder' )->once()->andReturn( ApiResponse::failure( 500, 'boom' ) );
		$queue = \Mockery::mock( QueueHandler::class );
		$queue->shouldReceive( 'enqueue' )->once()->with( [ 'order_id' => 12 ] );
		$info = 0;
		$error = 0;
		$sync = new OrderSync( $api, $queue, $factory, $this->makeLoggerCounter( $info, $error ) );
		$this->assertFalse( $sync->sync( 12 ) );
		$this->assertSame( 0, $info );
		$this->assertSame( 1, $error );
	}

	public function testExceptionDuringApiCallIsCaughtAndLogged(): void {
		$order = \Mockery::mock();
		$order->shouldReceive( 'get_meta' )->andReturn( '' );
		$order->shouldReceive( 'add_order_note' )->once();
		Functions\when( 'wc_get_order' )->justReturn( $order );
		$factory = \Mockery::mock( OrderDataFactory::class );
		$factory->shouldReceive( 'createFromOrder' )->andReturn( [ 'order_id' => 14 ] );
		$api = \Mockery::mock( ApiClientInterface::class );
		$api->shouldReceive( 'sendOrder' )->andThrow( new \RuntimeException( 'down' ) );
		$queue = \Mockery::mock( QueueHandler::class );
		$queue->shouldReceive( 'enqueue' )->once()->with( [ 'order_id' => 14 ] );
		$info = 0;
		$error = 0;
		$sync = new OrderSync( $api, $queue, $factory, $this->makeLoggerCounter( $info, $error ) );
		$this->assertFalse( $sync->sync( 14 ) );
		$this->assertSame( 1, $error );
	}
}
