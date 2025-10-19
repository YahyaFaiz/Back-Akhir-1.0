@extends('layouts.app')

@section('content')
    <div class="max-w-xl w-full mx-auto px-4 py-8 md:py-5" x-data="pinesForm()" x-init="init()" x-cloak>

        <!-- HEADER -->
        <div class="flex items-center gap-3 mb-5">
            <a href="{{ url()->previous() }}"
                class="inline-flex items-center justify-center w-10 h-10 rounded-md border border-neutral-500 bg-white hover:-translate-y-0.5 hover:translate-x-0.5 shadow-[3px_3px_0_#9ca3af] transition">
                <svg class="w-5 h-5 text-black" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
            </a>
            <div class="flex flex-col">
                <span class="text-[11px] tracking-widest uppercase border border-neutral-500 px-2 py-0.5">Form</span>
                <h1 class="text-2xl font-extrabold text-black leading-tight">Buat Laporan</h1>
            </div>
        </div>

        <!-- CARD -->
        <form x-ref="form" method="POST" action="#" enctype="multipart/form-data"
            @submit.prevent="if (validate()) $refs.form.submit()"
            class="bg-white rounded-md border border-neutral-400 shadow-[4px_4px_0_#9ca3af] p-5 md:p-6 space-y-6">
            @csrf

            <!-- INFO STRIP -->
            <div class="rounded-md border border-neutral-500 px-4 py-3 flex items-start gap-3 bg-white">
                <svg class="w-5 h-5 mt-0.5 shrink-0 text-black" viewBox="0 0 24 24" fill="currentColor">
                    <path
                        d="M12 2a10 10 0 100 20 10 10 0 000-20Zm.9 5.5a.9.9 0 11-1.8 0 .9.9 0 011.8 0ZM9.75 17h1.5v-6h-1.5v6Zm3 0h1.5v-6h-1.5v6Z" />
                </svg>
                <p class="text-sm text-black">Pastikan foto yang diambil di lokasi kejadian</p>
            </div>

            <!-- JUDUL -->
            <div class="space-y-2">
                <label class="text-sm font-semibold text-black" for="judul">Judul lapor</label>
                <input id="judul" name="judul" type="text" required maxlength="60"
                    placeholder="Contoh: Lampu taman mati"
                    class="w-full rounded-md border border-neutral-500 bg-white px-3 py-3 text-sm focus:outline-none focus:ring-0">
                <p class="text-[11px] text-neutral-600">Singkat, padat, jelas. Bukan novel.</p>
            </div>

            <!-- MEDIA -->
            <div class="space-y-2">
                <label class="text-sm font-semibold text-black">Media</label>
                <div class="flex flex-wrap items-center gap-3">
                    <button type="button" @click="openCamera()"
                        class="inline-flex items-center gap-2 rounded-md border border-neutral-700 bg-black text-white px-4 py-3 text-sm hover:-translate-y-0.5 hover:translate-x-0.5 shadow-[3px_3px_0_#9ca3af] transition">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                        </svg>
                        <span>Ambil Foto</span>
                    </button>

                    <button type="button" @click="openMapModal()" :disabled="!gps.lat || !gps.lng"
                        class="inline-flex items-center gap-2 rounded-md border border-neutral-500 bg-white px-4 py-3 text-sm hover:bg-neutral-50 disabled:opacity-50 disabled:cursor-not-allowed">
                        <svg class="w-5 h-5 text-black" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 7l9-4 9 4-9 4-9-4z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 17l9 4 9-4" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l9 4 9-4" />
                        </svg>
                        <span>Perbaiki Lokasi</span>
                    </button>
                </div>

                <!-- PREVIEW -->
                <template x-if="photoData">
                    <div class="mt-3 rounded-md border border-neutral-500 p-3 flex gap-3">
                        <img :src="photoData" alt="preview"
                            class="w-24 h-24 rounded-sm object-cover border border-neutral-500">
                        <div class="text-sm space-y-1">
                            <div class="text-black">Lat: <span class="font-semibold" x-text="gps.lat || '-'"></span>,
                                Lng: <span class="font-semibold" x-text="gps.lng || '-'"></span></div>
                            <div class="text-black">Fakultas: <span class="font-semibold" x-text="faculty || '-'"></span>
                            </div>
                            <div class="text-black">Gedung: <span class="font-semibold" x-text="building || '-'"></span>
                            </div>
                            <div class="flex gap-2 pt-1">
                                <button type="button" @click="openCamera(true)"
                                    class="inline-flex items-center gap-2 rounded-md border border-neutral-500 px-3 py-1 bg-white hover:bg-neutral-50">Ulangi</button>
                                <button type="button" @click="openMapModal()"
                                    class="inline-flex items-center gap-2 rounded-md border border-neutral-500 px-3 py-1 bg-white hover:bg-neutral-50">Perbaiki
                                    Lokasi</button>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            <!-- DAMPAK -->
            <div class="space-y-2">
                <label class="text-sm font-semibold text-black">Apakah ada dampak?</label>
                <div class="flex items-center gap-6">
                    <label class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="impact" value="tidak" x-model="impact" class="hidden">
                        <span class="inline-grid place-items-center w-5 h-5 rounded-full border border-neutral-600">
                            <span class="w-2.5 h-2.5 rounded-full"
                                :class="impact === 'tidak' ? 'bg-black' : 'bg-transparent'"></span>
                        </span>
                        <span class="text-sm text-black">Tidak</span>
                    </label>
                    <label class="inline-flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="impact" value="iya" x-model="impact" class="hidden">
                        <span class="inline-grid place-items-center w-5 h-5 rounded-full border border-neutral-600">
                            <span class="w-2.5 h-2.5 rounded-full"
                                :class="impact === 'iya' ? 'bg-black' : 'bg-transparent'"></span>
                        </span>
                        <span class="text-sm text-black">Iya</span>
                    </label>
                </div>
            </div>

            <!-- CATATAN -->
            <div class="space-y-2">
                <label class="text-sm font-semibold text-black" for="catatan">Catatan</label>
                <textarea id="catatan" name="catatan" rows="3" placeholder="Tambahkan detail penting"
                    class="w-full rounded-md border border-neutral-500 bg-white px-3 py-3 text-sm focus:outline-none focus:ring-0"></textarea>
            </div>

            <!-- HIDDEN -->
            <input type="hidden" name="photo_data" :value="photoData">
            <input type="hidden" name="lat" :value="gps.lat">
            <input type="hidden" name="lng" :value="gps.lng">
            <input type="hidden" name="faculty" :value="faculty">
            <input type="hidden" name="building" :value="building">

            <!-- ACTIONS -->
            <div class="flex items-center justify-between gap-3 pt-1">
                <button type="button"
                    class="inline-flex justify-center items-center px-4 py-2 h-11 text-sm font-semibold rounded-md border border-neutral-500 bg-white hover:bg-neutral-50">
                    Simpan
                </button>
                <button type="submit"
                    class="inline-flex justify-center items-center px-6 py-2 h-11 text-sm font-extrabold rounded-md text-white bg-black border border-neutral-700 hover:-translate-y-0.5 hover:translate-x-0.5 shadow-[3px_3px_0_#9ca3af] transition">
                    Kirim
                </button>
            </div>
        </form>

        <!-- CAMERA MODAL -->
        <div x-show="camera.open" x-transition.opacity class="fixed inset-0 z-50 bg-black">
            <div class="absolute top-0 left-0 right-0 p-3 flex justify-between items-center">
                <span class="text-white text-xs px-2 py-0.5 rounded-sm border border-white/30">Kamera</span>
                <button @click="closeCamera()" class="text-white/90 hover:text-white">
                    <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="absolute inset-0 flex items-center justify-center">
                <video x-ref="video" autoplay playsinline class="max-h-full max-w-full"
                    x-show="!camera.captured"></video>
                <img :src="photoData" alt="preview" class="max-h-full max-w-full" x-show="camera.captured">
            </div>

            <div class="absolute bottom-10 inset-x-0 flex items-center justify-center gap-8">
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
        <div x-show="map.open" x-transition.opacity class="fixed inset-0 z-50 bg-black/60">
            <div
                class="absolute inset-x-4 md:inset-x-20 inset-y-16 md:inset-y-12 bg-white rounded-md overflow-hidden border border-neutral-500 shadow-[8px_8px_0_#9ca3af] flex flex-col">
                <div class="p-3 flex items-center justify-between border-b border-neutral-500">
                    <h3 class="text-sm font-extrabold tracking-wider uppercase">Perbaiki Lokasi</h3>
                    <button @click="closeMapModal()"
                        class="p-2 rounded-md border border-neutral-500 bg-white hover:bg-neutral-50">
                        <svg class="w-5 h-5 text-black" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                            stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
                <div class="flex-1 relative">
                    <div id="mapPicker" class="absolute inset-0"></div>
                </div>
                <div class="p-3 border-t border-neutral-500 flex items-center justify-between text-sm">
                    <div class="text-black">Lat: <span class="font-semibold" x-text="gps.lat"></span>, Lng:
                        <span class="font-semibold" x-text="gps.lng"></span>
                    </div>
                    <div class="flex items-center gap-2">
                        <button @click="saveMapLocation()"
                            class="px-4 py-2 rounded-md bg-black text-white font-extrabold border border-neutral-700 hover:-translate-y-0.5 hover:translate-x-0.5 shadow-[3px_3px_0_#9ca3af] transition">
                            Simpan
                        </button>
                    </div>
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
                    lng: ''
                },
                faculty: '',
                building: '',

                camera: {
                    open: false,
                    stream: null,
                    captured: false
                },
                map: {
                    open: false,
                    instance: null,
                    marker: null
                },

                init() {},

                // CAMERA
                async openCamera(isRetake = false) {
                    try {
                        if (!isRetake) {
                            this.photoData = '';
                            this.camera.captured = false;
                        }
                        this.camera.open = true;
                        this.getGPS();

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
                        alert('Kamera gagal dibuka: ' + (e.message || e));
                        this.camera.open = false;
                    }
                },
                capturePhoto() {
                    const video = this.$refs.video;
                    const canvas = document.createElement('canvas');
                    const w = video.videoWidth || 1280,
                        h = video.videoHeight || 720;
                    canvas.width = w;
                    canvas.height = h;
                    const ctx = canvas.getContext('2d');
                    ctx.drawImage(video, 0, 0, w, h);
                    this.photoData = canvas.toDataURL('image/jpeg', 0.9);
                    this.camera.captured = true;

                    this.getGPS().then(() => this.resolveLocation()).catch(() => {});
                },
                retake() {
                    this.camera.captured = false;
                    this.photoData = '';
                },
                usePhoto() {
                    this.closeCamera();
                },
                closeCamera() {
                    if (this.camera.stream) this.camera.stream.getTracks().forEach(t => t.stop());
                    this.camera.stream = null;
                    this.camera.open = false;
                },

                // GEOLOCATION
                async getGPS() {
                    return new Promise((resolve, reject) => {
                        if (!('geolocation' in navigator)) return reject('GPS tidak didukung.');
                        navigator.geolocation.getCurrentPosition(
                            pos => {
                                this.gps.lat = pos.coords.latitude.toFixed(6);
                                this.gps.lng = pos.coords.longitude.toFixed(6);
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
                    this.map.open = true;
                    this.$nextTick(() => {
                        const lat = Number(this.gps.lat || 0),
                            lng = Number(this.gps.lng || 0);
                        if (!this.map.instance) {
                            this.map.instance = L.map('mapPicker', {
                                zoomControl: true
                            }).setView([lat, lng], 18);
                            L.tileLayer('https://{s}.basemaps.cartocdn.com/light_all/{z}/{x}/{y}{r}.png', {
                                maxZoom: 20,
                                attribution: '&copy; OpenStreetMap & CartoDB'
                            }).addTo(this.map.instance);

                            const dot = L.divIcon({
                                html: `<div style="width:18px;height:18px;border-radius:50%;
                                       background:#fff;border:3px solid #9ca3af;box-shadow:0 0 8px rgba(0,0,0,0.25)"></div>`,
                                className: 'mono-pin'
                            });

                            this.map.marker = L.marker([lat, lng], {
                                draggable: true,
                                icon: dot
                            }).addTo(this.map.instance);
                            this.map.marker.on('dragend', e => {
                                const p = e.target.getLatLng();
                                this.gps.lat = p.lat.toFixed(6);
                                this.gps.lng = p.lng.toFixed(6);
                            });
                        } else {
                            this.map.instance.setView([lat, lng], 18);
                            this.map.marker.setLatLng([lat, lng]);
                        }
                    });
                },
                closeMapModal() {
                    this.map.open = false;
                },
                async saveMapLocation() {
                    await this.resolveLocation();
                    this.closeMapModal();
                },

                // VALIDATION
                validate() {
                    if (!this.photoData) {
                        alert('Ambil foto dulu.');
                        return false;
                    }
                    if (!this.gps.lat || !this.gps.lng) {
                        alert('Lokasi belum ada. Perbaiki lokasi atau aktifkan GPS.');
                        return false;
                    }
                    return true;
                }
            };
        }
    </script>

    <!-- Leaflet (peta) -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
@endsection
