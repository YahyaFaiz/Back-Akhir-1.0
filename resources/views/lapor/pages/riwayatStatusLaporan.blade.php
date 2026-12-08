@extends('lapor.layouts.app')
@section('body-class', 'bg-white')
@section('content')

<script>
    function riwayatManager() {
        return {
            reports: @json($reports ?? []),
            initialSelectedId: @json($selectedReportId ?? null),
            filterStatus: 'Semua',
            searchQuery: '',
            modalOpen: false,
            selected: null,
            mapInstance: null,
            sheetStartY: null,
            sheetDragY: 0,

            init() {
                this.$watch('modalOpen', (isOpen) => {
                    document.body.classList.toggle('overflow-hidden', Boolean(isOpen));
                    if (!isOpen) {
                        this.sheetStartY = null;
                        this.sheetDragY = 0;
                    }
                });

                window.addEventListener('pageshow', () => {
                    if (!this.modalOpen) {
                        document.body.classList.remove('overflow-hidden');
                    }
                });

                if (this.initialSelectedId !== null) {
                    const target = this.reports.find(r => Number(r.id) === Number(this.initialSelectedId));
                    if (target) {
                        this.openModal(target);
                    }
                }
            },

            get filteredReports() {
                const q = this.searchQuery.trim().toLowerCase();
                return this.reports.filter(r => {
                    const matchesFilter = this.filterStatus === 'Semua' || r.status === this.filterStatus;
                    const matchesSearch = !q ||
                        (r.kode && r.kode.toLowerCase().includes(q)) ||
                        String(r.id).includes(q) ||
                        (r.judul && r.judul.toLowerCase().includes(q)) ||
                        (r.kategori && r.kategori.toLowerCase().includes(q)) ||
                        (r.lokasi && r.lokasi.toLowerCase().includes(q));
                    return matchesFilter && matchesSearch;
                });
            },

            countStatus(status) {
                return this.reports.filter(r => r.status === status).length;
            },

            tagClass(status) {
                return {
                    'Menunggu': 'bg-amber-50 text-amber-800 border-amber-300',
                    'Voting': 'bg-blue-50 text-blue-700 border-blue-200',
                    'Perbaikan': 'bg-indigo-50 text-indigo-700 border-indigo-200',
                    'Selesai': 'bg-emerald-50 text-emerald-700 border-emerald-200',
                    'Ditolak': 'bg-red-50 text-red-700 border-red-200'
                }[status] || 'bg-neutral-100 text-neutral-800 border-neutral-300';
            },

            tagIcon(status) {
                return {
                    'Menunggu': '🔔',
                    'Voting': '🔵',
                    'Perbaikan': '🛠️',
                    'Selesai': '✅',
                    'Ditolak': '❌'
                }[status] || '📌';
            },

            normalizeSeverity(level) {
                const v = String(level || 'ringan').toLowerCase().trim();
                return ['ringan', 'sedang', 'darurat'].includes(v) ? v : 'ringan';
            },

            severityClass(level) {
                const norm = this.normalizeSeverity(level);
                return {
                    'ringan': 'bg-emerald-50 text-emerald-800 border-emerald-400',
                    'sedang': 'bg-amber-50 text-amber-900 border-amber-400',
                    'darurat': 'bg-red-50 text-red-800 border-red-400'
                }[norm];
            },

            severityIcon(level) {
                const norm = this.normalizeSeverity(level);
                return {
                    'ringan': '🟢',
                    'sedang': '⚠️',
                    'darurat': '🚨'
                }[norm];
            },

            severityLabel(level) {
                const norm = this.normalizeSeverity(level);
                return {
                    'ringan': 'Ringan',
                    'sedang': 'Sedang',
                    'darurat': 'Darurat'
                }[norm];
            },

            openModal(item) {
                this.selected = item;
                this.modalOpen = true;
                this.$nextTick(() => {
                    this.initMap();
                });
            },

            initMap() {
                if (typeof L === 'undefined') return;
                if (!this.selected || this.selected.lat === null || this.selected.lng === null) return;

                if (this.mapInstance) {
                    this.mapInstance.remove();
                    this.mapInstance = null;
                }

                const mapContainer = document.getElementById('modalMap');
                if (!mapContainer) return;

                this.mapInstance = L.map('modalMap', {
                    zoomControl: true,
                    attributionControl: false,
                    minZoom: 13,
                    maxZoom: 24
                }).setView([this.selected.lat, this.selected.lng], 16);

                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 24,
                    maxNativeZoom: 19,
                    attribution: '&copy; OpenStreetMap'
                }).addTo(this.mapInstance);

                L.marker([this.selected.lat, this.selected.lng])
                    .addTo(this.mapInstance)
                    .bindPopup(`<b>${this.selected.judul}</b>`);

                setTimeout(() => {
                    if (this.mapInstance) {
                        this.mapInstance.invalidateSize();
                    }
                }, 250);
            }
        }
    }
</script>

<div class="mx-auto max-w-6xl sm:px-6 lg:px-8 py-2 sm:py-4" x-data="riwayatManager()" x-init="init()" @keydown.escape.window="modalOpen=false">
    <style>
        [x-cloak] { display: none !important; }
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }

        @media print {
            @page {
                margin: 12mm;
            }
            body {
                background: #ffffff !important;
                color: #171717 !important;
            }
            body > header,
            body > main,
            .riwayat-print-backdrop,
            .no-print {
                display: none !important;
            }
            .riwayat-print-modal {
                position: static !important;
                inset: auto !important;
                display: block !important;
                padding: 0 !important;
                margin: 0 !important;
                width: 100% !important;
                height: auto !important;
                overflow: visible !important;
                background: transparent !important;
            }
            .riwayat-print-dialog {
                position: static !important;
                width: 100% !important;
                max-width: 100% !important;
                max-height: none !important;
                height: auto !important;
                overflow: visible !important;
                box-shadow: none !important;
                border: 2px solid #171717 !important;
                margin: 0 !important;
            }
            .riwayat-print-body {
                overflow: visible !important;
                max-height: none !important;
                height: auto !important;
                padding: 16px !important;
            }
            .riwayat-print-dialog * {
                break-inside: avoid-page;
            }
        }
    </style>

    <!-- HEADER -->
    <div class="flex flex-row justify-between items-center mb-3.5 sm:mb-6 gap-3">
        <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
            <a href="{{ route('home') }}"
                aria-label="Kembali ke Beranda"
                class="inline-flex items-center justify-center w-9 h-9 sm:w-10 sm:h-10 rounded-md border-2 border-neutral-900 bg-white hover:translate-x-[2px] hover:translate-y-[2px] shadow-[3px_3px_0_#9ca3af] transition-all shrink-0">
                <svg class="w-4 h-4 sm:w-5 sm:h-5 text-black" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
            </a>
            <div class="flex flex-col min-w-0">
                <span class="text-[10px] sm:text-[11px] font-black tracking-widest uppercase border-2 border-neutral-900 bg-neutral-100 text-neutral-900 px-2 py-0.5 rounded-sm w-fit mb-0.5 sm:mb-1">
                    RIWAYAT LAPORAN
                </span>
                <h1 class="text-xl sm:text-3xl font-black uppercase tracking-tight text-neutral-900 leading-tight truncate">Laporan Saya</h1>
            </div>
        </div>
        <div class="flex items-center gap-2 sm:gap-3 shrink-0">
            @auth
                @if(auth()->user()->isPelapor())
                    <a href="{{ route('user.settings') }}"
                        title="Pengaturan Akun"
                        class="inline-flex items-center justify-center gap-2 rounded-md border-2 border-neutral-400 bg-white text-neutral-900 px-2.5 sm:px-4 py-2 sm:py-2.5 text-xs font-extrabold uppercase tracking-wider shadow-[3px_3px_0_#9ca3af] hover:border-neutral-900 hover:bg-neutral-50 transition-all">
                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <span class="hidden sm:inline">Pengaturan Akun</span>
                    </a>
                @endif
            @endauth
            <a href="{{ route('lapor') }}" class="hidden sm:inline-flex items-center justify-center gap-2 rounded-md border-2 border-neutral-900 bg-neutral-900 text-white px-5 py-2.5 text-xs font-black uppercase tracking-wider shadow-[4px_4px_0_#9ca3af] hover:bg-neutral-800 hover:translate-x-[2px] hover:translate-y-[2px] hover:shadow-[2px_2px_0_#9ca3af] transition-all">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
                Buat Laporan Baru
            </a>
        </div>
    </div>

    <!-- STATISTIK (Khusus Desktop >= 640px; pada Mobile digabungkan ke Merged Filter Chips) -->
    <div class="hidden sm:grid sm:grid-cols-3 lg:grid-cols-6 gap-4 mb-6">
        <div class="bg-white rounded-md p-4 border-2 border-neutral-400 shadow-[4px_4px_0_#9ca3af] flex flex-col justify-center items-center text-center">
            <span class="text-neutral-500 text-[10px] uppercase tracking-wider font-extrabold mb-1">TOTAL LAPORAN</span>
            <span class="text-2xl font-black text-neutral-900" x-text="reports.length"></span>
        </div>
        <div class="bg-white rounded-md p-4 border-2 border-neutral-400 shadow-[4px_4px_0_#9ca3af] flex flex-col justify-center items-center text-center">
            <div class="flex items-center text-amber-800 text-[10px] uppercase tracking-wider font-extrabold mb-1">
                <span class="mr-1">🔔</span> MENUNGGU
            </div>
            <span class="text-2xl font-black text-neutral-900" x-text="countStatus('Menunggu')"></span>
        </div>
        <div class="bg-white rounded-md p-4 border-2 border-neutral-400 shadow-[4px_4px_0_#9ca3af] flex flex-col justify-center items-center text-center">
            <div class="flex items-center text-blue-700 text-[10px] uppercase tracking-wider font-extrabold mb-1">
                <span class="mr-1">🔵</span> VOTING
            </div>
            <span class="text-2xl font-black text-neutral-900" x-text="countStatus('Voting')"></span>
        </div>
        <div class="bg-white rounded-md p-4 border-2 border-neutral-400 shadow-[4px_4px_0_#9ca3af] flex flex-col justify-center items-center text-center">
            <div class="flex items-center text-indigo-700 text-[10px] uppercase tracking-wider font-extrabold mb-1">
                <span class="mr-1">🛠️</span> PERBAIKAN
            </div>
            <span class="text-2xl font-black text-neutral-900" x-text="countStatus('Perbaikan')"></span>
        </div>
        <div class="bg-white rounded-md p-4 border-2 border-neutral-400 shadow-[4px_4px_0_#9ca3af] flex flex-col justify-center items-center text-center">
            <div class="flex items-center text-emerald-700 text-[10px] uppercase tracking-wider font-extrabold mb-1">
                <span class="mr-1">✅</span> SELESAI
            </div>
            <span class="text-2xl font-black text-neutral-900" x-text="countStatus('Selesai')"></span>
        </div>
        <div class="bg-white rounded-md p-4 border-2 border-neutral-400 shadow-[4px_4px_0_#9ca3af] flex flex-col justify-center items-center text-center">
            <div class="flex items-center text-red-700 text-[10px] uppercase tracking-wider font-extrabold mb-1">
                <span class="mr-1">❌</span> DITOLAK
            </div>
            <span class="text-2xl font-black text-neutral-900" x-text="countStatus('Ditolak')"></span>
        </div>
    </div>

    <!-- MOBILE: MERGED FILTER CHIPS (Statistik + Filter Terpadu Horizontal Scroll) + PENCARIAN RINGKAS -->
    <div class="sm:hidden space-y-2.5 mb-4">
        <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar pb-1 -mx-1 px-1" role="tablist" aria-label="Filter Status Laporan">
            <button type="button" @click="filterStatus = 'Semua'"
                :aria-selected="(filterStatus === 'Semua').toString()"
                :class="filterStatus === 'Semua'
                    ? 'bg-neutral-900 text-white border-neutral-900 shadow-[2px_2px_0_#9ca3af]'
                    : 'bg-white text-neutral-800 border-neutral-400'"
                class="shrink-0 inline-flex items-center gap-1.5 px-3 py-1.5 border-2 rounded-md text-xs font-extrabold uppercase tracking-wide transition-all min-h-[36px]">
                <span>Semua</span>
                <span class="px-1.5 py-0.5 rounded-xs font-mono text-[11px] font-black"
                    :class="filterStatus === 'Semua' ? 'bg-amber-400 text-neutral-900' : 'bg-neutral-100 text-neutral-800'"
                    x-text="reports.length"></span>
            </button>

            <template x-for="st in [
                { key: 'Menunggu', icon: '🔔', label: 'Menunggu' },
                { key: 'Voting', icon: '🔵', label: 'Voting' },
                { key: 'Perbaikan', icon: '🛠️', label: 'Perbaikan' },
                { key: 'Selesai', icon: '✅', label: 'Selesai' },
                { key: 'Ditolak', icon: '❌', label: 'Ditolak' }
            ]" :key="'mob-chip-' + st.key">
                <button type="button" @click="filterStatus = st.key"
                    :aria-selected="(filterStatus === st.key).toString()"
                    :class="filterStatus === st.key
                        ? 'bg-neutral-900 text-white border-neutral-900 shadow-[2px_2px_0_#9ca3af]'
                        : 'bg-white text-neutral-800 border-neutral-400'"
                    class="shrink-0 inline-flex items-center gap-1.5 px-3 py-1.5 border-2 rounded-md text-xs font-extrabold uppercase tracking-wide transition-all min-h-[36px]">
                    <span class="leading-none" x-text="st.icon"></span>
                    <span x-text="st.label"></span>
                    <span class="px-1.5 py-0.5 rounded-xs font-mono text-[11px] font-black"
                        :class="filterStatus === st.key ? 'bg-amber-400 text-neutral-900' : 'bg-neutral-100 text-neutral-800'"
                        x-text="countStatus(st.key)"></span>
                </button>
            </template>
        </div>

        <div class="relative">
            <input type="text" x-model="searchQuery" placeholder="Cari kode, judul, atau lokasi..."
                class="w-full pl-9 pr-8 py-2 rounded-md border-2 border-neutral-400 bg-white text-xs font-semibold text-neutral-900 focus:border-neutral-900 focus:outline-none">
            <svg class="h-4 w-4 text-neutral-500 absolute left-3 top-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>
            <button type="button" x-show="searchQuery.length > 0" x-cloak @click="searchQuery = ''"
                class="absolute right-2.5 top-2 text-xs font-black text-neutral-500 hover:text-neutral-900"
                aria-label="Hapus pencarian">✕</button>
        </div>
    </div>

    <!-- DESKTOP: FILTER & SEARCH -->
    <div class="hidden sm:flex bg-white rounded-md border-2 border-neutral-400 shadow-[4px_4px_0_#9ca3af] p-4 mb-6 flex-col md:flex-row justify-between items-center gap-4">
        <div class="flex flex-wrap gap-2 items-center w-full md:w-auto">
            <template x-for="status in ['Semua', 'Menunggu', 'Voting', 'Perbaikan', 'Selesai', 'Ditolak']" :key="status">
                <button type="button" @click="filterStatus = status"
                    :class="filterStatus === status ? 'bg-neutral-900 text-white border-neutral-900 shadow-[2px_2px_0_#9ca3af]' : 'bg-white text-neutral-700 border-neutral-400 hover:border-neutral-900 hover:bg-neutral-50'"
                    class="px-3 py-1.5 border-2 rounded-sm text-xs font-extrabold uppercase tracking-wider transition-all" x-text="status"></button>
            </template>
        </div>
        <div class="w-full md:w-72 relative">
            <input type="text" x-model="searchQuery" placeholder="Cari kode, judul, kategori, lokasi..."
                class="w-full pl-9 pr-3 py-2 rounded-sm border-2 border-neutral-400 bg-white text-sm font-medium text-neutral-900 focus:border-neutral-900 focus:outline-none">
            <svg class="h-4 w-4 text-neutral-500 absolute left-3 top-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>
        </div>
    </div>

    <!-- DAFTAR LAPORAN -->
    <div class="space-y-3 sm:space-y-5">
        <template x-for="item in filteredReports" :key="item.id">
            <div>
                <!-- MOBILE: Kartu Laporan Ringkas & Padat -->
                <div @click="openModal(item)"
                    class="sm:hidden bg-white rounded-md border-2 border-neutral-400 shadow-[3px_3px_0_#9ca3af] p-3 flex items-start gap-3 active:border-neutral-900 active:translate-x-[1px] active:translate-y-[1px] transition cursor-pointer">
                    <!-- Thumbnail -->
                    <div class="w-20 h-20 rounded-sm border-2 border-neutral-900 bg-neutral-100 overflow-hidden shrink-0 flex items-center justify-center relative">
                        <template x-if="item.has_foto && item.img">
                            <img :src="item.img" class="w-full h-full object-cover" loading="lazy" :alt="'Foto ' + item.judul">
                        </template>
                        <template x-if="!item.has_foto || !item.img">
                            <span class="text-[10px] font-bold uppercase text-neutral-400 text-center px-1">Tanpa Foto</span>
                        </template>
                    </div>

                    <!-- Konten Utama -->
                    <div class="flex-1 min-w-0 space-y-1">
                        <div class="flex items-center justify-between gap-1.5">
                            <span class="font-mono text-[10px] font-bold text-neutral-600 truncate" x-text="item.kode"></span>
                            <span class="inline-flex items-center px-1.5 py-0.5 rounded-xs text-[10px] font-extrabold uppercase border shrink-0" :class="tagClass(item.status)">
                                <span class="mr-1 leading-none" x-text="tagIcon(item.status)"></span>
                                <span x-text="item.status"></span>
                            </span>
                        </div>

                        <h3 class="text-sm font-black text-neutral-900 leading-snug line-clamp-2" x-text="item.judul"></h3>

                        <p class="text-[11px] font-semibold text-neutral-600 truncate" x-text="item.lokasi"></p>

                        <div class="flex items-center justify-between gap-2 pt-1">
                            <div class="flex items-center gap-1.5 text-[10px] font-extrabold">
                                <span class="inline-flex items-center gap-0.5 px-1.5 py-0.5 rounded-xs border"
                                    :class="severityClass(item.effective_severity_level || item.severity_level)">
                                    <span x-text="severityIcon(item.effective_severity_level || item.severity_level)"></span>
                                    <span x-text="item.effective_severity_label || severityLabel(item.effective_severity_level || item.severity_level)"></span>
                                </span>
                                <span class="px-1.5 py-0.5 rounded-xs bg-emerald-50 text-emerald-800 border border-emerald-300">
                                    👍 <span x-text="item.setuju_count ?? 0"></span>
                                </span>
                                <span class="px-1.5 py-0.5 rounded-xs bg-red-50 text-red-800 border border-red-300">
                                    👎 <span x-text="item.tidak_count ?? 0"></span>
                                </span>
                            </div>
                            <span class="text-[11px] font-black uppercase text-neutral-900 shrink-0">Detail ›</span>
                        </div>
                    </div>
                </div>

                <!-- DESKTOP: Kartu Laporan Lengkap -->
                <div class="hidden sm:flex bg-white rounded-md border-2 border-neutral-400 shadow-[4px_4px_0_#9ca3af] overflow-hidden flex-col md:flex-row hover:border-neutral-900 transition duration-200">
                    <!-- Foto -->
                    <div class="w-full md:w-52 h-48 md:h-auto border-b-2 md:border-b-0 md:border-r-2 border-neutral-400 relative bg-neutral-100 flex-shrink-0 flex items-center justify-center">
                        <template x-if="item.has_foto && item.img">
                            <img :src="item.img" class="w-full h-full object-cover" :alt="'Foto ' + item.judul">
                        </template>
                        <template x-if="!item.has_foto || !item.img">
                            <div class="text-center p-4 text-neutral-400">
                                <svg class="w-8 h-8 mx-auto mb-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                                <span class="text-[11px] font-bold uppercase tracking-wider">Tanpa Foto</span>
                            </div>
                        </template>
                        <span class="absolute top-2 left-2 bg-neutral-900 text-white font-mono text-[11px] font-bold px-2 py-0.5 rounded-sm border border-white/20 shadow-sm" x-text="item.kode"></span>
                    </div>

                    <!-- Info -->
                    <div class="p-5 flex-grow flex flex-col justify-between">
                        <div>
                            <div class="flex flex-col sm:flex-row justify-between items-start mb-3 gap-2">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2 mb-1">
                                        <span class="font-mono text-xs font-bold text-neutral-700 bg-neutral-100 border border-neutral-400 px-2 py-0.5 rounded-sm" x-text="item.kode + ' (#' + item.id + ')'"></span>
                                    </div>
                                    <h3 class="text-lg font-black text-neutral-900 leading-snug" x-text="item.judul"></h3>
                                </div>
                                <span class="inline-flex items-center px-2.5 py-1 rounded-sm text-xs font-extrabold uppercase tracking-wider border-2 flex-shrink-0" :class="tagClass(item.status)">
                                    <span class="mr-1.5" x-text="tagIcon(item.status)"></span>
                                    <span x-text="item.status"></span>
                                </span>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-y-2 gap-x-4 text-sm mt-3">
                                <div class="flex">
                                    <span class="text-neutral-500 w-24 shrink-0 font-semibold">Kategori</span>
                                    <span class="text-neutral-900 font-bold" x-text="': ' + item.kategori + (item.detail_kategori && item.detail_kategori !== '-' ? ' (' + item.detail_kategori + ')' : '')"></span>
                                </div>
                                <div class="flex">
                                    <span class="text-neutral-500 w-24 shrink-0 font-semibold">Tanggal</span>
                                    <span class="text-neutral-800 font-medium" x-text="': ' + item.tanggal"></span>
                                </div>
                                <div class="flex">
                                    <span class="text-neutral-500 w-24 shrink-0 font-semibold">Lokasi</span>
                                    <span class="text-neutral-800 font-medium" x-text="': ' + item.lokasi"></span>
                                </div>
                                <div class="flex items-start">
                                    <span class="text-neutral-500 w-24 shrink-0 font-semibold">Dampak</span>
                                    <span class="text-neutral-800 font-bold flex flex-wrap items-center gap-1.5">
                                        <span>:</span>
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-sm border text-xs font-extrabold"
                                            :class="severityClass(item.severity_level)">
                                            <span x-text="severityIcon(item.severity_level)"></span>
                                            <span x-text="'Awal: ' + (item.severity_label || severityLabel(item.severity_level))"></span>
                                        </span>
                                        <template x-if="item.is_severity_verified">
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-sm border text-xs font-extrabold"
                                                :class="severityClass(item.verified_severity_level)">
                                                <span>✓</span>
                                                <span x-text="'Verifikasi Admin: ' + (item.verified_severity_label || severityLabel(item.verified_severity_level))"></span>
                                            </span>
                                        </template>
                                    </span>
                                </div>
                                <div class="flex items-start">
                                    <span class="text-neutral-500 w-24 shrink-0 font-semibold">Dukungan</span>
                                    <span class="text-neutral-800 font-bold flex flex-wrap items-center gap-1.5">
                                        <span>:</span>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-sm bg-emerald-50 text-emerald-800 border border-emerald-300 text-xs font-extrabold">
                                            👍 Setuju: <span class="ml-1" x-text="item.setuju_count ?? 0"></span>
                                        </span>
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-sm bg-red-50 text-red-800 border border-red-300 text-xs font-extrabold">
                                            👎 Tidak Setuju: <span class="ml-1" x-text="item.tidak_count ?? 0"></span>
                                        </span>
                                    </span>
                                </div>
                                <div class="flex md:col-span-2 mt-1">
                                    <span class="text-neutral-500 w-24 shrink-0 font-semibold">Catatan</span>
                                    <span class="text-neutral-700 italic" x-text="': ' + item.catatan"></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Aksi -->
                    <div class="w-full md:w-56 p-5 border-t-2 md:border-t-0 md:border-l-2 border-neutral-400 flex flex-col justify-center items-center gap-2.5 bg-neutral-50">
                        <button type="button" @click="openModal(item)"
                            class="w-full bg-neutral-900 text-white px-4 py-3 rounded-md text-xs font-black uppercase tracking-wider border-2 border-neutral-900 shadow-[4px_4px_0_#9ca3af] hover:bg-neutral-800 hover:translate-x-[2px] hover:translate-y-[2px] hover:shadow-[2px_2px_0_#9ca3af] transition-all flex justify-center items-center">
                            <svg class="w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                            Detail & Progres
                        </button>
                    </div>
                </div>
            </div>
        </template>

        <div x-show="filteredReports.length === 0" class="text-center py-12 bg-white rounded-md border-2 border-neutral-400 border-dashed">
            <svg class="w-10 h-10 text-neutral-400 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
            </svg>
            <p class="text-neutral-700 font-bold">Belum ada laporan yang ditemukan.</p>
            <p class="text-neutral-500 text-xs mt-1">Laporan yang Anda kirimkan saat login akan muncul secara otomatis di halaman ini.</p>
        </div>
    </div>

    <!-- MODAL DETAIL & TRACKING TIMELINE (Responsive Bottom Sheet di Mobile, Modal Tengah di Desktop) -->
    <template x-teleport="body">
        <div x-show="modalOpen" x-cloak class="riwayat-print-modal fixed inset-0 z-[100] flex items-end sm:items-center justify-center p-0 sm:p-6">
            <!-- Backdrop -->
            <div x-show="modalOpen" x-transition.opacity @click="modalOpen=false" class="riwayat-print-backdrop absolute inset-0 bg-black/70 backdrop-blur-sm"></div>

            <!-- Dialog -->
            <div x-show="modalOpen"
                x-transition:enter="ease-out duration-200 transform"
                x-transition:enter-start="opacity-0 translate-y-full sm:translate-y-0 sm:scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave="ease-in duration-150 transform"
                x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave-end="opacity-0 translate-y-full sm:translate-y-0 sm:scale-95"
                :style="sheetDragY > 0 ? `transform: translateY(${sheetDragY}px)` : ''"
                class="riwayat-print-dialog relative mx-auto w-full sm:max-w-5xl bg-white border-t-2 sm:border-2 border-neutral-900 shadow-[0_-4px_20px_rgba(0,0,0,0.28)] sm:shadow-[8px_8px_0_#171717] rounded-t-2xl sm:rounded-md z-10 flex flex-col max-h-[88dvh] sm:max-h-[90dvh]">

                <!-- Drag Handle Khusus Mobile -->
                <div class="sm:hidden no-print flex justify-center pt-2 pb-1 bg-neutral-50 rounded-t-2xl cursor-grab"
                    @touchstart.passive="sheetStartY = $event.touches[0].clientY; sheetDragY = 0"
                    @touchmove.passive="if (sheetStartY !== null) { sheetDragY = Math.max(0, $event.touches[0].clientY - sheetStartY) }"
                    @touchend="if (sheetDragY > 75) { modalOpen = false } sheetStartY = null; sheetDragY = 0">
                    <span class="h-1.5 w-11 rounded-full bg-neutral-300"></span>
                </div>

                <!-- Header -->
                <div class="flex items-center justify-between px-4 sm:px-6 py-3 sm:py-4 border-b-2 border-neutral-900 bg-neutral-50 shrink-0"
                    @touchstart.passive="sheetStartY = $event.touches[0].clientY; sheetDragY = 0"
                    @touchmove.passive="if (sheetStartY !== null) { sheetDragY = Math.max(0, $event.touches[0].clientY - sheetStartY) }"
                    @touchend="if (sheetDragY > 75) { modalOpen = false } sheetStartY = null; sheetDragY = 0">
                    <div class="min-w-0 pr-2">
                        <span class="font-mono text-[11px] sm:text-xs font-bold text-neutral-600 block truncate" x-text="selected?.kode + ' (ID #' + selected?.id + ')'"></span>
                        <h3 class="text-sm sm:text-lg font-black text-neutral-900 uppercase tracking-wide truncate">
                            Bukti & Perkembangan Status Laporan
                        </h3>
                    </div>
                    <button type="button" @click="modalOpen=false" class="no-print shrink-0 p-1.5 rounded-sm border-2 border-neutral-900 bg-white hover:bg-neutral-200 text-neutral-900 transition shadow-[2px_2px_0_#171717] hover:translate-x-[1px] hover:translate-y-[1px] hover:shadow-[1px_1px_0_#171717]" aria-label="Tutup">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <!-- Body -->
                <div class="riwayat-print-body p-4 sm:p-6 overflow-y-auto overscroll-contain flex flex-col lg:flex-row gap-6 sm:gap-8">
                    <!-- KIRI (Media & Peta) -->
                    <div class="w-full lg:w-[45%] space-y-6">
                        <!-- Foto -->
                        <div>
                            <span class="text-xs font-black uppercase tracking-widest text-neutral-700 mb-2 block border-l-4 border-black pl-2">Foto Bukti Kerusakan</span>
                            <div class="border-2 border-neutral-900 rounded-md overflow-hidden bg-neutral-100 shadow-[4px_4px_0_#a3a3a3]">
                                <template x-if="selected?.has_foto && selected?.img">
                                    <img :src="selected.img" class="w-full h-52 object-cover" alt="Foto Bukti">
                                </template>
                                <template x-if="!selected?.has_foto || !selected?.img">
                                    <div class="w-full h-52 flex items-center justify-center text-neutral-400 text-xs font-bold uppercase">
                                        Foto tidak tersedia
                                    </div>
                                </template>
                                <div class="bg-white px-3 py-2 text-xs font-bold text-neutral-900 flex items-center border-t-2 border-neutral-900">
                                    <svg class="w-4 h-4 mr-1.5 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                    Bukti Dokumentasi Lapangan
                                </div>
                            </div>
                        </div>

                        <!-- Peta -->
                        <div>
                            <span class="text-xs font-black uppercase tracking-widest text-neutral-700 mb-2 block border-l-4 border-black pl-2">Titik Lokasi Spasial (WebGIS)</span>
                            <div class="border-2 border-neutral-900 rounded-md overflow-hidden bg-neutral-100 shadow-[4px_4px_0_#a3a3a3]">
                                <div id="modalMap" class="h-48 w-full z-0 relative"></div>
                                <div class="bg-white px-3 py-2 text-xs font-mono font-bold text-neutral-800 flex flex-col border-t-2 border-neutral-900">
                                    <span x-text="selected?.geotag"></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- KANAN (Informasi Lengkap & Timeline) -->
                    <div class="w-full lg:w-[55%] flex flex-col">
                        <!-- Info Lengkap -->
                        <div class="bg-neutral-50 border-2 border-neutral-900 rounded-md p-5 mb-6 shadow-[4px_4px_0_#a3a3a3]">
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-sm text-xs font-extrabold uppercase tracking-wider border-2" :class="tagClass(selected?.status)">
                                    <span class="mr-1.5" x-text="tagIcon(selected?.status)"></span>
                                    <span x-text="selected?.status"></span>
                                </span>
                                <template x-if="selected?.spk">
                                    <div class="font-mono text-xs font-bold text-neutral-900 bg-white border-2 border-neutral-900 px-2.5 py-1 rounded-sm shadow-[2px_2px_0_#171717]">
                                        No. SPK: <span x-text="selected.spk"></span>
                                    </div>
                                </template>
                            </div>

                            <h4 class="font-black text-neutral-900 text-xl mb-3 leading-tight" x-text="selected?.judul"></h4>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs border-t-2 border-neutral-200 pt-3">
                                <div>
                                    <span class="block text-neutral-500 font-bold uppercase">Kode Laporan</span>
                                    <span class="font-mono font-bold text-neutral-900" x-text="selected?.kode"></span>
                                </div>
                                <div>
                                    <span class="block text-neutral-500 font-bold uppercase">Kategori Kerusakan</span>
                                    <span class="font-bold text-neutral-900" x-text="selected?.kategori + (selected?.detail_kategori && selected?.detail_kategori !== '-' ? ' — ' + selected?.detail_kategori : '')"></span>
                                </div>
                                <div>
                                    <span class="block text-neutral-500 font-bold uppercase">Lokasi & Zona</span>
                                    <span class="font-bold text-neutral-900" x-text="selected?.lokasi"></span>
                                    <span class="block text-[11px] text-neutral-600" x-text="'Zona: ' + (selected?.wilayah || '-')"></span>
                                </div>
                                <div>
                                    <span class="block text-neutral-500 font-bold uppercase">Waktu Pelaporan</span>
                                    <span class="font-bold text-neutral-900" x-text="selected?.tanggal"></span>
                                    <span class="block text-[11px] text-neutral-600" x-text="'Update: ' + (selected?.diperbarui || '-')"></span>
                                </div>
                                <div>
                                    <span class="block text-neutral-500 font-bold uppercase mb-1">Tingkat Dampak (Penilaian Pelapor)</span>
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-sm border text-xs font-extrabold"
                                        :class="severityClass(selected?.severity_level)">
                                        <span x-text="severityIcon(selected?.severity_level)"></span>
                                        <span x-text="(selected?.severity_label || severityLabel(selected?.severity_level)) + (selected?.severity_subtitle ? ' — ' + selected.severity_subtitle : '')"></span>
                                    </span>
                                </div>
                                <div>
                                    <span class="block text-neutral-500 font-bold uppercase mb-1">Tingkat Dampak (Verifikasi Admin)</span>
                                    <template x-if="selected?.is_severity_verified">
                                        <div>
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-sm border text-xs font-extrabold"
                                                :class="severityClass(selected?.verified_severity_level)">
                                                <span>✓</span>
                                                <span x-text="(selected?.verified_severity_label || severityLabel(selected?.verified_severity_level)) + (selected?.verified_severity_subtitle ? ' — ' + selected.verified_severity_subtitle : '')"></span>
                                            </span>
                                            <span class="block text-[10px] text-neutral-500 mt-0.5"
                                                x-text="(selected?.severity_verified_by ? 'Diverifikasi oleh ' + selected.severity_verified_by : 'Diverifikasi Admin') + (selected?.severity_verified_at ? ' (' + selected.severity_verified_at + ')' : '')"></span>
                                        </div>
                                    </template>
                                    <template x-if="!selected?.is_severity_verified">
                                        <span class="inline-block px-2 py-0.5 rounded-sm border border-neutral-300 bg-white text-[11px] font-bold text-neutral-600">
                                            Menunggu Verifikasi Admin
                                        </span>
                                    </template>
                                </div>
                                <div class="sm:col-span-2">
                                    <span class="block text-neutral-500 font-bold uppercase mb-1">Rincian Voting Partisipatif</span>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-sm bg-emerald-50 text-emerald-800 border border-emerald-300 text-xs font-extrabold">
                                            👍 Setuju: <span class="ml-1" x-text="selected?.setuju_count ?? 0"></span>
                                        </span>
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-sm bg-red-50 text-red-800 border border-red-300 text-xs font-extrabold">
                                            👎 Tidak Setuju: <span class="ml-1" x-text="selected?.tidak_count ?? 0"></span>
                                        </span>
                                    </div>
                                </div>
                                <div class="sm:col-span-2">
                                    <span class="block text-neutral-500 font-bold uppercase">Catatan Pelapor</span>
                                    <span class="font-medium text-neutral-800 italic" x-text="selected?.catatan || '-'"></span>
                                </div>
                                <template x-if="selected?.catatan_moderasi">
                                    <div class="sm:col-span-2 bg-white border border-neutral-300 rounded-sm p-2.5">
                                        <span class="block text-neutral-600 font-black uppercase text-[10px]">Catatan Moderasi Admin</span>
                                        <span class="font-semibold text-neutral-900" x-text="selected.catatan_moderasi"></span>
                                    </div>
                                </template>
                                <template x-if="selected?.catatan_teknisi">
                                    <div class="sm:col-span-2 bg-white border border-neutral-300 rounded-sm p-2.5">
                                        <span class="block text-indigo-700 font-black uppercase text-[10px]">Catatan Penanganan Teknisi BMN</span>
                                        <span class="font-semibold text-neutral-900" x-text="selected.catatan_teknisi"></span>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <span class="text-xs font-black uppercase tracking-widest text-neutral-700 mb-5 block border-l-4 border-black pl-2">Timeline Perkembangan Status</span>

                        <!-- Timeline List -->
                        <div class="relative pl-7 space-y-6 flex-1 font-medium">
                            <!-- Garis Vertikal Latar -->
                            <div class="absolute left-[13px] top-2 bottom-2 w-1 bg-neutral-200 rounded-full"></div>

                            <!-- Progres Dinamis -->
                            <div class="absolute left-[13px] top-2 w-1 rounded-t-full transition-all duration-500"
                                :class="selected?.status === 'Ditolak' ? 'bg-red-600' : 'bg-neutral-900'"
                                :style="{ height: selected?.status === 'Selesai' ? '100%' : (selected?.status === 'Perbaikan' ? '75%' : (selected?.status === 'Voting' ? '50%' : '25%')) }">
                            </div>

                            <!-- Step 1 -->
                            <div class="relative">
                                <div class="absolute -left-[32px] w-7 h-7 rounded-full flex items-center justify-center border-[3px] bg-neutral-900 border-neutral-900 text-white z-10 shadow-[2px_2px_0_#a3a3a3]"
                                     :class="selected?.status === 'Ditolak' ? 'bg-red-600 border-red-600' : ''">
                                    <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="4"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                </div>
                                <div class="ml-3">
                                    <h5 class="text-sm font-black uppercase" :class="selected?.status === 'Ditolak' ? 'text-red-700' : 'text-neutral-900'">1. Laporan Terkirim (Menunggu)</h5>
                                    <p class="text-[11px] font-semibold text-neutral-500 mt-0.5" x-text="(selected?.tanggal || '-') + ' | Koordinat Kampus Terverifikasi'"></p>
                                </div>
                            </div>

                            <!-- Step 2 -->
                            <div class="relative">
                                <div class="absolute -left-[32px] w-7 h-7 rounded-full flex items-center justify-center border-[3px] z-10 shadow-[2px_2px_0_#a3a3a3]"
                                     :class="selected?.status === 'Ditolak' ? 'bg-red-600 border-red-600 text-white' : (['Voting', 'Perbaikan', 'Selesai'].includes(selected?.status) ? 'bg-neutral-900 border-neutral-900 text-white' : (selected?.status === 'Menunggu' ? 'bg-amber-400 border-neutral-900 text-neutral-900' : 'bg-white border-neutral-300'))">
                                    <template x-if="['Voting', 'Perbaikan', 'Selesai'].includes(selected?.status)">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="4"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                    </template>
                                    <template x-if="selected?.status === 'Ditolak'">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="4"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                                    </template>
                                    <template x-if="selected?.status === 'Menunggu'">
                                        <div class="w-2.5 h-2.5 rounded-full bg-neutral-900 animate-pulse"></div>
                                    </template>
                                </div>
                                <div class="ml-3 transition-opacity" :class="['Menunggu', 'Ditolak', 'Voting', 'Perbaikan', 'Selesai'].includes(selected?.status) ? 'opacity-100' : 'opacity-40'">
                                    <h5 class="text-sm font-black uppercase" :class="selected?.status === 'Ditolak' ? 'text-red-700' : 'text-neutral-900'">
                                        2. <span x-text="selected?.status === 'Ditolak' ? 'Ditolak Admin' : 'Tinjauan & Moderasi Admin'"></span>
                                    </h5>
                                    <p class="text-[11px] font-semibold text-neutral-500 mt-0.5" x-text="selected?.status === 'Ditolak' ? (selected?.catatan_moderasi || 'Laporan tidak memenuhi kriteria moderasi.') : 'Verifikasi kelayakan laporan kerusakan'"></p>
                                </div>
                            </div>

                            <!-- Step 3 -->
                            <div class="relative" x-show="selected?.status !== 'Ditolak'">
                                <div class="absolute -left-[32px] w-7 h-7 rounded-full flex items-center justify-center border-[3px] z-10 shadow-[2px_2px_0_#a3a3a3]"
                                     :class="['Perbaikan', 'Selesai'].includes(selected?.status) ? 'bg-neutral-900 border-neutral-900 text-white' : (selected?.status === 'Voting' ? 'bg-blue-400 border-neutral-900 text-neutral-900' : 'bg-white border-neutral-300')">
                                    <template x-if="['Perbaikan', 'Selesai'].includes(selected?.status)">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="4"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                    </template>
                                    <template x-if="selected?.status === 'Voting'">
                                        <div class="w-2.5 h-2.5 rounded-full bg-neutral-900 animate-pulse"></div>
                                    </template>
                                </div>
                                <div class="ml-3 transition-opacity" :class="['Voting', 'Perbaikan', 'Selesai'].includes(selected?.status) ? 'opacity-100' : 'opacity-40'">
                                    <h5 class="text-sm font-black text-neutral-900 uppercase">3. Validasi / Voting Publik</h5>
                                    <p class="text-[11px] font-semibold text-neutral-600 mt-0.5">
                                        👍 Setuju: <strong x-text="selected?.setuju_count ?? 0"></strong> |
                                        👎 Tidak Setuju: <strong x-text="selected?.tidak_count ?? 0"></strong>
                                    </p>
                                </div>
                            </div>

                            <!-- Step 4 -->
                            <div class="relative" x-show="selected?.status !== 'Ditolak'">
                                <div class="absolute -left-[32px] w-7 h-7 rounded-full flex items-center justify-center border-[3px] z-10 shadow-[2px_2px_0_#a3a3a3]"
                                     :class="selected?.status === 'Selesai' ? 'bg-neutral-900 border-neutral-900 text-white' : (selected?.status === 'Perbaikan' ? 'bg-indigo-400 border-neutral-900 text-neutral-900' : 'bg-white border-neutral-300')">
                                    <template x-if="selected?.status === 'Selesai'">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="4"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                    </template>
                                    <template x-if="selected?.status === 'Perbaikan'">
                                        <div class="w-2.5 h-2.5 rounded-full bg-neutral-900 animate-pulse"></div>
                                    </template>
                                </div>
                                <div class="ml-3 transition-opacity" :class="['Perbaikan', 'Selesai'].includes(selected?.status) ? 'opacity-100' : 'opacity-40'">
                                    <h5 class="text-sm font-black text-neutral-900 uppercase">4. Diproses / Dalam Perbaikan</h5>
                                    <p class="text-[11px] font-semibold text-neutral-500 mt-0.5">Penugasan teknisi BMN dan eksekusi perbaikan</p>
                                </div>
                            </div>

                            <!-- Step 5 -->
                            <div class="relative" x-show="selected?.status !== 'Ditolak'">
                                <div class="absolute -left-[32px] w-7 h-7 rounded-full flex items-center justify-center border-[3px] z-10 shadow-[2px_2px_0_#a3a3a3]"
                                     :class="selected?.status === 'Selesai' ? 'bg-emerald-500 border-neutral-900 text-white' : 'bg-white border-neutral-300'">
                                    <template x-if="selected?.status === 'Selesai'">
                                        <svg class="w-4 h-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="4"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                    </template>
                                </div>
                                <div class="ml-3 transition-opacity" :class="selected?.status === 'Selesai' ? 'opacity-100' : 'opacity-40'">
                                    <h5 class="text-sm font-black text-neutral-900 uppercase">5. Selesai Diperbaiki</h5>
                                    <p class="text-[11px] font-semibold text-neutral-500 mt-0.5">Penanganan fasilitas telah tuntas</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Footer -->
                <div class="no-print p-3.5 sm:p-5 border-t-2 border-neutral-900 bg-neutral-50 flex justify-end gap-2.5 sm:gap-3 sm:rounded-b-md shrink-0"
                    style="padding-bottom: max(0.875rem, env(safe-area-inset-bottom));">
                    <button type="button" @click="modalOpen=false" class="flex-1 sm:flex-none justify-center px-5 py-2.5 bg-white border-2 border-neutral-900 rounded-md text-xs font-extrabold uppercase tracking-wider text-neutral-900 hover:bg-neutral-100 transition shadow-[3px_3px_0_#a3a3a3] hover:translate-x-[1px] hover:translate-y-[1px] hover:shadow-[2px_2px_0_#a3a3a3] inline-flex items-center">
                        TUTUP
                    </button>
                    <button type="button" @click="window.print()" class="flex-1 sm:flex-none justify-center px-5 py-2.5 bg-neutral-900 text-white border-2 border-neutral-900 rounded-md text-xs font-black uppercase tracking-wider hover:bg-neutral-800 transition shadow-[3px_3px_0_#a3a3a3] hover:translate-x-[1px] hover:translate-y-[1px] hover:shadow-[2px_2px_0_#a3a3a3] inline-flex items-center">
                        <svg class="w-4 h-4 mr-2 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" /></svg>
                        CETAK BUKTI
                    </button>
                </div>
            </div>
        </div>
    </template>
</div>

@endsection
