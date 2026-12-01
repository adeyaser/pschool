<?= $this->extend('layouts/app') ?>
<?= $this->section('content') ?>
<?php
/**
 * @var list<array<string, mixed>> $sessions
 * @var ?array<string, mixed>      $activeSession
 * @var array<string, mixed>       $filter
 * @var list<array<string, mixed>> $branches
 */
?>
<div class="stack-lg">
  <div class="row-between">
    <div>
      <h1>Live Chat Pengunjung</h1>
      <p style="font-size:0.875rem;color:var(--neutral-600)">
        Balas pesan pengunjung Landing Page &amp; PDB Online secara real-time langsung dari dashboard, lalu ubah menjadi Lead PDB dengan 1 klik.
      </p>
    </div>
    <form method="get" action="<?= site_url('live-chat') ?>" class="row" style="gap:6px;flex-wrap:wrap">
      <?php if (can('owner') && $branches !== []): ?>
        <select name="school_id" class="input" style="width:auto" aria-label="Filter cabang">
          <option value="">Semua Cabang</option>
          <?php foreach ($branches as $b): ?>
            <option value="<?= esc($b['id'], 'attr') ?>" <?= ($filter['school_id'] ?? '') === $b['id'] ? 'selected' : '' ?>>
              <?= esc($b['code']) ?> — <?= esc($b['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      <?php endif; ?>
      <select name="status" class="input" style="width:auto" aria-label="Filter status">
        <option value="">Semua Status</option>
        <option value="open" <?= ($filter['status'] ?? '') === 'open' ? 'selected' : '' ?>>Aktif</option>
        <option value="closed" <?= ($filter['status'] ?? '') === 'closed' ? 'selected' : '' ?>>Selesai</option>
      </select>
      <input type="search" name="q" class="input" style="width:180px" value="<?= esc((string) ($filter['q'] ?? ''), 'attr') ?>" placeholder="Cari pengunjung...">
      <button type="submit" class="btn btn-primary btn-sm">Filter</button>
    </form>
  </div>

  <style>
    .lc-shell {
      display: grid;
      grid-template-columns: 1fr;
      gap: 12px;
      min-height: 540px;
    }
    @media (min-width: 900px) {
      .lc-shell {
        grid-template-columns: 310px minmax(0, 1fr);
      }
    }
    .lc-list {
      display: flex;
      flex-direction: column;
      gap: 6px;
      max-height: 600px;
      overflow-y: auto;
    }
    .lc-item {
      display: block;
      padding: 10px 12px;
      border-radius: var(--r-sm);
      border: 1px solid var(--neutral-200);
      background: #FFFFFF;
      text-decoration: none;
      color: inherit;
      transition: border-color 0.15s ease, background 0.15s ease;
    }
    .lc-item:hover {
      border-color: var(--primary-600);
    }
    .lc-item.is-active {
      border-color: var(--primary-600);
      background: var(--primary-50);
    }
    .lc-chat-box {
      display: flex;
      flex-direction: column;
      min-height: 540px;
      max-height: 640px;
    }
    .lc-messages {
      flex: 1;
      overflow-y: auto;
      padding: 14px;
      background: var(--neutral-100);
      border-radius: var(--r-sm);
      display: flex;
      flex-direction: column;
      gap: 10px;
    }
    .lc-bubble {
      max-width: 82%;
      padding: 9px 12px;
      border-radius: 10px;
      font-size: 0.875rem;
      line-height: 1.45;
      overflow-wrap: anywhere;
    }
    .lc-bubble--visitor {
      align-self: flex-start;
      background: #FFFFFF;
      border: 1px solid var(--neutral-200);
      color: var(--neutral-900);
    }
    .lc-bubble--admin {
      align-self: flex-end;
      background: var(--primary-600);
      color: var(--on-primary, #FFFFFF);
    }
    .lc-bubble--system {
      align-self: center;
      background: var(--primary-50);
      border: 1px solid var(--primary-border);
      color: var(--primary-600);
      font-size: 0.75rem;
      font-weight: 600;
      text-align: center;
    }
    .lc-meta {
      font-size: 0.6875rem;
      opacity: 0.78;
      margin-bottom: 3px;
    }
  </style>

  <div class="lc-shell">
    <!-- Daftar Percakapan -->
    <aside class="surface stack" style="padding:12px">
      <div class="row-between">
        <strong style="font-size:0.875rem">Inbox Pengunjung (<?= esc((string) count($sessions)) ?>)</strong>
      </div>
      <?php if ($sessions === []): ?>
        <p style="font-size:0.8125rem;color:var(--neutral-600);padding:16px 4px">
          Belum ada percakapan Live Chat. Pengunjung yang mengirim pesan melalui tombol chat di Beranda atau PDB Online akan langsung muncul di sini.
        </p>
      <?php else: ?>
        <div class="lc-list">
          <?php foreach ($sessions as $s): ?>
            <?php $isAct = $activeSession !== null && $activeSession['id'] === $s['id']; ?>
            <a href="<?= site_url('live-chat?session=' . $s['id']) ?>" class="lc-item <?= $isAct ? 'is-active' : '' ?>">
              <div class="row-between" style="gap:6px">
                <strong style="font-size:0.875rem;color:var(--neutral-900)"><?= esc($s['visitor_name']) ?></strong>
                <div class="row" style="gap:4px">
                  <?php if ((int) $s['unread_admin_count'] > 0): ?>
                    <span class="chip chip--danger" style="font-size:0.6875rem"><?= esc((string) $s['unread_admin_count']) ?> baru</span>
                  <?php endif; ?>
                  <span class="chip chip--<?= $s['status'] === 'open' ? 'success' : 'neutral' ?>" style="font-size:0.6875rem">
                    <?= $s['status'] === 'open' ? 'Aktif' : 'Selesai' ?>
                  </span>
                </div>
              </div>
              <div style="font-size:0.75rem;color:var(--neutral-600);margin-top:2px">
                <?= esc($s['school_code'] ?: 'UMUM') ?>
                <?= ! empty($s['visitor_phone']) ? ' · ' . esc($s['visitor_phone']) : '' ?>
                <?= ! empty($s['lead_code']) ? ' · ' . esc($s['lead_code']) : '' ?>
              </div>
              <div style="font-size:0.75rem;color:var(--neutral-600);margin-top:4px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
                <?= esc((string) ($s['last_message_preview'] ?: '—')) ?>
              </div>
            </a>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </aside>

    <!-- Ruang Percakapan & Balasan Langsung -->
    <section class="surface lc-chat-box stack" style="padding:14px">
      <?php if ($activeSession === null): ?>
        <div style="margin:auto;text-align:center;color:var(--neutral-600);font-size:0.875rem">
          Pilih salah satu percakapan pengunjung di sebelah kiri untuk mulai membalas.
        </div>
      <?php else: ?>
        <!-- Header Percakapan -->
        <div class="row-between" style="padding-bottom:10px;border-bottom:1px solid var(--neutral-200);gap:8px">
          <div style="min-width:0">
            <div class="row" style="gap:6px;flex-wrap:wrap">
              <strong style="font-size:1rem"><?= esc($activeSession['visitor_name']) ?></strong>
              <span class="chip chip--neutral"><?= esc($activeSession['school_code'] ? ($activeSession['school_code'] . ' — ' . $activeSession['school_name']) : 'Umum / Yayasan') ?></span>
            </div>
            <div style="font-size:0.75rem;color:var(--neutral-600);margin-top:2px">
              <?= ! empty($activeSession['visitor_phone']) ? 'WA/HP: ' . esc($activeSession['visitor_phone']) : 'Tanpa nomor HP' ?>
              <?= ! empty($activeSession['visitor_email']) ? ' · ' . esc($activeSession['visitor_email']) : '' ?>
            </div>
          </div>
          <div class="row" style="gap:6px;flex-wrap:wrap">
            <?php if (! empty($activeSession['converted_lead_id'])): ?>
              <a href="<?= site_url('pdb/' . $activeSession['converted_lead_id']) ?>" class="btn btn-sm btn-secondary">
                Lead PDB: <?= esc((string) ($activeSession['lead_code'] ?: 'Lihat')) ?> &rarr;
              </a>
            <?php else: ?>
              <form method="post" action="<?= site_url('live-chat/' . $activeSession['id'] . '/to-lead') ?>" style="display:inline">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-sm btn-primary">+ Jadikan Lead PDB</button>
              </form>
            <?php endif; ?>

            <form method="post" action="<?= site_url('live-chat/' . $activeSession['id'] . '/status') ?>" style="display:inline">
              <?= csrf_field() ?>
              <input type="hidden" name="status" value="<?= $activeSession['status'] === 'open' ? 'closed' : 'open' ?>">
              <button type="submit" class="btn btn-sm btn-secondary">
                <?= $activeSession['status'] === 'open' ? 'Tandai Selesai' : 'Buka Lagi' ?>
              </button>
            </form>
          </div>
        </div>

        <!-- Daftar Pesan -->
        <div class="lc-messages" id="lcMessages" aria-live="polite">
          <?php foreach ($activeSession['messages'] as $m): ?>
            <?php $cls = $m['sender_type'] === 'admin' ? 'admin' : ($m['sender_type'] === 'system' ? 'system' : 'visitor'); ?>
            <div class="lc-bubble lc-bubble--<?= $cls ?>">
              <?php if ($cls !== 'system'): ?>
                <div class="lc-meta"><?= esc($m['sender_name']) ?> · <?= esc(substr((string) $m['created_at'], 11, 5)) ?></div>
              <?php endif; ?>
              <div><?= nl2br(esc($m['body'])) ?></div>
            </div>
          <?php endforeach; ?>
        </div>

        <!-- Form Balas Langsung -->
        <form id="lcReplyForm" method="post" action="<?= site_url('live-chat/' . $activeSession['id'] . '/reply') ?>" class="row" style="gap:8px;align-items:flex-end">
          <input type="hidden" id="lcCsrf" name="<?= esc(csrf_token(), 'attr') ?>" value="<?= esc(csrf_hash(), 'attr') ?>">
          <textarea id="lcReplyInput" name="body" rows="2" class="input" required placeholder="Ketik balasan untuk <?= esc($activeSession['visitor_name'], 'attr') ?>..." style="flex:1;resize:none"></textarea>
          <button type="submit" class="btn btn-primary" id="lcReplyBtn">Kirim Balasan</button>
        </form>

        <script>
          (function () {
            var box   = document.getElementById('lcMessages');
            var form  = document.getElementById('lcReplyForm');
            var input = document.getElementById('lcReplyInput');
            var csrf  = document.getElementById('lcCsrf');
            var pollUrl = <?= json_encode(site_url('live-chat/' . $activeSession['id'] . '/poll'), JSON_UNESCAPED_SLASHES) ?>;

            function escHtml(s) {
              return String(s || '').replace(/[&<>"']/g, function (c) {
                return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[c];
              }).replace(/\n/g, '<br>');
            }

            function renderMessages(msgs) {
              if (!box || !Array.isArray(msgs)) return;
              var atBottom = (box.scrollHeight - box.scrollTop - box.clientHeight) < 80;
              box.textContent = '';
              msgs.forEach(function (m) {
                var cls = m.sender_type === 'admin' ? 'admin' : (m.sender_type === 'system' ? 'system' : 'visitor');
                var wrap = document.createElement('div');
                wrap.className = 'lc-bubble lc-bubble--' + cls;
                if (cls !== 'system') {
                  var meta = document.createElement('div');
                  meta.className = 'lc-meta';
                  meta.textContent = String(m.sender_name || '') + ' · ' + String(m.created_at || '').slice(11, 16);
                  wrap.appendChild(meta);
                }
                var bodyEl = document.createElement('div');
                bodyEl.style.whiteSpace = 'pre-wrap';
                bodyEl.textContent = String(m.body || '');
                wrap.appendChild(bodyEl);
                box.appendChild(wrap);
              });
              if (atBottom) box.scrollTop = box.scrollHeight;
            }

            if (box) box.scrollTop = box.scrollHeight;

            if (form) {
              form.addEventListener('submit', function (e) {
                e.preventDefault();
                var text = (input.value || '').trim();
                if (!text) return;
                var fd = new FormData(form);
                fetch(form.action, {
                  method: 'POST',
                  headers: { 'X-Requested-With': 'XMLHttpRequest' },
                  body: fd
                })
                  .then(function (r) { return r.json(); })
                  .then(function (json) {
                    if (json && json.csrf && csrf) csrf.value = json.csrf;
                    if (json && json.ok && json.data) {
                      input.value = '';
                      renderMessages(json.data.messages);
                    }
                  })
                  .catch(function () {});
              });
            }

            setInterval(function () {
              if (document.hidden) return;
              fetch(pollUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(function (r) { return r.json(); })
                .then(function (json) {
                  if (json && json.ok && json.data) renderMessages(json.data.messages);
                })
                .catch(function () {});
            }, 4000);
          })();
        </script>
      <?php endif; ?>
    </section>
  </div>
</div>
<?= $this->endSection() ?>
