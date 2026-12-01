<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Tabel CMS untuk Landing Page Company Profile (standar tema WordPress Astra):
 *  - cms_sections : blok konten utama (hero, montessori, about, vision_mission, contact, astra_style)
 *  - cms_items    : daftar kartu berulang (montessori, program, facility, gallery, teacher)
 */
class CreateCmsLandingTables extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'section_key' => ['type' => 'VARCHAR', 'constraint' => 40],
            'title'       => ['type' => 'VARCHAR', 'constraint' => 160, 'default' => ''],
            'subtitle'    => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'body'        => ['type' => 'TEXT', 'null' => true],
            'image_path'  => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'meta_json'   => ['type' => 'LONGTEXT', 'null' => true],
            'is_visible'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'updated_by'  => ['type' => 'CHAR', 'constraint' => 36, 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('section_key');
        $this->forge->createTable('cms_sections', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        $this->forge->addField([
            'id'          => ['type' => 'CHAR', 'constraint' => 36],
            'item_type'   => ['type' => 'VARCHAR', 'constraint' => 24],
            'title'       => ['type' => 'VARCHAR', 'constraint' => 140],
            'subtitle'    => ['type' => 'VARCHAR', 'constraint' => 140, 'null' => true],
            'description' => ['type' => 'TEXT', 'null' => true],
            'image_path'  => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'badge_text'  => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'sort_order'  => ['type' => 'INT', 'default' => 0],
            'is_active'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_by'  => ['type' => 'CHAR', 'constraint' => 36, 'null' => true],
            'created_at'  => ['type' => 'DATETIME', 'null' => true],
            'updated_at'  => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey(['item_type', 'is_active', 'sort_order'], false, false, 'idx_cms_items_type');
        $this->forge->createTable('cms_items', true, ['ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);

        $now = gmdate('Y-m-d H:i:s');

        // Seed konten awal Company Profile Montessori yang profesional (dapat diubah penuh di /cms).
        $this->db->table('cms_sections')->insertBatch([
            [
                'section_key' => 'astra_style',
                'title'       => 'Pengaturan Tema Astra',
                'subtitle'    => 'Konfigurasi tampilan landing page',
                'body'        => null,
                'image_path'  => null,
                'meta_json'   => json_encode([
                    'container_width' => '1200',
                    'primary_color'   => '#2F6F6B',
                    'accent_color'    => '#E08E2B',
                    'surface_tint'    => '#F6F8F8',
                    'button_radius'   => '6',
                ], JSON_UNESCAPED_UNICODE),
                'is_visible'  => 1,
                'updated_at'  => $now,
            ],
            [
                'section_key' => 'hero',
                'title'       => 'Menumbuhkan Kemandirian & Rasa Ingin Tahu Anak Sejak Dini',
                'subtitle'    => 'Pendidikan Anak Usia Dini Berbasis Montessori & Pengasuhan Hangat',
                'body'        => 'Lingkungan belajar yang tenang, terstruktur, dan aman untuk anak usia 1–6 tahun. Dilengkapi laporan kehadiran, aktivitas harian, serta dokumentasi perkembangan yang transparan bagi orang tua.',
                'image_path'  => 'assets/cms/defaults/hero.webp',
                'meta_json'   => json_encode([
                    'eyebrow'        => 'Pendaftaran Tahun Ajaran Baru Dibuka',
                    'cta_primary'    => 'Jadwalkan Kunjungan',
                    'cta_secondary'  => 'Lihat Program Kami',
                    'stat_1_val'     => '1 : 6',
                    'stat_1_lbl'     => 'Rasio Guru & Anak',
                    'stat_2_val'     => 'Montessori',
                    'stat_2_lbl'     => 'Kurikulum Terpadu',
                    'stat_3_val'     => 'Harian',
                    'stat_3_lbl'     => 'Laporan Wali Digital',
                    'stat_4_val'     => 'Aman',
                    'stat_4_lbl'     => 'Ruang Ramah Anak',
                ], JSON_UNESCAPED_UNICODE),
                'is_visible'  => 1,
                'updated_at'  => $now,
            ],
            [
                'section_key' => 'montessori',
                'title'       => 'Pendekatan Pendidikan Montessori',
                'subtitle'    => 'Belajar melalui pengalaman langsung, kebebasan terarah, dan rasa hormat pada ritme unik setiap anak.',
                'body'        => 'Di ruang kelas Montessori, anak tidak sekadar mendengarkan instruksi, melainkan aktif mengeksplorasi alat peraga konkret yang dirancang sesuai tahap perkembangan usianya. Guru berperan sebagai pembimbing yang mengamati dan mendampingi dengan penuh kehangatan.',
                'image_path'  => null,
                'meta_json'   => json_encode(['eyebrow' => 'Metode Pembelajaran'], JSON_UNESCAPED_UNICODE),
                'is_visible'  => 1,
                'updated_at'  => $now,
            ],
            [
                'section_key' => 'about',
                'title'       => 'Tentang Sekolah Kami',
                'subtitle'    => 'Mitra tepercaya keluarga dalam membangun fondasi karakter, kemandirian, dan kebahagiaan belajar anak.',
                'body'        => "Didirikan sebagai ruang tumbuh yang hangat dan profesional, sekolah kami memadukan filosofi Montessori, stimulasi motorik-sosial, serta keterbukaan komunikasi harian bersama orang tua.\n\nSetiap cabang dikelola dengan standar keselamatan, kebersihan, dan rasio pendampingan yang konsisten agar anak merasa aman, dihargai, dan siap melangkah ke jenjang pendidikan berikutnya.",
                'image_path'  => 'assets/cms/defaults/about.webp',
                'meta_json'   => json_encode([
                    'eyebrow'    => 'Profil Lembaga',
                    'highlights' => "Lingkungan kelas tertata rapi dengan material kayu alami ramah anak\nKomunikasi transparan antara guru kelas dan wali setiap hari\nObservasi perkembangan 5 aspek: motorik, kognitif, bahasa, sosial-emosional, dan kemandirian",
                ], JSON_UNESCAPED_UNICODE),
                'is_visible'  => 1,
                'updated_at'  => $now,
            ],
            [
                'section_key' => 'vision_mission',
                'title'       => 'Visi & Misi Lembaga',
                'subtitle'    => 'Arah pendidikan yang menumbuhkan pribadi mandiri, berempati, dan gemar belajar sepanjang hayat.',
                'body'        => 'Menjadi lembaga pendidikan anak usia dini dan pengasuhan berbasis Montessori yang hangat, terpercaya, dan unggul dalam membentuk generasi yang mandiri, berakhlak baik, serta mencintai proses belajar.',
                'image_path'  => null,
                'meta_json'   => json_encode([
                    'eyebrow'  => 'Komitmen Kami',
                    'missions' => "Menyediakan lingkungan belajar Montessori yang aman, tenang, dan merangsang kemandirian anak.\nMendampingi tumbuh kembang setiap anak secara personal sesuai tahap usia dan minatnya.\nMembangun kemitraan aktif serta transparan bersama orang tua melalui laporan perkembangan berkala.\nMengembangkan kompetensi tim pendidik secara berkelanjutan dalam pedagogi anak usia dini.",
                ], JSON_UNESCAPED_UNICODE),
                'is_visible'  => 1,
                'updated_at'  => $now,
            ],
            [
                'section_key' => 'contact',
                'title'       => 'Jadwalkan Kunjungan Sekolah',
                'subtitle'    => 'Kenali ruang kelas, metode Montessori, dan tim pendidik kami secara langsung bersama buah hati Anda.',
                'body'        => 'Tim admisi kami siap membantu menjadwalkan sesi kunjungan (school tour) dan konsultasi pemilihan program yang paling sesuai dengan usia anak.',
                'image_path'  => null,
                'meta_json'   => json_encode([
                    'whatsapp'  => '6281280009000',
                    'phone'     => '(021) 720-4510',
                    'email'     => 'admisi@tunascendekia.sch.id',
                    'hours'     => 'Senin – Jumat, 07.30 – 16.00 WIB',
                    'address'   => 'Jl. Wolter Monginsidi No. 48, Kebayoran Baru, Jakarta Selatan',
                ], JSON_UNESCAPED_UNICODE),
                'is_visible'  => 1,
                'updated_at'  => $now,
            ],
        ]);

        $items = [
            // 4 Pilar Montessori
            ['montessori', 'Practical Life (Kemandirian)', 'Keterampilan Sehari-hari', 'Anak berlatih menuang, mengancing, merapikan alat, dan merawat lingkungan untuk membangun konsentrasi, koordinasi motorik halus, serta rasa percaya diri.', 'Pilar 01', 1, 'assets/cms/defaults/program_toddler.webp'],
            ['montessori', 'Sensorial (Kepekaan Indera)', 'Eksplorasi Konkret', 'Alat peraga khusus membantu anak membedakan bentuk, ukuran, tekstur, warna, dan bunyi sebagai fondasi logika berpikir yang teratur.', 'Pilar 02', 2, 'assets/cms/defaults/program_montessori.webp'],
            ['montessori', 'Bahasa & Literasi Awal', 'Komunikasi Ekspresif', 'Pengayaan kosakata, fonik huruf raba (sandpaper letters), bercerita, dan kesadaran bunyi yang menumbuhkan kecintaan membaca tanpa paksaan.', 'Pilar 03', 3, 'assets/cms/defaults/program_literacy.webp'],
            ['montessori', 'Matematika & Budaya', 'Logika & Wawasan Dunia', 'Pengenalan konsep bilangan melalui benda nyata, sains sederhana, alam, seni, dan keberagaman budaya Indonesia sejak usia dini.', 'Pilar 04', 4, 'assets/cms/defaults/hero.webp'],

            // 4 Program Pendidikan
            ['program', 'Toddler & Daycare', 'Usia 1 – 2,5 Tahun', 'Pendampingan hangat dengan stimulasi sensori, motorik kasar-halus, rutinitas makan sehat, dan waktu istirahat yang teratur seperti di rumah.', 'Half / Full Day', 1, 'assets/cms/defaults/program_toddler.webp'],
            ['program', 'Playgroup (KB Montessori)', 'Usia 2,5 – 4 Tahun', 'Pengenalan kegiatan Practical Life, sosialisasi positif bersama teman sebaya, ekspresi seni, musik, dan kemandirian dasar.', '3–5 Hari / Minggu', 2, 'assets/cms/defaults/gallery_cooking.webp'],
            ['program', 'Kindergarten A (TK A)', 'Usia 4 – 5 Tahun', 'Eksplorasi mendalam area Sensorial, Bahasa, Matematika konkret, proyek alam, dan pengembangan kemampuan komunikasi dua arah.', 'Senin – Jumat', 3, 'assets/cms/defaults/program_montessori.webp'],
            ['program', 'Kindergarten B (TK B)', 'Usia 5 – 6 Tahun', 'Pematangan literasi, numerasi logis, kerja kelompok, regulasi emosi, dan kesiapan menyeluruh memasuki Sekolah Dasar.', 'Persiapan SD', 4, 'assets/cms/defaults/program_literacy.webp'],

            // 6 Fasilitas
            ['facility', 'Ruang Kelas Montessori Alami', 'Pencahayaan & Sirkulasi Optimal', 'Rak terbuka setinggi anak berisi aparatus Montessori berbahan kayu alami yang tertata sistematis dan aman.', 'Ruang Belajar', 1, 'assets/cms/defaults/hero.webp'],
            ['facility', 'Taman Bermain & Kebun Mini', 'Area Outdoor Teduh', 'Sarana permainan motorik kasar, bak pasir edukatif, serta kebun tanaman tempat anak belajar merawat alam.', 'Outdoor', 2, 'assets/cms/defaults/facility_outdoor.webp'],
            ['facility', 'Pojok Baca & Literasi', 'Koleksi Buku Bergambar Pilihan', 'Ruang baca nyaman berkarpet lembut dengan buku cerita dwibahasa untuk menumbuhkan minat baca harian.', 'Literasi', 3, 'assets/cms/defaults/facility_library.webp'],
            ['facility', 'Dapur Nutrisi & Katering Sehat', 'Menu Seimbang Bebas MSG', 'Penyajian kudapan dan makan siang bergizi yang diawasi sesuai catatan alergi masing-masing siswa.', 'Kesehatan', 4, 'assets/cms/defaults/facility_kitchen.webp'],
            ['facility', 'Ruang UKS & Tumbuh Kembang', 'Pemantauan Berkala', 'Ruang kesehatan bersih untuk istirahat anak serta pencatatan tinggi, berat badan, dan observasi rutin.', 'Medis Ringan', 5, 'assets/cms/defaults/about.webp'],
            ['facility', 'Keamanan & Portal Wali Digital', 'Akses Terkendali', 'Sistem penjemputan terverifikasi, area tertutup aman, serta aplikasi laporan harian bagi orang tua.', 'Keamanan', 6, 'assets/cms/defaults/program_montessori.webp'],

            // 4 Galeri Kegiatan
            ['gallery', 'Eksplorasi Alat Sensorial Menara Merah Muda', 'Area Sensorial · TK A', 'Anak melatih konsentrasi, koordinasi mata-tangan, dan pemahaman gradasi ukuran secara mandiri di atas matras kerja.', 'Montessori', 1, 'assets/cms/defaults/program_montessori.webp'],
            ['gallery', 'Praktik Menanam & Merawat Kebun Kelas', 'Kegiatan Outdoor · Playgroup', 'Mengenal proses pertumbuhan tanaman, tanggung jawab menyiram, dan mencintai lingkungan sejak dini.', 'Alam & Sains', 2, 'assets/cms/defaults/gallery_garden.webp'],
            ['gallery', 'Kelas Memasak Kecil & Nutrisi Buah', 'Practical Life · Daycare & KB', 'Berlatih mengupas, memotong buah dengan pisau aman anak, serta menikmati camilan sehat buatan sendiri.', 'Kemandirian', 3, 'assets/cms/defaults/gallery_cooking.webp'],
            ['gallery', 'Panggung Cerita & Hari Budaya Nusantara', 'Kegiatan Tematik · Seluruh Kelas', 'Menumbuhkan keberanian berbicara di depan teman, mengenal busana daerah, dan menghargai keberagaman.', 'Seni & Budaya', 4, 'assets/cms/defaults/facility_library.webp'],

            // 4 Tim Pengajar
            ['teacher', 'Dra. Ratna Sari Dewi', 'Direktris & Pembina Kurikulum', 'Berpengalaman lebih dari 15 tahun dalam pendidikan anak usia dini dan pengembangan standar mutu Montessori multi-cabang.', 'Sertifikasi Montessori', 1, 'assets/cms/defaults/teacher_1.webp'],
            ['teacher', 'Nadia Kusuma, S.Pd.', 'Koordinator Akademik & Guru TK', 'Lulusan Pendidikan Guru PAUD dengan spesialisasi literasi awal, observasi perkembangan anak, dan pendampingan kelas TK.', 'S.Pd. PAUD', 2, null],
            ['teacher', 'Lestari Handayani, S.Psi.', 'Pembimbing Tumbuh Kembang', 'Fokus pada regulasi emosi, adaptasi anak usia dini, dan konsultasi pola asuh kolaboratif bersama orang tua.', 'Psikologi Anak', 3, null],
            ['teacher', 'Siti Rahmawati, S.Pd.', 'Guru Kelas Playgroup & Practical Life', 'Pendidik hangat yang mendampingi stimulasi sensori, kemandirian harian, dan kegiatan seni kreatif kelas usia 2–4 tahun.', 'Pendidik Senior', 4, null],
        ];

        $batch = [];
        $seq   = 1;
        foreach ($items as [$type, $title, $sub, $desc, $badge, $order, $img]) {
            $batch[] = [
                'id'          => sprintf('01937000-0000-7000-8000-%012d', $seq++),
                'item_type'   => $type,
                'title'       => $title,
                'subtitle'    => $sub,
                'description' => $desc,
                'image_path'  => $img,
                'badge_text'  => $badge,
                'sort_order'  => $order,
                'is_active'   => 1,
                'created_at'  => $now,
                'updated_at'  => $now,
            ];
        }
        $this->db->table('cms_items')->insertBatch($batch);
    }

    public function down(): void
    {
        $this->forge->dropTable('cms_items', true);
        $this->forge->dropTable('cms_sections', true);
    }
}
