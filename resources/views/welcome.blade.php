@extends('lapor.layouts.app')
@section('body-class', 'bg-white')
@section('content')

    <!-- Trik CSS untuk memaksa peta OpenStreetMap gratis menjadi Monokrom/Grayscale & Ambient Radial Glow -->
    <style>
        .leaflet-tile {
            filter: grayscale(100%) brightness(0.95) contrast(1.1) !important;
        }

        #map:focus {
            outline: none;
        }

        
        .welcome-ambient {
            position: relative;
            isolation: isolate;
            /* Menarik container ke atas & samping untuk menutup gap px-4 py-6 milik <main> */
            margin: -1.5rem -1rem 0 -1rem;
            padding: 1.5rem 1rem 0 1rem;
            overflow-x: clip;
        }

        .welcome-ambient::before {
            content: "";
            position: absolute;
            inset: 0;
            z-index: 1;
            pointer-events: none;
            background-repeat: no-repeat;
            background-image:
                radial-gradient(
                    ellipse 420px 260px at 32% 195px,
                    rgba(0, 122, 204, 0.22) 0%,
                    rgba(64, 169, 255, 0.10) 45%,
                    rgba(255, 255, 255, 0) 72%
                ),
                radial-gradient(
                    ellipse 420px 290px at 58% 280px,
                    rgba(64, 169, 255, 0.16) 0%,
                    rgba(125, 211, 255, 0.06) 50%,
                    rgba(255, 255, 255, 0) 75%
                );

                animation: ambient-move 5s ease-in-out infinite alternate;
            }

            @keyframes ambient-move {
                0% {
                    background-position: -12px -8px, 12px 8px;
                }
                100% {
                    background-position: 12px 8px, -12px -8px;
                }
            }

            /* Mobile dan tablet, maksimal 760px */
            @media (max-width: 760px) {
                .welcome-ambient::before {
                    background-image:
                        radial-gradient(
                            ellipse 340px 260px at 42% 240px,
                            rgba(0, 122, 204, 0.22) 0%,
                            rgba(64, 169, 255, 0.10) 45%,
                            rgba(255, 255, 255, 0) 75%
                        ),
                        radial-gradient(
                            ellipse 340px 280px at 58% 320px,
                            rgba(64, 169, 255, 0.15) 0%,
                            rgba(125, 211, 255, 0.06) 50%,
                            rgba(255, 255, 255, 0) 75%
                        );

                    animation-duration: 4s;
                }
            }


        *{
            /* outline: 1px solid black !important; */
        }
    </style>

<div class="welcome-ambient">
    <div class="relative z-10 mx-auto max-w-6xl py-8 px-6 space-y-16">
        <!-- HERO -->
        <section class="text-center pt-3 md:pt-2">
            <div
                class="inline-flex items-center justify-center px-4 py-1.5 border-2 border-neutral-400 rounded-full text-xs font-bold tracking-widest uppercase bg-neutral-100 text-black shadow-sm mb-6">
                WebGIS
            </div>
            <h1 class="text-3xl md:text-5xl font-black text-black uppercase tracking-tight leading-none">
                <br class="sm:hidden" /> Pelaporan <br class="sm:hidden" /> Fasilitas <br class="sm:hidden" /> Kampus
            </h1>
            <p class="mt-6 text-lg md:text-xl text-neutral-600 max-w-2xl mx-auto font-medium px-4">
                Sistem pelaporan kerusakan fasilitas kampus berbasis lokasi dengan validasi partisipatif.
            </p>
            <div class="mt-8 flex flex-wrap items-center justify-center gap-4 sm:gap-6 text-sm font-bold text-neutral-600">
                <div class="flex items-center gap-2"><span class="inline-block h-2.5 w-2.5 rounded-full bg-black"></span>
                    Real-time</div>
                <div class="flex items-center gap-2"><span class="inline-block h-2.5 w-2.5 rounded-full bg-black"></span>
                    Akurat</div>
                <div class="flex items-center gap-2"><span class="inline-block h-2.5 w-2.5 rounded-full bg-black"></span>
                    Terukur</div>
            </div>
        </section>

        <!-- CTA -->
        <section class="text-center pt-2">
            <a href="{{ route('lapor') }}"
                class="relative inline-flex items-center justify-center gap-2 px-10 md:px-14 py-4 md:py-5 border-2 border-neutral-800 bg-black text-white text-lg md:text-xl font-black uppercase tracking-wider rounded-xl shadow-[6px_6px_0_#9ca3af] hover:translate-x-[2px] hover:translate-y-[2px] hover:shadow-[3px_3px_0_#9ca3af] transition-all group">
                Buat Laporan
                <svg class="w-5 h-5 md:w-6 md:h-6 group-hover:scale-110 group-hover:translate-x-1 transition-all"
                    fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3">
                    </path>
                </svg>
                <span
                    class="absolute -top-4 -right-4 md:-top-5 md:-right-5 bg-white border-2 border-black px-3 py-1 text-[10px] md:text-xs font-black text-black rotate-6 shadow-[3px_3px_0_#9ca3af]">
                    LAPOR
                </span>
            </a>
        </section>

        <!-- HIGHLIGHT FITUR (monokrom, border tipis, shadow abu) -->
        <section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 pt-4">
            <div
                class="relative bg-white border-2 border-neutral-400 rounded-2xl p-6 text-left shadow-[4px_4px_0_#9ca3af] hover:translate-x-[2px] hover:translate-y-[2px] hover:shadow-[2px_2px_0_#9ca3af] transition-all flex flex-col items-start group">
                <div class="text-4xl group-hover:scale-110 transition-transform origin-bottom-left">📸</div>
                <h3 class="mt-4 font-black text-lg uppercase tracking-wide text-black">Foto + GPS</h3>
                <p class="mt-2 text-sm text-neutral-600 font-medium">Foto wajib. Lokasi otomatis. Bukti kuat.</p>
            </div>
            <div
                class="relative bg-white border-2 border-neutral-400 rounded-2xl p-6 text-left shadow-[4px_4px_0_#9ca3af] hover:translate-x-[2px] hover:translate-y-[2px] hover:shadow-[2px_2px_0_#9ca3af] transition-all flex flex-col items-start group">
                <div class="text-4xl group-hover:scale-110 transition-transform origin-bottom-left">📍</div>
                <h3 class="mt-4 font-black text-lg uppercase tracking-wide text-black">Area Kampus</h3>
                <p class="mt-2 text-sm text-neutral-600 font-medium">Filter geofence. Hanya dalam kampus.</p>
            </div>
            <div
                class="relative bg-white border-2 border-neutral-400 rounded-2xl p-6 text-left shadow-[4px_4px_0_#9ca3af] hover:translate-x-[2px] hover:translate-y-[2px] hover:shadow-[2px_2px_0_#9ca3af] transition-all flex flex-col items-start group">
                <div class="text-4xl group-hover:scale-110 transition-transform origin-bottom-left">✅</div>
                <h3 class="mt-4 font-black text-lg uppercase tracking-wide text-black">Validasi Publik</h3>
                <p class="mt-2 text-sm text-neutral-600 font-medium">Voting sederhana. Transparan.</p>
            </div>
            <div
                class="relative bg-white border-2 border-neutral-400 rounded-2xl p-6 text-left shadow-[4px_4px_0_#9ca3af] hover:translate-x-[2px] hover:translate-y-[2px] hover:shadow-[2px_2px_0_#9ca3af] transition-all flex flex-col items-start group">
                <div class="text-4xl group-hover:scale-110 transition-transform origin-bottom-left">🧾</div>
                <h3 class="mt-4 font-black text-lg uppercase tracking-wide text-black">Rekap & Ekspor</h3>
                <p class="mt-2 text-sm text-neutral-600 font-medium">Jejak penanganan. Ekspor PDF & CSV.</p>
            </div>
        </section>

        <!-- MAP + STATS (relative z-0 ditambahkan ke kontainer map) -->
        <section x-data="statSection" x-init="startCount()"
            class="grid grid-cols-1 lg:grid-cols-3 gap-6 lg:gap-8 items-start pt-4">
            <!-- Map -->
            <div class="lg:col-span-2 relative group rounded-2xl z-0">
                <!-- Map Container -->
                <div id="map"
                    class="w-full rounded-2xl border-2 border-neutral-400 shadow-[6px_6px_0_#9ca3af] overflow-hidden bg-neutral-100"
                    style="height: 540px;">
                </div>
                <!-- Optional decorative label on map -->
                <!-- <div
                    class="absolute top-4 right-4 z-[400] bg-white border-2 border-neutral-400 px-3 py-1.5 rounded-lg shadow-sm">
                    <span class="text-xs font-extrabold uppercase tracking-widest text-black flex items-center gap-2">
                        <span class="relative flex h-2.5 w-2.5">
                            <span
                                class="animate-ping absolute inline-flex h-full w-full rounded-full bg-black opacity-40"></span>
                            <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-black"></span>
                        </span>
                        Live Map
                    </span>
                </div> -->
            </div>

            <!-- Stats -->
            <div class="flex flex-col gap-4 lg:max-h-[540px] lg:overflow-y-auto lg:pr-2 custom-scrollbar">
                <style>
                    .custom-scrollbar::-webkit-scrollbar {
                        width: 6px;
                    }

                    .custom-scrollbar::-webkit-scrollbar-track {
                        background: transparent;
                    }

                    .custom-scrollbar::-webkit-scrollbar-thumb {
                        background-color: #d4d4d8;
                        border-radius: 10px;
                    }
                </style>
                <template x-for="item in stats" :key="item.label">
                    <div
                        class="bg-white border-2 border-neutral-400 rounded-xl p-4 sm:p-5 shadow-[4px_4px_0_#9ca3af] hover:-translate-y-[2px] hover:translate-x-[2px] hover:shadow-[2px_2px_0_#9ca3af] transition-all">
                        <div class="flex items-center justify-between">
                            <p class="text-xs font-bold tracking-widest uppercase text-neutral-600" x-text="item.label"></p>
                            <!-- <span
                                class="text-[9px] font-black uppercase tracking-wider px-2 py-0.5 border-2 border-neutral-300 rounded-md text-neutral-500">Live</span> -->
                        </div>
                        <p class="text-3xl font-black mt-2 text-black" x-text="item.display"></p>
                        <div
                            class="mt-4 h-2.5 w-full bg-neutral-100 border-2 border-neutral-200 rounded-full overflow-hidden">
                            <div class="h-full bg-black rounded-full transition-all duration-1000"
                                :style="`width:${item.progress}%`"></div>
                        </div>
                    </div>
                </template>
            </div>
        </section>

        <!-- LEGEND -->
        <section
            class="flex flex-wrap justify-center gap-6 text-sm font-semibold text-neutral-700 bg-neutral-100 py-3 px-6 rounded-full border-2 border-neutral-300 mx-auto w-fit">
            <div class="flex items-center gap-2">
                <span class="inline-block shadow-sm"
                    style="width:14px;height:14px;border-radius:50%;background:#22c55e;border:2px solid #fff"></span> Valid
            </div>
            <div class="flex items-center gap-2">
                <span class="inline-block shadow-sm"
                    style="width:14px;height:14px;border-radius:50%;background:#f59e0b;border:2px solid #fff"></span>
                Pending
            </div>
            <div class="flex items-center gap-2">
                <span class="inline-block shadow-sm"
                    style="width:12px;height:12px;background:#3b82f6;transform:rotate(45deg);border:2px solid #fff"></span>
                Proses
            </div>
            <div class="flex items-center gap-2">
                <span class="inline-block align-middle shadow-sm"
                    style="width:14px;height:14px;background:
                linear-gradient(45deg,transparent 45%,#ef4444 45%,#ef4444 55%,transparent 55%),
                linear-gradient(-45deg,transparent 45%,#ef4444 45%,#ef4444 55%,transparent 55%);
                border:2px solid #fff;background-color:#fee2e2"></span>
                Ditolak
            </div>
        </section>

        <!-- FOOTER MINI -->
        <footer class="pt-8 pb-4 border-t-2 border-neutral-200 text-xs text-neutral-500 font-medium">
            <div class="flex flex-col sm:flex-row items-center justify-between gap-4 text-center sm:text-left">
                <div class="max-w-xl">&copy; {{ date('Y') }} WebGIS Pelaporan Kerusakan Fasilitas Kampus. <br
                        class="sm:hidden" />Berbasis Location-Based Services (LBS) dengan validasi partisipatif.</div>
                <div class="flex items-center gap-4 text-neutral-600 font-bold">
                    <a href="{{ route('lapor') }}"
                        class="hover:text-black transition-colors underline underline-offset-4 decoration-2 decoration-neutral-300 hover:decoration-black">Lapor</a>
                    <a href="#"
                        class="hover:text-black transition-colors underline underline-offset-4 decoration-2 decoration-neutral-300 hover:decoration-black">Validasi</a>
                    <a href="#"
                        class="hover:text-black transition-colors underline underline-offset-4 decoration-2 decoration-neutral-300 hover:decoration-black">Beranda</a>
                </div>
            </div>
        </footer>
    </div>
    </div>

    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
        integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="anonymous" />
    <!-- Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <!-- Inisialisasi Map + Alpine (MONOKROM) -->
    <script>
        document.addEventListener("DOMContentLoaded", function() {
            const map = L.map('map', {
                zoomControl: true,
                minZoom: 15,
                maxZoom: 24, // Buka batas zoom sedalam mungkin
                maxBounds: [
                    [-0.075, 109.320], // barat daya
                    [-0.040, 109.360]  // timur laut
                ],
                maxBoundsViscosity: 0.8
            }).setView([-0.056, 109.343], 16);

            // tileLayer diganti ke OpenStreetMap Standard (Gratis & Stabil)
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 24, // Sama dengan maxZoom pada map
                maxNativeZoom: 19, // PENTING: Leaflet akan men-stretch gambar dari level 19 untuk level 20, 21, dst. jadi tidak blank
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
            }).addTo(map);

            const reports = @json($mappedReports);

            const shapeHtml = (shape) => {
                if (shape === 'dot-solid') {
                    return `<div style="width:16px;height:16px;border-radius:50%;background:#22c55e;border:2px solid #fff;box-shadow:0 0 4px rgba(0,0,0,0.35)"></div>`;
                }
                if (shape === 'dot-outline') {
                    return `<div style="width:16px;height:16px;border-radius:50%;background:#f59e0b;border:2px solid #fff;box-shadow:0 0 4px rgba(0,0,0,0.25)"></div>`;
                }
                if (shape === 'diamond') {
                    return `<div style="width:14px;height:14px;background:#3b82f6;transform:rotate(45deg);border:2px solid #fff;box-shadow:0 0 4px rgba(0,0,0,0.25)"></div>`;
                }
                return `<div style="width:16px;height:16px;background:
                    linear-gradient(45deg,transparent 45%,#ef4444 45%,#ef4444 55%,transparent 55%),
                    linear-gradient(-45deg,transparent 45%,#ef4444 45%,#ef4444 55%,transparent 55%);
                    border:2px solid #fff;background-color:#fee2e2;box-shadow:0 0 3px rgba(0,0,0,0.15)"></div>`;
            };

            reports.forEach(r => {
                const icon = L.divIcon({
                    className: "custom-marker",
                    html: shapeHtml(r.shape)
                });
                const m = L.marker([r.lat, r.lng], {
                    icon
                }).addTo(map);
                m.bindTooltip(`<b>${r.status}</b>`, {
                    direction: 'top'
                });
            });

            // Posisi user (ring abu)
            let userMarker = null;
            if (navigator.geolocation) {
                navigator.geolocation.watchPosition(pos => {
                    const {
                        latitude: lat,
                        longitude: lng
                    } = pos.coords;
                    const icon = L.divIcon({
                        html: `<div style="width:18px;height:18px;border-radius:50%;
                           background:#fff;border:3px solid #9ca3af;box-shadow:0 0 6px rgba(0,0,0,0.25)"></div>`
                    });
                    if (!userMarker) {
                        userMarker = L.marker([lat, lng], {
                            icon
                        }).addTo(map).bindTooltip('Posisi Saya');
                    } else {
                        userMarker.setLatLng([lat, lng]);
                    }
                }, err => console.warn('Gagal ambil lokasi:', err.message), {
                    enableHighAccuracy: true
                });
            }
        });

        // Alpine: stats monokrom
        document.addEventListener('alpine:init', () => {
            Alpine.data('statSection', () => ({
                stats: @json($stats),
                startCount() {
                    this.stats.forEach(item => {
                        let start = 0,
                            step = Math.max(1, Math.ceil(item.value / 60));
                        const t = setInterval(() => {
                            start += step;
                            if (start >= item.value) {
                                item.display = item.value.toLocaleString();
                                clearInterval(t);
                            } else {
                                item.display = start.toLocaleString();
                            }
                        }, 20);
                    });
                }
            }))
        });
    </script>
@endsection
