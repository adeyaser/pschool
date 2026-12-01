<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Inti: cabang (schools), pengguna, token API, perangkat FCM, sesi web.
 * Adaptasi database.md (PostgreSQL) ke MySQL/MariaDB:
 *  - UUID v7 disimpan CHAR(36) ascii_bin, dibuat di aplikasi (App\Libraries\Uuid)
 *  - timestamptz -> DATETIME (selalu UTC, app.appTimezone = UTC)
 *  - RLS -> isolasi di lapisan query (App\Services\Access)
 */
class CreateCoreTables extends Migration
{
    public function up(): void
    {
        $uuid = 'CHAR(36) CHARACTER SET ascii COLLATE ascii_bin';

        $this->db->query("CREATE TABLE schools (
            id {$uuid} NOT NULL PRIMARY KEY,
            code VARCHAR(10) NOT NULL,
            name VARCHAR(150) NOT NULL,
            address VARCHAR(255) NULL,
            phone VARCHAR(30) NULL,
            payment_account_ref VARCHAR(100) NULL,
            timezone VARCHAR(40) NOT NULL DEFAULT 'Asia/Jakarta',
            created_at DATETIME NOT NULL,
            updated_at DATETIME NULL,
            deleted_at DATETIME NULL,
            UNIQUE KEY uq_schools_code (code)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->db->query("CREATE TABLE users (
            id {$uuid} NOT NULL PRIMARY KEY,
            school_id {$uuid} NULL COMMENT 'NULL untuk direktris (semua cabang)',
            role ENUM('owner','admin','teacher','parent') NOT NULL,
            full_name VARCHAR(150) NOT NULL,
            phone VARCHAR(20) NULL,
            email VARCHAR(150) NULL,
            password_hash VARCHAR(255) NOT NULL,
            status ENUM('active','inactive') NOT NULL DEFAULT 'active',
            last_login_at DATETIME NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NULL,
            deleted_at DATETIME NULL,
            UNIQUE KEY uq_users_phone (phone),
            UNIQUE KEY uq_users_email (email),
            KEY idx_users_school_role (school_id, role),
            CONSTRAINT fk_users_school FOREIGN KEY (school_id) REFERENCES schools(id),
            CONSTRAINT chk_users_contact CHECK (phone IS NOT NULL OR email IS NOT NULL)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->db->query("CREATE TABLE api_tokens (
            id {$uuid} NOT NULL PRIMARY KEY,
            user_id {$uuid} NOT NULL,
            access_hash CHAR(64) NOT NULL,
            refresh_hash CHAR(64) NOT NULL,
            device_name VARCHAR(100) NULL,
            access_expires_at DATETIME NOT NULL,
            refresh_expires_at DATETIME NOT NULL,
            last_used_at DATETIME NULL,
            revoked_at DATETIME NULL,
            created_at DATETIME NOT NULL,
            UNIQUE KEY uq_tokens_access (access_hash),
            UNIQUE KEY uq_tokens_refresh (refresh_hash),
            KEY idx_tokens_user (user_id),
            CONSTRAINT fk_tokens_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->db->query("CREATE TABLE devices (
            id {$uuid} NOT NULL PRIMARY KEY,
            user_id {$uuid} NOT NULL,
            fcm_token TEXT NOT NULL,
            token_hash CHAR(64) NOT NULL COMMENT 'sha256(fcm_token), untuk UNIQUE',
            platform ENUM('web','android','ios') NOT NULL,
            last_seen_at DATETIME NULL,
            created_at DATETIME NOT NULL,
            UNIQUE KEY uq_devices_token (token_hash),
            KEY idx_devices_user (user_id),
            CONSTRAINT fk_devices_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->db->query("CREATE TABLE ci_sessions (
            id VARCHAR(128) NOT NULL PRIMARY KEY,
            ip_address VARCHAR(45) NOT NULL,
            timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,
            data BLOB NOT NULL,
            KEY ci_sessions_timestamp (timestamp)
        ) ENGINE=InnoDB");
    }

    public function down(): void
    {
        foreach (['ci_sessions', 'devices', 'api_tokens', 'users', 'schools'] as $table) {
            $this->forge->dropTable($table, true);
        }
    }
}
