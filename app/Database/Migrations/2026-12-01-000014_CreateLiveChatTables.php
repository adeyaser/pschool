<?php

namespace App\Database\Migrations;

use App\Libraries\Uuid;
use CodeIgniter\Database\Migration;

/**
 * Live Chat Native PSchool:
 * pengunjung Landing Page / PDB Online dapat chat langsung dan dibalas oleh Admin/Direktris
 * dari dashboard PSchool, lengkap dengan konversi 1-klik ke Lead CRM PDB.
 */
class CreateLiveChatTables extends Migration
{
    public function up(): void
    {
        $uuid = 'CHAR(36) CHARACTER SET ascii COLLATE ascii_bin';

        $this->db->query("CREATE TABLE IF NOT EXISTS live_chat_sessions (
            id {$uuid} NOT NULL PRIMARY KEY,
            school_id {$uuid} NULL,
            visitor_token VARCHAR(64) NOT NULL,
            visitor_name VARCHAR(120) NOT NULL,
            visitor_phone VARCHAR(30) NULL,
            visitor_email VARCHAR(150) NULL,
            status VARCHAR(16) NOT NULL DEFAULT 'open',
            unread_admin_count INT NOT NULL DEFAULT 0,
            unread_visitor_count INT NOT NULL DEFAULT 0,
            last_message_preview VARCHAR(200) NULL,
            last_message_at DATETIME NULL,
            converted_lead_id {$uuid} NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NULL,
            UNIQUE KEY uq_live_chat_token (visitor_token),
            KEY idx_live_chat_school_status (school_id, status, last_message_at),
            CONSTRAINT fk_live_chat_school FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE SET NULL ON UPDATE CASCADE,
            CONSTRAINT fk_live_chat_lead FOREIGN KEY (converted_lead_id) REFERENCES admission_leads(id) ON DELETE SET NULL ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->db->query("CREATE TABLE IF NOT EXISTS live_chat_messages (
            id {$uuid} NOT NULL PRIMARY KEY,
            session_id {$uuid} NOT NULL,
            sender_type VARCHAR(16) NOT NULL DEFAULT 'visitor',
            sender_id {$uuid} NULL,
            sender_name VARCHAR(120) NOT NULL,
            body TEXT NOT NULL,
            created_at DATETIME NOT NULL,
            KEY idx_live_chat_msg_sess (session_id, created_at),
            CONSTRAINT fk_live_chat_msg_session FOREIGN KEY (session_id) REFERENCES live_chat_sessions(id) ON DELETE CASCADE ON UPDATE CASCADE,
            CONSTRAINT fk_live_chat_msg_sender FOREIGN KEY (sender_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // Seed 1 sesi percakapan contoh agar inbox Live Chat langsung terlihat hidup
        if ($this->db->table('live_chat_sessions')->countAllResults() === 0) {
            $schoolId = $this->db->table('schools')->select('id')->where('code', 'KBT')->get()->getRow('id')
                ?? $this->db->table('schools')->select('id')->get()->getRow('id');
            $now      = gmdate('Y-m-d H:i:s');
            $sessId   = Uuid::v7();
            $token    = bin2hex(random_bytes(24));
            $msgBody  = 'Halo admin, saya ingin tanya biaya masuk & jadwal trial class untuk anak usia 3 tahun di semester depan.';

            $this->db->table('live_chat_sessions')->insert([
                'id'                   => $sessId,
                'school_id'            => $schoolId ?: null,
                'visitor_token'        => $token,
                'visitor_name'         => 'Bunda Nadia Putri',
                'visitor_phone'        => '081288990011',
                'visitor_email'        => 'nadia.putri@example.com',
                'status'               => 'open',
                'unread_admin_count'   => 1,
                'unread_visitor_count' => 0,
                'last_message_preview' => mb_substr($msgBody, 0, 180),
                'last_message_at'      => $now,
                'created_at'           => $now,
                'updated_at'           => $now,
            ]);
            $this->db->table('live_chat_messages')->insert([
                'id'          => Uuid::v7(),
                'session_id'  => $sessId,
                'sender_type' => 'visitor',
                'sender_id'   => null,
                'sender_name' => 'Bunda Nadia Putri',
                'body'        => $msgBody,
                'created_at'  => $now,
            ]);
        }
    }

    public function down(): void
    {
        $this->forge->dropTable('live_chat_messages', true);
        $this->forge->dropTable('live_chat_sessions', true);
    }
}
