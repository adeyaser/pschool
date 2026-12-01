<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateFeedTables extends Migration
{
    public function up(): void
    {
        $uuid = 'CHAR(36) CHARACTER SET ascii COLLATE ascii_bin';
        $opts = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

        $this->db->query("CREATE TABLE posts (
            id {$uuid} NOT NULL PRIMARY KEY,
            school_id {$uuid} NOT NULL,
            class_id {$uuid} NULL COMMENT 'NULL = pengumuman seluruh cabang',
            author_id {$uuid} NOT NULL,
            body TEXT NULL,
            visibility ENUM('class','tagged_only') NOT NULL DEFAULT 'class',
            created_at DATETIME NOT NULL,
            updated_at DATETIME NULL,
            deleted_at DATETIME NULL,
            KEY idx_posts_class_created (class_id, deleted_at, created_at),
            KEY idx_posts_school_created (school_id, deleted_at, created_at),
            CONSTRAINT fk_posts_school FOREIGN KEY (school_id) REFERENCES schools(id),
            CONSTRAINT fk_posts_class FOREIGN KEY (class_id) REFERENCES classes(id),
            CONSTRAINT fk_posts_author FOREIGN KEY (author_id) REFERENCES users(id)
        ) {$opts}");

        $this->db->query("CREATE TABLE post_students (
            post_id {$uuid} NOT NULL,
            student_id {$uuid} NOT NULL,
            PRIMARY KEY (post_id, student_id),
            KEY idx_ps_student (student_id),
            CONSTRAINT fk_ps_post FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE,
            CONSTRAINT fk_ps_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
        ) {$opts}");

        $this->db->query("CREATE TABLE post_media (
            id {$uuid} NOT NULL PRIMARY KEY,
            post_id {$uuid} NOT NULL,
            storage_key VARCHAR(255) NOT NULL,
            mime_type VARCHAR(50) NOT NULL,
            size_bytes BIGINT NOT NULL,
            width SMALLINT UNSIGNED NULL,
            height SMALLINT UNSIGNED NULL,
            duration_ms INT UNSIGNED NULL,
            thumb_key VARCHAR(255) NULL,
            position SMALLINT NOT NULL DEFAULT 0,
            KEY idx_pm_post (post_id, position),
            CONSTRAINT fk_pm_post FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE
        ) {$opts}");
    }

    public function down(): void
    {
        foreach (['post_media', 'post_students', 'posts'] as $table) {
            $this->forge->dropTable($table, true);
        }
    }
}
