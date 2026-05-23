<?php

declare(strict_types=1);

namespace App\Models\Filament;

use CodeIgniter\Model;

class MaterialSpoolModel extends Model
{
    protected $table = 'material_spools';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useSoftDeletes = true;
    protected $protectFields = true;
    protected $allowedFields = [
        'material_id',
        'location_id',
        'status',
        'opened_at',
        'closed_at',
        'notes',
    ];

    protected bool $allowEmptyInserts = false;
    protected bool $updateOnlyChanged = true;

    protected $useTimestamps = false;
    protected $deletedField = 'deleted_at';
}
