<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\PrinterModel;
use App\Models\ProductModel;
use App\Models\ProductSpecFileModel;
use App\Models\ProductSpecModel;
use Config\Database;

class ProductionSpecController extends AdminBaseController
{
    public function index(): string
    {
        $productModel = new ProductModel();
        $specModel = new ProductSpecModel();

        $products = $productModel
            ->select('id, sku, name, price, image_url')
            ->orderBy('name', 'ASC')
            ->findAll();

        $specRows = $specModel
            ->select('id, product_id')
            ->findAll();

        $specByProduct = [];
        foreach ($specRows as $spec) {
            $specByProduct[(int) ($spec['product_id'] ?? 0)] = (int) ($spec['id'] ?? 0);
        }

        foreach ($products as &$product) {
            $productId = (int) ($product['id'] ?? 0);
            $product['spec_id'] = $specByProduct[$productId] ?? null;
            $product['has_spec'] = isset($specByProduct[$productId]);
        }
        unset($product);

        return view('production_specs/index', [
            'products' => $products,
        ]);
    }

    public function create(int $productId): string
    {
        $productModel = new ProductModel();
        $product = $productModel->find($productId);
        if (! is_array($product)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $printerModels = $this->getPrinterModels();

        return view('production_specs/form', [
            'mode' => 'create',
            'product' => $product,
            'spec' => null,
            'files' => [],
            'printerModels' => $printerModels,
            'maxPrinterFileRows' => count($printerModels),
            'actionUrl' => base_url('production-specs/store'),
        ]);
    }

    public function edit(int $id): string
    {
        $specModel = new ProductSpecModel();
        $spec = $specModel->find($id);
        if (! is_array($spec)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $productModel = new ProductModel();
        $product = $productModel->find((int) ($spec['product_id'] ?? 0));
        if (! is_array($product)) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $fileModel = new ProductSpecFileModel();
        $files = $fileModel->where('product_spec_id', $id)->orderBy('id', 'ASC')->findAll();
        $printerModels = $this->getPrinterModels();

        return view('production_specs/form', [
            'mode' => 'edit',
            'product' => $product,
            'spec' => $spec,
            'files' => $files,
            'printerModels' => $printerModels,
            'maxPrinterFileRows' => count($printerModels),
            'actionUrl' => base_url('production-specs/update/' . $id),
        ]);
    }

    public function store()
    {
        return $this->persistSpec(null);
    }

    public function update(int $id)
    {
        return $this->persistSpec($id);
    }

    private function persistSpec(?int $id)
    {
        $specModel = new ProductSpecModel();
        $fileModel = new ProductSpecFileModel();
        $db = Database::connect();

        $productId = (int) $this->request->getPost('product_id');

        $specData = [
            'product_id' => $productId,
            'ams' => 0,
            'required_material_type' => trim((string) ($this->request->getPost('required_material_type') ?? '')),
            'estimated_time' => (int) ($this->request->getPost('estimated_time') ?: 0),
            'estimated_filament' => (float) ($this->request->getPost('estimated_filament') ?: 0),
            'size_x' => (float) ($this->request->getPost('size_x') ?: 0),
            'size_y' => (float) ($this->request->getPost('size_y') ?: 0),
            'size_z' => (float) ($this->request->getPost('size_z') ?: 0),
        ];

        $fileValidationError = $this->validateSpecFilePrinterAssignments();
        if ($fileValidationError !== null) {
            return redirect()->back()->withInput()->with('error', $fileValidationError);
        }

        $db->transStart();

        if ($id === null) {
            $specModel->insert($specData);
            $specId = (int) $specModel->getInsertID();
        } else {
            $specId = $id;
            $specModel->update($specId, $specData);
            $fileModel->where('product_spec_id', $specId)->delete();
        }

        $this->persistSpecFiles($fileModel, $specId);

        $db->transComplete();
        if (! $db->transStatus()) {
            return redirect()->back()->withInput()->with('error', 'Failed to save production specification.');
        }

        return redirect()->to('/production-specs')->with('success', 'Production specification saved.');
    }

    /**
     */
    private function persistSpecFiles(ProductSpecFileModel $fileModel, int $specId): void
    {
        $printerModels = $this->request->getPost('file_printer_model');
        $currentPaths = $this->request->getPost('current_file_path');
        $uploadedRows = $this->request->getFiles();
        $uploadedFiles = $uploadedRows['file_upload'] ?? [];
        if (! is_array($printerModels)) {
            return;
        }
        if (! is_array($currentPaths)) {
            $currentPaths = [];
        }
        if (! is_array($uploadedFiles)) {
            $uploadedFiles = [];
        }

        $uploadDir = rtrim(WRITEPATH, '\\/') . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'production_files';
        if (! is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        foreach ($printerModels as $index => $printerModelRaw) {
            $printerModel = trim((string) $printerModelRaw);
            if ($printerModel === '') {
                continue;
            }

            $filePath = trim((string) ($currentPaths[$index] ?? ''));
            $uploadedFile = $uploadedFiles[$index] ?? null;
            if ($uploadedFile instanceof \CodeIgniter\HTTP\Files\UploadedFile && $uploadedFile->isValid() && ! $uploadedFile->hasMoved()) {
                $extension = strtolower(trim((string) $uploadedFile->getExtension()));
                if ($extension === '') {
                    $fallbackExtension = strtolower((string) pathinfo($uploadedFile->getName(), PATHINFO_EXTENSION));
                    $extension = trim($fallbackExtension);
                }
                if ($extension === '') {
                    $extension = 'bin';
                }

                try {
                    $randomName = bin2hex(random_bytes(8)) . '.' . $extension;
                } catch (\Exception) {
                    $randomName = uniqid('', true) . '.' . $extension;
                }

                $uploadedFile->move($uploadDir, $randomName, true);
                $filePath = 'uploads/production_files/' . $randomName;
            }

            if ($filePath === '') {
                continue;
            }

            $fileModel->insert([
                'product_spec_id' => $specId,
                'printer_model' => $printerModel,
                'file_path' => $filePath,
            ]);
        }
    }

    /**
     * Distinct printer_model values from the fleet (machine family), not display names.
     *
     * @return list<string>
     */
    private function getPrinterModels(): array
    {
        $printerModel = new PrinterModel();
        $rows = $printerModel
            ->builder()
            ->select('printer_model', false)
            ->distinct()
            ->where('printer_model IS NOT NULL')
            ->where('printer_model !=', '')
            ->orderBy('printer_model', 'ASC')
            ->get()
            ->getResultArray();

        $models = [];
        foreach ($rows as $row) {
            $name = trim((string) ($row['printer_model'] ?? ''));
            if ($name !== '') {
                $models[] = $name;
            }
        }

        return array_values(array_unique($models));
    }

    private function validateSpecFilePrinterAssignments(): ?string
    {
        $fleetModels = $this->getPrinterModels();
        $allowed = array_flip($fleetModels);
        $fleetCount = count($fleetModels);

        $posted = $this->request->getPost('file_printer_model');
        if (! is_array($posted)) {
            return null;
        }

        if ($fleetCount === 0) {
            foreach ($posted as $raw) {
                if (trim((string) $raw) !== '') {
                    return 'No printer models are configured in the fleet.';
                }
            }

            return null;
        }

        if (count($posted) > $fleetCount) {
            return 'Too many print file rows for the number of printer models in your fleet.';
        }

        $seen = [];
        foreach ($posted as $raw) {
            $modelName = trim((string) $raw);
            if ($modelName === '') {
                continue;
            }

            if (! isset($allowed[$modelName])) {
                return 'Invalid printer model selected for a print file row.';
            }

            if (isset($seen[$modelName])) {
                return 'Each printer model may have only one print project (.3mf) per product specification.';
            }

            $seen[$modelName] = true;
        }

        return null;
    }
}
