const CACHE_VERSION = 'hidara-pwa-v3';
const STATIC_CACHE = `${CACHE_VERSION}-static`;

const PRECACHE_URLS = [
    '/offline.html',
    '/manifest.json',
    '/icons/pwa-192x192.png',
    '/icons/pwa-512x512.png',
    '/icons/apple-touch-icon.png',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches
            .open(STATIC_CACHE)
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
                        .filter((key) => key.startsWith('hidara-pwa-') && key !== STATIC_CACHE)
                        .map((key) => caches.delete(key))
                )
            )
            .then(() => self.clients.claim())
    );
});

self.addEventListener('message', (event) => {
    if (event.data && event.data.type === 'SKIP_WAITING') {
        self.skipWaiting();
    }
});

function isImmutableBuildAsset(pathname) {
    return pathname.startsWith('/build/assets/');
}

function isStaticAsset(pathname) {
    return (
        pathname.startsWith('/build/') ||
        pathname.startsWith('/icons/') ||
        pathname.startsWith('/images/') ||
        pathname === '/favicon.ico' ||
        pathname === '/manifest.json'
    );
}

self.addEventListener('fetch', (event) => {
    const { request } = event;

    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);

    // Leave cross-origin requests (e.g. FastAPI backend, Google Fonts) untouched
    if (url.origin !== self.location.origin) {
        return;
    }

    // Never cache API calls or health/auth endpoints
    if (url.pathname.startsWith('/api/') || url.pathname === '/up') {
        return;
    }

    // Navigation requests: always Network-First so Laravel session, role redirects, and CSRF stay fresh
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(async () => {
                const offlinePage = await caches.match('/offline.html');
                return offlinePage || Response.error();
            })
        );
        return;
    }

    // Hashed Vite assets: Cache-First
    if (isImmutableBuildAsset(url.pathname)) {
        event.respondWith(
            caches.open(STATIC_CACHE).then(async (cache) => {
                const cached = await cache.match(request);
                if (cached) {
                    return cached;
                }
                const response = await fetch(request);
                if (response && response.ok) {
                    cache.put(request, response.clone());
                }
                return response;
            })
        );
        return;
    }

    // Other static public assets: Stale-While-Revalidate
    if (isStaticAsset(url.pathname)) {
        event.respondWith(
            caches.open(STATIC_CACHE).then(async (cache) => {
                const cached = await cache.match(request);
                const networkPromise = fetch(request)
                    .then((response) => {
                        if (response && response.ok) {
                            cache.put(request, response.clone());
                        }
                        return response;
                    })
                    .catch(() => null);

                if (cached) {
                    return cached;
                }
                const networkResponse = await networkPromise;
                return networkResponse || Response.error();
            })
        );
    }
});
