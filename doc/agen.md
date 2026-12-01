# AGEN.md — Instruksi untuk Agen AI Pengembang

Dokumen ini adalah konteks kerja bagi agen (Claude Code, Cursor, dsb.) di repo ini. Baca bersama `prd.md`, `implementation-plan.md`, `database.md`, `design.md`, dan `antislop.md`. Jika dokumen bertentangan, urutan prioritas: **keamanan data anak > prd.md > database.md > design.md > implementation-plan.md**.

## 1. Konteks Produk
Platform preschool/daycare: guru membagikan aktivitas & absensi, orang tua memantau & membayar invoice, admin/yayasan mengelola operasional dan keuangan. Terinspirasi aplikasi Fleedu (Google Play `com.pahlawan.anak`). Pengguna: Indonesia, Android dulu, bahasa Indonesia.

## 2. Struktur Repo
```
apps/api        NestJS (TypeScript)
apps/mobile     Flutter
apps/web        Next.js admin
packages/contracts  OpenAPI + tipe bersama
infra/          Docker, IaC, skrip migrasi
docs/           dokumen ini
```

## 3. Perintah Standar
```
pnpm install
pnpm --filter api test        # unit + integrasi
pnpm --filter api lint
pnpm --filter api migrate     # jalankan migrasi
flutter test && flutter analyze
```
Jalankan lint + tes sebelum menyatakan pekerjaan selesai. Laporkan hasil sebenarnya.

## 4. Cara Kerja
1. **Pahami dulu:** baca kode & dokumen terkait; ringkas rencana 3–5 baris sebelum mengubah.
2. **Diff kecil:** satu tujuan per perubahan; jangan refactor di luar lingkup.
3. **Tes dulu atau bersamaan:** setiap logika domain & aturan otorisasi punya tes.
4. **Migrasi DB:** hanya lewat file migrasi berurutan; jangan edit migrasi yang sudah di-merge; selalu sediakan `down`.
5. **Kontrak API:** ubah OpenAPI dulu, lalu implementasi; jangan memecah klien lama tanpa versi.
6. **Commit:** Conventional Commits (`feat(payments): ...`).

## 5. Aturan Keras (jangan dilanggar)

- Jangan pernah memasukkan data pribadi anak/wali ke log, error, analitik, atau URL.
- Jangan membuat media dapat diakses publik; selalu signed URL pendek.
- Jangan menyimpan atau mencetak rahasia (API key, kunci webhook); pakai env/secret manager.
- Uang selalu `bigint` rupiah; perubahan status pembayaran hanya via webhook tervalidasi dalam satu transaksi + idempotensi.
- Setiap query data tenant harus terikat `school_id` (RLS) dan pembatasan relasi wali–anak untuk orang tua.
- Jangan menjalankan perintah destruktif (`DROP`, `rm -rf`, force push) tanpa konfirmasi eksplisit.
- Jangan mengarang fitur, endpoint, atau fakta tentang Fleedu; tandai **[Asumsi]**.
- Patuhi `antislop.md`.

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
