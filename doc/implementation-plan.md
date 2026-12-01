# Implementation Plan — PSchool

## 1. Keputusan Teknis (Implementasi Aktual)

| Lapisan | Implementasi Aktual | Alasan |
|---|---|---|
| Web & PWA Mobile | CodeIgniter 4 Views + Responsive CSS/JS + Service Worker (`sw.js`) + PWA Install Banner | Satu basis kode ringan, nyaman di HP Android/iPhone & PC, mendukung mode offline & 1-klik install |
| Backend & API | **CodeIgniter 4.7.6 (PHP 8.2–8.5)**, Modular Services + REST API `/api/v1/*` (OpenAPI 3.1.0) | Stabil di Apache/Hostinger shared hosting maupun VPS, siap untuk klien mobile |
| Database | **MySQL / MariaDB 10.11 (InnoDB)**, UUID v7 `CHAR(36) ascii_bin`, `BIGINT` rupiah | Relasional kuat, kompatibel luas dengan hosting produksi (Hostinger) |
| Isolasi Tenant | `App\Services\Access` (RBAC `owner`/`admin`/`teacher`/`parent` + `school_id` & `guardianships`) | Penegakan isolasi multi-cabang & privasi wali konsisten di setiap service |
| Storage Media | Penyimpanan privat `writable/uploads/` + GD WebP bebas EXIF + Signed URL HMAC (`/m/...`, ≤15 mnt) + HTTP Range `206` | Hemat kuota, anti-hotlink, patuh privasi foto anak |
| Pembayaran | `MidtransGateway` (Snap + SHA-512 webhook) + verifikasi manual + `ledger_entries` | VA, QRIS, e-wallet, kuitansi cetak/PDF, rekonsiliasi atomik |
| Pelaporan | **WebDataRocks Interactive Pivot** (`/reports`, 4 dataset + identitas cabang + keterangan komponen + ekspor `.xlsx`) | Analisis lintas cabang fleksibel tanpa biaya lisensi |
| Push Notification | **Firebase Cloud Messaging (FCM HTTP v1)** (`FcmClient` JWT RS256 + `firebase-messaging-sw.js`) | Notifikasi real-time tanpa library berat |
| CRM & Komunikasi | **PDB / PPDB CRM** (`/pdb`, `/pdb-online`) + **Live Chat Native** (`/live-chat`) + **CAPTCHA SVG Mandiri** | 100% di dalam dashboard PSchool, anti SQLi/XSS/spam, patuh UU PDP |
| Deployment | Apache / LiteSpeed (Hostinger `https://cliper.kalibaru.my.id/`) + PHPUnit (`pschool_test`) | Biaya operasional rendah, performa Lighthouse optimal |

Arsitektur: **modular monolith** berbasis Service Layer (`app/Services/*`).

## 2. Fase & Timeline (estimasi tim 5 orang: 2 mobile, 2 backend, 1 desain/QA)

| Fase | Durasi | Hasil |
|---|---|---|
| 0. Discovery | 2 minggu | Wawancara 5 sekolah, validasi PRD, keputusan gateway & legal |
| 1. Fondasi | 3 minggu | Repo, CI/CD, auth, tenant, RBAC, skema DB, design system |
| 2. Inti operasional | 4 minggu | Sekolah/kelas/siswa, absensi, notifikasi |
| 3. Feed aktivitas | 3 minggu | Upload media, kompresi, feed per kelas/anak, privasi |
| 4. Pembayaran | 4 minggu | Invoice, pengingat, gateway, webhook, ledger, kuitansi |
| 5. Hardening & beta | 3 minggu | Pentest, load test, beta di 3 sekolah, perbaikan |
| 6. Rilis | 1 minggu | Play Store rilis bertahap (staged rollout) |

Total ±20 minggu untuk MVP.

## 3. Rincian Milestone

### M1 — Fondasi
- [ ] Monorepo: `apps/api`, `apps/mobile`, `apps/web`, `packages/contracts`
- [ ] Auth OTP + refresh token, RBAC guard
- [ ] Migrasi DB awal (lihat `database.md`)
- [ ] Design tokens & komponen dasar (lihat `design.md`)
- [ ] Pipeline CI: lint, test, build, scan dependensi

### M2 — Operasional
- [ ] CRUD sekolah, kelas, siswa, relasi wali
- [ ] Absensi massal + izin dari orang tua
- [ ] Push notification + preferensi notifikasi
- [ ] Tes isolasi: orang tua A tidak bisa akses data anak B

### M3 — Feed
- [ ] Upload langsung ke storage via presigned URL
- [ ] Kompresi gambar/video di klien, thumbnail di server
- [ ] Feed paginasi kursor, cache lokal
- [ ] Moderasi dasar: hapus/sembunyikan posting

### M4 — Pembayaran
- [ ] `PaymentProvider` interface + adapter gateway
- [ ] Invoice satuan/massal/berulang, idempotency key
- [ ] Webhook: verifikasi signature, dedup, update status atomik
- [ ] Job pengingat (H-3, H-0, H+3), kuitansi PDF
- [ ] Rekonsiliasi harian + dasbor admin

### M5 — Hardening
- [ ] Pentest & review privasi (UU PDP)
- [ ] Load test: 500 sekolah, 50k pengguna aktif
- [ ] Uji perangkat low-end Android 8+, uji tombol back & rotasi
- [ ] Runbook insiden, backup restore drill

## 4. Strategi Pengujian

- Unit (≥70% logika domain), integrasi API dengan DB nyata (Testcontainers)
- Kontrak API dari OpenAPI; tes e2e mobile untuk alur kritis: login → absensi → bayar
- Tes otorisasi otomatis untuk setiap endpoint (matriks peran × sumber daya)
- Tes webhook: duplikat, urutan terbalik, signature salah

## 5. Rilis & Operasional

- Feature flag untuk fitur P1
- Staged rollout Play Store 10% → 50% → 100%
- Dashboard: crash-free rate, latensi p95, antrean job, kegagalan webhook
- SLA dukungan: respons <1 hari kerja (ulasan Fleedu menunjukkan respons cepat sebagai nilai jual)

## 6. Risiko Jadwal

| Risiko | Dampak | Respons |
|---|---|---|
| Onboarding akun gateway lama | Blok M4 | Mulai pengajuan di Fase 0 |
| Kompresi video bermasalah di device lama | Feed lambat | Batasi durasi/resolusi, unggah di background |
| Perubahan kebijakan Play Store (Kids/Families) | Ditolak rilis | Baca kebijakan sejak awal, isi Data Safety jujur |

## 7. Definition of Done

Kode ter-review, tes lulus, tanpa temuan keamanan tinggi, dokumentasi API diperbarui, dipantau di staging, disetujui PM.


---

## Status Penyelesaian Implementasi Aktual (`v1.6.5`)

- [x] **M1 — Fondasi & Keamanan**: CodeIgniter 4.7.6, RBAC multi-cabang (`Access`), 17 migrasi (`000001`–`000017`), login + toggle sandi + CAPTCHA SVG mandiri, REST API v1 + OpenAPI 3.1.0, PWA manifest + `sw.js` + Mobile Install Banner.
- [x] **M2 — Operasional Sekolah**: CRUD cabang, kelas, siswa (catatan kesehatan terenkripsi), akun staf/wali, absensi harian (termasuk antrean offline guru), pengajuan izin/sakit, milestone anak, komunikasi 2 arah wali–guru, & hak privasi UU PDP.
- [x] **M3 — Feed Aktivitas Interaktif**: upload & kompresi WebP/video/PDF, izin foto (`photo_consent`), server-side infinite scroll per 3 item, jumlah dilihat saat buka detail, komentar gaya Facebook, reaksi Love/Like + popup daftar penyuka + push FCM.
- [x] **M4 — Keuangan & Pelaporan**: tagihan/invoice, Midtrans Snap + webhook idempoten, verifikasi manual, buku besar `ledger_entries`, kuitansi, serta **WebDataRocks Pivot Reporting** (4 dataset + identitas cabang + keterangan komponen + ekspor Excel).
- [x] **M5 — Company Profile, Tema, CRM PDB, & Live Chat**: Landing Page publik Astra + CMS (`/cms`), Tema Hari Nasional + Tema Default sinkron Landing Page (`/themes`), **CRM PDB / PPDB** (`/pdb`) + **PDB Online** (`/pdb-online`) + konversi resmi ke siswa aktif, **Live Chat Native** (`/live-chat`) + 1-klik Lead PDB + hardening anti SQLi/XSS/rate-limit, serta integrasi penuh **Firebase FCM HTTP v1** (`fcm_sunkids`).
