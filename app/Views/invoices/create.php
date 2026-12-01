<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<?php
/**
 * @var list<array<string, mixed>> $branches
 * @var ?string                    $branchId
 * @var list<array<string, mixed>> $classes
 * @var list<array<string, mixed>> $students
 */
$defaultDue = date('Y-m-d', strtotime(today_local() . ' +7 days'));
$idemKey    = 'batch-' . date('Ym') . '-' . substr(bin2hex(random_bytes(4)), 0, 8);
?>
<div class="narrow-col stack-lg">
  <div class="row-between">
    <h1>Terbitkan Tagihan Baru</h1>
    <a href="<?= site_url('invoices') ?>" class="btn btn-sm btn-secondary">Kembali</a>
  </div>

  <?php if (can('owner') && $branches !== []): ?>
    <form method="get" action="<?= site_url('invoices/create') ?>" class="surface row-between">
      <div class="field" style="flex:1">
        <label for="createBranchSel">Pilih Cabang Penerbit</label>
        <select id="createBranchSel" name="school_id" class="input" onchange="this.form.submit()">
          <?php foreach ($branches as $b): ?>
            <option value="<?= esc($b['id'], 'attr') ?>" <?= $branchId === $b['id'] ? 'selected' : '' ?>>
              <?= esc($b['code']) ?> — <?= esc($b['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    </form>
  <?php endif; ?>

  <form method="post" action="<?= site_url('invoices') ?>" class="surface stack" id="invoiceCreateForm">
    <?= csrf_field() ?>
    <input type="hidden" name="idempotency_key" value="<?= esc($idemKey, 'attr') ?>">

    <div class="form-grid form-grid-2">
      <div class="field">
        <label for="invTarget">Sasaran Penerbitan</label>
        <select id="invTarget" name="target" class="input" onchange="toggleInvTarget(this.value)">
          <option value="class">Massal Satu Kelas (US-3)</option>
          <option value="student">Satu Siswa Tertentu</option>
        </select>
      </div>

      <div class="field" id="targetClassWrap">
        <label for="invClass">Pilih Kelas</label>
        <select id="invClass" name="class_id" class="input">
          <?php foreach ($classes as $c): ?>
            <option value="<?= esc($c['id'], 'attr') ?>"><?= esc($c['name']) ?> (<?= (int) $c['student_count'] ?> siswa)</option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="field" id="targetStudentWrap" style="display:none">
        <label for="invStudent">Pilih Siswa</label>
        <select id="invStudent" name="student_id" class="input">
          <?php foreach ($students as $st): ?>
            <option value="<?= esc($st['id'], 'attr') ?>"><?= esc($st['full_name']) ?> (<?= esc($st['class_name'] ?: '-') ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>

    <div class="form-grid form-grid-2">
      <div class="field">
        <label for="invTitle">Judul Tagihan</label>
        <input id="invTitle" type="text" name="title" required maxlength="150" class="input" value="<?= esc((string) (old('title') ?: 'SPP & Kegiatan Bulanan'), 'attr') ?>">
      </div>

      <div class="field">
        <label for="invDueDate">Tanggal Jatuh Tempo</label>
        <input id="invDueDate" type="date" name="due_date" required class="input" value="<?= esc((string) (old('due_date') ?: $defaultDue), 'attr') ?>">
      </div>
    </div>

    <div class="stack" id="lineItemsBox">
      <div class="row-between">
        <label style="font-size:0.875rem;font-weight:700">Rincian Komponen Biaya (Rupiah)</label>
        <button type="button" class="btn btn-sm btn-secondary" onclick="addInvLine()"><?= icon('plus', 14) ?> Tambah Baris</button>
      </div>

      <div class="form-grid form-grid-2 inv-line">
        <div class="field">
          <label>Keterangan Komponen 1</label>
          <input type="text" name="item_desc[]" required class="input" value="SPP Bulanan">
        </div>
        <div class="field">
          <label>Nominal (Rp)</label>
          <input type="number" name="item_amount[]" min="1000" step="1000" required class="input inv-amt" value="700000" oninput="recalcInvTotal()">
        </div>
      </div>

      <div class="form-grid form-grid-2 inv-line">
        <div class="field">
          <label>Keterangan Komponen 2 (Opsional)</label>
          <input type="text" name="item_desc[]" class="input" value="">
        </div>
        <div class="field">
          <label>Nominal (Rp)</label>
          <input type="number" name="item_amount[]" min="0" step="1000" class="input inv-amt" value="" oninput="recalcInvTotal()">
        </div>
      </div>
    </div>

    <div class="row-between" style="border-top:1px solid var(--neutral-200);padding-top:16px">
      <div>
        <div style="font-size:0.75rem;color:var(--neutral-600)">Total per Siswa</div>
        <div style="font-size:1.5rem;font-weight:700" id="invTotalPreview">Rp 700.000</div>
      </div>
      <button type="submit" class="btn btn-primary">Terbitkan & Kirim Notifikasi</button>
    </div>
  </form>
</div>

<script>
  function toggleInvTarget(val) {
    document.getElementById('targetClassWrap').style.display = val === 'class' ? 'flex' : 'none';
    document.getElementById('targetStudentWrap').style.display = val === 'student' ? 'flex' : 'none';
  }
  function addInvLine() {
    const box = document.getElementById('lineItemsBox');
    const n = box.querySelectorAll('.inv-line').length + 1;
    const row = document.createElement('div');
    row.className = 'form-grid form-grid-2 inv-line';
    row.innerHTML = `
      <div class="field"><label>Keterangan Komponen ${n}</label><input type="text" name="item_desc[]" class="input"></div>
      <div class="field"><label>Nominal (Rp)</label><input type="number" name="item_amount[]" min="0" step="1000" class="input inv-amt" oninput="recalcInvTotal()"></div>
    `;
    box.appendChild(row);
  }
  function recalcInvTotal() {
    let sum = 0;
    document.querySelectorAll('.inv-amt').forEach((el) => { sum += Number(el.value || 0); });
    document.getElementById('invTotalPreview').textContent = 'Rp ' + sum.toLocaleString('id-ID');
  }
</script>
<?= $this->endSection() ?>
