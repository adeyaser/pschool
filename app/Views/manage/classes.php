<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<?php
/**
 * @var list<array<string, mixed>> $classes
 * @var list<array<string, mixed>> $branches
 * @var ?string                    $branchId
 * @var list<array<string, mixed>> $teachers
 */
?>
<div class="stack-lg">
  <div class="row-between">
    <h1>Kelas & Penugasan Guru</h1>
    <?php if (can('owner') && $branches !== []): ?>
      <form method="get" action="<?= site_url('classes') ?>" class="row">
        <label class="sr-only" for="clsBranch">Filter cabang</label>
        <select id="clsBranch" name="school_id" class="input" style="width:auto;min-height:42px" onchange="this.form.submit()">
          <option value="">Semua Cabang</option>
          <?php foreach ($branches as $b): ?>
            <option value="<?= esc($b['id'], 'attr') ?>" <?= $branchId === $b['id'] ? 'selected' : '' ?>>
              <?= esc($b['code']) ?> — <?= esc($b['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </form>
    <?php endif; ?>
  </div>

  <div class="<?= can('admin', 'owner') ? 'two-col' : '' ?>">
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Nama Kelas</th>
            <th>Cabang</th>
            <th>Tahun Ajaran</th>
            <th>Guru Pengampu</th>
            <th class="num">Siswa</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($classes as $c): ?>
            <tr>
              <td>
                <div style="font-weight:700"><?= esc($c['name']) ?></div>
                <?php if (can('admin', 'owner')): ?>
                  <details style="margin-top:4px">
                    <summary style="cursor:pointer;font-size:0.75rem;font-weight:600;color:var(--primary-600)">Ubah Kelas / Guru</summary>
                    <form method="post" action="<?= site_url('classes/' . $c['id']) ?>" class="stack" style="margin-top:8px;padding:10px;background:var(--neutral-100);border-radius:5px">
                      <?= csrf_field() ?>
                      <input type="hidden" name="school_id" value="<?= esc($c['school_id'], 'attr') ?>">
                      <div class="field"><label>Nama Kelas</label><input type="text" name="name" value="<?= esc($c['name'], 'attr') ?>" required class="input"></div>
                      <div class="field"><label>Tahun Ajaran</label><input type="text" name="academic_year" value="<?= esc($c['academic_year'], 'attr') ?>" required class="input"></div>
                      <?php $assignedIds = array_column($c['teachers'], 'id'); ?>
                      <?php if ($teachers !== []): ?>
                        <div class="field">
                          <label>Guru Pengampu</label>
                          <?php foreach ($teachers as $t): ?>
                            <?php if ($t['school_id'] === $c['school_id']): ?>
                              <label class="row" style="gap:6px;font-weight:400;font-size:0.8125rem">
                                <input type="checkbox" name="teacher_ids[]" value="<?= esc($t['id'], 'attr') ?>" <?= in_array($t['id'], $assignedIds, true) ? 'checked' : '' ?>>
                                <span><?= esc($t['full_name']) ?></span>
                              </label>
                            <?php endif; ?>
                          <?php endforeach; ?>
                        </div>
                      <?php endif; ?>
                      <button type="submit" class="btn btn-sm btn-primary">Perbarui</button>
                    </form>
                  </details>
                <?php endif; ?>
              </td>
              <td data-label="Cabang"><span><span class="chip chip--neutral"><?= esc($c['school_code']) ?></span> <?= esc($c['school_name']) ?></span></td>
              <td data-label="Tahun Ajaran"><?= esc($c['academic_year']) ?></td>
              <td data-label="Guru Pengampu"><?= esc(implode(', ', array_column($c['teachers'], 'name')) ?: 'Belum ada') ?></td>
              <td data-label="Siswa" class="num"><?= (int) $c['student_count'] ?></td>
              <td data-actions>
                <div class="row" style="gap:6px">
                  <a href="<?= site_url('attendance?class_id=' . urlencode($c['id'])) ?>" class="btn btn-sm btn-secondary">Absensi</a>
                  <a href="<?= site_url('students?class_id=' . urlencode($c['id'])) ?>" class="btn btn-sm btn-text">Siswa</a>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <?php if (can('admin', 'owner')): ?>
      <section class="surface stack">
        <h2>Tambah Kelas Baru</h2>
        <form method="post" action="<?= site_url('classes') ?>" class="stack">
          <?= csrf_field() ?>
          <?php if (can('owner')): ?>
            <div class="field">
              <label for="newClsBranch">Cabang</label>
              <select id="newClsBranch" name="school_id" class="input" required>
                <?php foreach ($branches as $b): ?>
                  <option value="<?= esc($b['id'], 'attr') ?>" <?= $branchId === $b['id'] ? 'selected' : '' ?>>
                    <?= esc($b['code']) ?> — <?= esc($b['name']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
          <?php endif; ?>

          <div class="field">
            <label for="newClsName">Nama Kelas</label>
            <input id="newClsName" type="text" name="name" required maxlength="100" class="input">
            <span class="field-hint">Contoh: TK A Ceria, KB Mentari</span>
          </div>

          <div class="field">
            <label for="newClsYear">Tahun Ajaran</label>
            <input id="newClsYear" type="text" name="academic_year" required value="2026/2027" class="input">
          </div>

          <?php if ($teachers !== []): ?>
            <div class="field">
              <label>Tugaskan Guru Kelas</label>
              <div class="stack" style="gap:6px">
                <?php foreach ($teachers as $t): ?>
                  <label class="row" style="gap:8px;font-weight:400">
                    <input type="checkbox" name="teacher_ids[]" value="<?= esc($t['id'], 'attr') ?>">
                    <span><?= esc($t['full_name']) ?> <?= ! empty($t['school_code']) ? '(' . esc($t['school_code']) . ')' : '' ?></span>
                  </label>
                <?php endforeach; ?>
              </div>
            </div>
          <?php endif; ?>

          <button type="submit" class="btn btn-primary"><?= icon('plus', 18) ?> Simpan Kelas</button>
        </form>
      </section>
    <?php endif; ?>
  </div>
</div>
<?= $this->endSection() ?>
