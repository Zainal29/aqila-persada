const CACHE_NAME = 'aqila-static-v1';
const OFFLINE_URL = '/offline.html';

const PRECACHE_URLS = [
  OFFLINE_URL,
  '/icons/icon-192.png',
  '/icons/icon-512.png',
  '/icons/icon-maskable-512.png',
  '/images/logo-aqila-mark.png',
];

const NETWORK_ONLY_PREFIXES = [
  '/admin',
  '/siswa',
  '/mentor',
  '/tagihan',
  '/pesan',
  '/rapor',
  '/pencairan',
  '/sesi',
  '/webhooks',
  '/auth',
  '/dashboard',
  '/livewire',
  '/api',
  '/sanctum',
  '/login',
  '/register',
  '/logout',
  '/password',
  '/email',
  '/two-factor',
  '/settings',
  '/.well-known',
];

const STATIC_CACHE_PREFIXES = ['/build/assets/', '/icons/'];

const STATIC_CACHE_EXACT = new Set([
  '/images/logo-aqila-mark.png',
  '/apple-touch-icon.png',
  '/favicon.ico',
  '/favicon.png',
]);

function matchesPrefix(pathname, prefix) {
  return pathname === prefix || pathname.startsWith(`${prefix}/`);
}

function isNetworkOnly(pathname) {
  return NETWORK_ONLY_PREFIXES.some((prefix) => matchesPrefix(pathname, prefix));
}

function isStaticAsset(pathname) {
  return (
    STATIC_CACHE_EXACT.has(pathname) ||
    STATIC_CACHE_PREFIXES.some((prefix) => pathname.startsWith(prefix))
  );
}

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches
      .open(CACHE_NAME)
      .then((cache) => cache.addAll(PRECACHE_URLS))
      .then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches
      .keys()
      .then((keys) =>
        Promise.all(
          keys
            .filter((key) => key !== CACHE_NAME)
            .map((key) => caches.delete(key))
        )
      )
      .then(() => self.clients.claim())
  );
});

async function cacheFirst(request) {
  const cached = await caches.match(request);
  if (cached) {
    return cached;
  }

  const response = await fetch(request);
  const cacheControl = response.headers.get('cache-control') || '';
  const isCacheable =
    response.ok &&
    response.status === 200 &&
    response.type === 'basic' &&
    !/private|no-store/i.test(cacheControl);

  if (isCacheable) {
    const cache = await caches.open(CACHE_NAME);
    cache.put(request, response.clone()).catch((error) => {
      console.warn('Gagal simpan aset ke cache:', error);
    });
  }

  return response;
}

self.addEventListener('fetch', (event) => {
  const { request } = event;
  if (request.method !== 'GET') {
    return;
  }

  const url = new URL(request.url);
  if (url.origin !== self.location.origin) {
    return;
  }

  if (request.mode === 'navigate') {
    event.respondWith(
      fetch(request).catch(async () => {
        const offlinePage = await caches.match(OFFLINE_URL);
        if (offlinePage) {
          return offlinePage;
        }
        return new Response('Koneksi internet terputus.', {
          status: 503,
          headers: { 'Content-Type': 'text/plain; charset=utf-8' },
        });
      })
    );
    return;
  }

  if (isNetworkOnly(url.pathname)) {
    return;
  }

  if (isStaticAsset(url.pathname)) {
    event.respondWith(cacheFirst(request));
  }
});
