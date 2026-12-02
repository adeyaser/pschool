/* PSchool Service Worker — App Shell Cache, Offline Fallback, & Web Push FCM */
const CACHE_NAME = 'pschool-shell-v6';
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

  // Jangan intersep media bertanda tangan (mendukung HTTP 206 Range video), unduhan (?dl=1), atau REST API.
  if (url.pathname.includes('/m/') || url.pathname.includes('/api/') || url.searchParams.has('dl')) return;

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

  // Navigasi halaman HTML: Network-First dengan 1x retry otomatis untuk gangguan sinyal sesaat di mobile.
  if (req.mode === 'navigate') {
    event.respondWith(
      fetch(req).catch(() =>
        new Promise((resolve) => setTimeout(resolve, 450))
          .then(() => fetch(req.url, { credentials: 'same-origin', cache: 'no-store' }))
          .catch(() => caches.match(OFFLINE_URL))
      )
    );
  }
});


/* ---- Penerima Push Notification FCM (Background / Minimized / Tab Lain) ---- */
self.addEventListener('push', (event) => {
  let payload = {};
  try {
    payload = event.data ? event.data.json() : {};
  } catch (_) {
    payload = { notification: { title: 'Notifikasi Baru', body: event.data ? event.data.text() : '' } };
  }

  const notif = payload.notification || {};
  const data  = payload.data || {};
  const title = notif.title || data.title || 'PSchool';
  const body  = notif.body || data.body || 'Ada pembaruan baru untuk Anda.';
  const link  = data.link || './dashboard';
  const icon  = notif.icon || data.icon || './favicon.ico';

  event.waitUntil(
    Promise.all([
      self.registration.showNotification(title, {
        body: body,
        icon: icon,
        badge: icon,
        tag: data.notification_id || ('pschool-' + Date.now()),
        renotify: true,
        data: { link: link }
      }),
      clients.matchAll({ type: 'window', includeUncontrolled: true }).then((winList) => {
        winList.forEach((c) => {
          c.postMessage({ type: 'PSCHOOL_PUSH', title: title, body: body, link: link });
        });
      })
    ])
  );
});

self.addEventListener('notificationclick', (event) => {
  event.notification.close();
  const target = (event.notification.data && event.notification.data.link) || './dashboard';
  event.waitUntil(
    clients.matchAll({ type: 'window', includeUncontrolled: true }).then((list) => {
      for (const client of list) {
        if (client.url === target && 'focus' in client) {
          return client.focus();
        }
      }
      return clients.openWindow(target);
    })
  );
});
