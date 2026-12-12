/* Moj Veterinar owner portal service worker (spec 007, ADR-0018).
 *
 * PRIVACY RULE: this worker caches ONLY the static application shell (styles, script, fonts, icons)
 * and one offline page that contains no personal data. Portal pages, documents, exports and
 * everything under /api are NEVER stored: they carry health data and must come from the network
 * every time. When the network is down a navigation shows the generic offline page.
 */
const VERSION = '__VERSION__';
const SCOPE = '__SCOPE__';
const STATIC_CACHE = 'mv-portal-static-' + VERSION;
const OFFLINE_URL = SCOPE + 'offline';
const PRECACHE = [
  OFFLINE_URL,
  '/brand/brand.css',
  '/brand/portal.css',
  '/brand/portal.js',
  '/brand/fonts/figtree-latin.woff2',
  '/brand/fonts/nunito-latin.woff2',
  '/brand/icon-192.png',
  '/brand/icon.svg'
];

self.addEventListener('install', (event) => {
  event.waitUntil(caches.open(STATIC_CACHE).then((cache) => cache.addAll(PRECACHE)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((keys) => Promise.all(keys.filter((k) => k.startsWith('mv-portal-') && k !== STATIC_CACHE).map((k) => caches.delete(k))))
      .then(() => self.clients.claim())
  );
});

self.addEventListener('message', (event) => {
  // Sent on logout as belt and braces: nothing personal is cached, but drop any runtime entries anyway.
  if (event.data && event.data.type === 'CLEAR_PRIVATE') {
    event.waitUntil(caches.keys().then((keys) => Promise.all(keys.filter((k) => k.startsWith('mv-portal-private')).map((k) => caches.delete(k)))));
  }
});

function isStaticAsset(url) {
  return url.origin === self.location.origin && url.pathname.startsWith('/brand/') && !url.pathname.endsWith('.webmanifest');
}

self.addEventListener('fetch', (event) => {
  const request = event.request;
  if (request.method !== 'GET') return;
  const url = new URL(request.url);
  if (url.origin !== self.location.origin) return;
  if (url.pathname.startsWith('/api/')) return;

  if (request.mode === 'navigate' && url.pathname.startsWith(SCOPE)) {
    // Network only; the offline page is the single cached document.
    event.respondWith(fetch(request).catch(() => caches.match(OFFLINE_URL)));
    return;
  }

  if (isStaticAsset(url)) {
    event.respondWith(
      caches.match(request).then((hit) => hit || fetch(request).then((response) => {
        const cacheControl = response.headers.get('Cache-Control') || '';
        if (response.ok && !cacheControl.includes('no-store')) {
          const copy = response.clone();
          caches.open(STATIC_CACHE).then((cache) => cache.put(request, copy));
        }
        return response;
      }))
    );
  }
});
