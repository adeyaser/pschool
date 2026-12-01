<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Uang selalu BIGINT rupiah (tanpa desimal). Status pembayaran hanya berubah lewat
 * App\Services\InvoiceService::applyPayment() dalam satu transaksi.
 */
class CreateBillingTables extends Migration
{
    public function up(): void
    {
        $uuid = 'CHAR(36) CHARACTER SET ascii COLLATE ascii_bin';
        $opts = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';

        $this->db->query("CREATE TABLE invoices (
            id {$uuid} NOT NULL PRIMARY KEY,
            school_id {$uuid} NOT NULL,
            student_id {$uuid} NOT NULL,
            number VARCHAR(40) NOT NULL,
            title VARCHAR(150) NOT NULL,
            status ENUM('draft','issued','partially_paid','paid','overdue','void') NOT NULL DEFAULT 'issued',
            total_amount BIGINT NOT NULL,
            paid_amount BIGINT NOT NULL DEFAULT 0,
            due_date DATE NOT NULL,
            idempotency_key VARCHAR(120) NULL,
            created_by {$uuid} NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NULL,
            UNIQUE KEY uq_inv_number (school_id, number),
            UNIQUE KEY uq_inv_idem (school_id, idempotency_key),
            KEY idx_inv_school_status_due (school_id, status, due_date),
            KEY idx_inv_student (student_id),
            CONSTRAINT fk_inv_school FOREIGN KEY (school_id) REFERENCES schools(id),
            CONSTRAINT fk_inv_student FOREIGN KEY (student_id) REFERENCES students(id),
            CONSTRAINT chk_inv_total CHECK (total_amount >= 0)
        ) {$opts}");

        $this->db->query("CREATE TABLE invoice_items (
            id {$uuid} NOT NULL PRIMARY KEY,
            invoice_id {$uuid} NOT NULL,
            description VARCHAR(150) NOT NULL,
            amount BIGINT NOT NULL,
            KEY idx_ii_invoice (invoice_id),
            CONSTRAINT fk_ii_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE
        ) {$opts}");

        $this->db->query("CREATE TABLE invoice_counters (
            school_id {$uuid} NOT NULL,
            period CHAR(6) NOT NULL,
            last_no INT UNSIGNED NOT NULL DEFAULT 0,
            PRIMARY KEY (school_id, period)
        ) {$opts}");

        $this->db->query("CREATE TABLE invoice_reminders (
            invoice_id {$uuid} NOT NULL,
            kind ENUM('h-3','h0','h+3') NOT NULL,
            sent_at DATETIME NOT NULL,
            PRIMARY KEY (invoice_id, kind),
            CONSTRAINT fk_ir_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id) ON DELETE CASCADE
        ) {$opts}");

        $this->db->query("CREATE TABLE payments (
            id {$uuid} NOT NULL PRIMARY KEY,
            invoice_id {$uuid} NOT NULL,
            school_id {$uuid} NOT NULL,
            provider VARCHAR(20) NOT NULL COMMENT 'midtrans | manual',
            provider_ref VARCHAR(100) NOT NULL,
            method VARCHAR(30) NULL,
            amount BIGINT NOT NULL,
            status ENUM('pending','paid','failed','expired','refunded') NOT NULL DEFAULT 'pending',
            checkout_url VARCHAR(500) NULL,
            paid_at DATETIME NULL,
            recorded_by {$uuid} NULL COMMENT 'admin untuk pembayaran manual',
            note VARCHAR(255) NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NULL,
            UNIQUE KEY uq_pay_provider_ref (provider, provider_ref),
            KEY idx_pay_invoice (invoice_id),
            CONSTRAINT fk_pay_invoice FOREIGN KEY (invoice_id) REFERENCES invoices(id)
        ) {$opts}");

        $this->db->query("CREATE TABLE webhook_events (
            id {$uuid} NOT NULL PRIMARY KEY,
            provider VARCHAR(20) NOT NULL,
            event_id VARCHAR(150) NOT NULL,
            payload JSON NOT NULL,
            received_at DATETIME NOT NULL,
            processed_at DATETIME NULL,
            UNIQUE KEY uq_webhook_event (provider, event_id)
        ) {$opts}");

        $this->db->query("CREATE TABLE ledger_entries (
            id {$uuid} NOT NULL PRIMARY KEY,
            school_id {$uuid} NOT NULL,
            invoice_id {$uuid} NULL,
            payment_id {$uuid} NULL,
            entry_type ENUM('charge','payment','fee','refund') NOT NULL,
            amount BIGINT NOT NULL,
            created_at DATETIME NOT NULL,
            KEY idx_ledger_school_created (school_id, created_at),
            CONSTRAINT fk_ledger_payment FOREIGN KEY (payment_id) REFERENCES payments(id)
        ) {$opts}");
    }

    public function down(): void
    {
        foreach (['ledger_entries', 'webhook_events', 'payments', 'invoice_reminders', 'invoice_counters', 'invoice_items', 'invoices'] as $table) {
            $this->forge->dropTable($table, true);
        }
    }
}
