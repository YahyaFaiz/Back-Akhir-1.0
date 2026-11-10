<x-layouts::app :title="__('Pemetaan Wilayah Spasial')">

    <!-- CDN LEAFLET & LEAFLET DRAW -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.css" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet.draw/1.0.4/leaflet.draw.css" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet.draw/1.0.4/leaflet.draw.js"></script>

    <div class="flex h-full w-full flex-1 flex-col gap-6 rounded-xl" x-data="pemetaanMap()" x-init="initMap()">

        <!-- ================= CARD 1: PETA INTERAKTIF & PANEL FILTER ================= -->
        <div
            class="relative flex flex-col rounded-xl border border-neutral-200 bg-white p-6 shadow-sm dark:border-neutral-700 dark:bg-neutral-800 space-y-4">

            <!-- HEADER HALAMAN -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h1 class="text-xl font-bold text-neutral-900 dark:text-neutral-100">
                        PEMETAAN WILAYAH / DIGITASI BATAS GEOFENCE
                    </h1>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400">
                        Kelola dan petakan poligon spasial wilayah kampus berdasarkan tingkat scope operasional.
                    </p>
                </div>
            </div>

            <!-- PANEL FILTER: TAB GROUP DINAMIS & PENCARIAN (GAYA KELOLA KATEGORI) -->
            <div
                class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 pb-4 border-b border-neutral-100 dark:border-neutral-700/60">

                <!-- Tab Filter Group Scope Wilayah -->
                <div class="flex flex-wrap items-center gap-1.5 bg-neutral-100 p-1 rounded-xl dark:bg-neutral-900/60">
                    <button type="button" @click="switchScope('Semua')"
                        :class="activeScope === 'Semua' ?
                            'bg-white text-neutral-900 shadow-sm dark:bg-neutral-800 dark:text-neutral-100' :
                            'text-neutral-500 hover:text-neutral-800 dark:text-neutral-400 dark:hover:text-neutral-200'"
                        class="rounded-lg px-3 py-1.5 text-xs font-bold transition-all">
                        Semua Scope
                    </button>

                    @if($isSuperAdmin)
                    <button type="button" @click="switchScope('UNTAN')"
                        :class="activeScope === 'UNTAN' ?
                            'bg-white text-neutral-900 shadow-sm dark:bg-neutral-800 dark:text-neutral-100' :
                            'text-neutral-500 hover:text-neutral-800 dark:text-neutral-400 dark:hover:text-neutral-200'"
                        class="rounded-lg px-3 py-1.5 text-xs font-bold transition-all">
                        UNTAN (<span x-text="countScope('UNTAN')"></span>)
                    </button>
                    @endif

                    @if($isSuperAdmin || $isAdminFakultas)
                    <button type="button" @click="switchScope('Fakultas')"
                        :class="activeScope === 'Fakultas' ?
                            'bg-white text-neutral-900 shadow-sm dark:bg-neutral-800 dark:text-neutral-100' :
                            'text-neutral-500 hover:text-neutral-800 dark:text-neutral-400 dark:hover:text-neutral-200'"
                        class="rounded-lg px-3 py-1.5 text-xs font-bold transition-all">
                        Fakultas (<span x-text="countScope('Fakultas')"></span>)
                    </button>
                    @endif

                    @if($isSuperAdmin || $isAdminFakultas || $isAdminProdi)
                    <button type="button" @click="switchScope('Prodi')"
                        :class="activeScope === 'Prodi' ?
                            'bg-white text-neutral-900 shadow-sm dark:bg-neutral-800 dark:text-neutral-100' :
                            'text-neutral-500 hover:text-neutral-800 dark:text-neutral-400 dark:hover:text-neutral-200'"
                        class="rounded-lg px-3 py-1.5 text-xs font-bold transition-all">
                        Prodi (<span x-text="countScope('Prodi')"></span>)
                    </button>
                    @endif
                </div>

                <!-- Input Pencarian Area / Geofence -->
                <div class="relative w-full sm:w-72">
                    <input type="text" x-model="searchQuery" placeholder="🔍 Cari Area / Geofence..."
                        class="w-full rounded-lg border border-neutral-200 bg-white py-1.5 px-3 text-xs text-neutral-900 focus:border-indigo-500 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-100" />
                </div>
            </div>

            <!-- CANVAS PETA LEAFLET -->
            <div
                class="relative w-full h-[520px] rounded-xl border border-neutral-200 dark:border-neutral-700 overflow-hidden">
                <div id="leaflet-map" wire:ignore class="w-full h-full z-0"></div>

                <!-- FLOATING PANEL OVERLAY (ATRIBUT & FORM CRUD) DI ATAS PETA -->
                <div class="absolute top-3 right-3 z-10 pointer-events-none w-72 sm:w-80">
                    <div
                        class="pointer-events-auto rounded-xl border border-neutral-200/90 bg-white/95 backdrop-blur-md p-4 shadow-xl dark:border-neutral-700/90 dark:bg-neutral-900/95 space-y-3">

                        <div
                            class="flex items-center justify-between border-b border-neutral-100 pb-2 dark:border-neutral-800">
                            <span
                                class="text-xs font-bold uppercase tracking-wider text-indigo-600 dark:text-indigo-400 flex items-center gap-1">
                                📐 Atribut & Geometri
                            </span>
                            <span class="rounded px-2 py-0.5 text-[10px] font-bold"
                                :class="isEditMode ? 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300' :
                                    'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300'"
                                x-text="isEditMode ? 'Mode Edit #' + selectedId : 'Mode Gambar'"></span>
                        </div>

                        <!-- Input Form Interaktif -->
                        <div class="space-y-2.5 text-xs">
                            <div>
                                <label class="block font-semibold text-neutral-600 dark:text-neutral-400 mb-1">Nama Zona
                                    / Area:</label>
                                <template x-if="availableNamesForScope === null">
                                    <input type="text" x-model="form.nama" placeholder="Misal: Halaman FT / Lab IF"
                                        class="w-full rounded-lg border border-neutral-200 bg-white px-2.5 py-1.5 font-bold text-neutral-900 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100 focus:ring-2 focus:ring-indigo-500" />
                                </template>
                                <template x-if="availableNamesForScope !== null">
                                    <select x-model="form.nama"
                                        class="w-full rounded-lg border border-neutral-200 bg-white px-2.5 py-1.5 font-bold text-neutral-900 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100 focus:ring-2 focus:ring-indigo-500">
                                        <option value="">-- Pilih Wilayah --</option>
                                        <template x-for="nameOption in availableNamesForScope" :key="nameOption">
                                            <option :value="nameOption" x-text="nameOption"></option>
                                        </template>
                                    </select>
                                </template>
                            </div>

                            <!-- Indikator Scope Aktif yang Mengikuti Tab -->
                            <div
                                class="rounded-lg bg-indigo-50/70 p-2 dark:bg-indigo-950/40 border border-indigo-100 dark:border-indigo-900/40 flex items-center justify-between gap-2">
                                <span class="text-[10px] font-semibold text-neutral-500 dark:text-neutral-400">Target
                                    Scope Wilayah:</span>
                                @if($isSuperAdmin)
                                    <select x-model="form.scope" @change="form.nama = ''"
                                        class="rounded-md border border-indigo-200 bg-white px-2 py-0.5 text-xs font-extrabold text-indigo-700 dark:border-indigo-800 dark:bg-neutral-800 dark:text-indigo-300 focus:ring-1 focus:ring-indigo-500">
                                        <option value="UNTAN">UNTAN</option>
                                        <option value="Fakultas">Fakultas</option>
                                        <option value="Prodi">Prodi</option>
                                    </select>
                                @else
                                    <span class="text-xs font-extrabold text-indigo-700 dark:text-indigo-300"
                                        x-text="form.scope"></span>
                                @endif
                            </div>

                            <!-- Info Geometri Spasial Otomatis -->
                            <div class="grid grid-cols-2 gap-2 pt-1">
                                <div
                                    class="rounded-lg bg-neutral-50 p-2 dark:bg-neutral-800/80 border border-neutral-100 dark:border-neutral-700/50">
                                    <span class="block text-[10px] text-neutral-400">LUAS SPASIAL:</span>
                                    <span class="text-xs font-extrabold text-indigo-600 dark:text-indigo-400"
                                        x-text="form.luas"></span>
                                </div>
                                <div
                                    class="rounded-lg bg-neutral-50 p-2 dark:bg-neutral-800/80 border border-neutral-100 dark:border-neutral-700/50">
                                    <span class="block text-[10px] text-neutral-400">JUMLAH VERTEX:</span>
                                    <span class="text-xs font-extrabold text-neutral-800 dark:text-neutral-200"
                                        x-text="form.coordinates.length + ' Titik'"></span>
                                </div>
                            </div>

                            <!-- Live Preview Koordinat -->
                            <div
                                class="max-h-24 overflow-y-auto rounded-md bg-neutral-50 p-2 dark:bg-neutral-800 border border-neutral-100 dark:border-neutral-700/50 font-mono text-[10px]">
                                <template x-if="form.coordinates.length === 0">
                                    <span class="text-neutral-400 italic">Gunakan toolbar gambar pada peta...</span>
                                </template>
                                <template x-for="(pt, idx) in form.coordinates" :key="idx">
                                    <div class="flex justify-between text-neutral-600 dark:text-neutral-300">
                                        <span x-text="'P' + (idx + 1) + ':'"></span>
                                        <span x-text="pt[0] + ', ' + pt[1]"></span>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <!-- Tombol Aksi Simpan / Reset -->
                        <div class="flex items-center gap-2 pt-2 border-t border-neutral-100 dark:border-neutral-800">
                            <button type="button" @click="resetForm()"
                                class="rounded-lg border border-neutral-200 bg-neutral-50 px-3 py-1.5 text-xs font-bold text-neutral-600 hover:bg-neutral-100 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300 transition-colors">
                                Reset
                            </button>
                            <button type="button" @click="saveGeofence()"
                                class="flex-1 rounded-lg bg-indigo-600 py-1.5 text-xs font-bold text-white hover:bg-indigo-500 shadow-sm transition-colors">
                                💾 <span x-text="isEditMode ? 'Update Poligon' : 'Simpan Poligon'"></span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ================= CARD 2: DAFTAR POLYGON AREA TERDAFTAR ================= -->
        <div
            class="flex flex-col rounded-xl border border-neutral-200 bg-white p-5 shadow-sm dark:border-neutral-700 dark:bg-neutral-800 space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h2 class="text-base font-bold text-neutral-900 dark:text-neutral-100 flex items-center gap-2">
                        📋 DAFTAR POLYGON AREA TERDAFTAR
                        <span class="text-xs font-normal text-neutral-400"
                            x-text="'(Filter Scope: ' + activeScope + ')'"></span>
                    </h2>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400">
                        Master data batas geofence spasial yang tersimpan di sistem
                    </p>
                </div>
            </div>

            <!-- Tabel Data Spasial -->
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm text-neutral-600 dark:text-neutral-400">
                    <thead
                        class="bg-neutral-50 text-xs uppercase text-neutral-700 dark:bg-neutral-700/50 dark:text-neutral-300">
                        <tr>
                            <th scope="col" class="px-5 py-3 font-bold">NAMA ZONA / AREA</th>
                            <th scope="col" class="px-5 py-3 font-bold">SCOPE WILAYAH</th>
                            <th scope="col" class="px-5 py-3 font-bold">LUAS SPASIAL</th>
                            <th scope="col" class="px-5 py-3 font-bold">TITIK VERTEX</th>
                            <th scope="col" class="px-5 py-3 font-bold">STATUS</th>
                            <th scope="col" class="px-5 py-3 text-right font-bold">AKSI</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200 dark:divide-neutral-700">
                        <template x-for="item in filteredGeofences" :key="item.id">
                            <tr class="hover:bg-neutral-50/80 dark:hover:bg-neutral-700/30 transition-colors"
                                :class="selectedId === item.id ? 'bg-amber-50/60 dark:bg-amber-950/20' : ''">
                                <td class="px-5 py-3 font-bold text-neutral-900 dark:text-neutral-100 text-xs"
                                    x-text="item.nama"></td>
                                <td class="px-5 py-3">
                                    <span
                                        class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-bold ring-1 ring-inset"
                                        :class="{
                                            'bg-purple-50 text-purple-700 ring-purple-600/20 dark:bg-purple-950/40 dark:text-purple-400': item
                                                .scope === 'UNTAN',
                                            'bg-indigo-50 text-indigo-700 ring-indigo-600/20 dark:bg-indigo-950/40 dark:text-indigo-400': item
                                                .scope === 'Fakultas',
                                            'bg-blue-50 text-blue-700 ring-blue-600/20 dark:bg-blue-950/40 dark:text-blue-400': item
                                                .scope === 'Prodi'
                                        }"
                                        x-text="item.scope"></span>
                                </td>
                                <td class="px-5 py-3 font-mono text-xs font-bold text-neutral-800 dark:text-neutral-200"
                                    x-text="item.luas"></td>
                                <td class="px-5 py-3 text-xs"
                                    x-text="(item.coordinates ? item.coordinates.length : 0) + ' Titik'"></td>
                                <td class="px-5 py-3">
                                    <span
                                        class="inline-flex items-center gap-1 text-xs font-bold text-emerald-600 dark:text-emerald-400">
                                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-600"></span> Aktif
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-right whitespace-nowrap space-x-2">
                                    <button type="button" @click="focusOnMap(item)"
                                        class="text-xs font-bold text-indigo-600 hover:underline dark:text-indigo-400">[🔍
                                        Fokus]</button>
                                    <button type="button" @click="editGeofence(item)"
                                        class="text-xs font-bold text-amber-600 hover:underline dark:text-amber-400">[✏️
                                        Edit]</button>
                                    <button type="button" @click="deleteGeofence(item)"
                                        class="text-xs font-bold text-red-600 hover:underline dark:text-red-400">[🗑️
                                        Hapus]</button>
                                </td>
                            </tr>
                        </template>
                        <template x-if="filteredGeofences.length === 0">
                            <tr>
                                <td colspan="6" class="px-5 py-8 text-center text-xs text-neutral-400 italic">
                                    Tidak ada data poligon geofence untuk scope / pencarian ini.
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- ================= LOGIKA ALPINE.JS & LEAFLET ================= -->
    <script>
        function pemetaanMap() {
            const allowedScopesData = @json($allowedScopesData ?? []);
            let defaultScope = 'Prodi';
            if ('UNTAN' in allowedScopesData) defaultScope = 'UNTAN';
            else if ('Fakultas' in allowedScopesData) defaultScope = 'Fakultas';

            return {
                map: null,
                drawnItems: null,
                savedLayerGroup: null,
                polygonMap: {},
                activeScope: 'Semua',
                searchQuery: '',
                isEditMode: false,
                selectedId: null,
                isSaving: false,

                form: {
                    nama: '',
                    scope: defaultScope,
                    luas: '0 m²',
                    coordinates: []
                },

                // DATA DARI DATABASE (di-inject oleh Blade/Controller)
                geofences: @json($geofencesData ?? []),
                allowedScopesData: allowedScopesData,

                get availableNamesForScope() {
                    const list = this.allowedScopesData[this.form.scope] ?? null;
                    if (Array.isArray(list) && this.isEditMode && this.form.nama && !list.includes(this.form.nama)) {
                        return [this.form.nama, ...list];
                    }
                    return list;
                },

                // CSRF token untuk AJAX requests
                csrfToken: document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',

                countScope(sc) {
                    return this.geofences.filter(g => g.scope === sc).length;
                },

                get filteredGeofences() {
                    const q = this.searchQuery.toLowerCase().trim();
                    return this.geofences.filter(g => {
                        const matchScope = this.activeScope === 'Semua' || g.scope === this.activeScope;
                        const matchQuery = !q || g.nama.toLowerCase().includes(q) || g.scope.toLowerCase()
                            .includes(q);
                        return matchScope && matchQuery;
                    });
                },

                // 1. Inisialisasi Peta & Leaflet Draw
                initMap() {
                    this.$nextTick(() => {
                        const mapEl = document.getElementById('leaflet-map');
                        if (!mapEl || typeof L === 'undefined') return;

                        this.map = L.map('leaflet-map', {
                            zoomControl: true,
                            doubleClickZoom: false,
                            attributionControl: false,
                            minZoom: 12,
                            maxZoom: 24,
                            maxBounds: [
                                [-0.100, 109.280], // Barat daya
                                [-0.005, 109.420]  // Timur laut
                            ],
                            maxBoundsViscosity: 0.8
                        }).setView([-0.0263, 109.3425], 12);
                        // this.map = L.map('leaflet-map', {
                        //     zoomControl: true,
                        //     doubleClickZoom: false,
                        //     attributionControl: false,
                        //     minZoom: 15,
                        //     maxZoom: 24, // Buka batas zoom sedalam mungkin
                        //     maxBounds: [
                        //         [-0.075, 109.320], // barat daya
                        //         [-0.040, 109.360]  // timur laut
                        //     ],
                        //     maxBoundsViscosity: 0.8
                        // }).setView([-0.0562, 109.3445], 16);

                        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                            maxZoom: 24, // Sama dengan maxZoom pada map
                            maxNativeZoom: 19, // PENTING: Leaflet akan men-stretch gambar dari level 19 untuk level 20, 21, dst. jadi tidak blank
                            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors'
                        }).addTo(this.map);

                        this.drawnItems = new L.FeatureGroup().addTo(this.map);
                        this.savedLayerGroup = new L.FeatureGroup().addTo(this.map);

                        if (typeof L.Control.Draw !== 'undefined') {
                            const drawControl = new L.Control.Draw({
                                position: 'topleft',
                                draw: {
                                    polygon: {
                                        allowIntersection: true,
                                        showArea: true,
                                        shapeOptions: {
                                            color: '#6366f1',
                                            fillColor: '#818cf8',
                                            fillOpacity: 0.4,
                                            weight: 2.5
                                        }
                                    },
                                    polyline: false,
                                    circle: false,
                                    rectangle: false,
                                    marker: false,
                                    circlemarker: false
                                },
                                edit: {
                                    featureGroup: this.drawnItems,
                                    remove: true
                                }
                            });
                            this.map.addControl(drawControl);
                        }

                        // HANDLER DOUBLE CLICK COMPLETE SHAPE
                        let activePolyHandler = null;
                        this.map.on('draw:drawstart', (e) => {
                            if (e.layerType === 'polygon') activePolyHandler = e.handler;
                        });

                        this.map.on('dblclick', () => {
                            if (activePolyHandler && typeof activePolyHandler.completeShape ===
                                'function') {
                                activePolyHandler.completeShape();
                            }
                        });

                        this.map.on('draw:drawstop', () => {
                            activePolyHandler = null;
                        });

                        // REAL-TIME LISTENERS UNTUK ATRIBUT & GEOMETRI
                        this.map.on('draw:drawvertex', (e) => {
                            if (e.layers) e.layers.eachLayer(layer => this.extractSpatialData(layer));
                        });

                        this.map.on('draw:editvertex', (e) => {
                            if (e.layers) {
                                e.layers.eachLayer(layer => this.extractSpatialData(layer));
                            } else {
                                const layers = this.drawnItems.getLayers();
                                if (layers.length) this.extractSpatialData(layers[layers.length - 1]);
                            }
                        });

                        this.map.on(L.Draw.Event.CREATED, (e) => {
                            const layer = e.layer;
                            this.drawnItems.clearLayers();
                            this.drawnItems.addLayer(layer);
                            this.extractSpatialData(layer);
                        });

                        this.map.on(L.Draw.Event.EDITED, (e) => {
                            e.layers.eachLayer(layer => this.extractSpatialData(layer));
                        });

                        this.map.on(L.Draw.Event.DELETED, () => {
                            this.resetForm();
                        });

                        this.renderSavedPolygons();
                    });
                },

                // 2. Perpindahan Tab Scope Wilayah
                switchScope(scope) {
                    this.activeScope = scope;
                    this.form.scope = scope === 'Semua' ? defaultScope : scope;
                    this.form.nama = '';
                    this.renderSavedPolygons();
                },

                // 3. Render Poligon Sesuai Tab Scope Aktif & Buat Mapping Layer
                renderSavedPolygons() {
                    if (!this.map || !this.savedLayerGroup) return;

                    this.savedLayerGroup.clearLayers();
                    this.polygonMap = {};

                    const targets = this.activeScope === 'Semua' ?
                        this.geofences :
                        this.geofences.filter(g => g.scope === this.activeScope);

                    targets.forEach(item => {
                        // Jangan render poligon di layer biasa jika sedang di-edit di drawnItems
                        if (this.isEditMode && item.id === this.selectedId) return;

                        if (item.coordinates && item.coordinates.length) {
                            const isUntan = item.scope === 'UNTAN';
                            const isFakultas = item.scope === 'Fakultas';

                            const strokeColor = isUntan ? '#9333ea' : (isFakultas ? '#4f46e5' : '#2563eb');
                            const fillColor = isUntan ? '#c084fc' : (isFakultas ? '#818cf8' : '#60a5fa');

                            const poly = L.polygon(item.coordinates, {
                                color: strokeColor,
                                fillColor: fillColor,
                                fillOpacity: isUntan ? 0.15 : 0.35,
                                weight: 2
                            }).addTo(this.savedLayerGroup);

                            poly.bindPopup(`
                                <div class="p-1 text-xs">
                                    <div class="font-bold text-neutral-900">${item.nama}</div>
                                    <div class="text-indigo-600 font-semibold">Scope: ${item.scope}</div>
                                    <div class="text-neutral-500">Luas: ${item.luas}</div>
                                </div>
                            `);

                            this.polygonMap[item.id] = poly;
                        }
                    });

                    // Peta fokus otomatis ke poligon terpilih jika ada
                    if (targets.length > 0 && this.savedLayerGroup.getLayers().length > 0) {
                        this.map.fitBounds(this.savedLayerGroup.getBounds(), {
                            padding: [30, 30]
                        });
                    }
                },

                // 4. Ekstrak Lat/Lng & Hitung Luas
                extractSpatialData(layer) {
                    if (!layer || typeof layer.getLatLngs !== 'function') return;

                    let latlngs = layer.getLatLngs();
                    if (Array.isArray(latlngs) && Array.isArray(latlngs[0])) {
                        latlngs = latlngs[0];
                    }

                    if (Array.isArray(latlngs) && latlngs.length) {
                        this.form.coordinates = latlngs.map(pt => [
                            Number(pt.lat.toFixed(6)),
                            Number(pt.lng.toFixed(6))
                        ]);
                        this.form.luas = this.calculateArea(latlngs);
                    }
                },

                calculateArea(latlngs) {
                    if (!latlngs || latlngs.length < 3) return '0 m²';
                    let area = 0;
                    const num = latlngs.length;
                    for (let i = 0; i < num; i++) {
                        const p1 = latlngs[i];
                        const p2 = latlngs[(i + 1) % num];
                        area += (p2.lng - p1.lng) * (2 + Math.sin(p1.lat * Math.PI / 180) + Math.sin(p2.lat * Math.PI /
                            180));
                    }
                    area = Math.abs(area * 6378137 * 6378137 * Math.PI / 360);
                    return `${Math.round(area).toLocaleString('id-ID')} m²`;
                },

                // 5. Simpan / Update Geofence (AJAX ke Database)
                async saveGeofence() {
                    if (!this.form.nama.trim()) {
                        alert('Silakan isi Nama Zona / Area!');
                        return;
                    }
                    if (!this.form.coordinates || this.form.coordinates.length < 3) {
                        alert('Silakan gambar minimal 3 titik poligon pada peta!');
                        return;
                    }

                    if (this.isSaving) return;
                    this.isSaving = true;

                    try {
                        const payload = {
                            nama: this.form.nama,
                            scope: this.form.scope,
                            luas: this.form.luas,
                            coordinates: this.form.coordinates,
                        };

                        let url, method;

                        if (this.isEditMode) {
                            url = `/geofence/${this.selectedId}`;
                            method = 'PUT';
                        } else {
                            url = '/geofence';
                            method = 'POST';
                        }

                        const response = await fetch(url, {
                            method: method,
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': this.csrfToken,
                            },
                            body: JSON.stringify(payload),
                        });

                        const data = await response.json();

                        if (!response.ok) {
                            // Handle validation errors
                            if (data.errors) {
                                const messages = Object.values(data.errors).flat().join('\n');
                                alert('Validasi gagal:\n' + messages);
                            } else {
                                alert(data.message || 'Terjadi kesalahan saat menyimpan.');
                            }
                            return;
                        }

                        if (this.isEditMode) {
                            // Update di array lokal
                            const idx = this.geofences.findIndex(g => g.id === this.selectedId);
                            if (idx !== -1) {
                                this.geofences[idx] = data.geofence;
                            }
                        } else {
                            // Tambahkan ke awal array lokal
                            this.geofences.unshift(data.geofence);
                        }

                        this.resetForm();
                        this.renderSavedPolygons();

                        // Notifikasi sukses
                        this.showNotification(data.message || 'Berhasil disimpan!', 'success');

                    } catch (error) {
                        console.error('Save geofence error:', error);
                        alert('Terjadi kesalahan jaringan. Silakan coba lagi.');
                    } finally {
                        this.isSaving = false;
                    }
                },

                // 6. Edit Data Poligon (Sinkron Penuh dengan Tabel)
                editGeofence(item) {
                    this.isEditMode = true;
                    this.selectedId = item.id;

                    if (this.activeScope !== 'Semua' && this.activeScope !== item.scope) {
                        this.activeScope = item.scope;
                    }

                    this.form = {
                        nama: item.nama,
                        scope: item.scope,
                        luas: item.luas,
                        coordinates: [...item.coordinates]
                    };

                    this.drawnItems.clearLayers();
                    const polyLayer = L.polygon(item.coordinates, {
                        color: '#f59e0b',
                        fillColor: '#fbbf24',
                        fillOpacity: 0.5,
                        weight: 3
                    });
                    this.drawnItems.addLayer(polyLayer);

                    this.renderSavedPolygons();

                    if (this.map) {
                        this.map.fitBounds(polyLayer.getBounds(), {
                            padding: [50, 50]
                        });
                    }

                    document.getElementById('leaflet-map')?.scrollIntoView({
                        behavior: 'smooth',
                        block: 'center'
                    });
                },

                // 7. Hapus Data (AJAX ke Database)
                async deleteGeofence(item) {
                    if (!confirm(`Hapus poligon geofence "${item.nama}"?`)) return;

                    try {
                        const response = await fetch(`/geofence/${item.id}`, {
                            method: 'DELETE',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': this.csrfToken,
                            },
                        });

                        const data = await response.json();

                        if (!response.ok) {
                            alert(data.message || 'Gagal menghapus geofence.');
                            return;
                        }

                        // Hapus dari array lokal
                        this.geofences = this.geofences.filter(g => g.id !== item.id);

                        if (this.selectedId === item.id) {
                            this.resetForm();
                        }

                        this.renderSavedPolygons();
                        this.showNotification(data.message || 'Berhasil dihapus!', 'success');

                    } catch (error) {
                        console.error('Delete geofence error:', error);
                        alert('Terjadi kesalahan jaringan. Silakan coba lagi.');
                    }
                },

                // 8. Fokus Peta ke Poligon (Sinkron Penuh dengan Tabel & Popup)
                focusOnMap(item) {
                    if (this.activeScope !== 'Semua' && this.activeScope !== item.scope) {
                        this.activeScope = item.scope;
                        this.renderSavedPolygons();
                    }

                    if (this.map && item.coordinates && item.coordinates.length) {
                        const poly = L.polygon(item.coordinates);
                        this.map.fitBounds(poly.getBounds(), {
                            maxZoom: 18,
                            padding: [50, 50]
                        });

                        if (this.polygonMap[item.id]) {
                            this.polygonMap[item.id].openPopup();
                        }

                        document.getElementById('leaflet-map')?.scrollIntoView({
                            behavior: 'smooth',
                            block: 'center'
                        });
                    }
                },

                // 9. Reset Form
                resetForm() {
                    this.isEditMode = false;
                    this.selectedId = null;
                    this.form = {
                        nama: '',
                        scope: this.activeScope === 'Semua' ? defaultScope : this.activeScope,
                        luas: '0 m²',
                        coordinates: []
                    };
                    if (this.drawnItems) this.drawnItems.clearLayers();
                    this.renderSavedPolygons();
                },

                // 10. Notifikasi Floating (Toast)
                showNotification(message, type = 'success') {
                    const toast = document.createElement('div');
                    toast.className = `fixed bottom-6 right-6 z-50 px-5 py-3 rounded-xl shadow-xl text-sm font-bold text-white transition-all duration-500 ${
                        type === 'success' ? 'bg-emerald-600' : 'bg-red-600'
                    }`;
                    toast.textContent = message;
                    document.body.appendChild(toast);

                    setTimeout(() => {
                        toast.style.opacity = '0';
                        toast.style.transform = 'translateY(20px)';
                        setTimeout(() => toast.remove(), 500);
                    }, 3000);
                }
            };
        }
    </script>
</x-layouts::app>
