// BuilderCRM service worker — caches ONLY static hashed assets and the offline shell.
// Never caches: authenticated HTML, API responses, Livewire messages, documents,
// signed URLs, PII or mutations. Version bump forces refresh.
const VERSION = 'crm-sw-v1';
const SHELL = '/offline.html';

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(VERSION).then((cache) => cache.addAll([SHELL])).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) => Promise.all(keys.filter((k) => k !== VERSION).map((k) => caches.delete(k)))).then(() => self.clients.claim())
    );
});

function isStaticAsset(url) {
    return url.origin === self.location.origin
        && (url.pathname.startsWith('/build/') || url.pathname.startsWith('/icons/') || url.pathname === '/manifest.webmanifest');
}

function isSensitive(url) {
    return url.pathname.startsWith('/livewire')
        || url.pathname.startsWith('/api/')
        || url.pathname.startsWith('/documents')
        || url.pathname.startsWith('/login')
        || url.pathname.startsWith('/logout')
        || url.pathname.startsWith('/storage');
}

self.addEventListener('fetch', (event) => {
    const url = new URL(event.request.url);

    if (event.request.method !== 'GET') return; // never intercept mutations
    if (isSensitive(url)) return;               // bypass: straight to network
    if (url.origin !== self.location.origin) return;

    if (isStaticAsset(url)) {
        event.respondWith(
            caches.match(event.request).then((cached) => cached || fetch(event.request).then((response) => {
                if (response.ok) {
                    const clone = response.clone();
                    caches.open(VERSION).then((cache) => cache.put(event.request, clone));
                }
                return response;
            }))
        );
        return;
    }

    // Navigations: network-first, offline shell fallback. No authenticated HTML is ever cached.
    if (event.request.mode === 'navigate') {
        event.respondWith(
            fetch(event.request).catch(() => caches.match(SHELL))
        );
    }
});

// Clear caches when the app tells us the user logged out.
self.addEventListener('message', (event) => {
    if (event.data === 'crm:logout') {
        caches.keys().then((keys) => keys.forEach((k) => caches.delete(k)));
    }
});
