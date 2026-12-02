<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<?php
/**
 * @var array<string, mixed>       $lead
 * @var list<array<string, mixed>> $classes
 * @var list<array<string, mixed>> $staff
 */
use App\Services\AdmissionService;

$stages     = AdmissionService::STAGES;
$temps      = AdmissionService::TEMPERATURES;
$srcs       = AdmissionService::SOURCES;
$actTypes   = AdmissionService::ACTIVITY_TYPES;
$currStage  = $stages[$lead['stage']] ?? $stages['lead'];
$currTemp   = $temps[$lead['temperature']] ?? ['label' => 'Warm', 'badge' => 'warning'];
$isEnrolled = $lead['stage'] === 'enrolled';

$waDigits = preg_replace('/[^0-9]/', '', (string) $lead['parent_phone']) ?? '';
if (str_starts_with($waDigits, '0')) {
    $waDigits = '62' . substr($waDigits, 1);
}
$waHref = $waDigits !== ''
    ? 'https://wa.me/' . $waDigits . '?text=' . rawurlencode("Halo {$lead['parent_relation']} {$lead['parent_name']}, kami dari tim Admisi {$lead['school_name']} terkait pendaftaran ananda {$lead['child_name']}.")
    : '#';

$visitVal = ! empty($lead['visit_scheduled_at']) ? str_replace(' ', 'T', substr((string) $lead['visit_scheduled_at'], 0, 16)) : '';
?>
<div class="stack-lg pdb-page">
  <!-- Header & Navigasi -->
  <div class="pdb-head">
    <div class="stack" style="gap:4px;min-width:0;flex:1 1 260px">
      <a href="<?= site_url('pdb') ?>" style="font-size:0.8125rem">&larr; Kembali ke Pipeline PDB</a>
      <div class="row" style="gap:8px;flex-wrap:wrap">
        <h1><?= esc($lead['child_name']) ?></h1>
        <span class="chip chip--<?= esc($currStage['badge'], 'attr') ?>"><?= esc($currStage['label']) ?></span>
        <span class="chip chip--<?= esc($currTemp['badge'], 'attr') ?>"><?= esc($currTemp['label']) ?></span>
      </div>
      <p style="font-size:0.8125rem;color:var(--neutral-600)">
        Kode: <strong><?= esc($lead['code']) ?></strong> · Cabang: <strong><?= esc($lead['school_code']) ?> — <?= esc($lead['school_name']) ?></strong> · Program: <?= esc($lead['program_interest'] ?: '-') ?>
      </p>
    </div>
    <div class="pdb-head-actions">
      <a href="<?= esc($waHref, 'attr') ?>" target="_blank" rel="noopener" class="btn btn-secondary">Chat WhatsApp Wali</a>
      <?php if ($isEnrolled && ! empty($lead['converted_student_id'])): ?>
        <a href="<?= site_url('children/' . $lead['converted_student_id']) ?>" class="btn btn-primary">Buka Profil Siswa Aktif &rarr;</a>
      <?php endif; ?>
      <form method="post" action="<?= site_url('pdb/' . $lead['id'] . '/delete') ?>" style="margin:0" onsubmit="return confirm('Hapus prospek PDB <?= esc($lead['child_name'], 'js') ?> (<?= esc($lead['code'], 'js') ?>)? Tindakan ini tidak dapat dibatalkan.')">
        <?= csrf_field() ?>
        <button type="submit" class="btn btn-danger">Hapus Prospek</button>
      </form>
    </div>
  </div>

  <!-- Stepper Tahapan Pipeline CRM -->
  <section class="surface stack">
    <div class="row-between">
      <h2>Progres Tahapan CRM PDB</h2>
      <span style="font-size:0.8125rem;color:var(--neutral-600)">Estimasi Nilai: <strong><?= esc(rupiah($lead['estimated_fee'])) ?></strong></span>
    </div>
    <div class="pdb-stepper">
      <?php foreach ($stages as $sKey => $sMeta): ?>
        <?php
        $isCurrent = $lead['stage'] === $sKey;
        $isPassed  = ! $isCurrent && $lead['stage'] !== 'lost' && $sKey !== 'lost' && $sMeta['order'] < $currStage['order'];
        ?>
        <?php if ($sKey === 'enrolled'): ?>
          <span class="chip chip--<?= $isCurrent ? 'success' : 'neutral' ?>" style="padding:7px 10px">
            <?= $isCurrent ? '✓ ' : '' ?><?= esc($sMeta['short']) ?>
          </span>
        <?php elseif ($isEnrolled): ?>
          <span class="chip chip--<?= $isPassed ? 'primary' : 'neutral' ?>" style="padding:7px 10px">
            <?= esc($sMeta['short']) ?>
          </span>
        <?php else: ?>
          <form method="post" action="<?= site_url('pdb/' . $lead['id'] . '/stage') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="stage" value="<?= esc($sKey, 'attr') ?>">
            <button type="submit" class="btn btn-sm <?= $isCurrent ? 'btn-primary' : ($isPassed ? 'btn-secondary' : 'btn-text') ?>" style="<?= $sKey === 'lost' ? 'color:var(--danger-600)' : '' ?>">
              <?= $isPassed ? '✓ ' : '' ?><?= esc($sMeta['short']) ?>
            </button>
          </form>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- Panel Konversi Resmi Menjadi Siswa Aktif -->
  <section id="convertBox" class="surface stack" style="border:1px solid var(--primary-border);background:var(--primary-50)">
    <?php if ($isEnrolled): ?>
      <div class="row-between">
        <div>
          <h2 style="color:var(--success-600)">✓ Resmi Terdaftar Sebagai Siswa Aktif</h2>
          <p style="font-size:0.875rem;color:var(--neutral-600)">
            Dikonversi pada <?= esc(substr((string) $lead['converted_at'], 0, 16)) ?> ·
            Siswa: <strong><?= esc($lead['converted_student_name'] ?: $lead['child_name']) ?></strong> ·
            Wali: <strong><?= esc($lead['converted_guardian_name'] ?: $lead['parent_name']) ?></strong>
            (<?= esc($lead['converted_guardian_phone'] ?: $lead['parent_phone']) ?>)
          </p>
        </div>
        <?php if (! empty($lead['converted_student_id'])): ?>
          <a href="<?= site_url('children/' . $lead['converted_student_id']) ?>" class="btn btn-primary">Lihat Profil Siswa</a>
        <?php endif; ?>
      </div>
    <?php else: ?>
      <div>
        <h2 style="color:var(--primary-600)">Resmikan Menjadi Siswa Aktif</h2>
        <p style="font-size:0.8125rem;color:var(--neutral-600)">
          Satu klik akan membuat data siswa resmi, menautkan/membuat akun login Wali Murid, menempatkan anak ke kelas, serta opsional menerbitkan tagihan uang pangkal ke buku besar.
        </p>
      </div>
      <form method="post" action="<?= site_url('pdb/' . $lead['id'] . '/convert') ?>" class="stack">
        <?= csrf_field() ?>
        <div class="form-grid form-grid-3">
          <div class="field">
            <label for="convClass">Penempatan Kelas (Cabang <?= esc($lead['school_code']) ?>)</label>
            <select id="convClass" name="class_id" class="input">
              <option value="">— Belum ditempatkan —</option>
              <?php foreach ($classes as $c): ?>
                <option value="<?= esc($c['id'], 'attr') ?>"><?= esc($c['name']) ?> (<?= esc($c['academic_year']) ?>)</option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="convPass">Sandi Awal Akun Wali (jika baru)</label>
            <input id="convPass" type="text" name="guardian_password" class="input" value="Pschool2026!">
          </div>
          <div class="field">
            <label for="convFee">Nominal Tagihan Uang Pangkal (Rp)</label>
            <input id="convFee" type="number" min="0" step="50000" name="registration_fee" class="input" value="<?= esc((string) $lead['estimated_fee'], 'attr') ?>">
          </div>
        </div>

        <div class="field">
          <label for="convHealth">Catatan Kesehatan / Alergi Anak (Terenkripsi)</label>
          <input id="convHealth" type="text" name="health_notes" class="input" placeholder="Opsional: misal alergi kacang / asma ringan">
        </div>

        <div class="row" style="gap:16px;flex-wrap:wrap;font-size:0.875rem">
          <label class="row" style="gap:6px;cursor:pointer">
            <input type="checkbox" name="create_invoice" value="1" checked>
            <span>Terbitkan Tagihan Uang Pangkal otomatis</span>
          </label>
          <label class="row" style="gap:6px;cursor:pointer">
            <input type="checkbox" name="photo_consent" value="1" checked>
            <span>Wali menyetujui izin publikasi foto aktivitas</span>
          </label>
        </div>

        <div class="row" style="justify-content:flex-end">
          <button type="submit" class="btn btn-primary" onclick="return confirm('Resmikan <?= esc($lead['child_name'], 'js') ?> menjadi Siswa Aktif sekarang?')">
            ✓ Resmikan Jadi Siswa Aktif
          </button>
        </div>
      </form>
    <?php endif; ?>
  </section>

  <!-- Aktivitas Follow-Up CRM & Form Edit Prospek -->
  <div class="pdb-detail-grid">
    <!-- Timeline Aktivitas -->
    <section class="surface stack">
      <h2>Log Aktivitas & Follow-Up</h2>
      <form method="post" action="<?= site_url('pdb/' . $lead['id'] . '/activities') ?>" class="stack" style="padding-bottom:12px;border-bottom:1px solid var(--neutral-200)">
        <?= csrf_field() ?>
        <div class="form-grid form-grid-2">
          <div class="field">
            <label for="actType">Jenis Aktivitas</label>
            <select id="actType" name="activity_type" class="input">
              <option value="whatsapp">Follow-up WhatsApp</option>
              <option value="call">Telepon</option>
              <option value="visit">Kunjungan / School Tour</option>
              <option value="trial">Trial Class</option>
              <option value="note">Catatan Internal</option>
            </select>
          </div>
          <div class="field">
            <label for="actNext">Follow-Up Berikutnya</label>
            <input id="actNext" type="date" name="next_followup_at" class="input" value="<?= esc((string) ($lead['next_followup_at'] ?? ''), 'attr') ?>">
          </div>
        </div>
        <div class="field">
          <label for="actSummary">Ringkasan Hasil Follow-Up *</label>
          <input id="actSummary" type="text" name="summary" class="input" required placeholder="Misal: Wali setuju jadwal kunjungan hari Kamis pukul 09.00">
        </div>
        <div class="field">
          <label for="actDetails">Detail Tambahan</label>
          <textarea id="actDetails" name="details" rows="2" class="input" placeholder="Catatan percakapan atau pertanyaan wali..."></textarea>
        </div>
        <button type="submit" class="btn btn-secondary">Catat Aktivitas</button>
      </form>

      <div class="divide-list">
        <?php foreach ($lead['activities'] as $act): ?>
          <div style="padding:8px 0">
            <div class="row-between" style="font-size:0.75rem;color:var(--neutral-600)">
              <strong><?= esc($actTypes[$act['activity_type']] ?? $act['activity_type']) ?></strong>
              <span><?= esc(substr((string) $act['created_at'], 0, 16)) ?><?= ! empty($act['actor_name']) ? ' · ' . esc($act['actor_name']) : '' ?></span>
            </div>
            <div style="font-size:0.875rem;font-weight:600;margin-top:2px"><?= esc($act['summary']) ?></div>
            <?php if (! empty($act['details'])): ?>
              <div style="font-size:0.8125rem;color:var(--neutral-600);margin-top:2px"><?= nl2br(esc($act['details'])) ?></div>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </section>

    <!-- Edit Detail Prospek & Opportunity -->
    <section class="surface stack">
      <h2>Informasi Prospek & Opportunity</h2>
      <form method="post" action="<?= site_url('pdb/' . $lead['id']) ?>" class="stack">
        <?= csrf_field() ?>
        <div class="form-grid form-grid-2">
          <div class="field">
            <label for="edChild">Nama Calon Siswa *</label>
            <input id="edChild" type="text" name="child_name" class="input" required value="<?= esc((string) $lead['child_name'], 'attr') ?>">
          </div>
          <div class="field">
            <label for="edNick">Nama Panggilan</label>
            <input id="edNick" type="text" name="child_nickname" class="input" value="<?= esc((string) ($lead['child_nickname'] ?? ''), 'attr') ?>">
          </div>
          <div class="field">
            <label for="edGender">Gender</label>
            <select id="edGender" name="child_gender" class="input">
              <option value="">—</option>
              <option value="L" <?= $lead['child_gender'] === 'L' ? 'selected' : '' ?>>Laki-laki</option>
              <option value="P" <?= $lead['child_gender'] === 'P' ? 'selected' : '' ?>>Perempuan</option>
            </select>
          </div>
          <div class="field">
            <label for="edBirth">Tanggal Lahir</label>
            <input id="edBirth" type="date" name="child_birth_date" class="input" value="<?= esc((string) ($lead['child_birth_date'] ?? ''), 'attr') ?>">
          </div>
          <div class="field">
            <label for="edProg">Program Diminati</label>
            <select id="edProg" name="program_interest" class="input">
              <?php foreach (AdmissionService::PROGRAMS as $prog): ?>
                <option value="<?= esc($prog, 'attr') ?>" <?= ($lead['program_interest'] ?? '') === $prog ? 'selected' : '' ?>><?= esc($prog) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="edYear">Tahun Ajaran</label>
            <input id="edYear" type="text" name="target_academic_year" class="input" value="<?= esc((string) $lead['target_academic_year'], 'attr') ?>">
          </div>
          <div class="field">
            <label for="edParent">Nama Wali *</label>
            <input id="edParent" type="text" name="parent_name" class="input" required value="<?= esc((string) $lead['parent_name'], 'attr') ?>">
          </div>
          <div class="field">
            <label for="edRel">Hubungan</label>
            <input id="edRel" type="text" name="parent_relation" class="input" value="<?= esc((string) $lead['parent_relation'], 'attr') ?>">
          </div>
          <div class="field">
            <label for="edPhone">WhatsApp / HP *</label>
            <input id="edPhone" type="tel" name="parent_phone" class="input" required value="<?= esc((string) $lead['parent_phone'], 'attr') ?>">
          </div>
          <div class="field">
            <label for="edEmail">Email</label>
            <input id="edEmail" type="email" name="parent_email" class="input" value="<?= esc((string) ($lead['parent_email'] ?? ''), 'attr') ?>">
          </div>
          <div class="field">
            <label for="edSource">Sumber Lead</label>
            <select id="edSource" name="source" class="input">
              <?php foreach ($srcs as $k => $lbl): ?>
                <option value="<?= esc($k, 'attr') ?>" <?= $lead['source'] === $k ? 'selected' : '' ?>><?= esc($lbl) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="edTemp">Prioritas / Suhu</label>
            <select id="edTemp" name="temperature" class="input">
              <?php foreach ($temps as $k => $tm): ?>
                <option value="<?= esc($k, 'attr') ?>" <?= $lead['temperature'] === $k ? 'selected' : '' ?>><?= esc($tm['label']) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="field">
            <label for="edFee">Estimasi Uang Pangkal (Rp)</label>
            <input id="edFee" type="number" min="0" step="50000" name="estimated_fee" class="input" value="<?= esc((string) $lead['estimated_fee'], 'attr') ?>">
          </div>
          <div class="field">
            <label for="edVisit">Jadwal School Tour / Trial</label>
            <input id="edVisit" type="datetime-local" name="visit_scheduled_at" class="input" value="<?= esc($visitVal, 'attr') ?>">
          </div>
          <div class="field">
            <label for="edFollow">Jadwal Follow-Up</label>
            <input id="edFollow" type="date" name="next_followup_at" class="input" value="<?= esc((string) ($lead['next_followup_at'] ?? ''), 'attr') ?>">
          </div>
          <?php if ($staff !== []): ?>
            <div class="field">
              <label for="edAssign">PIC Admisi</label>
              <select id="edAssign" name="assigned_to" class="input">
                <option value="">— Belum ditentukan —</option>
                <?php foreach ($staff as $stf): ?>
                  <option value="<?= esc($stf['id'], 'attr') ?>" <?= ($lead['assigned_to'] ?? '') === $stf['id'] ? 'selected' : '' ?>><?= esc($stf['full_name']) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          <?php endif; ?>
        </div>
        <div class="field">
          <label for="edNotes">Catatan Prospek</label>
          <textarea id="edNotes" name="notes" rows="3" class="input"><?= esc((string) ($lead['notes'] ?? '')) ?></textarea>
        </div>
        <button type="submit" class="btn btn-primary">Simpan Perubahan Prospek</button>
      </form>
    </section>
  </div>
</div>
<?= $this->endSection() ?>
