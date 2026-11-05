@extends('lapor.layouts.app')

@section('content')
    <style>
        .leaflet-tile {
            filter: grayscale(100%) brightness(0.95) contrast(1.1) !important;
        }

        #mapPicker:focus {
            outline: none;
        }
    </style>

    <div class="mx-auto max-w-3xl px-4 sm:px-6 lg:px-8 py-8" x-data="pinesForm()" x-init="init()" x-cloak>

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

        <!-- CARD -->
        <form x-ref="form" method="POST" action="{{ route('lapor.store') }}" enctype="multipart/form-data"
            @submit.prevent="if (validate()) $refs.form.submit()"
            class="bg-white rounded-xl border border-neutral-400 shadow-[4px_4px_0_#9ca3af] p-6 md:p-8 space-y-8">
            @csrf

            <!-- INFO STRIP -->
            @include('lapor.partials.buatLaporan.info')

            <!-- JUDUL -->
            <div class="space-y-2">
                <label class="text-sm font-semibold text-black" for="judul">Judul laporan</label>
                <input id="judul" name="judul" type="text" required maxlength="60" value="{{ old('judul') }}"
                    placeholder="Contoh: Lampu taman mati"
                    class="w-full rounded-lg border border-neutral-400 bg-white px-4 py-3 text-sm focus:border-black focus:ring-1 focus:ring-black outline-none transition-all">
                {{-- <p class="text-[11px] text-neutral-600">Singkat, padat, jelas. Bukan novel.</p> --}}
            </div>

            <!-- MEDIA & LOKASI -->
            <div class="space-y-3">
                <label class="text-sm font-semibold text-black">Media & Lokasi</label>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <!-- Preview Foto -->
                    <div class="relative rounded-lg border-2 border-dashed border-neutral-400 bg-neutral-50 p-4 flex flex-col items-center justify-center text-center min-h-[180px] overflow-hidden group">
                        <template x-if="!photoData">
                            <div class="space-y-3">
                                <div class="mx-auto w-12 h-12 bg-white border border-neutral-300 rounded-full flex items-center justify-center shadow-sm">
                                    <svg class="w-6 h-6 text-neutral-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                </div>
                                <button type="button" @click="openCamera()"
                                    class="inline-flex items-center gap-2 rounded-md border border-neutral-700 bg-black text-white px-4 py-2 text-xs font-semibold shadow-[2px_2px_0_#9ca3af] hover:translate-x-[1px] hover:translate-y-[1px] hover:shadow-[1px_1px_0_#9ca3af] transition-all">
                                    Ambil Foto
                                </button>
                            </div>
                        </template>
                        <template x-if="photoData">
                            <div class="absolute inset-0 w-full h-full">
                                <img :src="photoData" alt="preview" class="w-full h-full object-cover">
                                <div class="absolute inset-0 bg-black/50 opacity-0 group-hover:opacity-100 flex items-center justify-center transition-opacity backdrop-blur-sm">
                                    <button type="button" @click="openCamera(true)"
                                        class="inline-flex items-center gap-2 rounded-md border border-white bg-white/20 text-white px-4 py-2 text-sm font-semibold hover:bg-white/30 transition">
                                        Ubah Foto
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>

                    <!-- Info Lokasi -->
                    <div class="rounded-lg border border-neutral-400 bg-white p-4 flex flex-col justify-between min-h-[180px] shadow-[2px_2px_0_#9ca3af]">
                        <div>
                            <div class="text-[11px] font-extrabold text-neutral-500 uppercase tracking-wider mb-3">Detail Lokasi</div>
                            <template x-if="gps.lat && gps.lng">
                                <div class="space-y-2.5 text-sm">
                                    <div class="flex gap-2.5 items-start">
                                        <svg class="w-4 h-4 text-black mt-0.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" /></svg>
                                        <div>
                                            <span class="block font-bold text-black leading-tight" x-text="building || 'Gedung tidak diketahui'"></span>
                                            <span class="block text-xs text-neutral-600 mt-0.5" x-text="faculty || 'Fakultas tidak diketahui'"></span>
                                        </div>
                                    </div>
                                    <div class="flex gap-2.5 items-center text-xs text-neutral-500">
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
                        
                        <button type="button" @click="openMapModal()" :disabled="!gps.lat || !gps.lng"
                            class="mt-4 w-full inline-flex justify-center items-center gap-2 rounded-md border border-neutral-400 bg-neutral-50 px-4 py-2 text-sm font-semibold text-black hover:bg-neutral-100 disabled:opacity-50 disabled:cursor-not-allowed transition">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 7l9-4 9 4-9 4-9-4z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 17l9 4 9-4" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l9 4 9-4" />
                            </svg>
                            <span>Perbaiki Map</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- KATEGORI & SUBKATEGORI KERUSAKAN -->
            @include('lapor.partials.buatLaporan.kategori')

            <!-- CATATAN -->
            <div class="space-y-2">
                <label class="text-sm font-semibold text-black" for="catatan">Catatan</label>
                <textarea id="catatan" name="catatan" rows="3" placeholder="Tambahkan detail penting (opsional)"
                    class="w-full rounded-lg border border-neutral-400 bg-white px-4 py-3 text-sm focus:border-black focus:ring-1 focus:ring-black outline-none transition-all"></textarea>
            </div>

            <!-- HIDDEN -->
            <input type="hidden" name="photo_data" :value="photoData">
            <input type="hidden" name="lat" :value="gps.lat">
            <input type="hidden" name="lng" :value="gps.lng">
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
            <div class="pt-4">
                <button type="submit"
                    class="w-full px-6 py-3 text-sm font-extrabold rounded-lg text-white bg-black border border-neutral-800 hover:-translate-y-0.5 hover:translate-x-0.5 shadow-[4px_4px_0_#9ca3af] hover:shadow-[2px_2px_0_#9ca3af] transition-all">
                    Kirim Laporan
                </button>
            </div>
        </form>

        <!-- CAMERA MODAL -->
        <div x-show="camera.open" x-transition.opacity class="fixed inset-0 z-50 bg-black">
            <!-- HEADER: taruh di atas segalanya -->
            <div class="absolute top-0 left-0 right-0 p-3 flex justify-between items-center z-20">
                <span class="text-white text-xs px-2 py-0.5 rounded-sm border border-white/30">Kamera</span>
                <button type="button" @click="closeCamera()" class="text-white/90 hover:text-white">
                    <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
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

            <!-- BOTTOM CONTROLS: juga di atas layer video -->
            <div class="absolute bottom-10 inset-x-0 flex items-center justify-center gap-8 z-20">
                <button x-show="!camera.captured" @click="capturePhoto()"
                    class="w-20 h-20 rounded-full bg-white shadow-[0_0_0_8px_rgba(255,255,255,0.25)] active:scale-95 transition"></button>
                <div x-show="camera.captured" class="flex items-center gap-4">
                    <button @click="retake()"
                        class="px-4 py-2 rounded-md border border-white/30 text-white/90 bg-white/10">Ulangi</button>
                    <button @click="usePhoto()"
                        class="px-4 py-2 rounded-md bg-white text-black font-semibold border border-neutral-600">Gunakan</button>
                </div>
            </div>
        </div>


        <!-- MAP MODAL -->
        <div x-show="map.open" x-transition.opacity class="fixed inset-0 z-50 bg-black/60 backdrop-blur-sm">
            <div
                class="absolute inset-x-4 md:inset-x-20 inset-y-16 md:inset-y-12 bg-white rounded-xl overflow-hidden border border-neutral-400 shadow-[4px_4px_0_#9ca3af] flex flex-col">
                <div class="p-4 flex items-center justify-between border-b border-neutral-400 bg-neutral-50">
                    <h3 class="text-sm font-extrabold tracking-wider uppercase text-black">Perbaiki Lokasi</h3>
                    <button @click="closeMapModal()"
                        class="p-2 rounded-lg border border-neutral-400 bg-white hover:bg-neutral-100 transition-colors">
                        <svg class="w-5 h-5 text-black" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- dibikin LAZY, cuma ada pas map.open -->
                <template x-if="map.open">
                    <div class="flex-1 relative bg-neutral-200">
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

                <div class="p-4 border-t border-neutral-400 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 text-sm bg-neutral-50">
                    <div class="text-neutral-600 flex flex-col gap-0.5">
                        <div>
                            <span class="font-semibold text-black" x-text="gps.lat"></span>,
                            <span class="font-semibold text-black" x-text="gps.lng"></span>
                        </div>
                        <span class="text-xs font-bold text-neutral-500">
                            Jarak dari titik awal: <span class="text-black" x-text="map.distance + ' m'"></span> (Maks. 40 m)
                        </span>
                    </div>
                    <button @click="closeMapModal()"
                        class="w-full sm:w-auto px-6 py-2.5 rounded-lg bg-black text-white font-bold border border-neutral-800 hover:-translate-y-0.5 hover:translate-x-0.5 shadow-[3px_3px_0_#9ca3af] transition-all">
                        Simpan
                    </button>
                </div>
            </div>
        </div>


    </div>

    <!-- JS: kamera, geolokasi, peta -->
    <script>
        const RESOLVE_ENDPOINT = '/api/geo/resolve';

        function pinesForm() {
            return {
                impact: 'tidak',
                photoData: '',
                gps: {
                    lat: '',
                    lng: '',
                    originLat: null,
                    originLng: null
                },
                faculty: '',
                building: '',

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
                    // load kategori dari backend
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

                        // Pilih tab group pertama yang memiliki kategori aktif
                        if (!(this.categories[this.categoryGroup] || []).length) {
                            const firstAvailable = this.groupTabs.find(g => (this.categories[g.key] || []).length > 0);
                            if (firstAvailable) {
                                this.categoryGroup = firstAvailable.key;
                            }
                        }
                    } catch (e) {
                        console.error(e);
                        alert('Kategori gagal dimuat dari server.');
                    }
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

                    // reset sub
                    this.subcategory = '';
                    this.subcategoryName = '';
                    this.subcategoryPetunjuk = '';
                    this.subcategoryOther = '';
                    this.subAllowManual = false;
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
                    // tutup map dulu biar gak ganggu kamera
                    this.map.open = false;

                    try {
                        if (!isRetake) {
                            this.photoData = '';
                            this.camera.captured = false;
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
                        alert('Kamera gagal dibuka: ' + (e.name || e.message || e));
                        this.camera.open = false;
                    }
                },

                capturePhoto() {
                    const v = this.$refs.video,
                        c = document.createElement('canvas');
                    const w = v.videoWidth || 1280,
                        h = v.videoHeight || 720;
                    c.width = w;
                    c.height = h;
                    c.getContext('2d').drawImage(v, 0, 0, w, h);
                    this.photoData = c.toDataURL('image/jpeg', 0.9);
                    this.camera.captured = true;
                    this.getGPS().then(() => this.resolveLocation()).catch(() => {});
                },
                retake() {
                    this.camera.captured = false;
                    this.photoData = '';
                },
                usePhoto() {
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
                        if (!('geolocation' in navigator)) return reject('GPS tidak didukung.');
                        navigator.geolocation.getCurrentPosition(
                            pos => {
                                this.gps.lat = pos.coords.latitude.toFixed(6);
                                this.gps.lng = pos.coords.longitude.toFixed(6);
                                this.gps.originLat = Number(this.gps.lat);
                                this.gps.originLng = Number(this.gps.lng);
                                resolve();
                            },
                            err => {
                                console.warn(err);
                                reject(err?.message || 'Gagal ambil GPS');
                            }, {
                                enableHighAccuracy: true,
                                timeout: 10000,
                                maximumAge: 0
                            }
                        );
                    });
                },

                // BACKEND RESOLVE (opsional)
                async resolveLocation() {
                    try {
                        if (!this.gps.lat || !this.gps.lng) return;
                        const res = await fetch(`${RESOLVE_ENDPOINT}?lat=${this.gps.lat}&lng=${this.gps.lng}`, {
                            headers: {
                                'Accept': 'application/json'
                            }
                        });
                        if (!res.ok) throw new Error('resolve failed');
                        const data = await res.json();
                        this.faculty = data?.faculty || '';
                        this.building = data?.building || '';
                    } catch (_) {
                        this.faculty = this.faculty || '';
                        this.building = this.building || '';
                    }
                },

                // MAP MODAL (Leaflet)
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

                        // kalau belum ada map (atau barusan di-remove) bikin baru
                        if (!this.map.instance) {
                            this.map.instance = L.map('mapPicker', {
                                zoomControl: true,
                                minZoom: 15,
                                maxZoom: 24, // Buka batas zoom sedalam mungkin
                                maxBounds: [
                                    [-0.075, 109.320], // barat daya
                                    [-0.040, 109.360]  // timur laut
                                ],
                                maxBoundsViscosity: 0.8
                            }).setView([lat, lng], 19);

                            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                                maxZoom: 24, // Sama dengan maxZoom pada map
                                maxNativeZoom: 19, // PENTING: Leaflet akan men-stretch gambar dari level 19 untuk level 20, 21, dst. jadi tidak blank
                                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
                            }).addTo(this.map.instance);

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

                            // update lat lng pas geser jika masih <= 40 meter
                            this.map.instance.on('move', () => {
                                if (isReverting) return;
                                const center = this.map.instance.getCenter();
                                const dist = this.calculateDistance(originLat, originLng, center.lat, center.lng);

                                if (dist <= this.map.maxRadius) {
                                    this.gps.lat = center.lat.toFixed(6);
                                    this.gps.lng = center.lng.toFixed(6);
                                    this.map.lastValidLat = center.lat;
                                    this.map.lastValidLng = center.lng;
                                    this.map.distance = Math.round(dist);
                                }
                            });

                            // tolak otomatis jika melebihi 40 meter saat selesai geser
                            let timer = null;
                            this.map.instance.on('moveend', () => {
                                if (isReverting) {
                                    isReverting = false;
                                    return;
                                }

                                const center = this.map.instance.getCenter();
                                const dist = this.calculateDistance(originLat, originLng, center.lat, center.lng);

                                if (dist > this.map.maxRadius) {
                                    isReverting = true;
                                    const revertLat = this.map.lastValidLat ?? originLat;
                                    const revertLng = this.map.lastValidLng ?? originLng;

                                    this.gps.lat = Number(revertLat).toFixed(6);
                                    this.gps.lng = Number(revertLng).toFixed(6);
                                    this.map.distance = Math.round(
                                        this.calculateDistance(originLat, originLng, revertLat, revertLng)
                                    );

                                    this.map.warning = `Perubahan ditolak otomatis: Jarak (${Math.round(dist)} m) melebihi batas maksimal 40 meter dari titik awal.`;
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
                            // kalau entah gimana masih ada
                            this.map.instance.setView([lat, lng], 19);
                        }

                        // biar gak gepeng
                        setTimeout(() => {
                            this.map.instance && this.map.instance.invalidateSize();
                        }, 100);
                    });
                },

                closeMapModal() {
                    this.map.open = false;
                    // penting: hancurkan map lama biar pas buka lagi bikin baru
                    if (this.map.instance) {
                        this.map.instance.remove();
                        this.map.instance = null;
                    }
                },


                // VALIDATION
                validate() {
                    if (!this.photoData) {
                        alert('Ambil foto dulu.');
                        return false;
                    }
                    if (!this.gps.lat || !this.gps.lng) {
                        alert('Lokasi belum ada.');
                        return false;
                    }
                    if (!this.category) {
                        alert('Pilih kategori.');
                        this.categoryOpen = true;
                        return false;
                    }

                    const hasSubs = Array.isArray(this.subs[this.category]) && this.subs[this.category].length > 0;
                    if (hasSubs && (this.subcategory === '' || this.subcategory === null || this.subcategory === undefined)) {
                        alert('Pilih subkategori.');
                        return false;
                    }
                    if (this.categoryAllowManual && !this.categoryOther.trim()) {
                        alert('Isi detail kategori.');
                        return false;
                    }
                    if (this.subAllowManual && !this.subcategoryOther.trim()) {
                        alert('Isi detail subkategori.');
                        return false;
                    }
                    return true;
                }
            };
        }
    </script>
@endsection
