<?php

namespace App\Controllers;

use App\Models\ProductModel;
use App\Models\ProductProductionSpecModel;
use CodeIgniter\Exceptions\PageNotFoundException;

class Products extends AdminBaseController
{
    public function index()
    {
        $productModel = new ProductModel();
        $products = $productModel->orderBy('id', 'DESC')->findAll();

        $specModel = new ProductProductionSpecModel();
        $specs = $specModel
            ->orderBy('id', 'DESC')
            ->findAll();

        $specByProduct = [];
        foreach ($specs as $spec) {
            $pid = (int) ($spec['product_id'] ?? 0);
            if ($pid <= 0) {
                continue;
            }

            if (! isset($specByProduct[$pid])) {
                $specByProduct[$pid] = $spec;
            }
        }

        $catalog = [];
        foreach ($products as $product) {
            $pid = (int) ($product['id'] ?? 0);
            $spec = $specByProduct[$pid] ?? null;

            $hasSpec = $spec !== null;
            $specStatus = $spec['status'] ?? null;

            $catalog[] = [
                'id'             => $pid,
                'sku'            => (string) ($product['sku'] ?? ''),
                'name'           => (string) ($product['name'] ?? ''),
                'type'           => (string) ($product['type'] ?? ''),
                'image_url'      => (string) ($product['image_url'] ?? ''),
                'external_source'=> (string) ($product['external_source'] ?? ''),
                'last_synced_at' => (string) ($product['last_synced_at'] ?? ''),
                'has_spec'       => $hasSpec,
                'spec_status'    => $specStatus,
                'printer_class'  => $spec['printer_class'] ?? null,
                'estimated_minutes' => $spec['estimated_minutes'] ?? null,
            ];
        }

        if (empty($catalog)) {
            $catalog = [
                [
                    'id' => 2001,
                    'sku' => 'WC-PLA-RED-001',
                    'name' => 'Sample PLA bracket',
                    'type' => 'simple',
                    'external_source' => 'woocommerce',
                    'last_synced_at' => '',
                    'has_spec' => false,
                    'spec_status' => null,
                    'printer_class' => null,
                    'estimated_minutes' => null,
                ],
                [
                    'id' => 2002,
                    'sku' => 'WC-PETG-BLK-002',
                    'name' => 'Sample PETG clamp',
                    'type' => 'variation',
                    'external_source' => 'woocommerce',
                    'last_synced_at' => '',
                    'has_spec' => false,
                    'spec_status' => null,
                    'printer_class' => null,
                    'estimated_minutes' => null,
                ],
            ];
        }

        $lastSync = null;
        $latestExternal = $productModel
            ->where('external_source', 'woocommerce')
            ->orderBy('last_synced_at', 'DESC')
            ->first();

        if ($latestExternal) {
            $ts = (string) ($latestExternal['last_synced_at'] ?? '');
            if ($ts !== '') {
                $lastSync = $ts;
            }
        }

        return view('products/index', [
            'products' => $catalog,
            'lastSync' => $lastSync,
        ]);
    }

    public function syncAll()
    {
        $apiBase        = rtrim((string) env('woocommerce.api_url', ''), '/');
        $consumerKey    = (string) env('woocommerce.consumer_key', '');
        $consumerSecret = (string) env('woocommerce.consumer_secret', '');
        $sslVerify      = env('woocommerce.ssl_verify', true);

        if ($apiBase === '' || $consumerKey === '' || $consumerSecret === '') {
            return redirect()->back()->with('error', 'WooCommerce API nincs konfigurálva (.env woocommerce.api_url / consumer_key / consumer_secret).');
        }

        $endpoint = $apiBase . '/products';

        $client = service('curlrequest');

        $page       = 1;
        $perPage    = 50;
        $maxPages   = 20;
        $imported   = 0;
        $lastError  = null;

        $productModel = new ProductModel();

        while ($page <= $maxPages) {
            try {
                $response = $client->get($endpoint, [
                    'auth'   => [$consumerKey, $consumerSecret],
                    'query'  => [
                        'per_page' => $perPage,
                        'page'     => $page,
                        'status'   => 'any',
                    ],
                    'verify'      => (bool) $sslVerify,
                    'http_errors' => false,
                    'timeout'     => 20,
                ]);
            } catch (\Throwable $e) {
                $lastError = 'HTTP hiba a WooCommerce API hívás közben: ' . $e->getMessage();
                break;
            }

            $statusCode = $response->getStatusCode();
            $body       = (string) $response->getBody();

            if ($statusCode >= 400) {
                $lastError = 'WooCommerce API hiba (HTTP ' . $statusCode . ').';
                break;
            }

            $data = json_decode($body, true);
            if (! is_array($data) || empty($data)) {
                break;
            }

            foreach ($data as $productData) {
                if (! is_array($productData)) {
                    continue;
                }

                $externalId = (int) ($productData['id'] ?? 0);
                if ($externalId <= 0) {
                    continue;
                }

                $imageUrl = '';
                if (isset($productData['images']) && is_array($productData['images']) && ! empty($productData['images'])) {
                    $firstImage = $productData['images'][0] ?? null;
                    if (is_array($firstImage) && ! empty($firstImage['src'])) {
                        $imageUrl = (string) $firstImage['src'];
                    }
                }

                $row = [
                    'external_source' => 'woocommerce',
                    'external_id'     => $externalId,
                    'sku'             => (string) ($productData['sku'] ?? ''),
                    'name'            => (string) ($productData['name'] ?? ''),
                    'type'            => (string) ($productData['type'] ?? ''),
                    'image_url'       => $imageUrl,
                    'last_synced_at'  => date('Y-m-d H:i:s'),
                ];

                $existing = $productModel
                    ->where('external_source', 'woocommerce')
                    ->where('external_id', $externalId)
                    ->first();

                if ($existing) {
                    $productModel->update((int) $existing['id'], $row);
                } else {
                    $productModel->insert($row);
                }

                $imported++;
            }

            if (count($data) < $perPage) {
                break;
            }

            $page++;
        }

        if ($imported > 0) {
            if (function_exists('log_event')) {
                log_event('sync', null, 'INFO', 'product_full_sync', 'Kézi WooCommerce termék szinkron lefutott', [
                    'imported' => $imported,
                ]);
            }

            return redirect()->to('/products')->with('success', 'Sikeres szinkron: ' . $imported . ' WooCommerce termék frissítve.');
        }

        $message = $lastError ?: 'Nem érkezett termék a WooCommerce API-ból. Ellenőrizd az API kulcsokat és a jogosultságokat.';

        return redirect()->back()->with('error', $message);
    }

    public function specs()
    {
        $productModel = new ProductModel();
        $products = $productModel->orderBy('name', 'ASC')->findAll();

        $specModel = new ProductProductionSpecModel();
        $specs = $specModel->orderBy('id', 'DESC')->findAll();

        $editId = (int) ($this->request->getGet('id') ?? 0);
        $editSpec = null;
        if ($editId > 0) {
            $found = $specModel->find($editId);
            if (is_array($found)) {
                $editSpec = $found;
            }
        }

        $productsForForm = [];
        $productsWithSpec = [];
        foreach ($specs as $spec) {
            $pid = (int) ($spec['product_id'] ?? 0);
            if ($pid > 0) {
                $productsWithSpec[$pid] = true;
            }
        }

        foreach ($products as $product) {
            $pid = (int) ($product['id'] ?? 0);
            if ($pid <= 0) {
                continue;
            }

            if (isset($productsWithSpec[$pid])) {
                if (! $editSpec || (int) ($editSpec['product_id'] ?? 0) !== $pid) {
                    continue;
                }
            }

            $productsForForm[] = $product;
        }

        return view('products/specs', [
            'products' => $productsForForm,
            'specs'    => $specs,
            'editSpec' => $editSpec,
        ]);
    }

    public function saveSpec()
    {
        $rules = [
            'spec_id' => 'permit_empty|integer',
            'product_id' => 'required|integer',
            'status' => 'required|max_length[16]',
            'printer_class' => 'required|max_length[24]',
            'material_type' => 'permit_empty|max_length[24]',
            'color' => 'permit_empty|max_length[64]',
            'estimated_minutes' => 'permit_empty|integer',
            'gcode_url' => 'permit_empty|valid_url|max_length[512]',
            'stl_url' => 'permit_empty|valid_url|max_length[512]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', lang('App.specs_validation_error'));
        }

        $specModel = new ProductProductionSpecModel();

        $specId   = (int) $this->request->getPost('spec_id');
        $productId = (int) $this->request->getPost('product_id');

        $existing = null;
        if ($specId > 0) {
            $existing = $specModel->find($specId);
        }

        $project3mfPath = $existing['project_3mf_path'] ?? null;
        $file = $this->request->getFile('project_3mf_file');
        $parsed3mf = [
            'estimated_minutes' => null,
            'filament_required_g' => null,
            'material_type' => null,
        ];

        if ($file && $file->getError() !== UPLOAD_ERR_NO_FILE) {
            if (! $file->isValid()) {
                return redirect()->back()->withInput()->with('error', lang('App.specs_3mf_invalid'));
            }

            $ext = strtolower((string) $file->getClientExtension());
            if ($ext !== '3mf') {
                return redirect()->back()->withInput()->with('error', lang('App.specs_3mf_invalid'));
            }

            $targetDir = WRITEPATH . 'uploads/specs/' . $productId;
            if (! is_dir($targetDir) && ! mkdir($targetDir, 0775, true) && ! is_dir($targetDir)) {
                return redirect()->back()->withInput()->with('error', lang('App.specs_3mf_invalid'));
            }

            try {
                $newName = 'spec-' . date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.3mf';
            } catch (\Throwable $e) {
                $newName = $file->getRandomName();
                if (strtolower(pathinfo($newName, PATHINFO_EXTENSION)) !== '3mf') {
                    $newName .= '.3mf';
                }
            }

            try {
                $parsed3mf = service('threeMfParser')->parse($file->getTempName());
            } catch (\Throwable $e) {
                $parsed3mf = [
                    'estimated_minutes' => null,
                    'filament_required_g' => null,
                    'material_type' => null,
                ];
            }

            $file->move($targetDir, $newName, true);
            $project3mfPath = 'uploads/specs/' . $productId . '/' . $newName;
        }

        $materialType = $this->request->getPost('material_type');
        if (($materialType === null || trim((string) $materialType) === '') && ! empty($parsed3mf['material_type'])) {
            $materialType = $parsed3mf['material_type'];
        }

        $estimatedMinutes = $this->request->getPost('estimated_minutes');
        if (($estimatedMinutes === null || trim((string) $estimatedMinutes) === '') && ! empty($parsed3mf['estimated_minutes'])) {
            $estimatedMinutes = $parsed3mf['estimated_minutes'];
        }

        $filamentRequired = $this->request->getPost('filament_required_g');
        if (($filamentRequired === null || trim((string) $filamentRequired) === '') && ! empty($parsed3mf['filament_required_g'])) {
            $filamentRequired = $parsed3mf['filament_required_g'];
        }

        $data = [
            'product_id' => $productId,
            'status' => (string) $this->request->getPost('status'),
            'printer_class' => (string) $this->request->getPost('printer_class'),
            'bbox_x_mm' => $this->request->getPost('bbox_x_mm') ?: null,
            'bbox_y_mm' => $this->request->getPost('bbox_y_mm') ?: null,
            'bbox_z_mm' => $this->request->getPost('bbox_z_mm') ?: null,
            'material_type' => $materialType ?: null,
            'color' => $this->request->getPost('color') ?: null,
            'filament_required_g' => $filamentRequired ?: null,
            'requires_ams' => $this->request->getPost('requires_ams') ? 1 : 0,
            'estimated_minutes' => $estimatedMinutes ?: null,
            'stl_url' => $this->request->getPost('stl_url') ?: null,
            'gcode_url' => $this->request->getPost('gcode_url') ?: null,
            'project_3mf_path' => $project3mfPath,
            'qc_required' => $this->request->getPost('qc_required') ? 1 : 0,
            'packing_time_minutes' => $this->request->getPost('packing_time_minutes') ?: 0,
            'assembly_time_minutes' => $this->request->getPost('assembly_time_minutes') ?: 0,
            'updated_by' => session('user_id') ?: null,
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        if ($existing && $specId > 0) {
            $specModel->update($specId, $data);
        } else {
            $data['created_at'] = date('Y-m-d H:i:s');
            $specModel->insert($data);
        }

        return redirect()->to('/production-specs')->with('success', lang('App.specs_saved'));
    }

    public function parse3mf()
    {
        $file = $this->request->getFile('project_3mf_file');

        if (! $file || $file->getError() === UPLOAD_ERR_NO_FILE) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => lang('App.specs_3mf_invalid'),
            ]);
        }

        if (! $file->isValid() || strtolower((string) $file->getClientExtension()) !== '3mf') {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => lang('App.specs_3mf_invalid'),
            ]);
        }

        try {
            $parsed = service('threeMfParser')->parse($file->getTempName());
        } catch (\Throwable $e) {
            return $this->response->setStatusCode(500)->setJSON([
                'success' => false,
                'message' => lang('App.specs_3mf_parse_error'),
            ]);
        }

        $hasValues = ! empty($parsed['estimated_minutes']) || ! empty($parsed['filament_required_g']) || ! empty($parsed['material_type']);

        return $this->response->setJSON([
            'success' => true,
            'status' => $hasValues ? 'success' : 'warning',
            'message' => $hasValues ? lang('App.specs_3mf_parse_success') : lang('App.specs_3mf_parse_empty'),
            'data' => $parsed,
        ]);
    }

    public function downloadSpecProject(int $id)
    {
        $specModel = new ProductProductionSpecModel();
        $spec = $specModel->find($id);

        if (! $spec || empty($spec['project_3mf_path'])) {
            throw PageNotFoundException::forPageNotFound('Spec vagy 3MF fájl nem található.');
        }

        $relativePath = (string) $spec['project_3mf_path'];
        $fullPath = WRITEPATH . ltrim($relativePath, '\\/');

        if (! is_file($fullPath)) {
            throw PageNotFoundException::forPageNotFound('3MF fájl nem található.');
        }

        $downloadName = 'project-' . (string) ($spec['id'] ?? $id) . '.3mf';

        return $this->response->download($fullPath, null)->setFileName($downloadName);
    }

    public function deleteSpec(int $id)
    {
        if ($id <= 0) {
            return redirect()->to('/production-specs')->with('error', lang('App.specs_delete_error'));
        }

        $specModel = new ProductProductionSpecModel();
        $spec = $specModel->find($id);

        if (! $spec) {
            return redirect()->to('/production-specs')->with('error', lang('App.specs_delete_error'));
        }

        if (! empty($spec['project_3mf_path'])) {
            $relativePath = (string) $spec['project_3mf_path'];
            $fullPath = WRITEPATH . ltrim($relativePath, '\/');
            if (is_file($fullPath)) {
                @unlink($fullPath);
            }
        }

        $specModel->delete($id);

        return redirect()->to('/production-specs')->with('success', lang('App.specs_deleted'));
    }
}
