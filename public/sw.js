const CACHE_NAME = 'cucuk-lampah-pwa-v3';
const STATIC_ASSETS = [
  '/images/pwa/icon-180.png',
  '/images/pwa/icon-192.png',
  '/images/pwa/icon-512.png',
  '/images/logo-ij-art.png',
];

const OFFLINE_HTML = `<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>Sedang Offline · Cucuk Lampah</title>
  <style>
    body { margin: 0; min-height: 100vh; display: grid; place-items: center; padding: 24px; background: #FAF7F2; color: #1b1512; font-family: system-ui, -apple-system, sans-serif; }
    .card { max-width: 380px; width: 100%; background: #fff; border: 1px solid #e7dcc8; border-radius: 20px; padding: 28px 24px; text-align: center; box-shadow: 0 12px 30px -12px rgba(27,21,18,.15); }
    img { width: 72px; height: 72px; border-radius: 9999px; border: 2px solid #c9932c; object-fit: cover; margin-bottom: 14px; }
    h1 { margin: 0 0 8px; font-size: 18px; }
    p { margin: 0 0 18px; font-size: 13px; line-height: 1.5; color: #57534e; }
    button { border: 0; border-radius: 12px; padding: 10px 18px; font-size: 13px; font-weight: 700; color: #fff; background: linear-gradient(90deg, #b07a1c, #d99b26); cursor: pointer; }
  </style>
</head>
<body>
  <div class="card">
    <img src="/images/pwa/icon-192.png" alt="Cucuk Lampah">
    <h1>Koneksi Internet Terputus</h1>
    <p>Pastikan HP terhubung ke internet (Wi-Fi / data seluler) untuk memuat jadwal dan data terbaru Cucuk Lampah.</p>
    <button type="button" onclick="window.location.reload()">Coba Muat Ulang</button>
  </div>
</body>
</html>`;

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME)
      .then((cache) => cache.addAll(STATIC_ASSETS))
      .catch(() => Promise.resolve())
      .then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(
        keys.filter((key) => key !== CACHE_NAME).map((key) => caches.delete(key))
      ))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') return;

  const url = new URL(req.url);
  if (url.origin !== self.location.origin) return;

  if (req.mode === 'navigate') {
    event.respondWith(
      fetch(req).catch(() => new Response(OFFLINE_HTML, {
        status: 503,
        headers: { 'Content-Type': 'text/html; charset=UTF-8' },
      }))
    );
    return;
  }

  if (url.pathname.startsWith('/build/') || url.pathname.startsWith('/images/')) {
    event.respondWith(
      caches.match(req).then((cached) => {
        const networkFetch = fetch(req).then((res) => {
          if (res && res.ok) {
            const copy = res.clone();
            caches.open(CACHE_NAME).then((cache) => cache.put(req, copy));
          }
          return res;
        }).catch(() => cached);

        return cached || networkFetch;
      })
    );
  }
});

self.addEventListener('push', (event) => {
  let payload = {};
  try {
    payload = event.data ? event.data.json() : {};
  } catch (_) {
    payload = { body: event.data ? event.data.text() : '' };
  }

  const title = payload.title || 'Cucuk Lampah · IJ Art';
  const options = {
    body: payload.body || 'Ada pembaruan baru di aplikasi Cucuk Lampah.',
    icon: '/images/pwa/icon-192.png',
    badge: '/images/pwa/icon-192.png',
    tag: payload.tag || 'cucuk-lampah-notif',
    renotify: true,
    data: { url: payload.url || '/dashboard' },
  };

  event.waitUntil(self.registration.showNotification(title, options));
});

self.addEventListener('notificationclick', (event) => {
  event.notification.close();
  const targetPath = (event.notification.data && event.notification.data.url) ? event.notification.data.url : '/dashboard';
  const targetUrl = new URL(targetPath, self.location.origin).href;

  event.waitUntil(
    self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(async (clients) => {
      for (const client of clients) {
        if ('focus' in client) {
          try {
            await client.focus();
            if ('navigate' in client) {
              return await client.navigate(targetUrl);
            }
            return client;
          } catch (_) {}
        }
      }
      if (self.clients.openWindow) {
        return self.clients.openWindow(targetUrl);
      }
    })
  );
});
