<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\InventoryBalanceModel;
use App\Models\InventoryItemModel;
use App\Models\InventoryLocationModel;
use App\Models\UserModel;

class Inventory extends AdminBaseController
{
    public function index(): string
    {
        $itemModel = new InventoryItemModel();

        $items = $itemModel
            ->select('inventory_items.*, COALESCE(SUM(inventory_balances.quantity), 0) AS total_quantity')
            ->join('inventory_balances', 'inventory_balances.inventory_item_id = inventory_items.id', 'left')
            ->groupBy('inventory_items.id')
            ->orderBy('inventory_items.id', 'DESC')
            ->findAll();

        return view('inventory/index', [
            'items' => $items,
        ]);
    }

    public function create(): string
    {
        return view('inventory/create');
    }

    public function store()
    {
        $rules = [
            'sku' => 'required|max_length[64]',
            'name' => 'required|max_length[190]',
            'category' => 'required|max_length[32]',
            'unit' => 'permit_empty|max_length[16]',
            'min_stock' => 'permit_empty|decimal',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', lang('App.inventory_validation_error'));
        }

        $model = new InventoryItemModel();
        $model->insert([
            'sku' => trim((string) $this->request->getPost('sku')),
            'name' => trim((string) $this->request->getPost('name')),
            'category' => trim((string) $this->request->getPost('category')),
            'unit' => trim((string) $this->request->getPost('unit')),
            'min_stock' => (float) ($this->request->getPost('min_stock') ?: 0),
            'is_active' => $this->request->getPost('is_active') ? 1 : 0,
        ]);

        return redirect()->to('/inventory')->with('success', lang('App.inventory_item_created'));
    }

    public function edit($id): string
    {
        $model = new InventoryItemModel();
        $item = $model->find((int) $id);

        if (! $item) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return view('inventory/edit', ['item' => $item]);
    }

    public function update($id)
    {
        $rules = [
            'sku' => 'required|max_length[64]',
            'name' => 'required|max_length[190]',
            'category' => 'required|max_length[32]',
            'unit' => 'permit_empty|max_length[16]',
            'min_stock' => 'permit_empty|decimal',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', lang('App.inventory_validation_error'));
        }

        $model = new InventoryItemModel();
        $model->update((int) $id, [
            'sku' => trim((string) $this->request->getPost('sku')),
            'name' => trim((string) $this->request->getPost('name')),
            'category' => trim((string) $this->request->getPost('category')),
            'unit' => trim((string) $this->request->getPost('unit')),
            'min_stock' => (float) ($this->request->getPost('min_stock') ?: 0),
            'is_active' => $this->request->getPost('is_active') ? 1 : 0,
        ]);

        return redirect()->to('/inventory')->with('success', lang('App.inventory_item_updated'));
    }

    public function delete($id)
    {
        $model = new InventoryItemModel();
        $model->delete((int) $id);

        return redirect()->to('/inventory')->with('success', lang('App.inventory_item_deleted'));
    }

    public function locations(): string
    {
        $locationModel = new InventoryLocationModel();
        $locations = $locationModel
            ->select('inventory_locations.*, users.name AS user_name, users.email AS user_email')
            ->join('users', 'users.id = inventory_locations.user_id', 'left')
            ->orderBy('inventory_locations.id', 'DESC')
            ->findAll();

        return view('inventory_locations/index', ['locations' => $locations]);
    }

    public function locationCreate(): string
    {
        $userModel = new UserModel();

        return view('inventory_locations/form', [
            'location' => null,
            'users' => $userModel->orderBy('name', 'ASC')->findAll(),
            'authUserId' => $this->getAuthenticatedUserId(),
            'isEdit' => false,
        ]);
    }

    public function locationStore()
    {
        $rules = [
            'name' => 'required|max_length[128]',
            'address' => 'permit_empty|max_length[255]',
            'notes' => 'permit_empty|max_length[1000]',
            'user_id' => 'permit_empty|integer',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', lang('App.inventory_location_validation_error'));
        }

        $postedUserId = (int) $this->request->getPost('user_id');
        $resolvedUserId = $postedUserId > 0 ? $postedUserId : $this->getAuthenticatedUserId();

        $model = new InventoryLocationModel();
        $model->insert([
            'name' => trim((string) $this->request->getPost('name')),
            'address' => trim((string) $this->request->getPost('address')) ?: null,
            'notes' => trim((string) $this->request->getPost('notes')) ?: null,
            'user_id' => $resolvedUserId,
        ]);

        return redirect()->to('/inventory-locations')->with('success', lang('App.inventory_location_created'));
    }

    public function locationEdit($id): string
    {
        $model = new InventoryLocationModel();
        $location = $model->find((int) $id);
        $userModel = new UserModel();

        if (! $location) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }

        return view('inventory_locations/form', [
            'location' => $location,
            'users' => $userModel->orderBy('name', 'ASC')->findAll(),
            'authUserId' => $this->getAuthenticatedUserId(),
            'isEdit' => true,
        ]);
    }

    public function locationUpdate($id)
    {
        $rules = [
            'name' => 'required|max_length[128]',
            'address' => 'permit_empty|max_length[255]',
            'notes' => 'permit_empty|max_length[1000]',
            'user_id' => 'permit_empty|integer',
        ];

        if (! $this->validate($rules)) {
            return redirect()->back()->withInput()->with('error', lang('App.inventory_location_validation_error'));
        }

        $model = new InventoryLocationModel();
        $model->update((int) $id, [
            'name' => trim((string) $this->request->getPost('name')),
            'address' => trim((string) $this->request->getPost('address')) ?: null,
            'notes' => trim((string) $this->request->getPost('notes')) ?: null,
            'user_id' => (int) $this->request->getPost('user_id') > 0
                ? (int) $this->request->getPost('user_id')
                : $this->getAuthenticatedUserId(),
        ]);

        return redirect()->to('/inventory-locations')->with('success', lang('App.inventory_location_updated'));
    }

    public function locationDelete($id)
    {
        $model = new InventoryLocationModel();
        $model->delete((int) $id);

        return redirect()->to('/inventory-locations')->with('success', lang('App.inventory_location_deleted'));
    }

    private function getAuthenticatedUserId(): ?int
    {
        if (function_exists('auth')) {
            $auth = auth();
            if ($auth !== null && method_exists($auth, 'id')) {
                $authId = $auth->id();
                if (is_int($authId) && $authId > 0) {
                    return $authId;
                }
            }
        }

        $sessionUserId = session()->get('user_id');
        if (is_numeric($sessionUserId) && (int) $sessionUserId > 0) {
            return (int) $sessionUserId;
        }

        return null;
    }
}