<?php

declare(strict_types=1);

namespace App\Services;

use Config\Gateway;

class PrinterMiddlewareService
{
    protected string $baseUrl;
    protected string $apiKey;
    protected int $timeout = 5;

    public function __construct()
    {
        $gatewayConfig = config(Gateway::class);
        $this->baseUrl = rtrim((string) $gatewayConfig->apiUrl, '/');
        $this->apiKey = trim((string) $gatewayConfig->apiKey);
    }

    /**
     * Get printer state by serial
     */
    public function getPrinterState(string $serial): ?array
    {
        $serial = trim($serial);
        if ($serial === '') {
            log_message('warning', 'PrinterMiddlewareService::getPrinterState - missing serial');
            return null;
        }

        try {
            $url = $this->baseUrl . '/printer/' . urlencode($serial);
            $response = $this->makeRequest($url);

            if ($response === null) {
                return null;
            }

            $decoded = json_decode($response, true);
            if (! is_array($decoded)) {
                log_message('warning', 'PrinterMiddlewareService::getPrinterState - invalid JSON from ' . $url);
                return null;
            }

            return $decoded;
        } catch (\Throwable $e) {
            log_message('error', 'PrinterMiddlewareService::getPrinterState - ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Get all printers state
     */
    public function getAllPrinters(): ?array
    {
        try {
            $url = $this->baseUrl . '/printers';
            $response = $this->makeRequest($url);
            
            if ($response === null) {
                return null;
            }

            return json_decode($response, true) ?? [];
        } catch (\Throwable $e) {
            log_message('error', 'PrinterMiddlewareService::getAllPrinters - ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Pause printer
     */
    public function pause(string $serial): bool
    {
        return $this->sendCommand($serial, 'pause');
    }

    /**
     * Resume printer
     */
    public function resume(string $serial): bool
    {
        return $this->sendCommand($serial, 'resume');
    }

    /**
     * Stop printer
     */
    public function stop(string $serial): bool
    {
        return $this->sendCommand($serial, 'stop');
    }

    /**
     * Fleet-wide control: POST /printers/fleet/{action} (pause, resume, stop).
     *
     * @return array{status_code: int, body: array<string, mixed>|null, raw: string}
     */
    public function sendFleetAction(string $action): array
    {
        $action = strtolower(trim($action));
        if (! in_array($action, ['pause', 'resume', 'stop', 'home'], true)) {
            return [
                'status_code' => 400,
                'body' => [
                    'success' => false,
                    'message' => 'Invalid fleet action',
                ],
                'raw' => '',
            ];
        }

        $url = $this->baseUrl . '/printers/fleet/' . rawurlencode($action);

        return $this->postJsonToGateway($url, null);
    }

    /**
     * Fleet chamber lights: POST /printers/fleet/light with body {"mode": "..."}.
     *
     * @return array{status_code: int, body: array<string, mixed>|null, raw: string}
     */
    public function setFleetLight(string $mode): array
    {
        $mode = strtolower(trim($mode));
        if (! in_array($mode, ['on', 'off'], true)) {
            return [
                'status_code' => 400,
                'body' => [
                    'success' => false,
                    'message' => 'Light mode must be on or off',
                ],
                'raw' => '',
            ];
        }

        $url = $this->baseUrl . '/printers/fleet/light';

        return $this->postJsonToGateway($url, ['mode' => $mode]);
    }

    /**
     * POST JSON to gateway with shared auth headers and response parsing.
     *
     * @param array<string, mixed>|null $jsonBody When null, no request body is sent.
     *
     * @return array{status_code: int, body: array<string, mixed>|null, raw: string}
     */
    protected function postJsonToGateway(string $url, ?array $jsonBody): array
    {
        $headers = [
            'Content-Type: application/json',
        ];

        if ($this->apiKey !== '') {
            $headers[] = 'x-api-key: ' . $this->apiKey;
        }

        $http = [
            'method' => 'POST',
            'timeout' => $this->timeout,
            'ignore_errors' => true,
            'header' => implode("\r\n", $headers),
        ];

        if ($jsonBody !== null) {
            try {
                $http['content'] = json_encode($jsonBody, JSON_THROW_ON_ERROR);
            } catch (\JsonException $e) {
                log_message('error', 'PrinterMiddlewareService::postJsonToGateway - JSON encode failed: ' . $e->getMessage());

                return [
                    'status_code' => 500,
                    'body' => null,
                    'raw' => '',
                ];
            }
        }

        log_message('debug', 'Calling middleware POST: ' . $url);

        $context = stream_context_create([
            'http' => $http,
        ]);

        $response = @file_get_contents($url, false, $context);

        $statusCode = 0;
        if (isset($http_response_header[0]) && preg_match('#HTTP/\S+\s+(\d{3})\b#', $http_response_header[0], $m)) {
            $statusCode = (int) $m[1];
        }

        if ($response === false) {
            log_message('warning', 'PrinterMiddlewareService::postJsonToGateway - no response from ' . $url);

            return [
                'status_code' => $statusCode > 0 ? $statusCode : 0,
                'body' => null,
                'raw' => '',
            ];
        }

        $raw = (string) $response;
        $decoded = json_decode($raw, true);
        if (! is_array($decoded)) {
            log_message('warning', 'PrinterMiddlewareService::postJsonToGateway - invalid JSON from ' . $url);

            return [
                'status_code' => $statusCode > 0 ? $statusCode : 502,
                'body' => null,
                'raw' => $raw,
            ];
        }

        return [
            'status_code' => $statusCode > 0 ? $statusCode : 200,
            'body' => $decoded,
            'raw' => $raw,
        ];
    }

    /**
     * Send control command to printer
     */
    protected function sendCommand(string $serial, string $command): bool
    {
        try {
            $url = $this->baseUrl . '/printer/' . urlencode($serial) . '/' . $command;
            $response = $this->makeRequest($url, 'POST');
            
            return $response !== null;
        } catch (\Throwable $e) {
            log_message('error', 'PrinterMiddlewareService::sendCommand - ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Make HTTP request to middleware
     */
    protected function makeRequest(string $url, string $method = 'GET'): ?string
    {
        $headers = [
            'Content-Type: application/json',
        ];

        if ($this->apiKey !== '') {
            $headers[] = 'x-api-key: ' . $this->apiKey;
        }

        log_message('debug', 'Calling middleware: ' . $url);

        $context = stream_context_create([
            'http' => [
                'method' => $method,
                'timeout' => $this->timeout,
                'ignore_errors' => true,
                'header' => implode("\r\n", $headers),
            ],
        ]);

        try {
            $response = @file_get_contents($url, false, $context);
            
            if ($response === false) {
                log_message('warning', 'PrinterMiddlewareService: No response from ' . $url);
                return null;
            }

            return $response;
        } catch (\Throwable $e) {
            log_message('error', 'PrinterMiddlewareService: Request failed - ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Gateway aggregate print status (GET /api/v1/printers/{serial}/print-status).
     *
     * @return array<string, mixed>|null Decoded JSON or null on failure
     */
    public function getPrintStatus(string $serial): ?array
    {
        $serial = trim($serial);
        if ($serial === '') {
            log_message('warning', 'PrinterMiddlewareService::getPrintStatus - missing serial');

            return null;
        }

        $url = $this->baseUrl . '/printers/' . rawurlencode($serial) . '/print-status';
        $headers = ['Accept: application/json'];
        if ($this->apiKey !== '') {
            $headers[] = 'x-api-key: ' . $this->apiKey;
        }

        $curlHeaders = [];
        foreach ($headers as $h) {
            $curlHeaders[] = $h;
        }

        $curlHandle = curl_init($url);
        if ($curlHandle === false) {
            log_message('error', 'PrinterMiddlewareService::getPrintStatus - curl_init failed');

            return null;
        }

        $rawBody = null;
        try {
            $verifySsl = ! $this->isSslVerifyDisabled();
            curl_setopt_array($curlHandle, [
                CURLOPT_HTTPGET => true,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => $curlHeaders,
                CURLOPT_TIMEOUT => $this->timeout,
                CURLOPT_SSL_VERIFYPEER => $verifySsl,
                CURLOPT_SSL_VERIFYHOST => $verifySsl ? 2 : 0,
            ]);

            $execResult = curl_exec($curlHandle);
            if ($execResult === false) {
                log_message('warning', 'PrinterMiddlewareService::getPrintStatus - ' . curl_error($curlHandle));

                return null;
            }

            $rawBody = $execResult;
            $statusCode = (int) curl_getinfo($curlHandle, CURLINFO_RESPONSE_CODE);
            if ($statusCode < 200 || $statusCode >= 300) {
                log_message('warning', 'PrinterMiddlewareService::getPrintStatus - HTTP ' . $statusCode . ' for ' . $url);

                return null;
            }
        } finally {
            if ($curlHandle instanceof \CurlHandle || is_resource($curlHandle)) {
                curl_close($curlHandle);
            }
        }

        if (! is_string($rawBody)) {
            return null;
        }

        $decoded = json_decode($rawBody, true);
        if (! is_array($decoded)) {
            log_message('warning', 'PrinterMiddlewareService::getPrintStatus - invalid JSON from ' . $url);

            return null;
        }

        return $decoded;
    }

    /**
     * Remaining minutes from gateway print-status payload (uses remaining_time as minutes when success).
     */
    public static function remainingMinutesFromPrintStatus(?array $payload): ?int
    {
        if (! is_array($payload) || empty($payload['success'])) {
            return null;
        }

        if (! array_key_exists('remaining_time', $payload)) {
            return null;
        }

        $raw = $payload['remaining_time'];
        if (! is_numeric($raw)) {
            return null;
        }

        return max(0, (int) round((float) $raw));
    }

    /**
     * Bambu / gateway may use `state` or `status` on the print-status payload.
     *
     * @param array<string, mixed> $payload
     */
    private static function normalizedPrintStatusState(array $payload): string
    {
        foreach (['state', 'status'] as $key) {
            if (! array_key_exists($key, $payload)) {
                continue;
            }

            $v = strtoupper(trim((string) $payload[$key]));
            if ($v !== '') {
                return $v;
            }
        }

        return '';
    }

    /**
     * Progress 0-100 for active / completing phases; 0 for idle or error states.
     */
    public static function printProgressPercentFromPrintStatus(?array $payload): int
    {
        if (! is_array($payload) || empty($payload['success'])) {
            return 0;
        }

        $st = self::normalizedPrintStatusState($payload);

        if (in_array($st, ['IDLE', 'OFFLINE', 'FAILED'], true)) {
            return 0;
        }

        $progressStates = ['PREPARE', 'RUNNING', 'FINISH', 'FINISHED'];

        if (! in_array($st, $progressStates, true)) {
            return 0;
        }

        $p = isset($payload['progress']) ? (float) $payload['progress'] : 0.0;

        return max(0, min(100, (int) round($p)));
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

    /**
     * Parse live remaining time from middleware printer payload (Bambu-style print.mc_remaining_time, seconds).
     */
    public static function remainingMinutesFromState(?array $state): ?int
    {
        if (! is_array($state)) {
            return null;
        }

        $print = $state['print'] ?? null;
        if (! is_array($print)) {
            return null;
        }

        foreach (['mc_remaining_time', 'remaining_time'] as $key) {
            if (! array_key_exists($key, $print)) {
                continue;
            }

            $raw = $print[$key];
            if ($raw === null || $raw === '') {
                continue;
            }

            if (is_int($raw) || is_float($raw)) {
                $sec = (int) round((float) $raw);

                return $sec > 0 ? max(0, (int) ceil($sec / 60)) : null;
            }

            if (is_string($raw)) {
                $trim = trim($raw);
                if ($trim !== '' && is_numeric($trim)) {
                    $sec = (int) round((float) $trim);

                    return $sec > 0 ? max(0, (int) ceil($sec / 60)) : null;
                }
            }
        }

        return null;
    }

    public function isMiddlewareAvailable(): bool
    {
        try {
            $url = $this->baseUrl . '/health';
            $headers = [
                'Content-Type: application/json',
            ];

            if ($this->apiKey !== '') {
                $headers[] = 'x-api-key: ' . $this->apiKey;
            }

            $context = stream_context_create([
                'http' => [
                    'method' => 'GET',
                    'timeout' => 2,
                    'header' => implode("\r\n", $headers),
                ],
            ]);

            $response = @file_get_contents($url, false, $context);
            return $response !== false;
        } catch (\Throwable $e) {
            return false;
        }
    }
}
