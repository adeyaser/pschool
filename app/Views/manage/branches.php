<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<?php
/**
 * @var list<array<string, mixed>> $branches
 * @var list<array<string, mixed>> $deletedBranches
 */
$deletedBranches = $deletedBranches ?? [];
?>
<div class="stack-lg">
  <div class="row-between">
    <div>
      <h1>Cabang Sekolah Yayasan</h1>
      <p style="font-size:0.875rem;color:var(--neutral-600)">Setiap cabang memiliki isolasi data siswa, kelas, tagihan, dan referensi sub-akun pembayaran masing-masing.</p>
    </div>
  </div>

  <div class="two-col">
    <!-- Daftar Cabang -->
    <div class="stack">
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Kode & Nama Cabang</th>
              <th class="num">Kelas</th>
              <th class="num">Siswa</th>
              <th class="num">Staf</th>
              <th>Sub-Akun Gateway</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($branches as $b): ?>
              <tr>
                <td>
                  <div style="font-weight:700"><?= esc($b['name']) ?> <span class="chip chip--primary"><?= esc($b['code']) ?></span></div>
                  <div style="font-size:0.75rem;color:var(--neutral-600)"><?= esc($b['address'] ?: '-') ?> · <?= esc($b['timezone']) ?></div>
                  <details style="margin-top:6px">
                    <summary style="cursor:pointer;font-size:0.75rem;font-weight:600;color:var(--primary-600)">Ubah Data Cabang</summary>
                    <form method="post" action="<?= site_url('branches/' . $b['id']) ?>" class="stack" style="margin-top:8px;padding:10px;background:var(--neutral-100);border-radius:5px">
                      <?= csrf_field() ?>
                      <div class="form-grid form-grid-2">
                        <div class="field"><label>Kode</label><input type="text" name="code" value="<?= esc($b['code'], 'attr') ?>" required class="input"></div>
                        <div class="field"><label>Zona Waktu</label>
                          <select name="timezone" class="input">
                            <?php foreach (['Asia/Jakarta', 'Asia/Makassar', 'Asia/Jayapura'] as $tz): ?>
                              <option value="<?= $tz ?>" <?= $b['timezone'] === $tz ? 'selected' : '' ?>><?= $tz ?></option>
                            <?php endforeach; ?>
                          </select>
                        </div>
                      </div>
                      <div class="field"><label>Nama Cabang</label><input type="text" name="name" value="<?= esc($b['name'], 'attr') ?>" required class="input"></div>
                      <div class="field"><label>Alamat</label><input type="text" name="address" value="<?= esc((string) ($b['address'] ?? ''), 'attr') ?>" class="input"></div>
                      <div class="form-grid form-grid-2">
                        <div class="field"><label>Telepon</label><input type="text" name="phone" value="<?= esc((string) ($b['phone'] ?? ''), 'attr') ?>" class="input"></div>
                        <div class="field"><label>ID Sub-Akun Gateway</label><input type="text" name="payment_account_ref" value="<?= esc((string) ($b['payment_account_ref'] ?? ''), 'attr') ?>" class="input"></div>
                      </div>
                      <button type="submit" class="btn btn-sm btn-primary">Simpan Perubahan</button>
                    </form>
                  </details>
                </td>
                <td data-label="Kelas" class="num"><?= (int) $b['class_count'] ?></td>
                <td data-label="Siswa" class="num"><?= (int) $b['student_count'] ?></td>
                <td data-label="Staf" class="num"><?= (int) $b['staff_count'] ?></td>
                <td data-label="Sub-Akun Gateway"><code><?= esc($b['payment_account_ref'] ?: '-') ?></code></td>
                <td data-label="Aksi" data-actions>
                  <?php if (count($branches) > 1): ?>
                    <form method="post" action="<?= site_url('branches/' . $b['id'] . '/delete') ?>" style="margin:0" onsubmit="return confirm('Hapus cabang <?= esc($b['name'], 'js') ?> (<?= esc($b['code'], 'js') ?>)? Data historis tetap tersimpan aman (soft-delete) dan dapat dipulihkan kembali.')">
                      <?= csrf_field() ?>
                      <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                    </form>
                  <?php else: ?>
                    <span style="font-size:0.75rem;color:var(--neutral-500)">Cabang utama</span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <?php if ($deletedBranches !== []): ?>
        <details class="surface">
          <summary style="cursor:pointer;font-weight:700;font-size:0.9rem;color:var(--neutral-700)">
            Arsip Cabang Terhapus (<?= count($deletedBranches) ?>)
          </summary>
          <div class="divide-list" style="margin-top:10px">
            <?php foreach ($deletedBranches as $dbRow): ?>
              <div class="row-between" style="padding:8px 0;gap:10px">
                <div>
                  <div style="font-weight:700"><?= esc($dbRow['name']) ?> <span class="chip"><?= esc($dbRow['code']) ?></span></div>
                  <div style="font-size:0.75rem;color:var(--neutral-600)">Dihapus: <?= esc(tgl((string) $dbRow['deleted_at'])) ?></div>
                </div>
                <form method="post" action="<?= site_url('branches/' . $dbRow['id'] . '/restore') ?>" style="margin:0">
                  <?= csrf_field() ?>
                  <button type="submit" class="btn btn-sm btn-secondary">Pulihkan</button>
                </form>
              </div>
            <?php endforeach; ?>
          </div>
        </details>
      <?php endif; ?>
    </div>

    <!-- Form Tambah Cabang Baru -->
    <section class="surface stack">
      <h2>Tambah Cabang Baru</h2>
      <form method="post" action="<?= site_url('branches') ?>" class="stack">
        <?= csrf_field() ?>
        <div class="form-grid form-grid-2">
          <div class="field">
            <label for="bCode">Kode Cabang</label>
            <input id="bCode" type="text" name="code" maxlength="10" required class="input" value="<?= esc((string) old('code'), 'attr') ?>">
            <span class="field-hint">Contoh: SBY, YGY</span>
          </div>
          <div class="field">
            <label for="bTz">Zona Waktu</label>
            <select id="bTz" name="timezone" class="input">
              <option value="Asia/Jakarta">WIB (Asia/Jakarta)</option>
              <option value="Asia/Makassar">WITA (Asia/Makassar)</option>
              <option value="Asia/Jayapura">WIT (Asia/Jayapura)</option>
            </select>
          </div>
        </div>

        <div class="field">
          <label for="bName">Nama Cabang</label>
          <input id="bName" type="text" name="name" maxlength="150" required class="input" value="<?= esc((string) old('name'), 'attr') ?>">
        </div>

        <div class="field">
          <label for="bAddr">Alamat Lengkap</label>
          <input id="bAddr" type="text" name="address" maxlength="255" class="input" value="<?= esc((string) old('address'), 'attr') ?>">
        </div>

        <div class="form-grid form-grid-2">
          <div class="field">
            <label for="bPhone">Nomor Telepon</label>
            <input id="bPhone" type="text" name="phone" maxlength="30" class="input" value="<?= esc((string) old('phone'), 'attr') ?>">
          </div>
          <div class="field">
            <label for="bPayRef">ID Sub-Akun Payment Gateway</label>
            <input id="bPayRef" type="text" name="payment_account_ref" maxlength="100" class="input" value="<?= esc((string) old('payment_account_ref'), 'attr') ?>">
          </div>
        </div>

        <button type="submit" class="btn btn-primary"><?= icon('plus', 18) ?> Simpan Cabang</button>
      </form>
    </section>
  </div>
</div>
<?= $this->endSection() ?>
