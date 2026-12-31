/* AULA DIGITAL UNOi - Service Worker bÃ¡sico (PWA) */
const CACHE_NAME = 'aula-digital-unoi-v2';
const APP_BASE = new URL('./', self.location).pathname;
const PRECACHE = [
  './',
  './index.php',
  './login.php',
  './registro.php',
  './manifest.webmanifest',
  './assets/css/base.css',
  './assets/css/sitio.css',
  './assets/css/admin.css',
  './assets/js/app.js',
  './assets/js/charts.js',
  './assets/img/logo-cobach-guerrero-web.png',
  './assets/img/logo-cobach-guerrero-blanco.png',
  './assets/img/icon-192.png',
  './assets/img/icon-512.png'
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME).then((cache) => cache.addAll(PRECACHE.map((u) => new URL(u, self.location).toString()))).then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) => Promise.all(keys.filter((k) => k !== CACHE_NAME).map((k) => caches.delete(k)))).then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (event) => {
  const req = event.request;
  if (req.method !== 'GET') return;
  const url = new URL(req.url);
  if (url.origin !== self.location.origin) return;
  // No cachear exportaciones ni endpoints dinÃ¡micos sensibles
  if (url.pathname.includes('/admin/exportar.php') || url.pathname.includes('/logout.php')) return;

  // HTML/navegaciÃ³n: network-first
  if (req.mode === 'navigate' || (req.headers.get('accept') || '').includes('text/html')) {
    event.respondWith(
      fetch(req).then((res) => {
        const copy = res.clone();
        caches.open(CACHE_NAME).then((cache) => cache.put(req, copy)).catch(() => {});
        return res;
      }).catch(() => caches.match(req).then((r) => r || caches.match(new URL('./index.php', self.location).toString())))
    );
    return;
  }

  // Assets: cache-first
  event.respondWith(
    caches.match(req).then((cached) => {
      if (cached) return cached;
      return fetch(req).then((res) => {
        if (res && res.ok) {
          const copy = res.clone();
          caches.open(CACHE_NAME).then((cache) => cache.put(req, copy)).catch(() => {});
        }
        return res;
      });
    })
  );
});
