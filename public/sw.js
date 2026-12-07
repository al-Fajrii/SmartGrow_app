// =============================================================================
// SmartGrow Service Worker v3
// -----------------------------------------------------------------------------
// - Mengecualikan seluruh endpoint real-time (/api/* dan *.supabase.co) dari cache
//   agar data telemetri sensor selalu segar (live).
// - Menggunakan path relatif agar berjalan baik di root domain maupun subfolder.
// =============================================================================

const SW_VERSION = 'v19';
const CACHE_NAME = `smartgrow-cache-${SW_VERSION}`;
const DEV_MODE   = self.location.hostname === 'localhost'
                || self.location.hostname === '127.0.0.1'
                || /^192\.168\./.test(self.location.hostname)
                || /^10\./.test(self.location.hostname)
                || /^172\.(1[6-9]|2\d|3[01])\./.test(self.location.hostname);

const STATIC_ASSETS = [
  './',
  './manifest.json',
  './assets/css/smartgrow.css',
  './assets/js/smartgrow.js',
  './assets/icons/icon-192x192.png',
  './assets/icons/icon-512x512.png'
];

self.addEventListener('install', event => {
  event.waitUntil(
    caches.open(CACHE_NAME)
      .then(cache => cache.addAll(STATIC_ASSETS))
      .catch(() => Promise.resolve())
      .then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', event => {
  event.waitUntil(
    caches.keys().then(keys =>
      Promise.all(
        keys
          .filter(key => key !== CACHE_NAME)
          .map(key => caches.delete(key))
      )
    ).then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', event => {
  if (event.request.method !== 'GET') return;

  const reqUrl = new URL(event.request.url);

  // Jangan pernah cache endpoint API telemetri / Supabase real-time
  if (
    reqUrl.pathname.includes('/api/') ||
    reqUrl.hostname.endsWith('.supabase.co')
  ) {
    return;
  }

  // Abaikan domain pihak ketiga selain CDN aset UI statis
  const isSameOrigin = reqUrl.origin === self.location.origin;
  const isStaticCdn  = reqUrl.hostname === 'cdn.jsdelivr.net'
                    || reqUrl.hostname === 'fonts.googleapis.com'
                    || reqUrl.hostname === 'fonts.gstatic.com';

  if (!isSameOrigin && !isStaticCdn) return;

  if (DEV_MODE && isSameOrigin) {
    // Network-first saat development lokal, fallback ke cache bila offline
    event.respondWith(
      fetch(event.request)
        .then(response => {
          if (response && response.status === 200) {
            const clone = response.clone();
            caches.open(CACHE_NAME).then(cache => cache.put(event.request, clone));
          }
          return response;
        })
        .catch(() => caches.match(event.request))
    );
    return;
  }

  // Production & CDN Statis: Stale-while-revalidate
  event.respondWith(
    caches.open(CACHE_NAME).then(cache =>
      cache.match(event.request).then(cached => {
        const networkFetch = fetch(event.request)
          .then(response => {
            if (response && response.status === 200) {
              cache.put(event.request, response.clone());
            }
            return response;
          })
          .catch(() => cached);

        return cached || networkFetch;
      })
    )
  );
});
