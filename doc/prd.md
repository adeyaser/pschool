# PRD — Platform Manajemen Preschool/Daycare (analog Fleedu)

> Nama produk sementara: **{NamaProduk}**. Dokumen ini disusun dari analisis halaman Google Play *Fleedu: Child Care App* (`com.pahlawan.anak`, PT Aplikasi Pahlawan Anak). Hanya informasi publik yang dipakai; fitur di luar itu ditandai **[Asumsi]**.

## 1. Hasil Analisis Produk Referensi

| Aspek | Temuan |
|---|---|
| Kategori | Education, rating konten 12+ (Parental Guidance) |
| Traksi | 5K+ unduhan, rating 5.0 dari ±300 ulasan |
| Pengembang | PT Aplikasi Pahlawan Anak, Jakarta Selatan |
| Proposisi nilai | Menghubungkan staf, guru, dan orang tua dalam operasional preschool/daycare + pembelajaran anak usia dini |
| Fitur inti (dari deskripsi) | Bagikan aktivitas anak (foto, video, file) real-time; catat absensi anak; kirim invoice + pengingat otomatis; verifikasi pembayaran otomatis; dana langsung ke payment gateway milik yayasan |
| Keamanan (Data Safety) | Data dienkripsi saat transit; pengguna dapat meminta penghapusan data; mengumpulkan Personal info & Device ID; dapat membagikan Personal info, App activity, Device ID ke pihak ketiga |
| Sinyal dari ulasan | Respons developer cepat; bug tombol back Android (diperbaiki v1.39.1); UX "smooth" dan "user friendly" |
| Rilis terbaru | Update 21 Nov 2026; "bisa dipasang di perangkat tanpa Wi-Fi" |

**Peluang diferensiasi:** laporan perkembangan terstruktur (milestone), mode offline untuk guru, komunikasi dua arah orang tua–guru, dan dasbor yayasan multi-cabang. **[Asumsi: belum tentu belum ada di Fleedu.]**

## 2. Masalah & Tujuan

**Masalah**
1. Orang tua tidak tahu aktivitas anak seharian; komunikasi tersebar di grup WhatsApp.
2. Admin sekolah menagih SPP manual, rekonsiliasi transfer memakan waktu.
3. Guru mencatat absensi & laporan di kertas, lalu mengetik ulang.

**Tujuan (12 bulan)**
- 70% orang tua aktif membuka aplikasi ≥3x/minggu.
- Waktu rekonsiliasi pembayaran turun >80%.
- Guru menyelesaikan laporan harian ≤10 menit per kelas.
- Rating Play Store ≥4.7.

**Non-tujuan (MVP):** LMS penuh, penggajian, aplikasi anak, iOS (fase 2).

## 3. Persona

| Persona | Kebutuhan utama |
|---|---|
| Orang tua | Lihat aktivitas anak, bayar tagihan cepat, kabar absensi |
| Guru | Input absensi & aktivitas cepat, kirim foto/video massal |
| Admin sekolah | Kelola siswa, kelas, invoice, rekonsiliasi |
| Pemilik/Yayasan | Laporan keuangan & kehadiran lintas cabang |

## 4. Lingkup Fitur

### MVP (P0)
- **F1 Auth & Peran** — login (no. HP/email + OTP), peran: parent, teacher, admin, owner.
- **F2 Manajemen Sekolah** — cabang, kelas, siswa, relasi orang tua–anak, guru–kelas.
- **F3 Absensi** — guru tandai hadir/izin/sakit/alpa; orang tua dapat mengajukan izin; notifikasi push.
- **F4 Feed Aktivitas** — posting teks + foto/video/file per kelas atau per anak; visibilitas terkontrol; real-time.
- **F5 Invoice & Pembayaran** — buat invoice (satuan/massal/berulang), pengingat otomatis (H-3, H-0, H+3), bayar via payment gateway (VA, QRIS, e-wallet), webhook verifikasi otomatis, dana ke akun gateway yayasan.
- **F6 Notifikasi** — push (FCM) + fallback WhatsApp/email **[Asumsi]**.

### P1
- Laporan perkembangan & milestone, pengumuman sekolah, chat orang tua–guru, mode offline guru (antrian sinkronisasi), ekspor laporan PDF/Excel.

### P2
- Multi-cabang lanjutan, jadwal/kalender, pengantaran-jemput dengan QR, iOS.

## 5. User Stories & Acceptance Criteria (ringkas)

- **US-1** Sebagai guru, saya menandai absensi satu kelas dalam <60 detik. *AC:* default "hadir", ubah per anak, simpan offline-first, notifikasi terkirim ke orang tua anak yang tidak hadir.
- **US-2** Sebagai orang tua, saya melihat feed anak saya hanya milik anak saya/kelasnya. *AC:* tidak ada akses ke anak/kelas lain (diuji otomatis).
- **US-3** Sebagai admin, saya membuat invoice massal untuk satu kelas. *AC:* invoice idempoten, pengingat terjadwal, status berubah ke `paid` otomatis ≤30 detik setelah webhook valid.
- **US-4** Sebagai orang tua, saya membayar via VA/QRIS dan menerima kuitansi. *AC:* kuitansi PDF, riwayat pembayaran.
- **US-5** Sebagai orang tua, saya meminta penghapusan data anak saya. *AC:* permintaan tercatat, diproses ≤30 hari, jejak audit.

## 6. Kebutuhan Non-Fungsional

- **Performa:** feed dimuat <2 detik di 4G; unggah foto dikompres di klien.
- **Keamanan:** TLS, enkripsi at-rest, RBAC + row-level isolation per tenant, signed URL untuk media anak, verifikasi tanda tangan webhook.
- **Kepatuhan:** UU No. 27/2022 (PDP) — data anak butuh persetujuan orang tua/wali; kebijakan privasi jelas; minimisasi data; hak hapus data. **[Konsultasikan dengan penasihat hukum.]**
- **Ketersediaan:** 99.5% MVP; backup harian, RPO ≤24 jam.
- **Aksesibilitas & Android:** tombol back sistem harus memicu navigasi mundur (pelajaran dari ulasan), dukungan Android 8+.
- **Lokalisasi:** Bahasa Indonesia default, Inggris sekunder.

## 7. Metrik Keberhasilan

WAU/MAU orang tua, % invoice terbayar tepat waktu, waktu rata-rata input absensi, crash-free sessions ≥99.5%, NPS sekolah.

## 8. Risiko

| Risiko | Mitigasi |
|---|---|
| Kebocoran foto/data anak | Signed URL berumur pendek, audit log, pentest sebelum rilis |
| Salah rekonsiliasi pembayaran | Idempotency key, tabel ledger, rekonsiliasi harian |
| Adopsi guru rendah | UX ≤3 tap, pelatihan, mode offline |
| Ketergantungan gateway | Abstraksi `PaymentProvider` |

## 9. Pertanyaan Terbuka

1. Model bisnis: langganan per sekolah atau per siswa? Biaya admin transaksi?
2. Gateway pilihan (Xendit/Midtrans/Duitku) dan skema split/sub-akun yayasan?
3. Apakah WhatsApp Business API dianggarkan?
