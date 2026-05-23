<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\OrderItemModel;
use App\Models\OrderModel;
use App\Models\ProductModel;
use App\Models\ProductionJobItemModel;
use App\Models\ProductionJobModel;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;
use Throwable;

class OrderWebhook extends BaseController
{
    private const MAX_CLOCK_SKEW = 300; // 5 minutes

    public function handle(): ResponseInterface
    {
        $request = $this->request;
        $path    = trim((string) $request->getUri()->getPath(), '/');
        $isLegacyOrdersEndpoint = preg_match('#(^|/)orders$#i', $path) === 1;
        $body    = (string) $request->getBody();

        if ($isLegacyOrdersEndpoint) {
            if (! $this->verifyLegacyAuthorization($body)) {
                log_event('webhook', null, 'WARN', 'webhook_invalid_legacy_auth', 'Invalid legacy /orders authorization', [
                    'ip'        => (string) $request->getIPAddress(),
                    'userAgent' => (string) $request->getUserAgent(),
                    'path'      => $path,
                ]);

                return $this->response->setStatusCode(401)->setJSON(['error' => 'invalid_authorization']);
            }
        } elseif (! $this->verifySignature($request->getHeaderLine('X-Ex3D-Signature'), $request->getHeaderLine('X-Ex3D-Timestamp'), $body)) {
            log_event('webhook', null, 'WARN', 'webhook_invalid_signature', 'Invalid webhook signature', [
                'ip'        => (string) $request->getIPAddress(),
                'userAgent' => (string) $request->getUserAgent(),
            ]);

            return $this->response->setStatusCode(401)->setJSON(['error' => 'invalid_signature']);
        }

        $data = json_decode($body, true);
        if (! is_array($data)) {
            return $this->response->setStatusCode(400)->setJSON(['error' => 'invalid_json']);
        }

        if ($this->isLegacyOrderPayload($data)) {
            $data = [
                'event_type' => 'order.created',
                'resource'   => 'order',
                'order'      => $data,
            ];
        }

        $eventType = (string) ($data['event_type'] ?? '');
        $resource  = (string) ($data['resource'] ?? '');

        if ($eventType === '' && $resource === 'order') {
            $eventType = 'order.created';
        }

        $eventType = $this->normalizeOrderEventType($eventType);

        if ($resource !== 'order' || $eventType === '') {
            return $this->response->setStatusCode(400)->setJSON(['error' => 'unsupported_event']);
        }

        try {
            if (in_array($eventType, ['order.created', 'order.updated'], true)) {
                $this->handleOrderCreated($data);
            } elseif ($eventType === 'order.status_changed') {
                $this->handleOrderStatusChanged($data);
            } else {
                // ismeretlen, de hitelesített esemény – naplózzuk
                log_event('webhook', null, 'INFO', 'webhook_order_ignored', 'Ignored order event type', [
                    'event_type' => $eventType,
                ]);
            }
        } catch (Throwable $e) {
            log_event('webhook', null, 'ERROR', 'webhook_order_error', 'Order webhook processing failed', [
                'event_type' => $eventType,
                'message'    => $e->getMessage(),
            ]);

            return $this->response->setStatusCode(500)->setJSON(['error' => 'internal_error']);
        }

        return $this->response->setStatusCode(202)->setJSON(['status' => 'accepted']);
    }

    private function verifyLegacyAuthorization(string $body): bool
    {
        $expectedToken = (string) env('EX3D_ORDERS_BEARER_TOKEN', env('EX3D_WEBHOOK_BEARER_TOKEN', ''));
        $providedToken = $this->extractBearerToken((string) $this->request->getHeaderLine('Authorization'));

        if ($expectedToken === '' || $providedToken === '' || ! hash_equals($expectedToken, $providedToken)) {
            return false;
        }

        $secret = (string) env('EX3D_ORDERS_SIGNATURE_SECRET', env('EX3D_WEBHOOK_SECRET', ''));
        if ($secret === '') {
            return false;
        }

        $providedSignature = trim((string) $this->request->getHeaderLine('X-Signature'));
        if ($providedSignature === '') {
            return false;
        }

        $timestamp = trim((string) $this->request->getHeaderLine('X-Timestamp'));
        $payloadWithTimestamp = $timestamp !== '' ? ($timestamp . "\n" . $body) : '';

        $expectedFromBody = hash_hmac('sha256', $body, $secret);
        $expectedFromTimestampPayload = $payloadWithTimestamp !== ''
            ? hash_hmac('sha256', $payloadWithTimestamp, $secret)
            : null;

        return $this->matchesSignature($providedSignature, $expectedFromBody)
            || ($expectedFromTimestampPayload !== null && $this->matchesSignature($providedSignature, $expectedFromTimestampPayload));
    }

    private function extractBearerToken(string $authorizationHeader): string
    {
        if ($authorizationHeader === '') {
            return '';
        }

        if (preg_match('/^Bearer\s+(.+)$/i', $authorizationHeader, $matches) !== 1) {
            return '';
        }

        return trim((string) ($matches[1] ?? ''));
    }

    private function matchesSignature(string $providedSignature, string $expectedHash): bool
    {
        $provided = strtolower(trim($providedSignature));
        if ($provided === '') {
            return false;
        }

        $expectedRaw = strtolower($expectedHash);
        $expectedPrefixed = 'sha256=' . $expectedRaw;

        return hash_equals($expectedRaw, $provided) || hash_equals($expectedPrefixed, $provided);
    }

    private function isLegacyOrderPayload(array $data): bool
    {
        if (isset($data['order']) || isset($data['event_type']) || isset($data['resource'])) {
            return false;
        }

        return isset($data['id']) && (isset($data['line_items']) || isset($data['items']) || isset($data['billing']) || isset($data['status']));
    }

    private function normalizeOrderEventType(string $eventType): string
    {
        $normalized = strtolower(trim($eventType));

        if ($normalized === '') {
            return '';
        }

        if ($normalized === 'created') {
            return 'order.created';
        }

        if ($normalized === 'updated') {
            return 'order.updated';
        }

        if ($normalized === 'status_changed') {
            return 'order.status_changed';
        }

        return $normalized;
    }

    private function verifySignature(string $signatureHeader, string $timestampHeader, string $body): bool
    {
        $secret = env('EX3D_WEBHOOK_SECRET');
        if (! is_string($secret) || $secret === '') {
            // ha nincs secret beállítva, biztonsági okból mindent elutasítunk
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

    private function handleOrderCreated(array $payload): void
    {
        $orderData = $payload['order'] ?? null;
        if (! is_array($orderData)) {
            throw new \RuntimeException('Missing order data');
        }

        $externalOrderId = (int) ($orderData['id'] ?? 0);
        if ($externalOrderId <= 0) {
            throw new \RuntimeException('Invalid external order id');
        }

        $db = Database::connect();
        $db->transStart();

        $orderModel     = new OrderModel();
        $orderItemModel = new OrderItemModel();
        $productModel   = new ProductModel();
        $jobModel       = new ProductionJobModel();
        $jobItemModel   = new ProductionJobItemModel();

        $existing = $orderModel
            ->where('external_source', 'woocommerce')
            ->where('external_order_id', $externalOrderId)
            ->first();

        $pricing = $this->mapPricing($orderData);
        $shippingData = is_array($orderData['shipping'] ?? null) ? $orderData['shipping'] : null;
        $feesData = $this->normalizeFees($orderData['fees'] ?? []);

        if (! isset($orderData['pricing'])) {
            log_event('webhook', null, 'WARN', 'webhook_order_pricing_missing', 'Order payload missing pricing block; using legacy fallbacks', [
                'external_order_id' => $externalOrderId,
            ]);
        }

        if (! isset($orderData['shipping'])) {
            log_event('webhook', null, 'WARN', 'webhook_order_shipping_missing', 'Order payload missing shipping block', [
                'external_order_id' => $externalOrderId,
            ]);
        }

        $orderRow = [
            'external_source'   => 'woocommerce',
            'external_order_id' => $externalOrderId,
            'status'            => (string) ($orderData['status'] ?? ''),
            'priority'          => 0,
            'customer_name'     => trim((string) (($orderData['billing']['first_name'] ?? '') . ' ' . ($orderData['billing']['last_name'] ?? ''))),
            'customer_email'    => (string) ($orderData['billing']['email'] ?? ''),
            'shipping_address'  => $this->encodeJson([
                'billing'  => $orderData['billing'] ?? null,
                'shipping' => $orderData['shipping'] ?? null,
            ]),
            'total_amount'      => (float) ($pricing['grand_total'] ?? 0.0),
            'currency'          => (string) ($orderData['currency'] ?? 'HUF'),
            'notes'             => $this->encodeJson([
                'customer_note' => (string) ($orderData['customer_note'] ?? ''),
                'pricing'       => $pricing,
                'shipping'      => $shippingData,
                'fees'          => $feesData,
            ]),
        ];

        if ($existing) {
            $orderId = (int) $existing['id'];
            $orderModel->update($orderId, $orderRow);
            $orderItemModel->where('order_id', $orderId)->delete();
            $jobModel->where('order_id', $orderId)->delete();
        } else {
            $orderId = (int) $orderModel->insert($orderRow, true);
        }

        $items = $this->mapOrderItems($orderData);
        $createdJobIds = [];

        if ($items === []) {
            log_event('webhook', $existing ? (int) ($existing['id'] ?? 0) : null, 'WARN', 'webhook_order_items_missing', 'Order payload has no line items/items', [
                'external_order_id' => $externalOrderId,
            ]);
        }

        foreach ($items as $item) {
            $unitPrice = $this->toNullableFloat($item['unit_price'] ?? null);
            $lineTotal = $this->toNullableFloat($item['total_price'] ?? null);
            $orderItemId = (int) $orderItemModel->insert([
                'order_id'     => $orderId,
                'product_id'   => null,
                'sku'          => (string) ($item['sku'] ?? ''),
                'product_name' => (string) ($item['name'] ?? ''),
                'quantity'     => max(1, (int) ($item['quantity'] ?? 1)),
                'unit_price'   => $unitPrice ?? 0.0,
                'subtotal'     => $lineTotal ?? 0.0,
                'created_at'   => date('Y-m-d H:i:s'),
            ], true);

            if ($item['unit_price'] === null || $item['total_price'] === null) {
                log_event('webhook', $orderId, 'WARN', 'webhook_order_item_price_missing', 'Order item missing price fields; saved with null values', [
                    'external_order_id' => $externalOrderId,
                    'sku' => (string) ($item['sku'] ?? ''),
                    'name' => (string) ($item['name'] ?? ''),
                ]);
            }

            $wooProductId = (int) ($item['product_id'] ?? 0);
            $productId    = null;
            $estimated    = null;
            $mapped       = \App\Services\ProductionJobFromOrderService::fieldsFromProductSpec(null);

            if ($wooProductId > 0) {
                $product = $productModel
                    ->where('external_source', 'woocommerce')
                    ->where('external_id', $wooProductId)
                    ->first();

                if ($product) {
                    $productId = (int) $product['id'];

                    $specModel = new \App\Models\ProductSpecModel();
                    $specRow   = $specModel
                        ->where('product_id', $productId)
                        ->orderBy('id', 'DESC')
                        ->first();

                    $mapped    = \App\Services\ProductionJobFromOrderService::fieldsFromProductSpec(
                        is_array($specRow) ? $specRow : null
                    );
                    $estimated = $mapped['estimated_minutes'];
                } else {
                    $productId = (int) $productModel->insert([
                        'external_source'  => 'woocommerce',
                        'external_id'      => $wooProductId,
                        'sku'              => (string) ($item['sku'] ?? ''),
                        'name'             => (string) ($item['name'] ?? ''),
                        'type'             => 'simple',
                        'last_synced_at'   => date('Y-m-d H:i:s'),
                    ], true);
                }
            }

            $qty = max(1, (int) ($item['quantity'] ?? 1));
            $lineEstMin = $estimated !== null ? $estimated * $qty : null;

            $jobId = (int) $jobModel->insert([
                'order_id'          => $orderId,
                'printer_id'        => null,
                'status'            => 'PENDING',
                'scheduled_at'      => date('Y-m-d H:i:s'),
                'started_at'        => null,
                'finished_at'       => null,
                'estimated_minutes' => $lineEstMin,
                'actual_minutes'    => null,
                'priority'          => 0,
            ], true);

            $createdJobIds[] = $jobId;

            $jobItemModel->insert([
                'job_id'            => $jobId,
                'order_item_id'     => $orderItemId,
                'product_id'        => $productId,
                'quantity'          => $qty,
                'material_type'     => $mapped['material_type'],
                'color'             => null,
                'requires_ams'      => $mapped['requires_ams'],
                'bbox_x_mm'         => $mapped['bbox_x_mm'],
                'bbox_y_mm'         => $mapped['bbox_y_mm'],
                'bbox_z_mm'         => $mapped['bbox_z_mm'],
                'estimated_minutes' => $estimated,
            ]);
        }

        log_event('webhook', $orderId, 'INFO', 'webhook_order_created', 'Order imported from WooCommerce', [
            'external_order_id' => $externalOrderId,
            'items'             => count($items),
            'jobs'              => count($createdJobIds),
        ]);

        $db->transComplete();

        if (! $db->transStatus()) {
            throw new \RuntimeException('Transaction failed');
        }

        foreach ($createdJobIds as $jid) {
            if ($jid > 0) {
                service('jobAssigner')->assignJob($jid);
            }
        }
    }

    private function handleOrderStatusChanged(array $payload): void
    {
        $orderData = $payload['order'] ?? null;
        if (! is_array($orderData)) {
            throw new \RuntimeException('Missing order data');
        }

        $externalOrderId = (int) ($orderData['id'] ?? 0);
        if ($externalOrderId <= 0) {
            throw new \RuntimeException('Invalid external order id');
        }

        $orderModel = new OrderModel();
        $jobModel   = new ProductionJobModel();

        $order = $orderModel
            ->where('external_source', 'woocommerce')
            ->where('external_order_id', $externalOrderId)
            ->first();

        if (! $order) {
            // ha nincs még ilyen rendelés, akkor most hozzuk létre minimálisan
            $this->handleOrderCreated($payload);
            return;
        }

        $orderId   = (int) $order['id'];
        $newStatus = (string) ($orderData['status'] ?? '');

        $pricing = $this->mapPricing($orderData);
        $shippingData = is_array($orderData['shipping'] ?? null) ? $orderData['shipping'] : null;
        $feesData = $this->normalizeFees($orderData['fees'] ?? []);

        $orderUpdate = [
            'status' => $newStatus,
        ];

        if (isset($orderData['currency'])) {
            $orderUpdate['currency'] = (string) ($orderData['currency'] ?? 'HUF');
        }

        if (isset($orderData['billing']) && is_array($orderData['billing'])) {
            $orderUpdate['customer_name'] = trim((string) (($orderData['billing']['first_name'] ?? '') . ' ' . ($orderData['billing']['last_name'] ?? '')));
            $orderUpdate['customer_email'] = (string) ($orderData['billing']['email'] ?? '');
        }

        if ($pricing['grand_total'] !== null) {
            $orderUpdate['total_amount'] = (float) $pricing['grand_total'];
        }

        $existingNotes = json_decode((string) ($order['notes'] ?? ''), true);
        if (! is_array($existingNotes)) {
            $existingNotes = [];
        }

        if (! empty($pricing) || $shippingData !== null || ! empty($feesData)) {
            $orderUpdate['notes'] = $this->encodeJson([
                'customer_note' => (string) ($orderData['customer_note'] ?? ($existingNotes['customer_note'] ?? '')),
                'pricing'       => ! empty($pricing) ? $pricing : ($existingNotes['pricing'] ?? null),
                'shipping'      => $shippingData ?? ($existingNotes['shipping'] ?? null),
                'fees'          => ! empty($feesData) ? $feesData : ($existingNotes['fees'] ?? []),
            ]);
        }

        $orderModel->update($orderId, $orderUpdate);

        $normalized = strtolower($newStatus);
        if (in_array($normalized, ['cancelled', 'refunded'], true)) {
            $jobs = $jobModel->where('order_id', $orderId)->findAll();
            foreach ($jobs as $job) {
                $status = (string) ($job['status'] ?? '');
                if (in_array($status, ['PENDING', 'ASSIGNED'], true)) {
                    $jobModel->update((int) $job['id'], ['status' => 'CANCELLED']);
                }
            }
        }

        log_event('webhook', $orderId, 'INFO', 'webhook_order_status', 'Order status updated from WooCommerce', [
            'external_order_id' => $externalOrderId,
            'status'            => $newStatus,
            'old_status'        => (string) ($orderData['old_status'] ?? ''),
        ]);
    }

    private function mapPricing(array $orderData): array
    {
        $pricing = is_array($orderData['pricing'] ?? null) ? $orderData['pricing'] : [];

        $itemsTotal = $this->toNullableFloat($pricing['items_total'] ?? ($orderData['subtotal'] ?? null));
        $shippingTotal = $this->toNullableFloat($pricing['shipping_total'] ?? ($orderData['shipping_total'] ?? $orderData['total_shipping'] ?? null));
        $feeTotal = $this->toNullableFloat($pricing['fee_total'] ?? ($orderData['fee_total'] ?? null));
        $grandTotal = $this->toNullableFloat($pricing['grand_total'] ?? ($orderData['total'] ?? null));

        return [
            'items_total' => $itemsTotal,
            'shipping_total' => $shippingTotal,
            'fee_total' => $feeTotal,
            'grand_total' => $grandTotal,
        ];
    }

    private function mapOrderItems(array $orderData): array
    {
        $rawItems = $orderData['line_items'] ?? $orderData['items'] ?? [];
        if (! is_array($rawItems)) {
            return [];
        }

        $mappedItems = [];

        foreach ($rawItems as $item) {
            if (! is_array($item)) {
                continue;
            }

            $qty = (int) ($item['quantity'] ?? $item['qty'] ?? 0);
            if ($qty <= 0) {
                $qty = 1;
            }

            $unit = $this->toNullableFloat($item['unit_price'] ?? null);
            $total = $this->toNullableFloat($item['total_price'] ?? null);

            if ($total === null && isset($item['total']) && isset($item['quantity'])) {
                $total = $this->toNullableFloat($item['total']);
                if ($total !== null && $qty > 0 && $unit === null) {
                    $unit = $total / $qty;
                }
            }

            if ($total === null && $unit !== null && $qty > 0) {
                $total = $unit * $qty;
            }

            if ($unit === null && $total !== null && $qty > 0) {
                $unit = $total / $qty;
            }

            $attributes = [];
            if (is_array($item['attributes'] ?? null)) {
                $attributes = $item['attributes'];
            } elseif (is_array($item['meta'] ?? null)) {
                $attributes = $item['meta'];
            }

            $mappedItems[] = [
                'product_id' => (int) ($item['product_id'] ?? 0),
                'name' => (string) ($item['name'] ?? $item['product_name'] ?? ''),
                'sku' => (string) ($item['sku'] ?? $item['product_sku'] ?? ''),
                'quantity' => $qty,
                'unit_price' => $unit,
                'total_price' => $total,
                'attributes' => $attributes,
            ];
        }

        return $mappedItems;
    }

    private function normalizeFees($fees): array
    {
        if (! is_array($fees)) {
            return [];
        }

        $normalized = [];
        foreach ($fees as $fee) {
            if (! is_array($fee)) {
                continue;
            }

            $normalized[] = [
                'name' => (string) ($fee['name'] ?? ''),
                'amount' => $this->toNullableFloat($fee['amount'] ?? null),
            ];
        }

        return $normalized;
    }

    private function toNullableFloat($value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_int($value) || is_float($value)) {
            return (float) $value;
        }

        if (! is_string($value)) {
            return null;
        }

        $normalized = trim($value);
        if ($normalized === '') {
            return null;
        }

        $normalized = str_replace(',', '.', $normalized);
        if (! is_numeric($normalized)) {
            return null;
        }

        return (float) $normalized;
    }

    private function encodeJson($value): string
    {
        $encoded = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return is_string($encoded) ? $encoded : '{}';
    }
}
