<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\ProductModel;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

class ProductWebhook extends BaseController
{
    private const MAX_CLOCK_SKEW = 300; // 5 minutes

    public function handle(): ResponseInterface
    {
        $request = $this->request;
        $body    = (string) $request->getBody();

        if (! $this->verifySignature($request->getHeaderLine('X-Ex3D-Signature'), $request->getHeaderLine('X-Ex3D-Timestamp'), $body)) {
            log_event('webhook', null, 'WARN', 'webhook_invalid_signature', 'Invalid product webhook signature', [
                'ip'        => (string) $request->getIPAddress(),
                'userAgent' => (string) $request->getUserAgent(),
            ]);

            return $this->response->setStatusCode(401)->setJSON(['error' => 'invalid_signature']);
        }

        $data = json_decode($body, true);
        if (! is_array($data)) {
            return $this->response->setStatusCode(400)->setJSON(['error' => 'invalid_json']);
        }

        $eventType = (string) ($data['event_type'] ?? '');
        $resource  = (string) ($data['resource'] ?? '');

        if ($resource !== 'product' || $eventType === '') {
            return $this->response->setStatusCode(400)->setJSON(['error' => 'unsupported_event']);
        }

        try {
            if (in_array($eventType, ['product.created', 'product.updated'], true)) {
                $this->upsertProduct($data);
            } elseif ($eventType === 'product.deleted') {
                $this->deleteProduct($data);
            } else {
                log_event('webhook', null, 'INFO', 'webhook_product_ignored', 'Ignored product event type', [
                    'event_type' => $eventType,
                ]);
            }
        } catch (Throwable $e) {
            log_event('webhook', null, 'ERROR', 'webhook_product_error', 'Product webhook processing failed', [
                'event_type' => $eventType,
                'message'    => $e->getMessage(),
            ]);

            return $this->response->setStatusCode(500)->setJSON(['error' => 'internal_error']);
        }

        return $this->response->setStatusCode(202)->setJSON(['status' => 'accepted']);
    }

    private function verifySignature(string $signatureHeader, string $timestampHeader, string $body): bool
    {
        $secret = env('EX3D_WEBHOOK_SECRET');
        if (! is_string($secret) || $secret === '') {
            return false;
        }

        if ($signatureHeader === '' || $timestampHeader === '') {
            return false;
        }

        if (! ctype_digit($timestampHeader)) {
            return false;
        }

        $timestamp = (int) $timestampHeader;
        $now       = time();

        if (abs($now - $timestamp) > self::MAX_CLOCK_SKEW) {
            return false;
        }

        $payload   = $timestampHeader . "\n" . $body;
        $expected  = 'sha256=' . hash_hmac('sha256', $payload, $secret);

        return hash_equals($expected, $signatureHeader);
    }

    private function upsertProduct(array $payload): void
    {
        $productData = $payload['product'] ?? null;
        if (! is_array($productData)) {
            throw new \RuntimeException('Missing product data');
        }

        $externalId = (int) ($productData['id'] ?? 0);
        if ($externalId <= 0) {
            throw new \RuntimeException('Invalid product id');
        }

        $model = new ProductModel();

        $row = [
            'external_source' => 'woocommerce',
            'external_id'     => $externalId,
            'sku'             => (string) ($productData['sku'] ?? ''),
            'name'            => (string) ($productData['name'] ?? ''),
            'type'            => (string) ($productData['type'] ?? ''),
            'image_url'       => (string) ($productData['image_url'] ?? ''),
            'last_synced_at'  => date('Y-m-d H:i:s'),
        ];

        $existing = $model
            ->where('external_source', 'woocommerce')
            ->where('external_id', $externalId)
            ->first();

        if ($existing) {
            $model->update((int) $existing['id'], $row);
            $id = (int) $existing['id'];
        } else {
            $id = (int) $model->insert($row, true);
        }

        log_event('webhook', $id, 'INFO', 'webhook_product_upsert', 'Product upserted from WooCommerce', [
            'external_id' => $externalId,
        ]);
    }

    private function deleteProduct(array $payload): void
    {
        $productData = $payload['product'] ?? null;
        if (! is_array($productData)) {
            throw new \RuntimeException('Missing product data');
        }

        $externalId = (int) ($productData['id'] ?? 0);
        if ($externalId <= 0) {
            throw new \RuntimeException('Invalid product id');
        }

        $model = new ProductModel();

        $existing = $model
            ->where('external_source', 'woocommerce')
            ->where('external_id', $externalId)
            ->first();

        if ($existing) {
            $model->delete((int) $existing['id']);

            log_event('webhook', (int) $existing['id'], 'INFO', 'webhook_product_deleted', 'Product deleted from WooCommerce', [
                'external_id' => $externalId,
            ]);
        }
    }
}
