<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<?php
/**
 * Halaman Detail Aktivitas Anak + Reaksi Love + Komentar Bergaya Facebook (input di bawah).
 *
 * @var array<string, mixed> $post
 * @var array<string, mixed> $authUser
 */
$roleLabels = [
    'owner'   => 'Direktris',
    'admin'   => 'Admin',
    'teacher' => 'Guru',
    'parent'  => 'Wali',
];
$comments = $post['comments'] ?? [];
$myName   = (string) ($authUser['full_name'] ?? 'Saya');
?>
<div class="narrow-col stack-lg">
  <div class="row-between">
    <a href="<?= site_url('feed') ?>" class="btn btn-sm btn-secondary">&larr; Kembali ke Feed Aktivitas</a>
    <span style="font-size:0.8125rem;color:var(--neutral-600)">
      <?= number_format((int) ($post['view_count'] ?? 0), 0, ',', '.') ?> kali dilihat
    </span>
  </div>

  <?= view('partials/feed_card', ['post' => $post, 'isDetail' => true]) ?>

  <!-- Bagian Komentar Bergaya Facebook: Daftar di Atas, Inputan di Bawah -->
  <section id="comments" class="surface stack">
    <div class="row-between">
      <h2 style="font-size:1rem">Komentar (<?= esc((string) count($comments)) ?>)</h2>
    </div>

    <?php if ($comments === []): ?>
      <p style="font-size:0.875rem;color:var(--neutral-600);padding:6px 0">
        Belum ada komentar pada aktivitas ini. Jadilah yang pertama berkomentar!
      </p>
    <?php else: ?>
      <div class="fb-comment-list">
        <?php foreach ($comments as $c): ?>
          <?php $rLabel = $roleLabels[$c['author_role']] ?? ucfirst((string) $c['author_role']); ?>
          <div class="fb-comment-item">
            <span class="avatar" style="width:34px;height:34px;font-size:0.75rem;flex-shrink:0"><?= esc(initials((string) $c['author_name'])) ?></span>
            <div class="fb-comment-body-wrap">
              <div class="fb-comment-bubble">
                <div class="fb-comment-author">
                  <span><?= esc($c['author_name']) ?></span>
                  <span class="chip chip--neutral" style="font-size:0.625rem;padding:1px 6px"><?= esc($rLabel) ?></span>
                </div>
                <p class="fb-comment-text"><?= esc($c['body']) ?></p>
              </div>
              <div class="fb-comment-meta">
                <?php
                $cLiked = ! empty($c['liked_by_me']);
                $cCount = (int) ($c['like_count'] ?? 0);
                $cKey   = 'comment-' . $c['id'];
                ?>
                <div class="fb-like-pill <?= $cLiked ? 'is-liked' : '' ?>" style="min-height:24px" data-post-id="<?= esc($cKey, 'attr') ?>">
                  <form method="post" action="<?= site_url('feed/' . urlencode($post['id']) . '/comments/' . urlencode($c['id']) . '/like') ?>" class="js-like-form" data-post-id="<?= esc($cKey, 'attr') ?>" style="margin:0;display:inline-flex">
                    <?= csrf_field() ?>
                    <button type="submit" class="fb-like-heart js-like-btn <?= $cLiked ? 'is-liked' : '' ?>" style="min-height:22px;padding:0 5px 0 8px" aria-pressed="<?= $cLiked ? 'true' : 'false' ?>" aria-label="Sukai komentar">
                      <svg width="13" height="13" viewBox="0 0 24 24" fill="<?= $cLiked ? '#E11D48' : 'none' ?>" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                    </button>
                  </form>
                  <button type="button" class="fb-like-count-btn js-likes-list-btn" style="min-height:22px;font-size:0.75rem;padding:0 8px 0 2px" data-likes-url="<?= esc(site_url('feed/' . urlencode($post['id']) . '/comments/' . urlencode($c['id']) . '/likes'), 'attr') ?>" title="Lihat yang menyukai komentar">
                    <span class="js-like-count" data-post-id="<?= esc($cKey, 'attr') ?>"><?= number_format($cCount, 0, ',', '.') ?></span>
                  </button>
                </div>
                <span><?= esc(relative_time((string) $c['created_at'])) ?></span>
                <?php if (! empty($c['can_delete'])): ?>
                  <form method="post" action="<?= site_url('feed/' . urlencode($post['id']) . '/comments/' . urlencode($c['id']) . '/delete') ?>" data-confirm="Hapus komentar ini?" style="display:inline;margin:0">
                    <?= csrf_field() ?>
                    <button type="submit" class="fb-comment-del">Hapus</button>
                  </form>
                <?php endif; ?>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <!-- Input Komentar di Bagian Bawah (Gaya Facebook) -->
    <form method="post" action="<?= site_url('feed/' . urlencode($post['id']) . '/comments') ?>" class="fb-comment-composer" id="fbCommentForm">
      <?= csrf_field() ?>
      <span class="avatar" style="width:34px;height:34px;font-size:0.75rem;flex-shrink:0"><?= esc(initials($myName)) ?></span>
      <div class="fb-composer-box">
        <textarea
          id="commentBody"
          name="body"
          rows="1"
          maxlength="1500"
          required
          class="fb-composer-input"
          aria-label="Tulis komentar"
          placeholder="Tulis komentar sebagai <?= esc($myName, 'attr') ?>..."><?= esc((string) old('body')) ?></textarea>
        <button type="submit" class="fb-composer-send" title="Kirim Komentar" aria-label="Kirim Komentar">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
        </button>
      </div>
    </form>
  </section>

  <script>
    (function () {
      var ta   = document.getElementById('commentBody');
      var form = document.getElementById('fbCommentForm');
      if (!ta || !form) return;
      ta.addEventListener('input', function () {
        ta.style.height = 'auto';
        ta.style.height = Math.min(ta.scrollHeight, 110) + 'px';
      });
      ta.addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && !e.shiftKey) {
          e.preventDefault();
          if (ta.value.trim() !== '') form.submit();
        }
      });
    })();
  </script>
</div>
<?= $this->endSection() ?>
