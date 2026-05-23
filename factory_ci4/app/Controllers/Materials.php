<?php

namespace App\Controllers;

use App\Models\Filament\MaterialSpoolModel;
use App\Models\InventoryBalanceModel;
use App\Models\InventoryLocationModel;
use App\Models\InventoryItemModel;
use App\Models\InventoryTransactionModel;
use App\Models\MaterialModel;

class Materials extends AdminBaseController
{
    private array $allowedRoles = ['admin', 'operator', 'warehouse'];

    public function index()
    {
        $this->ensureRoleAccess();

        $materials = $this->fetchMaterialsWithInventoryData();

        return view('materials/index', ['materials' => $materials]);
    }

    public function create()
    {
        $this->ensureRoleAccess();

        return view('materials/create', $this->buildFormData());
    }

    public function store()
    {
        $this->ensureRoleAccess();

        $rules = [
            'inventory_item_id' => 'required|integer',
            'location_code' => 'required|max_length[32]',
            'name' => 'required|min_length[2]|max_length[120]',
            'color_hex' => 'permit_empty|regex_match[/^#[0-9A-Fa-f]{6}$/]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', lang('App.materials_validation_error'));
        }

        $inventoryItemId = (int) $this->request->getPost('inventory_item_id');
        $locationCode = trim((string) $this->request->getPost('location_code'));

        $inventoryItemModel = new InventoryItemModel();
        $inventoryItem = $inventoryItemModel->find($inventoryItemId);
        if (! $inventoryItem || ! in_array(strtolower((string) $inventoryItem['category']), ['filament', 'resin'], true)) {
            return redirect()->back()->withInput()->with('error', lang('App.materials_inventory_item_invalid'));
        }

        $balanceModel = new InventoryBalanceModel();
        $balance = $balanceModel
            ->where('inventory_item_id', $inventoryItemId)
            ->where('location_code', $locationCode)
            ->first();

        if (! $balance || (float) $balance['quantity'] < 1.0) {
            return redirect()->back()->withInput()->with('error', lang('App.materials_not_enough_stock'));
        }

        $model = new MaterialModel();
        $spoolModel = new MaterialSpoolModel();
        $newData = [
            'name' => trim((string) $this->request->getPost('name')),
            'inventory_item_id' => $inventoryItemId,
            'brand' => trim((string) ($inventoryItem['brand'] ?? '')),
            'type' => trim((string) ($inventoryItem['type'] ?? '')),
            'category' => $this->mapInventoryCategoryToMaterial((string) $inventoryItem['category']),
            'color_name' => trim((string) $this->request->getPost('color_name')),
            'color_hex' => strtoupper((string) $this->request->getPost('color_hex')),
        ];

        $db = \Config\Database::connect();
        $db->transStart();

        $model->insert($newData);
        $materialId = (int) $model->getInsertID();
        $autoCreateSpool = (bool) $this->request->getPost('auto_create_spool');
        $selectedLocationId = (int) $this->request->getPost('location_id');
        $spoolCreated = false;

        if ($autoCreateSpool) {
            if ($selectedLocationId <= 0) {
                $db->transRollback();

                return redirect()->back()->withInput()->with('error', 'Please select a spool location.');
            }

            $spoolModel->insert([
                'material_id' => $materialId,
                'location_id' => $selectedLocationId,
                'status' => 'FULL',
                'opened_at' => date('Y-m-d H:i:s'),
            ]);
            $spoolCreated = true;
        }

        $newQty = (float) $balance['quantity'] - 1.0;
        $balanceModel->update((int) $balance['id'], [
            'quantity' => $newQty,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $transactionModel = new InventoryTransactionModel();
        $transactionModel->insert([
            'inventory_item_id' => $inventoryItemId,
            'location_code' => $locationCode,
            'direction' => 'out',
            'quantity' => 1,
            'reason' => 'used_for_printer',
            'note' => 'Material spool allocated: ' . $newData['name'],
            'created_by' => session()->get('user_id') ?: null,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        $db->transComplete();

        if (! $db->transStatus()) {
            return redirect()->back()->withInput()->with('error', 'Database transaction failed while creating material.');
        }

        log_event(
            'material',
            $materialId,
            'INFO',
            'material_created',
            lang('App.materials_event_created', ['name' => $newData['name'], 'color' => ($newData['color_hex'] ?: '-')]),
            [
                'old' => null,
                'new' => array_merge(['id' => $materialId, 'inventory_sku' => $inventoryItem['sku'] ?? null], $newData),
            ]
        );

        $successMessage = lang('App.materials_created');
        if ($autoCreateSpool) {
            $successMessage = $spoolCreated
                ? $successMessage . ' Spool auto-created successfully.'
                : $successMessage . ' Spool was not auto-created.';
        }

        return redirect()->to('/materials')->with('success', $successMessage);
    }

    public function edit($id)
    {
        $this->ensureRoleAccess();

        $model = new MaterialModel();
        $material = $model->find($id);

        if (! $material) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $data = $this->buildFormData();
        $data['material'] = $material;

        return view('materials/edit', $data);
    }

    public function update($id)
    {
        $this->ensureRoleAccess();

        $rules = [
            'inventory_item_id' => 'required|integer',
            'name' => 'required|min_length[2]|max_length[120]',
            'color_hex' => 'permit_empty|regex_match[/^#[0-9A-Fa-f]{6}$/]',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', lang('App.materials_validation_error'));
        }

        $model = new MaterialModel();
        $before = $model->find($id);

        if (! $before) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        $inventoryItemId = (int) $this->request->getPost('inventory_item_id');
        $inventoryItemModel = new InventoryItemModel();
        $inventoryItem = $inventoryItemModel->find($inventoryItemId);
        if (! $inventoryItem || ! in_array(strtolower((string) $inventoryItem['category']), ['filament', 'resin'], true)) {
            return redirect()->back()->withInput()->with('error', lang('App.materials_inventory_item_invalid'));
        }

        $newData = [
            'name' => trim((string) $this->request->getPost('name')),
            'inventory_item_id' => $inventoryItemId,
            'brand' => trim((string) ($inventoryItem['brand'] ?? '')),
            'type' => trim((string) ($inventoryItem['type'] ?? '')),
            'category' => $this->mapInventoryCategoryToMaterial((string) $inventoryItem['category']),
            'color_name' => trim((string) $this->request->getPost('color_name')),
            'color_hex' => strtoupper((string) $this->request->getPost('color_hex')),
        ];

        $model->update($id, $newData);

        log_event(
            'material',
            (int) $id,
            'INFO',
            'material_updated',
            lang('App.materials_event_updated', ['name' => $newData['name'], 'color' => ($newData['color_hex'] ?: '-')]),
            [
                'old' => $before,
                'new' => array_merge(['id' => (int) $id, 'inventory_sku' => $inventoryItem['sku'] ?? null], $newData),
            ]
        );

        return redirect()->to('/materials')->with('success', lang('App.materials_updated'));
    }

    public function delete($id)
    {
        $this->ensureRoleAccess();

        $model = new MaterialModel();
        $before = $model->find($id);

        if ($before) {
            $model->delete($id);

            log_event(
                'material',
                (int) $id,
                'WARN',
                'material_deleted',
                lang('App.materials_event_deleted', ['name' => (string) ($before['name'] ?? '-'), 'color' => (string) ($before['color_hex'] ?? '-')]),
                ['old' => $before, 'new' => null]
            );
        }

        return redirect()->to('/materials')->with('success', lang('App.materials_deleted'));
    }

    private function ensureRoleAccess(): void
    {
        if (! in_array((string) session()->get('role'), $this->allowedRoles, true)) {
            redirect()->to('/dashboard')->with('error', lang('App.materials_access_denied'))->send();
            exit;
        }
    }

    private function buildFormData(): array
    {
        $inventoryItemModel = new InventoryItemModel();
        $items = $inventoryItemModel
            ->whereIn('category', ['filament', 'resin'])
            ->orderBy('sku', 'ASC')
            ->findAll();

        $balanceModel = new InventoryBalanceModel();
        $balances = [];
        if (! empty($items)) {
            $itemIds = array_map(static fn(array $i): int => (int) $i['id'], $items);
            $balances = $balanceModel
                ->whereIn('inventory_item_id', $itemIds)
                ->orderBy('location_code', 'ASC')
                ->findAll();
        }

        return [
            'inventoryItems' => $items,
            'inventoryBalances' => $balances,
            'locations' => (new InventoryLocationModel())
                ->orderBy('name', 'ASC')
                ->findAll(),
        ];
    }

    private function fetchMaterialsWithInventoryData(): array
    {
        $model = new MaterialModel();

        return $model
            ->select('materials.*, inventory_items.sku AS inventory_sku')
            ->join('inventory_items', 'inventory_items.id = materials.inventory_item_id', 'left')
            ->orderBy('materials.id', 'DESC')
            ->findAll();
    }

    private function mapInventoryCategoryToMaterial(string $inventoryCategory): string
    {
        $normalized = strtolower(trim($inventoryCategory));

        return match ($normalized) {
            'filament' => 'Filament',
            'resin' => 'Műgyanta',
            'powder' => 'Por',
            default => 'Egyéb',
        };
    }
}
