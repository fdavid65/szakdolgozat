<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Filament\InventoryLocationModel;
use App\Models\Filament\MaterialModel;
use App\Models\Filament\MaterialSpoolModel;

class FilamentService
{
    private const STATUS_SEALED = 'SEALED';
    private const STATUS_OPENED = 'OPENED';
    private const STATUS_EMPTY = 'EMPTY';

    private const ALLOWED_TRANSITIONS = [
        self::STATUS_SEALED => [self::STATUS_OPENED],
        self::STATUS_OPENED => [self::STATUS_EMPTY],
        self::STATUS_EMPTY => [],
    ];

    public function __construct(
        private readonly MaterialModel $materialModel = new MaterialModel(),
        private readonly MaterialSpoolModel $spoolModel = new MaterialSpoolModel(),
        private readonly InventoryLocationModel $locationModel = new InventoryLocationModel()
    ) {
    }

    public function getAllMaterials(): array
    {
        return $this->materialModel->orderBy('id', 'DESC')->findAll();
    }

    public function createMaterial(array $data): ?array
    {
        $insertData = [
            'brand' => trim((string) ($data['brand'] ?? '')),
            'product_name' => trim((string) ($data['product_name'] ?? '')),
            'type' => strtoupper(trim((string) ($data['type'] ?? ''))),
            'weight_grams' => (int) ($data['weight_grams'] ?? 0),
            'color_name' => isset($data['color_name']) ? trim((string) $data['color_name']) : null,
            'color_hex' => isset($data['color_hex']) ? trim((string) $data['color_hex']) : null,
        ];

        if (! $this->materialModel->insert($insertData)) {
            return null;
        }

        return $this->materialModel->find((int) $this->materialModel->getInsertID());
    }

    public function createSpool(int $materialId, int $locationId): ?array
    {
        if ($this->materialModel->find($materialId) === null) {
            return null;
        }

        if ($this->locationModel->find($locationId) === null) {
            return null;
        }

        $insertData = [
            'material_id' => $materialId,
            'location_id' => $locationId,
            'status' => self::STATUS_SEALED,
            'opened_at' => null,
            'closed_at' => null,
            'notes' => null,
        ];

        if (! $this->spoolModel->insert($insertData)) {
            return null;
        }

        return $this->spoolModel->find((int) $this->spoolModel->getInsertID());
    }

    public function updateSpoolStatus(int $spoolId, string $newStatus): array
    {
        $spool = $this->spoolModel->find($spoolId);
        if (! is_array($spool)) {
            return ['ok' => false, 'error' => 'spool_not_found'];
        }

        $newStatus = strtoupper(trim($newStatus));
        if (! isset(self::ALLOWED_TRANSITIONS[$newStatus])) {
            return ['ok' => false, 'error' => 'invalid_status'];
        }

        $currentStatus = strtoupper((string) ($spool['status'] ?? ''));
        if (! in_array($newStatus, self::ALLOWED_TRANSITIONS[$currentStatus] ?? [], true)) {
            return ['ok' => false, 'error' => 'invalid_transition'];
        }

        $updateData = ['status' => $newStatus];

        if ($newStatus === self::STATUS_OPENED && empty($spool['opened_at'])) {
            $updateData['opened_at'] = date('Y-m-d H:i:s');
        }

        if ($newStatus === self::STATUS_EMPTY) {
            if (empty($spool['opened_at'])) {
                $updateData['opened_at'] = date('Y-m-d H:i:s');
            }
            $updateData['closed_at'] = date('Y-m-d H:i:s');
        }

        $this->spoolModel->update($spoolId, $updateData);

        return [
            'ok' => true,
            'data' => $this->spoolModel->find($spoolId),
        ];
    }

    public function getAllSpools(): array
    {
        return $this->spoolModel
            ->select('material_spools.*, materials.product_name, materials.brand, inventory_locations.name AS location_name')
            ->join('materials', 'materials.id = material_spools.material_id', 'left')
            ->join('inventory_locations', 'inventory_locations.id = material_spools.location_id', 'left')
            ->orderBy('material_spools.id', 'DESC')
            ->findAll();
    }

    public function getAllLocations(): array
    {
        return $this->locationModel->orderBy('id', 'DESC')->findAll();
    }
}
