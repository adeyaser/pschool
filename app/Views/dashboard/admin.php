<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<?php
/** @var array<string, mixed> $dash */
$school  = $dash['school'];
$finance = $dash['finance'];
?>
<div class="stack-lg">
  <div class="row-between">
    <div>
      <div style="font-size:0.875rem;color:var(--neutral-600)">Cabang Aktif · <?= esc(tgl(today_local())) ?></div>
      <h1><?= esc($school['name'] ?? 'Cabang Sekolah') ?></h1>
    </div>
    <div class="row">
      <a href="<?= site_url('reports') ?>" class="btn btn-sm btn-secondary"><?= icon('chart', 16) ?> Rekonsiliasi & Ekspor</a>
      <a href="<?= site_url('feed') ?>" class="btn btn-sm btn-secondary"><?= icon('image', 16) ?> Buat Pengumuman</a>
      <a href="<?= site_url('invoices/create') ?>" class="btn btn-sm btn-primary"><?= icon('plus', 16) ?> Terbitkan Tagihan</a>
    </div>
  </div>

  <?php if ($dash['pending_deletions'] > 0): ?>
    <div class="alert alert--warning">
      <?= icon('lock', 18) ?>
      <div>
        Ada <strong><?= (int) $dash['pending_deletions'] ?> permintaan penghapusan data anak</strong> yang perlu diproses.
        <a href="<?= site_url('privacy-requests') ?>" style="margin-left:8px;font-weight:700">Proses Sekarang</a>
      </div>
    </div>
  <?php endif; ?>

  <div class="kpi-grid">
    <div class="kpi-box">
      <div class="kpi-label">Kelas Aktif</div>
      <div class="kpi-value"><?= count($dash['classes']) ?></div>
      <div class="kpi-sub"><?= array_sum(array_column($dash['classes'], 'student_count')) ?> siswa terdaftar</div>
    </div>
    <div class="kpi-box">
      <div class="kpi-label">Dana Masuk</div>
      <div class="kpi-value" style="color:var(--success-600)"><?= esc(rupiah($finance['collected'])) ?></div>
      <div class="kpi-sub">Dari total <?= esc(rupiah($finance['billed'])) ?></div>
    </div>
    <div class="kpi-box">
      <div class="kpi-label">Piutang Berjalan</div>
      <div class="kpi-value"><?= esc(rupiah($finance['outstanding'])) ?></div>
      <div class="kpi-sub"><?= (int) $finance['open_count'] ?> tagihan aktif</div>
    </div>
    <div class="kpi-box">
      <div class="kpi-label">Tagihan Terlambat</div>
      <div class="kpi-value" style="color:<?= $finance['overdue_count'] > 0 ? 'var(--danger-600)' : 'var(--neutral-900)' ?>">
        <?= (int) $finance['overdue_count'] ?>
      </div>
      <div class="kpi-sub"><a href="<?= site_url('invoices?status=overdue') ?>">Lihat rincian</a></div>
    </div>
  </div>

  <div class="two-col">
    <!-- Status Absensi Kelas Hari Ini -->
    <section class="surface stack">
      <div class="row-between">
        <h2>Absensi Kelas Hari Ini</h2>
        <a href="<?= site_url('attendance') ?>" class="btn btn-sm btn-text">Buka Absensi</a>
      </div>

      <?php if ($dash['classes'] === []): ?>
        <div class="empty-state">
          <p>Belum ada kelas di cabang ini.</p>
          <a href="<?= site_url('classes') ?>" class="btn btn-sm btn-primary">Tambah Kelas</a>
        </div>
      <?php else: ?>
        <div class="divide-list">
          <?php foreach ($dash['classes'] as $c): ?>
            <div class="row-between">
              <div>
                <div style="font-weight:600"><?= esc($c['name']) ?></div>
                <div style="font-size:0.8125rem;color:var(--neutral-600)">
                  <?= (int) $c['student_count'] ?> siswa · Guru: <?= esc(implode(', ', array_column($c['teachers'], 'name')) ?: 'Belum ditentukan') ?>
                </div>
              </div>
              <div class="row" style="gap:8px">
                <?php if ($c['att_saved']): ?>
                  <?= chip([$c['att_present'] . ' hadir', 'success', 'check']) ?>
                  <?php if ($c['att_non_present'] > 0): ?>
                    <?= chip([$c['att_non_present'] . ' tidak hadir', 'warning', 'clock']) ?>
                  <?php endif; ?>
                <?php else: ?>
                  <a href="<?= site_url('attendance?class_id=' . urlencode($c['id'])) ?>" class="btn btn-sm btn-secondary">Isi Absensi</a>
                <?php endif; ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>

    <!-- Izin Tertunda & Pembayaran Terbaru -->
    <div class="stack">
      <section class="surface stack">
        <div class="row-between">
          <h2>Pengajuan Izin Menunggu</h2>
          <a href="<?= site_url('leave-requests') ?>" class="btn btn-sm btn-text">Semua</a>
        </div>
        <?php if ($dash['pending_leaves'] === []): ?>
          <p style="font-size:0.875rem;color:var(--neutral-600)">Tidak ada pengajuan izin yang menunggu persetujuan.</p>
        <?php else: ?>
          <div class="divide-list">
            <?php foreach ($dash['pending_leaves'] as $lv): ?>
              <div class="stack" style="gap:8px">
                <div>
                  <strong><?= esc($lv['student_name']) ?></strong>
                  <?= chip(attendance_label($lv['type'])) ?>
                  <div style="font-size:0.8125rem;color:var(--neutral-600)">
                    <?= esc(tgl($lv['date_from'])) ?> · <?= esc($lv['reason']) ?>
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
        <?php endif; ?>
      </section>

      <section class="surface stack">
        <div class="row-between">
          <h2>Pembayaran Terakhir</h2>
          <a href="<?= site_url('invoices') ?>" class="btn btn-sm btn-text">Semua Tagihan</a>
        </div>
        <?php if ($dash['recent_payments'] === []): ?>
          <p style="font-size:0.875rem;color:var(--neutral-600)">Belum ada pembayaran tercatat.</p>
        <?php else: ?>
          <div class="divide-list">
            <?php foreach ($dash['recent_payments'] as $p): ?>
              <div class="row-between" style="font-size:0.875rem">
                <div>
                  <div style="font-weight:600"><?= esc($p['student_name']) ?></div>
                  <div style="font-size:0.75rem;color:var(--neutral-600)"><?= esc($p['title']) ?> · <?= strtoupper(esc((string) $p['method'])) ?></div>
                </div>
                <div style="text-align:right">
                  <div style="font-weight:700;color:var(--success-600)"><?= esc(rupiah($p['amount'])) ?></div>
                  <div style="font-size:0.75rem;color:var(--neutral-600)"><?= esc(tgl($p['paid_at'])) ?></div>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </section>
    </div>
  </div>
</div>
<?= $this->endSection() ?>
