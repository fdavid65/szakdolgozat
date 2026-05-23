<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\OrderItemModel;
use App\Models\OrderModel;
use App\Models\PrinterModel;
use App\Models\ProductionJobModel;
use App\Services\OrderProcessorService;
use App\Services\PrinterWorkloadBoardService;
use App\Services\PrintingJobLifecycleSyncService;
use App\Services\ProductionJobFromOrderService;
use App\Services\WooCommerceService;
use CodeIgniter\HTTP\ResponseInterface;

class Orders extends AdminBaseController
{
    public function index(): string
    {
        $orderModel = new OrderModel();
        $orders = $this->fetchOrders($orderModel, $this->collectOrderFilters());
        $lastSync = $orderModel->getLastCreatedAt();

        return view('orders/index', [
            'orders' => $orders,
            'lastSync' => $lastSync,
        ]);
    }

    public function statusApi(): ResponseInterface
    {
        $orderModel = new OrderModel();
        $filters = $this->collectOrderFilters();

        (new PrintingJobLifecycleSyncService())->syncCompletedFromPrinterTelemetry();

        return $this->response->setJSON([
            'success' => true,
            'orders' => $this->fetchOrders($orderModel, $filters),
            'last_received_at' => $orderModel->getLastCreatedAt(),
            'filters' => $filters,
            'printer_workloads' => (new PrinterWorkloadBoardService())->buildSnapshot(),
        ]);
    }

    public function sync(): ResponseInterface
    {
        $wooCommerceService = new WooCommerceService();
        if (! $wooCommerceService->isConfigured()) {
            return $this->response->setStatusCode(503)->setJSON([
                'success' => false,
                'message' => 'WooCommerce API is not configured.',
            ]);
        }

        $ordersFromWoo = $wooCommerceService->getOrders();
        $foundCount = count($ordersFromWoo);
        $importedCount = 0;

        if ($foundCount > 0) {
            $processor = new OrderProcessorService();
            $importedCount = $processor->process($ordersFromWoo);
        }

        $jobsBackfilled = (new ProductionJobFromOrderService())->backfillMissingJobsForWooOrders();

        log_event(
            'sync',
            null,
            'INFO',
            'orders_sync_completed',
            'WooCommerce orders synchronized',
            [
                'found_in_woocommerce' => $foundCount,
                'newly_imported' => $importedCount,
            ]
        );

        $orderModel = new OrderModel();
        $filters = $this->collectOrderFilters();

        (new PrintingJobLifecycleSyncService())->syncCompletedFromPrinterTelemetry();

        return $this->response->setJSON([
            'success' => true,
            'orders' => $this->fetchOrders($orderModel, $filters),
            'last_received_at' => $orderModel->getLastCreatedAt(),
            'sync' => [
                'found' => $foundCount,
                'imported' => $importedCount,
                'jobs_backfilled' => $jobsBackfilled,
            ],
            'filters' => $filters,
            'printer_workloads' => (new PrinterWorkloadBoardService())->buildSnapshot(),
        ]);
    }

    public function details(int $id): ResponseInterface
    {
        $orderModel = new OrderModel();
        $orderItemModel = new OrderItemModel();

        $order = $orderModel
            ->select('id, internal_id, external_order_id, customer_name, customer_email, total_amount, currency, status, created_at')
            ->find($id);

        if (! is_array($order)) {
            return $this->response->setStatusCode(404)->setJSON([
                'success' => false,
                'message' => 'Order not found.',
            ]);
        }

        $items = $orderItemModel
            ->select('id, sku, product_name, quantity, unit_price, subtotal')
            ->where('order_id', $id)
            ->orderBy('id', 'ASC')
            ->findAll();

        return $this->response->setJSON([
            'success' => true,
            'order' => $order,
            'items' => $items,
        ]);
    }

    public function productionJobPreview(int $id): ResponseInterface
    {
        if ($id <= 0) {
            return $this->response->setStatusCode(400)->setJSON([
                'success' => false,
                'message' => lang('App.orders_order_not_found'),
            ]);
        }

        $orderModel = new OrderModel();
        if ($orderModel->find($id) === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'success' => false,
                'message' => lang('App.orders_order_not_found'),
            ]);
        }

        $preview = (new ProductionJobFromOrderService())->previewJobCreation($id);

        $userMessage = null;
        if ($preview['can_create']) {
            $userMessage = lang('App.orders_create_job_modal_will_create', [
                'jobs' => (int) $preview['job_count_to_create'],
                'lines' => (int) $preview['line_count'],
            ]);
        } else {
            $userMessage = match ((string) ($preview['blocker'] ?? '')) {
                'all_lines_have_jobs' => lang('App.orders_create_job_error_all_lines_have_jobs'),
                'no_lines' => lang('App.orders_create_job_error_no_lines'),
                'invalid_order' => lang('App.orders_order_not_found'),
                'unresolved_product_or_spec' => lang('App.orders_create_job_error_unresolved_product'),
                default => lang('App.orders_create_job_error_generic'),
            };
        }

        return $this->response->setJSON([
            'success' => true,
            'preview' => $preview,
            'user_message' => $userMessage,
        ]);
    }

    public function createProductionJob(int $id): ResponseInterface
    {
        if (! $this->request->is('post')) {
            return $this->response->setStatusCode(405)->setJSON([
                'success' => false,
                'message' => 'Method not allowed.',
            ]);
        }

        if ($id <= 0) {
            return $this->response->setStatusCode(400)->setJSON([
                'success' => false,
                'message' => lang('App.orders_order_not_found'),
            ]);
        }

        $orderModel = new OrderModel();
        if ($orderModel->find($id) === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'success' => false,
                'message' => lang('App.orders_order_not_found'),
            ]);
        }

        $service = new ProductionJobFromOrderService();
        $preview = $service->previewJobCreation($id);

        if (! $preview['can_create']) {
            $message = match ($preview['blocker'] ?? '') {
                'all_lines_have_jobs' => lang('App.orders_create_job_error_all_lines_have_jobs'),
                'no_lines' => lang('App.orders_create_job_error_no_lines'),
                'unresolved_product_or_spec' => lang('App.orders_create_job_error_unresolved_product'),
                default => lang('App.orders_create_job_error_generic'),
            };

            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => $message,
                'preview' => $preview,
            ]);
        }

        $jobIds = $service->createForOrderIfMissing($id);

        if ($jobIds === []) {
            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'message' => lang('App.orders_create_job_failed'),
            ]);
        }

        $jobModel = new ProductionJobModel();
        $printerModel = new PrinterModel();
        $jobsPayload = [];
        $assigned = 0;

        foreach ($jobIds as $jobId) {
            $job = $jobModel->find($jobId);
            if (! is_array($job)) {
                continue;
            }

            $printerName = null;
            $printerId = isset($job['printer_id']) ? (int) $job['printer_id'] : 0;
            if ($printerId > 0) {
                $printer = $printerModel->find($printerId);
                if (is_array($printer)) {
                    $printerName = (string) ($printer['name'] ?? '');
                }
                $assigned++;
            }

            $jobsPayload[] = [
                'id' => $jobId,
                'status' => strtoupper(trim((string) ($job['status'] ?? ''))),
                'printer_id' => $printerId > 0 ? $printerId : null,
                'printer_name' => $printerName,
            ];
        }

        log_event('orders', $id, 'INFO', 'manual_production_job_created', 'Production jobs created from orders UI.', [
            'job_ids' => $jobIds,
            'count' => count($jobIds),
        ]);

        $count = count($jobsPayload);
        $assignmentNote = $assigned > 0
            ? lang('App.orders_create_jobs_assigned_partial', ['assigned' => $assigned, 'total' => $count])
            : lang('App.orders_create_job_not_assigned');

        return $this->response->setJSON([
            'success' => true,
            'message' => lang('App.orders_create_jobs_success', ['count' => $count]),
            'jobs' => $jobsPayload,
            'job' => $jobsPayload[0] ?? null,
            'assignment_note' => $assignmentNote,
        ]);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fetchOrders(OrderModel $orderModel, array $filters): array
    {
        return $orderModel->getFilteredOrders($filters, 100);
    }

    /**
     * @return array<string, string>
     */
    private function collectOrderFilters(): array
    {
        return [
            'search' => trim((string) $this->request->getGet('search')),
            'status' => trim((string) $this->request->getGet('status')),
            'date_from' => trim((string) $this->request->getGet('date_from')),
            'date_to' => trim((string) $this->request->getGet('date_to')),
            'sort_by' => trim((string) $this->request->getGet('sort_by')),
            'direction' => trim((string) $this->request->getGet('direction')),
        ];
    }
}