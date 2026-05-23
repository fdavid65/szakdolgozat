<?php

namespace App\Models;

use CodeIgniter\Model;

class ProductProductionSpecModel extends Model
{
    protected $table = 'product_production_specs';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;

    protected $allowedFields = [
        'product_id',
        'status',
        'printer_class',
        'bbox_x_mm',
        'bbox_y_mm',
        'bbox_z_mm',
        'material_type',
        'color',
        'filament_required_g',
        'requires_ams',
        'estimated_minutes',
        'stl_url',
        'gcode_url',
        'project_3mf_path',
        'qc_required',
        'packing_time_minutes',
        'assembly_time_minutes',
        'updated_by',
        'updated_at',
        'created_at',
    ];
}
