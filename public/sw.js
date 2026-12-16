// Solo se guardan archivos públicos. Las páginas (panel, viajes, formularios) nunca van a caché.
const CACHE = 'arropa-v4'
const BASE = ['/offline.html', /*base*/ '/icons/icon-192.png']

self.addEventListener('install', e => {
  e.waitUntil(caches.open(CACHE).then(c => c.addAll(BASE)).then(() => self.skipWaiting()))
})
self.addEventListener('activate', e => {
  e.waitUntil(caches.keys()
    .then(keys => Promise.all(keys.filter(k => k !== CACHE).map(k => caches.delete(k))))
    .then(() => self.clients.claim()))
})
self.addEventListener('fetch', e => {
  const req = e.request
  const url = new URL(req.url)
  if (req.method !== 'GET' || url.origin !== location.origin) return
  if (req.mode === 'navigate') {
    e.respondWith(fetch(req).catch(() => caches.match('/offline.html')))
    return
  }
  if (!/^\/(build\/|img\/|icons\/)/.test(url.pathname)) return
  // Red primero, para ver los cambios de diseño; la copia sirve sin conexión.
  e.respondWith(fetch(req).then(res => {
    if (res.ok) {
      const copy = res.clone()
      caches.open(CACHE).then(c => c.put(url.pathname, copy))
    }
    return res
  }).catch(() => caches.match(url.pathname)))
})

self.addEventListener('push', e => {
  const data = e.data?.json() ?? {}
  e.waitUntil(self.registration.showNotification(data.title ?? 'Arropa', {
    body: data.body, icon: '/icons/icon-192.png', badge: '/icons/icon-192.png', data: { url: data.url ?? '/panel' },
  }))
})
self.addEventListener('notificationclick', e => {
  e.notification.close()
  const url = new URL(e.notification.data.url, self.location.origin)
  if (url.origin === self.location.origin) e.waitUntil(self.clients.openWindow(url.href))
})