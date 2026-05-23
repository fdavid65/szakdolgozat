<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddProductionJobItemWorkflowColumns extends Migration
{
    public function up(): void
    {
        if (! $this->db->tableExists('production_job_items')) {
            return;
        }

        $fields = $this->db->getFieldData('production_job_items');
        $fieldNames = array_map(
            static fn (object $field): string => strtolower($field->name),
            $fields
        );

        $hasField = static fn (string $name): bool => in_array(strtolower($name), $fieldNames, true);

        $columns = [];

        if (! $hasField('material_type')) {
            $columns['material_type'] = [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ];
        }

        if (! $hasField('color')) {
            $columns['color'] = [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ];
        }

        if (! $hasField('requires_ams')) {
            $columns['requires_ams'] = [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'unsigned'   => true,
                'default'    => 0,
            ];
        }

        if (! $hasField('bbox_x_mm')) {
            $columns['bbox_x_mm'] = [
                'type'       => 'DECIMAL',
                'constraint' => '10,2',
                'null'       => true,
            ];
        }

        if (! $hasField('bbox_y_mm')) {
            $columns['bbox_y_mm'] = [
                'type'       => 'DECIMAL',
                'constraint' => '10,2',
                'null'       => true,
            ];
        }

        if (! $hasField('bbox_z_mm')) {
            $columns['bbox_z_mm'] = [
                'type'       => 'DECIMAL',
                'constraint' => '10,2',
                'null'       => true,
            ];
        }

        if (! $hasField('estimated_minutes')) {
            $columns['estimated_minutes'] = [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ];
        }

        if (! $hasField('status')) {
            $columns['status'] = [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'default'    => 'PENDING',
            ];
        }

        if (! $hasField('qc_status')) {
            $columns['qc_status'] = [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
            ];
        }

        if (! $hasField('qc_notes')) {
            $columns['qc_notes'] = [
                'type' => 'TEXT',
                'null' => true,
            ];
        }

        if (! $hasField('qc_checked_at')) {
            $columns['qc_checked_at'] = [
                'type' => 'DATETIME',
                'null' => true,
            ];
        }

        if (! $hasField('qc_checked_by')) {
            $columns['qc_checked_by'] = [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
                'null'       => true,
            ];
        }

        if (! $hasField('qc_checked_by_name')) {
            $columns['qc_checked_by_name'] = [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ];
        }

        if ($columns === []) {
            return;
        }

        $this->forge->addColumn('production_job_items', $columns);
    }

    public function down(): void
    {
        if (! $this->db->tableExists('production_job_items')) {
            return;
        }

        $drop = [
            'material_type',
            'color',
            'requires_ams',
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

        foreach ($drop as $column) {
            if (! $this->db->fieldExists($column, 'production_job_items')) {
                continue;
            }

            $this->forge->dropColumn('production_job_items', $column);
        }
    }
}
