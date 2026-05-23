<?php

declare(strict_types=1);

namespace App\Models;

use CodeIgniter\Model;

class ProductionJobModel extends Model
{
    protected $table = 'production_jobs';
    protected $primaryKey = 'id';
    protected $returnType = 'array';
    protected $useTimestamps = true;

    protected $allowedFields = [
        'order_id',
        'printer_id',
        'status',
        'scheduled_at',
        'started_at',
        'finished_at',
        'estimated_minutes',
        'actual_minutes',
        'priority',
        'assignment_rationale',
        'created_at',
        'updated_at',
    ];

    protected array $casts = [
        // Nullable: row may exist before JobAssigner writes rationale; find() must not throw.
        'assignment_rationale' => '?json-array',
    ];
}
