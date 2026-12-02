<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<?php
/**
 * @var list<array<string, mixed>> $classes
 * @var list<array<string, mixed>> $branches
 * @var ?string                    $branchId
 * @var string                     $classId
 * @var string                     $date
 * @var ?array<string, mixed>      $sheet
 * @var ?string                    $loadError
 */
?>
<div class="narrow-col stack-lg">
  <!-- Pemilih Kelas & Tanggal -->
  <section class="surface">
    <form method="get" action="<?= site_url('attendance') ?>" class="stack" style="gap:12px">
      <div class="form-grid <?= (can('owner') && $branches !== []) ? 'form-grid-3' : 'form-grid-2' ?>">
        <?php if (can('owner') && $branches !== []): ?>
          <div class="field">
            <label for="attBranch">Cabang</label>
            <select id="attBranch" name="school_id" class="input" onchange="this.form.submit()">
              <option value="">Semua Cabang</option>
              <?php foreach ($branches as $b): ?>
                <option value="<?= esc($b['id'], 'attr') ?>" <?= $branchId === $b['id'] ? 'selected' : '' ?>>
                  <?= esc($b['code']) ?> — <?= esc($b['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        <?php endif; ?>

        <div class="field">
          <label for="attClass">Kelas</label>
          <select id="attClass" name="class_id" class="input" onchange="this.form.submit()">
            <?php foreach ($classes as $c): ?>
              <option value="<?= esc($c['id'], 'attr') ?>" <?= $classId === $c['id'] ? 'selected' : '' ?>>
                <?= esc($c['name']) ?> (<?= esc($c['school_code']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="field">
          <label for="attDate">Tanggal</label>
          <input id="attDate" type="date" name="date" value="<?= esc($date, 'attr') ?>" max="<?= esc(today_local(), 'attr') ?>" class="input">
        </div>
      </div>

      <div class="row-between" style="gap:8px">
        <span style="font-size:0.75rem;color:var(--neutral-600)">Pilih cabang/kelas atau ubah tanggal lalu klik <strong>Buka</strong>.</span>
        <button type="submit" class="btn btn-sm btn-primary">Buka Absensi</button>
      </div>
    </form>
  </section>

  <?php if ($loadError !== null): ?>
    <div class="alert alert--danger" role="alert"><?= esc($loadError) ?></div>
  <?php elseif ($sheet === null || $sheet['students'] === []): ?>
    <div class="empty-state">
      <h2>Belum ada siswa aktif di kelas ini</h2>
      <p>Tambahkan siswa ke kelas melalui menu Data Siswa sebelum mengisi absensi.</p>
      <?php if (can('admin', 'owner')): ?>
        <a href="<?= site_url('students') ?>" class="btn btn-sm btn-primary">Kelola Siswa</a>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <form id="attendanceForm" method="post" action="<?= site_url('attendance/save') ?>" class="stack">
      <?= csrf_field() ?>
      <input type="hidden" name="class_id" value="<?= esc($sheet['class']['id'], 'attr') ?>">
      <input type="hidden" name="date" value="<?= esc($sheet['date'], 'attr') ?>">
      <input type="hidden" name="client_updated_at" value="">

      <section class="surface stack">
        <div class="row-between" style="align-items:flex-start">
          <div style="flex:1 1 260px;min-width:0">
            <h2><?= esc($sheet['class']['name']) ?></h2>
            <div style="font-size:0.875rem;color:var(--neutral-600);margin-top:2px">
              <?= esc(tgl($sheet['date'])) ?> · Semua siswa otomatis ditandai <strong>Hadir</strong>; ubah hanya yang berhalangan.
            </div>
          </div>
          <div style="flex-shrink:0">
            <?= $sheet['saved']
                ? chip(['Tersimpan', 'success', 'check'])
                : chip(['Draf baru', 'neutral', 'clock']) ?>
          </div>
        </div>

        <div>
          <?php foreach ($sheet['students'] as $st): ?>
            <div class="att-row" data-student-id="<?= esc($st['id'], 'attr') ?>">
              <div style="min-width:180px">
                <div style="font-weight:600">
                  <a href="<?= site_url('children/' . $st['id']) ?>" style="color:inherit"><?= esc($st['full_name']) ?></a>
                </div>
                <?php if ($st['source'] === 'leave'): ?>
                  <span style="font-size:0.75rem;color:var(--warning-600)">Sesuai izin wali yang disetujui</span>
                <?php endif; ?>
                <div data-note-wrap style="margin-top:8px;display:<?= $st['status'] === 'present' ? 'none' : 'block' ?>">
                  <label class="sr-only" for="note-<?= esc($st['id'], 'attr') ?>">Catatan <?= esc($st['full_name']) ?></label>
                  <input
                    id="note-<?= esc($st['id'], 'attr') ?>"
                    type="text"
                    name="note[<?= esc($st['id'], 'attr') ?>]"
                    value="<?= esc((string) ($st['note'] ?? ''), 'attr') ?>"
                    maxlength="255"
                    class="input"
                    style="min-height:40px;font-size:0.875rem"
                    aria-label="Catatan alasan ketidakhadiran <?= esc($st['full_name'], 'attr') ?>">
                </div>
              </div>

              <?php if (can('teacher', 'admin')): ?>
                <div class="att-seg" role="radiogroup" aria-label="Status kehadiran <?= esc($st['full_name'], 'attr') ?>">
                  <?php foreach (['present' => 'Hadir', 'excused' => 'Izin', 'sick' => 'Sakit', 'absent' => 'Alpa'] as $val => $lbl): ?>
                    <label>
                      <input
                        type="radio"
                        name="status[<?= esc($st['id'], 'attr') ?>]"
                        value="<?= $val ?>"
                        <?= $st['status'] === $val ? 'checked' : '' ?>>
                      <span><?= $lbl ?></span>
                    </label>
                  <?php endforeach; ?>
                </div>
              <?php else: ?>
                <div><?= chip(attendance_label($st['status'])) ?></div>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        </div>
      </section>

      <?php if (can('teacher', 'admin')): ?>
        <div class="floating-save">
          <div>
            <div style="font-weight:700;font-size:0.9375rem" id="attLiveSummary">Siap disimpan</div>
            <div style="font-size:0.75rem;color:var(--neutral-600)">Tetap berjalan saat sinyal terputus</div>
          </div>
          <button type="submit" class="btn btn-primary"><?= icon('check', 18) ?> Simpan Absensi</button>
        </div>
      <?php endif; ?>
    </form>
  <?php endif; ?>
</div>
<?= $this->endSection() ?>
