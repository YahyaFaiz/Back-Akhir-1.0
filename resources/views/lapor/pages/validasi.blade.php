@extends('lapor.layouts.app')
@section('body-class', 'bg-white')
@section('content')

<script>
    function validasiManager() {
        return {
            reports: @json($reports ?? []),
            tag(s) {
                return ({
                    'Menunggu': 'bg-amber-50 text-amber-800 border-amber-300',
                    'Voting': 'bg-blue-50 text-blue-700 border-blue-200',
                    'Perbaikan': 'bg-indigo-50 text-indigo-700 border-indigo-200',
                    'Selesai': 'bg-emerald-50 text-emerald-700 border-emerald-200',
                    'Ditolak': 'bg-red-50 text-red-700 border-red-200'
                })[s] || 'bg-neutral-50 text-neutral-800 border-neutral-300';
            },
            modalOpen: false,
            selected: null,
            vote: null,
            comment: '',
            submitting: false,
            flash: '',
            mapInstance: null,

            init() {
                this.$nextTick(() => {
                    this.initMap();
                });
            },

            initMap() {
                if (typeof L === 'undefined') return;

                // Default center (Pontianak)
                let center = [-0.0562, 109.3445];
                if (this.reports.length > 0 && this.reports[0].lat && this.reports[0].lng) {
                    center = [this.reports[0].lat, this.reports[0].lng];
                }

                if (this.mapInstance) {
                    this.mapInstance.remove();
                    this.mapInstance = null;
                }

                this.mapInstance = L.map('map', {
                    zoomControl: true,
                    attributionControl: false
                }).setView(center, 15);

                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; OpenStreetMap contributors'
                }).addTo(this.mapInstance);

                // Add markers for all reports
                let bounds = [];
                this.reports.forEach(report => {
                    if (report.lat && report.lng) {
                        const marker = L.marker([report.lat, report.lng])
                            .addTo(this.mapInstance)
                            .bindPopup(`<b>${report.title}</b><br>${report.lokasi}`);
                        
                        bounds.push([report.lat, report.lng]);
                    }
                });

                if (bounds.length > 0) {
                    this.mapInstance.fitBounds(bounds, { padding: [20, 20] });
                }

                // Invalidate size agar peta ter-render sempurna tanpa ubin terpotong
                setTimeout(() => {
                    if (this.mapInstance) {
                        this.mapInstance.invalidateSize();
                    }
                }, 250);
            },

            openModal(item) {
                this.selected = item;
                this.modalOpen = true;
                this.vote = null;
                this.comment = '';
            },
            valid() { return this.vote && this.comment.trim().length >= 5 },
            calculateDistance(lat1, lon1, lat2, lon2) {
                const R = 6371e3; // metres
                const φ1 = lat1 * Math.PI/180;
                const φ2 = lat2 * Math.PI/180;
                const Δφ = (lat2-lat1) * Math.PI/180;
                const Δλ = (lon2-lon1) * Math.PI/180;

                const a = Math.sin(Δφ/2) * Math.sin(Δφ/2) +
                          Math.cos(φ1) * Math.cos(φ2) *
                          Math.sin(Δλ/2) * Math.sin(Δλ/2);
                const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));

                return R * c; // in metres
            },

            async submit() {
                if (!this.valid() || !this.selected) return;
                this.submitting = true;

                if (!navigator.geolocation) {
                    alert('Geolokasi tidak didukung oleh browser Anda.');
                    this.submitting = false;
                    return;
                }

                this.flash = 'Mengecek lokasi Anda...';

                const getPosition = () => new Promise((resolve, reject) => {
                    navigator.geolocation.getCurrentPosition(resolve, reject, { enableHighAccuracy: true });
                });

                try {
                    const pos = await getPosition();
                    const userLat = pos.coords.latitude;
                    const userLng = pos.coords.longitude;
                    
                    const distance = this.calculateDistance(userLat, userLng, this.selected.lat, this.selected.lng);
                    const maxRadius = 100;

                    if (distance > maxRadius) {
                        alert(`Anda harus berada dalam radius ${maxRadius} meter dari titik kerusakan untuk voting.\nJarak Anda saat ini: ${Math.round(distance)} meter.`);
                        this.submitting = false;
                        this.flash = '';
                        return;
                    }

                    this.flash = 'Mengirim data...';

                    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                    const res = await fetch(`/validasi/${this.selected.id}/vote`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify({
                            vote: this.vote,
                            comment: this.comment,
                            lat: userLat,
                            lng: userLng
                        })
                    });

                    const data = await res.json();
                    if (res.ok) {
                        this.flash = data.message;
                        this.selected.voting = data.voting; // Update local count if shown
                        this.modalOpen = false;
                    } else {
                        this.flash = data.message || 'Terjadi kesalahan.';
                    }
                } catch (e) {
                    console.error(e);
                    if (e.code === 1) {
                        alert('Akses lokasi ditolak. Aktifkan GPS untuk melakukan voting.');
                    } else if (e instanceof GeolocationPositionError) {
                        alert('Gagal membaca koordinat GPS Anda.');
                    } else {
                        this.flash = 'Koneksi gagal.';
                    }
                } finally {
                    this.submitting = false;
                    setTimeout(() => this.flash = '', 3000);
                }
            }
        }
    }
</script>

<div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8 py-6" x-data="validasiManager()" @keydown.escape.window="modalOpen=false">
    <style>
        [x-cloak] {
            display: none !important;
        }
    </style>

    <!-- HEADER -->
    <div class="flex items-center gap-3 mb-6">
        <a href="{{ url()->previous() }}"
            class="inline-flex items-center justify-center w-10 h-10 rounded-md border-2 border-neutral-500 bg-white hover:-translate-y-0.5 hover:translate-x-0.5 shadow-[3px_3px_0_#9ca3af] transition">
            <svg class="w-5 h-5 text-black" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
            </svg>
        </a>
        <div class="flex flex-col">
            <span
                class="text-[11px] font-bold tracking-widest uppercase border-2 border-neutral-300 text-neutral-800 px-2 py-0.5 rounded w-fit mb-1">
                VOTING
            </span>
            <h1 class="text-2xl font-black text-neutral-900 leading-tight uppercase tracking-wide">Lapor Masuk</h1>
        </div>
    </div>

    {{-- MAP LEAFLET (Disematkan 'relative z-0' & 'wire:ignore' untuk mengunci z-index) --}}
    <div class="mb-8 rounded-md overflow-hidden border-2 border-neutral-400 shadow-[6px_6px_0_#9ca3af] relative z-0 bg-neutral-200" style="height: 320px;" id="map" wire:ignore></div>

    <div class="flex items-center justify-between mb-6">
        <h2 class="text-sm font-bold text-neutral-900 uppercase tracking-wide border-l-4 border-black pl-2">Daftar Laporan Terkini</h2>
    </div>

    <!-- GRID CARDS -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <template x-for="item in reports" :key="item.id">
            <article class="bg-white border-2 border-neutral-400 shadow-[4px_4px_0_#9ca3af] rounded-md overflow-hidden hover:border-black transition duration-200 flex flex-col">
                <div class="h-48 border-b-2 border-neutral-400 bg-neutral-100 overflow-hidden relative">
                    <img :src="item.img" alt="" class="w-full h-full object-cover">
                    <!-- Status Badge on Image -->
                    <div class="absolute top-3 left-3">
                        <span class="inline-flex items-center px-2.5 py-1 text-xs font-bold rounded-sm border-2 shadow-[2px_2px_0_#171717]"
                            :class="tag(item.status)" x-text="item.status"></span>
                    </div>
                </div>
                
                <div class="p-5 space-y-3 flex-grow flex flex-col justify-between">
                    <div>
                        <h3 class="text-lg font-black text-neutral-900 leading-tight mb-2" x-text="item.title"></h3>
                        <div class="flex items-center gap-1.5 text-xs font-semibold text-neutral-600 mb-3">
                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            <span x-text="item.waktu"></span>
                        </div>
                        <p class="text-sm font-medium text-neutral-700" x-text="item.lokasi"></p>
                    </div>

                    <button @click="openModal(item)"
                        class="mt-4 w-full inline-flex items-center justify-center h-11 px-4 rounded-md bg-black text-white text-sm font-bold border-2 border-neutral-700 hover:-translate-y-0.5 hover:translate-x-0.5 shadow-[3px_3px_0_#9ca3af] transition">
                        <svg class="w-4 h-4 mr-2" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                        Lihat & Voting
                    </button>
                </div>
            </article>
        </template>
        <div x-show="reports.length === 0" class="col-span-full text-center py-12 bg-white rounded-md border-2 border-neutral-400 border-dashed">
            <svg class="w-10 h-10 text-neutral-400 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
            </svg>
            <p class="text-neutral-500 font-bold uppercase tracking-wide">Tidak ada laporan untuk divalidasi saat ini.</p>
        </div>
    </div>

    <!-- TOAST -->
    <div x-show="flash" x-transition
        class="fixed bottom-6 left-1/2 -translate-x-1/2 z-50 px-5 py-3 bg-neutral-900 text-white font-bold text-sm rounded-md border-2 border-neutral-900 shadow-[4px_4px_0_#a3a3a3]">
        <span x-text="flash"></span>
    </div>

    <!-- MODAL VOTING -->
    <template x-teleport="body">
        <div x-show="modalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4">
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
                class="relative mx-auto w-full max-w-lg bg-white border-2 border-neutral-900 shadow-[8px_8px_0_#171717] rounded-md z-10 flex flex-col max-h-[90vh] overflow-y-auto">

                <!-- Header -->
                <div class="flex items-center justify-between px-6 py-5 border-b-2 border-neutral-900 bg-neutral-50 sticky top-0 z-20">
                    <div>
                        <h3 class="text-xl font-black text-neutral-900 uppercase tracking-wide">Cast Your Vote</h3>
                        <p class="text-xs font-semibold text-neutral-500 mt-1 uppercase tracking-wide">Apakah kamu setuju laporan ini akurat?</p>
                    </div>
                    <button @click="modalOpen=false"
                        class="p-1.5 rounded-sm border-2 border-neutral-900 bg-white hover:bg-neutral-200 text-neutral-900 transition shadow-[2px_2px_0_#171717] hover:translate-x-[1px] hover:translate-y-[1px] hover:shadow-[1px_1px_0_#171717]" aria-label="Tutup">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Body -->
                <div class="px-6 py-6">
                    <div class="mb-5 bg-neutral-100 border-2 border-neutral-900 p-4 rounded-md shadow-[4px_4px_0_#a3a3a3]">
                        <p class="text-xs font-bold text-neutral-500 uppercase tracking-widest mb-1">Detail Laporan</p>
                        <h4 class="font-black text-neutral-900 text-lg leading-tight mb-2" x-text="selected?.title"></h4>
                        <div class="space-y-1 text-sm font-semibold text-neutral-700">
                            <p class="flex items-start"><span class="w-20 inline-block text-neutral-500">Lokasi:</span> <span x-text="selected?.lokasi || '-'"></span></p>
                            <p class="flex items-start"><span class="w-20 inline-block text-neutral-500">Waktu:</span> <span x-text="selected?.waktu || '-'"></span></p>
                        </div>
                    </div>

                    <!-- Foto Kerusakan -->
                    <template x-if="selected?.img">
                        <div class="mb-6 w-full h-56 overflow-hidden rounded-md border-2 border-neutral-900 shadow-[4px_4px_0_#a3a3a3] bg-neutral-200">
                            <img :src="selected.img" class="w-full h-full object-cover" alt="Foto Kerusakan">
                        </div>
                    </template>

                    <!-- Your Vote -->
                    <label class="text-sm font-black text-neutral-900 uppercase tracking-wide mb-3 block border-l-4 border-black pl-2">Pilihan Kamu</label>
                    <div class="flex gap-3 mb-6">
                        <!-- Setuju -->
                        <button type="button" @click="vote='setuju'"
                            :class="vote === 'setuju' ? 'bg-black text-white border-black shadow-[4px_4px_0_#171717] translate-y-[-2px] translate-x-[-2px]' : 'bg-white text-neutral-900 border-neutral-400 hover:border-black'"
                            class="flex-1 h-12 text-sm font-bold uppercase tracking-wide inline-flex items-center justify-center gap-2 rounded-md border-2 transition-all">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                            Setuju
                        </button>

                        <!-- Tidak Setuju -->
                        <button type="button" @click="vote='tidak'"
                            :class="vote === 'tidak' ? 'bg-red-600 text-white border-red-900 shadow-[4px_4px_0_#7f1d1d] translate-y-[-2px] translate-x-[-2px]' : 'bg-white text-neutral-900 border-neutral-400 hover:border-red-900 hover:text-red-700'"
                            class="flex-1 h-12 text-sm font-bold uppercase tracking-wide inline-flex items-center justify-center gap-2 rounded-md border-2 transition-all">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                            Tidak
                        </button>
                    </div>

                    <!-- Comment -->
                    <label class="text-sm font-black text-neutral-900 uppercase tracking-wide mb-2 block border-l-4 border-black pl-2">Alasan & Komentar <span class="text-red-600 ml-1 text-xs">*wajib</span></label>
                    <textarea x-model="comment" rows="3" placeholder="Mengapa Anda setuju/tidak setuju? Jelaskan secara detail..."
                        class="mt-1 w-full rounded-md border-2 px-4 py-3 text-sm font-medium transition-colors focus:outline-none focus:border-neutral-900 focus:ring-0 placeholder-neutral-400"
                        :class="comment.trim().length > 0 && comment.trim().length < 5 ? 'border-red-500' : 'border-neutral-400'"></textarea>
                    <p class="mt-1.5 text-[11px] font-bold tracking-wide uppercase" :class="comment.trim().length > 0 && comment.trim().length < 5 ? 'text-red-600' : 'text-neutral-500'">
                        Minimal 5 karakter.
                    </p>

                    <!-- Actions -->
                    <div class="mt-8 flex flex-col-reverse sm:flex-row sm:justify-end gap-3 pt-4 border-t-2 border-neutral-200">
                        <button @click="modalOpen=false" type="button"
                            class="inline-flex justify-center items-center px-6 h-11 text-sm font-bold uppercase tracking-wide rounded-md border-2 border-neutral-400 bg-white hover:bg-neutral-100 transition-colors">
                            Batal
                        </button>
                        <button type="button" @click="submit()" :disabled="!valid() || submitting"
                            :class="(!valid() || submitting) ? 'bg-neutral-300 text-neutral-500 border-neutral-400 cursor-not-allowed' : 'bg-blue-600 text-white border-neutral-900 hover:-translate-y-0.5 hover:translate-x-0.5 shadow-[4px_4px_0_#1e3a8a]'"
                            class="inline-flex justify-center items-center px-8 h-11 text-sm font-black uppercase tracking-wide rounded-md border-2 transition-all w-full sm:w-auto">
                            <span x-show="!submitting">Submit Vote</span>
                            <span x-show="submitting" class="flex items-center gap-2">
                                <svg class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                Mengirim...
                            </span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </template>
</div>

@endsection