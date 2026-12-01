<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<?php
/**
 * @var array<string, mixed>       $student
 * @var array<string, mixed>       $attendance
 * @var string                     $month
 * @var list<array<string, mixed>> $classes
 * @var list<array<string, mixed>> $parents
 */
$sum = $attendance['summary'];
?>
<div class="narrow-col stack-lg">
  <section class="surface stack">
    <div class="row-between">
      <div class="row" style="gap:12px">
        <span class="avatar" style="width:52px;height:52px;font-size:1.125rem"><?= esc(initials($student['full_name'])) ?></span>
        <div>
          <h1><?= esc($student['full_name']) ?></h1>
          <div style="font-size:0.875rem;color:var(--neutral-600)">
            <?= esc($student['class_name'] ?: 'Belum masuk kelas') ?> · <?= esc($student['school_name']) ?>
          </div>
        </div>
      </div>
      <?= $student['photo_consent']
          ? chip(['Izin foto aktif', 'success', 'check'])
          : chip(['Tanpa izin foto', 'warning', 'lock']) ?>
    </div>

    <?php if (! empty($student['health_notes'])): ?>
      <div class="alert alert--warning">
        <?= icon('medical', 18) ?>
        <div>
          <strong>Catatan Kesehatan / Alergi (Terenkripsi):</strong><br>
          <?= esc($student['health_notes']) ?>
        </div>
      </div>
    <?php endif; ?>

    <div class="form-grid form-grid-2" style="font-size:0.875rem">
      <div>
        <span style="color:var(--neutral-600)">Panggilan:</span>
        <strong><?= esc($student['nickname'] ?: '-') ?></strong>
      </div>
      <div>
        <span style="color:var(--neutral-600)">Tanggal Lahir:</span>
        <strong><?= esc(tgl($student['birth_date'])) ?></strong>
      </div>
    </div>

    <?php if ($student['guardians'] !== []): ?>
      <div style="border-top:1px solid var(--neutral-200);padding-top:12px;font-size:0.875rem">
        <div style="font-weight:600;margin-bottom:6px">Wali Terdaftar</div>
        <?php foreach ($student['guardians'] as $g): ?>
          <div><?= esc($g['full_name']) ?> (<?= esc($g['relation']) ?>) · <?= esc($g['phone'] ?: $g['email']) ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <!-- Kontrol Persetujuan Foto langsung oleh Wali -->
    <?php if (can('parent')): ?>
      <form method="post" action="<?= site_url('profile/photo-consent/' . $student['id']) ?>" class="row-between" style="border-top:1px solid var(--neutral-200);padding-top:12px">
        <?= csrf_field() ?>
        <input type="hidden" name="photo_consent" value="<?= $student['photo_consent'] ? '0' : '1' ?>">
        <div style="font-size:0.875rem">
          <strong>Persetujuan Dokumentasi Foto/Video</strong>
          <div style="color:var(--neutral-600);font-size:0.75rem">Bila dimatikan, guru tidak dapat menandai anak pada foto/video kelas.</div>
        </div>
        <button type="submit" class="btn btn-sm btn-secondary">
          <?= $student['photo_consent'] ? 'Matikan Izin' : 'Aktifkan Izin' ?>
        </button>
      </form>
    <?php endif; ?>
  </section>

  <!-- Ringkasan Kehadiran Bulanan -->
  <section class="surface stack">
    <div class="row-between">
      <h2>Rekap Kehadiran Bulanan</h2>
      <form method="get" action="<?= site_url('children/' . $student['id']) ?>" class="row" style="gap:6px">
        <label class="sr-only" for="attMonth">Pilih bulan</label>
        <input id="attMonth" type="month" name="month" value="<?= esc($month, 'attr') ?>" class="input" style="width:auto;min-height:40px" onchange="this.form.submit()">
      </form>
    </div>

    <div class="kpi-grid">
      <div class="kpi-box"><div class="kpi-label">Hadir</div><div class="kpi-value" style="color:var(--success-600)"><?= (int) $sum['present'] ?></div></div>
      <div class="kpi-box"><div class="kpi-label">Izin</div><div class="kpi-value"><?= (int) $sum['excused'] ?></div></div>
      <div class="kpi-box"><div class="kpi-label">Sakit</div><div class="kpi-value"><?= (int) $sum['sick'] ?></div></div>
      <div class="kpi-box"><div class="kpi-label">Alpa</div><div class="kpi-value" style="color:var(--danger-600)"><?= (int) $sum['absent'] ?></div></div>
    </div>

    <?php if ($attendance['days'] === []): ?>
      <p style="font-size:0.875rem;color:var(--neutral-600)">Belum ada catatan absensi pada bulan ini.</p>
    <?php else: ?>
      <div class="divide-list">
        <?php foreach ($attendance['days'] as $d): ?>
          <div class="row-between" style="font-size:0.875rem">
            <div>
              <strong><?= esc(tgl($d['date'])) ?></strong>
              <?php if (! empty($d['note'])): ?>
                <div style="font-size:0.75rem;color:var(--neutral-600)"><?= esc($d['note']) ?></div>
              <?php endif; ?>
            </div>
            <?= chip(attendance_label($d['status'])) ?>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </section>

  <!-- Form Pembaruan Data Siswa untuk Admin / Direktris -->
  <?php if (can('admin', 'owner')): ?>
    <section class="surface stack">
      <h2>Perbarui Data Siswa & Wali</h2>
      <form method="post" action="<?= site_url('students/' . $student['id']) ?>" class="stack">
        <?= csrf_field() ?>
        <div class="form-grid form-grid-2">
          <div class="field">
            <label for="edName">Nama Lengkap</label>
            <input id="edName" type="text" name="full_name" required value="<?= esc($student['full_name'], 'attr') ?>" class="input">
          </div>
          <div class="field">
            <label for="edNick">Nama Panggilan</label>
            <input id="edNick" type="text" name="nickname" value="<?= esc((string) ($student['nickname'] ?? ''), 'attr') ?>" class="input">
          </div>
        </div>

        <div class="form-grid form-grid-2">
          <div class="field">
            <label for="edBirth">Tanggal Lahir</label>
            <input id="edBirth" type="date" name="birth_date" value="<?= esc((string) ($student['birth_date'] ?? ''), 'attr') ?>" class="input">
          </div>
          <div class="field">
            <label for="edClass">Kelas Aktif</label>
            <select id="edClass" name="class_id" class="input">
              <option value="">Belum ditempatkan</option>
              <?php foreach ($classes as $c): ?>
                <option value="<?= esc($c['id'], 'attr') ?>" <?= ($student['class_id'] ?? '') === $c['id'] ? 'selected' : '' ?>>
                  <?= esc($c['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="form-grid form-grid-2">
          <div class="field">
            <label for="edGuardian">Tambah / Perbarui Wali</label>
            <select id="edGuardian" name="guardian_user_id" class="input">
              <option value="">Tidak menambah wali</option>
              <?php foreach ($parents as $p): ?>
                <option value="<?= esc($p['id'], 'attr') ?>"><?= esc($p['full_name']) ?> (<?= esc($p['phone'] ?: $p['email']) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="edRel">Hubungan</label>
            <input id="edRel" type="text" name="guardian_relation" value="Wali" class="input">
          </div>
        </div>

        <div class="field">
          <label for="edNotes">Catatan Kesehatan / Alergi (Dienkripsi)</label>
          <textarea id="edNotes" name="health_notes" rows="2" class="input"><?= esc((string) ($student['health_notes'] ?? '')) ?></textarea>
        </div>

        <label class="row" style="gap:8px;font-size:0.875rem">
          <input type="checkbox" name="photo_consent" value="1" <?= $student['photo_consent'] ? 'checked' : '' ?>>
          <span>Izin publikasi foto/video aktif</span>
        </label>

        <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
      </form>
    </section>
  <?php endif; ?>
</div>
<?= $this->endSection() ?>
