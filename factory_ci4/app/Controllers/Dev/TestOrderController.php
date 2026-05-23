<?php

declare(strict_types=1);

namespace App\Controllers\Dev;

use App\Controllers\AdminBaseController;
use App\Models\OrderModel;
use App\Models\ProductModel;
use App\Services\OrderProcessorService;
use App\Services\ProductionJobFromOrderService;
use CodeIgniter\HTTP\ResponseInterface;

class TestOrderController extends AdminBaseController
{
    public function index(): string
    {
        $productModel = new ProductModel();
        $products = $productModel
            ->groupStart()
            ->whereNotIn('status', ['draft', 'trash'])
            ->orWhere('status', null)
            ->groupEnd()
            ->orderBy('name', 'ASC')
            ->findAll();

        return view('dev/test_order', [
            'products' => $products,
            'defaultCustomerName' => 'Algorithm validation',
        ]);
    }

    public function store(): ResponseInterface
    {
        $customerName = trim((string) $this->request->getPost('customer_name'));
        $productsRaw = $this->request->getPost('products');

        if (! is_array($productsRaw)) {
            return redirect()->back()->withInput()->with('error', (string) lang('App.test_order_error_invalid_payload'));
        }

        $lines = [];
        foreach ($productsRaw as $row) {
            if (! is_array($row)) {
                continue;
            }

            $productId = (int) ($row['id'] ?? 0);
            $quantity = (int) ($row['quantity'] ?? 0);
            if ($productId <= 0 || $quantity <= 0) {
                continue;
            }

            $lines[] = [
                'product_id' => $productId,
                'quantity' => $quantity,
            ];
        }

        if ($lines === []) {
            return redirect()->back()->withInput()->with('error', (string) lang('App.test_order_error_no_lines'));
        }

        $externalOrderId = 'TEST-' . (string) time();

        $processor = new OrderProcessorService();
        $orderId = $processor->createSandboxOrder(
            $customerName,
            'test@example.invalid',
            $externalOrderId,
            $lines,
        );

        if ($orderId <= 0) {
            return redirect()->back()->withInput()->with('error', (string) lang('App.test_order_error_persist'));
        }

        $jobService = new ProductionJobFromOrderService();
        $jobIds = $jobService->createForOrderIfMissing($orderId);

        $orderRow = (new OrderModel())->find($orderId);
        $internalLabel = is_array($orderRow)
            ? trim((string) ($orderRow['internal_id'] ?? ''))
            : '';
        if ($internalLabel === '') {
            $internalLabel = 'ORD-' . str_pad((string) $orderId, 5, '0', STR_PAD_LEFT);
        }

        $message = (string) lang('App.test_order_success', [
            'internal' => $internalLabel,
            'jobs' => (string) count($jobIds),
        ]);

        return redirect()->to(site_url('orders'))->with('success', $message);
    }
}
