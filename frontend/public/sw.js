const CACHE = 'grc-os-shell-v1'
const ASSETS = ['/', '/manifest.webmanifest']

self.addEventListener('install', (event) => {
  event.waitUntil(caches.open(CACHE).then((cache) => cache.addAll(ASSETS)))
})

self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys().then((keys) =>
      Promise.all(keys.filter((key) => key !== CACHE).map((key) => caches.delete(key))),
    ),
  )
})

self.addEventListener('fetch', (event) => {
  const { request } = event
  if (request.method !== 'GET') return
  // Never cache API/auth traffic offline in this phase.
  if (request.url.includes('/api/')) return

  event.respondWith(
    caches.match(request).then((cached) => cached || fetch(request).catch(() => caches.match('/'))),
  )
})
