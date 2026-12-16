// Service worker: la app abre al instante y muestra una pantalla sin conexión; los datos siempre vienen de la red.
const V = 'cobranza-pwa-v1', SHELL = ['/offline.html', '/assets/css/app.css', '/assets/css/fx.css', '/assets/js/app.js', '/assets/js/fx.js', '/assets/js/qr.js', '/assets/img/icon-192.png'];
self.addEventListener('install', e => { e.waitUntil(caches.open(V).then(c => c.addAll(SHELL)).then(() => self.skipWaiting())); });
self.addEventListener('activate', e => { e.waitUntil(caches.keys().then(ks => Promise.all(ks.filter(k => k !== V).map(k => caches.delete(k)))).then(() => self.clients.claim())); });
self.addEventListener('fetch', e => {
  const r = e.request, u = new URL(r.url);
  if (r.method !== 'GET' || u.origin !== location.origin) return;
  if (u.pathname.startsWith('/api/') || u.pathname.includes('/api.php')) return;          // nunca se cachean pagos ni estados
  if (u.pathname.startsWith('/assets/')) {                                                // estilos y scripts: rápido y se refresca solo
    e.respondWith(caches.match(r).then(h => { const n = fetch(r).then(x => { caches.open(V).then(c => c.put(r, x.clone())); return x; }).catch(() => h); return h || n; }));
    return;
  }
  if (r.mode === 'navigate') e.respondWith(fetch(r).catch(() => caches.match('/offline.html')));
});
