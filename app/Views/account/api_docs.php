<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<?php /** @var Config\Pschool $psCfg */ ?>
<div class="stack-lg">
  <div class="row-between">
    <div>
      <h1>REST API v1 — Integrasi Mobile (Flutter / Android / iOS)</h1>
      <p style="font-size:0.875rem;color:var(--neutral-600)">
        Seluruh fitur web menggunakan lapisan layanan yang sama dengan REST API v1 sehingga aplikasi mobile native memiliki isolasi multi-cabang dan aturan keamanan yang identik.
      </p>
    </div>
    <a href="<?= site_url('api/v1/openapi.json') ?>" target="_blank" rel="noopener" class="btn btn-primary">
      <?= icon('code', 18) ?> Buka OpenAPI 3.1 JSON
    </a>
  </div>

  <div class="kpi-grid">
    <div class="kpi-box">
      <div class="kpi-label">Base URL</div>
      <div class="kpi-value" style="font-size:1rem"><code><?= esc(site_url('api/v1')) ?></code></div>
      <div class="kpi-sub">JSON UTF-8 · CORS siap</div>
    </div>
    <div class="kpi-box">
      <div class="kpi-label">Skema Token</div>
      <div class="kpi-value" style="font-size:1rem">Bearer + Refresh</div>
      <div class="kpi-sub">Disimpan SHA-256 di DB</div>
    </div>
    <div class="kpi-box">
      <div class="kpi-label">Batas Unggah Foto</div>
      <div class="kpi-value"><?= number_format($psCfg->imageMaxKb, 0, ',', '.') ?> KB</div>
      <div class="kpi-sub">WebP otomatis bebas EXIF</div>
    </div>
    <div class="kpi-box">
      <div class="kpi-label">Batas Unggah Video</div>
      <div class="kpi-value"><?= number_format($psCfg->videoMaxKb, 0, ',', '.') ?> KB</div>
      <div class="kpi-sub">HTTP 206 Range Streaming</div>
    </div>
  </div>

  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>Metode & Endpoint</th>
          <th>Peran Diizinkan</th>
          <th>Keterangan</th>
        </tr>
      </thead>
      <tbody>
        <tr><td><code>GET /api/v1/health</code></td><td data-label="Peran">Publik</td><td data-label="Keterangan">Cek status server, batas KB media, & tema Hari Nasional aktif</td></tr>
        <tr><td><code>GET /api/v1/theme</code></td><td data-label="Peran">Publik / Bearer</td><td data-label="Keterangan">Palet warna & sapaan tema Hari Nasional (mendukung <code>?date=YYYY-MM-DD</code>)</td></tr>
        <tr><td><code>GET /api/v1/openapi.json</code></td><td data-label="Peran">Publik</td><td data-label="Keterangan">Kontrak OpenAPI 3.1.0 untuk codegen klien mobile</td></tr>
        <tr><td><code>POST /api/v1/auth/login</code></td><td data-label="Peran">Publik</td><td data-label="Keterangan">Login email/HP + kata sandi + pendaftaran <code>fcm_token</code></td></tr>
        <tr><td><code>POST /api/v1/auth/otp/request</code></td><td data-label="Peran">Publik</td><td data-label="Keterangan">Minta kode OTP 6 digit ke email/nomor HP terdaftar</td></tr>
        <tr><td><code>POST /api/v1/auth/otp/verify</code></td><td data-label="Peran">Publik</td><td data-label="Keterangan">Verifikasi kode OTP 6 digit & terbitkan pasangan token</td></tr>
        <tr><td><code>POST /api/v1/auth/refresh</code></td><td data-label="Peran">Publik</td><td data-label="Keterangan">Rotasi <code>refresh_token</code> menjadi pasangan token baru</td></tr>
        <tr><td><code>GET /api/v1/me</code></td><td data-label="Peran">Semua Peran</td><td data-label="Keterangan">Profil aktif, daftar cabang/kelas/anak, & batas unggah</td></tr>
        <tr><td><code>GET /api/v1/dashboard</code></td><td data-label="Peran">Semua Peran</td><td data-label="Keterangan">Ringkasan dasbor sesuai peran (Direktris/Admin/Guru/Wali)</td></tr>
        <tr><td><code>GET /api/v1/branches</code></td><td data-label="Peran">Semua Peran</td><td data-label="Keterangan">Daftar cabang terjangkau (multi-branch)</td></tr>
        <tr><td><code>POST /api/v1/branches</code></td><td data-label="Peran">Direktris</td><td data-label="Keterangan">Tambah cabang baru</td></tr>
        <tr><td><code>GET /api/v1/attendance/{classId}</code></td><td data-label="Peran">Guru, Admin, Direktris</td><td data-label="Keterangan">Lembar absensi kelas per tanggal</td></tr>
        <tr><td><code>POST /api/v1/attendance/{classId}</code></td><td data-label="Peran">Guru, Admin</td><td data-label="Keterangan">Simpan / sinkronisasi offline absensi (<code>client_updated_at</code>)</td></tr>
        <tr><td><code>GET / POST /api/v1/leaves</code></td><td data-label="Peran">Semua / Wali</td><td data-label="Keterangan">Daftar & pengajuan izin/sakit anak</td></tr>
        <tr><td><code>GET / POST /api/v1/feed</code></td><td data-label="Peran">Semua / Guru, Admin, Direktris</td><td data-label="Keterangan">Feed kursor dengan signed URL ≤15 menit & unggah foto/video/PDF</td></tr>
        <tr><td><code>GET / POST / PATCH / DELETE /api/v1/feed/{id}</code></td><td data-label="Peran">Penulis, Admin, Direktris</td><td data-label="Keterangan">Ambil, edit/update (teks, tag siswa, tambah/hapus media), atau hapus posting</td></tr>
        <tr><td><code>GET / POST /api/v1/milestones</code></td><td data-label="Peran">Semua / Guru, Admin</td><td data-label="Keterangan">Daftar & pencatatan capaian perkembangan (milestone) anak</td></tr>
        <tr><td><code>GET / POST /api/v1/threads</code></td><td data-label="Peran">Semua / Wali, Guru, Admin</td><td data-label="Keterangan">Daftar & mulai percakapan dua arah wali–guru per siswa</td></tr>
        <tr><td><code>GET /api/v1/threads/{id}</code></td><td data-label="Peran">Semua Peran Terkait</td><td data-label="Keterangan">Isi percakapan & tandai sudah dibaca</td></tr>
        <tr><td><code>POST /api/v1/threads/{id}/messages</code></td><td data-label="Peran">Wali, Guru, Admin</td><td data-label="Keterangan">Kirim balasan pada percakapan</td></tr>
        <tr><td><code>GET / POST /api/v1/invoices</code></td><td data-label="Peran">Semua / Admin, Direktris</td><td data-label="Keterangan">Daftar tagihan & penerbitan tagihan massal idempoten</td></tr>
        <tr><td><code>POST /api/v1/invoices/{id}/checkout</code></td><td data-label="Peran">Wali</td><td data-label="Keterangan">Buat sesi pembayaran online Midtrans Snap</td></tr>
        <tr><td><code>GET /api/v1/reports/summary</code></td><td data-label="Peran">Admin, Direktris</td><td data-label="Keterangan">Ringkasan rekonsiliasi buku besar (ledger) & kehadiran</td></tr>
        <tr><td><code>GET / PUT /api/v1/preferences</code></td><td data-label="Peran">Semua Peran</td><td data-label="Keterangan">Preferensi kategori push notifikasi per pengguna</td></tr>
        <tr><td><code>POST / DELETE /api/v1/devices</code></td><td data-label="Peran">Semua Peran</td><td data-label="Keterangan">Registrasi & pencabutan token FCM Android/iOS/Web</td></tr>
        <tr><td><code>PATCH /api/v1/students/{id}/photo-consent</code></td><td data-label="Peran">Wali, Admin, Direktris</td><td data-label="Keterangan">Ubah persetujuan publikasi foto/video anak</td></tr>
        <tr><td><code>POST /api/v1/privacy/deletion-requests</code></td><td data-label="Peran">Wali</td><td data-label="Keterangan">Ajukan penghapusan data pribadi anak (UU PDP)</td></tr>
      </tbody>
    </table>
  </div>
</div>
<?= $this->endSection() ?>
