<?php

namespace Exkluziv3D\CIIntegration\Tests\Unit;

use Brain\Monkey\Functions;
use Exkluziv3D\CIIntegration\Logging\Logger;
use Exkluziv3D\CIIntegration\Tests\BaseTestCase;

class LoggerTest extends BaseTestCase {
	public function testMasksApiKey(): void {
		$logger = new Logger( static function () {} );
		$output = $logger->maskSensitiveData( 'api_token=abc123' );
		$this->assertStringNotContainsString( 'abc123', $output );
	}

	public function testMasksBearerToken(): void {
		$logger = new Logger( static function () {} );
		$output = $logger->maskSensitiveData( 'Authorization: Bearer abc123' );
		$this->assertStringNotContainsString( 'abc123', $output );
	}

	public function testMasksWebhookSecret(): void {
		$logger = new Logger( static function () {} );
		$output = $logger->maskSensitiveData( 'webhook_secret=secret-value' );
		$this->assertStringNotContainsString( 'secret-value', $output );
	}

	public function testMasksAuthorizationHeader(): void {
		$logger = new Logger( static function () {} );
		$output = $logger->maskSensitiveData( 'authorization=Bearer token123' );
		$this->assertStringNotContainsString( 'token123', $output );
	}

	public function testDoesNotLogWhenDisabled(): void {
		$count  = 0;
		$logger = new Logger(
			static function () use ( &$count ) {
				$count++;
			},
			false
		);
		$logger->info( 'message' );
		$this->assertSame( 0, $count );
	}

	public function testLogsWhenEnabled(): void {
		$count  = 0;
		$logger = new Logger(
			static function () use ( &$count ) {
				$count++;
			},
			true
		);
		$logger->info( 'message' );
		$this->assertSame( 1, $count );
	}

	public function testMasksArrayContextData(): void {
		Functions\when( 'wp_json_encode' )->alias( static fn( $value ) => json_encode( $value ) );
		$captured = '';
		$logger   = new Logger(
			static function ( $level, $message ) use ( &$captured ) {
				$captured = $message;
			},
			true
		);
		$logger->info( 'Context test', [ 'api_token' => 'plain-token' ] );
		$this->assertStringNotContainsString( 'plain-token', $captured );
	}

	public function testMasksNestedArrayContextData(): void {
		Functions\when( 'wp_json_encode' )->alias( static fn( $value ) => json_encode( $value ) );
		$captured = '';
		$logger   = new Logger(
			static function ( $level, $message ) use ( &$captured ) {
				$captured = $message;
			},
			true
		);
		$logger->info( 'Nested context', [ 'headers' => [ 'authorization' => 'Bearer very-secret' ] ] );
		$this->assertStringNotContainsString( 'very-secret', $captured );
	}
}
