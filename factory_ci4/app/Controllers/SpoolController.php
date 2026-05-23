<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\Filament\InventoryLocationModel;
use App\Models\Filament\MaterialModel;
use App\Models\Filament\MaterialSpoolModel;
use CodeIgniter\HTTP\RedirectResponse;

class SpoolController extends BaseController
{
    private const ALLOWED_STATUSES = ['FULL', 'IN_USE', 'EMPTY'];

    public function index(): string
    {
        $spoolModel = new MaterialSpoolModel();
        $spools = $spoolModel
            ->select([
                'material_spools.id',
                'material_spools.material_id',
                'material_spools.location_id',
                'material_spools.status',
                'material_spools.notes',
                'materials.brand',
                'materials.product_name',
                'materials.color_hex',
                'inventory_locations.name AS location_name',
            ])
            ->join('materials', 'materials.id = material_spools.material_id', 'left')
            ->join('inventory_locations', 'inventory_locations.id = material_spools.location_id', 'left')
            ->orderBy('material_spools.id', 'DESC')
            ->findAll();

        return view('spools/index', [
            'spools' => $spools,
        ]);
    }

    public function create(): string
    {
        return view('spools/form', [
            'spool' => null,
            'materials' => $this->getMaterials(),
            'locations' => $this->getLocations(),
            'statusOptions' => self::ALLOWED_STATUSES,
        ]);
    }

    public function store(): RedirectResponse
    {
        $data = $this->validateSpoolInput();
        if ($data === null) {
            return redirect()->to(base_url('spools/create'))->withInput()->with('error', 'Please fill all required spool fields.');
        }

        $spoolModel = new MaterialSpoolModel();
        $spoolModel->insert($data);

        return redirect()->to(base_url('spools'))->with('success', 'Spool created successfully.');
    }

    public function edit(int $id): RedirectResponse|string
    {
        $spoolModel = new MaterialSpoolModel();
        $spool = $spoolModel->find($id);
        if (! is_array($spool)) {
            return redirect()->to(base_url('spools'))->with('error', 'Spool not found.');
        }

        return view('spools/form', [
            'spool' => $spool,
            'materials' => $this->getMaterials(),
            'locations' => $this->getLocations(),
            'statusOptions' => self::ALLOWED_STATUSES,
        ]);
    }

    public function update(int $id): RedirectResponse
    {
        $spoolModel = new MaterialSpoolModel();
        $spool = $spoolModel->find($id);
        if (! is_array($spool)) {
            return redirect()->to(base_url('spools'))->with('error', 'Spool not found.');
        }

        $data = $this->validateSpoolInput();
        if ($data === null) {
            return redirect()->to(base_url('spools/edit/' . $id))->withInput()->with('error', 'Please fill all required spool fields.');
        }

        $spoolModel->update($id, $data);

        return redirect()->to(base_url('spools'))->with('success', 'Spool updated successfully.');
    }

    public function delete(int $id): RedirectResponse
    {
        $spoolModel = new MaterialSpoolModel();
        $spool = $spoolModel->find($id);
        if (! is_array($spool)) {
            return redirect()->to(base_url('spools'))->with('error', 'Spool not found.');
        }

        $spoolModel->delete($id);

        return redirect()->to(base_url('spools'))->with('success', 'Spool deleted successfully.');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function getMaterials(): array
    {
        $materialModel = new MaterialModel();

        return $materialModel
            ->orderBy('brand', 'ASC')
            ->orderBy('product_name', 'ASC')
            ->findAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function getLocations(): array
    {
        $locationModel = new InventoryLocationModel();

        return $locationModel
            ->orderBy('name', 'ASC')
            ->findAll();
    }

    /**
     * @return array<string, int|string|null>|null
     */
    private function validateSpoolInput(): ?array
    {
        $materialId = (int) $this->request->getPost('material_id');
        $locationId = (int) $this->request->getPost('location_id');
        $status = strtoupper(trim((string) $this->request->getPost('status')));
        $notes = trim((string) $this->request->getPost('notes'));

        if ($materialId <= 0 || $locationId <= 0 || ! in_array($status, self::ALLOWED_STATUSES, true)) {
            return null;
        }

        return [
            'material_id' => $materialId,
            'location_id' => $locationId,
            'status' => $status,
            'notes' => $notes !== '' ? $notes : null,
        ];
    }
}
