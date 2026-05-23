<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class RemoveFailuresTable extends Migration
{
    public function up(): void
    {
        if ($this->db->tableExists('production_failures')) {
            $this->forge->dropTable('production_failures', true);
        }
    }

    public function down(): void
    {
    }
}
