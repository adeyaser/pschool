<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<?php
/**
 * @var array<string, mixed>       $authUser
 * @var Config\Pschool             $psCfg
 * @var array<string, mixed>       $feed
 * @var ?array<string, mixed>      $editPost
 * @var list<array<string, mixed>> $classes
 * @var list<array<string, mixed>> $students
 * @var list<array<string, mixed>> $branches
 * @var array<string, mixed>       $filter
 */
$isEditing      = isset($editPost) && is_array($editPost);
$formAction     = $isEditing ? site_url('feed/' . urlencode($editPost['id']) . '/update') : site_url('feed');
$selectedClass  = $isEditing ? (string) ($editPost['class_id'] ?? '') : (string) old('class_id', $classes[0]['id'] ?? '');
$selectedVis    = $isEditing ? (string) $editPost['visibility'] : (string) old('visibility', 'class');
$selectedTagIds = $isEditing ? (array) ($editPost['student_ids'] ?? []) : (array) (old('student_ids') ?? []);

$prefillBody = (string) old('body', $isEditing ? (string) ($editPost['body'] ?? '') : '');
if (! $isEditing && $prefillBody === '' && service('request')->getGet('use_theme_tpl') === '1' && ! empty($activeTheme['event']['post_template'])) {
    $prefillBody = (string) $activeTheme['event']['post_template'];
}
?>
<div class="narrow-col stack-lg">
  <!-- Form Buat / Edit Posting Aktivitas (Guru, Admin, & Direktris) -->
  <?php if (can('teacher', 'admin', 'owner')): ?>
    <section id="feedFormCard" class="surface stack" style="<?= $isEditing ? 'border:2px solid var(--primary-600)' : '' ?>">
      <div class="row-between">
        <h2><?= $isEditing ? 'Edit Posting Aktivitas' : 'Bagikan Aktivitas atau Pengumuman' ?></h2>
        <?php if ($isEditing): ?>
          <a href="<?= site_url('feed') ?>" class="btn btn-sm btn-secondary">Batal Edit</a>
        <?php endif; ?>
      </div>

      <div id="uploadErrorBox" class="alert alert--danger" role="alert" style="display:none"></div>

      <form id="feedPostForm" method="post" action="<?= $formAction ?>" enctype="multipart/form-data" class="stack">
        <?= csrf_field() ?>

        <?php if (! $isEditing && can('owner') && $branches !== []): ?>
          <div class="field" id="ownerSchoolWrap" style="display:<?= $selectedClass === '' ? 'flex' : 'none' ?>">
            <label for="postSchoolSelect">Cabang Tujuan Pengumuman</label>
            <select id="postSchoolSelect" name="school_id" class="input">
              <?php foreach ($branches as $b): ?>
                <option value="<?= esc($b['id'], 'attr') ?>" <?= ($filter['school_id'] ?? '') === $b['id'] ? 'selected' : '' ?>>
                  <?= esc($b['code']) ?> — <?= esc($b['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        <?php endif; ?>

        <div class="form-grid form-grid-2">
          <div class="field">
            <label for="postClassSelect">Sasaran Kelas / Cabang</label>
            <select id="postClassSelect" name="class_id" class="input">
              <?php if (can('admin', 'owner') || ($isEditing && $selectedClass === '')): ?>
                <option value="" <?= $selectedClass === '' ? 'selected' : '' ?>>Pengumuman Seluruh Cabang</option>
              <?php endif; ?>
              <?php foreach ($classes as $c): ?>
                <option value="<?= esc($c['id'], 'attr') ?>" <?= $selectedClass === $c['id'] ? 'selected' : '' ?>>
                  <?= esc($c['name']) ?><?= can('owner') ? ' (' . esc($c['school_code']) . ')' : '' ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="field" id="visibilityFieldWrap">
            <label for="postVisibility">Siapa yang Dapat Melihat</label>
            <select id="postVisibility" name="visibility" class="input">
              <option value="class" <?= $selectedVis === 'class' ? 'selected' : '' ?>>Seluruh wali di kelas ini</option>
              <option value="tagged_only" <?= $selectedVis === 'tagged_only' ? 'selected' : '' ?>>Hanya wali anak yang ditandai</option>
            </select>
          </div>
        </div>

        <div class="field">
          <label for="postBody">Cerita Singkat Kegiatan</label>
          <textarea id="postBody" name="body" class="input" rows="3" maxlength="5000"><?= esc($prefillBody) ?></textarea>
          <span class="field-hint">Tulis aktivitas belajar, motorik, atau capaian anak hari ini.</span>
        </div>

        <!-- Daftar Media Saat Ini (Khusus Mode Edit — Dapat Dihapus Satuan) -->
        <?php if ($isEditing && ! empty($editPost['media'])): ?>
          <div class="field">
            <label>Media Saat Ini pada Posting (Centang untuk menghapus)</label>
            <div class="upload-preview-list" id="existingMediaList">
              <?php foreach ($editPost['media'] as $em): ?>
                <label class="upload-item existing-media-item" style="cursor:pointer">
                  <?php if ($em['type'] === 'image' || ! empty($em['thumb_url'])): ?>
                    <img class="upload-thumb" src="<?= esc($em['thumb_url'] ?: $em['url'], 'attr') ?>" alt="">
                  <?php else: ?>
                    <span class="upload-thumb" style="display:inline-flex;align-items:center;justify-content:center;color:var(--primary-600)">
                      <?= icon($em['type'] === 'document' ? 'file' : 'camera', 22) ?>
                    </span>
                  <?php endif; ?>
                  <div style="flex:1;min-width:0">
                    <div style="font-weight:600">
                      <?= $em['type'] === 'video' ? 'Video Kegiatan' : ($em['type'] === 'document' ? 'Dokumen PDF' : 'Foto WebP') ?>
                    </div>
                    <div style="font-size:0.75rem;color:var(--neutral-600)"><?= (int) ($em['size_kb'] ?? 0) ?> KB · Tersimpan</div>
                  </div>
                  <span class="row" style="gap:6px;font-size:0.8125rem;color:var(--danger-600);font-weight:600">
                    <input type="checkbox" name="remove_media_ids[]" value="<?= esc($em['id'], 'attr') ?>" data-existing-media-remove>
                    <span>Hapus</span>
                  </span>
                </label>
              <?php endforeach; ?>
            </div>
          </div>
        <?php endif; ?>

        <div class="field">
          <label for="mediaInput"><?= $isEditing ? 'Tambah Foto, Video, atau PDF Baru' : 'Foto, Video, atau Dokumen PDF' ?></label>
          <input
            id="mediaInput"
            type="file"
            name="media[]"
            multiple
            accept="image/jpeg,image/png,image/webp,video/mp4,video/webm,video/quicktime,application/pdf"
            class="input"
            style="padding:9px 12px">
          <span class="field-hint">
            Foto dikompresi otomatis ke WebP maks. <strong><?= number_format($psCfg->imageMaxKb, 0, ',', '.') ?> KB</strong> ·
            Video maks. <strong><?= number_format($psCfg->videoMaxKb, 0, ',', '.') ?> KB</strong> (<?= (int) $psCfg->videoMaxSeconds ?> dtk) ·
            Dokumen PDF maks. <strong><?= number_format($psCfg->docMaxKb, 0, ',', '.') ?> KB</strong>.
          </span>
        </div>

        <div id="uploadPreviewList" class="upload-preview-list"></div>

        <!-- Penandaan Siswa dengan Select2 Multi-Select Pencarian Cepat -->
        <div id="studentTagSection" class="field">
          <div class="row-between">
            <label for="studentSelect2">Tandai Siswa (Ketik Nama untuk Mencari)</label>
            <div class="row" style="gap:8px;font-size:0.75rem">
              <button type="button" id="s2SelectAllBtn" class="btn btn-sm btn-text" style="min-height:28px;padding:2px 8px">Pilih Semua Kelas Ini</button>
              <button type="button" id="s2ClearAllBtn" class="btn btn-sm btn-text" style="min-height:28px;padding:2px 8px;color:var(--neutral-600)">Kosongkan</button>
            </div>
          </div>

          <select
            id="studentSelect2"
            name="student_ids[]"
            multiple
            class="input"
            data-ps-select2
            data-placeholder="Cari & pilih siswa yang ditandai...">
            <?php foreach ($students as $st): ?>
              <?php
                $stLabel = $st['full_name'] . (! empty($st['nickname']) ? ' (' . $st['nickname'] . ')' : '');
                $isSelected = in_array($st['id'], $selectedTagIds, true);
              ?>
              <option
                value="<?= esc($st['id'], 'attr') ?>"
                data-class-id="<?= esc((string) ($st['class_id'] ?? ''), 'attr') ?>"
                data-photo-consent="<?= $st['photo_consent'] ? '1' : '0' ?>"
                <?= $isSelected ? 'selected' : '' ?>>
                <?= esc($stLabel) ?>
              </option>
            <?php endforeach; ?>
          </select>
          <span class="field-hint">
            Siswa tanpa izin foto wali otomatis terkunci di daftar pilihan apabila posting menyertakan foto/video/dokumen.
          </span>
        </div>

        <div id="uploadProgressWrap" style="display:none" class="stack">
          <div class="progress-track"><div id="uploadProgressFill" class="progress-fill"></div></div>
          <div id="uploadProgressText" style="font-size:0.8125rem;color:var(--neutral-600)">Menyiapkan unggahan...</div>
        </div>

        <div class="row" style="gap:8px">
          <button type="submit" id="postSubmitBtn" class="btn btn-primary" style="flex:1">
            <?= icon($isEditing ? 'check' : 'camera', 18) ?>
            <?= $isEditing ? 'Simpan Perubahan Posting' : 'Bagikan Sekarang' ?>
          </button>
          <?php if ($isEditing): ?>
            <a href="<?= site_url('feed') ?>" class="btn btn-secondary">Batal</a>
          <?php endif; ?>
        </div>
      </form>
    </section>
  <?php endif; ?>

  <!-- Filter Feed -->
  <?php if (can('parent') && count($students) > 1): ?>
    <div class="pill-bar">
      <a href="<?= site_url('feed') ?>" class="pill-tab <?= empty($filter['student_id']) ? 'is-active' : '' ?>">Semua Anak</a>
      <?php foreach ($students as $st): ?>
        <a href="<?= site_url('feed?student_id=' . urlencode($st['id'])) ?>"
           class="pill-tab <?= ($filter['student_id'] ?? '') === $st['id'] ? 'is-active' : '' ?>">
          <?= esc($st['nickname'] ?: $st['full_name']) ?>
        </a>
      <?php endforeach; ?>
    </div>
  <?php elseif (can('owner') && $branches !== []): ?>
    <div class="pill-bar">
      <a href="<?= site_url('feed') ?>" class="pill-tab <?= empty($filter['school_id']) ? 'is-active' : '' ?>">Semua Cabang</a>
      <?php foreach ($branches as $b): ?>
        <a href="<?= site_url('feed?school_id=' . urlencode($b['id'])) ?>"
           class="pill-tab <?= ($filter['school_id'] ?? '') === $b['id'] ? 'is-active' : '' ?>">
          <?= esc($b['code']) ?> · <?= esc($b['name']) ?>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <!-- Daftar Feed (Pagination Scroll Otomatis per 3 Postingan) -->
  <?php if ($feed['items'] === []): ?>
    <div class="empty-state">
      <h2>Belum ada aktivitas tercatat</h2>
      <p>Kiriman kegiatan belajar dan pengumuman kelas akan muncul di halaman ini.</p>
    </div>
  <?php else: ?>
    <div class="stack" id="feedList">
      <?php foreach ($feed['items'] as $post): ?>
        <?= view('partials/feed_card', ['post' => $post]) ?>
      <?php endforeach; ?>
    </div>

    <?php
      $baseFilter = array_filter([
          'class_id'   => $filter['class_id'] ?? null,
          'student_id' => $filter['student_id'] ?? null,
          'school_id'  => $filter['school_id'] ?? null,
      ]);
      $nextCursor = $feed['next_cursor'] ?? null;
    ?>
    <div id="feedSentinel"
         data-next-cursor="<?= esc((string) ($nextCursor ?? ''), 'attr') ?>"
         data-base-url="<?= esc(site_url('feed' . ($baseFilter !== [] ? '?' . http_build_query($baseFilter) : '')), 'attr') ?>"
         style="padding:8px 0;text-align:center">
      <?php if (! empty($nextCursor)): ?>
        <button type="button" id="feedLoadMoreBtn" class="btn btn-secondary btn-block">
          Muat 3 Aktivitas Berikutnya
        </button>
        <div id="feedLoader" style="display:none;padding:12px;font-size:0.875rem;color:var(--neutral-600)">
          Memuat 3 aktivitas berikutnya...
        </div>
      <?php else: ?>
        <div style="font-size:0.8125rem;color:var(--neutral-600);padding:8px 0">
          Semua aktivitas telah ditampilkan.
        </div>
      <?php endif; ?>
    </div>

    <script>
      (function () {
        var listEl   = document.getElementById('feedList');
        var sentinel = document.getElementById('feedSentinel');
        var btn      = document.getElementById('feedLoadMoreBtn');
        var loader   = document.getElementById('feedLoader');
        if (!listEl || !sentinel) return;

        var cursor  = sentinel.getAttribute('data-next-cursor') || '';
        var baseUrl = sentinel.getAttribute('data-base-url') || '';
        var loading = false;

        function hydrateMedia(root) {
          root.querySelectorAll('img.lazy-media').forEach(function (img) {
            var done = function () {
              img.classList.add('is-loaded');
              if (img.parentElement) img.parentElement.classList.remove('skeleton');
            };
            if (img.complete && img.naturalWidth > 0) {
              done();
            } else {
              img.addEventListener('load', done, { once: true });
              img.addEventListener('error', done, { once: true });
            }
          });
        }

        function loadMore() {
          if (loading || !cursor) return;
          loading = true;
          if (btn) btn.style.display = 'none';
          if (loader) loader.style.display = 'block';

          var sep = baseUrl.indexOf('?') === -1 ? '?' : '&';
          var url = baseUrl + sep + 'partial=1&cursor=' + encodeURIComponent(cursor);

          fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) { return r.json(); })
            .then(function (json) {
              if (json && json.ok && json.html) {
                var tmp = document.createElement('div');
                tmp.innerHTML = json.html;
                var nodes = Array.prototype.slice.call(tmp.children);
                nodes.forEach(function (node) {
                  listEl.appendChild(node);
                  hydrateMedia(node);
                });
              }
              cursor = (json && json.next_cursor) ? String(json.next_cursor) : '';
              sentinel.setAttribute('data-next-cursor', cursor);

              if (!cursor) {
                if (btn) btn.remove();
                if (loader) loader.remove();
                var endNote = document.createElement('div');
                endNote.style.cssText = 'font-size:0.8125rem;color:var(--neutral-600);padding:8px 0';
                endNote.textContent = 'Semua aktivitas telah ditampilkan.';
                sentinel.appendChild(endNote);
                if (io) io.disconnect();
              } else {
                if (btn) btn.style.display = '';
                if (loader) loader.style.display = 'none';
              }
            })
            .catch(function () {
              if (btn) btn.style.display = '';
              if (loader) loader.style.display = 'none';
            })
            .finally(function () {
              loading = false;
            });
        }

        if (btn) {
          btn.addEventListener('click', loadMore);
        }

        var io = null;
        if ('IntersectionObserver' in window && cursor) {
          io = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
              if (entry.isIntersecting) loadMore();
            });
          }, { rootMargin: '240px 0px' });
          io.observe(sentinel);
        }
      })();
    </script>
  <?php endif; ?>
</div>
<?= $this->endSection() ?>
