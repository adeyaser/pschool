<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<?php
/**
 * @var array<string, mixed>       $authUser
 * @var list<array<string, mixed>> $children
 * @var list<array<string, mixed>> $deletionRequests
 */
?>
<div class="narrow-col stack-lg">
  <!-- Ringkasan Akun & Push FCM -->
  <section class="surface stack">
    <div class="row-between">
      <div class="row" style="gap:12px">
        <span class="avatar" style="width:48px;height:48px;font-size:1rem"><?= esc(initials($authUser['full_name'])) ?></span>
        <div>
          <h1 style="font-size:1.25rem"><?= esc($authUser['full_name']) ?></h1>
          <div style="font-size:0.875rem;color:var(--neutral-600)">
            <?= esc(role_label($authUser['role'])) ?> · <?= esc($authUser['email'] ?: $authUser['phone']) ?>
          </div>
        </div>
      </div>

      <button type="button" id="enableFcmPushBtn" class="btn btn-sm btn-secondary">
        <?= icon('bell', 16) ?> Aktifkan Push FCM
      </button>
    </div>

    <!-- Pintasan Menu Ringkas 2 Kolom di Mobile -->
    <div class="quick-menu-grid hide-desktop" style="border-top:1px solid var(--neutral-200);padding-top:12px">
      <a href="<?= site_url('milestones') ?>" class="quick-menu-link"><?= icon('award', 16) ?> <span>Milestone Anak</span></a>
      <a href="<?= site_url('messages') ?>" class="quick-menu-link"><?= icon('chat', 16) ?> <span>Pesan Dua Arah</span></a>
      <?php if (can('parent', 'teacher', 'admin')): ?>
        <a href="<?= site_url('leave-requests') ?>" class="quick-menu-link"><?= icon('calendar', 16) ?> <span>Izin & Sakit</span></a>
      <?php endif; ?>
      <?php if (can('owner', 'admin')): ?>
        <a href="<?= site_url('cms') ?>" class="quick-menu-link"><?= icon('globe', 16) ?> <span>CMS Landing Page</span></a>
        <a href="<?= site_url('settings') ?>" class="quick-menu-link"><?= icon('sliders', 16) ?> <span>Pengaturan Sistem</span></a>
        <a href="<?= site_url('themes') ?>" class="quick-menu-link"><?= icon('flag', 16) ?> <span>Tema Nasional</span></a>
        <a href="<?= site_url('reports') ?>" class="quick-menu-link"><?= icon('chart', 16) ?> <span>Laporan & Ekspor</span></a>
        <a href="<?= site_url('classes') ?>" class="quick-menu-link"><?= icon('book', 16) ?> <span>Kelas & Guru</span></a>
        <a href="<?= site_url('users') ?>" class="quick-menu-link"><?= icon('shield', 16) ?> <span>Akun & Peran</span></a>
        <a href="<?= site_url('privacy-requests') ?>" class="quick-menu-link"><?= icon('lock', 16) ?> <span>Privasi PDP</span></a>
        <a href="<?= site_url('api-docs') ?>" class="quick-menu-link"><?= icon('code', 16) ?> <span>REST API</span></a>
      <?php endif; ?>
    </div>
  </section>

  <!-- Preferensi Kategori Push Notifikasi (implementation-plan.md M2) -->
  <?php $prefs = $notifPrefs ?? ['attendance' => true, 'feed' => true, 'billing' => true, 'messages' => true]; ?>
  <section class="surface stack">
    <h2>Preferensi Push Notifikasi</h2>
    <form method="post" action="<?= site_url('profile/preferences') ?>" class="stack">
      <?= csrf_field() ?>
      <label class="row" style="gap:10px">
        <input type="checkbox" name="attendance" value="1" <?= $prefs['attendance'] ? 'checked' : '' ?>>
        <span>Kehadiran harian & status pengajuan izin anak</span>
      </label>
      <label class="row" style="gap:10px">
        <input type="checkbox" name="feed" value="1" <?= $prefs['feed'] ? 'checked' : '' ?>>
        <span>Aktivitas kelas, pengumuman, & capaian milestone anak</span>
      </label>
      <label class="row" style="gap:10px">
        <input type="checkbox" name="billing" value="1" <?= $prefs['billing'] ? 'checked' : '' ?>>
        <span>Tagihan baru, pengingat jatuh tempo, & konfirmasi kuitansi</span>
      </label>
      <label class="row" style="gap:10px">
        <input type="checkbox" name="messages" value="1" <?= $prefs['messages'] ? 'checked' : '' ?>>
        <span>Pesan dua arah wali & guru</span>
      </label>
      <button type="submit" class="btn btn-sm btn-secondary" style="align-self:flex-start">Simpan Preferensi</button>
    </form>
  </section>

  <!-- Kontrol Privasi & Hak Hapus Data Anak (Khusus Wali, US-5 UU PDP) -->
  <?php if (can('parent') && $children !== []): ?>
    <section class="surface stack">
      <h2>Privasi & Persetujuan Data Anak (UU PDP)</h2>
      <div class="divide-list">
        <?php foreach ($children as $ch): ?>
          <div class="row-between">
            <div>
              <strong><?= esc($ch['full_name']) ?></strong>
              <div style="font-size:0.8125rem;color:var(--neutral-600)">
                Izin foto/video kelas: <?= $ch['photo_consent'] ? 'Diizinkan' : 'Tidak diizinkan' ?>
              </div>
            </div>
            <form method="post" action="<?= site_url('profile/photo-consent/' . $ch['id']) ?>">
              <?= csrf_field() ?>
              <input type="hidden" name="photo_consent" value="<?= $ch['photo_consent'] ? '0' : '1' ?>">
              <button type="submit" class="btn btn-sm btn-secondary">
                <?= $ch['photo_consent'] ? 'Cabut Izin Foto' : 'Beri Izin Foto' ?>
              </button>
            </form>
          </div>
        <?php endforeach; ?>
      </div>

      <details style="border-top:1px solid var(--neutral-200);padding-top:12px">
        <summary style="cursor:pointer;font-weight:600;color:var(--danger-600)">Ajukan Penghapusan Data Pribadi Anak</summary>
        <form method="post" action="<?= site_url('profile/deletion-request') ?>" class="stack" style="margin-top:12px" data-confirm="Kirim permintaan penghapusan data pribadi anak? Sekolah akan memproses maksimal dalam 30 hari.">
          <?= csrf_field() ?>
          <div class="field">
            <label for="delChild">Pilih Anak</label>
            <select id="delChild" name="student_id" class="input" required>
              <?php foreach ($children as $ch): ?>
                <option value="<?= esc($ch['id'], 'attr') ?>"><?= esc($ch['full_name']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="delReason">Alasan Permintaan (Mis. lulus / pindah sekolah)</label>
            <input id="delReason" type="text" name="reason" minlength="5" maxlength="255" required class="input">
          </div>
          <button type="submit" class="btn btn-sm btn-danger">Kirim Permintaan Penghapusan</button>
        </form>
      </details>

      <?php if ($deletionRequests !== []): ?>
        <div style="font-size:0.8125rem;color:var(--neutral-600);border-top:1px solid var(--neutral-200);padding-top:10px">
          <strong>Status Permintaan Penghapusan:</strong>
          <?php foreach ($deletionRequests as $dr): ?>
            <div><?= esc($dr['student_name'] ?: 'Siswa') ?> — <?= esc($dr['status']) ?> (<?= esc(tgl($dr['requested_at'])) ?>)</div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </section>
  <?php endif; ?>

  <!-- Ubah Kata Sandi -->
  <section class="surface stack">
    <h2>Ubah Kata Sandi</h2>
    <form method="post" action="<?= site_url('profile/password') ?>" class="stack">
      <?= csrf_field() ?>
      <div class="field">
        <label for="curPass">Kata Sandi Saat Ini</label>
        <input id="curPass" type="password" name="current_password" required autocomplete="current-password" class="input">
      </div>
      <div class="form-grid form-grid-2">
        <div class="field">
          <label for="newPass">Kata Sandi Baru (Min. 8 karakter)</label>
          <input id="newPass" type="password" name="new_password" minlength="8" required autocomplete="new-password" class="input">
        </div>
        <div class="field">
          <label for="confPass">Ulangi Kata Sandi Baru</label>
          <input id="confPass" type="password" name="confirm_password" minlength="8" required autocomplete="new-password" class="input">
        </div>
      </div>
      <button type="submit" class="btn btn-primary">Perbarui Kata Sandi</button>
    </form>
  </section>

  <!-- Tombol Keluar (Penting di Mobile karena Sidebar tersembunyi) -->
  <form method="post" action="<?= site_url('logout') ?>" data-logout-form>
    <?= csrf_field() ?>
    <input type="hidden" name="fcm_token" value="">
    <button type="submit" class="btn btn-danger btn-block"><?= icon('logout', 18) ?> Keluar dari Akun</button>
  </form>
</div>
<?= $this->endSection() ?>
