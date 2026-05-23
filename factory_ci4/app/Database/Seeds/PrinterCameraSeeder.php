<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class PrinterCameraSeeder extends Seeder
{
    public function run()
    {
        $exists = $this->db->table('printer_cameras')
            ->where('source_type', 'external')
            ->where('name', 'External Demo Camera')
            ->countAllResults();

        if ($exists > 0) {
            return;
        }

        $this->db->table('printer_cameras')->insert([
            'source_type' => 'external',
            'printer_id' => null,
            'name' => 'External Demo Camera',
            'camera_type' => 'Webcam',
            'serial' => null,
            'stream_url' => 'https://images.unsplash.com/photo-1518779578993-ec3579fee39f?w=1280',
            'is_enabled' => 1,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
    }
}
