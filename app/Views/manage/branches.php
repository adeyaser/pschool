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
    <button type="button" id="openCreateBranchBtn" class="btn btn-sm btn-primary"><?= icon('plus', 16) ?> Tambah Cabang Baru</button>
  </div>

  <!-- Daftar Cabang (Lebar Penuh) -->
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
            <th style="width:1%;white-space:nowrap">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($branches as $b): ?>
            <tr>
              <td>
                <div style="font-weight:700"><?= esc($b['name']) ?> <span class="chip chip--primary"><?= esc($b['code']) ?></span></div>
                <div style="font-size:0.75rem;color:var(--neutral-600);margin-top:2px"><?= esc($b['address'] ?: '-') ?> · <?= esc($b['timezone']) ?></div>
                <?php if (! empty($b['phone'])): ?>
                  <div style="font-size:0.75rem;color:var(--neutral-600)">Telp: <?= esc($b['phone']) ?></div>
                <?php endif; ?>
              </td>
              <td data-label="Kelas" class="num"><?= (int) $b['class_count'] ?></td>
              <td data-label="Siswa" class="num"><?= (int) $b['student_count'] ?></td>
              <td data-label="Staf" class="num"><?= (int) $b['staff_count'] ?></td>
              <td data-label="Sub-Akun Gateway"><code><?= esc($b['payment_account_ref'] ?: '-') ?></code></td>
              <td data-label="Aksi" data-actions style="white-space:nowrap">
                <div class="row" style="gap:6px;flex-wrap:nowrap">
                  <button
                    type="button"
                    class="btn btn-sm btn-secondary js-edit-branch"
                    data-action="<?= esc(site_url('branches/' . $b['id']), 'attr') ?>"
                    data-code="<?= esc((string) $b['code'], 'attr') ?>"
                    data-name="<?= esc((string) $b['name'], 'attr') ?>"
                    data-timezone="<?= esc((string) $b['timezone'], 'attr') ?>"
                    data-address="<?= esc((string) ($b['address'] ?? ''), 'attr') ?>"
                    data-phone="<?= esc((string) ($b['phone'] ?? ''), 'attr') ?>"
                    data-payref="<?= esc((string) ($b['payment_account_ref'] ?? ''), 'attr') ?>">
                    Ubah
                  </button>
                  <?php if (count($branches) > 1): ?>
                    <form method="post" action="<?= site_url('branches/' . $b['id'] . '/delete') ?>" style="margin:0" onsubmit="return confirm('Hapus cabang <?= esc($b['name'], 'js') ?> (<?= esc($b['code'], 'js') ?>)? Data historis tetap tersimpan aman (soft-delete) dan dapat dipulihkan kembali.')">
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
</div>

<!-- Modal Tambah Cabang Baru -->
<div id="branchCreateModal" class="fb-likes-backdrop" style="display:none;z-index:210" aria-hidden="true">
  <div class="fb-likes-dialog" role="dialog" aria-modal="true" aria-labelledby="branchCreateTitle" style="width:min(560px,100%);max-height:90dvh">
    <div class="fb-likes-head">
      <span id="branchCreateTitle">Tambah Cabang Baru</span>
      <button type="button" class="btn btn-sm btn-text" id="branchCreateClose" aria-label="Tutup">&times;</button>
    </div>
    <div class="fb-likes-body" style="padding:16px">
      <form method="post" action="<?= site_url('branches') ?>" class="stack">
        <?= csrf_field() ?>
        <div class="form-grid form-grid-2">
          <div class="field">
            <label for="bCode">Kode Cabang</label>
            <input id="bCode" type="text" name="code" maxlength="10" required class="input" placeholder="Contoh: SBY, YGY" value="<?= esc((string) old('code'), 'attr') ?>">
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
            <label for="bPayRef">ID Sub-Akun Gateway</label>
            <input id="bPayRef" type="text" name="payment_account_ref" maxlength="100" class="input" value="<?= esc((string) old('payment_account_ref'), 'attr') ?>">
          </div>
        </div>

        <div class="row" style="justify-content:flex-end;gap:8px;margin-top:4px">
          <button type="button" class="btn btn-secondary" id="branchCreateCancel">Batal</button>
          <button type="submit" class="btn btn-primary"><?= icon('plus', 18) ?> Simpan Cabang</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Ubah Data Cabang (Lega, Rapi, & Bebas Terpotong di Desktop maupun Mobile) -->
<div id="branchEditModal" class="fb-likes-backdrop" style="display:none;z-index:210" aria-hidden="true">
  <div class="fb-likes-dialog" role="dialog" aria-modal="true" aria-labelledby="branchEditTitle" style="width:min(560px,100%);max-height:90dvh">
    <div class="fb-likes-head">
      <span id="branchEditTitle">Ubah Data Cabang</span>
      <button type="button" class="btn btn-sm btn-text" id="branchEditClose" aria-label="Tutup">&times;</button>
    </div>
    <div class="fb-likes-body" style="padding:16px">
      <form id="branchEditForm" method="post" action="" class="stack">
        <?= csrf_field() ?>
        <div class="form-grid form-grid-2">
          <div class="field">
            <label for="editBranchCode">Kode Cabang</label>
            <input id="editBranchCode" type="text" name="code" maxlength="10" required class="input">
          </div>
          <div class="field">
            <label for="editBranchTz">Zona Waktu</label>
            <select id="editBranchTz" name="timezone" class="input">
              <option value="Asia/Jakarta">WIB (Asia/Jakarta)</option>
              <option value="Asia/Makassar">WITA (Asia/Makassar)</option>
              <option value="Asia/Jayapura">WIT (Asia/Jayapura)</option>
            </select>
          </div>
        </div>

        <div class="field">
          <label for="editBranchName">Nama Cabang</label>
          <input id="editBranchName" type="text" name="name" maxlength="150" required class="input">
        </div>

        <div class="field">
          <label for="editBranchAddr">Alamat Lengkap</label>
          <input id="editBranchAddr" type="text" name="address" maxlength="255" class="input">
        </div>

        <div class="form-grid form-grid-2">
          <div class="field">
            <label for="editBranchPhone">Nomor Telepon</label>
            <input id="editBranchPhone" type="text" name="phone" maxlength="30" class="input">
          </div>
          <div class="field">
            <label for="editBranchPayRef">ID Sub-Akun Gateway</label>
            <input id="editBranchPayRef" type="text" name="payment_account_ref" maxlength="100" class="input">
          </div>
        </div>

        <div class="row" style="justify-content:flex-end;gap:8px;margin-top:4px">
          <button type="button" class="btn btn-secondary" id="branchEditCancel">Batal</button>
          <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
(function () {
  var createModal = document.getElementById('branchCreateModal');
  var openCreate  = document.getElementById('openCreateBranchBtn');
  function closeCreateModal() {
    if (!createModal) return;
    createModal.style.display = 'none';
    createModal.setAttribute('aria-hidden', 'true');
  }
  if (openCreate && createModal) {
    openCreate.addEventListener('click', function () {
      createModal.style.display = 'flex';
      createModal.setAttribute('aria-hidden', 'false');
      var codeInp = document.getElementById('bCode');
      if (codeInp) codeInp.focus();
    });
    document.getElementById('branchCreateClose').addEventListener('click', closeCreateModal);
    document.getElementById('branchCreateCancel').addEventListener('click', closeCreateModal);
    createModal.addEventListener('click', function (e) { if (e.target === createModal) closeCreateModal(); });
  }

  var modal = document.getElementById('branchEditModal');
  var form  = document.getElementById('branchEditForm');
  if (!modal || !form) return;

  function closeModal() {
    modal.style.display = 'none';
    modal.setAttribute('aria-hidden', 'true');
  }

  document.querySelectorAll('.js-edit-branch').forEach(function (btn) {
    btn.addEventListener('click', function () {
      form.action = btn.getAttribute('data-action') || '';
      document.getElementById('editBranchCode').value   = btn.getAttribute('data-code') || '';
      document.getElementById('editBranchName').value   = btn.getAttribute('data-name') || '';
      document.getElementById('editBranchTz').value     = btn.getAttribute('data-timezone') || 'Asia/Jakarta';
      document.getElementById('editBranchAddr').value   = btn.getAttribute('data-address') || '';
      document.getElementById('editBranchPhone').value  = btn.getAttribute('data-phone') || '';
      document.getElementById('editBranchPayRef').value = btn.getAttribute('data-payref') || '';
      modal.style.display = 'flex';
      modal.setAttribute('aria-hidden', 'false');
      document.getElementById('editBranchName').focus();
    });
  });

  document.getElementById('branchEditClose').addEventListener('click', closeModal);
  document.getElementById('branchEditCancel').addEventListener('click', closeModal);
  modal.addEventListener('click', function (e) { if (e.target === modal) closeModal(); });
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      if (modal.style.display === 'flex') closeModal();
      if (createModal && createModal.style.display === 'flex') closeCreateModal();
    }
  });
})();
</script>
<?= $this->endSection() ?>
