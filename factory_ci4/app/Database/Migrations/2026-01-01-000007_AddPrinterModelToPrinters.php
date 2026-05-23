<?php

declare(strict_types=1);

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPrinterModelToPrinters extends Migration
{
    public function up(): void
    {
        $this->forge->addColumn('printers', [
            'printer_model' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
        ]);

        $db = $this->db;

        // Legacy rows: infer family from build volume (matches Printers::getPrinterDimensions heuristics).
        $db->query(
            'UPDATE printers SET printer_model = CASE
                WHEN build_x_mm IS NOT NULL AND build_y_mm IS NOT NULL AND build_z_mm IS NOT NULL
                    AND build_x_mm <= 200 AND build_y_mm <= 200 AND build_z_mm <= 200
                THEN \'Bambu Lab A1 Mini\'
                ELSE \'Bambu Lab P1S\'
            END
            WHERE printer_model IS NULL OR TRIM(printer_model) = \'\''
        );
    }

    public function down(): void
    {
        $this->forge->dropColumn('printers', 'printer_model');
    }
}
