<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class InventoryAndMaterialsSeeder extends Seeder
{
    public function run()
    {
        $db = $this->db;

        // 1) Inventory locations
        $locations = [
            ['code' => 'RACK-A1', 'name' => 'Fő raktár - polc A1', 'created_at' => date('Y-m-d H:i:s')],
            ['code' => 'RACK-A2', 'name' => 'Fő raktár - polc A2', 'created_at' => date('Y-m-d H:i:s')],
            ['code' => 'RACK-B1', 'name' => 'Fő raktár - polc B1', 'created_at' => date('Y-m-d H:i:s')],
        ];

        foreach ($locations as $loc) {
            $exists = $db->table('inventory_locations')
                ->where('code', $loc['code'])
                ->countAllResults();

            if ($exists === 0) {
                $db->table('inventory_locations')->insert($loc);
            }
        }

        // 2) Inventory items (generic stock items)
        $items = [
            [
                'sku'       => 'FIL-PLA-1KG-WHT',
                'name'      => 'PLA 1kg White',
                'category'  => 'filament',
                'unit'      => 'spool',
                'min_stock' => 2,
                'is_active' => 1,
                'brand'     => 'GenericPLA',
                'type'      => 'PLA',
            ],
            [
                'sku'       => 'FIL-PLA-1KG-BLK',
                'name'      => 'PLA 1kg Black',
                'category'  => 'filament',
                'unit'      => 'spool',
                'min_stock' => 2,
                'is_active' => 1,
                'brand'     => 'GenericPLA',
                'type'      => 'PLA',
            ],
            [
                'sku'       => 'RESIN-1L-GRAY',
                'name'      => 'Resin 1L Gray',
                'category'  => 'resin',
                'unit'      => 'bottle',
                'min_stock' => 1,
                'is_active' => 1,
                'brand'     => 'GenericResin',
                'type'      => 'Standard',
            ],
            [
                'sku'       => 'SPARE-NOZZLE-04',
                'name'      => 'Spare nozzle 0.4mm',
                'category'  => 'spare_part',
                'unit'      => 'pcs',
                'min_stock' => 4,
                'is_active' => 1,
                'brand'     => 'Bambu',
                'type'      => 'Nozzle',
            ],
        ];

        $itemIdsBySku = [];

        foreach ($items as $item) {
            $row = $db->table('inventory_items')->where('sku', $item['sku'])->get()->getFirstRow('array');
            if (! $row) {
                $item['created_at'] = date('Y-m-d H:i:s');
                $item['updated_at'] = date('Y-m-d H:i:s');
                $db->table('inventory_items')->insert($item);
                $itemId = (int) $db->insertID();
            } else {
                $itemId = (int) $row['id'];
            }

            $itemIdsBySku[$item['sku']] = $itemId;
        }

        // 3) Inventory balances (how many units per location)
        $balances = [
            // PLA white: 5 tekercs A1, 3 tekercs A2
            ['sku' => 'FIL-PLA-1KG-WHT', 'location_code' => 'RACK-A1', 'quantity' => 5.0],
            ['sku' => 'FIL-PLA-1KG-WHT', 'location_code' => 'RACK-A2', 'quantity' => 3.0],

            // PLA black: 4 tekercs B1
            ['sku' => 'FIL-PLA-1KG-BLK', 'location_code' => 'RACK-B1', 'quantity' => 4.0],

            // Resin: 2 üveg A2
            ['sku' => 'RESIN-1L-GRAY', 'location_code' => 'RACK-A2', 'quantity' => 2.0],

            // Nozzle: 10 db A1
            ['sku' => 'SPARE-NOZZLE-04', 'location_code' => 'RACK-A1', 'quantity' => 10.0],
        ];

        foreach ($balances as $b) {
            $sku = $b['sku'];
            if (! isset($itemIdsBySku[$sku])) {
                continue;
            }

            $itemId = $itemIdsBySku[$sku];

            $row = $db->table('inventory_balances')
                ->where('inventory_item_id', $itemId)
                ->where('location_code', $b['location_code'])
                ->get()
                ->getFirstRow('array');

            if (! $row) {
                $db->table('inventory_balances')->insert([
                    'inventory_item_id' => $itemId,
                    'location_code'     => $b['location_code'],
                    'quantity'          => $b['quantity'],
                    'updated_at'        => date('Y-m-d H:i:s'),
                ]);
            } else {
                // ha már van, ne rontsuk el: hagyjuk meg a meglévőt
            }
        }

        // 4) Materials ( konkrét spool / resin "alapanyag" )
        // Itt direkt csak filament / resin kategóriájú inventory_item-ekből hozunk létre példákat.

        $materials = [
            [
                'sku'        => 'FIL-PLA-1KG-WHT',
                'name'       => 'PLA White #1',
                'color_name' => 'White',
                'color_hex'  => '#FFFFFF',
                'location'   => 'RACK-A1',
            ],
            [
                'sku'        => 'FIL-PLA-1KG-BLK',
                'name'       => 'PLA Black #1',
                'color_name' => 'Black',
                'color_hex'  => '#000000',
                'location'   => 'RACK-B1',
            ],
            [
                'sku'        => 'RESIN-1L-GRAY',
                'name'       => 'Resin Gray #1',
                'color_name' => 'Gray',
                'color_hex'  => '#888888',
                'location'   => 'RACK-A2',
            ],
        ];

        foreach ($materials as $m) {
            $sku = $m['sku'];
            if (! isset($itemIdsBySku[$sku])) {
                continue;
            }

            $itemId = $itemIdsBySku[$sku];

            // Check if a similar material already exists to avoid duplicates on repeated seed runs
            $exists = $db->table('materials')
                ->where('inventory_item_id', $itemId)
                ->where('name', $m['name'])
                ->countAllResults();

            if ($exists > 0) {
                continue;
            }

            // Find current balance for the given location
            $balance = $db->table('inventory_balances')
                ->where('inventory_item_id', $itemId)
                ->where('location_code', $m['location'])
                ->get()
                ->getFirstRow('array');

            if (! $balance || (float) ($balance['quantity'] ?? 0) < 1.0) {
                // nincs elég készlet ezen a helyen -> kihagyjuk
                continue;
            }

            $itemRow = $db->table('inventory_items')->where('id', $itemId)->get()->getFirstRow('array');

            // Insert material row
            $db->table('materials')->insert([
                'inventory_item_id' => $itemId,
                'name'              => $m['name'],
                'brand'             => (string) ($itemRow['brand'] ?? ''),
                'type'              => (string) ($itemRow['type'] ?? ''),
                'category'          => (string) ($itemRow['category'] ?? ''),
                'color_name'        => $m['color_name'],
                'color_hex'         => strtoupper($m['color_hex']),
                'created_at'        => date('Y-m-d H:i:s'),
                'updated_at'        => date('Y-m-d H:i:s'),
            ]);

            // Decrease balance by 1
            $newQty = (float) $balance['quantity'] - 1.0;
            $db->table('inventory_balances')
                ->where('id', (int) $balance['id'])
                ->update([
                    'quantity'   => $newQty,
                    'updated_at' => date('Y-m-d H:i:s'),
                ]);

            // Insert transaction record
            $db->table('inventory_transactions')->insert([
                'inventory_item_id' => $itemId,
                'location_code'     => $m['location'],
                'direction'         => 'out',
                'quantity'          => 1.0,
                'reason'            => 'used_for_printer',
                'note'              => 'Seed material allocated: ' . $m['name'],
                'created_by'        => null,
                'created_at'        => date('Y-m-d H:i:s'),
            ]);
        }
    }
}
