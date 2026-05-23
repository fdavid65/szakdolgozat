<?php

namespace App\Models;

use CodeIgniter\Model;

class InventoryTransactionModel extends Model
{
    protected $table = 'inventory_transactions';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    protected $allowedFields = [
        'inventory_id',
        'material_spool_id',
        'type',
        'quantity',
        'notes',
        'created_at',
    ];
}
