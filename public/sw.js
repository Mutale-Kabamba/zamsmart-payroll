/*
 * ZamSmart Payroll service worker.
 * - The employee portal and recently opened payslips work offline.
 * - Nothing else private is cached; staff pages always come from the network.
 * - The private cache is wiped on sign-out and whenever the sign-in page loads (shared phones).
 */
const VERSION = 'v1';
const SHELL = `zs-shell-${VERSION}`;
const PRIVATE = `zs-private-${VERSION}`;
const CDN = `zs-cdn-${VERSION}`;
const KEEP_PAYSLIPS = 12;

const SHELL_FILES = ['/offline.html', '/manifest.webmanifest', '/icons/icon-192.png', '/icons/icon-512.png'];
const CDN_HOSTS = ['cdn.tailwindcss.com', 'cdn.jsdelivr.net', 'fonts.googleapis.com', 'fonts.gstatic.com'];
const PAYSLIP = /^\/payslips\/\d+\/download$/;

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(SHELL).then((c) => c.addAll(SHELL_FILES)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
    const current = [SHELL, PRIVATE, CDN];
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((k) => k.startsWith('zs-') && !current.includes(k)).map((k) => caches.delete(k))))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('message', (event) => {
    const data = event.data || {};
    if (data.type === 'clear-private') {
        event.waitUntil(caches.delete(PRIVATE));
    }
    if (data.type === 'cache-payslips' && Array.isArray(data.urls)) {
        event.waitUntil(cachePayslips(data.urls));
    }
});

self.addEventListener('fetch', (event) => {
    const request = event.request;
    if (request.method !== 'GET') return;
    const url = new URL(request.url);

    if (url.origin === self.location.origin) {
        if (request.mode === 'navigate') {
            event.respondWith(navigate(request, url));
        } else if (PAYSLIP.test(url.pathname)) {
            event.respondWith(payslip(request));
        }
        return; // everything else: straight to the network
    }

    if (CDN_HOSTS.includes(url.hostname)) {
        event.respondWith(staleWhileRevalidate(request));
    }
});

/** Portal: network first, the last good copy when offline. Other pages: network, offline page as fallback. */
async function navigate(request, url) {
    const isPortalEntry = url.pathname === '/portal' || url.pathname === '/dashboard';
    try {
        const response = await fetch(request);
        // Only the employee's own portal is kept, never a staff page or the sign-in page it may redirect to.
        if (isPortalEntry && response.ok && new URL(response.url).pathname === '/portal') {
            const cache = await caches.open(PRIVATE);
            await cache.put('/portal', response.clone());
        }
        return response;
    } catch (e) {
        if (isPortalEntry) {
            const cached = await caches.match('/portal', { cacheName: PRIVATE });
            if (cached) return cached;
        }
        return (await caches.match('/offline.html')) || Response.error();
    }
}

async function payslip(request) {
    try {
        const response = await fetch(request);
        if (response.ok) await keepPayslip(request.url, response.clone());
        return response;
    } catch (e) {
        return (await caches.match(request.url, { cacheName: PRIVATE })) || (await caches.match('/offline.html')) || Response.error();
    }
}

async function cachePayslips(urls) {
    const cache = await caches.open(PRIVATE);
    for (const href of urls.slice(0, 3)) {
        const url = new URL(href, self.location.origin);
        if (url.origin !== self.location.origin || !PAYSLIP.test(url.pathname)) continue;
        if (await cache.match(url.href)) continue;
        try {
            const response = await fetch(url.href, { credentials: 'same-origin' });
            if (response.ok && (response.headers.get('content-type') || '').includes('pdf')) await keepPayslip(url.href, response);
        } catch (e) { /* offline: try again next visit */ }
    }
}

async function keepPayslip(key, response) {
    const cache = await caches.open(PRIVATE);
    await cache.put(key, response);
    const payslips = (await cache.keys()).filter((r) => PAYSLIP.test(new URL(r.url).pathname));
    for (const old of payslips.slice(0, Math.max(0, payslips.length - KEEP_PAYSLIPS))) await cache.delete(old);
}

async function staleWhileRevalidate(request) {
    const cache = await caches.open(CDN);
    const cached = await cache.match(request);
    const network = fetch(request).then((response) => {
        if (response.ok || response.type === 'opaque') cache.put(request, response.clone());
        return response;
    }).catch(() => cached);
    return cached || network;
}
