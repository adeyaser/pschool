<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<?php
/**
 * Halaman Pengaturan Identitas Sistem (Nama Sistem, Nama Singkat PWA, Tagline, & Upload Logo).
 *
 * @var array<string, mixed> $appBrand
 * @var Config\Pschool       $psCfg
 */
$brand = $appBrand ?? app_brand();
?>
<div class="narrow-col stack-lg">
  <div>
    <h1>Pengaturan Sistem & Logo</h1>
    <p style="font-size:0.875rem;color:var(--neutral-600)">
      Atur nama aplikasi, tagline, dan logo yayasan. Perubahan langsung diterapkan di sidebar, halaman masuk, kuitansi, ikon PWA (iPhone/Android), dan REST API mobile.
    </p>
  </div>

  <!-- Pratinjau Langsung Identitas Sistem -->
  <section class="surface stack" style="gap:10px">
    <div style="font-size:0.75rem;font-weight:700;text-transform:uppercase;letter-spacing:0.04em;color:var(--neutral-600)">
      Pratinjau Tampilan Header & Login
    </div>
    <div class="row" style="gap:12px;padding:10px 12px;background:var(--neutral-100);border:1px solid var(--neutral-200);border-radius:var(--r-md)">
      <span id="brandPreviewFallback" class="brand-mark" style="width:44px;height:44px;font-size:1rem;display:<?= ! empty($brand['logo_url']) ? 'none' : 'inline-flex' ?>">
        <?= esc($brand['initials']) ?>
      </span>
      <img
        id="brandPreviewImg"
        src="<?= esc((string) ($brand['logo_url'] ?? ''), 'attr') ?>"
        alt="Logo <?= esc($brand['app_name'], 'attr') ?>"
        class="brand-logo"
        style="width:44px;height:44px;display:<?= ! empty($brand['logo_url']) ? 'block' : 'none' ?>">
      <div style="min-width:0;flex:1">
        <div id="brandPreviewName" style="font-weight:700;font-size:1.125rem;line-height:1.25"><?= esc($brand['app_name']) ?></div>
        <div id="brandPreviewTagline" style="font-size:0.8125rem;color:var(--neutral-600)"><?= esc($brand['app_tagline']) ?></div>
      </div>
    </div>
  </section>

  <!-- Form Pengaturan Nama Sistem & Upload Logo -->
  <section class="surface stack">
    <form method="post" action="<?= site_url('settings') ?>" enctype="multipart/form-data" class="stack">
      <?= csrf_field() ?>

      <div class="form-grid form-grid-2">
        <div class="field">
          <label for="setAppName">Nama Sistem</label>
          <input
            id="setAppName"
            type="text"
            name="app_name"
            required
            minlength="2"
            maxlength="80"
            value="<?= esc((string) old('app_name', $brand['app_name']), 'attr') ?>"
            class="input"
            oninput="syncBrandPreview()">
          <span class="field-hint">Tampil pada judul halaman, sidebar, halaman login, dan kuitansi.</span>
        </div>

        <div class="field">
          <label for="setShortName">Nama Singkat (Ikon Layar Utama PWA)</label>
          <input
            id="setShortName"
            type="text"
            name="app_short_name"
            maxlength="24"
            value="<?= esc((string) old('app_short_name', $brand['app_short_name']), 'attr') ?>"
            class="input"
            oninput="syncBrandPreview()">
          <span class="field-hint">Maks. 24 karakter agar rapi di bawah ikon aplikasi ponsel.</span>
        </div>
      </div>

      <div class="field">
        <label for="setTagline">Tagline / Subjudul Sistem</label>
        <input
          id="setTagline"
          type="text"
          name="app_tagline"
          maxlength="160"
          value="<?= esc((string) old('app_tagline', $brand['app_tagline']), 'attr') ?>"
          class="input"
          oninput="syncBrandPreview()">
        <span class="field-hint">Ditampilkan di halaman masuk (login) dan deskripsi aplikasi PWA.</span>
      </div>

      <div class="field" style="border-top:1px solid var(--neutral-200);padding-top:14px">
        <label for="setLogoFile">Upload Logo Sistem (PNG / JPG / WebP ≤ <?= (int) $psCfg->logoMaxKb ?> KB)</label>
        <input
          id="setLogoFile"
          type="file"
          name="logo"
          accept="image/png,image/jpeg,image/webp"
          class="input"
          style="padding:8px"
          onchange="previewLogoFile(this)">
        <span class="field-hint">
          Disarankan rasio persegi (`1:1`) berlatar transparan (PNG/WebP). Server otomatis mengonversi ke WebP ringan (`≤512px`) serta membuat ikon PWA `192×192`, `512×512`, dan `Apple Touch Icon 180×180`.
        </span>
      </div>

      <?php if (! empty($brand['logo_url'])): ?>
        <label class="row" style="gap:8px;font-size:0.875rem">
          <input id="setRemoveLogo" type="checkbox" name="remove_logo" value="1" onchange="syncBrandPreview()">
          <span>Hapus logo saat ini dan kembali menggunakan lencana inisial teks</span>
        </label>
      <?php endif; ?>

      <!-- Pengaturan WhatsApp Tombol "Jadwalkan Kunjungan Sekolah" pada Landing Page -->
      <div class="stack" style="border-top:1px solid var(--neutral-200);padding-top:14px;gap:10px">
        <div>
          <div style="font-weight:700;font-size:0.9375rem">WhatsApp Jadwalkan Kunjungan Sekolah</div>
          <div class="field-hint">Dipakai pada tombol <strong>Jadwalkan Kunjungan</strong> & <strong>Hubungi via WhatsApp</strong> di Landing Page publik (tersinkron otomatis dengan CMS Kontak).</div>
        </div>

        <div class="field">
          <label for="setVisitWa">Nomor WhatsApp Admin / Admisi</label>
          <input
            id="setVisitWa"
            type="tel"
            name="visit_whatsapp"
            maxlength="20"
            placeholder="Contoh: 081280009000 atau 6281280009000"
            value="<?= esc((string) old('visit_whatsapp', $contactMeta['whatsapp'] ?? ''), 'attr') ?>"
            class="input">
          <span class="field-hint">Nomor berawalan <code>08...</code> otomatis diubah ke format <code>628...</code>.</span>
        </div>

        <div class="field">
          <label for="setVisitWaMsg">Pesan Otomatis WhatsApp (Saat Tombol Diklik)</label>
          <textarea
            id="setVisitWaMsg"
            name="visit_whatsapp_message"
            rows="2"
            maxlength="400"
            placeholder="Halo, saya ingin menjadwalkan kunjungan sekolah (school tour)."
            class="input"><?= esc((string) old('visit_whatsapp_message', $contactMeta['whatsapp_message'] ?? '')) ?></textarea>
        </div>
      </div>

      <!-- Pengaturan Live Chat Tawk.to -->
      <div class="stack" style="border-top:1px solid var(--neutral-200);padding-top:14px;gap:10px">
        <div class="row-between">
          <div>
            <div style="font-weight:700;font-size:0.9375rem">Live Chat Tawk.to</div>
            <div class="field-hint">
              Hubungkan widget obrolan langsung dari <a href="https://www.tawk.to/" target="_blank" rel="noopener noreferrer">tawk.to</a>. Dimuat secara tunda (*lazy*) agar skor performa Lighthouse tetap 100.
            </div>
          </div>
          <?= ! empty($brand['tawk_embed_url'])
              ? chip(['Aktif', 'success', 'check'])
              : chip(['Belum aktif', 'neutral', 'minus']) ?>
        </div>

        <div class="field">
          <label for="setTawkSnippet">Tempel URL atau Kode Embed Tawk.to (Otomatis Ekstrak ID)</label>
          <input
            id="setTawkSnippet"
            type="text"
            name="tawk_input"
            placeholder="Tempel https://embed.tawk.to/PROPERTY_ID/WIDGET_ID atau seluruh kode embed tawk.to"
            class="input">
          <span class="field-hint">Cukup tempel dari Dasbor Tawk.to &rarr; Administration &rarr; Channels &rarr; Chat Widget, lalu klik Simpan.</span>
        </div>

        <div class="form-grid form-grid-3">
          <div class="field">
            <label for="setTawkProp">Property ID</label>
            <input
              id="setTawkProp"
              type="text"
              name="tawk_property_id"
              maxlength="32"
              placeholder="Kosongkan untuk menonaktifkan"
              value="<?= esc((string) old('tawk_property_id', $brand['tawk_property_id'] ?? ''), 'attr') ?>"
              class="input">
          </div>
          <div class="field">
            <label for="setTawkWidget">Widget ID</label>
            <input
              id="setTawkWidget"
              type="text"
              name="tawk_widget_id"
              maxlength="32"
              placeholder="default"
              value="<?= esc((string) old('tawk_widget_id', $brand['tawk_widget_id'] ?? 'default'), 'attr') ?>"
              class="input">
          </div>
          <div class="field">
            <label for="setTawkScope">Tampilkan Widget Di</label>
            <select id="setTawkScope" name="tawk_scope" class="input">
              <?php $curScope = (string) old('tawk_scope', $brand['tawk_scope'] ?? 'landing'); ?>
              <option value="landing" <?= $curScope === 'landing' ? 'selected' : '' ?>>Landing Page Publik Saja</option>
              <option value="all" <?= $curScope === 'all' ? 'selected' : '' ?>>Landing Page & Portal Aplikasi</option>
              <option value="off" <?= $curScope === 'off' ? 'selected' : '' ?>>Nonaktif</option>
            </select>
          </div>
        </div>
      </div>

      <!-- Pengaturan REST API Eksternal Media Feed (Upload, Tampil GET, & Hapus Image/Video) -->
      <div class="stack" style="border-top:1px solid var(--neutral-200);padding-top:16px;gap:12px">
        <div class="row-between" style="align-items:flex-start;gap:10px">
          <div style="min-width:0;flex:1">
            <div style="font-weight:700;font-size:0.9375rem">REST API Eksternal — Media Feed Aktivitas (Image / Video)</div>
            <div class="field-hint">
              Arahkan upload, tampil (GET), dan hapus foto/video di menu <strong>Feed Aktivitas</strong> ke server REST API eksternal. Saat nonaktif, media disimpan di server lokal.
            </div>
          </div>
          <div style="flex-shrink:0">
            <?= ! empty($brand['ext_media_enabled'])
                ? chip(['Aktif', 'success', 'check'])
                : chip(['Nonaktif (Lokal)', 'neutral', 'minus']) ?>
          </div>
        </div>

        <div class="stack" style="gap:12px;padding:14px;background:var(--neutral-100);border:1px solid var(--neutral-200);border-radius:var(--r-sm)">
          <div class="field">
            <label for="setExtEnabled">Status Layanan REST API Media</label>
            <?php $extOn = (string) old('ext_media_enabled', ! empty($brand['ext_media_enabled']) ? '1' : '0'); ?>
            <select id="setExtEnabled" name="ext_media_enabled" class="input" style="background:#FFFFFF">
              <option value="0" <?= $extOn !== '1' ? 'selected' : '' ?>>Nonaktif — Simpan di Server Lokal</option>
              <option value="1" <?= $extOn === '1' ? 'selected' : '' ?>>Aktif — Gunakan REST API Eksternal</option>
            </select>
          </div>

          <div class="form-grid form-grid-2" style="align-items:end">
            <div class="field">
              <label for="setExtAuthType">Tipe Autentikasi</label>
              <?php $extAuth = (string) old('ext_media_auth_type', $brand['ext_media_auth_type'] ?? 'bearer'); ?>
              <select id="setExtAuthType" name="ext_media_auth_type" class="input" style="background:#FFFFFF">
                <option value="bearer" <?= $extAuth === 'bearer' ? 'selected' : '' ?>>Bearer Token (Authorization)</option>
                <option value="x-api-key" <?= $extAuth === 'x-api-key' ? 'selected' : '' ?>>Header X-API-Key</option>
                <option value="none" <?= $extAuth === 'none' ? 'selected' : '' ?>>Tanpa Autentikasi</option>
              </select>
            </div>

            <div class="field">
              <label for="setExtField">Nama Field File Multipart</label>
              <input
                id="setExtField"
                type="text"
                name="ext_media_file_field"
                maxlength="40"
                placeholder="file"
                value="<?= esc((string) old('ext_media_file_field', $brand['ext_media_file_field'] ?? 'file'), 'attr') ?>"
                class="input"
                style="background:#FFFFFF">
            </div>
          </div>

          <div class="field">
            <label for="setExtUploadUrl">Service Upload Image / Video (POST Multipart)</label>
            <input
              id="setExtUploadUrl"
              type="url"
              name="ext_media_upload_url"
              placeholder="https://api.domain-anda.com/api/v1/media/upload"
              value="<?= esc((string) old('ext_media_upload_url', $brand['ext_media_upload_url'] ?? ''), 'attr') ?>"
              class="input"
              style="background:#FFFFFF">
            <span class="field-hint">Mengembalikan JSON dengan field <code>id</code> (atau <code>data.id</code>) dan/atau <code>url</code>.</span>
          </div>

          <div class="field">
            <label for="setExtGetUrl">Service Tampil / GET Image / Video</label>
            <input
              id="setExtGetUrl"
              type="url"
              name="ext_media_get_url"
              placeholder="https://api.domain-anda.com/api/v1/media/{id}"
              value="<?= esc((string) old('ext_media_get_url', $brand['ext_media_get_url'] ?? ''), 'attr') ?>"
              class="input"
              style="background:#FFFFFF">
            <span class="field-hint">Pakai placeholder <code>{id}</code>. Diteruskan lewat proxy aman <code>/m/ext/...</code> sehingga API Key tetap rahasia.</span>
          </div>

          <div class="form-grid" style="grid-template-columns:minmax(0,1fr) 150px;gap:12px;align-items:end">
            <div class="field">
              <label for="setExtDeleteUrl">Service Hapus Image / Video</label>
              <input
                id="setExtDeleteUrl"
                type="url"
                name="ext_media_delete_url"
                placeholder="https://api.domain-anda.com/api/v1/media/{id}"
                value="<?= esc((string) old('ext_media_delete_url', $brand['ext_media_delete_url'] ?? ''), 'attr') ?>"
                class="input"
                style="background:#FFFFFF">
            </div>
            <div class="field">
              <label for="setExtDelMethod">Metode Hapus</label>
              <?php $extDelM = (string) old('ext_media_delete_method', $brand['ext_media_delete_method'] ?? 'DELETE'); ?>
              <select id="setExtDelMethod" name="ext_media_delete_method" class="input" style="background:#FFFFFF">
                <option value="DELETE" <?= $extDelM === 'DELETE' ? 'selected' : '' ?>>DELETE</option>
                <option value="POST" <?= $extDelM === 'POST' ? 'selected' : '' ?>>POST</option>
              </select>
            </div>
          </div>

          <div class="field">
            <label for="setExtApiKey">API Key / Bearer Token</label>
            <div style="position:relative;display:flex;align-items:center">
              <input
                id="setExtApiKey"
                type="password"
                name="ext_media_api_key"
                autocomplete="new-password"
                placeholder="<?= ! empty($brand['ext_media_has_key']) ? '•••••••• (Tersimpan terenkripsi — kosongkan jika tidak diubah)' : 'Masukkan API Key atau Bearer Token...' ?>"
                class="input"
                style="background:#FFFFFF;padding-right:44px">
              <button
                type="button"
                onclick="var el=document.getElementById('setExtApiKey');el.type=el.type==='password'?'text':'password';"
                title="Tampilkan / sembunyikan token"
                aria-label="Tampilkan atau sembunyikan token"
                style="position:absolute;right:6px;width:32px;height:32px;border:none;background:transparent;color:var(--neutral-600);cursor:pointer;display:inline-flex;align-items:center;justify-content:center">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
              </button>
            </div>
            <?php if (! empty($brand['ext_media_has_key'])): ?>
              <label class="row" style="gap:6px;font-size:0.8125rem;margin-top:4px">
                <input type="checkbox" name="ext_media_clear_key" value="1">
                <span>Hapus API Key / Token tersimpan</span>
              </label>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <div class="row-between" style="padding-top:4px">
        <button type="submit" class="btn btn-primary"><?= icon('check', 18) ?> Simpan Pengaturan Sistem</button>
      </div>
    </form>
  </section>
</div>

<script>
  var initialLogoUrl = <?= json_encode((string) ($brand['logo_url'] ?? '')) ?>;
  var pickedLogoUrl = '';

  function makeInitials(str) {
    var clean = (str || '').trim();
    if (!clean) return 'PS';
    var parts = clean.split(/\s+/);
    if (parts.length >= 2) return (parts[0][0] + parts[1][0]).toUpperCase();
    return clean.slice(0, 2).toUpperCase();
  }

  function syncBrandPreview() {
    var nameEl = document.getElementById('setAppName');
    var shortEl = document.getElementById('setShortName');
    var tagEl = document.getElementById('setTagline');
    var remEl = document.getElementById('setRemoveLogo');
    var imgEl = document.getElementById('brandPreviewImg');
    var fbEl = document.getElementById('brandPreviewFallback');

    var nameVal = (nameEl && nameEl.value.trim()) ? nameEl.value.trim() : 'PSchool';
    var shortVal = (shortEl && shortEl.value.trim()) ? shortEl.value.trim() : nameVal;
    var tagVal = (tagEl && tagEl.value.trim()) ? tagEl.value.trim() : '';

    document.getElementById('brandPreviewName').textContent = nameVal;
    document.getElementById('brandPreviewTagline').textContent = tagVal;
    fbEl.textContent = makeInitials(shortVal);

    var showUrl = pickedLogoUrl || ((remEl && remEl.checked) ? '' : initialLogoUrl);
    if (showUrl) {
      imgEl.src = showUrl;
      imgEl.style.display = 'block';
      fbEl.style.display = 'none';
    } else {
      imgEl.style.display = 'none';
      fbEl.style.display = 'inline-flex';
    }
  }

  function previewLogoFile(input) {
    var file = input.files && input.files[0];
    if (!file) {
      pickedLogoUrl = '';
      syncBrandPreview();
      return;
    }
    var maxKb = <?= (int) $psCfg->logoMaxKb ?>;
    if (file.size > maxKb * 1024) {
      alert('Ukuran logo ' + Math.ceil(file.size / 1024) + ' KB melebihi batas ' + maxKb + ' KB. Kompres gambar terlebih dahulu.');
      input.value = '';
      pickedLogoUrl = '';
      syncBrandPreview();
      return;
    }
    var remEl = document.getElementById('setRemoveLogo');
    if (remEl) remEl.checked = false;
    pickedLogoUrl = URL.createObjectURL(file);
    syncBrandPreview();
  }
</script>
<?= $this->endSection() ?>
