<?php
/**
 * Widget Live Chat Native PSchool untuk pengunjung publik (Beranda / PDB Online / Login).
 * Pengunjung dapat langsung chat dan dibalas oleh Admin/Direktris dari dashboard `/live-chat`.
 */
$lcBrand    = $appBrand ?? app_brand();
$lcBranches = (new \App\Services\AdmissionService())->listPublicBranches();
?>
<style>
  .ps-lc-fab {
    position: fixed;
    right: 18px;
    bottom: calc(18px + env(safe-area-inset-bottom, 0px));
    z-index: 90;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 12px 16px;
    border: none;
    border-radius: 999px;
    background: var(--primary-600, #2F6F6B);
    color: var(--on-primary, #FFFFFF);
    font-family: inherit;
    font-size: 0.875rem;
    font-weight: 700;
    box-shadow: 0 8px 24px rgba(15, 23, 42, 0.22);
    cursor: pointer;
  }
  .ps-lc-fab:hover { filter: brightness(0.95); }
  .ps-lc-panel {
    position: fixed;
    right: 18px;
    bottom: calc(74px + env(safe-area-inset-bottom, 0px));
    width: min(360px, calc(100vw - 24px));
    max-height: min(520px, calc(100dvh - 100px));
    z-index: 91;
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    border-radius: 12px;
    box-shadow: 0 18px 42px rgba(15, 23, 42, 0.22);
    display: none;
    flex-direction: column;
    overflow: hidden;
    font-family: "Plus Jakarta Sans", system-ui, sans-serif;
  }
  .ps-lc-panel.is-open { display: flex; }
  .ps-lc-head {
    background: var(--primary-600, #2F6F6B);
    color: var(--on-primary, #FFFFFF);
    padding: 12px 14px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
  }
  .ps-lc-head-close {
    background: rgba(255, 255, 255, 0.18);
    border: none;
    color: inherit;
    width: 28px;
    height: 28px;
    border-radius: 6px;
    font-size: 1rem;
    cursor: pointer;
  }
  .ps-lc-body {
    flex: 1;
    overflow-y: auto;
    padding: 12px;
    background: #F8FAFC;
    display: flex;
    flex-direction: column;
    gap: 8px;
  }
  .ps-lc-msg {
    max-width: 84%;
    padding: 8px 11px;
    border-radius: 10px;
    font-size: 0.8125rem;
    line-height: 1.45;
    overflow-wrap: anywhere;
  }
  .ps-lc-msg--visitor {
    align-self: flex-end;
    background: var(--primary-600, #2F6F6B);
    color: var(--on-primary, #FFFFFF);
  }
  .ps-lc-msg--admin {
    align-self: flex-start;
    background: #FFFFFF;
    border: 1px solid #E2E8F0;
    color: #0F172A;
  }
  .ps-lc-msg--system {
    align-self: center;
    background: #EEF6F5;
    color: #245855;
    font-size: 0.75rem;
    text-align: center;
  }
  .ps-lc-foot {
    padding: 10px;
    border-top: 1px solid #E2E8F0;
    background: #FFFFFF;
    display: flex;
    gap: 6px;
  }
  .ps-lc-in {
    width: 100%;
    padding: 8px 10px;
    border: 1px solid #CBD5E1;
    border-radius: 6px;
    font-family: inherit;
    font-size: 0.8125rem;
    color: #0F172A;
    background: #FFFFFF;
  }
  .ps-lc-btn {
    padding: 8px 12px;
    border: none;
    border-radius: 6px;
    background: var(--primary-600, #2F6F6B);
    color: var(--on-primary, #FFFFFF);
    font-family: inherit;
    font-size: 0.8125rem;
    font-weight: 700;
    cursor: pointer;
    white-space: nowrap;
  }
</style>

<button type="button" class="ps-lc-fab" id="psLcFab" aria-label="Buka Live Chat Sekolah" aria-expanded="false">
  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
  <span>Live Chat</span>
</button>

<section class="ps-lc-panel" id="psLcPanel" aria-label="Live Chat <?= esc($lcBrand['app_name'], 'attr') ?>">
  <header class="ps-lc-head">
    <div style="min-width:0;flex:1">
      <div style="font-weight:700;font-size:0.9375rem">Live Chat <?= esc($lcBrand['app_name']) ?></div>
      <div style="font-size:0.75rem;opacity:0.9">Langsung terhubung ke Admin Sekolah</div>
    </div>
    <div style="display:flex;align-items:center;gap:6px;flex-shrink:0">
      <button type="button" id="psLcNewBtn" title="Mulai percakapan baru" style="display:none;background:rgba(255,255,255,0.2);border:none;color:inherit;height:28px;padding:0 9px;border-radius:6px;font-family:inherit;font-size:0.75rem;font-weight:700;cursor:pointer;white-space:nowrap">+ New Chat</button>
      <button type="button" class="ps-lc-head-close" id="psLcClose" aria-label="Tutup Live Chat">&times;</button>
    </div>
  </header>

  <div class="ps-lc-body" id="psLcStartWrap">
    <p style="font-size:0.8125rem;color:#475569;margin:0">
      Halo Ayah/Bunda! Ada pertanyaan seputar pendaftaran, biaya, atau kunjungan sekolah? Kirim pesan di bawah ini.
    </p>
    <form id="psLcStartForm" style="display:flex;flex-direction:column;gap:8px">
      <input type="text" name="website_hp" value="" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px;opacity:0" aria-hidden="true">
      <input type="text" name="visitor_name" class="ps-lc-in" required placeholder="Nama Ayah/Bunda *">
      <input type="tel" name="visitor_phone" class="ps-lc-in" placeholder="Nomor WhatsApp (opsional)">
      <?php if ($lcBranches !== []): ?>
        <select name="school_id" class="ps-lc-in" aria-label="Pilih cabang">
          <option value="">Semua / Umum Yayasan</option>
          <?php foreach ($lcBranches as $b): ?>
            <option value="<?= esc($b['id'], 'attr') ?>"><?= esc($b['code']) ?> — <?= esc($b['name']) ?></option>
          <?php endforeach; ?>
        </select>
      <?php endif; ?>
      <textarea name="message" rows="3" class="ps-lc-in" required placeholder="Tulis pertanyaan Anda... *"></textarea>
      <div id="psLcStartErr" style="font-size:0.75rem;color:#DC2626;display:none"></div>
      <button type="submit" class="ps-lc-btn">Mulai Chat</button>
    </form>
  </div>

  <div class="ps-lc-body" id="psLcChatWrap" style="display:none" aria-live="polite"></div>

  <form class="ps-lc-foot" id="psLcSendForm" style="display:none">
    <input type="text" id="psLcSendInput" class="ps-lc-in" placeholder="Tulis pesan..." autocomplete="off">
    <button type="submit" class="ps-lc-btn">Kirim</button>
  </form>
</section>

<script>
(function () {
  var KEY      = 'pschool_lc_token';
  var startUrl = <?= json_encode(site_url('live-chat/public/start'), JSON_UNESCAPED_SLASHES) ?>;
  var msgUrl   = <?= json_encode(site_url('live-chat/public/messages'), JSON_UNESCAPED_SLASHES) ?>;
  var sendUrl  = <?= json_encode(site_url('live-chat/public/send'), JSON_UNESCAPED_SLASHES) ?>;

  var fab       = document.getElementById('psLcFab');
  var panel     = document.getElementById('psLcPanel');
  var closeBtn  = document.getElementById('psLcClose');
  var newBtn    = document.getElementById('psLcNewBtn');
  var startWrap = document.getElementById('psLcStartWrap');
  var startForm = document.getElementById('psLcStartForm');
  var startErr  = document.getElementById('psLcStartErr');
  var chatWrap  = document.getElementById('psLcChatWrap');
  var sendForm  = document.getElementById('psLcSendForm');
  var sendInput = document.getElementById('psLcSendInput');

  var token = '';
  try { token = localStorage.getItem(KEY) || ''; } catch (e) {}
  var timer = null;

  function esc(s) {
    return String(s || '').replace(/[&<>"']/g, function (c) {
      return ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'})[c];
    }).replace(/\n/g, '<br>');
  }

  function showStartUI() {
    if (timer) { clearInterval(timer); timer = null; }
    token = '';
    try { localStorage.removeItem(KEY); } catch (e) {}
    if (startForm) startForm.reset();
    if (startErr) startErr.style.display = 'none';
    if (newBtn) newBtn.style.display = 'none';
    chatWrap.innerHTML      = '';
    chatWrap.style.display  = 'none';
    sendForm.style.display  = 'none';
    startWrap.style.display = 'flex';
  }

  function showChatUI(msgs) {
    startWrap.style.display = 'none';
    chatWrap.style.display  = 'flex';
    sendForm.style.display  = 'flex';
    if (newBtn) newBtn.style.display = 'inline-flex';
    chatWrap.textContent = '';
    (msgs || []).forEach(function (m) {
      var cls = m.sender_type === 'visitor' ? 'visitor' : (m.sender_type === 'system' ? 'system' : 'admin');
      var wrap = document.createElement('div');
      wrap.className = 'ps-lc-msg ps-lc-msg--' + cls;
      if (cls !== 'system') {
        var head = document.createElement('div');
        head.style.cssText = 'font-size:0.6875rem;opacity:0.75;margin-bottom:2px';
        head.textContent = String(m.sender_name || '');
        wrap.appendChild(head);
      }
      var bodyEl = document.createElement('div');
      bodyEl.style.whiteSpace = 'pre-wrap';
      bodyEl.textContent = String(m.body || '');
      wrap.appendChild(bodyEl);
      chatWrap.appendChild(wrap);
    });
    chatWrap.scrollTop = chatWrap.scrollHeight;
  }

  function poll() {
    if (!token || !panel.classList.contains('is-open') || document.hidden) return;
    fetch(msgUrl + '?token=' + encodeURIComponent(token))
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (j && j.ok && j.data) {
          showChatUI(j.data.messages);
        } else if (j && !j.ok) {
          showStartUI();
        }
      })
      .catch(function () {});
  }

  function toggle(open) {
    var next = typeof open === 'boolean' ? open : !panel.classList.contains('is-open');
    panel.classList.toggle('is-open', next);
    fab.setAttribute('aria-expanded', next ? 'true' : 'false');
    if (next && token) {
      poll();
      if (!timer) timer = setInterval(poll, 4000);
    } else if (!next && timer) {
      clearInterval(timer);
      timer = null;
    }
  }

  fab.addEventListener('click', function () { toggle(); });
  closeBtn.addEventListener('click', function () { toggle(false); });
  if (newBtn) {
    newBtn.addEventListener('click', function () {
      if (confirm('Mulai percakapan baru? Riwayat chat sebelumnya tetap tersimpan di Admin.')) {
        showStartUI();
      }
    });
  }

  startForm.addEventListener('submit', function (e) {
    e.preventDefault();
    startErr.style.display = 'none';
    var fd = new FormData(startForm);
    var body = {};
    fd.forEach(function (v, k) { body[k] = v; });
    fetch(startUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(body)
    })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (j && j.ok && j.data && j.data.session) {
          token = j.data.session.visitor_token;
          try { localStorage.setItem(KEY, token); } catch (e) {}
          showChatUI(j.data.messages);
          if (!timer) timer = setInterval(poll, 4000);
        } else {
          startErr.textContent = (j && j.message) || 'Gagal memulai chat.';
          startErr.style.display = 'block';
        }
      })
      .catch(function () {
        startErr.textContent = 'Koneksi terganggu. Coba lagi.';
        startErr.style.display = 'block';
      });
  });

  sendForm.addEventListener('submit', function (e) {
    e.preventDefault();
    var text = (sendInput.value || '').trim();
    if (!text || !token) return;
    sendInput.value = '';
    fetch(sendUrl, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ token: token, body: text })
    })
      .then(function (r) { return r.json(); })
      .then(function (j) {
        if (j && j.ok && j.data) showChatUI(j.data.messages);
      })
      .catch(function () {});
  });
})();
</script>
