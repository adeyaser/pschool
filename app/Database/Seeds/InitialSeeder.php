<?php

namespace App\Database\Seeds;

use App\Libraries\Uuid;
use CodeIgniter\Database\Seeder;
use Config\Services;

/**
 * Data awal realistis multi-cabang (3 cabang: Kebayoran, BSD, Dago) untuk seluruh peran:
 * Direktris (owner), Admin cabang, Guru, dan Wali (termasuk wali multi-anak & uji izin foto).
 */
class InitialSeeder extends Seeder
{
    public function run(): void
    {
        if ($this->db->table('schools')->countAllResults() > 0) {
            $this->seedExtendedModulesIfEmpty();

            return;
        }

        $now   = gmdate('Y-m-d H:i:s');
        $today = (new \DateTimeImmutable('now', new \DateTimeZone('Asia/Jakarta')))->format('Y-m-d');
        $hash  = password_hash('Pschool2026!', PASSWORD_DEFAULT);

        // 1. Tiga cabang yayasan Tunas Cendekia
        $sKbt = Uuid::v7();
        $sBsd = Uuid::v7();
        $sBdg = Uuid::v7();

        $this->db->table('schools')->insertBatch([
            [
                'id'                  => $sKbt,
                'code'                => 'KBT',
                'name'                => 'Tunas Cendekia Kebayoran',
                'address'             => 'Jl. Senopati Dalam No. 18, Kebayoran Baru, Jakarta Selatan',
                'phone'               => '0217245890',
                'payment_account_ref' => 'SUB-YTC-KBT-01',
                'timezone'            => 'Asia/Jakarta',
                'created_at'          => $now,
            ],
            [
                'id'                  => $sBsd,
                'code'                => 'BSD',
                'name'                => 'Tunas Cendekia BSD',
                'address'             => 'Jl. Anggrek Loka Sektor 2.1 No. 9, BSD, Tangerang Selatan',
                'phone'               => '0215389120',
                'payment_account_ref' => 'SUB-YTC-BSD-02',
                'timezone'            => 'Asia/Jakarta',
                'created_at'          => $now,
            ],
            [
                'id'                  => $sBdg,
                'code'                => 'BDG',
                'name'                => 'Tunas Cendekia Dago',
                'address'             => 'Jl. Ir. H. Juanda No. 142, Coblong, Bandung',
                'phone'               => '0222504311',
                'payment_account_ref' => 'SUB-YTC-BDG-03',
                'timezone'            => 'Asia/Jakarta',
                'created_at'          => $now,
            ],
        ]);

        // 2. Pengguna (Direktris, Admin tiap cabang, Guru, Wali)
        $uOwner    = Uuid::v7();
        $uAdminKbt = Uuid::v7();
        $uAdminBsd = Uuid::v7();
        $uAdminBdg = Uuid::v7();
        $uGuru1    = Uuid::v7();
        $uGuru2    = Uuid::v7();
        $uGuruBsd  = Uuid::v7();
        $uGuruBdg  = Uuid::v7();
        $uWaliBudi = Uuid::v7();
        $uWaliSari = Uuid::v7();
        $uWaliArief = Uuid::v7();
        $uWaliLestari = Uuid::v7();

        $this->db->table('users')->insertBatch([
            [
                'id' => $uOwner, 'school_id' => null, 'role' => 'owner',
                'full_name' => 'Dra. Ratna Kusumawardhani', 'phone' => '08111000100',
                'email' => 'direktris@tunascendekia.sch.id', 'password_hash' => $hash,
                'status' => 'active', 'created_at' => $now,
            ],
            [
                'id' => $uAdminKbt, 'school_id' => $sKbt, 'role' => 'admin',
                'full_name' => 'Hendra Wijaya', 'phone' => '08111000201',
                'email' => 'admin.kbt@tunascendekia.sch.id', 'password_hash' => $hash,
                'status' => 'active', 'created_at' => $now,
            ],
            [
                'id' => $uAdminBsd, 'school_id' => $sBsd, 'role' => 'admin',
                'full_name' => 'Maya Puspitasari', 'phone' => '08111000202',
                'email' => 'admin.bsd@tunascendekia.sch.id', 'password_hash' => $hash,
                'status' => 'active', 'created_at' => $now,
            ],
            [
                'id' => $uAdminBdg, 'school_id' => $sBdg, 'role' => 'admin',
                'full_name' => 'Rizky Pratama', 'phone' => '08111000203',
                'email' => 'admin.bdg@tunascendekia.sch.id', 'password_hash' => $hash,
                'status' => 'active', 'created_at' => $now,
            ],
            [
                'id' => $uGuru1, 'school_id' => $sKbt, 'role' => 'teacher',
                'full_name' => 'Siti Nurhaliza, S.Pd.', 'phone' => '08121000301',
                'email' => 'guru.bintang@tunascendekia.sch.id', 'password_hash' => $hash,
                'status' => 'active', 'created_at' => $now,
            ],
            [
                'id' => $uGuru2, 'school_id' => $sKbt, 'role' => 'teacher',
                'full_name' => 'Dewi Kartika, S.Psi.', 'phone' => '08121000302',
                'email' => 'guru.pelangi@tunascendekia.sch.id', 'password_hash' => $hash,
                'status' => 'active', 'created_at' => $now,
            ],
            [
                'id' => $uGuruBsd, 'school_id' => $sBsd, 'role' => 'teacher',
                'full_name' => 'Nadia Permata, S.Pd.', 'phone' => '08121000303',
                'email' => 'guru.mentari@tunascendekia.sch.id', 'password_hash' => $hash,
                'status' => 'active', 'created_at' => $now,
            ],
            [
                'id' => $uGuruBdg, 'school_id' => $sBdg, 'role' => 'teacher',
                'full_name' => 'Fitri Handayani, S.Pd.', 'phone' => '08121000304',
                'email' => 'guru.cendana@tunascendekia.sch.id', 'password_hash' => $hash,
                'status' => 'active', 'created_at' => $now,
            ],
            [
                'id' => $uWaliBudi, 'school_id' => null, 'role' => 'parent',
                'full_name' => 'Budi Santoso', 'phone' => '08128000101',
                'email' => 'budi.santoso@gmail.com', 'password_hash' => $hash,
                'status' => 'active', 'created_at' => $now,
            ],
            [
                'id' => $uWaliSari, 'school_id' => null, 'role' => 'parent',
                'full_name' => 'Sari Wulandari', 'phone' => '08128000102',
                'email' => 'sari.wulandari@gmail.com', 'password_hash' => $hash,
                'status' => 'active', 'created_at' => $now,
            ],
            [
                'id' => $uWaliArief, 'school_id' => null, 'role' => 'parent',
                'full_name' => 'Arief Nugroho', 'phone' => '08128000103',
                'email' => 'arief.nugroho@gmail.com', 'password_hash' => $hash,
                'status' => 'active', 'created_at' => $now,
            ],
            [
                'id' => $uWaliLestari, 'school_id' => null, 'role' => 'parent',
                'full_name' => 'Lestari Rahayu', 'phone' => '08128000104',
                'email' => 'lestari.rahayu@gmail.com', 'password_hash' => $hash,
                'status' => 'active', 'created_at' => $now,
            ],
        ]);

        // 3. Kelas & penugasan guru
        $cBintang = Uuid::v7();
        $cPelangi = Uuid::v7();
        $cMentari = Uuid::v7();
        $cCendana = Uuid::v7();

        $this->db->table('classes')->insertBatch([
            ['id' => $cBintang, 'school_id' => $sKbt, 'name' => 'TK A Bintang', 'academic_year' => '2026/2027', 'created_at' => $now],
            ['id' => $cPelangi, 'school_id' => $sKbt, 'name' => 'KB Pelangi', 'academic_year' => '2026/2027', 'created_at' => $now],
            ['id' => $cMentari, 'school_id' => $sBsd, 'name' => 'TK B Mentari', 'academic_year' => '2026/2027', 'created_at' => $now],
            ['id' => $cCendana, 'school_id' => $sBdg, 'name' => 'TK A Cendana', 'academic_year' => '2026/2027', 'created_at' => $now],
        ]);

        $this->db->table('class_teachers')->insertBatch([
            ['class_id' => $cBintang, 'user_id' => $uGuru1],
            ['class_id' => $cPelangi, 'user_id' => $uGuru2],
            ['class_id' => $cMentari, 'user_id' => $uGuruBsd],
            ['class_id' => $cCendana, 'user_id' => $uGuruBdg],
        ]);

        // 4. Siswa + catatan kesehatan terenkripsi + relasi wali
        $enc      = Services::encrypter();
        $stArjuna = Uuid::v7();
        $stKirana = Uuid::v7();
        $stNaufal = Uuid::v7();
        $stRania  = Uuid::v7();
        $stAlya   = Uuid::v7();
        $stBagas  = Uuid::v7();
        $stDaffa  = Uuid::v7();
        $stKeisha = Uuid::v7();

        $this->db->table('students')->insertBatch([
            [
                'id' => $stArjuna, 'school_id' => $sKbt, 'full_name' => 'Arjuna Putra Santoso', 'nickname' => 'Arjuna',
                'gender' => 'L', 'birth_date' => '2021-05-14', 'photo_consent' => 1,
                'notes_encrypted' => $enc->encrypt('Alergi kacang tanah; bawa botol minum sendiri.'), 'created_at' => $now,
            ],
            [
                'id' => $stKirana, 'school_id' => $sKbt, 'full_name' => 'Kirana Putri Santoso', 'nickname' => 'Kirana',
                'gender' => 'P', 'birth_date' => '2023-02-09', 'photo_consent' => 1,
                'notes_encrypted' => null, 'created_at' => $now,
            ],
            [
                'id' => $stNaufal, 'school_id' => $sKbt, 'full_name' => 'Naufal Rizki Ramadhan', 'nickname' => 'Naufal',
                'gender' => 'L', 'birth_date' => '2021-08-22', 'photo_consent' => 0, // Uji blokir tag foto tanpa consent
                'notes_encrypted' => $enc->encrypt('Intoleransi susu sapi; ganti susu kedelai.'), 'created_at' => $now,
            ],
            [
                'id' => $stRania, 'school_id' => $sKbt, 'full_name' => 'Rania Azzahra Putri', 'nickname' => 'Rania',
                'gender' => 'P', 'birth_date' => '2021-11-03', 'photo_consent' => 1,
                'notes_encrypted' => null, 'created_at' => $now,
            ],
            [
                'id' => $stAlya, 'school_id' => $sBsd, 'full_name' => 'Alya Zahra Nugroho', 'nickname' => 'Alya',
                'gender' => 'P', 'birth_date' => '2020-09-18', 'photo_consent' => 1,
                'notes_encrypted' => null, 'created_at' => $now,
            ],
            [
                'id' => $stBagas, 'school_id' => $sBsd, 'full_name' => 'Bagas Adhitama', 'nickname' => 'Bagas',
                'gender' => 'L', 'birth_date' => '2020-12-01', 'photo_consent' => 1,
                'notes_encrypted' => null, 'created_at' => $now,
            ],
            [
                'id' => $stDaffa, 'school_id' => $sBdg, 'full_name' => 'Daffa Pratama Setiawan', 'nickname' => 'Daffa',
                'gender' => 'L', 'birth_date' => '2021-04-27', 'photo_consent' => 1,
                'notes_encrypted' => null, 'created_at' => $now,
            ],
            [
                'id' => $stKeisha, 'school_id' => $sBdg, 'full_name' => 'Keisha Maharani', 'nickname' => 'Keisha',
                'gender' => 'P', 'birth_date' => '2021-07-15', 'photo_consent' => 1,
                'notes_encrypted' => null, 'created_at' => $now,
            ],
        ]);

        $this->db->table('enrollments')->insertBatch([
            ['id' => Uuid::v7(), 'student_id' => $stArjuna, 'class_id' => $cBintang, 'starts_on' => '2026-07-13', 'ends_on' => null],
            ['id' => Uuid::v7(), 'student_id' => $stNaufal, 'class_id' => $cBintang, 'starts_on' => '2026-07-13', 'ends_on' => null],
            ['id' => Uuid::v7(), 'student_id' => $stRania,  'class_id' => $cBintang, 'starts_on' => '2026-07-13', 'ends_on' => null],
            ['id' => Uuid::v7(), 'student_id' => $stKirana, 'class_id' => $cPelangi, 'starts_on' => '2026-07-13', 'ends_on' => null],
            ['id' => Uuid::v7(), 'student_id' => $stAlya,   'class_id' => $cMentari, 'starts_on' => '2026-07-13', 'ends_on' => null],
            ['id' => Uuid::v7(), 'student_id' => $stBagas,  'class_id' => $cMentari, 'starts_on' => '2026-07-13', 'ends_on' => null],
            ['id' => Uuid::v7(), 'student_id' => $stDaffa,  'class_id' => $cCendana, 'starts_on' => '2026-07-13', 'ends_on' => null],
            ['id' => Uuid::v7(), 'student_id' => $stKeisha, 'class_id' => $cCendana, 'starts_on' => '2026-07-13', 'ends_on' => null],
        ]);

        // Budi memiliki 2 anak di kelas berbeda (Arjuna & Kirana) untuk menguji pemilih anak.
        $this->db->table('guardianships')->insertBatch([
            ['student_id' => $stArjuna, 'user_id' => $uWaliBudi,    'relation' => 'Ayah', 'is_billing_contact' => 1],
            ['student_id' => $stKirana, 'user_id' => $uWaliBudi,    'relation' => 'Ayah', 'is_billing_contact' => 1],
            ['student_id' => $stNaufal, 'user_id' => $uWaliSari,    'relation' => 'Ibu',  'is_billing_contact' => 1],
            ['student_id' => $stAlya,   'user_id' => $uWaliArief,   'relation' => 'Ayah', 'is_billing_contact' => 1],
            ['student_id' => $stDaffa,  'user_id' => $uWaliLestari, 'relation' => 'Ibu',  'is_billing_contact' => 1],
        ]);

        // 5. Absensi hari ini di Kebayoran & BSD
        $sessBintang = Uuid::v7();
        $sessMentari = Uuid::v7();
        $this->db->table('attendance_sessions')->insertBatch([
            ['id' => $sessBintang, 'school_id' => $sKbt, 'class_id' => $cBintang, 'date' => $today, 'taken_by' => $uGuru1, 'created_at' => $now],
            ['id' => $sessMentari, 'school_id' => $sBsd, 'class_id' => $cMentari, 'date' => $today, 'taken_by' => $uGuruBsd, 'created_at' => $now],
        ]);
        $this->db->table('attendance_records')->insertBatch([
            ['session_id' => $sessBintang, 'student_id' => $stArjuna, 'status' => 'present', 'note' => null, 'updated_at' => $now],
            ['session_id' => $sessBintang, 'student_id' => $stNaufal, 'status' => 'sick',    'note' => 'Batuk ringan, istirahat di rumah', 'updated_at' => $now],
            ['session_id' => $sessBintang, 'student_id' => $stRania,  'status' => 'present', 'note' => null, 'updated_at' => $now],
            ['session_id' => $sessMentari, 'student_id' => $stAlya,   'status' => 'present', 'note' => null, 'updated_at' => $now],
            ['session_id' => $sessMentari, 'student_id' => $stBagas,  'status' => 'present', 'note' => null, 'updated_at' => $now],
        ]);

        // 6. Pengajuan izin tertunda
        $this->db->table('leave_requests')->insert([
            'id'           => Uuid::v7(),
            'school_id'    => $sKbt,
            'student_id'   => $stKirana,
            'requested_by' => $uWaliBudi,
            'type'         => 'excused',
            'date_from'    => date('Y-m-d', strtotime($today . ' +1 day')),
            'date_to'      => date('Y-m-d', strtotime($today . ' +1 day')),
            'reason'       => 'Kontrol imunisasi rutin ke dokter anak.',
            'status'       => 'pending',
            'created_at'   => $now,
        ]);

        // 7. Feed aktivitas + gambar WebP ringan hasil render GD di writable/media
        $post1 = Uuid::v7();
        $post2 = Uuid::v7();
        $post3 = Uuid::v7();

        $this->db->table('posts')->insertBatch([
            [
                'id' => $post1, 'school_id' => $sKbt, 'class_id' => $cBintang, 'author_id' => $uGuru1,
                'body' => 'Pagi ini anak-anak TK A Bintang menyusun balok kayu berpola jembatan dan belajar menghitung sisi bangun ruang bersama.',
                'visibility' => 'class', 'created_at' => gmdate('Y-m-d H:i:s', time() - 5400),
            ],
            [
                'id' => $post2, 'school_id' => $sKbt, 'class_id' => $cBintang, 'author_id' => $uGuru1,
                'body' => 'Arjuna berhasil menyelesaikan lukisan cat air bertema kebun bunga dan merapikan kuasnya sendiri.',
                'visibility' => 'tagged_only', 'created_at' => gmdate('Y-m-d H:i:s', time() - 2400),
            ],
            [
                'id' => $post3, 'school_id' => $sKbt, 'class_id' => null, 'author_id' => $uAdminKbt,
                'body' => 'Pengumuman: Jumat pekan depan kegiatan makan sehat bersama. Mohon bekali anak buah potong dalam wadah bertulis nama.',
                'visibility' => 'class', 'created_at' => gmdate('Y-m-d H:i:s', time() - 900),
            ],
        ]);

        $this->db->table('post_students')->insertBatch([
            ['post_id' => $post1, 'student_id' => $stArjuna],
            ['post_id' => $post1, 'student_id' => $stRania],
            ['post_id' => $post2, 'student_id' => $stArjuna],
        ]);

        $img1 = $this->generateSampleArtwork($sKbt, 'blocks');
        $img2 = $this->generateSampleArtwork($sKbt, 'watercolor');
        if ($img1 !== null) {
            $this->db->table('post_media')->insert($img1 + ['id' => Uuid::v7(), 'post_id' => $post1, 'position' => 0]);
        }
        if ($img2 !== null) {
            $this->db->table('post_media')->insert($img2 + ['id' => Uuid::v7(), 'post_id' => $post2, 'position' => 0]);
        }

        // 8. Tagihan, pembayaran, & ledger di ketiga cabang
        $period = date('Ym', strtotime($today));
        $this->db->table('invoice_counters')->insertBatch([
            ['school_id' => $sKbt, 'period' => $period, 'last_no' => 3],
            ['school_id' => $sBsd, 'period' => $period, 'last_no' => 2],
            ['school_id' => $sBdg, 'period' => $period, 'last_no' => 1],
        ]);

        $invArjunaPaid = Uuid::v7();
        $invKiranaOpen = Uuid::v7();
        $invNaufalLate = Uuid::v7();
        $invAlyaPaid   = Uuid::v7();
        $invBagasOpen  = Uuid::v7();
        $invDaffaOpen  = Uuid::v7();

        $dueSoon = date('Y-m-d', strtotime($today . ' +5 days'));
        $duePast = date('Y-m-d', strtotime($today . ' -4 days'));

        $this->db->table('invoices')->insertBatch([
            [
                'id' => $invArjunaPaid, 'school_id' => $sKbt, 'student_id' => $stArjuna,
                'number' => "INV/KBT/{$period}/0001", 'title' => 'SPP & Kegiatan Desember 2026',
                'status' => 'paid', 'total_amount' => 850000, 'paid_amount' => 850000,
                'due_date' => $today, 'idempotency_key' => "seed:{$stArjuna}", 'created_by' => $uAdminKbt, 'created_at' => $now,
            ],
            [
                'id' => $invKiranaOpen, 'school_id' => $sKbt, 'student_id' => $stKirana,
                'number' => "INV/KBT/{$period}/0002", 'title' => 'SPP Kelompok Bermain Desember 2026',
                'status' => 'issued', 'total_amount' => 650000, 'paid_amount' => 0,
                'due_date' => $dueSoon, 'idempotency_key' => "seed:{$stKirana}", 'created_by' => $uAdminKbt, 'created_at' => $now,
            ],
            [
                'id' => $invNaufalLate, 'school_id' => $sKbt, 'student_id' => $stNaufal,
                'number' => "INV/KBT/{$period}/0003", 'title' => 'SPP & Katering November 2026',
                'status' => 'overdue', 'total_amount' => 900000, 'paid_amount' => 0,
                'due_date' => $duePast, 'idempotency_key' => "seed:{$stNaufal}", 'created_by' => $uAdminKbt, 'created_at' => $now,
            ],
            [
                'id' => $invAlyaPaid, 'school_id' => $sBsd, 'student_id' => $stAlya,
                'number' => "INV/BSD/{$period}/0001", 'title' => 'SPP TK B Desember 2026',
                'status' => 'paid', 'total_amount' => 950000, 'paid_amount' => 950000,
                'due_date' => $today, 'idempotency_key' => "seed:{$stAlya}", 'created_by' => $uAdminBsd, 'created_at' => $now,
            ],
            [
                'id' => $invBagasOpen, 'school_id' => $sBsd, 'student_id' => $stBagas,
                'number' => "INV/BSD/{$period}/0002", 'title' => 'SPP TK B Desember 2026',
                'status' => 'issued', 'total_amount' => 950000, 'paid_amount' => 0,
                'due_date' => $dueSoon, 'idempotency_key' => "seed:{$stBagas}", 'created_by' => $uAdminBsd, 'created_at' => $now,
            ],
            [
                'id' => $invDaffaOpen, 'school_id' => $sBdg, 'student_id' => $stDaffa,
                'number' => "INV/BDG/{$period}/0001", 'title' => 'SPP TK A Desember 2026',
                'status' => 'issued', 'total_amount' => 750000, 'paid_amount' => 0,
                'due_date' => $dueSoon, 'idempotency_key' => "seed:{$stDaffa}", 'created_by' => $uAdminBdg, 'created_at' => $now,
            ],
        ]);

        $this->db->table('invoice_items')->insertBatch([
            ['id' => Uuid::v7(), 'invoice_id' => $invArjunaPaid, 'description' => 'SPP Bulanan TK A', 'amount' => 700000],
            ['id' => Uuid::v7(), 'invoice_id' => $invArjunaPaid, 'description' => 'Bahan Prakarya & Seni', 'amount' => 150000],
            ['id' => Uuid::v7(), 'invoice_id' => $invKiranaOpen, 'description' => 'SPP Bulanan Kelompok Bermain', 'amount' => 650000],
            ['id' => Uuid::v7(), 'invoice_id' => $invNaufalLate, 'description' => 'SPP Bulanan TK A', 'amount' => 700000],
            ['id' => Uuid::v7(), 'invoice_id' => $invNaufalLate, 'description' => 'Katering Sehat', 'amount' => 200000],
            ['id' => Uuid::v7(), 'invoice_id' => $invAlyaPaid,   'description' => 'SPP Bulanan TK B', 'amount' => 950000],
            ['id' => Uuid::v7(), 'invoice_id' => $invBagasOpen,  'description' => 'SPP Bulanan TK B', 'amount' => 950000],
            ['id' => Uuid::v7(), 'invoice_id' => $invDaffaOpen,  'description' => 'SPP Bulanan TK A', 'amount' => 750000],
        ]);

        $pay1 = Uuid::v7();
        $pay2 = Uuid::v7();
        $this->db->table('payments')->insertBatch([
            [
                'id' => $pay1, 'invoice_id' => $invArjunaPaid, 'school_id' => $sKbt,
                'provider' => 'manual', 'provider_ref' => "QRIS-KBT-{$period}-0001", 'method' => 'qris',
                'amount' => 850000, 'status' => 'paid', 'paid_at' => $now, 'recorded_by' => $uAdminKbt,
                'note' => 'QRIS Yayasan terverifikasi', 'created_at' => $now,
            ],
            [
                'id' => $pay2, 'invoice_id' => $invAlyaPaid, 'school_id' => $sBsd,
                'provider' => 'manual', 'provider_ref' => "VA-BSD-{$period}-0001", 'method' => 'va',
                'amount' => 950000, 'status' => 'paid', 'paid_at' => $now, 'recorded_by' => $uAdminBsd,
                'note' => 'Virtual Account BCA', 'created_at' => $now,
            ],
        ]);

        $this->db->table('ledger_entries')->insertBatch([
            ['id' => Uuid::v7(), 'school_id' => $sKbt, 'invoice_id' => $invArjunaPaid, 'payment_id' => null,  'entry_type' => 'charge',  'amount' => 850000, 'created_at' => $now],
            ['id' => Uuid::v7(), 'school_id' => $sKbt, 'invoice_id' => $invArjunaPaid, 'payment_id' => $pay1, 'entry_type' => 'payment', 'amount' => 850000, 'created_at' => $now],
            ['id' => Uuid::v7(), 'school_id' => $sKbt, 'invoice_id' => $invKiranaOpen, 'payment_id' => null,  'entry_type' => 'charge',  'amount' => 650000, 'created_at' => $now],
            ['id' => Uuid::v7(), 'school_id' => $sKbt, 'invoice_id' => $invNaufalLate, 'payment_id' => null,  'entry_type' => 'charge',  'amount' => 900000, 'created_at' => $now],
            ['id' => Uuid::v7(), 'school_id' => $sBsd, 'invoice_id' => $invAlyaPaid,   'payment_id' => null,  'entry_type' => 'charge',  'amount' => 950000, 'created_at' => $now],
            ['id' => Uuid::v7(), 'school_id' => $sBsd, 'invoice_id' => $invAlyaPaid,   'payment_id' => $pay2, 'entry_type' => 'payment', 'amount' => 950000, 'created_at' => $now],
            ['id' => Uuid::v7(), 'school_id' => $sBsd, 'invoice_id' => $invBagasOpen,  'payment_id' => null,  'entry_type' => 'charge',  'amount' => 950000, 'created_at' => $now],
            ['id' => Uuid::v7(), 'school_id' => $sBdg, 'invoice_id' => $invDaffaOpen,  'payment_id' => null,  'entry_type' => 'charge',  'amount' => 750000, 'created_at' => $now],
        ]);

        // 9. Notifikasi awal untuk wali
        $this->db->table('notifications')->insertBatch([
            [
                'id' => Uuid::v7(), 'user_id' => $uWaliBudi, 'type' => 'post',
                'title' => 'Aktivitas baru untuk anak Anda',
                'body' => 'Siti Nurhaliza, S.Pd. membagikan aktivitas di TK A Bintang.',
                'link' => 'feed', 'push_status' => 'skipped', 'created_at' => $now,
            ],
            [
                'id' => Uuid::v7(), 'user_id' => $uWaliBudi, 'type' => 'invoice_issued',
                'title' => 'SPP Kelompok Bermain Desember 2026',
                'body' => 'Tagihan sebesar Rp 650.000 jatuh tempo ' . tgl($dueSoon) . '.',
                'link' => 'invoices/' . $invKiranaOpen, 'push_status' => 'skipped', 'created_at' => $now,
            ],
        ]);

        $this->seedExtendedModulesIfEmpty();
    }

    /**
     * Isi contoh milestone perkembangan & diskusi wali–guru bila tabel baru masih kosong.
     */
    private function seedExtendedModulesIfEmpty(): void
    {
        if ($this->db->table('student_milestones')->countAllResults() > 0) {
            return;
        }

        $arjuna = $this->db->table('students')->where('nickname', 'Arjuna')->get()->getRowArray();
        $kirana = $this->db->table('students')->where('nickname', 'Kirana')->get()->getRowArray();
        $alya   = $this->db->table('students')->where('nickname', 'Alya')->get()->getRowArray();
        $guru1  = $this->db->table('users')->where('email', 'guru.bintang@tunascendekia.sch.id')->get()->getRowArray();
        $guru2  = $this->db->table('users')->where('email', 'guru.pelangi@tunascendekia.sch.id')->get()->getRowArray();
        $guruB  = $this->db->table('users')->where('email', 'guru.mentari@tunascendekia.sch.id')->get()->getRowArray();
        $budi   = $this->db->table('users')->where('email', 'budi.santoso@gmail.com')->get()->getRowArray();

        if ($arjuna === null || $guru1 === null || $budi === null) {
            return;
        }

        $now   = gmdate('Y-m-d H:i:s');
        $today = (new \DateTimeImmutable('now', new \DateTimeZone('Asia/Jakarta')))->format('Y-m-d');

        $milestones = [
            [
                'id' => Uuid::v7(), 'school_id' => $arjuna['school_id'], 'student_id' => $arjuna['id'],
                'recorded_by' => $guru1['id'], 'domain' => 'motorik',
                'title' => 'Menggunting pola garis lengkung dan menempel rapi sesuai batas bentuk',
                'scale' => 'achieved',
                'observation' => 'Koordinasi mata dan tangan Arjuna makin stabil; mampu merapikan sisa kertas ke tempat sampah.',
                'observed_on' => $today, 'created_at' => $now,
            ],
            [
                'id' => Uuid::v7(), 'school_id' => $arjuna['school_id'], 'student_id' => $arjuna['id'],
                'recorded_by' => $guru1['id'], 'domain' => 'sosial_emosional',
                'title' => 'Berbagi giliran balok kayu dan membantu teman menyusun menara',
                'scale' => 'achieved',
                'observation' => 'Sabar menunggu giliran tanpa diingatkan guru.',
                'observed_on' => $today, 'created_at' => $now,
            ],
        ];
        if ($kirana !== null && $guru2 !== null) {
            $milestones[] = [
                'id' => Uuid::v7(), 'school_id' => $kirana['school_id'], 'student_id' => $kirana['id'],
                'recorded_by' => $guru2['id'], 'domain' => 'bahasa',
                'title' => 'Menyebutkan 5 nama warna dasar saat bercerita bergambar',
                'scale' => 'developing',
                'observation' => 'Sudah lancar menyebutkan merah, biru, kuning, hijau; sedang berlatih jingga.',
                'observed_on' => $today, 'created_at' => $now,
            ];
        }
        if ($alya !== null && $guruB !== null) {
            $milestones[] = [
                'id' => Uuid::v7(), 'school_id' => $alya['school_id'], 'student_id' => $alya['id'],
                'recorded_by' => $guruB['id'], 'domain' => 'kognitif',
                'title' => 'Mengelompokkan benda berdasarkan ukuran kecil–sedang–besar',
                'scale' => 'achieved',
                'observation' => 'Menyelesaikan permainan klasifikasi dalam satu kali instruksi.',
                'observed_on' => $today, 'created_at' => $now,
            ];
        }
        $this->db->table('student_milestones')->insertBatch($milestones);

        $threadId = Uuid::v7();
        $t1       = gmdate('Y-m-d H:i:s', time() - 3600);
        $t2       = gmdate('Y-m-d H:i:s', time() - 1800);
        $this->db->table('message_threads')->insert([
            'id'              => $threadId,
            'school_id'       => $arjuna['school_id'],
            'student_id'      => $arjuna['id'],
            'subject'         => 'Bekal makan siang & pengingat alergi kacang',
            'created_by'      => $budi['id'],
            'last_message_at' => $t2,
            'created_at'      => $t1,
        ]);
        $this->db->table('messages')->insertBatch([
            [
                'id'         => Uuid::v7(),
                'thread_id'  => $threadId,
                'sender_id'  => $budi['id'],
                'body'       => 'Selamat pagi Bu Siti, hari ini Arjuna membawa bekal nasi tim ayam dan pepaya. Mohon dibantu agar tidak bertukar camilan kacang dengan teman ya, Bu.',
                'created_at' => $t1,
            ],
            [
                'id'         => Uuid::v7(),
                'thread_id'  => $threadId,
                'sender_id'  => $guru1['id'],
                'body'       => 'Selamat pagi Pak Budi, baik sudah kami catat. Tadi saat jam kudapan Arjuna makan bekalnya sampai habis dengan lahap.',
                'created_at' => $t2,
            ],
        ]);
        $this->db->table('thread_reads')->insert([
            'thread_id'    => $threadId,
            'user_id'      => $guru1['id'],
            'last_read_at' => $t2,
        ]);
    }

    /**
     * Buat ilustrasi bidang warna aktivitas kelas dalam WebP ringan (< 30 KB) agar feed contoh
     * memiliki media tervalidasi tanpa mengambil gambar eksternal.
     *
     * @return array{storage_key:string, thumb_key:string, mime_type:string, size_bytes:int, width:int, height:int, duration_ms:null}|null
     */
    private function generateSampleArtwork(string $schoolId, string $theme): ?array
    {
        if (! function_exists('imagewebp')) {
            return null;
        }

        $w   = 960;
        $h   = 640;
        $img = imagecreatetruecolor($w, $h);

        $bg     = imagecolorallocate($img, 238, 246, 245); // primary-50
        $teal   = imagecolorallocate($img, 47, 111, 107);  // primary-600
        $amber  = imagecolorallocate($img, 242, 165, 65);  // accent-500
        $sage   = imagecolorallocate($img, 128, 179, 168);
        $cream  = imagecolorallocate($img, 252, 248, 240);
        $charc  = imagecolorallocate($img, 44, 54, 60);

        imagefilledrectangle($img, 0, 0, $w, $h, $bg);
        imagefilledrectangle($img, 48, 48, $w - 48, $h - 48, $cream);

        if ($theme === 'blocks') {
            // Susunan balok kayu & jembatan
            imagefilledrectangle($img, 140, 420, 820, 460, $charc);
            imagefilledrectangle($img, 200, 280, 310, 420, $teal);
            imagefilledrectangle($img, 650, 280, 760, 420, $teal);
            imagefilledrectangle($img, 180, 230, 780, 280, $amber);
            imagefilledpolygon($img, [480, 120, 370, 230, 590, 230], $sage);
            imagefilledellipse($img, 480, 350, 110, 110, $amber);
        } else {
            // Lukisan kebun bunga cat air
            imagefilledrectangle($img, 48, 440, $w - 48, $h - 48, $sage);
            foreach ([240, 480, 720] as $cx) {
                imagefilledrectangle($img, $cx - 6, 280, $cx + 6, 440, $teal);
                imagefilledellipse($img, $cx, 250, 130, 130, $amber);
                imagefilledellipse($img, $cx, 250, 54, 54, $teal);
            }
            imagefilledellipse($img, 800, 130, 90, 90, $amber);
        }

        $base     = $schoolId . '/' . gmdate('Y/m') . '/' . Uuid::v7();
        $mainKey  = $base . '.webp';
        $thumbKey = $base . '_t.webp';
        $root     = WRITEPATH . 'media' . DIRECTORY_SEPARATOR;
        $mainPath = $root . str_replace('/', DIRECTORY_SEPARATOR, $mainKey);
        $thPath   = $root . str_replace('/', DIRECTORY_SEPARATOR, $thumbKey);

        if (! is_dir(dirname($mainPath))) {
            mkdir(dirname($mainPath), 0775, true);
        }

        imagewebp($img, $mainPath, 80);

        $tw    = 480;
        $th    = 320;
        $thumb = imagecreatetruecolor($tw, $th);
        imagecopyresampled($thumb, $img, 0, 0, 0, 0, $tw, $th, $w, $h);
        imagewebp($thumb, $thPath, 72);

        return [
            'storage_key' => $mainKey,
            'thumb_key'   => $thumbKey,
            'mime_type'   => 'image/webp',
            'size_bytes'  => (int) filesize($mainPath),
            'width'       => $w,
            'height'      => $h,
            'duration_ms' => null,
        ];
    }
}
