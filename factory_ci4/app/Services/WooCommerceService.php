<?php

declare(strict_types=1);

namespace App\Services;

use CodeIgniter\HTTP\CURLRequest;
use Throwable;

class WooCommerceService
{
    private string $apiBaseUrl;
    private string $consumerKey;
    private string $consumerSecret;
    private bool $sslVerify;
    private CURLRequest $client;

    public function __construct(?CURLRequest $client = null)
    {
        $this->apiBaseUrl = rtrim((string) env('woocommerce.api_url', ''), '/');
        $this->consumerKey = (string) env('woocommerce.consumer_key', '');
        $this->consumerSecret = (string) env('woocommerce.consumer_secret', '');
        $this->sslVerify = (bool) env('woocommerce.ssl_verify', true);
        $this->client = $client ?? service('curlrequest');
    }

    public function isConfigured(): bool
    {
        return $this->apiBaseUrl !== ''
            && $this->consumerKey !== ''
            && $this->consumerSecret !== '';
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getOrders(): array
    {
        if (! $this->isConfigured()) {
            return [];
        }

        try {
            $response = $this->client->get($this->apiBaseUrl . '/orders', [
                'auth' => [$this->consumerKey, $this->consumerSecret],
                'query' => [
                    'status' => 'any',
                    'per_page' => 100,
                ],
                'verify' => $this->sslVerify,
                'http_errors' => false,
                'timeout' => 20,
            ]);
        } catch (Throwable $e) {
            log_message('error', 'WooCommerceService getOrders request failed: {message}', [
                'message' => $e->getMessage(),
            ]);

            return [];
        }

        if ($response->getStatusCode() >= 400) {
            log_message('warning', 'WooCommerceService getOrders returned HTTP {status}', [
                'status' => $response->getStatusCode(),
            ]);

            return [];
        }

        $data = json_decode((string) $response->getBody(), true);

        return is_array($data) ? array_values(array_filter($data, 'is_array')) : [];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getProducts(int $page = 1, int $perPage = 100): array
    {
        if (! $this->isConfigured()) {
            return [];
        }

        $safePage = $page > 0 ? $page : 1;
        $safePerPage = $perPage > 0 ? $perPage : 100;

        try {
            $response = $this->client->get($this->apiBaseUrl . '/products', [
                'auth' => [$this->consumerKey, $this->consumerSecret],
                'query' => [
                    'status' => 'any',
                    'page' => $safePage,
                    'per_page' => $safePerPage,
                ],
                'verify' => $this->sslVerify,
                'http_errors' => false,
                'timeout' => 20,
            ]);
        } catch (Throwable $e) {
            log_message('error', 'WooCommerceService getProducts request failed: {message}', [
                'message' => $e->getMessage(),
            ]);

            return [];
        }

        if ($response->getStatusCode() >= 400) {
            log_message('warning', 'WooCommerceService getProducts returned HTTP {status}', [
                'status' => $response->getStatusCode(),
            ]);

            return [];
        }

        $data = json_decode((string) $response->getBody(), true);
        if (! is_array($data)) {
            return [];
        }

        $products = [];
        foreach ($data as $item) {
            if (! is_array($item)) {
                continue;
            }

            $firstImage = '';
            if (isset($item['images']) && is_array($item['images']) && $item['images'] !== []) {
                $image = $item['images'][0] ?? null;
                if (is_array($image)) {
                    $firstImage = trim((string) ($image['src'] ?? ''));
                }
            }

            $products[] = [
                'id' => (int) ($item['id'] ?? 0),
                'sku' => trim((string) ($item['sku'] ?? '')),
                'name' => trim((string) ($item['name'] ?? '')),
                'price' => (float) ($item['price'] ?? 0),
                'image_url' => $firstImage,
                'description' => trim((string) ($item['description'] ?? '')),
                'status' => trim((string) ($item['status'] ?? 'publish')),
            ];
        }

        return $products;
    }
}
