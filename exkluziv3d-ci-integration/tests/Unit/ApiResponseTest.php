<?php

namespace Exkluziv3D\CIIntegration\Tests\Unit;

use Exkluziv3D\CIIntegration\Api\ApiResponse;
use Exkluziv3D\CIIntegration\Tests\BaseTestCase;

class ApiResponseTest extends BaseTestCase {
	public function testSuccessFactoryCreatesSuccessResponse(): void {
		$response = ApiResponse::success( 201, [ 'id' => 'abc' ] );
		$this->assertTrue( $response->isSuccess() );
		$this->assertSame( 201, $response->getStatusCode() );
	}

	public function testFailureFactoryCreatesFailureResponse(): void {
		$response = ApiResponse::failure( 500, 'Boom', 'raw' );
		$this->assertFalse( $response->isSuccess() );
		$this->assertSame( 'Boom', $response->getErrorMessage() );
	}

	public function testStatusCodeGetter(): void {
		$response = new ApiResponse( true, 204 );
		$this->assertSame( 204, $response->getStatusCode() );
	}

	public function testBodyGetter(): void {
		$body     = [ 'ok' => true ];
		$response = new ApiResponse( true, 200, $body );
		$this->assertSame( $body, $response->getBody() );
	}

	public function testErrorMessageGetter(): void {
		$response = new ApiResponse( false, 400, null, 'Invalid request' );
		$this->assertSame( 'Invalid request', $response->getErrorMessage() );
	}

	public function testIsSuccessFalseForFailure(): void {
		$response = ApiResponse::failure( 401, 'Unauthorized' );
		$this->assertFalse( $response->isSuccess() );
	}
}
