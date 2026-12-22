/// <reference lib="webworker" />
// Service worker (06 §5.4). API POST tidak di-cache; antrean op ditangani modul JS sendiri.
import { ExpirationPlugin } from 'workbox-expiration';
import { cleanupOutdatedCaches, matchPrecache, precacheAndRoute } from 'workbox-precaching';
import { registerRoute, setCatchHandler } from 'workbox-routing';
import { CacheFirst, NetworkFirst, StaleWhileRevalidate } from 'workbox-strategies';

cleanupOutdatedCaches();
precacheAndRoute(self.__WB_MANIFEST);

// Halaman auth tidak pernah dari cache: token CSRF/sesi basi membuat login gagal (419) atau macet.
const AUTH_PAGES = /^\/(login|logout|register|forgot-password|reset-password|verify-email|confirm-password|disclaimer)(\/|$)/;

// Halaman Blade: jaringan dulu, timeout 3 detik, lalu cache.
registerRoute(
    ({ request, url }) => request.mode === 'navigate' && !url.pathname.startsWith('/api/') && !AUTH_PAGES.test(url.pathname),
    new NetworkFirst({ cacheName: 'pages', networkTimeoutSeconds: 3, plugins: [new ExpirationPlugin({ maxEntries: 40 })] }),
);

// Gambar exercise: cache dulu, maks 300 entri, 60 hari.
registerRoute(
    ({ url }) => url.pathname.startsWith('/storage/exercises/'),
    new CacheFirst({ cacheName: 'exercise-images', plugins: [new ExpirationPlugin({ maxEntries: 300, maxAgeSeconds: 60 * 24 * 3600 })] }),
);

// Font (bunny.net): tetap tampil premium saat offline.
registerRoute(
    ({ url }) => url.origin === 'https://fonts.bunny.net',
    new StaleWhileRevalidate({ cacheName: 'fonts', plugins: [new ExpirationPlugin({ maxEntries: 30, maxAgeSeconds: 365 * 24 * 3600 })] }),
);

// Snapshot sesi (GET): jaringan dulu.
registerRoute(
    ({ url, request }) => request.method === 'GET' && /^\/api\/sessions\/[^/]+$/.test(url.pathname),
    new NetworkFirst({ cacheName: 'api-sessions', networkTimeoutSeconds: 4, plugins: [new ExpirationPlugin({ maxEntries: 10 })] }),
);

// Navigasi gagal dan tidak ada di cache → halaman offline.
// Response.error() untuk navigasi tampil sebagai "Cannot load" di Safari, jadi selalu beri halaman.
setCatchHandler(async ({ request }) => {
    if (request.mode !== 'navigate') return Response.error();
    return (await matchPrecache('/offline')) ?? new Response('<!doctype html><meta charset="utf-8"><title>Offline</title><p>You are offline. Try again when you are connected.</p>', { headers: { 'Content-Type': 'text/html; charset=utf-8' } });
});

self.addEventListener('message', (e) => e.data === 'SKIP_WAITING' && self.skipWaiting());
self.addEventListener('activate', (e) => e.waitUntil(self.clients.claim()));
