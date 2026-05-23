<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class OrderItemModel extends Model
{
    protected $table            = 'order_items';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $createdField     = 'created_at';
    protected $updatedField     = 'updated_at';
    protected $dateFormat       = 'datetime';

    protected $allowedFields = [
        'order_id',
        'product_id',
        'external_product_id',
        'sku',
        'product_name',
        'quantity',
        'unit_price',
        'subtotal',
        'created_at',
        'updated_at',
    ];
}
