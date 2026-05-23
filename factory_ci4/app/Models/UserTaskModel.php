<?php

namespace App\Models;

use CodeIgniter\Model;

class UserTaskModel extends Model
{
    protected $table = 'user_tasks';
    protected $primaryKey = 'id';
    protected $returnType = 'array';

    protected $allowedFields = [
        'user_id',
        'title',
        'priority',
        'status',
        'created_at',
    ];

    protected $useTimestamps = false;
}
