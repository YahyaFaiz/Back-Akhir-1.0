@extends('lapor.layouts.app')
@section('body-class', 'bg-white')
@section('content')

    <!-- CSS Peta Monokrom/Grayscale & Ambient Radial Glow -->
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
                    ellipse 420px 240px at 26% 120px,
                    rgba(0, 122, 204, 0.28) 0%,
                    rgba(64, 169, 255, 0.14) 45%,
                    rgba(255, 255, 255, 0) 72%
                ),
                radial-gradient(
                    ellipse 420px 260px at 72% 180px,
                    rgba(64, 169, 255, 0.22) 0%,
                    rgba(125, 211, 255, 0.08) 50%,
                    rgba(255, 255, 255, 0) 75%
                );
            animation: ambient-move 6s ease-in-out infinite alternate;
        }

        @keyframes ambient-move {
            0% {
                background-position: -10px -6px, 10px 6px;
            }
            100% {
                background-position: 10px 6px, -10px -6px;
            }
        }

        @media (max-width: 760px) {
            .welcome-ambient::before {
                background-image:
                    radial-gradient(
                        ellipse 320px 220px at 38% 120px,
                        rgba(0, 122, 204, 0.28) 0%,
                        rgba(64, 169, 255, 0.14) 45%,
                        rgba(255, 255, 255, 0) 75%
                    ),
                    radial-gradient(
                        ellipse 300px 220px at 66% 200px,
                        rgba(64, 169, 255, 0.20) 0%,
                        rgba(125, 211, 255, 0.08) 50%,
                        rgba(255, 255, 255, 0) 75%
                    );
                animation-duration: 5s;
            }
        }

        .no-scrollbar::-webkit-scrollbar {
            display: none;
        }
        .no-scrollbar {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
    </style>

<div class="welcome-ambient">
    <div class="relative z-10 mx-auto max-w-7xl py-3 sm:py-4 sm:px-6 lg:px-8 flex flex-col gap-3.5 sm:gap-5">

        <!-- HERO + CTA RINGKAS (Efektif langsung above-the-fold) -->
        <section class="flex flex-col sm:flex-row sm:items-end justify-between gap-3.5 sm:gap-6 pt-0.5 sm:pt-1">
            <div class="min-w-0">
                <div class="inline-flex items-center gap-1.5 px-2.5 py-0.5 border-2 border-neutral-900 rounded-sm text-[10px] sm:text-[11px] font-black tracking-widest uppercase bg-neutral-100 text-neutral-900 mb-2 sm:mb-1.5">
                    <span class="w-1.5 h-1.5 rounded-full bg-neutral-900 sm:hidden"></span>
                    <span>WebGIS</span>
                </div>
                <h1 class="text-[26px] leading-[1.1] sm:text-3xl font-black text-neutral-900 uppercase tracking-tight sm:leading-tight">
                    Pelaporan Fasilitas Kampus
                </h1>
                <p class="mt-1.5 sm:mt-1 text-xs sm:text-sm text-neutral-600 font-medium leading-relaxed sm:leading-normal max-w-xl">
                    Pantau kondisi fasilitas berbasis lokasi dan kirim laporan kerusakan dengan validasi partisipatif.
                </p>
            </div>

            <div class="grid grid-cols-12 sm:flex items-center gap-2.5 shrink-0">
                <a href="{{ route('validasi') }}"
                    class="col-span-5 sm:flex-initial inline-flex items-center justify-center min-h-[44px] sm:min-h-0 px-3 sm:px-4 py-2.5 sm:py-3 border-2 border-neutral-400 bg-white text-neutral-900 text-xs sm:text-sm font-extrabold uppercase tracking-wider rounded-md shadow-[3px_3px_0_#9ca3af] hover:border-neutral-900 hover:bg-neutral-50 hover:translate-x-[1px] hover:translate-y-[1px] hover:shadow-[2px_2px_0_#9ca3af] transition-all whitespace-nowrap">
                    Validasi
                </a>
                <a href="{{ route('lapor') }}"
                    class="col-span-7 sm:flex-initial inline-flex items-center justify-center gap-2 min-h-[44px] sm:min-h-0 px-4 sm:px-6 py-2.5 sm:py-3 border-2 border-neutral-900 bg-neutral-900 text-white text-xs sm:text-sm font-black uppercase tracking-wider rounded-md shadow-[4px_4px_0_#9ca3af] hover:bg-neutral-800 hover:translate-x-[2px] hover:translate-y-[2px] hover:shadow-[2px_2px_0_#9ca3af] transition-all whitespace-nowrap group">
                    <span>Buat Laporan</span>
                    <svg class="w-4 h-4 group-hover:translate-x-0.5 transition-transform shrink-0"
                        fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                    </svg>
                </a>
            </div>
        </section>

        <!-- STATISTIK RINGKAS (4 Kolom Padat) -->
        <section x-data="statSection" x-init="startCount()" class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-4">
            <template x-for="item in stats" :key="item.label">
                <div class="bg-white border-2 border-neutral-400 rounded-md px-3 py-2.5 sm:px-4 sm:py-3.5 shadow-[4px_4px_0_#9ca3af]">
                    <div class="flex flex-col-reverse sm:flex-row sm:items-baseline sm:justify-between gap-0.5 sm:gap-2">
                        <p class="text-[10px] sm:text-[11px] font-extrabold tracking-wider uppercase text-neutral-600 leading-tight sm:truncate" x-text="item.label"></p>
                        <p class="text-2xl sm:text-2xl font-black text-neutral-900 leading-none tabular-nums" x-text="item.display"></p>
                    </div>
                    <div class="mt-2 h-1.5 w-full bg-neutral-100 rounded-sm overflow-hidden">
                        <div class="h-full bg-neutral-900 rounded-sm transition-all duration-1000"
                            :style="`width:${item.progress}%`"></div>
                    </div>
                </div>
            </template>
        </section>

        <!-- PETA UTAMA + FILTER STATUS TERPADU -->
        <section class="bg-white border-2 border-neutral-400 rounded-md shadow-[4px_4px_0_#9ca3af] overflow-hidden relative z-0">
            <!-- Petunjuk Filter Khusus Mobile -->
            <div class="flex sm:hidden items-center justify-between bg-neutral-100 border-b border-neutral-200 px-3 py-1.5">
                <span class="text-[10px] font-black uppercase tracking-widest text-neutral-700">Filter Status Peta</span>
                <span class="text-[10px] font-bold text-neutral-500">Geser &rarr;</span>
            </div>

            <!-- Header Filter Status Terintegrasi di Atas Peta -->
            <div x-data="welcomeMapFilter()"
                class="flex flex-nowrap sm:flex-wrap items-center gap-1.5 sm:gap-2 overflow-x-auto no-scrollbar snap-x snap-mandatory sm:snap-none bg-neutral-50 border-b-2 border-neutral-200 px-3 sm:px-4 py-2.5">
                <button type="button" @click="resetAll()"
                    :aria-pressed="isAllActive().toString()"
                    :class="isAllActive()
                        ? 'bg-neutral-900 text-white border-neutral-900 shadow-[2px_2px_0_#9ca3af]'
                        : 'bg-white text-neutral-600 border-neutral-300 hover:border-neutral-900 hover:text-neutral-900'"
                    class="snap-start shrink-0 inline-flex items-center gap-1 px-2.5 py-1.5 sm:py-1 rounded-sm border-2 text-[11px] font-extrabold uppercase tracking-wider transition-all cursor-pointer">
                    <span>Semua</span>
                </button>

                <!-- Menunggu -->
                <button type="button" @click="toggleStatus('Menunggu')"
                    :aria-pressed="isActive('Menunggu').toString()"
                    :class="isActive('Menunggu')
                        ? 'bg-amber-50 text-amber-800 border-amber-400 shadow-[2px_2px_0_#171717]'
                        : 'bg-white text-neutral-400 border-neutral-300 opacity-60 hover:opacity-90'"
                    class="snap-start shrink-0 inline-flex items-center gap-1.5 px-2.5 py-1.5 sm:py-1 rounded-sm border-2 text-[11px] font-extrabold uppercase tracking-wider transition-all cursor-pointer">
                    <span class="w-2.5 h-2.5 rounded-sm bg-amber-400 border border-neutral-900"></span>
                    <span>Menunggu</span>
                    <span class="text-[10px] font-black" x-text="isActive('Menunggu') ? '✓' : '○'"></span>
                </button>

                <!-- Voting -->
                <button type="button" @click="toggleStatus('Voting')"
                    :aria-pressed="isActive('Voting').toString()"
                    :class="isActive('Voting')
                        ? 'bg-blue-50 text-blue-700 border-blue-400 shadow-[2px_2px_0_#171717]'
                        : 'bg-white text-neutral-400 border-neutral-300 opacity-60 hover:opacity-90'"
                    class="snap-start shrink-0 inline-flex items-center gap-1.5 px-2.5 py-1.5 sm:py-1 rounded-sm border-2 text-[11px] font-extrabold uppercase tracking-wider transition-all cursor-pointer">
                    <span class="w-2.5 h-2.5 rounded-sm bg-blue-500 border border-neutral-900"></span>
                    <span>Voting</span>
                    <span class="text-[10px] font-black" x-text="isActive('Voting') ? '✓' : '○'"></span>
                </button>

                <!-- Perbaikan -->
                <button type="button" @click="toggleStatus('Perbaikan')"
                    :aria-pressed="isActive('Perbaikan').toString()"
                    :class="isActive('Perbaikan')
                        ? 'bg-indigo-50 text-indigo-700 border-indigo-400 shadow-[2px_2px_0_#171717]'
                        : 'bg-white text-neutral-400 border-neutral-300 opacity-60 hover:opacity-90'"
                    class="snap-start shrink-0 inline-flex items-center gap-1.5 px-2.5 py-1.5 sm:py-1 rounded-sm border-2 text-[11px] font-extrabold uppercase tracking-wider transition-all cursor-pointer">
                    <span class="w-2.5 h-2.5 rounded-sm bg-indigo-500 border border-neutral-900"></span>
                    <span>Perbaikan</span>
                    <span class="text-[10px] font-black" x-text="isActive('Perbaikan') ? '✓' : '○'"></span>
                </button>

                <!-- Selesai -->
                <button type="button" @click="toggleStatus('Selesai')"
                    :aria-pressed="isActive('Selesai').toString()"
                    :class="isActive('Selesai')
                        ? 'bg-emerald-50 text-emerald-700 border-emerald-400 shadow-[2px_2px_0_#171717]'
                        : 'bg-white text-neutral-400 border-neutral-300 opacity-60 hover:opacity-90'"
                    class="snap-start shrink-0 inline-flex items-center gap-1.5 px-2.5 py-1.5 sm:py-1 rounded-sm border-2 text-[11px] font-extrabold uppercase tracking-wider transition-all cursor-pointer">
                    <span class="w-2.5 h-2.5 rounded-sm bg-emerald-500 border border-neutral-900"></span>
                    <span>Selesai</span>
                    <span class="text-[10px] font-black" x-text="isActive('Selesai') ? '✓' : '○'"></span>
                </button>

                <!-- Ditolak -->
                <button type="button" @click="toggleStatus('Ditolak')"
                    :aria-pressed="isActive('Ditolak').toString()"
                    :class="isActive('Ditolak')
                        ? 'bg-red-50 text-red-700 border-red-400 shadow-[2px_2px_0_#171717]'
                        : 'bg-white text-neutral-400 border-neutral-300 opacity-60 hover:opacity-90'"
                    class="snap-start shrink-0 inline-flex items-center gap-1.5 px-2.5 py-1.5 sm:py-1 rounded-sm border-2 text-[11px] font-extrabold uppercase tracking-wider transition-all cursor-pointer">
                    <span class="w-2.5 h-2.5 rounded-sm bg-red-500 border border-neutral-900"></span>
                    <span>Ditolak</span>
                    <span class="text-[10px] font-black" x-text="isActive('Ditolak') ? '✓' : '○'"></span>
                </button>
            </div>

            <!-- Kontainer Peta -->
            <div id="map" class="w-full h-[340px] sm:h-[420px] lg:h-[540px] bg-neutral-100"></div>
        </section>

        <!-- ALUR / FITUR RINGKAS (1 Baris Minimalis) -->
        <section class="flex flex-col gap-2 sm:block">
            <h2 class="sm:hidden text-[11px] font-black uppercase tracking-widest text-neutral-700">Alur &amp; Fitur Utama</h2>
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-4">
                <div class="bg-white border-2 border-neutral-400 rounded-md p-3 flex flex-col items-start sm:flex-row sm:items-center gap-2 sm:gap-2.5 shadow-[4px_4px_0_#9ca3af]">
                    <div class="w-8 h-8 shrink-0 rounded-sm border-2 border-neutral-900 bg-neutral-100 text-neutral-900 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <h3 class="font-black text-xs uppercase tracking-wide text-neutral-900 leading-tight">Foto + GPS</h3>
                        <p class="text-[11px] text-neutral-600 font-medium leading-snug sm:truncate">Lokasi otomatis</p>
                    </div>
                </div>

                <div class="bg-white border-2 border-neutral-400 rounded-md p-3 flex flex-col items-start sm:flex-row sm:items-center gap-2 sm:gap-2.5 shadow-[4px_4px_0_#9ca3af]">
                    <div class="w-8 h-8 shrink-0 rounded-sm border-2 border-neutral-900 bg-neutral-100 text-neutral-900 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <h3 class="font-black text-xs uppercase tracking-wide text-neutral-900 leading-tight">Geofence</h3>
                        <p class="text-[11px] text-neutral-600 font-medium leading-snug sm:truncate">Area dalam kampus</p>
                    </div>
                </div>

                <div class="bg-white border-2 border-neutral-400 rounded-md p-3 flex flex-col items-start sm:flex-row sm:items-center gap-2 sm:gap-2.5 shadow-[4px_4px_0_#9ca3af]">
                    <div class="w-8 h-8 shrink-0 rounded-sm border-2 border-neutral-900 bg-neutral-100 text-neutral-900 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <h3 class="font-black text-xs uppercase tracking-wide text-neutral-900 leading-tight">Validasi</h3>
                        <p class="text-[11px] text-neutral-600 font-medium leading-snug sm:truncate">Voting radius warga</p>
                    </div>
                </div>

                <div class="bg-white border-2 border-neutral-400 rounded-md p-3 flex flex-col items-start sm:flex-row sm:items-center gap-2 sm:gap-2.5 shadow-[4px_4px_0_#9ca3af]">
                    <div class="w-8 h-8 shrink-0 rounded-sm border-2 border-neutral-900 bg-neutral-100 text-neutral-900 flex items-center justify-center">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <h3 class="font-black text-xs uppercase tracking-wide text-neutral-900 leading-tight">Rekap &amp; SPK</h3>
                        <p class="text-[11px] text-neutral-600 font-medium leading-snug sm:truncate">Jejak penanganan</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- FOOTER MINI -->
        <footer class="pt-4 pb-5 sm:pb-2 border-t-2 border-neutral-200 text-xs text-neutral-500 font-medium">
            <div class="flex flex-col sm:flex-row items-center justify-between gap-2 text-center sm:text-left">
                <span>&copy; {{ date('Y') }} WebGIS Pelaporan Fasilitas Kampus.</span>
                <div class="flex items-center gap-4 text-neutral-600 font-bold">
                    <a href="{{ route('lapor') }}"
                        class="hover:text-black transition-colors underline underline-offset-4 decoration-2 decoration-neutral-300 hover:decoration-black">Lapor</a>
                    <a href="{{ route('validasi') }}"
                        class="hover:text-black transition-colors underline underline-offset-4 decoration-2 decoration-neutral-300 hover:decoration-black">Validasi</a>
                    <a href="{{ route('home') }}"
                        class="hover:text-black transition-colors underline underline-offset-4 decoration-2 decoration-neutral-300 hover:decoration-black">Beranda</a>
                </div>
            </div>
        </footer>
    </div>
</div>

    <!-- Inisialisasi Map + Alpine (MONOKROM) -->
    <script>
        const ALL_WELCOME_STATUSES = ['Menunggu', 'Voting', 'Perbaikan', 'Selesai', 'Ditolak'];

        function welcomeMapFilter() {
            return {
                activeStatuses: [...ALL_WELCOME_STATUSES],
                isActive(status) {
                    return this.activeStatuses.includes(status);
                },
                isAllActive() {
                    return this.activeStatuses.length === ALL_WELCOME_STATUSES.length;
                },
                resetAll() {
                    this.activeStatuses = [...ALL_WELCOME_STATUSES];
                    window.dispatchEvent(new CustomEvent('welcome-filter-status', {
                        detail: [...this.activeStatuses]
                    }));
                },
                toggleStatus(status) {
                    if (this.isAllActive()) {
                        this.activeStatuses = [status];
                    } else if (this.isActive(status)) {
                        if (this.activeStatuses.length === 1) {
                            this.activeStatuses = [...ALL_WELCOME_STATUSES];
                        } else {
                            this.activeStatuses = this.activeStatuses.filter(s => s !== status);
                        }
                    } else {
                        this.activeStatuses.push(status);
                    }

                    window.dispatchEvent(new CustomEvent('welcome-filter-status', {
                        detail: [...this.activeStatuses]
                    }));
                }
            };
        }

        document.addEventListener("DOMContentLoaded", function() {
            const map = L.map('map', {
                zoomControl: true,
                minZoom: 13,
                maxZoom: 24,
                maxBounds: [
                    [-0.085, 109.305],
                    [-0.015, 109.375]
                ],
                maxBoundsViscosity: 0.8
            }).setView([-0.047, 109.343], 13);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 24,
                maxNativeZoom: 19,
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
            }).addTo(map);

            const reports = @json($mappedReports);

            const escapeHtml = (str) => {
                if (str === null || str === undefined) return '';
                return String(str)
                    .replace(/&/g, '&amp;')
                    .replace(/</g, '&lt;')
                    .replace(/>/g, '&gt;')
                    .replace(/"/g, '&quot;')
                    .replace(/'/g, '&#039;');
            };

            const statusBadgeClass = (status) => {
                if (status === 'Menunggu') return 'background:#fffbeb;color:#92400e;border:1.5px solid #fcd34d;';
                if (status === 'Voting') return 'background:#eff6ff;color:#1d4ed8;border:1.5px solid #bfdbfe;';
                if (status === 'Perbaikan') return 'background:#eef2ff;color:#4338ca;border:1.5px solid #c7d2fe;';
                if (status === 'Selesai') return 'background:#ecfdf5;color:#047857;border:1.5px solid #a7f3d0;';
                return 'background:#fef2f2;color:#b91c1c;border:1.5px solid #fecaca;';
            };

            const statusMarkerHtml = (status) => {
                if (status === 'Selesai') {
                    return `<div style="width:22px;height:22px;border-radius:6px;background:#10b981;border:2px solid #171717;box-shadow:2px 2px 0 #171717;display:flex;align-items:center;justify-content:center;color:#fff">
                        <svg style="width:12px;height:12px" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                    </div>`;
                }
                if (status === 'Voting') {
                    return `<div style="width:22px;height:22px;border-radius:6px;background:#3b82f6;border:2px solid #171717;box-shadow:2px 2px 0 #171717;display:flex;align-items:center;justify-content:center;color:#fff">
                        <svg style="width:12px;height:12px" fill="none" stroke="currentColor" stroke-width="2.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M14 9V5a3 3 0 00-3-3l-4 9v11h11.28a2 2 0 002-1.7l1.38-9a2 2 0 00-2-2.3zM7 22H4a2 2 0 01-2-2v-7a2 2 0 012-2h3"/></svg>
                    </div>`;
                }
                if (status === 'Perbaikan') {
                    return `<div style="width:22px;height:22px;border-radius:6px;background:#6366f1;border:2px solid #171717;box-shadow:2px 2px 0 #171717;display:flex;align-items:center;justify-content:center;color:#fff">
                        <svg style="width:12px;height:12px" fill="none" stroke="currentColor" stroke-width="2.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    </div>`;
                }
                if (status === 'Menunggu') {
                    return `<div style="width:22px;height:22px;border-radius:6px;background:#fbbf24;border:2px solid #171717;box-shadow:2px 2px 0 #171717;display:flex;align-items:center;justify-content:center;color:#171717">
                        <svg style="width:12px;height:12px" fill="none" stroke="currentColor" stroke-width="2.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>`;
                }
                return `<div style="width:22px;height:22px;border-radius:6px;background:#ef4444;border:2px solid #171717;box-shadow:2px 2px 0 #171717;display:flex;align-items:center;justify-content:center;color:#fff">
                    <svg style="width:12px;height:12px" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </div>`;
            };

            const buildPopupHtml = (r) => {
                const judul = escapeHtml(r.judul || 'Laporan Fasilitas');
                const status = escapeHtml(r.status || 'Menunggu');
                const kodeHtml = r.kode
                    ? `<span style="font-family:ui-monospace,monospace;font-size:10px;font-weight:800;padding:2px 6px;border-radius:4px;background:#171717;color:#fff;">${escapeHtml(r.kode)}</span>`
                    : '';
                const lokasiHtml = r.lokasi_fisik
                    ? `<div style="font-size:11px;color:#404040;margin-top:4px;"><b>Lokasi:</b> ${escapeHtml(r.lokasi_fisik)}</div>`
                    : '';
                const kategoriText = r.kategori
                    ? (r.detail_kategori ? `${r.kategori} (${r.detail_kategori})` : r.kategori)
                    : '';
                const kategoriHtml = kategoriText
                    ? `<div style="font-size:11px;color:#525252;margin-top:2px;"><b>Kategori:</b> ${escapeHtml(kategoriText)}</div>`
                    : '';
                const effSeverity = (r.effective_severity_level || r.severity_level || 'ringan').toLowerCase();
                const effLabel = escapeHtml(r.effective_severity_label || r.severity_label || 'Ringan');
                const sevStyle = effSeverity === 'darurat'
                    ? 'background:#fee2e2;color:#991b1b;border:1px solid #f87171;'
                    : (effSeverity === 'sedang'
                        ? 'background:#fef3c7;color:#92400e;border:1px solid #fbbf24;'
                        : 'background:#d1fae5;color:#065f46;border:1px solid #34d399;');
                const sevSourceText = r.is_severity_verified ? 'Verifikasi Admin' : 'Laporan Awal';
                const severityHtml = `<div style="margin-top:4px;"><span style="display:inline-block;font-size:10px;font-weight:800;padding:1px 6px;border-radius:4px;${sevStyle}">Dampak: ${effLabel} (${sevSourceText})</span></div>`;
                const waktuHtml = r.waktu
                    ? `<div style="font-size:10px;color:#737373;margin-top:4px;font-weight:600;">${escapeHtml(r.waktu)}</div>`
                    : '';

                return `
                    <div style="min-width:190px;max-width:240px;font-family:'Instrument Sans',sans-serif;color:#171717;padding:2px 0;">
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:6px;margin-bottom:6px;flex-wrap:wrap;">
                            ${kodeHtml}
                            <span style="font-size:10px;font-weight:800;text-transform:uppercase;letter-spacing:0.05em;padding:2px 6px;border-radius:4px;${statusBadgeClass(r.status)}">${status}</span>
                        </div>
                        <div style="font-size:12px;font-weight:900;line-height:1.35;color:#171717;">${judul}</div>
                        ${severityHtml}
                        ${lokasiHtml}
                        ${kategoriHtml}
                        ${waktuHtml}
                    </div>
                `;
            };

            const createClusterIcon = (cluster) => {
                const count = cluster.getChildCount ? cluster.getChildCount() : 0;
                return L.divIcon({
                    className: 'welcome-cluster-marker',
                    html: `<div style="width:32px;height:32px;border-radius:8px;background:#171717;color:#fff;border:2px solid #fff;outline:2px solid #171717;box-shadow:3px 3px 0 #9ca3af;display:flex;align-items:center;justify-content:center;font-family:ui-monospace,monospace;font-size:12px;font-weight:900;">${count}</div>`,
                    iconSize: [32, 32],
                    iconAnchor: [16, 16]
                });
            };

            const markerLayerGroup = typeof L.markerClusterGroup === 'function'
                ? L.markerClusterGroup({
                    showCoverageOnHover: false,
                    zoomToBoundsOnClick: true,
                    spiderfyOnMaxZoom: true,
                    spiderfyDistanceMultiplier: 1.5,
                    maxClusterRadius: 40,
                    iconCreateFunction: createClusterIcon
                })
                : L.layerGroup();

            map.addLayer(markerLayerGroup);

            const allMarkers = [];
            reports.forEach(r => {
                if (r.lat === null || r.lng === null || isNaN(Number(r.lat)) || isNaN(Number(r.lng))) return;
                const icon = L.divIcon({
                    className: "custom-marker",
                    html: statusMarkerHtml(r.status),
                    iconSize: [22, 22],
                    iconAnchor: [11, 11],
                    popupAnchor: [0, -11]
                });
                const m = L.marker([Number(r.lat), Number(r.lng)], {
                    icon
                });
                m._reportStatus = r.status;
                m.bindTooltip(`<b>${escapeHtml(r.judul || r.status)}</b> (${escapeHtml(r.status)})`, {
                    direction: 'top'
                });
                m.bindPopup(buildPopupHtml(r));
                allMarkers.push(m);
            });

            const renderFilteredMarkers = (activeStatuses) => {
                const allowed = new Set(activeStatuses);
                markerLayerGroup.clearLayers();
                allMarkers.forEach(marker => {
                    if (allowed.has(marker._reportStatus)) {
                        markerLayerGroup.addLayer(marker);
                    }
                });
            };

            renderFilteredMarkers(ALL_WELCOME_STATUSES);

            window.addEventListener('welcome-filter-status', (e) => {
                const statuses = Array.isArray(e.detail) ? e.detail : ALL_WELCOME_STATUSES;
                renderFilteredMarkers(statuses);
            });

            // Posisi user (ring abu)
            let userMarker = null;
            if (navigator.geolocation) {
                navigator.geolocation.watchPosition(pos => {
                    const { latitude: lat, longitude: lng } = pos.coords;
                    const icon = L.divIcon({
                        html: `<div style="width:18px;height:18px;border-radius:50%;
                           background:#fff;border:3px solid #9ca3af;box-shadow:0 0 6px rgba(0,0,0,0.25)"></div>`
                    });
                    if (!userMarker) {
                        userMarker = L.marker([lat, lng], { icon }).addTo(map).bindTooltip('Posisi Saya');
                    } else {
                        userMarker.setLatLng([lat, lng]);
                    }
                }, err => console.warn('Gagal ambil lokasi:', err.message), {
                    enableHighAccuracy: true
                });
            }
        });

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
            }));
        });
    </script>
@endsection
