<x-layouts::app :title="__('Dashboard Utama')">

<!-- ================= CSS & JS LEAFLET CDN ================= -->
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.css" />
<script src="https://cdnjs.cloudflare.com/ajax/libs/leaflet/1.9.4/leaflet.js"></script>

<div class="flex h-full w-full flex-1 flex-col gap-6 rounded-xl"
     x-data="dashboardManager(
         {{ Js::from($statsData ?? null) }},
         {{ Js::from($reportsData ?? null) }},
         {{ Js::from($logsData ?? null) }}
     )"
     x-init="initDashboardMap()">

    <!-- ================= 1. HEADER & DOKUMEN SAMBUTAN ================= -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-xl font-bold text-neutral-900 dark:text-neutral-100">
                DASHBOARD UTAMA / STATISTIK SPASIAL & OPERASIONAL
            </h1>
            <p class="text-xs text-neutral-500 dark:text-neutral-400">
                Overview ringkasan sistem, pemetaan spasial sebaran marker kerusakan kampus, dan log audit trail aktivitas admin real-time.
            </p>
        </div>

        <div class="flex items-center gap-2">
            <button type="button" @click="refreshDashboard()"
                class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs font-bold text-neutral-700 hover:bg-neutral-50 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200 shadow-sm transition-all">
                🔄 Refresh System
            </button>
        </div>
    </div>

    <!-- ================= 2. STATUS RINGKASAN SISTEM (4 WIDGET CARDS) ================= -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <!-- Card 1: Total Admin & Operator -->
        <div class="flex flex-col justify-between rounded-xl border border-neutral-200 bg-white p-5 shadow-sm dark:border-neutral-700 dark:bg-neutral-800">
            <div>
                <span class="text-[11px] font-semibold uppercase tracking-wider text-neutral-400 dark:text-neutral-500">
                    TOTAL ADMIN & OPERATOR
                </span>
                <h3 class="mt-2 text-2xl font-bold text-neutral-900 dark:text-neutral-100" x-text="stats.totalAdmin + ' Admin'"></h3>
            </div>
            <div class="mt-3 text-[11px] text-neutral-400 dark:text-neutral-500">
                Tersebar di Fakultas & Prodi UNTAN
            </div>
        </div>

        <!-- Card 2: Jumlah Laporan Masuk -->
        <div class="flex flex-col justify-between rounded-xl border border-amber-200 bg-amber-50/40 p-5 shadow-sm dark:border-amber-900/50 dark:bg-amber-950/20">
            <div>
                <span class="text-[11px] font-semibold uppercase tracking-wider text-amber-600 dark:text-amber-400">
                    📥 JUMLAH LAPORAN MASUK
                </span>
                <h3 class="mt-2 text-2xl font-bold text-amber-700 dark:text-amber-300" x-text="stats.totalLaporan + ' Total Laporan'"></h3>
            </div>
            <div class="mt-3 text-[11px] text-amber-600/80 dark:text-amber-400/80 font-medium" x-text="'(' + stats.pendingCount + ' Pending Moderasi)'">
            </div>
        </div>

        <!-- Card 3: Sedang Aktif (Online) -->
        <div class="flex flex-col justify-between rounded-xl border border-emerald-200 bg-emerald-50/40 p-5 shadow-sm dark:border-emerald-900/50 dark:bg-emerald-950/20">
            <div>
                <div class="flex items-center gap-1.5">
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">
                        SEDANG AKTIF (ONLINE)
                    </span>
                    <span class="flex h-2 w-2 rounded-full bg-emerald-500 animate-pulse"></span>
                </div>
                <h3 class="mt-2 text-2xl font-bold text-emerald-700 dark:text-emerald-300" x-text="stats.onlineCount + ' Online'"></h3>
            </div>
            <div class="mt-3 text-[11px] text-emerald-600/80 dark:text-emerald-400/80 font-medium">
                Operator Real-time di Sistem
            </div>
        </div>

        <!-- Card 4: Poligon Geofence Aktif -->
        <div class="flex flex-col justify-between rounded-xl border border-indigo-200 bg-indigo-50/40 p-5 shadow-sm dark:border-indigo-900/50 dark:bg-indigo-950/20">
            <div>
                <span class="text-[11px] font-semibold uppercase tracking-wider text-indigo-600 dark:text-indigo-400">
                    POLIGON GEOFENCE AKTIF
                </span>
                <h3 class="mt-2 text-2xl font-bold text-indigo-700 dark:text-indigo-300" x-text="stats.geofenceCount + ' Poligon'"></h3>
            </div>
            <div class="mt-3 text-[11px] text-indigo-600/80 dark:text-indigo-400/80 font-medium">
                Area Wilayah Terverifikasi
            </div>
        </div>
    </div>

    <!-- ================= 3. MAIN WORKSPACE (GRID 3 KOLOM) ================= -->
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3 flex-1">

        <!-- SEKTOR KIRI (2/3): PETA SEBARAN SPASIAL & MARKER LAPORAN -->
        <div class="lg:col-span-2 flex flex-col rounded-xl border border-neutral-200 bg-white p-6 shadow-sm dark:border-neutral-700 dark:bg-neutral-800 space-y-4">
            
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-neutral-100 pb-4 dark:border-neutral-700/60">
                <div>
                    <h2 class="text-base font-bold text-neutral-900 dark:text-neutral-100">
                        🗺️ PETA SEBARAN SPASIAL & MARKER LAPORAN
                    </h2>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400">
                        Peta interaktif sebaran seluruh titik lokasi kerusakan kampus berdasarkan status penanganan.
                    </p>
                </div>

                <button type="button" @click="fitMapBounds()"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-neutral-200 bg-neutral-50 px-3 py-1.5 text-xs font-bold text-neutral-700 hover:bg-neutral-100 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200 transition-colors">
                    🎯 Fokus Seluruh Marker
                </button>
            </div>

            <!-- PANEL FILTER LAYER PETA -->
            <div class="flex flex-col sm:flex-row items-center justify-between gap-3">
                <div class="relative w-full sm:w-64">
                    <input type="text" x-model="searchBuilding" @input="filterMarkers()" placeholder="🔍 Cari gedung/lokasi..."
                        class="w-full rounded-lg border border-neutral-200 bg-white py-1.5 px-3 text-xs text-neutral-900 focus:border-indigo-500 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-100" />
                </div>

                <div class="flex items-center gap-2 w-full sm:w-auto">
                    <span class="text-xs font-semibold text-neutral-500 dark:text-neutral-400 whitespace-nowrap">Filter Layer:</span>
                    <select x-model="activeFilter" @change="filterMarkers()"
                        class="w-full sm:w-auto rounded-lg border border-neutral-200 bg-white px-3 py-1.5 text-xs font-bold text-neutral-800 focus:border-indigo-500 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-100">
                        <option value="Semua">Semua Status</option>
                        <option value="Menunggu">🟡 Pending (Kuning)</option>
                        <option value="Voting">🔵 Voting (Biru)</option>
                        <option value="Perbaikan">🟣 Perbaikan (Indigo)</option>
                        <option value="Selesai">🟢 Selesai (Hijau)</option>
                        <option value="Ditolak">🔴 Ditolak (Merah)</option>
                    </select>
                </div>
            </div>

            <!-- CANVAS PETA LEAFLET JS INTERAKTIF -->
            <div id="dashboard-map" wire:ignore class="h-96 w-full rounded-xl border border-neutral-200 dark:border-neutral-700 relative z-0"></div>

            <!-- LEGENDA & TOTAL MARKER KESELURUHAN -->
            <div class="rounded-xl border border-neutral-100 bg-neutral-50 p-4 dark:border-neutral-700/60 dark:bg-neutral-900/50 space-y-2">
                <span class="text-xs font-bold uppercase tracking-wider text-neutral-600 dark:text-neutral-400 block">
                    🎨 LEGENDA & TOTAL MARKER KESELURUHAN:
                </span>
                
                <div class="flex flex-wrap items-center gap-3 text-xs font-semibold">
                    <div class="flex items-center gap-1.5 text-amber-700 dark:text-amber-400">
                        <span>🟡</span> <span x-text="countStatus('Menunggu') + ' Pending (Kuning)'"></span>
                    </div>
                    <span class="text-neutral-300">|</span>
                    
                    <div class="flex items-center gap-1.5 text-blue-700 dark:text-blue-400">
                        <span>🔵</span> <span x-text="countStatus('Voting') + ' Voting (Biru)'"></span>
                    </div>
                    <span class="text-neutral-300">|</span>

                    <div class="flex items-center gap-1.5 text-indigo-700 dark:text-indigo-400">
                        <span>🟣</span> <span x-text="countStatus('Perbaikan') + ' Perbaikan (Indigo)'"></span>
                    </div>
                    <span class="text-neutral-300">|</span>

                    <div class="flex items-center gap-1.5 text-emerald-700 dark:text-emerald-400">
                        <span>🟢</span> <span x-text="countStatus('Selesai') + ' Selesai (Hijau)'"></span>
                    </div>
                    <span class="text-neutral-300">|</span>

                    <div class="flex items-center gap-1.5 text-red-700 dark:text-red-400">
                        <span>🔴</span> <span x-text="countStatus('Ditolak') + ' Ditolak (Merah)'"></span>
                    </div>
                    <span class="text-neutral-300">|</span>

                    <div class="font-bold text-neutral-900 dark:text-neutral-100" x-text="'Total: ' + reports.length + ' Marker'"></div>
                </div>
            </div>
        </div>

        <!-- SEKTOR KANAN (1/3): LOG AKTIVITAS ADMIN (AUDIT TRAIL) -->
        <div class="flex flex-col rounded-xl border border-neutral-200 bg-white p-6 shadow-sm dark:border-neutral-700 dark:bg-neutral-800 space-y-4">
            <div>
                <h2 class="text-base font-bold text-neutral-900 dark:text-neutral-100">
                    📜 LOG AKTIVITAS ADMIN
                </h2>
                <p class="text-xs text-neutral-500 dark:text-neutral-400">
                    Rekam jejak tindakan admin pada database harian.
                </p>
            </div>

            <!-- SEARCH INPUT LOG -->
            <div class="relative w-full">
                <input type="text" x-model="searchLog" placeholder="🔍 Cari log aktivitas..."
                    class="w-full rounded-lg border border-neutral-200 bg-white py-1.5 px-3 text-xs text-neutral-900 focus:border-indigo-500 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-100" />
            </div>

            <!-- SCROLLBOX TIMELINE AUDIT TRAIL -->
            <div class="flex-1 overflow-y-auto max-h-[420px] pr-1">
                <template x-if="filteredLogs.length === 0">
                    <p class="text-xs text-center text-neutral-400 py-8 italic">Belum ada log aktivitas yang cocok.</p>
                </template>

                <ul class="relative border-s border-neutral-200 dark:border-neutral-700 space-y-5 ml-2" x-show="filteredLogs.length > 0">
                    <template x-for="log in filteredLogs" :key="log.id">
                        <li class="ms-4 transition-all">
                            <div class="absolute -inset-s-1.5 mt-1.5 h-3 w-3 rounded-full border border-white bg-indigo-500 dark:border-neutral-800"></div>
                            
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[10px] font-mono text-neutral-400 dark:text-neutral-500" x-text="log.waktu"></span>
                                <span class="inline-flex items-center rounded-md px-1.5 py-0.5 text-[9px] font-bold ring-1 ring-inset"
                                    :class="log.katClass" x-text="log.kategori"></span>
                            </div>

                            <p class="mt-1 text-xs font-bold text-neutral-800 dark:text-neutral-200" x-text="log.user"></p>
                            <p class="text-[11px] text-neutral-500 dark:text-neutral-400 leading-snug" x-text="log.aksi"></p>
                        </li>
                    </template>
                </ul>
            </div>
        </div>

    </div>
</div>

<!-- ================= SCRIPT ALPINE.JS & LEAFLET ================= -->
<script>
    window.dashboardManager = function(initialStats = null, initialReports = null, initialLogs = null) {
        return {
            activeFilter: 'Semua',
            searchBuilding: '',
            searchLog: '',

            mapInstance: null,
            markersGroup: null,

            // DUMMY JSON STATS METRICS
            stats: initialStats || {
                totalAdmin: 12,
                totalLaporan: 24,
                pendingCount: 5,
                onlineCount: 3,
                geofenceCount: 9
            },

            // DUMMY JSON SEBARAN MARKER LAPORAN SPASIAL
            reports: initialReports || [
                { id: 101, judul: 'AC Bocor Di R. A201', lokasi: 'Gedung A FT (Ruang A201)', status: 'Pending', lat: -0.056200, lng: 109.345000, kategori: 'AC / Pendingin' },
                { id: 102, judul: 'Lampu Lab Komputer Mati', lokasi: 'Lab Komputer (Gedung D FT)', status: 'Voting', lat: -0.055800, lng: 109.345200, kategori: 'Lampu Kelas' },
                { id: 103, judul: 'Kran Air Bocor Toilet GKU', lokasi: 'Toilet Lt.2 GKU UNTAN', status: 'Perbaikan', lat: -0.057000, lng: 109.344800, kategori: 'Sanitasi' },
                { id: 104, judul: 'Proyektor Buram R. B102', lokasi: 'Gedung B FMIPA', status: 'Selesai', lat: -0.056400, lng: 109.343900, kategori: 'Proyektor' },
                { id: 105, judul: 'Foto Gelap Di Luar Area', lokasi: 'Samping Parkiran FT', status: 'Ditolak', lat: -0.057300, lng: 109.345800, kategori: 'Fasilitas' },
                { id: 106, judul: 'Sakelar Listrik Longgar', lokasi: 'Gedung A FT (A101)', status: 'Pending', lat: -0.056120, lng: 109.344920, kategori: 'Pencahayaan' },
                { id: 107, judul: 'Pintu Toilet Patah', lokasi: 'Gedung H FT', status: 'Voting', lat: -0.056500, lng: 109.345500, kategori: 'Sanitasi' }
            ],

            // DUMMY JSON AUDIT TRAIL LOGS
            logs: initialLogs || [
                { id: 1, waktu: '09:15', kategori: '[MODERASI]', katClass: 'bg-amber-50 text-amber-700 ring-amber-600/20 dark:bg-amber-950/40 dark:text-amber-400', user: 'Admin BMN Teknik', aksi: 'Menyetujui Laporan #LAP-101 untuk diterbitkan ke daftar voting publik.' },
                { id: 2, waktu: '08:30', kategori: '[GEOFENCE]', katClass: 'bg-indigo-50 text-indigo-700 ring-indigo-600/20 dark:bg-indigo-950/40 dark:text-indigo-400', user: 'Super Admin UNTAN', aksi: 'Memperbarui koordinat poligon zona Geofence FT Main Zone.' },
                { id: 3, waktu: '07:45', kategori: '[LOGIN]', katClass: 'bg-emerald-50 text-emerald-700 ring-emerald-600/20 dark:bg-emerald-950/40 dark:text-emerald-400', user: 'Admin Prodi Informatika', aksi: 'Berhasil login ke dalam portal administrasi.' },
                { id: 4, waktu: 'Yesterday', kategori: '[SPK BMN]', katClass: 'bg-purple-50 text-purple-700 ring-purple-600/20 dark:bg-purple-950/40 dark:text-purple-400', user: 'Admin BMN Teknik', aksi: 'Menerbitkan SPK No: SPK/BMN/FT/012 untuk perbaikan kran air.' }
            ],

            countStatus(st) {
                return this.reports.filter(r => r.status === st).length;
            },

            get filteredLogs() {
                const q = this.searchLog.toLowerCase().trim();
                if (!q) return this.logs;
                return this.logs.filter(l => 
                    l.user.toLowerCase().includes(q) || 
                    l.aksi.toLowerCase().includes(q) || 
                    l.kategori.toLowerCase().includes(q)
                );
            },

            untanPolygon: @json($untanPolygon ?? null),

            // --- PETA LEAFLET JS DASHBOARD ---
            initDashboardMap() {
                this.$nextTick(() => {
                    const mapEl = document.getElementById('dashboard-map');
                    if (!mapEl || typeof L === 'undefined') return;

                    if (this.mapInstance) return;

                    this.mapInstance = L.map('dashboard-map', {
                        zoomControl: true,
                        attributionControl: false
                    }).setView([-0.0562, 109.3448], 16);

                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png').addTo(this.mapInstance);

                    // Layer Poligon Geofence Kampus
                    if (this.untanPolygon && this.untanPolygon.length > 0) {
                        L.polygon(this.untanPolygon, { 
                            color: '#6366f1', 
                            fillColor: '#818cf8', 
                            fillOpacity: 0.08, 
                            weight: 1.5, 
                            dashArray: '4, 4' 
                        }).addTo(this.mapInstance);
                    }

                    this.markersGroup = new L.FeatureGroup().addTo(this.mapInstance);
                    this.renderMarkers();
                });
            },

            renderMarkers() {
                if (!this.mapInstance || !this.markersGroup) return;

                this.markersGroup.clearLayers();

                const q = this.searchBuilding.toLowerCase().trim();

                const filtered = this.reports.filter(r => {
                    const matchSt = this.activeFilter === 'Semua' || r.status === this.activeFilter;
                    const matchQ = !q || r.judul.toLowerCase().includes(q) || r.lokasi.toLowerCase().includes(q);
                    return matchSt && matchQ;
                });

                filtered.forEach(r => {
                    const colorMap = {
                        'Menunggu': '#d97706',  // Kuning / Amber
                        'Pending': '#d97706',   // Fallback old data
                        'Voting': '#2563eb',    // Biru
                        'Perbaikan': '#6366f1', // Indigo
                        'Selesai': '#059669',   // Hijau
                        'Ditolak': '#dc2626'    // Merah
                    };

                    const markerColor = colorMap[r.status] || '#6366f1';

                    const marker = L.circleMarker([r.lat, r.lng], {
                        radius: 8,
                        color: markerColor,
                        fillColor: markerColor,
                        fillOpacity: 0.85,
                        weight: 2
                    }).addTo(this.markersGroup);

                    marker.bindPopup(`
                        <div class="p-1 space-y-1 text-xs">
                            <div class="font-bold text-neutral-900">${r.judul}</div>
                            <div class="text-neutral-500">${r.lokasi}</div>
                            <div class="text-[10px] font-mono text-neutral-400">Lat: ${r.lat.toFixed(4)}, Lng: ${r.lng.toFixed(4)}</div>
                            <div class="inline-block px-1.5 py-0.5 rounded text-[10px] font-bold text-white mt-1" style="background-color: ${markerColor}">
                                Status: ${r.status}
                            </div>
                        </div>
                    `);
                });
            },

            filterMarkers() {
                this.renderMarkers();
            },

            fitMapBounds() {
                if (this.mapInstance && this.markersGroup && this.markersGroup.getLayers().length > 0) {
                    this.mapInstance.fitBounds(this.markersGroup.getBounds(), { padding: [20, 20] });
                }
            },

            refreshDashboard() {
                alert('Sistem & peta spasial berhasil diperbarui!');
            }
        };
    };
</script>
</x-layouts::app>
