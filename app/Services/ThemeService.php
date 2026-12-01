<?php

namespace App\Services;

use App\Exceptions\AccessDenied;
use App\Exceptions\DomainError;
use App\Libraries\Uuid;
use CodeIgniter\HTTP\Files\UploadedFile;

/**
 * Layanan Tema Template Adaptif & Kalender Hari Nasional.
 *
 * Seluruh palet warna & gambar latar disimpan di tabel `theme_palettes` sehingga dapat
 * diubah langsung, ditambah, atau dikembalikan ke bawaan melalui halaman `/themes`.
 */
final class ThemeService
{
    public const MOTIFS = [
        'none'     => 'Tanpa Emblem (Harian)',
        'flag'     => 'Bendera Kebangsaan',
        'starbook' => 'Buku & Bintang Pendidikan',
        'batik'    => 'Kawung Batik Nusantara',
        'sunleaf'  => 'Mentari & Tunas Anak',
        'crescent' => 'Bintang Segi Delapan Harmoni',
    ];

    /**
     * Bawaan pabrik (dipakai untuk inisialisasi awal & tombol Reset Palet).
     *
     * @var array<string, array{label:string, motif:string, primary_600:string, primary_700:string, primary_50:string, accent_500:string, bg_asset:string, bg_opacity:int}>
     */
    public const PALETTES = [
        'default' => [
            'label'           => 'Standar Harian (Toska Tenang)',
            'motif'           => 'none',
            'primary_600'     => '#2F6F6B',
            'primary_700'     => '#245855',
            'primary_50'      => '#EEF6F5',
            'accent_500'      => '#F2A541',
            'text_primary'    => '#1C2226',
            'text_secondary'  => '#5B666B',
            'text_on_primary' => '#FFFFFF',
            'bg_asset'        => '',
            'bg_opacity'      => 18,
        ],
        'kemerdekaan' => [
            'label'           => 'Merah Putih Kebangsaan',
            'motif'           => 'flag',
            'primary_600'     => '#9E2A2B',
            'primary_700'     => '#7D1F20',
            'primary_50'      => '#FBF1F1',
            'accent_500'      => '#D9822B',
            'text_primary'    => '#241919',
            'text_secondary'  => '#665252',
            'text_on_primary' => '#FFFFFF',
            'bg_asset'        => 'assets/themes/kemerdekaan.webp',
            'bg_opacity'      => 22,
        ],
        'pendidikan' => [
            'label'           => 'Biru Cendekia Pendidikan',
            'motif'           => 'starbook',
            'primary_600'     => '#1F4E79',
            'primary_700'     => '#163A5C',
            'primary_50'      => '#EEF4FA',
            'accent_500'      => '#D4942A',
            'text_primary'    => '#172330',
            'text_secondary'  => '#4F5E6E',
            'text_on_primary' => '#FFFFFF',
            'bg_asset'        => 'assets/themes/pendidikan.webp',
            'bg_opacity'      => 22,
        ],
        'kartini_batik' => [
            'label'           => 'Soga Batik Nusantara',
            'motif'           => 'batik',
            'primary_600'     => '#6E3F28',
            'primary_700'     => '#542F1D',
            'primary_50'      => '#F9F3EF',
            'accent_500'      => '#C97A2B',
            'text_primary'    => '#281D16',
            'text_secondary'  => '#695649',
            'text_on_primary' => '#FFFFFF',
            'bg_asset'        => 'assets/themes/kartini_batik.webp',
            'bg_opacity'      => 22,
        ],
        'anak_ceria' => [
            'label'           => 'Hijau Tunas & Mentari Anak',
            'motif'           => 'sunleaf',
            'primary_600'     => '#256D4B',
            'primary_700'     => '#1B5237',
            'primary_50'      => '#EDF7F2',
            'accent_500'      => '#E0912D',
            'text_primary'    => '#18261F',
            'text_secondary'  => '#4E6358',
            'text_on_primary' => '#FFFFFF',
            'bg_asset'        => 'assets/themes/anak_ceria.webp',
            'bg_opacity'      => 22,
        ],
        'harmoni_raya' => [
            'label'           => 'Zamrud Teduh Hari Raya',
            'motif'           => 'crescent',
            'primary_600'     => '#1F6357',
            'primary_700'     => '#164B42',
            'primary_50'      => '#ECF6F4',
            'accent_500'      => '#C98A2C',
            'text_primary'    => '#172623',
            'text_secondary'  => '#4D635F',
            'text_on_primary' => '#FFFFFF',
            'bg_asset'        => 'assets/themes/harmoni_raya.webp',
            'bg_opacity'      => 22,
        ],
    ];

    /**
     * Inisialisasi otomatis palet bawaan & 11 Hari Nasional Indonesia bila tabel masih kosong.
     */
    public function ensureDefaultsSeeded(): void
    {
        $db  = db_connect();
        $now = now_utc();

        try {
            if ($db->table('theme_palettes')->countAllResults() === 0) {
                $pRows = [];
                foreach (self::PALETTES as $slug => $p) {
                    $pRows[] = [
                        'slug'            => $slug,
                        'label'           => $p['label'],
                        'motif'           => $p['motif'],
                        'primary_600'     => $p['primary_600'],
                        'primary_700'     => $p['primary_700'],
                        'primary_50'      => $p['primary_50'],
                        'accent_500'      => $p['accent_500'],
                        'text_primary'    => $p['text_primary'],
                        'text_secondary'  => $p['text_secondary'],
                        'text_on_primary' => $p['text_on_primary'],
                        'bg_asset'        => $p['bg_asset'] !== '' ? $p['bg_asset'] : null,
                        'bg_opacity'      => $p['bg_opacity'],
                        'is_builtin'      => 1,
                        'updated_at'      => $now,
                    ];
                }
                $db->table('theme_palettes')->insertBatch($pRows);
            }

            if ($db->table('national_days')->countAllResults() > 0) {
                return;
            }
        } catch (\Throwable) {
            return;
        }

        $rows = [
            [
                'name'          => 'Hari Kartini',
                'month_day'     => '04-21',
                'days_before'   => 1,
                'days_after'    => 1,
                'palette'       => 'kartini_batik',
                'greeting'      => 'Selamat memperingati Hari Kartini — menumbuhkan keberanian dan cita-cita anak sejak dini.',
                'activity_idea' => 'Mengenal profesi inspiratif dan bercerita tentang tokoh perempuan di keluarga.',
                'post_template' => 'Dalam rangka memperingati Hari Kartini, anak-anak hari ini belajar mengenal beragam cita-cita dan berbagi cerita tentang sosok ibu di rumah.',
            ],
            [
                'name'          => 'Hari Pendidikan Nasional',
                'month_day'     => '05-02',
                'days_before'   => 1,
                'days_after'    => 1,
                'palette'       => 'pendidikan',
                'greeting'      => 'Selamat Hari Pendidikan Nasional — belajar dengan gembira, tumbuh berkarakter.',
                'activity_idea' => 'Membaca buku cerita bergambar bersama dan membuat pembatas buku karya sendiri.',
                'post_template' => 'Selamat Hari Pendidikan Nasional. Hari ini anak-anak mengikuti kegiatan membaca nyaring dan membuat karya kreatif bersama teman sekelas.',
            ],
            [
                'name'          => 'Hari Kebangkitan Nasional',
                'month_day'     => '05-20',
                'days_before'   => 1,
                'days_after'    => 0,
                'palette'       => 'kemerdekaan',
                'greeting'      => 'Selamat memperingati Hari Kebangkitan Nasional — semangat bergotong royong sejak usia dini.',
                'activity_idea' => 'Permainan kerja sama tim menyusun menara balok dan merapikan ruang kelas bersama.',
                'post_template' => 'Memperingati Hari Kebangkitan Nasional, anak-anak berlatih gotong royong menyusun proyek kelas bersama.',
            ],
            [
                'name'          => 'Hari Lahir Pancasila',
                'month_day'     => '06-01',
                'days_before'   => 1,
                'days_after'    => 1,
                'palette'       => 'kemerdekaan',
                'greeting'      => 'Selamat memperingati Hari Lahir Pancasila — belajar saling menyayangi dalam keberagaman.',
                'activity_idea' => 'Mengenal 5 simbol sila Pancasila lewat puzzle bergambar sederhana.',
                'post_template' => 'Selamat Hari Lahir Pancasila. Pagi ini anak-anak mengenal simbol Garuda Pancasila dan belajar berbagi dengan teman.',
            ],
            [
                'name'          => 'Hari Anak Nasional',
                'month_day'     => '07-23',
                'days_before'   => 2,
                'days_after'    => 2,
                'palette'       => 'anak_ceria',
                'greeting'      => 'Selamat Hari Anak Nasional — Anak Terlindungi, Indonesia Maju.',
                'activity_idea' => 'Panggung ekspresi bakat anak, permainan tradisional di halaman, dan lingkaran cerita gembira.',
                'post_template' => 'Selamat Hari Anak Nasional! Hari ini sekolah merayakan keceriaan anak-anak melalui permainan gerak lagu dan ekspresi karya bebas.',
            ],
            [
                'name'          => 'HUT Kemerdekaan Republik Indonesia',
                'month_day'     => '08-17',
                'days_before'   => 3,
                'days_after'    => 2,
                'palette'       => 'kemerdekaan',
                'greeting'      => 'Dirgahayu Republik Indonesia — merayakan kemerdekaan dengan semangat dan keceriaan anak.',
                'activity_idea' => 'Kolase bendera Merah Putih dan permainan motorik kasar estafet bola warna.',
                'post_template' => 'Dirgahayu Republik Indonesia! Anak-anak menyemarakkan pekan kemerdekaan dengan membuat karya Merah Putih dan lomba ketangkasan gembira.',
            ],
            [
                'name'          => 'Hari Batik Nasional',
                'month_day'     => '10-02',
                'days_before'   => 1,
                'days_after'    => 1,
                'palette'       => 'kartini_batik',
                'greeting'      => 'Selamat Hari Batik Nasional — bangga mengenakan dan mengenal warisan budaya Nusantara.',
                'activity_idea' => 'Mencap motif batik kawung sederhana menggunakan pewarna makanan aman di kertas gambar.',
                'post_template' => 'Selamat Hari Batik Nasional. Hari ini anak-anak tampil rapi mengenakan batik dan bereksplorasi membuat pola batik cap sederhana.',
            ],
            [
                'name'          => 'Hari Sumpah Pemuda',
                'month_day'     => '10-28',
                'days_before'   => 1,
                'days_after'    => 1,
                'palette'       => 'kemerdekaan',
                'greeting'      => 'Selamat Hari Sumpah Pemuda — satu nusa, satu bangsa, satu bahasa Indonesia.',
                'activity_idea' => 'Mengenal lagu daerah Nusantara dan pakaian adat dari berbagai pulau di Indonesia.',
                'post_template' => 'Memperingati Hari Sumpah Pemuda, anak-anak bernyanyi lagu daerah dan mengenal kekayaan budaya Nusantara.',
            ],
            [
                'name'          => 'Hari Pahlawan',
                'month_day'     => '11-10',
                'days_before'   => 1,
                'days_after'    => 1,
                'palette'       => 'kemerdekaan',
                'greeting'      => 'Selamat memperingati Hari Pahlawan — meneladani sikap berani, jujur, dan suka menolong.',
                'activity_idea' => 'Bercerita tentang pahlawan sehari-hari di sekitar kita (pemadam kebakaran, dokter, guru, orang tua).',
                'post_template' => 'Selamat Hari Pahlawan. Anak-anak hari ini belajar tentang sikap tolong-menolong dan mengenal para pahlawan di sekitar kita.',
            ],
            [
                'name'          => 'Hari Guru Nasional',
                'month_day'     => '11-25',
                'days_before'   => 2,
                'days_after'    => 5,
                'palette'       => 'pendidikan',
                'greeting'      => 'Selamat Pekan Apresiasi Hari Guru Nasional — terima kasih atas ketulusan mendampingi tumbuh kembang anak.',
                'activity_idea' => 'Membuat kartu ucapan cap jari tangan anak untuk ibu dan bapak guru di kelas.',
                'post_template' => 'Dalam suasana Pekan Hari Guru Nasional, anak-anak membuat kartu ucapan terima kasih hasil karya tangan mereka sendiri.',
            ],
            [
                'name'          => 'Hari Ibu',
                'month_day'     => '12-22',
                'days_before'   => 1,
                'days_after'    => 1,
                'palette'       => 'kartini_batik',
                'greeting'      => 'Selamat Hari Ibu — ungkapan kasih sayang tulus dari anak-anak untuk Ibu di rumah.',
                'activity_idea' => 'Meronce gelang manik atau melukis bunga kertas sebagai hadiah kecil untuk Ibu.',
                'post_template' => 'Selamat Hari Ibu. Hari ini anak-anak menyiapkan karya tangan spesial penuh kasih sayang untuk diberikan kepada Ibu di rumah.',
            ],
        ];

        $batch = [];
        foreach ($rows as $r) {
            $batch[] = [
                'id'            => Uuid::v7(),
                'school_id'     => null,
                'name'          => $r['name'],
                'month_day'     => $r['month_day'],
                'exact_date'    => null,
                'days_before'   => $r['days_before'],
                'days_after'    => $r['days_after'],
                'palette'       => $r['palette'],
                'bg_image_key'  => null,
                'bg_opacity'    => 22,
                'greeting'      => $r['greeting'],
                'activity_idea' => $r['activity_idea'],
                'post_template' => $r['post_template'],
                'is_active'     => 1,
                'created_at'    => $now,
            ];
        }
        $db->table('national_days')->insertBatch($batch);
    }

    /**
     * Daftar seluruh palet tema dari database (terindeks `slug`).
     *
     * @return array<string, array<string, mixed>>
     */
    public function listPalettes(): array
    {
        $this->ensureDefaultsSeeded();
        $out = [];

        try {
            $rows = db_connect()->table('theme_palettes')
                ->orderBy('is_builtin', 'DESC')
                ->orderBy('slug', 'ASC')
                ->get()->getResultArray();
        } catch (\Throwable) {
            $rows = [];
        }

        if ($rows === []) {
            foreach (self::PALETTES as $slug => $p) {
                $out[$slug] = $this->decoratePalette($slug, $p + ['is_builtin' => 1]);
            }

            return $out;
        }

        foreach ($rows as $r) {
            $out[$r['slug']] = $this->decoratePalette($r['slug'], $r);
        }

        return $out;
    }

    /**
     * Buat atau perbarui palet tema (warna hex, motif SVG, gambar latar WebP, ketebalan).
     *
     * @param array<string, mixed> $user
     * @param array<string, mixed> $input
     */
    public function savePalette(array $user, array $input, ?string $slug = null, ?UploadedFile $bgFile = null): string
    {
        if (! in_array($user['role'], ['admin', 'owner'], true)) {
            throw new AccessDenied('Hanya admin atau direktris yang dapat mengubah palet tema.');
        }
        $this->ensureDefaultsSeeded();

        $db       = db_connect();
        $isNew    = $slug === null || $slug === '';
        $existing = ! $isNew ? $db->table('theme_palettes')->where('slug', $slug)->get()->getRowArray() : null;

        if (! $isNew && $existing === null) {
            throw new DomainError('Palet tema tidak ditemukan.');
        }

        $label = trim((string) ($input['label'] ?? ''));
        if ($label === '' || mb_strlen($label) > 100) {
            throw new DomainError('Nama palet tema wajib diisi (maks. 100 karakter).');
        }

        if ($isNew) {
            $rawSlug = trim((string) ($input['slug'] ?? ''));
            $slug    = strtolower(preg_replace('/[^a-z0-9_]+/', '_', $rawSlug !== '' ? $rawSlug : $label) ?? '');
            $slug    = trim(substr($slug, 0, 40), '_');
            if ($slug === '' || $slug === 'default') {
                $slug = 'tema_' . substr(bin2hex(random_bytes(3)), 0, 6);
            }
            if ($db->table('theme_palettes')->where('slug', $slug)->countAllResults() > 0) {
                throw new DomainError("Kode tema '{$slug}' sudah digunakan. Pilih nama lain.");
            }
        }

        $motif = (string) ($input['motif'] ?? ($existing['motif'] ?? 'flag'));
        if (! isset(self::MOTIFS[$motif])) {
            $motif = 'flag';
        }

        $p600      = $this->validHex((string) ($input['primary_600'] ?? ''), 'Warna utama');
        $p700      = $this->validHex((string) ($input['primary_700'] ?? ''), 'Warna tekan tombol');
        $p50       = $this->validHex((string) ($input['primary_50'] ?? ''), 'Warna latar kartu');
        $acc500    = $this->validHex((string) ($input['accent_500'] ?? ''), 'Warna aksen');
        $txtPri    = $this->validHex((string) ($input['text_primary'] ?? ($existing['text_primary'] ?? '#1C2226')), 'Warna font utama');
        $txtSec    = $this->validHex((string) ($input['text_secondary'] ?? ($existing['text_secondary'] ?? '#5B666B')), 'Warna font sekunder');
        $txtOnPri  = $this->validHex((string) ($input['text_on_primary'] ?? ($existing['text_on_primary'] ?? '#FFFFFF')), 'Warna font tombol utama');
        $bgOpacity = min(45, max(5, (int) ($input['bg_opacity'] ?? ($existing['bg_opacity'] ?? 22))));

        $mediaSvc = new MediaService();
        $bgAsset  = $existing['bg_asset'] ?? null;

        if (! empty($input['remove_bg'])) {
            $mediaSvc->deleteThemeBackground($bgAsset);
            $bgAsset = self::PALETTES[$slug]['bg_asset'] ?? null;
            if ($bgAsset === '') {
                $bgAsset = null;
            }
        }
        if ($bgFile !== null && $bgFile->getError() !== UPLOAD_ERR_NO_FILE) {
            $newBg = $mediaSvc->storeThemeBackground($bgFile);
            $mediaSvc->deleteThemeBackground($bgAsset);
            $bgAsset = $newBg;
        }

        $row = [
            'label'           => $label,
            'motif'           => $motif,
            'primary_600'     => $p600,
            'primary_700'     => $p700,
            'primary_50'      => $p50,
            'accent_500'      => $acc500,
            'text_primary'    => $txtPri,
            'text_secondary'  => $txtSec,
            'text_on_primary' => $txtOnPri,
            'bg_asset'        => $bgAsset,
            'bg_opacity'      => $bgOpacity,
            'updated_at'      => now_utc(),
        ];

        if ($isNew) {
            $db->table('theme_palettes')->insert($row + ['slug' => $slug, 'is_builtin' => 0]);
        } else {
            $db->table('theme_palettes')->where('slug', $slug)->update($row);
        }

        audit('theme.save_palette', 'theme_palette', null, ['slug' => $slug], $user['school_id'] ?? null);

        return (string) $slug;
    }

    /**
     * Kembalikan palet bawaan ke warna & gambar semula, atau hapus palet tambahan buatan pengguna.
     *
     * @param array<string, mixed> $user
     */
    public function resetOrDeletePalette(array $user, string $slug): string
    {
        if (! in_array($user['role'], ['admin', 'owner'], true)) {
            throw new AccessDenied('Tidak diizinkan mereset palet tema.');
        }

        $db       = db_connect();
        $existing = $db->table('theme_palettes')->where('slug', $slug)->get()->getRowArray();
        if ($existing === null) {
            throw new DomainError('Palet tema tidak ditemukan.');
        }

        $mediaSvc = new MediaService();
        $mediaSvc->deleteThemeBackground($existing['bg_asset'] ?? null);

        if (isset(self::PALETTES[$slug])) {
            $def = self::PALETTES[$slug];
            $db->table('theme_palettes')->where('slug', $slug)->update([
                'label'           => $def['label'],
                'motif'           => $def['motif'],
                'primary_600'     => $def['primary_600'],
                'primary_700'     => $def['primary_700'],
                'primary_50'      => $def['primary_50'],
                'accent_500'      => $def['accent_500'],
                'text_primary'    => $def['text_primary'],
                'text_secondary'  => $def['text_secondary'],
                'text_on_primary' => $def['text_on_primary'],
                'bg_asset'        => $def['bg_asset'] !== '' ? $def['bg_asset'] : null,
                'bg_opacity'      => $def['bg_opacity'],
                'updated_at'      => now_utc(),
            ]);
            audit('theme.reset_palette', 'theme_palette', null, ['slug' => $slug], $user['school_id'] ?? null);

            return 'reset';
        }

        $usedCount = $db->table('national_days')->where('palette', $slug)->countAllResults();
        if ($usedCount > 0) {
            throw new DomainError("Palet '{$existing['label']}' sedang dipakai pada {$usedCount} jadwal Hari Besar. Ubah palet jadwal tersebut terlebih dahulu.");
        }

        $db->table('theme_palettes')->where('slug', $slug)->delete();
        if ($this->getDefaultPaletteSlug() === $slug) {
            db_connect()->table('app_settings')->where('setting_key', 'default_theme_palette')->delete();
        }
        audit('theme.delete_palette', 'theme_palette', null, ['slug' => $slug], $user['school_id'] ?? null);

        return 'deleted';
    }

    /**
     * Ambil slug palet yang ditetapkan sebagai tema default aplikasi.
     */
    public function getDefaultPaletteSlug(): string
    {
        try {
            $row = db_connect()->table('app_settings')
                ->select('setting_value')
                ->where('setting_key', 'default_theme_palette')
                ->get()->getRowArray();
            $slug = trim((string) ($row['setting_value'] ?? ''));

            return $slug !== '' ? $slug : 'default';
        } catch (\Throwable) {
            return 'default';
        }
    }

    /**
     * Tetapkan salah satu palet tema sebagai tema default aplikasi (tanpa migrasi tambahan).
     *
     * @param array<string, mixed> $user
     */
    public function setDefaultPalette(array $user, string $slug): string
    {
        if (! in_array($user['role'] ?? '', ['admin', 'owner'], true)) {
            throw new AccessDenied('Hanya admin atau direktris yang dapat mengubah tema default.');
        }

        $palettes = $this->listPalettes();
        if (! isset($palettes[$slug])) {
            throw new DomainError('Palet tema tidak ditemukan.');
        }

        $db  = db_connect();
        $now = now_utc();
        $db->query(
            'INSERT INTO app_settings (setting_key, setting_value, updated_at) VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), updated_at = VALUES(updated_at)',
            ['default_theme_palette', $slug, $now]
        );

        audit('theme.set_default', 'theme_palette', null, ['slug' => $slug], $user['school_id'] ?? null);

        return (string) $palettes[$slug]['label'];
    }

    /**
     * Resolusi tema aktif untuk pengguna & tanggal lokal saat ini.
     *
     * @param ?array<string, mixed> $user
     *
     * @return array<string, mixed>
     */
    public function resolve(?array $user = null, ?string $dateOverride = null, ?string $previewId = null): array
    {
        $palettes = $this->listPalettes();
        $db       = db_connect();

        // 1. Pratinjau sesi langsung (`default`, `palette:{slug}`, atau UUID `national_days`)
        if ($previewId !== null && $previewId !== '') {
            if ($previewId === 'default') {
                return $this->buildThemePayload($palettes, 'default', null, 'preview');
            }
            if (str_starts_with($previewId, 'palette:')) {
                $pSlug = substr($previewId, 8);
                if (isset($palettes[$pSlug])) {
                    $synthetic = [
                        'id'            => 'preview-' . $pSlug,
                        'name'          => 'Pratinjau Tema: ' . $palettes[$pSlug]['label'],
                        'month_day'     => null,
                        'exact_date'    => null,
                        'bg_image_key'  => null,
                        'bg_opacity'    => $palettes[$pSlug]['bg_opacity'],
                        'greeting'      => 'Ini tampilan pratinjau warna, pita atas, dan gambar latar untuk palet ' . $palettes[$pSlug]['label'] . '.',
                        'activity_idea' => null,
                        'post_template' => null,
                    ];

                    return $this->buildThemePayload($palettes, $pSlug, $synthetic, 'preview');
                }
            }
            $prevRow = $db->table('national_days')->where('id', $previewId)->get()->getRowArray();
            if ($prevRow !== null) {
                return $this->buildThemePayload($palettes, $prevRow['palette'], $prevRow, 'preview');
            }
        }

        $schoolId = $user['school_id'] ?? null;
        if ($schoolId === null && ($user['role'] ?? '') === 'parent') {
            $schools  = Access::schoolIds($user);
            $schoolId = $schools[0] ?? null;
        }

        $defaultSlug = $this->getDefaultPaletteSlug();
        if (! isset($palettes[$defaultSlug])) {
            $defaultSlug = 'default';
        }

        // 2. Override cabang kemudian override global yayasan
        $scopes = array_values(array_filter([$schoolId, 'global']));
        foreach ($scopes as $scope) {
            $ov = $db->table('theme_overrides')->where('scope_key', $scope)->get()->getRowArray();
            if ($ov === null || $ov['mode'] === 'auto') {
                continue;
            }
            if ($ov['mode'] === 'off') {
                return $this->buildThemePayload($palettes, $defaultSlug, null, 'off');
            }
            if ($ov['mode'] === 'forced' && $ov['forced_national_day_id'] !== null) {
                $forced = $db->table('national_days')->where('id', $ov['forced_national_day_id'])->get()->getRowArray();
                if ($forced !== null) {
                    return $this->buildThemePayload($palettes, $forced['palette'], $forced, 'forced');
                }
            }
        }

        // 3. Pencocokan otomatis terhadap tanggal lokal Indonesia
        $today   = $dateOverride ?? today_local();
        $todayTs = strtotime($today . ' 00:00:00');
        $year    = (int) substr($today, 0, 4);

        $q = $db->table('national_days')->where('is_active', 1);
        if ($schoolId !== null) {
            $q->groupStart()->where('school_id', null)->orWhere('school_id', $schoolId)->groupEnd();
        } else {
            $q->where('school_id', null);
        }
        $candidates = $q->get()->getResultArray();

        $bestMatch    = null;
        $bestDistance = PHP_INT_MAX;

        foreach ($candidates as $row) {
            $targetDates = [];
            if (! empty($row['exact_date'])) {
                $targetDates[] = $row['exact_date'];
            } elseif (! empty($row['month_day'])) {
                foreach ([$year - 1, $year, $year + 1] as $y) {
                    $targetDates[] = sprintf('%04d-%s', $y, $row['month_day']);
                }
            }

            foreach ($targetDates as $td) {
                $targetTs = strtotime($td . ' 00:00:00');
                if ($targetTs === false) {
                    continue;
                }
                $diffDays = (int) round(($todayTs - $targetTs) / 86400);
                if ($diffDays >= -((int) $row['days_before']) && $diffDays <= (int) $row['days_after']) {
                    $score = abs($diffDays) * 10 - ($row['school_id'] !== null ? 5 : 0);
                    if ($score < $bestDistance) {
                        $bestDistance = $score;
                        $bestMatch    = $row;
                    }
                }
            }
        }

        if ($bestMatch !== null) {
            return $this->buildThemePayload($palettes, $bestMatch['palette'], $bestMatch, 'auto');
        }

        return $this->buildThemePayload($palettes, $defaultSlug, null, 'default');
    }

    /**
     * @param array<string, mixed> $user
     *
     * @return list<array<string, mixed>>
     */
    public function listNationalDays(array $user, ?string $schoolId = null): array
    {
        $this->ensureDefaultsSeeded();
        $q = db_connect()->table('national_days n')
            ->select('n.*, sc.name AS school_name, sc.code AS school_code')
            ->join('schools sc', 'sc.id = n.school_id', 'left')
            ->orderBy('COALESCE(DATE_FORMAT(n.exact_date, \'%m-%d\'), n.month_day)', 'ASC', false)
            ->orderBy('n.name', 'ASC');

        if ($user['role'] === 'admin') {
            $q->groupStart()->where('n.school_id', null)->orWhere('n.school_id', $user['school_id'])->groupEnd();
        } elseif ($schoolId !== null && $schoolId !== '') {
            $q->groupStart()->where('n.school_id', null)->orWhere('n.school_id', $schoolId)->groupEnd();
        }

        return $q->get()->getResultArray();
    }

    /**
     * @param array<string, mixed> $user
     *
     * @return array<string, mixed>
     */
    public function getOverrideSetting(array $user, ?string $schoolId = null): array
    {
        $scope = $user['role'] === 'owner' ? ($schoolId ?: 'global') : (string) $user['school_id'];
        $row   = db_connect()->table('theme_overrides')->where('scope_key', $scope)->get()->getRowArray();

        return $row ?? ['scope_key' => $scope, 'mode' => 'auto', 'forced_national_day_id' => null];
    }

    /**
     * @param array<string, mixed> $user
     * @param array<string, mixed> $input
     */
    public function saveOverride(array $user, array $input): void
    {
        if (! in_array($user['role'], ['admin', 'owner'], true)) {
            throw new AccessDenied('Hanya admin atau direktris yang dapat mengatur mode tema.');
        }

        $scope = $user['role'] === 'owner'
            ? (trim((string) ($input['scope_key'] ?? 'global')) ?: 'global')
            : (string) $user['school_id'];
        if ($scope !== 'global') {
            Access::assertSchool($user, $scope);
        }

        $mode     = in_array($input['mode'] ?? '', ['auto', 'forced', 'off'], true) ? (string) $input['mode'] : 'auto';
        $forcedId = ($mode === 'forced' && ! empty($input['forced_national_day_id']))
            ? (string) $input['forced_national_day_id']
            : null;

        if ($mode === 'forced' && $forcedId === null) {
            throw new DomainError('Pilih peringatan Hari Nasional yang ingin diaktifkan.');
        }

        db_connect()->query(
            'INSERT INTO theme_overrides (scope_key, mode, forced_national_day_id, updated_by, updated_at)
             VALUES (?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE mode = VALUES(mode), forced_national_day_id = VALUES(forced_national_day_id),
             updated_by = VALUES(updated_by), updated_at = VALUES(updated_at)',
            [$scope, $mode, $forcedId, $user['id'], now_utc()]
        );

        audit('theme.override_' . $mode, 'theme_override', null, ['scope' => $scope], $scope === 'global' ? null : $scope);
    }

    /**
     * Tambah atau perbarui entri Hari Nasional (dapat diedit oleh Direktris maupun Admin).
     *
     * @param array<string, mixed> $user
     * @param array<string, mixed> $input
     */
    public function saveNationalDay(array $user, array $input, ?string $id = null, ?UploadedFile $bgFile = null): string
    {
        if (! in_array($user['role'], ['admin', 'owner'], true)) {
            throw new AccessDenied('Tidak diizinkan mengubah kalender Hari Nasional.');
        }

        $palettes = $this->listPalettes();
        $db       = db_connect();
        $existing = null;

        if ($id !== null) {
            $existing = $db->table('national_days')->where('id', $id)->get()->getRowArray();
            if ($existing === null) {
                throw new DomainError('Data peringatan tidak ditemukan.');
            }
            // Tolak hanya bila milik cabang lain yang spesifik.
            if ($user['role'] === 'admin' && $existing['school_id'] !== null && $existing['school_id'] !== $user['school_id']) {
                throw new AccessDenied('Anda tidak dapat mengubah agenda khusus cabang lain.');
            }
        }

        if ($existing !== null && $user['role'] === 'admin') {
            $schoolId = $existing['school_id'];
        } elseif ($user['role'] === 'owner') {
            $schoolId = trim((string) ($input['school_id'] ?? '')) ?: null;
        } else {
            $schoolId = ($input['scope'] ?? 'branch') === 'global' ? null : (string) $user['school_id'];
        }
        if ($schoolId !== null) {
            Access::assertSchool($user, $schoolId);
        }

        $name         = trim((string) ($input['name'] ?? ''));
        $dateType     = (string) ($input['date_type'] ?? 'annual');
        $monthDay     = null;
        $exactDate    = null;
        $daysBefore   = min(14, max(0, (int) ($input['days_before'] ?? 1)));
        $daysAfter    = min(14, max(0, (int) ($input['days_after'] ?? 1)));
        $palette      = (string) ($input['palette'] ?? 'kemerdekaan');
        $bgOpacity    = min(45, max(5, (int) ($input['bg_opacity'] ?? 22)));
        $greeting     = trim((string) ($input['greeting'] ?? ''));
        $activityIdea = trim((string) ($input['activity_idea'] ?? ''));
        $postTemplate = trim((string) ($input['post_template'] ?? ''));
        $isActive     = ! empty($input['is_active']) ? 1 : 0;

        if ($name === '' || mb_strlen($name) > 120) {
            throw new DomainError('Nama peringatan wajib diisi (maks. 120 karakter).');
        }
        if (! isset($palettes[$palette]) || $palette === 'default') {
            throw new DomainError('Pilih palet warna tema yang valid.');
        }
        if ($greeting === '' || mb_strlen($greeting) > 200) {
            throw new DomainError('Kalimat sapaan tema wajib diisi (maks. 200 karakter).');
        }

        if ($dateType === 'exact') {
            $exactDate = trim((string) ($input['exact_date'] ?? ''));
            if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $exactDate) !== 1) {
                throw new DomainError('Tanggal spesifik tidak valid.');
            }
        } else {
            $monthDay = trim((string) ($input['month_day'] ?? ''));
            if (preg_match('/^(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])$/', $monthDay) !== 1) {
                throw new DomainError('Gunakan format bulan-tanggal MM-DD (contoh: 08-17 untuk 17 Agustus).');
            }
        }

        $mediaSvc = new MediaService();
        $bgKey    = $existing['bg_image_key'] ?? null;
        if (! empty($input['remove_bg'])) {
            $mediaSvc->deleteThemeBackground($bgKey);
            $bgKey = null;
        }
        if ($bgFile !== null && $bgFile->getError() !== UPLOAD_ERR_NO_FILE) {
            $newBg = $mediaSvc->storeThemeBackground($bgFile);
            $mediaSvc->deleteThemeBackground($bgKey);
            $bgKey = $newBg;
        }

        $data = [
            'school_id'     => $schoolId,
            'name'          => $name,
            'month_day'     => $monthDay,
            'exact_date'    => $exactDate,
            'days_before'   => $daysBefore,
            'days_after'    => $daysAfter,
            'palette'       => $palette,
            'bg_image_key'  => $bgKey,
            'bg_opacity'    => $bgOpacity,
            'greeting'      => $greeting,
            'activity_idea' => $activityIdea !== '' ? mb_substr($activityIdea, 0, 255) : null,
            'post_template' => $postTemplate !== '' ? mb_substr($postTemplate, 0, 2000) : null,
            'is_active'     => $isActive,
            'updated_at'    => now_utc(),
        ];

        if ($id === null) {
            $id = Uuid::v7();
            $db->table('national_days')->insert($data + ['id' => $id, 'created_at' => now_utc()]);
        } else {
            $db->table('national_days')->where('id', $id)->update($data);
        }

        audit('theme.save_day', 'national_day', $id, ['palette' => $palette], $schoolId);

        return $id;
    }

    /** @param array<string, mixed> $user */
    public function deleteNationalDay(array $user, string $id): void
    {
        if (! in_array($user['role'], ['admin', 'owner'], true)) {
            throw new AccessDenied('Tidak diizinkan menghapus jadwal Hari Nasional.');
        }

        $db  = db_connect();
        $row = $db->table('national_days')->where('id', $id)->get()->getRowArray();
        if ($row === null) {
            throw new DomainError('Data peringatan tidak ditemukan.');
        }
        if ($user['role'] === 'admin' && $row['school_id'] !== null && $row['school_id'] !== $user['school_id']) {
            throw new AccessDenied('Anda tidak dapat menghapus agenda khusus cabang lain.');
        }

        (new MediaService())->deleteThemeBackground($row['bg_image_key'] ?? null);
        $db->table('national_days')->where('id', $id)->delete();
        audit('theme.delete_day', 'national_day', $id, [], $row['school_id']);
    }

    /**
     * @param array<string, mixed> $r
     *
     * @return array<string, mixed>
     */
    private function decoratePalette(string $slug, array $r): array
    {
        $p600   = (string) $r['primary_600'];
        $acc500 = (string) $r['accent_500'];
        $motif  = (string) $r['motif'];

        $stripe = '';
        if ($slug !== 'default') {
            $stripe = $motif === 'flag'
                ? "linear-gradient(90deg, {$p600} 0%, {$p600} 55%, #FFFFFF 55%, #FFFFFF 100%)"
                : "linear-gradient(90deg, {$p600} 0%, {$p600} 68%, {$acc500} 100%)";
        }

        return [
            'slug'            => $slug,
            'label'           => (string) $r['label'],
            'motif'           => $motif,
            'primary_600'     => $p600,
            'primary_700'     => (string) $r['primary_700'],
            'primary_50'      => (string) $r['primary_50'],
            'accent_500'      => $acc500,
            'text_primary'    => (string) ($r['text_primary'] ?? '#1C2226'),
            'text_secondary'  => (string) ($r['text_secondary'] ?? '#5B666B'),
            'text_on_primary' => (string) ($r['text_on_primary'] ?? '#FFFFFF'),
            'stripe'          => $stripe,
            'bg_asset'        => (string) ($r['bg_asset'] ?? ''),
            'bg_opacity'      => (int) ($r['bg_opacity'] ?? 22),
            'is_builtin'      => (int) ($r['is_builtin'] ?? 0) === 1,
        ];
    }

    /**
     * @param array<string, array<string, mixed>> $palettes
     * @param ?array<string, mixed>               $event
     *
     * @return array<string, mixed>
     */
    private function buildThemePayload(array $palettes, string $paletteKey, ?array $event, string $source): array
    {
        $pal    = $palettes[$paletteKey] ?? $palettes['default'];
        $active = $paletteKey !== 'default' && $event !== null;

        $bgAsset = '';
        if ($active) {
            $bgAsset = ! empty($event['bg_image_key']) ? (string) $event['bg_image_key'] : (string) ($pal['bg_asset'] ?? '');
        } elseif (! empty($pal['bg_asset'])) {
            // Bila admin menambahkan gambar latar pada tema Standar Harian ('default'), ikut diterapkan.
            $bgAsset = (string) $pal['bg_asset'];
        }

        $bgUrl     = $bgAsset !== '' ? asset($bgAsset) : null;
        $bgOpacity = $active
            ? min(45, max(5, (int) ($event['bg_opacity'] ?? $pal['bg_opacity'] ?? 22)))
            : ($bgUrl !== null ? (int) ($pal['bg_opacity'] ?? 18) : 0);

        return [
            'active'        => $active,
            'source'        => $source,
            'palette_key'   => $pal['slug'],
            'palette'       => $pal,
            'bg_image_url'  => $bgUrl,
            'bg_is_custom'  => $active && ! empty($event['bg_image_key']),
            'bg_opacity'    => $bgOpacity,
            'event'         => $event === null ? null : [
                'id'            => $event['id'],
                'name'          => $event['name'],
                'month_day'     => $event['month_day'],
                'exact_date'    => $event['exact_date'],
                'greeting'      => $event['greeting'],
                'activity_idea' => $event['activity_idea'],
                'post_template' => $event['post_template'],
            ],
        ];
    }

    private function validHex(string $value, string $fieldLabel): string
    {
        $val = strtoupper(trim($value));
        if (preg_match('/^#[0-9A-F]{6}$/', $val) !== 1) {
            throw new DomainError("{$fieldLabel} harus berformat kode warna HEX (contoh: #2F6F6B).");
        }

        return $val;
    }
}
