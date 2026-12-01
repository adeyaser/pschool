# Implementation Plan

## 1. Keputusan Teknis (usulan)

| Lapisan | Pilihan | Alasan |
|---|---|---|
| Mobile | Flutter (Android dulu, iOS fase 2) | Satu basis kode, performa baik, offline-friendly |
| Web admin | Next.js + TypeScript | Dasbor admin/yayasan |
| Backend | NestJS (TypeScript), REST + OpenAPI | Modular, tipe kuat |
| Database | PostgreSQL 16 | Relasional, RLS untuk multi-tenant |
| Cache/Queue | Redis + BullMQ | Pengingat invoice, webhook, notifikasi |
| Storage | S3-compatible (R2/S3) + CDN | Foto/video, signed URL |
| Pembayaran | Xendit atau Midtrans (abstraksi provider) | VA, QRIS, e-wallet, webhook |
| Push | Firebase Cloud Messaging | Standar Android |
| Observability | Sentry + OpenTelemetry + log terstruktur | Deteksi crash & bug dini |
| CI/CD | GitHub Actions, Docker, staging + prod | |

Arsitektur: **modular monolith** dulu. Pisahkan jadi layanan hanya bila ada bukti kebutuhan.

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
