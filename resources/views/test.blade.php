@extends('layouts.app')

@section('body-class', 'bg-white')

@section('content')
    <div class="mx-auto max-w-6xl py-16 px-6 space-y-8">

        <!-- MAP -->
        <section class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
            <div id="map" class="lg:col-span-3 h-[500px] rounded-md border border-gray-300 shadow-md"></div>
        </section>

    </div>

    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
        integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="anonymous" />

    <!-- Leaflet Draw CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet-draw@1.0.4/dist/leaflet.draw.css" />

    <!-- Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <!-- Leaflet Draw JS -->
    <script src="https://unpkg.com/leaflet-draw@1.0.4/dist/leaflet.draw.js"></script>

    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const map = L.map('map').setView([-0.056, 109.343], 16);

            // Base map polos
            L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                attribution: '&copy; OpenStreetMap'
            }).addTo(map);

            // Layer untuk hasil gambar
            const drawnItems = new L.FeatureGroup();
            map.addLayer(drawnItems);

            // Control untuk gambar
            const drawControl = new L.Control.Draw({
                edit: {
                    featureGroup: drawnItems
                },
                draw: {
                    polygon: true,
                    polyline: true,
                    rectangle: true,
                    circle: true,
                    marker: true
                }
            });
            map.addControl(drawControl);

            // Saat user menggambar sesuatu
            map.on(L.Draw.Event.CREATED, function(e) {
                const layer = e.layer;
                drawnItems.addLayer(layer);
                console.log('Objek baru ditambahkan:', e.layerType);
            });

            // Titik posisi user (kalau ada izin)
            let userMarker = null;
            if (navigator.geolocation) {
                navigator.geolocation.watchPosition(pos => {
                    const {
                        latitude: lat,
                        longitude: lng
                    } = pos.coords;
                    if (!userMarker) {
                        const icon = L.divIcon({
                            html: `<div style="width:18px;height:18px;background:#2563eb;border:3px solid #fff;border-radius:50%;box-shadow:0 0 10px rgba(37,99,235,0.7)"></div>`
                        });
                        userMarker = L.marker([lat, lng], {
                            icon
                        }).addTo(map).bindTooltip('Posisi Saya');
                    } else {
                        userMarker.setLatLng([lat, lng]);
                    }
                }, err => console.warn('Gagal ambil lokasi:', err.message));
            }
        });
    </script>
@endsection
