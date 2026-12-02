<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<?php
/**
 * @var list<array<string, mixed>> $notifications
 * @var ?string                    $nextCursor
 */
?>
<div class="narrow-col stack-lg">
  <div class="row-between">
    <h1>Notifikasi</h1>
    <div class="row" style="gap:8px;flex-wrap:wrap">
      <button type="button" id="enableFcmPushBtn" class="btn btn-sm btn-secondary"><?= icon('bell', 16) ?> Aktifkan Push Perangkat</button>
      <form method="post" action="<?= site_url('notifications/test-push') ?>" style="margin:0">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-sm btn-primary">Tes Push</button>
      </form>
      <?php if ($notifications !== []): ?>
        <form method="post" action="<?= site_url('notifications/read') ?>">
          <?= csrf_field() ?>
          <button type="submit" class="btn btn-sm btn-text">Tandai Semua Dibaca</button>
        </form>
      <?php endif; ?>
    </div>
  </div>

  <?php if ($notifications === []): ?>
    <div class="empty-state">
      <h2>Belum ada notifikasi</h2>
      <p>Kabar kehadiran anak, aktivitas baru, dan status tagihan akan tercatat di sini.</p>
    </div>
  <?php else: ?>
    <div class="surface divide-list">
      <?php foreach ($notifications as $n): ?>
        <div class="row-between" style="<?= $n['read_at'] === null ? 'background:var(--primary-50);padding:10px;border-radius:5px' : '' ?>">
          <div style="flex:1 1 210px;min-width:0">
            <div style="font-weight:<?= $n['read_at'] === null ? '700' : '600' ?>"><?= esc($n['title']) ?></div>
            <div style="font-size:0.875rem;color:var(--neutral-600)"><?= esc($n['body']) ?></div>
            <div style="font-size:0.75rem;color:var(--neutral-600);margin-top:4px"><?= esc(relative_time($n['created_at'])) ?></div>
          </div>
          <?php if (! empty($n['link'])): ?>
            <?php
              $nLink = (string) $n['link'];
              $nHref = preg_match('#^https?://#i', $nLink) === 1 ? $nLink : site_url($nLink);
            ?>
            <a href="<?= esc($nHref, 'attr') ?>" class="btn btn-sm btn-secondary">Buka</a>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>

    <?php if ($nextCursor !== null): ?>
      <a href="<?= site_url('notifications?cursor=' . urlencode($nextCursor)) ?>" class="btn btn-secondary btn-block">Muat Lebih Lama</a>
    <?php endif; ?>
  <?php endif; ?>
</div>
<?= $this->endSection() ?>
