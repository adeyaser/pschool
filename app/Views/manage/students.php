<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<?php
/**
 * @var list<array<string, mixed>> $students
 * @var list<array<string, mixed>> $deletedStudents
 * @var list<array<string, mixed>> $classes
 * @var list<array<string, mixed>> $allClasses
 * @var list<array<string, mixed>> $branches
 * @var list<array<string, mixed>> $parents
 * @var array<string, mixed>       $filter
 */
$deletedStudents = $deletedStudents ?? [];
$allClasses      = $allClasses ?? $classes;
?>
<div class="stack-lg">
  <div class="row-between">
    <h1>Data Siswa</h1>

    <div class="row" style="gap:8px;flex-wrap:wrap">
      <form method="get" action="<?= site_url('students') ?>" class="row" style="gap:8px;margin:0">
        <?php if (can('owner') && $branches !== []): ?>
          <label class="sr-only" for="stBranch">Cabang</label>
          <select id="stBranch" name="school_id" class="input" style="width:auto;min-height:40px" onchange="this.form.submit()">
            <option value="">Semua Cabang</option>
            <?php foreach ($branches as $b): ?>
              <option value="<?= esc($b['id'], 'attr') ?>" <?= ($filter['school_id'] ?? '') === $b['id'] ? 'selected' : '' ?>>
                <?= esc($b['code']) ?> — <?= esc($b['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        <?php endif; ?>

        <label class="sr-only" for="stClass">Kelas</label>
        <select id="stClass" name="class_id" class="input" style="width:auto;min-height:40px">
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

      <?php if (can('admin', 'owner')): ?>
        <button type="button" id="openCreateStudentBtn" class="btn btn-sm btn-primary"><?= icon('plus', 16) ?> Daftarkan Siswa</button>
      <?php endif; ?>
    </div>
  </div>

  <!-- Daftar Siswa (Lebar Penuh) -->
  <div class="stack">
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
              <th style="width:1%;white-space:nowrap">Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($students as $st): ?>
              <?php $firstGuardian = $st['guardians'][0] ?? null; ?>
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
                <td data-label="Aksi" data-actions style="white-space:nowrap">
                  <div class="row" style="gap:6px;flex-wrap:nowrap">
                    <?php if (can('admin', 'owner')): ?>
                      <button
                        type="button"
                        class="btn btn-sm btn-secondary js-edit-student"
                        data-action="<?= esc(site_url('students/' . $st['id']), 'attr') ?>"
                        data-school="<?= esc((string) $st['school_id'], 'attr') ?>"
                        data-school-label="<?= esc($st['school_code'] . ' — ' . $st['school_name'], 'attr') ?>"
                        data-name="<?= esc((string) $st['full_name'], 'attr') ?>"
                        data-nick="<?= esc((string) ($st['nickname'] ?? ''), 'attr') ?>"
                        data-gender="<?= esc((string) ($st['gender'] ?? 'L'), 'attr') ?>"
                        data-birth="<?= esc((string) ($st['birth_date'] ?? ''), 'attr') ?>"
                        data-class="<?= esc((string) ($st['class_id'] ?? ''), 'attr') ?>"
                        data-guardian="<?= esc((string) ($firstGuardian['user_id'] ?? ''), 'attr') ?>"
                        data-relation="<?= esc((string) ($firstGuardian['relation'] ?? 'Ayah / Ibu'), 'attr') ?>"
                        data-consent="<?= $st['photo_consent'] ? '1' : '0' ?>">
                        Ubah
                      </button>
                    <?php endif; ?>
                    <a href="<?= site_url('children/' . $st['id']) ?>" class="btn btn-sm btn-secondary">Profil</a>
                    <?php if (can('admin', 'owner')): ?>
                      <form method="post" action="<?= site_url('students/' . $st['id'] . '/delete') ?>" style="margin:0" onsubmit="return confirm('Hapus siswa <?= esc($st['full_name'], 'js') ?>? Data historis tetap tersimpan aman (soft-delete) dan dapat dipulihkan kembali.')">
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
    <?php endif; ?>

    <?php if (can('admin', 'owner') && $deletedStudents !== []): ?>
      <details class="surface">
        <summary style="cursor:pointer;font-weight:700;font-size:0.9rem;color:var(--neutral-700)">
          Arsip Siswa Terhapus (<?= count($deletedStudents) ?>)
        </summary>
        <div class="divide-list" style="margin-top:10px">
          <?php foreach ($deletedStudents as $ds): ?>
            <div class="row-between" style="padding:8px 0;gap:10px">
              <div>
                <div style="font-weight:700"><?= esc($ds['full_name']) ?> <span class="chip"><?= esc($ds['school_code']) ?></span></div>
                <div style="font-size:0.75rem;color:var(--neutral-600)"><?= esc($ds['school_name']) ?> · Dihapus: <?= esc(tgl((string) $ds['deleted_at'])) ?></div>
              </div>
              <form method="post" action="<?= site_url('students/' . $ds['id'] . '/restore') ?>" style="margin:0">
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

<?php if (can('admin', 'owner')): ?>
  <!-- Modal Daftarkan Siswa Baru -->
  <div id="studentCreateModal" class="fb-likes-backdrop" style="display:none;z-index:210" aria-hidden="true">
    <div class="fb-likes-dialog" role="dialog" aria-modal="true" aria-labelledby="studentCreateTitle" style="width:min(580px,100%);max-height:90dvh">
      <div class="fb-likes-head">
        <span id="studentCreateTitle">Daftarkan Siswa Baru</span>
        <button type="button" class="btn btn-sm btn-text" id="studentCreateClose" aria-label="Tutup">&times;</button>
      </div>
      <div class="fb-likes-body" style="padding:16px">
        <form method="post" action="<?= site_url('students') ?>" class="stack">
          <?= csrf_field() ?>
          <input type="hidden" name="redirect_to" value="students">
          <?php if (can('owner')): ?>
            <div class="field">
              <label for="newStBranch">Cabang</label>
              <select id="newStBranch" name="school_id" class="input" required>
                <?php foreach ($branches as $b): ?>
                  <option value="<?= esc($b['id'], 'attr') ?>" <?= ($filter['school_id'] ?? '') === $b['id'] ? 'selected' : '' ?>><?= esc($b['code']) ?> — <?= esc($b['name']) ?></option>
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
              <?php foreach ($allClasses as $c): ?>
                <option value="<?= esc($c['id'], 'attr') ?>" data-school="<?= esc((string) $c['school_id'], 'attr') ?>"><?= esc($c['name']) ?> (<?= esc($c['school_code']) ?>)</option>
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

          <div class="row" style="justify-content:flex-end;gap:8px;margin-top:4px">
            <button type="button" class="btn btn-secondary" id="studentCreateCancel">Batal</button>
            <button type="submit" class="btn btn-primary"><?= icon('plus', 18) ?> Simpan Siswa</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Modal Ubah Data Siswa -->
  <div id="studentEditModal" class="fb-likes-backdrop" style="display:none;z-index:210" aria-hidden="true">
    <div class="fb-likes-dialog" role="dialog" aria-modal="true" aria-labelledby="studentEditTitle" style="width:min(580px,100%);max-height:90dvh">
      <div class="fb-likes-head">
        <span id="studentEditTitle">Ubah Data Siswa</span>
        <button type="button" class="btn btn-sm btn-text" id="studentEditClose" aria-label="Tutup">&times;</button>
      </div>
      <div class="fb-likes-body" style="padding:16px">
        <form id="studentEditForm" method="post" action="" class="stack">
          <?= csrf_field() ?>
          <input type="hidden" name="redirect_to" value="students">
          <input type="hidden" id="editStSchoolId" name="school_id" value="">

          <div class="field">
            <label>Cabang</label>
            <input type="text" id="editStSchoolLabel" class="input" readonly style="background:var(--neutral-100);color:var(--neutral-600)">
          </div>

          <div class="form-grid form-grid-2">
            <div class="field">
              <label for="editStName">Nama Lengkap Anak</label>
              <input id="editStName" type="text" name="full_name" required maxlength="150" class="input">
            </div>
            <div class="field">
              <label for="editStNick">Nama Panggilan</label>
              <input id="editStNick" type="text" name="nickname" maxlength="50" class="input">
            </div>
          </div>

          <div class="form-grid form-grid-2">
            <div class="field">
              <label for="editStGender">Jenis Kelamin</label>
              <select id="editStGender" name="gender" class="input">
                <option value="L">Laki-laki</option>
                <option value="P">Perempuan</option>
              </select>
            </div>
            <div class="field">
              <label for="editStBirth">Tanggal Lahir</label>
              <input id="editStBirth" type="date" name="birth_date" class="input">
            </div>
          </div>

          <div class="field">
            <label for="editStClass">Kelas Aktif</label>
            <select id="editStClass" name="class_id" class="input">
              <option value="">Belum ditempatkan</option>
              <?php foreach ($allClasses as $c): ?>
                <option value="<?= esc($c['id'], 'attr') ?>" data-school="<?= esc((string) $c['school_id'], 'attr') ?>"><?= esc($c['name']) ?> (<?= esc($c['school_code']) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="form-grid form-grid-2">
            <div class="field">
              <label for="editStGuardian">Tautkan / Tambah Wali</label>
              <select id="editStGuardian" name="guardian_user_id" class="input">
                <option value="">Tidak mengubah wali</option>
                <?php foreach ($parents as $p): ?>
                  <option value="<?= esc($p['id'], 'attr') ?>"><?= esc($p['full_name']) ?> (<?= esc($p['phone'] ?: $p['email']) ?>)</option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="field">
              <label for="editStRel">Hubungan Wali</label>
              <input id="editStRel" type="text" name="guardian_relation" value="Ayah / Ibu" maxlength="30" class="input">
            </div>
          </div>

          <label class="row" style="gap:8px;font-size:0.875rem">
            <input id="editStConsent" type="checkbox" name="photo_consent" value="1">
            <span>Wali menyetujui dokumentasi foto/video di aplikasi tertutup</span>
          </label>
          <div style="font-size:0.75rem;color:var(--neutral-600)">Catatan medis terenkripsi dapat diubah pada halaman <strong>Profil</strong> siswa.</div>

          <div class="row" style="justify-content:flex-end;gap:8px;margin-top:4px">
            <button type="button" class="btn btn-secondary" id="studentEditCancel">Batal</button>
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script>
  (function () {
    function filterClassOptions(selectEl, schoolId) {
      if (!selectEl) return;
      Array.prototype.forEach.call(selectEl.options, function (opt) {
        var optSchool = opt.getAttribute('data-school');
        if (!optSchool) return;
        var match = !schoolId || optSchool === schoolId;
        opt.hidden = !match;
        opt.disabled = !match;
      });
      var selOpt = selectEl.options[selectEl.selectedIndex];
      if (selOpt && selOpt.disabled) selectEl.value = '';
    }

    var createModal = document.getElementById('studentCreateModal');
    var openCreate  = document.getElementById('openCreateStudentBtn');
    var newBranch   = document.getElementById('newStBranch');
    var newClass    = document.getElementById('newStClass');
    function closeCreate() {
      if (!createModal) return;
      createModal.style.display = 'none';
      createModal.setAttribute('aria-hidden', 'true');
    }
    if (openCreate && createModal) {
      openCreate.addEventListener('click', function () {
        filterClassOptions(newClass, newBranch ? newBranch.value : '');
        createModal.style.display = 'flex';
        createModal.setAttribute('aria-hidden', 'false');
        document.getElementById('newStName').focus();
      });
      if (newBranch) {
        newBranch.addEventListener('change', function () {
          filterClassOptions(newClass, newBranch.value);
        });
      }
      document.getElementById('studentCreateClose').addEventListener('click', closeCreate);
      document.getElementById('studentCreateCancel').addEventListener('click', closeCreate);
      createModal.addEventListener('click', function (e) { if (e.target === createModal) closeCreate(); });
    }

    var editModal = document.getElementById('studentEditModal');
    var editForm  = document.getElementById('studentEditForm');
    var editClass = document.getElementById('editStClass');
    function closeEdit() {
      if (!editModal) return;
      editModal.style.display = 'none';
      editModal.setAttribute('aria-hidden', 'true');
    }
    if (editModal && editForm) {
      document.querySelectorAll('.js-edit-student').forEach(function (btn) {
        btn.addEventListener('click', function () {
          var sid = btn.getAttribute('data-school') || '';
          editForm.action = btn.getAttribute('data-action') || '';
          document.getElementById('editStSchoolId').value    = sid;
          document.getElementById('editStSchoolLabel').value = btn.getAttribute('data-school-label') || '';
          document.getElementById('editStName').value        = btn.getAttribute('data-name') || '';
          document.getElementById('editStNick').value        = btn.getAttribute('data-nick') || '';
          document.getElementById('editStGender').value      = btn.getAttribute('data-gender') || 'L';
          document.getElementById('editStBirth').value       = btn.getAttribute('data-birth') || '';
          filterClassOptions(editClass, sid);
          editClass.value = btn.getAttribute('data-class') || '';
          document.getElementById('editStGuardian').value    = btn.getAttribute('data-guardian') || '';
          document.getElementById('editStRel').value         = btn.getAttribute('data-relation') || 'Ayah / Ibu';
          document.getElementById('editStConsent').checked   = btn.getAttribute('data-consent') === '1';
          editModal.style.display = 'flex';
          editModal.setAttribute('aria-hidden', 'false');
          document.getElementById('editStName').focus();
        });
      });
      document.getElementById('studentEditClose').addEventListener('click', closeEdit);
      document.getElementById('studentEditCancel').addEventListener('click', closeEdit);
      editModal.addEventListener('click', function (e) { if (e.target === editModal) closeEdit(); });
    }

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        if (editModal && editModal.style.display === 'flex') closeEdit();
        if (createModal && createModal.style.display === 'flex') closeCreate();
      }
    });
  })();
  </script>
<?php endif; ?>
<?= $this->endSection() ?>
