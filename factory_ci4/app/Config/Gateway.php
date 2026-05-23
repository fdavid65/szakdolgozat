<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Config\BaseConfig;

class Gateway extends BaseConfig
{
    public string $apiUrl;
    public string $apiKey;
    public bool $sslVerify = true;
    public ?string $caBundle = null;

    public function __construct()
    {
        parent::__construct();

        $legacyBaseUrl = trim((string) env('middleware.baseUrl', ''));
        $defaultApiUrl = $legacyBaseUrl !== '' ? $legacyBaseUrl : 'http://localhost:3000/api/v1';

        $this->apiUrl = rtrim((string) env('GATEWAY_API_URL', $defaultApiUrl), '/');
        $this->apiKey = trim((string) env('GATEWAY_API_KEY', (string) env('middleware.apiKey', '')));
        $this->sslVerify = $this->toBool(env('GATEWAY_SSL_VERIFY', true), true);

        $configuredCaBundle = trim((string) env('GATEWAY_CA_BUNDLE', ''));
        $this->caBundle = $configuredCaBundle !== '' ? $configuredCaBundle : null;
    }

    private function toBool(mixed $value, bool $default): bool
    {
        if (is_bool($value)) {
            return $value;
        }

        if (is_int($value)) {
            return $value !== 0;
        }

        if (! is_string($value)) {
            return $default;
        }

        $normalized = strtolower(trim($value));
        if ($normalized === '') {
            return $default;
        }

        return match ($normalized) {
            '1', 'true', 'yes', 'on' => true,
            '0', 'false', 'no', 'off' => false,
            default => $default,
        };
    }
}
