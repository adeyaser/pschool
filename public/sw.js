/* PSchool Service Worker — App Shell Cache & Professional Offline Fallback */
const CACHE_NAME = 'pschool-shell-v1';
const OFFLINE_URL = './offline.html';
const PRECACHE = [
  OFFLINE_URL,
  './manifest.webmanifest',
  './assets/icons/icon-192.png',
  './assets/icons/icon-512.png',
  './assets/icons/apple-touch-icon.png'
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME).then((cache) => cache.addAll(PRECACHE)).then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) =>
      Promise.all(keys.filter((k) => k !== CACHE_NAME).map((k) => caches.delete(k)))
    ).then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') return;

  const url = new URL(req.url);
  if (url.origin !== self.location.origin) return;

  // Jangan intersep media bertanda tangan (mendukung HTTP 206 Range video) atau REST API.
  if (url.pathname.includes('/m/') || url.pathname.includes('/api/')) return;

  // Aset statis ber-versi (?v=...): Cache-First agar halaman terbuka seketika.
  if (url.pathname.includes('/assets/')) {
    event.respondWith(
      caches.match(req).then((cached) => {
        if (cached) return cached;
        return fetch(req).then((res) => {
          if (res.ok) {
            const copy = res.clone();
            caches.open(CACHE_NAME).then((c) => c.put(req, copy));
          }
          return res;
        });
      })
    );
    return;
  }

  // Navigasi halaman HTML: Network-First, jatuh ke halaman notifikasi offline profesional bila koneksi putus.
  if (req.mode === 'navigate') {
    event.respondWith(
      fetch(req).catch(() => caches.match(OFFLINE_URL))
    );
  }
});
