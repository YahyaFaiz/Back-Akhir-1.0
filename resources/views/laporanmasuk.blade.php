<x-layouts::app :title="__('Laporan Masuk')">

    <style>
        [x-cloak] {
            display: none !important;
        }
    </style>

    @php
        $authUser = auth()->user();
        $authUser?->loadMissing(['faculty', 'studyProgram']);

        $scopeLabel = 'Seluruh Wilayah UNTAN';
        if ($authUser) {
            if ($authUser->role === \App\Models\User::ROLE_ADMIN_FAKULTAS) {
                $scopeLabel = $authUser->faculty?->name ?? 'Cakupan Fakultas';
            } elseif ($authUser->role === \App\Models\User::ROLE_ADMIN_PRODI) {
                $scopeLabel = $authUser->studyProgram?->name
                    ? 'Prodi ' . $authUser->studyProgram->name
                    : 'Cakupan Program Studi';
            }
        }

        $laporanConfig = [
            'activeTab' => $activeTab ?? 'Semua',
            'activeRegion' => $activeRegion ?? 'Semua Area',
            'searchQuery' => $searchQuery ?? '',
            'reports' => $reports ?? [],
        ];
    @endphp

    <script>
        window.laporanManager = function () {
            const config = {{ \Illuminate\Support\Js::from($laporanConfig) }};

            return {
                laporan: Array.isArray(config.reports) ? config.reports : [],

                activeTab: config.activeTab || 'Semua',
                activeRegion: config.activeRegion || 'Semua Area',
                activeSeverity: 'Semua',
                onlyActionable: false,
                onlyWithSupport: false,
                sortBy: 'terbaru',
                searchQuery: config.searchQuery || '',

                showMapPanel: true,
                currentPage: 1,
                perPage: 10,

                focusedReportId: null,
                selectedReport: null,
                showModerasiModal: false,
                showDetailModal: false,
                confirmDeleteOpen: false,
                reportToDelete: null,

                isSubmittingModerasi: false,
                isSubmittingBmn: false,
                isDeletingReport: false,

                previewPhotoModal: {
                    open: false,
                    url: '',
                    title: '',
                    roleBadge: '',
                },

                toast: {
                    show: false,
                    message: '',
                    type: 'success',
                    timer: null,
                },

                defaultVotingRadius: 20,
                mainMapInstance: null,
                markerClusterGroup: null,
                reportMarkers: {},
                selectReportHandler: null,

                // State Modal Triage (Menunggu)
                keputusanModerasi: 'publish',
                catatanModerasi: '',
                votingRadius: 20,
                verifiedSeverityInput: 'ringan',
                moderasiMapInstance: null,
                moderasiMarker: null,

                // State Modal Kelola BMN & SPK
                bmnStatus: 'Voting',
                nomorSPK: '',
                catatanTeknisi: '',

                init() {
                    this.$nextTick(() => {
                        this.initMainMap();
                    });
                },

                handleEscape() {
                    if (this.previewPhotoModal.open) {
                        this.closePhotoPreview();
                        return;
                    }
                    if (this.confirmDeleteOpen && !this.isDeletingReport) {
                        this.closeDeleteConfirm();
                        return;
                    }
                    if (this.showModerasiModal && !this.isSubmittingModerasi) {
                        this.closeModerasiModal();
                        return;
                    }
                    if (this.showDetailModal && !this.isSubmittingBmn) {
                        this.closeDetailModal();
                    }
                },

                escapeHtml(value) {
                    return String(value ?? '')
                        .replace(/&/g, '&amp;')
                        .replace(/</g, '&lt;')
                        .replace(/>/g, '&gt;')
                        .replace(/"/g, '&quot;')
                        .replace(/'/g, '&#039;');
                },

                normalizeSeverity(level) {
                    const v = String(level || 'ringan').toLowerCase().trim();
                    return ['ringan', 'sedang', 'darurat'].includes(v) ? v : 'ringan';
                },

                getEffectiveSeverity(report) {
                    if (!report) return 'ringan';
                    return this.normalizeSeverity(
                        report.effectiveSeverityLevel || report.verifiedSeverityLevel || report.severityLevel || 'ringan'
                    );
                },

                getInitialSeverity(report) {
                    if (!report) return 'ringan';
                    return this.normalizeSeverity(report.severityLevel || 'ringan');
                },

                severityText(level) {
                    return ({
                        ringan: 'Ringan',
                        sedang: 'Sedang',
                        darurat: 'Darurat',
                    })[this.normalizeSeverity(level)];
                },

                severitySubtitle(level) {
                    return ({
                        ringan: 'Masih Bisa Dipakai',
                        sedang: 'Mengganggu Aktivitas / Tidak Berfungsi',
                        darurat: 'Membahayakan Keselamatan',
                    })[this.normalizeSeverity(level)];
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
                        darurat: 'bg-red-50 text-red-700 border-red-300 dark:bg-red-950/50 dark:text-red-300 dark:border-red-700/60',
                        sedang: 'bg-amber-50 text-amber-800 border-amber-300 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-700/60',
                        ringan: 'bg-emerald-50 text-emerald-700 border-emerald-300 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-700/60',
                    })[this.normalizeSeverity(level)];
                },

                countStatus(status) {
                    return this.laporan.filter((l) => l.status === status).length;
                },

                countEmergencyActive() {
                    return this.laporan.filter(
                        (l) => this.getEffectiveSeverity(l) === 'darurat' && !['Selesai', 'Ditolak'].includes(l.status)
                    ).length;
                },

                countEmergencyPending() {
                    return this.laporan.filter(
                        (l) => l.status === 'Menunggu' && this.getEffectiveSeverity(l) === 'darurat'
                    ).length;
                },

                countActionable() {
                    return this.laporan.filter((l) => {
                        if (l.status === 'Selesai' || l.status === 'Ditolak') return false;
                        return l.status === 'Menunggu' || this.getEffectiveSeverity(l) === 'darurat';
                    }).length;
                },

                hasSupportOrEvidence(item) {
                    if (!item) return false;
                    return (
                        Number(item.setujuCount || item.voting || 0) > 0 ||
                        Number(item.supportingPhotosCount || 0) > 0 ||
                        (Array.isArray(item.supportingVotes) && item.supportingVotes.length > 0)
                    );
                },

                countSupportedReports() {
                    return this.laporan.filter((l) => this.hasSupportOrEvidence(l)).length;
                },

                get completionRatioText() {
                    const validTotal = Math.max(0, this.laporan.length - this.countStatus('Ditolak'));
                    if (validTotal === 0) return '0%';
                    const selesai = this.countStatus('Selesai');
                    const pct = Math.round((selesai / validTotal) * 1000) / 10;
                    return (pct % 1 === 0 ? pct.toFixed(0) : pct.toFixed(1).replace('.', ',')) + '%';
                },

                get hasActiveFilter() {
                    return (
                        this.activeTab !== 'Semua' ||
                        this.activeRegion !== 'Semua Area' ||
                        this.activeSeverity !== 'Semua' ||
                        this.onlyActionable ||
                        this.onlyWithSupport ||
                        this.searchQuery.trim() !== ''
                    );
                },

                get filteredLaporan() {
                    const q = (this.searchQuery || '').toLowerCase().trim();
                    const severityRank = { darurat: 3, sedang: 2, ringan: 1 };
                    const statusRank = { 'Menunggu': 4, 'Perbaikan': 3, 'Voting': 2, 'Selesai': 1, 'Ditolak': 0 };

                    const list = this.laporan.filter((l) => {
                        const matchTab = this.activeTab === 'Semua' || l.status === this.activeTab;
                        const matchRegion = this.activeRegion === 'Semua Area' || l.statusGeofence === this.activeRegion;
                        const effSev = this.getEffectiveSeverity(l);
                        const matchSeverity = this.activeSeverity === 'Semua' || effSev === this.activeSeverity;

                        if (this.onlyActionable) {
                            if (l.status === 'Selesai' || l.status === 'Ditolak') return false;
                            if (l.status !== 'Menunggu' && effSev !== 'darurat') return false;
                        }

                        if (this.onlyWithSupport && !this.hasSupportOrEvidence(l)) {
                            return false;
                        }

                        const matchQuery = !q ||
                            (l.kode && l.kode.toLowerCase().includes(q)) ||
                            (l.judul && l.judul.toLowerCase().includes(q)) ||
                            (l.lokasiFisik && l.lokasiFisik.toLowerCase().includes(q)) ||
                            (l.gedungNama && l.gedungNama.toLowerCase().includes(q)) ||
                            (l.ruangan && l.ruangan.toLowerCase().includes(q)) ||
                            (l.kategori && l.kategori.toLowerCase().includes(q)) ||
                            (l.detailKategori && l.detailKategori.toLowerCase().includes(q)) ||
                            (l.namaPelapor && l.namaPelapor.toLowerCase().includes(q)) ||
                            (l.emailPelapor && l.emailPelapor.toLowerCase().includes(q)) ||
                            (l.nomorSPK && l.nomorSPK.toLowerCase().includes(q));

                        return matchTab && matchRegion && matchSeverity && matchQuery;
                    });

                    if (this.sortBy === 'prioritas') {
                        return [...list].sort((a, b) => {
                            const sevDiff = (severityRank[this.getEffectiveSeverity(b)] || 0) - (severityRank[this.getEffectiveSeverity(a)] || 0);
                            if (sevDiff !== 0) return sevDiff;
                            const stDiff = (statusRank[b.status] || 0) - (statusRank[a.status] || 0);
                            if (stDiff !== 0) return stDiff;
                            return (Number(b.timestamp) || Number(b.id) || 0) - (Number(a.timestamp) || Number(a.id) || 0);
                        });
                    }

                    if (this.sortBy === 'dukungan') {
                        return [...list].sort((a, b) => {
                            const supB = Number(b.setujuCount || b.voting || 0) + Number(b.supportingPhotosCount || 0);
                            const supA = Number(a.setujuCount || a.voting || 0) + Number(a.supportingPhotosCount || 0);
                            if (supB !== supA) return supB - supA;
                            return (Number(b.timestamp) || Number(b.id) || 0) - (Number(a.timestamp) || Number(a.id) || 0);
                        });
                    }

                    return list;
                },

                get maxPage() {
                    return Math.ceil(this.filteredLaporan.length / this.perPage) || 1;
                },

                get paginatedLaporan() {
                    const safePage = Math.min(Math.max(1, this.currentPage), this.maxPage);
                    const start = (safePage - 1) * this.perPage;
                    return this.filteredLaporan.slice(start, start + this.perPage);
                },

                get startData() {
                    return this.filteredLaporan.length === 0 ? 0 : (this.currentPage - 1) * this.perPage + 1;
                },

                get endData() {
                    return Math.min(this.currentPage * this.perPage, this.filteredLaporan.length);
                },

                applyFilter(refitMap = true) {
                    this.currentPage = 1;
                    if (this.focusedReportId && !this.filteredLaporan.some((r) => Number(r.id) === Number(this.focusedReportId))) {
                        this.focusedReportId = null;
                    }
                    this.$nextTick(() => {
                        this.renderReportMarkers(refitMap);
                    });
                },

                setQuickStatus(status) {
                    if (status === 'Semua') {
                        this.resetFilters(true);
                        return;
                    }
                    this.onlyActionable = false;
                    this.activeTab = this.activeTab === status ? 'Semua' : status;
                    this.applyFilter(true);
                },

                toggleQuickEmergency() {
                    this.onlyActionable = false;
                    if (this.activeSeverity === 'darurat') {
                        this.activeSeverity = 'Semua';
                    } else {
                        this.activeSeverity = 'darurat';
                        if (this.activeTab === 'Selesai' || this.activeTab === 'Ditolak') {
                            this.activeTab = 'Semua';
                        }
                    }
                    this.applyFilter(true);
                },

                toggleActionableFilter() {
                    this.onlyActionable = !this.onlyActionable;
                    if (this.onlyActionable) {
                        this.activeTab = 'Semua';
                        this.sortBy = 'prioritas';
                    }
                    this.applyFilter(true);
                },

                toggleSupportFilter() {
                    this.onlyWithSupport = !this.onlyWithSupport;
                    if (this.onlyWithSupport && this.sortBy === 'terbaru') {
                        this.sortBy = 'dukungan';
                    }
                    this.applyFilter(true);
                },

                resetFilters(refitMap = true) {
                    this.activeTab = 'Semua';
                    this.activeRegion = 'Semua Area';
                    this.activeSeverity = 'Semua';
                    this.onlyActionable = false;
                    this.onlyWithSupport = false;
                    this.searchQuery = '';
                    this.focusedReportId = null;
                    this.applyFilter(refitMap);
                },

                toggleMapPanel() {
                    this.showMapPanel = !this.showMapPanel;
                    if (this.showMapPanel) {
                        this.$nextTick(() => {
                            if (!this.mainMapInstance) {
                                this.initMainMap();
                            } else {
                                setTimeout(() => {
                                    this.mainMapInstance.invalidateSize();
                                    this.fitAllMarkers();
                                }, 120);
                            }
                        });
                    }
                },

                openFirstEmergencyTriage() {
                    const target = this.laporan.find(
                        (l) => l.status === 'Menunggu' && this.getEffectiveSeverity(l) === 'darurat'
                    );
                    if (target) {
                        this.openModerasiModal(target);
                    }
                },

                openReportAction(item) {
                    if (!item) return;
                    if (item.status === 'Menunggu') {
                        this.openModerasiModal(item);
                    } else {
                        this.openDetailModal(item);
                    }
                },

                // --- LEAFLET SPATIAL MAP & CLUSTER (SERAGAM DENGAN DASHBOARD) ---
                createReportIcon(report, forceHighlight = false) {
                    const status = report?.status || 'Menunggu';
                    const effSev = this.getEffectiveSeverity(report);
                    const isEmergencyActive = effSev === 'darurat' && status !== 'Selesai' && status !== 'Ditolak';
                    const isFocused = forceHighlight || Number(this.focusedReportId) === Number(report?.id);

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
                        className: 'laporanmasuk-report-marker',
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
                        (m) => m._reportData && this.getEffectiveSeverity(m._reportData) === 'darurat' && !['Selesai', 'Ditolak'].includes(m._reportData.status)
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
                        className: 'laporanmasuk-cluster-marker',
                        html: `
                            <div class="relative flex flex-col items-center transition-transform hover:scale-105" title="${count} laporan di titik/area ini (klik untuk mekarkan)">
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

                buildPopupHtml(report) {
                    const statusColorHex = {
                        'Menunggu': '#f59e0b',
                        'Voting': '#2563eb',
                        'Perbaikan': '#4f46e5',
                        'Selesai': '#059669',
                        'Ditolak': '#dc2626',
                    };
                    const severityColorHex = {
                        darurat: '#dc2626',
                        sedang: '#d97706',
                        ringan: '#059669',
                    };

                    const effSev = this.getEffectiveSeverity(report);
                    const stHex = statusColorHex[report.status] || '#4f46e5';
                    const sevHex = severityColorHex[effSev] || '#059669';
                    const actionLabel = report.status === 'Menunggu' ? 'Triage Laporan &rarr;' : 'Kelola Detail &rarr;';
                    const supportCount = Number(report.setujuCount ?? report.voting ?? 0);
                    const photoCount = Number(report.supportingPhotosCount ?? 0);

                    const supportBadge = (supportCount > 0 || photoCount > 0)
                        ? `<div class="text-[10px] font-semibold text-neutral-600">Dukungan: <strong>${supportCount}</strong>${photoCount > 0 ? ` &bull; <strong>${photoCount}</strong> Foto Pendukung` : ''}</div>`
                        : '';

                    const kategoriText = report.kategori
                        ? `${report.kategori}${report.detailKategori ? ' • ' + report.detailKategori : ''}`
                        : 'Umum';

                    return `
                        <div class="min-w-[205px] max-w-[245px] space-y-1.5 text-xs">
                            <div class="flex items-center justify-between gap-1.5">
                                <span class="font-mono text-[11px] font-black text-neutral-900">${this.escapeHtml(report.kode || ('#' + report.id))}</span>
                                <span class="text-[10px] text-neutral-400">${this.escapeHtml(report.tanggal || '-')}</span>
                            </div>
                            <div class="font-bold text-neutral-900 leading-snug">${this.escapeHtml(report.judul)}</div>
                            <div class="text-[11px] font-semibold text-neutral-700 leading-tight">${this.escapeHtml(kategoriText)}</div>
                            <div class="text-[11px] text-neutral-600 leading-tight">${this.escapeHtml(report.lokasiFisik || '-')}</div>
                            <div class="flex flex-wrap items-center gap-1 pt-0.5">
                                <span class="inline-block rounded px-1.5 py-0.5 text-[10px] font-bold uppercase text-white" style="background:${sevHex}">
                                    ${this.escapeHtml(this.severityText(effSev))}
                                </span>
                                <span class="inline-block rounded px-1.5 py-0.5 text-[10px] font-bold text-white" style="background:${stHex}">
                                    ${this.escapeHtml(report.status)}
                                </span>
                            </div>
                            ${supportBadge}
                            <div class="pt-1.5 border-t border-neutral-200 flex justify-end">
                                <button type="button"
                                        onclick="window.dispatchEvent(new CustomEvent('laporanmasuk-select-report', { detail: ${Number(report.id)} }))"
                                        class="w-full rounded bg-neutral-900 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-white hover:bg-neutral-800 cursor-pointer">
                                    ${actionLabel}
                                </button>
                            </div>
                        </div>
                    `;
                },

                initMainMap() {
                    const mapEl = document.getElementById('laporan-masuk-map');
                    if (!mapEl || typeof L === 'undefined') return;

                    let center = [-0.0562, 109.3448];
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
                        maxZoom: 22,
                    }).setView(center, 15);

                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        maxZoom: 22,
                        maxNativeZoom: 19,
                    }).addTo(this.mainMapInstance);

                    if (typeof L.markerClusterGroup === 'function') {
                        this.markerClusterGroup = L.markerClusterGroup({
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

                        this.markerClusterGroup.on('clusterclick', (e) => {
                            const cluster = e.layer;
                            const bounds = cluster.getBounds();
                            const isSameSpot = bounds.getSouthWest().distanceTo(bounds.getNorthEast()) < 8;

                            if (isSameSpot || this.mainMapInstance.getZoom() >= 18) {
                                cluster.spiderfy();
                            } else {
                                this.mainMapInstance.fitBounds(bounds, { padding: [40, 40], maxZoom: 18 });
                            }
                        });

                        this.mainMapInstance.addLayer(this.markerClusterGroup);
                    }

                    this.renderReportMarkers(true);

                    if (this.selectReportHandler) {
                        window.removeEventListener('laporanmasuk-select-report', this.selectReportHandler);
                    }
                    this.selectReportHandler = (e) => {
                        const found = this.laporan.find((r) => Number(r.id) === Number(e.detail));
                        if (found) {
                            this.openReportAction(found);
                        }
                    };
                    window.addEventListener('laporanmasuk-select-report', this.selectReportHandler);

                    setTimeout(() => {
                        if (this.mainMapInstance) {
                            this.mainMapInstance.invalidateSize();
                        }
                    }, 180);
                },

                renderReportMarkers(fitAfter = false) {
                    if (!this.mainMapInstance || typeof L === 'undefined') return;

                    const targetLayer = this.markerClusterGroup || this.mainMapInstance;
                    if (this.markerClusterGroup) {
                        this.markerClusterGroup.clearLayers();
                    } else {
                        Object.values(this.reportMarkers).forEach((m) => this.mainMapInstance.removeLayer(m));
                    }
                    this.reportMarkers = {};

                    const bounds = [];

                    this.filteredLaporan.forEach((report) => {
                        const lat = Number(report?.lat);
                        const lng = Number(report?.lng);
                        if (!report || !Number.isFinite(lat) || !Number.isFinite(lng) || (lat === 0 && lng === 0)) {
                            return;
                        }

                        const latLng = [lat, lng];
                        bounds.push(latLng);

                        const marker = L.marker(latLng, {
                            icon: this.createReportIcon(report),
                            pmIgnore: true,
                        }).bindPopup(() => this.buildPopupHtml(report));

                        marker._reportData = report;

                        marker.on('click', () => {
                            this.focusedReportId = report.id;
                        });

                        targetLayer.addLayer(marker);
                        this.reportMarkers[report.id] = marker;
                    });

                    if (fitAfter && bounds.length > 0) {
                        this.mainMapInstance.fitBounds(bounds, { padding: [32, 32], maxZoom: 18 });
                    }
                },

                fitAllMarkers() {
                    if (!this.mainMapInstance) return;
                    const bounds = [];
                    this.filteredLaporan.forEach((r) => {
                        const lat = Number(r?.lat);
                        const lng = Number(r?.lng);
                        if (Number.isFinite(lat) && Number.isFinite(lng) && !(lat === 0 && lng === 0)) {
                            bounds.push([lat, lng]);
                        }
                    });
                    if (bounds.length > 0) {
                        this.mainMapInstance.fitBounds(bounds, { padding: [32, 32], maxZoom: 18 });
                    }
                },

                focusReportOnMap(report) {
                    if (!report) return;
                    if (!this.showMapPanel) {
                        this.showMapPanel = true;
                    }

                    this.focusedReportId = report.id;

                    this.$nextTick(() => {
                        if (!this.mainMapInstance) {
                            this.initMainMap();
                        }

                        if (!this.reportMarkers[report.id]) {
                            this.resetFilters(false);
                        } else {
                            this.renderReportMarkers(false);
                        }

                        const mapEl = document.getElementById('laporan-masuk-map');
                        if (mapEl) {
                            mapEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        }

                        setTimeout(() => {
                            if (this.mainMapInstance) {
                                this.mainMapInstance.invalidateSize();
                            }
                            const marker = this.reportMarkers[report.id];
                            if (this.markerClusterGroup && marker && typeof this.markerClusterGroup.zoomToShowLayer === 'function') {
                                this.markerClusterGroup.zoomToShowLayer(marker, () => {
                                    marker.openPopup();
                                });
                            } else if (this.mainMapInstance && report.lat && report.lng) {
                                this.mainMapInstance.setView([Number(report.lat), Number(report.lng)], 18, { animate: true });
                                if (marker) marker.openPopup();
                            }
                        }, 120);
                    });
                },

                // --- MODAL A: TRIAGE & MODERASI AWAL (STATUS MENUNGGU) ---
                openModerasiModal(item) {
                    this.selectedReport = item;
                    this.keputusanModerasi = this.getEffectiveSeverity(item) === 'darurat' ? 'bypass' : 'publish';
                    this.catatanModerasi = item.catatanModerasi || '';
                    this.votingRadius = Number(item.votingRadius) > 0 ? Number(item.votingRadius) : 20;
                    this.verifiedSeverityInput = this.getEffectiveSeverity(item);
                    this.showModerasiModal = true;

                    this.$nextTick(() => {
                        setTimeout(() => {
                            this.initModerasiMap();
                        }, 80);
                    });
                },

                closeModerasiModal() {
                    if (this.isSubmittingModerasi) return;
                    this.showModerasiModal = false;
                },

                initModerasiMap() {
                    const mapEl = document.getElementById('modal-moderasi-map');
                    if (!mapEl || typeof L === 'undefined' || !this.selectedReport) return;

                    const coords = [Number(this.selectedReport.lat), Number(this.selectedReport.lng)];

                    if (this.moderasiMapInstance) {
                        try {
                            this.moderasiMapInstance.remove();
                        } catch (e) {}
                        this.moderasiMapInstance = null;
                        this.moderasiMarker = null;
                    }
                    if (mapEl._leaflet_id) {
                        mapEl._leaflet_id = null;
                        mapEl.innerHTML = '';
                    }

                    this.moderasiMapInstance = L.map('modal-moderasi-map', {
                        zoomControl: true,
                        attributionControl: false,
                        minZoom: 13,
                        maxZoom: 22,
                    }).setView(coords, 17);

                    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        maxZoom: 22,
                        maxNativeZoom: 19,
                    }).addTo(this.moderasiMapInstance);

                    this.moderasiMarker = L.marker(coords, {
                        icon: this.createReportIcon(this.selectedReport, true),
                        pmIgnore: true,
                    }).addTo(this.moderasiMapInstance);

                    setTimeout(() => {
                        if (this.moderasiMapInstance) this.moderasiMapInstance.invalidateSize();
                    }, 150);
                },

                async eksekusiModerasi(keputusan) {
                    if (!this.selectedReport || this.isSubmittingModerasi) return;

                    this.isSubmittingModerasi = true;
                    try {
                        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                        const payload = {
                            keputusan: keputusan,
                            catatan: this.catatanModerasi,
                            verified_severity_level: this.verifiedSeverityInput,
                        };

                        if (keputusan === 'publish') {
                            payload.voting_radius = Number(this.votingRadius) || 20;
                        }

                        const response = await fetch(`/laporanmasuk/${this.selectedReport.id}/moderate`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                            body: JSON.stringify(payload),
                        });

                        const data = await response.json();
                        if (!response.ok) {
                            this.showNotification(data.message || 'Gagal memproses keputusan triage.', 'error');
                            return;
                        }

                        const idx = this.laporan.findIndex((l) => Number(l.id) === Number(this.selectedReport.id));
                        if (idx !== -1 && data.report) {
                            this.laporan[idx] = data.report;
                        }

                        this.showModerasiModal = false;
                        this.$nextTick(() => {
                            this.renderReportMarkers(false);
                        });

                        this.showNotification(data.message, keputusan === 'reject' ? 'error' : 'success');
                    } catch (error) {
                        console.error(error);
                        this.showNotification('Terjadi kesalahan koneksi jaringan.', 'error');
                    } finally {
                        this.isSubmittingModerasi = false;
                    }
                },

                // --- MODAL B: KELOLA STATUS PENANGANAN BMN & SPK ---
                openDetailModal(item) {
                    this.selectedReport = item;
                    this.bmnStatus = ['Voting', 'Perbaikan', 'Selesai'].includes(item.status) ? item.status : 'Perbaikan';
                    this.nomorSPK = item.nomorSPK || '';
                    this.catatanTeknisi = item.catatanTeknisi || '';
                    this.verifiedSeverityInput = this.getEffectiveSeverity(item);
                    this.showDetailModal = true;
                },

                closeDetailModal() {
                    if (this.isSubmittingBmn) return;
                    this.showDetailModal = false;
                },

                async simpanPerubahanBMN() {
                    if (!this.selectedReport || this.isSubmittingBmn) return;

                    this.isSubmittingBmn = true;
                    try {
                        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                        const response = await fetch(`/laporanmasuk/${this.selectedReport.id}/bmn`, {
                            method: 'PUT',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                            body: JSON.stringify({
                                status: this.bmnStatus,
                                nomor_spk: this.nomorSPK,
                                catatan_teknisi: this.catatanTeknisi,
                                verified_severity_level: this.verifiedSeverityInput,
                            }),
                        });

                        const data = await response.json();
                        if (!response.ok) {
                            this.showNotification(data.message || 'Gagal menyimpan pembaruan status BMN.', 'error');
                            return;
                        }

                        const idx = this.laporan.findIndex((l) => Number(l.id) === Number(this.selectedReport.id));
                        if (idx !== -1 && data.report) {
                            this.laporan[idx] = data.report;
                        }

                        this.showDetailModal = false;
                        this.$nextTick(() => {
                            this.renderReportMarkers(false);
                        });

                        this.showNotification(data.message || 'Status BMN berhasil diperbarui.', 'success');
                    } catch (error) {
                        console.error(error);
                        this.showNotification('Terjadi kesalahan koneksi jaringan.', 'error');
                    } finally {
                        this.isSubmittingBmn = false;
                    }
                },

                // --- HAPUS LAPORAN TERKONFIRMASI ---
                promptDeleteReport(item) {
                    if (!item) return;
                    this.reportToDelete = item;
                    this.confirmDeleteOpen = true;
                },

                closeDeleteConfirm() {
                    if (this.isDeletingReport) return;
                    this.confirmDeleteOpen = false;
                    this.reportToDelete = null;
                },

                async confirmDeleteReport() {
                    if (!this.reportToDelete || this.isDeletingReport) return;

                    this.isDeletingReport = true;
                    try {
                        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                        const targetId = this.reportToDelete.id;
                        const response = await fetch(`/laporanmasuk/${targetId}`, {
                            method: 'DELETE',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                        });

                        const data = await response.json();
                        if (!response.ok) {
                            this.showNotification(data.message || 'Gagal menghapus laporan.', 'error');
                            return;
                        }

                        this.laporan = this.laporan.filter((l) => Number(l.id) !== Number(targetId));
                        if (this.selectedReport && Number(this.selectedReport.id) === Number(targetId)) {
                            this.showModerasiModal = false;
                            this.showDetailModal = false;
                            this.selectedReport = null;
                        }
                        if (Number(this.focusedReportId) === Number(targetId)) {
                            this.focusedReportId = null;
                        }

                        this.confirmDeleteOpen = false;
                        this.reportToDelete = null;

                        this.$nextTick(() => {
                            this.renderReportMarkers(false);
                        });

                        this.showNotification(data.message || 'Laporan berhasil dihapus.', 'success');
                    } catch (error) {
                        console.error(error);
                        this.showNotification('Terjadi kesalahan jaringan saat menghapus laporan.', 'error');
                    } finally {
                        this.isDeletingReport = false;
                    }
                },

                // --- LIGHTBOX PRATINJAU FOTO & NOTIFIKASI ---
                openPhotoPreview(url, title = 'Bukti Foto', roleBadge = '') {
                    if (!url) return;
                    this.previewPhotoModal = {
                        open: true,
                        url: url,
                        title: title,
                        roleBadge: roleBadge,
                    };
                },

                closePhotoPreview() {
                    this.previewPhotoModal.open = false;
                    this.previewPhotoModal.url = '';
                },

                showNotification(message, type = 'success') {
                    if (this.toast.timer) {
                        clearTimeout(this.toast.timer);
                    }
                    this.toast.message = message;
                    this.toast.type = type;
                    this.toast.show = true;

                    this.toast.timer = setTimeout(() => {
                        this.toast.show = false;
                    }, 3200);
                },

                refreshData() {
                    window.location.reload();
                },
            };
        };
    </script>

    <div class="flex h-full w-full flex-1 flex-col gap-4"
         x-data="laporanManager()"
         @keydown.window.escape="handleEscape()">

        <!-- ================= 1. TOP BAR MINIMALIS (SERAGAM DENGAN DASHBOARD) ================= -->
        <div class="rounded-xl border-2 border-neutral-300 bg-white p-4 shadow-[3px_3px_0_#d4d4d8] dark:border-neutral-700 dark:bg-neutral-800 dark:shadow-none space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-lg sm:text-xl font-black uppercase tracking-tight text-neutral-900 dark:text-neutral-100">
                        Laporan Masuk
                    </h1>
                    <span class="rounded-md border border-indigo-200 bg-indigo-50 px-2 py-0.5 text-[11px] font-bold text-indigo-700 dark:border-indigo-800 dark:bg-indigo-950/50 dark:text-indigo-300">
                        {{ $scopeLabel }}
                    </span>
                    <span class="inline-flex items-center gap-1.5 rounded-md border border-amber-200 bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-800 dark:border-amber-800/60 dark:bg-amber-950/40 dark:text-amber-300">
                        <span class="h-1.5 w-1.5 rounded-full bg-amber-500" :class="countStatus('Menunggu') > 0 ? 'animate-pulse' : ''"></span>
                        <span><strong class="font-mono" x-text="countStatus('Menunggu')"></strong> Menunggu Moderasi</span>
                    </span>
                </div>

                <!-- Pintasan Aksi Kanan -->
                <div class="flex flex-wrap items-center gap-1.5">
                    <button type="button"
                            @click="toggleMapPanel()"
                            :class="showMapPanel
                                ? 'border-neutral-900 bg-neutral-900 text-white dark:border-indigo-500 dark:bg-indigo-600'
                                : 'border-neutral-300 bg-white text-neutral-700 hover:border-neutral-900 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-200'"
                            class="inline-flex items-center gap-1.5 rounded-lg border px-3 py-1.5 text-xs font-bold transition-colors cursor-pointer">
                        <span x-text="showMapPanel ? 'Sembunyikan Peta' : 'Tampilkan Peta'"></span>
                    </button>

                    <button type="button"
                            @click="refreshData()"
                            class="inline-flex items-center gap-1 rounded-lg border border-neutral-300 bg-white px-3 py-1.5 text-xs font-bold text-neutral-700 hover:border-neutral-900 hover:bg-neutral-50 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-200 transition-colors cursor-pointer">
                        <span>Refresh</span>
                    </button>

                    <a href="{{ route('rekapitulasi') }}"
                       wire:navigate
                       class="inline-flex items-center rounded-lg border-2 border-neutral-900 bg-emerald-600 px-3 py-1.5 text-xs font-black uppercase tracking-wide text-white shadow-[2px_2px_0_#171717] hover:bg-emerald-700 transition-all">
                        Rekap &amp; SPK
                    </a>
                </div>
            </div>

            <!-- Strip 6 Metrik Mini Interaktif (1 Baris Padat — Klik untuk Filter Instan) -->
            <div class="grid grid-cols-3 sm:grid-cols-6 gap-2 pt-2 border-t border-neutral-100 dark:border-neutral-700/70 text-xs">
                <button type="button"
                        @click="setQuickStatus('Semua')"
                        :class="!hasActiveFilter ? 'ring-2 ring-neutral-900 dark:ring-neutral-400' : 'hover:border-neutral-400'"
                        class="text-left rounded-lg border border-neutral-200 bg-neutral-50 px-2.5 py-2 transition-all cursor-pointer dark:border-neutral-700 dark:bg-neutral-900">
                    <span class="block text-[10px] font-bold uppercase text-neutral-500">Total</span>
                    <strong class="font-mono text-base font-black text-neutral-900 dark:text-white" x-text="laporan.length"></strong>
                </button>

                <button type="button"
                        @click="setQuickStatus('Menunggu')"
                        :class="activeTab === 'Menunggu' && !onlyActionable ? 'ring-2 ring-amber-600' : 'hover:border-amber-400'"
                        class="text-left rounded-lg border border-amber-200 bg-amber-50/70 px-2.5 py-2 transition-all cursor-pointer dark:border-amber-900/60 dark:bg-amber-950/30">
                    <span class="block text-[10px] font-bold uppercase text-amber-800 dark:text-amber-400">Menunggu</span>
                    <strong class="font-mono text-base font-black text-amber-900 dark:text-amber-300" x-text="countStatus('Menunggu')"></strong>
                </button>

                <button type="button"
                        @click="toggleQuickEmergency()"
                        :class="activeSeverity === 'darurat' ? 'ring-2 ring-red-600' : 'hover:border-red-400'"
                        class="text-left rounded-lg border border-red-200 bg-red-50/70 px-2.5 py-2 transition-all cursor-pointer dark:border-red-900/60 dark:bg-red-950/30">
                    <span class="block text-[10px] font-bold uppercase text-red-700 dark:text-red-400">Darurat Aktif</span>
                    <strong class="font-mono text-base font-black text-red-800 dark:text-red-300" x-text="countEmergencyActive()"></strong>
                </button>

                <button type="button"
                        @click="setQuickStatus('Voting')"
                        :class="activeTab === 'Voting' ? 'ring-2 ring-blue-600' : 'hover:border-blue-400'"
                        class="text-left rounded-lg border border-blue-200 bg-blue-50/70 px-2.5 py-2 transition-all cursor-pointer dark:border-blue-900/60 dark:bg-blue-950/30">
                    <span class="block text-[10px] font-bold uppercase text-blue-700 dark:text-blue-400">Voting</span>
                    <strong class="font-mono text-base font-black text-blue-800 dark:text-blue-300" x-text="countStatus('Voting')"></strong>
                </button>

                <button type="button"
                        @click="setQuickStatus('Perbaikan')"
                        :class="activeTab === 'Perbaikan' ? 'ring-2 ring-indigo-600' : 'hover:border-indigo-400'"
                        class="text-left rounded-lg border border-indigo-200 bg-indigo-50/70 px-2.5 py-2 transition-all cursor-pointer dark:border-indigo-900/60 dark:bg-indigo-950/30">
                    <span class="block text-[10px] font-bold uppercase text-indigo-700 dark:text-indigo-400">Perbaikan</span>
                    <strong class="font-mono text-base font-black text-indigo-800 dark:text-indigo-300" x-text="countStatus('Perbaikan')"></strong>
                </button>

                <button type="button"
                        @click="setQuickStatus('Selesai')"
                        :class="activeTab === 'Selesai' ? 'ring-2 ring-emerald-600' : 'hover:border-emerald-400'"
                        class="text-left rounded-lg border border-emerald-200 bg-emerald-50/70 px-2.5 py-2 transition-all cursor-pointer dark:border-emerald-900/60 dark:bg-emerald-950/30">
                    <span class="block text-[10px] font-bold uppercase text-emerald-700 dark:text-emerald-400">Selesai</span>
                    <div class="flex items-baseline gap-1">
                        <strong class="font-mono text-base font-black text-emerald-800 dark:text-emerald-300" x-text="countStatus('Selesai')"></strong>
                        <span class="font-mono text-[10px] font-bold text-emerald-700/80 dark:text-emerald-400/80" x-text="`(${completionRatioText})`"></span>
                    </div>
                </button>
            </div>
        </div>

        <!-- Banner Peringatan Ringkas (Hanya Muncul Bila Ada Laporan Darurat Berstatus Menunggu) -->
        <div x-show="countEmergencyPending() > 0"
             x-cloak
             class="flex flex-wrap items-center justify-between gap-2 rounded-xl border-2 border-red-600 bg-red-50 px-4 py-2.5 text-xs shadow-[3px_3px_0_#fca5a5] dark:border-red-700 dark:bg-red-950/40 dark:shadow-none">
            <div class="flex items-center gap-2 font-bold text-red-800 dark:text-red-200">
                <span class="inline-flex h-2 w-2 rounded-full bg-red-600 animate-ping"></span>
                <span>
                    <strong class="font-mono" x-text="countEmergencyPending()"></strong> laporan berdampak <strong>Darurat</strong> menunggu keputusan triage moderasi.
                </span>
            </div>
            <div class="flex items-center gap-1.5">
                <button type="button"
                        @click="activeTab = 'Menunggu'; activeSeverity = 'darurat'; onlyActionable = false; applyFilter(true)"
                        class="rounded-md border border-red-300 bg-white px-2.5 py-1 text-[11px] font-bold text-red-700 hover:border-red-600 dark:border-red-700 dark:bg-neutral-900 dark:text-red-300 cursor-pointer">
                    Filter Darurat
                </button>
                <button type="button"
                        @click="openFirstEmergencyTriage()"
                        class="rounded-md border border-neutral-900 bg-red-600 px-2.5 py-1 text-[11px] font-black uppercase text-white hover:bg-red-700 cursor-pointer">
                    Triage Sekarang &rarr;
                </button>
            </div>
        </div>

        <!-- ================= 2. PANEL PETA SPASIAL & LEGENDA FILTER TERPADU ================= -->
        <div x-show="showMapPanel"
             x-transition.opacity
             class="rounded-xl border-2 border-neutral-300 bg-white p-4 shadow-[3px_3px_0_#d4d4d8] dark:border-neutral-700 dark:bg-neutral-800 dark:shadow-none space-y-3">

            <!-- Filter Pills Status & Legenda Warna Terpadu (Tanpa Box Legenda Duplikat) -->
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap items-center gap-1.5">
                    <button type="button"
                            @click="activeTab = 'Semua'; onlyActionable = false; applyFilter(true)"
                            :class="activeTab === 'Semua' && !onlyActionable
                                ? 'border-neutral-900 bg-neutral-900 text-white dark:border-indigo-500 dark:bg-indigo-600'
                                : 'border-neutral-300 bg-white text-neutral-600 hover:border-neutral-900 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300'"
                            class="inline-flex items-center gap-1 rounded-md border px-2.5 py-1 text-[11px] font-bold transition-colors cursor-pointer">
                        <span>Semua</span>
                        <span class="font-mono text-[10px] opacity-75" x-text="laporan.length"></span>
                    </button>

                    <button type="button"
                            @click="setQuickStatus('Menunggu')"
                            :class="activeTab === 'Menunggu'
                                ? 'border-neutral-900 bg-neutral-900 text-white dark:border-indigo-500 dark:bg-indigo-600'
                                : 'border-neutral-300 bg-white text-neutral-600 hover:border-neutral-900 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300'"
                            class="inline-flex items-center gap-1.5 rounded-md border px-2.5 py-1 text-[11px] font-bold transition-colors cursor-pointer">
                        <span class="h-2 w-2 rounded-full bg-amber-400"></span>
                        <span>Menunggu</span>
                        <span class="font-mono text-[10px] opacity-75" x-text="countStatus('Menunggu')"></span>
                    </button>

                    <button type="button"
                            @click="setQuickStatus('Voting')"
                            :class="activeTab === 'Voting'
                                ? 'border-neutral-900 bg-neutral-900 text-white dark:border-indigo-500 dark:bg-indigo-600'
                                : 'border-neutral-300 bg-white text-neutral-600 hover:border-neutral-900 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300'"
                            class="inline-flex items-center gap-1.5 rounded-md border px-2.5 py-1 text-[11px] font-bold transition-colors cursor-pointer">
                        <span class="h-2 w-2 rounded-full bg-blue-600"></span>
                        <span>Voting</span>
                        <span class="font-mono text-[10px] opacity-75" x-text="countStatus('Voting')"></span>
                    </button>

                    <button type="button"
                            @click="setQuickStatus('Perbaikan')"
                            :class="activeTab === 'Perbaikan'
                                ? 'border-neutral-900 bg-neutral-900 text-white dark:border-indigo-500 dark:bg-indigo-600'
                                : 'border-neutral-300 bg-white text-neutral-600 hover:border-neutral-900 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300'"
                            class="inline-flex items-center gap-1.5 rounded-md border px-2.5 py-1 text-[11px] font-bold transition-colors cursor-pointer">
                        <span class="h-2 w-2 rounded-full bg-indigo-600"></span>
                        <span>Perbaikan</span>
                        <span class="font-mono text-[10px] opacity-75" x-text="countStatus('Perbaikan')"></span>
                    </button>

                    <button type="button"
                            @click="setQuickStatus('Selesai')"
                            :class="activeTab === 'Selesai'
                                ? 'border-neutral-900 bg-neutral-900 text-white dark:border-indigo-500 dark:bg-indigo-600'
                                : 'border-neutral-300 bg-white text-neutral-600 hover:border-neutral-900 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300'"
                            class="inline-flex items-center gap-1.5 rounded-md border px-2.5 py-1 text-[11px] font-bold transition-colors cursor-pointer">
                        <span class="h-2 w-2 rounded-full bg-emerald-600"></span>
                        <span>Selesai</span>
                        <span class="font-mono text-[10px] opacity-75" x-text="countStatus('Selesai')"></span>
                    </button>

                    <button type="button"
                            @click="setQuickStatus('Ditolak')"
                            :class="activeTab === 'Ditolak'
                                ? 'border-neutral-900 bg-neutral-900 text-white dark:border-indigo-500 dark:bg-indigo-600'
                                : 'border-neutral-300 bg-white text-neutral-600 hover:border-neutral-900 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300'"
                            class="inline-flex items-center gap-1.5 rounded-md border px-2.5 py-1 text-[11px] font-bold transition-colors cursor-pointer">
                        <span class="h-2 w-2 rounded-full bg-red-600"></span>
                        <span>Ditolak</span>
                        <span class="font-mono text-[10px] opacity-75" x-text="countStatus('Ditolak')"></span>
                    </button>
                </div>

                <div class="flex items-center gap-2 text-[11px]">
                    <span class="hidden sm:inline-flex items-center gap-1.5 text-neutral-500 dark:text-neutral-400">
                        <span class="inline-flex h-4 px-1 items-center justify-center rounded bg-neutral-900 font-mono text-[9px] font-black text-white">2+</span>
                        <span>Cluster Titik Sama / Beda Lantai</span>
                    </span>
                    <button type="button"
                            @click="fitAllMarkers()"
                            class="rounded-md border border-neutral-300 bg-white px-2.5 py-1 font-bold text-neutral-700 hover:border-neutral-900 hover:bg-neutral-50 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-200 cursor-pointer">
                        Fokus Peta
                    </button>
                </div>
            </div>

            <!-- Canvas Peta Leaflet -->
            <div id="laporan-masuk-map"
                 wire:ignore
                 class="h-[250px] sm:h-[300px] w-full rounded-lg border border-neutral-200 dark:border-neutral-700 relative z-0 bg-neutral-100"></div>
        </div>

        <!-- ================= 3. PANEL DAFTAR & MODERASI LAPORAN MINIMALIS ================= -->
        <div class="rounded-xl border-2 border-neutral-300 bg-white p-4 shadow-[3px_3px_0_#d4d4d8] dark:border-neutral-700 dark:bg-neutral-800 dark:shadow-none space-y-3 flex-1">

            <!-- Toolbar Filter & Pencarian Padat -->
            <div class="flex flex-col gap-2.5 pb-3 border-b border-neutral-100 dark:border-neutral-700/70 text-xs">
                <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center">
                    <!-- Cari -->
                    <div class="sm:col-span-4 relative">
                        <input type="text"
                               x-model="searchQuery"
                               @input="applyFilter(false)"
                               placeholder="Cari kode, judul, gedung/ruangan, pelapor..."
                               class="w-full rounded-lg border border-neutral-300 bg-neutral-50 px-3 py-1.5 pr-7 font-medium text-neutral-900 focus:border-neutral-900 focus:bg-white focus:outline-none dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100" />
                        <button type="button"
                                x-show="searchQuery.length > 0"
                                x-cloak
                                @click="searchQuery = ''; applyFilter(true)"
                                class="absolute right-2 top-1.5 text-neutral-400 hover:text-neutral-900 dark:hover:text-white font-bold cursor-pointer">
                            ✕
                        </button>
                    </div>

                    <!-- Filter Wilayah / Zona -->
                    <div class="sm:col-span-3">
                        <select x-model="activeRegion"
                                @change="applyFilter(true)"
                                aria-label="Filter Wilayah"
                                class="w-full rounded-lg border border-neutral-300 bg-neutral-50 px-2.5 py-1.5 font-semibold text-neutral-900 focus:border-neutral-900 focus:bg-white focus:outline-none dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100">
                            <option value="Semua Area">Semua Wilayah</option>
                            @if (isset($fakultas) && count($fakultas) > 0)
                                <optgroup label="Fakultas">
                                    @foreach ($fakultas as $f)
                                        <option value="{{ $f->nama }}">{{ $f->nama }}</option>
                                    @endforeach
                                </optgroup>
                            @endif
                            @if (isset($prodis) && count($prodis) > 0)
                                <optgroup label="Program Studi">
                                    @foreach ($prodis as $p)
                                        <option value="{{ $p->nama }}">{{ $p->nama }}</option>
                                    @endforeach
                                </optgroup>
                            @endif
                        </select>
                    </div>

                    <!-- Filter Tingkat Dampak -->
                    <div class="sm:col-span-2">
                        <select x-model="activeSeverity"
                                @change="applyFilter(true)"
                                aria-label="Filter Tingkat Dampak"
                                class="w-full rounded-lg border border-neutral-300 bg-neutral-50 px-2.5 py-1.5 font-semibold text-neutral-900 focus:border-neutral-900 focus:bg-white focus:outline-none dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100">
                            <option value="Semua">Semua Dampak</option>
                            <option value="darurat">Darurat</option>
                            <option value="sedang">Sedang</option>
                            <option value="ringan">Ringan</option>
                        </select>
                    </div>

                    <!-- Urutan Tampilan -->
                    <div class="sm:col-span-3">
                        <select x-model="sortBy"
                                @change="currentPage = 1"
                                aria-label="Urutkan Laporan"
                                class="w-full rounded-lg border border-neutral-300 bg-neutral-50 px-2.5 py-1.5 font-semibold text-neutral-900 focus:border-neutral-900 focus:bg-white focus:outline-none dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100">
                            <option value="terbaru">Urutkan: Terbaru</option>
                            <option value="prioritas">Urutkan: Prioritas Triage</option>
                            <option value="dukungan">Urutkan: Dukungan Terbanyak</option>
                        </select>
                    </div>
                </div>

                <!-- Baris Chip Pintas Khusus Operasional Laporan Masuk -->
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <button type="button"
                                @click="toggleActionableFilter()"
                                :class="onlyActionable
                                    ? 'border-neutral-900 bg-neutral-900 text-white dark:border-indigo-500 dark:bg-indigo-600'
                                    : 'border-neutral-300 bg-white text-neutral-600 hover:border-neutral-900 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300'"
                                class="inline-flex items-center gap-1.5 rounded-md border px-2.5 py-1 text-[11px] font-bold transition-colors cursor-pointer">
                            <span>Perlu Tindak</span>
                            <span class="font-mono text-[10px] opacity-80" x-text="countActionable()"></span>
                        </button>

                        <button type="button"
                                @click="toggleSupportFilter()"
                                :class="onlyWithSupport
                                    ? 'border-neutral-900 bg-neutral-900 text-white dark:border-indigo-500 dark:bg-indigo-600'
                                    : 'border-neutral-300 bg-white text-neutral-600 hover:border-neutral-900 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300'"
                                class="inline-flex items-center gap-1.5 rounded-md border px-2.5 py-1 text-[11px] font-bold transition-colors cursor-pointer">
                            <span>Didukung Warga / Foto Tambahan</span>
                            <span class="font-mono text-[10px] opacity-80" x-text="countSupportedReports()"></span>
                        </button>

                        <button type="button"
                                x-show="hasActiveFilter"
                                x-cloak
                                @click="resetFilters(true)"
                                class="inline-flex items-center gap-1 rounded-md border border-neutral-300 bg-neutral-100 px-2.5 py-1 text-[11px] font-bold text-neutral-700 hover:bg-neutral-200 dark:border-neutral-600 dark:bg-neutral-700 dark:text-neutral-200 cursor-pointer">
                            <span>Reset Filter ✕</span>
                        </button>
                    </div>

                    <span class="text-[11px] text-neutral-500 dark:text-neutral-400">
                        Menampilkan <strong class="font-mono text-neutral-900 dark:text-white" x-text="filteredLaporan.length"></strong> dari
                        <strong class="font-mono text-neutral-900 dark:text-white" x-text="laporan.length"></strong> laporan
                    </span>
                </div>
            </div>

            <!-- Empty State -->
            <template x-if="filteredLaporan.length === 0">
                <div class="rounded-lg border-2 border-dashed border-neutral-200 bg-neutral-50/60 py-10 px-4 text-center text-xs space-y-2 dark:border-neutral-700 dark:bg-neutral-900/50">
                    <p class="font-bold text-neutral-700 dark:text-neutral-300">Tidak ada laporan yang cocok dengan filter saat ini.</p>
                    <button type="button"
                            x-show="hasActiveFilter"
                            @click="resetFilters(true)"
                            class="rounded-lg border border-neutral-300 bg-white px-3 py-1.5 font-bold text-neutral-700 hover:border-neutral-900 dark:border-neutral-600 dark:bg-neutral-800 dark:text-neutral-200 cursor-pointer">
                        Tampilkan Semua Laporan
                    </button>
                </div>
            </template>

            <!-- TAMPILAN MOBILE (< md): KARTU OPERASIONAL RINGKAS -->
            <div x-show="filteredLaporan.length > 0" class="md:hidden space-y-2">
                <template x-for="item in paginatedLaporan" :key="'mob-' + item.id">
                    <div :class="Number(focusedReportId) === Number(item.id)
                            ? 'border-neutral-900 bg-white dark:border-indigo-500 dark:bg-neutral-900'
                            : 'border-neutral-200 bg-neutral-50/70 dark:border-neutral-700 dark:bg-neutral-900/70'"
                         class="rounded-lg border p-3 text-xs space-y-2 transition-colors">
                        <div class="flex items-start gap-2.5">
                            <img :src="item.fotoUrl"
                                 :alt="item.judul"
                                 @click="openPhotoPreview(item.fotoUrl, item.judul, 'Foto Bukti Utama — ' + (item.namaPelapor || 'Pelapor Utama'))"
                                 class="h-12 w-12 rounded-md border border-neutral-300 dark:border-neutral-700 object-cover shrink-0 cursor-zoom-in bg-neutral-100" />
                            <div class="min-w-0 flex-1 space-y-1">
                                <div class="flex items-center justify-between gap-1.5">
                                    <span class="font-mono font-black text-neutral-900 dark:text-white" x-text="item.kode"></span>
                                    <span class="text-[10px] text-neutral-400" x-text="item.waktuRelatif || item.tanggal"></span>
                                </div>
                                <div class="font-bold text-neutral-900 dark:text-neutral-100 leading-snug" x-text="item.judul"></div>
                                <div class="text-[11px] font-semibold text-neutral-600 dark:text-neutral-300 truncate"
                                     x-text="`${item.kategori || 'Umum'}${item.detailKategori ? ' • ' + item.detailKategori : ''}`"></div>
                                <div class="text-[11px] text-neutral-500 dark:text-neutral-400 truncate" x-text="item.lokasiFisik"></div>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="rounded border px-1.5 py-0.5 text-[10px] font-extrabold uppercase"
                                  :class="severityBadgeClass(getEffectiveSeverity(item))"
                                  x-text="severityText(getEffectiveSeverity(item))"></span>
                            <span class="rounded border px-1.5 py-0.5 text-[10px] font-bold"
                                  :class="statusBadgeClass(item.status)"
                                  x-text="item.status"></span>
                            <template x-if="Number(item.setujuCount || item.voting || 0) > 0">
                                <span class="rounded border border-emerald-300 bg-emerald-50 px-1.5 py-0.5 text-[10px] font-bold text-emerald-800 dark:border-emerald-700/50 dark:bg-emerald-950/40 dark:text-emerald-300"
                                      x-text="item.status === 'Menunggu' ? `+${item.setujuCount} Dukungan Awal` : `${item.voting} Setuju`"></span>
                            </template>
                            <template x-if="Number(item.supportingPhotosCount || 0) > 0">
                                <span class="rounded border border-indigo-200 bg-indigo-50 px-1.5 py-0.5 text-[10px] font-bold text-indigo-700 dark:border-indigo-700/50 dark:bg-indigo-950/40 dark:text-indigo-300"
                                      x-text="`+${item.supportingPhotosCount} Foto`"></span>
                            </template>
                        </div>

                        <div class="flex items-center justify-between gap-2 pt-2 border-t border-neutral-200/70 dark:border-neutral-700/70">
                            <button type="button"
                                    @click="focusReportOnMap(item)"
                                    class="rounded border border-neutral-300 bg-white px-2.5 py-1 text-[10px] font-bold text-neutral-700 hover:border-neutral-900 dark:border-neutral-600 dark:bg-neutral-800 dark:text-neutral-300 cursor-pointer">
                                Fokus Peta
                            </button>
                            <button type="button"
                                    @click="openReportAction(item)"
                                    :class="item.status === 'Menunggu'
                                        ? 'border-neutral-900 bg-amber-400 text-neutral-900 font-black uppercase'
                                        : 'border-neutral-900 bg-neutral-900 text-white dark:border-indigo-500 dark:bg-indigo-600 font-bold'"
                                    class="rounded border px-3 py-1 text-[10px] cursor-pointer"
                                    x-text="item.status === 'Menunggu' ? 'Triage →' : 'Kelola →'"></button>
                        </div>
                    </div>
                </template>
            </div>

            <!-- TAMPILAN DESKTOP (>= md): TABEL MINIMALIS RAPI -->
            <div x-show="filteredLaporan.length > 0" class="hidden md:block overflow-x-auto rounded-lg border border-neutral-200 dark:border-neutral-700">
                <table class="w-full border-collapse text-left text-xs">
                    <thead>
                        <tr class="border-b-2 border-neutral-900 bg-neutral-100 text-[10px] font-black uppercase tracking-wider text-neutral-800 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-200">
                            <th scope="col" class="px-3 py-2.5">LAPORAN &amp; KATEGORI</th>
                            <th scope="col" class="px-3 py-2.5">LOKASI &amp; WILAYAH</th>
                            <th scope="col" class="px-3 py-2.5">TINGKAT DAMPAK</th>
                            <th scope="col" class="px-3 py-2.5">PELAPOR &amp; DUKUNGAN</th>
                            <th scope="col" class="px-3 py-2.5">STATUS</th>
                            <th scope="col" class="px-3 py-2.5 text-right">AKSI</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200 dark:divide-neutral-700">
                        <template x-for="item in paginatedLaporan" :key="'row-' + item.id">
                            <tr :class="[
                                    Number(focusedReportId) === Number(item.id) ? 'bg-indigo-50/70 dark:bg-indigo-950/30' : 'hover:bg-neutral-50/80 dark:hover:bg-neutral-700/30',
                                    item.status === 'Menunggu' && getEffectiveSeverity(item) === 'darurat' ? 'bg-red-50/35 dark:bg-red-950/15' : ''
                                ]"
                                class="transition-colors align-top">

                                <!-- 1. Laporan & Kategori -->
                                <td class="px-3 py-3">
                                    <div class="flex items-start gap-2.5">
                                        <img :src="item.fotoUrl"
                                             :alt="item.judul"
                                             @click="openPhotoPreview(item.fotoUrl, item.judul, 'Foto Bukti Utama — ' + (item.namaPelapor || 'Pelapor Utama'))"
                                             title="Klik untuk memperbesar foto bukti utama"
                                             class="h-11 w-11 rounded-lg border border-neutral-200 dark:border-neutral-700 object-cover shrink-0 cursor-zoom-in bg-neutral-100" />
                                        <div class="min-w-0 space-y-0.5">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <span class="font-mono text-[11px] font-black text-neutral-900 dark:text-white" x-text="item.kode"></span>
                                                <span class="text-[10px] text-neutral-400" x-text="item.waktuRelatif || item.tanggal"></span>
                                            </div>
                                            <div class="font-bold text-neutral-900 dark:text-neutral-100 leading-snug line-clamp-1"
                                                 :title="item.judul"
                                                 x-text="item.judul"></div>
                                            <div class="text-[11px] text-neutral-500 dark:text-neutral-400 truncate max-w-[260px]"
                                                 x-text="`${item.kategori || 'Umum'}${item.detailKategori ? ' • ' + item.detailKategori : ''}`"></div>
                                        </div>
                                    </div>
                                </td>

                                <!-- 2. Lokasi & Wilayah -->
                                <td class="px-3 py-3">
                                    <div class="space-y-0.5 max-w-[230px]">
                                        <div class="font-bold text-neutral-800 dark:text-neutral-200 line-clamp-1"
                                             :title="item.lokasiFisik"
                                             x-text="item.lokasiFisik || '-'"></div>
                                        <div class="text-[11px] text-neutral-500 dark:text-neutral-400 truncate"
                                             x-text="item.statusGeofence || 'Kawasan Kampus UNTAN'"></div>
                                        <div class="flex items-center gap-2 pt-0.5">
                                            <button type="button"
                                                    @click="focusReportOnMap(item)"
                                                    class="text-[10px] font-bold text-indigo-600 hover:underline dark:text-indigo-400 cursor-pointer">
                                                Fokus Peta
                                            </button>
                                            <span class="font-mono text-[10px] text-neutral-400"
                                                  x-text="`${Number(item.lat).toFixed(4)}, ${Number(item.lng).toFixed(4)}`"></span>
                                        </div>
                                    </div>
                                </td>

                                <!-- 3. Tingkat Dampak -->
                                <td class="px-3 py-3">
                                    <div class="flex flex-col items-start gap-1">
                                        <span class="rounded border px-2 py-0.5 text-[10px] font-extrabold uppercase"
                                              :class="severityBadgeClass(getEffectiveSeverity(item))"
                                              x-text="severityText(getEffectiveSeverity(item))"></span>
                                        <span class="text-[10px] text-neutral-500 dark:text-neutral-400"
                                              x-text="item.isSeverityVerified
                                                  ? (item.verifiedSeverityLevel !== getInitialSeverity(item) ? `✓ Admin (Awal: ${severityText(getInitialSeverity(item))})` : '✓ Terverifikasi Admin')
                                                  : 'Penilaian Pelapor'"></span>
                                    </div>
                                </td>

                                <!-- 4. Pelapor & Dukungan -->
                                <td class="px-3 py-3">
                                    <div class="space-y-1 max-w-[210px]">
                                        <div class="truncate font-semibold text-neutral-800 dark:text-neutral-200"
                                             :title="item.emailPelapor"
                                             x-text="item.namaPelapor || item.emailPelapor || 'Anonim'"></div>
                                        <div class="flex flex-wrap items-center gap-1">
                                            <template x-if="item.status === 'Menunggu' && Number(item.setujuCount || 0) > 0">
                                                <span class="rounded border border-amber-300 bg-amber-50 px-1.5 py-0.5 text-[10px] font-bold text-amber-900 dark:border-amber-700/50 dark:bg-amber-950/40 dark:text-amber-300"
                                                      x-text="`+${item.setujuCount} Dukungan Awal`"></span>
                                            </template>
                                            <template x-if="item.status !== 'Menunggu' && Number(item.voting || 0) > 0">
                                                <span class="rounded border border-emerald-300 bg-emerald-50 px-1.5 py-0.5 text-[10px] font-bold text-emerald-800 dark:border-emerald-700/50 dark:bg-emerald-950/40 dark:text-emerald-300"
                                                      x-text="`${item.voting} Setuju`"></span>
                                            </template>
                                            <template x-if="Number(item.supportingPhotosCount || 0) > 0">
                                                <span class="rounded border border-indigo-200 bg-indigo-50 px-1.5 py-0.5 text-[10px] font-bold text-indigo-700 dark:border-indigo-700/50 dark:bg-indigo-950/40 dark:text-indigo-300"
                                                      x-text="`${item.supportingPhotosCount} Foto Bukti`"></span>
                                            </template>
                                            <template x-if="!hasSupportOrEvidence(item)">
                                                <span class="text-[10px] text-neutral-400">Pelapor tunggal</span>
                                            </template>
                                        </div>
                                    </div>
                                </td>

                                <!-- 5. Status & SPK -->
                                <td class="px-3 py-3">
                                    <div class="flex flex-col items-start gap-1">
                                        <span class="rounded border px-2 py-0.5 text-[10px] font-bold"
                                              :class="statusBadgeClass(item.status)"
                                              x-text="item.status"></span>
                                        <template x-if="item.nomorSPK">
                                            <span class="font-mono text-[10px] font-bold text-indigo-700 dark:text-indigo-300 truncate max-w-[140px]"
                                                  :title="item.nomorSPK"
                                                  x-text="item.nomorSPK"></span>
                                        </template>
                                    </div>
                                </td>

                                <!-- 6. Aksi -->
                                <td class="px-3 py-3 text-right whitespace-nowrap">
                                    <template x-if="item.status === 'Menunggu'">
                                        <button type="button"
                                                @click="openModerasiModal(item)"
                                                class="inline-flex items-center gap-1 rounded-lg border-2 border-neutral-900 bg-amber-400 px-2.5 py-1 text-[11px] font-black uppercase tracking-wide text-neutral-900 shadow-[2px_2px_0_#171717] hover:bg-amber-500 transition-all cursor-pointer">
                                            <span>Triage</span>
                                        </button>
                                    </template>
                                    <template x-if="item.status !== 'Menunggu'">
                                        <button type="button"
                                                @click="openDetailModal(item)"
                                                class="inline-flex items-center gap-1 rounded-lg border border-neutral-300 bg-white px-2.5 py-1 text-[11px] font-bold text-neutral-800 hover:border-neutral-900 hover:bg-neutral-50 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-200 dark:hover:border-neutral-400 transition-colors cursor-pointer">
                                            <span>Kelola</span>
                                        </button>
                                    </template>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <!-- Footer Paginasi Minimalis -->
            <div x-show="filteredLaporan.length > 0"
                 class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 pt-2 text-xs text-neutral-500 dark:text-neutral-400">
                <div class="flex items-center gap-2">
                    <span>
                        Baris <strong class="font-mono text-neutral-900 dark:text-white" x-text="startData"></strong>&ndash;<strong class="font-mono text-neutral-900 dark:text-white" x-text="endData"></strong>
                        dari <strong class="font-mono text-neutral-900 dark:text-white" x-text="filteredLaporan.length"></strong>
                    </span>
                    <select x-model.number="perPage"
                            @change="currentPage = 1"
                            aria-label="Jumlah baris per halaman"
                            class="rounded border border-neutral-300 bg-neutral-50 px-2 py-0.5 text-[11px] font-bold text-neutral-700 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-200">
                        <option :value="10">10 / hal</option>
                        <option :value="25">25 / hal</option>
                        <option :value="50">50 / hal</option>
                    </select>
                </div>

                <div class="inline-flex items-center gap-1.5">
                    <button type="button"
                            @click="if (currentPage > 1) currentPage--"
                            :disabled="currentPage <= 1"
                            class="rounded-lg border border-neutral-300 bg-white px-2.5 py-1 text-[11px] font-bold text-neutral-700 hover:border-neutral-900 disabled:opacity-40 disabled:cursor-not-allowed dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-200 cursor-pointer">
                        &larr; Prev
                    </button>
                    <span class="px-2 font-mono text-[11px] font-bold text-neutral-700 dark:text-neutral-300"
                          x-text="`${currentPage} / ${maxPage}`"></span>
                    <button type="button"
                            @click="if (currentPage < maxPage) currentPage++"
                            :disabled="currentPage >= maxPage"
                            class="rounded-lg border border-neutral-300 bg-white px-2.5 py-1 text-[11px] font-bold text-neutral-700 hover:border-neutral-900 disabled:opacity-40 disabled:cursor-not-allowed dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-200 cursor-pointer">
                        Next &rarr;
                    </button>
                </div>
            </div>
        </div>

        <!-- ================= 4. MODAL A: TRIAGE & MODERASI AWAL (MINIMALIS SERAGAM DASHBOARD) ================= -->
        <div x-show="showModerasiModal"
             x-transition.opacity
             x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center bg-black/55 p-4">
            <div @click.away="closeModerasiModal()"
                 class="w-full max-w-4xl max-h-[90vh] overflow-y-auto rounded-xl border-2 border-neutral-900 bg-white p-5 shadow-[6px_6px_0_#171717] dark:border-neutral-600 dark:bg-neutral-800 space-y-4 text-xs">

                <!-- Header Modal -->
                <div class="flex items-start justify-between gap-3 pb-3 border-b border-neutral-200 dark:border-neutral-700">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="font-mono text-xs font-black text-indigo-600 dark:text-indigo-400" x-text="selectedReport?.kode"></span>
                            <span class="rounded border px-1.5 py-0.5 text-[10px] font-extrabold uppercase"
                                  :class="severityBadgeClass(getInitialSeverity(selectedReport))"
                                  x-text="`Awal: ${severityText(getInitialSeverity(selectedReport))}`"></span>
                            <span class="rounded border px-1.5 py-0.5 text-[10px] font-bold"
                                  :class="statusBadgeClass('Menunggu')">
                                Menunggu Moderasi
                            </span>
                            <span class="text-[11px] text-neutral-400" x-text="selectedReport?.tanggalLengkap || selectedReport?.tanggal"></span>
                        </div>
                        <h3 class="mt-1 text-sm sm:text-base font-black text-neutral-900 dark:text-white leading-snug" x-text="selectedReport?.judul"></h3>
                    </div>
                    <button type="button"
                            @click="closeModerasiModal()"
                            class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-md text-xs font-bold text-neutral-500 hover:bg-neutral-100 hover:text-neutral-900 dark:hover:bg-neutral-700 cursor-pointer">
                        ✕
                    </button>
                </div>

                <template x-if="selectedReport">
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">

                        <!-- KIRI (5/12): BUKTI VISUAL, PETA GEOTAG, & DUKUNGAN AWAL -->
                        <div class="lg:col-span-5 space-y-3">
                            <!-- Foto Bukti Utama -->
                            <div class="rounded-lg border border-neutral-200 bg-neutral-50 p-2.5 dark:border-neutral-700 dark:bg-neutral-900 space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[10px] font-black uppercase tracking-wider text-neutral-500">Foto Bukti Utama</span>
                                    <span class="rounded bg-neutral-900 px-1.5 py-0.5 text-[10px] font-bold text-white dark:bg-neutral-700">Pelapor Utama</span>
                                </div>
                                <div class="relative h-44 w-full overflow-hidden rounded-md border border-neutral-200 bg-neutral-200 dark:border-neutral-700">
                                    <img :src="selectedReport.fotoUrl"
                                         :alt="selectedReport.judul"
                                         @click="openPhotoPreview(selectedReport.fotoUrl, selectedReport.judul, 'Foto Bukti Utama — ' + (selectedReport.namaPelapor || 'Pelapor Utama'))"
                                         class="h-full w-full object-cover cursor-zoom-in" />
                                    <button type="button"
                                            @click="openPhotoPreview(selectedReport.fotoUrl, selectedReport.judul, 'Foto Bukti Utama — ' + (selectedReport.namaPelapor || 'Pelapor Utama'))"
                                            class="absolute bottom-2 right-2 rounded bg-black/80 px-2 py-1 text-[10px] font-bold text-white hover:bg-black cursor-pointer">
                                        Perbesar
                                    </button>
                                </div>
                            </div>

                            <!-- Peta Geotag Ringkas -->
                            <div class="rounded-lg border border-neutral-200 bg-neutral-50 p-2.5 dark:border-neutral-700 dark:bg-neutral-900 space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[10px] font-black uppercase tracking-wider text-neutral-500">Titik Koordinat Pelapor</span>
                                    <span class="font-mono text-[10px] text-neutral-500"
                                          x-text="`${Number(selectedReport.lat).toFixed(5)}, ${Number(selectedReport.lng).toFixed(5)}`"></span>
                                </div>
                                <div id="modal-moderasi-map"
                                     wire:ignore
                                     class="h-36 w-full rounded-md border border-neutral-300 dark:border-neutral-700 bg-neutral-200 relative z-0"></div>
                                <div class="text-[11px] font-bold text-emerald-700 dark:text-emerald-400"
                                     x-text="`Wilayah: ${selectedReport.statusGeofence || 'Kawasan Kampus UNTAN'}`"></div>
                            </div>

                            <!-- Dukungan Awal & Bukti Pelapor Pendukung -->
                            <div class="rounded-lg border border-neutral-200 bg-neutral-50 p-2.5 dark:border-neutral-700 dark:bg-neutral-900 space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[10px] font-black uppercase tracking-wider text-neutral-500">Pelapor Pendukung</span>
                                    <div class="flex items-center gap-1 text-[10px] font-bold">
                                        <span class="rounded border border-emerald-300 bg-emerald-50 px-1.5 py-0.5 text-emerald-800 dark:border-emerald-700/50 dark:bg-emerald-950/40 dark:text-emerald-300"
                                              x-text="`${selectedReport.setujuCount || 0} Dukungan`"></span>
                                        <span x-show="(selectedReport.supportingPhotosCount || 0) > 0"
                                              class="rounded border border-indigo-200 bg-indigo-50 px-1.5 py-0.5 text-indigo-700 dark:border-indigo-700/50 dark:bg-indigo-950/40 dark:text-indigo-300"
                                              x-text="`${selectedReport.supportingPhotosCount || 0} Foto`"></span>
                                    </div>
                                </div>

                                <template x-if="!(selectedReport.supportingVotes || []).length">
                                    <p class="text-[11px] text-neutral-400">Belum ada dukungan tambahan dari mahasiswa lain.</p>
                                </template>

                                <template x-if="(selectedReport.supportingVotes || []).length > 0">
                                    <div class="max-h-44 overflow-y-auto space-y-2 pr-0.5">
                                        <template x-for="(sv, svIdx) in selectedReport.supportingVotes" :key="'triage-sv-' + sv.id">
                                            <div class="rounded border border-neutral-200 bg-white p-2 dark:border-neutral-700 dark:bg-neutral-800 space-y-1.5">
                                                <div class="flex items-center justify-between gap-1">
                                                    <span class="font-bold text-neutral-800 dark:text-neutral-200 truncate" x-text="sv.supporterName"></span>
                                                    <span class="text-[10px] text-neutral-400 shrink-0" x-text="sv.tanggal"></span>
                                                </div>
                                                <div class="flex flex-wrap items-center gap-1 text-[10px]">
                                                    <span class="rounded bg-amber-50 border border-amber-200 px-1.5 py-0.2 font-bold text-amber-800 dark:bg-amber-950/50 dark:border-amber-700/50 dark:text-amber-300"
                                                          x-text="sv.sourceLabel"></span>
                                                    <template x-if="sv.distanceMeters !== null">
                                                        <span class="font-mono text-neutral-500" x-text="`±${sv.distanceMeters}m`"></span>
                                                    </template>
                                                </div>
                                                <template x-if="sv.comment">
                                                    <p class="text-[11px] text-neutral-600 dark:text-neutral-300 italic" x-text="`&quot;${sv.comment}&quot;`"></p>
                                                </template>
                                                <template x-if="sv.hasPhoto && sv.photoUrl">
                                                    <div class="flex items-center gap-2 pt-0.5">
                                                        <img :src="sv.photoUrl"
                                                             @click="openPhotoPreview(sv.photoUrl, 'Bukti Pendukung #' + (svIdx + 1) + ' — ' + selectedReport.judul, sv.sourceLabel + ' (' + sv.supporterName + ')')"
                                                             class="h-12 w-16 rounded border border-neutral-300 object-cover cursor-zoom-in shrink-0" />
                                                        <button type="button"
                                                                @click="openPhotoPreview(sv.photoUrl, 'Bukti Pendukung #' + (svIdx + 1) + ' — ' + selectedReport.judul, sv.sourceLabel + ' (' + sv.supporterName + ')')"
                                                                class="rounded border border-neutral-300 bg-neutral-50 px-2 py-1 text-[10px] font-bold text-neutral-800 hover:border-neutral-900 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-200 cursor-pointer">
                                                            Buka Foto Pendukung
                                                        </button>
                                                    </div>
                                                </template>
                                            </div>
                                        </template>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <!-- KANAN (7/12): RINCIAN INTI & FORM KEPUTUSAN TRIAGE -->
                        <div class="lg:col-span-7 space-y-3.5">
                            <!-- Grid Metadata Ringkas -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 rounded-lg border border-neutral-200 bg-neutral-50 p-3 dark:border-neutral-700 dark:bg-neutral-900">
                                <div>
                                    <span class="text-[10px] font-bold uppercase text-neutral-400 block">Pelapor Utama</span>
                                    <strong class="text-neutral-900 dark:text-white" x-text="selectedReport.namaPelapor || 'Anonim'"></strong>
                                    <span class="block text-[10px] text-neutral-500 truncate" x-text="selectedReport.emailPelapor || '-'"></span>
                                </div>
                                <div>
                                    <span class="text-[10px] font-bold uppercase text-neutral-400 block">Kategori &amp; Objek</span>
                                    <strong class="text-neutral-900 dark:text-white" x-text="selectedReport.kategori || 'Umum'"></strong>
                                    <span class="block text-[10px] text-neutral-500" x-text="selectedReport.detailKategori || '-'"></span>
                                </div>
                                <div class="sm:col-span-2">
                                    <span class="text-[10px] font-bold uppercase text-neutral-400 block">Lokasi Fisik</span>
                                    <strong class="text-neutral-900 dark:text-white" x-text="selectedReport.lokasiFisik || '-'"></strong>
                                    <template x-if="selectedReport.gedungNama || selectedReport.lantai || selectedReport.ruangan">
                                        <span class="block text-[10px] font-semibold text-indigo-600 dark:text-indigo-400"
                                              x-text="[selectedReport.gedungNama, selectedReport.lantai, selectedReport.ruangan].filter(Boolean).join(' • ')"></span>
                                    </template>
                                </div>
                                <template x-if="selectedReport.catatanPelapor">
                                    <div class="sm:col-span-2 pt-1.5 border-t border-neutral-200/80 dark:border-neutral-700">
                                        <span class="text-[10px] font-bold uppercase text-neutral-400 block">Catatan Pelapor</span>
                                        <p class="mt-0.5 text-neutral-700 dark:text-neutral-300" x-text="selectedReport.catatanPelapor"></p>
                                    </div>
                                </template>
                            </div>

                            <!-- 1. Verifikasi Tingkat Dampak -->
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between gap-2">
                                    <label class="text-[11px] font-black uppercase tracking-wide text-neutral-800 dark:text-neutral-200">
                                        1. Verifikasi Tingkat Dampak
                                    </label>
                                    <span class="text-[10px] text-neutral-400">Penilaian awal pelapor tetap tersimpan</span>
                                </div>
                                <div class="grid grid-cols-3 gap-2">
                                    <button type="button"
                                            @click="verifiedSeverityInput = 'ringan'"
                                            :class="verifiedSeverityInput === 'ringan'
                                                ? 'border-2 border-emerald-600 bg-emerald-50 text-emerald-900 font-black dark:bg-emerald-950/60 dark:text-emerald-200'
                                                : 'border border-neutral-300 bg-white text-neutral-600 hover:border-neutral-900 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300'"
                                            class="rounded-lg px-3 py-2 text-center transition cursor-pointer">
                                        Ringan
                                    </button>
                                    <button type="button"
                                            @click="verifiedSeverityInput = 'sedang'"
                                            :class="verifiedSeverityInput === 'sedang'
                                                ? 'border-2 border-amber-500 bg-amber-50 text-amber-900 font-black dark:bg-amber-950/60 dark:text-amber-200'
                                                : 'border border-neutral-300 bg-white text-neutral-600 hover:border-neutral-900 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300'"
                                            class="rounded-lg px-3 py-2 text-center transition cursor-pointer">
                                        Sedang
                                    </button>
                                    <button type="button"
                                            @click="verifiedSeverityInput = 'darurat'"
                                            :class="verifiedSeverityInput === 'darurat'
                                                ? 'border-2 border-red-600 bg-red-50 text-red-900 font-black dark:bg-red-950/60 dark:text-red-200'
                                                : 'border border-neutral-300 bg-white text-neutral-600 hover:border-neutral-900 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300'"
                                            class="rounded-lg px-3 py-2 text-center transition cursor-pointer">
                                        Darurat
                                    </button>
                                </div>
                                <p x-show="verifiedSeverityInput === 'darurat'"
                                   x-cloak
                                   class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1.5 text-[11px] font-semibold text-red-800 dark:border-red-800/60 dark:bg-red-950/40 dark:text-red-200">
                                    Dampak Darurat membahayakan keselamatan — disarankan memilih jalur <strong>Bypass ke Perbaikan BMN</strong> bila bukti valid.
                                </p>
                            </div>

                            <!-- 2. Keputusan Moderasi Triage -->
                            <div class="space-y-2">
                                <label class="block text-[11px] font-black uppercase tracking-wide text-neutral-800 dark:text-neutral-200">
                                    2. Keputusan Triage Admin
                                </label>

                                <div class="grid grid-cols-1 gap-2">
                                    <!-- Opsi Publish -->
                                    <div @click="keputusanModerasi = 'publish'"
                                         :class="keputusanModerasi === 'publish'
                                             ? 'border-2 border-blue-600 bg-blue-50/50 dark:bg-blue-950/30'
                                             : 'border border-neutral-300 bg-white hover:border-neutral-900 dark:border-neutral-700 dark:bg-neutral-900'"
                                         class="rounded-lg p-2.5 cursor-pointer transition-colors">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="font-bold text-neutral-900 dark:text-white">Terbitkan ke Voting Publik</span>
                                            <span class="rounded bg-blue-100 px-1.5 py-0.5 text-[10px] font-bold text-blue-800 dark:bg-blue-900/60 dark:text-blue-200">Status &rarr; Voting</span>
                                        </div>
                                        <p class="mt-0.5 text-[11px] text-neutral-500 dark:text-neutral-400">Laporan tampil di peta validasi untuk mengumpulkan dukungan warga kampus di sekitar lokasi.</p>

                                        <div x-show="keputusanModerasi === 'publish'" @click.stop class="mt-2.5 pt-2 border-t border-blue-200/70 dark:border-blue-800/60 flex flex-wrap items-center justify-between gap-2">
                                            <div class="flex items-center gap-1.5">
                                                <span class="text-[11px] font-bold text-neutral-700 dark:text-neutral-300">Radius Voting:</span>
                                                <input type="number"
                                                       min="5"
                                                       max="1000"
                                                       x-model.number="votingRadius"
                                                       class="w-20 rounded border border-neutral-300 bg-white px-2 py-1 font-mono text-xs font-bold text-neutral-900 focus:border-neutral-900 focus:outline-none dark:border-neutral-600 dark:bg-neutral-800 dark:text-white" />
                                                <span class="text-[11px] text-neutral-500">meter</span>
                                            </div>
                                            <div class="flex items-center gap-1">
                                                <template x-for="preset in [20, 35, 50, 100]" :key="preset">
                                                    <button type="button"
                                                            @click="votingRadius = preset"
                                                            :class="Number(votingRadius) === preset
                                                                ? 'bg-neutral-900 text-white border-neutral-900 dark:bg-blue-600 dark:border-blue-500'
                                                                : 'bg-white text-neutral-700 border-neutral-300 hover:border-neutral-900 dark:bg-neutral-800 dark:text-neutral-300 dark:border-neutral-600'"
                                                            class="rounded border px-2 py-0.5 font-mono text-[10px] font-bold cursor-pointer"
                                                            x-text="preset + 'm'"></button>
                                                </template>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Opsi Bypass -->
                                    <div @click="keputusanModerasi = 'bypass'"
                                         :class="keputusanModerasi === 'bypass'
                                             ? 'border-2 border-indigo-600 bg-indigo-50/50 dark:bg-indigo-950/30'
                                             : 'border border-neutral-300 bg-white hover:border-neutral-900 dark:border-neutral-700 dark:bg-neutral-900'"
                                         class="rounded-lg p-2.5 cursor-pointer transition-colors">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="font-bold text-neutral-900 dark:text-white">Bypass Langsung ke Perbaikan BMN</span>
                                            <span class="rounded bg-indigo-100 px-1.5 py-0.5 text-[10px] font-bold text-indigo-800 dark:bg-indigo-900/60 dark:text-indigo-200">Status &rarr; Perbaikan</span>
                                        </div>
                                        <p class="mt-0.5 text-[11px] text-neutral-500 dark:text-neutral-400">Lewati tahap voting publik untuk kerusakan darurat, mendesak, atau sudah terverifikasi jelas.</p>
                                    </div>

                                    <!-- Opsi Reject -->
                                    <div @click="keputusanModerasi = 'reject'"
                                         :class="keputusanModerasi === 'reject'
                                             ? 'border-2 border-red-600 bg-red-50/50 dark:bg-red-950/30'
                                             : 'border border-neutral-300 bg-white hover:border-neutral-900 dark:border-neutral-700 dark:bg-neutral-900'"
                                         class="rounded-lg p-2.5 cursor-pointer transition-colors">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="font-bold text-red-700 dark:text-red-300">Tolak Laporan</span>
                                            <span class="rounded bg-red-100 px-1.5 py-0.5 text-[10px] font-bold text-red-800 dark:bg-red-900/60 dark:text-red-200">Status &rarr; Ditolak</span>
                                        </div>
                                        <p class="mt-0.5 text-[11px] text-neutral-500 dark:text-neutral-400">Foto bukti tidak valid, objek tidak jelas, atau laporan tidak memenuhi ketentuan.</p>
                                    </div>
                                </div>
                            </div>

                            <!-- 3. Catatan Moderasi -->
                            <div class="space-y-1">
                                <label class="block text-[11px] font-black uppercase tracking-wide text-neutral-800 dark:text-neutral-200">
                                    3. Catatan Moderasi <span class="font-normal text-neutral-400">(Disarankan diisi bila ditolak)</span>
                                </label>
                                <textarea x-model="catatanModerasi"
                                          rows="2"
                                          placeholder="Tulis alasan penolakan atau catatan verifikasi admin..."
                                          class="w-full rounded-lg border border-neutral-300 bg-neutral-50 px-3 py-2 text-xs text-neutral-900 focus:border-neutral-900 focus:bg-white focus:outline-none dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100"></textarea>
                            </div>
                        </div>
                    </div>
                </template>

                <!-- Footer Modal Triage -->
                <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-neutral-200 dark:border-neutral-700">
                    <button type="button"
                            @click="promptDeleteReport(selectedReport)"
                            :disabled="isSubmittingModerasi"
                            class="rounded-lg border border-red-200 bg-red-50 px-3 py-1.5 font-bold text-red-700 hover:border-red-600 dark:border-red-800/60 dark:bg-red-950/40 dark:text-red-300 cursor-pointer">
                        Hapus
                    </button>

                    <div class="flex items-center gap-2 ml-auto">
                        <button type="button"
                                @click="closeModerasiModal()"
                                :disabled="isSubmittingModerasi"
                                class="rounded-lg border border-neutral-300 bg-white px-3.5 py-1.5 font-bold text-neutral-700 hover:bg-neutral-100 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-300 cursor-pointer">
                            Batal
                        </button>

                        <button type="button"
                                @click="eksekusiModerasi(keputusanModerasi)"
                                :disabled="isSubmittingModerasi"
                                :class="keputusanModerasi === 'reject'
                                    ? 'bg-red-600 hover:bg-red-700'
                                    : (keputusanModerasi === 'bypass' ? 'bg-indigo-600 hover:bg-indigo-700' : 'bg-blue-600 hover:bg-blue-700')"
                                class="rounded-lg border-2 border-neutral-900 px-4 py-1.5 font-black uppercase tracking-wide text-white shadow-[2px_2px_0_#171717] disabled:opacity-50 cursor-pointer">
                            <span x-text="isSubmittingModerasi
                                ? 'Memproses...'
                                : (keputusanModerasi === 'reject'
                                    ? 'Tolak Laporan'
                                    : (keputusanModerasi === 'bypass' ? 'Bypass ke Perbaikan' : 'Terbitkan ke Voting'))"></span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- ================= 5. MODAL B: KELOLA STATUS BMN & SPK (MINIMALIS SERAGAM DASHBOARD) ================= -->
        <div x-show="showDetailModal"
             x-transition.opacity
             x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center bg-black/55 p-4">
            <div @click.away="closeDetailModal()"
                 class="w-full max-w-4xl max-h-[90vh] overflow-y-auto rounded-xl border-2 border-neutral-900 bg-white p-5 shadow-[6px_6px_0_#171717] dark:border-neutral-600 dark:bg-neutral-800 space-y-4 text-xs">

                <!-- Header Modal -->
                <div class="flex items-start justify-between gap-3 pb-3 border-b border-neutral-200 dark:border-neutral-700">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="font-mono text-xs font-black text-indigo-600 dark:text-indigo-400" x-text="selectedReport?.kode"></span>
                            <span class="rounded border px-1.5 py-0.5 text-[10px] font-extrabold uppercase"
                                  :class="severityBadgeClass(getEffectiveSeverity(selectedReport))"
                                  x-text="severityText(getEffectiveSeverity(selectedReport))"></span>
                            <span class="rounded border px-1.5 py-0.5 text-[10px] font-bold"
                                  :class="statusBadgeClass(selectedReport?.status)"
                                  x-text="selectedReport?.status"></span>
                            <span class="text-[11px] text-neutral-400" x-text="selectedReport?.tanggalLengkap || selectedReport?.tanggal"></span>
                        </div>
                        <h3 class="mt-1 text-sm sm:text-base font-black text-neutral-900 dark:text-white leading-snug" x-text="selectedReport?.judul"></h3>
                    </div>
                    <button type="button"
                            @click="closeDetailModal()"
                            class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-md text-xs font-bold text-neutral-500 hover:bg-neutral-100 hover:text-neutral-900 dark:hover:bg-neutral-700 cursor-pointer">
                        ✕
                    </button>
                </div>

                <template x-if="selectedReport">
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">

                        <!-- KIRI (5/12): FOTO BUKTI UTAMA & DUKUNGAN WARGA -->
                        <div class="lg:col-span-5 space-y-3">
                            <div class="rounded-lg border border-neutral-200 bg-neutral-50 p-2.5 dark:border-neutral-700 dark:bg-neutral-900 space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[10px] font-black uppercase tracking-wider text-neutral-500">Foto Bukti Utama</span>
                                    <span class="rounded bg-neutral-900 px-1.5 py-0.5 text-[10px] font-bold text-white dark:bg-neutral-700">Pelapor Utama</span>
                                </div>
                                <div class="relative h-44 w-full overflow-hidden rounded-md border border-neutral-200 bg-neutral-200 dark:border-neutral-700">
                                    <img :src="selectedReport.fotoUrl"
                                         :alt="selectedReport.judul"
                                         @click="openPhotoPreview(selectedReport.fotoUrl, selectedReport.judul, 'Foto Bukti Utama — ' + (selectedReport.namaPelapor || 'Pelapor Utama'))"
                                         class="h-full w-full object-cover cursor-zoom-in" />
                                    <button type="button"
                                            @click="openPhotoPreview(selectedReport.fotoUrl, selectedReport.judul, 'Foto Bukti Utama — ' + (selectedReport.namaPelapor || 'Pelapor Utama'))"
                                            class="absolute bottom-2 right-2 rounded bg-black/80 px-2 py-1 text-[10px] font-bold text-white hover:bg-black cursor-pointer">
                                        Perbesar
                                    </button>
                                </div>
                                <div class="flex items-center justify-between gap-2 pt-0.5 text-[11px]">
                                    <span class="font-mono text-neutral-500"
                                          x-text="`${Number(selectedReport.lat).toFixed(5)}, ${Number(selectedReport.lng).toFixed(5)}`"></span>
                                    <button type="button"
                                            @click="const target = selectedReport; closeDetailModal(); focusReportOnMap(target)"
                                            class="font-bold text-indigo-600 hover:underline dark:text-indigo-400 cursor-pointer">
                                        Fokus di Peta &rarr;
                                    </button>
                                </div>
                            </div>

                            <!-- Ringkasan Voting & Daftar Bukti Pelapor Pendukung -->
                            <div class="rounded-lg border border-neutral-200 bg-neutral-50 p-2.5 dark:border-neutral-700 dark:bg-neutral-900 space-y-2.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[10px] font-black uppercase tracking-wider text-neutral-500">Validasi &amp; Bukti Pendukung</span>
                                    <span class="font-mono text-[10px] text-neutral-400" x-text="`Radius ${selectedReport.votingRadius || 20}m`"></span>
                                </div>

                                <div class="grid grid-cols-3 gap-1.5 text-center">
                                    <div class="rounded border border-emerald-200 bg-emerald-50/80 py-1.5 px-1 dark:border-emerald-800/50 dark:bg-emerald-950/30">
                                        <span class="block text-[9px] font-bold uppercase text-emerald-700 dark:text-emerald-400">Setuju</span>
                                        <strong class="font-mono text-sm font-black text-emerald-900 dark:text-emerald-300" x-text="selectedReport.setujuCount ?? selectedReport.voting ?? 0"></strong>
                                    </div>
                                    <div class="rounded border border-red-200 bg-red-50/80 py-1.5 px-1 dark:border-red-800/50 dark:bg-red-950/30">
                                        <span class="block text-[9px] font-bold uppercase text-red-700 dark:text-red-400">Tidak</span>
                                        <strong class="font-mono text-sm font-black text-red-900 dark:text-red-300" x-text="selectedReport.tidakCount ?? 0"></strong>
                                    </div>
                                    <div class="rounded border border-indigo-200 bg-indigo-50/80 py-1.5 px-1 dark:border-indigo-800/50 dark:bg-indigo-950/30">
                                        <span class="block text-[9px] font-bold uppercase text-indigo-700 dark:text-indigo-400">Foto Bukti</span>
                                        <strong class="font-mono text-sm font-black text-indigo-900 dark:text-indigo-300" x-text="selectedReport.supportingPhotosCount ?? 0"></strong>
                                    </div>
                                </div>

                                <template x-if="!(selectedReport.supportingVotes || []).length">
                                    <p class="text-[11px] text-neutral-400">Belum ada komentar atau foto bukti dari pelapor pendukung.</p>
                                </template>

                                <template x-if="(selectedReport.supportingVotes || []).length > 0">
                                    <div class="max-h-48 overflow-y-auto space-y-2 pr-0.5">
                                        <template x-for="(sv, svIdx) in selectedReport.supportingVotes" :key="'detail-sv-' + sv.id">
                                            <div class="rounded border border-neutral-200 bg-white p-2 dark:border-neutral-700 dark:bg-neutral-800 space-y-1.5">
                                                <div class="flex items-center justify-between gap-1">
                                                    <span class="font-bold text-neutral-800 dark:text-neutral-200 truncate" x-text="sv.supporterName"></span>
                                                    <span class="rounded px-1.5 py-0.2 text-[9px] font-bold uppercase"
                                                          :class="sv.vote === 'tidak' ? 'bg-red-100 text-red-800' : 'bg-emerald-100 text-emerald-800'"
                                                          x-text="sv.vote === 'tidak' ? 'Tidak' : 'Setuju'"></span>
                                                </div>
                                                <div class="flex flex-wrap items-center justify-between gap-1 text-[10px] text-neutral-400">
                                                    <span x-text="sv.sourceLabel"></span>
                                                    <span x-text="sv.distanceMeters !== null ? `±${sv.distanceMeters}m • ${sv.tanggal}` : sv.tanggal"></span>
                                                </div>
                                                <template x-if="sv.comment">
                                                    <p class="text-[11px] text-neutral-600 dark:text-neutral-300 italic" x-text="`&quot;${sv.comment}&quot;`"></p>
                                                </template>
                                                <template x-if="sv.hasPhoto && sv.photoUrl">
                                                    <div class="flex items-center gap-2 pt-0.5">
                                                        <img :src="sv.photoUrl"
                                                             @click="openPhotoPreview(sv.photoUrl, 'Bukti Pendukung #' + (svIdx + 1) + ' — ' + selectedReport.judul, sv.sourceLabel + ' (' + sv.supporterName + ')')"
                                                             class="h-12 w-16 rounded border border-neutral-300 object-cover cursor-zoom-in shrink-0" />
                                                        <button type="button"
                                                                @click="openPhotoPreview(sv.photoUrl, 'Bukti Pendukung #' + (svIdx + 1) + ' — ' + selectedReport.judul, sv.sourceLabel + ' (' + sv.supporterName + ')')"
                                                                class="rounded border border-neutral-300 bg-neutral-50 px-2 py-1 text-[10px] font-bold text-neutral-800 hover:border-neutral-900 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-200 cursor-pointer">
                                                            Buka Foto Pendukung
                                                        </button>
                                                    </div>
                                                </template>
                                            </div>
                                        </template>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <!-- KANAN (7/12): METADATA & FORM PEMBARUAN STATUS / SPK -->
                        <div class="lg:col-span-7 space-y-3.5">
                            <!-- Grid Metadata -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 rounded-lg border border-neutral-200 bg-neutral-50 p-3 dark:border-neutral-700 dark:bg-neutral-900">
                                <div>
                                    <span class="text-[10px] font-bold uppercase text-neutral-400 block">Pelapor Utama</span>
                                    <strong class="text-neutral-900 dark:text-white" x-text="selectedReport.namaPelapor || 'Anonim'"></strong>
                                    <span class="block text-[10px] text-neutral-500 truncate" x-text="selectedReport.emailPelapor || '-'"></span>
                                </div>
                                <div>
                                    <span class="text-[10px] font-bold uppercase text-neutral-400 block">Kategori &amp; Objek</span>
                                    <strong class="text-neutral-900 dark:text-white" x-text="selectedReport.kategori || 'Umum'"></strong>
                                    <span class="block text-[10px] text-neutral-500" x-text="selectedReport.detailKategori || '-'"></span>
                                </div>
                                <div>
                                    <span class="text-[10px] font-bold uppercase text-neutral-400 block">Lokasi &amp; Wilayah</span>
                                    <strong class="text-neutral-900 dark:text-white" x-text="selectedReport.lokasiFisik || '-'"></strong>
                                    <span class="block text-[10px] text-neutral-500" x-text="selectedReport.statusGeofence || '-'"></span>
                                </div>
                                <div>
                                    <span class="text-[10px] font-bold uppercase text-neutral-400 block">Riwayat Dampak</span>
                                    <strong class="text-neutral-900 dark:text-white" x-text="`Awal Pelapor: ${severityText(getInitialSeverity(selectedReport))}`"></strong>
                                    <span class="block text-[10px] text-neutral-500"
                                          x-text="selectedReport.isSeverityVerified
                                              ? `Diverifikasi: ${selectedReport.verifiedSeverityLabel}${selectedReport.severityVerifiedBy ? ' oleh ' + selectedReport.severityVerifiedBy : ''}`
                                              : 'Belum diverifikasi Admin'"></span>
                                </div>
                                <template x-if="selectedReport.catatanPelapor || selectedReport.catatanModerasi">
                                    <div class="sm:col-span-2 pt-1.5 border-t border-neutral-200/80 dark:border-neutral-700 space-y-1">
                                        <p x-show="selectedReport.catatanPelapor" class="text-neutral-700 dark:text-neutral-300">
                                            <strong class="text-neutral-900 dark:text-white">Catatan Pelapor:</strong>
                                            <span x-text="selectedReport.catatanPelapor"></span>
                                        </p>
                                        <p x-show="selectedReport.catatanModerasi" class="text-neutral-700 dark:text-neutral-300">
                                            <strong class="text-neutral-900 dark:text-white">Catatan Moderasi:</strong>
                                            <span x-text="selectedReport.catatanModerasi"></span>
                                        </p>
                                    </div>
                                </template>
                            </div>

                            <!-- Form Pembaruan Operasional BMN -->
                            <div class="space-y-3 rounded-lg border border-neutral-200 p-3.5 dark:border-neutral-700">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[11px] font-black uppercase tracking-wide text-neutral-900 dark:text-white">
                                        Pembaruan Status Penanganan &amp; SPK
                                    </span>
                                    <template x-if="selectedReport.nomorSPK">
                                        <a :href="`/rekapitulasi/spk/${selectedReport.id}`"
                                           target="_blank"
                                           class="rounded border border-indigo-300 bg-indigo-50 px-2 py-0.5 text-[10px] font-bold text-indigo-700 hover:bg-indigo-100 dark:border-indigo-700 dark:bg-indigo-950/50 dark:text-indigo-300">
                                            Cetak Dokumen SPK ↗
                                        </a>
                                    </template>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-[11px] font-bold text-neutral-600 dark:text-neutral-300 mb-1">
                                            Status Penanganan
                                        </label>
                                        <select x-model="bmnStatus"
                                                class="w-full rounded-lg border border-neutral-300 bg-neutral-50 px-2.5 py-2 font-bold text-neutral-900 focus:border-neutral-900 focus:bg-white focus:outline-none dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100">
                                            <option value="Voting">Voting Publik</option>
                                            <option value="Perbaikan">Dalam Perbaikan (SPK)</option>
                                            <option value="Selesai">Selesai Perbaikan</option>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="block text-[11px] font-bold text-neutral-600 dark:text-neutral-300 mb-1">
                                            Tingkat Dampak Terverifikasi
                                        </label>
                                        <select x-model="verifiedSeverityInput"
                                                class="w-full rounded-lg border border-neutral-300 bg-neutral-50 px-2.5 py-2 font-bold text-neutral-900 focus:border-neutral-900 focus:bg-white focus:outline-none dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100">
                                            <option value="ringan">Ringan — Masih Bisa Dipakai</option>
                                            <option value="sedang">Sedang — Mengganggu Aktivitas</option>
                                            <option value="darurat">Darurat — Membahayakan</option>
                                        </select>
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-[11px] font-bold text-neutral-600 dark:text-neutral-300 mb-1">
                                        Nomor SPK / Surat Tugas Teknisi <span class="font-normal text-neutral-400">(Opsional)</span>
                                    </label>
                                    <input type="text"
                                           x-model="nomorSPK"
                                           placeholder="Contoh: SPK/BMN/UNTAN/2026/12/001"
                                           class="w-full rounded-lg border border-neutral-300 bg-neutral-50 px-3 py-2 font-mono text-xs text-neutral-900 focus:border-neutral-900 focus:bg-white focus:outline-none dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100" />
                                </div>

                                <div>
                                    <label class="block text-[11px] font-bold text-neutral-600 dark:text-neutral-300 mb-1">
                                        Catatan Tindakan Teknisi / Tindak Lanjut
                                    </label>
                                    <textarea x-model="catatanTeknisi"
                                              rows="3"
                                              placeholder="Catat progres pengerjaan, pergantian komponen, atau keterangan penyelesaian..."
                                              class="w-full rounded-lg border border-neutral-300 bg-neutral-50 px-3 py-2 text-xs text-neutral-900 focus:border-neutral-900 focus:bg-white focus:outline-none dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100"></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>

                <!-- Footer Modal BMN -->
                <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-neutral-200 dark:border-neutral-700">
                    <button type="button"
                            @click="promptDeleteReport(selectedReport)"
                            :disabled="isSubmittingBmn"
                            class="rounded-lg border border-red-200 bg-red-50 px-3 py-1.5 font-bold text-red-700 hover:border-red-600 dark:border-red-800/60 dark:bg-red-950/40 dark:text-red-300 cursor-pointer">
                        Hapus
                    </button>

                    <div class="flex items-center gap-2 ml-auto">
                        <button type="button"
                                @click="closeDetailModal()"
                                :disabled="isSubmittingBmn"
                                class="rounded-lg border border-neutral-300 bg-white px-3.5 py-1.5 font-bold text-neutral-700 hover:bg-neutral-100 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-300 cursor-pointer">
                            Tutup
                        </button>
                        <button type="button"
                                @click="simpanPerubahanBMN()"
                                :disabled="isSubmittingBmn"
                                class="rounded-lg border-2 border-neutral-900 bg-indigo-600 px-4 py-1.5 font-black uppercase tracking-wide text-white shadow-[2px_2px_0_#171717] hover:bg-indigo-700 disabled:opacity-50 cursor-pointer">
                            <span x-text="isSubmittingBmn ? 'Menyimpan...' : 'Simpan Perubahan'"></span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- ================= 6. MODAL KONFIRMASI HAPUS RINGKAS ================= -->
        <div x-show="confirmDeleteOpen"
             x-transition.opacity
             x-cloak
             class="fixed inset-0 z-[65] flex items-center justify-center bg-black/60 p-4">
            <div @click.away="closeDeleteConfirm()"
                 class="w-full max-w-md rounded-xl border-2 border-neutral-900 bg-white p-5 shadow-[6px_6px_0_#171717] dark:border-neutral-600 dark:bg-neutral-800 space-y-3 text-xs">
                <div class="space-y-1">
                    <span class="inline-block rounded bg-red-100 px-2 py-0.5 text-[10px] font-black uppercase text-red-800 dark:bg-red-950/60 dark:text-red-300">
                        Konfirmasi Penghapusan
                    </span>
                    <h4 class="text-sm font-black text-neutral-900 dark:text-white">
                        Hapus laporan <span class="font-mono" x-text="reportToDelete?.kode"></span>?
                    </h4>
                    <p class="text-neutral-600 dark:text-neutral-300 leading-relaxed">
                        Laporan <strong x-text="reportToDelete?.judul"></strong> beserta riwayat dukungannya akan dihapus permanen dan dicatat pada Log Aktivitas Admin.
                    </p>
                </div>
                <div class="flex items-center justify-end gap-2 pt-2 border-t border-neutral-200 dark:border-neutral-700">
                    <button type="button"
                            @click="closeDeleteConfirm()"
                            :disabled="isDeletingReport"
                            class="rounded-lg border border-neutral-300 bg-white px-3 py-1.5 font-bold text-neutral-700 hover:bg-neutral-100 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-300 cursor-pointer">
                        Batal
                    </button>
                    <button type="button"
                            @click="confirmDeleteReport()"
                            :disabled="isDeletingReport"
                            class="rounded-lg border-2 border-neutral-900 bg-red-600 px-3.5 py-1.5 font-black uppercase text-white shadow-[2px_2px_0_#171717] hover:bg-red-700 disabled:opacity-50 cursor-pointer">
                        <span x-text="isDeletingReport ? 'Menghapus...' : 'Ya, Hapus'"></span>
                    </button>
                </div>
            </div>
        </div>

        <!-- ================= 7. MODAL LIGHTBOX PRATINJAU FOTO BUKTI (UTAMA & PENDUKUNG) ================= -->
        <div x-show="previewPhotoModal.open"
             x-transition.opacity
             x-cloak
             @click="closePhotoPreview()"
             class="fixed inset-0 z-[70] flex items-center justify-center bg-black/80 p-4">
            <div @click.stop
                 class="w-full max-w-3xl rounded-xl border-2 border-neutral-900 bg-white p-4 shadow-[6px_6px_0_#171717] dark:border-neutral-600 dark:bg-neutral-900 space-y-3 text-xs">
                <div class="flex items-center justify-between gap-3 pb-2.5 border-b border-neutral-200 dark:border-neutral-700">
                    <div class="min-w-0">
                        <template x-if="previewPhotoModal.roleBadge">
                            <span class="inline-block rounded border border-indigo-200 bg-indigo-50 px-2 py-0.5 text-[10px] font-bold uppercase text-indigo-700 dark:border-indigo-700 dark:bg-indigo-950/60 dark:text-indigo-300 mb-0.5"
                                  x-text="previewPhotoModal.roleBadge"></span>
                        </template>
                        <h4 class="text-sm font-black text-neutral-900 dark:text-white truncate" x-text="previewPhotoModal.title"></h4>
                    </div>
                    <div class="flex items-center gap-1.5 shrink-0">
                        <a :href="previewPhotoModal.url"
                           target="_blank"
                           rel="noopener noreferrer"
                           class="rounded-lg border border-neutral-300 bg-white px-2.5 py-1 font-bold text-neutral-700 hover:border-neutral-900 dark:border-neutral-600 dark:bg-neutral-800 dark:text-neutral-200">
                            Ukuran Asli ↗
                        </a>
                        <button type="button"
                                @click="closePhotoPreview()"
                                class="inline-flex h-7 w-7 items-center justify-center rounded-lg bg-neutral-100 font-bold text-neutral-700 hover:bg-neutral-200 dark:bg-neutral-800 dark:text-neutral-200 cursor-pointer">
                            ✕
                        </button>
                    </div>
                </div>
                <div class="flex items-center justify-center rounded-lg bg-neutral-100 dark:bg-neutral-950 overflow-hidden max-h-[75vh]">
                    <img :src="previewPhotoModal.url"
                         :alt="previewPhotoModal.title"
                         class="max-h-[74vh] w-auto object-contain" />
                </div>
            </div>
        </div>

        <!-- Toast Feedback Minimalis -->
        <div x-show="toast.show"
             x-transition.opacity
             x-cloak
             :class="toast.type === 'error'
                 ? 'border-red-700 bg-red-600 text-white'
                 : 'border-neutral-900 bg-neutral-900 text-white'"
             class="fixed bottom-5 right-5 z-[80] rounded-lg border-2 px-4 py-2.5 text-xs font-bold shadow-[3px_3px_0_#9ca3af]">
            <span x-text="toast.message"></span>
        </div>

    </div>
</x-layouts::app>
