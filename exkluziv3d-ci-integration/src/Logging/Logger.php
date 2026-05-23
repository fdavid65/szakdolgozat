<?php

namespace Exkluziv3D\CIIntegration\Logging;

class Logger {
	/** @var callable */
	private $writer;
	private bool $enabled;

	public function __construct( ?callable $writer = null, bool $enabled = true ) {
		$this->writer  = $writer ?: static function ( string $level, string $message ): void {
			if ( function_exists( 'wc_get_logger' ) ) {
				wc_get_logger()->log( $level, $message, [ 'source' => 'exkluziv-ci-integration' ] );
			}
		};
		$this->enabled = $enabled;
	}

	public function info( string $message, array $context = [] ): void {
		$this->write( 'info', $message, $context );
	}

	public function warning( string $message, array $context = [] ): void {
		$this->write( 'warning', $message, $context );
	}

	public function error( string $message, array $context = [] ): void {
		$this->write( 'error', $message, $context );
	}

	public function log( string $message, array $context = [] ): void {
		$this->info( $message, $context );
	}

	private function write( string $level, string $message, array $context = [] ): void {
		if ( ! $this->enabled ) {
			return;
		}

		$maskedMessage = $this->maskSensitiveData( $message );
		$maskedContext = $this->maskContext( $context );
		if ( ! empty( $maskedContext ) ) {
			$maskedMessage .= ' ' . wp_json_encode( $maskedContext );
		}

		call_user_func( $this->writer, $level, $maskedMessage );
	}

	public function maskSensitiveData( string $message ): string {
		$message = preg_replace( '/Bearer\s+[A-Za-z0-9\-\._~\+\/]+=*/i', 'Bearer ***', $message );
		$message = preg_replace( '/(api[_-]?token|webhook[_-]?secret|authorization)\s*[:=]\s*["\']?[^"\',\s]+/i', '$1=***', $message );
		return (string) $message;
	}

	public function maskContext( array $context ): array {
		$masked = [];
		foreach ( $context as $key => $value ) {
			$keyString = (string) $key;
			if ( is_array( $value ) ) {
				$masked[ $key ] = $this->maskContext( $value );
				continue;
			}

			if ( preg_match( '/api[_-]?token|webhook[_-]?secret|authorization/i', $keyString ) ) {
				$masked[ $key ] = '***';
				continue;
			}

			$valueString = is_scalar( $value ) ? (string) $value : wp_json_encode( $value );
			$masked[ $key ] = $this->maskSensitiveData( (string) $valueString );
		}

		return $masked;
	}
}
