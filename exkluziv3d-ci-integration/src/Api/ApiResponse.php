<?php

namespace Exkluziv3D\CIIntegration\Api;

final class ApiResponse {
	private bool $success;
	private ?int $statusCode;
	/** @var array|string|null */
	private $body;
	private ?string $errorMessage;

	/**
	 * @param array|string|null $body
	 */
	public function __construct( bool $success, ?int $statusCode = null, $body = null, ?string $errorMessage = null ) {
		$this->success      = $success;
		$this->statusCode   = $statusCode;
		$this->body         = $body;
		$this->errorMessage = $errorMessage;
	}

	/**
	 * @param array|string|null $body
	 */
	public static function success( ?int $statusCode = 200, $body = null ): self {
		return new self( true, $statusCode, $body, null );
	}

	/**
	 * @param array|string|null $body
	 */
	public static function failure( ?int $statusCode = null, ?string $errorMessage = null, $body = null ): self {
		return new self( false, $statusCode, $body, $errorMessage );
	}

	public function isSuccess(): bool {
		return $this->success;
	}

	public function getStatusCode(): ?int {
		return $this->statusCode;
	}

	/**
	 * @return array|string|null
	 */
	public function getBody() {
		return $this->body;
	}

	public function getErrorMessage(): ?string {
		return $this->errorMessage;
	}
}
