<?php
/**
 * Formulir Publik PDB Online (Pendaftaran Siswa Baru) — tanpa login,
 * otomatis masuk ke pipeline CRM PDB cabang tujuan pada tahap "Lead Masuk".
 *
 * @var array<string, mixed>       $appBrand
 * @var array<string, mixed>       $activeTheme
 * @var list<array<string, mixed>> $branches
 * @var list<string>               $programs
 */
$brand   = $appBrand ?? app_brand();
$tData   = $activeTheme ?? ['active' => false, 'palette_key' => 'default', 'palette' => ['primary_600' => '#2F6F6B', 'primary_700' => '#245855', 'primary_50' => '#EEF6F5', 'accent_500' => '#F2A541']];
$tKey    = $tData['palette_key'] ?? 'default';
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
$pdbSuccess = session()->getFlashdata('pdb_success');
?>
<!DOCTYPE html>
<html lang="id" data-theme="<?= esc($tKey, 'attr') ?>" style="<?= $tVars ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="description" content="Formulir PDB Online — Pendaftaran Siswa Baru <?= esc($brand['app_name'], 'attr') ?>">
  <meta name="theme-color" content="<?= esc($tColor, 'attr') ?>">
  <link rel="manifest" href="<?= site_url('app.webmanifest') ?>">
  <link rel="apple-touch-icon" href="<?= esc($brand['apple_touch_icon_url'], 'attr') ?>">
  <link rel="icon" type="image/png" href="<?= esc($brand['favicon_url'], 'attr') ?>">
  <link rel="shortcut icon" type="image/png" href="<?= esc($brand['favicon_url'], 'attr') ?>">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet" media="print" onload="this.media='all'">
  <noscript><link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet"></noscript>
  <link rel="stylesheet" href="<?= asset('assets/app.css') ?>">
  <title>PDB Online — <?= esc($brand['app_name']) ?></title>
</head>
<body style="display:flex;flex-direction:column;justify-content:center;align-items:center;padding:calc(24px + var(--safe-top)) 16px calc(32px + var(--safe-bottom))">
  <?php if (! empty($tBgUrl)): ?>
    <div class="theme-bg-layer" style="background-image:url('<?= esc($tBgUrl, 'attr') ?>');opacity:<?= $tBgOp ?>" aria-hidden="true"></div>
  <?php endif; ?>

  <main style="width:100%;max-width:640px" class="stack login-shell">
    <div class="row" style="gap:12px;margin-bottom:4px">
      <?php if (! empty($brand['logo_url'])): ?>
        <img src="<?= esc($brand['logo_url'], 'attr') ?>" alt="Logo <?= esc($brand['app_name'], 'attr') ?>" class="brand-logo" style="width:44px;height:44px">
      <?php else: ?>
        <span class="brand-mark" style="width:44px;height:44px;font-size:1rem"><?= esc($brand['initials']) ?></span>
      <?php endif; ?>
      <div style="min-width:0;flex:1">
        <h1 style="font-size:1.375rem">PDB Online — <?= esc($brand['app_name']) ?></h1>
        <p style="font-size:0.875rem;color:var(--neutral-600)">Pendaftaran Siswa Baru Tahun Ajaran 2026/2027</p>
      </div>
    </div>

    <?php if (is_array($pdbSuccess)): ?>
      <section class="surface stack" style="border-color:var(--primary-border)">
        <div class="alert alert--success" role="status">
          Pendaftaran PDB Online berhasil dikirim! Tim Admisi cabang tujuan akan segera menghubungi Ayah/Bunda.
        </div>
        <div class="stack" style="gap:6px;padding:12px;background:var(--primary-50);border-radius:var(--r-sm);font-size:0.875rem">
          <div>Kode Pendaftaran: <strong style="color:var(--primary-600);font-size:1rem"><?= esc((string) ($pdbSuccess['code'] ?? '')) ?></strong></div>
          <div>Nama Calon Siswa: <strong><?= esc((string) ($pdbSuccess['child_name'] ?? '')) ?></strong></div>
          <div>Cabang Tujuan: <strong><?= esc((string) ($pdbSuccess['school_code'] ?? '')) ?> — <?= esc((string) ($pdbSuccess['school_name'] ?? '')) ?></strong></div>
        </div>
        <div class="row" style="gap:8px;flex-wrap:wrap">
          <a href="<?= site_url('pdb-online') ?>" class="btn btn-secondary">Daftarkan Anak Lainnya</a>
          <a href="<?= site_url('login') ?>" class="btn btn-primary">Kembali ke Halaman Masuk</a>
        </div>
      </section>
    <?php else: ?>
      <section class="surface stack">
        <div>
          <h2>Formulir Pendaftaran Siswa Baru</h2>
          <p style="font-size:0.8125rem;color:var(--neutral-600)">
            Isi data calon siswa dan orang tua di bawah ini. Tim Admisi kami akan menghubungi Anda untuk jadwal kunjungan sekolah (*School Tour*) dan informasi biaya.
          </p>
        </div>

        <?php if (session()->getFlashdata('error')): ?>
          <div class="alert alert--danger" role="alert"><?= esc((string) session()->getFlashdata('error')) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= site_url('pdb-online') ?>" class="stack">
          <?= csrf_field() ?>
          <input type="text" name="website_hp" value="" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px;opacity:0" aria-hidden="true">

          <div class="form-grid form-grid-2">
            <div class="field">
              <label for="pdbSchool">Pilih Cabang Sekolah *</label>
              <select id="pdbSchool" name="school_id" class="input" required>
                <option value="">— Pilih Cabang —</option>
                <?php foreach ($branches as $b): ?>
                  <option value="<?= esc($b['id'], 'attr') ?>" <?= old('school_id') === $b['id'] ? 'selected' : '' ?>>
                    <?= esc($b['code']) ?> — <?= esc($b['name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="field">
              <label for="pdbProgram">Program yang Diminati *</label>
              <select id="pdbProgram" name="program_interest" class="input" required>
                <?php foreach ($programs as $prog): ?>
                  <option value="<?= esc($prog, 'attr') ?>" <?= old('program_interest') === $prog ? 'selected' : '' ?>><?= esc($prog) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="field">
              <label for="pdbChildName">Nama Lengkap Anak *</label>
              <input id="pdbChildName" name="child_name" type="text" class="input" required value="<?= esc((string) old('child_name'), 'attr') ?>" placeholder="Contoh: Azzam Alfarizi">
            </div>

            <div class="field">
              <label for="pdbChildNick">Nama Panggilan</label>
              <input id="pdbChildNick" name="child_nickname" type="text" class="input" value="<?= esc((string) old('child_nickname'), 'attr') ?>" placeholder="Contoh: Azzam">
            </div>

            <div class="field">
              <label for="pdbGender">Jenis Kelamin</label>
              <select id="pdbGender" name="child_gender" class="input">
                <option value="">— Pilih —</option>
                <option value="L" <?= old('child_gender') === 'L' ? 'selected' : '' ?>>Laki-laki</option>
                <option value="P" <?= old('child_gender') === 'P' ? 'selected' : '' ?>>Perempuan</option>
              </select>
            </div>

            <div class="field">
              <label for="pdbBirth">Tanggal Lahir Anak</label>
              <input id="pdbBirth" name="child_birth_date" type="date" class="input" value="<?= esc((string) old('child_birth_date'), 'attr') ?>">
            </div>

            <div class="field">
              <label for="pdbParentName">Nama Orang Tua / Wali *</label>
              <input id="pdbParentName" name="parent_name" type="text" class="input" required value="<?= esc((string) old('parent_name'), 'attr') ?>" placeholder="Contoh: Dina Rahmawati">
            </div>

            <div class="field">
              <label for="pdbRelation">Hubungan</label>
              <select id="pdbRelation" name="parent_relation" class="input">
                <option value="Ibu" <?= old('parent_relation', 'Ibu') === 'Ibu' ? 'selected' : '' ?>>Ibu</option>
                <option value="Ayah" <?= old('parent_relation') === 'Ayah' ? 'selected' : '' ?>>Ayah</option>
                <option value="Wali" <?= old('parent_relation') === 'Wali' ? 'selected' : '' ?>>Wali</option>
              </select>
            </div>

            <div class="field">
              <label for="pdbPhone">Nomor WhatsApp Aktif *</label>
              <input id="pdbPhone" name="parent_phone" type="tel" class="input" required value="<?= esc((string) old('parent_phone'), 'attr') ?>" placeholder="0812xxxxxxxx">
            </div>

            <div class="field">
              <label for="pdbEmail">Alamat Email (Opsional)</label>
              <input id="pdbEmail" name="parent_email" type="email" class="input" value="<?= esc((string) old('parent_email'), 'attr') ?>" placeholder="nama@email.com">
            </div>
          </div>

          <div class="field">
            <label for="pdbNotes">Pertanyaan / Jadwal Kunjungan yang Diinginkan</label>
            <textarea id="pdbNotes" name="notes" rows="2" class="input" placeholder="Opsional: misal ingin menjadwalkan kunjungan hari Sabtu pagi..."><?= esc((string) old('notes')) ?></textarea>
          </div>

          <div class="field">
            <label for="pdbCaptchaInput">Verifikasi Keamanan (CAPTCHA) *</label>
            <div class="row" style="gap:8px;align-items:center;flex-wrap:wrap">
              <img id="pdbCaptchaImg" src="<?= esc($captchaUri ?? '', 'attr') ?>" alt="Kode CAPTCHA" width="176" height="48" style="border:1px solid var(--neutral-200);border-radius:6px;background:#F1F5F9;flex-shrink:0">
              <button type="button" class="btn btn-sm btn-secondary" onclick="refreshPdbCaptcha()" title="Ganti soal CAPTCHA" aria-label="Ganti soal CAPTCHA">&#8635; Ganti</button>
              <input id="pdbCaptchaInput" name="captcha" type="text" inputmode="numeric" pattern="[0-9]+" autocomplete="off" required class="input" placeholder="Tulis hasil hitung" style="min-width:130px;flex:1">
            </div>
          </div>

          <button type="submit" class="btn btn-primary btn-block">Kirim Pendaftaran PDB Online</button>
        </form>
        <script>
          function refreshPdbCaptcha() {
            fetch(<?= json_encode(site_url('captcha/refresh?scope=pdb'), JSON_UNESCAPED_SLASHES) ?>)
              .then(function (r) { return r.json(); })
              .then(function (j) {
                if (j && j.ok && j.data_uri) {
                  var img = document.getElementById('pdbCaptchaImg');
                  if (img) img.src = j.data_uri;
                  var inp = document.getElementById('pdbCaptchaInput');
                  if (inp) { inp.value = ''; inp.focus(); }
                }
              }).catch(function () {});
          }
        </script>

        <div class="row-between" style="border-top:1px solid var(--neutral-200);padding-top:10px;font-size:0.8125rem">
          <a href="<?= site_url('login') ?>">&larr; Kembali ke Halaman Masuk</a>
          <a href="<?= site_url('/') ?>">Beranda <?= esc($brand['app_name']) ?></a>
        </div>
      </section>
    <?php endif; ?>
  </main>
  <?= view('partials/live_chat_widget', ['appBrand' => $brand]) ?>
</body>
</html>
