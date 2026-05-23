<?php

namespace App\Models;

use CodeIgniter\Model;

class PrinterMaterialSlotModel extends Model
{
    protected $table = 'printer_material_slots';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = false;

    protected $allowedFields = [
        'printer_id',
        'slot_no',
        'material_id',
        'remaining_g',
        'updated_at',
    ];
}
