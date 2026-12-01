<?php
/**
 * Komponen kartu feed aktivitas:
 * - Menampilkan ikon gembok + audiens secara eksplisit (design.md §8)
 * - Tombol Edit & Hapus bagi penulis, admin cabang, atau direktris
 * - Thumbnail WebP cepat + lazy decoding + video HTTP Range 206 + dokumen PDF
 *
 * @var array<string, mixed> $post
 */
$mediaCount = count($post['media']);
$tagCount   = count($post['tagged']);
$altBase    = 'Foto aktivitas' . ($post['class'] !== null ? ' ' . $post['class']['name'] : '') . ($tagCount > 0 ? ', ' . $tagCount . ' anak' : '');
?>
<article class="feed-card" id="post-<?= esc($post['id'], 'attr') ?>">
  <div class="row-between" style="align-items:flex-start">
    <div style="display:flex;align-items:center;gap:10px;flex:1 1 200px;min-width:0">
      <span class="avatar"><?= esc(initials($post['author']['name'])) ?></span>
      <div style="min-width:0">
        <div style="font-weight:600;font-size:0.9375rem"><?= esc($post['author']['name']) ?></div>
        <div class="audience-line">
          <span><?= esc(relative_time($post['created_at'])) ?></span>
          <?php if (! empty($post['updated_at'])): ?>
            <span>(diperbarui)</span>
          <?php endif; ?>
          <span>·</span>
          <?= icon('lock', 13) ?>
          <span><?= esc($post['audience']) ?></span>
        </div>
      </div>
    </div>

    <?php if (! empty($post['can_edit']) || ! empty($post['can_delete'])): ?>
      <div class="row" style="gap:4px">
        <?php if (! empty($post['can_edit'])): ?>
          <a href="<?= site_url('feed?edit=' . urlencode($post['id']) . '#feedFormCard') ?>" class="btn btn-sm btn-secondary">Edit</a>
        <?php endif; ?>
        <?php if (! empty($post['can_delete'])): ?>
          <form method="post" action="<?= site_url('feed/' . $post['id'] . '/delete') ?>" data-confirm="Hapus aktivitas ini beserta medianya?">
            <?= csrf_field() ?>
            <button type="submit" class="btn btn-sm btn-text" style="color:var(--danger-600)">Hapus</button>
          </form>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>

  <?php if (! empty($post['body'])): ?>
    <p style="white-space:pre-line"><?= esc($post['body']) ?></p>
  <?php endif; ?>

  <?php if ($mediaCount > 0): ?>
    <div class="media-grid <?= $mediaCount > 1 ? 'media-grid--multi' : '' ?>" oncontextmenu="return false;">
      <?php foreach ($post['media'] as $idx => $m): ?>
        <?php
          $arStyle = (! empty($m['width']) && ! empty($m['height']) && $mediaCount === 1)
              ? 'style="aspect-ratio:' . (int) $m['width'] . '/' . (int) $m['height'] . ';max-height:460px"'
              : '';
        ?>
        <?php if ($m['type'] === 'video'): ?>
          <div class="media-frame" <?= $arStyle ?>>
            <video
              controls
              playsinline
              webkit-playsinline
              preload="metadata"
              controlsList="nodownload"
              <?php if (! empty($m['thumb_url'])): ?>poster="<?= esc($m['thumb_url'], 'attr') ?>"<?php endif; ?>
              src="<?= esc($m['url'], 'attr') ?>">
            </video>
          </div>
        <?php elseif ($m['type'] === 'document'): ?>
          <a href="<?= esc($m['url'], 'attr') ?>" target="_blank" rel="noopener" class="upload-item" style="text-decoration:none;color:var(--neutral-900)">
            <?= icon('file', 22) ?>
            <div style="flex:1">
              <div style="font-weight:700">Lampiran Dokumen PDF</div>
              <div style="font-size:0.75rem;color:var(--neutral-600)"><?= (int) ($m['size_kb'] ?? 0) ?> KB · Tautan aman berumur terbatas</div>
            </div>
            <span class="btn btn-sm btn-secondary">Buka PDF</span>
          </a>
        <?php else: ?>
          <div class="media-frame skeleton" <?= $arStyle ?>>
            <img
              class="lazy-media"
              loading="lazy"
              decoding="async"
              src="<?= esc($m['thumb_url'] ?: $m['url'], 'attr') ?>"
              data-full-src="<?= esc($m['url'], 'attr') ?>"
              width="<?= (int) ($m['width'] ?: 960) ?>"
              height="<?= (int) ($m['height'] ?: 640) ?>"
              alt="<?= esc($altBase . ($mediaCount > 1 ? ' #' . ($idx + 1) : ''), 'attr') ?>"
              style="cursor:zoom-in">
          </div>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if ($post['tagged'] !== []): ?>
    <div class="row" style="gap:6px">
      <?php foreach ($post['tagged'] as $t): ?>
        <a href="<?= site_url('children/' . $t['id']) ?>" class="chip chip--primary"><?= esc($t['name']) ?></a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</article>
