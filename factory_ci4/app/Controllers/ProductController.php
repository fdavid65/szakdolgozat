<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\PrinterModel;
use App\Models\ProductModel;
use App\Models\ProductSpecFileModel;
use App\Models\ProductSpecModel;
use App\Services\PrintJobService;
use App\Services\PrinterMiddlewareService;
use App\Services\WooCommerceService;
use CodeIgniter\HTTP\ResponseInterface;

class ProductController extends AdminBaseController
{
    public function __construct(
        private readonly ?PrintJobService $printJobService = null
    ) {
    }

    public function index(): string
    {
        $productModel = new ProductModel();
        $specModel = new ProductSpecModel();
        $products = $productModel
            ->select('id, external_id, sku, name, price, image_url, description, status, created_at, updated_at')
            ->orderBy('updated_at', 'DESC')
            ->findAll();

        $specRows = $specModel
            ->select('id, product_id')
            ->findAll();
        $specByProduct = [];
        foreach ($specRows as $specRow) {
            $specByProduct[(int) ($specRow['product_id'] ?? 0)] = (int) ($specRow['id'] ?? 0);
        }

        foreach ($products as &$product) {
            $productId = (int) ($product['id'] ?? 0);
            $specId = $specByProduct[$productId] ?? null;
            $product['spec_id'] = $specId;
            $product['has_spec'] = $specId !== null;
        }
        unset($product);

        return view('products/index', [
            'products' => $products,
        ]);
    }

    public function sync(): ResponseInterface
    {
        $service = new WooCommerceService();
        if (! $service->isConfigured()) {
            return $this->response->setStatusCode(503)->setJSON([
                'success' => false,
                'message' => 'WooCommerce API is not configured.',
            ]);
        }

        $productModel = new ProductModel();
        $page = 1;
        $perPage = 100;
        $fetchedTotal = 0;
        $upsertedTotal = 0;

        while (true) {
            $products = $service->getProducts($page, $perPage);
            if ($products === []) {
                break;
            }

            $fetchedTotal += count($products);

            foreach ($products as $product) {
                $externalId = (int) ($product['id'] ?? 0);
                if ($externalId <= 0) {
                    continue;
                }

                $row = [
                    'external_id' => $externalId,
                    'sku' => trim((string) ($product['sku'] ?? '')),
                    'name' => trim((string) ($product['name'] ?? '')),
                    'price' => (float) ($product['price'] ?? 0),
                    'image_url' => trim((string) ($product['image_url'] ?? '')),
                    'description' => trim((string) ($product['description'] ?? '')),
                    'status' => trim((string) ($product['status'] ?? 'publish')),
                ];

                $existing = $productModel->where('external_id', $externalId)->first();
                if (is_array($existing)) {
                    $productModel->update((int) ($existing['id'] ?? 0), $row);
                } else {
                    $productModel->insert($row);
                }

                $upsertedTotal++;
            }

            if (count($products) < $perPage) {
                break;
            }

            $page++;
        }

        return $this->response->setJSON([
            'success' => true,
            'message' => 'Catalog synchronized successfully.',
            'fetched' => $fetchedTotal,
            'upserted' => $upsertedTotal,
        ]);
    }

    public function details(int $id): ResponseInterface
    {
        $productModel = new ProductModel();
        $product = $productModel
            ->select('id, external_id, sku, name, price, image_url, description, status, created_at, updated_at')
            ->find($id);

        if (! is_array($product)) {
            return $this->response->setStatusCode(404)->setJSON([
                'success' => false,
                'message' => 'Product not found.',
            ]);
        }

        return $this->response->setJSON([
            'success' => true,
            'product' => $product,
        ]);
    }

    public function getEligibilityData(int $productId): ResponseInterface
    {
        $productModel = new ProductModel();
        $specModel = new ProductSpecModel();
        $specFileModel = new ProductSpecFileModel();
        $printerModel = new PrinterModel();
        $middleware = new PrinterMiddlewareService();

        $product = $productModel->find($productId);
        if (! is_array($product)) {
            return $this->response->setStatusCode(404)->setJSON([
                'success' => false,
                'message' => 'Product not found.',
            ]);
        }

        $spec = $specModel->where('product_id', $productId)->first();
        if (! is_array($spec)) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => 'No production specification found for this product.',
            ]);
        }

        $specId = (int) ($spec['id'] ?? 0);
        $files = $specFileModel->where('product_spec_id', $specId)->findAll();
        $allowedModels = [];
        foreach ($files as $file) {
            $model = trim((string) ($file['printer_model'] ?? ''));
            if ($model !== '') {
                $allowedModels[] = $model;
            }
        }
        $allowedModels = array_values(array_unique($allowedModels));
        if ($allowedModels === []) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => 'No printable file mapped to printer model for this specification.',
            ]);
        }

        $allPrinters = $printerModel
            ->select('id, name, network_serial, printer_model')
            ->orderBy('name', 'ASC')
            ->findAll();
        $liveList = $middleware->getAllPrinters();
        if (isset($liveList['data']) && is_array($liveList['data'])) {
            $liveList = $liveList['data'];
        }
        if (! is_array($liveList)) {
            $liveList = [];
        }
        $gatewayAvailable = $liveList !== [];

        $liveBySerial = [];
        foreach ($liveList as $livePrinter) {
            if (! is_array($livePrinter)) {
                continue;
            }
            $serial = trim((string) ($livePrinter['serial'] ?? $livePrinter['network_serial'] ?? ''));
            if ($serial !== '') {
                $liveBySerial[$serial] = $livePrinter;
            }
        }

        $eligiblePrinters = [];
        foreach ($allPrinters as $printer) {
            $serial = trim((string) ($printer['network_serial'] ?? ''));
            $displayName = trim((string) ($printer['name'] ?? ''));
            $family = trim((string) ($printer['printer_model'] ?? ''));
            if ($family === '') {
                $family = $displayName;
            }
            if ($serial === '' || $family === '') {
                continue;
            }
            if (! in_array($family, $allowedModels, true)) {
                continue;
            }

            $eligiblePrinters[] = [
                'serial' => $serial,
                'name' => $displayName,
                'model' => $family,
                'live' => $liveBySerial[$serial] ?? null,
                'is_online' => $gatewayAvailable
                    && isset($liveBySerial[$serial])
                    && strtolower(trim((string) ($liveBySerial[$serial]['status'] ?? 'offline'))) !== 'offline',
            ];
        }

        return $this->response->setJSON([
            'success' => true,
            'product' => [
                'id' => (int) ($product['id'] ?? 0),
                'name' => (string) ($product['name'] ?? ''),
            ],
            'spec' => [
                'id' => $specId,
                'required_material_type' => (string) ($spec['required_material_type'] ?? ''),
                'allowed_printer_models' => $allowedModels,
            ],
            'printers' => $eligiblePrinters,
        ]);
    }

    public function dispatchPrintJob(): ResponseInterface
    {
        $productId = (int) $this->request->getPost('product_id');
        $specId = (int) $this->request->getPost('spec_id');
        $printerSerial = trim((string) $this->request->getPost('printer_serial'));
        $safetyConfirmed = filter_var($this->request->getPost('safety_confirmed'), FILTER_VALIDATE_BOOL);
        $amsSlotsRaw = trim((string) $this->request->getPost('ams_slots'));
        $useAmsRaw = $this->request->getPost('use_ams');

        if ($productId <= 0 || $specId <= 0 || $printerSerial === '' || ! $safetyConfirmed) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => 'Missing required print dispatch fields.',
            ]);
        }

        try {
            $service = $this->printJobService ?? new PrintJobService();
            $result = $service->prepareAndDispatch(
                $productId,
                $specId,
                $printerSerial,
                [
                    'amsSlots' => $amsSlotsRaw,
                    'useAms' => $useAmsRaw,
                ]
            );
        } catch (\Throwable $e) {
            log_message('error', 'Print dispatch exception: ' . $e->getMessage());
            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'message' => $e->getMessage(),
                'gateway' => null,
            ]);
        }

        return $this->response->setStatusCode((int) ($result['statusCode'] ?? 500))->setJSON([
            'success' => (bool) ($result['success'] ?? false),
            'message' => (string) ($result['message'] ?? 'Print dispatch failed.'),
            'gateway' => $result['gateway'] ?? null,
        ]);
    }
}
