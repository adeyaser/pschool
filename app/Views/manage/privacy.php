<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<?php /** @var list<array<string, mixed>> $requests */ ?>
<div class="narrow-col stack-lg">
  <div>
    <h1>Permintaan Penghapusan Data (UU No. 27/2022 PDP)</h1>
    <p style="font-size:0.875rem;color:var(--neutral-600)">
      Sesuai regulasi pelindungan data pribadi anak, permintaan diproses maksimal 30 hari: nama & catatan kesehatan dianonimisasi, file foto/video anak dihapus, sedangkan entri buku besar (ledger) tetap disimpan untuk kewajiban akuntansi.
    </p>
  </div>

  <?php if ($requests === []): ?>
    <div class="empty-state">
      <h2>Tidak ada permintaan penghapusan data</h2>
      <p>Seluruh antrean privasi wali telah tertangani.</p>
    </div>
  <?php else: ?>
    <div class="surface divide-list">
      <?php foreach ($requests as $r): ?>
        <?php
          $stChip = match ($r['status']) {
              'completed' => ['Selesai dianonimisasi', 'success', 'check'],
              'rejected'  => ['Ditolak', 'danger', 'x'],
              default     => ['Menunggu diproses', 'warning', 'clock'],
          };
        ?>
        <div class="stack" style="gap:8px">
          <div class="row-between">
            <div>
              <strong><?= esc($r['student_name'] ?: 'Siswa Teranonimisasi') ?></strong>
              <span style="color:var(--neutral-600);font-size:0.8125rem">· <?= esc($r['school_name']) ?></span>
            </div>
            <?= chip($stChip) ?>
          </div>
          <div style="font-size:0.875rem">
            Diajukan oleh <strong><?= esc($r['requester_name']) ?></strong> pada <?= esc(tgl($r['requested_at'], true)) ?><br>
            <span style="color:var(--neutral-600)">Alasan: <?= esc($r['reason'] ?: '-') ?></span>
          </div>

          <?php if (in_array($r['status'], ['received', 'processing'], true)): ?>
            <div class="row" style="gap:8px">
              <form method="post" action="<?= site_url('privacy-requests/' . $r['id'] . '/process') ?>" data-confirm="Anonimisasi data pribadi anak ini dan hapus media eksklusifnya secara permanen?">
                <?= csrf_field() ?>
                <input type="hidden" name="decision" value="approve">
                <button type="submit" class="btn btn-sm btn-danger">Proses Anonimisasi & Hapus Media</button>
              </form>
              <form method="post" action="<?= site_url('privacy-requests/' . $r['id'] . '/process') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="decision" value="reject">
                <button type="submit" class="btn btn-sm btn-secondary">Tolak</button>
              </form>
            </div>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
<?= $this->endSection() ?>
