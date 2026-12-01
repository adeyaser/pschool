# Anti-Slop Rules

"Slop" = keluaran generik, berlebihan, atau tanpa pertimbangan yang tampak rapi tetapi tidak berguna. Aturan ini berlaku untuk **kode, UI, dan teks** di proyek ini. Agen (AI) maupun manusia wajib mematuhinya.

## 1. Kode

**Dilarang**
- Abstraksi spekulatif (factory, manager, helper) tanpa ≥2 pemakaian nyata.
- Komentar yang mengulang kode (`// increment i`). Komentar hanya untuk *kenapa*.
- Menelan error: `catch (e) {}` atau `catch` yang hanya `console.log`.
- Tipe `any`, `dynamic`, `as unknown as`, atau `// @ts-ignore` tanpa alasan tertulis.
- Data/fungsi palsu di jalur produksi: `TODO: implement`, mock hardcode, `lorem ipsum`, `sleep()` untuk "simulasi".
- Menambah dependensi untuk hal yang bisa dilakukan <20 baris.
- Mengubah file yang tidak terkait tugas ("sekalian rapikan").
- Menyalin pola yang sama 3x tanpa mengekstrak.
- Nama kabur: `data`, `temp`, `handleStuff`, `utils2`.

**Wajib**
- Validasi input di batas sistem (DTO + skema), bukan di mana-mana.
- Error bertipe dan dapat ditindaklanjuti; log berisi konteks (id, tenant), tanpa data pribadi.
- Operasi uang: integer, transaksi DB, idempotensi, tes.
- Setiap endpoint punya cek otorisasi eksplisit + tes penolakan.
- Perubahan = diff kecil, satu tujuan, dengan tes.

## 2. UI

**Dilarang**
- Gradien ungu-biru, kartu bergaris neon, glassmorphism tanpa alasan.
- Ilustrasi/emoji dekoratif di layar fungsional.
- Semua hal dibungkus kartu dengan bayangan; hierarki dibuat dengan ukuran, spasi, dan berat huruf.
- Placeholder yang berfungsi sebagai label.
- Spinner tanpa konteks, toast untuk error kritis, modal bertumpuk.
- Teks "Welcome to…", "Seamless", "Revolutionary", "Unlock the power of".
- Data dummy seragam ("John Doe", "Lorem", gambar stok kucing).

**Wajib**
- Pakai token dari `design.md`; tidak ada warna/ukuran ad-hoc.
- Semua keadaan: loading, kosong, error, offline, sukses.
- Isi nyata: nama Indonesia realistis, nominal rupiah wajar, tanggal format lokal (`5 Mar 2027`, `Rp 450.000`).
- Uji pada layar 360dp dan font scaling 130%.

## 3. Teks & Dokumentasi

**Dilarang**
- Pembuka basa-basi, penutup merangkum ulang, klaim tanpa bukti ("sangat andal", "terbaik di kelasnya").
- Daftar poin panjang tanpa prioritas.
- Mengarang angka, fitur kompetitor, atau sitasi. Tandai tebakan sebagai **[Asumsi]**.
- Em dash berlebihan, kalimat tiga serangkai otomatis, kata pengisi ("pada dasarnya", "perlu dicatat bahwa").

**Wajib**
- Kalimat pertama berisi inti. Satu ide per paragraf.
- Istilah konsisten (satu kata untuk satu konsep: "wali", bukan campur "orang tua/ortu/parent").
- Sebutkan keterbatasan dan hal yang belum diketahui secara terbuka.

## 4. Pemeriksaan Mandiri (sebelum menyerahkan pekerjaan)

- [ ] Apakah setiap baris/elemen ada alasan keberadaannya?
- [ ] Apakah saya menjalankan tes/lint dan melihat hasilnya, bukan mengira?
- [ ] Apakah ada hal yang saya karang? Tandai atau hapus.
- [ ] Apakah diff memuat perubahan di luar lingkup?
- [ ] Apakah keadaan error/offline/kosong ditangani?
- [ ] Apakah ada data anak/pembayaran yang bocor ke log atau URL publik?
- [ ] Dapatkah orang lain memahami perubahan ini tanpa bertanya?

## 5. Tindakan Jika Ragu
Tanyakan satu pertanyaan spesifik atau pilih opsi paling sederhana yang dapat dibalik, dan catat asumsinya di PR. Jangan menutupi ketidakpastian dengan kode yang tampak yakin.
