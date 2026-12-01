<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSystemTables extends Migration
{
    public function up(): void
    {
        $uuid = 'CHAR(36) CHARACTER SET ascii COLLATE ascii_bin';
        $opts = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

        $this->db->query("CREATE TABLE notifications (
            id {$uuid} NOT NULL PRIMARY KEY,
            user_id {$uuid} NOT NULL,
            type VARCHAR(40) NOT NULL,
            title VARCHAR(150) NOT NULL,
            body VARCHAR(500) NOT NULL,
            link VARCHAR(255) NULL COMMENT 'path relatif di aplikasi',
            payload JSON NULL,
            push_status ENUM('pending','sent','failed','skipped') NOT NULL DEFAULT 'pending',
            read_at DATETIME NULL,
            created_at DATETIME NOT NULL,
            KEY idx_notif_user_created (user_id, created_at),
            KEY idx_notif_push (push_status, created_at),
            CONSTRAINT fk_notif_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) {$opts}");

        $this->db->query("CREATE TABLE audit_logs (
            id {$uuid} NOT NULL PRIMARY KEY,
            school_id {$uuid} NULL,
            actor_id {$uuid} NULL,
            action VARCHAR(60) NOT NULL,
            entity VARCHAR(40) NOT NULL,
            entity_id {$uuid} NULL,
            meta JSON NULL,
            created_at DATETIME NOT NULL,
            KEY idx_audit_school_created (school_id, created_at),
            KEY idx_audit_entity (entity, entity_id)
        ) {$opts}");

        $this->db->query("CREATE TABLE data_deletion_requests (
            id {$uuid} NOT NULL PRIMARY KEY,
            school_id {$uuid} NOT NULL,
            requested_by {$uuid} NOT NULL,
            student_id {$uuid} NULL,
            reason VARCHAR(255) NULL,
            status ENUM('received','processing','completed','rejected') NOT NULL DEFAULT 'received',
            processed_by {$uuid} NULL,
            requested_at DATETIME NOT NULL,
            completed_at DATETIME NULL,
            KEY idx_ddr_school_status (school_id, status),
            CONSTRAINT fk_ddr_user FOREIGN KEY (requested_by) REFERENCES users(id)
        ) {$opts}");
    }

    public function down(): void
    {
        foreach (['data_deletion_requests', 'audit_logs', 'notifications'] as $table) {
            $this->forge->dropTable($table, true);
        }
    }
}
