<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * WooCommerce product / variation IDs must not be stored in product_id when that
 * column references local products.id. Keep WC reference here; product_id stays null or local FK.
 */
class AddExternalProductIdToOrderItems extends Migration
{
    public function up(): void
    {
        if (! $this->db->tableExists('order_items')) {
            return;
        }

        $fields = $this->db->getFieldData('order_items');
        $names = array_map(
            static fn (object $f): string => strtolower($f->name),
            $fields
        );

        if (in_array('external_product_id', $names, true)) {
            return;
        }

        $this->forge->addColumn('order_items', [
            'external_product_id' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'product_id',
            ],
        ]);
    }

    public function down(): void
    {
        if (! $this->db->tableExists('order_items')) {
            return;
        }

        $fields = $this->db->getFieldData('order_items');
        $names = array_map(
            static fn (object $f): string => strtolower($f->name),
            $fields
        );

        if (in_array('external_product_id', $names, true)) {
            $this->forge->dropColumn('order_items', 'external_product_id');
        }
    }
}
