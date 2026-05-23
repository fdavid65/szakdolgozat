<?php

declare(strict_types=1);

namespace App\Controllers;

use Config\Gateway;

class CameraProxy extends BaseController
{
    /**
     * Secure Proxy Pattern:
     * The browser only sees CI4 routes and never receives Gateway credentials.
     * CI4 injects x-api-key server-side, then streams MJPEG bytes transparently.
     */
    public function streamInternal(string $serial)
    {
        $serial = trim($serial);
        if ($serial === '') {
            return $this->response->setStatusCode(400)->setBody('Missing serial.');
        }

        $gateway = config(Gateway::class);
        $encodedSerial = rawurlencode($serial);
        $apiBase = rtrim((string) $gateway->apiUrl, '/');
        $rootBase = $this->resolveRootBaseUrl($apiBase);

        return $this->proxyStream(
            [
                $apiBase . '/camera/' . $encodedSerial,
                $rootBase . '/camera/' . $encodedSerial,
            ],
            (string) $gateway->apiKey,
            (bool) $gateway->sslVerify,
            $gateway->caBundle
        );
    }

    /**
     * Secure Proxy Pattern for external camera records.
     */
    public function streamExternal(string $id)
    {
        $id = trim($id);
        if ($id === '') {
            return $this->response->setStatusCode(400)->setBody('Missing external camera id.');
        }

        $gateway = config(Gateway::class);
        $encodedId = rawurlencode($id);
        $apiBase = rtrim((string) $gateway->apiUrl, '/');
        $rootBase = $this->resolveRootBaseUrl($apiBase);

        return $this->proxyStream(
            [
                $apiBase . '/external-camera/' . $encodedId,
                $rootBase . '/external-camera/' . $encodedId,
            ],
            (string) $gateway->apiKey,
            (bool) $gateway->sslVerify,
            $gateway->caBundle
        );
    }

    /**
     * Reverse proxy stream implementation using cURL write callback.
     * This keeps the MJPEG stream chunked and flushes continuously to the client.
     */
    private function proxyStream(array $endpoints, string $apiKey, bool $sslVerify, ?string $caBundle)
    {
        if ($apiKey === '') {
            return $this->response->setStatusCode(500)->setBody('Gateway API key is not configured.');
        }

        // Release session lock before opening long-lived stream requests.
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        ignore_user_abort(false);
        set_time_limit(0);

        $uniqueEndpoints = array_values(array_unique(array_filter(array_map(
            static fn ($value): string => trim((string) $value),
            $endpoints
        ))));

        foreach ($uniqueEndpoints as $endpoint) {
            $result = $this->streamFromEndpoint($endpoint, trim($apiKey), $sslVerify, $caBundle);
            if ($result === null) {
                return;
            }

            if ($result['status_code'] !== 404 && $result['status_code'] !== 405) {
                return $this->response->setStatusCode($result['status_code'])->setBody($result['message']);
            }
        }

        return $this->response->setStatusCode(502)->setBody('Gateway stream endpoint not found.');
    }

    /**
     * Returns null on successful stream pass-through, or error details on failure.
     *
     * @return array{status_code:int, message:string}|null
     */
    private function streamFromEndpoint(string $endpoint, string $apiKey, bool $sslVerify, ?string $caBundle): ?array
    {
        $curl = curl_init($endpoint);
        if ($curl === false) {
            return [
                'status_code' => 500,
                'message' => 'Failed to initialize stream.',
            ];
        }

        $statusCode = 0;
        $contentType = '';
        $headersSent = false;

        curl_setopt_array($curl, [
            CURLOPT_HTTPHEADER => [
                'x-api-key: ' . $apiKey,
                'Accept: multipart/x-mixed-replace, image/jpeg, */*',
            ],
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_TIMEOUT => 0,
            CURLOPT_BUFFERSIZE => 8192,
            CURLOPT_SSL_VERIFYPEER => $sslVerify,
            CURLOPT_SSL_VERIFYHOST => $sslVerify ? 2 : 0,
            CURLOPT_HEADERFUNCTION => static function ($ch, string $headerLine) use (&$statusCode, &$contentType): int {
                $trimmed = trim($headerLine);
                if ($trimmed === '') {
                    return strlen($headerLine);
                }

                if (preg_match('#^HTTP/\d+(?:\.\d+)?\s+(\d{3})#i', $trimmed, $matches) === 1) {
                    $statusCode = (int) $matches[1];
                } elseif (stripos($trimmed, 'Content-Type:') === 0) {
                    $contentType = trim(substr($trimmed, strlen('Content-Type:')));
                }

                return strlen($headerLine);
            },
            CURLOPT_WRITEFUNCTION => static function ($ch, string $chunk) use (&$headersSent, &$statusCode, &$contentType): int {
                if ($statusCode >= 400) {
                    return strlen($chunk);
                }

                if (connection_aborted()) {
                    return 0;
                }

                if (! $headersSent) {
                    $finalContentType = $contentType !== '' ? $contentType : 'multipart/x-mixed-replace; boundary=frame';
                    header('Content-Type: ' . $finalContentType);
                    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
                    header('Pragma: no-cache');
                    header('X-Accel-Buffering: no');
                    header('Connection: keep-alive');
                    $headersSent = true;
                }

                echo $chunk;
                flush();

                return strlen($chunk);
            },
        ]);

        if ($sslVerify && is_string($caBundle) && trim($caBundle) !== '' && is_file($caBundle)) {
            curl_setopt($curl, CURLOPT_CAINFO, $caBundle);
        }

        curl_exec($curl);
        $curlError = curl_error($curl);
        $curlErrNo = curl_errno($curl);
        $effectiveStatusCode = $statusCode !== 0 ? $statusCode : (int) curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
        curl_close($curl);

        if ($curlErrNo !== 0) {
            if (connection_aborted()) {
                return null;
            }

            log_message('error', 'CameraProxy stream curl error: {error}', [
                'error' => $curlError,
                'endpoint' => $endpoint,
                'ssl_verify' => $sslVerify ? 'true' : 'false',
                'ca_bundle' => $caBundle ?? '',
            ]);

            return [
                'status_code' => 502,
                'message' => 'Gateway connection failed.',
            ];
        }

        if ($effectiveStatusCode >= 400) {
            log_message('warning', 'CameraProxy upstream rejected stream with HTTP {status}', [
                'status' => $effectiveStatusCode,
                'endpoint' => $endpoint,
            ]);

            return [
                'status_code' => $effectiveStatusCode,
                'message' => $effectiveStatusCode === 403
                    ? 'Gateway camera stream authorization failed.'
                    : 'Gateway camera stream error.',
            ];
        }

        return null;
    }

    private function resolveRootBaseUrl(string $url): string
    {
        $trimmed = rtrim($url, '/');
        if (str_ends_with($trimmed, '/api/v1')) {
            return substr($trimmed, 0, -7);
        }

        return $trimmed;
    }
}
