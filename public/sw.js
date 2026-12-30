/**
 * Service Worker for RoK Joki Admin PWA
 * Strategy: Static-only asset caching (no stale/authenticated HTML caching), Network-only for HTML/APIs
 */

const CACHE_NAME = 'rok-joki-cache-v4';
const STATIC_ASSETS = [
    '/css/mobile.css',
    '/css/soft-theme.css',
    '/js/satset.js',
    '/js/rok-citadel-3d.js',
    '/js/rok-ux.js',
    '/img/citadel-backdrop.jpg',
    '/icon-192.png',
    '/icon-512.png',
    'https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css',
    'https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css',
    'https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js',
    'https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js'
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => {
            return cache.addAll(STATIC_ASSETS).catch((err) => {
                console.warn('[SW] Non-critical asset cache failed:', err);
            });
        }).then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) => {
            return Promise.all(
                keys.filter((key) => key !== CACHE_NAME).map((key) => caches.delete(key))
            );
        }).then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const request = event.request;

    if (request.method !== 'GET' || !request.url.startsWith('http')) {
        return;
    }

    const reqUrl = new URL(request.url);
    const isSameOriginDynamic = reqUrl.origin === self.location.origin &&
        !reqUrl.pathname.match(/\.(png|jpg|jpeg|svg|css|js|woff2|woff|ttf|ico)$/);

    // Halaman HTML & API selalu Network-Only (hindari cache halaman login/sesi di HP)
    if (request.mode === 'navigate' || isSameOriginDynamic) {
        event.respondWith(fetch(request));
        return;
    }

    // Aset statis murni: Stale-While-Revalidate
    const isStatic = STATIC_ASSETS.some(url => request.url.includes(url)) ||
        reqUrl.pathname.match(/\.(png|jpg|jpeg|svg|css|js|woff2|woff|ttf|ico)$/);

    if (isStatic) {
        event.respondWith(
            caches.match(request).then((cachedResponse) => {
                const fetchPromise = fetch(request).then((networkResponse) => {
                    if (networkResponse && networkResponse.status === 200) {
                        const responseToCache = networkResponse.clone();
                        caches.open(CACHE_NAME).then((cache) => {
                            cache.put(request, responseToCache);
                        });
                    }
                    return networkResponse;
                }).catch(() => cachedResponse);

                return cachedResponse || fetchPromise;
            })
        );
    }
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clients) => {
            for (const client of clients) {
                if ('focus' in client) {
                    return client.focus();
                }
            }
            if (self.clients.openWindow) {
                return self.clients.openWindow('/jadwal');
            }
        })
    );
});
