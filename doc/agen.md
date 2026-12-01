# AGEN.md — Instruksi untuk Agen AI Pengembang

Dokumen ini adalah konteks kerja bagi agen (Claude Code, Cursor, dsb.) di repo ini. Baca bersama `prd.md`, `implementation-plan.md`, `database.md`, `design.md`, dan `antislop.md`. Jika dokumen bertentangan, urutan prioritas: **keamanan data anak > prd.md > database.md > design.md > implementation-plan.md**.

## 1. Konteks Produk
Platform manajemen preschool/daycare **PSchool** (multi-cabang): guru membagikan aktivitas, milestone, & absensi; orang tua memantau feed interaktif (scroll pagination, views, like, komentar) & membayar invoice; admin/direktris mengelola operasional, CRM PDB/PPDB, Live Chat Native, CMS Landing Page Astra, tema adaptif Hari Nasional, serta laporan pivot WebDataRocks. Terinspirasi aplikasi Fleedu (`com.pahlawan.anak`), berbahasa Indonesia, web responsif + PWA mobile-first + REST API v1.

## 2. Struktur Repo (Implementasi Aktual CodeIgniter 4)
```
app/Controllers/Web/       Controller halaman web & PWA (Feed, Invoice, Manage, Admission, LiveChat, Cms, Landing, Auth)
app/Controllers/Api/       REST API mobile v1 (/api/v1/*) + OpenAPI 3.1.0
app/Services/              Logika domain & isolasi multi-cabang (Access, FeedService, AdmissionService, LiveChatService, ThemeService, ReportService, NotificationService, dll.)
app/Libraries/             Utilitas inti (Uuid v7, Auth, Captcha SVG, FcmClient HTTP v1)
app/Database/Migrations/   17 migrasi berurutan (000001 s.d. 000017)
app/Views/                 Tampilan web/PWA (layouts, landing, auth, feed, manage, partials)
public/                    Document root, aset (app.css, app.js, landing.css), sw.js, robots.txt
writable/                  Cache, logs, session, uploads privat, firebase-service-account.json (diabaikan Git)
tests/                     PHPUnit feature & integration tests (database pschool_test)
doc/                       Dokumentasi spesifikasi & tata kelola ini
note.md                    Catatan arsitektur & riwayat perubahan (living changelog)
```

## 3. Perintah Standar
```powershell
D:\php85\php\php.exe -l app\Services\NamaFile.php   # cek sintaks PHP
D:\php85\php\php.exe spark migrate                  # jalankan migrasi DB
D:\php85\php\php.exe spark push:send                # kirim antrean push FCM
vendor\bin\phpunit                                  # jalankan tes integrasi (pschool_test)
```
Jalankan `php -l` + verifikasi HTTP/tes sebelum menyatakan pekerjaan selesai. Jangan pernah menimpa/menghapus data live di database `pschool`. Laporkan hasil sebenarnya.

## 4. Cara Kerja
1. **Pahami dulu:** baca kode & dokumen terkait; ringkas rencana 3–5 baris sebelum mengubah.
2. **Diff kecil:** satu tujuan per perubahan; jangan refactor di luar lingkup.
3. **Tes dulu atau bersamaan:** setiap logika domain & aturan otorisasi punya tes.
4. **Migrasi DB:** hanya lewat file migrasi berurutan; jangan edit migrasi yang sudah di-merge; selalu sediakan `down`.
5. **Kontrak API:** ubah OpenAPI dulu, lalu implementasi; jangan memecah klien lama tanpa versi.
6. **Commit:** Conventional Commits (`feat(payments): ...`).

## 5. Aturan Keras (jangan dilanggar)

- Jangan pernah memasukkan data pribadi anak/wali ke log, error, analitik, atau URL.
- Jangan membuat media siswa dapat diakses publik; selalu gunakan signed URL pendek (`/m/...`, ≤15 menit).
- Jangan menyimpan atau mencetak rahasia (API key, kunci webhook, `writable/*firebase*.json`); simpan di `.env` / `writable/` yang dikecualikan `.gitignore`.
- Uang selalu `BIGINT` rupiah tanpa desimal; perubahan status pembayaran melalui transaksi atomik + `ledger_entries` + idempotensi `webhook_events`.
- Setiap query data tenant wajib terikat `school_id` (`App\Services\Access::scopeSchool` / `assertSchool`) dan pembatasan relasi wali–anak (`Access::scopeStudents`).
- Seluruh input teks publik (Live Chat, PDB Online, komentar) wajib disanitasi di server (`strip_tags` + hapus skema berbahaya) dan dirender di browser dengan `esc()` / `textContent` (tanpa `innerHTML` mentah).
- Jangan menjalankan perintah destruktif (`DROP`, `rm -rf`, force push) tanpa konfirmasi eksplisit.
- Jangan mengarang fitur, endpoint, atau fakta tentang Fleedu; tandai **[Asumsi]**.
- Patuhi `antislop.md` dan catat perubahan signifikan di `note.md`.

## 6. Definisi Peran Subagen (jika dipakai)

| Agen | Tanggung jawab | Batas |
|---|---|---|
| **Planner** | Memecah tugas dari milestone, menulis kriteria penerimaan | Tidak menulis kode produksi |
| **Backend** | API, DB, job, webhook | Tidak menyentuh UI |
| **Mobile** | Flutter, offline sync, push | Tidak mengubah skema DB |
| **QA** | Tes e2e, matriks otorisasi, uji webhook | Tidak mengubah kode produk selain tes |
| **Security Reviewer** | Tinjau diff: otorisasi, kebocoran data, injeksi | Hanya komentar/blokir |
| **Docs** | Sinkronkan OpenAPI & dokumen | Tidak mengubah perilaku |

Serah terima antaragen memakai ringkasan tertulis: tujuan, file yang diubah, tes yang dijalankan, risiko tersisa.

## 7. Format Laporan Akhir Tugas
```
Ringkasan: <1–2 kalimat>
Perubahan: <file/modul>
Tes: <perintah + hasil>
Asumsi: <jika ada>
Risiko/Tindak lanjut: <jika ada>
```

## 8. Kapan Harus Bertanya
Berhenti dan tanyakan bila: aturan bisnis pembayaran tidak jelas, perubahan menyentuh data anak/privasi, perlu menghapus data, atau persyaratan saling bertentangan. Satu pertanyaan spesifik, dengan opsi yang Anda sarankan.

## 9. Checklist PR
- [ ] Lint & tes lulus (hasil dilampirkan)
- [ ] Tes otorisasi untuk endpoint baru
- [ ] Tidak ada PII di log
- [ ] Migrasi punya `down`
- [ ] OpenAPI diperbarui
- [ ] Keadaan UI: loading/kosong/error/offline
- [ ] Lolos pemeriksaan `antislop.md`
