// Only fall back to the field-count shell. Never cache requests for data or photos.
const cacheName = 'field-stocktake-shell-v1';
self.addEventListener('install', event => event.waitUntil(self.skipWaiting()));
self.addEventListener('activate', event => event.waitUntil(self.clients.claim()));
self.addEventListener('fetch', event => {
    const request = event.request;
    const url = new URL(request.url);
    if (request.mode !== 'navigate' || request.method !== 'GET' || url.origin !== self.location.origin
        || !/\/warehouse-stocktakes\/\d+\/mobile$/.test(url.pathname)) return;
    event.respondWith(fetch(request).catch(async () => {
        const cached = await (await caches.open(cacheName)).match(url.origin + url.pathname);
        return cached || Response.error();
    }));
});
