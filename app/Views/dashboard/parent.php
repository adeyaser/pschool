<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<?php
/** @var array<string, mixed> $dash */
$children = $dash['children'];
$child    = $dash['active_child'];
?>
<div class="narrow-col stack-lg">
  <?php if ($child === null): ?>
    <div class="empty-state">
      <h2>Data anak belum terhubung</h2>
      <p>Hubungi admin cabang sekolah untuk menautkan akun wali Anda dengan data siswa.</p>
    </div>
  <?php else: ?>
    <!-- Pemilih Anak (muncul bila wali memiliki >1 anak, termasuk lintas cabang) -->
    <?php if (count($children) > 1): ?>
      <div class="pill-bar" role="tablist" aria-label="Pilih anak">
        <?php foreach ($children as $ch): ?>
          <a href="<?= site_url('dashboard?child=' . urlencode($ch['id'])) ?>"
             class="pill-tab <?= $ch['id'] === $child['id'] ? 'is-active' : '' ?>">
            <span><?= esc($ch['nickname'] ?: $ch['full_name']) ?></span>
            <?php if (! empty($ch['class_name'])): ?>
              <span style="opacity:0.8;font-size:0.75rem">· <?= esc($ch['class_name']) ?></span>
            <?php endif; ?>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <!-- Kartu Ringkasan Anak Hari Ini -->
    <section class="surface stack">
      <div class="row-between">
        <div class="row" style="gap:12px">
          <span class="avatar" style="width:48px;height:48px;font-size:1rem"><?= esc(initials($child['full_name'])) ?></span>
          <div>
            <h1 style="font-size:1.25rem"><?= esc($child['full_name']) ?></h1>
            <div style="font-size:0.875rem;color:var(--neutral-600)">
              <?= esc($child['class_name'] ?: 'Belum masuk kelas') ?> · <?= esc($child['school_name']) ?>
            </div>
          </div>
        </div>
        <?= chip(attendance_label($dash['today_status'])) ?>
      </div>

      <div class="row" style="gap:8px;padding-top:4px">
        <a href="<?= site_url('children/' . $child['id']) ?>" class="btn btn-sm btn-secondary">Rekap Kehadiran & Profil</a>
        <a href="<?= site_url('milestones?student_id=' . urlencode($child['id'])) ?>" class="btn btn-sm btn-secondary">Perkembangan Anak</a>
        <a href="<?= site_url('messages') ?>" class="btn btn-sm btn-secondary">Pesan Guru</a>
        <a href="<?= site_url('leave-requests') ?>" class="btn btn-sm btn-secondary">Ajukan Izin</a>
      </div>
    </section>

    <!-- Tagihan Aktif Anak (Tone ramah tanpa menakut-nakuti, design.md §7) -->
    <?php if ($dash['open_invoices'] !== []): ?>
      <section class="stack" style="gap:10px">
        <div class="row-between">
          <h2>Tagihan Perlu Dibayar</h2>
          <a href="<?= site_url('invoices') ?>" class="btn btn-sm btn-text">Riwayat Tagihan</a>
        </div>

        <?php foreach ($dash['open_invoices'] as $inv): ?>
          <div class="surface row-between">
            <div>
              <div class="row" style="gap:8px;margin-bottom:4px">
                <strong><?= esc($inv['title']) ?></strong>
                <?= chip(invoice_label($inv['effective_status'])) ?>
              </div>
              <div style="font-size:0.875rem;color:var(--neutral-600)">
                <?= esc($inv['title']) ?> jatuh tempo <?= esc(tgl($inv['due_date'])) ?>
              </div>
              <div style="font-size:1.25rem;font-weight:700;margin-top:4px"><?= esc(rupiah($inv['remaining_amount'])) ?></div>
            </div>
            <a href="<?= site_url('invoices/' . $inv['id']) ?>" class="btn btn-primary">Bayar</a>
          </div>
        <?php endforeach; ?>
      </section>
    <?php endif; ?>

    <!-- Aktivitas Terbaru Anak -->
    <section class="stack">
      <div class="row-between">
        <h2>Aktivitas Terbaru <?= esc($child['nickname'] ?: strtok($child['full_name'], ' ')) ?></h2>
        <a href="<?= site_url('feed?student_id=' . urlencode($child['id'])) ?>" class="btn btn-sm btn-text">Semua Aktivitas</a>
      </div>

      <?php if ($dash['feed'] === []): ?>
        <div class="empty-state">
          <p>Belum ada kiriman aktivitas terbaru untuk <?= esc($child['nickname'] ?: $child['full_name']) ?>.</p>
        </div>
      <?php else: ?>
        <?php foreach ($dash['feed'] as $post): ?>
          <?= view('partials/feed_card', ['post' => $post]) ?>
        <?php endforeach; ?>
      <?php endif; ?>
    </section>
  <?php endif; ?>
</div>
<?= $this->endSection() ?>
