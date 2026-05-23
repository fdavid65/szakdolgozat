<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\OrderItemModel;
use App\Models\OrderModel;
use App\Models\ProductModel;
use App\Models\ProductSpecModel;
use Config\Database;

class OrderProcessorService
{
    private static ?bool $orderItemsHasExternalProductId = null;

    private function orderItemsHasExternalProductColumn(): bool
    {
        if (self::$orderItemsHasExternalProductId !== null) {
            return self::$orderItemsHasExternalProductId;
        }

        $db = Database::connect();
        if (! $db->tableExists('order_items')) {
            self::$orderItemsHasExternalProductId = false;

            return false;
        }

        $names = array_map(
            static fn (object $f): string => strtolower((string) $f->name),
            $db->getFieldData('order_items')
        );
        self::$orderItemsHasExternalProductId = in_array('external_product_id', $names, true);

        return self::$orderItemsHasExternalProductId;
    }

    /**
     * @param array<int, array<string, mixed>> $orders
     */
    public function process(array $orders): int
    {
        $importedCount = 0;
        $orderModel = new OrderModel();
        $orderItemModel = new OrderItemModel();
        $useExternalProductId = $this->orderItemsHasExternalProductColumn();

        foreach ($orders as $orderPayload) {
            $externalOrderId = trim((string) ($orderPayload['id'] ?? ''));
            if ($externalOrderId === '') {
                continue;
            }

            $existingOrder = $orderModel
                ->where('external_source', 'woocommerce')
                ->where('external_order_id', $externalOrderId)
                ->first();

            $rawStatus = trim((string) ($orderPayload['status'] ?? 'pending'));
            $status = strtolower($rawStatus) !== '' ? strtolower($rawStatus) : 'pending';

            if (is_array($existingOrder)) {
                $existingId = (int) ($existingOrder['id'] ?? 0);
                $existingStatus = strtolower(trim((string) ($existingOrder['status'] ?? '')));
                if ($existingStatus !== $status && $status !== '') {
                    $orderModel->update($existingId, [
                        'status' => $status,
                    ]);
                }

                $existingInternalId = trim((string) ($existingOrder['internal_id'] ?? ''));
                if ($existingInternalId === '' && $existingId > 0) {
                    $orderModel->update($existingId, [
                        'internal_id' => $this->buildInternalId($existingId),
                    ]);
                }

                $lineItems = is_array($orderPayload['line_items'] ?? null) ? $orderPayload['line_items'] : [];
                $lineCount = $existingId > 0
                    ? $orderItemModel->where('order_id', $existingId)->countAllResults()
                    : 0;

                if ($existingId > 0 && $lineCount === 0 && $lineItems !== []) {
                    $db = Database::connect();
                    $db->transStart();
                    $this->insertLineItemsForOrder($existingId, $lineItems, $orderItemModel, $useExternalProductId);
                    $db->transComplete();
                }

                if ($existingId > 0) {
                    (new ProductionJobFromOrderService())->createForOrderIfMissing($existingId);
                }

                continue;
            }

            $billing = is_array($orderPayload['billing'] ?? null) ? $orderPayload['billing'] : [];
            $customerName = trim((string) (($billing['first_name'] ?? '') . ' ' . ($billing['last_name'] ?? '')));
            $lineItems = is_array($orderPayload['line_items'] ?? null) ? $orderPayload['line_items'] : [];

            $db = Database::connect();
            $db->transStart();

            $orderId = (int) $orderModel->insert([
                'external_source' => 'woocommerce',
                'external_order_id' => $externalOrderId,
                'status' => $status,
                'customer_name' => $customerName !== '' ? $customerName : 'Unknown',
                'customer_email' => trim((string) ($billing['email'] ?? '')),
                'total_amount' => (float) ($orderPayload['total'] ?? 0),
                'currency' => trim((string) ($orderPayload['currency'] ?? 'HUF')),
            ], true);

            if ($orderId > 0) {
                $orderModel->update($orderId, [
                    'internal_id' => $this->buildInternalId($orderId),
                ]);
            }

            $this->insertLineItemsForOrder($orderId, $lineItems, $orderItemModel, $useExternalProductId);

            $db->transComplete();
            if ($db->transStatus()) {
                $importedCount++;
                if ($orderId > 0) {
                    (new ProductionJobFromOrderService())->createForOrderIfMissing($orderId);
                }
            }
        }

        return $importedCount;
    }

    /**
     * Persist a manually composed sandbox order with a deterministic internal_id (ORD-xxxxx).
     *
     * @param list<array{product_id: int, quantity: int}> $productLines
     */
    public function createSandboxOrder(
        string $customerName,
        string $customerEmail,
        string $externalOrderId,
        array $productLines,
    ): int {
        if ($productLines === []) {
            return 0;
        }

        $externalOrderId = trim($externalOrderId);
        if ($externalOrderId === '') {
            return 0;
        }

        $productModel = new ProductModel();
        $specModel = new ProductSpecModel();
        $orderModel = new OrderModel();
        $orderItemModel = new OrderItemModel();
        $useExternalProductId = $this->orderItemsHasExternalProductColumn();

        $totalAmount = 0.0;
        $resolvedLines = [];

        foreach ($productLines as $line) {
            $productId = (int) ($line['product_id'] ?? 0);
            $quantity = (int) ($line['quantity'] ?? 0);
            if ($productId <= 0 || $quantity <= 0) {
                continue;
            }

            $product = $productModel->find($productId);
            if (! is_array($product)) {
                continue;
            }

            $specRow = $specModel->where('product_id', $productId)->orderBy('id', 'DESC')->first();
            if (! is_array($specRow)) {
                log_message(
                    'notice',
                    'OrderProcessorService::createSandboxOrder: no product_specs row for product_id '
                    . $productId . '; job duration will fall back until specifications exist.',
                );
            }

            $unitPrice = (float) ($product['price'] ?? 0.0);
            if ($unitPrice < 0.0) {
                $unitPrice = 0.0;
            }

            $lineSubtotal = $unitPrice * $quantity;
            $totalAmount += $lineSubtotal;

            $resolvedLines[] = [
                'product_id' => $productId,
                'quantity' => $quantity,
                'sku' => trim((string) ($product['sku'] ?? '')),
                'product_name' => trim((string) ($product['name'] ?? '')),
                'unit_price' => $unitPrice,
                'subtotal' => $lineSubtotal,
            ];
        }

        if ($resolvedLines === []) {
            return 0;
        }

        $db = Database::connect();
        $db->transStart();

        $orderId = (int) $orderModel->insert([
            'external_source' => 'manual_test',
            'external_order_id' => $externalOrderId,
            'status' => 'pending',
            'customer_name' => $customerName !== '' ? $customerName : 'Sandbox customer',
            'customer_email' => $customerEmail !== '' ? $customerEmail : 'test@example.invalid',
            'total_amount' => $totalAmount,
            'currency' => 'HUF',
        ], true);

        if ($orderId <= 0) {
            $db->transComplete();

            return 0;
        }

        $orderModel->update($orderId, [
            'internal_id' => $this->buildInternalId($orderId),
        ]);

        foreach ($resolvedLines as $row) {
            $itemRow = [
                'order_id' => $orderId,
                'sku' => $row['sku'] !== '' ? $row['sku'] : null,
                'product_name' => $row['product_name'] !== '' ? $row['product_name'] : ('Product #' . $row['product_id']),
                'quantity' => $row['quantity'],
                'unit_price' => $row['unit_price'],
                'subtotal' => $row['subtotal'],
            ];

            $itemRow['product_id'] = $row['product_id'];
            if ($useExternalProductId) {
                $itemRow['external_product_id'] = null;
            }

            if (! $orderItemModel->insert($itemRow)) {
                log_message('error', 'OrderProcessorService::createSandboxOrder order_items insert failed: ' . json_encode($orderItemModel->errors()));
                $db->transComplete();

                return 0;
            }
        }

        $db->transComplete();

        if (! $db->transStatus()) {
            return 0;
        }

        return $orderId;
    }

    /**
     * @param array<int, array<string, mixed>> $lineItems
     */
    private function insertLineItemsForOrder(
        int $orderId,
        array $lineItems,
        OrderItemModel $orderItemModel,
        bool $useExternalProductId
    ): void {
        foreach ($lineItems as $lineItem) {
            if (! is_array($lineItem)) {
                continue;
            }

            $quantity = (int) ($lineItem['quantity'] ?? 1);
            if ($quantity <= 0) {
                $quantity = 1;
            }

            $unitPrice = (float) ($lineItem['price'] ?? 0);
            $subtotal = isset($lineItem['subtotal']) ? (float) $lineItem['subtotal'] : $unitPrice * $quantity;

            $variationId = (int) ($lineItem['variation_id'] ?? 0);
            $productRef = (int) ($lineItem['product_id'] ?? 0);
            $wooLineProductId = $variationId > 0 ? $variationId : $productRef;

            $lineRow = [
                'order_id' => $orderId,
                'sku' => trim((string) ($lineItem['sku'] ?? '')),
                'product_name' => trim((string) ($lineItem['name'] ?? 'Item')),
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'subtotal' => $subtotal,
            ];

            if ($useExternalProductId) {
                $lineRow['product_id'] = null;
                $lineRow['external_product_id'] = $wooLineProductId > 0 ? $wooLineProductId : null;
            } else {
                $lineRow['product_id'] = $wooLineProductId > 0 ? $wooLineProductId : null;
            }

            if (! $orderItemModel->insert($lineRow)) {
                log_message('error', 'OrderProcessorService: order_items insert failed for order ' . $orderId . ': ' . json_encode($orderItemModel->errors()));
            }
        }
    }

    private function buildInternalId(int $orderId): string
    {
        return 'ORD-' . str_pad((string) $orderId, 5, '0', STR_PAD_LEFT);
    }
}
