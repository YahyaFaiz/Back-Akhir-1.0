<x-layouts.app :title="__('Admin Dashboard')">
    {{-- @extends('components.layouts.app.sidebar') --}}

    {{-- @section('contentAdmin') --}}
    <div class="max-w-full mx-auto py-8 px-6 space-y-8">

        <!-- Header -->
        <div class="flex items-center justify-between">
            <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white">Admin</h1>
        </div>

        <!-- Map -->
        <div class="lg:col-span-5 bg-white dark:bg-neutral-900 rounded-xl border shadow-sm overflow-hidden">
            <div class="flex items-center justify-between p-4 border-b dark:border-neutral-700">
                <h2 class="font-semibold text-gray-700 dark:text-gray-200">🗺️ Map Overview</h2>
            </div>
            <div id="map" class="w-full h-[700px]"></div>
        </div>
    </div>

    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
        integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="anonymous" />

    <!-- Leaflet Draw CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet-draw@1.0.4/dist/leaflet.draw.css" crossorigin="anonymous" />

    <!-- Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin="anonymous"></script>

    <!-- Leaflet Draw JS -->
    <script src="https://unpkg.com/leaflet-draw@1.0.4/dist/leaflet.draw.js" crossorigin="anonymous"></script>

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
                    // const map = L.map(el).setView([-0.056, 109.343], 16); // Pontianak

                    const map = L.map('map', {
                        center: [-0.056, 109.343],
                        zoom: 16,
                        maxZoom: 19
                    });

                    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        attribution: '&copy; OpenStreetMap & CartoDB'
                    }).addTo(map);

                    const drawnItems = new L.FeatureGroup();
                    map.addLayer(drawnItems);

                    // Kontrol gambar & edit
                    const drawControl = new L.Control.Draw({
                        edit: {
                            featureGroup: drawnItems,
                            remove: true
                        },
                        draw: {
                            polygon: {
                                allowIntersection: true,
                                showArea: true
                            },
                            polyline: false,
                            rectangle: false,
                            circle: false,
                            marker: false,
                            circlemarker: false
                        }
                    });
                    map.addControl(drawControl);

                    // Event: saat objek baru dibuat
                    map.on('draw:created', function(e) {
                        drawnItems.addLayer(e.layer);
                    });

                    // Event: saat objek di-edit
                    map.on('draw:edited', function(e) {
                        // diam saja, biar nggak ganggu logic lain
                    });

                    // Event: saat objek dihapus
                    map.on('draw:deleted', function(e) {
                        // diam juga, tetep bersih
                    });
                    // ===========================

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
