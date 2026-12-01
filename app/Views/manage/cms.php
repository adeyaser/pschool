<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<?php
/**
 * Antarmuka CMS Landing Page Company Profile (Standar Tema WordPress Astra).
 *
 * @var array<string, string>              $tabs
 * @var string                             $activeTab
 * @var array<string, array<string,mixed>> $sections
 * @var list<array<string, mixed>>         $items
 * @var ?array<string, mixed>              $editItem
 * @var Config\Pschool                     $psCfg
 */
$sec        = $sections[$activeTab] ?? null;
$meta       = $sec['meta'] ?? [];
$hasSection = in_array($activeTab, \App\Services\CmsService::SECTION_KEYS, true);
$hasItems   = isset(\App\Services\CmsService::ITEM_TYPES[$activeTab]);
?>
<div class="stack-lg">
  <div class="row-between">
    <div>
      <h1>CMS Landing Page (Tema Astra)</h1>
      <p style="font-size:0.875rem;color:var(--neutral-600)">
        Kelola seluruh konten Company Profile publik: Home, Montessori, Program, Tentang, Visi & Misi, Fasilitas, Galeri Kegiatan, Tim Pengajar, Kontak, dan Gaya Tema Astra.
      </p>
    </div>
    <a href="<?= site_url('/') ?>" target="_blank" rel="noopener" class="btn btn-sm btn-primary">
      Lihat Landing Page &nearr;
    </a>
  </div>

  <!-- Tab Navigasi CMS -->
  <div class="pill-bar" role="tablist" aria-label="Kategori konten CMS">
    <?php foreach ($tabs as $tKey => $tLabel): ?>
      <a href="<?= site_url('cms?tab=' . urlencode($tKey)) ?>" class="pill-tab <?= $activeTab === $tKey ? 'is-active' : '' ?>">
        <?= esc($tLabel) ?>
      </a>
    <?php endforeach; ?>
  </div>

  <!-- 1. EDITOR SEKSI (Hero, Montessori Intro, Tentang, Visi & Misi, Kontak, Tema Astra) -->
  <?php if ($hasSection && $sec !== null): ?>
    <section class="surface stack">
      <h2>Pengaturan <?= esc($tabs[$activeTab]) ?></h2>

      <form method="post" action="<?= site_url('cms/sections/' . urlencode($activeTab)) ?>" enctype="multipart/form-data" class="stack">
        <?= csrf_field() ?>

        <?php if ($activeTab === 'astra_style'): ?>
          <div class="alert alert--info" style="font-size:0.875rem">
            <?= icon('flag', 18) ?>
            <div>
              Warna Astra di bawah digunakan pada hari biasa. Apabila <strong>Tema Hari Nasional</strong> sedang aktif di menu
              <a href="<?= site_url('themes') ?>" style="font-weight:700;text-decoration:underline">Tema Nasional</a>,
              warna utama, aksen, warna font, pita atas, gambar latar hero, dan sapaan Landing Page akan otomatis mengikuti tema Hari Besar tersebut.
            </div>
          </div>
          <div class="form-grid form-grid-2">
            <div class="field">
              <label for="astWidth">Lebar Kontainer Astra (px)</label>
              <select id="astWidth" name="meta[container_width]" class="input">
                <?php foreach (['1140' => '1140px (Ringkas)', '1200' => '1200px (Standar Astra)', '1280' => '1280px (Lebar)'] as $wVal => $wLbl): ?>
                  <option value="<?= $wVal ?>" <?= ($meta['container_width'] ?? '1200') === $wVal ? 'selected' : '' ?>><?= $wLbl ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="field">
              <label for="astRadius">Radius Sudut Tombol & Kartu (px)</label>
              <input id="astRadius" type="number" name="meta[button_radius]" min="2" max="12" value="<?= (int) ($meta['button_radius'] ?? 6) ?>" class="input">
            </div>
          </div>

          <div class="form-grid form-grid-3">
            <?php
              $astColors = [
                  'primary_color' => ['Warna Utama Landing', $meta['primary_color'] ?? '#2F6F6B'],
                  'accent_color'  => ['Warna Tombol Aksen (CTA)', $meta['accent_color'] ?? '#E08E2B'],
                  'surface_tint'  => ['Warna Latar Seksi Selang-Seling', $meta['surface_tint'] ?? '#F6F8F8'],
              ];
              foreach ($astColors as $ck => [$clbl, $cval]):
            ?>
              <div class="field">
                <label for="ast_<?= $ck ?>"><?= esc($clbl) ?></label>
                <div class="row" style="gap:8px;flex-wrap:nowrap">
                  <input type="color" value="<?= esc($cval, 'attr') ?>" style="width:48px;height:42px;padding:3px;border:1px solid var(--neutral-300);border-radius:5px;background:#FFF;cursor:pointer" oninput="this.nextElementSibling.value=this.value.toUpperCase()">
                  <input id="ast_<?= $ck ?>" type="text" name="meta[<?= $ck ?>]" value="<?= esc($cval, 'attr') ?>" maxlength="7" pattern="^#[0-9A-Fa-f]{6}$" required class="input" oninput="if(/^#[0-9A-Fa-f]{6}$/.test(this.value)){this.previousElementSibling.value=this.value;}">
                </div>
              </div>
            <?php endforeach; ?>
          </div>
          <input type="hidden" name="title" value="Pengaturan Tema Astra">

        <?php else: ?>
          <div class="form-grid form-grid-2">
            <div class="field">
              <label for="secTitle">Judul Utama Seksi</label>
              <input id="secTitle" type="text" name="title" maxlength="160" required value="<?= esc($sec['title'], 'attr') ?>" class="input">
            </div>
            <div class="field">
              <label for="secEyebrow">Label Kecil (Eyebrow / Sorotan)</label>
              <input id="secEyebrow" type="text" name="meta[eyebrow]" maxlength="80" value="<?= esc((string) ($meta['eyebrow'] ?? ''), 'attr') ?>" class="input">
            </div>
          </div>

          <div class="field">
            <label for="secSub">Subjudul</label>
            <input id="secSub" type="text" name="subtitle" maxlength="255" value="<?= esc($sec['subtitle'], 'attr') ?>" class="input">
          </div>

          <div class="field">
            <label for="secBody"><?= $activeTab === 'vision_mission' ? 'Teks Visi Lembaga' : 'Deskripsi / Isi Konten' ?></label>
            <textarea id="secBody" name="body" rows="4" class="input"><?= esc($sec['body']) ?></textarea>
          </div>

          <?php if ($activeTab === 'hero'): ?>
            <div class="form-grid form-grid-2">
              <div class="field">
                <label for="ctaPri">Teks Tombol Utama (CTA WhatsApp)</label>
                <input id="ctaPri" type="text" name="meta[cta_primary]" maxlength="50" value="<?= esc((string) ($meta['cta_primary'] ?? 'Jadwalkan Kunjungan'), 'attr') ?>" class="input">
                <span class="field-hint">Nomor & pesan WhatsApp diatur di tab <a href="<?= site_url('cms?tab=contact') ?>" style="font-weight:600">Kontak</a> atau <a href="<?= site_url('settings') ?>" style="font-weight:600">Pengaturan Sistem</a>.</span>
              </div>
              <div class="field">
                <label for="ctaSec">Teks Tombol Sekunder</label>
                <input id="ctaSec" type="text" name="meta[cta_secondary]" maxlength="50" value="<?= esc((string) ($meta['cta_secondary'] ?? 'Lihat Program Kami'), 'attr') ?>" class="input">
              </div>
            </div>

            <div class="form-grid form-grid-2">
              <?php for ($i = 1; $i <= 4; $i++): ?>
                <div class="row" style="gap:6px">
                  <input type="text" name="meta[stat_<?= $i ?>_val]" value="<?= esc((string) ($meta["stat_{$i}_val"] ?? ''), 'attr') ?>" placeholder="Nilai <?= $i ?> (mis. 1:6)" class="input" style="flex:0 0 120px">
                  <input type="text" name="meta[stat_<?= $i ?>_lbl]" value="<?= esc((string) ($meta["stat_{$i}_lbl"] ?? ''), 'attr') ?>" placeholder="Keterangan statistik <?= $i ?>" class="input">
                </div>
              <?php endfor; ?>
            </div>
          <?php elseif ($activeTab === 'about'): ?>
            <div class="field">
              <label for="aboutHl">Poin Keunggulan (1 baris = 1 poin centang)</label>
              <textarea id="aboutHl" name="meta[highlights]" rows="3" class="input"><?= esc((string) ($meta['highlights'] ?? '')) ?></textarea>
            </div>
          <?php elseif ($activeTab === 'vision_mission'): ?>
            <div class="field">
              <label for="vmMissions">Daftar Misi Lembaga (1 baris = 1 poin bernomor)</label>
              <textarea id="vmMissions" name="meta[missions]" rows="5" class="input"><?= esc((string) ($meta['missions'] ?? '')) ?></textarea>
            </div>
          <?php elseif ($activeTab === 'contact'): ?>
            <?php
              $waPreviewNum = \App\Services\CmsService::normalizeWhatsapp((string) ($meta['whatsapp'] ?? ''));
              $waPreviewMsg = trim((string) ($meta['whatsapp_message'] ?? ''));
              $waTestUrl    = $waPreviewNum !== ''
                  ? 'https://wa.me/' . $waPreviewNum . '?text=' . rawurlencode($waPreviewMsg !== '' ? $waPreviewMsg : 'Halo, saya ingin menjadwalkan kunjungan sekolah.')
                  : '';
            ?>
            <div class="form-grid form-grid-2">
              <div class="field">
                <label for="ctWa">Nomor WhatsApp Jadwalkan Kunjungan</label>
                <input id="ctWa" type="tel" name="meta[whatsapp]" placeholder="081280009000 atau 6281280009000" value="<?= esc((string) ($meta['whatsapp'] ?? ''), 'attr') ?>" class="input">
                <span class="field-hint">
                  Awalan <code>08...</code> otomatis diubah ke <code>628...</code>.
                  <?php if ($waTestUrl !== ''): ?>
                    <a href="<?= esc($waTestUrl, 'attr') ?>" target="_blank" rel="noopener" style="font-weight:600">Uji Tautan WA &nearr;</a>
                  <?php endif; ?>
                </span>
              </div>
              <div class="field">
                <label for="ctWaLabel">Teks Tombol WhatsApp (Banner Bawah)</label>
                <input id="ctWaLabel" type="text" name="meta[whatsapp_label]" maxlength="50" value="<?= esc((string) ($meta['whatsapp_label'] ?? 'Hubungi via WhatsApp'), 'attr') ?>" class="input">
              </div>
            </div>
            <div class="field">
              <label for="ctWaMsg">Pesan Otomatis WhatsApp (Jadwalkan Kunjungan Sekolah)</label>
              <textarea id="ctWaMsg" name="meta[whatsapp_message]" rows="2" maxlength="400" placeholder="Halo, saya ingin menjadwalkan kunjungan sekolah (school tour)." class="input"><?= esc((string) ($meta['whatsapp_message'] ?? '')) ?></textarea>
            </div>
            <div class="form-grid form-grid-2">
              <div class="field">
                <label for="ctPhone">Telepon Sekolah</label>
                <input id="ctPhone" type="text" name="meta[phone]" value="<?= esc((string) ($meta['phone'] ?? ''), 'attr') ?>" class="input">
              </div>
              <div class="field">
                <label for="ctEmail">Email Admisi</label>
                <input id="ctEmail" type="email" name="meta[email]" value="<?= esc((string) ($meta['email'] ?? ''), 'attr') ?>" class="input">
              </div>
            </div>
            <div class="form-grid form-grid-2">
              <div class="field">
                <label for="ctHours">Jam Operasional</label>
                <input id="ctHours" type="text" name="meta[hours]" value="<?= esc((string) ($meta['hours'] ?? ''), 'attr') ?>" class="input">
              </div>
              <div class="field">
                <label for="ctAddr">Alamat Kantor Utama</label>
                <input id="ctAddr" type="text" name="meta[address]" value="<?= esc((string) ($meta['address'] ?? ''), 'attr') ?>" class="input">
              </div>
            </div>
          <?php endif; ?>

          <?php if (in_array($activeTab, ['hero', 'about'], true)): ?>
            <div class="field">
              <label for="secImg">Gambar Seksi (JPG/PNG/WebP ≤ <?= (int) $psCfg->imageMaxKb ?> KB — otomatis WebP)</label>
              <input id="secImg" type="file" name="image" accept="image/jpeg,image/png,image/webp" class="input" style="padding:8px">
              <?php if (! empty($sec['image_url'])): ?>
                <div class="row" style="gap:10px;margin-top:6px">
                  <img src="<?= esc($sec['image_url'], 'attr') ?>" alt="" class="upload-thumb" style="width:76px;height:52px">
                  <label class="row" style="gap:6px;font-size:0.8125rem;font-weight:400">
                    <input type="checkbox" name="remove_image" value="1">
                    <span>Hapus gambar saat ini</span>
                  </label>
                </div>
              <?php endif; ?>
            </div>
          <?php endif; ?>

          <label class="row" style="gap:8px;font-size:0.875rem">
            <input type="checkbox" name="is_visible" value="1" <?= $sec['is_visible'] ? 'checked' : '' ?>>
            <span>Tampilkan seksi ini pada Landing Page publik</span>
          </label>
        <?php endif; ?>

        <div class="row-between">
          <button type="submit" class="btn btn-primary"><?= icon('check', 18) ?> Simpan <?= esc($tabs[$activeTab]) ?></button>
        </div>
      </form>
    </section>
  <?php endif; ?>

  <!-- 2. MANAJER ITEM BERULANG (Montessori, Program, Fasilitas, Galeri, Tim Pengajar) -->
  <?php if ($hasItems): ?>
    <?php
      $isEdit = $editItem !== null && $editItem['item_type'] === $activeTab;
      $fItem  = $isEdit ? $editItem : [
          'id'          => '',
          'title'       => '',
          'subtitle'    => '',
          'description' => '',
          'badge_text'  => '',
          'sort_order'  => count($items) + 1,
          'is_active'   => true,
          'image_url'   => null,
      ];
      $itemAction = $isEdit ? site_url('cms/items/' . urlencode($fItem['id'])) : site_url('cms/items');
      $labelHint  = match ($activeTab) {
          'teacher'  => ['Nama Pengajar', 'Jabatan & Keahlian', 'Sertifikasi / Gelar'],
          'program'  => ['Nama Program', 'Rentang Usia (mis. Usia 2–4 Tahun)', 'Jadwal (mis. Half / Full Day)'],
          'gallery'  => ['Judul Kegiatan', 'Kelas / Waktu Kegiatan', 'Kategori (mis. Montessori / Alam)'],
          'facility' => ['Nama Fasilitas', 'Keunggulan Singkat', 'Kategori Ruang'],
          default    => ['Nama Pilar Montessori', 'Fokus Area', 'Label Urutan (mis. Pilar 01)'],
      };
    ?>
    <div class="two-col">
      <!-- Daftar Item -->
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Judul & Ringkasan</th>
              <th>Label</th>
              <th class="num">Urutan</th>
              <th>Status</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php if ($items === []): ?>
              <tr><td colspan="5" style="color:var(--neutral-600)">Belum ada konten pada kategori ini.</td></tr>
            <?php else: ?>
              <?php foreach ($items as $it): ?>
                <tr style="<?= ($fItem['id'] === $it['id']) ? 'background:var(--primary-50)' : '' ?>">
                  <td>
                    <div class="row" style="gap:10px;flex-wrap:nowrap;align-items:flex-start">
                      <?php if (! empty($it['image_url'])): ?>
                        <img src="<?= esc($it['image_url'], 'attr') ?>" alt="" class="upload-thumb" style="width:48px;height:48px">
                      <?php endif; ?>
                      <div style="min-width:0">
                        <div style="font-weight:700"><?= esc($it['title']) ?></div>
                        <?php if ($it['subtitle'] !== ''): ?>
                          <div style="font-size:0.75rem;color:var(--primary-600);font-weight:600"><?= esc($it['subtitle']) ?></div>
                        <?php endif; ?>
                        <?php if ($it['description'] !== ''): ?>
                          <div style="font-size:0.8125rem;color:var(--neutral-600);margin-top:2px"><?= esc(mb_strimwidth($it['description'], 0, 96, '...')) ?></div>
                        <?php endif; ?>
                      </div>
                    </div>
                  </td>
                  <td data-label="Label">
                    <?= $it['badge_text'] !== '' ? '<span class="chip chip--neutral">' . esc($it['badge_text']) . '</span>' : '-' ?>
                  </td>
                  <td data-label="Urutan" class="num"><?= (int) $it['sort_order'] ?></td>
                  <td data-label="Status">
                    <?= $it['is_active'] ? chip(['Tampil', 'success', 'check']) : chip(['Disembunyikan', 'neutral', 'minus']) ?>
                  </td>
                  <td data-actions>
                    <div class="row" style="gap:6px">
                      <a href="<?= site_url('cms?tab=' . urlencode($activeTab) . '&edit_item=' . urlencode($it['id']) . '#cms-item-form') ?>" class="btn btn-sm btn-secondary">Edit</a>
                      <form method="post" action="<?= site_url('cms/items/' . urlencode($it['id']) . '/delete') ?>" data-confirm="Hapus item '<?= esc($it['title'], 'attr') ?>' dari landing page?">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                      </form>
                    </div>
                  </td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>

      <!-- Form Tambah / Edit Item -->
      <section id="cms-item-form" class="surface stack" style="<?= $isEdit ? 'border:2px solid var(--primary-600)' : '' ?>">
        <div class="row-between">
          <h2><?= $isEdit ? 'Edit ' . esc($tabs[$activeTab]) : 'Tambah ' . esc($tabs[$activeTab]) ?></h2>
          <?php if ($isEdit): ?>
            <a href="<?= site_url('cms?tab=' . urlencode($activeTab)) ?>" class="btn btn-sm btn-secondary">+ Tambah Baru</a>
          <?php endif; ?>
        </div>

        <form method="post" action="<?= $itemAction ?>" enctype="multipart/form-data" class="stack">
          <?= csrf_field() ?>
          <input type="hidden" name="item_type" value="<?= esc($activeTab, 'attr') ?>">

          <div class="field">
            <label for="itTitle"><?= esc($labelHint[0]) ?></label>
            <input id="itTitle" type="text" name="title" required maxlength="140" value="<?= esc($fItem['title'], 'attr') ?>" class="input">
          </div>

          <div class="field">
            <label for="itSub"><?= esc($labelHint[1]) ?></label>
            <input id="itSub" type="text" name="subtitle" maxlength="140" value="<?= esc($fItem['subtitle'], 'attr') ?>" class="input">
          </div>

          <div class="form-grid form-grid-2">
            <div class="field">
              <label for="itBadge"><?= esc($labelHint[2]) ?></label>
              <input id="itBadge" type="text" name="badge_text" maxlength="60" value="<?= esc($fItem['badge_text'], 'attr') ?>" class="input">
            </div>
            <div class="field">
              <label for="itOrder">Urutan Tampil</label>
              <input id="itOrder" type="number" name="sort_order" min="0" max="999" value="<?= (int) $fItem['sort_order'] ?>" class="input">
            </div>
          </div>

          <div class="field">
            <label for="itDesc">Deskripsi Singkat</label>
            <textarea id="itDesc" name="description" rows="3" class="input"><?= esc($fItem['description']) ?></textarea>
          </div>

          <div class="field">
            <label for="itImg">Foto / Gambar (JPG/PNG/WebP ≤ <?= (int) $psCfg->imageMaxKb ?> KB)</label>
            <input id="itImg" type="file" name="image" accept="image/jpeg,image/png,image/webp" class="input" style="padding:8px">
            <?php if (! empty($fItem['image_url'])): ?>
              <div class="row" style="gap:10px;margin-top:6px">
                <img src="<?= esc($fItem['image_url'], 'attr') ?>" alt="" class="upload-thumb" style="width:64px;height:48px">
                <label class="row" style="gap:6px;font-size:0.8125rem;font-weight:400">
                  <input type="checkbox" name="remove_image" value="1">
                  <span>Hapus foto ini</span>
                </label>
              </div>
            <?php endif; ?>
          </div>

          <label class="row" style="gap:8px;font-size:0.875rem">
            <input type="checkbox" name="is_active" value="1" <?= $fItem['is_active'] ? 'checked' : '' ?>>
            <span>Tampilkan di Landing Page publik</span>
          </label>

          <button type="submit" class="btn btn-primary">
            <?= icon($isEdit ? 'check' : 'plus', 18) ?> <?= $isEdit ? 'Simpan Perubahan' : 'Tambahkan ke Landing Page' ?>
          </button>
        </form>
      </section>
    </div>
  <?php endif; ?>
</div>
<?= $this->endSection() ?>
