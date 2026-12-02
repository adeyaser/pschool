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
    <div class="row" style="gap:8px;flex-wrap:wrap">
      <?php if (can('owner') && $branches !== []): ?>
        <form method="get" action="<?= site_url('classes') ?>" class="row" style="margin:0">
          <label class="sr-only" for="clsBranch">Filter cabang</label>
          <select id="clsBranch" name="school_id" class="input" style="width:auto;min-height:40px" onchange="this.form.submit()">
            <option value="">Semua Cabang</option>
            <?php foreach ($branches as $b): ?>
              <option value="<?= esc($b['id'], 'attr') ?>" <?= $branchId === $b['id'] ? 'selected' : '' ?>>
                <?= esc($b['code']) ?> — <?= esc($b['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </form>
      <?php endif; ?>
      <?php if (can('admin', 'owner')): ?>
        <button type="button" id="openCreateClassBtn" class="btn btn-sm btn-primary"><?= icon('plus', 16) ?> Tambah Kelas Baru</button>
      <?php endif; ?>
    </div>
  </div>

  <!-- Daftar Kelas (Lebar Penuh) -->
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>Nama Kelas</th>
          <th>Cabang</th>
          <th>Tahun Ajaran</th>
          <th>Guru Pengampu</th>
          <th class="num">Siswa</th>
          <th style="width:1%;white-space:nowrap">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php if ($classes === []): ?>
          <tr>
            <td colspan="6" style="text-align:center;color:var(--neutral-600);padding:24px">Belum ada kelas pada filter ini.</td>
          </tr>
        <?php else: ?>
          <?php foreach ($classes as $c): ?>
            <?php $assignedIds = array_column($c['teachers'], 'id'); ?>
            <tr>
              <td style="font-weight:700"><?= esc($c['name']) ?></td>
              <td data-label="Cabang"><span><span class="chip chip--neutral"><?= esc($c['school_code']) ?></span> <?= esc($c['school_name']) ?></span></td>
              <td data-label="Tahun Ajaran"><?= esc($c['academic_year']) ?></td>
              <td data-label="Guru Pengampu"><?= esc(implode(', ', array_column($c['teachers'], 'name')) ?: 'Belum ada') ?></td>
              <td data-label="Siswa" class="num"><?= (int) $c['student_count'] ?></td>
              <td data-label="Aksi" data-actions style="white-space:nowrap">
                <div class="row" style="gap:6px;flex-wrap:nowrap">
                  <?php if (can('admin', 'owner')): ?>
                    <button
                      type="button"
                      class="btn btn-sm btn-secondary js-edit-class"
                      data-action="<?= esc(site_url('classes/' . $c['id']), 'attr') ?>"
                      data-school="<?= esc((string) $c['school_id'], 'attr') ?>"
                      data-school-label="<?= esc($c['school_code'] . ' — ' . $c['school_name'], 'attr') ?>"
                      data-name="<?= esc((string) $c['name'], 'attr') ?>"
                      data-year="<?= esc((string) $c['academic_year'], 'attr') ?>"
                      data-teachers="<?= esc(json_encode($assignedIds), 'attr') ?>">
                      Ubah
                    </button>
                  <?php endif; ?>
                  <a href="<?= site_url('attendance?class_id=' . urlencode($c['id'])) ?>" class="btn btn-sm btn-secondary">Absensi</a>
                  <a href="<?= site_url('students?class_id=' . urlencode($c['id'])) ?>" class="btn btn-sm btn-text">Siswa</a>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<?php if (can('admin', 'owner')): ?>
  <!-- Modal Tambah Kelas Baru -->
  <div id="classCreateModal" class="fb-likes-backdrop" style="display:none;z-index:210" aria-hidden="true">
    <div class="fb-likes-dialog" role="dialog" aria-modal="true" aria-labelledby="classCreateTitle" style="width:min(520px,100%);max-height:90dvh">
      <div class="fb-likes-head">
        <span id="classCreateTitle">Tambah Kelas Baru</span>
        <button type="button" class="btn btn-sm btn-text" id="classCreateClose" aria-label="Tutup">&times;</button>
      </div>
      <div class="fb-likes-body" style="padding:16px">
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

          <div class="form-grid form-grid-2">
            <div class="field">
              <label for="newClsName">Nama Kelas</label>
              <input id="newClsName" type="text" name="name" required maxlength="100" class="input" placeholder="Contoh: TK A Ceria">
            </div>
            <div class="field">
              <label for="newClsYear">Tahun Ajaran</label>
              <input id="newClsYear" type="text" name="academic_year" required value="2026/2027" class="input">
            </div>
          </div>

          <div class="field">
            <label>Tugaskan Guru Kelas</label>
            <div id="createTeacherList" class="stack" style="gap:6px;max-height:180px;overflow-y:auto;padding:8px 10px;background:var(--neutral-100);border-radius:8px">
              <?php foreach ($teachers as $t): ?>
                <label class="row js-create-teacher-opt" data-school="<?= esc((string) ($t['school_id'] ?? ''), 'attr') ?>" style="gap:8px;font-weight:400;font-size:0.875rem">
                  <input type="checkbox" name="teacher_ids[]" value="<?= esc($t['id'], 'attr') ?>">
                  <span><?= esc($t['full_name']) ?> <?= ! empty($t['school_code']) ? '(' . esc($t['school_code']) . ')' : '' ?></span>
                </label>
              <?php endforeach; ?>
              <div id="createTeacherEmpty" style="display:none;font-size:0.8125rem;color:var(--neutral-600)">
                Belum ada akun guru di cabang ini. Tambah guru terlebih dahulu di menu <a href="<?= site_url('users') ?>">Akun Staf & Wali</a>.
              </div>
            </div>
          </div>

          <div class="row" style="justify-content:flex-end;gap:8px;margin-top:4px">
            <button type="button" class="btn btn-secondary" id="classCreateCancel">Batal</button>
            <button type="submit" class="btn btn-primary"><?= icon('plus', 18) ?> Simpan Kelas</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Modal Ubah Kelas & Guru Pengampu -->
  <div id="classEditModal" class="fb-likes-backdrop" style="display:none;z-index:210" aria-hidden="true">
    <div class="fb-likes-dialog" role="dialog" aria-modal="true" aria-labelledby="classEditTitle" style="width:min(520px,100%);max-height:90dvh">
      <div class="fb-likes-head">
        <span id="classEditTitle">Ubah Kelas & Guru</span>
        <button type="button" class="btn btn-sm btn-text" id="classEditClose" aria-label="Tutup">&times;</button>
      </div>
      <div class="fb-likes-body" style="padding:16px">
        <form id="classEditForm" method="post" action="" class="stack">
          <?= csrf_field() ?>
          <input type="hidden" id="editClsSchoolId" name="school_id" value="">

          <div class="field">
            <label>Cabang</label>
            <input type="text" id="editClsSchoolLabel" class="input" readonly style="background:var(--neutral-100);color:var(--neutral-600)">
          </div>

          <div class="form-grid form-grid-2">
            <div class="field">
              <label for="editClsName">Nama Kelas</label>
              <input id="editClsName" type="text" name="name" required maxlength="100" class="input">
            </div>
            <div class="field">
              <label for="editClsYear">Tahun Ajaran</label>
              <input id="editClsYear" type="text" name="academic_year" required class="input">
            </div>
          </div>

          <div class="field">
            <label>Guru Pengampu</label>
            <div id="editTeacherList" class="stack" style="gap:6px;max-height:180px;overflow-y:auto;padding:8px 10px;background:var(--neutral-100);border-radius:8px">
              <?php foreach ($teachers as $t): ?>
                <label class="row js-edit-teacher-opt" data-school="<?= esc((string) ($t['school_id'] ?? ''), 'attr') ?>" style="gap:8px;font-weight:400;font-size:0.875rem">
                  <input type="checkbox" name="teacher_ids[]" value="<?= esc($t['id'], 'attr') ?>">
                  <span><?= esc($t['full_name']) ?></span>
                </label>
              <?php endforeach; ?>
              <div id="editTeacherEmpty" style="display:none;font-size:0.8125rem;color:var(--neutral-600)">
                Belum ada akun guru di cabang ini. Tambah guru terlebih dahulu di menu <a href="<?= site_url('users') ?>">Akun Staf & Wali</a>.
              </div>
            </div>
          </div>

          <div class="row" style="justify-content:flex-end;gap:8px;margin-top:4px">
            <button type="button" class="btn btn-secondary" id="classEditCancel">Batal</button>
            <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <script>
  (function () {
    function filterTeachers(selector, emptyId, schoolId, checkedIds) {
      var items = document.querySelectorAll(selector);
      var shown = 0;
      items.forEach(function (lbl) {
        var match = !schoolId || lbl.getAttribute('data-school') === schoolId;
        lbl.style.display = match ? 'flex' : 'none';
        var cb = lbl.querySelector('input[type="checkbox"]');
        if (cb) {
          if (!match) {
            cb.checked = false;
          } else if (Array.isArray(checkedIds)) {
            cb.checked = checkedIds.indexOf(cb.value) !== -1;
          }
        }
        if (match) shown++;
      });
      var emptyEl = document.getElementById(emptyId);
      if (emptyEl) emptyEl.style.display = shown === 0 ? 'block' : 'none';
    }

    var createModal  = document.getElementById('classCreateModal');
    var openCreate   = document.getElementById('openCreateClassBtn');
    var newBranchSel = document.getElementById('newClsBranch');
    function closeCreate() {
      if (!createModal) return;
      createModal.style.display = 'none';
      createModal.setAttribute('aria-hidden', 'true');
    }
    if (openCreate && createModal) {
      openCreate.addEventListener('click', function () {
        var sid = newBranchSel ? newBranchSel.value : '';
        filterTeachers('.js-create-teacher-opt', 'createTeacherEmpty', sid, []);
        createModal.style.display = 'flex';
        createModal.setAttribute('aria-hidden', 'false');
        document.getElementById('newClsName').focus();
      });
      if (newBranchSel) {
        newBranchSel.addEventListener('change', function () {
          filterTeachers('.js-create-teacher-opt', 'createTeacherEmpty', newBranchSel.value, []);
        });
      }
      document.getElementById('classCreateClose').addEventListener('click', closeCreate);
      document.getElementById('classCreateCancel').addEventListener('click', closeCreate);
      createModal.addEventListener('click', function (e) { if (e.target === createModal) closeCreate(); });
    }

    var editModal = document.getElementById('classEditModal');
    var editForm  = document.getElementById('classEditForm');
    function closeEdit() {
      if (!editModal) return;
      editModal.style.display = 'none';
      editModal.setAttribute('aria-hidden', 'true');
    }
    if (editModal && editForm) {
      document.querySelectorAll('.js-edit-class').forEach(function (btn) {
        btn.addEventListener('click', function () {
          var sid = btn.getAttribute('data-school') || '';
          var tids = [];
          try { tids = JSON.parse(btn.getAttribute('data-teachers') || '[]'); } catch (e) {}
          editForm.action = btn.getAttribute('data-action') || '';
          document.getElementById('editClsSchoolId').value    = sid;
          document.getElementById('editClsSchoolLabel').value = btn.getAttribute('data-school-label') || '';
          document.getElementById('editClsName').value        = btn.getAttribute('data-name') || '';
          document.getElementById('editClsYear').value        = btn.getAttribute('data-year') || '';
          filterTeachers('.js-edit-teacher-opt', 'editTeacherEmpty', sid, tids);
          editModal.style.display = 'flex';
          editModal.setAttribute('aria-hidden', 'false');
          document.getElementById('editClsName').focus();
        });
      });
      document.getElementById('classEditClose').addEventListener('click', closeEdit);
      document.getElementById('classEditCancel').addEventListener('click', closeEdit);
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
