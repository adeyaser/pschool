<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<?php
/**
 * @var array<string, mixed>       $report
 * @var list<array<string, mixed>> $branches
 */
$lt = $report['ledger_totals'];
$exportQuery = http_build_query(array_filter([
    'school_id' => $report['school_id'],
    'from'      => $report['from'],
    'to'        => $report['to'],
]));
?>
<div class="stack-lg">
  <div class="row-between">
    <div>
      <h1>Rekonsiliasi Harian & Laporan Interaktif</h1>
      <p style="font-size:0.875rem;color:var(--neutral-600)">
        Mutasi buku besar, saluran pembayaran, tagihan, dan kehadiran kelas terpusat dalam WebDataRocks.
      </p>
    </div>
  </div>

  <!-- Filter Periode & Cabang -->
  <?php
  $todayIso    = today_local();
  $p30From     = date('Y-m-d', strtotime($todayIso . ' -30 days'));
  $pThisFrom   = substr($todayIso, 0, 7) . '-01';
  $pPrevFrom   = date('Y-m-01', strtotime($pThisFrom . ' -1 month'));
  $pPrevTo     = date('Y-m-t', strtotime($pThisFrom . ' -1 month'));
  $pYearFrom   = substr($todayIso, 0, 4) . '-01-01';
  $branchParam = $report['school_id'] ? '&school_id=' . urlencode((string) $report['school_id']) : '';
  ?>
  <form method="get" action="<?= site_url('reports') ?>" class="surface stack no-print" style="gap:10px">
    <div class="form-grid form-grid-3" style="align-items:end">
      <?php if (can('owner') && $branches !== []): ?>
        <div class="field">
          <label for="repBranch">Cabang</label>
          <select id="repBranch" name="school_id" class="input">
            <option value="">Semua Cabang</option>
            <?php foreach ($branches as $b): ?>
              <option value="<?= esc($b['id'], 'attr') ?>" <?= $report['school_id'] === $b['id'] ? 'selected' : '' ?>>
                <?= esc($b['code']) ?> — <?= esc($b['name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      <?php endif; ?>

      <div class="field">
        <label for="repFrom">Dari Tanggal</label>
        <input id="repFrom" type="date" name="from" value="<?= esc($report['from'], 'attr') ?>" class="input">
      </div>

      <div class="field">
        <label for="repTo">Sampai Tanggal</label>
        <div class="row" style="gap:8px">
          <input id="repTo" type="date" name="to" value="<?= esc($report['to'], 'attr') ?>" class="input">
          <button type="submit" class="btn btn-primary">Tampilkan</button>
        </div>
      </div>
    </div>
    <div class="row" style="gap:6px;flex-wrap:wrap;font-size:0.75rem;color:var(--neutral-600)">
      <span>Pintasan periode:</span>
      <a class="pill-tab <?= ($report['from'] === $p30From && $report['to'] === $todayIso) ? 'is-active' : '' ?>" href="<?= site_url('reports?from=' . $p30From . '&to=' . $todayIso . $branchParam) ?>">30 Hari Terakhir</a>
      <a class="pill-tab <?= ($report['from'] === $pThisFrom && $report['to'] === $todayIso) ? 'is-active' : '' ?>" href="<?= site_url('reports?from=' . $pThisFrom . '&to=' . $todayIso . $branchParam) ?>">Bulan Ini</a>
      <a class="pill-tab <?= ($report['from'] === $pPrevFrom && $report['to'] === $pPrevTo) ? 'is-active' : '' ?>" href="<?= site_url('reports?from=' . $pPrevFrom . '&to=' . $pPrevTo . $branchParam) ?>">Bulan Lalu</a>
      <a class="pill-tab <?= ($report['from'] === $pYearFrom && $report['to'] === $todayIso) ? 'is-active' : '' ?>" href="<?= site_url('reports?from=' . $pYearFrom . '&to=' . $todayIso . $branchParam) ?>">Tahun Ini</a>
    </div>
  </form>

  <!-- Ringkasan Buku Besar -->
  <div class="kpi-grid">
    <div class="kpi-box">
      <div class="kpi-label">Tagihan Diterbitkan (Charge)</div>
      <div class="kpi-value"><?= esc(rupiah($lt['charge'])) ?></div>
      <div class="kpi-sub"><?= esc(tgl($report['from'])) ?> – <?= esc(tgl($report['to'])) ?></div>
    </div>
    <div class="kpi-box">
      <div class="kpi-label">Pembayaran Masuk (Payment)</div>
      <div class="kpi-value" style="color:var(--success-600)"><?= esc(rupiah($lt['payment'])) ?></div>
      <div class="kpi-sub">Tercatat pada ledger</div>
    </div>
    <div class="kpi-box">
      <div class="kpi-label">Koreksi / Void (Refund)</div>
      <div class="kpi-value"><?= esc(rupiah(abs($lt['refund']))) ?></div>
      <div class="kpi-sub">Pembatalan tagihan</div>
    </div>
    <div class="kpi-box">
      <div class="kpi-label">Kas Bersih Terkumpul</div>
      <div class="kpi-value" style="color:var(--primary-600)"><?= esc(rupiah($lt['payment'] - $lt['fee'])) ?></div>
      <div class="kpi-sub">Siap direkonsiliasi</div>
    </div>
  </div>

  <!-- Pivot Reporting Interaktif — WebDataRocks -->
  <?php $bi = $report['branch_info'] ?? ['is_all' => true, 'code' => 'ALL', 'name' => 'Seluruh Cabang Yayasan', 'address' => '', 'phone' => '', 'label' => 'Seluruh Cabang Yayasan']; ?>
  <section class="surface stack no-print" id="wdrSection">
    <div class="row-between">
      <div>
        <h2>Pivot Reporting Interaktif (WebDataRocks)</h2>
        <p style="font-size:0.8125rem;color:var(--neutral-600)">
          Tarik &amp; lepas kolom, filter, sortir, serta ekspor langsung ke Excel (.xlsx).
        </p>
      </div>
      <div class="pill-bar" role="tablist" aria-label="Pilih sumber data pivot">
        <button type="button" class="pill-tab is-active" data-wdr-dataset="ledger">Mutasi Buku Besar</button>
        <button type="button" class="pill-tab" data-wdr-dataset="channels">Saluran Pembayaran</button>
        <button type="button" class="pill-tab" data-wdr-dataset="invoices">Tagihan & Piutang</button>
        <button type="button" class="pill-tab" data-wdr-dataset="attendance">Kehadiran Kelas</button>
      </div>
    </div>

    <!-- Identitas Cabang Aktif pada Laporan -->
    <div class="row-between" style="padding:10px 12px;background:var(--primary-50);border:1px solid var(--primary-border);border-radius:var(--r-sm);font-size:0.8125rem">
      <div class="row" style="gap:8px;min-width:0">
        <span class="chip chip--primary"><?= icon('building', 14) ?> <?= esc($bi['code']) ?></span>
        <div style="min-width:0">
          <strong style="color:var(--neutral-900)"><?= esc($bi['name']) ?></strong>
          <?php if (! empty($bi['address']) || ! empty($bi['phone'])): ?>
            <div style="font-size:0.75rem;color:var(--neutral-600)">
              <?= esc($bi['address']) ?><?= (! empty($bi['address']) && ! empty($bi['phone'])) ? ' · ' : '' ?><?= ! empty($bi['phone']) ? 'Telp. ' . esc($bi['phone']) : '' ?>
            </div>
          <?php endif; ?>
        </div>
      </div>
      <span style="font-size:0.75rem;color:var(--neutral-600);font-weight:600">
        Periode: <?= esc(tgl($report['from'])) ?> – <?= esc(tgl($report['to'])) ?>
      </span>
    </div>

    <div class="row" style="gap:6px">
      <button type="button" class="btn btn-sm btn-secondary" id="wdrBtnFields">Pilih Kolom (Fields)</button>
      <button type="button" class="btn btn-sm btn-secondary" id="wdrBtnExcel">Ekspor Excel (.xlsx)</button>
      <button type="button" class="btn btn-sm btn-text" id="wdrBtnReset">Reset Tampilan</button>
    </div>

    <div id="wdrStatus" class="alert alert--info" style="display:none;font-size:0.875rem"></div>
    <div id="wdr-component" style="width:100%;min-height:640px;overflow:visible"></div>
  </section>

  <link rel="stylesheet" href="https://cdn.webdatarocks.com/latest/webdatarocks.min.css">
  <style>
    /* Tampilan rapi & bersih untuk WebDataRocks selaras dengan tema PSchool */
    #wdr-component,
    #wdr-component #wdr-pivot-view {
      overflow: visible !important;
      font-family: "Plus Jakarta Sans", Roboto, system-ui, sans-serif !important;
    }
    #wdr-component #wdr-toolbar-wrapper {
      background: var(--neutral-100) !important;
      border: 1px solid var(--neutral-200) !important;
      border-bottom: none !important;
      border-radius: var(--r-sm) var(--r-sm) 0 0 !important;
    }
    #wdr-component #wdr-pivot-view {
      border: 1px solid var(--neutral-200) !important;
      border-radius: 0 0 var(--r-sm) var(--r-sm) !important;
    }
    #wdr-component #wdr-grid-view .wdr-header-c,
    #wdr-component #wdr-grid-view .wdr-header-r {
      background: var(--primary-50) !important;
      color: var(--neutral-900) !important;
      font-weight: 600 !important;
    }
    #wdr-component #wdr-grid-view .wdr-total,
    #wdr-component #wdr-grid-view .wdr-grand-total {
      background: var(--neutral-100) !important;
      color: var(--neutral-900) !important;
      font-weight: 700 !important;
    }
    #wdr-component #wdr-grid-view .wdr-title {
      background: #FFFFFF !important;
      color: var(--primary-600) !important;
      font-weight: 700 !important;
      font-size: 0.9375rem !important;
      border-bottom: 1px solid var(--neutral-200) !important;
    }
    #wdr-component .wdr-popup,
    #wdr-component .wdr-ui-element.wdr-popup {
      max-height: calc(100% - 16px);
      max-width: calc(100% - 16px);
      overflow-y: auto !important;
      z-index: 45;
    }
    #wdr-component .wdr-popup .wdr-popup-content,
    #wdr-component #wdr-fields-view {
      overflow-y: auto !important;
    }
    @media (max-width: 767px) {
      #wdr-component {
        min-height: 580px;
      }
    }
  </style>
  <script src="https://cdn.webdatarocks.com/latest/webdatarocks.toolbar.min.js" defer></script>
  <script src="https://cdn.webdatarocks.com/latest/webdatarocks.js" defer></script>
  <script>
    window.addEventListener('DOMContentLoaded', function () {
      var pivotUrlBase = <?= json_encode(site_url('reports/pivot-data') . '?' . $exportQuery, JSON_UNESCAPED_SLASHES) ?>;
      var statusEl     = document.getElementById('wdrStatus');
      var hostEl       = document.getElementById('wdr-component');
      var pivot        = null;
      var currentDs    = 'ledger';
      var currentTitle = 'Laporan PSchool';

      function showStatus(msg) {
        if (!statusEl) return;
        statusEl.textContent = msg;
        statusEl.style.display = msg ? 'flex' : 'none';
      }

      function loadDataset(ds) {
        currentDs = ds;
        document.querySelectorAll('[data-wdr-dataset]').forEach(function (b) {
          b.classList.toggle('is-active', b.getAttribute('data-wdr-dataset') === ds);
        });

        if (typeof window.WebDataRocks !== 'function') {
          showStatus('Komponen WebDataRocks memerlukan koneksi internet untuk memuat skrip CDN. Tabel ringkasan & ekspor CSV di bawah tetap dapat digunakan.');
          if (hostEl) hostEl.style.minHeight = '0';
          return;
        }

        showStatus('Memuat dataset ' + ds + '...');
        fetch(pivotUrlBase + '&dataset=' + encodeURIComponent(ds), {
          headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
          .then(function (res) { return res.json(); })
          .then(function (json) {
            if (!json || !json.ok || !json.data) {
              showStatus((json && json.message) || 'Gagal memuat data laporan.');
              return;
            }
            var payload = json.data;
            currentTitle = payload.title || 'Laporan';
            var rows = Array.isArray(payload.rows) ? payload.rows : [];
            if (rows.length === 0) {
              showStatus('Tidak ada baris data pada rentang tanggal ini untuk dataset "' + ds + '".');
            } else {
              showStatus('');
            }

            var reportCfg = {
              dataSource: { data: rows },
              slice: payload.slice,
              formats: payload.formats || [],
              options: {
                grid: {
                  type: 'classic',
                  title: currentTitle,
                  showHeaders: false,
                  showTotals: 'on',
                  showGrandTotals: 'on',
                  showFilter: true
                },
                showAggregationLabels: false
              }
            };

            if (!pivot) {
              pivot = new window.WebDataRocks({
                container: '#wdr-component',
                toolbar: true,
                height: 620,
                beforetoolbarcreated: function (toolbar) {
                  var tabs = toolbar.getTabs();
                  toolbar.getTabs = function () {
                    return tabs.filter(function (t) {
                      return ['wdr-tab-connect', 'wdr-tab-open', 'wdr-tab-save'].indexOf(t.id) === -1;
                    }).map(function (t) {
                      if (t.id === 'wdr-tab-export' && Array.isArray(t.menu)) {
                        t.menu = t.menu.filter(function (m) {
                          return ['wdr-tab-export-pdf', 'wdr-tab-export-html'].indexOf(m.id) === -1;
                        });
                      }
                      return t;
                    });
                  };
                },
                report: reportCfg
              });
            } else {
              pivot.setReport(reportCfg);
            }
          })
          .catch(function () {
            showStatus('Gagal mengambil data pivot. Periksa koneksi jaringan lalu coba lagi.');
          });
      }

      document.querySelectorAll('[data-wdr-dataset]').forEach(function (btn) {
        btn.addEventListener('click', function () {
          loadDataset(btn.getAttribute('data-wdr-dataset'));
        });
      });

      var bind = function (id, fn) {
        var el = document.getElementById(id);
        if (el) el.addEventListener('click', fn);
      };
      bind('wdrBtnFields', function () { if (pivot) pivot.openFieldsList(); });
      bind('wdrBtnExcel',  function () { if (pivot) pivot.exportTo('excel', { filename: 'pschool-' + currentDs }); });
      bind('wdrBtnReset',  function () { loadDataset(currentDs); });

      // Tunggu skrip WebDataRocks selesai dimuat (defer)
      var tries = 0;
      var boot = setInterval(function () {
        tries++;
        if (typeof window.WebDataRocks === 'function' || tries >= 25) {
          clearInterval(boot);
          loadDataset('ledger');
        }
      }, 150);
    });
  </script>
</div>
<?= $this->endSection() ?>
