@extends('lapor.layouts.app')

@section('content')
    <style>
        #mapPicker:focus {
            outline: none;
        }
    </style>

    <div class="mx-auto max-w-3xl sm:px-6 lg:px-8 py-2 sm:py-6" x-data="pinesForm()" x-init="init()" x-cloak>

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
            class="bg-white rounded-xl border-2 border-neutral-400 shadow-[4px_4px_0_#9ca3af] p-4 sm:p-6 md:p-8 space-y-7">
            @csrf

            <!-- INFO STRIP & STATUS ZONA UNTAN -->
            @include('lapor.partials.buatLaporan.info')

            <div class="rounded-md border-2 px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2"
                :class="captureCheck.blocked ? 'border-red-600 bg-red-50 text-red-900 shadow-[3px_3px_0_#171717]' : 'border-neutral-900 bg-emerald-50 text-emerald-950 shadow-[3px_3px_0_#171717]'">
                <div class="flex items-start sm:items-center gap-2.5">
                    <span class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-sm border-2 border-neutral-900 text-[11px] font-black text-white"
                        :class="captureCheck.blocked ? 'bg-red-600' : 'bg-emerald-600'"
                        x-text="captureCheck.blocked ? '!' : '✓'"></span>
                    <div class="text-xs">
                        <span class="font-black uppercase tracking-wider block"
                            x-text="captureCheck.blocked ? captureCheck.title : (captureCheck.verified ? 'Lokasi Foto Terverifikasi di Dalam Zona UNTAN' : 'Lokasi Awal Terverifikasi di Dalam Zona UNTAN')"></span>
                        <span class="font-medium text-neutral-700"
                            x-text="captureCheck.blocked ? captureCheck.message : 'Pastikan Anda tetap berada di dalam area kampus UNTAN saat mengambil foto dan mengirim laporan.'"></span>
                    </div>
                </div>
                <template x-if="gps.accuracy !== null">
                    <span class="shrink-0 rounded-sm border border-neutral-900 bg-white px-2 py-0.5 font-mono text-[11px] font-bold text-neutral-900">
                        Akurasi ±<span x-text="Math.round(gps.accuracy)"></span>m
                    </span>
                </template>
            </div>

            <!-- JUDUL -->
            <div class="space-y-2" id="section-judul">
                <label class="block text-xs font-black uppercase tracking-wider text-neutral-800" for="judul">
                    Judul Laporan <span class="text-red-600">*</span>
                </label>
                <input id="judul" x-ref="judulInput" name="judul" type="text" maxlength="60" value="{{ old('judul') }}"
                    @input="fieldErrors.judul = ''"
                    placeholder="Contoh: Lampu taman mati / Proyektor kelas rusak"
                    :class="fieldErrors.judul ? 'border-red-600 bg-red-50/40' : 'border-neutral-400 bg-white'"
                    class="w-full rounded-lg border-2 px-4 py-3 text-sm font-medium text-neutral-900 focus:border-neutral-900 focus:outline-none transition-all">
                <div x-show="fieldErrors.judul" x-transition x-cloak
                    class="border-2 border-red-600 bg-red-50 text-red-700 text-xs font-bold p-3 rounded-md shadow-[2px_2px_0_#171717] flex items-center gap-2">
                    <span class="inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-sm bg-red-600 text-white font-black text-[10px]">!</span>
                    <span x-text="fieldErrors.judul"></span>
                </div>
            </div>

            <!-- MEDIA & LOKASI -->
            <div class="space-y-3" id="section-media-lokasi">
                <label class="block text-xs font-black uppercase tracking-wider text-neutral-800">
                    Media Bukti Foto & Lokasi GPS <span class="text-red-600">*</span>
                </label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- Preview Foto -->
                    <div :class="fieldErrors.photo ? 'border-red-600 bg-red-50/30' : 'border-neutral-400 bg-neutral-50'"
                        class="relative rounded-lg border-2 border-dashed p-4 flex flex-col items-center justify-center text-center min-h-[190px] overflow-hidden group">
                        <template x-if="!photoData">
                            <div class="space-y-3">
                                <div class="mx-auto w-12 h-12 bg-white border-2 border-neutral-400 rounded-full flex items-center justify-center shadow-[2px_2px_0_#9ca3af]">
                                    <svg class="w-6 h-6 text-neutral-700" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                </div>
                                <button type="button" @click="openCamera()"
                                    class="inline-flex items-center gap-2 rounded-md border-2 border-neutral-900 bg-black text-white px-4 py-2.5 text-xs font-black uppercase tracking-wider shadow-[3px_3px_0_#9ca3af] hover:translate-x-[1px] hover:translate-y-[1px] hover:shadow-[1px_1px_0_#9ca3af] transition-all">
                                    Ambil Foto
                                </button>
                            </div>
                        </template>
                        <template x-if="photoData">
                            <div class="absolute inset-0 w-full h-full">
                                <img :src="photoData" alt="preview" class="w-full h-full object-cover">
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

                    <!-- Info Lokasi -->
                    <div :class="fieldErrors.location ? 'border-red-600 bg-red-50/30' : 'border-neutral-400 bg-white'"
                        class="rounded-lg border-2 p-4 flex flex-col justify-between min-h-[190px] shadow-[2px_2px_0_#9ca3af]">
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

                <!-- PERINGATAN PEMERIKSAAN LOKASI KEDUA (SETELAH AMBIL FOTO) -->
                <template x-if="captureCheck.checking">
                    <div class="rounded-md border-2 border-neutral-900 bg-amber-50 p-3.5 text-amber-950 shadow-[3px_3px_0_#171717] flex items-center gap-3">
                        <span class="h-3 w-3 rounded-full bg-amber-500 animate-ping shrink-0"></span>
                        <p class="text-xs font-bold">Memperbarui dan memeriksa posisi GPS terkini setelah pengambilan foto...</p>
                    </div>
                </template>

                <template x-if="captureCheck.blocked">
                    <div class="rounded-md border-2 border-red-600 bg-red-50 p-4 text-red-900 shadow-[4px_4px_0_#171717] space-y-2">
                        <div class="flex items-start gap-3">
                            <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-sm border-2 border-neutral-900 bg-red-600 text-white font-black text-xs">!</span>
                            <div class="space-y-1">
                                <p class="text-xs font-black uppercase tracking-wider text-red-900" x-text="captureCheck.title"></p>
                                <p class="text-sm font-semibold text-red-800 leading-relaxed" x-text="captureCheck.message"></p>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            <!-- FIELD OPSIONAL: LANTAI / NAMA RUANGAN -->
            <div class="space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-1">
                    <label class="block text-xs font-black uppercase tracking-wider text-neutral-800" for="ruangan">
                        Lantai / Nama Ruangan <span class="text-neutral-500 font-bold">(Opsional)</span>
                    </label>
                    <span class="text-[11px] font-semibold text-neutral-500">Melengkapi info gedung & fakultas dari GPS</span>
                </div>
                <input id="ruangan" name="ruangan" type="text" maxlength="100" value="{{ old('ruangan') }}"
                    placeholder="Contoh: Lt. 2 / Ruang B203, Lt. 1 / Laboratorium Komputer, Lt. 3 / Ruang Dosen"
                    class="w-full rounded-lg border-2 border-neutral-400 bg-white px-4 py-2.5 text-sm font-medium text-neutral-900 focus:border-neutral-900 focus:outline-none transition-all">
            </div>

            <!-- KATEGORI & SUBKATEGORI KERUSAKAN -->
            <div id="section-kategori">
                @include('lapor.partials.buatLaporan.kategori')
            </div>

            <!-- CATATAN -->
            <div class="space-y-2">
                <label class="block text-xs font-black uppercase tracking-wider text-neutral-800" for="catatan">
                    Catatan Tambahan <span class="text-neutral-500 font-bold">(Opsional)</span>
                </label>
                <textarea id="catatan" name="catatan" rows="3" placeholder="Tambahkan detail penting atau patokan lokasi kerusakan (opsional)"
                    class="w-full rounded-lg border-2 border-neutral-400 bg-white px-4 py-3 text-sm font-medium text-neutral-900 focus:border-neutral-900 focus:outline-none transition-all">{{ old('catatan') }}</textarea>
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
            <input type="hidden" name="category_other" :value="categoryOther">
            <input type="hidden" name="subcategory_id" :value="subcategory">
            <input type="hidden" name="subcategory_name" :value="subcategoryName">
            <input type="hidden" name="subcategory_other" :value="subcategoryOther">

            <!-- ACTIONS -->
            <div class="pt-3">
                <button type="submit" :disabled="isSubmissionBlocked || isSubmitting"
                    class="w-full inline-flex items-center justify-center gap-2 px-6 py-3.5 text-xs sm:text-sm font-black uppercase tracking-wider rounded-lg text-white bg-neutral-900 border-2 border-neutral-900 hover:bg-neutral-800 hover:translate-x-[2px] hover:translate-y-[2px] shadow-[4px_4px_0_#9ca3af] hover:shadow-[2px_2px_0_#9ca3af] disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:translate-x-0 disabled:hover:translate-y-0 transition-all">
                    <template x-if="isSubmitting">
                        <svg class="animate-spin h-4 w-4 text-white shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </template>
                    <span x-text="isSubmitting ? 'Mengirim Laporan...' : (captureCheck.blocked ? 'Pengiriman Diblokir — Lokasi Tidak Valid' : (captureCheck.checking ? 'Memverifikasi Lokasi GPS...' : 'Kirim Laporan'))"></span>
                </button>
            </div>
        </form>

        <!-- MODAL PERINGATAN LOKASI SETELAH AMBIL FOTO (DESKTOP & MOBILE) -->
        <div x-show="captureCheck.showModal" x-transition.opacity x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-xs p-4">
            <div @click.outside="captureCheck.showModal = false"
                class="w-full max-w-md rounded-md border-2 border-neutral-900 bg-white p-6 shadow-[8px_8px_0_#171717] space-y-4">
                <div class="flex items-start gap-3.5">
                    <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-sm border-2 border-neutral-900 bg-red-600 text-white font-black text-lg shadow-[2px_2px_0_#171717]">
                        !
                    </span>
                    <div class="space-y-1.5">
                        <span class="inline-block rounded-sm border border-neutral-900 bg-red-100 px-2 py-0.5 text-[10px] font-black uppercase tracking-wider text-red-900">
                            Pengiriman Laporan Diblokir
                        </span>
                        <h3 class="text-lg font-black uppercase tracking-tight text-neutral-900" x-text="captureCheck.title"></h3>
                        <p class="text-sm font-medium text-neutral-700 leading-relaxed" x-text="captureCheck.message"></p>
                    </div>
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
                        class="inline-flex items-center justify-center rounded-sm border-2 border-neutral-900 bg-neutral-900 px-4 py-2 text-xs font-black uppercase tracking-wider text-white shadow-[3px_3px_0_#9ca3af] hover:bg-neutral-800 transition-all">
                        Ambil Ulang Foto di Zona UNTAN
                    </button>
                    <button type="button" @click="captureCheck.showModal = false"
                        class="inline-flex items-center justify-center rounded-sm border-2 border-neutral-400 bg-white px-4 py-2 text-xs font-extrabold uppercase tracking-wider text-neutral-900 shadow-[2px_2px_0_#9ca3af] hover:border-neutral-900 transition-all">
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
                    aria-label="Ambil Foto"
                    class="w-18 h-18 sm:w-20 sm:h-20 rounded-full bg-white shadow-[0_0_0_8px_rgba(255,255,255,0.25)] active:scale-95 transition"></button>
                <div x-show="camera.captured" class="flex items-center gap-4">
                    <button type="button" @click="retake()"
                        class="px-5 py-2.5 rounded-md border-2 border-white/60 text-white font-bold text-xs uppercase tracking-wider bg-black/60 hover:bg-black/80 transition">Ulangi</button>
                    <button type="button" @click="usePhoto()" :disabled="captureCheck.checking || captureCheck.blocked"
                        class="px-5 py-2.5 rounded-md bg-white text-black font-black text-xs uppercase tracking-wider border-2 border-neutral-900 shadow-[2px_2px_0_#171717] disabled:opacity-50 disabled:cursor-not-allowed transition">
                        <span x-text="captureCheck.checking ? 'Memverifikasi...' : 'Gunakan Foto'"></span>
                    </button>
                </div>
            </div>
        </div>


        <!-- MAP MODAL -->
        <div x-show="map.open" x-transition.opacity
            class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm h-[100dvh] max-h-[100dvh] p-3 sm:p-6 md:px-16 md:py-10 flex items-center justify-center"
            style="padding-bottom: max(0.75rem, env(safe-area-inset-bottom));">
            <div
                class="w-full max-w-4xl h-full max-h-[calc(100dvh-1.5rem)] sm:max-h-[85dvh] bg-white rounded-xl overflow-hidden border-2 border-neutral-900 shadow-[6px_6px_0_#171717] flex flex-col">
                <div class="p-3.5 sm:p-4 flex items-center justify-between border-b-2 border-neutral-900 bg-neutral-50 shrink-0">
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

                <div class="p-3.5 sm:p-4 border-t-2 border-neutral-900 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 text-sm bg-neutral-50 shrink-0">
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
        const INITIAL_UNTAN_POLYGONS = @json($untanPolygons ?? []);
        const INITIAL_GATE_STATE = @json($gateState ?? null);
        const MAX_GPS_ACCURACY_METERS = {{ \App\Http\Controllers\PublicReportController::MAX_GPS_ACCURACY_METERS }};

        function pinesForm() {
            return {
                impact: 'tidak',
                photoData: '',
                untanPolygons: Array.isArray(INITIAL_UNTAN_POLYGONS) ? INITIAL_UNTAN_POLYGONS : [],
                maxGpsAccuracy: MAX_GPS_ACCURACY_METERS,
                gps: {
                    lat: INITIAL_GATE_STATE?.lat || '',
                    lng: INITIAL_GATE_STATE?.lng || '',
                    initialLat: INITIAL_GATE_STATE?.lat || '',
                    initialLng: INITIAL_GATE_STATE?.lng || '',
                    accuracy: INITIAL_GATE_STATE?.accuracy ?? null,
                    originLat: INITIAL_GATE_STATE?.lat ? Number(INITIAL_GATE_STATE.lat) : null,
                    originLng: INITIAL_GATE_STATE?.lng ? Number(INITIAL_GATE_STATE.lng) : null
                },
                faculty: INITIAL_GATE_STATE?.faculty || '',
                building: INITIAL_GATE_STATE?.building || '',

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
                    verified: false,
                    blocked: false,
                    showModal: false,
                    status: 'idle',
                    title: '',
                    message: ''
                },

                get isSubmissionBlocked() {
                    return !this.entryGate.allowed || this.captureCheck.checking || this.captureCheck.blocked || (this.photoData && !this.captureCheck.verified);
                },

                // DB-driven (5 Tab Group + Kategori & Subkategori)
                categoryOpen: false,
                categoryGroup: 'Ruang Kuliah / Kelas',
                groupTabs: [
                    {
                        key: 'Ruang Kuliah / Kelas',
                        label: 'Ruang Kuliah / Kelas',
                        examples: 'meja, kursi kuliah, proyektor, papan tulis',
                        icon: '🏫'
                    },
                    {
                        key: 'Laboratorium / Studio',
                        label: 'Laboratorium / Studio',
                        examples: 'komputer, alat praktikum, AC lab',
                        icon: '💻'
                    },
                    {
                        key: 'Fasilitas Umum / Servis',
                        label: 'Fasilitas Umum / Servis',
                        examples: 'toilet, wastafel, koridor, tangga, hall',
                        icon: '🚿'
                    },
                    {
                        key: 'Ruang Kantor / Administrasi',
                        label: 'Ruang Kantor / Administrasi',
                        examples: 'ruang dosen, tata usaha, ruang senat',
                        icon: '🏢'
                    },
                    {
                        key: 'Area Luar / Outdoor Gedung',
                        label: 'Area Luar / Outdoor Gedung',
                        examples: 'parkiran, taman gedung, papan penunjuk arah',
                        icon: '🌳'
                    }
                ],
                categories: {}, // { [groupKey]: [{value,icon,label,hint,allow_manual}] }
                subs: {}, // { [categoryId]: [{value,label,allow_manual,petunjuk}] }

                category: '',
                categoryName: '',
                categoryHint: '',
                categoryOther: '',
                categoryAllowManual: false,

                subcategory: '',
                subcategoryName: '',
                subcategoryPetunjuk: '',
                subcategoryOther: '',
                subAllowManual: false,

                isSubmitting: false,
                fieldErrors: {
                    judul: '',
                    photo: '',
                    location: '',
                    category: '',
                    categoryOther: '',
                    subcategory: '',
                    subcategoryOther: ''
                },

                camera: {
                    open: false,
                    stream: null,
                    captured: false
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
                    window.addEventListener('pageshow', () => {
                        this.isSubmitting = false;
                    });

                    this.loadCategories();

                    if (INITIAL_GATE_STATE && INITIAL_GATE_STATE.checked) {
                        this.entryGate.checking = false;
                        return;
                    }

                    await this.verifyEntryLocation();
                },

                async loadCategories() {
                    try {
                        const res = await fetch('/api/categories', {
                            headers: {
                                'Accept': 'application/json'
                            }
                        });
                        if (!res.ok) throw new Error('Bad response');
                        const data = await res.json();

                        const byGroup = {};
                        for (const tab of this.groupTabs) {
                            byGroup[tab.key] = [];
                        }
                        const subsMap = {};

                        for (const c of data) {
                            let groupKey = (c.group || 'Ruang Kuliah / Kelas').trim();
                            if (groupKey === 'internal' || groupKey === 'kelas' || groupKey === 'Fasilitas Kelas') {
                                groupKey = 'Ruang Kuliah / Kelas';
                            } else if (groupKey === 'external' || groupKey === 'luar' || groupKey === 'Fasilitas Gedung') {
                                groupKey = 'Fasilitas Umum / Servis';
                            }

                            if (!byGroup[groupKey]) {
                                byGroup[groupKey] = [];
                                if (!this.groupTabs.some(g => g.key === groupKey)) {
                                    this.groupTabs.push({
                                        key: groupKey,
                                        label: groupKey,
                                        examples: '',
                                        icon: c.icon || '📌'
                                    });
                                }
                            }

                            byGroup[groupKey].push({
                                value: c.id,
                                icon: c.icon || '',
                                label: c.name,
                                hint: c.hint || '',
                                allow_manual: !!c.allow_manual
                            });

                            subsMap[c.id] = (c.subcategories || []).map(s => ({
                                value: s.id,
                                label: s.name,
                                allow_manual: !!s.allow_manual,
                                petunjuk: s.petunjuk || ''
                            }));
                        }

                        this.categories = byGroup;
                        this.subs = subsMap;

                        if (!(this.categories[this.categoryGroup] || []).length) {
                            const firstAvailable = this.groupTabs.find(g => (this.categories[g.key] || []).length > 0);
                            if (firstAvailable) {
                                this.categoryGroup = firstAvailable.key;
                            }
                        }
                    } catch (e) {
                        console.error(e);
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

                // Helpers kategori/subkategori
                selectGroup(groupKey) {
                    this.categoryGroup = groupKey;
                    this.resetCategory();
                },
                resetCategory() {
                    this.category = '';
                    this.categoryName = '';
                    this.categoryHint = '';
                    this.categoryOther = '';
                    this.categoryAllowManual = false;
                    this.subcategory = '';
                    this.subcategoryName = '';
                    this.subcategoryPetunjuk = '';
                    this.subcategoryOther = '';
                    this.subAllowManual = false;
                    this.fieldErrors.category = '';
                    this.fieldErrors.categoryOther = '';
                    this.fieldErrors.subcategory = '';
                    this.fieldErrors.subcategoryOther = '';
                },
                setCategory(opt) {
                    if (!opt) {
                        this.resetCategory();
                        return;
                    }
                    this.category = String(opt.value);
                    this.categoryName = opt.label || '';
                    this.categoryHint = opt.hint || '';
                    this.categoryAllowManual = !!opt.allow_manual || /lainnya/i.test(opt.label || '');
                    if (!this.categoryAllowManual) this.categoryOther = '';
                    this.fieldErrors.category = '';
                    this.fieldErrors.categoryOther = '';

                    // reset sub
                    this.subcategory = '';
                    this.subcategoryName = '';
                    this.subcategoryPetunjuk = '';
                    this.subcategoryOther = '';
                    this.subAllowManual = false;
                    this.fieldErrors.subcategory = '';
                    this.fieldErrors.subcategoryOther = '';
                },
                setSubcategory(opt) {
                    if (!opt) {
                        this.subcategory = '';
                        this.subcategoryName = '';
                        this.subcategoryPetunjuk = '';
                        this.subcategoryOther = '';
                        this.subAllowManual = false;
                        return;
                    }
                    this.subcategory = String(opt.value);
                    this.subcategoryName = opt.label || '';
                    this.subcategoryPetunjuk = opt.petunjuk || '';
                    this.subAllowManual = !!opt.allow_manual || /lainnya/i.test(opt.label || '');
                    if (!this.subAllowManual) this.subcategoryOther = '';
                    this.fieldErrors.subcategory = '';
                    this.fieldErrors.subcategoryOther = '';
                },
                onCategoryChange(val) {
                    const list = this.categories[this.categoryGroup] || [];
                    const opt = list.find(c => String(c.value) === String(val));
                    this.setCategory(opt);
                },
                onSubcategoryChange(val) {
                    const list = this.subs[this.category] || [];
                    const opt = list.find(s => String(s.value) === String(val));
                    this.setSubcategory(opt);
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

                    try {
                        if (!isRetake) {
                            this.photoData = '';
                            this.camera.captured = false;
                            this.captureCheck.verified = false;
                            this.captureCheck.blocked = false;
                        }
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
                    const v = this.$refs.video,
                        c = document.createElement('canvas');
                    const w = v.videoWidth || 1280,
                        h = v.videoHeight || 720;
                    c.width = w;
                    c.height = h;
                    c.getContext('2d').drawImage(v, 0, 0, w, h);
                    this.photoData = c.toDataURL('image/jpeg', 0.9);
                    this.camera.captured = true;
                    this.fieldErrors.photo = '';
                    this.fieldErrors.location = '';

                    // Pemeriksaan lokasi kedua wajib dilakukan setelah pengambilan foto
                    await this.verifyPostCaptureLocation();
                },
                retake() {
                    this.camera.captured = false;
                    this.photoData = '';
                    this.captureCheck.verified = false;
                    this.captureCheck.blocked = false;
                },
                usePhoto() {
                    if (this.captureCheck.checking) return;
                    if (this.captureCheck.blocked || !this.captureCheck.verified) {
                        this.closeCamera();
                        this.captureCheck.showModal = true;
                        return;
                    }
                    this.fieldErrors.photo = '';
                    this.fieldErrors.location = '';
                    this.closeCamera();
                    this.categoryOpen = true;
                    if (!this.category && (!this.categoryGroup || !(this.categories[this.categoryGroup] || []).length)) {
                        this.categoryGroup = this.groupTabs[0]?.key || 'Ruang Kuliah / Kelas';
                    }
                },
                closeCamera() {
                    if (this.camera.stream) this.camera.stream.getTracks().forEach(t => t.stop());
                    this.camera.stream = null;
                    this.camera.open = false;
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
                        if (Array.isArray(data?.untan_polygons)) {
                            this.untanPolygons = data.untan_polygons;
                        }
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
                                minZoom: 15,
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
                        categoryOther: '',
                        subcategory: '',
                        subcategoryOther: ''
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

                    if (!this.category) {
                        this.categoryOpen = true;
                        this.fieldErrors.category = 'Pilih kategori kerusakan fasilitas.';
                        firstInvalidSection = firstInvalidSection || 'section-kategori';
                    } else {
                        if (this.categoryAllowManual && !this.categoryOther.trim()) {
                            this.fieldErrors.categoryOther = 'Isi detail kategori kerusakan.';
                            firstInvalidSection = firstInvalidSection || 'section-kategori';
                        }

                        const hasSubs = Array.isArray(this.subs[this.category]) && this.subs[this.category].length > 0;
                        if (hasSubs && (this.subcategory === '' || this.subcategory === null || this.subcategory === undefined)) {
                            this.fieldErrors.subcategory = 'Pilih subkategori atau objek fasilitas yang rusak.';
                            firstInvalidSection = firstInvalidSection || 'section-kategori';
                        } else if (this.subAllowManual && !this.subcategoryOther.trim()) {
                            this.fieldErrors.subcategoryOther = 'Isi detail subkategori atau objek kerusakan.';
                            firstInvalidSection = firstInvalidSection || 'section-kategori';
                        }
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

                submitForm() {
                    if (this.isSubmitting) return;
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
                    this.isSubmitting = true;
                    this.$nextTick(() => {
                        if (this.$refs.form) {
                            this.$refs.form.submit();
                        } else {
                            this.isSubmitting = false;
                        }
                    });
                }
            };
        }
    </script>
@endsection
