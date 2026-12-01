<?php
/**
 * Kartu sapaan Hari Nasional Indonesia — responsif penuh untuk layar mobile sempit (360px+) maupun PC.
 *
 * @var array<string, mixed> $activeTheme
 */
if (empty($activeTheme['active']) || empty($activeTheme['event'])) {
    return;
}
$ev    = $activeTheme['event'];
$motif = $activeTheme['palette']['motif'] ?? 'flag';
?>
<section class="national-banner" aria-label="Peringatan Hari Nasional">
  <div class="national-banner__head">
    <span class="national-emblem" aria-hidden="true">
      <?php if ($motif === 'flag'): ?>
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
          <rect x="3" y="4" width="18" height="6" rx="1" fill="#9E2A2B"/>
          <rect x="3" y="10" width="18" height="6" rx="1" fill="#FFFFFF" stroke="#C8D0D4"/>
          <line x1="3" y1="3" x2="3" y2="21" stroke="#5B666B" stroke-width="2" stroke-linecap="round"/>
        </svg>
      <?php elseif ($motif === 'starbook'): ?>
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
          <path d="M2 6h7a3 3 0 0 1 3 3v11a2 2 0 0 0-2-2H2z"/>
          <path d="M22 6h-7a3 3 0 0 0-3 3v11a2 2 0 0 1 2-2h8z"/>
          <circle cx="12" cy="4" r="1.6" fill="#D4942A" stroke="none"/>
        </svg>
      <?php elseif ($motif === 'batik'): ?>
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
          <ellipse cx="12" cy="7" rx="3" ry="5"/>
          <ellipse cx="12" cy="17" rx="3" ry="5"/>
          <ellipse cx="7" cy="12" rx="5" ry="3"/>
          <ellipse cx="17" cy="12" rx="5" ry="3"/>
          <circle cx="12" cy="12" r="1.6" fill="#C97A2B" stroke="none"/>
        </svg>
      <?php elseif ($motif === 'sunleaf'): ?>
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="12" cy="8" r="3.5" fill="#E0912D" stroke="none"/>
          <path d="M12 21v-8"/>
          <path d="M12 16c-3.5 0-6-2-6-5 3.5 0 6 2 6 5z"/>
          <path d="M12 14c3.5 0 6-2 6-5-3.5 0-6 2-6 5z"/>
        </svg>
      <?php else: ?>
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round">
          <rect x="6" y="6" width="12" height="12" rx="1"/>
          <rect x="6" y="6" width="12" height="12" rx="1" transform="rotate(45 12 12)"/>
        </svg>
      <?php endif; ?>
    </span>

    <div class="national-banner__body">
      <div class="national-banner__title">
        <strong><?= esc($ev['name']) ?></strong>
        <?php if (($activeTheme['source'] ?? '') === 'preview'): ?>
          <span class="chip chip--warning">Mode Pratinjau</span>
        <?php endif; ?>
      </div>
      <p class="national-banner__greeting"><?= esc($ev['greeting']) ?></p>
      <?php if (! empty($ev['activity_idea']) && can('teacher', 'admin', 'owner')): ?>
        <p class="national-banner__idea">
          <strong>Ide kegiatan PAUD:</strong> <?= esc($ev['activity_idea']) ?>
        </p>
      <?php endif; ?>
    </div>
  </div>

  <?php
    $hasTplBtn     = ! empty($ev['post_template']) && can('teacher', 'admin');
    $hasManageBtn  = can('admin', 'owner');
    $hasPreviewBtn = ($activeTheme['source'] ?? '') === 'preview';
  ?>
  <?php if ($hasTplBtn || $hasManageBtn || $hasPreviewBtn): ?>
    <div class="national-banner__actions no-print">
      <?php if ($hasTplBtn): ?>
        <a href="<?= site_url('feed?use_theme_tpl=1') ?>" class="btn btn-sm btn-primary">Pakai Templat Posting</a>
      <?php endif; ?>
      <?php if ($hasManageBtn): ?>
        <a href="<?= site_url('themes') ?>" class="btn btn-sm btn-secondary">Atur Tema</a>
      <?php endif; ?>
      <?php if ($hasPreviewBtn): ?>
        <a href="<?= current_url() . '?preview_theme=clear' ?>" class="btn btn-sm btn-secondary">Tutup Pratinjau</a>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</section>
