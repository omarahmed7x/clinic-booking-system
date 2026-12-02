// Service worker صغير: بيخزّن الملفات العامة الثابتة بس (/build/assets و/fonts).
// أي حاجة تانية (صفحات المرضى والإدارة، الصور الخاصة) ما بنلمسهاش خالص ومبتتخزّنش.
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
    if (u.origin !== self.location.origin || !ALLOW.test(u.pathname)) return; // مش في القايمة = السيرفر مباشرة
    e.respondWith(caches.open(CACHE).then(async (c) => {
        const hit = await c.match(r);
        if (hit) return hit;
        const res = await fetch(r);
        if (res.ok) c.put(r, res.clone());
        return res;
    }));
});
