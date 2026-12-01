<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<?php
/**
 * @var list<array<string, mixed>> $students
 * @var list<array<string, mixed>> $classes
 * @var list<array<string, mixed>> $branches
 * @var list<array<string, mixed>> $parents
 * @var array<string, mixed>       $filter
 */
?>
<div class="stack-lg">
  <div class="row-between">
    <h1>Data Siswa</h1>

    <form method="get" action="<?= site_url('students') ?>" class="row" style="gap:8px">
      <?php if (can('owner') && $branches !== []): ?>
        <label class="sr-only" for="stBranch">Cabang</label>
        <select id="stBranch" name="school_id" class="input" style="width:auto;min-height:42px">
          <option value="">Semua Cabang</option>
          <?php foreach ($branches as $b): ?>
            <option value="<?= esc($b['id'], 'attr') ?>" <?= ($filter['school_id'] ?? '') === $b['id'] ? 'selected' : '' ?>>
              <?= esc($b['code']) ?> — <?= esc($b['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      <?php endif; ?>

      <label class="sr-only" for="stClass">Kelas</label>
      <select id="stClass" name="class_id" class="input" style="width:auto;min-height:42px">
        <option value="">Semua Kelas</option>
        <?php foreach ($classes as $c): ?>
          <option value="<?= esc($c['id'], 'attr') ?>" <?= ($filter['class_id'] ?? '') === $c['id'] ? 'selected' : '' ?>>
            <?= esc($c['name']) ?>
          </option>
        <?php endforeach; ?>
      </select>

      <label class="sr-only" for="stQ">Cari nama anak</label>
      <input id="stQ" type="search" name="q" value="<?= esc((string) ($filter['q'] ?? ''), 'attr') ?>" placeholder="Cari nama siswa..." class="input" style="flex:1 1 150px;min-height:40px" aria-label="Cari nama siswa">
      <button type="submit" class="btn btn-sm btn-secondary">Cari</button>
    </form>
  </div>

  <div class="<?= can('admin', 'owner') ? 'two-col' : '' ?>">
    <?php if ($students === []): ?>
      <div class="empty-state">
        <p>Tidak ditemukan siswa pada filter ini.</p>
      </div>
    <?php else: ?>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Nama Siswa</th>
              <th>Kelas & Cabang</th>
              <th>Wali Terhubung</th>
              <th>Izin Foto</th>
              <th>Profil</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($students as $st): ?>
              <tr>
                <td>
                  <div style="font-weight:700"><?= esc($st['full_name']) ?></div>
                  <div style="font-size:0.75rem;color:var(--neutral-600)">
                    <?= $st['birth_date'] ? 'Lahir ' . esc(tgl($st['birth_date'])) : 'Tanggal lahir belum diisi' ?>
                  </div>
                </td>
                <td data-label="Kelas & Cabang">
                  <div><?= esc($st['class_name'] ?: 'Belum masuk kelas') ?></div>
                  <div style="font-size:0.75rem;color:var(--neutral-600)"><?= esc($st['school_name']) ?></div>
                </td>
                <td data-label="Wali Terhubung">
                  <div>
                    <?php if ($st['guardians'] === []): ?>
                      <span style="color:var(--neutral-600);font-size:0.8125rem">Belum ditautkan</span>
                    <?php else: ?>
                      <?php foreach ($st['guardians'] as $g): ?>
                        <div style="font-size:0.8125rem"><?= esc($g['full_name']) ?> (<?= esc($g['relation']) ?>)</div>
                      <?php endforeach; ?>
                    <?php endif; ?>
                  </div>
                </td>
                <td data-label="Izin Foto">
                  <?= $st['photo_consent']
                      ? chip(['Diizinkan', 'success', 'check'])
                      : chip(['Dibatasi', 'warning', 'lock']) ?>
                </td>
                <td data-actions>
                  <div class="row" style="gap:6px">
                    <a href="<?= site_url('children/' . $st['id']) ?>" class="btn btn-sm btn-secondary">Detail Profil</a>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>

    <?php if (can('admin', 'owner')): ?>
      <section class="surface stack">
        <h2>Daftarkan Siswa Baru</h2>
        <form method="post" action="<?= site_url('students') ?>" class="stack">
          <?= csrf_field() ?>
          <?php if (can('owner')): ?>
            <div class="field">
              <label for="newStBranch">Cabang</label>
              <select id="newStBranch" name="school_id" class="input" required>
                <?php foreach ($branches as $b): ?>
                  <option value="<?= esc($b['id'], 'attr') ?>"><?= esc($b['code']) ?> — <?= esc($b['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          <?php endif; ?>

          <div class="form-grid form-grid-2">
            <div class="field">
              <label for="newStName">Nama Lengkap Anak</label>
              <input id="newStName" type="text" name="full_name" required maxlength="150" class="input">
            </div>
            <div class="field">
              <label for="newStNick">Nama Panggilan</label>
              <input id="newStNick" type="text" name="nickname" maxlength="50" class="input">
            </div>
          </div>

          <div class="form-grid form-grid-2">
            <div class="field">
              <label for="newStGender">Jenis Kelamin</label>
              <select id="newStGender" name="gender" class="input">
                <option value="L">Laki-laki</option>
                <option value="P">Perempuan</option>
              </select>
            </div>
            <div class="field">
              <label for="newStBirth">Tanggal Lahir</label>
              <input id="newStBirth" type="date" name="birth_date" class="input">
            </div>
          </div>

          <div class="field">
            <label for="newStClass">Tempatkan di Kelas</label>
            <select id="newStClass" name="class_id" class="input">
              <option value="">Pilih nanti</option>
              <?php foreach ($classes as $c): ?>
                <option value="<?= esc($c['id'], 'attr') ?>"><?= esc($c['name']) ?> (<?= esc($c['school_code']) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-grid form-grid-2">
            <div class="field">
              <label for="newStGuardian">Tautkan Akun Wali</label>
              <select id="newStGuardian" name="guardian_user_id" class="input">
                <option value="">Pilih akun wali...</option>
                <?php foreach ($parents as $p): ?>
                  <option value="<?= esc($p['id'], 'attr') ?>"><?= esc($p['full_name']) ?> (<?= esc($p['phone'] ?: $p['email']) ?>)</option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="field">
              <label for="newStRel">Hubungan Wali</label>
              <input id="newStRel" type="text" name="guardian_relation" value="Ayah / Ibu" maxlength="30" class="input">
            </div>
          </div>

          <div class="field">
            <label for="newStNotes">Catatan Alergi / Kesehatan (Dienkripsi AES)</label>
            <textarea id="newStNotes" name="health_notes" rows="2" class="input"></textarea>
          </div>

          <label class="row" style="gap:8px;font-size:0.875rem">
            <input type="checkbox" name="photo_consent" value="1">
            <span>Wali telah menyetujui dokumentasi foto/video di aplikasi tertutup</span>
          </label>

          <button type="submit" class="btn btn-primary"><?= icon('plus', 18) ?> Simpan Siswa</button>
        </form>
      </section>
    <?php endif; ?>
  </div>
</div>
<?= $this->endSection() ?>
