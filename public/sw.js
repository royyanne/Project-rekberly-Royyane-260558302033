const CACHE_VERSION = 'rekberly-v1';
const STATIC_CACHE = `${CACHE_VERSION}-static`;
const PUBLIC_PAGE_CACHE = `${CACHE_VERSION}-public-pages`;

const CORE_FALLBACK_URLS = [
    '/offline',
    '/server-error',
];

const SAFE_PUBLIC_PAGES = [
    '/',
    '/tentang',
    '/cara-kerja',
    '/faq',
    '/kontak',
    '/syarat-ketentuan',
    '/kebijakan-privasi',
    '/offline',
    '/server-error',
];

const SAFE_STATIC_ASSETS = [
    '/css/mecha-hud.css',
    '/js/mecha-hud.js',
    '/js/connection-manager.js',
    '/images/rekberly-mark.png',
    '/favicon-32x32.png',
    '/apple-touch-icon.png',
    '/manifest.webmanifest',
];

const SENSITIVE_PREFIXES = [
    '/login',
    '/register',
    '/logout',
    '/forgot-password',
    '/reset-password',
    '/dashboard',
    '/buyer',
    '/seller',
    '/admin',
    '/transactions',
    '/disputes',
    '/payouts',
    '/payments',
    '/profile',
    '/notifications',
    '/support',
    '/t/',
    '/qris',
    '/health',
    '/sync',
    '/livewire',
    '/webhooks',
];

function isSensitivePath(pathname) {
    return SENSITIVE_PREFIXES.some((prefix) => {
        const clean = prefix.endsWith('/') ? prefix : `${prefix}/`;
        return pathname === prefix || pathname.startsWith(clean);
    });
}

function isSafePublicPage(pathname) {
    return SAFE_PUBLIC_PAGES.includes(pathname);
}

function isCacheableStaticAsset(pathname) {
    return (
        pathname.startsWith('/build/assets/') ||
        pathname.startsWith('/css/') ||
        pathname.startsWith('/js/') ||
        pathname.startsWith('/images/') ||
        pathname === '/favicon.ico' ||
        pathname === '/favicon-32x32.png' ||
        pathname === '/favicon.svg' ||
        pathname === '/apple-touch-icon.png' ||
        pathname === '/manifest.webmanifest'
    );
}

function isResponseSafeToCache(response) {
    if (!response || !response.ok || response.status !== 200) {
        return false;
    }

    if (response.type !== 'basic') {
        return false;
    }

    const cacheControl = (response.headers.get('Cache-Control') || '').toLowerCase();
    if (cacheControl.includes('no-store') || cacheControl.includes('private')) {
        return false;
    }

    return true;
}

self.addEventListener('install', (event) => {
    event.waitUntil((async () => {
        const pageCache = await caches.open(PUBLIC_PAGE_CACHE);
        const staticCache = await caches.open(STATIC_CACHE);

        await Promise.allSettled(
            CORE_FALLBACK_URLS.map(async (url) => {
                const response = await fetch(url, { cache: 'reload' });
                if (response.ok) {
                    await pageCache.put(url, response.clone());
                }
            })
        );

        await Promise.allSettled(
            SAFE_PUBLIC_PAGES.filter((url) => !CORE_FALLBACK_URLS.includes(url)).map(async (url) => {
                const response = await fetch(url, { credentials: 'omit' });
                if (isResponseSafeToCache(response)) {
                    await pageCache.put(url, response.clone());
                }
            })
        );

        await Promise.allSettled(
            SAFE_STATIC_ASSETS.map(async (url) => {
                const response = await fetch(url);
                if (response.ok) {
                    await staticCache.put(url, response.clone());
                }
            })
        );

        await self.skipWaiting();
    })());
});

self.addEventListener('activate', (event) => {
    event.waitUntil((async () => {
        const keys = await caches.keys();
        await Promise.all(
            keys
                .filter((key) => !key.startsWith(CACHE_VERSION))
                .map((key) => caches.delete(key))
        );
        await self.clients.claim();
    })());
});

self.addEventListener('fetch', (event) => {
    const { request } = event;

    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);
    if (url.origin !== self.location.origin) {
        return;
    }

    const pathname = url.pathname;

    // Never intercept or cache health checks, sync APIs, Livewire, or sensitive APIs
    if (
        pathname.startsWith('/health') ||
        pathname.startsWith('/sync') ||
        pathname.startsWith('/livewire') ||
        pathname.startsWith('/webhooks')
    ) {
        return;
    }

    // Navigation requests (HTML pages)
    if (request.mode === 'navigate') {
        event.respondWith((async () => {
            try {
                const networkResponse = await fetch(request);

                // If server returned 5xx without usable HTML, show cached server-error page
                if (networkResponse.status >= 500) {
                    const contentType = (networkResponse.headers.get('Content-Type') || '').toLowerCase();
                    if (contentType.includes('text/html')) {
                        return networkResponse;
                    }
                    const serverErrPage = await caches.match('/server-error');
                    return serverErrPage || networkResponse;
                }

                // Cache ONLY allowlisted public pages when response is safe (never private/no-store)
                if (isSafePublicPage(pathname) && !isSensitivePath(pathname) && isResponseSafeToCache(networkResponse)) {
                    const pageCache = await caches.open(PUBLIC_PAGE_CACHE);
                    await pageCache.put(pathname, networkResponse.clone());
                }

                return networkResponse;
            } catch {
                // Network failure: allow cached safe public pages only; never serve cached sensitive/transaction pages
                if (isSafePublicPage(pathname) && !isSensitivePath(pathname)) {
                    const cachedPublic = await caches.match(pathname);
                    if (cachedPublic) {
                        return cachedPublic;
                    }
                }

                const fallbackUrl = self.navigator && self.navigator.onLine ? '/server-error' : '/offline';
                const fallbackResponse = await caches.match(fallbackUrl) || await caches.match('/offline');

                if (fallbackResponse) {
                    return fallbackResponse;
                }

                return new Response(
                    '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Offline — REKBERLY</title></head><body style="background:#060B14;color:#F8FAFC;font-family:sans-serif;display:flex;align-items:center;justify-content:center;min-height:100vh;padding:24px;text-align:center;"><div><h1>Koneksi Terputus</h1><p>Silakan periksa koneksi internet Anda lalu muat ulang halaman.</p></div></body></html>',
                    { status: 503, headers: { 'Content-Type': 'text/html; charset=utf-8' } }
                );
            }
        })());
        return;
    }

    // Safe static assets: Stale-While-Revalidate
    if (isCacheableStaticAsset(pathname) && !isSensitivePath(pathname)) {
        event.respondWith((async () => {
            const staticCache = await caches.open(STATIC_CACHE);
            const cached = await staticCache.match(request);

            const networkPromise = fetch(request)
                .then((response) => {
                    if (isResponseSafeToCache(response)) {
                        staticCache.put(request, response.clone());
                    }
                    return response;
                })
                .catch(() => null);

            if (cached) {
                event.waitUntil(networkPromise);
                return cached;
            }

            const fresh = await networkPromise;
            if (fresh) {
                return fresh;
            }

            return new Response('', { status: 504 });
        })());
    }
});
