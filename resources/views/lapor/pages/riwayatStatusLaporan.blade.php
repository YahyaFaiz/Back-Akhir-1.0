@extends('lapor.layouts.app')
@section('body-class', 'bg-white')
@section('content')

<script>
    function riwayatManager() {
        return {
            reports: @json($reports ?? []),
            filterStatus: 'Semua',
            searchQuery: '',
            modalOpen: false,
            selected: null,
            mapInstance: null,

            get filteredReports() {
                return this.reports.filter(r => {
                    const matchesFilter = this.filterStatus === 'Semua' || r.status === this.filterStatus;
                    const matchesSearch = r.judul.toLowerCase().includes(this.searchQuery.toLowerCase()) || 
                                          r.lokasi.toLowerCase().includes(this.searchQuery.toLowerCase());
                    return matchesFilter && matchesSearch;
                });
            },

            countStatus(status) {
                return this.reports.filter(r => r.status === status).length;
            },

            tagClass(status) {
                return {
                    'Menunggu': 'bg-yellow-100 text-yellow-800 border-yellow-300',
                    'Voting': 'bg-blue-100 text-blue-800 border-blue-300',
                    'Perbaikan': 'bg-purple-100 text-purple-800 border-purple-300',
                    'Selesai': 'bg-green-100 text-green-800 border-green-300',
                    'Ditolak': 'bg-red-100 text-red-800 border-red-300 line-through'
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
                if (!this.selected) return;

                if (this.mapInstance) {
                    this.mapInstance.remove();
                    this.mapInstance = null;
                }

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

<div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8 py-6" x-data="riwayatManager()" @keydown.escape.window="modalOpen=false">
    <style>
        [x-cloak] { display: none !important; }
    </style>

    <!-- HEADER -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 gap-4">
        <div class="flex items-center gap-3">
            <a href="{{ url()->previous() }}"
                class="inline-flex items-center justify-center w-10 h-10 rounded-md border border-neutral-500 bg-white hover:-translate-y-0.5 hover:translate-x-0.5 shadow-[3px_3px_0_#9ca3af] transition">
                <svg class="w-5 h-5 text-black" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
            </a>
            <div class="flex flex-col">
                <span class="text-[11px] tracking-widest uppercase border border-neutral-300 text-neutral-800 px-2 py-0.5 rounded w-fit mb-1">
                    RIWAYAT
                </span>
                <h1 class="text-2xl font-bold text-neutral-900 leading-tight">Laporan Saya</h1>
            </div>
        </div>
        <a href="{{ route('lapor') }}" class="inline-flex items-center gap-2 rounded-md border border-neutral-700 bg-black text-white px-4 py-2.5 text-sm font-semibold hover:-translate-y-0.5 hover:translate-x-0.5 shadow-[3px_3px_0_#9ca3af] transition">
            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
            Buat Laporan Baru
        </a>
    </div>

    <!-- STATISTIK -->
    <div class="grid grid-cols-2 md:grid-cols-5 gap-4 mb-6">
        <div class="bg-white rounded-md p-4 border border-neutral-400 shadow-[3px_3px_0_#9ca3af] flex flex-col justify-center items-center text-center">
            <span class="text-neutral-500 text-[10px] uppercase tracking-wider font-bold mb-1">TOTAL LAPORAN</span>
            <span class="text-2xl font-black text-neutral-900" x-text="reports.length"></span>
        </div>
        <div class="bg-white rounded-md p-4 border border-neutral-400 shadow-[3px_3px_0_#9ca3af] flex flex-col justify-center items-center text-center">
            <div class="flex items-center text-yellow-700 text-[10px] uppercase tracking-wider font-bold mb-1">
                <span class="mr-1">🔔</span> MENUNGGU
            </div>
            <span class="text-2xl font-black text-neutral-900" x-text="countStatus('Menunggu')"></span>
        </div>
        <div class="bg-white rounded-md p-4 border border-neutral-400 shadow-[3px_3px_0_#9ca3af] flex flex-col justify-center items-center text-center">
            <div class="flex items-center text-blue-700 text-[10px] uppercase tracking-wider font-bold mb-1">
                <span class="mr-1">🔵</span> VOTING
            </div>
            <span class="text-2xl font-black text-neutral-900" x-text="countStatus('Voting')"></span>
        </div>
        <div class="bg-white rounded-md p-4 border border-neutral-400 shadow-[3px_3px_0_#9ca3af] flex flex-col justify-center items-center text-center">
            <div class="flex items-center text-purple-700 text-[10px] uppercase tracking-wider font-bold mb-1">
                <span class="mr-1">🛠️</span> PERBAIKAN
            </div>
            <span class="text-2xl font-black text-neutral-900" x-text="countStatus('Perbaikan')"></span>
        </div>
        <div class="bg-white rounded-md p-4 border border-neutral-400 shadow-[3px_3px_0_#9ca3af] flex flex-col justify-center items-center text-center col-span-2 md:col-span-1">
            <div class="flex items-center text-green-700 text-[10px] uppercase tracking-wider font-bold mb-1">
                <span class="mr-1">✅</span> SELESAI
            </div>
            <span class="text-2xl font-black text-neutral-900" x-text="countStatus('Selesai')"></span>
        </div>
    </div>

    <!-- FILTER & SEARCH -->
    <div class="bg-white rounded-md border border-neutral-400 shadow-[3px_3px_0_#9ca3af] p-4 mb-6 flex flex-col md:flex-row justify-between items-center gap-4">
        <div class="flex flex-wrap gap-2 items-center w-full md:w-auto">
            <template x-for="status in ['Semua', 'Menunggu', 'Voting', 'Perbaikan', 'Selesai', 'Ditolak']" :key="status">
                <button @click="filterStatus = status" 
                    :class="filterStatus === status ? 'bg-black text-white border-black' : 'bg-white text-neutral-700 border-neutral-400 hover:bg-neutral-100'" 
                    class="px-3 py-1.5 border rounded-md text-xs font-semibold transition shadow-sm" x-text="status"></button>
            </template>
        </div>
        <div class="w-full md:w-64 relative">
            <input type="text" x-model="searchQuery" placeholder="Cari laporan..." class="w-full pl-9 pr-3 py-2 rounded-md border border-neutral-500 bg-white text-sm focus:outline-none focus:ring-1 focus:ring-neutral-900 shadow-sm">
            <svg class="h-4 w-4 text-neutral-500 absolute left-3 top-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>
        </div>
    </div>

    <!-- DAFTAR LAPORAN -->
    <div class="space-y-5">
        <template x-for="item in filteredReports" :key="item.id">
            <div class="bg-white rounded-md border border-neutral-400 shadow-[4px_4px_0_#9ca3af] overflow-hidden flex flex-col md:flex-row hover:border-black transition duration-200">
                <!-- Foto -->
                <div class="w-full md:w-48 h-48 md:h-auto border-b md:border-b-0 md:border-r border-neutral-400 relative bg-neutral-200 flex-shrink-0">
                    <img :src="item.img" class="w-full h-full object-cover" alt="Foto Laporan">
                </div>
                
                <!-- Info -->
                <div class="p-5 flex-grow flex flex-col justify-between">
                    <div>
                        <div class="flex flex-col md:flex-row justify-between items-start mb-3 gap-2">
                            <h3 class="text-lg font-bold text-neutral-900" x-text="item.judul"></h3>
                            <span class="inline-flex items-center px-2.5 py-1 rounded-sm text-xs font-semibold border shadow-sm flex-shrink-0" :class="tagClass(item.status)">
                                <span class="mr-1.5" x-text="tagIcon(item.status)"></span>
                                <span x-text="item.status"></span>
                            </span>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-y-2 text-sm mt-3">
                            <div class="flex"><span class="text-neutral-500 w-24 font-medium">Kategori</span><span class="text-neutral-800 font-semibold" x-text="': ' + item.kategori"></span></div>
                            <div class="flex"><span class="text-neutral-500 w-24 font-medium">Dikirim</span><span class="text-neutral-800" x-text="': ' + item.tanggal"></span></div>
                            <div class="flex"><span class="text-neutral-500 w-24 font-medium">Lokasi</span><span class="text-neutral-800" x-text="': ' + item.lokasi"></span></div>
                            <div class="flex">
                                <span class="text-neutral-500 w-24 font-medium">Dukungan</span>
                                <span class="text-neutral-800 font-semibold flex items-center">
                                    : <span class="ml-1" x-show="item.dukungan !== '-'">👍</span> <span class="ml-1" :class="item.dukungan !== '-' ? 'text-blue-600' : ''" x-text="item.dukungan"></span>
                                </span>
                            </div>
                            <div class="flex md:col-span-2 mt-1"><span class="text-neutral-500 w-24 font-medium">Catatan</span><span class="text-neutral-700 italic" x-text="': ' + item.catatan"></span></div>
                        </div>
                    </div>
                </div>
                
                <!-- Aksi -->
                <div class="w-full md:w-56 p-5 border-t md:border-t-0 md:border-l border-neutral-400 flex flex-col justify-center items-center bg-neutral-50">
                    <button @click="openModal(item)" class="w-full bg-black text-white px-4 py-3 rounded-md text-sm font-semibold border border-neutral-700 hover:-translate-y-0.5 hover:translate-x-0.5 shadow-[3px_3px_0_#9ca3af] transition flex justify-center items-center">
                        <svg class="w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                        Lacak Progres
                    </button>
                </div>
            </div>
        </template>
        
        <div x-show="filteredReports.length === 0" class="text-center py-12 bg-white rounded-md border border-neutral-400 border-dashed">
            <svg class="w-10 h-10 text-neutral-400 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
            </svg>
            <p class="text-neutral-500 font-medium">Tidak ada laporan yang ditemukan.</p>
        </div>
    </div>

    <!-- MODAL TRACKING TIMELINE -->
    <template x-teleport="body">
        <div x-show="modalOpen" x-cloak class="fixed inset-0 z-[100] flex items-center justify-center p-4 sm:p-0">
            <!-- Backdrop -->
            <div x-show="modalOpen" x-transition.opacity @click="modalOpen=false" class="absolute inset-0 bg-black/70 backdrop-blur-sm"></div>

            <!-- Dialog -->
            <div x-show="modalOpen" x-trap.inert.noscroll="modalOpen" 
                x-transition:enter="ease-out duration-200"
                x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave="ease-in duration-150"
                x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                class="relative mx-auto w-full max-w-5xl bg-white border-2 border-neutral-900 shadow-[8px_8px_0_#171717] rounded-md z-10 flex flex-col max-h-[90vh]">
                
                <!-- Header -->
                <div class="flex items-center justify-between px-6 py-4 border-b-2 border-neutral-900 bg-neutral-50">
                    <h3 class="text-lg font-black text-neutral-900 uppercase tracking-wide flex items-center">
                        <svg class="w-5 h-5 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" /></svg>
                        Lacak Progres Laporan
                    </h3>
                    <button @click="modalOpen=false" class="p-1.5 rounded-sm border-2 border-neutral-900 bg-white hover:bg-neutral-200 text-neutral-900 transition shadow-[2px_2px_0_#171717] hover:translate-x-[1px] hover:translate-y-[1px] hover:shadow-[1px_1px_0_#171717]">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <!-- Body -->
                <div class="p-6 overflow-y-auto flex flex-col lg:flex-row gap-8">
                    <!-- KIRI (Media & Peta) -->
                    <div class="w-full lg:w-[45%] space-y-6">
                        <!-- Foto -->
                        <div>
                            <span class="text-xs font-black uppercase tracking-widest text-neutral-600 mb-2 block border-l-4 border-black pl-2">Foto Bukti Kerusakan</span>
                            <div class="border-2 border-neutral-900 rounded-md overflow-hidden bg-neutral-100 shadow-[4px_4px_0_#a3a3a3]">
                                <img :src="selected?.img" class="w-full h-48 object-cover" alt="Preview">
                                <div class="bg-white px-3 py-2 text-xs font-bold text-neutral-900 flex items-center border-t-2 border-neutral-900">
                                    <svg class="w-4 h-4 mr-1 text-green-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                    Terverifikasi Kamera Langsung
                                </div>
                            </div>
                        </div>

                        <!-- Peta -->
                        <div>
                            <span class="text-xs font-black uppercase tracking-widest text-neutral-600 mb-2 block border-l-4 border-black pl-2">Lokasi Spasial (LBS)</span>
                            <div class="border-2 border-neutral-900 rounded-md overflow-hidden bg-neutral-100 shadow-[4px_4px_0_#a3a3a3]">
                                <div id="modalMap" class="h-48 w-full z-0 relative"></div>
                                <div class="bg-white px-3 py-2 text-xs font-semibold text-neutral-800 flex flex-col border-t-2 border-neutral-900">
                                    <span x-text="selected?.geotag"></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- KANAN (Info & Timeline) -->
                    <div class="w-full lg:w-[55%] flex flex-col">
                        <!-- Info Ringkas -->
                        <div class="bg-neutral-50 border-2 border-neutral-900 rounded-md p-5 mb-8 shadow-[4px_4px_0_#a3a3a3]">
                            <h4 class="font-black text-neutral-900 text-xl mb-2 leading-tight" x-text="selected?.judul"></h4>
                            <p class="text-sm font-medium text-neutral-700 mb-4" x-text="selected?.lokasi"></p>
                            
                            <div class="flex flex-wrap items-center gap-3">
                                <span class="inline-flex items-center px-2.5 py-1 rounded-sm text-xs font-bold border-2" :class="tagClass(selected?.status)">
                                    <span class="mr-1.5" x-text="tagIcon(selected?.status)"></span>
                                    <span class="uppercase tracking-wide" x-text="selected?.status"></span>
                                </span>
                                <template x-if="selected?.spk">
                                    <div class="text-xs font-bold text-neutral-900 bg-white border-2 border-neutral-900 px-2.5 py-1 rounded-sm shadow-[2px_2px_0_#171717]">
                                        No. SPK: <span x-text="selected.spk"></span>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <span class="text-xs font-black uppercase tracking-widest text-neutral-600 mb-5 block border-l-4 border-black pl-2">Timeline Penanganan</span>
                        
                        <!-- Timeline List -->
                        <div class="relative pl-7 space-y-7 flex-1 font-medium">
                            <!-- Garis Vertikal Latar -->
                            <div class="absolute left-[13px] top-2 bottom-2 w-1 bg-neutral-200 rounded-full"></div>
                            
                            <!-- Progres Dinamis (di atas garis latar) -->
                            <!-- Dihitung tinggi berdasarkan status -->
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
                                    <h5 class="text-sm font-black uppercase" :class="selected?.status === 'Ditolak' ? 'text-red-700' : 'text-neutral-900'">1. Laporan Terkirim</h5>
                                    <p class="text-[11px] font-semibold text-neutral-500 mt-1" x-text="selected?.tanggal + ' | LBS Terverifikasi'"></p>
                                </div>
                            </div>

                            <!-- Step 2 -->
                            <div class="relative">
                                <div class="absolute -left-[32px] w-7 h-7 rounded-full flex items-center justify-center border-[3px] z-10 shadow-[2px_2px_0_#a3a3a3]"
                                     :class="selected?.status === 'Ditolak' ? 'bg-red-600 border-red-600 text-white' : (['Menunggu', 'Voting', 'Perbaikan', 'Selesai'].includes(selected?.status) && selected?.status !== 'Menunggu' ? 'bg-neutral-900 border-neutral-900 text-white' : (selected?.status === 'Menunggu' ? 'bg-yellow-400 border-neutral-900 text-neutral-900' : 'bg-white border-neutral-300'))">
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
                                <div class="ml-3 transition-opacity" :class="['Menunggu', 'Ditolak'].includes(selected?.status) ? 'opacity-100' : (['Voting', 'Perbaikan', 'Selesai'].includes(selected?.status) ? 'opacity-100' : 'opacity-40')">
                                    <h5 class="text-sm font-black uppercase" :class="selected?.status === 'Ditolak' ? 'text-red-700' : 'text-neutral-900'">
                                        2. <span x-text="selected?.status === 'Ditolak' ? 'Ditolak Admin BMN' : 'Tinjauan Admin BMN'"></span>
                                    </h5>
                                    <p class="text-[11px] font-semibold text-neutral-500 mt-1" x-text="selected?.status === 'Ditolak' ? 'Laporan tidak memenuhi kriteria / ditolak.' : 'Verifikasi kelayakan laporan kerusakan'"></p>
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
                                <div class="ml-3 transition-opacity" :class="selected?.status === 'Voting' ? 'opacity-100' : (['Perbaikan', 'Selesai'].includes(selected?.status) ? 'opacity-100' : 'opacity-40')">
                                    <h5 class="text-sm font-black text-neutral-900 uppercase">3. Voting Publik</h5>
                                    <p class="text-[11px] font-semibold text-neutral-500 mt-1">Mengumpulkan dukungan prioritas</p>
                                </div>
                            </div>

                            <!-- Step 4 -->
                            <div class="relative" x-show="selected?.status !== 'Ditolak'">
                                <div class="absolute -left-[32px] w-7 h-7 rounded-full flex items-center justify-center border-[3px] z-10 shadow-[2px_2px_0_#a3a3a3]"
                                     :class="selected?.status === 'Selesai' ? 'bg-neutral-900 border-neutral-900 text-white' : (selected?.status === 'Perbaikan' ? 'bg-purple-400 border-neutral-900 text-neutral-900' : 'bg-white border-neutral-300')">
                                    <template x-if="selected?.status === 'Selesai'">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="4"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                    </template>
                                    <template x-if="selected?.status === 'Perbaikan'">
                                        <div class="w-2.5 h-2.5 rounded-full bg-neutral-900 animate-pulse"></div>
                                    </template>
                                </div>
                                <div class="ml-3 transition-opacity" :class="selected?.status === 'Perbaikan' ? 'opacity-100' : (selected?.status === 'Selesai' ? 'opacity-100' : 'opacity-40')">
                                    <h5 class="text-sm font-black text-neutral-900 uppercase">4. Dalam Perbaikan</h5>
                                    <p class="text-[11px] font-semibold text-neutral-500 mt-1">Penugasan teknisi dan eksekusi SPK</p>
                                </div>
                            </div>

                            <!-- Step 5 -->
                            <div class="relative" x-show="selected?.status !== 'Ditolak'">
                                <div class="absolute -left-[32px] w-7 h-7 rounded-full flex items-center justify-center border-[3px] z-10 shadow-[2px_2px_0_#a3a3a3]"
                                     :class="selected?.status === 'Selesai' ? 'bg-green-500 border-neutral-900 text-white' : 'bg-white border-neutral-300'">
                                    <template x-if="selected?.status === 'Selesai'">
                                        <svg class="w-4 h-4 text-neutral-900" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="4"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                    </template>
                                </div>
                                <div class="ml-3 transition-opacity" :class="selected?.status === 'Selesai' ? 'opacity-100' : 'opacity-40'">
                                    <h5 class="text-sm font-black text-neutral-900 uppercase">5. Selesai Diperbaiki</h5>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Footer -->
                <div class="p-5 border-t-2 border-neutral-900 bg-neutral-50 flex justify-end gap-3 rounded-b-md">
                    <button @click="modalOpen=false" class="px-5 py-2.5 bg-white border-2 border-neutral-900 rounded-md text-sm font-bold text-neutral-900 hover:bg-neutral-100 transition shadow-[3px_3px_0_#a3a3a3] hover:translate-x-[1px] hover:translate-y-[1px] hover:shadow-[2px_2px_0_#a3a3a3]">
                        TUTUP
                    </button>
                    <button class="px-5 py-2.5 bg-black text-white border-2 border-black rounded-md text-sm font-bold hover:bg-neutral-800 transition shadow-[3px_3px_0_#a3a3a3] hover:translate-x-[1px] hover:translate-y-[1px] hover:shadow-[2px_2px_0_#a3a3a3] flex items-center">
                        <svg class="w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z" /></svg>
                        CETAK BUKTI
                    </button>
                </div>
            </div>
        </div>
    </template>
</div>

<!-- Sertakan Leaflet -->
@include('lapor.partials.mapLeaflet')

@endsection