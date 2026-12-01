# Design Guidelines

Produk dipakai orang tua yang lelah dan guru yang sibuk, di Android kelas menengah ke bawah. Desain harus **tenang, jelas, hangat**, bukan ramai atau "lucu berlebihan".

## 1. Prinsip
1. **Tugas utama ≤3 tap** — absensi, lihat feed, bayar.
2. **Jelas sebelum cantik** — status (lunas/jatuh tempo/hadir) terbaca sekilas.
3. **Hangat tapi profesional** — ini data anak dan uang keluarga.
4. **Kerja di kondisi buruk** — sinyal lemah, layar kecil, satu tangan.
5. **Privasi terlihat** — tampilkan siapa yang bisa melihat sebuah posting.

## 2. Design Tokens

### Warna
| Token | Nilai | Pemakaian |
|---|---|---|
| `primary-600` | `#2F6F6B` | Aksi utama, tab aktif |
| `primary-50` | `#EEF6F5` | Latar tersier |
| `accent-500` | `#F2A541` | Sorotan hangat (terbatas) |
| `neutral-900` | `#1C2226` | Teks utama |
| `neutral-600` | `#5B666B` | Teks sekunder |
| `neutral-100` | `#F4F6F6` | Latar layar |
| `success-600` | `#2E8B57` | Lunas, hadir |
| `warning-600` | `#B7791F` | Segera jatuh tempo, izin |
| `danger-600` | `#C0392B` | Terlambat, alpa, error |

Kontras teks ≥4.5:1. Status **tidak boleh hanya warna**; selalu sertakan ikon + label.

### Tipografi
- Font: **Plus Jakarta Sans** (fallback: Roboto, system-ui).
- Skala: 12 / 14 / 16 (body) / 20 / 24 / 32. Line height 1.4–1.5.
- Minimal body 16sp. Dukung font scaling sistem sampai 130%.

### Spasi & Bentuk
- Grid 4pt: 4, 8, 12, 16, 24, 32.
- Radius: 8 (input/tombol), 12 (kartu), 999 (chip).
- Elevasi: maksimal 2 level. Pakai border 1px `neutral-200` sebelum bayangan.
- Target sentuh ≥48×48dp.

## 3. Komponen Inti
Tombol (primary/secondary/text/destructive), input + helper error, kartu feed, avatar anak, chip status, daftar absensi (swipe/segmented), kartu invoice, bottom sheet pembayaran, empty state, skeleton loader, snackbar, dialog konfirmasi.

## 4. Pola Layar Utama

**Orang tua** — Bottom nav: *Beranda · Aktivitas · Tagihan · Profil*
- Beranda: pemilih anak (jika >1), status hari ini (hadir/belum), tagihan jatuh tempo, aktivitas terbaru.
- Tagihan: daftar per status; tombol "Bayar" tetap terlihat; kuitansi setelah lunas.

**Guru** — Bottom nav: *Kelas · Absensi · Posting · Profil*
- Absensi: semua anak default "hadir"; ubah hanya yang berbeda; tombol Simpan melayang.
- Posting: kamera/galeri → pilih anak (multi) → tulis singkat → kirim; antrean unggah terlihat.

**Admin/Yayasan (web)** — Tabel padat dengan filter, ekspor, dan ringkasan keuangan.

## 5. Keadaan Sistem
- **Loading:** skeleton, bukan spinner kosong.
- **Kosong:** jelaskan kenapa kosong + satu aksi berikutnya.
- **Error:** bahasa manusia + cara memperbaiki + tombol coba lagi.
- **Offline:** banner "Mode offline – data akan tersinkron"; aksi guru tetap jalan.
- **Back sistem Android:** selalu navigasi mundur; di root, konfirmasi keluar, jangan menutup app tiba-tiba.

## 6. Aksesibilitas
Label semantik untuk pembaca layar, urutan fokus logis, tidak bergantung warna, animasi dapat dimatikan (respect reduce motion), teks alternatif otomatis untuk foto ("Foto aktivitas, 3 anak").

## 7. Tone of Voice (Bahasa Indonesia)
- Ramah, singkat, aktif: "Tagihan Maret jatuh tempo 5 Maret" bukan "Mohon segera melakukan pembayaran".
- Panggil pengguna dengan "Anda" atau nama; konsisten.
- Tidak menakut-nakuti soal tagihan; tidak memakai emoji di pesan keuangan.

## 8. Privasi di UI
- Ikon gembok + label audiens di setiap posting ("Hanya wali Budi & Sari").
- Foto anak tanpa `photo_consent` tidak boleh ditandai/di-share; UI memblokir pilihan.
- Tidak ada tombol simpan/bagikan keluar app untuk media tanpa izin.
