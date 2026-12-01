<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<?php
/**
 * @var list<array<string, mixed>> $milestones
 * @var list<array<string, mixed>> $students
 * @var list<array<string, mixed>> $branches
 * @var array<string, mixed>       $filter
 * @var array<string, string>      $domains
 * @var array<string, array{0:string,1:string,2:string}> $scales
 */
?>
<div class="narrow-col stack-lg">
  <div class="row-between no-print">
    <div>
      <h1>Perkembangan & Milestone Anak</h1>
      <p style="font-size:0.875rem;color:var(--neutral-600)">Observasi terstruktur motorik, kognitif, bahasa, sosial-emosional, dan kemandirian.</p>
    </div>
    <button type="button" onclick="window.print()" class="btn btn-sm btn-secondary">Cetak Ringkasan</button>
  </div>

  <!-- Form Pencatatan Milestone (Guru & Admin) -->
  <?php if (can('teacher', 'admin') && $students !== []): ?>
    <section class="surface stack no-print">
      <h2>Catat Capaian Perkembangan Baru</h2>
      <form method="post" action="<?= site_url('milestones') ?>" class="stack">
        <?= csrf_field() ?>
        <div class="form-grid form-grid-2">
          <div class="field">
            <label for="msStudent">Nama Siswa</label>
            <select id="msStudent" name="student_id" class="input" required>
              <?php foreach ($students as $st): ?>
                <option value="<?= esc($st['id'], 'attr') ?>" <?= ($filter['student_id'] ?? '') === $st['id'] ? 'selected' : '' ?>>
                  <?= esc($st['full_name']) ?> (<?= esc($st['class_name'] ?: '-') ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="msDate">Tanggal Observasi</label>
            <input id="msDate" type="date" name="observed_on" value="<?= esc(today_local(), 'attr') ?>" max="<?= esc(today_local(), 'attr') ?>" required class="input">
          </div>
        </div>

        <div class="form-grid form-grid-2">
          <div class="field">
            <label for="msDomain">Aspek Perkembangan</label>
            <select id="msDomain" name="domain" class="input" required>
              <?php foreach ($domains as $k => $lbl): ?>
                <option value="<?= esc($k, 'attr') ?>"><?= esc($lbl) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="msScale">Tingkat Capaian</label>
            <select id="msScale" name="scale" class="input" required>
              <?php foreach ($scales as $k => $meta): ?>
                <option value="<?= esc($k, 'attr') ?>" <?= $k === 'achieved' ? 'selected' : '' ?>><?= esc($meta[0]) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>

        <div class="field">
          <label for="msTitle">Indikator Capaian</label>
          <input id="msTitle" type="text" name="title" maxlength="150" required class="input" value="<?= esc((string) old('title'), 'attr') ?>">
          <span class="field-hint">Contoh: Mampu menggunting mengikuti garis lengkung dengan rapi.</span>
        </div>

        <div class="field">
          <label for="msObs">Catatan Observasi Guru (Opsional)</label>
          <textarea id="msObs" name="observation" rows="2" maxlength="2000" class="input"><?= esc((string) old('observation')) ?></textarea>
        </div>

        <button type="submit" class="btn btn-primary"><?= icon('award', 18) ?> Simpan & Kabari Wali</button>
      </form>
    </section>
  <?php endif; ?>

  <!-- Filter Anak & Aspek -->
  <form method="get" action="<?= site_url('milestones') ?>" class="surface form-grid form-grid-3 no-print" style="align-items:end">
    <div class="field">
      <label for="fStudent">Filter Anak</label>
      <select id="fStudent" name="student_id" class="input">
        <option value="">Semua Anak</option>
        <?php foreach ($students as $st): ?>
          <option value="<?= esc($st['id'], 'attr') ?>" <?= ($filter['student_id'] ?? '') === $st['id'] ? 'selected' : '' ?>>
            <?= esc($st['full_name']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label for="fDomain">Filter Aspek</label>
      <select id="fDomain" name="domain" class="input">
        <option value="">Semua Aspek</option>
        <?php foreach ($domains as $k => $lbl): ?>
          <option value="<?= esc($k, 'attr') ?>" <?= ($filter['domain'] ?? '') === $k ? 'selected' : '' ?>><?= esc($lbl) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <button type="submit" class="btn btn-secondary">Terapkan Filter</button>
  </form>

  <!-- Daftar Capaian -->
  <?php if ($milestones === []): ?>
    <div class="empty-state">
      <h2>Belum ada catatan perkembangan</h2>
      <p>Capaian motorik, kognitif, bahasa, dan sosial-emosional anak akan tersusun rapi berdasarkan tanggal observasi.</p>
    </div>
  <?php else: ?>
    <div class="stack">
      <?php foreach ($milestones as $m): ?>
        <article class="surface stack" style="gap:8px">
          <div class="row-between">
            <div class="row" style="gap:8px">
              <strong><?= esc($m['student_name']) ?></strong>
              <span class="chip chip--primary"><?= esc($domains[$m['domain']] ?? $m['domain']) ?></span>
              <?= chip($scales[$m['scale']] ?? [$m['scale'], 'neutral', 'minus']) ?>
            </div>
            <span style="font-size:0.8125rem;color:var(--neutral-600)"><?= esc(tgl($m['observed_on'])) ?></span>
          </div>

          <div style="font-weight:700;font-size:1.0625rem"><?= esc($m['title']) ?></div>
          <?php if (! empty($m['observation'])): ?>
            <p style="font-size:0.9375rem;color:var(--neutral-600);white-space:pre-line"><?= esc($m['observation']) ?></p>
          <?php endif; ?>

          <div class="row-between" style="font-size:0.75rem;color:var(--neutral-600);padding-top:4px">
            <span>Dicatat oleh <?= esc($m['author_name']) ?> · <?= esc($m['school_name']) ?></span>
            <?php if (can('admin', 'owner') || $m['recorded_by'] === ($authUser['id'] ?? '')): ?>
              <form method="post" action="<?= site_url('milestones/' . $m['id'] . '/delete') ?>" class="no-print" data-confirm="Hapus catatan perkembangan ini?">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-sm btn-text" style="color:var(--danger-600)">Hapus</button>
              </form>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</div>
<?= $this->endSection() ?>
