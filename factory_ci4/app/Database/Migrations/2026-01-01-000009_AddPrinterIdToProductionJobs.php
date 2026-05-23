<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPrinterIdToProductionJobs extends Migration
{
    public function up(): void
    {
        if (! $this->db->tableExists('production_jobs') || ! $this->db->tableExists('printers')) {
            return;
        }

        $fields = $this->db->getFieldData('production_jobs');
        $fieldNames = array_map(
            static fn (object $field): string => strtolower($field->name),
            $fields
        );

        if (in_array('printer_id', $fieldNames, true)) {
            return;
        }

        $this->forge->addColumn('production_jobs', [
            'printer_id' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
                'null'       => true,
            ],
        ]);

        $prefix = $this->db->DBPrefix;
        $jobsTable = $this->db->escapeIdentifiers($prefix . 'production_jobs');
        $printersTable = $this->db->escapeIdentifiers($prefix . 'printers');
        $constraint = $this->db->escapeIdentifiers($prefix . 'production_jobs_printer_id_foreign');

        $this->db->query(
            "ALTER TABLE {$jobsTable} ADD CONSTRAINT {$constraint} FOREIGN KEY ({$this->db->escapeIdentifiers('printer_id')}) REFERENCES {$printersTable} ({$this->db->escapeIdentifiers('id')}) ON DELETE SET NULL ON UPDATE CASCADE"
        );
    }

    public function down(): void
    {
        if (! $this->db->tableExists('production_jobs')) {
            return;
        }

        $fields = $this->db->getFieldData('production_jobs');
        $fieldNames = array_map(
            static fn (object $field): string => strtolower($field->name),
            $fields
        );

        if (! in_array('printer_id', $fieldNames, true)) {
            return;
        }

        $prefix = $this->db->DBPrefix;
        $constraintName = $prefix . 'production_jobs_printer_id_foreign';

        $this->forge->dropForeignKey('production_jobs', $constraintName);
        $this->forge->dropColumn('production_jobs', 'printer_id');
    }
}
