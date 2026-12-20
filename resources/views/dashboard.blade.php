<x-layouts::app :title="__('Dashboard')">

    <style>
        [x-cloak] {
            display: none !important;
        }
    </style>

    @php
        $stats = array_merge([
            'totalAdmin' => 0,
            'onlineCount' => 0,
            'geofenceCount' => 0,
            'gedungCount' => 0,
            'totalLaporan' => 0,
            'pendingCount' => 0,
            'votingCount' => 0,
            'perbaikanCount' => 0,
            'selesaiCount' => 0,
            'ditolakCount' => 0,
            'daruratAktifCount' => 0,
            'daruratPendingCount' => 0,
            'spkAktifCount' => 0,
            'rasioSelesai' => 0,
            'rasioSelesaiFormatted' => '0%',
        ], $statsData ?? []);

        $dashboardConfig = [
            'stats' => $stats,
            'reports' => $reportsData ?? [],
            'regions' => $regionsData ?? [],
            'logs' => $logsData ?? [],
            'untanPolygons' => ! empty($untanPolygons)
                ? $untanPolygons
                : (! empty($untanPolygon) ? [$untanPolygon] : []),
            'scopePolygons' => $scopePolygons ?? [],
        ];
    @endphp

    <script>
        window.dashboardManager = function () {
            const config = {{ \Illuminate\Support\Js::from($dashboardConfig) }};

            return {
                stats: config.stats,
                reports: Array.isArray(config.reports) ? config.reports : [],
                regions: Array.isArray(config.regions) ? config.regions : [],
                logs: Array.isArray(config.logs) ? config.logs : [],
                untanPolygons: Array.isArray(config.untanPolygons) ? config.untanPolygons : [],
                scopePolygons: Array.isArray(config.scopePolygons) ? config.scopePolygons : [],

                activeStatus: 'Semua',
                activeSeverity: 'Semua',
                activeRegion: 'Semua',
                searchQuery: '',

                activePanel: 'antrian',
                queueMode: 'tindakan',
                searchLog: '',

                focusedReportId: null,
                detailModalOpen: false,
                selectedItem: null,

                mapInstance: null,
                markersGroup: null,
                markerById: {},

                init() {
                    if (this.actionableReports.length === 0 && this.reports.length > 0) {
                        this.queueMode = 'terbaru';
                    }

                    if (window._dashboardOpenDetailHandler) {
                        window.removeEventListener('dashboard-open-detail', window._dashboardOpenDetailHandler);
                    }
                    window._dashboardOpenDetailHandler = (e) => {
                        const reportId = Number(e.detail);
                        const found = this.reports.find((r) => Number(r.id) === reportId);
                        if (found) {
                            this.openDetail(found);
                        }
                    };
                    window.addEventListener('dashboard-open-detail', window._dashboardOpenDetailHandler);

                    this.initDashboardMap();
                },

                escapeHtml(value) {
                    return String(value ?? '')
                        .replace(/&/g, '&amp;')
                        .replace(/</g, '&lt;')
                        .replace(/>/g, '&gt;')
                        .replace(/"/g, '&quot;')
                        .replace(/'/g, '&#039;');
                },

                get hasActiveFilter() {
                    return (
                        this.activeStatus !== 'Semua' ||
                        this.activeSeverity !== 'Semua' ||
                        this.activeRegion !== 'Semua' ||
                        this.searchQuery.trim() !== ''
                    );
                },

                countStatus(status) {
                    return this.reports.filter((r) => r.status === status).length;
                },

                statusBadgeClass(status) {
                    return ({
                        'Menunggu': 'bg-amber-50 text-amber-800 border-amber-300 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-700/50',
                        'Voting': 'bg-blue-50 text-blue-700 border-blue-300 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-700/50',
                        'Perbaikan': 'bg-indigo-50 text-indigo-700 border-indigo-300 dark:bg-indigo-950/40 dark:text-indigo-300 dark:border-indigo-700/50',
                        'Selesai': 'bg-emerald-50 text-emerald-700 border-emerald-300 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-700/50',
                        'Ditolak': 'bg-red-50 text-red-700 border-red-300 dark:bg-red-950/40 dark:text-red-300 dark:border-red-700/50',
                    })[status] || 'bg-neutral-100 text-neutral-700 border-neutral-300';
                },

                severityBadgeClass(level) {
                    return ({
                        'darurat': 'bg-red-50 text-red-700 border-red-300 dark:bg-red-950/50 dark:text-red-300 dark:border-red-700/60',
                        'sedang': 'bg-amber-50 text-amber-800 border-amber-300 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-700/60',
                        'ringan': 'bg-emerald-50 text-emerald-700 border-emerald-300 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-700/60',
                    })[level] || 'bg-emerald-50 text-emerald-700 border-emerald-300';
                },

                get filteredReports() {
                    const q = this.searchQuery.toLowerCase().trim();

                    return this.reports.filter((r) => {
                        const matchStatus = this.activeStatus === 'Semua' || r.status === this.activeStatus;
                        const matchSeverity = this.activeSeverity === 'Semua' || r.severity_key === this.activeSeverity;
                        const matchRegion = this.activeRegion === 'Semua' || r.wilayah === this.activeRegion;
                        const matchQuery = !q ||
                            (r.kode_laporan || '').toLowerCase().includes(q) ||
                            (r.judul || '').toLowerCase().includes(q) ||
                            (r.lokasi || '').toLowerCase().includes(q) ||
                            (r.wilayah || '').toLowerCase().includes(q) ||
                            (r.kategori || '').toLowerCase().includes(q) ||
                            (r.subkategori || '').toLowerCase().includes(q);

                        return matchStatus && matchSeverity && matchRegion && matchQuery;
                    });
                },

                get actionableReports() {
                    const severityRank = { darurat: 3, sedang: 2, ringan: 1 };
                    const statusRank = { 'Menunggu': 3, 'Perbaikan': 2, 'Voting': 1 };

                    return this.reports
                        .filter((r) => {
                            if (r.status === 'Selesai' || r.status === 'Ditolak') {
                                return false;
                            }
                            return r.status === 'Menunggu' || r.severity_key === 'darurat';
                        })
                        .sort((a, b) => {
                            const sevDiff = (severityRank[b.severity_key] || 0) - (severityRank[a.severity_key] || 0);
                            if (sevDiff !== 0) return sevDiff;

                            const stDiff = (statusRank[b.status] || 0) - (statusRank[a.status] || 0);
                            if (stDiff !== 0) return stDiff;

                            return (b.timestamp || 0) - (a.timestamp || 0);
                        });
                },

                get displayedQueue() {
                    const source = this.queueMode === 'tindakan'
                        ? this.actionableReports
                        : this.filteredReports;

                    return source.slice(0, 15);
                },

                get filteredLogs() {
                    const q = this.searchLog.toLowerCase().trim();
                    if (!q) return this.logs;

                    return this.logs.filter((l) =>
                        (l.user || '').toLowerCase().includes(q) ||
                        (l.aksi || '').toLowerCase().includes(q) ||
                        (l.kategori_raw || '').toLowerCase().includes(q)
                    );
                },

                setQuickStatus(status) {
                    if (status === 'Semua') {
                        this.resetFilters();
                        return;
                    }
                    this.activeStatus = this.activeStatus === status ? 'Semua' : status;
                    this.renderMarkers(true);
                },

                toggleQuickEmergency() {
                    if (this.activeSeverity === 'darurat') {
                        this.activeSeverity = 'Semua';
                    } else {
                        this.activeSeverity = 'darurat';
                        if (this.activeStatus === 'Selesai' || this.activeStatus === 'Ditolak') {
                            this.activeStatus = 'Semua';
                        }
                    }
                    this.renderMarkers(true);
                },

                toggleRegionFilter(wilayah) {
                    this.activeRegion = this.activeRegion === wilayah ? 'Semua' : wilayah;
                    this.renderMarkers(true);
                },

                resetFilters(refit = true) {
                    this.activeStatus = 'Semua';
                    this.activeSeverity = 'Semua';
                    this.activeRegion = 'Semua';
                    this.searchQuery = '';
                    this.focusedReportId = null;
                    this.renderMarkers(refit);
                },

                openDetail(item) {
                    if (!item) return;
                    this.selectedItem = item;
                    this.detailModalOpen = true;
                },

                closeDetail() {
                    this.detailModalOpen = false;
                    this.selectedItem = null;
                },

                progressPercent(count) {
                    const total = Number(this.stats.totalLaporan || 0);
                    if (total <= 0) return 0;
                    return Math.round((Number(count || 0) / total) * 1000) / 10;
                },

                // --- LEAFLET SPATIAL MAP ---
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
                            maxZoom: 22,
                        }).setView([-0.0562, 109.3448], 15);

                        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                            maxZoom: 22,
                            maxNativeZoom: 19,
                        }).addTo(this.mapInstance);

                        const polygonBoundsGroup = L.featureGroup();

                        // Batas Utama Kampus UNTAN
                        this.untanPolygons.forEach((coords) => {
                            if (Array.isArray(coords) && coords.length >= 3) {
                                const poly = L.polygon(coords, {
                                    color: '#4f46e5',
                                    fillColor: '#6366f1',
                                    fillOpacity: 0.05,
                                    weight: 1.5,
                                    dashArray: '5, 5',
                                    pmIgnore: true,
                                    interactive: false,
                                }).addTo(this.mapInstance);
                                polygonBoundsGroup.addLayer(poly);
                            }
                        });

                        // Poligon Wilayah Fakultas / Prodi dalam Cakupan
                        this.scopePolygons.forEach((item) => {
                            if (item && Array.isArray(item.coordinates) && item.coordinates.length >= 3) {
                                const isProdi = item.scope === 'Prodi';
                                const poly = L.polygon(item.coordinates, {
                                    color: isProdi ? '#059669' : '#2563eb',
                                    fillColor: isProdi ? '#10b981' : '#3b82f6',
                                    fillOpacity: 0.06,
                                    weight: 1.5,
                                    pmIgnore: true,
                                    interactive: false,
                                }).addTo(this.mapInstance);
                                polygonBoundsGroup.addLayer(poly);
                            }
                        });

                        if (typeof L.markerClusterGroup === 'function') {
                            this.markersGroup = L.markerClusterGroup({
                                showCoverageOnHover: false,
                                zoomToBoundsOnClick: false,
                                spiderfyOnMaxZoom: true,
                                spiderfyDistanceMultiplier: 1.6,
                                maxClusterRadius: 40,
                                spiderLegPolylineOptions: {
                                    weight: 2,
                                    color: '#171717',
                                    opacity: 0.85,
                                    dashArray: '4 4',
                                },
                                iconCreateFunction: (cluster) => this.createClusterIcon(cluster),
                            });

                            this.markersGroup.on('clusterclick', (e) => {
                                const cluster = e.layer;
                                const bounds = cluster.getBounds();
                                const isSameSpot = bounds.getSouthWest().distanceTo(bounds.getNorthEast()) < 8;

                                if (isSameSpot || this.mapInstance.getZoom() >= 18) {
                                    cluster.spiderfy();
                                } else {
                                    this.mapInstance.fitBounds(bounds, { padding: [40, 40], maxZoom: 18 });
                                }
                            });

                            this.mapInstance.addLayer(this.markersGroup);
                        } else {
                            this.markersGroup = new L.FeatureGroup().addTo(this.mapInstance);
                        }

                        this.renderMarkers(false);

                        if (this.markersGroup.getLayers().length > 0) {
                            this.fitMapBounds();
                        } else if (polygonBoundsGroup.getLayers().length > 0) {
                            this.mapInstance.fitBounds(polygonBoundsGroup.getBounds(), { padding: [24, 24], maxZoom: 17 });
                        }

                        setTimeout(() => {
                            if (this.mapInstance) {
                                this.mapInstance.invalidateSize();
                            }
                        }, 150);
                    });
                },

                createReportIcon(report) {
                    const status = report?.status || 'Menunggu';
                    const isEmergencyActive = report?.severity_key === 'darurat' && status !== 'Selesai' && status !== 'Ditolak';
                    const isFocused = Number(this.focusedReportId) === Number(report?.id);

                    const styleMap = {
                        'Menunggu': { bg: 'bg-amber-400 text-neutral-900', badge: '!' },
                        'Voting': { bg: 'bg-blue-600 text-white', badge: 'V' },
                        'Perbaikan': { bg: 'bg-indigo-600 text-white', badge: '⚙' },
                        'Selesai': { bg: 'bg-emerald-600 text-white', badge: '✓' },
                        'Ditolak': { bg: 'bg-red-600 text-white', badge: '✕' },
                    };

                    const cfg = styleMap[status] || styleMap['Menunggu'];
                    const cornerClass = isEmergencyActive
                        ? 'bg-red-600 text-white border-neutral-900'
                        : 'bg-white text-neutral-900 border-neutral-900';
                    const cornerText = isEmergencyActive ? '!' : cfg.badge;
                    const focusRing = isFocused ? 'scale-110 ring-2 ring-neutral-900' : '';

                    return L.divIcon({
                        className: 'dashboard-report-marker',
                        html: `
                            <div class="relative flex flex-col items-center transition-transform ${focusRing}">
                                <div class="relative flex items-center justify-center w-8 h-8 rounded-md ${cfg.bg} border-2 border-neutral-900 shadow-[2px_2px_0_#171717]">
                                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                    </svg>
                                    <span class="absolute -top-1.5 -right-1.5 w-4 h-4 rounded-full ${cornerClass} border text-[9px] font-black flex items-center justify-center leading-none">${cornerText}</span>
                                </div>
                                <div class="w-2 h-2 bg-neutral-900 rotate-45 -mt-1"></div>
                            </div>
                        `,
                        iconSize: [36, 42],
                        iconAnchor: [18, 38],
                        popupAnchor: [0, -34],
                    });
                },

                createClusterIcon(cluster) {
                    const children = cluster.getAllChildMarkers ? cluster.getAllChildMarkers() : [];
                    const count = cluster.getChildCount ? cluster.getChildCount() : children.length;
                    const emergencyCount = children.filter(
                        (m) => m._reportData && m._reportData.severity_key === 'darurat' && !['Selesai', 'Ditolak'].includes(m._reportData.status)
                    ).length;
                    const pendingCount = children.filter(
                        (m) => m._reportData && m._reportData.status === 'Menunggu'
                    ).length;

                    let bgClass = 'bg-neutral-900 text-white';
                    let badgeText = '⊕';

                    if (emergencyCount > 0) {
                        bgClass = 'bg-red-600 text-white';
                        badgeText = `${emergencyCount}!`;
                    } else if (pendingCount > 0) {
                        bgClass = 'bg-amber-400 text-neutral-900';
                        badgeText = `${pendingCount}!`;
                    }

                    return L.divIcon({
                        className: 'dashboard-cluster-marker',
                        html: `
                            <div class="relative flex flex-col items-center transition-transform hover:scale-105" title="${count} titik laporan">
                                <div class="relative flex items-center justify-center w-9 h-9 rounded-md ${bgClass} border-2 border-neutral-900 shadow-[2px_2px_0_#171717] font-mono text-xs font-black">
                                    <span>${count}</span>
                                    <span class="absolute -top-1.5 -right-1.5 px-1 min-w-[16px] h-4 rounded-full bg-white text-neutral-900 border border-neutral-900 text-[9px] font-black flex items-center justify-center leading-none">${badgeText}</span>
                                </div>
                                <div class="w-2 h-2 bg-neutral-900 rotate-45 -mt-1"></div>
                            </div>
                        `,
                        iconSize: [40, 46],
                        iconAnchor: [20, 42],
                    });
                },

                renderMarkers(fitAfter = false) {
                    if (!this.mapInstance || !this.markersGroup) return;

                    this.markersGroup.clearLayers();
                    this.markerById = {};

                    const statusColorHex = {
                        'Menunggu': '#f59e0b',
                        'Voting': '#2563eb',
                        'Perbaikan': '#4f46e5',
                        'Selesai': '#059669',
                        'Ditolak': '#dc2626',
                    };

                    const severityColorHex = {
                        'darurat': '#dc2626',
                        'sedang': '#d97706',
                        'ringan': '#059669',
                    };

                    this.filteredReports.forEach((r) => {
                        if (!r.has_coords || typeof r.lat !== 'number' || typeof r.lng !== 'number') {
                            return;
                        }

                        const marker = L.marker([r.lat, r.lng], {
                            icon: this.createReportIcon(r),
                            pmIgnore: true,
                        });
                        marker._reportData = r;

                        const stHex = statusColorHex[r.status] || '#4f46e5';
                        const sevHex = severityColorHex[r.severity_key] || '#059669';

                        const kategoriPopup = r.subkategori && r.subkategori !== '-'
                            ? `${r.kategori} • ${r.subkategori}`
                            : r.kategori;

                        marker.bindPopup(`
                            <div class="min-w-[200px] max-w-[240px] space-y-1.5 text-xs">
                                <div class="flex items-center justify-between gap-1.5">
                                    <span class="font-mono text-[11px] font-black text-neutral-900">${this.escapeHtml(r.kode_laporan)}</span>
                                    <span class="text-[10px] text-neutral-400">${this.escapeHtml(r.tanggal_singkat)}</span>
                                </div>
                                <div class="font-bold text-neutral-900 leading-snug">${this.escapeHtml(r.judul)}</div>
                                <div class="text-[11px] font-semibold text-neutral-700 leading-tight">${this.escapeHtml(kategoriPopup)}</div>
                                <div class="text-[11px] text-neutral-600 leading-tight">${this.escapeHtml(r.lokasi)}</div>
                                <div class="flex flex-wrap items-center gap-1 pt-0.5">
                                    <span class="inline-block rounded px-1.5 py-0.5 text-[10px] font-bold uppercase text-white" style="background:${sevHex}">
                                        ${this.escapeHtml(r.severity_label)}
                                    </span>
                                    <span class="inline-block rounded px-1.5 py-0.5 text-[10px] font-bold text-white" style="background:${stHex}">
                                        ${this.escapeHtml(r.status)}
                                    </span>
                                </div>
                                <div class="flex items-center justify-between gap-1.5 pt-1.5 border-t border-neutral-200">
                                    <button type="button"
                                            onclick="window.dispatchEvent(new CustomEvent('dashboard-open-detail', { detail: ${Number(r.id)} }))"
                                            class="rounded border border-neutral-300 bg-white px-2 py-0.5 text-[10px] font-bold text-neutral-800 hover:border-neutral-900 cursor-pointer">
                                        Detail
                                    </button>
                                    <a href="${this.escapeHtml(r.manage_url)}"
                                       class="rounded bg-neutral-900 px-2 py-0.5 text-[10px] font-bold text-white hover:bg-neutral-800"
                                       style="color:#ffffff;text-decoration:none;">
                                        Kelola &rarr;
                                    </a>
                                </div>
                            </div>
                        `);

                        this.markersGroup.addLayer(marker);
                        this.markerById[r.id] = marker;
                    });

                    if (fitAfter && this.markersGroup.getLayers().length > 0) {
                        this.fitMapBounds();
                    }
                },

                fitMapBounds() {
                    if (this.mapInstance && this.markersGroup && this.markersGroup.getLayers().length > 0) {
                        this.mapInstance.fitBounds(this.markersGroup.getBounds(), {
                            padding: [32, 32],
                            maxZoom: 18,
                        });
                    }
                },

                focusReportOnMap(item) {
                    if (!item || !item.has_coords || !this.mapInstance) return;

                    this.focusedReportId = item.id;

                    // Pastikan laporan tersebut tidak tersembunyi oleh filter peta aktif
                    if (!this.markerById[item.id]) {
                        this.activeStatus = 'Semua';
                        this.activeSeverity = 'Semua';
                        this.activeRegion = 'Semua';
                        this.searchQuery = '';
                    }

                    this.renderMarkers(false);

                    const marker = this.markerById[item.id];
                    if (!marker) return;

                    const mapEl = document.getElementById('dashboard-map');
                    if (mapEl && window.innerWidth < 1024) {
                        mapEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }

                    if (this.markersGroup && typeof this.markersGroup.zoomToShowLayer === 'function') {
                        this.markersGroup.zoomToShowLayer(marker, () => {
                            marker.openPopup();
                        });
                    } else {
                        this.mapInstance.setView([item.lat, item.lng], 18, { animate: true });
                        marker.openPopup();
                    }
                },
            };
        };
    </script>

    <div class="flex h-full w-full flex-1 flex-col gap-4"
         x-data="dashboardManager()"
         @keydown.window.escape="closeDetail()">

        <!-- ================= 1. TOP BAR MINIMALIS (JUDUL + SHORTCUT + STRIP METRIK RINGKAS) ================= -->
        <div class="rounded-xl border-2 border-neutral-300 bg-white p-4 shadow-[3px_3px_0_#d4d4d8] dark:border-neutral-700 dark:bg-neutral-800 dark:shadow-none space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-lg sm:text-xl font-black uppercase tracking-tight text-neutral-900 dark:text-neutral-100">
                        Dashboard
                    </h1>
                    <span class="rounded-md border border-indigo-200 bg-indigo-50 px-2 py-0.5 text-[11px] font-bold text-indigo-700 dark:border-indigo-800 dark:bg-indigo-950/50 dark:text-indigo-300">
                        {{ $scopeLabel ?? 'Seluruh Wilayah UNTAN' }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-md border border-neutral-200 bg-neutral-50 px-2 py-0.5 text-[11px] font-semibold text-neutral-600 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300"
                          title="Operator admin yang aktif dalam 5 menit terakhir">
                        <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                        <span>{{ $stats['onlineCount'] }}/{{ $stats['totalAdmin'] }} Online</span>
                    </span>
                </div>

                <!-- 3 Tombol Navigasi Cepat -->
                <div class="flex flex-wrap items-center gap-1.5">
                    <a href="{{ route('laporanmasuk', $stats['pendingCount'] > 0 ? ['status' => 'Menunggu'] : []) }}"
                       wire:navigate
                       class="inline-flex items-center gap-1 rounded-lg border-2 border-neutral-900 bg-amber-400 px-3 py-1.5 text-xs font-black uppercase tracking-wide text-neutral-900 shadow-[2px_2px_0_#171717] hover:bg-amber-500 transition-all">
                        <span>Laporan Masuk</span>
                        @if ($stats['pendingCount'] > 0)
                            <span class="rounded bg-neutral-900 px-1.5 font-mono text-[10px] text-white">{{ $stats['pendingCount'] }}</span>
                        @endif
                    </a>

                    <a href="{{ route('pemetaanwilayah') }}"
                       wire:navigate
                       class="inline-flex items-center gap-1 rounded-lg border-2 border-neutral-900 bg-indigo-600 px-3 py-1.5 text-xs font-black uppercase tracking-wide text-white shadow-[2px_2px_0_#171717] hover:bg-indigo-700 transition-all">
                        <span>Pemetaan</span>
                        <span class="rounded bg-white/20 px-1.5 font-mono text-[10px]">{{ $stats['geofenceCount'] }}</span>
                    </a>

                    <a href="{{ route('rekapitulasi') }}"
                       wire:navigate
                       class="inline-flex items-center rounded-lg border-2 border-neutral-900 bg-emerald-600 px-3 py-1.5 text-xs font-black uppercase tracking-wide text-white shadow-[2px_2px_0_#171717] hover:bg-emerald-700 transition-all">
                        Rekap &amp; SPK
                    </a>
                </div>
            </div>

            <!-- Strip Statistik Mini Interaktif (1 Baris Padat — Klik untuk Filter Peta) -->
            <div class="grid grid-cols-3 sm:grid-cols-6 gap-2 pt-2 border-t border-neutral-100 dark:border-neutral-700/70 text-xs">
                <button type="button"
                        @click="setQuickStatus('Semua')"
                        :class="!hasActiveFilter ? 'ring-2 ring-neutral-900 dark:ring-neutral-400' : 'hover:border-neutral-400'"
                        class="text-left rounded-lg border border-neutral-200 bg-neutral-50 px-2.5 py-2 transition-all cursor-pointer dark:border-neutral-700 dark:bg-neutral-900">
                    <span class="block text-[10px] font-bold uppercase text-neutral-500">Total</span>
                    <strong class="font-mono text-base font-black text-neutral-900 dark:text-white">{{ $stats['totalLaporan'] }}</strong>
                </button>

                <button type="button"
                        @click="setQuickStatus('Menunggu')"
                        :class="activeStatus === 'Menunggu' ? 'ring-2 ring-amber-600' : 'hover:border-amber-400'"
                        class="text-left rounded-lg border border-amber-200 bg-amber-50/70 px-2.5 py-2 transition-all cursor-pointer dark:border-amber-900/60 dark:bg-amber-950/30">
                    <span class="block text-[10px] font-bold uppercase text-amber-800 dark:text-amber-400">Menunggu</span>
                    <strong class="font-mono text-base font-black text-amber-900 dark:text-amber-300">{{ $stats['pendingCount'] }}</strong>
                </button>

                <button type="button"
                        @click="toggleQuickEmergency()"
                        :class="activeSeverity === 'darurat' ? 'ring-2 ring-red-600' : 'hover:border-red-400'"
                        class="text-left rounded-lg border border-red-200 bg-red-50/70 px-2.5 py-2 transition-all cursor-pointer dark:border-red-900/60 dark:bg-red-950/30">
                    <span class="block text-[10px] font-bold uppercase text-red-700 dark:text-red-400">Darurat Aktif</span>
                    <strong class="font-mono text-base font-black text-red-800 dark:text-red-300">{{ $stats['daruratAktifCount'] }}</strong>
                </button>

                <button type="button"
                        @click="setQuickStatus('Voting')"
                        :class="activeStatus === 'Voting' ? 'ring-2 ring-blue-600' : 'hover:border-blue-400'"
                        class="text-left rounded-lg border border-blue-200 bg-blue-50/70 px-2.5 py-2 transition-all cursor-pointer dark:border-blue-900/60 dark:bg-blue-950/30">
                    <span class="block text-[10px] font-bold uppercase text-blue-700 dark:text-blue-400">Voting</span>
                    <strong class="font-mono text-base font-black text-blue-800 dark:text-blue-300">{{ $stats['votingCount'] }}</strong>
                </button>

                <button type="button"
                        @click="setQuickStatus('Perbaikan')"
                        :class="activeStatus === 'Perbaikan' ? 'ring-2 ring-indigo-600' : 'hover:border-indigo-400'"
                        class="text-left rounded-lg border border-indigo-200 bg-indigo-50/70 px-2.5 py-2 transition-all cursor-pointer dark:border-indigo-900/60 dark:bg-indigo-950/30">
                    <span class="block text-[10px] font-bold uppercase text-indigo-700 dark:text-indigo-400">Perbaikan</span>
                    <strong class="font-mono text-base font-black text-indigo-800 dark:text-indigo-300">{{ $stats['perbaikanCount'] }}</strong>
                </button>

                <button type="button"
                        @click="setQuickStatus('Selesai')"
                        :class="activeStatus === 'Selesai' ? 'ring-2 ring-emerald-600' : 'hover:border-emerald-400'"
                        class="text-left rounded-lg border border-emerald-200 bg-emerald-50/70 px-2.5 py-2 transition-all cursor-pointer dark:border-emerald-900/60 dark:bg-emerald-950/30">
                    <span class="block text-[10px] font-bold uppercase text-emerald-700 dark:text-emerald-400">Selesai</span>
                    <div class="flex items-baseline gap-1">
                        <strong class="font-mono text-base font-black text-emerald-800 dark:text-emerald-300">{{ $stats['selesaiCount'] }}</strong>
                        <span class="font-mono text-[10px] font-bold text-emerald-700/80 dark:text-emerald-400/80">({{ $stats['rasioSelesaiFormatted'] }})</span>
                    </div>
                </button>
            </div>
        </div>

        <!-- Banner Peringatan Ringkas (Hanya Muncul Bila Ada Laporan Darurat Belum Triage) -->
        @if ($stats['daruratPendingCount'] > 0)
            <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border-2 border-red-600 bg-red-50 px-4 py-2.5 text-xs shadow-[3px_3px_0_#fca5a5] dark:border-red-700 dark:bg-red-950/40 dark:shadow-none">
                <div class="flex items-center gap-2 font-bold text-red-800 dark:text-red-200">
                    <span class="inline-flex h-2 w-2 rounded-full bg-red-600 animate-ping"></span>
                    <span>
                        <strong>{{ $stats['daruratPendingCount'] }}</strong> laporan berdampak <strong>Darurat</strong> menunggu keputusan triage moderasi.
                    </span>
                </div>
                <a href="{{ route('laporanmasuk', ['status' => 'Menunggu']) }}"
                   wire:navigate
                   class="rounded-md border border-neutral-900 bg-red-600 px-2.5 py-1 text-[11px] font-black uppercase text-white hover:bg-red-700">
                    Triage Sekarang &rarr;
                </a>
            </div>
        @endif

        <!-- ================= 2. WORKSPACE UTAMA (PETA RINGKAS + PANEL OPERASIONAL BERTAB) ================= -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">

            <!-- KOLOM KIRI (7/12): PETA MONITORING SPASIAL MINIMALIS -->
            <div class="lg:col-span-7 rounded-xl border-2 border-neutral-300 bg-white p-4 shadow-[3px_3px_0_#d4d4d8] dark:border-neutral-700 dark:bg-neutral-800 dark:shadow-none space-y-3">
                <!-- Bar Cari + Dampak + Fokus -->
                <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center text-xs">
                    <div class="sm:col-span-6">
                        <input type="text"
                               x-model="searchQuery"
                               @input="renderMarkers(false)"
                               placeholder="Cari kode, judul, gedung/lokasi..."
                               class="w-full rounded-lg border border-neutral-300 bg-neutral-50 px-3 py-1.5 font-medium text-neutral-900 focus:border-neutral-900 focus:bg-white focus:outline-none dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100" />
                    </div>

                    <div class="sm:col-span-3">
                        <select x-model="activeSeverity"
                                @change="renderMarkers(true)"
                                class="w-full rounded-lg border border-neutral-300 bg-neutral-50 px-2.5 py-1.5 font-semibold text-neutral-900 focus:border-neutral-900 focus:bg-white focus:outline-none dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100">
                            <option value="Semua">Semua Dampak</option>
                            <option value="darurat">Darurat</option>
                            <option value="sedang">Sedang</option>
                            <option value="ringan">Ringan</option>
                        </select>
                    </div>

                    <div class="sm:col-span-3 flex items-center justify-end gap-1.5">
                        <button type="button"
                                @click="fitMapBounds()"
                                class="flex-1 sm:flex-none rounded-lg border border-neutral-300 bg-white px-2.5 py-1.5 font-bold text-neutral-700 hover:border-neutral-900 hover:bg-neutral-50 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-200 cursor-pointer">
                            Fokus Peta
                        </button>
                        <button type="button"
                                x-show="hasActiveFilter"
                                x-cloak
                                @click="resetFilters(true)"
                                class="rounded-lg border border-neutral-300 bg-neutral-100 px-2.5 py-1.5 font-bold text-neutral-700 hover:bg-neutral-200 dark:border-neutral-600 dark:bg-neutral-700 dark:text-neutral-200 cursor-pointer">
                            Reset
                        </button>
                    </div>
                </div>

                <!-- Filter Pills Status & Legenda Terpadu (Tanpa Box Legenda Duplikat) -->
                <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-neutral-100 dark:border-neutral-700/70">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button type="button"
                                @click="activeStatus = 'Semua'; renderMarkers(true)"
                                :class="activeStatus === 'Semua'
                                    ? 'border-neutral-900 bg-neutral-900 text-white dark:border-indigo-500 dark:bg-indigo-600'
                                    : 'border-neutral-300 bg-white text-neutral-600 hover:border-neutral-900 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300'"
                                class="inline-flex items-center gap-1 rounded-md border px-2.5 py-1 text-[11px] font-bold transition-colors cursor-pointer">
                            <span>Semua</span>
                            <span class="font-mono text-[10px] opacity-75" x-text="reports.length"></span>
                        </button>

                        <button type="button"
                                @click="setQuickStatus('Menunggu')"
                                :class="activeStatus === 'Menunggu'
                                    ? 'border-neutral-900 bg-neutral-900 text-white dark:border-indigo-500 dark:bg-indigo-600'
                                    : 'border-neutral-300 bg-white text-neutral-600 hover:border-neutral-900 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300'"
                                class="inline-flex items-center gap-1.5 rounded-md border px-2.5 py-1 text-[11px] font-bold transition-colors cursor-pointer">
                            <span class="h-2 w-2 rounded-full bg-amber-400"></span>
                            <span>Menunggu</span>
                            <span class="font-mono text-[10px] opacity-75" x-text="countStatus('Menunggu')"></span>
                        </button>

                        <button type="button"
                                @click="setQuickStatus('Voting')"
                                :class="activeStatus === 'Voting'
                                    ? 'border-neutral-900 bg-neutral-900 text-white dark:border-indigo-500 dark:bg-indigo-600'
                                    : 'border-neutral-300 bg-white text-neutral-600 hover:border-neutral-900 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300'"
                                class="inline-flex items-center gap-1.5 rounded-md border px-2.5 py-1 text-[11px] font-bold transition-colors cursor-pointer">
                            <span class="h-2 w-2 rounded-full bg-blue-600"></span>
                            <span>Voting</span>
                            <span class="font-mono text-[10px] opacity-75" x-text="countStatus('Voting')"></span>
                        </button>

                        <button type="button"
                                @click="setQuickStatus('Perbaikan')"
                                :class="activeStatus === 'Perbaikan'
                                    ? 'border-neutral-900 bg-neutral-900 text-white dark:border-indigo-500 dark:bg-indigo-600'
                                    : 'border-neutral-300 bg-white text-neutral-600 hover:border-neutral-900 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300'"
                                class="inline-flex items-center gap-1.5 rounded-md border px-2.5 py-1 text-[11px] font-bold transition-colors cursor-pointer">
                            <span class="h-2 w-2 rounded-full bg-indigo-600"></span>
                            <span>Perbaikan</span>
                            <span class="font-mono text-[10px] opacity-75" x-text="countStatus('Perbaikan')"></span>
                        </button>

                        <button type="button"
                                @click="setQuickStatus('Selesai')"
                                :class="activeStatus === 'Selesai'
                                    ? 'border-neutral-900 bg-neutral-900 text-white dark:border-indigo-500 dark:bg-indigo-600'
                                    : 'border-neutral-300 bg-white text-neutral-600 hover:border-neutral-900 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300'"
                                class="inline-flex items-center gap-1.5 rounded-md border px-2.5 py-1 text-[11px] font-bold transition-colors cursor-pointer">
                            <span class="h-2 w-2 rounded-full bg-emerald-600"></span>
                            <span>Selesai</span>
                            <span class="font-mono text-[10px] opacity-75" x-text="countStatus('Selesai')"></span>
                        </button>

                        <button type="button"
                                @click="setQuickStatus('Ditolak')"
                                :class="activeStatus === 'Ditolak'
                                    ? 'border-neutral-900 bg-neutral-900 text-white dark:border-indigo-500 dark:bg-indigo-600'
                                    : 'border-neutral-300 bg-white text-neutral-600 hover:border-neutral-900 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300'"
                                class="inline-flex items-center gap-1.5 rounded-md border px-2.5 py-1 text-[11px] font-bold transition-colors cursor-pointer">
                            <span class="h-2 w-2 rounded-full bg-red-600"></span>
                            <span>Ditolak</span>
                            <span class="font-mono text-[10px] opacity-75" x-text="countStatus('Ditolak')"></span>
                        </button>
                    </div>

                    <template x-if="activeRegion !== 'Semua'">
                        <button type="button"
                                @click="activeRegion = 'Semua'; renderMarkers(true)"
                                class="inline-flex items-center gap-1 rounded-md border border-indigo-300 bg-indigo-50 px-2 py-0.5 text-[11px] font-bold text-indigo-700 hover:bg-indigo-100 dark:border-indigo-700 dark:bg-indigo-950/50 dark:text-indigo-300 cursor-pointer">
                            <span x-text="activeRegion"></span>
                            <span>✕</span>
                        </button>
                    </template>
                </div>

                <!-- Canvas Peta Leaflet -->
                <div id="dashboard-map"
                     wire:ignore
                     class="h-[340px] sm:h-[420px] w-full rounded-lg border border-neutral-200 dark:border-neutral-700 relative z-0"></div>

                <!-- Bar Info Bawah Peta Ringkas -->
                <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-neutral-500 dark:text-neutral-400">
                    <span>
                        Menampilkan <strong class="font-mono text-neutral-900 dark:text-white" x-text="filteredReports.length"></strong> dari
                        <strong class="font-mono text-neutral-900 dark:text-white" x-text="reports.length"></strong> laporan
                    </span>
                    <span>
                        Aset Spasial: <strong class="font-mono text-neutral-800 dark:text-neutral-200">{{ $stats['geofenceCount'] }}</strong> Poligon &bull;
                        <strong class="font-mono text-neutral-800 dark:text-neutral-200">{{ $stats['gedungCount'] }}</strong> Gedung
                    </span>
                </div>
            </div>

            <!-- KOLOM KANAN (5/12): PANEL OPERASIONAL BERTAB MINIMALIS -->
            <div class="lg:col-span-5 rounded-xl border-2 border-neutral-300 bg-white p-4 shadow-[3px_3px_0_#d4d4d8] dark:border-neutral-700 dark:bg-neutral-800 dark:shadow-none space-y-3">
                <!-- Tab Pills Mode Panel -->
                <div class="flex flex-wrap items-center justify-between gap-2 pb-2.5 border-b border-neutral-100 dark:border-neutral-700/70">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button type="button"
                                @click="activePanel = 'antrian'"
                                :class="activePanel === 'antrian'
                                    ? 'border-neutral-900 bg-neutral-900 text-white dark:border-indigo-500 dark:bg-indigo-600'
                                    : 'border-neutral-300 bg-white text-neutral-600 hover:border-neutral-900 hover:text-neutral-900 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300'"
                                class="inline-flex items-center gap-1.5 rounded-md border px-3 py-1 text-[11px] font-bold transition-colors cursor-pointer">
                            <span>Antrian Laporan</span>
                            <span class="font-mono text-[10px] opacity-75" x-text="actionableReports.length"></span>
                        </button>

                        <button type="button"
                                @click="activePanel = 'wilayah'"
                                :class="activePanel === 'wilayah'
                                    ? 'border-neutral-900 bg-neutral-900 text-white dark:border-indigo-500 dark:bg-indigo-600'
                                    : 'border-neutral-300 bg-white text-neutral-600 hover:border-neutral-900 hover:text-neutral-900 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300'"
                                class="inline-flex items-center gap-1.5 rounded-md border px-3 py-1 text-[11px] font-bold transition-colors cursor-pointer">
                            <span>Wilayah &amp; Progres</span>
                            <span class="font-mono text-[10px] opacity-75" x-text="regions.length"></span>
                        </button>

                        <button type="button"
                                @click="activePanel = 'aktivitas'"
                                :class="activePanel === 'aktivitas'
                                    ? 'border-neutral-900 bg-neutral-900 text-white dark:border-indigo-500 dark:bg-indigo-600'
                                    : 'border-neutral-300 bg-white text-neutral-600 hover:border-neutral-900 hover:text-neutral-900 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300'"
                                class="inline-flex items-center gap-1.5 rounded-md border px-3 py-1 text-[11px] font-bold transition-colors cursor-pointer">
                            <span>Log Aktivitas</span>
                            <span class="font-mono text-[10px] opacity-75" x-text="logs.length"></span>
                        </button>
                    </div>
                </div>

                <!-- TAB 1: ANTRIAN PRIORITAS / LAPORAN TERBARU -->
                <div x-show="activePanel === 'antrian'" class="space-y-2.5">
                    <div class="flex items-center justify-between gap-2 text-[11px]">
                        <div class="inline-flex rounded-lg border border-neutral-300 bg-neutral-100 p-0.5 font-bold dark:border-neutral-700 dark:bg-neutral-900">
                            <button type="button"
                                    @click="queueMode = 'tindakan'"
                                    :class="queueMode === 'tindakan' ? 'bg-neutral-900 text-white dark:bg-indigo-600' : 'text-neutral-600 dark:text-neutral-400'"
                                    class="rounded-md px-2.5 py-1 transition-colors cursor-pointer">
                                Perlu Tindak (<span x-text="actionableReports.length"></span>)
                            </button>
                            <button type="button"
                                    @click="queueMode = 'terbaru'"
                                    :class="queueMode === 'terbaru' ? 'bg-neutral-900 text-white dark:bg-indigo-600' : 'text-neutral-600 dark:text-neutral-400'"
                                    class="rounded-md px-2.5 py-1 transition-colors cursor-pointer">
                                Terbaru (<span x-text="filteredReports.length"></span>)
                            </button>
                        </div>

                        <a href="{{ route('laporanmasuk') }}"
                           wire:navigate
                           class="font-bold text-indigo-600 hover:underline dark:text-indigo-400">
                            Buka Semua &rarr;
                        </a>
                    </div>

                    <div class="max-h-[420px] overflow-y-auto space-y-2 pr-0.5">
                        <template x-if="displayedQueue.length === 0">
                            <div class="rounded-lg border-2 border-dashed border-neutral-200 bg-neutral-50/60 p-6 text-center text-xs font-semibold text-neutral-500 dark:border-neutral-700 dark:bg-neutral-900/50 dark:text-neutral-400">
                                <span x-text="queueMode === 'tindakan' ? 'Semua laporan darurat & moderasi awal telah tertangani.' : 'Tidak ada laporan pada filter saat ini.'"></span>
                            </div>
                        </template>

                        <template x-for="item in displayedQueue" :key="item.id">
                            <div :class="focusedReportId === item.id
                                    ? 'border-neutral-900 bg-white dark:border-indigo-500 dark:bg-neutral-900'
                                    : 'border-neutral-200 bg-neutral-50/70 hover:border-neutral-900 dark:border-neutral-700 dark:bg-neutral-900/70 dark:hover:border-neutral-500'"
                                 class="flex flex-col justify-between rounded-lg border p-3 text-xs gap-2 transition-colors">
                                <div class="space-y-1">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="min-w-0">
                                            <span class="font-mono font-black text-neutral-900 dark:text-white" x-text="item.kode_laporan"></span>
                                            <span class="ml-1.5 text-[10px] font-semibold text-neutral-400" x-text="item.waktu_relatif"></span>
                                        </div>
                                        <div class="flex items-center gap-1 shrink-0">
                                            <span class="rounded border px-1.5 py-0.5 text-[10px] font-extrabold uppercase"
                                                  :class="severityBadgeClass(item.severity_key)"
                                                  x-text="item.severity_label"></span>
                                            <span class="rounded border px-1.5 py-0.5 text-[10px] font-bold"
                                                  :class="statusBadgeClass(item.status)"
                                                  x-text="item.status"></span>
                                        </div>
                                    </div>

                                    <div class="font-bold text-neutral-900 dark:text-neutral-100 line-clamp-1"
                                         :title="item.judul"
                                         x-text="item.judul"></div>

                                    <div class="flex flex-wrap items-center gap-1.5 text-[11px] text-neutral-500 dark:text-neutral-400">
                                        <span class="truncate max-w-[220px]" :title="item.lokasi" x-text="item.lokasi"></span>
                                        <span>&bull;</span>
                                        <span class="truncate" x-text="item.subkategori && item.subkategori !== '-' ? `${item.kategori} • ${item.subkategori}` : item.kategori"></span>
                                    </div>
                                </div>

                                <div class="flex items-center justify-between gap-1.5 pt-2 border-t border-neutral-200/70 dark:border-neutral-700/70">
                                    <div class="flex items-center gap-1">
                                        <button type="button"
                                                @click="focusReportOnMap(item)"
                                                :disabled="!item.has_coords"
                                                class="rounded border border-neutral-300 bg-white px-2 py-1 text-[10px] font-bold text-neutral-700 hover:border-neutral-900 hover:text-neutral-900 disabled:opacity-40 disabled:cursor-not-allowed dark:border-neutral-600 dark:bg-neutral-800 dark:text-neutral-300 cursor-pointer">
                                            Fokus Peta
                                        </button>
                                        <button type="button"
                                                @click="openDetail(item)"
                                                class="rounded border border-neutral-300 bg-white px-2 py-1 text-[10px] font-bold text-neutral-700 hover:border-neutral-900 hover:text-neutral-900 dark:border-neutral-600 dark:bg-neutral-800 dark:text-neutral-300 cursor-pointer">
                                            Detail
                                        </button>
                                    </div>

                                    <a :href="item.manage_url"
                                       wire:navigate
                                       class="rounded border border-neutral-900 bg-neutral-900 px-2.5 py-1 text-[10px] font-bold text-white hover:bg-neutral-800 dark:border-indigo-500 dark:bg-indigo-600 dark:hover:bg-indigo-500">
                                        Kelola &rarr;
                                    </a>
                                </div>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- TAB 2: WILAYAH & PROGRES PENANGANAN -->
                <div x-show="activePanel === 'wilayah'" x-cloak class="space-y-3 text-xs">
                    <!-- Bar Progres Penyelesaian -->
                    <div class="rounded-lg border border-neutral-200 bg-neutral-50 p-3 dark:border-neutral-700 dark:bg-neutral-900 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-[11px] font-bold uppercase text-neutral-500">Rasio Penyelesaian</span>
                            <div class="flex items-center gap-2">
                                @if ($stats['spkAktifCount'] > 0)
                                    <span class="rounded border border-indigo-200 bg-indigo-50 px-1.5 py-0.5 font-mono text-[10px] font-bold text-indigo-700 dark:border-indigo-800 dark:bg-indigo-950/50 dark:text-indigo-300">
                                        {{ $stats['spkAktifCount'] }} SPK
                                    </span>
                                @endif
                                <strong class="font-mono text-sm font-black text-emerald-700 dark:text-emerald-400">
                                    {{ $stats['rasioSelesaiFormatted'] }}
                                </strong>
                            </div>
                        </div>

                        <div class="flex h-2 w-full overflow-hidden rounded-full bg-neutral-200 dark:bg-neutral-700">
                            <div class="bg-emerald-500 transition-all" :style="'width: ' + progressPercent(stats.selesaiCount) + '%'" title="Selesai"></div>
                            <div class="bg-indigo-500 transition-all" :style="'width: ' + progressPercent(stats.perbaikanCount) + '%'" title="Perbaikan"></div>
                            <div class="bg-blue-500 transition-all" :style="'width: ' + progressPercent(stats.votingCount) + '%'" title="Voting"></div>
                            <div class="bg-amber-400 transition-all" :style="'width: ' + progressPercent(stats.pendingCount) + '%'" title="Menunggu"></div>
                            <div class="bg-red-400 transition-all" :style="'width: ' + progressPercent(stats.ditolakCount) + '%'" title="Ditolak"></div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-1.5 text-[10px] font-semibold text-neutral-500 dark:text-neutral-400">
                            <span>Selesai: <strong class="font-mono text-emerald-700 dark:text-emerald-400">{{ $stats['selesaiCount'] }}</strong></span>
                            <span>Perbaikan: <strong class="font-mono text-indigo-700 dark:text-indigo-400">{{ $stats['perbaikanCount'] }}</strong></span>
                            <span>Voting: <strong class="font-mono text-blue-700 dark:text-blue-400">{{ $stats['votingCount'] }}</strong></span>
                            <span>Menunggu: <strong class="font-mono text-amber-700 dark:text-amber-400">{{ $stats['pendingCount'] }}</strong></span>
                            <span>Ditolak: <strong class="font-mono text-red-700 dark:text-red-400">{{ $stats['ditolakCount'] }}</strong></span>
                        </div>
                    </div>

                    <!-- Tabel Ringkas Sebaran per Wilayah (Klik Baris untuk Filter Peta) -->
                    <div class="max-h-[245px] overflow-y-auto rounded-lg border border-neutral-200 dark:border-neutral-700">
                        <table class="w-full border-collapse text-left text-xs">
                            <thead class="sticky top-0 z-10">
                                <tr class="border-b-2 border-neutral-900 bg-neutral-100 text-[10px] font-black uppercase tracking-wider text-neutral-800 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-200">
                                    <th class="px-2.5 py-2">Wilayah / Zona</th>
                                    <th class="px-2 py-2 text-right">Aktif</th>
                                    <th class="px-2 py-2 text-right">Darurat</th>
                                    <th class="px-2 py-2 text-right">Selesai</th>
                                    <th class="px-2.5 py-2 text-right">%</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-200 dark:divide-neutral-700">
                                <template x-if="regions.length === 0">
                                    <tr>
                                        <td colspan="5" class="px-3 py-5 text-center font-semibold text-neutral-500">Belum ada data laporan wilayah.</td>
                                    </tr>
                                </template>
                                <template x-for="row in regions" :key="row.wilayah">
                                    <tr @click="toggleRegionFilter(row.wilayah)"
                                        :class="activeRegion === row.wilayah ? 'bg-indigo-50/90 dark:bg-indigo-950/40' : 'hover:bg-neutral-50 dark:hover:bg-neutral-700/40'"
                                        class="cursor-pointer transition-colors"
                                        title="Klik untuk memfilter peta ke wilayah ini">
                                        <td class="px-2.5 py-2 font-bold text-neutral-900 dark:text-neutral-100 truncate max-w-[160px]" x-text="row.wilayah"></td>
                                        <td class="px-2 py-2 text-right font-mono font-bold text-amber-700 dark:text-amber-300" x-text="row.aktif"></td>
                                        <td class="px-2 py-2 text-right font-mono font-bold"
                                            :class="row.darurat > 0 ? 'text-red-600 dark:text-red-400' : 'text-neutral-400'"
                                            x-text="row.darurat"></td>
                                        <td class="px-2 py-2 text-right font-mono font-semibold text-emerald-700 dark:text-emerald-300" x-text="row.selesai"></td>
                                        <td class="px-2.5 py-2 text-right font-mono font-black text-neutral-900 dark:text-white" x-text="row.rasio_selesai_formatted"></td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>

                    <!-- Ringkasan Infrastruktur Scope -->
                    <div class="grid grid-cols-3 gap-2">
                        <div class="rounded-lg border border-neutral-200 bg-neutral-50 px-2.5 py-2 dark:border-neutral-700 dark:bg-neutral-900">
                            <span class="block text-[10px] font-bold uppercase text-neutral-500">Poligon</span>
                            <strong class="font-mono text-sm font-black text-neutral-900 dark:text-white">{{ $stats['geofenceCount'] }}</strong>
                        </div>
                        <div class="rounded-lg border border-neutral-200 bg-neutral-50 px-2.5 py-2 dark:border-neutral-700 dark:bg-neutral-900">
                            <span class="block text-[10px] font-bold uppercase text-neutral-500">Gedung</span>
                            <strong class="font-mono text-sm font-black text-neutral-900 dark:text-white">{{ $stats['gedungCount'] }}</strong>
                        </div>
                        <div class="rounded-lg border border-neutral-200 bg-neutral-50 px-2.5 py-2 dark:border-neutral-700 dark:bg-neutral-900">
                            <span class="block text-[10px] font-bold uppercase text-neutral-500">Admin</span>
                            <strong class="font-mono text-sm font-black text-neutral-900 dark:text-white">{{ $stats['totalAdmin'] }}</strong>
                        </div>
                    </div>
                </div>

                <!-- TAB 3: LOG AKTIVITAS ADMIN RINGKAS -->
                <div x-show="activePanel === 'aktivitas'" x-cloak class="space-y-2.5 text-xs">
                    <input type="text"
                           x-model="searchLog"
                           placeholder="Cari admin, aksi, atau kategori log..."
                           class="w-full rounded-lg border border-neutral-300 bg-neutral-50 px-3 py-1.5 font-medium text-neutral-900 focus:border-neutral-900 focus:bg-white focus:outline-none dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100" />

                    <div class="max-h-[395px] overflow-y-auto divide-y divide-neutral-200/80 pr-0.5 dark:divide-neutral-700/70">
                        <template x-if="filteredLogs.length === 0">
                            <div class="py-8 text-center font-semibold text-neutral-400">
                                Belum ada log aktivitas yang cocok.
                            </div>
                        </template>

                        <template x-for="log in filteredLogs" :key="log.id">
                            <div class="py-2.5 space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-1.5 min-w-0">
                                        <span class="rounded border px-1.5 py-0.5 text-[9px] font-extrabold uppercase shrink-0"
                                              :class="log.katClass"
                                              x-text="log.kategori_raw"></span>
                                        <span class="font-bold text-neutral-900 dark:text-neutral-100 truncate" x-text="log.user"></span>
                                    </div>
                                    <span class="font-mono text-[10px] text-neutral-400 shrink-0" x-text="log.waktu"></span>
                                </div>
                                <p class="text-[11px] text-neutral-600 dark:text-neutral-400 leading-snug" x-text="log.aksi"></p>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>

        <!-- ================= 3. MODAL DETAIL RINGKAS (SERAGAM DENGAN REKAPITULASI) ================= -->
        <div x-show="detailModalOpen"
             x-transition.opacity
             x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div @click.away="closeDetail()"
                 class="w-full max-w-lg max-h-[88vh] overflow-y-auto rounded-xl border-2 border-neutral-900 bg-white p-5 shadow-[6px_6px_0_#171717] dark:border-neutral-600 dark:bg-neutral-800 space-y-3.5 text-xs">

                <div class="flex items-start justify-between gap-2 pb-2.5 border-b border-neutral-200 dark:border-neutral-700">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="font-mono text-xs font-black text-indigo-600 dark:text-indigo-400" x-text="selectedItem?.kode_laporan"></span>
                            <span class="rounded border px-1.5 py-0.5 text-[10px] font-extrabold uppercase"
                                  :class="severityBadgeClass(selectedItem?.severity_key)"
                                  x-text="selectedItem?.severity_label"></span>
                            <span class="rounded border px-1.5 py-0.5 text-[10px] font-bold"
                                  :class="statusBadgeClass(selectedItem?.status)"
                                  x-text="selectedItem?.status"></span>
                        </div>
                        <h3 class="mt-1 text-sm font-black text-neutral-900 dark:text-white leading-snug" x-text="selectedItem?.judul"></h3>
                    </div>
                    <button type="button"
                            @click="closeDetail()"
                            class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-md text-xs font-bold text-neutral-500 hover:bg-neutral-100 hover:text-neutral-900 dark:hover:bg-neutral-700 cursor-pointer">
                        ✕
                    </button>
                </div>

                <template x-if="selectedItem">
                    <div class="space-y-3">
                        <div class="grid grid-cols-2 gap-2.5 rounded-lg border border-neutral-200 bg-neutral-50 p-3 dark:border-neutral-700 dark:bg-neutral-900">
                            <div>
                                <span class="text-[10px] font-bold uppercase text-neutral-400 block">Prioritas Dampak</span>
                                <strong class="text-neutral-900 dark:text-white" x-text="selectedItem.severity_label"></strong>
                                <span class="block text-[10px] text-neutral-500"
                                      x-text="selectedItem.is_severity_verified ? ('Terverifikasi Admin (Awal: ' + selectedItem.initial_severity_label + ')') : 'Penilaian Pelapor'"></span>
                            </div>
                            <div>
                                <span class="text-[10px] font-bold uppercase text-neutral-400 block">Waktu Lapor</span>
                                <strong class="text-neutral-900 dark:text-white" x-text="selectedItem.tanggal_lapor"></strong>
                                <span class="block text-[10px] text-neutral-500" x-text="selectedItem.waktu_relatif"></span>
                            </div>
                            <div>
                                <span class="text-[10px] font-bold uppercase text-neutral-400 block">Lokasi &amp; Wilayah</span>
                                <strong class="text-neutral-900 dark:text-white" x-text="selectedItem.lokasi"></strong>
                                <span class="block text-[10px] text-neutral-500" x-text="selectedItem.wilayah"></span>
                            </div>
                            <div>
                                <span class="text-[10px] font-bold uppercase text-neutral-400 block">Kategori &amp; Objek</span>
                                <strong class="text-neutral-900 dark:text-white" x-text="selectedItem.kategori"></strong>
                                <span class="block text-[10px] text-neutral-500" x-text="selectedItem.subkategori"></span>
                            </div>
                            <div>
                                <span class="text-[10px] font-bold uppercase text-neutral-400 block">Nomor SPK</span>
                                <strong class="font-mono text-indigo-700 dark:text-indigo-300" x-text="selectedItem.nomor_spk || '-'"></strong>
                            </div>
                            <div>
                                <span class="text-[10px] font-bold uppercase text-neutral-400 block">Koordinat</span>
                                <strong class="font-mono text-[11px] text-neutral-900 dark:text-white"
                                        x-text="selectedItem.has_coords ? (Number(selectedItem.lat).toFixed(5) + ', ' + Number(selectedItem.lng).toFixed(5)) : 'Tidak tersedia'"></strong>
                            </div>
                        </div>

                        <template x-if="selectedItem.catatan_pelapor">
                            <div class="rounded-lg border border-neutral-200 px-3 py-2 dark:border-neutral-700">
                                <span class="text-[10px] font-bold uppercase text-neutral-400 block">Catatan Pelapor</span>
                                <p class="mt-0.5 text-neutral-800 dark:text-neutral-200 whitespace-pre-line" x-text="selectedItem.catatan_pelapor"></p>
                            </div>
                        </template>

                        <template x-if="selectedItem.catatan_moderasi || selectedItem.catatan_teknisi">
                            <div class="rounded-lg border border-neutral-200 px-3 py-2 space-y-1 dark:border-neutral-700">
                                <span class="text-[10px] font-bold uppercase text-neutral-400 block">Tindak Lanjut Admin / Teknisi</span>
                                <p x-show="selectedItem.catatan_moderasi" class="text-neutral-700 dark:text-neutral-300">
                                    <strong class="text-neutral-900 dark:text-white">Moderasi:</strong>
                                    <span x-text="selectedItem.catatan_moderasi"></span>
                                </p>
                                <p x-show="selectedItem.catatan_teknisi" class="text-neutral-700 dark:text-neutral-300">
                                    <strong class="text-neutral-900 dark:text-white">Teknisi:</strong>
                                    <span x-text="selectedItem.catatan_teknisi"></span>
                                </p>
                            </div>
                        </template>

                        <template x-if="selectedItem.foto_url">
                            <img :src="selectedItem.foto_url"
                                 alt="Foto Bukti Laporan"
                                 class="max-h-48 w-full rounded-lg border border-neutral-200 bg-neutral-50 object-contain dark:border-neutral-700 dark:bg-neutral-900" />
                        </template>

                        <div class="flex flex-wrap items-center justify-between gap-2 pt-2.5 border-t border-neutral-200 dark:border-neutral-700">
                            <button type="button"
                                    x-show="selectedItem.has_coords"
                                    @click="const target = selectedItem; closeDetail(); focusReportOnMap(target)"
                                    class="rounded-lg border border-neutral-300 bg-white px-3 py-1.5 font-bold text-neutral-700 hover:border-neutral-900 hover:bg-neutral-50 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-300 cursor-pointer">
                                Fokus di Peta
                            </button>

                            <div class="flex items-center gap-1.5 ml-auto">
                                <a :href="selectedItem.manage_url"
                                   wire:navigate
                                   class="rounded-lg border-2 border-neutral-900 bg-indigo-600 px-3 py-1.5 font-black uppercase text-white shadow-[2px_2px_0_#171717] hover:bg-indigo-700">
                                    Kelola di Laporan Masuk &rarr;
                                </a>
                                <button type="button"
                                        @click="closeDetail()"
                                        class="rounded-lg border border-neutral-300 bg-white px-3 py-1.5 font-bold text-neutral-700 hover:bg-neutral-100 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-300 cursor-pointer">
                                    Tutup
                                </button>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>

    </div>
</x-layouts::app>
