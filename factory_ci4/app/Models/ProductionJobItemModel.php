<?php

namespace App\Models;

use CodeIgniter\Model;

class ProductionJobItemModel extends Model
{
    protected $table = 'production_job_items';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;

    protected $allowedFields = [
        'job_id',
        'order_item_id',
        'product_id',
        'quantity',
        'material_type',
        'color',
        'requires_ams',
        'bbox_x',
        'bbox_y',
        'bbox_z',
        'bbox_x_mm',
        'bbox_y_mm',
        'bbox_z_mm',
        'estimated_minutes',
        'status',
        'qc_status',
        'qc_notes',
        'qc_checked_at',
        'qc_checked_by',
        'qc_checked_by_name',
    ];
}
