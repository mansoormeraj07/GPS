/*
 * TrackPro GPS – service worker (makes the portal an installable app).
 *
 * Safety first: pages and data (vehicles, positions, reports) are NEVER stored on the device –
 * they always come live from the server, so nothing of one company stays on a shared phone.
 * Only the app's own files (CSS/JS with version numbers in their names, icons) and a small
 * "you are offline" page are cached.
 */
const VERSION = 'trackpro-v1';
const OFFLINE_URL = '/offline.html';
const PRECACHE = [OFFLINE_URL, '/pwa/icon-192.png', '/pwa/icon-512.png'];

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(VERSION).then((cache) => cache.addAll(PRECACHE)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((k) => k !== VERSION).map((k) => caches.delete(k))))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    if (request.method !== 'GET') return;
    const url = new URL(request.url);
    if (url.origin !== self.location.origin) return;   // maps, fonts: browser handles them

    // Pages: always from the network; offline page only when there is no connection
    if (request.mode === 'navigate') {
        event.respondWith(fetch(request).catch(() => caches.match(OFFLINE_URL)));
        return;
    }

    // Versioned CSS/JS and icons: cache first (their names change with every new build)
    if (url.pathname.startsWith('/build/') || url.pathname.startsWith('/pwa/')) {
        event.respondWith(
            caches.match(request).then((hit) => hit || fetch(request).then((response) => {
                if (response.ok) {
                    const copy = response.clone();
                    caches.open(VERSION).then((cache) => cache.put(request, copy));
                }
                return response;
            }))
        );
    }
    // Everything else (data, API, uploads): normal network request, nothing stored
});
