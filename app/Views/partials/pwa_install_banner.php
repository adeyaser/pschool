<?php
/**
 * Banner & Prompt Instalasi Aplikasi Mobile (PWA Install):
 * - Android / Chrome / Edge / Samsung Internet: menangkap `beforeinstallprompt` dan memicu instalasi 1-klik.
 * - iPhone / iPad Safari: menampilkan panduan singkat "Bagikan -> Tambah ke Layar Utama".
 * - Otomatis tersembunyi jika sudah berjalan di mode aplikasi (`standalone`) atau ditutup dalam 7 hari terakhir.
 */
$pwaBrand     = $appBrand ?? app_brand();
$pwaAboveDock = ! empty($aboveDock);
$pwaBottomCss = $pwaAboveDock
    ? 'calc(84px + env(safe-area-inset-bottom, 0px))'
    : 'calc(74px + env(safe-area-inset-bottom, 0px))';
?>
<style>
  .ps-pwa-bar {
    position: fixed;
    left: 12px;
    right: 12px;
    bottom: <?= $pwaBottomCss ?>;
    z-index: 95;
    max-width: 460px;
    margin: 0 auto;
    background: #FFFFFF;
    border: 1px solid #CBD5E1;
    border-left: 4px solid var(--primary-600, #2F6F6B);
    border-radius: 12px;
    box-shadow: 0 14px 36px rgba(15, 23, 42, 0.22);
    padding: 12px 14px;
    display: none;
    align-items: center;
    gap: 10px;
    font-family: "Plus Jakarta Sans", system-ui, sans-serif;
  }
  .ps-pwa-bar.is-visible {
    display: flex;
  }
  .ps-pwa-icon {
    width: 42px;
    height: 42px;
    border-radius: 10px;
    object-fit: cover;
    flex-shrink: 0;
    border: 1px solid #E2E8F0;
    background: #F8FAFC;
  }
  .ps-pwa-info {
    flex: 1;
    min-width: 0;
  }
  .ps-pwa-title {
    font-size: 0.875rem;
    font-weight: 700;
    color: #0F172A;
    line-height: 1.25;
  }
  .ps-pwa-sub {
    font-size: 0.75rem;
    color: #475569;
    line-height: 1.35;
    margin-top: 2px;
  }
  .ps-pwa-actions {
    display: flex;
    align-items: center;
    gap: 6px;
    flex-shrink: 0;
  }
  .ps-pwa-install-btn {
    padding: 8px 12px;
    border: none;
    border-radius: 8px;
    background: var(--primary-600, #2F6F6B);
    color: var(--on-primary, #FFFFFF);
    font-family: inherit;
    font-size: 0.8125rem;
    font-weight: 700;
    cursor: pointer;
    white-space: nowrap;
  }
  .ps-pwa-close {
    width: 28px;
    height: 28px;
    border: none;
    border-radius: 6px;
    background: #F1F5F9;
    color: #475569;
    font-size: 1rem;
    line-height: 1;
    cursor: pointer;
  }
</style>

<aside class="ps-pwa-bar" id="psPwaInstallBar" role="region" aria-label="Pasang Aplikasi <?= esc($pwaBrand['app_name'], 'attr') ?>">
  <img src="<?= esc($pwaBrand['icon_192_url'], 'attr') ?>" alt="" width="42" height="42" class="ps-pwa-icon">
  <div class="ps-pwa-info">
    <div class="ps-pwa-title">Pasang <?= esc($pwaBrand['app_short_name']) ?></div>
    <div class="ps-pwa-sub" id="psPwaSub">Tambahkan ke layar utama HP agar akses lebih cepat seperti aplikasi.</div>
  </div>
  <div class="ps-pwa-actions">
    <button type="button" class="ps-pwa-install-btn" id="psPwaInstallBtn">Install</button>
    <button type="button" class="ps-pwa-close" id="psPwaCloseBtn" aria-label="Tutup">&times;</button>
  </div>
</aside>

<script>
(function () {
  // Pastikan Service Worker terdaftar di semua halaman agar Chrome Android memicu beforeinstallprompt
  if ('serviceWorker' in navigator) {
    window.addEventListener('load', function () {
      navigator.serviceWorker.register(<?= json_encode(base_url('sw.js'), JSON_UNESCAPED_SLASHES) ?>).catch(function () {});
    });
  }

  var DISMISS_KEY = 'pschool_pwa_dismissed_at';
  var bar        = document.getElementById('psPwaInstallBar');
  var sub        = document.getElementById('psPwaSub');
  var installBtn = document.getElementById('psPwaInstallBtn');
  var closeBtn   = document.getElementById('psPwaCloseBtn');
  if (!bar || !installBtn || !closeBtn) return;

  var isStandalone = (window.matchMedia && window.matchMedia('(display-mode: standalone)').matches) || window.navigator.standalone === true;
  if (isStandalone) return;

  try {
    var lastDismiss = parseInt(localStorage.getItem(DISMISS_KEY) || '0', 10);
    if (lastDismiss > 0 && (Date.now() - lastDismiss) < 7 * 86400 * 1000) return;
  } catch (e) {}

  var deferredPrompt = null;
  var ua = navigator.userAgent || '';
  var isMobile = /Android|iPhone|iPad|iPod|Mobile/i.test(ua) || window.innerWidth < 960;
  var isIos = /iPhone|iPad|iPod/i.test(ua) && !window.MSStream;
  var isSafari = /^((?!chrome|android|crios|fxios).)*safari/i.test(ua);

  function dismiss() {
    bar.classList.remove('is-visible');
    try { localStorage.setItem(DISMISS_KEY, String(Date.now())); } catch (e) {}
  }

  closeBtn.addEventListener('click', dismiss);

  // Android / Chrome / Edge / Samsung Internet
  window.addEventListener('beforeinstallprompt', function (e) {
    e.preventDefault();
    deferredPrompt = e;
    if (isMobile) {
      bar.classList.add('is-visible');
    }
  });

  installBtn.addEventListener('click', function () {
    if (!deferredPrompt) return;
    // Langsung picu izin & registrasi FCM Push dalam gesture klik Install (bila pengguna sudah login)
    if (typeof window.pschoolEnableFcm === 'function' && 'Notification' in window && Notification.permission !== 'denied') {
      window.pschoolEnableFcm(true).catch(function () {});
    }
    deferredPrompt.prompt();
    deferredPrompt.userChoice.then(function (choice) {
      deferredPrompt = null;
      bar.classList.remove('is-visible');
      if (choice && choice.outcome === 'accepted' && typeof window.pschoolEnableFcm === 'function') {
        window.pschoolEnableFcm(false).catch(function () {});
      }
    }).catch(function () {});
  });

  window.addEventListener('appinstalled', function () {
    deferredPrompt = null;
    bar.classList.remove('is-visible');
    if (typeof window.pschoolEnableFcm === 'function') {
      window.pschoolEnableFcm(false).catch(function () {});
    }
  });

  // iPhone / iPad Safari (tidak mendukung beforeinstallprompt -> tampilkan panduan 1 baris)
  if (isIos && isSafari) {
    installBtn.style.display = 'none';
    if (sub) {
      sub.innerHTML = 'Ketuk ikon <strong>Bagikan (Share)</strong> di browser lalu pilih <strong>Tambah ke Layar Utama</strong>.';
    }
    setTimeout(function () {
      if (!deferredPrompt) bar.classList.add('is-visible');
    }, 1800);
  }
})();
</script>
