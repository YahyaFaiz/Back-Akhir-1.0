<x-layouts.app :title="__('Admin Dashboard')">
    {{-- @extends('components.layouts.app.sidebar') --}}


    {{-- @section('contentAdmin') --}}
    <div class="max-w-full mx-auto py-8 px-6 space-y-8">

        <!-- Header -->
        <div class="flex items-center justify-between">
            <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white">Admin Dashboard</h1>
        </div>

        <!-- Stats -->
        <div class="grid gap-6 md:grid-cols-3">
            <div class="bg-white dark:bg-neutral-900 rounded-xl border p-6 shadow-sm">
                <p class="text-sm text-gray-500">Total Users</p>
                <h3 class="text-3xl font-bold mt-2">1,245</h3>
            </div>
            <div class="bg-white dark:bg-neutral-900 rounded-xl border p-6 shadow-sm">
                <p class="text-sm text-gray-500">Total Reports</p>
                <h3 class="text-3xl font-bold mt-2">327</h3>
            </div>
            <div class="bg-white dark:bg-neutral-900 rounded-xl border p-6 shadow-sm">
                <p class="text-sm text-gray-500">Pending Review</p>
                <h3 class="text-3xl font-bold mt-2 text-yellow-600">56</h3>
            </div>
        </div>

        <!-- Map + Recent Reports -->
        <div class="grid gap-6 lg:grid-cols-3">
            <!-- Map -->
            <div class="lg:col-span-2 bg-white dark:bg-neutral-900 rounded-xl border shadow-sm overflow-hidden">
                <div class="flex items-center justify-between p-4 border-b dark:border-neutral-700">
                    <h2 class="font-semibold text-gray-700 dark:text-gray-200">🗺️ Map Overview</h2>
                </div>
                <div id="map" class="w-full h-[500px]"></div>
            </div>

            <!-- Recent Reports -->
            <div class="bg-white dark:bg-neutral-900 rounded-xl border shadow-sm overflow-hidden">
                <div class="flex items-center justify-between p-4 border-b dark:border-neutral-700">
                    <h2 class="font-semibold text-gray-700 dark:text-gray-200">📑 Recent Reports</h2>
                    <a href="#" class="text-xs text-blue-600 hover:underline">View All</a>
                </div>
                <ul class="divide-y divide-gray-200 dark:divide-neutral-700">
                    <li class="p-4 flex justify-between items-center">
                        <span class="text-gray-700 dark:text-gray-300">Broken Chair</span>
                        <flux:badge variant="warning">Pending</flux:badge>
                    </li>
                    <li class="p-4 flex justify-between items-center">
                        <span class="text-gray-700 dark:text-gray-300">WiFi Down</span>
                        <flux:badge variant="success">Resolved</flux:badge>
                    </li>
                    <li class="p-4 flex justify-between items-center">
                        <span class="text-gray-700 dark:text-gray-300">Lampu Mati</span>
                        <flux:badge variant="danger">Rejected</flux:badge>
                    </li>
                </ul>
            </div>
        </div>
    </div>

    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
        integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="anonymous" />

    <!-- Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <!-- Map init yang tahan pindah halaman & bfcache -->
    <script>
        (function() {
            function initMap() {
                const el = document.getElementById('map');
                if (!el) return;

                // Kalau sudah ada map tapi nempel ke container lain, buang dulu
                if (window.__leafletMap && window.__leafletMap._container !== el) {
                    try {
                        window.__leafletMap.remove();
                    } catch (e) {}
                    window.__leafletMap = null;
                }

                // Buat map sekali saja
                if (!window.__leafletMap) {
                    const map = L.map(el).setView([-0.0227, 109.3414], 13); // Pontianak
                    L.tileLayer('https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png', {
                        attribution: '&copy; OpenStreetMap & CartoDB'
                    }).addTo(map);

                    L.marker([-0.0227, 109.3414]).addTo(map).bindPopup("📍 Pontianak");

                    window.__leafletMap = map;
                }

                // Pastikan ukuran fix setelah elemen tampil
                requestAnimationFrame(() => window.__leafletMap.invalidateSize());
                setTimeout(() => window.__leafletMap.invalidateSize(), 300);
            }

            // Full refresh
            window.addEventListener('DOMContentLoaded', initMap);
            // Balik dari history/bfcache
            window.addEventListener('pageshow', initMap);
            // Navigasi SPA umum (aktifkan sesuai stack kamu)
            document.addEventListener('turbo:load', initMap); // Turbo
            document.addEventListener('livewire:navigated', initMap); // Livewire v3
            document.addEventListener('inertia:render', initMap); // Inertia
            document.addEventListener('htmx:afterSettle', initMap); // HTMX
        })();
    </script>
    {{-- @endsection --}}
</x-layouts.app>
