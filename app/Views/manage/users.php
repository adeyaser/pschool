<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<?php
/**
 * @var list<array<string, mixed>> $users
 * @var list<array<string, mixed>> $branches
 * @var ?string                    $role
 * @var ?string                    $branchId
 */
?>
<div class="stack-lg">
  <div class="row-between">
    <h1>Akun Staf & Wali</h1>
    <div class="pill-bar">
      <a href="<?= site_url('users') ?>" class="pill-tab <?= empty($role) ? 'is-active' : '' ?>">Semua</a>
      <?php foreach (['admin' => 'Admin', 'teacher' => 'Guru', 'parent' => 'Wali'] as $r => $lbl): ?>
        <a href="<?= site_url('users?role=' . $r) ?>" class="pill-tab <?= $role === $r ? 'is-active' : '' ?>"><?= $lbl ?></a>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="two-col">
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Nama Lengkap</th>
            <th>Peran</th>
            <th>Cabang</th>
            <th>Kontak</th>
            <th>Login Terakhir</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($users as $u): ?>
            <tr>
              <td style="font-weight:600"><?= esc($u['full_name']) ?></td>
              <td data-label="Peran"><span class="chip chip--primary"><?= esc(role_label($u['role'])) ?></span></td>
              <td data-label="Cabang"><?= esc($u['school_name'] ?: 'Lintas Cabang') ?></td>
              <td data-label="Kontak" style="font-size:0.8125rem">
                <div>
                  <div><?= esc($u['email'] ?: '-') ?></div>
                  <div style="color:var(--neutral-600)"><?= esc($u['phone'] ?: '') ?></div>
                </div>
              </td>
              <td data-label="Login Terakhir" style="font-size:0.8125rem;color:var(--neutral-600)"><?= esc(tgl($u['last_login_at'], true)) ?></td>
              <td data-label="Status">
                <?php if ($u['role'] !== 'owner' && $u['id'] !== ($authUser['id'] ?? '')): ?>
                  <form method="post" action="<?= site_url('users/' . $u['id'] . '/toggle-status') ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-sm <?= $u['status'] === 'active' ? 'btn-secondary' : 'btn-primary' ?>">
                      <?= $u['status'] === 'active' ? 'Aktif · Nonaktifkan' : 'Nonaktif · Aktifkan' ?>
                    </button>
                  </form>
                <?php else: ?>
                  <?= chip(['Aktif', 'success', 'check']) ?>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <section class="surface stack">
      <h2>Buat Akun Baru</h2>
      <form method="post" action="<?= site_url('users') ?>" class="stack">
        <?= csrf_field() ?>
        <div class="field">
          <label for="uRole">Peran (RBAC)</label>
          <select id="uRole" name="role" class="input" onchange="document.getElementById('uBranchWrap').style.display = this.value === 'parent' ? 'none' : 'flex'">
            <?php if (can('owner')): ?>
              <option value="admin">Admin Cabang</option>
            <?php endif; ?>
            <option value="teacher">Guru Kelas</option>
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
          <input id="uName" type="text" name="full_name" required maxlength="150" class="input">
        </div>

        <div class="form-grid form-grid-2">
          <div class="field">
            <label for="uEmail">Email</label>
            <input id="uEmail" type="email" name="email" maxlength="150" class="input">
          </div>
          <div class="field">
            <label for="uPhone">Nomor HP</label>
            <input id="uPhone" type="tel" name="phone" maxlength="20" class="input">
          </div>
        </div>

        <div class="field">
          <label for="uPass">Kata Sandi Awal (Min. 8 karakter)</label>
          <input id="uPass" type="password" name="password" minlength="8" required class="input">
        </div>

        <button type="submit" class="btn btn-primary"><?= icon('plus', 18) ?> Buat Akun</button>
      </form>
    </section>
  </div>
</div>
<?= $this->endSection() ?>
