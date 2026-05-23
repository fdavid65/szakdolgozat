<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Align legacy DBs with ProductionJobModel: scheduling, estimates, timestamps.
 */
class AddProductionJobSchedulingColumns extends Migration
{
    public function up(): void
    {
        if (! $this->db->tableExists('production_jobs')) {
            return;
        }

        $fields = $this->fieldNames('production_jobs');

        if (! in_array('scheduled_at', $fields, true)) {
            $this->forge->addColumn('production_jobs', [
                'scheduled_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $fields = $this->fieldNames('production_jobs');
        }

        if (! in_array('estimated_minutes', $fields, true)) {
            $this->forge->addColumn('production_jobs', [
                'estimated_minutes' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
            ]);
            $fields = $this->fieldNames('production_jobs');
        }

        if (! in_array('actual_minutes', $fields, true)) {
            $this->forge->addColumn('production_jobs', [
                'actual_minutes' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                    'null'       => true,
                ],
            ]);
            $fields = $this->fieldNames('production_jobs');
        }

        if (! in_array('priority', $fields, true)) {
            $this->forge->addColumn('production_jobs', [
                'priority' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'default'    => 0,
                ],
            ]);
            $fields = $this->fieldNames('production_jobs');
        }

        if (! in_array('created_at', $fields, true)) {
            $this->forge->addColumn('production_jobs', [
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $fields = $this->fieldNames('production_jobs');
        }

        if (! in_array('updated_at', $fields, true)) {
            $this->forge->addColumn('production_jobs', [
                'updated_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
        }
    }

    public function down(): void
    {
        if (! $this->db->tableExists('production_jobs')) {
            return;
        }

        $fields = $this->fieldNames('production_jobs');
        foreach (['updated_at', 'created_at', 'priority', 'actual_minutes', 'estimated_minutes', 'scheduled_at'] as $col) {
            if (in_array($col, $fields, true)) {
                $this->forge->dropColumn('production_jobs', $col);
                $fields = $this->fieldNames('production_jobs');
            }
        }
    }

    /**
     * @return list<string>
     */
    private function fieldNames(string $table): array
    {
        if (! $this->db->tableExists($table)) {
            return [];
        }

        $fields = $this->db->getFieldData($table);

        return array_map(
            static fn (object $field): string => strtolower((string) $field->name),
            $fields
        );
    }
}
