<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<?php
/**
 * @var list<array<string, mixed>> $invoices
 * @var array<string, mixed>       $filter
 * @var list<array<string, mixed>> $branches
 * @var list<array<string, mixed>> $classes
 * @var list<array<string, mixed>> $children
 */
?>
<div class="<?= can('parent') ? 'narrow-col' : '' ?> stack-lg">
  <div class="row-between">
    <div>
      <h1>Tagihan & Pembayaran</h1>
      <p style="font-size:0.875rem;color:var(--neutral-600)">
        <?= can('parent') ? 'Tagihan pendidikan dan kuitansi pembayaran anak Anda.' : 'Rekap tagihan SPP, kegiatan, dan rekonsiliasi pembayaran.' ?>
      </p>
    </div>

    <?php if (can('admin', 'owner')): ?>
      <a href="<?= site_url('invoices/create') ?>" class="btn btn-primary"><?= icon('plus', 18) ?> Terbitkan Tagihan</a>
    <?php endif; ?>
  </div>

  <!-- Filter Status / Cabang / Anak -->
  <div class="row-between">
    <div class="pill-bar">
      <?php
        $statuses = [
            ''        => 'Semua',
            'issued'  => 'Belum Dibayar',
            'overdue' => 'Jatuh Tempo',
            'paid'    => 'Lunas',
        ];
        foreach ($statuses as $val => $lbl):
          $q = array_filter(['status' => $val ?: null, 'school_id' => $filter['school_id'] ?? null, 'student_id' => $filter['student_id'] ?? null]);
      ?>
        <a href="<?= site_url('invoices' . ($q ? '?' . http_build_query($q) : '')) ?>"
           class="pill-tab <?= ($filter['status'] ?? '') === $val ? 'is-active' : '' ?>">
          <?= esc($lbl) ?>
        </a>
      <?php endforeach; ?>
    </div>

    <?php if (can('admin', 'owner')): ?>
      <form method="get" action="<?= site_url('invoices') ?>" class="row" style="gap:8px">
        <?php if (can('owner') && $branches !== []): ?>
          <label class="sr-only" for="invBranch">Cabang</label>
          <select id="invBranch" name="school_id" class="input" style="width:auto;min-height:42px">
            <option value="">Semua Cabang</option>
            <?php foreach ($branches as $b): ?>
              <option value="<?= esc($b['id'], 'attr') ?>" <?= ($filter['school_id'] ?? '') === $b['id'] ? 'selected' : '' ?>>
                <?= esc($b['code']) ?> — <?= esc($b['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        <?php endif; ?>
        <label class="sr-only" for="invQ">Cari nomor atau nama siswa</label>
        <input id="invQ" type="search" name="q" value="<?= esc((string) ($filter['q'] ?? ''), 'attr') ?>" placeholder="Cari nomor / nama siswa..." class="input" style="flex:1 1 160px;min-height:40px" aria-label="Cari nomor tagihan atau nama siswa">
        <button type="submit" class="btn btn-sm btn-secondary">Filter</button>
      </form>
    <?php endif; ?>
  </div>

  <?php if ($invoices === []): ?>
    <div class="empty-state">
      <h2>Tidak ada tagihan pada kategori ini</h2>
      <p>Semua tagihan yang diterbitkan sekolah akan tercatat rapi beserta kuitansinya.</p>
    </div>
  <?php elseif (can('parent')): ?>
    <!-- Kartu Tagihan Ramah Mobile untuk Wali -->
    <div class="stack">
      <?php foreach ($invoices as $inv): ?>
        <article class="surface row-between">
          <div class="stack" style="gap:4px">
            <div class="row" style="gap:8px">
              <strong><?= esc($inv['title']) ?></strong>
              <?= chip(invoice_label($inv['effective_status'])) ?>
            </div>
            <div style="font-size:0.875rem;color:var(--neutral-600)">
              <?= esc($inv['student_name']) ?> · <?= esc($inv['number']) ?> · Jatuh tempo <?= esc(tgl($inv['due_date'])) ?>
            </div>
            <div style="font-size:1.25rem;font-weight:700;margin-top:4px">
              <?= esc(rupiah($inv['status'] === 'paid' ? $inv['total_amount'] : $inv['remaining_amount'])) ?>
            </div>
          </div>

          <div class="row" style="gap:8px">
            <?php if ($inv['status'] === 'paid'): ?>
              <a href="<?= site_url('invoices/' . $inv['id'] . '/receipt') ?>" class="btn btn-secondary">Kuitansi</a>
              <a href="<?= site_url('invoices/' . $inv['id']) ?>" class="btn btn-text">Rincian</a>
            <?php elseif ($inv['status'] !== 'void'): ?>
              <a href="<?= site_url('invoices/' . $inv['id']) ?>" class="btn btn-primary">Bayar</a>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <!-- Tabel Padat untuk Admin & Direktris -->
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Nomor & Judul</th>
            <th>Siswa</th>
            <th>Jatuh Tempo</th>
            <th>Status</th>
            <th class="num">Nominal</th>
            <th class="num">Terbayar</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($invoices as $inv): ?>
            <tr>
              <td>
                <div style="font-weight:600"><?= esc($inv['title']) ?></div>
                <div style="font-size:0.75rem;color:var(--neutral-600)"><?= esc($inv['number']) ?> · <?= esc($inv['school_code']) ?></div>
              </td>
              <td data-label="Siswa"><?= esc($inv['student_name']) ?></td>
              <td data-label="Jatuh Tempo"><?= esc(tgl($inv['due_date'])) ?></td>
              <td data-label="Status"><?= chip(invoice_label($inv['effective_status'])) ?></td>
              <td data-label="Nominal" class="num"><?= esc(rupiah($inv['total_amount'])) ?></td>
              <td data-label="Terbayar" class="num"><?= esc(rupiah($inv['paid_amount'])) ?></td>
              <td data-label="Aksi" data-actions style="white-space:nowrap">
                <div class="row" style="gap:6px;flex-wrap:nowrap">
                  <a href="<?= site_url('invoices/' . $inv['id']) ?>" class="btn btn-sm btn-secondary">Kelola</a>
                  <?php if ($inv['paid_amount'] > 0): ?>
                    <a href="<?= site_url('invoices/' . $inv['id'] . '/receipt') ?>" class="btn btn-sm btn-text">Kuitansi</a>
                  <?php else: ?>
                    <form method="post" action="<?= site_url('invoices/' . $inv['id'] . '/delete') ?>" style="margin:0" onsubmit="return confirm('Hapus tagihan <?= esc($inv['number'], 'js') ?> — <?= esc($inv['student_name'], 'js') ?>?')">
                      <?= csrf_field() ?>
                      <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                    </form>
                  <?php endif; ?>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>
<?= $this->endSection() ?>
