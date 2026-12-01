<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Tabel reaksi Love / Like pada komentar feed (`post_comment_likes`).
 */
class CreatePostCommentLikesTable extends Migration
{
    public function up(): void
    {
        $uuid = 'CHAR(36) CHARACTER SET ascii COLLATE ascii_bin';

        $this->db->query("CREATE TABLE IF NOT EXISTS post_comment_likes (
            comment_id {$uuid} NOT NULL,
            user_id {$uuid} NOT NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (comment_id, user_id),
            KEY idx_post_comment_likes_user (user_id),
            CONSTRAINT fk_pcl_comment FOREIGN KEY (comment_id) REFERENCES post_comments(id) ON DELETE CASCADE ON UPDATE CASCADE,
            CONSTRAINT fk_pcl_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }

    public function down(): void
    {
        $this->forge->dropTable('post_comment_likes', true);
    }
}
