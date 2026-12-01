<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<?php
/**
 * @var list<array<string, mixed>> $leaves
 * @var list<array<string, mixed>> $children
 * @var ?string                    $status
 */
?>
<div class="narrow-col stack-lg">
  <!-- Form Pengajuan Izin Wali -->
  <?php if (can('parent')): ?>
    <section class="surface stack">
      <h2>Ajukan Izin atau Sakit Anak</h2>
      <?php if ($children === []): ?>
        <p style="color:var(--neutral-600)">Belum ada data anak yang terhubung pada akun Anda.</p>
      <?php else: ?>
        <form method="post" action="<?= site_url('leave-requests') ?>" class="stack">
          <?= csrf_field() ?>
          <div class="form-grid form-grid-2">
            <div class="field">
              <label for="leaveStudent">Nama Anak</label>
              <select id="leaveStudent" name="student_id" class="input" required>
                <?php foreach ($children as $ch): ?>
                  <option value="<?= esc($ch['id'], 'attr') ?>"><?= esc($ch['full_name']) ?> (<?= esc($ch['class_name'] ?: '-') ?>)</option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="field">
              <label for="leaveType">Keterangan</label>
              <select id="leaveType" name="type" class="input" required>
                <option value="sick">Sakit</option>
                <option value="excused">Izin Keperluan Keluarga / Kontrol Dokter</option>
              </select>
            </div>
          </div>

          <div class="form-grid form-grid-2">
            <div class="field">
              <label for="leaveFrom">Mulai Tanggal</label>
              <input id="leaveFrom" type="date" name="date_from" value="<?= esc(today_local(), 'attr') ?>" required class="input">
            </div>
            <div class="field">
              <label for="leaveTo">Sampai Tanggal</label>
              <input id="leaveTo" type="date" name="date_to" value="<?= esc(today_local(), 'attr') ?>" required class="input">
            </div>
          </div>

          <div class="field">
            <label for="leaveReason">Alasan Singkat</label>
            <input id="leaveReason" type="text" name="reason" maxlength="255" required class="input" value="<?= esc((string) old('reason'), 'attr') ?>">
            <span class="field-hint">Guru kelas akan menerima notifikasi begitu pengajuan dikirim.</span>
          </div>

          <button type="submit" class="btn btn-primary">Kirim Pengajuan</button>
        </form>
      <?php endif; ?>
    </section>
  <?php endif; ?>

  <!-- Riwayat & Antrean Persetujuan -->
  <section class="stack">
    <div class="row-between">
      <h2>Daftar Pengajuan Izin</h2>
      <div class="pill-bar">
        <a href="<?= site_url('leave-requests') ?>" class="pill-tab <?= empty($status) ? 'is-active' : '' ?>">Semua</a>
        <a href="<?= site_url('leave-requests?status=pending') ?>" class="pill-tab <?= $status === 'pending' ? 'is-active' : '' ?>">Menunggu</a>
        <a href="<?= site_url('leave-requests?status=approved') ?>" class="pill-tab <?= $status === 'approved' ? 'is-active' : '' ?>">Disetujui</a>
      </div>
    </div>

    <?php if ($leaves === []): ?>
      <div class="empty-state">
        <p>Belum ada pengajuan izin pada filter ini.</p>
      </div>
    <?php else: ?>
      <div class="surface divide-list">
        <?php foreach ($leaves as $lv): ?>
          <?php
            $decisionChip = match ($lv['status']) {
                'approved' => ['Disetujui', 'success', 'check'],
                'rejected' => ['Ditolak', 'danger', 'x'],
                default    => ['Menunggu konfirmasi', 'warning', 'clock'],
            };
          ?>
          <div class="row-between">
            <div class="stack" style="gap:4px">
              <div class="row" style="gap:8px">
                <strong><?= esc($lv['student_name']) ?></strong>
                <?= chip(attendance_label($lv['type'])) ?>
                <?= chip($decisionChip) ?>
              </div>
              <div style="font-size:0.875rem;color:var(--neutral-900)">
                Tanggal: <?= esc(tgl($lv['date_from'])) ?><?= $lv['date_to'] !== $lv['date_from'] ? ' – ' . esc(tgl($lv['date_to'])) : '' ?>
              </div>
              <div style="font-size:0.875rem;color:var(--neutral-600)">
                Alasan: <?= esc($lv['reason']) ?> · Diajukan oleh <?= esc($lv['requester_name']) ?>
              </div>
            </div>

            <?php if ($lv['status'] === 'pending' && can('teacher', 'admin')): ?>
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
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>
</div>
<?= $this->endSection() ?>
