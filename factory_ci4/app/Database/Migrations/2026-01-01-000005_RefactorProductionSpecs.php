<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class RefactorProductionSpecs extends Migration
{
    public function up(): void
    {
        if ($this->db->tableExists('product_spec_files')) {
            $this->db->query('ALTER TABLE `product_spec_files` DROP FOREIGN KEY `product_spec_files_printer_id_foreign`');
            $this->db->query('ALTER TABLE `product_spec_files` DROP COLUMN `printer_id`');
            $this->forge->addColumn('product_spec_files', [
                'printer_model' => [
                    'type' => 'VARCHAR',
                    'constraint' => 100,
                    'null' => false,
                    'after' => 'product_spec_id',
                ],
            ]);
        }

        if ($this->db->tableExists('product_specs')) {
            $fieldNames = array_map(
                static fn (object $field): string => strtolower($field->name),
                $this->db->getFieldData('product_specs')
            );

            if (! in_array('required_material_type', $fieldNames, true)) {
                $this->forge->addColumn('product_specs', [
                    'required_material_type' => [
                        'type' => 'VARCHAR',
                        'constraint' => 50,
                        'null' => true,
                        'after' => 'ams',
                    ],
                ]);
            }
        }

        if ($this->db->tableExists('product_spec_materials')) {
            $this->forge->dropTable('product_spec_materials', true);
        }
    }

    public function down(): void
    {
        if ($this->db->tableExists('product_specs')) {
            $fieldNames = array_map(
                static fn (object $field): string => strtolower($field->name),
                $this->db->getFieldData('product_specs')
            );
            if (in_array('required_material_type', $fieldNames, true)) {
                $this->forge->dropColumn('product_specs', 'required_material_type');
            }
        }

        if ($this->db->tableExists('product_spec_files')) {
            $fieldNames = array_map(
                static fn (object $field): string => strtolower($field->name),
                $this->db->getFieldData('product_spec_files')
            );
            if (in_array('printer_model', $fieldNames, true)) {
                $this->forge->dropColumn('product_spec_files', 'printer_model');
            }

            if (! in_array('printer_id', $fieldNames, true)) {
                $this->forge->addColumn('product_spec_files', [
                    'printer_id' => [
                        'type' => 'BIGINT',
                        'constraint' => 20,
                        'unsigned' => true,
                        'null' => true,
                        'after' => 'product_spec_id',
                    ],
                ]);
            }
        }

        if (! $this->db->tableExists('product_spec_materials')) {
            $this->forge->addField([
                'id' => [
                    'type' => 'BIGINT',
                    'constraint' => 20,
                    'unsigned' => true,
                    'auto_increment' => true,
                ],
                'product_spec_id' => [
                    'type' => 'BIGINT',
                    'constraint' => 20,
                    'unsigned' => true,
                ],
                'material_id' => [
                    'type' => 'BIGINT',
                    'constraint' => 20,
                    'unsigned' => true,
                ],
                'slot_number' => [
                    'type' => 'INT',
                    'constraint' => 11,
                    'unsigned' => true,
                ],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('product_spec_id');
            $this->forge->addKey('material_id');
            $this->forge->createTable('product_spec_materials', true);
        }
    }
}
