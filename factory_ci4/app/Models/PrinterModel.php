<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class PrinterModel extends Model
{
    protected $table = 'printers';
    protected $primaryKey = 'id';

    protected $allowedFields = [
        'name',
        'printer_model',
        'ip_address',
        'access_code',
        'mqtt_port',
        'network_serial',
        'has_ams',
        'nozzle_diameter_mm',
        'build_x_mm',
        'build_y_mm',
        'build_z_mm',
        'nominal_power_watts',
        'status',
        'current_job_id',
    ];

    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
    protected $useSoftDeletes = true;
    protected $deletedField = 'deleted_at';
}