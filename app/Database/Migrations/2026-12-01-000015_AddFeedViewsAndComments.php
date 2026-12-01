<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Menambahkan penghitung jumlah dilihat (`posts.view_count`) yang bertambah saat halaman detail dibuka,
 * serta tabel komentar posting aktivitas (`post_comments`) dengan isolasi multi-cabang.
 */
class AddFeedViewsAndComments extends Migration
{
    public function up(): void
    {
        if (! $this->db->fieldExists('view_count', 'posts')) {
            $this->db->query('ALTER TABLE posts ADD COLUMN view_count INT UNSIGNED NOT NULL DEFAULT 0 AFTER visibility');
        }

        $uuid = 'CHAR(36) CHARACTER SET ascii COLLATE ascii_bin';
        $this->db->query("CREATE TABLE IF NOT EXISTS post_comments (
            id {$uuid} NOT NULL PRIMARY KEY,
            post_id {$uuid} NOT NULL,
            school_id {$uuid} NOT NULL,
            author_id {$uuid} NOT NULL,
            body TEXT NOT NULL,
            created_at DATETIME NOT NULL,
            deleted_at DATETIME NULL,
            KEY idx_post_comments_post (post_id, deleted_at, created_at),
            KEY idx_post_comments_school (school_id),
            CONSTRAINT fk_post_comments_post FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE ON UPDATE CASCADE,
            CONSTRAINT fk_post_comments_school FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE ON UPDATE CASCADE,
            CONSTRAINT fk_post_comments_author FOREIGN KEY (author_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function down(): void
    {
        $this->forge->dropTable('post_comments', true);
        if ($this->db->fieldExists('view_count', 'posts')) {
            $this->forge->dropColumn('posts', 'view_count');
        }
    }
}
