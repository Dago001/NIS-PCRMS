const STATIC_CACHE = 'nis-pcrms-static-v1';

// Only cache immutable public static assets (NEVER authenticated HTML or sensitive API data)
const isStaticAsset = (url) => {
  return (
    url.origin === self.location.origin &&
    (url.pathname.startsWith('/build/') ||
      url.pathname.startsWith('/images/') ||
      url.pathname === '/favicon.ico' ||
      url.pathname === '/favicon-32x32.png' ||
      url.pathname === '/apple-touch-icon.png' ||
      url.pathname === '/manifest.webmanifest')
  );
};

self.addEventListener('install', (event) => {
  self.skipWaiting();
  event.waitUntil(
    caches.open(STATIC_CACHE).then((cache) =>
      cache.addAll([
        '/images/nis-logo.webp',
        '/images/nis-logo.png',
        '/manifest.webmanifest',
      ]).catch(() => {})
    )
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) =>
      Promise.all(
        keys
          .filter((key) => key !== STATIC_CACHE)
          .map((key) => caches.delete(key))
      )
    ).then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (event) => {
  const { request } = event;
  if (request.method !== 'GET') return;

  const url = new URL(request.url);
  if (!isStaticAsset(url)) return;

  event.respondWith(
    caches.open(STATIC_CACHE).then(async (cache) => {
      const cached = await cache.match(request);
      if (cached) return cached;

      const networkResponse = await fetch(request);
      if (networkResponse && networkResponse.ok) {
        cache.put(request, networkResponse.clone());
      }
      return networkResponse;
    })
  );
});
