<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class ProductModel extends Model
{
    protected $table          = 'products';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useTimestamps  = true;
    protected $useSoftDeletes = true;
    protected $deletedField   = 'deleted_at';
    protected $dateFormat     = 'datetime';

    protected $allowedFields = [
        'external_id',
        'sku',
        'name',
        'price',
        'image_url',
        'description',
        'status',
        'created_at',
        'updated_at',
        'deleted_at',
    ];
}
