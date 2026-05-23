<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class ProductSpecFileModel extends Model
{
    protected $table         = 'product_spec_files';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;

    protected $allowedFields = [
        'product_spec_id',
        'printer_model',
        'file_path',
    ];
}
