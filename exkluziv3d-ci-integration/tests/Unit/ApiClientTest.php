<?php

namespace Exkluziv3D\CIIntegration\Tests\Unit;

use Brain\Monkey\Functions;
use Exkluziv3D\CIIntegration\Api\ApiClient;
use Exkluziv3D\CIIntegration\Logging\Logger;
use Exkluziv3D\CIIntegration\Tests\BaseTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class ApiClientTest extends BaseTestCase {
	public static function successStatusProvider(): array {
		return [ [ 200 ], [ 201 ] ];
	}

	#[DataProvider( 'successStatusProvider' )]
	public function testReturnsSuccessResponseFor2xx( int $status ): void {
		Functions\when( 'wp_json_encode' )->alias(
			static function ( $value ) {
				return json_encode( $value );
			}
		);
		Functions\when( 'wp_remote_post' )->justReturn( [ 'code' => $status, 'body' => '{"ok":true}' ] );
		Functions\when( 'is_wp_error' )->justReturn( false );
		Functions\when( 'wp_remote_retrieve_response_code' )->justReturn( $status );
		Functions\when( 'wp_remote_retrieve_body' )->justReturn( '{"ok":true}' );
		Functions\when( 'wc_get_logger' )->justReturn(
			new class() {
				public function log( $level, $message, $context ) {}
			}
		);

		$client   = new ApiClient( 'https://api.test', 'token', 'secret', new Logger() );
		$response = $client->sendOrder( [ 'order_id' => 10 ] );
		$this->assertTrue( $response->isSuccess() );
		$this->assertSame( $status, $response->getStatusCode() );
		$this->assertIsArray( $response->getBody() );
	}

	public static function failureStatusProvider(): array {
		return [ [ 400 ], [ 401 ], [ 500 ] ];
	}

	#[DataProvider( 'failureStatusProvider' )]
	public function testReturnsFailureResponseForHttpError( int $status ): void {
		Functions\when( 'wp_json_encode' )->alias(
			static function ( $value ) {
				return json_encode( $value );
			}
		);
		Functions\when( 'wp_remote_post' )->justReturn( [ 'code' => $status, 'body' => 'error' ] );
		Functions\when( 'is_wp_error' )->justReturn( false );
		Functions\when( 'wp_remote_retrieve_response_code' )->justReturn( $status );
		Functions\when( 'wp_remote_retrieve_body' )->justReturn( 'error' );

		$client   = new ApiClient( 'https://api.test', 'token', 'secret', new Logger( static function () {} ) );
		$response = $client->sendOrder( [ 'order_id' => 10 ] );
		$this->assertFalse( $response->isSuccess() );
		$this->assertSame( $status, $response->getStatusCode() );
		$this->assertSame( 'HTTP error response', $response->getErrorMessage() );
	}

	public function testReturnsFailureForWpErrorResponse(): void {
		$wpError = new class() {
			public function get_error_message(): string {
				return 'request failed';
			}
		};

		Functions\when( 'wp_json_encode' )->justReturn( '{}' );
		Functions\when( 'wp_remote_post' )->justReturn( $wpError );
		Functions\when( 'is_wp_error' )->alias(
			static function ( $value ) use ( $wpError ) {
				return $value === $wpError;
			}
		);

		$client   = new ApiClient( 'https://api.test', 'token', 'secret', new Logger( static function () {} ) );
		$response = $client->sendOrder( [ 'order_id' => 10 ] );
		$this->assertFalse( $response->isSuccess() );
		$this->assertSame( 'request failed', $response->getErrorMessage() );
	}

	public function testHandlesEmptyBodyAsSuccessRawBody(): void {
		Functions\when( 'wp_json_encode' )->justReturn( '{}' );
		Functions\when( 'wp_remote_post' )->justReturn( [ 'code' => 200, 'body' => '' ] );
		Functions\when( 'is_wp_error' )->justReturn( false );
		Functions\when( 'wp_remote_retrieve_response_code' )->justReturn( 200 );
		Functions\when( 'wp_remote_retrieve_body' )->justReturn( '' );
		$client   = new ApiClient( 'https://api.test', 'token', 'secret', new Logger( static function () {} ) );
		$response = $client->sendOrder( [ 'order_id' => 10 ] );
		$this->assertTrue( $response->isSuccess() );
		$this->assertSame( '', $response->getBody() );
	}

	public function testHandlesInvalidJsonBodyAsRawString(): void {
		Functions\when( 'wp_json_encode' )->justReturn( '{}' );
		Functions\when( 'wp_remote_post' )->justReturn( [ 'code' => 200, 'body' => '{invalid' ] );
		Functions\when( 'is_wp_error' )->justReturn( false );
		Functions\when( 'wp_remote_retrieve_response_code' )->justReturn( 200 );
		Functions\when( 'wp_remote_retrieve_body' )->justReturn( '{invalid' );
		$client   = new ApiClient( 'https://api.test', 'token', 'secret', new Logger( static function () {} ) );
		$response = $client->sendOrder( [ 'order_id' => 10 ] );
		$this->assertTrue( $response->isSuccess() );
		$this->assertSame( '{invalid', $response->getBody() );
	}

	public function testUsesExpectedEndpointHeadersBodyAndTimeout(): void {
		$capturedUrl  = '';
		$capturedArgs = [];
		Functions\when( 'wp_json_encode' )->alias(
			static function ( $value ) {
				return json_encode( $value );
			}
		);
		Functions\when( 'wp_remote_post' )->alias(
			static function ( $url, $args ) use ( &$capturedUrl, &$capturedArgs ) {
				$capturedUrl  = $url;
				$capturedArgs = $args;
				return [ 'code' => 200, 'body' => '{"ok":true}' ];
			}
		);
		Functions\when( 'is_wp_error' )->justReturn( false );
		Functions\when( 'wp_remote_retrieve_response_code' )->justReturn( 200 );
		Functions\when( 'wp_remote_retrieve_body' )->justReturn( '{"ok":true}' );

		$payload  = [ 'order_id' => 42, 'name' => 'Sample' ];
		$client   = new ApiClient( 'https://api.example.test/', 'secret-token', 'webhook-secret', new Logger( static function () {} ), 30 );
		$response = $client->sendOrder( $payload );

		$this->assertTrue( $response->isSuccess() );
		$this->assertSame( 'https://api.example.test/orders', $capturedUrl );
		$this->assertSame( 'Bearer secret-token', $capturedArgs['headers']['Authorization'] );
		$this->assertSame( 'application/json', $capturedArgs['headers']['Content-Type'] );
		$this->assertSame( 30, $capturedArgs['timeout'] );
		$this->assertSame( json_encode( $payload ), $capturedArgs['body'] );
		$this->assertArrayHasKey( 'X-Signature', $capturedArgs['headers'] );
	}

	public function testFailsWhenConfigMissing(): void {
		$client   = new ApiClient( '', '', 'secret', new Logger( static function () {} ) );
		$response = $client->sendOrder( [ 'order_id' => 1 ] );
		$this->assertFalse( $response->isSuccess() );
		$this->assertSame( 'Missing API configuration', $response->getErrorMessage() );
	}
}
