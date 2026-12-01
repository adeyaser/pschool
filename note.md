# NOTE.md — Catatan Arsitektur & Riwayat Perubahan Proyek PSchool

Dokumen ini menjadi buku catatan hidup (*living changelog & architecture note*) untuk setiap perubahan pada proyek **PSchool**. Setiap kali menambah fitur, migrasi, aturan keamanan, atau endpoint baru, catat perubahannya pada bagian **Riwayat Perubahan** di bawah.

---

## 1. Ringkasan Teknis & Adaptasi dari `doc/*.md`

Urutan prioritas mengacu pada `doc/agen.md`:
**Keamanan Data Anak > `prd.md` > `database.md` > `design.md` > `implementation-plan.md`** serta kepatuhan penuh pada `doc/antislop.md`.

| Komponen | Spesifikasi Proyek | Implementasi |
|---|---|---|
| Runtime & Bahasa | PHP 8.5 | PHP 8.5.12 (`D:\php85\php\php.exe`), tipe ketat, bebas properti dinamis |
| Framework | CodeIgniter 4.7.6 | `codeigniter4/framework` v4.7.6 (`composer.json`) |
| Database | MySQL / MariaDB InnoDB | Skema `pschool` (`utf8mb4_unicode_ci`), UUID v7 `CHAR(36) ascii_bin`, `BIGINT` rupiah |
| Isolasi Multi-Cabang | Multi-branch RBAC + Guardian Scope | `App\Services\Access` (mengadaptasi konsep RLS `database.md` di lapisan query MySQL) |
| Tampilan Web & Mobile | Responsif PC + Mobile Fix iPhone Full-Screen | PWA `manifest.webmanifest`, `viewport-fit=cover`, `100dvh`, `env(safe-area-inset-*)`, Bottom Nav mobile + Sidebar desktop |
| Media Cepat & Batas KB | Kompresi tanpa lag + Signed URL | Kompresi klien HTML5 Canvas WebP + re-encode GD WebP bebas EXIF di server, batas default **Foto ≤ 600 KB**, **Video ≤ 15.360 KB / 60 dtk**, **Dokumen PDF ≤ 2.048 KB**, streaming HTTP `206 Partial Content` |
| Mode Offline | Halaman Notifikasi Offline & Sinkronisasi | `public/sw.js` + `public/offline.html` + banner offline live + antrean `localStorage` absensi guru otomatis tersinkron saat kembali daring |
| Push Notification | Firebase Cloud Messaging (FCM) | `App\Libraries\FcmClient` (FCM HTTP v1 JWT RS256 OAuth2 tanpa library berat) + `firebase-messaging-sw.js` + CLI `php spark push:send` |
| Pembayaran | Payment Gateway + Rekonsiliasi | `App\Services\MidtransGateway` (Snap + verifikasi signature SHA-512) + dedup `webhook_events` + transaksi atomik `ledger_entries` + Kuitansi Cetak/PDF |
| Pengembangan Mobile | REST API Ber-versi + OpenAPI | `/api/v1/*` dengan Bearer token opak (hash SHA-256), rotasi `refresh_token`, CORS terkonfigurasi, dan spesifikasi `/api/v1/openapi.json` (OpenAPI 3.1.0) |

---

## 2. Matriks Peran (RBAC) Multi-Cabang

1. **Direktris (`owner`, `users.school_id = NULL`)**
   - Memantau KPI kehadiran, penagihan, kas masuk, dan piutang lintas seluruh cabang atau difilter per cabang.
   - Menambah/mengubah cabang (`schools`), membuat akun Admin cabang, meninjau antrean privasi UU PDP, dan memantau `audit_logs`.
2. **Admin Cabang (`admin`, terikat 1 `school_id`)**
   - Mengelola kelas, guru pengampu, pendaftaran siswa (termasuk catatan kesehatan terenkripsi AES), dan penautan akun wali (`guardianships`).
   - Menerbitkan tagihan satuan maupun massal satu kelas secara idempoten (`idempotency_key`), memverifikasi pembayaran manual, memproses izin & penghapusan data UU PDP, serta mengirim pengumuman cabang.
3. **Guru (`teacher`, terikat `class_teachers`)**
   - Mengisi absensi satu kelas dalam <60 detik (default **Hadir**, mendukung simpan offline saat sinyal mati).
   - Membagikan aktivitas teks + foto/video terkompresi dengan kontrol audiens (`class` atau `tagged_only`) dan pemblokiran otomatis anak tanpa `photo_consent`.
4. **Orang Tua / Wali (`parent`, terikat `guardianships`, mendukung multi-anak lintas cabang)**
   - Memilih anak aktif melalui *pill switcher*, memantau status hadir hari ini, melihat feed khusus kelas/anaknya saja, mengajukan izin/sakit, membayar tagihan, mengunduh/mencetak kuitansi, mengatur `photo_consent`, dan mengajukan hak hapus data anak (UU No. 27/2022 PDP).

---

## 3. Batas Ukuran Media (KB) & Optimasi Kecepatan

Dikonfigurasi di `.env` dan `app/Config/Pschool.php`:
- `pschool.imageMaxKb = 600` (Foto otomatis diperkecil maks. 1600px dan dikompresi ke WebP di perangkat sebelum diunggah, lalu di-encode ulang di server untuk menghapus EXIF/GPS dan membuat thumbnail 480px).
- `pschool.videoMaxKb = 15360` (15 MB) & `pschool.videoMaxSeconds = 60` (Durasi & ukuran divalidasi di browser sebelum unggah; frame ke-0.4 detik diambil otomatis menjadi poster WebP ≤ 200 KB).
- Penayangan media menggunakan `/m/{key}?e={exp}&s={hmac}` berumur 10–15 menit (dibulatkan per blok 5 menit agar cache privat browser bekerja), mendukung `ETag`/`304 Not Modified` dan `Accept-Ranges: bytes` (`206 Partial Content` per blok 2 MB untuk pemutaran instan di iPhone Safari & Android).

---

## 4. Akun Uji Awal (`InitialSeeder`)

Kata sandi seluruh akun contoh pada mode pengembangan: **`Pschool2026!`**

| Peran | Nama | Login (Email / No. HP) | Cakupan |
|---|---|---|---|
| Direktris (`owner`) | Dra. Ratna Kusumawardhani | `direktris@tunascendekia.sch.id` / `08111000100` | Semua 3 cabang (KBT, BSD, BDG) |
| Admin Kebayoran | Hendra Wijaya | `admin.kbt@tunascendekia.sch.id` / `08111000201` | Cabang Kebayoran (`KBT`) |
| Admin BSD | Maya Puspitasari | `admin.bsd@tunascendekia.sch.id` / `08111000202` | Cabang BSD (`BSD`) |
| Admin Dago | Rizky Pratama | `admin.bdg@tunascendekia.sch.id` / `08111000203` | Cabang Dago (`BDG`) |
| Guru Kelas | Siti Nurhaliza, S.Pd. | `guru.bintang@tunascendekia.sch.id` / `08121000301` | TK A Bintang (`KBT`) |
| Guru Kelas | Dewi Kartika, S.Psi. | `guru.pelangi@tunascendekia.sch.id` / `08121000302` | KB Pelangi (`KBT`) |
| Wali (2 Anak) | Budi Santoso | `budi.santoso@gmail.com` / `08128000101` | Arjuna (TK A Bintang) & Kirana (KB Pelangi) |
| Wali (Tanpa Izin Foto) | Sari Wulandari | `sari.wulandari@gmail.com` / `08128000102` | Naufal (`photo_consent = 0`) |
| Wali Cabang BSD | Arief Nugroho | `arief.nugroho@gmail.com` / `08128000103` | Alya (TK B Mentari BSD) |

---

## 5. Perintah Operasional & Pengujian

```powershell
# Jalankan migrasi & data awal
D:\php85\php\php.exe spark migrate
D:\php85\php\php.exe spark db:seed InitialSeeder

# Cron / penjadwalan latar belakang
D:\php85\php\php.exe spark push:send       # Kirim antrean FCM (bila fcmPushMode = queue)
D:\php85\php\php.exe spark billing:remind  # Tandai overdue & kirim pengingat H-3, H-0, H+3

# Pengujian otomatis (PHPUnit dengan MySQL pschool_test)
D:\php85\php\php.exe vendor/bin/phpunit
```

---

## 6. Riwayat Perubahan Proyek (Changelog)

### [2026-11-30] — Inisialisasi & Rilis Fondasi MVP Lengkap (v1.0.0)
- **Fondasi & Konfigurasi**: Instalasi CodeIgniter `4.7.6` pada PHP `8.5.12`, konfigurasi `.env`, `.env.example`, `app/Config/Pschool.php`, `Filters.php` (CSRF sesi, pengecualian API/webhook, CORS API), serta `.htaccess` kompresi `DEFLATE` dan header cache aset abadi.
- **Database & Migrasi MySQL**: Pembuatan 5 migrasi terurut (`CreateCoreTables`, `CreateAcademicTables`, `CreateFeedTables`, `CreateBillingTables`, `CreateSystemTables`) mencakup 21 tabel bisnis & sistem beserta `down()` lengkap, serta `InitialSeeder` 3 cabang (Kebayoran, BSD, Dago).
- **Layanan Domain & Keamanan**: Implementasi `Uuid` v7, `Auth`, `Access` (isolasi multi-cabang & wali–anak), `AuthService` (login sesi + rotasi token API SHA-256), `MediaService` (batas KB ketat, re-encode GD WebP bebas EXIF, signed URL ≤15 menit, streaming Range `206`), `FcmClient` & `NotificationService`, `AttendanceService` (resolusi konflik sinkronisasi offline), `LeaveService`, `FeedService`, `MidtransGateway` & `InvoiceService` (idempotensi + transaksi webhook atomik + `ledger_entries`), `SchoolService`, `PrivacyService` (UU PDP), dan `DashboardService`.
- **Antarmuka Web PWA, Mobile Fix iPhone, & Halaman Offline**: Pembuatan sistem desain sesuai token `doc/design.md` (`public/assets/app.css`, `public/assets/app.js`), manifest PWA & ikon, Service Worker `public/sw.js`, halaman notifikasi koneksi terputus `public/offline.html`, serta 19 tampilan dasbor & operasional untuk Direktris, Admin, Guru, dan Wali.
- **REST API v1 & Pengujian**: Penyediaan endpoint `/api/v1/*` siap mobile beserta spesifikasi OpenAPI `3.1.0` (`/api/v1/openapi.json`), perintah CLI `push:send` & `billing:remind`, dan suite pengujian integrasi `tests/Feature/PschoolIntegrationTest.php`.

### [2026-11-30] — Audit Kelengkapan Modul (P0 + P1) & Optimasi Performa (v1.1.0)
- **Migrasi `000006_CreateCompleteFeatureTables`**: Menambahkan 6 tabel baru (`otp_codes`, `notification_preferences`, `student_milestones`, `message_threads`, `messages`, `thread_reads`) beserta `down()` lengkap (total 27 tabel).
- **Login OTP 6 Digit (`F1`)**: Implementasi `AuthService::requestOtp()` & `verifyOtp()` di halaman `/login?mode=otp` dan REST API `/api/v1/auth/otp/request` + `/api/v1/auth/otp/verify` dengan hash SHA-256, masa berlaku 5 menit, dan batas 5 percobaan.
- **Lampiran Dokumen PDF di Feed (`F4`)**: Dukungan unggah dokumen `application/pdf` (`≤ 2.048 KB`) di `MediaService::storeDocument()`, `FeedService`, `app.js`, dan `feed_card.php` dengan tautan aman *signed URL*.
- **Laporan Perkembangan & Milestone Anak (`P1`)**: Layanan `MilestoneService`, tampilan `/milestones` (siap cetak ringkasan), dan endpoint `/api/v1/milestones` mencakup 5 aspek PAUD/TK (*Motorik*, *Kognitif*, *Bahasa*, *Sosial-Emosional*, *Kemandirian*).
- **Komunikasi Dua Arah Wali–Guru (`P1`)**: Layanan `MessageService`, tampilan `/messages` & `/messages/{id}`, serta endpoint `/api/v1/threads` yang terisolasi ketat per siswa (`Access::assertStudent`) lengkap dengan indikator belum dibaca (`thread_reads`) dan notifikasi push.
- **Rekonsiliasi Harian & Ekspor CSV/Excel + Cetak PDF (`M4` & `P1`)**: Layanan `ReportService` dan halaman `/reports` untuk Direktris & Admin Cabang guna merekonsiliasi mutasi `ledger_entries`, metode pembayaran, dan kehadiran kelas, dilengkapi ekspor CSV UTF-8 BOM (`/reports/export?type=ledger|invoices|attendance`).
- **Penyempurnaan Manajemen & UX Mobile**: Penambahan fitur Ubah Cabang di `/branches`, Ubah Kelas/Guru di `/classes`, Aktifkan/Nonaktifkan Akun di `/users`, Preferensi Kategori Push Notifikasi di `/profile` (`/api/v1/preferences`), penjaga tombol *Back* sistem Android/PWA di layar utama (`app.js`), serta penonaktifan *DebugToolbar* melayang agar tampilan *full-screen* iPhone bersih dan ringan.

### [2026-11-30] — Fitur Tema Template Adaptif Sesuai Hari Nasional (v1.2.0)
- **Migrasi `000007_CreateNationalDayThemes`**: Penambahan tabel `national_days` (mendukung peringatan tahunan `MM-DD` maupun hari besar bergerak `exact_date` dengan rentang `H-n` s.d. `H+n`, yayasan maupun khusus cabang) dan `theme_overrides` (`auto` | `forced` | `off`), lengkap dengan `down()` (total 29 tabel).
- **Layanan `ThemeService` & 11 Hari Nasional Bawaan**: Deteksi otomatis kalender Indonesia (Hari Kartini, Hardiknas, Kebangkitan Nasional, Lahir Pancasila, Hari Anak Nasional, HUT Kemerdekaan RI, Hari Batik, Sumpah Pemuda, Hari Pahlawan, Hari Guru Nasional, Hari Ibu) dengan 5 palet CSS terkalibrasi kontras WCAG AA (`kemerdekaan`, `pendidikan`, `kartini_batik`, `anak_ceria`, `harmoni_raya`).
- **UI Adaptif Tanpa Beban Aset**: Injeksi `data-theme` dan `<meta name="theme-color">` dinamis (termasuk warna *status bar* Safari iPhone/PWA), pita aksen 4px di *topbar*, kartu sapaan dengan motif vektor SVG geometris murni (`partials/national_banner.php`), ide kegiatan kelas PAUD, serta tombol 1-klik **Pakai Templat Posting** yang mengisi otomatis komposer `/feed`.
- **Manajemen Tema & REST API**: Halaman `/themes` untuk Direktris & Admin guna mengatur mode aktivasi, pratinjau langsung (`?preview_theme=...`), serta menambah/mengubah peringatan hari besar; endpoint `GET /api/v1/theme` dan atribut `active_theme` pada `GET /api/v1/me` agar aplikasi mobile ikut beradaptasi.

### [2026-11-30] — Gambar Latar (Background Image) WebP Tema Hari Nasional & Unggah Kustom (v1.2.1)
- **Migrasi `000008_AddBackgroundImageToNationalDays`**: Penambahan kolom `bg_image_key` dan `bg_opacity` pada tabel `national_days` beserta `down()`.
- **5 Gambar Latar WebP Bawaan Berkecepatan Tinggi (`public/assets/themes/*.webp`)**: Pembuatan ilustrasi latar `1600×1000` dengan teknik *2x supersampling* berukuran sangat ringan (`6 KB – 73 KB`: `kemerdekaan.webp`, `pendidikan.webp`, `kartini_batik.webp`, `anak_ceria.webp`, `harmoni_raya.webp`) yang di-cache abadi oleh browser & Service Worker.
- **Unggah Gambar Latar Kustom Berbatas KB (`≤ 400 KB`)**: Dukungan `MediaService::storeThemeBackground()` yang memvalidasi ukuran KB, memperkecil maks. `1920px`, menghapus EXIF, dan mengonversi ke WebP ringan, lengkap dengan pengatur ketebalan latar (`5% – 45%`) serta opsi kembali ke latar bawaan di `/themes`.
- **Render Latar Tanpa Lag di iPhone & PC**: Lapisan `.theme-bg-layer` memakai `position: fixed` terkomposisi GPU (menghindari *scroll repaint lag* `background-attachment: fixed` pada Safari iOS), terpasang pada seluruh halaman aplikasi, `/login`, kartu `.national-banner`, serta diekspos sebagai `bg_image_url` di REST API `/api/v1/theme`.

### [2026-11-30] — Editor Penuh Palet Tema & Jadwal Hari Nasional di `/themes` (v1.2.2)
- **Migrasi `000009_CreateEditableThemePalettes`**: Pembuatan tabel `theme_palettes` untuk menyimpan seluruh konfigurasi warna HEX (`primary_600`, `primary_700`, `primary_50`, `accent_500`), motif emblem SVG, gambar latar default palet (`bg_asset`), dan ketebalan latar (`bg_opacity`), serta mengubah `national_days.palette` menjadi `VARCHAR(40)` agar mendukung palet baru buatan pengguna (total 30 tabel).
- **Editor Palet Interaktif & Buat Tema Baru**: Setiap kartu tema di `http://localhost/pschool/themes` kini memiliki tombol **Edit Tema** dan **Pratinjau**, dilengkapi *color picker* interaktif berpratinjau langsung, unggah gambar latar WebP (`≤ 400 KB`), tombol **Buat Palet Tema Baru**, serta tombol **Reset ke Warna & Latar Bawaan** / **Hapus Palet**.
- **Edit & Hapus Jadwal Hari Nasional untuk Admin & Direktris**: Penambahan tombol **Edit** dan **Hapus Jadwal** pada tabel Hari Nasional yang dapat diakses baik oleh Direktris maupun Admin (dengan isolasi tetap terjaga agar Admin cabang A tidak mengubah agenda khusus cabang B), serta injeksi variabel CSS dinamis pada elemen `<html>` sehingga perubahan warna langsung diterapkan seketika di seluruh halaman web dan mobile.

### [2026-11-30] — Edit/Update Posting Feed & Select2 Multi-Select Siswa (v1.3.0)
- **Edit & Update Posting di `/feed` (`FeedService::getForEdit` & `FeedService::update`)**: Penulis posting, Admin Cabang, maupun Direktris kini dapat mengedit posting yang sudah terbit melalui tombol **Edit** pada kartu feed (`/feed?edit={id}#feedFormCard` -> `POST /feed/{id}/update`), mencakup perubahan sasaran kelas/visibilitas, isi cerita, penandaan siswa, penghapusan satuan media lama (`remove_media_ids[]`), serta penambahan foto/video/PDF baru terkompresi beserta penanda `(diperbarui)`.
- **Komponen Select2 Multi-Select Pencarian Siswa (`#studentSelect2`)**: Mengganti daftar kotak centang panjang pada `/feed` menjadi komponen *Select2* ringan tanpa jQuery (`.s2-container` di `app.css` & `app.js`) dengan pencarian nama/panggilan seketika, *pill* tag yang dapat dihapus dengan tombol `×` atau `Backspace`, tombol cepat **Pilih Semua Kelas Ini** & **Kosongkan**, serta penguncian otomatis siswa tanpa `photo_consent` ketika terdapat media lama maupun baru.
- **Dukungan REST API Mobile**: Penambahan `GET /api/v1/feed/{id}`, `POST /api/v1/feed/{id}` (multipart), dan `PATCH /api/v1/feed/{id}` (JSON) beserta dokumentasi OpenAPI `3.1.0`.

### [2026-11-30] — Pengaturan Warna Font Tema & Kalkulator Kontras Langsung (v1.3.1)
- **Migrasi `000010_AddFontColorsToThemePalettes`**: Menambahkan kolom `text_primary` (warna font utama `--neutral-900`), `text_secondary` (warna font sekunder `--neutral-600`), dan `text_on_primary` (warna font tombol utama & tab aktif `--on-primary`) pada tabel `theme_palettes` beserta `down()`.
- **Editor Warna Font & Rasio Kontras WCAG Real-Time di `/themes`**: Penambahan 3 *color picker* warna font pada form Edit/Buat Palet Tema di `http://localhost/pschool/themes`, indikator contoh huruf `Aa` di kartu palet, serta kalkulator rasio kontras otomatis (`≥ 4.5:1`) pada kotak pratinjau langsung.
- **Injeksi CSS & REST API**: Warna font disuntikkan dinamis pada elemen `<html>` di seluruh aplikasi web & halaman `/login`, serta dikembalikan pada payload `palette` di `GET /api/v1/theme` dan `GET /api/v1/me` untuk aplikasi mobile.

### [2026-11-30] — Perbaikan Tata Letak Responsif Mobile `360px–430px` (v1.3.2)
- **Kartu Sapaan Hari Nasional (`.national-banner`)**: Mengubah susunan pada layar mobile (`< 720px`) menjadi kolom vertikal penuh (`.national-banner__head` sebaris tanpa terlipat di bawah ikon + `.national-banner__actions` 2 tombol proporsional di bawah teks) serta menyederhanakan latar kartu agar tidak bertumpuk dengan `.theme-bg-layer` halaman.
- **Anti-Terhimpit pada Baris Fleksibel, KPI, & Tabel**: Menetapkan `flex: 1 1 200px` pada blok teks di dalam `.row-between` (`feed_card.php`, `messages/index.php`, `notifications.php`), ukuran adaptif `clamp(1.125rem, 4.5vw, 1.5rem)` pada nominal `.kpi-value`, input filter elastis di `students.php` & `invoices/index.php`, serta `overflow-x: clip` pada `.app-main` agar bebas geser samping di iPhone & Android.


### [2026-11-30] — Optimasi Penuh Mode Mobile Tanpa Terpotong & Pengurangan Radius Sudut (v1.3.3)
- **Pengurangan Radius Sudut (`border-radius`) di Seluruh Komponen**: Mengurangi token CSS di `public/assets/app.css` (`--r-sm: 5px`, `--r-md: 6px`, `--r-pill: 5px`) serta menyelaraskan gaya inline di `offline.html`, `themes.php`, `classes.php`, `branches.php`, `messages/show.php`, `messages/index.php`, dan `notifications.php` agar tombol, input, kartu, chip, dan tab tampil tegas serta proporsional di layar ponsel (lingkaran penuh `50%` / `999px` hanya dipertahankan pada avatar, indikator angka notifikasi, dan bilah progres).
- **Tab Filter `.pill-bar` & Tombol Mobile Anti-Terpotong**: Mengganti `.pill-bar` pada layar mobile (`< 768px`) dari gulir samping menjadi susunan fleksibel membungkus otomatis (`flex-wrap: wrap`, tombol proporsional `flex: 1 1 auto`) sehingga seluruh tab (seperti *Semua · Belum Dibayar · Jatuh Tempo · Lunas* pada Tagihan) selalu utuh terlihat di layar tanpa terpotong di tepi kanan; menyesuaikan ukuran `.btn`, `.btn-sm`, `.topbar-title`, dan baris `.row-between` pada `< 640px`, serta menambahkan *placeholder* pencarian dan *text-shadow* halus di atas gambar latar kustom.
- **Konversi Seluruh `.data-table` Multi-Kolom ke Kartu Bertumpuk Berlabel di Mobile (`< 768px`)**: Menambahkan aturan responsif `.data-table:not(.keep-cols)` di `public/assets/app.css` serta atribut `data-label` dan `data-actions` pada seluruh tabel operasional (`invoices/index.php`, `manage/students.php`, `manage/classes.php`, `manage/branches.php`, `manage/users.php`, `manage/themes.php`, `manage/reports.php`, `dashboard/owner.php`, dan `account/api_docs.php`; sedangkan `invoices/receipt.php` memakai `keep-cols` untuk cetak 2 kolom) sehingga kolom status, nominal, dan tombol aksi (*Kelola*, *Kuitansi*, *Detail Profil*, *Edit*, *Pratinjau*, *Absensi*) tidak pernah lagi terpotong di tepi layar smartphone.


### [2026-11-30] — Perombakan Navigasi Menu Ringkas & Terkategori di Desktop & Mobile (v1.3.4)
- **Sidebar Desktop Ringkas & Terkategori (`220px`, `app/Views/layouts/app.php` & `public/assets/app.css`)**: Mengelompokkan menu setiap peran RBAC ke dalam seksi fungsional (*Utama & Keuangan*, *Akademik & Wali*, *Sistem*) dengan item padat (`min-height: 34px`, ikon `17px`, teks `13px`, aksen garis aktif kiri `3px`) sehingga seluruh 14–15 menu Admin/Direktris muat utuh dalam satu layar laptop tanpa gulir panjang, dilengkapi kartu profil ringkas sebaris tombol ikon **Keluar** di kaki sidebar.
- **Laci Menu Geser Mobile (`#mobileNavDrawer`), Topbar Padat, & Bottom Nav 5 Tab (`52px`)**: Menambahkan tombol pembuka laci menu `[☰]` di *topbar* mobile sekaligus tab ke-5 **Menu** pada `.bottom-nav` (`52px`, target sentuh `48px` terjaga) yang menyorot otomatis saat pengguna berada di menu sekunder; laci geser (`public/assets/app.js`) memuat seluruh kategori menu RBAC, penghitung notifikasi, pintasan profil, tombol keluar, serta terintegrasi dengan tombol `Escape` dan tombol *Back* Android/PWA.
- **Sub-Navigasi Tab Terpadu (`.pill-bar`) & Grid Pintasan Profil**: Mengubah `.pill-bar` menjadi wadah tab tersegmentasi yang kompak (`min-height: 32px`, `padding: 3px`) di seluruh halaman filter/login, serta mengganti deretan tombol lepas di `app/Views/account/profile.php` menjadi grid 2 kolom berikon (`.quick-menu-grid`).


### [2026-11-30] — Bottom Navigation Mobile Bergaya Dock Melengkung dengan Tombol Tengah `(+)` Mengambang (v1.3.5)
- **Desain Dock Melengkung 5 Slot (`app/Views/layouts/app.php` & `public/assets/app.css`)**: Mengubah `.bottom-nav` pada mode mobile mengikuti desain referensi bertepi atas melengkung (`border-radius: 18px 18px 0 0`, bayangan lembut ke atas, dukungan penuh `safe-area-inset-bottom` iPhone) dengan komposisi simetris **2 tab kiri · 1 tombol lingkaran `(+)` menonjol di tengah · 1 tab kanan · tombol laci `Menu`** (lengkap titik indikator merah saat ada notifikasi belum dibaca).
- **Tombol Utama Tengah `(+)` Sesuai Peran RBAC & Tema Aktif**: Lingkaran tengah berukuran `56×56px` berbingkai cincin putih `4px` (`margin-top: -26px`) otomatis mengikuti warna `--primary-600` & `--on-primary` tema Hari Nasional/kustom yang aktif, mengarah langsung dalam 1 ketukan ke komposer **Posting** (`feed#feedFormCard`) bagi Direktris/Admin/Guru dan **Izin** (`leave-requests`) bagi Wali, disertai ruang aman ekstra pada `.app-main`, `.floating-save`, dan `.snackbar` agar tidak pernah menutupi konten bawah.


### [2026-11-30] — Pengaturan Identitas Sistem (Nama Sistem, Tagline, & Upload Logo) (v1.4.0)
- **Migrasi `000011_CreateAppSettings`**: Menambahkan tabel `app_settings` (`setting_key`, `setting_value`, `updated_by`, `updated_at`) beserta `down()` untuk menyimpan `app_name`, `app_short_name`, `app_tagline`, dan `logo_path` (total 31 tabel).
- **Pemrosesan Logo & Ikon PWA Otomatis (`MediaService::storeLogo` & `SettingService`)**: Unggahan logo (`PNG/JPG/WebP ≤ 300 KB`, menolak SVG demi keamanan) otomatis dikonversi ke `logo.webp` (`≤ 512px`, menjaga transparansi) dan menghasilkan `icon-192.png`, `icon-512.png`, serta `apple-touch-icon.png` (`180×180` maskable) di `public/assets/branding/{uuid}/`, lengkap dengan pembersihan file lama saat diganti atau dihapus serta jejak audit `settings.update_branding`.
- **Halaman `/settings`, Manifest PWA Dinamis (`/app.webmanifest`), & Integrasi Menyeluruh**: Menu **Pengaturan Sistem** di sidebar, laci mobile, dan pintasan profil (akses RBAC `admin` & `owner`) dengan pratinjau langsung; nama sistem dan logo otomatis diterapkan di sidebar, laci mobile, `<title>`, halaman `/login`, kuitansi pembayaran, halaman akses dibatasi, manifest PWA dinamis `/app.webmanifest`, serta payload `branding` pada `GET /api/v1/health` dan `GET /api/v1/me`.


### [2026-11-30] — Landing Page Company Profile (Standar WordPress Astra) & CMS Pengelolaan Konten (v1.5.0)
- **Migrasi `000012_CreateCmsLandingTables`**: Menambahkan tabel `cms_sections` dan `cms_items` beserta `down()` (total 33 tabel) dan data awal Company Profile Montessori profesional mencakup seluruh 8 bagian: **Home / Hero**, **Montessori**, **Program**, **Tentang Kami**, **Visi & Misi**, **Fasilitas**, **Galeri Kegiatan**, **Tim Pengajar**, **Kontak & CTA**, serta **Gaya Tema Astra**.
- **Landing Page Publik Standar Tema WordPress Astra (`/` — `LandingController`, `public/assets/landing.css`, `app/Views/landing/index.php`)**: Header *sticky* Astra, navigasi jangkar responsif mobile & desktop, tombol **Masuk Portal / Buka Dasbor**, kartu keunggulan, daftar cabang aktif langsung dari tabel `schools`, lightbox galeri, CTA WhatsApp, footer 3 kolom Astra, serta kustomisasi warna utama/aksen/latar, lebar kontainer (`1140px / 1200px / 1280px`), dan radius tombol langsung dari CMS.
- **CMS Pengelolaan Konten (`/cms` — `CmsController`, `CmsService`, `app/Views/manage/cms.php`)**: Panel tab lengkap untuk Admin & Direktris (akses RBAC `admin` & `owner`) dengan CRUD tambah/edit/hapus, urutan tampil, sakelar tampil/sembunyi, serta unggah foto terkompresi otomatis ke WebP (`MediaService::storeCmsImage`, `≤ 600 KB`, bebas EXIF) dan endpoint publik `GET /api/v1/landing`.


### [2026-11-30] — Sinkronisasi Otomatis Tema Hari Nasional pada Landing Page Astra (v1.5.1)
- **Integrasi `ThemeService` ke Landing Page (`LandingController.php`, `app/Views/landing/index.php`, `public/assets/landing.css`)**: Apabila Tema Hari Nasional sedang aktif (otomatis sesuai kalender, mode paksa, maupun pratinjau dari `/themes`), Landing Page otomatis menerapkan palet warna (`primary_600`, `primary_700`, `primary_50`, `accent_500`), warna font (`text_primary`, `text_secondary`, `text_on_primary`), pita warna 4px di atas header, bilah sapaan Hari Besar (`.ast-holiday-bar`), serta gambar latar WebP halus pada blok Hero (`.ast-hero__theme-bg`); saat tidak ada Hari Besar aktif, halaman kembali memakai pengaturan warna default Astra dari `/cms?tab=astra_style`.
- **Sinkronisasi REST API & Pengujian**: Menambahkan atribut `active_theme` pada `GET /api/v1/landing` serta pengujian otomatis di `PschoolIntegrationTest::testCmsLandingPageCrudRbacAndPublicApi()`.


### [2026-11-30] — Visual Modern Landing Page, Pamflet Hari Besar Lebih Tebal, & Foto Montessori WebP (v1.5.2)
- **11 Foto Editorial Montessori WebP (`public/assets/cms/defaults/*.webp`)**: Menghasilkan dan mengonversi foto realistis ruang kelas Montessori, gedung & taman sekolah, materi Practical Life/Sensorial/Literasi, area outdoor & kebun mini, pojok baca, dapur nutrisi, kegiatan berkebun & memasak anak, serta potret direktris (`34 KB – 198 KB`) lalu menautkannya pada `cms_sections` dan `cms_items` (tetap dapat diganti kapan saja di `/cms`).
- **Pamflet Hari Besar Lebih Jelas & Tebal (`app/Views/landing/index.php` & `public/assets/landing.css`)**: Meningkatkan ketebalan latar Hari Besar pada Hero (`opacity` dinamis `0.36–0.60` dengan gradasi menyamping agar teks tetap tajam), mempertegas bilah atas Hari Besar (`background: var(--ast-primary)`), serta menambahkan kartu khusus **Pamflet Peringatan Hari Nasional (`.ast-pamphlet`)** yang menampilkan poster penuh (100% jelas, dapat diketuk untuk diperbesar via *lightbox*), sapaan peringatan, dan ide kegiatan tematik kelas.
- **Penyempurnaan Visual Modern**: Lencana kepercayaan melayang pada foto Hero (`.ast-media-badge`), efek *zoom* halus pada kartu saat disentuh/diarahkan, serta bingkai potret pendidik `96×96px`.


### [2026-11-30] — Pengaturan Nomor & Pesan WhatsApp "Jadwalkan Kunjungan Sekolah" dari Admin (v1.5.3)
- **Normalisasi Otomatis Nomor WA & Pesan Kustom (`CmsService::normalizeWhatsapp`)**: Admin & Direktris kini dapat mengatur nomor WhatsApp (menerima format lokal `08...` maupun internasional `628...`, otomatis dinormalisasi ke `62...` untuk `wa.me`), teks tombol WhatsApp, dan template pesan otomatis **Jadwalkan Kunjungan Sekolah** baik melalui **CMS Landing Page -> tab Kontak (`/cms?tab=contact`)** maupun langsung dari **Pengaturan Sistem (`/settings`)**, lengkap dengan tautan uji langsung *Uji Tautan WA ↗* dan sinkronisasi penuh ke seluruh tombol CTA di `app/Views/landing/index.php`.


### [2026-11-30] — Favicon Address Bar & Tab Browser Dinamis dari Logo Pengaturan (v1.5.4)
- **Generasi `favicon.png` (`64×64` transparan) & Rute Dinamis `/favicon.ico`**: `MediaService::storeLogo()` kini otomatis membuat `favicon.png` tajam berlatar transparan, `SettingService::get()` mengekspos `favicon_url` berversi `?v=filemtime`, `public/favicon.ico` bawaan CodeIgniter dihapus dan digantikan rute dinamis `GET /favicon.ico` (`AccountController::favicon`), serta `<link rel="icon">` + `<link rel="shortcut icon">` dipasang konsisten di `layouts/app.php`, `landing/index.php`, `auth/login.php`, `invoices/receipt.php`, dan `errors/forbidden.php`.


### [2026-11-30] — Optimasi Menyeluruh Target Skor 100 Performa, Aksesibilitas, Praktik Terbaik, & SEO (v1.5.5)
- **Performa (Performance)**: Re-optimasi WebP Hero ke `70.9 KB` (`960×717`) & About ke `96.4 KB`, penambahan `<link rel="preload" as="image" fetchpriority="high">` + `fetchpriority="high"` pada gambar LCP, dimensi eksplisit `width`/`height` pada seluruh `<img>` (`0` *unsized images* / zero CLS), pemuatan Google Fonts non-*render-blocking* (`media="print" onload`), penghapusan `src=""` kosong pada lightbox, serta header `Cache-Control: public, max-age=60, must-revalidate` untuk mendukung *Back/Forward Cache (`bfcache`)*.
- **Aksesibilitas (Accessibility)**: Perbaikan kontras tombol aksen `.ast-btn--accent` menjadi `#1C2226` di atas `#F2A541` (rasio `8.9:1` WCAG AAA) dan teks footer `#B8C5CD` (`8.6:1`), penambahan tautan *skip-to-content* (`.ast-skip-link`) & landmark `<main id="main-content">`, serta pembungkusan gambar galeri/pamflet yang dapat diperbesar dengan `<button type="button" class="ast-zoom-btn">` berlabel `aria-label` agar 100% ramah navigasi keyboard & pembaca layar.
- **Praktik Terbaik (Best Practices)**: Penghapusan duplikasi header `X-Content-Type-Options` di `public/.htaccess`, penambahan `Cross-Origin-Opener-Policy: same-origin-allow-popups` & `Permissions-Policy`, penyembunyian header `X-Powered-By`, dan `rel="noopener noreferrer"` pada seluruh tautan eksternal.
- **SEO**: Penambahan `<link rel="canonical">`, `<meta name="robots" content="index, follow">` (dan `noindex, nofollow` pada halaman internal/login), metadata lengkap **Open Graph** & **Twitter Card**, data terstruktur **JSON-LD `schema.org/Preschool`** (termasuk seluruh cabang aktif), pembaruan `public/robots.txt`, serta rute dinamis `GET /sitemap.xml` (`AccountController::sitemap`).


### [2026-11-30] — Integrasi Live Chat Tawk.to Aman XSS & Ramah Performa Lighthouse (v1.5.6)
- **Pengaturan Tawk.to di `/settings` (`SettingService` & `app/Views/manage/settings.php`)**: Admin & Direktris dapat menempel langsung URL/kode embed dari `https://www.tawk.to/` (otomatis mengekstrak & memvalidasi `tawk_property_id` heksadesimal + `tawk_widget_id` tanpa menyimpan HTML mentah agar 100% aman dari XSS) serta memilih cakupan tampil (`landing` saja, `all` Landing + Portal, atau `off`).
- **Pemuatan Tunda Ramah Skor 100 Lighthouse (`landing/index.php` & `layouts/app.php`)**: Skrip `https://embed.tawk.to/{propertyId}/{widgetId}` hanya dimuat secara asinkron setelah interaksi pertama pengguna (`pointerdown`/`scroll`/`keydown`) atau `3,5 detik` setelah `window.load`, sehingga tidak menurunkan skor FCP/LCP/TBT Lighthouse.


### [2026-11-30] — Pivot Reporting Interaktif dengan WebDataRocks di `/reports` (v1.5.7)
- **Endpoint Dataset Pivot Multi-Cabang (`GET /reports/pivot-data` & `ReportService::pivotDataset`)**: Menyediakan dataset JSON terisolasi RBAC (`admin` & `owner`) untuk 3 sumber data: **Buku Besar (`ledger`)**, **Tagihan & Piutang (`invoices`)**, dan **Kehadiran Kelas (`attendance`)** lengkap dengan konfigurasi *slice* awal serta format mata uang Rupiah (`Rp 1.500.000`).
- **Studio Pivot WebDataRocks (`app/Views/manage/reports.php`)**: Memuat `webdatarocks.js` & `webdatarocks.min.css` khusus di halaman `/reports` (tidak membebani halaman lain/Landing Page), dilengkapi pemilih dataset 1-klik, *drag & drop* baris/kolom/agregasi, *Field List*, serta tombol ekspor instan ke **Excel (`.xlsx`)**, **PDF**, dan **HTML** dengan fallback ramah bila perangkat sedang offline.


### [2026-11-30] — Penyatuan Penuh Laporan ke WebDataRocks & Pembersihan Tombol/Tabel Ganda di `/reports` (v1.5.8)
- **Penyatuan 4 Laporan di WebDataRocks (`ReportService::pivotDataset` & `app/Views/manage/reports.php`)**: Menambahkan dataset **Saluran Pembayaran (`channels`)** dan melengkapi kolom **Mutasi Buku Besar (`ledger`)** dengan *Waktu*, *Metode*, dan *Referensi*, sekaligus menghapus 4 tombol ekspor CSV/cetak lama di header serta 3 tabel HTML statis di bawah agar seluruh pelaporan & ekspor terpusat rapi di dalam WebDataRocks.

- **Perbaikan Dialog WebDataRocks Anti-Terpotong**: Menghapus `overflow: hidden` pada `#wdr-component`, menaikkan tinggi pivot menjadi `640px`, serta menambahkan `overflow-y: auto` pada `.wdr-popup` agar seluruh fungsi di dalam jendela **Options**, **Fields**, dan **Format** tampil utuh tanpa terpotong.

- **Identitas Cabang Lengkap pada Pivot WebDataRocks**: Menambahkan bilah identitas cabang aktif (`Kode`, `Nama Cabang`, `Alamat`, `Telepon`, dan `Periode`) pada kartu WebDataRocks di `app/Views/manage/reports.php`, menyertakan kolom `Cabang` (`KODE — Nama Cabang`) & `Kode Cabang` di seluruh 4 dataset (`ledger`, `channels`, `invoices`, `attendance`), serta mencantumkan identitas cabang pada judul grid & header ekspor PDF.


### v1.6.0 — 2026-12-01 (Modul PDB / Pendaftaran Siswa Baru Bergaya CRM)
- **Skema Database (`2026-12-01-000013_CreateAdmissionCrmTables`)**: menambahkan tabel `admission_leads` (UUIDv7, `school_id`, kode `PDB-KODE-YYYYMM-NNN`, tahap pipeline, sumber lead, suhu `hot`/`warm`/`cold`, jadwal tur/trial, estimasi uang pangkal `BIGINT` rupiah, tautan siswa & wali hasil konversi) dan `admission_activities` (riwayat follow-up WA/Telepon/Tur/Trial/Perubahan Tahap), disertai 5 data prospek awal lintas cabang (`KBT`, `BSD`, `BDG`).
- **Layanan CRM (`App\Services\AdmissionService`)**: alur penuh **Lead Masuk → Sudah Dihubungi → Opportunity & Tur → Formulir & Berkas → Menunggu Pembayaran → Resmi Jadi Siswa** (+ **Batal / Tidak Lanjut**), lengkap dengan KPI funnel, rasio konversi, pengingat follow-up jatuh tempo, serta konversi atomik menjadi **Siswa Aktif** (`students` + `users` akun wali otomatis + `guardianships` + `enrollments` kelas + opsional tagihan uang pangkal di `invoices`/`invoice_items`/`ledger_entries`).
- **Antarmuka & Navigasi (`/pdb`, `/pdb/{id}`)**: menu **PDB / Siswa Baru** di sidebar Direktris & Admin Cabang (`app/Views/layouts/app.php`), papan **Kanban Pipeline** & **Daftar Tabel** (`app/Views/manage/pdb.php`), serta halaman detail dengan stepper tahap, tombol cepat Chat WhatsApp, log aktivitas follow-up, dan panel **Resmikan Menjadi Siswa Aktif** (`app/Views/manage/pdb_detail.php`).


### v1.6.1 — 2026-12-01 (PDB Online Publik, Login Tanpa OTP, & Live Chat Native PSchool)
- **Login & PDB Online Publik (`/login`, `/pdb-online`)**: menghapus tab/form login via OTP di `app/Views/auth/login.php`, menambahkan tombol **PDB Online — Pendaftaran Siswa Baru**, dan membuat formulir publik `GET/POST /pdb-online` (`app/Views/auth/pdb_online.php`) yang langsung memasukkan pendaftar ke pipeline CRM PDB (`admission_leads`, tahap `lead`, sumber `website`).
- **Live Chat Native PSchool (`2026-12-01-000014_CreateLiveChatTables`)**: menambahkan tabel `live_chat_sessions` & `live_chat_messages` (UUIDv7 `CHAR(36) ascii_bin`, FK ke `schools`, `users`, dan `admission_leads`) serta layanan `App\Services\LiveChatService` dan `App\Controllers\Web\LiveChatController`.
- **Widget Publik & Inbox Dashboard (`/live-chat`)**: widget melayang `app/Views/partials/live_chat_widget.php` tampil di Beranda (`/`), `/pdb-online`, dan `/login`; Admin Cabang & Direktris membalas langsung secara real-time (polling 4 detik + AJAX) melalui menu **Live Chat** di dashboard PSchool (`app/Views/manage/live_chat.php`) lengkap dengan tombol **1-klik `+ Jadikan Lead PDB`**.


### v1.6.2 — 2026-12-01 (Feed Server-Side Scroll Pagination per 3 Data, Jumlah Dilihat, & Komentar)
- **Server-Side Infinite Scroll (`/feed`)**: `FeedController::index()` membatasi muatan awal 3 postingan menggunakan kursor UUIDv7 (`FeedService::list(..., 3)`) dengan endpoint fragment `?partial=1&cursor=...` dan `IntersectionObserver` otomatis di `app/Views/feed/index.php` serta `<video preload="none">` di `app/Views/partials/feed_card.php`.
- **Jumlah Dilihat & Komentar (`2026-12-01-000015_AddFeedViewsAndComments`)**: menambahkan kolom `posts.view_count` (bertambah otomatis saat membuka detail `GET /feed/{id}`) dan tabel `post_comments` (`POST /feed/{id}/comments`, `POST /feed/{id}/comments/{cid}/delete`) lengkap dengan halaman detail `app/Views/feed/show.php` yang mematuhi isolasi multi-cabang & privasi wali.


### v1.6.3 — 2026-12-01 (Feed Reaksi Love/Like, Popup Daftar Penyuka, Komentar Gaya Facebook, & Like Komentar)
- **Tombol Love/Like Postingan & Komentar (`2026-12-01-000016_CreatePostLikesTable`, `2026-12-01-000017_CreatePostCommentLikesTable`)**: menambahkan tabel `post_likes` dan `post_comment_likes` (PK komposit, 1 akun = 1 like per item), toggle AJAX tanpa reload di `public/assets/app.js`, serta notifikasi dalam aplikasi + Push FCM (`feed.like` & `feed.comment_like`) melalui `NotificationService`.
- **Popup Daftar Penyuka (`GET /feed/{id}/likes`, `GET /feed/{id}/comments/{cid}/likes`)**: tombol Love berbentuk *split-pill* (klik ikon hati untuk toggle, klik angkanya untuk membuka modal *"Disukai oleh"* berisi avatar, nama, peran, dan waktu).
- **Komentar Gaya Facebook & Reposisi Tag**: daftar komentar bergelembung abu-abu di atas dengan input komentar pill di bagian bawah (`app/Views/feed/show.php`, `public/assets/app.css`), serta memindahkan chip tag nama siswa ke antara info pemosting dan isi konten (`app/Views/partials/feed_card.php`).

### v1.6.4 — 2026-12-01 (Tema Default Sinkron Landing, PWA Install Mobile, CAPTCHA SVG, & Toggle Sandi)
- **Tema Default & Sinkronisasi Landing Page**: tombol **Jadikan Tema Default** pada `/themes` (`POST /themes/palettes/{slug}/default`, disimpan di `app_settings.default_theme_palette` tanpa migrasi tambahan); `app/Views/landing/index.php` kini selalu menyinkronkan warna, pita, gambar latar, serta tombol Live Chat/PWA dengan palet tema aktif di `/themes`. Caption overlay `.ast-media-badge` pada foto hero dihapus sesuai permintaan.
- **PWA Install Banner Mobile**: menambahkan `app/Views/partials/pwa_install_banner.php` (terpasang di `/`, `/login`, dan `layouts/app.php`) yang mendaftarkan `sw.js`, menangkap `beforeinstallprompt` untuk Android/Chrome 1-klik install, serta panduan *"Bagikan → Tambah ke Layar Utama"* untuk iOS Safari.
- **CAPTCHA SVG Mandiri & Toggle Kata Sandi**: menambahkan `App\Libraries\Captcha` (soal hitung SVG terdistorsi, hash SHA-256 di sesi 10 menit, *one-time use*, endpoint `GET /captcha/refresh`) pada `/login` dan `/pdb-online`, serta tombol ikon mata tampilkan/sembunyikan kata sandi di `/login`.

### v1.6.5 — 2026-12-01 (Live Chat Hardening, `+ New Chat`, Firebase FCM `fcm_sunkids`, & Kompatibilitas Hostinger)
- **Live Chat `+ New Chat` & Hardening Keamanan**: menambahkan tombol `+ New Chat` di header widget (`app/Views/partials/live_chat_widget.php`); penguatan anti SQLi (validasi ketat hex 48-karakter `visitor_token` & UUID + Query Builder terparameterisasi), anti XSS/Script (`LiveChatService::sanitizePlainText()` + render DOM aman via `createElement`/`textContent` tanpa `innerHTML`), dan *rate limiting* per IP pada `/live-chat/public/start` & `/send`.
- **Firebase FCM HTTP v1 (`fcm_sunkids` / `test-83996`)**: konfigurasi penuh `fcmProjectId`, `fcmWeb*`, `fcmWebVapidKey`, dan `writable/firebase-service-account.json` (dilindungi di `.gitignore`), serta `Pschool::fcmServiceAccountFullPath()` agar path relatif bekerja konsisten di Web (`public/`), CLI (`spark push:send`), dan Hostinger.
- **Kompatibilitas Hostinger**: `composer.json` diperbarui ke `"php": "^8.2"` agar kompatibel dengan PHP 8.2/8.3/8.4 di Hostinger, serta penyediaan skrip SQL gabungan migrasi `000013`–`000017` bebas konflik *collation* FK.


### v1.6.6 — 2026-12-01 (Pengaturan REST API Eksternal Media Feed Aktivitas: Upload, Tampil GET, & Hapus)
- **Pengaturan Sistem (`/settings`)**: menambahkan bagian **REST API Eksternal — Media Feed Aktivitas (Image / Video)** di `app/Views/manage/settings.php` & `app/Services/SettingService.php` (disimpan di `app_settings` tanpa migrasi tambahan): pilihan **Aktif / Nonaktif**, URL Upload (`POST`), URL Tampil/GET (`{id}`), URL Hapus (`{id}` + metode `DELETE`/`POST`), Tipe Auth (`Bearer`, `X-API-Key`, `None`), Nama Field File Multipart, serta **API Key / Token terenkripsi** (`Services::encrypter()`).
- **Klien & Integrasi Feed (`App\Services\ExternalMediaClient` + `MediaService`)**: saat status **Aktif**, unggah foto WebP & video di `/feed` otomatis dikirim ke REST API eksternal (`storage_key` `ext/id/...` atau `ext/url/...`), ditayangkan melalui proxy HMAC signed URL `/m/ext/...` (menyisipkan API Key di server sehingga tidak pernah bocor ke browser, mendukung HTTP `Range` untuk video), dan otomatis memanggil endpoint hapus eksternal saat media/posting dihapus di Feed Aktivitas.
