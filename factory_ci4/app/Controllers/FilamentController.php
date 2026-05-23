<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Filament\InventoryLocationModel;
use App\Models\Filament\MaterialModel;
use App\Models\Filament\MaterialSpoolModel;
use App\Services\FilamentService;

class FilamentController extends BaseController
{
    private const ALLOWED_STATUSES = ['SEALED', 'OPENED', 'EMPTY'];

    public function __construct(private readonly FilamentService $filamentService = new FilamentService())
    {
    }

    public function materialsIndex()
    {
        $materialModel = new MaterialModel();
        $materials = $materialModel
            ->orderBy('id', 'DESC')
            ->findAll();

        return view('materials/index', [
            'materials' => $materials,
        ]);
    }

    public function materialsCreate()
    {
        $locationModel = new InventoryLocationModel();

        return view('materials/form', [
            'material' => null,
            'locations' => $locationModel->orderBy('name', 'ASC')->findAll(),
        ]);
    }

    public function materialsEdit(int $id)
    {
        $materialModel = new MaterialModel();
        $material = $materialModel->find($id);

        if (! is_array($material)) {
            return redirect()->to(base_url('materials'))->with('error', 'Material not found.');
        }

        return view('materials/form', [
            'material' => $material,
            'locations' => [],
        ]);
    }

    public function materialsSave()
    {
        $id = (int) ($this->request->getPost('id') ?? 0);

        $data = [
            'brand' => trim((string) $this->request->getPost('brand')),
            'product_name' => trim((string) $this->request->getPost('product_name')),
            'type' => strtoupper(trim((string) $this->request->getPost('type'))),
            'weight_grams' => (int) $this->request->getPost('weight_grams'),
            'color_name' => trim((string) $this->request->getPost('color_name')),
            'color_hex' => strtoupper(trim((string) $this->request->getPost('color_hex'))),
        ];

        if ($data['brand'] === '' || $data['product_name'] === '' || $data['type'] === '' || $data['weight_grams'] <= 0) {
            return redirect()->to(base_url('materials'))->with('error', 'Please fill all required fields.');
        }

        if ($data['color_name'] === '') {
            $data['color_name'] = null;
        }

        if (! preg_match('/^#[0-9A-F]{6}$/', $data['color_hex'])) {
            $data['color_hex'] = null;
        }

        $materialModel = new MaterialModel();
        $spoolModel = new MaterialSpoolModel();

        if ($id > 0) {
            $material = $materialModel->find($id);
            if (! is_array($material)) {
                return redirect()->to(base_url('materials'))->with('error', 'Material not found.');
            }

            $materialModel->update($id, $data);
            return redirect()->to(base_url('materials'))->with('success', 'Material updated.');
        }

        $db = \Config\Database::connect();
        $db->transStart();

        $materialModel->insert($data);
        $materialId = (int) $materialModel->getInsertID();
        $autoCreateSpool = (bool) $this->request->getPost('auto_create_spool');
        $locationId = (int) $this->request->getPost('location_id');
        $spoolCreated = false;

        if ($autoCreateSpool) {
            if ($locationId <= 0) {
                $db->transRollback();

                return redirect()->back()->withInput()->with('error', 'Please select a spool location.');
            }

            $spoolModel->insert([
                'material_id' => $materialId,
                'location_id' => $locationId,
                'status' => 'FULL',
                'opened_at' => date('Y-m-d H:i:s'),
            ]);
            $spoolCreated = true;
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->withInput()->with('error', 'Database transaction failed while creating material.');
        }

        $successMessage = 'Material created.';
        if ($autoCreateSpool) {
            $successMessage .= $spoolCreated
                ? ' Spool auto-created successfully.'
                : ' Spool was not auto-created.';
        }

        return redirect()->to(base_url('materials'))->with('success', $successMessage);
    }

    public function materialsDelete()
    {
        $id = (int) ($this->request->getPost('id') ?? 0);
        if ($id <= 0) {
            return redirect()->to(base_url('materials'))->with('error', 'Invalid material id.');
        }

        $materialModel = new MaterialModel();
        $materialModel->delete($id);

        return redirect()->to(base_url('materials'))->with('success', 'Material deleted.');
    }

    public function spools()
    {
        if (! $this->wantsJson()) {
            return view('spools/index');
        }

        return $this->response->setJSON([
            'ok' => true,
            'data' => $this->filamentService->getAllSpools(),
        ]);
    }

    public function createSpool()
    {
        $data = $this->request->getJSON(true);
        if (! is_array($data)) {
            $data = $this->request->getPost();
        }

        $materialId = isset($data['material_id']) && is_numeric($data['material_id']) ? (int) $data['material_id'] : 0;
        $locationId = isset($data['location_id']) && is_numeric($data['location_id']) ? (int) $data['location_id'] : 0;

        if ($materialId <= 0 || $locationId <= 0) {
            return $this->errorResponse(422, 'validation_error', 'material_id and location_id are required.');
        }

        $spool = $this->filamentService->createSpool($materialId, $locationId);
        if (! is_array($spool)) {
            return $this->errorResponse(404, 'invalid_reference', 'Invalid material_id or location_id.');
        }

        return $this->successResponse(201, $spool);
    }

    public function updateSpoolStatus(int $id)
    {
        $data = $this->request->getJSON(true);
        if (! is_array($data)) {
            $data = $this->request->getRawInput();
        }

        $newStatus = strtoupper(trim((string) ($data['status'] ?? '')));
        if (! in_array($newStatus, self::ALLOWED_STATUSES, true)) {
            return $this->errorResponse(422, 'validation_error', 'status must be one of: SEALED, OPENED, EMPTY');
        }

        $result = $this->filamentService->updateSpoolStatus($id, $newStatus);
        if (($result['ok'] ?? false) !== true) {
            $status = ($result['error'] ?? '') === 'spool_not_found' ? 404 : 422;
            return $this->errorResponse($status, $result['error'] ?? 'update_failed');
        }

        return $this->successResponse(200, $result['data'] ?? null);
    }

    public function locations()
    {
        return $this->response->setJSON([
            'ok' => true,
            'data' => $this->filamentService->getAllLocations(),
        ]);
    }

    private function wantsJson(): bool
    {
        $accept = strtolower((string) $this->request->getHeaderLine('Accept'));
        if (str_contains($accept, 'application/json')) {
            return true;
        }

        return $this->request->isAJAX();
    }

    private function successResponse(int $statusCode, mixed $data)
    {
        return $this->response->setStatusCode($statusCode)->setJSON([
            'ok' => true,
            'data' => $data,
        ]);
    }

    private function errorResponse(int $statusCode, string $error, ?string $message = null)
    {
        $payload = [
            'ok' => false,
            'error' => $error,
        ];

        if ($message !== null && $message !== '') {
            $payload['message'] = $message;
        }

        return $this->response->setStatusCode($statusCode)->setJSON($payload);
    }
}
