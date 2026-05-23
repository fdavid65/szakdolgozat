<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddInternalIdToOrders extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('orders', [
            'internal_id' => [
                'type' => 'VARCHAR',
                'constraint' => 20,
                'null' => true,
                'after' => 'id',
            ],
        ]);

        $this->forge->addUniqueKey('internal_id');
        $this->forge->processIndexes('orders');
    }

    public function down(): void
    {
        $this->forge->dropColumn('orders', 'internal_id');
    }
}
