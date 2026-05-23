<?php

namespace Exkluziv3D\CIIntegration\Api;

interface ApiClientInterface {
	public function sendOrder( array $orderData ): ApiResponse;
}
