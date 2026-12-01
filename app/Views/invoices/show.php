<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<?php
/**
 * @var array<string, mixed> $invoice
 * @var bool                 $midtransEnabled
 */
?>
<div class="narrow-col stack-lg">
  <div class="row-between">
    <div>
      <div style="font-size:0.875rem;color:var(--neutral-600)"><?= esc($invoice['number']) ?> · <?= esc($invoice['school_name']) ?></div>
      <h1><?= esc($invoice['title']) ?></h1>
    </div>
    <?= chip(invoice_label($invoice['effective_status'])) ?>
  </div>

  <!-- Ringkasan & Rincian Biaya -->
  <section class="surface stack">
    <div class="row-between">
      <div>
        <div style="font-size:0.8125rem;color:var(--neutral-600)">Nama Siswa</div>
        <div style="font-weight:700"><?= esc($invoice['student_name']) ?></div>
      </div>
      <div style="text-align:right">
        <div style="font-size:0.8125rem;color:var(--neutral-600)">Jatuh Tempo</div>
        <div style="font-weight:700"><?= esc(tgl($invoice['due_date'])) ?></div>
      </div>
    </div>

    <div class="divide-list" style="border-top:1px solid var(--neutral-200);padding-top:12px">
      <?php foreach ($invoice['items'] as $item): ?>
        <div class="row-between">
          <span><?= esc($item['description']) ?></span>
          <strong><?= esc(rupiah($item['amount'])) ?></strong>
        </div>
      <?php endforeach; ?>
    </div>

    <div style="border-top:2px solid var(--neutral-200);padding-top:12px" class="stack">
      <div class="row-between">
        <span>Total Tagihan</span>
        <strong style="font-size:1.125rem"><?= esc(rupiah($invoice['total_amount'])) ?></strong>
      </div>
      <?php if ($invoice['paid_amount'] > 0): ?>
        <div class="row-between" style="color:var(--success-600)">
          <span>Telah Dibayar</span>
          <strong><?= esc(rupiah($invoice['paid_amount'])) ?></strong>
        </div>
      <?php endif; ?>
      <?php if ($invoice['remaining_amount'] > 0 && $invoice['status'] !== 'void'): ?>
        <div class="row-between" style="font-size:1.25rem">
          <strong>Sisa Tagihan</strong>
          <strong><?= esc(rupiah($invoice['remaining_amount'])) ?></strong>
        </div>
      <?php endif; ?>
    </div>

    <?php if ($invoice['paid_amount'] > 0): ?>
      <a href="<?= site_url('invoices/' . $invoice['id'] . '/receipt') ?>" class="btn btn-secondary btn-block">
        <?= icon('receipt', 18) ?> Buka / Cetak Kuitansi Resmi
      </a>
    <?php endif; ?>
  </section>

  <!-- Opsi Pembayaran untuk Wali -->
  <?php if (can('parent') && $invoice['remaining_amount'] > 0 && $invoice['status'] !== 'void'): ?>
    <section class="surface stack">
      <h2>Pilih Cara Pembayaran</h2>

      <?php if ($midtransEnabled): ?>
        <form method="post" action="<?= site_url('invoices/' . $invoice['id'] . '/checkout') ?>" class="stack">
          <?= csrf_field() ?>
          <div class="field">
            <label for="payMethod">Metode Pembayaran Instan (Verifikasi Otomatis)</label>
            <select id="payMethod" name="method" class="input">
              <option value="qris">QRIS (Semua Bank & Dompet Digital)</option>
              <option value="va">Virtual Account Bank (BCA / Mandiri / BNI / BRI)</option>
              <option value="ewallet">GoPay / ShopeePay</option>
            </select>
          </div>
          <button type="submit" class="btn btn-primary btn-block">Bayar <?= esc(rupiah($invoice['remaining_amount'])) ?></button>
        </form>
      <?php else: ?>
        <div class="alert alert--info">
          <?= icon('shield', 18) ?>
          <div>
            <strong>Pembayaran ke Rekening Yayasan <?= esc($invoice['school_name']) ?></strong><br>
            Silakan transfer tepat sebesar <strong><?= esc(rupiah($invoice['remaining_amount'])) ?></strong> dengan berita acara
            <code><?= esc($invoice['number']) ?></code><?= ! empty($invoice['payment_account_ref']) ? ' (Ref: ' . esc($invoice['payment_account_ref']) . ')' : '' ?>.
            Admin cabang akan memverifikasi dan kuitansi langsung muncul pada halaman ini.
          </div>
        </div>
      <?php endif; ?>
    </section>
  <?php endif; ?>

  <!-- Panel Rekonsiliasi & Pembatalan untuk Admin / Direktris -->
  <?php if (can('admin', 'owner') && $invoice['remaining_amount'] > 0 && $invoice['status'] !== 'void'): ?>
    <section class="surface stack">
      <h2>Verifikasi Pembayaran Masuk (Rekonsiliasi Admin)</h2>
      <form method="post" action="<?= site_url('invoices/' . $invoice['id'] . '/verify-manual') ?>" class="stack">
        <?= csrf_field() ?>
        <div class="form-grid form-grid-3">
          <div class="field">
            <label for="manualAmt">Nominal Diterima (Rp)</label>
            <input id="manualAmt" type="number" name="amount" min="1" max="<?= (int) $invoice['remaining_amount'] ?>" value="<?= (int) $invoice['remaining_amount'] ?>" required class="input">
          </div>
          <div class="field">
            <label for="manualMethod">Saluran</label>
            <select id="manualMethod" name="method" class="input">
              <option value="qris">QRIS Yayasan</option>
              <option value="va">Virtual Account</option>
              <option value="transfer">Transfer Bank</option>
              <option value="tunai">Tunai di Kantor</option>
            </select>
          </div>
          <div class="field">
            <label for="manualRef">Nomor Referensi Bank (Opsional)</label>
            <input id="manualRef" type="text" name="reference" maxlength="100" class="input">
          </div>
        </div>
        <div class="field">
          <label for="manualNote">Catatan Rekonsiliasi</label>
          <input id="manualNote" type="text" name="note" maxlength="255" class="input">
        </div>
        <div class="row-between">
          <button type="submit" class="btn btn-primary"><?= icon('check', 18) ?> Tandai Lunas & Terbitkan Kuitansi</button>
        </div>
      </form>

      <?php if ($invoice['paid_amount'] === 0): ?>
        <form method="post" action="<?= site_url('invoices/' . $invoice['id'] . '/void') ?>" data-confirm="Batalkan tagihan ini? Tindakan akan dicatat pada buku besar (ledger)." style="border-top:1px solid var(--neutral-200);padding-top:12px">
          <?= csrf_field() ?>
          <button type="submit" class="btn btn-sm btn-danger">Batalkan Tagihan (Void)</button>
        </form>
      <?php endif; ?>
    </section>
  <?php endif; ?>

  <!-- Riwayat Transaksi Pembayaran -->
  <?php if ($invoice['payments'] !== []): ?>
    <section class="surface stack">
      <h2>Riwayat Pembayaran</h2>
      <div class="divide-list">
        <?php foreach ($invoice['payments'] as $p): ?>
          <div class="row-between" style="font-size:0.875rem">
            <div>
              <strong><?= strtoupper(esc((string) ($p['method'] ?: $p['provider']))) ?></strong>
              <span style="color:var(--neutral-600)">· Ref <?= esc($p['provider_ref']) ?></span>
              <?php if (! empty($p['note'])): ?>
                <div style="font-size:0.75rem;color:var(--neutral-600)"><?= esc($p['note']) ?></div>
              <?php endif; ?>
            </div>
            <div style="text-align:right">
              <div style="font-weight:700"><?= esc(rupiah($p['amount'])) ?></div>
              <div style="font-size:0.75rem;color:var(--neutral-600)"><?= esc(tgl($p['paid_at'] ?: $p['created_at'], true)) ?></div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>
</div>
<?= $this->endSection() ?>
