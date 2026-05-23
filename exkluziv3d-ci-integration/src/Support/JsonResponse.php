<?php

namespace Exkluziv3D\CIIntegration\Support;

class JsonResponse {
	public static function success( string $message = 'OK' ): array {
		return [ 'success' => true, 'message' => $message ];
	}

	public static function error( string $message, int $status = 400 ): array {
		return [ 'success' => false, 'message' => $message, 'status' => $status ];
	}
}
