<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Kalender Hari Nasional & pengaturan tema template adaptif (yayasan maupun per cabang).
 */
class CreateNationalDayThemes extends Migration
{
    public function up(): void
    {
        $uuid = 'CHAR(36) CHARACTER SET ascii COLLATE ascii_bin';
        $opts = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

        $this->db->query("CREATE TABLE national_days (
            id {$uuid} NOT NULL PRIMARY KEY,
            school_id {$uuid} NULL COMMENT 'NULL = berlaku seluruh cabang yayasan',
            name VARCHAR(120) NOT NULL,
            month_day CHAR(5) NULL COMMENT 'MM-DD untuk peringatan tahunan tetap',
            exact_date DATE NULL COMMENT 'YYYY-MM-DD untuk hari besar bergerak',
            days_before TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT 'mulai tampil H-n',
            days_after TINYINT UNSIGNED NOT NULL DEFAULT 1 COMMENT 'tampil sampai H+n',
            palette ENUM('kemerdekaan','pendidikan','kartini_batik','anak_ceria','harmoni_raya') NOT NULL,
            greeting VARCHAR(200) NOT NULL,
            activity_idea VARCHAR(255) NULL COMMENT 'saran aktivitas kelas PAUD/TK',
            post_template TEXT NULL COMMENT 'templat cepat pengumuman/aktivitas guru & admin',
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NULL,
            KEY idx_nd_md (is_active, month_day),
            KEY idx_nd_exact (is_active, exact_date),
            CONSTRAINT fk_nd_school FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE
        ) {$opts}");

        $this->db->query("CREATE TABLE theme_overrides (
            scope_key VARCHAR(40) NOT NULL PRIMARY KEY COMMENT 'global atau UUID school_id',
            mode ENUM('auto','forced','off') NOT NULL DEFAULT 'auto',
            forced_national_day_id {$uuid} NULL,
            updated_by {$uuid} NULL,
            updated_at DATETIME NOT NULL,
            CONSTRAINT fk_to_nd FOREIGN KEY (forced_national_day_id) REFERENCES national_days(id) ON DELETE SET NULL
        ) {$opts}");
    }

    public function down(): void
    {
        $this->forge->dropTable('theme_overrides', true);
        $this->forge->dropTable('national_days', true);
    }
}
