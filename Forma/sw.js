// Офлайн: код и страница — сначала сеть (обновления приходят сразу), фото и шрифты — из кэша.
const C = 'forma-v4'; // v4: фото вернулись, схема — на выбор

self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (e) =>
  e.waitUntil(
    caches
      .keys()
      .then((keys) => Promise.all(keys.filter((k) => k !== C).map((k) => caches.delete(k))))
      .then(() => self.clients.claim()),
  ),
);

function put(req, res) {
  if (res.ok) {
    const copy = res.clone();
    caches.open(C).then((c) => c.put(req, copy));
  }
  return res;
}

self.addEventListener('fetch', (e) => {
  const req = e.request;
  if (req.method !== 'GET' || new URL(req.url).origin !== location.origin) return;
  e.respondWith(
    /\/(img|fonts)\//.test(req.url)
      ? caches.match(req).then((hit) => hit || fetch(req).then((res) => put(req, res)))
      : fetch(req, { cache: 'no-cache' }) // перепроверить на сервере: index.html и app.js не должны разойтись по версиям
          .then((res) => put(req, res))
          .catch(() => caches.match(req)),
  );
});
