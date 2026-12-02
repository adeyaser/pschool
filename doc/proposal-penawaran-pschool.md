# PROPOSAL PENAWARAN SISTEM MANAJEMEN DIGITAL PRESCHOOL, KB, TK, & DAYCARE

## **PSchool — Platform Terpadu Operasional Sekolah, Komunikasi Orang Tua, PPDB, & Keuangan Multi-Cabang**

---

| Informasi Dokumen | Keterangan |
|---|---|
| **Nomor Dokumen** | `PROP/PSCHOOL/2026/001` *(sesuaikan)* |
| **Tanggal** | 2 Desember 2026 *(sesuaikan)* |
| **Ditujukan Kepada** | Yth. Pimpinan Yayasan / Kepala Sekolah `[Nama Sekolah / Yayasan]` |
| **Disusun Oleh** | `[Nama Perusahaan / Tim Pengembang Anda]` |
| **Kontak & Demo** | `[Nomor WhatsApp]` · `[Email]` · `[Website / URL Demo]` |

---

## 1. Ringkasan Eksekutif

Pengelolaan lembaga **Preschool, Kelompok Bermain (KB), Taman Kanak-Kanak (TK), dan Daycare** menuntut keseimbangan antara **kehangatan komunikasi dengan orang tua**, **keamanan privasi foto/data anak**, serta **ketertiban administrasi dan keuangan**.

Di banyak sekolah saat ini, operasional masih terpecah di berbagai alat: absensi di kertas/Excel, foto kegiatan di grup WhatsApp (rawan bocor ke pihak luar & memenuhi memori HP orang tua), pendaftaran siswa baru (PPDB) di formulir terpisah, serta tagihan SPP yang direkap manual satu per satu.

**PSchool** hadir sebagai **satu platform digital terpadu (All-in-One)** berbasis **Web & PWA (Progressive Web App)** yang langsung bisa dipasang di layar utama smartphone Android & iPhone (serasa aplikasi native) tanpa biaya langganan Play Store/App Store, dilengkapi **Notifikasi Push real-time**, **Mode Offline**, **CRM Pendaftaran Siswa Baru (PDB Online)**, **Website Profil Sekolah (CMS)**, **Pembayaran Digital**, hingga **Laporan Pivot Keuangan Multi-Cabang**.

---

## 2. Mengapa Memilih PSchool? (Keunggulan Utama)

1. **Privasi & Perlindungan Data Anak Berstandar Tinggi (Selaras UU No. 27/2022 PDP)**
   - Tidak seperti grup chat terbuka, setiap orang tua **hanya melihat foto, absensi, dan perkembangan anaknya sendiri atau kelasnya**.
   - Dilengkapi kontrol **Izin Publikasi Foto (`photo_consent`)**: jika orang tua menonaktifkan izin foto, sistem otomatis memblokir penandaan anak tersebut pada unggahan foto/video.
   - Seluruh foto otomatis dibersihkan dari metadata **EXIF/GPS lokasi** dan ditayangkan melalui tautan aman bertanda tangan waktu terbatas (*Signed URL*).
   - Catatan kesehatan/alergi anak disimpan dalam bentuk **terenkripsi (AES)** dan seluruh aktivitas sensitif tercatat dalam *Audit Log*.

2. **Serasa Aplikasi Mobile (PWA) + Notifikasi Push Real-Time (FCM)**
   - Orang tua dan guru cukup membuka browser lalu mengetuk tombol **Pasang Aplikasi** (banner instalasi otomatis di Android & panduan iOS).
   - **Push Notification otomatis** muncul di layar HP (bahkan saat aplikasi ditutup) lengkap dengan **logo sekolah**, **nama anak**, **kelas**, dan **cuplikan cerita kegiatan** setiap kali guru memposting/memperbarui aktivitas, saat ada komentar/suka, izin disetujui, atau tagihan terbit.

3. **Ringan, Cepat di Jaringan 4G, & Siap Mode Offline**
   - Foto otomatis dikompresi ke format **WebP** langsung di perangkat sebelum diunggah sehingga hemat kuota dan tidak membebani penyimpanan server.
   - Guru tetap dapat mencatat absensi meskipun sinyal internet sekolah terputus; data tersimpan aman di perangkat dan **otomatis tersinkronisasi** begitu koneksi kembali.

4. **Multi-Cabang & Multi-Anak dalam Satu Sistem**
   - Satu yayasan dapat mengelola **banyak cabang sekolah** dengan isolasi data ketat antar cabang, namun Direktris/Pemilik Yayasan dapat memantau seluruh cabang dari satu dasbor terpusat.
   - Orang tua yang memiliki **2 anak atau lebih** (bahkan di kelas atau cabang berbeda) cukup memakai **1 akun** dengan pemilih anak cepat (*pill switcher*).

5. **100% White-Label (Identitas Sekolah Anda)**
   - Nama aplikasi, tagline, logo, favicon, ikon aplikasi HP, hingga tampilan halaman depan website sepenuhnya mengikuti identitas sekolah Anda.
   - Tersedia fitur **Tema Hari Nasional Otomatis** (HUT RI, Hari Guru, Ramadan/Idulfitri, Hari Anak, dll.) yang dapat diatur jadwalnya oleh Admin.

---

## 3. Cakupan Fitur Lengkap

### Modul A — Website Profil Sekolah (CMS), Live Chat, & PDB Online (CRM)
- **Landing Page Profesional (CMS):** Admin dapat mengubah konten Hero, Tentang Sekolah, Program Belajar, Fasilitas, Profil Guru, Galeri, Testimoni, dan Kontak langsung dari dasbor tanpa coding.
- **Live Chat Native Pengunjung:** Calon orang tua yang berkunjung ke website dapat langsung bertanya lewat widget chat; Admin membalas langsung dari dasbor dan dapat mengubah percakapan menjadi prospek siswa baru dengan **1 klik (`+ Jadikan Lead PDB`)**.
- **Formulir PDB Online + CRM Pipeline:** Calon wali mengisi formulir pendaftaran online (dilindungi CAPTCHA anti-bot). Tim Admin mengelola prospek dalam tampilan **Kanban Board & Tabel** (Baru → Dihubungi → Kunjungan/Trial → Registrasi → Diterima) hingga **konversi otomatis 1 klik** menjadi Siswa Aktif + Akun Wali + Penempatan Kelas + Tagihan Pendaftaran.

### Modul B — Absensi Harian Cepat & Pengajuan Izin/Sakit
- **Absensi < 60 Detik:** Seluruh siswa kelas otomatis berstatus default *Hadir*; guru cukup menandai yang *Izin*, *Sakit*, atau *Alpa* beserta catatan singkat.
- **Mode Offline Absensi:** Aman digunakan saat Wi-Fi sekolah gangguan.
- **Izin/Sakit Online dari Orang Tua:** Wali mengajukan izin langsung dari HP; guru/admin meninjau dan menyetujui dengan notifikasi otomatis kembali ke wali.

### Modul C — Feed Aktivitas Harian Interaktif
- **Media Lengkap & Ringan:** Mendukung unggah foto (kompresi WebP otomatis), video pendek (streaming cepat HTTP Range), dan dokumen PDF.
- **Kontrol Audiens Ketat:** Guru memilih posting untuk *Satu Kelas* atau *Hanya Wali Anak yang Ditandai*.
- **Interaksi Hangat:** Dilengkapi tombol **Suka (Love)** beserta daftar penyuka, **Komentar** dua arah bergaya media sosial, **Jumlah Dilihat**, serta tombol **Unduh Foto/Video** langsung bagi orang tua.

### Modul D — Perkembangan Anak (Milestone) & Pesan Wali–Guru
- **Catatan Milestone Anak:** Dokumentasi capaian perkembangan kognitif, motorik, sosial-emosional, dan bahasa secara kronologis per anak.
- **Pesan Privat Wali–Guru:** Saluran komunikasi resmi yang terdokumentasi rapi di dalam aplikasi, sehingga guru tidak harus membagikan nomor WhatsApp pribadi.

### Modul E — Penagihan SPP, Pembayaran Digital, & Buku Besar Kas
- **Terbit Tagihan Satuan & Massal:** Admin menerbitkan tagihan SPP untuk 1 kelas penuh sekaligus dalam hitungan detik (anti-ganda / idempoten) dengan rincian komponen biaya (SPP, Makan, Ekstrakurikuler, dll.).
- **Pembayaran Online & Manual:** Siap terhubung dengan Payment Gateway (**Midtrans** — Virtual Account, QRIS, E-Wallet, Kartu) maupun verifikasi transfer bank manual oleh Admin.
- **Kuitansi Otomatis & Pengingat Tagihan:** Kuitansi resmi siap cetak/PDF otomatis terbit saat lunas, dilengkapi pengingat jatuh tempo otomatis (**H-3, H-0, H+3**).

### Modul F — Dasbor Eksekutif & Laporan Pivot Interaktif
- **Ringkasan KPI Real-Time:** Memantau tingkat kehadiran, total tagihan, kas masuk, dan piutang secara instan per cabang maupun gabungan seluruh yayasan.
- **Laporan Pivot Interaktif (WebDataRocks):** Manajemen dapat melakukan *drag-and-drop* analisis data (Kehadiran, Tagihan, Pembayaran, Rincian Komponen) berdasarkan periode (*30 Hari Terakhir, Bulan Ini, Bulan Lalu, Tahun Ini, atau Rentang Tanggal*) serta **Ekspor langsung ke Excel (`.xlsx`)**.

### Modul G — Pengaturan Sistem, Tema, & Penyimpanan Media Fleksibel
- **Identitas & Pengaturan Terpusat:** Ubah nama sekolah, logo, konfigurasi tema default, dan kalender hari nasional kapan saja.
- **Opsi Penyimpanan Media Eksternal (REST API):** Mendukung penyimpanan media lokal di server utama maupun pemisahan ke server media khusus (*External Media REST API*) agar kapasitas hosting tetap lega untuk jangka panjang.

### Modul H — Siap Pengembangan Aplikasi Mobile Native (REST API v1)
- Seluruh fitur inti telah tersedia dalam **REST API v1 berstandar OpenAPI 3.1** (dengan autentikasi Bearer Token & rotasi Refresh Token), sehingga bila suatu saat sekolah ingin merilis aplikasi native Android/iOS (Flutter/React Native), backend sudah 100% siap tanpa membangun ulang.

---

## 4. Matriks Hak Akses Pengguna (RBAC)

| Fitur / Modul | Direktris / Yayasan | Admin Cabang | Guru Kelas | Orang Tua / Wali |
|---|:---:|:---:|:---:|:---:|
| Dasbor KPI Lintas Semua Cabang | ✅ | — | — | — |
| Dasbor & Operasional Cabang | ✅ | ✅ | Terbatas Kelas | Khusus Anak Sendiri |
| Kelola Cabang & Akun Admin | ✅ | — | — | — |
| CMS Website, Live Chat, & CRM PDB | ✅ | ✅ | — | Publik (Website/PDB) |
| Data Kelas, Guru, Siswa, & Akun Wali | ✅ | ✅ | Lihat Kelasnya | Profil & Data Anak |
| Absensi Harian (Online & Offline) | Pantau | ✅ | ✅ | Lihat Kehadiran Anak |
| Pengajuan & Persetujuan Izin/Sakit | Pantau | ✅ | ✅ (Review) | ✅ (Ajukan) |
| Feed Aktivitas (Foto/Video/Komentar/Like) | ✅ | ✅ | ✅ | Lihat, Like, Komentar, Unduh |
| Milestone Anak & Pesan Wali–Guru | Pantau | ✅ | ✅ | ✅ (Khusus Anak Sendiri) |
| Tagihan SPP, Verifikasi, & Kuitansi | ✅ | ✅ | — | Bayar & Unduh Kuitansi |
| Laporan Pivot & Ekspor Excel (`.xlsx`) | ✅ | ✅ | — | — |
| Kontrol Izin Foto & Hak Privasi UU PDP | Review | Review | Patuh Otomatis | ✅ (Atur Mandiri) |

---

## 5. Spesifikasi Teknis & Standar Keamanan

| Aspek | Spesifikasi |
|---|---|
| **Arsitektur & Framework** | PHP 8.2 – 8.5 · CodeIgniter 4 · MySQL / MariaDB (InnoDB) |
| **Tampilan & Aksesibilitas** | Responsive Web + PWA (Android Chrome, iOS Safari, Desktop PC/Laptop) |
| **Keamanan Aplikasi** | Proteksi CSRF, XSS escaping ketat, Prepared Statements, RBAC berlapis, SVG Math CAPTCHA pada login & formulir publik, Rate Limiting |
| **Keamanan Data & Media** | Enkripsi AES catatan kesehatan, UUID v7 non-sekuensial, Strip EXIF/GPS otomatis, Signed URL media berumur ≤15 menit, Audit Log |
| **Notifikasi Push** | Firebase Cloud Messaging (FCM HTTP v1) |
| **Pembayaran** | Integrasi Midtrans Snap + Verifikasi Signature SHA-512 & Verifikasi Manual |
| **API & Integrasi** | REST API v1 + Dokumentasi OpenAPI 3.1 (`/api/v1/openapi.json`) |

---

## 6. Pilihan Paket & Skema Investasi

> *Catatan: Angka investasi di bawah dapat disesuaikan dengan kebutuhan jumlah cabang, kapasitas server, dan skema kerja sama (Berlangganan Tahunan atau Lisensi Beli Putus).*

### Opsi 1 — Skema Berlangganan (Managed Cloud / SaaS)
*Sudah termasuk server cloud, domain/subdomain, SSL HTTPS, backup rutin, pembaruan keamanan, dan dukungan teknis.*

| Paket | Cocok Untuk | Cakupan Utama | Estimasi Investasi |
|---|---|---|---|
| **Starter** | 1 Cabang (hingga 100 siswa) | Semua modul inti + PWA + FCM + Website CMS + PDB Online | `Rp [X.XXX.XXX] / tahun` *(atau `/ bulan`)* |
| **Growth** | Hingga 3 Cabang (hingga 350 siswa) | Semua fitur Starter + Dasbor Yayasan Multi-Cabang + Laporan Pivot Excel + Integrasi Midtrans | `Rp [X.XXX.XXX] / tahun` |
| **Enterprise** | Yayasan > 3 Cabang / Tak Terbatas | Semua fitur Growth + Dedicated Media Server + Custom Domain + Prioritas SLA & Kustomisasi | `Rp [X.XXX.XXX] / tahun` |

### Opsi 2 — Skema Lisensi Beli Putus (Self-Hosted / On-Premise)
*Sistem dipasang di server/hosting milik sekolah/yayasan sendiri dengan kepemilikan penuh atas database.*

| Komponen | Cakupan | Estimasi Investasi |
|---|---|---|
| **Lisensi & Instalasi Penuh PSchool** | Instalasi di server sekolah, setup domain & SSL, konfigurasi FCM Push Notification, branding logo & tema, migrasi data awal | `Rp [XX.XXX.XXX]` *(sekali bayar)* |
| **Pelatihan & Pendampingan Go-Live** | Pelatihan Admin, Guru, & sosialisasi panduan untuk Orang Tua (online/offline) | Termasuk / `Rp [X.XXX.XXX]` |
| **Pemeliharaan & Support Tahunan *(Opsional)*** | Update fitur/keamanan, monitoring server, bantuan teknis prioritas (setelah masa garansi) | `Rp [X.XXX.XXX] / tahun` |

---

## 7. Linimasa Implementasi (Estimasi 2 – 3 Minggu)

| Tahap | Estimasi Waktu | Aktivitas Utama |
|---|---|---|
| **Tahap 1: Persiapan & Branding** | Hari 1 – 3 | Pengumpulan logo, warna tema, konten profil website, struktur cabang/kelas, dan aktivasi domain + SSL + FCM |
| **Tahap 2: Instalasi & Migrasi Data** | Hari 4 – 7 | Instalasi sistem, input/impor data kelas, guru, siswa, akun wali, serta konfigurasi komponen biaya SPP & Midtrans (jika digunakan) |
| **Tahap 3: Uji Coba & Pelatihan (UAT)** | Hari 8 – 11 | Pelatihan Admin Cabang & Guru (absensi, posting aktivitas, PDB, penagihan) serta simulasi dari sisi Orang Tua |
| **Tahap 4: Go-Live & Pendampingan** | Hari 12 – 14 | Peluncuran resmi ke seluruh orang tua, pendampingan intensif masa transisi, dan serah terima dokumen panduan |

---

## 8. Garansi & Layanan Purna Jual

- **Garansi Perbaikan Bug:** Gratis perbaikan kesalahan sistem selama **90 hari** sejak tanggal *Go-Live*.
- **Panduan Pengguna:** Tersedia panduan singkat bergambar untuk Admin, Guru, dan Orang Tua (termasuk cara memasang aplikasi PWA dan mengaktifkan notifikasi di Android & iPhone).
- **Dukungan Teknis:** Layanan bantuan via WhatsApp/Email pada jam kerja (`Senin–Jumat, 08.00–17.00 WIB`) dengan waktu respons cepat untuk kendala operasional.
- **Keamanan & Cadangan Data:** Mekanisme backup database berkala untuk menjamin keamanan riwayat akademik dan keuangan sekolah.

---

## 9. Penutup & Langkah Selanjutnya

Kami meyakini bahwa digitalisasi yang tepat akan meningkatkan **kepercayaan orang tua**, **efisiensi kerja guru dan admin**, serta **citra profesional sekolah** di mata calon pendaftar baru.

Kami mengundang Bapak/Ibu untuk menjadwalkan sesi **Demo Langsung (Live Demo 30 Menit)** agar dapat mencoba langsung pengalaman dari sisi **Direktris, Admin, Guru, dan Orang Tua** melalui smartphone maupun komputer.

Hormat kami,

**`[Nama Anda / Penanggung Jawab]`**  
`[Jabatan — Nama Perusahaan / Tim Pengembang]`  
WhatsApp: `[08xx-xxxx-xxxx]`  
Email: `[email@domain.com]`  
Demo Live: `[https://domain-demo-anda.com]`
