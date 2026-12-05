const CACHE_VERSION = 'azakaunting-pos-v2';
const STATIC_CACHE = CACHE_VERSION + '-static';

self.addEventListener('install', (event) => {
    event.waitUntil(self.skipWaiting());
});

self.addEventListener('activate', (event) => {
    event.waitUntil((async () => {
        const keys = await caches.keys();
        await Promise.all(keys.filter((key) => key.indexOf(CACHE_VERSION) !== 0).map((key) => caches.delete(key)));
        await self.clients.claim();
    })());
});

function isStaticAsset(url) {
    if (/\/uploads\//.test(url.pathname)) {
        return false;
    }

    if (/\/(resources|css|js|fonts|images|assets)\//.test(url.pathname)) {
        return true;
    }

    return /\.(css|js|mjs|png|jpe?g|gif|svg|ico|webp|woff2?|ttf|eot)$/i.test(url.pathname);
}

async function cachePut(cacheName, request, response) {
    if (!response || !response.ok) {
        return;
    }

    const cache = await caches.open(cacheName);
    await cache.put(request, response.clone());
}

async function handleNavigation(request) {
    try {
        return await fetch(request);
    } catch (error) {
        return new Response('Offline. Reconnect to open the workspace.', {
            status: 503,
            headers: { 'Content-Type': 'text/plain; charset=utf-8' },
        });
    }
}

async function handleStatic(request) {
    const cached = await caches.match(request);
    if (cached) {
        return cached;
    }

    const response = await fetch(request);
    await cachePut(STATIC_CACHE, request, response);
    return response;
}

self.addEventListener('fetch', (event) => {
    const request = event.request;
    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);
    if (url.origin !== self.location.origin) {
        return;
    }

    if (request.mode === 'navigate') {
        event.respondWith(handleNavigation(request));
        return;
    }

    if (isStaticAsset(url)) {
        event.respondWith(handleStatic(request));
    }
});
