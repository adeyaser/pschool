<?php $brand = app_brand(); ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <link rel="icon" type="image/png" href="<?= esc($brand['favicon_url'], 'attr') ?>">
  <link rel="shortcut icon" type="image/png" href="<?= esc($brand['favicon_url'], 'attr') ?>">
  <link rel="stylesheet" href="<?= asset('assets/app.css') ?>">
  <title>Akses Dibatasi — <?= esc($brand['app_name']) ?></title>
</head>
<body style="display:flex;align-items:center;justify-content:center;padding:24px">
  <main class="surface stack" style="max-width:420px;width:100%">
    <h1>Halaman ini tidak tersedia untuk peran Anda</h1>
    <p style="color:var(--neutral-600)">Demi keamanan data siswa dan keuangan cabang, setiap halaman dibatasi sesuai peran akun.</p>
    <a href="<?= site_url('dashboard') ?>" class="btn btn-primary btn-block">Kembali ke Beranda</a>
  </main>
</body>
</html>
