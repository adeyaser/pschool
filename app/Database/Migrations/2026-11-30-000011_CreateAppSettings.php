<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Pengaturan identitas sistem (white-label) tingkat yayasan:
 * nama sistem, nama singkat (PWA / ikon), tagline, dan logo.
 * Disimpan sebagai pasangan kunci-nilai agar mudah ditambah tanpa migrasi baru.
 */
class CreateAppSettings extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'setting_key'   => ['type' => 'VARCHAR', 'constraint' => 60],
            'setting_value' => ['type' => 'TEXT', 'null' => true],
            'updated_by'    => ['type' => 'CHAR', 'constraint' => 36, 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('setting_key');
        $this->forge->createTable('app_settings', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('app_settings')->insertBatch([
            ['setting_key' => 'app_name',       'setting_value' => 'PSchool',                                    'updated_at' => $now],
            ['setting_key' => 'app_short_name', 'setting_value' => 'PSchool',                                    'updated_at' => $now],
            ['setting_key' => 'app_tagline',    'setting_value' => 'Operasional Preschool & Daycare Multi-Cabang', 'updated_at' => $now],
            ['setting_key' => 'logo_path',      'setting_value' => null,                                         'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        $this->forge->dropTable('app_settings', true);
    }
}
