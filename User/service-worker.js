const CACHE_NAME = 'yazaki-user-pwa-v1';
const OFFLINE_URL = '/User/offline.html';
const PRECACHE_ASSETS = [
  '/User/',
  '/User/index.php',
  '/User/login.php',
  '/User/Dashboard.php',
  '/User/manifest.json',
  '/User/pwa-register.js',
  '/User/YAZAKI-TORRES-LOGO.webp',
  '/User/offline.html'
];

self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME)
      .then((cache) => cache.addAll(PRECACHE_ASSETS))
      .then(() => self.skipWaiting())
  );
});

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) =>
      Promise.all(
        keys.map((key) => {
          if (key !== CACHE_NAME) {
            return caches.delete(key);
          }
          return null;
        })
      )
    ).then(() => self.clients.claim())
  );
});

self.addEventListener('fetch', (event) => {
  const { request } = event;

  if (request.method !== 'GET') {
    return;
  }

  if (request.mode === 'navigate') {
    event.respondWith(
      fetch(request)
        .then((response) => {
          cacheResponse(request, response.clone());
          return response;
        })
        .catch(() =>
          caches.match(request).then((cached) => cached || caches.match(OFFLINE_URL))
        )
    );
    return;
  }

  event.respondWith(
    caches.match(request).then((cachedResponse) => {
      if (cachedResponse) {
        return cachedResponse;
      }

      return fetch(request)
        .then((networkResponse) => {
          cacheResponse(request, networkResponse.clone());
          return networkResponse;
        })
        .catch(() => cachedResponse);
    })
  );
});

function cacheResponse(request, response) {
  if (
    !response ||
    response.status !== 200 ||
    response.type !== 'basic' ||
    request.method !== 'GET'
  ) {
    return;
  }

  caches.open(CACHE_NAME).then((cache) => {
    cache.put(request, response);
  });
}

