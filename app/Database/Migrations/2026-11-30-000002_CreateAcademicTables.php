<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateAcademicTables extends Migration
{
    public function up(): void
    {
        $uuid = 'CHAR(36) CHARACTER SET ascii COLLATE ascii_bin';
        $opts = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

        $this->db->query("CREATE TABLE classes (
            id {$uuid} NOT NULL PRIMARY KEY,
            school_id {$uuid} NOT NULL,
            name VARCHAR(100) NOT NULL,
            academic_year VARCHAR(9) NOT NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NULL,
            deleted_at DATETIME NULL,
            KEY idx_classes_school (school_id),
            CONSTRAINT fk_classes_school FOREIGN KEY (school_id) REFERENCES schools(id)
        ) {$opts}");

        $this->db->query("CREATE TABLE class_teachers (
            class_id {$uuid} NOT NULL,
            user_id {$uuid} NOT NULL,
            PRIMARY KEY (class_id, user_id),
            KEY idx_ct_user (user_id),
            CONSTRAINT fk_ct_class FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
            CONSTRAINT fk_ct_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) {$opts}");

        $this->db->query("CREATE TABLE students (
            id {$uuid} NOT NULL PRIMARY KEY,
            school_id {$uuid} NOT NULL,
            full_name VARCHAR(150) NOT NULL,
            nickname VARCHAR(50) NULL,
            gender ENUM('L','P') NULL,
            birth_date DATE NULL,
            photo_consent TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'persetujuan wali untuk foto/video',
            notes_encrypted BLOB NULL COMMENT 'alergi/catatan kesehatan, terenkripsi',
            created_at DATETIME NOT NULL,
            updated_at DATETIME NULL,
            deleted_at DATETIME NULL,
            KEY idx_students_school (school_id),
            CONSTRAINT fk_students_school FOREIGN KEY (school_id) REFERENCES schools(id)
        ) {$opts}");

        $this->db->query("CREATE TABLE guardianships (
            student_id {$uuid} NOT NULL,
            user_id {$uuid} NOT NULL,
            relation VARCHAR(30) NOT NULL,
            is_billing_contact TINYINT(1) NOT NULL DEFAULT 0,
            PRIMARY KEY (student_id, user_id),
            KEY idx_guard_user (user_id),
            CONSTRAINT fk_guard_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
            CONSTRAINT fk_guard_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) {$opts}");

        $this->db->query("CREATE TABLE enrollments (
            id {$uuid} NOT NULL PRIMARY KEY,
            student_id {$uuid} NOT NULL,
            class_id {$uuid} NOT NULL,
            starts_on DATE NOT NULL,
            ends_on DATE NULL,
            KEY idx_enroll_class (class_id, ends_on),
            KEY idx_enroll_student (student_id, ends_on),
            CONSTRAINT fk_enroll_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
            CONSTRAINT fk_enroll_class FOREIGN KEY (class_id) REFERENCES classes(id)
        ) {$opts}");

        $this->db->query("CREATE TABLE attendance_sessions (
            id {$uuid} NOT NULL PRIMARY KEY,
            school_id {$uuid} NOT NULL,
            class_id {$uuid} NOT NULL,
            date DATE NOT NULL,
            taken_by {$uuid} NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NULL,
            UNIQUE KEY uq_att_class_date (class_id, date),
            KEY idx_att_school_date (school_id, date),
            CONSTRAINT fk_att_school FOREIGN KEY (school_id) REFERENCES schools(id),
            CONSTRAINT fk_att_class FOREIGN KEY (class_id) REFERENCES classes(id),
            CONSTRAINT fk_att_user FOREIGN KEY (taken_by) REFERENCES users(id)
        ) {$opts}");

        $this->db->query("CREATE TABLE attendance_records (
            session_id {$uuid} NOT NULL,
            student_id {$uuid} NOT NULL,
            status ENUM('present','excused','sick','absent') NOT NULL,
            note VARCHAR(255) NULL,
            notified_status VARCHAR(10) NULL COMMENT 'status terakhir yang sudah dikabarkan ke wali',
            client_updated_at DATETIME NULL COMMENT 'resolusi konflik sinkron offline',
            updated_at DATETIME NULL,
            PRIMARY KEY (session_id, student_id),
            KEY idx_attrec_student (student_id),
            CONSTRAINT fk_attrec_session FOREIGN KEY (session_id) REFERENCES attendance_sessions(id) ON DELETE CASCADE,
            CONSTRAINT fk_attrec_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE
        ) {$opts}");

        $this->db->query("CREATE TABLE leave_requests (
            id {$uuid} NOT NULL PRIMARY KEY,
            school_id {$uuid} NOT NULL,
            student_id {$uuid} NOT NULL,
            requested_by {$uuid} NOT NULL,
            type ENUM('excused','sick') NOT NULL,
            date_from DATE NOT NULL,
            date_to DATE NOT NULL,
            reason VARCHAR(255) NOT NULL,
            status ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
            reviewed_by {$uuid} NULL,
            reviewed_at DATETIME NULL,
            created_at DATETIME NOT NULL,
            KEY idx_leave_school_status (school_id, status),
            KEY idx_leave_student_dates (student_id, date_from, date_to),
            CONSTRAINT fk_leave_school FOREIGN KEY (school_id) REFERENCES schools(id),
            CONSTRAINT fk_leave_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
            CONSTRAINT fk_leave_user FOREIGN KEY (requested_by) REFERENCES users(id)
        ) {$opts}");
    }

    public function down(): void
    {
        foreach (['leave_requests', 'attendance_records', 'attendance_sessions', 'enrollments', 'guardianships', 'students', 'class_teachers', 'classes'] as $table) {
            $this->forge->dropTable($table, true);
        }
    }
}
