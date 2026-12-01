<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<?php /** @var array<string, mixed> $dash */ ?>
<div class="narrow-col stack-lg">
  <div class="row-between">
    <div>
      <div style="font-size:0.875rem;color:var(--neutral-600)"><?= esc($dash['school']['name'] ?? '') ?> · <?= esc(tgl(today_local())) ?></div>
      <h1>Kelas yang Anda Ampu</h1>
    </div>
    <a href="<?= site_url('feed') ?>" class="btn btn-primary btn-sm"><?= icon('camera', 18) ?> Posting Aktivitas</a>
  </div>

  <!-- Daftar Kelas & Tugas <=3 Tap -->
  <?php if ($dash['classes'] === []): ?>
    <div class="empty-state">
      <p>Anda belum ditugaskan pada kelas aktif. Hubungi admin cabang.</p>
    </div>
  <?php else: ?>
    <div class="stack">
      <?php foreach ($dash['classes'] as $c): ?>
        <section class="surface row-between">
          <div>
            <div class="row" style="gap:8px;margin-bottom:4px">
              <h2><?= esc($c['name']) ?></h2>
              <?= $c['today_saved']
                  ? chip(['Absensi tersimpan', 'success', 'check'])
                  : chip(['Belum diabsen hari ini', 'warning', 'clock']) ?>
            </div>
            <div style="font-size:0.875rem;color:var(--neutral-600)"><?= (int) $c['student_count'] ?> anak · Tahun ajaran <?= esc($c['academic_year']) ?></div>
          </div>
          <div class="row" style="gap:8px">
            <a href="<?= site_url('attendance?class_id=' . urlencode($c['id'])) ?>" class="btn <?= $c['today_saved'] ? 'btn-secondary' : 'btn-primary' ?>">
              <?= icon('check-sq', 18) ?> <?= $c['today_saved'] ? 'Ubah Absensi' : 'Isi Absensi' ?>
            </a>
          </div>
        </section>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <!-- Pengajuan Izin Wali -->
  <?php if ($dash['pending_leaves'] !== []): ?>
    <section class="surface stack">
      <div class="row-between">
        <h2>Pengajuan Izin dari Wali</h2>
        <span class="chip chip--warning"><?= count($dash['pending_leaves']) ?> menunggu</span>
      </div>
      <div class="divide-list">
        <?php foreach ($dash['pending_leaves'] as $lv): ?>
          <div class="row-between">
            <div>
              <strong><?= esc($lv['student_name']) ?></strong> <?= chip(attendance_label($lv['type'])) ?>
              <div style="font-size:0.875rem;color:var(--neutral-600)">
                <?= esc(tgl($lv['date_from'])) ?><?= $lv['date_to'] !== $lv['date_from'] ? ' – ' . esc(tgl($lv['date_to'])) : '' ?> · <?= esc($lv['reason']) ?>
              </div>
            </div>
            <div class="row" style="gap:8px">
              <form method="post" action="<?= site_url('leave-requests/' . $lv['id'] . '/review') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="decision" value="approve">
                <button type="submit" class="btn btn-sm btn-primary">Setujui</button>
              </form>
              <form method="post" action="<?= site_url('leave-requests/' . $lv['id'] . '/review') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="decision" value="reject">
                <button type="submit" class="btn btn-sm btn-secondary">Tolak</button>
              </form>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>

  <!-- Aktivitas Kelas Terbaru -->
  <section class="stack">
    <div class="row-between">
      <h2>Aktivitas Terbaru di Kelas</h2>
      <a href="<?= site_url('feed') ?>" class="btn btn-sm btn-text">Lihat Semua</a>
    </div>
    <?php if ($dash['recent_feed'] === []): ?>
      <div class="empty-state">
        <p>Belum ada aktivitas dibagikan minggu ini.</p>
        <a href="<?= site_url('feed') ?>" class="btn btn-sm btn-primary">Bagikan Foto/Video Pertama</a>
      </div>
    <?php else: ?>
      <?php foreach ($dash['recent_feed'] as $post): ?>
        <?= view('partials/feed_card', ['post' => $post]) ?>
      <?php endforeach; ?>
    <?php endif; ?>
  </section>
</div>
<?= $this->endSection() ?>
