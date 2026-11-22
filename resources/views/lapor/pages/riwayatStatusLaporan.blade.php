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

            init() {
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
                    attributionControl: false
                }).setView([this.selected.lat, this.selected.lng], 16);

                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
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
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
        <div class="flex items-center gap-3">
            <a href="{{ route('home') }}"
                class="inline-flex items-center justify-center w-10 h-10 rounded-md border-2 border-neutral-900 bg-white hover:translate-x-[2px] hover:translate-y-[2px] shadow-[3px_3px_0_#9ca3af] transition-all">
                <svg class="w-5 h-5 text-black" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
            </a>
            <div class="flex flex-col">
                <span class="text-[11px] font-black tracking-widest uppercase border-2 border-neutral-900 bg-neutral-100 text-neutral-900 px-2 py-0.5 rounded-sm w-fit mb-1">
                    RIWAYAT LAPORAN
                </span>
                <h1 class="text-2xl sm:text-3xl font-black uppercase tracking-tight text-neutral-900 leading-tight">Laporan Saya</h1>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-3 w-full md:w-auto">
            @auth
                @if(auth()->user()->isPelapor())
                    <a href="{{ route('user.settings') }}" class="inline-flex items-center justify-center gap-2 rounded-md border-2 border-neutral-400 bg-white text-neutral-900 px-4 py-2.5 text-xs font-extrabold uppercase tracking-wider shadow-[3px_3px_0_#9ca3af] hover:border-neutral-900 hover:bg-neutral-50 transition-all">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        Pengaturan Akun
                    </a>
                @endif
            @endauth
            <a href="{{ route('lapor') }}" class="inline-flex items-center justify-center gap-2 rounded-md border-2 border-neutral-900 bg-neutral-900 text-white px-5 py-2.5 text-xs font-black uppercase tracking-wider shadow-[4px_4px_0_#9ca3af] hover:bg-neutral-800 hover:translate-x-[2px] hover:translate-y-[2px] hover:shadow-[2px_2px_0_#9ca3af] transition-all">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
                Buat Laporan Baru
            </a>
        </div>
    </div>

    <!-- STATISTIK -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4 mb-6">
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

    <!-- FILTER & SEARCH -->
    <div class="bg-white rounded-md border-2 border-neutral-400 shadow-[4px_4px_0_#9ca3af] p-4 mb-6 flex flex-col md:flex-row justify-between items-center gap-4">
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
    <div class="space-y-5">
        <template x-for="item in filteredReports" :key="item.id">
            <div class="bg-white rounded-md border-2 border-neutral-400 shadow-[4px_4px_0_#9ca3af] overflow-hidden flex flex-col md:flex-row hover:border-neutral-900 transition duration-200">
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
        </template>

        <div x-show="filteredReports.length === 0" class="text-center py-12 bg-white rounded-md border-2 border-neutral-400 border-dashed">
            <svg class="w-10 h-10 text-neutral-400 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
            </svg>
            <p class="text-neutral-700 font-bold">Belum ada laporan yang ditemukan.</p>
            <p class="text-neutral-500 text-xs mt-1">Laporan yang Anda kirimkan saat login akan muncul secara otomatis di halaman ini.</p>
        </div>
    </div>

    <!-- MODAL DETAIL & TRACKING TIMELINE -->
    <template x-teleport="body">
        <div x-show="modalOpen" x-cloak class="riwayat-print-modal fixed inset-0 z-[100] flex items-center justify-center p-4 sm:p-6">
            <!-- Backdrop -->
            <div x-show="modalOpen" x-transition.opacity @click="modalOpen=false" class="riwayat-print-backdrop absolute inset-0 bg-black/70 backdrop-blur-sm"></div>

            <!-- Dialog -->
            <div x-show="modalOpen"
                x-transition:enter="ease-out duration-200"
                x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave="ease-in duration-150"
                x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                class="riwayat-print-dialog relative mx-auto w-full max-w-5xl bg-white border-2 border-neutral-900 shadow-[8px_8px_0_#171717] rounded-md z-10 flex flex-col max-h-[90dvh]">

                <!-- Header -->
                <div class="flex items-center justify-between px-6 py-4 border-b-2 border-neutral-900 bg-neutral-50">
                    <div>
                        <span class="font-mono text-xs font-bold text-neutral-600 block" x-text="selected?.kode + ' (ID #' + selected?.id + ')'"></span>
                        <h3 class="text-lg font-black text-neutral-900 uppercase tracking-wide flex items-center">
                            Bukti & Perkembangan Status Laporan
                        </h3>
                    </div>
                    <button type="button" @click="modalOpen=false" class="no-print p-1.5 rounded-sm border-2 border-neutral-900 bg-white hover:bg-neutral-200 text-neutral-900 transition shadow-[2px_2px_0_#171717] hover:translate-x-[1px] hover:translate-y-[1px] hover:shadow-[1px_1px_0_#171717]" aria-label="Tutup">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <!-- Body -->
                <div class="riwayat-print-body p-6 overflow-y-auto flex flex-col lg:flex-row gap-8">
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
                <div class="no-print p-5 border-t-2 border-neutral-900 bg-neutral-50 flex justify-end gap-3 rounded-b-md">
                    <button type="button" @click="modalOpen=false" class="px-5 py-2.5 bg-white border-2 border-neutral-900 rounded-md text-xs font-extrabold uppercase tracking-wider text-neutral-900 hover:bg-neutral-100 transition shadow-[3px_3px_0_#a3a3a3] hover:translate-x-[1px] hover:translate-y-[1px] hover:shadow-[2px_2px_0_#a3a3a3]">
                        TUTUP
                    </button>
                    <button type="button" @click="window.print()" class="px-5 py-2.5 bg-neutral-900 text-white border-2 border-neutral-900 rounded-md text-xs font-black uppercase tracking-wider hover:bg-neutral-800 transition shadow-[3px_3px_0_#a3a3a3] hover:translate-x-[1px] hover:translate-y-[1px] hover:shadow-[2px_2px_0_#a3a3a3] flex items-center">
                        <svg class="w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" /></svg>
                        CETAK BUKTI
                    </button>
                </div>
            </div>
        </div>
    </template>
</div>

@endsection
