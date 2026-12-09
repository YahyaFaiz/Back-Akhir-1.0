<x-layouts::app :title="__('Laporan Masuk')">
<!-- ================= LOGIKA ALPINE.JS & LEAFLET ================= -->
<script>
    window.laporanManager = function() {
        return {
            activeTab: {{ \Illuminate\Support\Js::from($activeTab ?? 'Semua') }},
            activeRegion: {{ \Illuminate\Support\Js::from($activeRegion ?? 'Semua Area') }},
            activeSeverity: 'Semua',
            searchQuery: {{ \Illuminate\Support\Js::from($searchQuery ?? '') }},
            currentPage: 1,
            perPage: 10,

            showModerasiModal: false,
            showDetailModal: false,
            selectedReport: null,
            focusedReport: null,
            defaultVotingRadius: 20,

            // State Peta Utama Laporan Masuk (Tanpa Marker Posisi Admin & Tanpa Animasi Radius)
            mainMapInstance: null,
            markerClusterGroup: null,
            reportMarkers: {},
            selectReportHandler: null,

            // State Modal 1 (Moderasi Awal)
            keputusanModerasi: 'publish',
            catatanModerasi: '',
            votingRadius: 20,
            verifiedSeverityInput: 'ringan',
            moderasiMapInstance: null,
            moderasiMarker: null,

            // State Modal 2 (Kelola BMN)
            bmnStatus: 'Voting',
            nomorSPK: '',
            catatanTeknisi: '',

            laporan: {{ \Illuminate\Support\Js::from($reports ?? []) }},

            tag(s) {
                return ({
                    'Menunggu': 'bg-amber-50 text-amber-800 border-amber-300',
                    'Voting': 'bg-blue-50 text-blue-700 border-blue-200',
                    'Perbaikan': 'bg-indigo-50 text-indigo-700 border-indigo-200',
                    'Selesai': 'bg-emerald-50 text-emerald-700 border-emerald-200',
                    'Ditolak': 'bg-red-50 text-red-700 border-red-200'
                })[s] || 'bg-neutral-50 text-neutral-800 border-neutral-300';
            },

            normalizeSeverity(level) {
                const v = String(level || 'ringan').toLowerCase().trim();
                return ['ringan', 'sedang', 'darurat'].includes(v) ? v : 'ringan';
            },

            getEffectiveSeverity(report) {
                if (!report) return 'ringan';
                return this.normalizeSeverity(report.effectiveSeverityLevel || report.verifiedSeverityLevel || report.severityLevel || 'ringan');
            },

            getInitialSeverity(report) {
                if (!report) return 'ringan';
                return this.normalizeSeverity(report.severityLevel || 'ringan');
            },

            severityBadgeClass(level) {
                const norm = this.normalizeSeverity(level);
                return ({
                    'ringan': 'bg-emerald-50 text-emerald-800 border-emerald-300 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-500/40',
                    'sedang': 'bg-amber-50 text-amber-900 border-amber-300 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-500/40',
                    'darurat': 'bg-red-50 text-red-800 border-red-300 dark:bg-red-950/60 dark:text-red-300 dark:border-red-500/50'
                })[norm];
            },

            severityIcon(level) {
                const norm = this.normalizeSeverity(level);
                return ({
                    'ringan': '',
                    'sedang': '',
                    'darurat': ''
                })[norm];
            },

            severityText(level) {
                const norm = this.normalizeSeverity(level);
                return ({
                    'ringan': 'Ringan',
                    'sedang': 'Sedang',
                    'darurat': 'Darurat'
                })[norm];
            },

            severitySubtitle(level) {
                const norm = this.normalizeSeverity(level);
                return ({
                    'ringan': 'Masih Bisa Dipakai',
                    'sedang': 'Mengganggu Aktivitas / Tidak Berfungsi',
                    'darurat': 'Membahayakan Keselamatan'
                })[norm];
            },

            countEmergencyPending() {
                return this.laporan.filter(l => l.status === 'Menunggu' && this.getEffectiveSeverity(l) === 'darurat').length;
            },

            countSeverity(level) {
                return this.laporan.filter(l => this.getEffectiveSeverity(l) === level).length;
            },

            init() {
                this.$nextTick(() => {
                    this.initMainMap();
                });
            },

            countStatus(st) {
                return this.laporan.filter(l => l.status === st).length;
            },

            getReportRadius(report) {
                return (report && Number(report.votingRadius) > 0)
                    ? Number(report.votingRadius)
                    : this.defaultVotingRadius;
            },

            applyFilter() {
                this.currentPage = 1;
                if (this.focusedReport && !this.filteredLaporan.some(r => r.id === this.focusedReport.id)) {
                    this.focusedReport = null;
                }
                this.$nextTick(() => {
                    this.renderReportMarkers(true);
                });
            },

            get filteredLaporan() {
                return this.laporan.filter(l => {
                    const matchTab = this.activeTab === 'Semua' || l.status === this.activeTab;

                    let matchRegion = true;
                    if (this.activeRegion !== 'Semua Area') {
                        matchRegion = l.statusGeofence === this.activeRegion;
                    }

                    let matchSeverity = true;
                    if (this.activeSeverity !== 'Semua') {
                        matchSeverity = this.getEffectiveSeverity(l) === this.activeSeverity;
                    }

                    const q = (this.searchQuery || '').toLowerCase().trim();
                    const matchQuery = !q ||
                        (l.judul && l.judul.toLowerCase().includes(q)) ||
                        (l.lokasiFisik && l.lokasiFisik.toLowerCase().includes(q)) ||
                        (l.emailPelapor && l.emailPelapor.toLowerCase().includes(q));

                    return matchTab && matchRegion && matchSeverity && matchQuery;
                });
            },

            get paginatedLaporan() {
                const start = (this.currentPage - 1) * this.perPage;
                return this.filteredLaporan.slice(start, start + this.perPage);
            },

            get maxPage() {
                return Math.ceil(this.filteredLaporan.length / this.perPage) || 1;
            },

            get startData() {
                return this.filteredLaporan.length === 0 ? 0 : (this.currentPage - 1) * this.perPage + 1;
            },

            get endData() {
                return Math.min(this.currentPage * this.perPage, this.filteredLaporan.length);
            },

            // --- PETA UTAMA LAPORAN MASUK (GAYA VALIDASI TANPA MARKER POSISI ADMIN) ---
            getMarkerIconState(report) {
                const isSelected = Boolean(this.focusedReport && this.focusedReport.id === report.id);
                return `${report.status || 'Menunggu'}_${isSelected ? 1 : 0}`;
            },

            createReportIcon(report, forceHighlight = false) {
                const isSelected = forceHighlight || (this.focusedReport && this.focusedReport.id === report.id);
                const status = report ? (report.status || 'Menunggu') : 'Menunggu';

                let bgClass = 'bg-emerald-600 text-white';
                let statusBadge = '✓';

                if (status === 'Menunggu') {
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

                const ringClass = isSelected ? 'ring-4 ring-amber-300 scale-110' : '';

                return L.divIcon({
                    className: 'validasi-report-marker-wrapper',
                    html: `
                        <div class="relative flex flex-col items-center group ${ringClass} transition-transform">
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

            buildPopupHtml(report) {
                const radius = this.getReportRadius(report);
                const statusTagClass = this.tag(report.status);
                const radiusBadge = `<span class="inline-block px-2 py-0.5 text-[10px] font-bold uppercase bg-sky-100 text-sky-800 border border-sky-400 rounded">Radius Voting: ${radius}m</span>`;

                const imgHtml = report.fotoUrl
                    ? `<img src="${report.fotoUrl}" alt="${report.judul}" loading="lazy" decoding="async" class="w-full h-24 object-cover rounded border border-neutral-900 mb-2 bg-neutral-100">`
                    : '';

                const actionLabel = report.status === 'Menunggu' ? 'Tinjau & Moderasi' : 'Kelola Detail Laporan';
                const effSev = this.getEffectiveSeverity(report);
                const initSev = this.getInitialSeverity(report);
                const sevColor = effSev === 'darurat'
                    ? 'bg-red-100 text-red-800 border-red-400'
                    : (effSev === 'sedang' ? 'bg-amber-100 text-amber-900 border-amber-400' : 'bg-emerald-100 text-emerald-800 border-emerald-400');
                const sevSource = report.isSeverityVerified
                    ? `Verifikasi Admin${report.verifiedSeverityLevel !== initSev ? ' (Awal: ' + this.severityText(initSev) + ')' : ''}`
                    : 'Penilaian Awal Pelapor';
                const severityBadgeHtml = `<div class="mb-1.5 flex flex-wrap items-center gap-1"><span class="inline-block px-2 py-0.5 text-[10px] font-black uppercase border rounded ${sevColor}">${this.severityIcon(effSev)} Dampak: ${this.severityText(effSev)}</span><span class="text-[9px] font-bold text-neutral-500">(${sevSource})</span></div>`;

                return `
                    <div class="w-60 font-sans text-neutral-900 p-0.5">
                        <div class="flex items-center justify-between gap-1 mb-1">
                            <span class="text-[10px] font-black uppercase px-1.5 py-0.5 bg-neutral-900 text-white rounded">${report.kode || ('#' + report.id)}</span>
                            <span class="text-[10px] font-bold uppercase px-1.5 py-0.5 border rounded ${statusTagClass}">${report.status}</span>
                        </div>
                        ${imgHtml}
                        <p class="font-black text-xs leading-snug mb-1">${report.judul}</p>
                        ${severityBadgeHtml}
                        <p class="text-[11px] font-bold text-neutral-600 mb-0.5">Kategori: <span class="text-neutral-900">${report.kategori || '-'}</span></p>
                        <p class="text-[11px] text-neutral-600 mb-1.5">Lokasi: ${report.lokasiFisik || '-'}</p>
                        <div class="flex items-center gap-2 text-[11px] font-bold mb-2">
                            <span class="px-1.5 py-0.5 bg-emerald-50 text-emerald-800 border border-emerald-300 rounded">Setuju: ${report.setujuCount ?? report.voting ?? 0}</span>
                            <span class="px-1.5 py-0.5 bg-red-50 text-red-800 border border-red-300 rounded">Tidak: ${report.tidakCount ?? 0}</span>
                        </div>
                        <div class="mb-2">${radiusBadge}</div>
                        <button type="button" onclick="window.dispatchEvent(new CustomEvent('laporanmasuk-select-report', { detail: ${report.id} }))"
                            class="w-full py-1.5 px-2 text-[11px] font-black uppercase tracking-wide rounded border-2 border-neutral-900 bg-black text-white">
                            ${actionLabel}
                        </button>
                    </div>
                `;
            },

            createClusterIcon(cluster) {
                const children = cluster.getAllChildMarkers ? cluster.getAllChildMarkers() : [];
                const count = cluster.getChildCount ? cluster.getChildCount() : children.length;
                const pendingCount = children.filter(m => m._reportData && m._reportData.status === 'Menunggu').length;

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

            initMainMap() {
                const mapEl = document.getElementById('laporan-masuk-map');
                if (!mapEl || typeof L === 'undefined') return;

                let center = [-0.0562, 109.3445];
                if (this.laporan.length > 0 && this.laporan[0].lat && this.laporan[0].lng) {
                    center = [Number(this.laporan[0].lat), Number(this.laporan[0].lng)];
                }

                if (this.mainMapInstance) {
                    try {
                        this.mainMapInstance.remove();
                    } catch (e) {}
                    this.mainMapInstance = null;
                }
                if (mapEl._leaflet_id) {
                    mapEl._leaflet_id = null;
                    mapEl.innerHTML = '';
                }

                this.reportMarkers = {};
                this.markerClusterGroup = null;

                this.mainMapInstance = L.map('laporan-masuk-map', {
                    zoomControl: true,
                    attributionControl: false,
                    minZoom: 13,
                    maxZoom: 24
                }).setView(center, 16);

                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    attribution: '&copy; OpenStreetMap contributors',
                    maxZoom: 24,
                    maxNativeZoom: 19
                }).addTo(this.mainMapInstance);

                if (typeof L.markerClusterGroup === 'function') {
                    this.markerClusterGroup = L.markerClusterGroup({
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

                    this.markerClusterGroup.on('clusterclick', (e) => {
                        const cluster = e.layer;
                        const bounds = cluster.getBounds();
                        const isSameSpot = bounds.getSouthWest().distanceTo(bounds.getNorthEast()) < 8;

                        if (isSameSpot || this.mainMapInstance.getZoom() >= 18) {
                            cluster.spiderfy();
                        } else {
                            this.mainMapInstance.fitBounds(bounds, { padding: [45, 45], maxZoom: 18 });
                        }
                    });

                    this.mainMapInstance.addLayer(this.markerClusterGroup);
                }

                this.renderReportMarkers(true);

                if (this.selectReportHandler) {
                    window.removeEventListener('laporanmasuk-select-report', this.selectReportHandler);
                }
                this.selectReportHandler = (e) => {
                    const found = this.laporan.find(r => Number(r.id) === Number(e.detail));
                    if (found) {
                        if (found.status === 'Menunggu') {
                            this.openModerasiModal(found);
                        } else {
                            this.openDetailModal(found);
                        }
                    }
                };
                window.addEventListener('laporanmasuk-select-report', this.selectReportHandler);

                setTimeout(() => {
                    if (this.mainMapInstance) {
                        this.mainMapInstance.invalidateSize();
                    }
                }, 250);
            },

            renderReportMarkers(fitInitialBounds = false) {
                if (!this.mainMapInstance || typeof L === 'undefined') return;

                const targetLayer = this.markerClusterGroup || this.mainMapInstance;
                const activeIds = new Set();
                const bounds = [];

                this.filteredLaporan.forEach(report => {
                    if (!report || !report.lat || !report.lng) return;

                    activeIds.add(String(report.id));
                    const latLng = [Number(report.lat), Number(report.lng)];
                    bounds.push(latLng);
                    const nextState = this.getMarkerIconState(report);

                    if (this.reportMarkers[report.id]) {
                        const existingMarker = this.reportMarkers[report.id];
                        existingMarker._reportData = report;
                        existingMarker.setLatLng(latLng);
                        if (existingMarker._lastIconState !== nextState) {
                            existingMarker.setIcon(this.createReportIcon(report));
                            existingMarker._lastIconState = nextState;
                        }
                        if (existingMarker.isPopupOpen()) {
                            existingMarker.setPopupContent(this.buildPopupHtml(report));
                        }
                    } else {
                        const marker = L.marker(latLng, {
                            icon: this.createReportIcon(report),
                            pmIgnore: true
                        }).bindPopup(() => this.buildPopupHtml(report));

                        marker._reportData = report;
                        marker._lastIconState = nextState;

                        marker.on('click', () => {
                            if (!this.focusedReport || this.focusedReport.id !== report.id) {
                                this.focusedReport = report;
                                this.renderReportMarkers(false);
                            }
                        });

                        targetLayer.addLayer(marker);
                        this.reportMarkers[report.id] = marker;
                    }
                });

                Object.keys(this.reportMarkers).forEach(id => {
                    if (!activeIds.has(String(id))) {
                        targetLayer.removeLayer(this.reportMarkers[id]);
                        delete this.reportMarkers[id];
                    }
                });

                if (this.markerClusterGroup && typeof this.markerClusterGroup.refreshClusters === 'function') {
                    this.markerClusterGroup.refreshClusters();
                }

                if (fitInitialBounds && bounds.length > 0) {
                    this.mainMapInstance.fitBounds(bounds, { padding: [35, 35], maxZoom: 17 });
                }
            },

            focusReportOnMap(report) {
                if (!report) return;
                this.focusedReport = report;
                this.renderReportMarkers(false);
                const mapEl = document.getElementById('laporan-masuk-map');
                if (mapEl) {
                    mapEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }
                const marker = this.reportMarkers[report.id];
                if (this.markerClusterGroup && marker && typeof this.markerClusterGroup.zoomToShowLayer === 'function') {
                    this.markerClusterGroup.zoomToShowLayer(marker, () => {
                        marker.openPopup();
                    });
                } else if (this.mainMapInstance && report.lat && report.lng) {
                    this.mainMapInstance.setView([Number(report.lat), Number(report.lng)], 18, { animate: true });
                    if (marker) {
                        marker.openPopup();
                    }
                }
            },

            fitAllMarkers() {
                if (!this.mainMapInstance) return;
                const bounds = [];
                this.filteredLaporan.forEach(r => {
                    if (r && r.lat && r.lng) {
                        bounds.push([Number(r.lat), Number(r.lng)]);
                    }
                });
                if (bounds.length > 0) {
                    this.mainMapInstance.fitBounds(bounds, { padding: [35, 35], maxZoom: 17 });
                }
            },

            // --- MODAL 1: MODERASI AWAL ---
            openModerasiModal(item) {
                this.selectedReport = item;
                this.keputusanModerasi = 'publish';
                this.catatanModerasi = '';
                this.votingRadius = item.votingRadius || 20;
                this.verifiedSeverityInput = this.getEffectiveSeverity(item);
                this.showModerasiModal = true;

                this.$nextTick(() => {
                    setTimeout(() => {
                        this.initModerasiMap();
                    }, 80);
                });
            },

            closeModerasiModal() {
                this.showModerasiModal = false;
            },

            initModerasiMap() {
                const mapEl = document.getElementById('modal-moderasi-map');
                if (!mapEl || typeof L === 'undefined' || !this.selectedReport) return;

                const coords = [Number(this.selectedReport.lat), Number(this.selectedReport.lng)];

                if (this.moderasiMapInstance && this.moderasiMapInstance.getContainer() !== mapEl) {
                    try {
                        this.moderasiMapInstance.remove();
                    } catch (e) {}
                    this.moderasiMapInstance = null;
                    this.moderasiMarker = null;
                }

                if (!this.moderasiMapInstance) {
                    if (mapEl._leaflet_id) {
                        mapEl._leaflet_id = null;
                        mapEl.innerHTML = '';
                    }
                    this.moderasiMapInstance = L.map('modal-moderasi-map', {
                        zoomControl: true,
                        attributionControl: false,
                        minZoom: 13,
                        maxZoom: 24
                    }).setView(coords, 17);

                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        maxZoom: 24,
                        maxNativeZoom: 19
                    }).addTo(this.moderasiMapInstance);

                    this.moderasiMarker = L.marker(coords, {
                        icon: this.createReportIcon(this.selectedReport, true),
                        pmIgnore: true
                    }).addTo(this.moderasiMapInstance);
                } else {
                    this.moderasiMapInstance.setView(coords, 17);
                    if (this.moderasiMarker) {
                        this.moderasiMarker.setLatLng(coords);
                        this.moderasiMarker.setIcon(this.createReportIcon(this.selectedReport, true));
                    } else {
                        this.moderasiMarker = L.marker(coords, {
                            icon: this.createReportIcon(this.selectedReport, true),
                            pmIgnore: true
                        }).addTo(this.moderasiMapInstance);
                    }
                }

                this.moderasiMarker.bindPopup(`<b>${this.selectedReport.judul}</b><br>Geotag Kamera Pelapor`).openPopup();

                setTimeout(() => {
                    if (this.moderasiMapInstance) this.moderasiMapInstance.invalidateSize();
                }, 200);
            },

            async eksekusiModerasi(keputusan) {
                if (!this.selectedReport) return;

                try {
                    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                    const payload = {
                        keputusan: keputusan,
                        catatan: this.catatanModerasi,
                        verified_severity_level: this.verifiedSeverityInput
                    };

                    if (keputusan === 'publish') {
                        payload.voting_radius = this.votingRadius;
                    }

                    const response = await fetch(`/laporanmasuk/${this.selectedReport.id}/moderate`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify(payload)
                    });

                    const data = await response.json();
                    if (!response.ok) {
                        this.showNotification(data.message || 'Gagal memproses moderasi.', 'error');
                        return;
                    }

                    const idx = this.laporan.findIndex(l => l.id === this.selectedReport.id);
                    if (idx !== -1) {
                        this.laporan[idx] = data.report;
                    }
                    if (this.focusedReport && this.focusedReport.id === this.selectedReport.id) {
                        this.focusedReport = data.report;
                    }
                    this.$nextTick(() => {
                        this.renderReportMarkers(false);
                    });

                    this.showNotification(data.message, keputusan === 'reject' ? 'error' : 'success');
                    this.closeModerasiModal();
                } catch (error) {
                    console.error(error);
                    this.showNotification('Terjadi kesalahan jaringan.', 'error');
                }
            },

            // --- MODAL 2: KELOLA STATUS BMN ---
            openDetailModal(item) {
                this.selectedReport = item;
                this.bmnStatus = item.status;
                this.nomorSPK = item.nomorSPK || '';
                this.catatanTeknisi = item.catatanTeknisi || '';
                this.verifiedSeverityInput = this.getEffectiveSeverity(item);
                this.showDetailModal = true;
            },

            closeDetailModal() {
                this.showDetailModal = false;
            },

            async simpanPerubahanBMN() {
                if (!this.selectedReport) return;

                try {
                    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                    const response = await fetch(`/laporanmasuk/${this.selectedReport.id}/bmn`, {
                        method: 'PUT',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify({
                            status: this.bmnStatus,
                            nomor_spk: this.nomorSPK,
                            catatan_teknisi: this.catatanTeknisi,
                            verified_severity_level: this.verifiedSeverityInput
                        })
                    });

                    const data = await response.json();
                    if (!response.ok) {
                        this.showNotification(data.message || 'Gagal memperbarui status BMN.', 'error');
                        return;
                    }

                    const idx = this.laporan.findIndex(l => l.id === this.selectedReport.id);
                    if (idx !== -1) {
                        this.laporan[idx] = data.report;
                    }
                    if (this.focusedReport && this.focusedReport.id === this.selectedReport.id) {
                        this.focusedReport = data.report;
                    }
                    this.$nextTick(() => {
                        this.renderReportMarkers(false);
                    });

                    this.showNotification(data.message, 'success');
                    this.closeDetailModal();
                } catch (error) {
                    console.error(error);
                    this.showNotification('Terjadi kesalahan jaringan.', 'error');
                }
            },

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
            },

            refreshData() {
                window.location.reload();
            },

            printRekap() {
                window.print();
            }
        };
    };
</script>

<div class="flex h-full w-full flex-1 flex-col gap-6 rounded-xl" x-data="laporanManager()">
    <style>
        [x-cloak] {
            display: none !important;
        }
    </style>

    <!-- ================= 1. HEADER & BARIS AKSI UTAMA ================= -->
    <div class="rounded-xl border-2 border-neutral-300 bg-white p-5 shadow-[4px_4px_0_#d4d4d8] dark:border-neutral-700 dark:bg-neutral-800 dark:shadow-none">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div class="space-y-1">
                <h1 class="text-xl sm:text-2xl font-black uppercase tracking-tight text-neutral-900 dark:text-neutral-100">DASHBOARD ADMIN / LAPORAN MASUK</h1>
                <p class="text-xs font-medium text-neutral-600 dark:text-neutral-400">Moderasi awal foto & koordinat spasial sebelum
                    dipublikasikan ke daftar voting publik.</p>
            </div>

            <!-- Tombol Aksi Cetak & Refresh -->
            <div class="flex flex-wrap items-center gap-2.5">
                <button @click="refreshData()"
                    class="inline-flex items-center gap-1.5 rounded-lg border-2 border-neutral-900 bg-white px-3.5 py-2 text-xs font-black uppercase tracking-wider text-neutral-900 shadow-[3px_3px_0_#171717] hover:bg-neutral-100 hover:translate-x-[1px] hover:translate-y-[1px] hover:shadow-[2px_2px_0_#171717] dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100 dark:shadow-none transition-all">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"
                        stroke="currentColor" class="size-4">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                    </svg>
                    Refresh Data
                </button>
                <button @click="printRekap()"
                    class="inline-flex items-center gap-1.5 rounded-lg border-2 border-neutral-900 bg-indigo-600 px-4 py-2 text-xs font-black uppercase tracking-wider text-white shadow-[3px_3px_0_#171717] hover:bg-indigo-700 hover:translate-x-[1px] hover:translate-y-[1px] hover:shadow-[2px_2px_0_#171717] transition-all">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"
                        stroke="currentColor" class="size-4">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0 1 10.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0 .229 2.523a1.125 1.125 0 0 1-1.12 1.227H7.231a1.125 1.125 0 0 1-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0 0 21 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.08 48.08 0 0 0-3.413-.387M3 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.08 48.08 0 0 1 3.413-.387m0 0A48.58 48.58 0 0 1 12 6.75c1.38 0 2.744.058 4.087.171m-8.174 0a3.75 3.75 0 0 0-3.75 3.75v3.75" />
                    </svg>
                    Cetak Rekap
                </button>
            </div>
        </div>
    </div>

    <!-- ================= 2. RINGKASAN WIDGET CARD (5 WIDGET MOCKUP) ================= -->
    <div class="grid grid-cols-2 gap-4 md:grid-cols-5">
        <!-- 1. Total Masuk -->
        <div
            class="flex flex-col justify-between rounded-xl border-2 border-neutral-300 bg-white p-4 shadow-[3px_3px_0_#d4d4d8] dark:border-neutral-700 dark:bg-neutral-800 dark:shadow-none">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-neutral-400">TOTAL MASUK</span>
            <div class="mt-2 text-2xl font-bold text-neutral-900 dark:text-neutral-100"
                x-text="laporan.length + ' Laporan'"></div>
            <span class="text-[10px] text-neutral-400">(Semua data)</span>
        </div>

        <!-- 2. Pending Moderasi -->
        <div
            class="flex flex-col justify-between rounded-xl border-2 border-amber-300 bg-amber-50/70 p-4 shadow-[3px_3px_0_#fcd34d] dark:border-amber-900/60 dark:bg-amber-950/20 dark:shadow-none">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-amber-600 dark:text-amber-400">
                PENDING MODERASI</span>
            <div class="mt-2 text-2xl font-bold text-amber-700 dark:text-amber-300"
                x-text="countStatus('Menunggu') + ' Perlu Cek'"></div>
            <span class="text-[10px] text-amber-600/80 dark:text-amber-400/80">(Butuh Approval)</span>
        </div>

        <!-- 3. Layak Voting (20m) -->
        <div
            class="flex flex-col justify-between rounded-xl border-2 border-blue-300 bg-blue-50/70 p-4 shadow-[3px_3px_0_#93c5fd] dark:border-blue-900/60 dark:bg-blue-950/20 dark:shadow-none">
            <span class="text-[11px] font-semibold uppercase tracking-wider text-blue-600 dark:text-blue-400">LAYAK
                VOTING (20m)</span>
            <div class="mt-2 text-2xl font-bold text-blue-700 dark:text-blue-300"
                x-text="countStatus('Voting') + ' Laporan'"></div>
            <span class="text-[10px] text-blue-600/80 dark:text-blue-400/80">(Aktif di Publik)</span>
        </div>

        <!-- 4. Dalam Perbaikan -->
        <div
            class="flex flex-col justify-between rounded-xl border-2 border-indigo-300 bg-indigo-50/70 p-4 shadow-[3px_3px_0_#a5b4fc] dark:border-indigo-900/60 dark:bg-indigo-950/20 dark:shadow-none">
            <span
                class="text-[11px] font-semibold uppercase tracking-wider text-indigo-600 dark:text-indigo-400">DALAM
                PERBAIKAN</span>
            <div class="mt-2 text-2xl font-bold text-indigo-700 dark:text-indigo-300"
                x-text="countStatus('Perbaikan') + ' Laporan'"></div>
            <span class="text-[10px] text-indigo-600/80 dark:text-indigo-400/80">(SPK Perbaikan BMN)</span>
        </div>

        <!-- 5. Selesai -->
        <div
            class="flex flex-col justify-between rounded-xl border-2 border-emerald-300 bg-emerald-50/70 p-4 shadow-[3px_3px_0_#6ee7b7] dark:border-emerald-900/60 dark:bg-emerald-950/20 dark:shadow-none">
            <span
                class="text-[11px] font-semibold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">SELESAI</span>
            <div class="mt-2 text-2xl font-bold text-emerald-700 dark:text-emerald-300"
                x-text="countStatus('Selesai') + ' Laporan'"></div>
            <span class="text-[10px] text-emerald-600/80 dark:text-emerald-400/80">(Selesai Fisik)</span>
        </div>
    </div>

    <!-- ================= 2B. PETA LEAFLET LAPORAN MASUK & LEGENDA SIMBOL MARKER ================= -->
    <div class="space-y-3">
        <!-- MAP LEAFLET CONTAINER -->
        <div class="rounded-md overflow-hidden border-2 border-neutral-900 shadow-[6px_6px_0_#9ca3af] relative z-0 bg-neutral-200" style="height: 380px;" id="laporan-masuk-map" wire:ignore></div>

        <!-- LEGENDA SIMBOL MARKER LAPORAN -->
        <div class="flex flex-wrap items-center justify-between gap-3 px-3.5 py-2.5 bg-neutral-50 border-2 border-neutral-300 rounded-md text-xs font-bold text-neutral-700">
            <div class="flex flex-wrap items-center gap-4">
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-4 h-4 rounded-sm bg-neutral-900 text-white border border-neutral-900 text-[9px] font-mono font-black inline-flex items-center justify-center">2+</span>
                    <span>Cluster Titik Sama / Beda Lantai (Klik untuk Mekarkan)</span>
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-3.5 h-3.5 rounded-sm bg-amber-500 border border-neutral-900 inline-block"></span>
                    <span>Menunggu Moderasi</span>
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-3.5 h-3.5 rounded-sm bg-emerald-600 border border-neutral-900 inline-block"></span>
                    <span>Layak Voting / Selesai</span>
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-3.5 h-3.5 rounded-sm bg-indigo-600 border border-neutral-900 inline-block"></span>
                    <span>Dalam Perbaikan</span>
                </span>
                <span class="inline-flex items-center gap-1.5">
                    <span class="w-3.5 h-3.5 rounded-sm bg-red-600 border border-neutral-900 inline-block"></span>
                    <span>Ditolak</span>
                </span>
            </div>
            <span class="text-[11px] text-neutral-500">Klik marker / cluster pada peta untuk melihat detail laporan</span>
        </div>
    </div>

    <!-- ================= 3. TABEL UTAMA LAPORAN MASUK ================= -->
    <div
        class="flex flex-col rounded-xl border-2 border-neutral-300 bg-white p-6 shadow-[3px_3px_0_#d4d4d8] dark:border-neutral-700 dark:bg-neutral-800 dark:shadow-none flex-1">

        <!-- PANEL FILTER: STATUS & PENCARIAN -->
        <div class="flex flex-col gap-4 mb-6 pb-4 border-b border-neutral-100 dark:border-neutral-700/60">
            
            <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4">
                <!-- Tab Filter Status (Sesuai Wireframe Mockup) -->
                <div class="flex flex-wrap items-center gap-1.5 bg-neutral-100 p-1 rounded-xl dark:bg-neutral-900/60 w-full xl:w-auto">
                    <button @click="activeTab = 'Semua'; applyFilter()"
                        :class="activeTab === 'Semua' ?
                            'bg-white text-neutral-900 shadow-sm dark:bg-neutral-800 dark:text-neutral-100' :
                            'text-neutral-500 hover:text-neutral-800 dark:text-neutral-400 dark:hover:text-neutral-200'"
                        class="rounded-lg px-3 py-1.5 text-xs font-bold transition-all whitespace-nowrap">Semua</button>

                    <button @click="activeTab = 'Menunggu'; applyFilter()"
                        :class="activeTab === 'Menunggu' ?
                            'bg-white text-neutral-900 shadow-sm dark:bg-neutral-800 dark:text-neutral-100' :
                            'text-neutral-500 hover:text-neutral-800 dark:text-neutral-400 dark:hover:text-neutral-200'"
                        class="rounded-lg px-3 py-1.5 text-xs font-bold transition-all whitespace-nowrap">
                        Menunggu Approval (<span x-text="countStatus('Menunggu')"></span>)
                    </button>

                    <button @click="activeTab = 'Voting'; applyFilter()"
                        :class="activeTab === 'Voting' ?
                            'bg-white text-neutral-900 shadow-sm dark:bg-neutral-800 dark:text-neutral-100' :
                            'text-neutral-500 hover:text-neutral-800 dark:text-neutral-400 dark:hover:text-neutral-200'"
                        class="rounded-lg px-3 py-1.5 text-xs font-bold transition-all whitespace-nowrap">
                        Voting (<span x-text="countStatus('Voting')"></span>)
                    </button>

                    <button @click="activeTab = 'Perbaikan'; applyFilter()"
                        :class="activeTab === 'Perbaikan' ?
                            'bg-white text-neutral-900 shadow-sm dark:bg-neutral-800 dark:text-neutral-100' :
                            'text-neutral-500 hover:text-neutral-800 dark:text-neutral-400 dark:hover:text-neutral-200'"
                        class="rounded-lg px-3 py-1.5 text-xs font-bold transition-all whitespace-nowrap">
                        Perbaikan (<span x-text="countStatus('Perbaikan')"></span>)
                    </button>

                    <button @click="activeTab = 'Ditolak'; applyFilter()"
                        :class="activeTab === 'Ditolak' ?
                            'bg-white text-neutral-900 shadow-sm dark:bg-neutral-800 dark:text-neutral-100' :
                            'text-neutral-500 hover:text-neutral-800 dark:text-neutral-400 dark:hover:text-neutral-200'"
                        class="rounded-lg px-3 py-1.5 text-xs font-bold transition-all whitespace-nowrap">
                        Ditolak
                    </button>
                    <button @click="activeTab = 'Selesai'; applyFilter()"
                        :class="activeTab === 'Selesai' ?
                            'bg-white text-neutral-900 shadow-sm dark:bg-neutral-800 dark:text-neutral-100' :
                            'text-neutral-500 hover:text-neutral-800 dark:text-neutral-400 dark:hover:text-neutral-200'"
                        class="rounded-lg px-3 py-1.5 text-xs font-bold transition-all whitespace-nowrap">
                        Selesai
                    </button>

                </div>

                <div class="flex flex-col sm:flex-row items-center gap-3 w-full xl:w-auto">
                    <!-- Filter Tingkat Dampak Dropdown -->
                    <div class="relative w-full sm:w-52">
                        <select x-model="activeSeverity" @change="applyFilter()"
                            aria-label="Filter Tingkat Dampak"
                            class="w-full rounded-xl border border-neutral-200 bg-white py-2 px-3.5 text-xs font-bold text-neutral-700 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200">
                            <option value="Semua">Semua Tingkat Dampak</option>
                            <option value="darurat">Darurat (Membahayakan)</option>
                            <option value="sedang">Sedang (Mengganggu)</option>
                            <option value="ringan">Ringan (Masih Dipakai)</option>
                        </select>
                    </div>

                    <!-- Filter Wilayah / Area Dropdown -->
                    <div class="relative w-full sm:w-64">
                        <select x-model="activeRegion" @change="applyFilter()"
                            class="w-full rounded-xl border border-neutral-200 bg-white py-2 px-4 text-xs font-bold text-neutral-700 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200">
                            <option value="Semua Area">Semua Area UNTAN</option>
                            @if(isset($fakultas) && count($fakultas) > 0)
                                <optgroup label="Fakultas">
                                    @foreach($fakultas as $f)
                                        <option value="{{ $f->nama }}">{{ $f->nama }}</option>
                                    @endforeach
                                </optgroup>
                            @endif
                            @if(isset($prodis) && count($prodis) > 0)
                                <optgroup label="Program Studi">
                                    @foreach($prodis as $p)
                                        <option value="{{ $p->nama }}">{{ $p->nama }}</option>
                                    @endforeach
                                </optgroup>
                            @endif
                        </select>
                    </div>

                    <!-- Input Cari Laporan -->
                    <div class="relative w-full sm:w-64">
                        <input type="text" x-model="searchQuery" @input="applyFilter()" @keydown.enter="applyFilter()"
                            placeholder="Cari Laporan..."
                            class="w-full rounded-xl border border-neutral-200 bg-white py-2 px-4 text-xs text-neutral-900 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-100" />
                    </div>
                </div>
            </div>
        </div>

        <!-- Banner Prioritas Triage jika terdapat laporan berstatus Menunggu dengan tingkat dampak Darurat -->
        <div x-show="countEmergencyPending() > 0" x-cloak
            class="mb-4 rounded-xl border border-red-300 bg-red-50/80 px-4 py-3 text-xs text-red-900 dark:border-red-500/40 dark:bg-red-950/30 dark:text-red-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
            <div class="flex items-start sm:items-center gap-2.5">
                <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-md bg-red-600 text-white font-black text-xs"></span>
                <div>
                    <span class="font-bold">Prioritas Pemeriksaan Triage:</span>
                    <span>Terdapat <strong x-text="countEmergencyPending()"></strong> laporan berstatus <strong>Menunggu</strong> yang ditandai <strong>Darurat (Membahayakan Keselamatan)</strong>. Periksa laporan tersebut untuk menentukan apakah layak diterbitkan ke voting publik atau dipertimbangkan untuk Bypass ke Perbaikan BMN.</span>
                </div>
            </div>
            <button type="button" @click="activeTab = 'Menunggu'; activeSeverity = 'darurat'; applyFilter()"
                class="shrink-0 rounded-lg bg-red-600 px-3 py-1.5 text-[11px] font-bold text-white hover:bg-red-500 transition">
                Filter Darurat Menunggu
            </button>
        </div>

        <!-- Tabel Konten Laporan Sesuai Kolom Wireframe -->
        <div class="overflow-x-auto flex-1">
            <table class="w-full text-left text-sm text-neutral-600 dark:text-neutral-400">
                <thead
                    class="bg-neutral-50 text-xs uppercase text-neutral-700 dark:bg-neutral-700/50 dark:text-neutral-300">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-semibold">FOTO & JUDUL</th>
                        <th scope="col" class="px-4 py-3 font-semibold">KATEGORI</th>
                        <th scope="col" class="px-4 py-3 font-semibold">TINGKAT DAMPAK</th>
                        <th scope="col" class="px-4 py-3 font-semibold">LOKASI & GEOTAG</th>
                        <th scope="col" class="px-4 py-3 font-semibold">PELAPOR</th>
                        <th scope="col" class="px-4 py-3 font-semibold text-center">VOTING</th>
                        <th scope="col" class="px-4 py-3 font-semibold">STATUS</th>
                        <th scope="col" class="px-4 py-3 text-right font-semibold">AKSI</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200 dark:divide-neutral-700">
                    <template x-for="item in paginatedLaporan" :key="item.id">
                        <tr class="hover:bg-neutral-50 dark:hover:bg-neutral-700/30 transition-colors"
                            :class="item.status === 'Menunggu' && getEffectiveSeverity(item) === 'darurat' ? 'bg-red-50/30 dark:bg-red-950/15' : ''">
                            <!-- Foto & Judul -->
                            <td class="px-4 py-4">
                                <div class="flex items-center gap-3">
                                    <div
                                        class="h-12 w-12 flex-shrink-0 overflow-hidden rounded-lg bg-neutral-100 border border-neutral-200 dark:border-neutral-700">
                                        <img :src="item.fotoUrl" :alt="item.judul"
                                            class="h-full w-full object-cover" />
                                    </div>
                                    <div>
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="font-bold text-neutral-900 dark:text-neutral-100"
                                                x-text="item.judul"></span>
                                            <template x-if="getEffectiveSeverity(item) === 'darurat'">
                                                <span class="inline-flex items-center gap-1 rounded bg-red-600 px-1.5 py-0.5 text-[10px] font-black uppercase text-white" title="Laporan Darurat — Membahayakan Keselamatan">
                                                    PRIORITAS
                                                </span>
                                            </template>
                                        </div>
                                        <div class="text-[11px] text-neutral-400" x-text="item.subJudul"></div>
                                    </div>
                                </div>
                            </td>

                            <!-- Kategori -->
                            <td class="px-4 py-4">
                                <div class="text-xs font-semibold text-neutral-800 dark:text-neutral-200"
                                    x-text="item.kategori"></div>
                                <div class="text-[11px] text-neutral-400"
                                    x-text="'(' + (item.detailKategori || '-') + ')'"></div>
                            </td>

                            <!-- Tingkat Dampak -->
                            <td class="px-4 py-4">
                                <div class="flex flex-col items-start gap-1">
                                    <span class="inline-flex items-center gap-1 rounded-md border px-2 py-0.5 text-xs font-bold"
                                        :class="severityBadgeClass(getEffectiveSeverity(item))">
                                        <span x-text="severityIcon(getEffectiveSeverity(item))"></span>
                                        <span x-text="severityText(getEffectiveSeverity(item))"></span>
                                    </span>
                                    <template x-if="item.isSeverityVerified">
                                        <div class="text-[10px] leading-tight text-neutral-500 dark:text-neutral-400">
                                            <span class="font-bold text-indigo-600 dark:text-indigo-400">✓ Verifikasi Admin</span>
                                            <template x-if="item.verifiedSeverityLevel !== getInitialSeverity(item)">
                                                <span class="block text-neutral-400"
                                                    x-text="'Awal Pelapor: ' + severityText(getInitialSeverity(item))"></span>
                                            </template>
                                        </div>
                                    </template>
                                    <template x-if="!item.isSeverityVerified">
                                        <span class="text-[10px] font-medium text-neutral-400">Penilaian Awal Pelapor</span>
                                    </template>
                                </div>
                            </td>

                            <!-- Lokasi & Geotag -->
                            <td class="px-4 py-4">
                                <div class="text-xs font-bold text-neutral-800 dark:text-neutral-200"
                                    x-text="item.lokasiFisik"></div>
                                <div class="text-[10px] font-mono text-neutral-400"
                                    x-text="'Lat: ' + item.lat + ', Lng: ' + item.lng"></div>
                                <button type="button" @click="focusReportOnMap(item)"
                                    class="mt-1 inline-flex items-center gap-1 text-[11px] font-bold text-sky-700 dark:text-sky-400 hover:underline">
                                    Lihat di Peta
                                </button>
                            </td>

                            <!-- Pelapor -->
                            <td class="px-4 py-4">
                                <div class="text-xs font-medium text-neutral-800 dark:text-neutral-200"
                                    x-text="item.emailPelapor"></div>
                                <div class="text-[11px] text-neutral-400" x-text="item.rolePelapor"></div>
                            </td>

                            <!-- Voting -->
                            <td class="px-4 py-4 text-center">
                                <template x-if="item.status === 'Menunggu'">
                                    <span class="text-xs text-neutral-400">-</span>
                                </template>
                                <template x-if="item.status !== 'Menunggu'">
                                    <span
                                        class="inline-flex items-center gap-1 rounded-full bg-neutral-100 px-2.5 py-1 text-xs font-bold text-neutral-700 dark:bg-neutral-700 dark:text-neutral-200">
                                        <span x-text="item.voting"></span>
                                    </span>
                                </template>
                            </td>

                            <!-- Status Badge -->
                            <td class="px-4 py-4">
                                <span
                                    class="inline-flex items-center rounded-md border px-2 py-1 text-xs font-bold"
                                    :class="{
                                        'bg-amber-50 text-amber-800 border-amber-300 dark:bg-amber-400/10 dark:text-amber-400 dark:border-amber-500/30': item
                                            .status === 'Menunggu',
                                        'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-400/10 dark:text-blue-400 dark:border-blue-500/30': item
                                            .status === 'Voting',
                                        'bg-indigo-50 text-indigo-700 border-indigo-200 dark:bg-indigo-400/10 dark:text-indigo-400 dark:border-indigo-500/30': item
                                            .status === 'Perbaikan',
                                        'bg-red-50 text-red-700 border-red-200 dark:bg-red-400/10 dark:text-red-400 dark:border-red-500/30': item
                                            .status === 'Ditolak',
                                        'bg-emerald-50 text-emerald-700 border-emerald-200 dark:bg-emerald-400/10 dark:text-emerald-400 dark:border-emerald-500/30': item
                                            .status === 'Selesai'
                                    }"
                                    x-text="item.status === 'Menunggu' ? 'Pending (Baru)' : (item.status === 'Voting' ? 'Voting Publik' : (item.status === 'Perbaikan' ? 'Perbaikan BMN' : (item.status === 'Ditolak' ? 'Ditolak' : 'Selesai')))"></span>
                            </td>

                            <!-- Tombol Aksi (Dua Jenis Sesuai Mockup Wireframe) -->
                            <td class="px-4 py-4 text-right">
                                <template x-if="item.status === 'Menunggu'">
                                    <button @click="openModerasiModal(item)"
                                        class="rounded-lg bg-amber-50 px-3 py-1.5 text-xs font-bold text-amber-700 hover:bg-amber-100 dark:bg-amber-950/40 dark:text-amber-300 dark:hover:bg-amber-900/60 transition-colors">
                                        [Tinjau & Cek]
                                    </button>
                                </template>
                                <template x-if="item.status !== 'Menunggu'">
                                    <button @click="openDetailModal(item)"
                                        class="rounded-lg bg-indigo-50 px-3 py-1.5 text-xs font-bold text-indigo-600 hover:bg-indigo-100 dark:bg-indigo-950/40 dark:text-indigo-400 dark:hover:bg-indigo-900/60 transition-colors">
                                        [Detail]
                                    </button>
                                </template>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>

        <!-- FOOTER & PAGINASI -->
        <div
            class="flex flex-col sm:flex-row items-center justify-between gap-4 mt-6 pt-4 border-t border-neutral-100 dark:border-neutral-700/60">
            <p class="text-xs text-neutral-500 dark:text-neutral-400">
                Showing <span class="font-bold text-neutral-800 dark:text-neutral-200" x-text="startData"></span>
                -
                <span class="font-bold text-neutral-800 dark:text-neutral-200" x-text="endData"></span> of
                <span class="font-bold text-neutral-800 dark:text-neutral-200"
                    x-text="filteredLaporan.length"></span> Laporan
            </p>

            <div class="inline-flex gap-1.5">
                <button @click="currentPage--" :disabled="currentPage === 1"
                    class="rounded-lg border border-neutral-200 bg-white px-3 py-1.5 text-xs font-semibold text-neutral-700 hover:bg-neutral-50 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300 disabled:opacity-40">&lt;
                    Prev</button>
                <button @click="currentPage++" :disabled="currentPage >= maxPage"
                    class="rounded-lg border border-neutral-200 bg-white px-3 py-1.5 text-xs font-semibold text-neutral-700 hover:bg-neutral-50 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300 disabled:opacity-40">Next
                    &gt;</button>
            </div>
        </div>
    </div>

    <!-- ================= 4. MODAL POP-UP 1: MODERASI & VERIFIKASI SPASIAL (MODERASI AWAL #101) ================= -->
    <div x-show="showModerasiModal" x-transition.opacity
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4"
        style="display: none;">
        <div @click.away="closeModerasiModal()"
            class="w-full max-w-5xl max-h-[90vh] overflow-y-auto transform rounded-2xl border border-neutral-200 bg-white p-6 shadow-2xl dark:border-neutral-700 dark:bg-neutral-800">

            <!-- Modal Header -->
            <div
                class="flex items-center justify-between border-b border-neutral-100 pb-4 dark:border-neutral-700">
                <div>
                    <h3 class="text-base font-bold text-neutral-900 dark:text-neutral-100"
                        x-text="'MODAL: MODERASI & VERIFIKASI SPASIAL LAPORAN AWAL MASUK (#' + (selectedReport ? selectedReport.id : '') + ')'">
                    </h3>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400">Verifikasi fisik foto kamera &
                        kelayakan batas spasial poligon geofence.</p>
                </div>
                <button @click="closeModerasiModal()"
                    class="rounded-lg p-1.5 text-neutral-400 hover:bg-neutral-100 dark:hover:bg-neutral-700">✕</button>
            </div>

            <template x-if="selectedReport">
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mt-6">

                    <!-- KOLOM KIRI: VERIFIKASI FOTO & KOORDINAT -->
                    <div
                        class="space-y-5 border-r-0 lg:border-r border-neutral-100 dark:border-neutral-700/60 lg:pr-6">
                        <h4
                            class="text-xs font-bold uppercase tracking-wider text-indigo-600 dark:text-indigo-400">
                            [ KOLOM KIRI: VERIFIKASI FOTO & KOORDINAT ]</h4>

                        <!-- 1. Bukti Foto Real-time Kamera -->
                        <div
                            class="rounded-xl border border-neutral-200 bg-neutral-50 p-3 dark:border-neutral-700 dark:bg-neutral-900/50">
                            <span class="block text-xs font-bold text-neutral-800 dark:text-neutral-200 mb-2">1.
                                BUKTI FOTO REAL-TIME KAMERA PELAPOR</span>
                            <div
                                class="h-48 w-full overflow-hidden rounded-lg border border-neutral-200 bg-neutral-200 dark:border-neutral-700 relative">
                                <img :src="selectedReport.fotoUrl" class="h-full w-full object-cover" />
                            </div>
                            <div
                                class="mt-2 inline-flex items-center gap-1.5 text-xs font-bold text-emerald-600 dark:text-emerald-400">
                                <span>✓ Ambil Kamera Langsung (Bukan Galeri)</span>
                            </div>
                        </div>

                        <!-- 2. Geotagging & Poligon Geofence Kampus -->
                        <div
                            class="rounded-xl border border-neutral-200 bg-neutral-50 p-3 dark:border-neutral-700 dark:bg-neutral-900/50">
                            <span class="block text-xs font-bold text-neutral-800 dark:text-neutral-200 mb-2">2.
                                GEOTAGGING & POLIGON GEOFENCE KAMPUS</span>

                            <!-- Container Map Leaflet -->
                            <div id="modal-moderasi-map" wire:ignore
                                class="h-48 w-full rounded-md overflow-hidden border-2 border-neutral-900 shadow-[4px_4px_0_#9ca3af] bg-neutral-200 relative z-0">
                            </div>

                            <div class="mt-3 space-y-1 text-xs">
                                <div class="font-mono text-neutral-600 dark:text-neutral-400"
                                    x-text="'Lat: ' + selectedReport.lat.toFixed(6) + ', Lng: ' + selectedReport.lng.toFixed(6)">
                                </div>
                                <div class="font-bold text-emerald-600 dark:text-emerald-400"
                                    x-text="'Status Geofence: ' + selectedReport.statusGeofence"></div>
                            </div>
                        </div>
                    </div>

                    <!-- KOLOM KANAN: DETAIL & KEPUTUSAN ADMIN -->
                    <div class="space-y-4">
                        <h4
                            class="text-xs font-bold uppercase tracking-wider text-indigo-600 dark:text-indigo-400">
                            [ KOLOM KANAN: DETAIL & KEPUTUSAN ADMIN ]</h4>

                        <!-- Ringkasan Detail Laporan -->
                        <div class="space-y-2 text-xs divide-y divide-neutral-100 dark:divide-neutral-700/60">
                            <div class="flex justify-between py-1">
                                <span class="text-neutral-500">Judul Laporan:</span>
                                <span class="font-bold text-neutral-900 dark:text-neutral-100"
                                    x-text="selectedReport.judul"></span>
                            </div>
                            <div class="flex justify-between py-1">
                                <span class="text-neutral-500">Pelapor:</span>
                                <span class="font-bold text-neutral-900 dark:text-neutral-100"
                                    x-text="selectedReport.namaPelapor + ' (NIM: ' + selectedReport.nimPelapor + ')'"></span>
                            </div>
                            <div class="flex justify-between py-1">
                                <span class="text-neutral-500">Kategori:</span>
                                <span class="font-bold text-neutral-900 dark:text-neutral-100"
                                    x-text="selectedReport.kategori + ' (' + selectedReport.detailKategori + ')'"></span>
                            </div>
                            <div class="flex justify-between py-1">
                                <span class="text-neutral-500">Lokasi Fisik:</span>
                                <span class="font-bold text-neutral-900 dark:text-neutral-100"
                                    x-text="selectedReport.lokasiFisik"></span>
                            </div>
                            <div class="flex justify-between items-center py-1.5">
                                <span class="text-neutral-500">Dampak (Penilaian Pelapor):</span>
                                <span class="inline-flex items-center gap-1 rounded-md border px-2 py-0.5 text-xs font-bold"
                                    :class="severityBadgeClass(getInitialSeverity(selectedReport))">
                                    <span x-text="severityIcon(getInitialSeverity(selectedReport))"></span>
                                    <span x-text="severityText(getInitialSeverity(selectedReport)) + ' — ' + severitySubtitle(getInitialSeverity(selectedReport))"></span>
                                </span>
                            </div>
                        </div>

                        <!-- Peringatan Khusus Triage Laporan Darurat -->
                        <div x-show="getInitialSeverity(selectedReport) === 'darurat' || verifiedSeverityInput === 'darurat'" x-cloak
                            class="rounded-xl border border-red-300 bg-red-50 p-3 text-xs text-red-900 dark:border-red-500/50 dark:bg-red-950/40 dark:text-red-200 space-y-1">
                            <div class="flex items-center gap-1.5 font-bold text-red-800 dark:text-red-300">
                                <span></span>
                                <span>PERINGATAN TINGKAT DAMPAK DARURAT</span>
                            </div>
                            <p class="leading-relaxed">
                                Laporan ini ditandai <strong>Darurat (Membahayakan Keselamatan)</strong>. Periksa bukti foto dengan saksama. Apabila kondisi benar membahayakan keselamatan dan membutuhkan penanganan segera, Anda dapat mempertimbangkan jalur <strong>Langsung Proses Perbaikan (Bypass ke BMN)</strong>. Keputusan akhir tetap berada pada kewenangan Admin.
                            </p>
                        </div>

                        <!-- Verifikasi / Penyesuaian Tingkat Dampak oleh Admin -->
                        <div class="rounded-xl border border-neutral-200 bg-neutral-50 p-3 dark:border-neutral-700 dark:bg-neutral-900/40 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold text-neutral-800 dark:text-neutral-200">Verifikasi Tingkat Dampak (Admin):</span>
                                <span class="text-[10px] font-semibold text-neutral-500">Nilai awal pelapor tetap tersimpan</span>
                            </div>
                            <div class="grid grid-cols-3 gap-2">
                                <button type="button" @click="verifiedSeverityInput = 'ringan'"
                                    :class="verifiedSeverityInput === 'ringan'
                                        ? 'border-2 border-emerald-600 bg-emerald-50 text-emerald-900 font-bold dark:bg-emerald-950/60 dark:text-emerald-200'
                                        : 'border border-neutral-200 bg-white text-neutral-600 hover:bg-neutral-100 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300'"
                                    class="rounded-lg px-2.5 py-2 text-xs text-center transition">
                                    Ringan
                                </button>
                                <button type="button" @click="verifiedSeverityInput = 'sedang'"
                                    :class="verifiedSeverityInput === 'sedang'
                                        ? 'border-2 border-amber-500 bg-amber-50 text-amber-900 font-bold dark:bg-amber-950/60 dark:text-amber-200'
                                        : 'border border-neutral-200 bg-white text-neutral-600 hover:bg-neutral-100 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300'"
                                    class="rounded-lg px-2.5 py-2 text-xs text-center transition">
                                    Sedang
                                </button>
                                <button type="button" @click="verifiedSeverityInput = 'darurat'"
                                    :class="verifiedSeverityInput === 'darurat'
                                        ? 'border-2 border-red-600 bg-red-50 text-red-900 font-bold dark:bg-red-950/60 dark:text-red-200'
                                        : 'border border-neutral-200 bg-white text-neutral-600 hover:bg-neutral-100 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300'"
                                    class="rounded-lg px-2.5 py-2 text-xs text-center transition">
                                    Darurat
                                </button>
                            </div>
                        </div>

                        <!-- Catatan Pelapor -->
                        <div
                            class="rounded-lg border border-neutral-200 bg-neutral-50 p-3 dark:border-neutral-700 dark:bg-neutral-900/40">
                            <span class="block text-[11px] font-semibold text-neutral-400 mb-1">Catatan
                                Pelapor:</span>
                            <p class="text-xs italic text-neutral-700 dark:text-neutral-300"
                                x-text="'&quot;' + selectedReport.catatanPelapor + '&quot;'"></p>
                        </div>

                        <hr class="border-neutral-100 dark:border-neutral-700" />

                        <!-- KEPUTUSAN MODERASI ADMIN -->
                        <div class="space-y-3 pt-1">
                            <h5 class="text-xs font-bold text-neutral-900 dark:text-neutral-100">KEPUTUSAN MODERASI
                                ADMIN:</h5>

                            <div class="space-y-2 text-xs">
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="radio" name="keputusan" value="publish"
                                        x-model="keputusanModerasi"
                                        class="text-indigo-600 focus:ring-indigo-500" />
                                    <span class="font-semibold text-neutral-800 dark:text-neutral-200">Terbitkan ke
                                        Daftar Voting Publik</span>
                                </label>
                                
                                <!-- Input Radius (Hanya tampil jika publish dipilih) -->
                                <div x-show="keputusanModerasi === 'publish'" x-collapse class="pl-6 mt-1 mb-3">
                                    <label class="block text-[11px] font-semibold text-neutral-500 dark:text-neutral-400 mb-1">
                                        Batas Radius Voting (meter):
                                    </label>
                                    <input type="number" min="5" max="1000" x-model="votingRadius" 
                                        class="w-full max-w-[150px] rounded-lg border border-neutral-200 bg-white p-1.5 text-xs text-neutral-900 focus:border-indigo-500 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-100" />
                                    <p class="text-[10px] text-neutral-400 mt-0.5">Biarkan 20 jika ingin menggunakan radius default.</p>
                                </div>

                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="radio" name="keputusan" value="bypass"
                                        x-model="keputusanModerasi"
                                        class="text-indigo-600 focus:ring-indigo-500" />
                                    <span class="font-semibold text-neutral-800 dark:text-neutral-200">Langsung
                                        Proses Perbaikan (Bypass ke BMN)</span>
                                </label>
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="radio" name="keputusan" value="reject"
                                        x-model="keputusanModerasi" class="text-red-600 focus:ring-red-500" />
                                    <span class="font-semibold text-red-600 dark:text-red-400">Tolak Laporan (Foto
                                        Tidak Jelas / Di Luar Area)</span>
                                </label>
                            </div>

                            <div>
                                <label
                                    class="block text-xs font-semibold text-neutral-500 dark:text-neutral-400 mb-1">Alasan
                                    Penolakan / Catatan Petugas (Jika Ditolak):</label>
                                <textarea x-model="catatanModerasi" rows="2" placeholder="Tuliskan alasan jika foto gelap/tidak sesuai..."
                                    class="w-full rounded-lg border border-neutral-200 bg-white p-2 text-xs text-neutral-900 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-100"></textarea>
                            </div>
                        </div>
                    </div>
                </div>
            </template>

            <!-- Modal Actions Footer -->
            <div
                class="flex items-center justify-end gap-2 border-t border-neutral-100 pt-4 mt-6 dark:border-neutral-700">
                <button type="button" @click="closeModerasiModal()"
                    class="rounded-lg bg-neutral-100 px-4 py-2 text-xs font-bold text-neutral-600 hover:bg-neutral-200 dark:bg-neutral-700 dark:text-neutral-300">
                    BATAL
                </button>
                <template x-if="keputusanModerasi === 'reject'">
                    <button type="button" @click="eksekusiModerasi('reject')"
                        class="rounded-lg bg-red-600 px-4 py-2 text-xs font-bold text-white hover:bg-red-500 shadow-sm">
                        TOLAK LAPORAN
                    </button>
                </template>
                <template x-if="keputusanModerasi !== 'reject'">
                    <button type="button" @click="eksekusiModerasi(keputusanModerasi)"
                        class="rounded-lg bg-indigo-600 px-4 py-2 text-xs font-bold text-white hover:bg-indigo-500 shadow-sm">
                        SETUJUI & PUBLISH
                    </button>
                </template>
            </div>
        </div>
    </div>

    <!-- ================= 5. MODAL POP-UP 2: KELOLA STATUS PENANGANAN BMN & SPK (#102) ================= -->
    <div x-show="showDetailModal" x-transition.opacity
        class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-sm p-4"
        style="display: none;">
        <div @click.away="closeDetailModal()"
            class="w-full max-w-5xl max-h-[90vh] overflow-y-auto transform rounded-2xl border border-neutral-200 bg-white p-6 shadow-2xl dark:border-neutral-700 dark:bg-neutral-800">

            <!-- Modal Header -->
            <div
                class="flex items-center justify-between border-b border-neutral-100 pb-4 dark:border-neutral-700">
                <div>
                    <h3 class="text-base font-bold text-neutral-900 dark:text-neutral-100"
                        x-text="'MODAL: KELOLA STATUS PENANGANAN BMN & SPK (#' + (selectedReport ? selectedReport.id : '') + ')'">
                    </h3>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400">Pembaruan status operasional
                        penanganan fasilitas dan penerbitan SPK.</p>
                </div>
                <button @click="closeDetailModal()"
                    class="rounded-lg p-1.5 text-neutral-400 hover:bg-neutral-100 dark:hover:bg-neutral-700">✕</button>
            </div>

            <template x-if="selectedReport">
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mt-6">

                    <!-- KOLOM KIRI: RINGKASAN BUKTI & DUKUNGAN -->
                    <div
                        class="space-y-4 border-r-0 lg:border-r border-neutral-100 dark:border-neutral-700/60 lg:pr-6">
                        <h4
                            class="text-xs font-bold uppercase tracking-wider text-indigo-600 dark:text-indigo-400">
                            [ RINGKASAN BUKTI & DUKUNGAN ]</h4>

                        <div class="space-y-2 text-xs">
                            <div
                                class="flex justify-between py-1 border-b border-neutral-100 dark:border-neutral-700/50">
                                <span class="text-neutral-500">Status Saat Ini:</span>
                                <span class="font-bold text-blue-600 dark:text-blue-400"
                                    x-text="'' + selectedReport.status"></span>
                            </div>
                            <div
                                class="flex justify-between py-1 border-b border-neutral-100 dark:border-neutral-700/50">
                                <span class="text-neutral-500">Dukungan Voting:</span>
                                <span class="font-bold text-neutral-900 dark:text-neutral-100"
                                    x-text="'' + selectedReport.voting + ' Mahasiswa (Radius 20m)'"></span>
                            </div>
                        </div>

                        <!-- Preview Foto Kerusakan -->
                        <div
                            class="rounded-xl border border-neutral-200 bg-neutral-50 p-3 dark:border-neutral-700 dark:bg-neutral-900/50">
                            <span
                                class="block text-xs font-bold text-neutral-800 dark:text-neutral-200 mb-2">[PREVIEW
                                FOTO KERUSAKAN]</span>
                            <div
                                class="h-40 w-full overflow-hidden rounded-lg border border-neutral-200 dark:border-neutral-700 mb-2">
                                <img :src="selectedReport.fotoUrl" class="h-full w-full object-cover" />
                            </div>
                            <div class="text-[11px] font-mono text-neutral-500"
                                x-text="'Lat: ' + selectedReport.lat + ', Lng: ' + selectedReport.lng"></div>
                            <div class="text-[11px] font-bold text-emerald-600 dark:text-emerald-400"
                                x-text="'Geofence: ' + selectedReport.statusGeofence"></div>
                        </div>

                        <!-- RIWAYAT JEJAK STATUS (AUDIT TRAIL) -->
                        <div class="space-y-2 pt-2">
                            <h5 class="text-xs font-bold text-neutral-900 dark:text-neutral-100">RIWAYAT JEJAK
                                STATUS (AUDIT TRAIL):</h5>
                            <ul class="space-y-1.5 text-xs text-neutral-600 dark:text-neutral-400">
                                <li class="flex items-center gap-2">
                                    <span class="h-1.5 w-1.5 rounded-full bg-indigo-500"></span>
                                    <span>• 08/09/2026 14:10 - Dilaporkan Mahasiswa</span>
                                </li>
                                <li class="flex items-center gap-2">
                                    <span class="h-1.5 w-1.5 rounded-full bg-indigo-500"></span>
                                    <span>• 08/09/2026 15:30 - Disetujui Admin (Voting)</span>
                                </li>
                            </ul>
                        </div>
                    </div>

                    <!-- KOLOM KANAN: KELOLA STATUS & SURAT PERINTAH KERJA (SPK) -->
                    <div class="space-y-4">
                        <h4
                            class="text-xs font-bold uppercase tracking-wider text-indigo-600 dark:text-indigo-400">
                            [ KELOLA STATUS & SURAT PERINTAH KERJA (SPK) ]</h4>

                        <div class="space-y-2 text-xs border-b border-neutral-100 pb-3 dark:border-neutral-700/60">
                            <div class="flex justify-between">
                                <span class="text-neutral-500">Judul Laporan:</span>
                                <span class="font-bold text-neutral-900 dark:text-neutral-100"
                                    x-text="selectedReport.judul"></span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-neutral-500">Lokasi Fisik:</span>
                                <span class="font-bold text-neutral-900 dark:text-neutral-100"
                                    x-text="selectedReport.lokasiFisik"></span>
                            </div>
                            <div class="flex justify-between items-center pt-1">
                                <span class="text-neutral-500">Penilaian Awal Pelapor:</span>
                                <span class="inline-flex items-center gap-1 rounded-md border px-2 py-0.5 text-xs font-bold"
                                    :class="severityBadgeClass(getInitialSeverity(selectedReport))">
                                    <span x-text="severityIcon(getInitialSeverity(selectedReport))"></span>
                                    <span x-text="severityText(getInitialSeverity(selectedReport))"></span>
                                </span>
                            </div>
                            <div class="flex justify-between items-center pt-1">
                                <span class="text-neutral-500">Hasil Verifikasi Admin:</span>
                                <div class="text-right">
                                    <template x-if="selectedReport.isSeverityVerified">
                                        <div>
                                            <span class="inline-flex items-center gap-1 rounded-md border px-2 py-0.5 text-xs font-bold"
                                                :class="severityBadgeClass(selectedReport.verifiedSeverityLevel)">
                                                <span x-text="severityIcon(selectedReport.verifiedSeverityLevel)"></span>
                                                <span x-text="severityText(selectedReport.verifiedSeverityLevel)"></span>
                                            </span>
                                            <span class="block text-[10px] text-neutral-400 mt-0.5"
                                                x-text="(selectedReport.severityVerifiedBy ? 'Oleh ' + selectedReport.severityVerifiedBy : 'Terverifikasi') + (selectedReport.severityVerifiedAt ? ' (' + selectedReport.severityVerifiedAt + ')' : '')"></span>
                                        </div>
                                    </template>
                                    <template x-if="!selectedReport.isSeverityVerified">
                                        <span class="text-xs italic text-neutral-400">Belum diverifikasi Admin</span>
                                    </template>
                                </div>
                            </div>
                        </div>

                        <!-- FORM PEMBARUAN STATUS OPERATOR BMN / FAKULTAS -->
                        <div class="space-y-3 pt-1">
                            <h5 class="text-xs font-bold text-neutral-900 dark:text-neutral-100">PEMBARUAN STATUS
                                OPERATOR BMN / FAKULTAS:</h5>

                            <div>
                                <label
                                    class="block text-xs font-semibold text-neutral-500 dark:text-neutral-400 mb-1">Verifikasi /
                                    Ubah Tingkat Dampak Kerusakan:</label>
                                <select x-model="verifiedSeverityInput"
                                    class="w-full rounded-lg border border-neutral-200 bg-white p-2 text-xs font-bold text-neutral-800 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200">
                                    <option value="ringan">Ringan (Masih Bisa Dipakai)</option>
                                    <option value="sedang">Sedang (Mengganggu Aktivitas / Tidak Berfungsi)</option>
                                    <option value="darurat">Darurat (Membahayakan Keselamatan)</option>
                                </select>
                            </div>

                            <div>
                                <label
                                    class="block text-xs font-semibold text-neutral-500 dark:text-neutral-400 mb-1">Pilih
                                    Status Baru:</label>
                                <select x-model="bmnStatus"
                                    class="w-full rounded-lg border border-neutral-200 bg-white p-2 text-xs font-bold text-neutral-800 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200">
                                    <option value="Voting">Layak Voting Publik</option>
                                    <option value="Perbaikan">Dalam Proses Perbaikan (SPK Diterbitkan)</option>
                                    <option value="Selesai">Selesai Perbaikan</option>
                                </select>
                            </div>

                            <div>
                                <label
                                    class="block text-xs font-semibold text-neutral-500 dark:text-neutral-400 mb-1">Nomor
                                    SPK / Surat Tugas Teknisi (Opsional):</label>
                                <input type="text" x-model="nomorSPK" placeholder="SPK/BMN/FT/2026/09/012"
                                    class="w-full rounded-lg border border-neutral-200 bg-white p-2 text-xs text-neutral-900 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-100" />
                            </div>

                            <div>
                                <label
                                    class="block text-xs font-semibold text-neutral-500 dark:text-neutral-400 mb-1">Catatan
                                    Tindakan Petugas / Teknisi:</label>
                                <textarea x-model="catatanTeknisi" rows="3"
                                    placeholder="Teknisi listrik telah ditugaskan untuk mengganti ballast dan bohlam..."
                                    class="w-full rounded-lg border border-neutral-200 bg-white p-2 text-xs text-neutral-900 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-100"></textarea>
                            </div>
                        </div>
                    </div>
                </div>
            </template>

            <!-- Modal Actions Footer -->
            <div
                class="flex items-center justify-end gap-2 border-t border-neutral-100 pt-4 mt-6 dark:border-neutral-700">
                <button type="button" @click="closeDetailModal()"
                    class="rounded-lg bg-neutral-100 px-4 py-2 text-xs font-bold text-neutral-600 hover:bg-neutral-200 dark:bg-neutral-700 dark:text-neutral-300">
                    BATAL
                </button>
                <button type="button" @click="simpanPerubahanBMN()"
                    class="rounded-lg bg-indigo-600 px-4 py-2 text-xs font-bold text-white hover:bg-indigo-500 shadow-sm">
                    SIMPAN PERUBAHAN
                </button>
            </div>
        </div>
    </div>
</div>
</x-layouts::app>