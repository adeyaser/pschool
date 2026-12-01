<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Modul pelengkap sesuai audit prd.md & implementation-plan.md:
 *  - otp_codes: Login OTP 6 digit (F1)
 *  - notification_preferences: Preferensi kategori push notifikasi (M2)
 *  - student_milestones: Laporan perkembangan terstruktur anak (P1)
 *  - message_threads & messages: Komunikasi dua arah wali–guru per siswa (P1)
 */
class CreateCompleteFeatureTables extends Migration
{
    public function up(): void
    {
        $uuid = 'CHAR(36) CHARACTER SET ascii COLLATE ascii_bin';
        $opts = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

        $this->db->query("CREATE TABLE otp_codes (
            id {$uuid} NOT NULL PRIMARY KEY,
            user_id {$uuid} NOT NULL,
            code_hash CHAR(64) NOT NULL,
            channel ENUM('email','phone') NOT NULL,
            attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
            expires_at DATETIME NOT NULL,
            consumed_at DATETIME NULL,
            created_at DATETIME NOT NULL,
            KEY idx_otp_user_exp (user_id, expires_at),
            CONSTRAINT fk_otp_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) {$opts}");

        $this->db->query("CREATE TABLE notification_preferences (
            user_id {$uuid} NOT NULL PRIMARY KEY,
            attendance TINYINT(1) NOT NULL DEFAULT 1,
            feed TINYINT(1) NOT NULL DEFAULT 1,
            billing TINYINT(1) NOT NULL DEFAULT 1,
            messages TINYINT(1) NOT NULL DEFAULT 1,
            updated_at DATETIME NOT NULL,
            CONSTRAINT fk_np_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) {$opts}");

        $this->db->query("CREATE TABLE student_milestones (
            id {$uuid} NOT NULL PRIMARY KEY,
            school_id {$uuid} NOT NULL,
            student_id {$uuid} NOT NULL,
            recorded_by {$uuid} NOT NULL,
            domain ENUM('motorik','kognitif','bahasa','sosial_emosional','kemandirian') NOT NULL,
            title VARCHAR(150) NOT NULL,
            scale ENUM('emerging','developing','achieved') NOT NULL,
            observation TEXT NULL,
            observed_on DATE NOT NULL,
            created_at DATETIME NOT NULL,
            KEY idx_ms_student_date (student_id, observed_on),
            KEY idx_ms_school_date (school_id, observed_on),
            CONSTRAINT fk_ms_school FOREIGN KEY (school_id) REFERENCES schools(id),
            CONSTRAINT fk_ms_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
            CONSTRAINT fk_ms_author FOREIGN KEY (recorded_by) REFERENCES users(id)
        ) {$opts}");

        $this->db->query("CREATE TABLE message_threads (
            id {$uuid} NOT NULL PRIMARY KEY,
            school_id {$uuid} NOT NULL,
            student_id {$uuid} NOT NULL,
            subject VARCHAR(150) NOT NULL,
            created_by {$uuid} NOT NULL,
            last_message_at DATETIME NOT NULL,
            created_at DATETIME NOT NULL,
            KEY idx_mt_school_last (school_id, last_message_at),
            KEY idx_mt_student_last (student_id, last_message_at),
            CONSTRAINT fk_mt_school FOREIGN KEY (school_id) REFERENCES schools(id),
            CONSTRAINT fk_mt_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
            CONSTRAINT fk_mt_creator FOREIGN KEY (created_by) REFERENCES users(id)
        ) {$opts}");

        $this->db->query("CREATE TABLE messages (
            id {$uuid} NOT NULL PRIMARY KEY,
            thread_id {$uuid} NOT NULL,
            sender_id {$uuid} NOT NULL,
            body TEXT NOT NULL,
            created_at DATETIME NOT NULL,
            KEY idx_msg_thread_created (thread_id, created_at),
            CONSTRAINT fk_msg_thread FOREIGN KEY (thread_id) REFERENCES message_threads(id) ON DELETE CASCADE,
            CONSTRAINT fk_msg_sender FOREIGN KEY (sender_id) REFERENCES users(id)
        ) {$opts}");

        $this->db->query("CREATE TABLE thread_reads (
            thread_id {$uuid} NOT NULL,
            user_id {$uuid} NOT NULL,
            last_read_at DATETIME NOT NULL,
            PRIMARY KEY (thread_id, user_id),
            CONSTRAINT fk_tr_thread FOREIGN KEY (thread_id) REFERENCES message_threads(id) ON DELETE CASCADE,
            CONSTRAINT fk_tr_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) {$opts}");
    }

    public function down(): void
    {
        foreach (['thread_reads', 'messages', 'message_threads', 'student_milestones', 'notification_preferences', 'otp_codes'] as $table) {
            $this->forge->dropTable($table, true);
        }
    }
}
