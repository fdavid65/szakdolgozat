<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class ProductSpecModel extends Model
{
    protected $table          = 'product_specs';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useTimestamps  = true;
    protected $createdField   = 'created_at';
    protected $updatedField   = 'updated_at';

    protected $allowedFields = [
        'product_id',
        'ams',
        'required_material_type',
        'estimated_time',
        'estimated_filament',
        'size_x',
        'size_y',
        'size_z',
    ];
}
