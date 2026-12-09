<x-layouts::app :title="__('Dashboard Utama')">

<!-- ================= SCRIPT ALPINE.JS & LEAFLET ================= -->
<script>
    window.dashboardManager = function(initialStats = null, initialReports = null, initialLogs = null) {
        return {
            activeFilter: 'Semua',
            searchBuilding: '',
            searchLog: '',

            mapInstance: null,
            markersGroup: null,

            stats: initialStats || {
                totalAdmin: 0,
                totalLaporan: 0,
                pendingCount: 0,
                onlineCount: 0,
                geofenceCount: 0
            },

            reports: initialReports || [],

            logs: initialLogs || [],

            countStatus(st) {
                return this.reports.filter(r => r.status === st).length;
            },

            get filteredLogs() {
                const q = this.searchLog.toLowerCase().trim();
                if (!q) return this.logs;
                return this.logs.filter(l =>
                    (l.user || '').toLowerCase().includes(q) ||
                    (l.aksi || '').toLowerCase().includes(q) ||
                    (l.kategori || '').toLowerCase().includes(q)
                );
            },

            untanPolygon: {{ \Illuminate\Support\Js::from($untanPolygon ?? null) }},

            // --- PETA LEAFLET JS DASHBOARD ---
            initDashboardMap() {
                this.$nextTick(() => {
                    const mapEl = document.getElementById('dashboard-map');
                    if (!mapEl || typeof L === 'undefined') return;

                    if (this.mapInstance) {
                        try {
                            this.mapInstance.remove();
                        } catch (e) {}
                        this.mapInstance = null;
                    }
                    if (mapEl._leaflet_id) {
                        mapEl._leaflet_id = null;
                        mapEl.innerHTML = '';
                    }

                    this.mapInstance = L.map('dashboard-map', {
                        zoomControl: true,
                        attributionControl: false,
                        minZoom: 13,
                        maxZoom: 24
                    }).setView([-0.0562, 109.3448], 15);

                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        maxZoom: 24,
                        maxNativeZoom: 19
                    }).addTo(this.mapInstance);

                    // Layer Poligon Geofence Kampus
                    if (this.untanPolygon && this.untanPolygon.length >= 3) {
                        const poly = L.polygon(this.untanPolygon, {
                            color: '#6366f1',
                            fillColor: '#818cf8',
                            fillOpacity: 0.08,
                            weight: 1.5,
                            dashArray: '4, 4',
                            pmIgnore: true
                        }).addTo(this.mapInstance);

                        if (this.reports.length === 0) {
                            this.mapInstance.fitBounds(poly.getBounds(), { padding: [20, 20] });
                        }
                    }

                    if (typeof L.markerClusterGroup === 'function') {
                        this.markersGroup = L.markerClusterGroup({
                            showCoverageOnHover: false,
                            zoomToBoundsOnClick: false,
                            spiderfyOnMaxZoom: true,
                            spiderfyDistanceMultiplier: 1.65,
                            maxClusterRadius: 42,
                            spiderLegPolylineOptions: {
                                weight: 2,
                                color: '#171717',
                                opacity: 0.85,
                                dashArray: '4 4'
                            },
                            iconCreateFunction: (cluster) => this.createClusterIcon(cluster)
                        });

                        this.markersGroup.on('clusterclick', (e) => {
                            const cluster = e.layer;
                            const bounds = cluster.getBounds();
                            const isSameSpot = bounds.getSouthWest().distanceTo(bounds.getNorthEast()) < 8;

                            if (isSameSpot || this.mapInstance.getZoom() >= 18) {
                                cluster.spiderfy();
                            } else {
                                this.mapInstance.fitBounds(bounds, { padding: [45, 45], maxZoom: 18 });
                            }
                        });

                        this.mapInstance.addLayer(this.markersGroup);
                    } else {
                        this.markersGroup = new L.FeatureGroup().addTo(this.mapInstance);
                    }

                    this.renderMarkers();

                    if (this.markersGroup.getLayers().length > 0) {
                        this.fitMapBounds();
                    }

                    setTimeout(() => {
                        if (this.mapInstance) this.mapInstance.invalidateSize();
                    }, 150);
                });
            },

            createReportIcon(report) {
                const status = report ? (report.status || 'Menunggu') : 'Menunggu';

                let bgClass = 'bg-emerald-600 text-white';
                let statusBadge = '✓';

                if (status === 'Menunggu' || status === 'Pending') {
                    bgClass = 'bg-amber-500 text-neutral-900';
                    statusBadge = '!';
                } else if (status === 'Voting') {
                    bgClass = 'bg-emerald-600 text-white';
                    statusBadge = '✓';
                } else if (status === 'Perbaikan') {
                    bgClass = 'bg-indigo-600 text-white';
                    statusBadge = '';
                } else if (status === 'Selesai') {
                    bgClass = 'bg-emerald-600 text-white';
                    statusBadge = '✓';
                } else if (status === 'Ditolak') {
                    bgClass = 'bg-red-600 text-white';
                    statusBadge = '✕';
                }

                return L.divIcon({
                    className: 'validasi-report-marker-wrapper',
                    html: `
                        <div class="relative flex flex-col items-center group transition-transform">
                            <div class="relative flex items-center justify-center w-9 h-9 rounded-md ${bgClass} border-2 border-neutral-900 shadow-[2px_2px_0_#171717]">
                                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                </svg>
                                <span class="absolute -top-2 -right-2 w-4 h-4 rounded-full bg-white text-neutral-900 border border-neutral-900 text-[9px] font-black flex items-center justify-center leading-none">${statusBadge}</span>
                            </div>
                            <div class="w-2.5 h-2.5 bg-neutral-900 rotate-45 -mt-1.5"></div>
                        </div>
                    `,
                    iconSize: [40, 46],
                    iconAnchor: [20, 42],
                    popupAnchor: [0, -38]
                });
            },

            createClusterIcon(cluster) {
                const children = cluster.getAllChildMarkers ? cluster.getAllChildMarkers() : [];
                const count = cluster.getChildCount ? cluster.getChildCount() : children.length;
                const pendingCount = children.filter(m => m._reportData && (m._reportData.status === 'Menunggu' || m._reportData.status === 'Pending')).length;

                const bgClass = pendingCount > 0
                    ? 'bg-amber-500 text-neutral-900'
                    : 'bg-neutral-900 text-white';
                const badgeText = pendingCount > 0 ? `${pendingCount}!` : '⊕';

                return L.divIcon({
                    className: 'laporanmasuk-cluster-marker-wrapper',
                    html: `
                        <div class="relative flex flex-col items-center group transition-transform hover:scale-105" title="${count} Laporan di titik/area ini (Klik untuk mekarkan)">
                            <div class="relative flex items-center justify-center w-10 h-10 rounded-md ${bgClass} border-2 border-neutral-900 shadow-[3px_3px_0_#171717] font-mono text-xs font-black">
                                <span>${count}</span>
                                <span class="absolute -top-2 -right-2 px-1 min-w-[16px] h-4 rounded-full bg-white text-neutral-900 border border-neutral-900 text-[9px] font-black flex items-center justify-center leading-none">${badgeText}</span>
                            </div>
                            <div class="w-2.5 h-2.5 bg-neutral-900 rotate-45 -mt-1.5"></div>
                        </div>
                    `,
                    iconSize: [44, 50],
                    iconAnchor: [22, 46]
                });
            },

            renderMarkers() {
                if (!this.mapInstance || !this.markersGroup) return;

                this.markersGroup.clearLayers();

                const q = this.searchBuilding.toLowerCase().trim();

                const filtered = this.reports.filter(r => {
                    const matchSt = this.activeFilter === 'Semua' || r.status === this.activeFilter;
                    const matchQ = !q ||
                        (r.judul || '').toLowerCase().includes(q) ||
                        (r.lokasi || '').toLowerCase().includes(q);
                    return matchSt && matchQ;
                });

                filtered.forEach(r => {
                    if (typeof r.lat !== 'number' || typeof r.lng !== 'number' || isNaN(r.lat) || isNaN(r.lng)) {
                        return;
                    }

                    const colorMap = {
                        'Menunggu': '#d97706',
                        'Pending': '#d97706',
                        'Voting': '#059669',
                        'Perbaikan': '#4f46e5',
                        'Selesai': '#059669',
                        'Ditolak': '#dc2626'
                    };

                    const markerColor = colorMap[r.status] || '#4f46e5';

                    const marker = L.marker([r.lat, r.lng], {
                        icon: this.createReportIcon(r),
                        pmIgnore: true
                    });
                    marker._reportData = r;

                    marker.bindPopup(`
                        <div class="p-1 space-y-1 text-xs">
                            <div class="font-bold text-neutral-900">${r.judul}</div>
                            <div class="text-neutral-500">${r.lokasi}</div>
                            <div class="text-[10px] font-mono text-neutral-400">Lat: ${Number(r.lat).toFixed(4)}, Lng: ${Number(r.lng).toFixed(4)}</div>
                            <div class="inline-block px-1.5 py-0.5 rounded text-[10px] font-bold text-white mt-1" style="background-color: ${markerColor}">
                                Status: ${r.status}
                            </div>
                        </div>
                    `);

                    this.markersGroup.addLayer(marker);
                });
            },

            filterMarkers() {
                this.renderMarkers();
            },

            fitMapBounds() {
                if (this.mapInstance && this.markersGroup && this.markersGroup.getLayers().length > 0) {
                    this.mapInstance.fitBounds(this.markersGroup.getBounds(), { padding: [30, 30], maxZoom: 18 });
                }
            },

            refreshDashboard() {
                if (this.mapInstance) {
                    this.mapInstance.invalidateSize();
                    this.renderMarkers();
                    this.fitMapBounds();
                }
                const toast = document.createElement('div');
                toast.className = 'fixed bottom-6 right-6 z-50 px-5 py-3 rounded-xl shadow-xl text-xs font-bold text-white bg-emerald-600 transition-all duration-500';
                toast.textContent = 'Sistem & peta spasial berhasil diperbarui!';
                document.body.appendChild(toast);
                setTimeout(() => {
                    toast.style.opacity = '0';
                    setTimeout(() => toast.remove(), 400);
                }, 2500);
            }
        };
    };
</script>

<div class="flex h-full w-full flex-1 flex-col gap-6 rounded-xl"
     x-data="dashboardManager(
         {{ Js::from($statsData ?? null) }},
         {{ Js::from($reportsData ?? null) }},
         {{ Js::from($logsData ?? null) }}
     )"
     x-init="initDashboardMap()">

    <!-- ================= 1. HEADER & DOKUMEN SAMBUTAN ================= -->
    <div class="rounded-xl border-2 border-neutral-300 bg-white p-5 shadow-[4px_4px_0_#d4d4d8] dark:border-neutral-700 dark:bg-neutral-800 dark:shadow-none">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="space-y-1">
                <h1 class="text-xl sm:text-2xl font-black uppercase tracking-tight text-neutral-900 dark:text-neutral-100">
                    DASHBOARD UTAMA / STATISTIK SPASIAL & OPERASIONAL
                </h1>
                <p class="text-xs font-medium text-neutral-600 dark:text-neutral-400">
                    Overview ringkasan sistem, pemetaan spasial sebaran marker kerusakan kampus, dan log audit trail aktivitas admin real-time.
                </p>
            </div>

            <div class="flex items-center gap-2">
                <button type="button" @click="refreshDashboard()"
                    class="inline-flex items-center justify-center gap-1.5 rounded-lg border-2 border-neutral-900 bg-white px-4 py-2 text-xs font-black uppercase tracking-wider text-neutral-900 shadow-[3px_3px_0_#171717] hover:bg-neutral-100 hover:translate-x-[1px] hover:translate-y-[1px] hover:shadow-[2px_2px_0_#171717] dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100 dark:shadow-none transition-all">
                    Refresh System
                </button>
            </div>
        </div>
    </div>

    <!-- ================= 2. STATUS RINGKASAN SISTEM (4 WIDGET CARDS) ================= -->
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <!-- Card 1: Total Admin & Operator -->
        <div class="flex flex-col justify-between rounded-xl border-2 border-neutral-300 bg-white p-5 shadow-[3px_3px_0_#d4d4d8] dark:border-neutral-700 dark:bg-neutral-800 dark:shadow-none">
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
        <div class="flex flex-col justify-between rounded-xl border-2 border-amber-300 bg-amber-50/70 p-5 shadow-[3px_3px_0_#fcd34d] dark:border-amber-900/60 dark:bg-amber-950/20 dark:shadow-none">
            <div>
                <span class="text-[11px] font-semibold uppercase tracking-wider text-amber-600 dark:text-amber-400">
                    JUMLAH LAPORAN MASUK
                </span>
                <h3 class="mt-2 text-2xl font-bold text-amber-700 dark:text-amber-300" x-text="stats.totalLaporan + ' Total Laporan'"></h3>
            </div>
            <div class="mt-3 text-[11px] text-amber-600/80 dark:text-amber-400/80 font-medium" x-text="'(' + stats.pendingCount + ' Pending Moderasi)'">
            </div>
        </div>

        <!-- Card 3: Sedang Aktif (Online) -->
        <div class="flex flex-col justify-between rounded-xl border-2 border-emerald-300 bg-emerald-50/70 p-5 shadow-[3px_3px_0_#6ee7b7] dark:border-emerald-900/60 dark:bg-emerald-950/20 dark:shadow-none">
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
        <div class="flex flex-col justify-between rounded-xl border-2 border-indigo-300 bg-indigo-50/70 p-5 shadow-[3px_3px_0_#a5b4fc] dark:border-indigo-900/60 dark:bg-indigo-950/20 dark:shadow-none">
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
        <div class="lg:col-span-2 flex flex-col rounded-xl border-2 border-neutral-300 bg-white p-6 shadow-[3px_3px_0_#d4d4d8] dark:border-neutral-700 dark:bg-neutral-800 dark:shadow-none space-y-4">

            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 border-b border-neutral-100 pb-4 dark:border-neutral-700/60">
                <div>
                    <h2 class="text-base font-bold text-neutral-900 dark:text-neutral-100">
                        PETA SEBARAN SPASIAL & MARKER LAPORAN
                    </h2>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400">
                        Peta interaktif sebaran seluruh titik lokasi kerusakan kampus berdasarkan status penanganan.
                    </p>
                </div>

                <button type="button" @click="fitMapBounds()"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-neutral-200 bg-neutral-50 px-3 py-1.5 text-xs font-bold text-neutral-700 hover:bg-neutral-100 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200 transition-colors">
                    Fokus Seluruh Marker
                </button>
            </div>

            <!-- PANEL FILTER LAYER PETA -->
            <div class="flex flex-col sm:flex-row items-center justify-between gap-3">
                <div class="relative w-full sm:w-64">
                    <input type="text" x-model="searchBuilding" @input="filterMarkers()" placeholder="Cari gedung/lokasi..."
                        class="w-full rounded-lg border border-neutral-200 bg-white py-1.5 px-3 text-xs text-neutral-900 focus:border-indigo-500 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-100" />
                </div>

                <div class="flex items-center gap-2 w-full sm:w-auto">
                    <span class="text-xs font-semibold text-neutral-500 dark:text-neutral-400 whitespace-nowrap">Filter Layer:</span>
                    <select x-model="activeFilter" @change="filterMarkers()"
                        class="w-full sm:w-auto rounded-lg border border-neutral-200 bg-white px-3 py-1.5 text-xs font-bold text-neutral-800 focus:border-indigo-500 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-100">
                        <option value="Semua">Semua Status</option>
                        <option value="Menunggu">Pending (Kuning)</option>
                        <option value="Voting">Voting (Biru)</option>
                        <option value="Perbaikan">Perbaikan (Indigo)</option>
                        <option value="Selesai">Selesai (Hijau)</option>
                        <option value="Ditolak">Ditolak (Merah)</option>
                    </select>
                </div>
            </div>

            <!-- CANVAS PETA LEAFLET JS INTERAKTIF -->
            <div id="dashboard-map" wire:ignore class="h-96 w-full rounded-xl border border-neutral-200 dark:border-neutral-700 relative z-0"></div>

            <!-- LEGENDA & TOTAL MARKER KESELURUHAN -->
            <div class="rounded-xl border border-neutral-100 bg-neutral-50 p-4 dark:border-neutral-700/60 dark:bg-neutral-900/50 space-y-2">
                <span class="text-xs font-bold uppercase tracking-wider text-neutral-600 dark:text-neutral-400 block">
                    LEGENDA & TOTAL MARKER KESELURUHAN:
                </span>

                <div class="flex flex-wrap items-center gap-3 text-xs font-semibold">
                    <div class="flex items-center gap-1.5 text-amber-700 dark:text-amber-400">
                        <span></span> <span x-text="countStatus('Menunggu') + ' Pending (Kuning)'"></span>
                    </div>
                    <span class="text-neutral-300">|</span>

                    <div class="flex items-center gap-1.5 text-blue-700 dark:text-blue-400">
                        <span></span> <span x-text="countStatus('Voting') + ' Voting (Biru)'"></span>
                    </div>
                    <span class="text-neutral-300">|</span>

                    <div class="flex items-center gap-1.5 text-indigo-700 dark:text-indigo-400">
                        <span></span> <span x-text="countStatus('Perbaikan') + ' Perbaikan (Indigo)'"></span>
                    </div>
                    <span class="text-neutral-300">|</span>

                    <div class="flex items-center gap-1.5 text-emerald-700 dark:text-emerald-400">
                        <span></span> <span x-text="countStatus('Selesai') + ' Selesai (Hijau)'"></span>
                    </div>
                    <span class="text-neutral-300">|</span>

                    <div class="flex items-center gap-1.5 text-red-700 dark:text-red-400">
                        <span></span> <span x-text="countStatus('Ditolak') + ' Ditolak (Merah)'"></span>
                    </div>
                    <span class="text-neutral-300">|</span>

                    <div class="font-bold text-neutral-900 dark:text-neutral-100" x-text="'Total: ' + reports.length + ' Marker'"></div>
                </div>
            </div>
        </div>

        <!-- SEKTOR KANAN (1/3): LOG AKTIVITAS ADMIN (AUDIT TRAIL) -->
        <div class="flex flex-col rounded-xl border-2 border-neutral-300 bg-white p-6 shadow-[3px_3px_0_#d4d4d8] dark:border-neutral-700 dark:bg-neutral-800 dark:shadow-none space-y-4">
            <div>
                <h2 class="text-base font-bold text-neutral-900 dark:text-neutral-100">
                    LOG AKTIVITAS ADMIN
                </h2>
                <p class="text-xs text-neutral-500 dark:text-neutral-400">
                    Rekam jejak tindakan admin pada database harian.
                </p>
            </div>

            <!-- SEARCH INPUT LOG -->
            <div class="relative w-full">
                <input type="text" x-model="searchLog" placeholder="Cari log aktivitas..."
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

</x-layouts::app>
