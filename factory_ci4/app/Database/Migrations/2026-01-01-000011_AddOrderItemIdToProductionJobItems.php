<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddOrderItemIdToProductionJobItems extends Migration
{
    public function up(): void
    {
        if (! $this->db->tableExists('production_job_items') || ! $this->db->tableExists('order_items')) {
            return;
        }

        $fields = $this->db->getFieldData('production_job_items');
        $fieldNames = array_map(
            static fn (object $field): string => strtolower($field->name),
            $fields
        );

        if (in_array('order_item_id', $fieldNames, true)) {
            return;
        }

        $this->forge->addColumn('production_job_items', [
            'order_item_id' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
                'null'       => true,
            ],
        ]);

        $prefix = $this->db->DBPrefix;
        $itemsTable = $this->db->escapeIdentifiers($prefix . 'production_job_items');
        $orderItemsTable = $this->db->escapeIdentifiers($prefix . 'order_items');
        $constraint = $this->db->escapeIdentifiers($prefix . 'production_job_items_order_item_id_foreign');

        $this->db->query(
            "ALTER TABLE {$itemsTable} ADD CONSTRAINT {$constraint} FOREIGN KEY ({$this->db->escapeIdentifiers('order_item_id')}) REFERENCES {$orderItemsTable} ({$this->db->escapeIdentifiers('id')}) ON DELETE CASCADE ON UPDATE SET NULL"
        );
    }

    public function down(): void
    {
        if (! $this->db->tableExists('production_job_items')) {
            return;
        }

        $fields = $this->db->getFieldData('production_job_items');
        $fieldNames = array_map(
            static fn (object $field): string => strtolower($field->name),
            $fields
        );

        if (! in_array('order_item_id', $fieldNames, true)) {
            return;
        }

        $prefix = $this->db->DBPrefix;
        $constraintName = $prefix . 'production_job_items_order_item_id_foreign';

        $this->forge->dropForeignKey('production_job_items', $constraintName);
        $this->forge->dropColumn('production_job_items', 'order_item_id');
    }
}
