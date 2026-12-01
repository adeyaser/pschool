<?php

namespace App\Database\Migrations;

use App\Libraries\Uuid;
use CodeIgniter\Database\Migration;

/**
 * Modul PDB / PPDB (Penerimaan Peserta Didik Baru) bergaya CRM:
 * mengelola Lead -> Dihubungi -> Opportunity/Kunjungan -> Pendaftaran -> Pembayaran -> Resmi Jadi Siswa.
 */
class CreateAdmissionCrmTables extends Migration
{
    public function up(): void
    {
        $uuid = 'CHAR(36) CHARACTER SET ascii COLLATE ascii_bin';

        $this->db->query("CREATE TABLE IF NOT EXISTS admission_leads (
            id {$uuid} NOT NULL PRIMARY KEY,
            school_id {$uuid} NOT NULL,
            code VARCHAR(32) NOT NULL,
            stage VARCHAR(24) NOT NULL DEFAULT 'lead',
            source VARCHAR(40) NOT NULL DEFAULT 'whatsapp',
            temperature VARCHAR(16) NOT NULL DEFAULT 'warm',
            child_name VARCHAR(150) NOT NULL,
            child_nickname VARCHAR(50) NULL,
            child_gender CHAR(1) NULL,
            child_birth_date DATE NULL,
            program_interest VARCHAR(80) NULL,
            target_academic_year VARCHAR(16) NOT NULL DEFAULT '2026/2027',
            parent_name VARCHAR(150) NOT NULL,
            parent_relation VARCHAR(30) NOT NULL DEFAULT 'Ibu',
            parent_phone VARCHAR(30) NOT NULL,
            parent_email VARCHAR(150) NULL,
            estimated_fee BIGINT NOT NULL DEFAULT 0,
            visit_scheduled_at DATETIME NULL,
            next_followup_at DATE NULL,
            assigned_to {$uuid} NULL,
            notes TEXT NULL,
            lost_reason VARCHAR(200) NULL,
            converted_student_id {$uuid} NULL,
            converted_guardian_id {$uuid} NULL,
            converted_at DATETIME NULL,
            created_by {$uuid} NULL,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NULL,
            UNIQUE KEY uq_admission_leads_code (code),
            KEY idx_admission_leads_school_stage (school_id, stage),
            KEY idx_admission_leads_followup (school_id, next_followup_at),
            CONSTRAINT fk_admission_leads_school FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE ON UPDATE CASCADE,
            CONSTRAINT fk_admission_leads_assigned FOREIGN KEY (assigned_to) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE,
            CONSTRAINT fk_admission_leads_student FOREIGN KEY (converted_student_id) REFERENCES students(id) ON DELETE SET NULL ON UPDATE CASCADE,
            CONSTRAINT fk_admission_leads_guardian FOREIGN KEY (converted_guardian_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        $this->db->query("CREATE TABLE IF NOT EXISTS admission_activities (
            id {$uuid} NOT NULL PRIMARY KEY,
            lead_id {$uuid} NOT NULL,
            school_id {$uuid} NOT NULL,
            activity_type VARCHAR(24) NOT NULL DEFAULT 'note',
            summary VARCHAR(255) NOT NULL,
            details TEXT NULL,
            actor_id {$uuid} NULL,
            created_at DATETIME NOT NULL,
            KEY idx_admission_act_lead (lead_id, created_at),
            KEY idx_admission_act_school (school_id),
            CONSTRAINT fk_admission_act_lead FOREIGN KEY (lead_id) REFERENCES admission_leads(id) ON DELETE CASCADE ON UPDATE CASCADE,
            CONSTRAINT fk_admission_act_school FOREIGN KEY (school_id) REFERENCES schools(id) ON DELETE CASCADE ON UPDATE CASCADE,
            CONSTRAINT fk_admission_act_actor FOREIGN KEY (actor_id) REFERENCES users(id) ON DELETE SET NULL ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // Seed data awal realistis lintas cabang jika belum ada baris
        if ($this->db->table('admission_leads')->countAllResults() === 0) {
            $schools = [];
            foreach ($this->db->table('schools')->select('id, code')->get()->getResultArray() as $sc) {
                $schools[$sc['code']] = $sc['id'];
            }
            if ($schools !== []) {
                $firstSchool = reset($schools);
                $kbt         = $schools['KBT'] ?? $firstSchool;
                $bsd         = $schools['BSD'] ?? $firstSchool;
                $bdg         = $schools['BDG'] ?? $firstSchool;
                $now         = gmdate('Y-m-d H:i:s');
                $today       = date('Y-m-d');

                $seeds = [
                    [
                        'school_id'          => $kbt,
                        'code'               => 'PDB-KBT-202612-001',
                        'stage'              => 'lead',
                        'source'             => 'whatsapp',
                        'temperature'        => 'hot',
                        'child_name'         => 'Azzam Alfarizi Pratama',
                        'child_nickname'     => 'Azzam',
                        'child_gender'       => 'L',
                        'child_birth_date'   => '2022-05-14',
                        'program_interest'   => 'Kelompok Bermain (KB)',
                        'parent_name'        => 'Dina Rahmawati',
                        'parent_relation'    => 'Ibu',
                        'parent_phone'       => '081290112233',
                        'parent_email'       => 'dina.rahmawati@example.com',
                        'estimated_fee'      => 4500000,
                        'next_followup_at'   => date('Y-m-d', strtotime($today . ' +1 day')),
                        'notes'              => 'Menanyakan jadwal kunjungan & program bilingual Montessori untuk semester depan.',
                        'activity'           => ['whatsapp', 'Lead masuk dari tombol WhatsApp Landing Page'],
                    ],
                    [
                        'school_id'          => $kbt,
                        'code'               => 'PDB-KBT-202612-002',
                        'stage'              => 'opportunity',
                        'source'             => 'instagram',
                        'temperature'        => 'hot',
                        'child_name'         => 'Kayla Ramadhani Putri',
                        'child_nickname'     => 'Kayla',
                        'child_gender'       => 'P',
                        'child_birth_date'   => '2021-08-22',
                        'program_interest'   => 'TK A',
                        'parent_name'        => 'Rendra Wijaya',
                        'parent_relation'    => 'Ayah',
                        'parent_phone'       => '081388776655',
                        'parent_email'       => 'rendra.wijaya@example.com',
                        'estimated_fee'      => 5800000,
                        'visit_scheduled_at' => date('Y-m-d 09:30:00', strtotime($today . ' +2 days')),
                        'next_followup_at'   => date('Y-m-d', strtotime($today . ' +2 days')),
                        'notes'              => 'Tertarik ikut trial class pagi hari bersama orang tua.',
                        'activity'           => ['visit', 'Jadwal School Tour & Trial Class terkonfirmasi'],
                    ],
                    [
                        'school_id'          => $bsd,
                        'code'               => 'PDB-BSD-202612-001',
                        'stage'              => 'contacted',
                        'source'             => 'website',
                        'temperature'        => 'warm',
                        'child_name'         => 'Kenzo Mahendra',
                        'child_nickname'     => 'Kenzo',
                        'child_gender'       => 'L',
                        'child_birth_date'   => '2023-02-10',
                        'program_interest'   => 'Toddler / Daycare',
                        'parent_name'        => 'Melisa Tanuwijaya',
                        'parent_relation'    => 'Ibu',
                        'parent_phone'       => '081711223344',
                        'parent_email'       => 'melisa.t@example.com',
                        'estimated_fee'      => 4200000,
                        'next_followup_at'   => date('Y-m-d', strtotime($today . ' +3 days')),
                        'notes'              => 'Brosur biaya & menu katering sehat sudah dikirim via WhatsApp.',
                        'activity'           => ['whatsapp', 'Brosur program Toddler & rincian biaya terkirim'],
                    ],
                    [
                        'school_id'          => $bsd,
                        'code'               => 'PDB-BSD-202612-002',
                        'stage'              => 'application',
                        'source'             => 'referral',
                        'temperature'        => 'hot',
                        'child_name'         => 'Shaqueena Nadhira',
                        'child_nickname'     => 'Queena',
                        'child_gender'       => 'P',
                        'child_birth_date'   => '2020-11-04',
                        'program_interest'   => 'TK B',
                        'parent_name'        => 'Fajar Nugroho',
                        'parent_relation'    => 'Ayah',
                        'parent_phone'       => '081599887766',
                        'parent_email'       => 'fajar.nugroho@example.com',
                        'estimated_fee'      => 6000000,
                        'next_followup_at'   => date('Y-m-d', strtotime($today . ' +1 day')),
                        'notes'              => 'Rekomendasi dari wali murid kelas TK A; berkas Akta & KK sudah diterima.',
                        'activity'           => ['note', 'Formulir pendaftaran & salinan KK/Akta diterima'],
                    ],
                    [
                        'school_id'          => $bdg,
                        'code'               => 'PDB-BDG-202612-001',
                        'stage'              => 'payment',
                        'source'             => 'walk_in',
                        'temperature'        => 'hot',
                        'child_name'         => 'Arjuna Satria Wibowo',
                        'child_nickname'     => 'Arjuna',
                        'child_gender'       => 'L',
                        'child_birth_date'   => '2021-04-19',
                        'program_interest'   => 'TK A',
                        'parent_name'        => 'Larasati Kusuma',
                        'parent_relation'    => 'Ibu',
                        'parent_phone'       => '081223344556',
                        'parent_email'       => 'larasati.k@example.com',
                        'estimated_fee'      => 5200000,
                        'next_followup_at'   => $today,
                        'notes'              => 'Selesai trial class, siap pelunasan uang pangkal & aktivasi akun wali.',
                        'activity'           => ['trial', 'Trial class selesai dengan baik; menunggu konfirmasi uang pangkal'],
                    ],
                ];

                foreach ($seeds as $s) {
                    $act = $s['activity'];
                    unset($s['activity']);
                    $leadId = Uuid::v7();
                    $this->db->table('admission_leads')->insert($s + [
                        'id'                   => $leadId,
                        'target_academic_year' => '2026/2027',
                        'created_at'           => $now,
                        'updated_at'           => $now,
                    ]);
                    $this->db->table('admission_activities')->insert([
                        'id'            => Uuid::v7(),
                        'lead_id'       => $leadId,
                        'school_id'     => $s['school_id'],
                        'activity_type' => $act[0],
                        'summary'       => $act[1],
                        'details'       => $s['notes'],
                        'created_at'    => $now,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        $this->forge->dropTable('admission_activities', true);
        $this->forge->dropTable('admission_leads', true);
    }
}
