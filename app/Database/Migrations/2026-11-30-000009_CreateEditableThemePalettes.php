<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Menjadikan palet tema sepenuhnya dapat diedit & ditambah dari halaman /themes,
 * serta mengubah kolom `national_days.palette` dari ENUM menjadi VARCHAR(40).
 */
class CreateEditableThemePalettes extends Migration
{
    public function up(): void
    {
        $opts = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

        $this->db->query("CREATE TABLE theme_palettes (
            slug VARCHAR(40) CHARACTER SET ascii COLLATE ascii_bin NOT NULL PRIMARY KEY,
            label VARCHAR(100) NOT NULL,
            motif ENUM('none','flag','starbook','batik','sunleaf','crescent') NOT NULL DEFAULT 'flag',
            primary_600 CHAR(7) NOT NULL,
            primary_700 CHAR(7) NOT NULL,
            primary_50 CHAR(7) NOT NULL,
            accent_500 CHAR(7) NOT NULL,
            bg_asset VARCHAR(255) NULL COMMENT 'path gambar latar WebP bawaan atau hasil unggah',
            bg_opacity TINYINT UNSIGNED NOT NULL DEFAULT 22,
            is_builtin TINYINT(1) NOT NULL DEFAULT 0,
            updated_at DATETIME NULL
        ) {$opts}");

        $this->db->query('ALTER TABLE national_days MODIFY COLUMN palette VARCHAR(40) CHARACTER SET ascii COLLATE ascii_bin NOT NULL');
    }

    public function down(): void
    {
        $this->forge->dropTable('theme_palettes', true);
    }
}
