<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<?php
/**
 * Halaman Pengelolaan Penuh Tema & Kalender Hari Nasional (/themes):
 *  1. Edit & Tambah Palet Tema (warna HEX + color picker live, motif SVG, gambar latar WebP <= 400 KB, ketebalan latar, reset bawaan)
 *  2. Mode Aktivasi Tema (Otomatis Kalender / Paksa Aktif / Nonaktif)
 *  3. Edit, Pratinjau, Tambah, & Hapus Jadwal Hari Nasional (tersedia penuh untuk Admin maupun Direktris)
 *
 * @var list<array<string, mixed>>                   $nationalDays
 * @var array<string, mixed>                         $override
 * @var array<string, array<string, mixed>>          $palettes
 * @var array<string, string>                        $motifs
 * @var ?string                                      $editPaletteSlug
 * @var ?string                                      $editDayId
 * @var list<array<string, mixed>>                   $branches
 * @var ?string                                      $branchId
 * @var Config\Pschool                               $psCfg
 */

$editingPalette = null;
$isNewPalette   = $editPaletteSlug === '__new';
if (! $isNewPalette && $editPaletteSlug !== null && isset($palettes[$editPaletteSlug])) {
    $editingPalette = $palettes[$editPaletteSlug];
}

$editingDay = null;
if ($editDayId !== null) {
    foreach ($nationalDays as $item) {
        if ($item['id'] === $editDayId) {
            $editingDay = $item;
            break;
        }
    }
}
?>
<div class="stack-lg">
  <div class="row-between">
    <div>
      <h1>Tema Template Sesuai Hari Nasional</h1>
      <p style="font-size:0.875rem;color:var(--neutral-600)">
        Ubah warna palet, gambar latar WebP, mode aktivasi, maupun jadwal & sapaan Hari Nasional.
      </p>
    </div>

    <div class="row" style="gap:8px">
      <a href="<?= site_url('themes?edit_palette=__new#editor-palet') ?>" class="btn btn-sm btn-primary"><?= icon('plus', 16) ?> Buat Palet Tema Baru</a>
      <?php if (session('preview_theme') !== null): ?>
        <a href="<?= site_url('themes?preview_theme=clear') ?>" class="btn btn-sm btn-secondary">Akhiri Pratinjau</a>
      <?php endif; ?>
    </div>
  </div>

  <!-- 1. Katalog Palet Tema (Seluruhnya Memiliki Tombol Edit & Pratinjau) -->
  <section class="stack">
    <div class="row-between">
      <h2>Daftar Palet Tema & Gambar Latar</h2>
      <span style="font-size:0.8125rem;color:var(--neutral-600)">Klik <strong>Edit Tema</strong> untuk mengubah warna & gambar latar</span>
    </div>

    <div class="kpi-grid" style="grid-template-columns:repeat(auto-fit,minmax(215px,1fr))">
      <?php foreach ($palettes as $slug => $pal): ?>
        <div class="kpi-box stack" style="gap:8px;border-top:4px solid <?= esc($pal['primary_600'], 'attr') ?>;justify-content:space-between">
          <div>
            <?php if (! empty($pal['bg_asset'])): ?>
              <img
                src="<?= asset($pal['bg_asset']) ?>"
                alt="Latar <?= esc($pal['label'], 'attr') ?>"
                loading="lazy"
                decoding="async"
                width="320"
                height="200"
                style="width:100%;height:78px;object-fit:cover;border-radius:6px;border:1px solid var(--neutral-200);margin-bottom:8px">
            <?php else: ?>
              <div style="width:100%;height:78px;border-radius:6px;border:1px dashed var(--neutral-300);background:<?= esc($pal['primary_50'], 'attr') ?>;display:flex;align-items:center;justify-content:center;font-size:0.75rem;color:var(--neutral-600);margin-bottom:8px">
                Tanpa gambar latar
              </div>
            <?php endif; ?>

            <div class="row" style="gap:6px;margin-bottom:4px">
              <span style="width:18px;height:18px;border-radius:4px;background:<?= esc($pal['primary_600'], 'attr') ?>" title="Warna Utama"></span>
              <span style="width:18px;height:18px;border-radius:4px;background:<?= esc($pal['accent_500'], 'attr') ?>" title="Warna Aksen"></span>
              <span style="width:18px;height:18px;border-radius:4px;background:<?= esc($pal['primary_50'], 'attr') ?>;border:1px solid var(--neutral-300)" title="Latar Lembut"></span>
              <span style="padding:1px 6px;border-radius:4px;background:#FFFFFF;border:1px solid var(--neutral-200);color:<?= esc($pal['text_primary'] ?? '#1C2226', 'attr') ?>;font-size:0.75rem;font-weight:700" title="Warna Font Utama">Aa</span>
              <span style="padding:1px 6px;border-radius:4px;background:<?= esc($pal['primary_600'], 'attr') ?>;color:<?= esc($pal['text_on_primary'] ?? '#FFFFFF', 'attr') ?>;font-size:0.75rem;font-weight:700" title="Warna Font Tombol">Aa</span>
            </div>

            <div class="row-between" style="gap:6px">
              <div style="font-weight:700;font-size:0.9375rem;color:<?= esc($pal['text_primary'] ?? '#1C2226', 'attr') ?>"><?= esc($pal['label']) ?></div>
              <?php if (($defaultPaletteSlug ?? 'default') === $slug): ?>
                <span class="chip chip--success" style="font-size:0.6875rem">✓ Tema Default</span>
              <?php endif; ?>
            </div>
            <div style="font-size:0.75rem;color:<?= esc($pal['text_secondary'] ?? '#5B666B', 'attr') ?>">
              Font <code><?= esc($pal['text_primary'] ?? '#1C2226') ?></code> · Opasitas <?= (int) $pal['bg_opacity'] ?>%
            </div>
          </div>

          <div class="row" style="gap:6px;padding-top:4px;flex-wrap:wrap">
            <a href="<?= site_url('themes?edit_palette=' . urlencode($slug) . '#editor-palet') ?>" class="btn btn-sm btn-primary" style="flex:1">Edit Tema</a>
            <a href="<?= site_url('themes?preview_theme=' . urlencode($slug === 'default' ? 'default' : 'palette:' . $slug)) ?>" class="btn btn-sm btn-secondary">Pratinjau</a>
            <?php if (($defaultPaletteSlug ?? 'default') !== $slug): ?>
              <form method="post" action="<?= site_url('themes/palettes/' . urlencode($slug) . '/default') ?>" style="margin:0;width:100%">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-sm btn-secondary btn-block">Jadikan Tema Default</button>
              </form>
            <?php endif; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- Panel Editor Palet Tema (Muncul saat klik "Edit Tema" atau "+ Buat Palet Tema Baru") -->
  <?php if ($isNewPalette || $editingPalette !== null): ?>
    <?php
      $pForm = $editingPalette ?? [
          'slug'            => '',
          'label'           => '',
          'motif'           => 'flag',
          'primary_600'     => '#2F6F6B',
          'primary_700'     => '#245855',
          'primary_50'      => '#EEF6F5',
          'accent_500'      => '#F2A541',
          'text_primary'    => '#1C2226',
          'text_secondary'  => '#5B666B',
          'text_on_primary' => '#FFFFFF',
          'bg_asset'        => '',
          'bg_opacity'      => 22,
          'is_builtin'      => false,
      ];
      $pAction = $isNewPalette
          ? site_url('themes/palettes')
          : site_url('themes/palettes/' . urlencode($pForm['slug']));
    ?>
    <section id="editor-palet" class="surface stack" style="border:2px solid var(--primary-600)">
      <div class="row-between">
        <h2><?= $isNewPalette ? 'Buat Palet Tema Baru' : 'Edit Palet Tema: ' . esc($pForm['label']) ?></h2>
        <a href="<?= site_url('themes') ?>" class="btn btn-sm btn-secondary">Tutup Editor</a>
      </div>

      <form method="post" action="<?= $pAction ?>" enctype="multipart/form-data" class="stack" id="paletteEditForm">
        <?= csrf_field() ?>

        <div class="form-grid form-grid-2">
          <div class="field">
            <label for="palLabel">Nama Palet Tema</label>
            <input id="palLabel" type="text" name="label" maxlength="100" required value="<?= esc($pForm['label'], 'attr') ?>" class="input">
          </div>
          <div class="field">
            <label for="palMotif">Emblem SVG pada Kartu Sapaan</label>
            <select id="palMotif" name="motif" class="input">
              <?php foreach ($motifs as $mk => $ml): ?>
                <option value="<?= esc($mk, 'attr') ?>" <?= $pForm['motif'] === $mk ? 'selected' : '' ?>><?= esc($ml) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-grid" style="grid-template-columns:repeat(auto-fit,minmax(190px,1fr))">
          <?php
            $colorFields = [
                ['name' => 'primary_600', 'label' => 'Warna Utama (Tombol & Tab)', 'val' => $pForm['primary_600']],
                ['name' => 'primary_700', 'label' => 'Warna Tekan / Hover',        'val' => $pForm['primary_700']],
                ['name' => 'primary_50',  'label' => 'Warna Latar Kartu Lembut',   'val' => $pForm['primary_50']],
                ['name' => 'accent_500',  'label' => 'Warna Aksen Sorotan',        'val' => $pForm['accent_500']],
            ];
            foreach ($colorFields as $cf):
          ?>
            <div class="field">
              <label for="clr_<?= $cf['name'] ?>"><?= esc($cf['label']) ?></label>
              <div class="row" style="gap:8px;flex-wrap:nowrap">
                <input
                  type="color"
                  value="<?= esc($cf['val'], 'attr') ?>"
                  aria-label="Pemilih <?= esc($cf['label'], 'attr') ?>"
                  style="width:52px;height:44px;padding:4px;border:1px solid var(--neutral-300);border-radius:5px;background:#FFF;cursor:pointer"
                  oninput="this.nextElementSibling.value = this.value.toUpperCase(); updateLivePalettePreview()">
                <input
                  id="clr_<?= $cf['name'] ?>"
                  type="text"
                  name="<?= $cf['name'] ?>"
                  value="<?= esc($cf['val'], 'attr') ?>"
                  maxlength="7"
                  pattern="^#[0-9A-Fa-f]{6}$"
                  required
                  class="input"
                  oninput="if(/^#[0-9A-Fa-f]{6}$/.test(this.value)){this.previousElementSibling.value = this.value; updateLivePalettePreview();}">
              </div>
            </div>
          <?php endforeach; ?>
        </div>

        <!-- Pengaturan Warna Font (Utama, Sekunder, & Teks Tombol) -->
        <div class="stack" style="gap:8px;border-top:1px solid var(--neutral-200);padding-top:12px">
          <div style="font-weight:700;font-size:0.875rem">Pengaturan Warna Font</div>
          <div class="form-grid form-grid-3">
            <?php
              $fontColorFields = [
                  ['name' => 'text_primary',    'label' => 'Warna Font Utama (Judul & Isi)',     'val' => $pForm['text_primary'] ?? '#1C2226'],
                  ['name' => 'text_secondary',  'label' => 'Warna Font Sekunder (Keterangan)',   'val' => $pForm['text_secondary'] ?? '#5B666B'],
                  ['name' => 'text_on_primary', 'label' => 'Warna Font di Atas Tombol Utama',    'val' => $pForm['text_on_primary'] ?? '#FFFFFF'],
              ];
              foreach ($fontColorFields as $fcf):
            ?>
              <div class="field">
                <label for="clr_<?= $fcf['name'] ?>"><?= esc($fcf['label']) ?></label>
                <div class="row" style="gap:8px;flex-wrap:nowrap">
                  <input
                    type="color"
                    value="<?= esc($fcf['val'], 'attr') ?>"
                    aria-label="Pemilih <?= esc($fcf['label'], 'attr') ?>"
                    style="width:52px;height:44px;padding:4px;border:1px solid var(--neutral-300);border-radius:5px;background:#FFF;cursor:pointer"
                    oninput="this.nextElementSibling.value = this.value.toUpperCase(); updateLivePalettePreview()">
                  <input
                    id="clr_<?= $fcf['name'] ?>"
                    type="text"
                    name="<?= $fcf['name'] ?>"
                    value="<?= esc($fcf['val'], 'attr') ?>"
                    maxlength="7"
                    pattern="^#[0-9A-Fa-f]{6}$"
                    required
                    class="input"
                    oninput="if(/^#[0-9A-Fa-f]{6}$/.test(this.value)){this.previousElementSibling.value = this.value; updateLivePalettePreview();}">
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        </div>

        <!-- Pratinjau Langsung Kombinasi Warna & Rasio Kontras Font -->
        <div id="livePaletteBox" style="background:<?= esc($pForm['primary_50'], 'attr') ?>;border:1px solid <?= esc($pForm['primary_600'], 'attr') ?>;border-radius:6px;padding:14px 16px" class="row-between">
          <div>
            <strong id="livePaletteTitle" style="color:<?= esc($pForm['text_primary'] ?? '#1C2226', 'attr') ?>;font-size:1.0625rem">Contoh Judul & Warna Font Utama</strong>
            <div id="livePaletteSub" style="font-size:0.875rem;color:<?= esc($pForm['text_secondary'] ?? '#5B666B', 'attr') ?>">Contoh teks keterangan sekunder pada kartu & tabel.</div>
            <div id="liveContrastInfo" style="font-size:0.75rem;font-weight:600;margin-top:4px;color:var(--success-600)">Kontras teks terjaga (WCAG AA ≥ 4.5:1)</div>
          </div>
          <span id="livePaletteBtn" class="btn btn-sm" style="background:<?= esc($pForm['primary_600'], 'attr') ?>;color:<?= esc($pForm['text_on_primary'] ?? '#FFFFFF', 'attr') ?>;pointer-events:none">Contoh Tombol Utama</span>
        </div>

        <div class="form-grid form-grid-2">
          <div class="field">
            <label for="palBgFile">Gambar Latar Default Palet Ini (JPG/PNG/WebP ≤ <?= (int) $psCfg->themeBgMaxKb ?> KB)</label>
            <input id="palBgFile" type="file" name="bg_image" accept="image/jpeg,image/png,image/webp" class="input" style="padding:8px">
            <span class="field-hint">
              <?= ! empty($pForm['bg_asset']) ? 'Saat ini: ' . esc($pForm['bg_asset']) : 'Belum ada gambar latar pada palet ini.' ?>
            </span>
          </div>
          <div class="field">
            <label for="palBgOp">Ketebalan Gambar Latar (5% – 45%)</label>
            <input id="palBgOp" type="number" name="bg_opacity" min="5" max="45" value="<?= (int) $pForm['bg_opacity'] ?>" class="input">
          </div>
        </div>

        <?php if (! empty($pForm['bg_asset'])): ?>
          <label class="row" style="gap:8px;font-size:0.875rem">
            <input type="checkbox" name="remove_bg" value="1">
            <span><?= $pForm['is_builtin'] ? 'Kembalikan gambar latar ke ilustrasi bawaan pabrik' : 'Hapus gambar latar dari palet ini' ?></span>
          </label>
        <?php endif; ?>

        <div class="row-between">
          <button type="submit" class="btn btn-primary"><?= icon('check', 18) ?> Simpan Palet Tema</button>
        </div>
      </form>

      <?php if (! $isNewPalette): ?>
        <form method="post" action="<?= site_url('themes/palettes/' . urlencode($pForm['slug']) . '/reset') ?>"
              data-confirm="<?= $pForm['is_builtin'] ? 'Kembalikan warna & gambar latar palet ini ke pengaturan awal?' : 'Hapus palet tema tambahan ini?' ?>"
              style="border-top:1px solid var(--neutral-200);padding-top:12px">
          <?= csrf_field() ?>
          <button type="submit" class="btn btn-sm <?= $pForm['is_builtin'] ? 'btn-secondary' : 'btn-danger' ?>">
            <?= $pForm['is_builtin'] ? 'Reset ke Warna & Latar Bawaan' : 'Hapus Palet Tema Ini' ?>
          </button>
        </form>
      <?php endif; ?>
    </section>
  <?php endif; ?>

  <!-- 2. Pengaturan Mode Otomatis / Paksa / Nonaktif -->
  <section class="surface stack">
    <div class="row-between">
      <h2>Mode Aktivasi Tema</h2>
      <?php if (can('owner') && $branches !== []): ?>
        <form method="get" action="<?= site_url('themes') ?>" class="row">
          <label class="sr-only" for="thScope">Cakupan pengaturan</label>
          <select id="thScope" name="school_id" class="input" style="width:auto;min-height:40px" onchange="this.form.submit()">
            <option value="">Seluruh Yayasan (Global)</option>
            <?php foreach ($branches as $b): ?>
              <option value="<?= esc($b['id'], 'attr') ?>" <?= $branchId === $b['id'] ? 'selected' : '' ?>>
                Cabang <?= esc($b['code']) ?> — <?= esc($b['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </form>
      <?php endif; ?>
    </div>

    <form method="post" action="<?= site_url('themes/override') ?>" class="form-grid form-grid-3" style="align-items:end">
      <?= csrf_field() ?>
      <input type="hidden" name="scope_key" value="<?= esc($override['scope_key'], 'attr') ?>">

      <div class="field">
        <label for="ovMode">Pilih Mode</label>
        <select id="ovMode" name="mode" class="input" onchange="document.getElementById('forcedDayWrap').style.display = this.value === 'forced' ? 'flex' : 'none'">
          <option value="auto" <?= $override['mode'] === 'auto' ? 'selected' : '' ?>>Otomatis Sesuai Tanggal Hari Nasional</option>
          <option value="forced" <?= $override['mode'] === 'forced' ? 'selected' : '' ?>>Aktifkan Peringatan Pilihan Sekarang</option>
          <option value="off" <?= $override['mode'] === 'off' ? 'selected' : '' ?>>Nonaktif (Selalu Tema Standar Harian)</option>
        </select>
      </div>

      <div class="field" id="forcedDayWrap" style="display:<?= $override['mode'] === 'forced' ? 'flex' : 'none' ?>">
        <label for="ovDay">Peringatan yang Diaktifkan</label>
        <select id="ovDay" name="forced_national_day_id" class="input">
          <?php foreach ($nationalDays as $nd): ?>
            <option value="<?= esc($nd['id'], 'attr') ?>" <?= ($override['forced_national_day_id'] ?? '') === $nd['id'] ? 'selected' : '' ?>>
              <?= esc($nd['name']) ?> (<?= esc($palettes[$nd['palette']]['label'] ?? $nd['palette']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <button type="submit" class="btn btn-primary">Simpan Mode Tema</button>
    </form>
  </section>

  <!-- 3. Tabel Kalender Hari Nasional + Form Edit / Tambah Peringatan -->
  <div class="two-col">
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Peringatan & Sapaan</th>
            <th>Jadwal</th>
            <th>Palet Tema</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($nationalDays as $nd): ?>
            <?php $pal = $palettes[$nd['palette']] ?? $palettes['default']; ?>
            <tr style="<?= ($editingDay['id'] ?? '') === $nd['id'] ? 'background:var(--primary-50)' : '' ?>">
              <td>
                <div class="row" style="gap:6px">
                  <strong><?= esc($nd['name']) ?></strong>
                  <span class="chip chip--neutral"><?= esc($nd['school_code'] ?: 'Nasional') ?></span>
                  <?php if (! empty($nd['bg_image_key'])): ?>
                    <span class="chip chip--primary">Latar Kustom</span>
                  <?php endif; ?>
                  <?php if (! $nd['is_active']): ?>
                    <span class="chip chip--danger">Nonaktif</span>
                  <?php endif; ?>
                </div>
                <div style="font-size:0.8125rem;color:var(--neutral-600);margin-top:2px"><?= esc($nd['greeting']) ?></div>
              </td>
              <td data-label="Jadwal" style="font-size:0.8125rem">
                <div>
                  <strong><?= esc($nd['exact_date'] ?: ('Setiap ' . $nd['month_day'])) ?></strong>
                  <div style="color:var(--neutral-600)">H-<?= (int) $nd['days_before'] ?> s.d. H+<?= (int) $nd['days_after'] ?></div>
                </div>
              </td>
              <td data-label="Palet Tema">
                <span class="chip" style="background:<?= esc($pal['primary_50'], 'attr') ?>;color:<?= esc($pal['primary_600'], 'attr') ?>;border-color:<?= esc($pal['primary_600'], 'attr') ?>">
                  <?= esc($pal['label']) ?>
                </span>
              </td>
              <td data-actions>
                <div class="row" style="gap:6px">
                  <a href="<?= site_url('themes?edit_day=' . urlencode($nd['id']) . '#editor-hari') ?>" class="btn btn-sm btn-primary">Edit</a>
                  <a href="<?= site_url('themes?preview_theme=' . urlencode($nd['id'])) ?>" class="btn btn-sm btn-secondary">Pratinjau</a>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <!-- Form Edit Peringatan Terpilih ATAU Tambah Peringatan Baru -->
    <?php
      $isEditingDay = $editingDay !== null;
      $dForm        = $editingDay ?? [
          'id'            => '',
          'school_id'     => null,
          'name'          => '',
          'month_day'     => '',
          'exact_date'    => '',
          'days_before'   => 1,
          'days_after'    => 1,
          'palette'       => 'kemerdekaan',
          'bg_image_key'  => null,
          'bg_opacity'    => 22,
          'greeting'      => '',
          'activity_idea' => '',
          'post_template' => '',
          'is_active'     => 1,
      ];
      $dIsExact = ! empty($dForm['exact_date']);
      $dAction  = $isEditingDay ? site_url('themes/days/' . urlencode($dForm['id'])) : site_url('themes/days');
    ?>
    <section id="editor-hari" class="surface stack" style="<?= $isEditingDay ? 'border:2px solid var(--primary-600)' : '' ?>">
      <div class="row-between">
        <h2><?= $isEditingDay ? 'Edit Peringatan: ' . esc($dForm['name']) : 'Tambah Hari Besar / Agenda Baru' ?></h2>
        <?php if ($isEditingDay): ?>
          <a href="<?= site_url('themes') ?>" class="btn btn-sm btn-secondary">+ Mode Tambah Baru</a>
        <?php endif; ?>
      </div>

      <form method="post" action="<?= $dAction ?>" enctype="multipart/form-data" class="stack">
        <?= csrf_field() ?>

        <?php if (can('owner')): ?>
          <div class="field">
            <label for="ndScope">Berlaku Untuk</label>
            <select id="ndScope" name="school_id" class="input">
              <option value="" <?= empty($dForm['school_id']) ? 'selected' : '' ?>>Seluruh Cabang Yayasan (Nasional)</option>
              <?php foreach ($branches as $b): ?>
                <option value="<?= esc($b['id'], 'attr') ?>" <?= ($dForm['school_id'] ?? '') === $b['id'] ? 'selected' : '' ?>>
                  <?= esc($b['code']) ?> — <?= esc($b['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        <?php elseif (! $isEditingDay): ?>
          <div class="field">
            <label for="ndAdminScope">Cakupan Jadwal</label>
            <select id="ndAdminScope" name="scope" class="input">
              <option value="branch">Khusus Cabang Saya</option>
              <option value="global">Seluruh Yayasan (Nasional)</option>
            </select>
          </div>
        <?php endif; ?>

        <div class="field">
          <label for="ndName">Nama Hari Besar</label>
          <input id="ndName" type="text" name="name" maxlength="120" required value="<?= esc($dForm['name'], 'attr') ?>" class="input">
        </div>

        <div class="form-grid form-grid-2">
          <div class="field">
            <label for="ndType">Jenis Tanggal</label>
            <select id="ndType" name="date_type" class="input" onchange="
              document.getElementById('ndAnnualWrap').style.display = this.value === 'annual' ? 'flex' : 'none';
              document.getElementById('ndExactWrap').style.display  = this.value === 'exact'  ? 'flex' : 'none';
            ">
              <option value="annual" <?= ! $dIsExact ? 'selected' : '' ?>>Tahunan Tetap (MM-DD)</option>
              <option value="exact" <?= $dIsExact ? 'selected' : '' ?>>Tanggal Spesifik (YYYY-MM-DD)</option>
            </select>
          </div>

          <div class="field" id="ndAnnualWrap" style="display:<?= ! $dIsExact ? 'flex' : 'none' ?>">
            <label for="ndMd">Bulan-Tanggal (MM-DD)</label>
            <input id="ndMd" type="text" name="month_day" maxlength="5" value="<?= esc((string) ($dForm['month_day'] ?? ''), 'attr') ?>" class="input">
            <span class="field-hint">Contoh: 08-17 (17 Agustus)</span>
          </div>

          <div class="field" id="ndExactWrap" style="display:<?= $dIsExact ? 'flex' : 'none' ?>">
            <label for="ndExact">Pilih Tanggal</label>
            <input id="ndExact" type="date" name="exact_date" value="<?= esc((string) ($dForm['exact_date'] ?? ''), 'attr') ?>" class="input">
          </div>
        </div>

        <div class="form-grid form-grid-2">
          <div class="field">
            <label for="ndBefore">Mulai Tampil (H- hari)</label>
            <input id="ndBefore" type="number" name="days_before" min="0" max="14" value="<?= (int) $dForm['days_before'] ?>" class="input">
          </div>
          <div class="field">
            <label for="ndAfter">Selesai Tampil (H+ hari)</label>
            <input id="ndAfter" type="number" name="days_after" min="0" max="14" value="<?= (int) $dForm['days_after'] ?>" class="input">
          </div>
        </div>

        <div class="field">
          <label for="ndPal">Palet Warna & Latar Tema</label>
          <select id="ndPal" name="palette" class="input">
            <?php foreach ($palettes as $pk => $pv): ?>
              <?php if ($pk !== 'default'): ?>
                <option value="<?= esc($pk, 'attr') ?>" <?= $dForm['palette'] === $pk ? 'selected' : '' ?>><?= esc($pv['label']) ?></option>
              <?php endif; ?>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="form-grid form-grid-2">
          <div class="field">
            <label for="ndBgFile">Gambar Latar Khusus Jadwal Ini (≤ <?= (int) $psCfg->themeBgMaxKb ?> KB)</label>
            <input id="ndBgFile" type="file" name="bg_image" accept="image/jpeg,image/png,image/webp" class="input" style="padding:8px">
            <span class="field-hint">
              <?= ! empty($dForm['bg_image_key']) ? 'Memakai gambar latar kustom WebP.' : 'Kosongkan untuk mengikuti latar dari palet.' ?>
            </span>
          </div>
          <div class="field">
            <label for="ndBgOp">Ketebalan Latar (5% – 45%)</label>
            <input id="ndBgOp" type="number" name="bg_opacity" min="5" max="45" value="<?= (int) ($dForm['bg_opacity'] ?? 22) ?>" class="input">
          </div>
        </div>

        <?php if (! empty($dForm['bg_image_key'])): ?>
          <label class="row" style="gap:6px;font-size:0.8125rem">
            <input type="checkbox" name="remove_bg" value="1">
            <span>Hapus gambar latar khusus (gunakan latar bawaan palet)</span>
          </label>
        <?php endif; ?>

        <div class="field">
          <label for="ndGreet">Kalimat Sapaan di Dasbor & Login</label>
          <input id="ndGreet" type="text" name="greeting" maxlength="200" required value="<?= esc($dForm['greeting'], 'attr') ?>" class="input">
        </div>

        <div class="field">
          <label for="ndIdea">Ide Kegiatan Kelas PAUD (Opsional)</label>
          <input id="ndIdea" type="text" name="activity_idea" maxlength="255" value="<?= esc((string) ($dForm['activity_idea'] ?? ''), 'attr') ?>" class="input">
        </div>

        <div class="field">
          <label for="ndTpl">Templat Posting Cepat Guru (Opsional)</label>
          <textarea id="ndTpl" name="post_template" rows="2" class="input"><?= esc((string) ($dForm['post_template'] ?? '')) ?></textarea>
        </div>

        <label class="row" style="gap:8px;font-size:0.875rem">
          <input type="checkbox" name="is_active" value="1" <?= ! empty($dForm['is_active']) ? 'checked' : '' ?>>
          <span>Aktifkan pada kalender otomatis</span>
        </label>

        <button type="submit" class="btn btn-primary">
          <?= icon('check', 18) ?> <?= $isEditingDay ? 'Simpan Perubahan Peringatan' : 'Simpan ke Kalender' ?>
        </button>
      </form>

      <?php if ($isEditingDay): ?>
        <form method="post" action="<?= site_url('themes/days/' . urlencode($dForm['id']) . '/delete') ?>"
              data-confirm="Hapus jadwal peringatan '<?= esc($dForm['name'], 'attr') ?>' dari kalender?"
              style="border-top:1px solid var(--neutral-200);padding-top:12px">
          <?= csrf_field() ?>
          <button type="submit" class="btn btn-sm btn-danger">Hapus Jadwal Ini</button>
        </form>
      <?php endif; ?>
    </section>
  </div>
</div>

<script>
  function hexLuminance(hex) {
    if (!/^#[0-9A-Fa-f]{6}$/.test(hex)) return 0;
    var rgb = [1, 3, 5].map(function (i) {
      var c = parseInt(hex.slice(i, i + 2), 16) / 255;
      return c <= 0.03928 ? c / 12.92 : Math.pow((c + 0.055) / 1.055, 2.4);
    });
    return 0.2126 * rgb[0] + 0.7152 * rgb[1] + 0.0722 * rgb[2];
  }

  function contrastRatio(h1, h2) {
    var l1 = hexLuminance(h1);
    var l2 = hexLuminance(h2);
    return (Math.max(l1, l2) + 0.05) / (Math.min(l1, l2) + 0.05);
  }

  function updateLivePalettePreview() {
    var box   = document.getElementById('livePaletteBox');
    var title = document.getElementById('livePaletteTitle');
    var sub   = document.getElementById('livePaletteSub');
    var btn   = document.getElementById('livePaletteBtn');
    var info  = document.getElementById('liveContrastInfo');
    if (!box || !title || !btn) return;

    var p600   = document.getElementById('clr_primary_600').value;
    var p50    = document.getElementById('clr_primary_50').value;
    var txtPri = document.getElementById('clr_text_primary').value;
    var txtSec = document.getElementById('clr_text_secondary').value;
    var txtBtn = document.getElementById('clr_text_on_primary').value;

    box.style.backgroundColor = p50;
    box.style.borderColor     = p600;
    title.style.color         = txtPri;
    if (sub) sub.style.color  = txtSec;
    btn.style.backgroundColor = p600;
    btn.style.color           = txtBtn;

    if (info) {
      var bodyRatio = contrastRatio(txtPri, '#FFFFFF').toFixed(1);
      var btnRatio  = contrastRatio(txtBtn, p600).toFixed(1);
      var ok        = bodyRatio >= 4.5 && btnRatio >= 4.5;
      info.textContent = 'Kontras Font Isi: ' + bodyRatio + ':1 · Kontras Font Tombol: ' + btnRatio + ':1' +
        (ok ? ' (Terbaca jelas ✓)' : ' — Disarankan ≥ 4.5:1 agar mudah dibaca');
      info.style.color = ok ? 'var(--success-600)' : 'var(--danger-600)';
    }
  }
  updateLivePalettePreview();
</script>
<?= $this->endSection() ?>
