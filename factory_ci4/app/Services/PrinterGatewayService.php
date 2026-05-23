<?php

declare(strict_types=1);

namespace App\Services;

use Config\Gateway;

class PrinterGatewayService
{
    private string $gatewayBaseUrl;
    private string $apiKey;

    public function __construct()
    {
        $gateway = config(Gateway::class);
        $this->gatewayBaseUrl = rtrim((string) ($gateway->apiUrl ?? ''), '/');
        $this->apiKey = trim((string) ($gateway->apiKey ?? ''));
    }

    /**
     * @param array<string, mixed> $options
     * @return array{success:bool,statusCode:int,message:string,gateway:mixed}
     */
    public function uploadAndPrint(string $serial, string $absoluteFilePath, array $options): array
    {
        if ($this->gatewayBaseUrl === '') {
            throw new \RuntimeException('Gateway API is not configured.');
        }

        if (! is_file($absoluteFilePath)) {
            throw new \RuntimeException('Mapped print file not found on server.');
        }

        $realPath = realpath($absoluteFilePath);
        if ($realPath === false) {
            throw new \RuntimeException('Failed to resolve mapped print file path.');
        }

        $headers = ['Accept' => 'application/json'];
        if ($this->apiKey !== '') {
            $headers['x-api-key'] = $this->apiKey;
        }
        unset($headers['Content-Type'], $headers['content-type']);

        $postFields = [
            'file' => new \CURLFile($realPath, 'application/octet-stream', basename($absoluteFilePath)),
            'useAms' => $this->boolToString($options['useAms'] ?? false),
            'amsSlots' => (string) ($options['amsSlots'] ?? '[0]'),
            'bedLevelling' => $this->boolToString($options['bedLevelling'] ?? true),
            'flowCali' => $this->boolToString($options['flowCali'] ?? true),
            'vibrationCali' => $this->boolToString($options['vibrationCali'] ?? true),
            'layerInspect' => $this->boolToString($options['layerInspect'] ?? false),
            'timelapse' => $this->boolToString($options['timelapse'] ?? false),
            'safety_confirmed' => $this->boolToString($options['safety_confirmed'] ?? true),
        ];

        $fullUrl = $this->gatewayBaseUrl . '/printers/' . rawurlencode($serial) . '/upload-and-print';
        log_message('debug', 'Calling Gateway URL: ' . $fullUrl);
        log_message('debug', 'Sending file: ' . $realPath);
        log_message('debug', 'Multipart field keys: ' . json_encode(array_keys($postFields)));

        $curlHeaders = [];
        foreach ($headers as $headerName => $headerValue) {
            $curlHeaders[] = $headerName . ': ' . $headerValue;
        }

        $curlHandle = curl_init($fullUrl);
        if ($curlHandle === false) {
            throw new \RuntimeException('Failed to initialize cURL for gateway dispatch.');
        }

        try {
            $verifySsl = ! $this->isSslVerifyDisabled();
            curl_setopt_array($curlHandle, [
                CURLOPT_POST => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POSTFIELDS => $postFields,
                CURLOPT_HTTPHEADER => $curlHeaders,
                CURLOPT_TIMEOUT => 300,
                CURLOPT_SSL_VERIFYPEER => $verifySsl,
                CURLOPT_SSL_VERIFYHOST => $verifySsl ? 2 : 0,
            ]);

            $rawBody = curl_exec($curlHandle);
            if ($rawBody === false) {
                throw new \RuntimeException('cURL error: ' . curl_error($curlHandle));
            }

            $statusCode = (int) curl_getinfo($curlHandle, CURLINFO_RESPONSE_CODE);
        } finally {
            if ($curlHandle instanceof \CurlHandle || is_resource($curlHandle)) {
                curl_close($curlHandle);
            }
        }

        $payload = json_decode($rawBody, true);
        if (! is_array($payload)) {
            $payload = ['raw' => $rawBody];
        }

        if ($statusCode !== 200) {
            log_message('error', 'Gateway Error Body: ' . $rawBody);
        }

        return [
            'success' => $statusCode === 200,
            'statusCode' => $statusCode,
            'message' => $statusCode === 200
                ? 'Print job dispatched successfully.'
                : (string) ($payload['message'] ?? $payload['error'] ?? 'Gateway rejected print dispatch.'),
            'gateway' => $payload,
        ];
    }

    private function boolToString(mixed $value): string
    {
        $bool = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        if ($bool === null) {
            $bool = ! empty($value);
        }

        return $bool ? 'true' : 'false';
    }

    private function isSslVerifyDisabled(): bool
    {
        $wooVerify = env('WOOCOMMERCE_SSL_VERIFY', env('woocommerce.ssl_verify', null));
        if ($wooVerify === null) {
            return false;
        }

        $parsed = filter_var($wooVerify, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE);
        if ($parsed === null) {
            return false;
        }

        return ! $parsed;
    }
}
