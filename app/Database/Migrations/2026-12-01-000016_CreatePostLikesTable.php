<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Tabel reaksi Love / Like pada posting feed aktivitas (`post_likes`).
 * Satu pengguna maksimal 1 like per posting (PK komposit `post_id`, `user_id`).
 */
class CreatePostLikesTable extends Migration
{
    public function up(): void
    {
        $uuid = 'CHAR(36) CHARACTER SET ascii COLLATE ascii_bin';

        $this->db->query("CREATE TABLE IF NOT EXISTS post_likes (
            post_id {$uuid} NOT NULL,
            user_id {$uuid} NOT NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (post_id, user_id),
            KEY idx_post_likes_user (user_id),
            CONSTRAINT fk_post_likes_post FOREIGN KEY (post_id) REFERENCES posts(id) ON DELETE CASCADE ON UPDATE CASCADE,
            CONSTRAINT fk_post_likes_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function down(): void
    {
        $this->forge->dropTable('post_likes', true);
    }
}
