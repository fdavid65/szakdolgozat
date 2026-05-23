<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class ProductSpecMaterialModel extends Model
{
    protected $table         = 'product_spec_materials';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;

    protected $allowedFields = [
        'product_spec_id',
        'material_id',
        'slot_number',
    ];
}
