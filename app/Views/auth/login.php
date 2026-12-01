<?php
$brand  = $appBrand ?? app_brand();
$tData  = $activeTheme ?? ['active' => false, 'palette_key' => 'default', 'palette' => ['primary_600' => '#2F6F6B', 'primary_700' => '#245855', 'primary_50' => '#EEF6F5', 'accent_500' => '#F2A541', 'stripe' => '']];
$tKey   = $tData['palette_key'] ?? 'default';
$tPal    = $tData['palette'] ?? [];
$tColor  = $tPal['primary_600'] ?? '#2F6F6B';
$tP700   = $tPal['primary_700'] ?? '#245855';
$tP50    = $tPal['primary_50'] ?? '#EEF6F5';
$tAcc    = $tPal['accent_500'] ?? '#F2A541';
$tTxtPri = $tPal['text_primary'] ?? '#1C2226';
$tTxtSec = $tPal['text_secondary'] ?? '#5B666B';
$tOnPri  = $tPal['text_on_primary'] ?? '#FFFFFF';
$tBgUrl  = $tData['bg_image_url'] ?? null;
$tBgOp   = number_format(min(0.45, max(0.05, ((int) ($tData['bg_opacity'] ?? 22)) / 100)), 2, '.', '');
$tVars   = sprintf(
    '--primary-600:%s;--primary-700:%s;--primary-50:%s;--accent-500:%s;--neutral-900:%s;--neutral-600:%s;--on-primary:%s;--primary-border:color-mix(in srgb, %s 24%%, #FFFFFF);',
    esc($tColor, 'attr'),
    esc($tP700, 'attr'),
    esc($tP50, 'attr'),
    esc($tAcc, 'attr'),
    esc($tTxtPri, 'attr'),
    esc($tTxtSec, 'attr'),
    esc($tOnPri, 'attr'),
    esc($tColor, 'attr')
);
?>
<!DOCTYPE html>
<html lang="id" data-theme="<?= esc($tKey, 'attr') ?>" style="<?= $tVars ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="description" content="Masuk ke portal <?= esc($brand['app_name'], 'attr') ?> — <?= esc($brand['app_tagline'], 'attr') ?>">
  <meta name="robots" content="noindex, nofollow">
  <meta name="theme-color" content="<?= esc($tColor, 'attr') ?>">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-title" content="<?= esc($brand['app_short_name'], 'attr') ?>">
  <link rel="manifest" href="<?= site_url('app.webmanifest') ?>">
  <link rel="apple-touch-icon" href="<?= esc($brand['apple_touch_icon_url'], 'attr') ?>">
  <link rel="icon" type="image/png" href="<?= esc($brand['favicon_url'], 'attr') ?>">
  <link rel="shortcut icon" type="image/png" href="<?= esc($brand['favicon_url'], 'attr') ?>">
  <link rel="icon" type="image/png" sizes="192x192" href="<?= esc($brand['icon_192_url'], 'attr') ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
  <noscript><link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet"></noscript>
  <link rel="stylesheet" href="<?= asset('assets/app.css') ?>">
  <title>Masuk — <?= esc($brand['app_name']) ?></title>
</head>
<body style="display:flex;flex-direction:column;justify-content:center;align-items:center;padding:calc(24px + var(--safe-top)) 16px calc(24px + var(--safe-bottom))">
  <?php if (! empty($tBgUrl)): ?>
    <div class="theme-bg-layer" style="background-image:url('<?= esc($tBgUrl, 'attr') ?>');opacity:<?= $tBgOp ?>" aria-hidden="true"></div>
  <?php endif; ?>
  <main style="width:100%;max-width:440px" class="stack login-shell">
    <div class="row" style="gap:12px;margin-bottom:4px">
      <?php if (! empty($brand['logo_url'])): ?>
        <img src="<?= esc($brand['logo_url'], 'attr') ?>" alt="Logo <?= esc($brand['app_name'], 'attr') ?>" class="brand-logo" style="width:44px;height:44px">
      <?php else: ?>
        <span class="brand-mark" style="width:44px;height:44px;font-size:1rem"><?= esc($brand['initials']) ?></span>
      <?php endif; ?>
      <div style="min-width:0;flex:1">
        <h1 style="font-size:1.375rem"><?= esc($brand['app_name']) ?></h1>
        <p style="font-size:0.875rem;color:var(--neutral-600)"><?= esc($brand['app_tagline']) ?></p>
      </div>
    </div>

    <?php if (! empty($tData['active']) && ! empty($tData['event'])): ?>
      <div class="alert alert--info" style="background:var(--primary-50);border-color:var(--primary-border);color:var(--neutral-900)">
        <div>
          <strong style="color:var(--primary-600)"><?= esc($tData['event']['name']) ?></strong><br>
          <span style="font-size:0.8125rem;color:var(--neutral-600)"><?= esc($tData['event']['greeting']) ?></span>
        </div>
      </div>
    <?php endif; ?>

    <section class="surface stack">
      <h2>Masuk ke Akun Anda</h2>

      <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert--danger" role="alert"><?= esc((string) session()->getFlashdata('error')) ?></div>
      <?php endif; ?>
      <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert--success" role="status"><?= esc((string) session()->getFlashdata('success')) ?></div>
      <?php endif; ?>

      <form method="post" action="<?= site_url('login') ?>" class="stack">
        <?= csrf_field() ?>
        <div class="field">
          <label for="loginInput">Email atau Nomor HP</label>
          <input
            id="loginInput"
            name="login"
            type="text"
            autocomplete="username"
            required
            class="input"
            value="<?= esc((string) old('login'), 'attr') ?>">
          <span class="field-hint">Contoh: budi.santoso@gmail.com atau 08128000101</span>
        </div>

        <div class="field">
          <label for="passwordInput">Kata Sandi</label>
          <div style="position:relative;display:flex;align-items:center">
            <input
              id="passwordInput"
              name="password"
              type="password"
              autocomplete="current-password"
              required
              class="input"
              style="padding-right:44px">
            <button
              type="button"
              id="togglePasswordBtn"
              aria-label="Tampilkan kata sandi"
              aria-pressed="false"
              title="Tampilkan / sembunyikan kata sandi"
              style="position:absolute;right:6px;width:34px;height:34px;border:none;background:transparent;color:var(--neutral-600);cursor:pointer;display:inline-flex;align-items:center;justify-content:center;border-radius:6px">
              <svg id="eyeOpenIcon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
              <svg id="eyeOffIcon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="display:none" aria-hidden="true"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
            </button>
          </div>
        </div>

        <div class="field">
          <label for="loginCaptchaInput">Verifikasi Keamanan (CAPTCHA)</label>
          <div class="row" style="gap:8px;align-items:center">
            <img id="loginCaptchaImg" src="<?= esc($captchaUri ?? '', 'attr') ?>" alt="Kode CAPTCHA" width="176" height="48" style="border:1px solid var(--neutral-200);border-radius:6px;background:#F1F5F9;flex-shrink:0">
            <button type="button" class="btn btn-sm btn-secondary" onclick="refreshCaptcha('login','loginCaptchaImg','loginCaptchaInput')" title="Ganti soal CAPTCHA" aria-label="Ganti soal CAPTCHA">&#8635;</button>
            <input id="loginCaptchaInput" name="captcha" type="text" inputmode="numeric" pattern="[0-9]+" autocomplete="off" required class="input" placeholder="Hasil" style="min-width:80px;flex:1">
          </div>
        </div>

        <button type="submit" class="btn btn-primary btn-block">Masuk</button>
      </form>
      <script>
        (function () {
          var pwd = document.getElementById('passwordInput');
          var btn = document.getElementById('togglePasswordBtn');
          var eyeOpen = document.getElementById('eyeOpenIcon');
          var eyeOff  = document.getElementById('eyeOffIcon');
          if (pwd && btn) {
            btn.addEventListener('click', function () {
              var showing = pwd.type === 'text';
              pwd.type = showing ? 'password' : 'text';
              btn.setAttribute('aria-pressed', showing ? 'false' : 'true');
              btn.setAttribute('aria-label', showing ? 'Tampilkan kata sandi' : 'Sembunyikan kata sandi');
              if (eyeOpen) eyeOpen.style.display = showing ? '' : 'none';
              if (eyeOff)  eyeOff.style.display  = showing ? 'none' : '';
            });
          }
        })();
        function refreshCaptcha(scope, imgId, inputId) {
          fetch(<?= json_encode(site_url('captcha/refresh'), JSON_UNESCAPED_SLASHES) ?> + '?scope=' + encodeURIComponent(scope))
            .then(function (r) { return r.json(); })
            .then(function (j) {
              if (j && j.ok && j.data_uri) {
                var img = document.getElementById(imgId);
                if (img) img.src = j.data_uri;
                var inp = document.getElementById(inputId);
                if (inp) { inp.value = ''; inp.focus(); }
              }
            }).catch(function () {});
        }
      </script>

      <div style="border-top:1px solid var(--neutral-200);padding-top:12px" class="stack">
        <div style="text-align:center;font-size:0.8125rem;color:var(--neutral-600)">
          Belum terdaftar sebagai wali murid?
        </div>
        <a href="<?= site_url('pdb-online') ?>" class="btn btn-secondary btn-block" style="border-color:var(--primary-600);color:var(--primary-600);font-weight:700">
          PDB Online — Pendaftaran Siswa Baru
        </a>
      </div>

      <div style="text-align:center;border-top:1px solid var(--neutral-200);padding-top:10px;font-size:0.8125rem">
        <a href="<?= site_url('/') ?>">&larr; Kembali ke Beranda <?= esc($brand['app_name']) ?></a>
      </div>
    </section>

    <?php if (ENVIRONMENT === 'development'): ?>
      <section class="surface stack" style="font-size:0.8125rem">
        <div style="font-weight:700;color:var(--neutral-900)">Akun Uji Multi-Cabang (Kata sandi: <code>Pschool2026!</code>)</div>
        <div class="divide-list">
          <div class="row-between">
            <span><strong>Direktris (3 Cabang)</strong><br><span style="color:var(--neutral-600)">direktris@tunascendekia.sch.id</span></span>
            <button type="button" class="btn btn-sm btn-secondary" onclick="fillDemo('direktris@tunascendekia.sch.id')">Isi</button>
          </div>
          <div class="row-between">
            <span><strong>Admin Kebayoran</strong><br><span style="color:var(--neutral-600)">admin.kbt@tunascendekia.sch.id</span></span>
            <button type="button" class="btn btn-sm btn-secondary" onclick="fillDemo('admin.kbt@tunascendekia.sch.id')">Isi</button>
          </div>
          <div class="row-between">
            <span><strong>Admin BSD</strong><br><span style="color:var(--neutral-600)">admin.bsd@tunascendekia.sch.id</span></span>
            <button type="button" class="btn btn-sm btn-secondary" onclick="fillDemo('admin.bsd@tunascendekia.sch.id')">Isi</button>
          </div>
          <div class="row-between">
            <span><strong>Guru TK A Bintang</strong><br><span style="color:var(--neutral-600)">guru.bintang@tunascendekia.sch.id</span></span>
            <button type="button" class="btn btn-sm btn-secondary" onclick="fillDemo('guru.bintang@tunascendekia.sch.id')">Isi</button>
          </div>
          <div class="row-between">
            <span><strong>Wali (2 Anak: Arjuna & Kirana)</strong><br><span style="color:var(--neutral-600)">budi.santoso@gmail.com</span></span>
            <button type="button" class="btn btn-sm btn-secondary" onclick="fillDemo('budi.santoso@gmail.com')">Isi</button>
          </div>
        </div>
      </section>
      <script>
        function fillDemo(email) {
          document.getElementById('loginInput').value = email;
          document.getElementById('passwordInput').value = 'Pschool2026!';
        }
      </script>
    <?php endif; ?>
  </main>

  <script>
    window.PSCHOOL = { swUrl: <?= json_encode(base_url('sw.js')) ?>, offlineUrl: <?= json_encode(site_url('offline')) ?> };
  </script>
  <script src="<?= asset('assets/app.js') ?>" defer></script>
  <?= view('partials/live_chat_widget', ['appBrand' => $brand]) ?>
  <?= view('partials/pwa_install_banner', ['appBrand' => $brand]) ?>
</body>
</html>
