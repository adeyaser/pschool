<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<?php
/**
 * @var array<string, mixed>       $crm
 * @var array<string, mixed>       $filter
 * @var string                     $viewMode
 * @var list<array<string, mixed>> $branches
 * @var list<array<string, mixed>> $staff
 */
use App\Services\AdmissionService;

$kpi    = $crm['kpi'];
$stages = AdmissionService::STAGES;
$temps  = AdmissionService::TEMPERATURES;
$srcs   = AdmissionService::SOURCES;
$today  = today_local();

$waUrl = static function (string $phone, string $childName): string {
    $digits = preg_replace('/[^0-9]/', '', $phone) ?? '';
    if (str_starts_with($digits, '0')) {
        $digits = '62' . substr($digits, 1);
    }
    $text = rawurlencode("Halo Ayah/Bunda, kami dari tim Admisi sekolah ingin menindaklanjuti pendaftaran ananda {$childName}.");

    return $digits !== '' ? "https://wa.me/{$digits}?text={$text}" : '#';
};

$nextStageMap = [
    'lead'        => 'contacted',
    'contacted'   => 'opportunity',
    'opportunity' => 'application',
    'application' => 'payment',
];

$baseQuery = array_filter([
    'school_id'   => $filter['school_id'] ?? null,
    'stage'       => $filter['stage'] ?? null,
    'source'      => $filter['source'] ?? null,
    'temperature' => $filter['temperature'] ?? null,
    'q'           => $filter['q'] ?? null,
]);
?>
<div class="stack-lg pdb-page">
  <div class="pdb-head">
    <div style="min-width:0;flex:1 1 260px">
      <h1>PDB — Pendaftaran Siswa Baru (CRM)</h1>
      <p style="font-size:0.875rem;color:var(--neutral-600)">
        Kelola alur prospek dari Lead Masuk, Opportunity/Kunjungan, hingga resmi menjadi Siswa Aktif.
      </p>
    </div>
    <div class="pdb-head-actions">
      <div class="pill-bar" role="tablist" aria-label="Mode tampilan PDB">
        <a href="<?= site_url('pdb?' . http_build_query($baseQuery + ['view' => 'kanban'])) ?>" class="pill-tab <?= $viewMode === 'kanban' ? 'is-active' : '' ?>">Papan Kanban</a>
        <a href="<?= site_url('pdb?' . http_build_query($baseQuery + ['view' => 'table'])) ?>" class="pill-tab <?= $viewMode === 'table' ? 'is-active' : '' ?>">Daftar Tabel</a>
      </div>
      <button type="button" class="btn btn-primary" onclick="var f=document.getElementById('pdbCreateBox');f.style.display=f.style.display==='none'?'block':'none';if(f.style.display==='block'){f.scrollIntoView({behavior:'smooth',block:'start'});}">
        + Tambah Lead Baru
      </button>
    </div>
  </div>

  <!-- Ringkasan Funnel CRM -->
  <div class="kpi-grid">
    <div class="kpi-box">
      <div class="kpi-label">Pipeline Aktif</div>
      <div class="kpi-value"><?= esc((string) $kpi['active_pipeline']) ?></div>
      <div class="kpi-sub">Dari total <?= esc((string) $kpi['total']) ?> prospek</div>
    </div>
    <div class="kpi-box">
      <div class="kpi-label">Estimasi Nilai Opportunity</div>
      <div class="kpi-value" style="color:var(--primary-600)"><?= esc(rupiah($kpi['active_value'])) ?></div>
      <div class="kpi-sub">Potensi uang pangkal aktif</div>
    </div>
    <div class="kpi-box">
      <div class="kpi-label">Resmi Jadi Siswa</div>
      <div class="kpi-value" style="color:var(--success-600)"><?= esc((string) $kpi['enrolled_count']) ?></div>
      <div class="kpi-sub">Rasio konversi <?= esc((string) $kpi['conversion_rate']) ?>%</div>
    </div>
    <div class="kpi-box">
      <div class="kpi-label">Perlu Follow-Up</div>
      <div class="kpi-value" style="color:<?= $kpi['due_followup'] > 0 ? 'var(--danger-600)' : 'var(--neutral-900)' ?>"><?= esc((string) $kpi['due_followup']) ?></div>
      <div class="kpi-sub">Jatuh tempo s.d. hari ini</div>
    </div>
  </div>

  <!-- Form Tambah Lead / Prospek Baru -->
  <section id="pdbCreateBox" class="surface stack" style="display:<?= old('child_name') ? 'block' : 'none' ?>">
    <div class="row-between">
      <h2>Tambah Lead / Calon Siswa Baru</h2>
      <button type="button" class="btn btn-sm btn-text" onclick="document.getElementById('pdbCreateBox').style.display='none'">Tutup</button>
    </div>
    <form method="post" action="<?= site_url('pdb') ?>" class="stack">
      <?= csrf_field() ?>
      <div class="form-grid form-grid-3">
        <?php if (can('owner') && $branches !== []): ?>
          <div class="field">
            <label for="newPdbSchool">Cabang Tujuan *</label>
            <select id="newPdbSchool" name="school_id" class="input" required>
              <?php foreach ($branches as $b): ?>
                <option value="<?= esc($b['id'], 'attr') ?>" <?= ($filter['school_id'] ?? '') === $b['id'] ? 'selected' : '' ?>>
                  <?= esc($b['code']) ?> — <?= esc($b['name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>
        <?php endif; ?>

        <div class="field">
          <label for="newChildName">Nama Lengkap Calon Siswa *</label>
          <input id="newChildName" type="text" name="child_name" class="input" required value="<?= esc((string) old('child_name'), 'attr') ?>" placeholder="Contoh: Arkanza Putra">
        </div>

        <div class="field">
          <label for="newChildNick">Nama Panggilan</label>
          <input id="newChildNick" type="text" name="child_nickname" class="input" value="<?= esc((string) old('child_nickname'), 'attr') ?>" placeholder="Contoh: Arkan">
        </div>

        <div class="field">
          <label for="newGender">Jenis Kelamin</label>
          <select id="newGender" name="child_gender" class="input">
            <option value="">— Pilih —</option>
            <option value="L" <?= old('child_gender') === 'L' ? 'selected' : '' ?>>Laki-laki</option>
            <option value="P" <?= old('child_gender') === 'P' ? 'selected' : '' ?>>Perempuan</option>
          </select>
        </div>

        <div class="field">
          <label for="newBirth">Tanggal Lahir Anak</label>
          <input id="newBirth" type="date" name="child_birth_date" class="input" value="<?= esc((string) old('child_birth_date'), 'attr') ?>">
        </div>

        <div class="field">
          <label for="newProg">Program Diminati</label>
          <select id="newProg" name="program_interest" class="input">
            <?php foreach (AdmissionService::PROGRAMS as $prog): ?>
              <option value="<?= esc($prog, 'attr') ?>" <?= old('program_interest') === $prog ? 'selected' : '' ?>><?= esc($prog) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="field">
          <label for="newParentName">Nama Orang Tua / Wali *</label>
          <input id="newParentName" type="text" name="parent_name" class="input" required value="<?= esc((string) old('parent_name'), 'attr') ?>" placeholder="Contoh: Bunda Rina">
        </div>

        <div class="field">
          <label for="newParentRel">Hubungan</label>
          <select id="newParentRel" name="parent_relation" class="input">
            <option value="Ibu">Ibu</option>
            <option value="Ayah">Ayah</option>
            <option value="Wali">Wali</option>
          </select>
        </div>

        <div class="field">
          <label for="newParentPhone">No. WhatsApp / HP *</label>
          <input id="newParentPhone" type="tel" name="parent_phone" class="input" required value="<?= esc((string) old('parent_phone'), 'attr') ?>" placeholder="0812xxxxxxxx">
        </div>

        <div class="field">
          <label for="newParentEmail">Email Orang Tua</label>
          <input id="newParentEmail" type="email" name="parent_email" class="input" value="<?= esc((string) old('parent_email'), 'attr') ?>" placeholder="opsional@email.com">
        </div>

        <div class="field">
          <label for="newSource">Sumber Lead</label>
          <select id="newSource" name="source" class="input">
            <?php foreach ($srcs as $k => $lbl): ?>
              <option value="<?= esc($k, 'attr') ?>" <?= old('source', 'whatsapp') === $k ? 'selected' : '' ?>><?= esc($lbl) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="field">
          <label for="newTemp">Prioritas / Suhu Prospek</label>
          <select id="newTemp" name="temperature" class="input">
            <?php foreach ($temps as $k => $tm): ?>
              <option value="<?= esc($k, 'attr') ?>" <?= old('temperature', 'warm') === $k ? 'selected' : '' ?>><?= esc($tm['label']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="field">
          <label for="newStage">Tahap Awal</label>
          <select id="newStage" name="stage" class="input">
            <?php foreach ($stages as $k => $st): ?>
              <?php if (in_array($k, ['enrolled', 'lost'], true)) { continue; } ?>
              <option value="<?= esc($k, 'attr') ?>" <?= old('stage', 'lead') === $k ? 'selected' : '' ?>><?= esc($st['label']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="field">
          <label for="newFee">Estimasi Uang Pangkal (Rp)</label>
          <input id="newFee" type="number" min="0" step="50000" name="estimated_fee" class="input" value="<?= esc((string) old('estimated_fee', '4500000'), 'attr') ?>">
        </div>

        <div class="field">
          <label for="newFollowup">Jadwal Follow-Up Berikutnya</label>
          <input id="newFollowup" type="date" name="next_followup_at" class="input" value="<?= esc((string) old('next_followup_at', date('Y-m-d', strtotime($today . ' +1 day'))), 'attr') ?>">
        </div>
      </div>

      <div class="field">
        <label for="newNotes">Catatan Awal / Kebutuhan Khusus</label>
        <textarea id="newNotes" name="notes" rows="2" class="input" placeholder="Misal: tertarik kelas bilingual, ingin jadwal school tour hari Sabtu..."><?= esc((string) old('notes')) ?></textarea>
      </div>

      <div class="row" style="justify-content:flex-end;gap:8px">
        <button type="button" class="btn btn-secondary" onclick="document.getElementById('pdbCreateBox').style.display='none'">Batal</button>
        <button type="submit" class="btn btn-primary">Simpan Prospek ke Pipeline</button>
      </div>
    </form>
  </section>

  <!-- Filter Pencarian CRM -->
  <form method="get" action="<?= site_url('pdb') ?>" class="surface pdb-filter-grid">
    <input type="hidden" name="view" value="<?= esc($viewMode, 'attr') ?>">
    <?php if (can('owner') && $branches !== []): ?>
      <div class="field">
        <label for="fBranch">Cabang</label>
        <select id="fBranch" name="school_id" class="input">
          <option value="">Semua Cabang</option>
          <?php foreach ($branches as $b): ?>
            <option value="<?= esc($b['id'], 'attr') ?>" <?= ($filter['school_id'] ?? '') === $b['id'] ? 'selected' : '' ?>>
              <?= esc($b['code']) ?> — <?= esc($b['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    <?php endif; ?>

    <div class="field">
      <label for="fSource">Sumber Lead</label>
      <select id="fSource" name="source" class="input">
        <option value="">Semua Sumber</option>
        <?php foreach ($srcs as $k => $lbl): ?>
          <option value="<?= esc($k, 'attr') ?>" <?= ($filter['source'] ?? '') === $k ? 'selected' : '' ?>><?= esc($lbl) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="field">
      <label for="fTemp">Suhu Prospek</label>
      <select id="fTemp" name="temperature" class="input">
        <option value="">Semua Suhu</option>
        <?php foreach ($temps as $k => $tm): ?>
          <option value="<?= esc($k, 'attr') ?>" <?= ($filter['temperature'] ?? '') === $k ? 'selected' : '' ?>><?= esc($tm['label']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="field pdb-filter-search">
      <label for="fQuery">Cari Nama Anak / Wali / Kode</label>
      <div class="row" style="gap:6px">
        <input id="fQuery" type="search" name="q" class="input" value="<?= esc((string) ($filter['q'] ?? ''), 'attr') ?>" placeholder="Ketik nama, HP, atau kode PDB...">
        <button type="submit" class="btn btn-primary">Filter</button>
        <?php if (! empty($filter['source']) || ! empty($filter['temperature']) || ! empty($filter['q']) || ! empty($filter['stage'])): ?>
          <a href="<?= site_url('pdb?view=' . urlencode($viewMode)) ?>" class="btn btn-secondary">Reset</a>
        <?php endif; ?>
      </div>
    </div>
  </form>

  <?php if ($viewMode === 'kanban'): ?>
    <!-- Tab Pintasan Tahap (memudahkan navigasi di HP maupun Desktop) -->
    <div class="pdb-stage-tabs" role="tablist" aria-label="Saring kolom tahap pipeline">
      <button type="button" class="pdb-stage-tab is-active" data-pdb-stage-filter="all">
        Semua Tahap <span class="pdb-tab-count"><?= esc((string) $kpi['total']) ?></span>
      </button>
      <?php foreach ($stages as $sKey => $sMeta): ?>
        <?php $cnt = (int) ($crm['stage_stats'][$sKey]['count'] ?? 0); ?>
        <button type="button" class="pdb-stage-tab" data-pdb-stage-filter="<?= esc($sKey, 'attr') ?>">
          <?= esc($sMeta['short']) ?> <span class="pdb-tab-count"><?= esc((string) $cnt) ?></span>
        </button>
      <?php endforeach; ?>
    </div>

    <!-- Papan Kanban CRM Pipeline -->
    <div class="pdb-board-wrap">
      <div class="pdb-board" id="pdbBoard" aria-label="Papan Pipeline CRM PDB">
        <?php foreach ($stages as $stageKey => $meta): ?>
          <?php
          $colLeads = $crm['by_stage'][$stageKey] ?? [];
          $stat     = $crm['stage_stats'][$stageKey] ?? ['count' => 0, 'value' => 0];
          ?>
          <section class="pdb-col" data-stage="<?= esc($stageKey, 'attr') ?>">
            <div class="pdb-col-head">
              <div style="min-width:0">
                <div class="pdb-col-title"><?= esc($meta['label']) ?></div>
                <div class="pdb-col-sub"><?= esc(rupiah($stat['value'])) ?></div>
              </div>
              <span class="chip chip--<?= esc($meta['badge'], 'attr') ?>"><?= esc((string) $stat['count']) ?></span>
            </div>

            <?php if ($colLeads === []): ?>
              <div class="pdb-empty-col">Belum ada prospek di tahap ini.</div>
            <?php else: ?>
              <?php foreach ($colLeads as $ld): ?>
                <?php
                $tm        = $temps[$ld['temperature']] ?? ['label' => 'Warm', 'badge' => 'warning'];
                $isDue     = ! empty($ld['next_followup_at']) && $ld['next_followup_at'] <= $today && ! in_array($stageKey, ['enrolled', 'lost'], true);
                $nextStage = $nextStageMap[$stageKey] ?? null;
                ?>
                <article class="pdb-card">
                  <div class="pdb-card-top">
                    <span class="pdb-card-code"><?= esc($ld['code']) ?></span>
                    <div class="row" style="gap:4px;flex-shrink:0">
                      <span class="chip chip--neutral" style="font-size:0.6875rem"><?= esc($ld['school_code']) ?></span>
                      <span class="chip chip--<?= esc($tm['badge'], 'attr') ?>" style="font-size:0.6875rem"><?= esc(strtoupper((string) $ld['temperature'])) ?></span>
                    </div>
                  </div>

                  <div>
                    <a href="<?= site_url('pdb/' . $ld['id']) ?>" class="pdb-card-name">
                      <?= esc($ld['child_name']) ?>
                    </a>
                    <div class="pdb-card-prog">
                      <?= esc($ld['program_interest'] ?: 'Program Umum') ?> · <?= esc($ld['target_academic_year']) ?>
                    </div>
                  </div>

                  <div class="pdb-card-meta">
                    <span><?= esc($ld['parent_relation']) ?>: <strong><?= esc($ld['parent_name']) ?></strong></span>
                  </div>
                  <div class="pdb-card-meta">
                    <span><?= esc($srcs[$ld['source']] ?? $ld['source']) ?></span>
                    <span>·</span>
                    <strong style="color:var(--neutral-900)"><?= esc(rupiah($ld['estimated_fee'])) ?></strong>
                  </div>

                  <?php if (! empty($ld['next_followup_at']) && ! in_array($stageKey, ['enrolled', 'lost'], true)): ?>
                    <div class="pdb-card-followup <?= $isDue ? 'is-due' : '' ?>">
                      Follow-up: <?= esc(tgl($ld['next_followup_at'])) ?><?= $isDue ? ' · Jatuh tempo' : '' ?>
                    </div>
                  <?php endif; ?>

                  <div class="pdb-card-actions">
                    <a href="<?= site_url('pdb/' . $ld['id']) ?>" class="btn btn-sm btn-secondary" style="flex:1;text-align:center">Detail</a>
                    <a href="<?= esc($waUrl((string) $ld['parent_phone'], (string) $ld['child_name']), 'attr') ?>" target="_blank" rel="noopener" class="btn btn-sm btn-secondary" title="Chat WhatsApp">WA</a>
                    <?php if ($nextStage !== null): ?>
                      <form method="post" action="<?= site_url('pdb/' . $ld['id'] . '/stage') ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="stage" value="<?= esc($nextStage, 'attr') ?>">
                        <button type="submit" class="btn btn-sm btn-primary" title="Pindah ke <?= esc($stages[$nextStage]['label'], 'attr') ?>">
                          &rarr; <?= esc($stages[$nextStage]['short']) ?>
                        </button>
                      </form>
                    <?php elseif ($stageKey === 'payment'): ?>
                      <a href="<?= site_url('pdb/' . $ld['id'] . '#convertBox') ?>" class="btn btn-sm btn-primary">Resmikan &rarr;</a>
                    <?php elseif ($stageKey === 'enrolled' && ! empty($ld['converted_student_id'])): ?>
                      <a href="<?= site_url('children/' . $ld['converted_student_id']) ?>" class="btn btn-sm btn-primary">Profil</a>
                    <?php endif; ?>
                    <form method="post" action="<?= site_url('pdb/' . $ld['id'] . '/delete') ?>" style="margin:0" onsubmit="return confirm('Hapus prospek PDB <?= esc($ld['child_name'], 'js') ?> (<?= esc($ld['code'], 'js') ?>)?')">
                      <?= csrf_field() ?>
                      <button type="submit" class="btn btn-sm btn-danger" title="Hapus prospek PDB">Hapus</button>
                    </form>
                  </div>
                </article>
              <?php endforeach; ?>
            <?php endif; ?>
          </section>
        <?php endforeach; ?>
      </div>
    </div>

    <script>
      (function () {
        var tabs  = document.querySelectorAll('[data-pdb-stage-filter]');
        var cols  = document.querySelectorAll('#pdbBoard .pdb-col');
        var board = document.getElementById('pdbBoard');
        tabs.forEach(function (tab) {
          tab.addEventListener('click', function () {
            var target = tab.getAttribute('data-pdb-stage-filter');
            tabs.forEach(function (t) { t.classList.toggle('is-active', t === tab); });
            cols.forEach(function (c) {
              c.style.display = (target === 'all' || c.getAttribute('data-stage') === target) ? '' : 'none';
            });
            if (board) {
              board.classList.toggle('is-single', target !== 'all');
            }
          });
        });
      })();
    </script>
  <?php else: ?>
    <!-- Tampilan Tabel Daftar Prospek -->
    <section class="surface stack">
      <?php if ($crm['leads'] === []): ?>
        <p style="font-size:0.875rem;color:var(--neutral-600)">Tidak ada prospek PDB yang cocok dengan filter saat ini.</p>
      <?php else: ?>
        <table class="data-table">
          <thead>
            <tr>
              <th>Kode & Cabang</th>
              <th>Calon Siswa & Program</th>
              <th>Wali & WhatsApp</th>
              <th>Tahap CRM</th>
              <th>Estimasi</th>
              <th>Follow-Up</th>
              <th>Aksi</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($crm['leads'] as $ld): ?>
              <?php
              $st = $stages[$ld['stage']] ?? $stages['lead'];
              $tm = $temps[$ld['temperature']] ?? ['label' => 'Warm', 'badge' => 'warning'];
              ?>
              <tr>
                <td data-label="Kode & Cabang">
                  <strong><?= esc($ld['code']) ?></strong><br>
                  <span class="chip chip--neutral"><?= esc($ld['school_code']) ?></span>
                  <span class="chip chip--<?= esc($tm['badge'], 'attr') ?>"><?= esc(strtoupper((string) $ld['temperature'])) ?></span>
                </td>
                <td data-label="Calon Siswa">
                  <strong><?= esc($ld['child_name']) ?></strong><br>
                  <span style="font-size:0.75rem;color:var(--neutral-600)"><?= esc($ld['program_interest'] ?: '-') ?> · <?= esc($srcs[$ld['source']] ?? $ld['source']) ?></span>
                </td>
                <td data-label="Wali & WA">
                  <?= esc($ld['parent_name']) ?> (<?= esc($ld['parent_relation']) ?>)<br>
                  <a href="<?= esc($waUrl((string) $ld['parent_phone'], (string) $ld['child_name']), 'attr') ?>" target="_blank" rel="noopener" style="font-size:0.75rem"><?= esc($ld['parent_phone']) ?></a>
                </td>
                <td data-label="Tahap CRM">
                  <span class="chip chip--<?= esc($st['badge'], 'attr') ?>"><?= esc($st['label']) ?></span>
                </td>
                <td data-label="Estimasi" style="font-weight:600"><?= esc(rupiah($ld['estimated_fee'])) ?></td>
                <td data-label="Follow-Up"><?= ! empty($ld['next_followup_at']) ? esc(tgl($ld['next_followup_at'])) : '—' ?></td>
                <td data-label="Aksi" data-actions="1">
                  <div class="row" style="gap:6px;flex-wrap:nowrap">
                    <a href="<?= site_url('pdb/' . $ld['id']) ?>" class="btn btn-sm btn-secondary">Detail</a>
                    <form method="post" action="<?= site_url('pdb/' . $ld['id'] . '/delete') ?>" style="margin:0" onsubmit="return confirm('Hapus prospek PDB <?= esc($ld['child_name'], 'js') ?> (<?= esc($ld['code'], 'js') ?>)?')">
                      <?= csrf_field() ?>
                      <button type="submit" class="btn btn-sm btn-danger">Hapus</button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </section>
  <?php endif; ?>
</div>
<?= $this->endSection() ?>
