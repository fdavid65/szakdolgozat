<?php

namespace App\Models;

use CodeIgniter\Model;

class InventoryBalanceModel extends Model
{
    protected $table = 'inventory_balances';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    protected $allowedFields = [
        'inventory_item_id',
        'location_code',
        'quantity',
        'updated_at',
    ];
}
