const CACHE_VERSION = 'azakaunting-pos-v1';
const STATIC_CACHE = CACHE_VERSION + '-static';
const PAGE_CACHE = CACHE_VERSION + '-pages';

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
    if (/\/(resources|css|js|fonts|images|assets|uploads)\//.test(url.pathname)) {
        return true;
    }

    return /\.(css|js|mjs|png|jpe?g|gif|svg|ico|webp|woff2?|ttf|eot)$/i.test(url.pathname);
}

function isTerminalPage(url) {
    return /\/sales_terminal\/?$/.test(url.pathname);
}

async function cachePut(cacheName, request, response) {
    if (!response || !response.ok) {
        return;
    }

    const cache = await caches.open(cacheName);
    await cache.put(request, response.clone());
}

async function handleNavigation(request, url) {
    const terminal = isTerminalPage(url);

    try {
        const response = await fetch(request);
        if (terminal && !response.redirected) {
            await cachePut(PAGE_CACHE, request, response);
        }
        return response;
    } catch (error) {
        const cached = await caches.match(request);
        if (cached) {
            return cached;
        }

        if (terminal) {
            const fallback = await caches.match(new URL('sales_terminal', self.registration.scope).href);
            if (fallback) {
                return fallback;
            }
        }

        return new Response('Offline and no cached page is available.', {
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
        event.respondWith(handleNavigation(request, url));
        return;
    }

    if (isStaticAsset(url)) {
        event.respondWith(handleStatic(request));
    }
});
