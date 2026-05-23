<?php

namespace App\Models;

use CodeIgniter\Model;

class PrinterCameraModel extends Model
{
    protected $table = 'cameras';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = true;

    protected $allowedFields = [
        'name',
        'stream_url',
        'ip',
        'username',
        'password',
        'is_enabled',
        'location_id',
        'printer_id',
        'type',
    ];

    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
    protected $useSoftDeletes = true;
    protected $deletedField = 'deleted_at';
}
