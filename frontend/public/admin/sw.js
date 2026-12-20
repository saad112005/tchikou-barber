/* Service worker de l'appli barbier : garde l'interface pour l'ouvrir vite.
   Les données (API WordPress) ne sont jamais mises en cache. */
const CACHE = 'tb-pro-v1';
const SHELL = ['/admin/', '/admin/app.css', '/admin/app.js', '/admin/icon-192.png', '/logo.png'];

self.addEventListener('install', (e) => {
  e.waitUntil(caches.open(CACHE).then((c) => c.addAll(SHELL)).then(() => self.skipWaiting()));
});
self.addEventListener('activate', (e) => {
  e.waitUntil(
    caches.keys().then((ks) => Promise.all(ks.filter((k) => k !== CACHE).map((k) => caches.delete(k)))).then(() => self.clients.claim())
  );
});
self.addEventListener('fetch', (e) => {
  const u = new URL(e.request.url);
  if (e.request.method !== 'GET' || u.origin !== location.origin || u.pathname.startsWith('/wp') || u.pathname.startsWith('/api')) return;
  // Réseau d'abord (pour toujours avoir la dernière version), cache si pas de connexion.
  e.respondWith(
    fetch(e.request)
      .then((r) => {
        if (r.ok && SHELL.includes(u.pathname)) {
          const copy = r.clone();
          caches.open(CACHE).then((c) => c.put(e.request, copy));
        }
        return r;
      })
      .catch(() => caches.match(e.request))
  );
});
