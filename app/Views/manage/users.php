<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<?php
/**
 * @var list<array<string, mixed>> $users
 * @var list<array<string, mixed>> $deletedUsers
 * @var list<array<string, mixed>> $branches
 * @var ?string                    $role
 * @var ?string                    $branchId
 */
$deletedUsers = $deletedUsers ?? [];
?>
<div class="stack-lg">
  <div class="row-between">
    <h1>Akun Staf & Wali</h1>
    <div class="row" style="gap:8px;flex-wrap:wrap">
      <div class="pill-bar">
        <a href="<?= site_url('users') ?>" class="pill-tab <?= empty($role) ? 'is-active' : '' ?>">Semua</a>
        <?php foreach (['admin' => 'Admin', 'teacher' => 'Guru', 'parent' => 'Wali'] as $r => $lbl): ?>
          <a href="<?= site_url('users?role=' . $r) ?>" class="pill-tab <?= $role === $r ? 'is-active' : '' ?>"><?= $lbl ?></a>
        <?php endforeach; ?>
      </div>
      <button type="button" id="openCreateUserBtn" class="btn btn-sm btn-primary"><?= icon('plus', 16) ?> Buat Akun Baru</button>
    </div>
  </div>

  <div class="stack">
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Nama Lengkap</th>
            <th>Peran</th>
            <th>Cabang</th>
            <th>Kontak</th>
            <th>Login Terakhir</th>
            <th style="width:1%;white-space:nowrap">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($users as $u): ?>
            <?php $canManage = $u['role'] !== 'owner' && $u['id'] !== ($authUser['id'] ?? '') && (can('owner') || $u['role'] !== 'admin'); ?>
            <tr>
              <td style="font-weight:600">
                <div class="row" style="gap:6px;flex-wrap:wrap">
                  <span><?= esc($u['full_name']) ?></span>
                  <?= $u['status'] === 'active' ? chip(['Aktif', 'success', 'check']) : chip(['Nonaktif', 'neutral', 'clock']) ?>
                </div>
              </td>
              <td data-label="Peran"><span class="chip chip--primary"><?= esc(role_label($u['role'])) ?></span></td>
              <td data-label="Cabang"><?= esc($u['school_name'] ?: 'Lintas Cabang') ?></td>
              <td data-label="Kontak" style="font-size:0.8125rem">
                <div>
                  <div><?= esc($u['email'] ?: '-') ?></div>
                  <?php if (! empty($u['phone'])): ?>
                    <div style="color:var(--neutral-600)"><?= esc($u['phone']) ?></div>
                  <?php endif; ?>
                </div>
              </td>
              <td data-label="Login Terakhir" style="font-size:0.8125rem;color:var(--neutral-600);white-space:nowrap"><?= esc(tgl($u['last_login_at'], true)) ?></td>
              <td data-label="Aksi" data-actions style="white-space:nowrap">
                <?php if ($canManage): ?>
                  <div class="row" style="gap:6px;flex-wrap:nowrap">
                    <button
                      type="button"
                      class="btn btn-sm btn-secondary js-edit-user"
                      data-action="<?= esc(site_url('users/' . $u['id'] . '/update'), 'attr') ?>"
                      data-name="<?= esc((string) $u['full_name'], 'attr') ?>"
                      data-role="<?= esc((string) $u['role'], 'attr') ?>"
                      data-school="<?= esc((string) ($u['school_id'] ?? ''), 'attr') ?>"
                      data-email="<?= esc((string) ($u['email'] ?? ''), 'attr') ?>"
                      data-phone="<?= esc((string) ($u['phone'] ?? ''), 'attr') ?>">
                      Ubah
                    </button>
                    <form method="post" action="<?= site_url('users/' . $u['id'] . '/toggle-status') ?>" style="margin:0">
                      <?= csrf_field() ?>
                      <button type="submit" class="btn btn-sm <?= $u['status'] === 'active' ? 'btn-secondary' : 'btn-primary' ?>">
                        <?= $u['status'] === 'active' ? 'Nonaktifkan' : 'Aktifkan' ?>
                      </button>
                    </form>
                    <form method="post" action="<?= site_url('users/' . $u['id'] . '/delete') ?>" style="margin:0" onsubmit="return confirm('Hapus akun <?= esc($u['full_name'], 'js') ?>? Akun akan diarsipkan (soft-delete), sesi dicabut, dan dapat dipulihkan kembali.')">
                      <?= csrf_field() ?>
                      <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                    </form>
                  </div>
                <?php else: ?>
                  <span style="font-size:0.75rem;color:var(--neutral-500)">Akun sistem</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <?php if ($deletedUsers !== []): ?>
      <details class="surface">
        <summary style="cursor:pointer;font-weight:700;font-size:0.9rem;color:var(--neutral-700)">
          Arsip Akun Terhapus (<?= count($deletedUsers) ?>)
        </summary>
        <div class="divide-list" style="margin-top:10px">
          <?php foreach ($deletedUsers as $du): ?>
            <div class="row-between" style="padding:8px 0;gap:10px">
              <div>
                <div style="font-weight:700"><?= esc($du['full_name']) ?> <span class="chip"><?= esc(role_label($du['role'])) ?></span></div>
                <div style="font-size:0.75rem;color:var(--neutral-600)"><?= esc($du['email'] ?: $du['phone'] ?: '-') ?> · Dihapus: <?= esc(tgl((string) $du['deleted_at'])) ?></div>
              </div>
              <form method="post" action="<?= site_url('users/' . $du['id'] . '/restore') ?>" style="margin:0">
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

<!-- Modal Buat Akun Baru (Lega, Rapi, & Bebas Terpotong) -->
<div id="userCreateModal" class="fb-likes-backdrop" style="display:none;z-index:210" aria-hidden="true">
  <div class="fb-likes-dialog" role="dialog" aria-modal="true" aria-labelledby="userCreateTitle" style="width:min(520px,100%);max-height:90dvh">
    <div class="fb-likes-head">
      <span id="userCreateTitle">Buat Akun Baru</span>
      <button type="button" class="btn btn-sm btn-text" id="userCreateClose" aria-label="Tutup">&times;</button>
    </div>
    <div class="fb-likes-body" style="padding:16px">
      <form method="post" action="<?= site_url('users') ?>" class="stack">
        <?= csrf_field() ?>
        <div class="field">
          <label for="uRole">Peran (RBAC)</label>
          <select id="uRole" name="role" class="input" onchange="var w=document.getElementById('uBranchWrap');if(w)w.style.display=this.value==='parent'?'none':'flex'">
            <?php if (can('owner')): ?>
              <option value="admin">Admin Cabang</option>
            <?php endif; ?>
            <option value="teacher" selected>Guru Kelas</option>
            <option value="parent">Wali / Orang Tua</option>
          </select>
        </div>

        <?php if (can('owner')): ?>
          <div class="field" id="uBranchWrap">
            <label for="uBranch">Penempatan Cabang</label>
            <select id="uBranch" name="school_id" class="input">
              <?php foreach ($branches as $b): ?>
                <option value="<?= esc($b['id'], 'attr') ?>"><?= esc($b['code']) ?> — <?= esc($b['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        <?php endif; ?>

        <div class="field">
          <label for="uName">Nama Lengkap</label>
          <input id="uName" type="text" name="full_name" required maxlength="150" class="input" value="<?= esc((string) old('full_name'), 'attr') ?>">
        </div>

        <div class="form-grid form-grid-2">
          <div class="field">
            <label for="uEmail">Email</label>
            <input id="uEmail" type="email" name="email" maxlength="150" class="input" value="<?= esc((string) old('email'), 'attr') ?>">
          </div>
          <div class="field">
            <label for="uPhone">Nomor HP</label>
            <input id="uPhone" type="tel" name="phone" maxlength="20" class="input" value="<?= esc((string) old('phone'), 'attr') ?>">
          </div>
        </div>

        <div class="field">
          <label for="uPass">Kata Sandi Awal (Min. 8 karakter)</label>
          <input id="uPass" type="password" name="password" minlength="8" required class="input">
        </div>

        <div class="row" style="justify-content:flex-end;gap:8px;margin-top:4px">
          <button type="button" class="btn btn-secondary" id="userCreateCancel">Batal</button>
          <button type="submit" class="btn btn-primary"><?= icon('plus', 18) ?> Buat Akun</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Modal Ubah Data Akun (Lega, Rapi, & Bebas Terpotong di Desktop maupun Mobile) -->
<div id="userEditModal" class="fb-likes-backdrop" style="display:none;z-index:210" aria-hidden="true">
  <div class="fb-likes-dialog" role="dialog" aria-modal="true" aria-labelledby="userEditTitle" style="width:min(520px,100%);max-height:90dvh">
    <div class="fb-likes-head">
      <span id="userEditTitle">Ubah Data Akun</span>
      <button type="button" class="btn btn-sm btn-text" id="userEditClose" aria-label="Tutup">&times;</button>
    </div>
    <div class="fb-likes-body" style="padding:16px">
      <form id="userEditForm" method="post" action="" class="stack">
        <?= csrf_field() ?>
        <div class="field">
          <label for="editUserRole">Peran (RBAC)</label>
          <select id="editUserRole" name="role" class="input">
            <?php if (can('owner')): ?>
              <option value="admin">Admin Cabang</option>
            <?php endif; ?>
            <option value="teacher">Guru Kelas</option>
            <option value="parent">Wali / Orang Tua</option>
          </select>
        </div>

        <?php if (can('owner')): ?>
          <div class="field" id="editUserBranchWrap">
            <label for="editUserBranch">Penempatan Cabang</label>
            <select id="editUserBranch" name="school_id" class="input">
              <?php foreach ($branches as $b): ?>
                <option value="<?= esc($b['id'], 'attr') ?>"><?= esc($b['code']) ?> — <?= esc($b['name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        <?php endif; ?>

        <div class="field">
          <label for="editUserName">Nama Lengkap</label>
          <input id="editUserName" type="text" name="full_name" required maxlength="150" class="input">
        </div>

        <div class="form-grid form-grid-2">
          <div class="field">
            <label for="editUserEmail">Email</label>
            <input id="editUserEmail" type="email" name="email" maxlength="150" class="input">
          </div>
          <div class="field">
            <label for="editUserPhone">Nomor HP</label>
            <input id="editUserPhone" type="tel" name="phone" maxlength="20" class="input">
          </div>
        </div>

        <div class="field">
          <label for="editUserPass">Kata Sandi Baru <span style="font-weight:400;color:var(--neutral-600)">(kosongkan jika tidak diubah)</span></label>
          <input id="editUserPass" type="password" name="password" minlength="8" class="input" placeholder="Min. 8 karakter">
        </div>

        <div class="row" style="justify-content:flex-end;gap:8px;margin-top:4px">
          <button type="button" class="btn btn-secondary" id="userEditCancel">Batal</button>
          <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
        </div>
      </form>
    </div>
  </div>
</div>

<script>
(function () {
  var createModal = document.getElementById('userCreateModal');
  var openCreate  = document.getElementById('openCreateUserBtn');
  function closeCreateModal() {
    if (!createModal) return;
    createModal.style.display = 'none';
    createModal.setAttribute('aria-hidden', 'true');
  }
  if (openCreate && createModal) {
    openCreate.addEventListener('click', function () {
      createModal.style.display = 'flex';
      createModal.setAttribute('aria-hidden', 'false');
      var nameInp = document.getElementById('uName');
      if (nameInp) nameInp.focus();
    });
    document.getElementById('userCreateClose').addEventListener('click', closeCreateModal);
    document.getElementById('userCreateCancel').addEventListener('click', closeCreateModal);
    createModal.addEventListener('click', function (e) { if (e.target === createModal) closeCreateModal(); });
  }

  var modal      = document.getElementById('userEditModal');
  var form       = document.getElementById('userEditForm');
  var roleSelect = document.getElementById('editUserRole');
  var branchWrap = document.getElementById('editUserBranchWrap');
  var branchSel  = document.getElementById('editUserBranch');
  if (!modal || !form) return;

  function syncBranchVisibility() {
    if (!branchWrap || !roleSelect) return;
    branchWrap.style.display = roleSelect.value === 'parent' ? 'none' : 'flex';
  }

  function closeModal() {
    modal.style.display = 'none';
    modal.setAttribute('aria-hidden', 'true');
  }

  if (roleSelect) {
    roleSelect.addEventListener('change', syncBranchVisibility);
  }

  document.querySelectorAll('.js-edit-user').forEach(function (btn) {
    btn.addEventListener('click', function () {
      form.action = btn.getAttribute('data-action') || '';
      document.getElementById('editUserName').value  = btn.getAttribute('data-name') || '';
      document.getElementById('editUserEmail').value = btn.getAttribute('data-email') || '';
      document.getElementById('editUserPhone').value = btn.getAttribute('data-phone') || '';
      document.getElementById('editUserPass').value  = '';
      if (roleSelect) roleSelect.value = btn.getAttribute('data-role') || 'teacher';
      if (branchSel && btn.getAttribute('data-school')) branchSel.value = btn.getAttribute('data-school');
      syncBranchVisibility();
      modal.style.display = 'flex';
      modal.setAttribute('aria-hidden', 'false');
      document.getElementById('editUserName').focus();
    });
  });

  document.getElementById('userEditClose').addEventListener('click', closeModal);
  document.getElementById('userEditCancel').addEventListener('click', closeModal);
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
