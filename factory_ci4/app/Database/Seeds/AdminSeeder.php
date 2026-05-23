<?php

declare(strict_types=1);

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $adminEmail = 'admin@example.local';
        $exists = $this->db
            ->table('users')
            ->where('email', $adminEmail)
            ->countAllResults();

        if ($exists > 0) {
            return;
        }

        $now = date('Y-m-d H:i:s');

        $this->db->table('users')->insert([
            'name' => 'System Admin',
            'email' => $adminEmail,
            'password_hash' => password_hash('ChangeMeOnFirstLogin!', PASSWORD_DEFAULT),
            'role' => 'admin',
            'is_active' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }
}
