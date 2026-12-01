<?php $brand = app_brand(); ?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <link rel="icon" type="image/png" href="<?= esc($brand['favicon_url'], 'attr') ?>">
  <link rel="shortcut icon" type="image/png" href="<?= esc($brand['favicon_url'], 'attr') ?>">
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="<?= asset('assets/app.css') ?>">
  <title>Kuitansi <?= esc($invoice['number']) ?> — <?= esc($brand['app_name']) ?></title>
</head>
<body style="padding:24px 16px">
  <main style="max-width:680px;margin:0 auto" class="stack">
    <div class="row-between no-print">
      <a href="<?= site_url('invoices/' . $invoice['id']) ?>" class="btn btn-sm btn-secondary">&larr; Kembali ke Tagihan</a>
      <button type="button" onclick="window.print()" class="btn btn-sm btn-primary">Cetak / Simpan PDF</button>
    </div>

    <section class="surface stack">
      <div class="row-between" style="border-bottom:2px solid var(--primary-600);padding-bottom:16px">
        <div class="row" style="gap:10px;align-items:flex-start">
          <?php if (! empty($brand['logo_url'])): ?>
            <img src="<?= esc($brand['logo_url'], 'attr') ?>" alt="" class="brand-logo" style="width:42px;height:42px">
          <?php endif; ?>
          <div>
            <div style="font-size:1.25rem;font-weight:700;color:var(--primary-600)"><?= esc($invoice['school_name']) ?></div>
            <div style="font-size:0.8125rem;color:var(--neutral-600)"><?= esc($invoice['school_address'] ?: '') ?></div>
            <?php if (! empty($invoice['school_phone'])): ?>
              <div style="font-size:0.8125rem;color:var(--neutral-600)">Telp. <?= esc($invoice['school_phone']) ?></div>
            <?php endif; ?>
          </div>
        </div>
        <div style="text-align:right">
          <div style="font-size:1.125rem;font-weight:700">KUITANSI PEMBAYARAN</div>
          <div style="font-size:0.875rem;color:var(--neutral-600)"><?= esc($invoice['number']) ?></div>
        </div>
      </div>

      <div class="form-grid form-grid-2" style="font-size:0.9375rem">
        <div>
          <div style="color:var(--neutral-600);font-size:0.75rem">Diterima untuk Siswa</div>
          <div style="font-weight:700"><?= esc($invoice['student_name']) ?></div>
        </div>
        <div>
          <div style="color:var(--neutral-600);font-size:0.75rem">Status Tagihan</div>
          <div style="font-weight:700;color:var(--success-600)">
            <?= $invoice['status'] === 'paid' ? 'LUNAS' : 'DIBAYAR SEBAGIAN' ?>
          </div>
        </div>
      </div>

      <table class="data-table keep-cols" style="border:1px solid var(--neutral-200)">
        <thead>
          <tr>
            <th>Uraian</th>
            <th class="num">Jumlah</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($invoice['items'] as $it): ?>
            <tr>
              <td><?= esc($it['description']) ?></td>
              <td class="num"><?= esc(rupiah($it['amount'])) ?></td>
            </tr>
          <?php endforeach; ?>
          <tr>
            <td style="font-weight:700">Total Dibayarkan</td>
            <td class="num" style="font-weight:700;font-size:1.125rem;color:var(--success-600)"><?= esc(rupiah($invoice['paid_amount'])) ?></td>
          </tr>
        </tbody>
      </table>

      <div style="font-size:0.8125rem;color:var(--neutral-600);border-top:1px solid var(--neutral-200);padding-top:12px" class="row-between">
        <span>Kuitansi sah diterbitkan secara elektronik oleh sistem <?= esc($brand['app_name']) ?>.</span>
        <span>Dicetak: <?= esc(tgl(now_utc(), true)) ?> WIB</span>
      </div>
    </section>
  </main>
</body>
</html>
