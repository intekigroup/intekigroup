/* Inteki Central OS — Service Worker */
const SW_VERSION = 'inteki-os-v2';
const STATIC_CACHE  = `${SW_VERSION}-static`;
const RUNTIME_CACHE = `${SW_VERSION}-runtime`;

const APP_SHELL = [
    '/',
    '/offline',
    '/manifest.webmanifest',
    '/icons/icon-192.png',
    '/icons/icon-512.png',
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(STATIC_CACHE).then((cache) => cache.addAll(APP_SHELL)).then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) =>
            Promise.all(keys.filter((k) => !k.startsWith(SW_VERSION)).map((k) => caches.delete(k)))
        ).then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const req = event.request;

    if (req.method !== 'GET') return;

    const url = new URL(req.url);
    if (url.origin !== self.location.origin) return;

    // HTML navigations: network-first, fall back to offline page
    if (req.mode === 'navigate') {
        event.respondWith(
            fetch(req).then((res) => {
                const copy = res.clone();
                caches.open(RUNTIME_CACHE).then((c) => c.put(req, copy));
                return res;
            }).catch(() => caches.match(req).then((cached) => cached || caches.match('/offline')))
        );
        return;
    }

    // Static assets: stale-while-revalidate
    if (url.pathname.startsWith('/build/') || url.pathname.startsWith('/icons/') || url.pathname.startsWith('/images/')) {
        event.respondWith(
            caches.match(req).then((cached) => {
                const network = fetch(req).then((res) => {
                    const copy = res.clone();
                    caches.open(STATIC_CACHE).then((c) => c.put(req, copy));
                    return res;
                }).catch(() => cached);
                return cached || network;
            })
        );
        return;
    }

    // Default: network, fall back to cache
    event.respondWith(
        fetch(req).catch(() => caches.match(req))
    );
});

self.addEventListener('push', (event) => {
    if (!event.data) return;
    const data = (() => { try { return event.data.json(); } catch { return { title: 'Inteki Central OS', body: event.data.text() }; } })();
    event.waitUntil(
        self.registration.showNotification(data.title || 'Inteki Central OS', {
            body: data.body || '',
            icon: '/icons/icon-192.png',
            badge: '/icons/icon-192.png',
            data: data.url || '/',
        })
    );
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    event.waitUntil(self.clients.openWindow(event.notification.data || '/'));
});
