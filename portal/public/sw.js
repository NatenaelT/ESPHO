/* ESPHO service worker: fast repeat visits and offline reading on weak networks.
   Private pages (account, admin, payments) are never stored. */
const VERSION = 'espho-v2';
const PAGES = VERSION + '-pages';
const ASSETS = VERSION + '-assets';
const OFFLINE = '/offline';
const PRIVATE = /^\/(account|admin|payments|security|login|register|logout|forgot-password|reset-password|email|webhooks|locale|help\/contact-support|help\/tickets)(\/|$)/;

self.addEventListener('install', (e) => {
    e.waitUntil(caches.open(PAGES).then((c) => c.addAll([OFFLINE, '/'])).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (e) => {
    e.waitUntil(caches.keys().then((keys) => Promise.all(keys.filter((k) => !k.startsWith(VERSION)).map((k) => caches.delete(k)))).then(() => self.clients.claim()));
});

self.addEventListener('message', (e) => {
    if (e.data === 'clear-pages') caches.delete(PAGES);
});

const timeout = (ms) => new Promise((_, reject) => setTimeout(() => reject(new Error('timeout')), ms));

self.addEventListener('fetch', (e) => {
    const req = e.request;
    if (req.method !== 'GET') return;
    const url = new URL(req.url);
    if (url.origin !== location.origin) return;

    // Static files: serve from cache, refresh in the background.
    if (/^\/(build|icons|images|storage)\//.test(url.pathname)) {
        e.respondWith(caches.open(ASSETS).then(async (cache) => {
            const hit = await cache.match(req);
            const net = fetch(req).then((res) => { if (res.ok) cache.put(req, res.clone()); return res; }).catch(() => hit);
            return hit || net;
        }));
        return;
    }

    if (req.mode !== 'navigate') return;
    if (PRIVATE.test(url.pathname)) {
        e.respondWith(fetch(req).catch(() => caches.match(OFFLINE)));
        return;
    }

    // Public pages: network first (with a time limit on slow links), then the saved copy, then the offline page.
    e.respondWith((async () => {
        const cache = await caches.open(PAGES);
        try {
            const res = await Promise.race([fetch(req), timeout(6000)]);
            if (res.ok && !(res.headers.get('Cache-Control') || '').includes('no-store')) cache.put(req, res.clone());
            return res;
        } catch (err) {
            return (await cache.match(req, { ignoreSearch: true })) || (await cache.match(OFFLINE)) || Response.error();
        }
    })());
});
