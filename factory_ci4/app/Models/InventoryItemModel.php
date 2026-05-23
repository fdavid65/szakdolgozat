<?php

namespace App\Models;

use CodeIgniter\Model;

class InventoryItemModel extends Model
{
    protected $table = 'inventory_items';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    protected $allowedFields = [
        'sku',
        'name',
        'category',
        'unit',
        'min_stock',
        'is_active',
        'brand',
        'type',
        'created_at',
        'updated_at',
    ];
}
