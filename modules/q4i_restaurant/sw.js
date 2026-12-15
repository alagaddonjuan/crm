const Q4I_CACHE_NAME = 'q4i-rest-pos-pwa-v2';

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(Q4I_CACHE_NAME).then((cache) => {
            return cache.addAll([
                './assets/js/pos_offline_pwa.js'
            ]).catch(() => Promise.resolve());
        })
    );
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) => Promise.all(
            keys.filter((k) => k !== Q4I_CACHE_NAME).map((k) => caches.delete(k))
        ))
    );
    self.clients.claim();
});

self.addEventListener('fetch', (event) => {
    if (event.request.method !== 'GET') {
        return;
    }
    event.respondWith(
        fetch(event.request)
            .then((response) => {
                if (response && response.status === 200 && event.request.url.indexOf('/q4i_restaurant/') !== -1) {
                    const copy = response.clone();
                    caches.open(Q4I_CACHE_NAME).then((cache) => cache.put(event.request, copy));
                }
                return response;
            })
            .catch(() => caches.match(event.request))
    );
});
