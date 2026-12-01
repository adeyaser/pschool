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

  <?php if ($post['tagged'] !== []): ?>
    <div class="row" style="gap:6px;flex-wrap:wrap">
      <?php foreach ($post['tagged'] as $t): ?>
        <a href="<?= site_url('children/' . $t['id']) ?>" class="chip chip--primary"><?= esc($t['name']) ?></a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <?php if (! empty($post['body'])): ?>
    <p style="white-space:pre-line"><?= esc($post['body']) ?></p>
  <?php endif; ?>

  <?php if ($mediaCount > 0): ?>
    <div class="media-grid <?= $mediaCount > 1 ? 'media-grid--multi' : '' ?>">
      <?php foreach ($post['media'] as $idx => $m): ?>
        <?php
          $arStyle = (! empty($m['width']) && ! empty($m['height']) && $mediaCount === 1)
              ? 'style="aspect-ratio:' . (int) $m['width'] . '/' . (int) $m['height'] . ';max-height:460px"'
              : '';
          $dlUrl = ! empty($m['url']) ? ($m['url'] . (str_contains((string) $m['url'], '?') ? '&dl=1' : '?dl=1')) : '#';
        ?>
        <?php if ($m['type'] === 'video'): ?>
          <div class="media-frame" <?= $arStyle ?>>
            <video
              controls
              playsinline
              webkit-playsinline
              preload="none"
              <?php if (! empty($m['thumb_url'])): ?>poster="<?= esc($m['thumb_url'], 'attr') ?>"<?php endif; ?>
              src="<?= esc($m['url'], 'attr') ?>">
            </video>
            <a href="<?= esc($dlUrl, 'attr') ?>" download class="media-dl-btn" title="Unduh video" aria-label="Unduh video">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
              <span>Unduh</span>
            </a>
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
            <a href="<?= esc($dlUrl, 'attr') ?>" download class="media-dl-btn" title="Unduh foto" aria-label="Unduh foto">
              <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
              <span>Unduh</span>
            </a>
          </div>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <!-- Baris Aksi Ringkas: Love + Count Langsung, Komentar, & Dilihat -->
  <?php
  $likeCount    = (int) ($post['like_count'] ?? 0);
  $likedByMe    = ! empty($post['liked_by_me']);
  $commentCount = (int) ($post['comment_count'] ?? 0);
  $viewCount    = (int) ($post['view_count'] ?? 0);
  ?>
  <div class="fb-stats-row">
    <div class="row" style="gap:6px;flex-wrap:wrap">
      <div class="fb-like-pill <?= $likedByMe ? 'is-liked' : '' ?>" data-post-id="<?= esc($post['id'], 'attr') ?>">
        <form method="post" action="<?= site_url('feed/' . urlencode($post['id']) . '/like') ?>" class="js-like-form" data-post-id="<?= esc($post['id'], 'attr') ?>" style="margin:0;display:inline-flex">
          <?= csrf_field() ?>
          <button type="submit" class="fb-like-heart js-like-btn <?= $likedByMe ? 'is-liked' : '' ?>" aria-pressed="<?= $likedByMe ? 'true' : 'false' ?>" aria-label="<?= $likedByMe ? 'Batal suka' : 'Sukai posting ini' ?>" title="<?= $likedByMe ? 'Batal suka' : 'Suka' ?>">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="<?= $likedByMe ? '#E11D48' : 'none' ?>" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
          </button>
        </form>
        <button type="button" class="fb-like-count-btn js-likes-list-btn" data-likes-url="<?= esc(site_url('feed/' . urlencode($post['id']) . '/likes'), 'attr') ?>" title="Lihat daftar yang menyukai">
          <span class="js-like-count" data-post-id="<?= esc($post['id'], 'attr') ?>"><?= number_format($likeCount, 0, ',', '.') ?></span>
        </button>
      </div>

      <?php if (empty($isDetail)): ?>
        <a href="<?= site_url('feed/' . urlencode($post['id']) . '#comments') ?>" class="fb-action-btn" style="width:auto;padding:5px 12px;border-radius:999px;border:1px solid var(--neutral-200)">
          <?= icon('chat', 15) ?>
          <span><?= number_format($commentCount, 0, ',', '.') ?> Komentar</span>
        </a>
      <?php else: ?>
        <a href="#comments" class="fb-action-btn" style="width:auto;padding:5px 12px;border-radius:999px;border:1px solid var(--neutral-200)">
          <?= icon('chat', 15) ?>
          <span><?= number_format($commentCount, 0, ',', '.') ?> Komentar</span>
        </a>
      <?php endif; ?>
    </div>

    <span class="row" style="gap:4px;font-size:0.8125rem;color:var(--neutral-600)" title="Jumlah dilihat (bertambah saat halaman detail dibuka)">
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
      <span><?= number_format($viewCount, 0, ',', '.') ?> dilihat</span>
    </span>
  </div>
</article>
