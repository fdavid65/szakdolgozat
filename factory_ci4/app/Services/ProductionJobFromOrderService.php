<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\OrderItemModel;
use App\Models\ProductModel;
use App\Models\ProductSpecModel;
use App\Models\ProductionJobItemModel;
use App\Models\ProductionJobModel;
use Config\Database;
use Throwable;

/**
 * Creates production_jobs (one per order line) + job items from orders imported via REST.
 * Webhook path mirrors this: one production_job per order_item, each with order_id set.
 */
class ProductionJobFromOrderService
{
    public function __construct(
        private readonly ?OrderItemModel $orderItemModel = null,
        private readonly ?ProductionJobItemModel $productionJobItemModel = null,
        private readonly ?ProductionJobModel $productionJobModel = null,
        private readonly ?ProductSpecModel $productSpecModel = null,
        private readonly ?ProductModel $productModel = null,
    ) {
    }

    /**
     * Map a `product_specs` row to production_job_items columns.
     *
     * @param array<string, mixed>|null $spec
     * @return array{
     *     estimated_minutes: int|null,
     *     material_type: string|null,
     *     requires_ams: int,
     *     bbox_x_mm: mixed,
     *     bbox_y_mm: mixed,
     *     bbox_z_mm: mixed
     * }
     */
    public static function fieldsFromProductSpec(?array $spec): array
    {
        if (! is_array($spec)) {
            return [
                'estimated_minutes' => null,
                'material_type' => null,
                'requires_ams' => 0,
                'bbox_x_mm' => null,
                'bbox_y_mm' => null,
                'bbox_z_mm' => null,
            ];
        }

        $material = isset($spec['required_material_type'])
            ? trim((string) $spec['required_material_type'])
            : '';

        $rawMinutes = isset($spec['estimated_time']) ? (int) $spec['estimated_time'] : 0;
        $estimatedMinutes = $rawMinutes > 0 ? $rawMinutes : 10;

        return [
            'estimated_minutes' => $estimatedMinutes,
            'material_type' => $material !== '' ? $material : null,
            'requires_ams' => ! empty($spec['ams']) ? 1 : 0,
            'bbox_x_mm' => $spec['size_x'] ?? null,
            'bbox_y_mm' => $spec['size_y'] ?? null,
            'bbox_z_mm' => $spec['size_z'] ?? null,
        ];
    }

    /**
     * @return int Number of orders that had at least one new job created
     */
    public function backfillMissingJobsForWooOrders(int $limit = 500): int
    {
        $db = Database::connect();
        $builder = $db->table('orders');
        $builder->select('orders.id');
        $builder->join('order_items', 'order_items.order_id = orders.id', 'inner');
        $builder->join('production_job_items', 'production_job_items.order_item_id = order_items.id', 'left');
        $builder->where('orders.external_source', 'woocommerce');
        $builder->where('orders.deleted_at', null);
        $builder->where('production_job_items.id IS NULL', null, false);
        $builder->groupBy('orders.id');
        $builder->orderBy('orders.id', 'DESC');
        $builder->limit(max(1, $limit));

        try {
            $rows = $builder->get()->getResultArray();
        } catch (Throwable $e) {
            log_message('error', 'ProductionJobFromOrderService::backfillMissingJobsForWooOrders query failed: ' . $e->getMessage());

            return 0;
        }

        $touched = 0;
        foreach ($rows as $row) {
            $oid = (int) ($row['id'] ?? 0);
            if ($oid > 0 && $this->createForOrderIfMissing($oid) !== []) {
                $touched++;
            }
        }

        return $touched;
    }

    /**
     * @return array{
     *     order_id: int,
     *     line_count: int,
     *     lines_missing_jobs: int,
     *     job_count_to_create: int,
     *     can_create: bool,
     *     blocker: string|null
     * }
     */
    public function previewJobCreation(int $orderId): array
    {
        if ($orderId <= 0) {
            return [
                'order_id' => $orderId,
                'line_count' => 0,
                'lines_missing_jobs' => 0,
                'job_count_to_create' => 0,
                'can_create' => false,
                'blocker' => 'invalid_order',
            ];
        }

        $itemModel = $this->orderItemModel ?? new OrderItemModel();
        $lines = $itemModel->where('order_id', $orderId)->orderBy('id', 'ASC')->findAll();
        $lineCount = count($lines);

        if ($lineCount === 0) {
            return [
                'order_id' => $orderId,
                'line_count' => 0,
                'lines_missing_jobs' => 0,
                'job_count_to_create' => 0,
                'can_create' => false,
                'blocker' => 'no_lines',
            ];
        }

        $jobItemModel = $this->productionJobItemModel ?? new ProductionJobItemModel();
        $missing = 0;
        foreach ($lines as $line) {
            $orderItemId = (int) ($line['id'] ?? 0);
            if ($orderItemId <= 0) {
                continue;
            }

            if ($jobItemModel->where('order_item_id', $orderItemId)->first() === null) {
                $missing++;
            }
        }

        $planned = $this->buildPendingJobRowsFromLines($lines);
        $jobCountToCreate = count($planned);

        if ($missing === 0) {
            return [
                'order_id' => $orderId,
                'line_count' => $lineCount,
                'lines_missing_jobs' => 0,
                'job_count_to_create' => 0,
                'can_create' => false,
                'blocker' => 'all_lines_have_jobs',
            ];
        }

        return [
            'order_id' => $orderId,
            'line_count' => $lineCount,
            'lines_missing_jobs' => $missing,
            'job_count_to_create' => $jobCountToCreate,
            'can_create' => $jobCountToCreate > 0,
            'blocker' => $jobCountToCreate > 0 ? null : 'unresolved_product_or_spec',
        ];
    }

    /**
     * Creates one production_job (with a single job item) per order line that does not yet have a job.
     *
     * @return list<int> New job ids
     */
    public function createForOrderIfMissing(int $orderId): array
    {
        if ($orderId <= 0) {
            return [];
        }

        $itemModel = $this->orderItemModel ?? new OrderItemModel();
        $lines = $itemModel->where('order_id', $orderId)->orderBy('id', 'ASC')->findAll();
        if ($lines === []) {
            log_message('debug', 'ProductionJobFromOrderService: order ' . $orderId . ' has no order_items; skip job.');

            return [];
        }

        $jobModel = $this->productionJobModel ?? new ProductionJobModel();
        $jobItemModel = $this->productionJobItemModel ?? new ProductionJobItemModel();
        $db = Database::connect();

        $pendingRows = $this->buildPendingJobRowsFromLines($lines);

        if ($pendingRows === []) {
            return [];
        }

        $createdIds = [];

        $db->transStart();

        foreach ($pendingRows as $row) {
            $jobId = (int) $jobModel->insert([
                'order_id' => $orderId,
                'printer_id' => null,
                'status' => 'PENDING',
                'scheduled_at' => date('Y-m-d H:i:s'),
                'started_at' => null,
                'finished_at' => null,
                'estimated_minutes' => (int) ($row['job_estimated_minutes'] ?? 10),
                'actual_minutes' => null,
                'priority' => 0,
            ], true);

            if ($jobId <= 0) {
                $db->transComplete();

                return [];
            }

            $insert = [
                'job_id' => $jobId,
                'order_item_id' => $row['order_item_id'],
                'product_id' => $row['product_id'],
                'quantity' => $row['quantity'],
                'material_type' => $row['material_type'],
                'color' => $row['color'],
                'requires_ams' => $row['requires_ams'],
                'bbox_x_mm' => $row['bbox_x_mm'],
                'bbox_y_mm' => $row['bbox_y_mm'],
                'bbox_z_mm' => $row['bbox_z_mm'],
                'bbox_x' => $row['bbox_x'],
                'bbox_y' => $row['bbox_y'],
                'bbox_z' => $row['bbox_z'],
                'estimated_minutes' => (int) ($row['estimated_minutes'] ?? 10),
            ];

            if (! $jobItemModel->insert($insert)) {
                log_message('error', 'ProductionJobFromOrderService: job item insert failed: ' . json_encode($jobItemModel->errors()));
                $db->transComplete();

                return [];
            }

            $createdIds[] = $jobId;
        }

        $db->transComplete();

        if (! $db->transStatus()) {
            log_message('error', 'ProductionJobFromOrderService: transaction failed for order ' . $orderId);

            return [];
        }

        log_message('info', 'ProductionJobFromOrderService: created ' . count($createdIds) . ' job(s) for order ' . $orderId);

        foreach ($createdIds as $jid) {
            try {
                service('jobAssigner')->assignJob($jid);
            } catch (Throwable $e) {
                log_message('error', 'ProductionJobFromOrderService: assignJob failed: ' . $e->getMessage());
            }
        }

        return $createdIds;
    }

    /**
     * Non-persistent plan: one production_job row per eligible order line (same rules as createForOrderIfMissing).
     *
     * @return list<array<string, mixed>>
     */
    public function planPendingProductionJobs(int $orderId): array
    {
        if ($orderId <= 0) {
            return [];
        }

        $itemModel = $this->orderItemModel ?? new OrderItemModel();
        $lines = $itemModel->where('order_id', $orderId)->orderBy('id', 'ASC')->findAll();

        return $this->buildPendingJobRowsFromLines($lines);
    }

    /**
     * @param list<array<string, mixed>> $lines
     *
     * @return list<array<string, mixed>>
     */
    private function buildPendingJobRowsFromLines(array $lines): array
    {
        $jobItemModel = $this->productionJobItemModel ?? new ProductionJobItemModel();
        $specModel = $this->productSpecModel ?? new ProductSpecModel();

        $pendingRows = [];
        foreach ($lines as $line) {
            $orderItemId = (int) ($line['id'] ?? 0);
            if ($orderItemId <= 0) {
                continue;
            }

            if ($jobItemModel->where('order_item_id', $orderItemId)->first() !== null) {
                continue;
            }

            $qty = max(1, (int) ($line['quantity'] ?? 1));
            $wooPid = (int) ($line['external_product_id'] ?? 0);
            if ($wooPid <= 0) {
                $wooPid = (int) ($line['product_id'] ?? 0);
            }

            $sku = trim((string) ($line['sku'] ?? ''));
            $name = trim((string) ($line['product_name'] ?? ''));

            $localProductId = $this->resolveOrCreateWooProduct($wooPid, $sku, $name, $orderItemId);
            if ($localProductId <= 0) {
                log_message('error', 'ProductionJobFromOrderService: cannot resolve product for order_item ' . $orderItemId);

                return [];
            }

            $spec = $specModel
                ->where('product_id', $localProductId)
                ->orderBy('id', 'DESC')
                ->first();

            if ($spec === null) {
                log_message(
                    'debug',
                    'ProductionJobFromOrderService::buildPendingJobRowsFromLines: missing product_specs row for product_id '
                    . $localProductId . ', order_item_id ' . $orderItemId
                );
            }

            $mapped = self::fieldsFromProductSpec(is_array($spec) ? $spec : null);
            $estimated = $mapped['estimated_minutes'];
            $materialType = $mapped['material_type'];
            $requiresAms = $mapped['requires_ams'];
            $bboxX = $mapped['bbox_x_mm'];
            $bboxY = $mapped['bbox_y_mm'];
            $bboxZ = $mapped['bbox_z_mm'];

            $lineEstMin = $estimated !== null ? $estimated * $qty : null;
            $jobMinutesTotal = $lineEstMin !== null ? (int) $lineEstMin : 10;
            $perUnitEst = $estimated !== null
                ? (int) $estimated
                : max(1, (int) round($jobMinutesTotal / $qty));

            $pendingRows[] = [
                'order_item_id' => $orderItemId,
                'product_id' => $localProductId,
                'quantity' => $qty,
                'material_type' => $materialType,
                'color' => null,
                'requires_ams' => $requiresAms,
                'bbox_x_mm' => $bboxX,
                'bbox_y_mm' => $bboxY,
                'bbox_z_mm' => $bboxZ,
                'bbox_x' => $bboxX,
                'bbox_y' => $bboxY,
                'bbox_z' => $bboxZ,
                'estimated_minutes' => $perUnitEst,
                'job_estimated_minutes' => $jobMinutesTotal,
            ];
        }

        return $pendingRows;
    }

    private function resolveOrCreateWooProduct(int $wooProductId, string $sku, string $name, int $orderItemId): int
    {
        $productModel = $this->productModel ?? new ProductModel();

        if ($wooProductId > 0) {
            $existing = $productModel->where('external_id', $wooProductId)->first();
            if (is_array($existing) && isset($existing['id'])) {
                return (int) $existing['id'];
            }

            $byPrimaryKey = $productModel->find($wooProductId);
            if (is_array($byPrimaryKey) && isset($byPrimaryKey['id'])) {
                return (int) $byPrimaryKey['id'];
            }

            $inserted = $productModel->insert([
                'external_id' => $wooProductId,
                'sku' => $sku !== '' ? $sku : ('wc-' . $wooProductId),
                'name' => $name !== '' ? $name : ('WooCommerce #' . $wooProductId),
                'status' => 'publish',
                'price' => 0,
            ], true);

            if ($inserted) {
                return (int) $inserted;
            }

            $retry = $productModel->where('external_id', $wooProductId)->first();

            return is_array($retry) && isset($retry['id']) ? (int) $retry['id'] : 0;
        }

        if ($sku !== '') {
            $bySku = $productModel->where('sku', $sku)->first();
            if (is_array($bySku) && isset($bySku['id'])) {
                return (int) $bySku['id'];
            }
        }

        $fallbackSku = 'import-line-' . ($orderItemId > 0 ? (string) $orderItemId : preg_replace('/[^a-z0-9]/i', '', uniqid('l', true)));
        $fallbackName = $name !== '' ? $name : ('Rendelési sor #' . $orderItemId);

        $inserted = $productModel->insert([
            'sku' => $fallbackSku,
            'name' => $fallbackName,
            'status' => 'draft',
            'price' => 0,
        ], true);

        return $inserted ? (int) $inserted : 0;
    }
}
