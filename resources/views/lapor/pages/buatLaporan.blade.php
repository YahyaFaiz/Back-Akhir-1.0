@extends('lapor.layouts.app')

@section('content')
    <style>
        #mapPicker:focus {
            outline: none;
        }
        @media (min-width: 640px) {
            .desktop-always-show {
                display: block !important;
            }
            .desktop-always-show-flex {
                display: flex !important;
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

    <div class="mx-auto max-w-3xl sm:px-6 lg:px-8 py-2 sm:py-4" x-data="pinesForm()" x-init="init()"
        @keydown.window.escape="if (duplicateModal.previewImageUrl) { duplicateModal.previewImageUrl = null } else if (duplicateModal.open && !duplicateModal.supportingId) { duplicateModal.open = false } else if (captureCheck.showModal) { captureCheck.showModal = false } else if (map.open) { closeMapModal() } else if (camera.open) { closeCamera() }"
        x-cloak>

        <!-- HEADER -->
        @include('lapor.partials.buatLaporan.header')

        <!-- FLASH MESSAGES & VALIDATION ERRORS (CONTROLLED COMIC STYLE) -->
        @if (session('success'))
            <div x-data="{ show: true }" x-show="show" x-transition
                class="mb-6 rounded-md border-2 border-neutral-900 bg-emerald-50 p-4 text-emerald-900 shadow-[4px_4px_0_#171717]">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <span
                            class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-sm border-2 border-neutral-900 bg-emerald-600 text-white font-black text-xs">
                            ✓
                        </span>
                        <div>
                            <p class="text-xs font-black uppercase tracking-wider text-neutral-900">Laporan Terkirim</p>
                            <p class="mt-0.5 text-sm font-semibold text-emerald-800">{{ session('success') }}</p>
                        </div>
                    </div>
                    <button type="button" @click="show = false"
                        class="rounded-sm border-2 border-neutral-900 bg-white px-2 py-0.5 text-xs font-black text-neutral-900 shadow-[2px_2px_0_#171717] hover:translate-x-[1px] hover:translate-y-[1px] hover:shadow-[1px_1px_0_#171717] transition-all"
                        aria-label="Tutup notifikasi">
                        ✕
                    </button>
                </div>
            </div>
        @endif

        @if (session('error'))
            <div x-data="{ show: true }" x-show="show" x-transition
                class="mb-6 rounded-md border-2 border-red-600 bg-red-50 p-4 text-red-900 shadow-[4px_4px_0_#171717]">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <span
                            class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-sm border-2 border-neutral-900 bg-red-600 text-white font-black text-xs">
                            !
                        </span>
                        <div>
                            <p class="text-xs font-black uppercase tracking-wider text-red-800">Pengiriman Ditolak</p>
                            <p class="mt-0.5 text-sm font-semibold text-red-700">{{ session('error') }}</p>
                        </div>
                    </div>
                    <button type="button" @click="show = false"
                        class="rounded-sm border-2 border-neutral-900 bg-white px-2 py-0.5 text-xs font-black text-neutral-900 shadow-[2px_2px_0_#171717] hover:translate-x-[1px] hover:translate-y-[1px] hover:shadow-[1px_1px_0_#171717] transition-all"
                        aria-label="Tutup peringatan">
                        ✕
                    </button>
                </div>
            </div>
        @endif

        @if ($errors->any())
            <div x-data="{ show: true }" x-show="show" x-transition
                class="mb-6 rounded-md border-2 border-red-600 bg-red-50 p-4 text-red-900 shadow-[4px_4px_0_#171717]">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <span
                            class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-sm border-2 border-neutral-900 bg-red-600 text-white font-black text-xs">
                            !
                        </span>
                        <div>
                            <p class="text-xs font-black uppercase tracking-wider text-red-800">Periksa Input Formulir</p>
                            <ul class="mt-1.5 list-disc pl-4 space-y-0.5 text-xs font-bold text-red-700">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                    <button type="button" @click="show = false"
                        class="rounded-sm border-2 border-neutral-900 bg-white px-2 py-0.5 text-xs font-black text-neutral-900 shadow-[2px_2px_0_#171717] hover:translate-x-[1px] hover:translate-y-[1px] hover:shadow-[1px_1px_0_#171717] transition-all"
                        aria-label="Tutup daftar kesalahan">
                        ✕
                    </button>
                </div>
            </div>
        @endif

        <!-- GATE PEMERIKSAAN LOKASI SEBELUM MASUK HALAMAN BUAT LAPORAN -->
        <div x-show="!entryGate.allowed" x-transition
            class="mb-8 rounded-md border-2 bg-white p-6 sm:p-8 shadow-[6px_6px_0_#171717]"
            :class="entryGate.checking ? 'border-neutral-900' : 'border-red-600 bg-red-50/40'">

            <!-- State: Sedang Memeriksa GPS -->
            <template x-if="entryGate.checking">
                <div class="flex flex-col items-center text-center py-6 space-y-4">
                    <div class="relative flex h-16 w-16 items-center justify-center rounded-md border-2 border-neutral-900 bg-amber-50 shadow-[4px_4px_0_#171717]">
                        <span class="animate-ping absolute inline-flex h-10 w-10 rounded-full bg-amber-400 opacity-40"></span>
                        <svg class="relative w-8 h-8 text-neutral-900 animate-pulse" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.242-4.243a8 8 0 1111.314 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </div>
                    <div class="space-y-1.5 max-w-lg">
                        <span class="inline-block rounded-sm border-2 border-neutral-900 bg-amber-100 px-2.5 py-0.5 text-[11px] font-black uppercase tracking-wider text-neutral-900">
                            Verifikasi Zona Kampus UNTAN
                        </span>
                        <h2 class="text-xl sm:text-2xl font-black uppercase tracking-tight text-neutral-900" x-text="entryGate.title"></h2>
                        <p class="text-sm font-medium text-neutral-600 leading-relaxed" x-text="entryGate.message"></p>
                    </div>
                </div>
            </template>

            <!-- State: Akses Ditolak (Di Luar Zona / GPS Ditolak / Akurasi Rendah / Polygon Kosong) -->
            <template x-if="!entryGate.checking">
                <div class="space-y-5">
                    <div class="flex flex-col sm:flex-row items-start gap-4">
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-md border-2 border-neutral-900 bg-red-600 text-white shadow-[3px_3px_0_#171717]">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                        </div>
                        <div class="space-y-2 flex-1">
                            <span class="inline-block rounded-sm border-2 border-neutral-900 bg-red-600 px-2.5 py-0.5 text-[11px] font-black uppercase tracking-wider text-white">
                                Akses Buat Laporan Dibatasi
                            </span>
                            <h2 class="text-xl sm:text-2xl font-black uppercase tracking-tight text-neutral-900" x-text="entryGate.title"></h2>
                            <p class="text-sm font-semibold text-neutral-800 leading-relaxed" x-text="entryGate.message"></p>

                            <template x-if="gps.lat && gps.lng">
                                <div class="mt-3 rounded-sm border-2 border-neutral-400 bg-white p-3 text-xs font-mono text-neutral-700 space-y-1">
                                    <div><span class="font-bold text-neutral-900">Koordinat Terdeteksi:</span> <span x-text="gps.lat + ', ' + gps.lng"></span></div>
                                    <template x-if="gps.accuracy !== null">
                                        <div><span class="font-bold text-neutral-900">Akurasi GPS:</span> ±<span x-text="Math.round(gps.accuracy)"></span> meter (Maksimal ±<span x-text="maxGpsAccuracy"></span> meter)</div>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3 pt-2 border-t-2 border-neutral-300">
                        <button type="button" @click="verifyEntryLocation()"
                            class="inline-flex items-center justify-center gap-2 rounded-sm border-2 border-neutral-900 bg-neutral-900 px-5 py-2.5 text-xs font-black uppercase tracking-wider text-white shadow-[4px_4px_0_#9ca3af] hover:bg-neutral-800 hover:translate-x-[2px] hover:translate-y-[2px] hover:shadow-[2px_2px_0_#9ca3af] transition-all">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                            </svg>
                            Periksa Ulang Lokasi
                        </button>
                        <a href="{{ route('home') }}"
                            class="inline-flex items-center justify-center rounded-sm border-2 border-neutral-400 bg-white px-4 py-2.5 text-xs font-extrabold uppercase tracking-wider text-neutral-900 shadow-[3px_3px_0_#9ca3af] hover:border-neutral-900 hover:bg-neutral-50 transition-all">
                            Kembali ke Beranda
                        </a>
                    </div>
                </div>
            </template>
        </div>

        <!-- CARD FORM BUAT LAPORAN (HANYA AKTIF JIKA PENGGUNA DI DALAM ZONA UNTAN) -->
        <form x-ref="form" x-show="entryGate.allowed" method="POST" action="{{ route('lapor.store') }}" enctype="multipart/form-data"
            @submit.prevent="submitForm()"
            class="bg-white rounded-md border-2 border-neutral-400 shadow-[4px_4px_0_#9ca3af] p-4 sm:p-6 md:p-8 flex flex-col gap-4 sm:gap-7">
            @csrf

            <!-- 1. STATUS ZONA UNTAN RINGKAS (Mobile & Desktop) -->
            <div class="order-1 sm:order-1">
                <div>
                    <template x-if="!captureCheck.blocked">
                        <div class="space-y-1.5">
                            <div class="rounded-sm border-2 border-neutral-900 px-3 py-2 flex items-center justify-between gap-2 shadow-[2px_2px_0_#171717]"
                                :class="captureCheck.checking ? 'bg-amber-50 text-amber-950' : 'bg-emerald-50 text-emerald-950'">
                                <div class="flex items-center gap-1.5 min-w-0 text-xs font-extrabold">
                                    <span x-show="!captureCheck.checking" class="inline-block h-2 w-2 rounded-full bg-emerald-600 shrink-0"></span>
                                    <span x-show="captureCheck.checking" class="inline-block h-2.5 w-2.5 rounded-full bg-amber-500 animate-ping shrink-0"></span>
                                    <span class="truncate"
                                        x-text="captureCheck.checking ? 'Memverifikasi GPS...' : 'Dalam Zona UNTAN'"></span>
                                    <template x-if="!captureCheck.checking && gps.accuracy !== null">
                                        <span class="font-mono text-[11px] font-bold text-neutral-700 shrink-0">
                                            · Akurasi ±<span x-text="Math.round(gps.accuracy)"></span>m
                                        </span>
                                    </template>
                                </div>
                                <button type="button"
                                    @click="showGpsInfo = !showGpsInfo"
                                    :aria-expanded="showGpsInfo.toString()"
                                    aria-label="Informasi ketentuan lokasi"
                                    class="shrink-0 inline-flex h-5 w-5 items-center justify-center rounded-full border border-neutral-900 bg-white text-[10px] font-black text-neutral-900 cursor-pointer">
                                    i
                                </button>
                            </div>
                            <div x-show="showGpsInfo" x-transition x-cloak
                                class="rounded-md border-2 border-neutral-300 bg-neutral-50 px-3 py-2 text-[11px] font-semibold text-neutral-700 leading-snug">
                                Pastikan foto diambil langsung di lokasi kerusakan dan perangkat tetap berada di dalam area kampus UNTAN hingga laporan dikirim.
                            </div>
                        </div>
                    </template>

                    <!-- Ketika GPS bermasalah / ditolak: Tampilkan peringatan penuh tanpa disembunyikan -->
                    <template x-if="captureCheck.blocked">
                        <div class="rounded-md border-2 border-red-600 bg-red-50 px-3.5 py-3 text-red-900 shadow-[3px_3px_0_#171717] space-y-1.5">
                            <div class="flex items-start gap-2.5">
                                <span class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-sm border-2 border-neutral-900 bg-red-600 text-white text-[11px] font-black mt-0.5">!</span>
                                <div class="text-xs space-y-0.5 min-w-0">
                                    <span class="font-black uppercase tracking-wider block text-red-900" x-text="captureCheck.title"></span>
                                    <span class="font-semibold text-red-800 block leading-snug" x-text="captureCheck.message"></span>
                                    <template x-if="gps.accuracy !== null">
                                        <span class="inline-block mt-1 rounded-xs border border-neutral-900 bg-white px-1.5 py-0.5 font-mono text-[10px] font-bold text-neutral-900">
                                            Akurasi saat ini: ±<span x-text="Math.round(gps.accuracy)"></span>m
                                        </span>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <!-- JUDUL LAPORAN + REKOMENDASI JUDUL CEPAT (Mobile: setelah Foto/Kategori agar Camera-First; Desktop: posisi asli ke-2) -->
            <div class="order-4 sm:order-2 space-y-2" id="section-judul">
                <div class="flex items-center justify-between gap-2">
                    <label class="block text-xs font-black uppercase tracking-wider text-neutral-800" for="judul">
                        Judul Laporan <span class="text-red-600">*</span>
                    </label>
                    <span class="font-mono text-[10px] font-bold text-neutral-400" x-text="`${(judulText || '').length}/60`"></span>
                </div>
                <input id="judul" x-ref="judulInput" x-model="judulText" name="judul" type="text" maxlength="60" value="{{ old('judul') }}"
                    @input="fieldErrors.judul = ''; resetDuplicateConfirmationIfChanged()"
                    placeholder="Contoh: Lampu taman mati / Proyektor kelas rusak"
                    :class="fieldErrors.judul ? 'border-red-600 bg-red-50/40' : 'border-neutral-400 bg-white'"
                    class="w-full rounded-sm border-2 px-3.5 sm:px-4 py-2.5 sm:py-3 text-sm font-medium text-neutral-900 focus:border-neutral-900 focus:outline-none transition-all">

                <!-- Chip Rekomendasi Judul Cepat -->
                <div x-show="titleSuggestions.length > 0" class="flex items-center gap-1.5 overflow-x-auto no-scrollbar pt-0.5">
                    <span class="text-[10px] font-extrabold uppercase tracking-wider text-neutral-500 shrink-0">Saran:</span>
                    <template x-for="sug in titleSuggestions" :key="sug">
                        <button type="button"
                            @click="applyTitleSuggestion(sug)"
                            class="shrink-0 rounded-sm border border-neutral-400 bg-neutral-50 hover:border-neutral-900 hover:bg-neutral-100 px-2 py-0.5 text-[11px] font-bold text-neutral-800 transition cursor-pointer"
                            x-text="sug"></button>
                    </template>
                </div>

                <div x-show="fieldErrors.judul" x-transition x-cloak
                    class="border-2 border-red-600 bg-red-50 text-red-700 text-xs font-bold p-3 rounded-md shadow-[2px_2px_0_#171717] flex items-center gap-2">
                    <span class="inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-sm bg-red-600 text-white font-black text-[10px]">!</span>
                    <span x-text="fieldErrors.judul"></span>
                </div>
            </div>

            <!-- MEDIA & LOKASI (Camera-First pada Mobile; Grid 2 Kolom pada Desktop) -->
            <div class="order-2 sm:order-3 space-y-2.5 sm:space-y-3" id="section-media-lokasi">
                <label class="block text-xs font-black uppercase tracking-wider text-neutral-800">
                    Media Bukti Foto & Lokasi GPS <span class="text-red-600">*</span>
                </label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 sm:gap-4">
                    <!-- 1 & 2. Pengambilan & Preview Foto -->
                    <div :class="[
                            fieldErrors.photo ? 'border-red-600 bg-red-50/30' : 'border-neutral-400 bg-neutral-50',
                            photoData ? 'h-48 sm:h-auto sm:min-h-[190px]' : 'min-h-[132px] sm:min-h-[190px]'
                        ]"
                        class="relative rounded-md border-2 border-dashed p-3.5 sm:p-4 flex flex-col items-center justify-center text-center overflow-hidden group">
                        <template x-if="!photoData">
                            <div class="space-y-2.5 w-full flex flex-col items-center">
                                <div class="hidden sm:flex mx-auto w-12 h-12 bg-white border-2 border-neutral-400 rounded-full items-center justify-center shadow-[2px_2px_0_#9ca3af]">
                                    <svg class="w-6 h-6 text-neutral-700" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                </div>
                                <button type="button" @click="openCamera()"
                                    class="w-full sm:w-auto inline-flex items-center justify-center gap-2 rounded-md border-2 border-neutral-900 bg-black text-white px-5 py-3 sm:px-4 sm:py-2.5 text-xs font-black uppercase tracking-wider shadow-[3px_3px_0_#9ca3af] hover:translate-x-[1px] hover:translate-y-[1px] hover:shadow-[1px_1px_0_#9ca3af] transition-all">
                                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.3">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                    <span>Ambil Foto</span>
                                </button>
                                <span class="text-[11px] font-semibold text-neutral-500 sm:hidden">Kamera langsung · Otomatis dikompresi</span>
                            </div>
                        </template>
                        <template x-if="photoData">
                            <div class="absolute inset-0 w-full h-full">
                                <img :src="photoData" alt="preview" class="w-full h-full object-cover">
                                <template x-if="photoMeta && photoMeta.sizeFormatted">
                                    <div class="absolute top-2.5 left-2.5 z-10 pointer-events-none">
                                        <span class="inline-flex items-center gap-1 rounded-sm border border-neutral-900 bg-white/95 px-2 py-0.5 font-mono text-[10px] font-black uppercase text-neutral-900 shadow-[2px_2px_0_#171717]"
                                            x-text="`${(photoMeta.extension || 'jpg').toUpperCase()} • ${photoMeta.width}×${photoMeta.height} • ${photoMeta.sizeFormatted}`"></span>
                                    </div>
                                </template>
                                <div class="absolute inset-0 bg-gradient-to-t from-black/75 via-transparent to-transparent sm:bg-black/50 sm:backdrop-blur-xs opacity-100 sm:opacity-0 sm:group-hover:opacity-100 flex items-end sm:items-center justify-center p-3 transition-opacity">
                                    <button type="button" @click="openCamera(true)"
                                        class="inline-flex items-center gap-1.5 rounded-md border-2 border-neutral-900 bg-white text-neutral-900 px-3.5 py-2 text-xs font-black uppercase tracking-wider shadow-[2px_2px_0_#171717] hover:bg-neutral-100 transition">
                                        <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.3">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                                        </svg>
                                        <span>Ubah Foto</span>
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>

                    <!-- 3 & 4. MOBILE: Baris Ringkas Lokasi Gedung + Tombol Ubah Titik -->
                    <div :class="fieldErrors.location ? 'border-red-600 bg-red-50/40' : 'border-neutral-400 bg-neutral-50'"
                        class="sm:hidden rounded-md border-2 px-3 py-2.5 flex items-center justify-between gap-2 shadow-[2px_2px_0_#9ca3af]">
                        <div class="flex items-center gap-2 min-w-0">
                            <svg class="w-4 h-4 text-neutral-900 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <div class="min-w-0">
                                <span class="block text-xs font-extrabold text-neutral-900 truncate"
                                    x-text="building || faculty || (gps.lat && gps.lng ? 'Kawasan Kampus UNTAN' : 'Lokasi otomatis saat ambil foto')"></span>
                                <span x-show="building && faculty" class="block text-[10px] font-semibold text-neutral-500 truncate"
                                    x-text="faculty"></span>
                            </div>
                        </div>
                        <button type="button" @click="openMapModal()" :disabled="!gps.lat || !gps.lng || captureCheck.blocked"
                            class="shrink-0 inline-flex items-center gap-1 rounded-sm border-2 border-neutral-900 bg-white px-2.5 py-1.5 text-[11px] font-black uppercase tracking-wide text-neutral-900 shadow-[2px_2px_0_#171717] active:translate-x-[1px] active:translate-y-[1px] disabled:opacity-50 disabled:cursor-not-allowed transition">
                            <span>Ubah Titik</span>
                        </button>
                    </div>

                    <!-- DESKTOP: Kotak Detail Lokasi GPS Lengkap -->
                    <div :class="fieldErrors.location ? 'border-red-600 bg-red-50/30' : 'border-neutral-400 bg-white'"
                        class="hidden sm:flex rounded-md border-2 p-4 flex-col justify-between min-h-[190px] shadow-[2px_2px_0_#9ca3af]">
                        <div>
                            <div class="text-[11px] font-extrabold text-neutral-500 uppercase tracking-wider mb-3">Detail Lokasi GPS</div>
                            <template x-if="gps.lat && gps.lng">
                                <div class="space-y-2.5 text-sm">
                                    <div class="flex gap-2.5 items-start">
                                        <svg class="w-4 h-4 text-black mt-0.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" /></svg>
                                        <div>
                                            <span class="block font-bold text-black leading-tight" x-text="building || 'Gedung tidak diketahui'"></span>
                                            <span class="block text-xs text-neutral-600 mt-0.5" x-text="faculty || 'Fakultas tidak diketahui'"></span>
                                        </div>
                                    </div>
                                    <div class="flex gap-2.5 items-center text-xs font-mono text-neutral-600">
                                        <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.242-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
                                        <span><span x-text="gps.lat"></span>, <span x-text="gps.lng"></span></span>
                                    </div>
                                </div>
                            </template>
                            <template x-if="!gps.lat || !gps.lng">
                                <div class="text-sm text-neutral-500 italic mt-2">
                                    Lokasi terdeteksi otomatis setelah ambil foto.
                                </div>
                            </template>
                        </div>
                        
                        <button type="button" @click="openMapModal()" :disabled="!gps.lat || !gps.lng || captureCheck.blocked"
                            class="mt-4 w-full inline-flex justify-center items-center gap-2 rounded-md border-2 border-neutral-400 bg-neutral-50 px-4 py-2 text-xs font-extrabold uppercase tracking-wider text-black hover:border-neutral-900 hover:bg-neutral-100 disabled:opacity-50 disabled:cursor-not-allowed transition">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 7l9-4 9 4-9 4-9-4z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 17l9 4 9-4" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l9 4 9-4" />
                            </svg>
                            <span>Perbaiki Map</span>
                        </button>
                    </div>
                </div>

                <!-- Pesan Error Inline Foto -->
                <div x-show="fieldErrors.photo" x-transition x-cloak
                    class="border-2 border-red-600 bg-red-50 text-red-700 text-xs font-bold p-3 rounded-md shadow-[2px_2px_0_#171717] flex items-center gap-2">
                    <span class="inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-sm bg-red-600 text-white font-black text-[10px]">!</span>
                    <span x-text="fieldErrors.photo"></span>
                </div>

                <!-- Pesan Error Inline Lokasi -->
                <div x-show="fieldErrors.location" x-transition x-cloak
                    class="border-2 border-red-600 bg-red-50 text-red-700 text-xs font-bold p-3 rounded-md shadow-[2px_2px_0_#171717] flex items-center gap-2">
                    <span class="inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-sm bg-red-600 text-white font-black text-[10px]">!</span>
                    <span x-text="fieldErrors.location"></span>
                </div>
            </div>

            <!-- KATEGORI, SUBKATEGORI, & TINGKAT DAMPAK KERUSAKAN -->
            <div class="order-3 sm:order-5" id="section-kategori">
                @include('lapor.partials.buatLaporan.kategori')
            </div>

            <!-- DETAIL LOKASI INDOOR: LANTAI & NAMA/KODE RUANGAN (Tampil saat kategori Indoor dipilih; Sembunyi & dikosongkan saat Outdoor) -->
            <div x-show="categoryOpen && Boolean(category) && !isOutdoorArea" x-transition x-cloak
                id="section-indoor-lokasi"
                class="order-5 sm:order-4 rounded-md border-2 border-neutral-400 bg-neutral-50/70 p-3.5 sm:p-4 shadow-[3px_3px_0_#9ca3af] space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-1.5">
                    <span class="text-xs font-black uppercase tracking-wider text-neutral-900">
                        Detail Lokasi dalam Gedung (Indoor)
                    </span>
                    <span class="text-[10px] font-bold uppercase tracking-wide text-neutral-500">
                        Membantu teknisi & mencegah laporan ganda
                    </span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <!-- A. Lantai -->
                    <div class="space-y-1.5">
                        <label class="block text-xs font-black uppercase tracking-wider text-neutral-800" for="lantai">
                            Lantai <span class="text-neutral-500 font-bold">(Jika di Gedung)</span>
                        </label>
                        <div class="relative">
                            <select id="lantai"
                                x-model="lantaiText"
                                name="lantai"
                                :disabled="isOutdoorArea"
                                @change="fieldErrors.lantai = ''; resetDuplicateConfirmationIfChanged()"
                                :class="fieldErrors.lantai ? 'border-red-600 bg-red-50/40' : 'border-neutral-400 bg-white'"
                                class="w-full appearance-none rounded-sm border-2 px-3.5 py-2.5 pr-9 text-sm font-semibold text-neutral-900 focus:border-neutral-900 focus:outline-none transition-all cursor-pointer">
                                <option value="">-- Pilih Lantai --</option>
                                <template x-for="fl in floorOptions" :key="fl">
                                    <option :value="fl" x-text="fl" :selected="lantaiText === fl"></option>
                                </template>
                            </select>
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3 text-neutral-600">
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </div>
                        </div>
                    </div>

                    <!-- B. Nama atau Kode Ruangan -->
                    <div class="space-y-1.5">
                        <label class="block text-xs font-black uppercase tracking-wider text-neutral-800" for="ruangan">
                            Nama / Kode Ruangan
                        </label>
                        <input id="ruangan"
                            x-model="ruanganText"
                            name="ruangan"
                            type="text"
                            maxlength="100"
                            :disabled="isOutdoorArea"
                            @input="fieldErrors.ruangan = ''; resetDuplicateConfirmationIfChanged()"
                            value="{{ old('ruangan') }}"
                            placeholder="Contoh: B203, Lab Komputer, Toilet Pria"
                            :class="fieldErrors.ruangan ? 'border-red-600 bg-red-50/40' : 'border-neutral-400 bg-white'"
                            class="w-full rounded-sm border-2 px-3.5 py-2.5 text-sm font-medium text-neutral-900 focus:border-neutral-900 focus:outline-none transition-all">
                    </div>
                </div>

                <div x-show="fieldErrors.lantai || fieldErrors.ruangan" x-transition x-cloak
                    class="border-2 border-red-600 bg-red-50 text-red-700 text-xs font-bold p-2.5 rounded-md shadow-[2px_2px_0_#171717] flex items-center gap-2">
                    <span class="inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-sm bg-red-600 text-white font-black text-[10px]">!</span>
                    <span x-text="fieldErrors.lantai || fieldErrors.ruangan"></span>
                </div>
            </div>

            <!-- TOMBOL TOGGLE CATATAN TAMBAHAN KHUSUS MOBILE (Progressive Disclosure) -->
            <div class="order-6 sm:hidden">
                <button type="button"
                    @click="optionalFieldsOpen = !optionalFieldsOpen"
                    :aria-expanded="optionalFieldsOpen.toString()"
                    class="w-full flex items-center justify-between gap-2 rounded-md border-2 border-dashed border-neutral-400 bg-neutral-50 hover:border-neutral-900 px-3.5 py-2.5 text-left text-xs font-extrabold text-neutral-800 transition">
                    <span class="flex items-center gap-1.5">
                        <span class="inline-flex h-5 w-5 items-center justify-center rounded-xs border border-neutral-900 bg-white font-black text-xs leading-none"
                            x-text="optionalFieldsOpen ? '−' : '+'"></span>
                        <span x-text="optionalFieldsOpen ? 'Sembunyikan Catatan Tambahan' : 'Tambah Catatan / Patokan Lokasi (Opsional)'"></span>
                    </span>
                    <span x-show="catatanText && catatanText.trim().length > 0"
                        x-cloak
                        class="shrink-0 rounded-xs border border-neutral-900 bg-emerald-100 px-1.5 py-0.5 text-[10px] font-black uppercase text-emerald-900">
                        Terisi
                    </span>
                </button>
            </div>

            <!-- FIELD OPSIONAL: CATATAN TAMBAHAN (Desktop selalu tampil; Mobile mengikuti toggle tanpa menghapus nilai) -->
            <div x-show="optionalFieldsOpen" x-transition x-cloak
                class="desktop-always-show order-7 sm:order-6 space-y-2">
                <label class="block text-xs font-black uppercase tracking-wider text-neutral-800" for="catatan">
                    Catatan Tambahan <span class="text-neutral-500 font-bold">(Opsional)</span>
                </label>
                <textarea id="catatan" x-model="catatanText" name="catatan" rows="3" placeholder="Tambahkan detail penting atau patokan lokasi kerusakan (opsional)"
                    class="w-full rounded-sm border-2 border-neutral-400 bg-white px-3.5 sm:px-4 py-2.5 sm:py-3 text-sm font-medium text-neutral-900 focus:border-neutral-900 focus:outline-none transition-all">{{ old('catatan') }}</textarea>
            </div>

            <!-- HIDDEN -->
            <input type="hidden" name="photo_data" :value="photoData">
            <input type="hidden" name="lat" :value="gps.lat">
            <input type="hidden" name="lng" :value="gps.lng">
            <input type="hidden" name="initial_lat" :value="gps.initialLat">
            <input type="hidden" name="initial_lng" :value="gps.initialLng">
            <input type="hidden" name="accuracy" :value="gps.accuracy">
            <input type="hidden" name="faculty" :value="faculty">
            <input type="hidden" name="building" :value="building">
            <input type="hidden" name="category_group" :value="categoryGroup">
            <input type="hidden" name="category_id" :value="category">
            <input type="hidden" name="category_name" :value="categoryName">
            <input type="hidden" name="subcategory_id" :value="subcategory">
            <input type="hidden" name="subcategory_name" :value="subcategoryName">
            <input type="hidden" name="severity_level" :value="severityLevel">
            <input type="hidden" name="confirm_not_duplicate" :value="confirmNotDuplicate ? '1' : '0'">

            <!-- ACTIONS -->
            <div class="order-8 sm:order-7 pt-1 sm:pt-3">
                <button type="submit" :disabled="isSubmissionBlocked || isSubmitting || isCheckingDuplicate"
                    class="w-full inline-flex items-center justify-center gap-2 px-6 py-3.5 text-xs sm:text-sm font-black uppercase tracking-wider rounded-md text-white bg-neutral-900 border-2 border-neutral-900 hover:bg-neutral-800 hover:translate-x-[2px] hover:translate-y-[2px] shadow-[4px_4px_0_#9ca3af] hover:shadow-[2px_2px_0_#9ca3af] disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:translate-x-0 disabled:hover:translate-y-0 transition-all">
                    <template x-if="isSubmitting || isCheckingDuplicate">
                        <svg class="animate-spin h-4 w-4 text-white shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </template>
                    <span x-text="isCheckingDuplicate ? 'Memeriksa Laporan Serupa...' : (isSubmitting ? 'Mengirim Laporan...' : (captureCheck.blocked ? 'Pengiriman Diblokir — Lokasi Tidak Valid' : (captureCheck.checking ? 'Memverifikasi Lokasi GPS...' : 'Kirim Laporan')))"></span>
                </button>
            </div>
        </form>

        <!-- MODAL / BOTTOM SHEET DETEKSI LAPORAN DUPLIKAT (SOFT-BLOCK / HUMAN CONFIRMATION) -->
        <div x-show="duplicateModal.open" x-transition.opacity x-cloak
            class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/65 backdrop-blur-xs p-0 sm:p-4">
            <div @click.outside="if (!duplicateModal.supportingId) { duplicateModal.open = false }"
                x-transition:enter="transition ease-out duration-200 transform"
                x-transition:enter-start="translate-y-full sm:translate-y-0 sm:scale-95"
                x-transition:enter-end="translate-y-0 sm:scale-100"
                x-transition:leave="transition ease-in duration-150 transform"
                x-transition:leave-start="translate-y-0 sm:scale-100"
                x-transition:leave-end="translate-y-full sm:translate-y-0 sm:scale-95"
                class="w-full sm:max-w-2xl max-h-[90dvh] flex flex-col rounded-t-2xl sm:rounded-md border-t-2 sm:border-2 border-neutral-900 bg-white shadow-[0_-4px_24px_rgba(0,0,0,0.28)] sm:shadow-[8px_8px_0_#171717] overflow-hidden">

                <!-- Drag Handle Mobile -->
                <div class="sm:hidden flex justify-center pt-2 pb-1 bg-amber-50 shrink-0"
                    @touchstart.passive="sheetStartY = $event.touches[0].clientY; sheetDragY = 0"
                    @touchmove.passive="if (sheetStartY !== null) { sheetDragY = Math.max(0, $event.touches[0].clientY - sheetStartY) }"
                    @touchend="if (sheetDragY > 85 && !duplicateModal.supportingId) { duplicateModal.open = false } sheetStartY = null; sheetDragY = 0">
                    <span class="h-1.5 w-11 rounded-full bg-neutral-400"></span>
                </div>

                <!-- Header Modal Peringatan Duplikat -->
                <div class="px-4 sm:px-6 py-3.5 sm:py-4 border-b-2 border-neutral-900 bg-amber-50 shrink-0">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-start gap-3">
                            <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-sm border-2 border-neutral-900 bg-amber-400 text-neutral-900 font-black text-lg shadow-[2px_2px_0_#171717]">
                                !
                            </span>
                            <div class="space-y-1">
                                <span class="inline-block rounded-sm border border-neutral-900 bg-neutral-900 px-2 py-0.5 text-[10px] font-black uppercase tracking-wider text-amber-300">
                                    Konfirmasi Kemiripan Laporan
                                </span>
                                <h3 class="text-base sm:text-xl font-black uppercase tracking-tight text-neutral-900">
                                    Kerusakan Serupa Telah Dilaporkan!
                                </h3>
                                <p class="text-xs sm:text-sm font-semibold text-neutral-700 leading-snug">
                                    Kami menemukan laporan kerusakan yang kemungkinan sama dengan fasilitas yang Anda laporkan. Periksa terlebih dahulu sebelum melanjutkan.
                                </p>
                            </div>
                        </div>
                        <button type="button"
                            :disabled="duplicateModal.supportingId !== null"
                            @click="duplicateModal.open = false"
                            class="shrink-0 rounded-sm border-2 border-neutral-900 bg-white px-2.5 py-1 text-xs font-black text-neutral-900 shadow-[2px_2px_0_#171717] hover:bg-neutral-100 disabled:opacity-50"
                            aria-label="Tutup modal">✕</button>
                    </div>
                </div>

                <!-- Body: Daftar Maksimal 3 Kandidat + Panel Voting Setuju -->
                <div class="px-4 sm:px-6 py-4 overflow-y-auto overscroll-contain space-y-4 bg-neutral-50/70">

                    <!-- Error Feedback Inline jika pengiriman voting gagal -->
                    <div x-show="duplicateModal.error" x-transition x-cloak
                        class="rounded-md border-2 border-red-600 bg-red-50 p-3 text-xs font-bold text-red-800 shadow-[3px_3px_0_#171717] flex items-start justify-between gap-2">
                        <div class="flex items-start gap-2">
                            <span class="inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-xs bg-red-600 text-white font-black text-[10px] mt-0.5">!</span>
                            <span x-text="duplicateModal.error"></span>
                        </div>
                        <button type="button" @click="duplicateModal.error = ''" class="font-black text-red-900 shrink-0">✕</button>
                    </div>

                    <!-- Success Feedback Inline saat voting setuju berhasil dikirim -->
                    <div x-show="duplicateModal.successMessage" x-transition x-cloak
                        class="rounded-md border-2 border-neutral-900 bg-emerald-50 p-3 text-xs font-bold text-emerald-950 shadow-[3px_3px_0_#171717] flex items-start gap-2.5">
                        <span class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-xs border border-neutral-900 bg-emerald-600 text-white font-black text-[11px]">✓</span>
                        <div class="space-y-0.5">
                            <p class="font-black uppercase tracking-wider text-neutral-900">Voting Setuju Terkirim</p>
                            <p x-text="duplicateModal.successMessage"></p>
                        </div>
                    </div>

                    <!-- Kartu Kandidat Laporan (Maksimal 3) -->
                    <div class="space-y-3.5">
                        <template x-for="(cand, cIdx) in duplicateModal.candidates" :key="'dup-cand-' + cand.id">
                            <article class="rounded-md border-2 border-neutral-900 bg-white shadow-[4px_4px_0_#9ca3af] overflow-hidden">
                                <!-- Top Bar Kandidat: Kode, Kemiripan, Status -->
                                <div class="px-3.5 py-2 bg-neutral-900 text-white flex flex-wrap items-center justify-between gap-2">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-mono text-[11px] font-black px-2 py-0.5 rounded-xs bg-amber-400 text-neutral-900"
                                            x-text="cand.kode || ('#' + cand.id)"></span>
                                        <span class="text-[11px] font-extrabold text-neutral-200"
                                            x-text="`Kemiripan ${cand.score}%`"></span>
                                        <template x-if="cand.is_own_report">
                                            <span class="text-[10px] font-black uppercase tracking-wider px-1.5 py-0.5 rounded-xs border border-neutral-600 bg-neutral-800 text-neutral-200">
                                                Laporan Akun Anda
                                            </span>
                                        </template>
                                    </div>
                                    <span class="px-2 py-0.5 text-[10px] font-black uppercase tracking-wider rounded-sm border"
                                        :class="{
                                            'bg-amber-50 text-amber-800 border-amber-400': cand.status === 'Menunggu',
                                            'bg-blue-50 text-blue-700 border-blue-400': cand.status === 'Voting',
                                            'bg-indigo-50 text-indigo-700 border-indigo-400': cand.status === 'Perbaikan'
                                        }"
                                        x-text="cand.status === 'Menunggu' ? 'Menunggu Verifikasi' : (cand.status === 'Voting' ? 'Voting Publik' : 'Perbaikan BMN')"></span>
                                </div>

                                <!-- Banner Konteks Berdasarkan Status Laporan -->
                                <div class="px-3.5 py-2 border-b-2 border-neutral-200 text-xs font-bold flex items-center justify-between gap-2"
                                    :class="{
                                        'bg-blue-50 text-blue-900': cand.status === 'Voting',
                                        'bg-amber-50 text-amber-900': cand.status === 'Menunggu',
                                        'bg-indigo-50 text-indigo-900': cand.status === 'Perbaikan'
                                    }">
                                    <span x-text="cand.status_notice"></span>
                                    <span class="shrink-0 font-mono text-[10px] font-black px-2 py-0.5 rounded-xs border border-neutral-900/30 bg-white text-neutral-900"
                                        x-text="`Setuju: ${cand.support_count || 0}`"></span>
                                </div>

                                <!-- Konten Utama Kandidat: Foto + Metadata -->
                                <div class="p-3.5 sm:p-4 grid grid-cols-1 sm:grid-cols-12 gap-3.5 items-start">
                                    <!-- Foto Laporan Sebelumnya -->
                                    <div class="sm:col-span-5">
                                        <div class="relative h-40 sm:h-36 w-full rounded-sm border-2 border-neutral-900 bg-neutral-100 overflow-hidden group">
                                            <template x-if="cand.foto_url">
                                                <img :src="cand.foto_url" :alt="cand.judul"
                                                    @click="duplicateModal.previewImageUrl = cand.foto_url; duplicateModal.previewImageTitle = cand.judul"
                                                    class="w-full h-full object-cover cursor-zoom-in">
                                            </template>
                                            <template x-if="!cand.foto_url">
                                                <div class="w-full h-full flex items-center justify-center text-xs font-bold text-neutral-500">
                                                    Foto tidak tersedia
                                                </div>
                                            </template>
                                            <template x-if="cand.foto_url">
                                                <button type="button"
                                                    @click="duplicateModal.previewImageUrl = cand.foto_url; duplicateModal.previewImageTitle = cand.judul"
                                                    class="absolute bottom-2 right-2 rounded-xs border border-neutral-900 bg-white/95 px-2 py-0.5 text-[10px] font-black uppercase text-neutral-900 shadow-[1px_1px_0_#171717]">
                                                    Perbesar Foto
                                                </button>
                                            </template>
                                        </div>
                                    </div>

                                    <!-- Rincian Fasilitas, Lokasi, Tanggal (Bebas Data Pribadi Pelapor) -->
                                    <div class="sm:col-span-7 space-y-2">
                                        <div>
                                            <p class="text-[11px] font-black uppercase tracking-wider text-neutral-500"
                                                x-text="cand.subkategori || cand.kategori"></p>
                                            <h4 class="text-sm sm:text-base font-black text-neutral-900 leading-snug"
                                                x-text="cand.judul"></h4>
                                        </div>

                                        <div class="grid grid-cols-1 gap-1 text-xs text-neutral-700 bg-neutral-50 border border-neutral-300 rounded-sm p-2.5">
                                            <div class="flex items-start gap-1.5">
                                                <span class="font-extrabold text-neutral-900 w-20 shrink-0">Kategori:</span>
                                                <span class="font-medium" x-text="`${cand.kategori}${cand.subkategori && cand.subkategori !== cand.kategori ? ' • ' + cand.subkategori : ''}`"></span>
                                            </div>
                                            <template x-if="cand.gedung">
                                                <div class="flex items-start gap-1.5">
                                                    <span class="font-extrabold text-neutral-900 w-20 shrink-0">Gedung:</span>
                                                    <span class="font-semibold text-neutral-900" x-text="cand.gedung"></span>
                                                </div>
                                            </template>
                                            <template x-if="cand.lantai || cand.ruangan">
                                                <div class="flex items-start gap-1.5">
                                                    <span class="font-extrabold text-neutral-900 w-20 shrink-0">Lantai/Ruang:</span>
                                                    <span class="font-semibold text-neutral-900"
                                                        x-text="[cand.lantai, cand.ruangan].filter(Boolean).join(' • ')"></span>
                                                </div>
                                            </template>
                                            <template x-if="!cand.gedung && !cand.lantai && !cand.ruangan">
                                                <div class="flex items-start gap-1.5">
                                                    <span class="font-extrabold text-neutral-900 w-20 shrink-0">Lokasi:</span>
                                                    <span class="font-medium" x-text="cand.lokasi_fisik"></span>
                                                </div>
                                            </template>
                                            <div class="flex items-start gap-1.5">
                                                <span class="font-extrabold text-neutral-900 w-20 shrink-0">Dilaporkan:</span>
                                                <span class="font-medium" x-text="`${cand.tanggal} (${cand.waktu_relatif})`"></span>
                                            </div>
                                            <template x-if="cand.distance_meters !== null">
                                                <div class="flex items-start gap-1.5">
                                                    <span class="font-extrabold text-neutral-900 w-20 shrink-0">Jarak GPS:</span>
                                                    <span class="font-mono font-bold"
                                                        :class="cand.within_voting_radius ? 'text-emerald-700' : 'text-amber-700'"
                                                        x-text="`±${Math.round(cand.distance_meters)}m (Radius maks. ${cand.voting_radius}m)`"></span>
                                                </div>
                                            </template>
                                        </div>
                                    </div>
                                </div>

                                <!-- Panel Aksi Bawah Kartu Kandidat: Voting Setuju & Kirim Voting -->
                                <div class="px-3.5 sm:px-4 py-3 border-t-2 border-neutral-200 bg-neutral-50/90">
                                    <!-- Kasus 1: Status Voting atau Menunggu -->
                                    <template x-if="cand.can_support_status">
                                        <div class="space-y-2.5">
                                            <!-- State A: Pengguna sudah memberikan suara pada laporan ini -->
                                            <template x-if="cand.already_supported">
                                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 rounded-sm border-2 border-emerald-600 bg-emerald-50 px-3 py-2">
                                                    <span class="text-[11px] font-black uppercase tracking-wide text-emerald-900">
                                                        ✓ Anda Sudah Voting Setuju pada Laporan Ini
                                                    </span>
                                                    <a :href="`/validasi?highlight=${cand.id}`"
                                                        class="inline-flex items-center justify-center rounded-xs border-2 border-neutral-900 bg-white px-2.5 py-1 text-[10px] font-black uppercase tracking-wider text-neutral-900 shadow-[2px_2px_0_#171717] hover:bg-neutral-100 shrink-0">
                                                        Lihat di Validasi →
                                                    </a>
                                                </div>
                                            </template>

                                            <!-- State B: Belum memberikan suara -> Tampilkan Tombol Voting Setuju & Kirim Voting -->
                                            <template x-if="!cand.already_supported">
                                                <div class="space-y-2.5" :id="'dup-vote-box-' + cand.id">
                                                    <!-- Peringatan jika posisi GPS di luar radius voting laporan -->
                                                    <template x-if="!cand.within_voting_radius">
                                                        <div class="rounded-sm border-2 border-amber-500 bg-amber-50 p-2.5 text-[11px] font-bold text-amber-950 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                                            <span>
                                                                Posisi GPS Anda (±<span x-text="Math.round(cand.distance_meters)"></span>m) berada di luar radius voting laporan ini (<span x-text="cand.voting_radius"></span>m). Dekati titik lokasi lalu perbarui GPS untuk voting.
                                                            </span>
                                                            <button type="button"
                                                                @click="refreshDuplicateGps()"
                                                                :disabled="duplicateModal.refreshingGps || duplicateModal.supportingId !== null"
                                                                class="shrink-0 inline-flex items-center justify-center gap-1 rounded-xs border-2 border-neutral-900 bg-white px-2.5 py-1 text-[10px] font-black uppercase tracking-wider text-neutral-900 shadow-[2px_2px_0_#171717] hover:bg-neutral-100 disabled:opacity-50 cursor-pointer">
                                                                <span x-text="duplicateModal.refreshingGps ? 'Memeriksa...' : 'Perbarui GPS'"></span>
                                                            </button>
                                                        </div>
                                                    </template>

                                                    <div class="flex items-center justify-between gap-2">
                                                        <span class="text-[11px] font-black uppercase tracking-wider text-neutral-800">
                                                            Objek Kerusakan Sama? Beri Suara Validasi:
                                                        </span>
                                                        <span x-show="duplicateModal.selectedVoteCandidateId === cand.id" x-cloak
                                                            class="px-2 py-0.5 rounded-xs border border-neutral-900 bg-emerald-100 text-[10px] font-black uppercase tracking-wider text-emerald-900">
                                                            Setuju Dipilih
                                                        </span>
                                                    </div>

                                                    <!-- Kotak Bukti Foto Kamera & Catatan Voting (Tampil saat Voting Setuju dipilih) -->
                                                    <div x-show="duplicateModal.selectedVoteCandidateId === cand.id" x-transition x-cloak
                                                        class="rounded-sm border-2 border-neutral-900 bg-white p-2.5 shadow-[2px_2px_0_#9ca3af] space-y-2">
                                                        <template x-if="photoData">
                                                            <div class="flex items-center gap-2.5">
                                                                <img :src="photoData" alt="Foto Bukti Anda"
                                                                    class="h-11 w-11 rounded-xs border border-neutral-900 object-cover shrink-0">
                                                                <div class="min-w-0 flex-1">
                                                                    <p class="text-[10px] font-black uppercase tracking-wider text-emerald-800">
                                                                        Foto Bukti Kamera Ikut Dilampirkan
                                                                    </p>
                                                                    <p class="text-[11px] font-medium text-neutral-600 leading-snug">
                                                                        Foto yang baru Anda ambil otomatis dilampirkan sebagai foto pendukung voting.
                                                                    </p>
                                                                </div>
                                                            </div>
                                                        </template>
                                                        <div>
                                                            <label :for="'duplicate-vote-comment-' + cand.id"
                                                                class="block text-[10px] font-black uppercase tracking-wider text-neutral-700 mb-1">
                                                                Catatan Voting <span class="text-neutral-500 font-bold">(Opsional)</span>
                                                            </label>
                                                            <input :id="'duplicate-vote-comment-' + cand.id"
                                                                type="text"
                                                                maxlength="500"
                                                                x-model="duplicateModal.supportComment"
                                                                placeholder="Tambahkan keterangan kondisi terkini di lokasi (opsional)..."
                                                                class="w-full rounded-sm border-2 border-neutral-400 bg-neutral-50 px-2.5 py-1.5 text-xs font-medium text-neutral-900 focus:border-neutral-900 focus:bg-white focus:outline-none">
                                                        </div>
                                                    </div>

                                                    <!-- Baris 2 Tombol Utama: [Voting Setuju] & [Kirim Voting] -->
                                                    <div class="grid grid-cols-2 gap-2.5">
                                                        <!-- Tombol 1: Voting Setuju -->
                                                        <button type="button"
                                                            @click="toggleSelectDuplicateVote(cand)"
                                                            :disabled="!cand.within_voting_radius || duplicateModal.supportingId !== null || Boolean(duplicateModal.successMessage)"
                                                            :aria-pressed="(duplicateModal.selectedVoteCandidateId === cand.id).toString()"
                                                            :class="!cand.within_voting_radius
                                                                ? 'bg-neutral-100 text-neutral-400 border-neutral-300 cursor-not-allowed'
                                                                : (duplicateModal.selectedVoteCandidateId === cand.id
                                                                    ? 'bg-emerald-600 text-white border-neutral-900 shadow-[3px_3px_0_#171717]'
                                                                    : 'bg-white text-neutral-900 border-neutral-900 hover:bg-emerald-50 shadow-[3px_3px_0_#171717] hover:translate-x-[1px] hover:translate-y-[1px] hover:shadow-[2px_2px_0_#171717] cursor-pointer')"
                                                            class="min-h-[42px] px-2.5 sm:px-3.5 py-2 rounded-md border-2 text-[11px] sm:text-xs font-black uppercase tracking-wider inline-flex items-center justify-center gap-1.5 transition-all">
                                                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6">
                                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                                            </svg>
                                                            <span x-text="duplicateModal.selectedVoteCandidateId === cand.id ? 'Voting Setuju ✓' : 'Voting Setuju'"></span>
                                                        </button>

                                                        <!-- Tombol 2: Kirim Voting -->
                                                        <button type="button"
                                                            @click="submitDuplicateVote(cand)"
                                                            :disabled="duplicateModal.selectedVoteCandidateId !== cand.id || !cand.within_voting_radius || duplicateModal.supportingId !== null || Boolean(duplicateModal.successMessage)"
                                                            :title="duplicateModal.selectedVoteCandidateId !== cand.id ? 'Pilih tombol Voting Setuju terlebih dahulu' : 'Kirim voting setuju ke laporan ini'"
                                                            :class="(duplicateModal.selectedVoteCandidateId === cand.id && cand.within_voting_radius && duplicateModal.supportingId === null && !duplicateModal.successMessage)
                                                                ? 'bg-neutral-900 hover:bg-neutral-800 text-white border-neutral-900 shadow-[3px_3px_0_#9ca3af] hover:translate-x-[1px] hover:translate-y-[1px] hover:shadow-[2px_2px_0_#9ca3af] cursor-pointer'
                                                                : 'bg-neutral-200 text-neutral-500 border-neutral-300 cursor-not-allowed'"
                                                            class="min-h-[42px] px-2.5 sm:px-3.5 py-2 rounded-md border-2 text-[11px] sm:text-xs font-black uppercase tracking-wider inline-flex items-center justify-center gap-1.5 transition-all">
                                                            <template x-if="duplicateModal.supportingId === cand.id">
                                                                <svg class="animate-spin h-3.5 w-3.5 text-current shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                                                </svg>
                                                            </template>
                                                            <template x-if="duplicateModal.supportingId !== cand.id">
                                                                <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M13 5l7 7-7 7" />
                                                                </svg>
                                                            </template>
                                                            <span x-text="duplicateModal.supportingId === cand.id ? 'Mengirim...' : (duplicateModal.votedCandidateId === cand.id ? 'Terkirim ✓' : 'Kirim Voting')"></span>
                                                        </button>
                                                    </div>
                                                </div>
                                            </template>
                                        </div>
                                    </template>

                                    <!-- Kasus 2: Status Perbaikan BMN -->
                                    <template x-if="cand.status === 'Perbaikan'">
                                        <div class="space-y-2">
                                            <p class="text-[11px] font-semibold text-indigo-900 leading-snug">
                                                Laporan untuk fasilitas ini sudah diverifikasi dan sedang ditangani tim BMN. Anda tidak perlu melapor ulang apabila objeknya sama.
                                            </p>
                                            <a href="{{ route('home') }}"
                                                class="w-full inline-flex items-center justify-center rounded-md border-2 border-neutral-900 bg-indigo-600 hover:bg-indigo-700 text-white px-3.5 py-2 text-xs font-black uppercase tracking-wider shadow-[2px_2px_0_#171717] transition-all">
                                                Mengerti, Kembali ke Beranda
                                            </a>
                                        </div>
                                    </template>
                                </div>
                            </article>
                        </template>
                    </div>
                </div>

                <!-- Footer Modal: Opsi Kedua (Bukan Objek yang Sama -> Tetap Buat Laporan Baru) -->
                <div class="px-4 sm:px-6 py-3.5 sm:py-4 border-t-2 border-neutral-900 bg-white shrink-0 space-y-2.5"
                    style="padding-bottom: max(0.875rem, env(safe-area-inset-bottom));">
                    <button type="button"
                        @click="confirmNotDuplicateAndSubmit()"
                        :disabled="duplicateModal.supportingId !== null || isSubmitting"
                        class="w-full inline-flex items-center justify-center gap-2 rounded-md border-2 border-neutral-900 bg-white hover:bg-neutral-100 text-neutral-900 px-4 py-3 text-xs sm:text-sm font-black uppercase tracking-wider shadow-[4px_4px_0_#171717] hover:translate-x-[1px] hover:translate-y-[1px] hover:shadow-[2px_2px_0_#171717] disabled:opacity-50 disabled:cursor-not-allowed transition-all cursor-pointer">
                        <span>Bukan, Ini Objek Berbeda (Tetap Buat Laporan Baru)</span>
                    </button>
                    <button type="button"
                        @click="duplicateModal.open = false"
                        :disabled="duplicateModal.supportingId !== null"
                        class="w-full text-center py-1 text-[11px] font-extrabold uppercase tracking-wider text-neutral-500 hover:text-neutral-900 transition cursor-pointer">
                        Kembali Periksa Formulir Saya
                    </button>
                </div>
            </div>
        </div>

        <!-- LIGHTBOX PRATINJAU FOTO KANDIDAT DUPLIKAT -->
        <div x-show="duplicateModal.previewImageUrl" x-transition.opacity x-cloak
            @click="duplicateModal.previewImageUrl = null"
            class="fixed inset-0 z-[60] flex items-center justify-center bg-black/85 p-4">
            <div @click.stop class="relative max-w-2xl w-full rounded-md border-2 border-neutral-900 bg-white p-2 shadow-[6px_6px_0_#171717]">
                <div class="flex items-center justify-between gap-2 px-2 py-1.5 border-b border-neutral-200 mb-2">
                    <span class="text-xs font-black uppercase tracking-wide text-neutral-900 truncate" x-text="duplicateModal.previewImageTitle || 'Foto Laporan Sebelumnya'"></span>
                    <button type="button" @click="duplicateModal.previewImageUrl = null"
                        class="rounded-xs border border-neutral-900 bg-neutral-900 text-white px-2 py-0.5 text-xs font-black">✕</button>
                </div>
                <img :src="duplicateModal.previewImageUrl || ''" alt="Foto Laporan Sebelumnya" class="max-h-[75dvh] w-full object-contain rounded-xs bg-neutral-100">
            </div>
        </div>

        <!-- MODAL PERINGATAN LOKASI SETELAH AMBIL FOTO (Bottom Sheet pada Mobile, Modal Tengah pada Desktop) -->
        <div x-show="captureCheck.showModal" x-transition.opacity x-cloak
            class="fixed inset-0 z-50 flex items-end sm:items-center justify-center bg-black/60 backdrop-blur-xs p-0 sm:p-4">
            <div @click.outside="captureCheck.showModal = false"
                x-transition:enter="transition ease-out duration-200 transform"
                x-transition:enter-start="translate-y-full sm:translate-y-0 sm:scale-95"
                x-transition:enter-end="translate-y-0 sm:scale-100"
                x-transition:leave="transition ease-in duration-150 transform"
                x-transition:leave-start="translate-y-0 sm:scale-100"
                x-transition:leave-end="translate-y-full sm:translate-y-0 sm:scale-95"
                @touchstart.passive="sheetStartY = $event.touches[0].clientY; sheetDragY = 0"
                @touchmove.passive="if (sheetStartY !== null) { sheetDragY = Math.max(0, $event.touches[0].clientY - sheetStartY) }"
                @touchend="if (sheetDragY > 75) { captureCheck.showModal = false } sheetStartY = null; sheetDragY = 0"
                :style="sheetDragY > 0 ? `transform: translateY(${sheetDragY}px)` : ''"
                class="w-full sm:max-w-md max-h-[88dvh] overflow-y-auto overscroll-contain rounded-t-2xl sm:rounded-md border-t-2 sm:border-2 border-neutral-900 bg-white p-5 sm:p-6 shadow-[0_-4px_20px_rgba(0,0,0,0.25)] sm:shadow-[8px_8px_0_#171717] space-y-4"
                style="padding-bottom: max(1.25rem, env(safe-area-inset-bottom));">
                <div class="sm:hidden flex justify-center -mt-2 pb-1">
                    <span class="h-1.5 w-11 rounded-full bg-neutral-300"></span>
                </div>
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-start gap-3">
                        <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-sm border-2 border-neutral-900 bg-red-600 text-white font-black text-lg shadow-[2px_2px_0_#171717]">
                            !
                        </span>
                        <div class="space-y-1">
                            <span class="inline-block rounded-sm border border-neutral-900 bg-red-100 px-2 py-0.5 text-[10px] font-black uppercase tracking-wider text-red-900">
                                Pengiriman Laporan Diblokir
                            </span>
                            <h3 class="text-base sm:text-lg font-black uppercase tracking-tight text-neutral-900" x-text="captureCheck.title"></h3>
                            <p class="text-xs sm:text-sm font-medium text-neutral-700 leading-relaxed" x-text="captureCheck.message"></p>
                        </div>
                    </div>
                    <button type="button" @click="captureCheck.showModal = false"
                        class="shrink-0 rounded-sm border-2 border-neutral-900 bg-white px-2 py-0.5 text-xs font-black text-neutral-900 shadow-[2px_2px_0_#171717]"
                        aria-label="Tutup peringatan">✕</button>
                </div>

                <template x-if="gps.lat && gps.lng">
                    <div class="rounded-sm border-2 border-neutral-300 bg-neutral-50 p-3 font-mono text-xs text-neutral-700 space-y-1">
                        <div><span class="font-bold text-neutral-900">Koordinat Saat Ini:</span> <span x-text="gps.lat + ', ' + gps.lng"></span></div>
                        <template x-if="gps.accuracy !== null">
                            <div><span class="font-bold text-neutral-900">Akurasi GPS:</span> ±<span x-text="Math.round(gps.accuracy)"></span> meter</div>
                        </template>
                    </div>
                </template>

                <div class="flex flex-col sm:flex-row justify-end gap-2.5 pt-2 border-t-2 border-neutral-200">
                    <button type="button" @click="captureCheck.showModal = false; openCamera(true)"
                        class="inline-flex items-center justify-center rounded-sm border-2 border-neutral-900 bg-neutral-900 px-4 py-2.5 text-xs font-black uppercase tracking-wider text-white shadow-[3px_3px_0_#9ca3af] hover:bg-neutral-800 transition-all">
                        Ambil Ulang Foto di Zona UNTAN
                    </button>
                    <button type="button" @click="captureCheck.showModal = false"
                        class="inline-flex items-center justify-center rounded-sm border-2 border-neutral-400 bg-white px-4 py-2.5 text-xs font-extrabold uppercase tracking-wider text-neutral-900 shadow-[2px_2px_0_#9ca3af] hover:border-neutral-900 transition-all">
                        Tutup
                    </button>
                </div>
            </div>
        </div>

        <!-- CAMERA MODAL -->
        <div x-show="camera.open" x-transition.opacity class="fixed inset-0 z-50 bg-black h-[100dvh] max-h-[100dvh] overflow-hidden">
            <!-- HEADER: taruh di atas segalanya -->
            <div class="absolute top-0 left-0 right-0 p-3 flex justify-between items-center z-20"
                style="padding-top: max(0.75rem, env(safe-area-inset-top));">
                <span class="text-white text-xs font-bold uppercase tracking-wider px-2.5 py-1 rounded-sm border border-white/40 bg-black/50">Kamera Bukti</span>
                <button type="button" @click="closeCamera()" class="p-1.5 rounded-sm bg-black/50 border border-white/30 text-white/90 hover:text-white" aria-label="Tutup kamera">
                    <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- CENTER: jangan halangi klik di header -->
            <div class="absolute inset-0 flex items-center justify-center z-10 pointer-events-none">
                <video x-ref="video" autoplay playsinline class="max-h-full max-w-full pointer-events-auto"
                    x-show="!camera.captured"></video>
                <img :src="photoData" alt="preview" class="max-h-full max-w-full pointer-events-auto"
                    x-show="camera.captured">
            </div>

            <!-- BOTTOM CONTROLS: menggunakan safe-area-inset-bottom agar tombol shutter tidak tertutup navigation bar browser HP -->
            <div class="absolute bottom-4 sm:bottom-8 inset-x-0 flex flex-col items-center justify-center gap-3.5 z-20 px-4"
                style="padding-bottom: max(1rem, env(safe-area-inset-bottom));">
                <template x-if="camera.compressing">
                    <div class="rounded-sm border border-white/40 bg-black/85 px-3.5 py-1.5 text-xs font-bold text-amber-300 text-center flex items-center gap-2">
                        <svg class="animate-spin h-3.5 w-3.5 text-amber-300 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <span>Mengoptimalkan ukuran & kualitas foto...</span>
                    </div>
                </template>
                <template x-if="camera.error">
                    <div class="rounded-sm border border-red-400 bg-red-950/90 px-3.5 py-1.5 text-xs font-bold text-red-200 text-center max-w-md"
                        x-text="camera.error"></div>
                </template>
                <template x-if="camera.captured && photoMeta && photoMeta.sizeFormatted">
                    <div class="rounded-sm border border-white/40 bg-black/75 px-3 py-1 font-mono text-[11px] font-bold text-white text-center"
                        x-text="`Teroptimasi: ${(photoMeta.extension || 'jpg').toUpperCase()} • ${photoMeta.width}×${photoMeta.height}px • ${photoMeta.sizeFormatted}`">
                    </div>
                </template>
                <template x-if="camera.captured && captureCheck.checking">
                    <div class="rounded-sm border border-white/40 bg-black/80 px-3.5 py-1.5 text-xs font-bold text-amber-300 text-center">
                        Memeriksa posisi GPS terkini terhadap zona kampus UNTAN...
                    </div>
                </template>
                <template x-if="camera.captured && !captureCheck.checking && captureCheck.verified">
                    <div class="rounded-sm border border-emerald-400 bg-emerald-950/90 px-3.5 py-1.5 text-xs font-bold text-emerald-200 text-center">
                        ✓ Lokasi terverifikasi di dalam zona kampus UNTAN
                    </div>
                </template>

                <button type="button" x-show="!camera.captured" @click="capturePhoto()"
                    :disabled="camera.compressing"
                    aria-label="Ambil Foto"
                    class="w-18 h-18 sm:w-20 sm:h-20 rounded-full bg-white shadow-[0_0_0_8px_rgba(255,255,255,0.25)] active:scale-95 disabled:opacity-50 disabled:cursor-not-allowed transition"></button>
                <div x-show="camera.captured" class="flex items-center gap-4">
                    <button type="button" @click="retake()" :disabled="camera.compressing"
                        class="px-5 py-2.5 rounded-md border-2 border-white/60 text-white font-bold text-xs uppercase tracking-wider bg-black/60 hover:bg-black/80 disabled:opacity-50 transition">Ulangi</button>
                    <button type="button" @click="usePhoto()" :disabled="camera.compressing || captureCheck.checking || captureCheck.blocked"
                        class="px-5 py-2.5 rounded-md bg-white text-black font-black text-xs uppercase tracking-wider border-2 border-neutral-900 shadow-[2px_2px_0_#171717] disabled:opacity-50 disabled:cursor-not-allowed transition">
                        <span x-text="camera.compressing ? 'Mengompresi...' : (captureCheck.checking ? 'Memverifikasi...' : 'Gunakan Foto')"></span>
                    </button>
                </div>
            </div>
        </div>


        <!-- MAP MODAL (Responsive Bottom Sheet di Mobile, Modal Tengah di Desktop) -->
        <div x-show="map.open" x-transition.opacity x-cloak
            class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm h-[100dvh] max-h-[100dvh] p-0 sm:p-6 md:px-16 md:py-10 flex items-end sm:items-center justify-center">
            <div @click.outside="closeMapModal()"
                x-transition:enter="transition ease-out duration-200 transform"
                x-transition:enter-start="translate-y-full sm:translate-y-0 sm:scale-95"
                x-transition:enter-end="translate-y-0 sm:scale-100"
                x-transition:leave="transition ease-in duration-150 transform"
                x-transition:leave-start="translate-y-0 sm:scale-100"
                x-transition:leave-end="translate-y-full sm:translate-y-0 sm:scale-95"
                class="w-full sm:max-w-4xl h-[84dvh] sm:h-full max-h-[88dvh] sm:max-h-[85dvh] bg-white rounded-t-2xl sm:rounded-md overflow-hidden border-t-2 sm:border-2 border-neutral-900 shadow-[0_-4px_20px_rgba(0,0,0,0.25)] sm:shadow-[6px_6px_0_#171717] flex flex-col">
                <div class="sm:hidden flex justify-center pt-2 pb-0.5 bg-neutral-50">
                    <span class="h-1.5 w-11 rounded-full bg-neutral-300"></span>
                </div>
                <div class="px-4 py-3 sm:p-4 flex items-center justify-between border-b-2 border-neutral-900 bg-neutral-50 shrink-0">
                    <h3 class="text-xs sm:text-sm font-black tracking-wider uppercase text-black">Perbaiki Titik Lokasi</h3>
                    <button type="button" @click="closeMapModal()"
                        class="p-1.5 rounded-md border-2 border-neutral-900 bg-white hover:bg-neutral-100 shadow-[2px_2px_0_#171717] transition-colors"
                        aria-label="Tutup peta">
                        <svg class="w-4 h-4 text-black" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- dibikin LAZY, cuma ada pas map.open -->
                <template x-if="map.open">
                    <div class="flex-1 relative bg-neutral-200 min-h-[220px]">
                        <!-- map di bawah -->
                        <div id="mapPicker" class="absolute inset-0 z-0"></div>

                        <!-- marker di atas map -->
                        <div class="pointer-events-none absolute inset-0 flex items-center justify-center z-700">
                            <!-- pulsasi -->
                            <div class="absolute w-16 h-16 rounded-full bg-black/10 border border-black/20 animate-ping">
                            </div>

                            <!-- badan pin -->
                            <div class="relative flex flex-col items-center -translate-y-3">
                                <div
                                    class="w-8 h-8 rounded-full bg-black border-2 border-white shadow-[0_8px_18px_rgba(0,0,0,0.35)] flex items-center justify-center">
                                    <div class="w-2.5 h-2.5 rounded-full bg-white/95"></div>
                                </div>
                                <div class="w-1 h-6 bg-black/85 rounded-b-full"></div>
                            </div>

                            <!-- bayangan -->
                            <div class="absolute bottom-[18%] w-10 h-3 bg-black/10 rounded-full blur-sm"></div>
                        </div>

                        <!-- Notifikasi penolakan otomatis (> 40m) -->
                        <div x-show="map.warning" x-transition
                            class="pointer-events-none absolute top-3 inset-x-3 z-[800] flex justify-center">
                            <div
                                class="rounded-md border-2 border-red-600 bg-red-50 px-3.5 py-2 text-xs font-black text-red-800 shadow-[3px_3px_0_#171717]">
                                <span x-text="map.warning"></span>
                            </div>
                        </div>
                    </div>

                </template>

                <div class="p-3.5 sm:p-4 border-t-2 border-neutral-900 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 text-sm bg-neutral-50 shrink-0"
                    style="padding-bottom: max(0.875rem, env(safe-area-inset-bottom));">
                    <div class="text-neutral-600 flex flex-col gap-0.5 text-xs sm:text-sm">
                        <div class="font-mono">
                            <span class="font-bold text-black" x-text="gps.lat"></span>,
                            <span class="font-bold text-black" x-text="gps.lng"></span>
                        </div>
                        <span class="text-xs font-bold text-neutral-600">
                            Jarak dari titik awal: <span class="text-black font-black" x-text="map.distance + ' m'"></span> (Maks. 40 m)
                        </span>
                    </div>
                    <button type="button" @click="closeMapModal()"
                        class="w-full sm:w-auto px-6 py-2.5 rounded-md bg-neutral-900 text-white text-xs font-black uppercase tracking-wider border-2 border-neutral-900 hover:bg-neutral-800 hover:translate-x-[1px] hover:translate-y-[1px] shadow-[3px_3px_0_#9ca3af] transition-all">
                        Simpan Lokasi
                    </button>
                </div>
            </div>
        </div>


    </div>

    <!-- JS: kamera, geolokasi, peta -->
    <script>
        const RESOLVE_ENDPOINT = '/api/geo/resolve';
        const CHECK_DUPLICATE_ENDPOINT = '{{ route('lapor.check-duplicate') }}';
        const INITIAL_UNTAN_POLYGONS = @json($untanPolygons ?? []);
        const INITIAL_GATE_STATE = @json($gateState ?? null);
        const INITIAL_CATEGORIES = @json($initialCategories ?? []);
        const INITIAL_DUPLICATE_CANDIDATES = @json(session('duplicate_candidates', []));
        const ALLOWED_FLOOR_OPTIONS = @json(\App\Services\DuplicateReportDetectionService::ALLOWED_FLOORS);
        const MAX_GPS_ACCURACY_METERS = {{ \App\Http\Controllers\PublicReportController::MAX_GPS_ACCURACY_METERS }};

        function pinesForm() {
            const initialSeverity = @json(old('severity_level', 'ringan'));
            const initialJudul = @json(old('judul', ''));
            const initialLantai = @json(old('lantai', ''));
            const initialRuangan = @json(old('ruangan', ''));
            const initialCatatan = @json(old('catatan', ''));
            const initialPhotoData = @json(old('photo_data', ''));
            const initialCategoryId = @json(old('category_id', ''));
            const initialCategoryName = @json(old('category_name', ''));
            const initialSubcategoryName = @json(old('subcategory_name', ''));
            const hasRestoredPhoto = Boolean(initialPhotoData && String(initialPhotoData).startsWith('data:image/'));
            const initialDupCandidates = Array.isArray(INITIAL_DUPLICATE_CANDIDATES) ? INITIAL_DUPLICATE_CANDIDATES.slice(0, 3) : [];
            return {
                impact: 'tidak',
                judulText: initialJudul || '',
                lantaiText: initialLantai || '',
                ruanganText: initialRuangan || '',
                catatanText: initialCatatan || '',
                floorOptions: Array.isArray(ALLOWED_FLOOR_OPTIONS) ? ALLOWED_FLOOR_OPTIONS : [
                    'Dasar / Lantai 1',
                    'Lantai 2',
                    'Lantai 3',
                    'Lantai 4',
                    'Lantai 5',
                    'Basement / Lantai Bawah',
                    'Lantai Lainnya'
                ],
                optionalFieldsOpen: Boolean(initialCatatan && String(initialCatatan).trim()),
                showGpsInfo: false,
                showCategoryHint: false,
                showSubHint: false,
                showSeverityInfo: false,
                sheetStartY: null,
                sheetDragY: 0,
                severityLevel: ['ringan', 'sedang', 'darurat'].includes(initialSeverity) ? initialSeverity : 'ringan',
                photoData: hasRestoredPhoto ? initialPhotoData : '',
                photoMeta: null,
                previousPhotoBackup: null,
                untanPolygons: Array.isArray(INITIAL_UNTAN_POLYGONS) ? INITIAL_UNTAN_POLYGONS : [],
                maxGpsAccuracy: MAX_GPS_ACCURACY_METERS,
                gps: {
                    lat: @json(old('lat')) || INITIAL_GATE_STATE?.lat || '',
                    lng: @json(old('lng')) || INITIAL_GATE_STATE?.lng || '',
                    initialLat: @json(old('initial_lat')) || INITIAL_GATE_STATE?.lat || '',
                    initialLng: @json(old('initial_lng')) || INITIAL_GATE_STATE?.lng || '',
                    accuracy: INITIAL_GATE_STATE?.accuracy ?? null,
                    originLat: INITIAL_GATE_STATE?.lat ? Number(INITIAL_GATE_STATE.lat) : null,
                    originLng: INITIAL_GATE_STATE?.lng ? Number(INITIAL_GATE_STATE.lng) : null
                },
                faculty: @json(old('faculty')) || INITIAL_GATE_STATE?.faculty || '',
                building: @json(old('building')) || INITIAL_GATE_STATE?.building || '',
                buildingId: INITIAL_GATE_STATE?.building_id ?? null,

                // Deteksi Laporan Duplikat (Soft-Block)
                isCheckingDuplicate: false,
                confirmNotDuplicate: false,
                confirmedDuplicateSignature: '',
                duplicateModal: {
                    open: initialDupCandidates.length > 0,
                    candidates: initialDupCandidates,
                    selectedVoteCandidateId: null,
                    votedCandidateId: null,
                    supportingId: null,
                    refreshingGps: false,
                    supportComment: initialCatatan || '',
                    error: '',
                    successMessage: '',
                    previewImageUrl: null,
                    previewImageTitle: ''
                },

                // Gate Pemeriksaan Lokasi 1: Sebelum Masuk Halaman Buat Laporan
                entryGate: {
                    checking: INITIAL_GATE_STATE ? !INITIAL_GATE_STATE.checked : true,
                    allowed: INITIAL_GATE_STATE ? !!INITIAL_GATE_STATE.allowed : false,
                    status: INITIAL_GATE_STATE?.status || 'checking',
                    title: INITIAL_GATE_STATE?.title || 'Memeriksa Lokasi GPS Perangkat',
                    message: INITIAL_GATE_STATE?.message || 'Sistem sedang memeriksa posisi GPS perangkat Anda untuk memastikan Anda berada di dalam zona kampus Universitas Tanjungpura (UNTAN)...'
                },

                // Pemeriksaan Lokasi 2: Setelah Pengambilan Foto (Capture)
                captureCheck: {
                    checking: false,
                    verified: hasRestoredPhoto,
                    blocked: false,
                    showModal: false,
                    status: hasRestoredPhoto ? 'inside_zone' : 'idle',
                    title: '',
                    message: ''
                },

                get currentCategoryObj() {
                    if (!this.category) return null;
                    return this.categoryList.find(c => String(c.id) === String(this.category)) || null;
                },

                get currentCategoryObjects() {
                    const current = this.currentCategoryObj;
                    return current && Array.isArray(current.objects) ? current.objects : [];
                },

                get isOutdoorArea() {
                    const current = this.currentCategoryObj;
                    if (current) {
                        return !!current.is_outdoor;
                    }
                    const g = String(this.categoryGroup || '').toLowerCase();
                    return g.includes('outdoor') || g.includes('area luar');
                },

                get isSubmissionBlocked() {
                    return !this.entryGate.allowed || this.camera.compressing || this.captureCheck.checking || this.captureCheck.blocked || (this.photoData && !this.captureCheck.verified);
                },

                get titleSuggestions() {
                    const baseObj = (this.subcategoryName || '').trim();
                    if (!baseObj) {
                        return [];
                    }

                    const roomPart = !this.isOutdoorArea && this.ruanganText && this.ruanganText.trim()
                        ? this.ruanganText.trim()
                        : (!this.isOutdoorArea && this.lantaiText ? this.lantaiText.trim() : '');
                    const locSuffix = roomPart
                        ? ` (${roomPart.slice(0, 16)})`
                        : '';

                    return [
                        `${baseObj} Rusak${locSuffix}`.slice(0, 60),
                        `${baseObj} Tidak Berfungsi`.slice(0, 60),
                        `${baseObj} Perlu Perbaikan`.slice(0, 60)
                    ];
                },

                applyTitleSuggestion(text) {
                    const clean = String(text || '').trim().slice(0, 60);
                    this.judulText = clean;
                    if (this.$refs.judulInput) {
                        this.$refs.judulInput.value = clean;
                    }
                    this.fieldErrors.judul = '';
                    this.resetDuplicateConfirmationIfChanged();
                },

                // DB-driven Kategori Utama + Chip Objek (tanpa hardcode kategori/objek di JS)
                categoryOpen: hasRestoredPhoto || Boolean(initialCategoryId || initialCategoryName || initialLantai || initialRuangan),
                categoriesLoading: false,
                categoryList: Array.isArray(INITIAL_CATEGORIES) ? INITIAL_CATEGORIES : [],
                categoryGroup: '',

                category: '',
                categoryName: '',
                categoryHint: '',

                subcategory: '',
                subcategoryName: '',

                isSubmitting: false,
                fieldErrors: {
                    judul: '',
                    photo: '',
                    location: '',
                    category: '',
                    subcategory: '',
                    lantai: '',
                    ruangan: '',
                    severity: ''
                },

                camera: {
                    open: false,
                    stream: null,
                    captured: false,
                    compressing: false,
                    error: ''
                },
                map: {
                    open: false,
                    instance: null,
                    maxRadius: 40,
                    distance: 0,
                    lastValidLat: null,
                    lastValidLng: null,
                    warning: '',
                    warningTimer: null
                },

                async init() {
                    const syncOverlayScrollLock = () => {
                        const anyOverlayOpen = Boolean(
                            this.camera.open ||
                            this.map.open ||
                            this.captureCheck.showModal ||
                            this.duplicateModal.open ||
                            this.duplicateModal.previewImageUrl
                        );
                        document.body.classList.toggle('overflow-hidden', anyOverlayOpen);
                    };

                    this.$watch('camera.open', syncOverlayScrollLock);
                    this.$watch('map.open', syncOverlayScrollLock);
                    this.$watch('captureCheck.showModal', syncOverlayScrollLock);
                    this.$watch('duplicateModal.open', syncOverlayScrollLock);
                    this.$watch('duplicateModal.previewImageUrl', syncOverlayScrollLock);

                    window.addEventListener('pageshow', () => {
                        this.isSubmitting = false;
                        this.isCheckingDuplicate = false;
                        syncOverlayScrollLock();
                    });

                    this.loadCategories();

                    if (INITIAL_GATE_STATE && INITIAL_GATE_STATE.checked) {
                        this.entryGate.checking = false;
                        return;
                    }

                    await this.verifyEntryLocation();
                },

                normalizeCategoriesResponse(rawList) {
                    if (!Array.isArray(rawList)) return [];
                    return rawList.map(c => {
                        const rawObjects = Array.isArray(c.objects)
                            ? c.objects
                            : (Array.isArray(c.subcategories) ? c.subcategories : []);
                        const objects = rawObjects
                            .filter(o => o && String(o.name || o.nama || '').trim() !== '')
                            .map((o, idx) => ({
                                id: o.id ?? idx,
                                name: String(o.name || o.nama).trim()
                            }));

                        const areaType = c.area_type || c.group || 'Indoor';
                        const isOutdoor = typeof c.is_outdoor === 'boolean'
                            ? c.is_outdoor
                            : (String(areaType).toLowerCase().includes('outdoor') || String(areaType).toLowerCase().includes('area luar'));

                        return {
                            id: c.id,
                            icon: c.icon || '',
                            name: String(c.name || c.nama || '').trim(),
                            area_type: isOutdoor ? 'Outdoor' : 'Indoor',
                            is_outdoor: isOutdoor,
                            hint: c.hint || '',
                            objects: objects
                        };
                    }).filter(c => c.id && c.name !== '');
                },

                restoreOldTaxonomySelection() {
                    if (!this.categoryList.length) return;
                    let foundCat = null;
                    if (initialCategoryId !== null && initialCategoryId !== '') {
                        foundCat = this.categoryList.find(c => String(c.id) === String(initialCategoryId)) || null;
                    }
                    if (!foundCat && initialCategoryName) {
                        const targetLower = String(initialCategoryName).trim().toLowerCase();
                        foundCat = this.categoryList.find(c => c.name.toLowerCase() === targetLower) || null;
                    }
                    if (foundCat) {
                        this.selectCategory(foundCat, true);
                        if (initialSubcategoryName) {
                            const subLower = String(initialSubcategoryName).trim().toLowerCase();
                            const foundObj = (foundCat.objects || []).find(o => o.name.toLowerCase() === subLower);
                            if (foundObj) {
                                this.selectObjectChip(foundObj);
                            }
                        }
                    }
                },

                async loadCategories() {
                    if (Array.isArray(INITIAL_CATEGORIES) && INITIAL_CATEGORIES.length > 0) {
                        this.categoryList = this.normalizeCategoriesResponse(INITIAL_CATEGORIES);
                        this.restoreOldTaxonomySelection();
                    }

                    this.categoriesLoading = true;
                    try {
                        const res = await fetch('/api/categories', {
                            cache: 'no-store',
                            headers: {
                                'Accept': 'application/json'
                            }
                        });
                        if (!res.ok) throw new Error('Bad response');
                        const data = await res.json();
                        const freshList = this.normalizeCategoriesResponse(data);
                        this.categoryList = freshList;

                        if (this.category) {
                            const stillExists = this.categoryList.find(c => String(c.id) === String(this.category));
                            if (!stillExists) {
                                this.resetCategory();
                            } else {
                                const previousObject = this.subcategoryName;
                                this.selectCategory(stillExists, true);
                                if (previousObject) {
                                    const matchingObj = (stillExists.objects || []).find(
                                        o => o.name.toLowerCase() === previousObject.toLowerCase()
                                    );
                                    if (matchingObj) {
                                        this.selectObjectChip(matchingObj);
                                    }
                                }
                            }
                        } else {
                            this.restoreOldTaxonomySelection();
                        }
                    } catch (e) {
                        console.error(e);
                    } finally {
                        this.categoriesLoading = false;
                    }
                },

                // Point-in-Polygon (Ray-Casting + Vertex & Boundary Edge Inclusion)
                isPointInPolygon(point, polygon) {
                    if (!Array.isArray(polygon) || polygon.length < 3) return false;
                    const x = Number(point[0]);
                    const y = Number(point[1]);
                    if (!Number.isFinite(x) || !Number.isFinite(y)) return false;

                    let inside = false;
                    const epsilon = 1e-9;
                    const n = polygon.length;

                    for (let i = 0, j = n - 1; i < n; j = i++) {
                        const xi = Number(polygon[i][0]);
                        const yi = Number(polygon[i][1]);
                        const xj = Number(polygon[j][0]);
                        const yj = Number(polygon[j][1]);

                        // 1. Check vertex coincidence
                        if (Math.abs(x - xi) <= epsilon && Math.abs(y - yi) <= epsilon) {
                            return true;
                        }

                        // 2. Check boundary segment inclusion
                        const minX = Math.min(xi, xj) - epsilon;
                        const maxX = Math.max(xi, xj) + epsilon;
                        const minY = Math.min(yi, yj) - epsilon;
                        const maxY = Math.max(yi, yj) + epsilon;

                        if (x >= minX && x <= maxX && y >= minY && y <= maxY) {
                            const dx = xj - xi;
                            const dy = yj - yi;
                            const segLenSq = dx * dx + dy * dy;
                            if (segLenSq <= epsilon * epsilon) {
                                return true;
                            }
                            const cross = Math.abs((x - xi) * dy - (y - yi) * dx);
                            const perpDist = cross / Math.sqrt(segLenSq);
                            if (perpDist <= epsilon) {
                                return true;
                            }
                        }

                        // 3. Ray-Casting intersection
                        if ((yi > y) !== (yj > y)) {
                            if (Math.abs(yj - yi) <= epsilon) continue;
                            const intersect = x < ((xj - xi) * (y - yi)) / (yj - yi) + xi;
                            if (intersect) inside = !inside;
                        }
                    }

                    return inside;
                },

                isPointInUntanZone(lat, lng) {
                    if (!Array.isArray(this.untanPolygons) || this.untanPolygons.length === 0) {
                        return false;
                    }
                    const pt = [Number(lat), Number(lng)];
                    return this.untanPolygons.some(poly => this.isPointInPolygon(pt, poly));
                },

                // Pemeriksaan Lokasi 1: Sebelum Masuk Halaman Buat Laporan
                async verifyEntryLocation() {
                    this.entryGate.checking = true;
                    this.entryGate.allowed = false;
                    this.entryGate.status = 'checking';
                    this.entryGate.title = 'Memeriksa Lokasi GPS Perangkat';
                    this.entryGate.message = 'Sistem sedang memeriksa posisi GPS perangkat Anda untuk memastikan Anda berada di dalam zona kampus Universitas Tanjungpura (UNTAN)...';

                    if (!Array.isArray(this.untanPolygons) || this.untanPolygons.length === 0) {
                        this.entryGate.checking = false;
                        this.entryGate.allowed = false;
                        this.entryGate.status = 'no_polygon';
                        this.entryGate.title = 'Data Zona UNTAN Belum Tersedia';
                        this.entryGate.message = 'Data polygon batas wilayah kampus Universitas Tanjungpura (UNTAN) belum tersedia atau tidak valid di database. Proses pelaporan tidak dapat dilanjutkan.';
                        return false;
                    }

                    try {
                        await this.getGPS();
                    } catch (err) {
                        this.entryGate.checking = false;
                        this.entryGate.allowed = false;
                        this.entryGate.status = err.status || 'gps_error';
                        this.entryGate.title = err.title || 'Gagal Memperoleh Lokasi GPS';
                        this.entryGate.message = err.message || 'Lokasi GPS perangkat tidak dapat diperoleh. Pastikan izin lokasi dan fitur GPS perangkat Anda aktif.';
                        return false;
                    }

                    if (!Number.isFinite(this.gps.accuracy) || this.gps.accuracy <= 0 || this.gps.accuracy > this.maxGpsAccuracy) {
                        this.entryGate.checking = false;
                        this.entryGate.allowed = false;
                        this.entryGate.status = 'low_accuracy';
                        this.entryGate.title = 'Akurasi GPS Terlalu Rendah';
                        this.entryGate.message = `Akurasi GPS perangkat Anda saat ini terlalu rendah (±${Math.round(this.gps.accuracy || 0)} meter). Silakan coba mendapatkan lokasi yang lebih akurat di area terbuka (maksimal ±${this.maxGpsAccuracy} meter) sebelum membuat laporan.`;
                        return false;
                    }

                    if (!navigator.onLine) {
                        this.entryGate.checking = false;
                        this.entryGate.allowed = false;
                        this.entryGate.status = 'offline';
                        this.entryGate.title = 'Koneksi Internet Terputus';
                        this.entryGate.message = 'Validasi lokasi GPS terhadap batas wilayah kampus UNTAN membutuhkan koneksi server. Pastikan perangkat Anda terhubung ke internet lalu periksa ulang lokasi.';
                        return false;
                    }

                    const resolved = await this.resolveLocation();
                    if (!resolved && !navigator.onLine) {
                        this.entryGate.checking = false;
                        this.entryGate.allowed = false;
                        this.entryGate.status = 'offline';
                        this.entryGate.title = 'Koneksi Internet Terputus';
                        this.entryGate.message = 'Tidak dapat menghubungi server LaporUNTAN untuk memvalidasi zona kampus. Periksa koneksi internet Anda lalu coba kembali.';
                        return false;
                    }
                    const hasPolygon = Array.isArray(this.untanPolygons) && this.untanPolygons.length > 0 && (resolved ? resolved.has_untan_polygon !== false : true);

                    if (!hasPolygon) {
                        this.entryGate.checking = false;
                        this.entryGate.allowed = false;
                        this.entryGate.status = 'no_polygon';
                        this.entryGate.title = 'Data Zona UNTAN Belum Tersedia';
                        this.entryGate.message = 'Data polygon batas wilayah kampus Universitas Tanjungpura (UNTAN) belum tersedia atau tidak valid di database. Proses pelaporan tidak dapat dilanjutkan.';
                        return false;
                    }

                    const insideLocal = this.isPointInUntanZone(this.gps.lat, this.gps.lng);
                    const insideServer = resolved ? !!resolved.in_campus : insideLocal;

                    if (!insideLocal || !insideServer) {
                        this.entryGate.checking = false;
                        this.entryGate.allowed = false;
                        this.entryGate.status = 'outside_zone';
                        this.entryGate.title = 'Lokasi di Luar Zona UNTAN';
                        this.entryGate.message = 'Posisi Anda terdeteksi berada di luar zona kampus Universitas Tanjungpura (UNTAN). Anda tidak dapat mengakses halaman Buat Laporan karena fitur pelaporan hanya tersedia di dalam zona kampus UNTAN.';
                        return false;
                    }

                    this.gps.initialLat = this.gps.lat;
                    this.gps.initialLng = this.gps.lng;
                    this.entryGate.checking = false;
                    this.entryGate.allowed = true;
                    this.entryGate.status = 'inside_zone';
                    this.entryGate.title = 'Lokasi di Dalam Zona UNTAN';
                    this.entryGate.message = 'Posisi Anda berada di dalam zona kampus Universitas Tanjungpura (UNTAN).';
                    return true;
                },

                // Pemeriksaan Lokasi 2: Setelah Pengambilan Foto (Capture)
                async verifyPostCaptureLocation() {
                    this.captureCheck.checking = true;
                    this.captureCheck.verified = false;
                    this.captureCheck.blocked = false;
                    this.captureCheck.showModal = false;

                    try {
                        await this.getGPS();
                    } catch (err) {
                        this.captureCheck.checking = false;
                        this.captureCheck.verified = false;
                        this.captureCheck.blocked = true;
                        this.captureCheck.status = err.status || 'gps_error';
                        this.captureCheck.title = err.title || 'Lokasi GPS Gagal Diperoleh';
                        this.captureCheck.message = err.message || 'Lokasi GPS tidak dapat diperbarui setelah pengambilan foto. Pengiriman laporan tidak dapat dilanjutkan.';
                        this.closeCamera();
                        this.captureCheck.showModal = true;
                        return false;
                    }

                    if (!Number.isFinite(this.gps.accuracy) || this.gps.accuracy <= 0 || this.gps.accuracy > this.maxGpsAccuracy) {
                        this.captureCheck.checking = false;
                        this.captureCheck.verified = false;
                        this.captureCheck.blocked = true;
                        this.captureCheck.status = 'low_accuracy';
                        this.captureCheck.title = 'Akurasi GPS Terlalu Rendah';
                        this.captureCheck.message = `Akurasi GPS saat pengambilan foto terlalu rendah (±${Math.round(this.gps.accuracy || 0)} meter). Silakan coba mendapatkan lokasi yang lebih akurat (maksimal ±${this.maxGpsAccuracy} meter) lalu ambil ulang foto.`;
                        this.closeCamera();
                        this.captureCheck.showModal = true;
                        return false;
                    }

                    if (!navigator.onLine) {
                        this.entryGate.checking = false;
                        this.entryGate.allowed = false;
                        this.entryGate.status = 'offline';
                        this.entryGate.title = 'Koneksi Internet Terputus';
                        this.entryGate.message = 'Validasi lokasi GPS terhadap batas wilayah kampus UNTAN membutuhkan koneksi server. Pastikan perangkat Anda terhubung ke internet lalu periksa ulang lokasi.';
                        return false;
                    }

                    const resolved = await this.resolveLocation();
                    if (!resolved && !navigator.onLine) {
                        this.entryGate.checking = false;
                        this.entryGate.allowed = false;
                        this.entryGate.status = 'offline';
                        this.entryGate.title = 'Koneksi Internet Terputus';
                        this.entryGate.message = 'Tidak dapat menghubungi server LaporUNTAN untuk memvalidasi zona kampus. Periksa koneksi internet Anda lalu coba kembali.';
                        return false;
                    }
                    const hasPolygon = Array.isArray(this.untanPolygons) && this.untanPolygons.length > 0 && (resolved ? resolved.has_untan_polygon !== false : true);

                    if (!hasPolygon) {
                        this.captureCheck.checking = false;
                        this.captureCheck.verified = false;
                        this.captureCheck.blocked = true;
                        this.captureCheck.status = 'no_polygon';
                        this.captureCheck.title = 'Data Zona UNTAN Belum Tersedia';
                        this.captureCheck.message = 'Data polygon batas wilayah kampus UNTAN belum tersedia atau tidak valid di database. Pengiriman laporan tidak dapat dilanjutkan.';
                        this.closeCamera();
                        this.captureCheck.showModal = true;
                        return false;
                    }

                    const insideLocal = this.isPointInUntanZone(this.gps.lat, this.gps.lng);
                    const insideServer = resolved ? !!resolved.in_campus : insideLocal;

                    if (!insideLocal || !insideServer) {
                        this.captureCheck.checking = false;
                        this.captureCheck.verified = false;
                        this.captureCheck.blocked = true;
                        this.captureCheck.status = 'outside_zone';
                        this.captureCheck.title = 'Lokasi di Luar Zona UNTAN';
                        this.captureCheck.message = 'Posisi Anda terdeteksi berada di luar area kampus Universitas Tanjungpura. Pengiriman laporan tidak dapat dilanjutkan karena fitur pelaporan hanya tersedia di dalam zona kampus UNTAN.';
                        this.closeCamera();
                        this.captureCheck.showModal = true;
                        return false;
                    }

                    this.captureCheck.checking = false;
                    this.captureCheck.verified = true;
                    this.captureCheck.blocked = false;
                    this.captureCheck.status = 'inside_zone';
                    this.captureCheck.title = 'Lokasi di Dalam Zona UNTAN';
                    this.captureCheck.message = 'Posisi Anda masih berada di dalam zona kampus Universitas Tanjungpura.';
                    return true;
                },

                // Helpers Kategori Utama & Chip Objek Tunggal
                resetCategory() {
                    this.category = '';
                    this.categoryName = '';
                    this.categoryGroup = '';
                    this.categoryHint = '';
                    this.showCategoryHint = false;
                    this.subcategory = '';
                    this.subcategoryName = '';
                    this.fieldErrors.category = '';
                    this.fieldErrors.subcategory = '';
                },
                selectCategory(cat, preserveIndoorInputs = false) {
                    if (!cat) {
                        this.resetCategory();
                        return;
                    }

                    const isChanged = String(this.category) !== String(cat.id);
                    this.category = String(cat.id);
                    this.categoryName = cat.name || '';
                    this.categoryGroup = cat.area_type || (cat.is_outdoor ? 'Outdoor' : 'Indoor');
                    this.categoryHint = cat.hint || '';
                    if (isChanged) {
                        this.showCategoryHint = false;
                    }
                    this.fieldErrors.category = '';

                    // Saat kategori berubah, wajib reset pilihan chip objek sebelumnya
                    if (isChanged) {
                        this.subcategory = '';
                        this.subcategoryName = '';
                        this.fieldErrors.subcategory = '';
                    }

                    // Outdoor wajib menyembunyikan sekaligus mengosongkan input lantai dan ruangan
                    if (cat.is_outdoor && !preserveIndoorInputs) {
                        this.lantaiText = '';
                        this.ruanganText = '';
                        this.fieldErrors.lantai = '';
                        this.fieldErrors.ruangan = '';
                    } else if (cat.is_outdoor) {
                        this.lantaiText = '';
                        this.ruanganText = '';
                    }

                    this.resetDuplicateConfirmationIfChanged();
                },
                selectObjectChip(obj) {
                    if (!obj) {
                        this.subcategory = '';
                        this.subcategoryName = '';
                        return;
                    }
                    this.subcategory = String(obj.id);
                    this.subcategoryName = obj.name || '';
                    this.fieldErrors.subcategory = '';
                    this.resetDuplicateConfirmationIfChanged();
                },
                selectSeverity(level) {
                    if (['ringan', 'sedang', 'darurat'].includes(level)) {
                        this.severityLevel = level;
                        this.fieldErrors.severity = '';
                    }
                },

                // CAMERA
                async openCamera(isRetake = false) {
                    if (!this.entryGate.allowed) {
                        await this.verifyEntryLocation();
                        if (!this.entryGate.allowed) return;
                    }

                    // tutup map dulu biar gak ganggu kamera
                    this.map.open = false;
                    this.fieldErrors.photo = '';
                    this.camera.error = '';
                    this.camera.compressing = false;

                    try {
                        if (isRetake && this.photoData) {
                            this.previousPhotoBackup = {
                                photoData: this.photoData,
                                photoMeta: this.photoMeta,
                                verified: this.captureCheck.verified,
                                blocked: this.captureCheck.blocked
                            };
                        } else if (!isRetake) {
                            this.previousPhotoBackup = null;
                            this.photoData = '';
                            this.photoMeta = null;
                            this.captureCheck.verified = false;
                            this.captureCheck.blocked = false;
                        }
                        this.camera.captured = false;
                        this.camera.open = true;

                        const stream = await navigator.mediaDevices.getUserMedia({
                            video: {
                                facingMode: {
                                    ideal: 'environment'
                                }
                            },
                            audio: false
                        });

                        this.camera.stream = stream;
                        this.$refs.video.srcObject = stream;
                    } catch (e) {
                        this.fieldErrors.photo = 'Kamera gagal dibuka: ' + (e.name || e.message || 'Pastikan izin kamera perangkat Anda aktif.');
                        this.camera.open = false;
                    }
                },

                async capturePhoto() {
                    if (this.camera.compressing || this.captureCheck.checking) return;

                    const v = this.$refs.video;
                    if (!v) {
                        this.camera.error = 'Kamera belum siap. Silakan ulangi pembukaan kamera.';
                        return;
                    }

                    this.camera.compressing = true;
                    this.camera.error = '';
                    this.fieldErrors.photo = '';
                    this.fieldErrors.location = '';

                    try {
                        let compressedResult = null;

                        if (window.LaporPhotoCompressor && typeof window.LaporPhotoCompressor.compressVideoFrame === 'function') {
                            compressedResult = await window.LaporPhotoCompressor.compressVideoFrame(v, {
                                maxDimension: 1600,
                                targetMaxBytes: 400 * 1024,
                                qualitySteps: [0.82, 0.78, 0.72, 0.68, 0.65],
                                preferredMimeType: 'image/jpeg'
                            });
                        } else {
                            // Fallback proportional downscaling & adaptive compression (1600px, quality 0.82 -> 0.65)
                            const srcW = Number(v.videoWidth) || 1280;
                            const srcH = Number(v.videoHeight) || 720;
                            const maxDim = 1600;
                            const longest = Math.max(srcW, srcH);
                            const scale = longest > maxDim ? (maxDim / longest) : 1;
                            const targetW = Math.max(1, Math.round(srcW * scale));
                            const targetH = Math.max(1, Math.round(srcH * scale));

                            const c = document.createElement('canvas');
                            c.width = targetW;
                            c.height = targetH;
                            const ctx = c.getContext('2d');
                            ctx.imageSmoothingEnabled = true;
                            ctx.imageSmoothingQuality = 'high';
                            ctx.fillStyle = '#ffffff';
                            ctx.fillRect(0, 0, targetW, targetH);
                            ctx.drawImage(v, 0, 0, targetW, targetH);

                            const qualities = [0.82, 0.78, 0.72, 0.68, 0.65];
                            let bestDataUrl = '';
                            let bestBytes = 0;
                            let usedQuality = 0.82;

                            for (const q of qualities) {
                                const candidateUrl = c.toDataURL('image/jpeg', q);
                                const base64Part = candidateUrl.split(',')[1] || '';
                                const byteEstimate = Math.floor((base64Part.length * 3) / 4);
                                if (!bestDataUrl || byteEstimate < bestBytes) {
                                    bestDataUrl = candidateUrl;
                                    bestBytes = byteEstimate;
                                    usedQuality = q;
                                }
                                if (byteEstimate > 0 && byteEstimate <= 400 * 1024) {
                                    break;
                                }
                            }

                            compressedResult = {
                                dataUrl: bestDataUrl,
                                mimeType: 'image/jpeg',
                                extension: 'jpg',
                                width: targetW,
                                height: targetH,
                                originalWidth: srcW,
                                originalHeight: srcH,
                                sizeBytes: bestBytes,
                                sizeFormatted: bestBytes > 0 ? (Math.round(bestBytes / 1024) + ' KB') : '',
                                quality: usedQuality
                            };
                        }

                        if (!compressedResult || !compressedResult.dataUrl || !compressedResult.dataUrl.startsWith('data:image/')) {
                            throw new Error('Hasil pengambilan foto kosong atau tidak valid.');
                        }

                        this.photoData = compressedResult.dataUrl;
                        this.photoMeta = {
                            width: compressedResult.width,
                            height: compressedResult.height,
                            originalWidth: compressedResult.originalWidth,
                            originalHeight: compressedResult.originalHeight,
                            sizeBytes: compressedResult.sizeBytes,
                            sizeFormatted: compressedResult.sizeFormatted,
                            mimeType: compressedResult.mimeType || 'image/jpeg',
                            extension: compressedResult.extension || 'jpg',
                            quality: compressedResult.quality
                        };
                        this.previousPhotoBackup = null;
                        this.camera.captured = true;
                        this.camera.compressing = false;

                        // Pemeriksaan lokasi kedua wajib dilakukan setelah pengambilan foto
                        await this.verifyPostCaptureLocation();
                    } catch (err) {
                        this.camera.compressing = false;
                        const errMsg = err?.message || 'Gagal mengambil dan mengompresi foto. Silakan coba lagi.';
                        this.camera.error = errMsg;
                        this.fieldErrors.photo = errMsg;
                    }
                },
                retake() {
                    if (this.camera.compressing) return;
                    this.camera.captured = false;
                    this.camera.error = '';
                    this.photoData = '';
                    this.photoMeta = null;
                    this.captureCheck.verified = false;
                    this.captureCheck.blocked = false;
                },
                usePhoto() {
                    if (this.camera.compressing || this.captureCheck.checking) return;
                    if (this.captureCheck.blocked || !this.captureCheck.verified) {
                        this.closeCamera();
                        this.captureCheck.showModal = true;
                        return;
                    }
                    this.previousPhotoBackup = null;
                    this.fieldErrors.photo = '';
                    this.fieldErrors.location = '';
                    this.closeCamera();
                    this.categoryOpen = true;
                },
                closeCamera() {
                    if (this.camera.stream) this.camera.stream.getTracks().forEach(t => t.stop());
                    this.camera.stream = null;
                    this.camera.open = false;
                    this.camera.compressing = false;
                    this.camera.error = '';

                    if (!this.camera.captured && this.previousPhotoBackup) {
                        this.photoData = this.previousPhotoBackup.photoData;
                        this.photoMeta = this.previousPhotoBackup.photoMeta;
                        this.captureCheck.verified = this.previousPhotoBackup.verified;
                        this.captureCheck.blocked = this.previousPhotoBackup.blocked;
                        this.previousPhotoBackup = null;
                    }
                },

                // GEOLOCATION
                calculateDistance(lat1, lng1, lat2, lng2) {
                    const R = 6371000; // meter
                    const toRad = deg => (deg * Math.PI) / 180;
                    const dLat = toRad(lat2 - lat1);
                    const dLng = toRad(lng2 - lng1);
                    const a = Math.sin(dLat / 2) * Math.sin(dLat / 2) +
                        Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) *
                        Math.sin(dLng / 2) * Math.sin(dLng / 2);
                    return R * (2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a)));
                },

                async getGPS() {
                    return new Promise((resolve, reject) => {
                        if (!('geolocation' in navigator)) {
                            return reject({
                                status: 'gps_unavailable',
                                title: 'GPS Perangkat Tidak Tersedia',
                                message: 'Peramban atau perangkat Anda tidak mendukung fitur geolokasi GPS. Proses pelaporan tidak dapat dilanjutkan.'
                            });
                        }
                        navigator.geolocation.getCurrentPosition(
                            pos => {
                                this.gps.lat = pos.coords.latitude.toFixed(6);
                                this.gps.lng = pos.coords.longitude.toFixed(6);
                                this.gps.accuracy = Number(pos.coords.accuracy || 0);
                                this.gps.originLat = Number(this.gps.lat);
                                this.gps.originLng = Number(this.gps.lng);
                                resolve(pos);
                            },
                            err => {
                                console.warn(err);
                                if (err && err.code === 1) {
                                    reject({
                                        status: 'permission_denied',
                                        title: 'Izin Akses Lokasi Ditolak',
                                        message: 'Anda menolak permintaan izin lokasi GPS. Fitur Buat Laporan mewajibkan izin lokasi aktif untuk memastikan Anda berada di dalam zona kampus UNTAN.'
                                    });
                                } else if (err && err.code === 2) {
                                    reject({
                                        status: 'gps_unavailable',
                                        title: 'GPS Perangkat Tidak Aktif',
                                        message: 'Sinyal atau layanan GPS pada perangkat Anda tidak aktif atau tidak tersedia. Silakan aktifkan GPS perangkat Anda terlebih dahulu.'
                                    });
                                } else {
                                    reject({
                                        status: 'gps_timeout',
                                        title: 'Lokasi GPS Gagal Diperoleh',
                                        message: 'Waktu pengambilan lokasi GPS habis atau sinyal terlalu lemah. Silakan coba lagi di area terbuka.'
                                    });
                                }
                            }, {
                                enableHighAccuracy: true,
                                timeout: 12000,
                                maximumAge: 0
                            }
                        );
                    });
                },

                // BACKEND RESOLVE (Sinkronisasi dengan database geofences scope UNTAN)
                async resolveLocation() {
                    try {
                        if (!this.gps.lat || !this.gps.lng) return null;
                        const params = new URLSearchParams({
                            lat: this.gps.lat,
                            lng: this.gps.lng
                        });
                        if (this.gps.accuracy !== null && Number.isFinite(this.gps.accuracy)) {
                            params.set('accuracy', String(this.gps.accuracy));
                        }
                        const res = await fetch(`${RESOLVE_ENDPOINT}?${params.toString()}`, {
                            headers: {
                                'Accept': 'application/json'
                            }
                        });
                        if (!res.ok) throw new Error('resolve failed');
                        const data = await res.json();
                        this.faculty = data?.faculty || '';
                        this.building = data?.building || '';
                        this.buildingId = data?.building_id ?? null;
                        if (Array.isArray(data?.untan_polygons)) {
                            this.untanPolygons = data.untan_polygons;
                        }
                        this.resetDuplicateConfirmationIfChanged();
                        return data;
                    } catch (_) {
                        this.faculty = this.faculty || '';
                        this.building = this.building || '';
                        return null;
                    }
                },

                // MAP MODAL (Leaflet dengan batas polygon zona UNTAN dari database, bukan maxBounds persegi panjang)
                async openMapModal() {
                    if (!this.gps.lat || !this.gps.lng) {
                        try {
                            await this.getGPS();
                        } catch (_) {}
                    }

                    const currentLat = Number(this.gps.lat || -0.056);
                    const currentLng = Number(this.gps.lng || 109.343);

                    if (this.gps.originLat === null || this.gps.originLng === null) {
                        this.gps.originLat = currentLat;
                        this.gps.originLng = currentLng;
                    }

                    this.map.lastValidLat = currentLat;
                    this.map.lastValidLng = currentLng;
                    this.map.distance = Math.round(
                        this.calculateDistance(this.gps.originLat, this.gps.originLng, currentLat, currentLng)
                    );
                    this.map.warning = '';
                    this.map.open = true;

                    this.$nextTick(() => {
                        const lat = currentLat;
                        const lng = currentLng;
                        const originLat = this.gps.originLat;
                        const originLng = this.gps.originLng;

                        if (!this.map.instance) {
                            this.map.instance = L.map('mapPicker', {
                                zoomControl: true,
                                minZoom: 13,
                                maxZoom: 24
                            }).setView([lat, lng], 19);

                            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                                maxZoom: 24,
                                maxNativeZoom: 19,
                                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
                            }).addTo(this.map.instance);

                            // Gambar polygon batas UNTAN dari database
                            if (Array.isArray(this.untanPolygons)) {
                                this.untanPolygons.forEach(polyCoords => {
                                    if (Array.isArray(polyCoords) && polyCoords.length >= 3) {
                                        L.polygon(polyCoords, {
                                            color: '#9333ea',
                                            weight: 2.5,
                                            dashArray: '8, 4',
                                            fillColor: '#c084fc',
                                            fillOpacity: 0.08
                                        }).addTo(this.map.instance);
                                    }
                                });
                            }

                            // Lingkaran batas radius 40 meter dari titik awal GPS
                            L.circle([originLat, originLng], {
                                radius: this.map.maxRadius,
                                color: '#171717',
                                weight: 2,
                                dashArray: '6, 6',
                                fillColor: '#171717',
                                fillOpacity: 0.06
                            }).addTo(this.map.instance);

                            let isReverting = false;

                            this.map.instance.on('move', () => {
                                if (isReverting) return;
                                const center = this.map.instance.getCenter();
                                const dist = this.calculateDistance(originLat, originLng, center.lat, center.lng);
                                const insideUntan = this.isPointInUntanZone(center.lat, center.lng);

                                if (dist <= this.map.maxRadius && insideUntan) {
                                    this.gps.lat = center.lat.toFixed(6);
                                    this.gps.lng = center.lng.toFixed(6);
                                    this.map.lastValidLat = center.lat;
                                    this.map.lastValidLng = center.lng;
                                    this.map.distance = Math.round(dist);
                                }
                            });

                            let timer = null;
                            this.map.instance.on('moveend', () => {
                                if (isReverting) {
                                    isReverting = false;
                                    return;
                                }

                                const center = this.map.instance.getCenter();
                                const dist = this.calculateDistance(originLat, originLng, center.lat, center.lng);
                                const insideUntan = this.isPointInUntanZone(center.lat, center.lng);

                                if (!insideUntan || dist > this.map.maxRadius) {
                                    isReverting = true;
                                    const revertLat = this.map.lastValidLat ?? originLat;
                                    const revertLng = this.map.lastValidLng ?? originLng;

                                    this.gps.lat = Number(revertLat).toFixed(6);
                                    this.gps.lng = Number(revertLng).toFixed(6);
                                    this.map.distance = Math.round(
                                        this.calculateDistance(originLat, originLng, revertLat, revertLng)
                                    );

                                    this.map.warning = !insideUntan
                                        ? 'Perubahan ditolak otomatis: Titik lokasi berada di luar batas polygon zona kampus UNTAN.'
                                        : `Perubahan ditolak otomatis: Jarak (${Math.round(dist)} m) melebihi batas maksimal 40 meter dari titik awal.`;
                                    clearTimeout(this.map.warningTimer);
                                    this.map.warningTimer = setTimeout(() => {
                                        this.map.warning = '';
                                    }, 3500);

                                    this.map.instance.panTo([revertLat, revertLng], { animate: true });
                                    return;
                                }

                                clearTimeout(timer);
                                timer = setTimeout(() => this.resolveLocation(), 400);
                            });
                        } else {
                            this.map.instance.setView([lat, lng], 19);
                        }

                        setTimeout(() => {
                            this.map.instance && this.map.instance.invalidateSize();
                        }, 100);
                    });
                },

                closeMapModal() {
                    this.map.open = false;
                    if (this.map.instance) {
                        this.map.instance.remove();
                        this.map.instance = null;
                    }
                },

                // VALIDATION SEBELUM SUBMIT (PESAN INLINE TANPA ALERT BROWSER)
                clearFieldErrors() {
                    this.fieldErrors = {
                        judul: '',
                        photo: '',
                        location: '',
                        category: '',
                        subcategory: '',
                        lantai: '',
                        ruangan: '',
                        severity: ''
                    };
                },

                validate() {
                    this.clearFieldErrors();
                    let firstInvalidSection = null;

                    if (!this.entryGate.allowed) {
                        this.fieldErrors.location = this.entryGate.message || 'Anda berada di luar zona kampus UNTAN.';
                        return false;
                    }

                    const judulVal = (this.$refs.judulInput ? this.$refs.judulInput.value : '').trim();
                    if (!judulVal) {
                        this.fieldErrors.judul = 'Judul laporan wajib diisi.';
                        firstInvalidSection = firstInvalidSection || 'section-judul';
                    }

                    if (!this.photoData) {
                        this.fieldErrors.photo = 'Ambil foto bukti kerusakan di lokasi terlebih dahulu.';
                        firstInvalidSection = firstInvalidSection || 'section-media-lokasi';
                    } else if (this.captureCheck.checking) {
                        this.fieldErrors.location = 'Sistem masih memeriksa lokasi GPS Anda, mohon tunggu sebentar.';
                        firstInvalidSection = firstInvalidSection || 'section-media-lokasi';
                    } else if (this.captureCheck.blocked || !this.captureCheck.verified) {
                        this.fieldErrors.location = this.captureCheck.message || 'Lokasi pengambilan foto tidak berada di dalam zona kampus UNTAN.';
                        this.captureCheck.showModal = true;
                        firstInvalidSection = firstInvalidSection || 'section-media-lokasi';
                    }

                    if (!this.gps.lat || !this.gps.lng) {
                        this.fieldErrors.location = 'Koordinat lokasi GPS belum tersedia.';
                        firstInvalidSection = firstInvalidSection || 'section-media-lokasi';
                    } else if (!this.isPointInUntanZone(this.gps.lat, this.gps.lng)) {
                        this.captureCheck.blocked = true;
                        this.captureCheck.verified = false;
                        this.captureCheck.status = 'outside_zone';
                        this.captureCheck.title = 'Lokasi di Luar Zona UNTAN';
                        this.captureCheck.message = 'Posisi Anda terdeteksi berada di luar area kampus Universitas Tanjungpura. Pengiriman laporan tidak dapat dilanjutkan karena fitur pelaporan hanya tersedia di dalam zona kampus UNTAN.';
                        this.fieldErrors.location = this.captureCheck.message;
                        this.captureCheck.showModal = true;
                        firstInvalidSection = firstInvalidSection || 'section-media-lokasi';
                    }

                    if (!this.category || !this.currentCategoryObj) {
                        this.categoryOpen = true;
                        this.fieldErrors.category = 'Pilih kategori utama kerusakan fasilitas.';
                        firstInvalidSection = firstInvalidSection || 'section-kategori';
                    } else {
                        const validObj = this.currentCategoryObjects.some(o => o.name === this.subcategoryName);
                        if (!this.subcategoryName || !validObj) {
                            this.categoryOpen = true;
                            this.fieldErrors.subcategory = 'Pilih satu chip objek fasilitas yang rusak.';
                            firstInvalidSection = firstInvalidSection || 'section-kategori';
                        }
                    }

                    if (!this.isOutdoorArea) {
                        if (this.lantaiText && !this.floorOptions.includes(this.lantaiText)) {
                            this.fieldErrors.lantai = 'Pilihan lantai tidak valid.';
                            firstInvalidSection = firstInvalidSection || 'section-indoor-lokasi';
                        }
                        if (this.ruanganText && this.ruanganText.trim().length > 100) {
                            this.fieldErrors.ruangan = 'Nama atau kode ruangan maksimal 100 karakter.';
                            firstInvalidSection = firstInvalidSection || 'section-indoor-lokasi';
                        }
                    }

                    if (!['ringan', 'sedang', 'darurat'].includes(this.severityLevel)) {
                        this.categoryOpen = true;
                        this.fieldErrors.severity = 'Pilih tingkat dampak kerusakan fasilitas (Ringan, Sedang, atau Darurat).';
                        firstInvalidSection = firstInvalidSection || 'section-severity';
                    }

                    if (firstInvalidSection) {
                        const el = document.getElementById(firstInvalidSection);
                        if (el && typeof el.scrollIntoView === 'function') {
                            el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        }
                        return false;
                    }

                    return true;
                },

                buildDuplicateCheckPayload() {
                    const judulVal = (this.$refs.judulInput ? this.$refs.judulInput.value : (this.judulText || '')).trim();
                    return {
                        lat: this.gps.lat,
                        lng: this.gps.lng,
                        category_id: this.category ? Number(this.category) : null,
                        category_group: this.categoryGroup || '',
                        gedung_id: this.buildingId || null,
                        building: this.building || '',
                        category_name: this.categoryName || '',
                        subcategory_name: this.subcategoryName || '',
                        lantai: this.isOutdoorArea ? '' : (this.lantaiText || ''),
                        ruangan: this.isOutdoorArea ? '' : (this.ruanganText || '').trim(),
                        judul: judulVal
                    };
                },

                buildDuplicateSignature() {
                    return JSON.stringify(this.buildDuplicateCheckPayload());
                },

                resetDuplicateConfirmationIfChanged() {
                    if (!this.confirmNotDuplicate) return;
                    if (this.confirmedDuplicateSignature !== this.buildDuplicateSignature()) {
                        this.confirmNotDuplicate = false;
                        this.confirmedDuplicateSignature = '';
                    }
                },

                confirmNotDuplicateAndSubmit() {
                    if (this.isSubmitting || this.duplicateModal.supportingId !== null) return;
                    this.confirmNotDuplicate = true;
                    this.confirmedDuplicateSignature = this.buildDuplicateSignature();
                    this.duplicateModal.open = false;
                    this.duplicateModal.error = '';
                    this.proceedSubmitReport();
                },

                toggleSelectDuplicateVote(candidate) {
                    if (!candidate || !candidate.id || this.duplicateModal.supportingId !== null || this.duplicateModal.successMessage) return;
                    if (candidate.already_supported || !candidate.within_voting_radius) return;

                    this.duplicateModal.error = '';
                    if (this.duplicateModal.selectedVoteCandidateId === candidate.id) {
                        this.duplicateModal.selectedVoteCandidateId = null;
                        return;
                    }

                    this.duplicateModal.selectedVoteCandidateId = candidate.id;
                    if (!this.duplicateModal.supportComment && this.catatanText) {
                        this.duplicateModal.supportComment = this.catatanText.trim();
                    }

                    this.$nextTick(() => {
                        const box = document.getElementById(`dup-vote-box-${candidate.id}`);
                        if (box && typeof box.scrollIntoView === 'function') {
                            box.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                        }
                    });
                },

                async refreshDuplicateGps() {
                    if (this.duplicateModal.refreshingGps || this.duplicateModal.supportingId !== null) return;
                    this.duplicateModal.refreshingGps = true;
                    this.duplicateModal.error = '';

                    try {
                        await this.getGPS();
                        if (!this.isPointInUntanZone(this.gps.lat, this.gps.lng)) {
                            this.duplicateModal.error = 'Posisi GPS terkini berada di luar zona kampus UNTAN.';
                            return;
                        }
                        await this.resolveLocation();

                        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                        const res = await fetch(CHECK_DUPLICATE_ENDPOINT, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken
                            },
                            body: JSON.stringify(this.buildDuplicateCheckPayload())
                        });

                        if (res.ok) {
                            const data = await res.json();
                            if (data && Array.isArray(data.candidates) && data.candidates.length > 0) {
                                this.duplicateModal.candidates = data.candidates.slice(0, 3);
                            }
                        }
                    } catch (err) {
                        this.duplicateModal.error = err?.message || 'Gagal memperbarui posisi GPS perangkat. Pastikan GPS aktif dan coba lagi.';
                    } finally {
                        this.duplicateModal.refreshingGps = false;
                    }
                },

                async submitDuplicateVote(candidate) {
                    if (!candidate || !candidate.id || this.duplicateModal.supportingId !== null) return;
                    if (this.duplicateModal.selectedVoteCandidateId !== candidate.id) {
                        this.duplicateModal.error = 'Pilih tombol "Voting Setuju" terlebih dahulu sebelum mengirim voting.';
                        return;
                    }
                    if (!navigator.onLine) {
                        this.duplicateModal.error = 'Koneksi internet terputus. Pengiriman voting membutuhkan koneksi internet ke server.';
                        return;
                    }

                    this.duplicateModal.supportingId = candidate.id;
                    this.duplicateModal.error = '';
                    this.duplicateModal.successMessage = '';

                    try {
                        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                        const commentText = (this.duplicateModal.supportComment || this.catatanText || '').trim();
                        const payload = {
                            vote: 'setuju',
                            lat: this.gps.lat,
                            lng: this.gps.lng,
                            comment: commentText
                        };
                        if (this.photoData) {
                            payload.photo_data = this.photoData;
                        }

                        const res = await fetch(`/lapor/duplicate/${candidate.id}/support`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken
                            },
                            body: JSON.stringify(payload)
                        });

                        if (res.status === 401) {
                            window.location.href = '{{ route('login', ['redirect' => route('lapor', [], false)]) }}';
                            return;
                        }

                        const data = await res.json();
                        if (!res.ok) {
                            this.duplicateModal.error = data?.message || 'Gagal mengirim voting pada laporan tersebut.';
                            this.duplicateModal.supportingId = null;
                            return;
                        }

                        const nextCount = typeof data?.setuju_count === 'number'
                            ? data.setuju_count
                            : ((Number(candidate.support_count) || 0) + 1);
                        candidate.support_count = nextCount;
                        candidate.already_supported = true;
                        candidate.can_support = false;

                        this.duplicateModal.votedCandidateId = candidate.id;
                        this.duplicateModal.selectedVoteCandidateId = null;
                        this.duplicateModal.successMessage = data?.message || 'Voting setuju Anda berhasil dikirim! Mengalihkan ke halaman Validasi...';

                        const redirectTarget = data?.redirect_url || `/validasi?highlight=${candidate.id}`;
                        setTimeout(() => {
                            window.location.href = redirectTarget;
                        }, 650);
                    } catch (err) {
                        console.error(err);
                        this.duplicateModal.error = 'Terjadi gangguan koneksi saat mengirim voting. Silakan coba kembali.';
                        this.duplicateModal.supportingId = null;
                    }
                },

                async supportCandidateReport(candidate) {
                    if (!candidate || !candidate.id) return;
                    this.duplicateModal.selectedVoteCandidateId = candidate.id;
                    await this.submitDuplicateVote(candidate);
                },

                proceedSubmitReport() {
                    this.isSubmitting = true;
                    this.$nextTick(() => {
                        if (this.$refs.form) {
                            this.$refs.form.submit();
                        } else {
                            this.isSubmitting = false;
                        }
                    });
                },

                async submitForm() {
                    if (this.isSubmitting || this.isCheckingDuplicate) return;
                    if (!navigator.onLine) {
                        this.isSubmitting = false;
                        this.fieldErrors.location = 'Koneksi internet sedang terputus. Pengiriman laporan membutuhkan koneksi internet ke server. Laporan Anda belum terkirim.';
                        const el = document.getElementById('section-media-lokasi');
                        if (el && typeof el.scrollIntoView === 'function') {
                            el.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        }
                        return;
                    }
                    if (!this.validate()) {
                        this.isSubmitting = false;
                        return;
                    }

                    const currentSignature = this.buildDuplicateSignature();
                    const alreadyConfirmed = this.confirmNotDuplicate && this.confirmedDuplicateSignature === currentSignature;

                    if (!alreadyConfirmed) {
                        this.confirmNotDuplicate = false;
                        this.isCheckingDuplicate = true;
                        this.duplicateModal.error = '';

                        try {
                            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                            const res = await fetch(CHECK_DUPLICATE_ENDPOINT, {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json',
                                    'X-CSRF-TOKEN': csrfToken
                                },
                                body: JSON.stringify(this.buildDuplicateCheckPayload())
                            });

                            if (res.status === 401) {
                                window.location.href = '{{ route('login', ['redirect' => route('lapor', [], false)]) }}';
                                return;
                            }

                            if (res.ok) {
                                const data = await res.json();
                                if (data && data.has_duplicates && Array.isArray(data.candidates) && data.candidates.length > 0) {
                                    this.duplicateModal.candidates = data.candidates.slice(0, 3);
                                    if (!this.duplicateModal.supportComment && this.catatanText) {
                                        this.duplicateModal.supportComment = this.catatanText.trim();
                                    }
                                    this.duplicateModal.selectedVoteCandidateId = null;
                                    this.duplicateModal.votedCandidateId = null;
                                    this.duplicateModal.supportingId = null;
                                    this.duplicateModal.error = '';
                                    this.duplicateModal.successMessage = '';
                                    this.duplicateModal.open = true;
                                    this.isCheckingDuplicate = false;
                                    return;
                                }
                            }
                        } catch (err) {
                            console.warn('Gagal memeriksa kandidat duplikat via AJAX, melanjutkan pengiriman ke backend:', err);
                        } finally {
                            this.isCheckingDuplicate = false;
                        }
                    }

                    this.proceedSubmitReport();
                }
            };
        }
    </script>
@endsection
