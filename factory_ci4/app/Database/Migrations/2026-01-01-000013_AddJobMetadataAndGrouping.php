<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Report #3 transparency: assignment rationale, canonical bbox aliases, optional printer power.
 *
 * Note: 2026-01-01-000011 is already used by AddOrderItemIdToProductionJobItems.
 */
class AddJobMetadataAndGrouping extends Migration
{
    public function up(): void
    {
        if ($this->db->tableExists('production_jobs')) {
            $jobFields = $this->fieldNames('production_jobs');
            if (! in_array('assignment_rationale', $jobFields, true)) {
                $this->forge->addColumn('production_jobs', [
                    'assignment_rationale' => [
                        'type' => 'JSON',
                        'null' => true,
                    ],
                ]);
            }
            if (! in_array('order_id', $jobFields, true)) {
                $this->forge->addColumn('production_jobs', [
                    'order_id' => [
                        'type'       => 'BIGINT',
                        'constraint' => 20,
                        'unsigned'   => true,
                        'null'       => true,
                    ],
                ]);
            }
        }

        if ($this->db->tableExists('production_job_items')) {
            $itemFields = $this->fieldNames('production_job_items');
            foreach (['bbox_x', 'bbox_y', 'bbox_z'] as $col) {
                if (! in_array($col, $itemFields, true)) {
                    $this->forge->addColumn('production_job_items', [
                        $col => [
                            'type'       => 'DECIMAL',
                            'constraint' => '10,2',
                            'null'       => true,
                        ],
                    ]);
                }
            }

            $itemFieldsAfter = $this->fieldNames('production_job_items');
            if (in_array('bbox_x_mm', $itemFieldsAfter, true) && in_array('bbox_x', $itemFieldsAfter, true)) {
                $this->db->query(
                    'UPDATE ' . $this->db->protectIdentifiers($this->db->DBPrefix . 'production_job_items', true)
                    . ' SET ' . $this->db->protectIdentifiers('bbox_x', true) . ' = '
                    . $this->db->protectIdentifiers('bbox_x_mm', true)
                    . ' WHERE ' . $this->db->protectIdentifiers('bbox_x', true) . ' IS NULL'
                    . ' AND ' . $this->db->protectIdentifiers('bbox_x_mm', true) . ' IS NOT NULL'
                );
                $this->db->query(
                    'UPDATE ' . $this->db->protectIdentifiers($this->db->DBPrefix . 'production_job_items', true)
                    . ' SET ' . $this->db->protectIdentifiers('bbox_y', true) . ' = '
                    . $this->db->protectIdentifiers('bbox_y_mm', true)
                    . ' WHERE ' . $this->db->protectIdentifiers('bbox_y', true) . ' IS NULL'
                    . ' AND ' . $this->db->protectIdentifiers('bbox_y_mm', true) . ' IS NOT NULL'
                );
                $this->db->query(
                    'UPDATE ' . $this->db->protectIdentifiers($this->db->DBPrefix . 'production_job_items', true)
                    . ' SET ' . $this->db->protectIdentifiers('bbox_z', true) . ' = '
                    . $this->db->protectIdentifiers('bbox_z_mm', true)
                    . ' WHERE ' . $this->db->protectIdentifiers('bbox_z', true) . ' IS NULL'
                    . ' AND ' . $this->db->protectIdentifiers('bbox_z_mm', true) . ' IS NOT NULL'
                );
            }
        }

        if ($this->db->tableExists('printers')) {
            $printerFields = $this->fieldNames('printers');
            if (! in_array('nominal_power_watts', $printerFields, true)) {
                $this->forge->addColumn('printers', [
                    'nominal_power_watts' => [
                        'type'       => 'INT',
                        'constraint' => 11,
                        'unsigned'   => true,
                        'null'       => true,
                    ],
                ]);
            }
            if (! in_array('current_job_id', $printerFields, true)) {
                $this->forge->addColumn('printers', [
                    'current_job_id' => [
                        'type'       => 'BIGINT',
                        'constraint' => 20,
                        'unsigned'   => true,
                        'null'       => true,
                    ],
                ]);
            }
        }
    }

    public function down(): void
    {
        if ($this->db->tableExists('production_jobs')) {
            $jobFields = $this->fieldNames('production_jobs');
            if (in_array('assignment_rationale', $jobFields, true)) {
                $this->forge->dropColumn('production_jobs', 'assignment_rationale');
            }
        }

        if ($this->db->tableExists('production_job_items')) {
            $itemFields = $this->fieldNames('production_job_items');
            foreach (['bbox_x', 'bbox_y', 'bbox_z'] as $col) {
                if (in_array($col, $itemFields, true)) {
                    $this->forge->dropColumn('production_job_items', $col);
                }
            }
        }

        if ($this->db->tableExists('printers')) {
            $printerFields = $this->fieldNames('printers');
            if (in_array('nominal_power_watts', $printerFields, true)) {
                $this->forge->dropColumn('printers', 'nominal_power_watts');
            }
            if (in_array('current_job_id', $printerFields, true)) {
                $this->forge->dropColumn('printers', 'current_job_id');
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
