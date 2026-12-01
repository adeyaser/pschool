<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<?php
/** @var array<string, mixed> $dash */
$totals   = $dash['totals'];
$selected = $dash['selected_branch'];
?>
<div class="stack-lg">
  <!-- Pemilih Cabang Yayasan -->
  <div class="row-between">
    <div class="pill-bar" role="tablist" aria-label="Filter cabang yayasan">
      <a href="<?= site_url('dashboard?branch=all') ?>" class="pill-tab <?= $selected === null ? 'is-active' : '' ?>">
        Semua Cabang (<?= count($dash['branches']) ?>)
      </a>
      <?php foreach ($dash['branches'] as $b): ?>
        <a href="<?= site_url('dashboard?branch=' . urlencode($b['id'])) ?>" class="pill-tab <?= $selected === $b['id'] ? 'is-active' : '' ?>">
          <?= esc($b['code']) ?> · <?= esc($b['name']) ?>
        </a>
      <?php endforeach; ?>
    </div>

    <div class="row">
      <a href="<?= site_url('reports') ?>" class="btn btn-sm btn-secondary"><?= icon('chart', 16) ?> Rekonsiliasi & Ekspor</a>
      <a href="<?= site_url('branches') ?>" class="btn btn-sm btn-secondary"><?= icon('building', 16) ?> Kelola Cabang</a>
      <a href="<?= site_url('invoices/create') ?>" class="btn btn-sm btn-primary"><?= icon('plus', 16) ?> Terbitkan Tagihan</a>
    </div>
  </div>

  <?php if ($dash['pending_deletions'] > 0): ?>
    <div class="alert alert--warning">
      <?= icon('lock', 18) ?>
      <div style="flex:1">
        <strong><?= (int) $dash['pending_deletions'] ?> permintaan penghapusan data (UU PDP)</strong> menunggu ditinjau.
        <a href="<?= site_url('privacy-requests') ?>" style="margin-left:8px;font-weight:700">Buka Antrean</a>
      </div>
    </div>
  <?php endif; ?>

  <!-- KPI Lintas Cabang -->
  <div class="kpi-grid">
    <div class="kpi-box">
      <div class="kpi-label">Siswa Aktif</div>
      <div class="kpi-value"><?= number_format($totals['students'], 0, ',', '.') ?></div>
      <div class="kpi-sub"><?= (int) $totals['classes'] ?> kelas aktif</div>
    </div>
    <div class="kpi-box">
      <div class="kpi-label">Kehadiran Hari Ini</div>
      <div class="kpi-value"><?= $totals['recorded'] > 0 ? $totals['attendance_rate'] . '%' : 'Belum diisi' ?></div>
      <div class="kpi-sub"><?= (int) $totals['present'] ?> hadir dari <?= (int) $totals['recorded'] ?> tercatat</div>
    </div>
    <div class="kpi-box">
      <div class="kpi-label">Dana Terkumpul</div>
      <div class="kpi-value"><?= esc(rupiah($totals['collected'])) ?></div>
      <div class="kpi-sub"><?= (int) $totals['collection_rate'] ?>% dari <?= esc(rupiah($totals['billed'])) ?></div>
    </div>
    <div class="kpi-box">
      <div class="kpi-label">Melewati Jatuh Tempo</div>
      <div class="kpi-value" style="color:<?= $totals['overdue'] > 0 ? 'var(--danger-600)' : 'var(--success-600)' ?>">
        <?= esc(rupiah($totals['overdue'])) ?>
      </div>
      <div class="kpi-sub">Sisa piutang: <?= esc(rupiah($totals['outstanding'])) ?></div>
    </div>
  </div>

  <!-- Tabel Perbandingan Performa Tiap Cabang -->
  <section class="stack">
    <div class="row-between">
      <h2>Kinerja Operasional & Keuangan per Cabang</h2>
      <span style="font-size:0.875rem;color:var(--neutral-600)">Tanggal: <?= esc(tgl(today_local())) ?></span>
    </div>

    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Cabang</th>
            <th class="num">Siswa / Kelas</th>
            <th>Kehadiran Hari Ini</th>
            <th class="num">Tertagih</th>
            <th class="num">Lunas Masuk</th>
            <th class="num">Terlambat</th>
            <th>Tindakan</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($dash['branches'] as $b): ?>
            <tr>
              <td>
                <div style="font-weight:700"><?= esc($b['name']) ?> <span class="chip chip--neutral"><?= esc($b['code']) ?></span></div>
                <div style="font-size:0.75rem;color:var(--neutral-600)"><?= esc($b['address'] ?: '-') ?></div>
              </td>
              <td data-label="Siswa / Kelas" class="num"><?= (int) $b['students'] ?> / <?= (int) $b['classes'] ?></td>
              <td data-label="Kehadiran">
                <?php if ($b['recorded'] > 0): ?>
                  <?= chip(['Hadir ' . $b['present'] . '/' . $b['recorded'], 'success', 'check']) ?>
                <?php else: ?>
                  <?= chip(['Belum diisi', 'neutral', 'minus']) ?>
                <?php endif; ?>
              </td>
              <td data-label="Tertagih" class="num"><?= esc(rupiah($b['billed'])) ?></td>
              <td data-label="Lunas Masuk" class="num" style="color:var(--success-600);font-weight:600"><?= esc(rupiah($b['collected'])) ?></td>
              <td data-label="Terlambat" class="num" style="color:<?= $b['overdue'] > 0 ? 'var(--danger-600)' : 'var(--neutral-600)' ?>;font-weight:600">
                <?= esc(rupiah($b['overdue'])) ?>
              </td>
              <td data-actions>
                <div class="row" style="gap:6px">
                  <a href="<?= site_url('students?school_id=' . urlencode($b['id'])) ?>" class="btn btn-sm btn-secondary">Siswa</a>
                  <a href="<?= site_url('invoices?school_id=' . urlencode($b['id'])) ?>" class="btn btn-sm btn-secondary">Tagihan</a>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>

  <!-- Jejak Audit Terbaru -->
  <section class="surface stack">
    <div class="row-between">
      <h2>Jejak Audit Terbaru</h2>
      <span style="font-size:0.75rem;color:var(--neutral-600)">Tanpa data pribadi anak/wali (UU PDP)</span>
    </div>
    <?php if ($dash['recent_audits'] === []): ?>
      <p style="color:var(--neutral-600);font-size:0.9375rem">Belum ada aktivitas audit tercatat.</p>
    <?php else: ?>
      <div class="divide-list">
        <?php foreach ($dash['recent_audits'] as $log): ?>
          <div class="row-between" style="font-size:0.875rem">
            <div>
              <strong><?= esc($log['action']) ?></strong>
              <span style="color:var(--neutral-600)">oleh <?= esc($log['actor_name'] ?: 'Sistem') ?></span>
              <?php if (! empty($log['school_code'])): ?>
                <span class="chip chip--neutral"><?= esc($log['school_code']) ?></span>
              <?php endif; ?>
            </div>
            <span style="color:var(--neutral-600);font-size:0.75rem"><?= esc(tgl($log['created_at'], true)) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
</div>
<?= $this->endSection() ?>
