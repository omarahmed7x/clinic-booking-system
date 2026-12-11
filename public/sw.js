// Small service worker: caches the static public files only (/build/assets and /fonts).
// Nothing else (patient and staff pages, private images) is touched or cached at all.
const CACHE = 'clinic-static-v1';
const ALLOW = /^\/(build\/assets|fonts)\//;
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (e) => {
    e.waitUntil(caches.keys().then((ks) => Promise.all(ks.filter((k) => k !== CACHE).map((k) => caches.delete(k)))).then(() => self.clients.claim()));
});
self.addEventListener('fetch', (e) => {
    const r = e.request;
    if (r.method !== 'GET') return;
    const u = new URL(r.url);
    if (u.origin !== self.location.origin || !ALLOW.test(u.pathname)) return; // not on the list: go to the server
    e.respondWith(caches.open(CACHE).then(async (c) => {
        const hit = await c.match(r);
        if (hit) return hit;
        const res = await fetch(r);
        if (res.ok) c.put(r, res.clone());
        return res;
    }));
});
