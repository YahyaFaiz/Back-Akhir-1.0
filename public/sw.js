/**
 * LaporUNTAN Native Service Worker
 * Arsitektur: Laravel 13 + Livewire 4 + Vite 8 + Blade + Alpine.js + Leaflet WebGIS
 *
 * Strategi Caching:
 * 1. Cache-First   : Aset statis terverifikasi (CSS/JS/Font build Vite, ikon PWA, library GIS CDN).
 * 2. Network-Only  : Request non-GET (POST/PUT/PATCH/DELETE), /api/*, /livewire/*, autentikasi,
 *                    voting, pengiriman laporan, validasi GPS, settings, dan tile peta OSM.
 * 3. Network-First : Navigasi halaman HTML tanpa menyimpan halaman ber-CSRF/data pribadi ke cache,
 *                    dengan fallback ke /offline ketika koneksi internet terputus.
 */

const CACHE_VERSION = 'v1.0.0';
const STATIC_CACHE = `laporuntan-static-${CACHE_VERSION}`;
const OFFLINE_CACHE = `laporuntan-offline-${CACHE_VERSION}`;
const OFFLINE_URL = '/offline';

// Daftar aset statis inti aplikasi (Same-Origin)
const CORE_STATIC_ASSETS = [
    '/manifest.webmanifest',
    '/favicon.ico',
    '/favicon.svg',
    '/apple-touch-icon.png',
    '/icons/icon.svg',
    '/icons/icon-192x192.png',
    '/icons/icon-512x512.png',
    '/icons/icon-maskable-192x192.png',
    '/icons/icon-maskable-512x512.png',
    '/icons/apple-touch-icon.png',
];

// Daftar eksplisit library GIS & UI CDN yang digunakan oleh LaporUNTAN
const ALLOWED_CDN_URLS = new Set([
    'https://unpkg.com/leaflet@1.9.4/dist/leaflet.css',
    'https://unpkg.com/leaflet@1.9.4/dist/leaflet.js',
    'https://unpkg.com/leaflet@1.9.4/dist/images/marker-icon.png',
    'https://unpkg.com/leaflet@1.9.4/dist/images/marker-icon-2x.png',
    'https://unpkg.com/leaflet@1.9.4/dist/images/marker-shadow.png',
    'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.css',
    'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.js',
    'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/images/marker-icon.png',
    'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/images/marker-icon-2x.png',
    'https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/images/marker-shadow.png',
    'https://cdnjs.cloudflare.com/ajax/libs/leaflet.markercluster/1.5.3/MarkerCluster.css',
    'https://cdnjs.cloudflare.com/ajax/libs/leaflet.markercluster/1.5.3/MarkerCluster.Default.css',
    'https://cdnjs.cloudflare.com/ajax/libs/leaflet.markercluster/1.5.3/leaflet.markercluster.js',
    'https://cdnjs.cloudflare.com/ajax/libs/leaflet.draw/1.0.4/leaflet.draw.css',
    'https://cdnjs.cloudflare.com/ajax/libs/leaflet.draw/1.0.4/leaflet.draw.js',
    'https://unpkg.com/@geoman-io/leaflet-geoman-free@2.17.0/dist/leaflet-geoman.css',
    'https://unpkg.com/@geoman-io/leaflet-geoman-free@2.17.0/dist/leaflet-geoman.min.js',
    'https://cdn.jsdelivr.net/npm/@turf/turf@6/turf.min.js',
    'https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js',
    'https://fonts.bunny.net/css?family=instrument-sans:400,500,600',
]);

// Prefix path yang WAJIB Network-Only (tidak boleh pernah disimpan di Cache Storage)
const NETWORK_ONLY_PATH_PREFIXES = [
    '/api/',
    '/livewire/',
    '/flux/',
    '/login',
    '/logout',
    '/register',
    '/forgot-password',
    '/reset-password',
    '/two-factor-challenge',
    '/user/',
    '/email/',
    '/.well-known/',
    '/sanctum/',
    '/broadcasting/',
    '/settings',
    '/lapor/settings',
    '/lapor/check-duplicate',
    '/lapor/duplicate/',
    '/admin',
    '/geofence',
    '/category',
    '/laporanmasuk',
    '/report/',
];

/**
 * Periksa apakah URL adalah bagian dari daftar CDN yang diizinkan secara eksplisit.
 */
function isAllowedCdnAsset(url) {
    if (ALLOWED_CDN_URLS.has(url.href)) {
        return true;
    }

    // Izinkan redirect versi spesifik Alpine.js 3 dari unpkg & file font Instrument Sans dari Bunny Fonts
    if (url.origin === 'https://unpkg.com' && /^\/alpinejs@3\.[^/]+\/dist\/cdn\.min\.js$/i.test(url.pathname)) {
        return true;
    }

    if (url.origin === 'https://fonts.bunny.net' && /^\/instrument-sans\/files\/.+\.(woff2?|ttf)$/i.test(url.pathname)) {
        return true;
    }

    return false;
}

/**
 * Periksa apakah URL same-origin merupakan aset statis (Vite build, font lokal, atau ikon).
 */
function isSameOriginStaticAsset(url) {
    if (url.origin !== self.location.origin) {
        return false;
    }

    // Jangan meng-cache request ping pemeriksaan koneksi
    if (url.searchParams.has('ping')) {
        return false;
    }

    const path = url.pathname;

    if (CORE_STATIC_ASSETS.includes(path)) {
        return true;
    }

    // Aset hasil build Vite (CSS, JS, Font lokal Instrument Sans)
    if (path.startsWith('/build/assets/') && /\.(css|js|woff2?|ttf|svg|png)$/i.test(path)) {
        return true;
    }

    // Ikon PWA di direktori /icons/
    if (path.startsWith('/icons/') && /\.(png|svg|ico|webp)$/i.test(path)) {
        return true;
    }

    return false;
}

/**
 * Periksa apakah request bersifat dinamis/sensitif (Network-Only).
 */
function isDynamicOrSensitiveRequest(request, url) {
    if (request.method !== 'GET') {
        return true;
    }

    if (url.searchParams.has('ping')) {
        return true;
    }

    // Header khusus Livewire, AJAX, atau JSON API
    if (
        request.headers.has('X-Livewire') ||
        request.headers.get('X-Requested-With') === 'XMLHttpRequest' ||
        (request.headers.get('Accept') || '').includes('application/json')
    ) {
        return true;
    }

    // Jangan pernah meng-cache tile peta OpenStreetMap di Service Worker
    if (url.hostname.endsWith('tile.openstreetmap.org')) {
        return true;
    }

    if (url.origin === self.location.origin) {
        const path = url.pathname;
        for (const prefix of NETWORK_ONLY_PATH_PREFIXES) {
            if (path === prefix || path.startsWith(prefix)) {
                return true;
            }
        }
    }

    return false;
}

/**
 * Pre-cache halaman offline dan aset statis inti secara aman.
 */
async function precacheAssets() {
    const offlineCache = await caches.open(OFFLINE_CACHE);
    try {
        const offlineReq = new Request(OFFLINE_URL, {
            cache: 'reload',
            credentials: 'omit',
        });
        const offlineRes = await fetch(offlineReq);
        if (offlineRes.ok) {
            await offlineCache.put(OFFLINE_URL, offlineRes);
        }
    } catch (_) {
        // Tangani kegagalan jaringan saat install dengan aman
    }

    const staticCache = await caches.open(STATIC_CACHE);
    const assetsToCache = new Set(CORE_STATIC_ASSETS);

    // Baca daftar file build Vite aktual dari /build/manifest.json jika tersedia
    try {
        const manifestRes = await fetch('/build/manifest.json', { cache: 'no-store' });
        if (manifestRes.ok) {
            const manifest = await manifestRes.json();
            Object.values(manifest).forEach((entry) => {
                if (entry && typeof entry.file === 'string') {
                    assetsToCache.add(`/build/${entry.file}`);
                }
            });
        }
    } catch (_) {
        // Abaikan jika manifest build tidak dapat dibaca saat dev server berjalan
    }

    await Promise.allSettled(
        Array.from(assetsToCache).map(async (assetUrl) => {
            try {
                const res = await fetch(new Request(assetUrl, { cache: 'reload' }));
                if (res && res.ok) {
                    await staticCache.put(assetUrl, res);
                }
            } catch (_) {
                // Jangan menggagalkan instalasi SW jika satu aset opsional gagal dimuat
            }
        })
    );
}

self.addEventListener('install', (event) => {
    event.waitUntil(
        (async () => {
            await precacheAssets();
            // Jika belum ada controller aktif, aktifkan segera tanpa menunggu
            if (!self.registration.active) {
                await self.skipWaiting();
            }
        })()
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        (async () => {
            const validCaches = new Set([STATIC_CACHE, OFFLINE_CACHE]);
            const cacheNames = await caches.keys();
            await Promise.all(
                cacheNames.map((name) => {
                    if (!validCaches.has(name)) {
                        return caches.delete(name);
                    }
                    return Promise.resolve();
                })
            );
            await self.clients.claim();
        })()
    );
});

self.addEventListener('message', (event) => {
    if (!event.data || typeof event.data !== 'object') {
        return;
    }

    if (event.data.type === 'SKIP_WAITING') {
        self.skipWaiting();
    }
});

self.addEventListener('fetch', (event) => {
    const { request } = event;

    // 1. Semua request non-GET (POST, PUT, PATCH, DELETE) wajib Network-Only murni
    if (request.method !== 'GET') {
        return;
    }

    let url;
    try {
        url = new URL(request.url);
    } catch (_) {
        return;
    }

    if (url.protocol !== 'http:' && url.protocol !== 'https:') {
        return;
    }

    // 2. Strategi A: Cache-First untuk Aset Statis Same-Origin & Library GIS CDN Terdaftar
    if (isSameOriginStaticAsset(url) || isAllowedCdnAsset(url)) {
        event.respondWith(
            (async () => {
                const cache = await caches.open(STATIC_CACHE);
                const cachedResponse = await cache.match(request);
                if (cachedResponse) {
                    return cachedResponse;
                }

                try {
                    const networkResponse = await fetch(request);
                    if (
                        networkResponse &&
                        networkResponse.ok &&
                        (networkResponse.type === 'basic' || networkResponse.type === 'cors')
                    ) {
                        await cache.put(request, networkResponse.clone());
                    }
                    return networkResponse;
                } catch (err) {
                    const fallbackMatch = await cache.match(request);
                    if (fallbackMatch) {
                        return fallbackMatch;
                    }
                    throw err;
                }
            })()
        );
        return;
    }

    // 3. Strategi C: Network-First untuk Navigasi Halaman HTML (Tanpa Meng-cache Halaman Ber-CSRF / Data Pribadi)
    const isNavigation =
        request.mode === 'navigate' ||
        (request.destination === 'document' && (request.headers.get('Accept') || '').includes('text/html'));

    if (
        isNavigation &&
        url.origin === self.location.origin &&
        !url.pathname.startsWith('/api/') &&
        !url.pathname.startsWith('/livewire/') &&
        !request.headers.has('X-Livewire')
    ) {
        event.respondWith(
            (async () => {
                try {
                    const networkResponse = await fetch(request);

                    // Hanya halaman /offline yang boleh disimpan di Cache Storage.
                    // Halaman lain mengandung CSRF token, status autentikasi, atau data pribadi pengguna.
                    if (url.pathname === OFFLINE_URL && networkResponse && networkResponse.ok) {
                        const offlineCache = await caches.open(OFFLINE_CACHE);
                        await offlineCache.put(OFFLINE_URL, networkResponse.clone());
                    }

                    return networkResponse;
                } catch (_) {
                    // Saat offline, tampilkan halaman fallback /offline
                    const offlineCache = await caches.open(OFFLINE_CACHE);
                    const cachedOffline = await offlineCache.match(OFFLINE_URL);
                    if (cachedOffline) {
                        return cachedOffline;
                    }

                    return new Response(
                        '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Koneksi Internet Terputus - LaporUNTAN</title><style>body{font-family:sans-serif;background:#fafafa;color:#171717;padding:2rem;margin:0}.card{max-width:36rem;margin:2rem auto;background:#fff;border:2px solid #171717;box-shadow:6px 6px 0 #171717;padding:1.5rem}h1{margin-top:0;text-transform:uppercase}button{background:#171717;color:#fff;border:2px solid #171717;padding:0.75rem 1.25rem;font-weight:800;text-transform:uppercase;cursor:pointer}</style></head><body><div class="card"><h1>Koneksi Internet Terputus</h1><p>Koneksi internet sedang tidak tersedia. Beberapa fitur LaporUNTAN membutuhkan koneksi server untuk mengambil dan mengirim data.</p><p><strong>Catatan:</strong> Laporan dan voting belum dapat dikirim saat offline.</p><button onclick="window.location.reload()">Coba Hubungkan Kembali</button></div></body></html>',
                        {
                            status: 503,
                            headers: { 'Content-Type': 'text/html; charset=utf-8' },
                        }
                    );
                }
            })()
        );
        return;
    }

    // 4. Strategi B: Network-Only untuk Request Dinamis, Sensitif, API, Livewire, & Tile Peta
    if (isDynamicOrSensitiveRequest(request, url)) {
        return;
    }
});
