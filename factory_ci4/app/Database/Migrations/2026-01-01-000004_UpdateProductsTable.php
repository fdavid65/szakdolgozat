<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class UpdateProductsTable extends Migration
{
    public function up(): void
    {
        if (! $this->db->tableExists('products')) {
            $this->forge->addField([
                'id' => [
                    'type' => 'BIGINT',
                    'constraint' => 20,
                    'unsigned' => true,
                    'auto_increment' => true,
                ],
                'external_id' => [
                    'type' => 'BIGINT',
                    'constraint' => 20,
                    'unsigned' => true,
                ],
                'sku' => [
                    'type' => 'VARCHAR',
                    'constraint' => 64,
                    'null' => true,
                ],
                'name' => [
                    'type' => 'VARCHAR',
                    'constraint' => 255,
                ],
                'price' => [
                    'type' => 'DECIMAL',
                    'constraint' => '12,2',
                    'default' => 0,
                ],
                'image_url' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'description' => [
                    'type' => 'TEXT',
                    'null' => true,
                ],
                'status' => [
                    'type' => 'VARCHAR',
                    'constraint' => 32,
                    'default' => 'publish',
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
                'updated_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
                'deleted_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('external_id');
            $this->forge->createTable('products', true);

            return;
        }

        $fields = $this->db->getFieldData('products');
        $fieldNames = array_map(static fn (object $field): string => strtolower($field->name), $fields);
        $hasField = static fn (string $fieldName): bool => in_array(strtolower($fieldName), $fieldNames, true);

        $columnsToAdd = [];
        if (! $hasField('external_id')) {
            $columnsToAdd['external_id'] = [
                'type' => 'BIGINT',
                'constraint' => 20,
                'unsigned' => true,
                'null' => true,
                'after' => 'id',
            ];
        }
        if (! $hasField('sku')) {
            $columnsToAdd['sku'] = [
                'type' => 'VARCHAR',
                'constraint' => 64,
                'null' => true,
            ];
        }
        if (! $hasField('price')) {
            $columnsToAdd['price'] = [
                'type' => 'DECIMAL',
                'constraint' => '12,2',
                'default' => 0,
            ];
        }
        if (! $hasField('image_url')) {
            $columnsToAdd['image_url'] = [
                'type' => 'TEXT',
                'null' => true,
            ];
        }
        if (! $hasField('description')) {
            $columnsToAdd['description'] = [
                'type' => 'TEXT',
                'null' => true,
            ];
        }
        if (! $hasField('status')) {
            $columnsToAdd['status'] = [
                'type' => 'VARCHAR',
                'constraint' => 32,
                'default' => 'publish',
            ];
        }
        if (! $hasField('deleted_at')) {
            $columnsToAdd['deleted_at'] = [
                'type' => 'DATETIME',
                'null' => true,
            ];
        }

        if ($columnsToAdd !== []) {
            $this->forge->addColumn('products', $columnsToAdd);
        }

        $this->db->query("ALTER TABLE `products` MODIFY `name` VARCHAR(255) NOT NULL");
        $this->db->query("ALTER TABLE `products` MODIFY `sku` VARCHAR(64) NULL");
        $this->db->query("ALTER TABLE `products` MODIFY `status` VARCHAR(32) NOT NULL DEFAULT 'publish'");
        $this->db->query("ALTER TABLE `products` MODIFY `price` DECIMAL(12,2) NOT NULL DEFAULT 0.00");

        $indexExists = $this->db->query("SHOW INDEX FROM `products` WHERE Key_name = 'products_external_id_unique'")->getResultArray();
        if ($indexExists === []) {
            $this->forge->addUniqueKey('external_id', 'products_external_id_unique');
            $this->forge->processIndexes('products');
        }
    }

    public function down(): void
    {
        if (! $this->db->tableExists('products')) {
            return;
        }

        $existingColumns = array_map(
            static fn (object $field): string => strtolower($field->name),
            $this->db->getFieldData('products')
        );

        foreach (['deleted_at', 'status', 'description', 'image_url', 'price'] as $column) {
            if (in_array($column, $existingColumns, true)) {
                $this->forge->dropColumn('products', $column);
            }
        }
    }
}
