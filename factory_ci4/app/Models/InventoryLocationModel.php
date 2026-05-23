<?php

namespace App\Models;

use CodeIgniter\Model;

class InventoryLocationModel extends Model
{
    protected $table = 'inventory_locations';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
    protected $useSoftDeletes = true;
    protected $deletedField = 'deleted_at';

    protected $allowedFields = [
        'name',
        'address',
        'user_id',
        'notes',
    ];
}
