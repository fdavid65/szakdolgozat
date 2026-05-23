<?php

declare(strict_types=1);

namespace App\Database\Seeds;

use App\Models\PrinterModel;
use CodeIgniter\Database\Seeder;

class PrinterSeeder extends Seeder
{
    public function run()
    {
        helper('printer');

        $model = new PrinterModel();
        $seedAt = date('Y-m-d H:i:s');

        $printers = [
            [
                'name' => 'P1S Combo #1',
                'model' => 'Bambu Lab P1S',
                'serial' => 'P1S001',
                'has_ams' => 1,
            ],
            [
                'name' => 'X1C #1',
                'model' => 'Bambu Lab X1 Carbon',
                'serial' => 'X1C001',
                'has_ams' => 1,
            ],
            [
                'name' => 'A1 Mini #1',
                'model' => 'Bambu Lab A1 Mini',
                'serial' => 'A1MINI001',
                'has_ams' => 0,
            ],
        ];

        foreach ($printers as $printer) {
            $exists = $model->where('network_serial', $printer['serial'])->first();
            if ($exists) {
                continue;
            }

            $normalizedModel = normalize_printer_model($printer['model']);
            $buildVolume = printer_build_volume_for_model($printer['model']);

            $model->insert([
                'name' => $printer['name'],
                'printer_model' => $normalizedModel,
                'network_serial' => $printer['serial'],
                'ip_address' => null,
                'has_ams' => $printer['has_ams'],
                'nozzle_diameter_mm' => 0.4,
                'build_x_mm' => $buildVolume['x'],
                'build_y_mm' => $buildVolume['y'],
                'build_z_mm' => $buildVolume['z'],
                'status' => 'idle',
                'created_at' => $seedAt,
                'updated_at' => $seedAt,
            ]);
        }
    }
}