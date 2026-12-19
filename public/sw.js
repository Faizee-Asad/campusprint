/**
 * CampusPrint Service Worker — Milestone 12 PWA.
 * Privacy rule: NEVER cache API responses, signed /file/ URLs, or authenticated HTML pages.
 * Only static shell assets and the offline fallback page are cached.
 */
'use strict';

const CACHE_NAME = 'campusprint-static-v1';
const STATIC_ASSETS = [
    './offline.html',
    './assets/css/app.css',
    './assets/js/app.js',
    './assets/img/icon-192.svg',
    './assets/img/icon-512.svg',
    './manifest.webmanifest'
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME)
            .then((cache) => cache.addAll(STATIC_ASSETS))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(
                keys.filter((k) => k !== CACHE_NAME).map((k) => caches.delete(k))
            ))
            .then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const req = event.request;
    if (req.method !== 'GET') return;

    const url = new URL(req.url);
    if (url.origin !== self.location.origin) return;

    // Never cache private routes, APIs, uploads, or signed document streams
    if (
        url.pathname.includes('/api/') ||
        url.pathname.includes('/file/') ||
        url.pathname.includes('/shop/') ||
        url.pathname.includes('/admin/') ||
        url.pathname.includes('/orders') ||
        url.pathname.includes('/profile')
    ) {
        return;
    }

    // Static assets: cache-first
    if (url.pathname.includes('/assets/') || url.pathname.endsWith('manifest.webmanifest')) {
        event.respondWith(
            caches.match(req).then((cached) => cached || fetch(req))
        );
        return;
    }

    // HTML navigations: network-first with offline fallback
    if (req.mode === 'navigate') {
        event.respondWith(
            fetch(req).catch(() => caches.match('./offline.html'))
        );
    }
});
