@extends('lapor.layouts.app')
@section('body-class', 'bg-white')
@section('content')

<script>
    function validasiManager() {
        return {
            reports: (@json($reports ?? [])).filter(r => r && r.status === 'Voting'),
            defaultVotingRadius: Number(@json($defaultVotingRadius ?? 20)) || 20,
            highlightReportId: @json($highlightReportId ?? null),
            highlightedReportInfo: @json($highlightedReportInfo ?? null),
            isAuthenticated: @json(auth()->check()),
            loginUrl: '{{ route('login', ['redirect' => route('validasi', [], false)]) }}',
            tag(s) {
                return ({
                    'Menunggu': 'bg-amber-50 text-amber-800 border-amber-400',
                    'Voting': 'bg-blue-50 text-blue-700 border-blue-400',
                    'Perbaikan': 'bg-indigo-50 text-indigo-700 border-indigo-400',
                    'Selesai': 'bg-emerald-50 text-emerald-700 border-emerald-400',
                    'Ditolak': 'bg-red-50 text-red-700 border-red-400'
                })[s] || 'bg-neutral-50 text-neutral-800 border-neutral-400';
            },
            normalizeSeverity(level) {
                const v = String(level || 'ringan').toLowerCase().trim();
                return ['ringan', 'sedang', 'darurat'].includes(v) ? v : 'ringan';
            },
            getEffectiveSeverity(report) {
                if (!report) return 'ringan';
                return this.normalizeSeverity(report.effective_severity_level || report.verified_severity_level || report.severity_level || 'ringan');
            },
            severityBadgeClass(level) {
                const norm = this.normalizeSeverity(level);
                return ({
                    'ringan': 'bg-emerald-50 text-emerald-800 border-emerald-400',
                    'sedang': 'bg-amber-50 text-amber-900 border-amber-400',
                    'darurat': 'bg-red-50 text-red-800 border-red-400'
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
            modalOpen: false,
            selected: null,
            selectedDistanceText: 'Menunggu GPS',
            selectedRadius: 20,
            selectedWithinRadius: true,
            focusedReport: null,
            vote: null,
            comment: '',
            submitError: '',
            votePhotoFile: null,
            votePhotoBlob: null,
            votePhotoPreview: null,
            votePhotoName: '',
            votePhotoMeta: null,
            votePhotoCompressing: false,
            votePhotoError: '',
            searchQuery: '',
            onlyWithinRadius: false,
            filterUnvotedOnly: false,
            sortBy: 'terdekat', // terdekat | terbaru | dukungan
            userChangedSort: false,
            mobileViewMode: 'map', // map | list (khusus tampilan mobile < 640px)
            showLegend: false,
            sheetStartY: null,
            sheetDragY: 0,
            submitting: false,
            flash: '',
            mapInstance: null,
            reportMarkers: {},
            reportRadars: {},
            userMarker: null,
            watchId: null,
            selectReportHandler: null,
            userLat: null,
            userLng: null,
            userAccuracy: null,
            reachableCount: 0,
            votedCount: 0,
            gpsStatus: 'searching', // searching | ready | denied | unavailable | error
            gpsMessage: 'Mendeteksi posisi GPS perangkat Anda...',
            hasCenteredOnUser: false,

            init() {
                this.refreshReportMetrics();
                this.$watch('modalOpen', (isOpen) => {
                    document.body.classList.toggle('overflow-hidden', isOpen);
                    if (!isOpen) {
                        this.sheetStartY = null;
                        this.sheetDragY = 0;
                        this.submitError = '';
                    }
                });
                window.addEventListener('pageshow', () => {
                    if (!this.modalOpen) {
                        document.body.classList.remove('overflow-hidden');
                    }
                });
                this.$nextTick(() => {
                    this.initMap();
                    this.startGpsTracking();
                    this.applyInitialHighlight();
                });
            },

            applyInitialHighlight() {
                if (!this.highlightReportId) return;
                const target = this.reports.find(r => Number(r.id) === Number(this.highlightReportId));
                if (target) {
                    this.focusedReport = target;
                    setTimeout(() => {
                        this.focusReportOnMap(target);
                        this.openModal(target);
                    }, 260);
                }
            },

            setMobileViewMode(mode) {
                if (mode !== 'map' && mode !== 'list') return;
                this.mobileViewMode = mode;

                if (mode === 'list' && this.userLat !== null && !this.userChangedSort) {
                    this.sortBy = 'terdekat';
                }

                if (mode === 'map') {
                    this.$nextTick(() => {
                        if (this.mapInstance) {
                            this.mapInstance.invalidateSize();
                            setTimeout(() => {
                                if (this.mapInstance) this.mapInstance.invalidateSize();
                            }, 150);
                        }
                    });
                }
            },

            getActiveRadarRadius() {
                if (this.focusedReport && Number(this.focusedReport.votingRadius) > 0) {
                    return Number(this.focusedReport.votingRadius);
                }
                if (this.selected && Number(this.selected.votingRadius) > 0) {
                    return Number(this.selected.votingRadius);
                }
                if (this.reports.length > 0 && Number(this.reports[0].votingRadius) > 0) {
                    return Number(this.reports[0].votingRadius);
                }
                return this.defaultVotingRadius;
            },

            getReportRadius(report) {
                return (report && Number(report.votingRadius) > 0)
                    ? Number(report.votingRadius)
                    : this.defaultVotingRadius;
            },

            getReportDistance(report) {
                if (!report) return null;
                if (typeof report._distance === 'number') return report._distance;
                if (this.userLat === null || this.userLng === null || !report.lat || !report.lng) {
                    return null;
                }
                return this.calculateDistance(Number(report.lat), Number(report.lng), this.userLat, this.userLng);
            },

            isReportWithinRadius(report) {
                if (!report) return false;
                if (typeof report._withinRadius === 'boolean' && this.userLat !== null && this.userLng !== null) {
                    return report._withinRadius;
                }
                const dist = this.getReportDistance(report);
                if (dist === null) return false;
                return dist <= this.getReportRadius(report);
            },

            formatDistance(dist) {
                if (dist === null || typeof dist !== 'number' || isNaN(dist)) return 'Menunggu GPS';
                if (dist < 1000) return `${Math.round(dist)} m`;
                return `${(dist / 1000).toFixed(2)} km`;
            },

            getVotePercent(report) {
                if (!report) return 0;
                const yes = Number(report.setujuCount || 0);
                const no = Number(report.tidakCount || 0);
                const total = yes + no;
                if (total <= 0) return 0;
                return Math.round((yes / total) * 100);
            },

            refreshReportMetrics() {
                const hasGps = this.userLat !== null && this.userLng !== null;
                let reachable = 0;
                let voted = 0;

                this.reports.forEach(report => {
                    const radius = this.getReportRadius(report);
                    report._radius = radius;
                    if (report.hasVoted) voted++;
                    if (hasGps && report.lat && report.lng) {
                        const dist = this.calculateDistance(Number(report.lat), Number(report.lng), this.userLat, this.userLng);
                        report._distance = dist;
                        report._distanceText = this.formatDistance(dist);
                        report._withinRadius = dist <= radius;
                        if (report._withinRadius) reachable++;
                    } else {
                        report._distance = null;
                        report._distanceText = 'Menunggu GPS';
                        report._withinRadius = false;
                    }
                });

                this.reachableCount = reachable;
                this.votedCount = voted;
                this.syncSelectedMetrics();
            },

            syncSelectedMetrics() {
                if (!this.selected) {
                    this.selectedDistanceText = 'Menunggu GPS';
                    this.selectedRadius = this.defaultVotingRadius;
                    this.selectedWithinRadius = true;
                    return;
                }
                const radius = this.getReportRadius(this.selected);
                const dist = this.getReportDistance(this.selected);
                this.selectedRadius = radius;
                this.selectedDistanceText = this.formatDistance(dist);
                this.selectedWithinRadius = (this.userLat === null || this.userLng === null) ? true : (dist !== null && dist <= radius);
            },

            get filteredReports() {
                const q = (this.searchQuery || '').trim().toLowerCase();
                const hasGps = this.userLat !== null && this.userLng !== null;

                let list = this.reports.filter(r => {
                    if (!r || r.status !== 'Voting') return false;

                    if (this.onlyWithinRadius) {
                        if (!hasGps || !this.isReportWithinRadius(r)) {
                            return false;
                        }
                    }

                    if (this.filterUnvotedOnly && r.hasVoted) {
                        return false;
                    }

                    if (!q) return true;
                    const titleMatch = r.title && r.title.toLowerCase().includes(q);
                    const locMatch = r.lokasi && r.lokasi.toLowerCase().includes(q);
                    const kodeMatch = r.kode && r.kode.toLowerCase().includes(q);
                    const katMatch = r.kategori && r.kategori.toLowerCase().includes(q);
                    const objMatch = r.detail_kategori && r.detail_kategori.toLowerCase().includes(q);
                    return Boolean(titleMatch || locMatch || kodeMatch || katMatch || objMatch);
                });

                if (this.sortBy === 'terdekat' && hasGps) {
                    list = [...list].sort((a, b) => {
                        const distA = this.getReportDistance(a);
                        const distB = this.getReportDistance(b);
                        const valA = (typeof distA === 'number' && !isNaN(distA)) ? distA : Number.POSITIVE_INFINITY;
                        const valB = (typeof distB === 'number' && !isNaN(distB)) ? distB : Number.POSITIVE_INFINITY;
                        return valA - valB;
                    });
                } else if (this.sortBy === 'dukungan') {
                    list = [...list].sort((a, b) => Number(b.setujuCount || 0) - Number(a.setujuCount || 0));
                }

                return list;
            },

            fitAllReports() {
                if (!this.mapInstance) return;
                let bounds = [];
                if (this.userLat !== null && this.userLng !== null) {
                    bounds.push([this.userLat, this.userLng]);
                }
                this.reports.forEach(r => {
                    if (r.lat && r.lng) bounds.push([Number(r.lat), Number(r.lng)]);
                });
                if (bounds.length > 1) {
                    this.mapInstance.fitBounds(bounds, { padding: [36, 36], maxZoom: 17 });
                } else if (bounds.length === 1) {
                    this.mapInstance.setView(bounds[0], 17);
                }
            },

            createUserIcon() {
                return L.divIcon({
                    className: 'validasi-user-marker-wrapper',
                    html: `
                        <div class="relative flex items-center justify-center w-10 h-10">
                            <span class="validasi-user-ping absolute inline-flex h-full w-full rounded-full bg-sky-400 opacity-35 animate-ping"></span>
                            <div class="relative flex items-center justify-center w-8 h-8 rounded-full bg-sky-600 text-white border-2 border-neutral-900 shadow-[2px_2px_0_#171717]" title="Posisi Anda">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M12 12c2.761 0 5-2.239 5-5s-2.239-5-5-5-5 2.239-5 5 2.239 5 5 5zm0 2c-3.337 0-10 1.676-10 5v2a1 1 0 001 1h18a1 1 0 001-1v-2c0-3.324-6.663-5-10-5z"/>
                                </svg>
                            </div>
                        </div>
                    `,
                    iconSize: [40, 40],
                    iconAnchor: [20, 20],
                    popupAnchor: [0, -18]
                });
            },

            getMarkerIconState(report) {
                const hasGps = this.userLat !== null && this.userLng !== null;
                const inRadius = hasGps && this.isReportWithinRadius(report);
                const isSelected = Boolean(this.focusedReport && this.focusedReport.id === report.id);
                const voted = report.hasVoted ? 1 : 0;
                return `${hasGps ? 1 : 0}_${inRadius ? 1 : 0}_${isSelected ? 1 : 0}_${voted}`;
            },

            createReportIcon(report) {
                const hasGps = this.userLat !== null && this.userLng !== null;
                const inRadius = hasGps && this.isReportWithinRadius(report);
                const isSelected = this.focusedReport && this.focusedReport.id === report.id;

                const bgClass = report.hasVoted
                    ? 'bg-blue-600 text-white'
                    : (!hasGps
                        ? 'bg-amber-400 text-neutral-900'
                        : (inRadius ? 'bg-emerald-600 text-white' : 'bg-neutral-700 text-neutral-200'));
                const ringClass = isSelected ? 'ring-4 ring-amber-300 scale-110' : '';
                const statusBadge = report.hasVoted
                    ? '✓'
                    : (!hasGps ? '!' : (inRadius ? 'V' : '•'));

                return L.divIcon({
                    className: 'validasi-report-marker-wrapper',
                    html: `
                        <div class="relative flex flex-col items-center group ${ringClass} transition-transform">
                            <div class="relative flex items-center justify-center w-8 h-8 rounded-sm ${bgClass} border-2 border-neutral-900 shadow-[2px_2px_0_#171717]">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                </svg>
                                <span class="absolute -top-1.5 -right-1.5 w-3.5 h-3.5 rounded-full bg-white text-neutral-900 border border-neutral-900 text-[8px] font-black flex items-center justify-center leading-none">${statusBadge}</span>
                            </div>
                            <div class="w-2 h-2 bg-neutral-900 rotate-45 -mt-1"></div>
                        </div>
                    `,
                    iconSize: [36, 42],
                    iconAnchor: [18, 38],
                    popupAnchor: [0, -34]
                });
            },

            buildPopupHtml(report) {
                const dist = this.getReportDistance(report);
                const radius = this.getReportRadius(report);
                const inRadius = this.isReportWithinRadius(report);
                const hasGps = this.userLat !== null && this.userLng !== null;
                const distLabel = !hasGps
                    ? `Radius ${radius}m`
                    : (inRadius ? `${Math.round(dist)}m / ${radius}m (Bisa Vote)` : `${Math.round(dist)}m / ${radius}m (Luar Radius)`);
                const distClass = !hasGps
                    ? 'bg-amber-50 text-amber-800 border-amber-400'
                    : (inRadius ? 'bg-emerald-50 text-emerald-800 border-emerald-500' : 'bg-neutral-100 text-neutral-700 border-neutral-400');

                const effSev = this.getEffectiveSeverity(report);
                const sevClass = this.severityBadgeClass(effSev);

                return `
                    <div class="w-56 font-sans text-neutral-900">
                        <div class="flex items-center justify-between gap-1 mb-1.5">
                            <span class="text-[10px] font-mono font-black uppercase px-1.5 py-0.5 bg-neutral-900 text-white">${report.kode || ('#' + report.id)}</span>
                            <span class="text-[10px] font-black uppercase px-1.5 py-0.5 border ${sevClass}">${this.severityText(effSev)}</span>
                        </div>
                        <p class="font-black text-xs leading-snug mb-1">${report.title}</p>
                        <p class="text-[11px] text-neutral-600 truncate mb-2">${report.lokasi || '-'}</p>
                        <div class="flex items-center justify-between gap-1.5 text-[10px] font-black mb-2">
                            <span class="px-1.5 py-0.5 border ${distClass}">${distLabel}</span>
                            <span class="font-mono text-neutral-700">+${report.setujuCount ?? 0} / -${report.tidakCount ?? 0}</span>
                        </div>
                        <button type="button" onclick="window.dispatchEvent(new CustomEvent('validasi-select-report', { detail: ${report.id} }))"
                            class="w-full py-1.5 px-2 text-[10px] font-black uppercase tracking-wider border-2 border-neutral-900 ${report.hasVoted ? 'bg-emerald-50 text-emerald-900' : (inRadius ? 'bg-neutral-900 text-white' : 'bg-white text-neutral-900')}">
                            ${report.hasVoted ? '✓ Sudah Anda Validasi' : (inRadius ? 'Vote Sekarang' : 'Lihat Detail')}
                        </button>
                    </div>
                `;
            },

            initMap() {
                if (typeof L === 'undefined') return;

                let center = [-0.0562, 109.3445];
                if (this.reports.length > 0 && this.reports[0].lat && this.reports[0].lng) {
                    center = [this.reports[0].lat, this.reports[0].lng];
                }

                if (this.mapInstance) {
                    this.mapInstance.remove();
                    this.mapInstance = null;
                }
                this.reportMarkers = {};
                this.reportRadars = {};
                this.userMarker = null;

                this.mapInstance = L.map('map', {
                    zoomControl: true,
                    attributionControl: false,
                    minZoom: 13,
                    maxZoom: 24
                }).setView(center, 16);

                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 24,
                    maxNativeZoom: 19,
                    attribution: '&copy; OpenStreetMap contributors'
                }).addTo(this.mapInstance);

                this.renderReportMarkers(true);

                if (this.selectReportHandler) {
                    window.removeEventListener('validasi-select-report', this.selectReportHandler);
                }
                this.selectReportHandler = (e) => {
                    const found = this.reports.find(r => Number(r.id) === Number(e.detail));
                    if (found) {
                        this.openModal(found);
                    }
                };
                window.addEventListener('validasi-select-report', this.selectReportHandler);

                setTimeout(() => {
                    if (this.mapInstance) {
                        this.mapInstance.invalidateSize();
                    }
                }, 250);
            },

            upsertReportRadar(report) {
                if (!this.mapInstance || typeof L === 'undefined' || !report || !report.lat || !report.lng) return;

                const reportLatLng = [Number(report.lat), Number(report.lng)];
                const radius = this.getReportRadius(report);

                if (this.reportRadars[report.id] && this.reportRadars[report.id].length === 3) {
                    this.reportRadars[report.id].forEach(circle => {
                        circle.setLatLng(reportLatLng);
                        if (circle.getRadius() !== radius) {
                            circle.setRadius(radius);
                        }
                    });
                    return;
                }

                const boundaryCircle = L.circle(reportLatLng, {
                    radius: radius,
                    color: '#0284c7',
                    weight: 1.8,
                    dashArray: '5 5',
                    fillColor: '#38bdf8',
                    fillOpacity: 0.07,
                    interactive: false,
                    className: 'validasi-radar-boundary'
                }).addTo(this.mapInstance);

                const waveCircle1 = L.circle(reportLatLng, {
                    radius: radius,
                    color: '#0284c7',
                    weight: 1.8,
                    fillColor: '#0ea5e9',
                    fillOpacity: 0.2,
                    interactive: false,
                    className: 'validasi-radar-wave validasi-radar-wave-1'
                }).addTo(this.mapInstance);

                const waveCircle2 = L.circle(reportLatLng, {
                    radius: radius,
                    color: '#0284c7',
                    weight: 1.4,
                    fillColor: '#38bdf8',
                    fillOpacity: 0.14,
                    interactive: false,
                    className: 'validasi-radar-wave validasi-radar-wave-2'
                }).addTo(this.mapInstance);

                this.reportRadars[report.id] = [boundaryCircle, waveCircle1, waveCircle2];
            },

            renderReportMarkers(fitInitialBounds = false) {
                if (!this.mapInstance || typeof L === 'undefined') return;

                const activeIds = new Set();
                let bounds = [];
                this.reports.forEach(report => {
                    if (report.status !== 'Voting' || !report.lat || !report.lng) return;

                    activeIds.add(String(report.id));
                    const latLng = [Number(report.lat), Number(report.lng)];
                    bounds.push(latLng);
                    const nextState = this.getMarkerIconState(report);

                    this.upsertReportRadar(report);

                    if (this.reportMarkers[report.id]) {
                        const existingMarker = this.reportMarkers[report.id];
                        if (existingMarker._lastIconState !== nextState) {
                            existingMarker.setIcon(this.createReportIcon(report));
                            existingMarker._lastIconState = nextState;
                        }
                        if (existingMarker.isPopupOpen()) {
                            existingMarker.setPopupContent(this.buildPopupHtml(report));
                        }
                    } else {
                        const marker = L.marker(latLng, {
                            icon: this.createReportIcon(report)
                        })
                            .addTo(this.mapInstance)
                            .bindPopup(() => this.buildPopupHtml(report));

                        marker._lastIconState = nextState;

                        marker.on('click', () => {
                            if (!this.focusedReport || this.focusedReport.id !== report.id) {
                                this.focusedReport = report;
                                this.renderReportMarkers(false);
                            }
                        });

                        this.reportMarkers[report.id] = marker;
                    }
                });

                Object.keys(this.reportRadars).forEach(id => {
                    if (!activeIds.has(String(id))) {
                        this.reportRadars[id].forEach(circle => this.mapInstance.removeLayer(circle));
                        delete this.reportRadars[id];
                    }
                });

                if (fitInitialBounds && bounds.length > 0) {
                    this.mapInstance.fitBounds(bounds, { padding: [35, 35], maxZoom: 17 });
                }
            },

            updateUserMarker() {
                if (!this.mapInstance || typeof L === 'undefined' || this.userLat === null || this.userLng === null) return;

                const latLng = [this.userLat, this.userLng];
                const accuracyInfo = this.userAccuracy ? `<p class="text-[11px] text-neutral-600 mt-0.5">Akurasi: <b>±${this.userAccuracy} m</b></p>` : '';
                const popupText = `
                    <div class="font-sans text-xs text-neutral-900">
                        <p class="font-black uppercase mb-0.5">Posisi GPS Anda</p>
                        <p class="font-mono text-[11px]">${this.userLat.toFixed(6)}, ${this.userLng.toFixed(6)}</p>
                        ${accuracyInfo}
                    </div>
                `;

                if (!this.userMarker) {
                    this.userMarker = L.marker(latLng, {
                        icon: this.createUserIcon(),
                        zIndexOffset: 1000
                    }).addTo(this.mapInstance).bindPopup(popupText);
                } else {
                    this.userMarker.setLatLng(latLng);
                    if (this.userMarker.isPopupOpen()) {
                        this.userMarker.setPopupContent(popupText);
                    }
                }
            },

            startGpsTracking() {
                if (!navigator.geolocation) {
                    this.gpsStatus = 'unavailable';
                    this.gpsMessage = 'Browser Anda tidak mendukung GPS. Peta tetap dapat dilihat namun voting terkunci.';
                    return;
                }

                this.gpsStatus = 'searching';
                this.gpsMessage = 'Mendeteksi sinyal GPS perangkat...';

                const onSuccess = (pos) => {
                    const nextLat = pos.coords.latitude;
                    const nextLng = pos.coords.longitude;
                    const nextAcc = Math.round(pos.coords.accuracy || 0);

                    if (this.userLat !== null && this.userLng !== null) {
                        const movedMeters = this.calculateDistance(this.userLat, this.userLng, nextLat, nextLng);
                        if (movedMeters < 2 && Math.abs((this.userAccuracy || 0) - nextAcc) < 3) {
                            return;
                        }
                    }

                    this.userLat = nextLat;
                    this.userLng = nextLng;
                    this.userAccuracy = nextAcc;
                    this.gpsStatus = 'ready';
                    this.gpsMessage = `GPS aktif (±${this.userAccuracy}m)`;

                    this.refreshReportMetrics();

                    if (!this.modalOpen) {
                        this.updateUserMarker();
                        this.renderReportMarkers(false);
                    }

                    if (!this.hasCenteredOnUser && this.mapInstance && !this.modalOpen) {
                        this.hasCenteredOnUser = true;
                        let bounds = [[this.userLat, this.userLng]];
                        this.reports.forEach(r => {
                            if (r.lat && r.lng) bounds.push([Number(r.lat), Number(r.lng)]);
                        });
                        if (bounds.length > 1) {
                            this.mapInstance.fitBounds(bounds, { padding: [36, 36], maxZoom: 17 });
                        } else {
                            this.mapInstance.setView([this.userLat, this.userLng], 17);
                        }
                    }
                };

                const onError = (err) => {
                    if (err && err.code === 1) {
                        this.gpsStatus = 'denied';
                        this.gpsMessage = 'Izin GPS ditolak. Aktifkan izin lokasi browser untuk melakukan voting.';
                    } else if (err && err.code === 2) {
                        this.gpsStatus = 'unavailable';
                        this.gpsMessage = 'Sinyal GPS tidak tersedia. Pastikan layanan lokasi perangkat menyala.';
                    } else {
                        this.gpsStatus = 'error';
                        this.gpsMessage = 'Waktu baca GPS habis. Tekan tombol Perbarui GPS.';
                    }
                    this.refreshReportMetrics();
                    if (!this.modalOpen) {
                        this.renderReportMarkers(false);
                    }
                };

                navigator.geolocation.getCurrentPosition(onSuccess, onError, {
                    enableHighAccuracy: true,
                    timeout: 12000,
                    maximumAge: 5000
                });

                if (this.watchId !== null) {
                    navigator.geolocation.clearWatch(this.watchId);
                }

                this.watchId = navigator.geolocation.watchPosition(onSuccess, () => {}, {
                    enableHighAccuracy: true,
                    timeout: 15000,
                    maximumAge: 8000
                });
            },

            centerOnUser() {
                if (window.innerWidth < 640 && this.mobileViewMode !== 'map') {
                    this.setMobileViewMode('map');
                }
                this.$nextTick(() => {
                    if (!this.mapInstance) return;
                    this.mapInstance.invalidateSize();
                    if (this.userLat !== null && this.userLng !== null) {
                        this.mapInstance.setView([this.userLat, this.userLng], 18, { animate: true });
                        if (this.userMarker) this.userMarker.openPopup();
                    } else {
                        this.startGpsTracking();
                    }
                });
            },

            focusReportOnMap(report) {
                if (!report) return;
                if (window.innerWidth < 640 && this.mobileViewMode !== 'map') {
                    this.setMobileViewMode('map');
                }
                this.focusedReport = report;
                this.$nextTick(() => {
                    this.renderReportMarkers(false);
                    if (this.mapInstance && report.lat && report.lng) {
                        this.mapInstance.invalidateSize();
                        this.mapInstance.setView([Number(report.lat), Number(report.lng)], 18, { animate: true });
                        if (this.reportMarkers[report.id]) {
                            this.reportMarkers[report.id].openPopup();
                        }
                    }
                });
            },

            openModal(item) {
                this.selected = item;
                this.vote = item?.hasVoted ? (item.userVote || null) : null;
                this.comment = '';
                this.submitError = '';
                this.clearVotePhoto();
                this.syncSelectedMetrics();
                this.modalOpen = true;
            },

            closeModal() {
                this.modalOpen = false;
                this.submitError = '';
                this.clearVotePhoto();
            },

            async handleVotePhoto(event) {
                if (this.votePhotoCompressing) return;

                const file = event?.target?.files?.[0];
                if (!file) return;

                this.votePhotoError = '';

                if (file.size <= 0) {
                    this.votePhotoError = 'File foto kosong atau rusak. Silakan pilih file foto lain.';
                    if (this.$refs.votePhotoInput) this.$refs.votePhotoInput.value = '';
                    return;
                }

                const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp', 'image/gif'];
                const normalizedType = String(file.type || '').toLowerCase().trim();
                if (!allowedTypes.includes(normalizedType)) {
                    this.votePhotoError = 'Format foto tidak didukung. Gunakan file JPG, PNG, atau WEBP.';
                    if (this.$refs.votePhotoInput) this.$refs.votePhotoInput.value = '';
                    return;
                }

                const maxRawInputBytes = 25 * 1024 * 1024;
                if (file.size > maxRawInputBytes) {
                    this.votePhotoError = 'Ukuran foto asli terlalu besar (maksimal 25 MB sebelum kompresi).';
                    if (this.$refs.votePhotoInput) this.$refs.votePhotoInput.value = '';
                    return;
                }

                this.votePhotoCompressing = true;

                try {
                    if (!window.LaporPhotoCompressor || typeof window.LaporPhotoCompressor.compressImageFile !== 'function') {
                        throw new Error('Komponen kompresi foto belum siap. Silakan muat ulang halaman dan coba kembali.');
                    }

                    const result = await window.LaporPhotoCompressor.compressImageFile(file, {
                        maxDimension: 1600,
                        targetMaxBytes: 400 * 1024,
                        maxUploadBytes: 5 * 1024 * 1024,
                        qualitySteps: [0.82, 0.78, 0.72, 0.68, 0.65],
                        preferredMimeType: 'image/jpeg'
                    });

                    if (!result || !(result.blob instanceof Blob) || result.blob.size <= 0) {
                        throw new Error('Hasil kompresi foto kosong atau tidak valid. Silakan coba pilih foto lain.');
                    }

                    const maxUploadBytes = 5 * 1024 * 1024;
                    if (result.blob.size > maxUploadBytes) {
                        throw new Error('Ukuran foto setelah kompresi masih melebihi batas maksimal 5 MB.');
                    }

                    const nextPreviewUrl = URL.createObjectURL(result.blob);
                    if (this.votePhotoPreview) {
                        try { URL.revokeObjectURL(this.votePhotoPreview); } catch (_) {}
                    }

                    this.votePhotoBlob = result.blob;
                    this.votePhotoFile = result.file || result.blob;
                    this.votePhotoName = result.fileName;
                    this.votePhotoPreview = nextPreviewUrl;
                    this.votePhotoMeta = {
                        width: result.width,
                        height: result.height,
                        originalWidth: result.originalWidth,
                        originalHeight: result.originalHeight,
                        sizeBytes: result.sizeBytes,
                        sizeFormatted: result.sizeFormatted,
                        originalSizeBytes: result.originalSizeBytes,
                        originalSizeFormatted: result.originalSizeFormatted,
                        savingsPercent: result.savingsPercent,
                        mimeType: result.mimeType,
                        extension: result.extension,
                        quality: result.quality
                    };
                    this.votePhotoError = '';
                } catch (err) {
                    this.votePhotoError = err?.message || 'Gagal mengompresi foto. Silakan coba pilih foto kembali.';
                } finally {
                    this.votePhotoCompressing = false;
                    if (this.$refs && this.$refs.votePhotoInput) {
                        this.$refs.votePhotoInput.value = '';
                    }
                }
            },

            clearVotePhoto() {
                if (this.votePhotoPreview) {
                    try { URL.revokeObjectURL(this.votePhotoPreview); } catch (_) {}
                }
                this.votePhotoFile = null;
                this.votePhotoBlob = null;
                this.votePhotoPreview = null;
                this.votePhotoName = '';
                this.votePhotoMeta = null;
                this.votePhotoCompressing = false;
                this.votePhotoError = '';
                if (this.$refs && this.$refs.votePhotoInput) {
                    this.$refs.votePhotoInput.value = '';
                }
            },

            selectVote(choice) {
                if (!this.isAuthenticated) {
                    window.location.href = this.loginUrl;
                    return;
                }
                if (this.selected && this.selected.hasVoted) {
                    return;
                }
                this.submitError = '';
                this.vote = choice;
            },

            valid() {
                if (!this.selected || this.selected.hasVoted || !this.selectedWithinRadius) return false;
                if (this.votePhotoCompressing) return false;
                return Boolean(this.vote && this.comment.trim().length >= 5 && !this.votePhotoError);
            },

            calculateDistance(lat1, lon1, lat2, lon2) {
                const R = 6371e3;
                const φ1 = lat1 * Math.PI / 180;
                const φ2 = lat2 * Math.PI / 180;
                const Δφ = (lat2 - lat1) * Math.PI / 180;
                const Δλ = (lon2 - lon1) * Math.PI / 180;

                const a = Math.sin(Δφ / 2) * Math.sin(Δφ / 2) +
                          Math.cos(φ1) * Math.cos(φ2) *
                          Math.sin(Δλ / 2) * Math.sin(Δλ / 2);
                const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));

                return R * c;
            },

            async submit() {
                if (!this.isAuthenticated) {
                    window.location.href = this.loginUrl;
                    return;
                }
                if (this.submitting || this.votePhotoCompressing) return;
                if (!this.valid() || !this.selected) return;
                this.submitError = '';

                if (!navigator.onLine) {
                    this.submitError = 'Koneksi internet terputus. Voting membutuhkan jaringan aktif ke server.';
                    return;
                }
                if (!navigator.geolocation) {
                    this.submitError = 'Geolokasi tidak didukung oleh perangkat/browser Anda.';
                    return;
                }

                this.submitting = true;
                this.flash = 'Memverifikasi jarak lokasi...';

                const getPosition = () => new Promise((resolve, reject) => {
                    navigator.geolocation.getCurrentPosition(resolve, reject, {
                        enableHighAccuracy: true,
                        timeout: 12000,
                        maximumAge: 0
                    });
                });

                try {
                    const pos = await getPosition();
                    const userLat = pos.coords.latitude;
                    const userLng = pos.coords.longitude;
                    this.userLat = userLat;
                    this.userLng = userLng;
                    this.userAccuracy = Math.round(pos.coords.accuracy || 0);
                    this.gpsStatus = 'ready';
                    this.refreshReportMetrics();

                    const distance = this.calculateDistance(Number(this.selected.lat), Number(this.selected.lng), userLat, userLng);
                    const maxRadius = this.getReportRadius(this.selected);

                    if (distance > maxRadius) {
                        this.submitError = `Jarak Anda saat ini ${Math.round(distance)}m (batas radius laporan ${maxRadius}m). Dekati titik lokasi untuk voting.`;
                        this.submitting = false;
                        this.flash = '';
                        return;
                    }

                    const compressedBlob = this.votePhotoBlob || this.votePhotoFile;
                    this.flash = compressedBlob ? 'Mengunggah foto & mengirim suara...' : 'Mengirim suara validasi...';

                    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                    let fetchOptions;

                    if (compressedBlob) {
                        if (!(compressedBlob instanceof Blob) || compressedBlob.size <= 0) {
                            this.votePhotoError = 'Data foto kosong atau rusak. Silakan pilih ulang foto pendukung.';
                            this.submitting = false;
                            this.flash = '';
                            return;
                        }

                        const uploadFileName = this.votePhotoName || 'vote_photo.jpg';
                        const formData = new FormData();
                        formData.append('vote', this.vote);
                        formData.append('comment', this.comment);
                        formData.append('lat', String(userLat));
                        formData.append('lng', String(userLng));
                        formData.append('photo', compressedBlob, uploadFileName);

                        fetchOptions = {
                            method: 'POST',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken
                            },
                            body: formData
                        };
                    } else {
                        fetchOptions = {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken
                            },
                            body: JSON.stringify({
                                vote: this.vote,
                                comment: this.comment,
                                lat: userLat,
                                lng: userLng
                            })
                        };
                    }

                    const res = await fetch(`/validasi/${this.selected.id}/vote`, fetchOptions);

                    if (res.status === 401) {
                        window.location.href = this.loginUrl;
                        return;
                    }

                    const data = await res.json();
                    if (res.ok) {
                        this.flash = data.message || 'Suara validasi berhasil dikirim.';
                        this.selected.voting = data.voting;
                        if (typeof data.setuju_count !== 'undefined') {
                            this.selected.setujuCount = data.setuju_count;
                        }
                        if (typeof data.tidak_count !== 'undefined') {
                            this.selected.tidakCount = data.tidak_count;
                        }
                        this.selected.hasVoted = true;
                        this.selected.userVote = data.user_vote || this.vote;
                        this.refreshReportMetrics();
                        this.clearVotePhoto();
                        this.modalOpen = false;
                        this.$nextTick(() => {
                            this.updateUserMarker();
                            this.renderReportMarkers(false);
                        });
                    } else {
                        if (data && data.errors && data.errors.photo && data.errors.photo[0]) {
                            this.votePhotoError = data.errors.photo[0];
                        }
                        this.submitError = data.message || 'Terjadi kesalahan saat mengirim voting.';
                        this.flash = '';
                    }
                } catch (e) {
                    console.error(e);
                    if (e && e.code === 1) {
                        this.gpsStatus = 'denied';
                        this.submitError = 'Izin akses lokasi ditolak. Aktifkan GPS browser untuk melakukan voting.';
                    } else if (typeof GeolocationPositionError !== 'undefined' && e instanceof GeolocationPositionError) {
                        this.submitError = 'Gagal memperoleh koordinat GPS perangkat Anda. Coba lagi di ruang terbuka.';
                    } else {
                        this.submitError = 'Gagal terhubung ke server. Periksa jaringan Anda.';
                    }
                    this.flash = '';
                } finally {
                    this.submitting = false;
                    if (this.flash) {
                        setTimeout(() => this.flash = '', 3200);
                    }
                }
            }
        }
    }
</script>

<div class="mx-auto max-w-7xl sm:px-6 lg:px-8 py-2 sm:py-4"
    x-data="validasiManager()"
    :class="{ 'modal-open-pause-anim': modalOpen }"
    @keydown.escape.window="modalOpen=false">
    <style>
        [x-cloak] {
            display: none !important;
        }
        @keyframes validasiRadarPulse {
            0% {
                transform: scale(0.15);
                opacity: 0.85;
            }
            75% {
                opacity: 0.25;
            }
            100% {
                transform: scale(1);
                opacity: 0;
            }
        }
        path.validasi-radar-boundary {
            pointer-events: none !important;
        }
        path.validasi-radar-wave {
            transform-box: fill-box;
            transform-origin: center;
            pointer-events: none !important;
            animation: validasiRadarPulse 2.8s cubic-bezier(0.16, 1, 0.3, 1) infinite;
        }
        path.validasi-radar-wave-2 {
            animation-delay: 1.4s;
        }
        .modal-open-pause-anim path.validasi-radar-wave,
        .modal-open-pause-anim .validasi-user-ping {
            animation-play-state: paused !important;
        }
        .validasi-modal-panel {
            will-change: transform, opacity;
            contain: layout paint;
        }
        @media (max-width: 639.98px) {
            .validasi-mobile-hidden {
                display: none !important;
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

    <!-- HEADER: Tombol Back, UI Text VOTING PARTISIPATIF & Judul Laporan Masuk DIJAGA UTUH -->
    <div class="flex flex-wrap items-center justify-between gap-3 mb-3.5 sm:mb-5">
        <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
            <a href="{{ route('home') }}"
                title="Kembali ke Beranda"
                aria-label="Kembali ke Beranda"
                class="inline-flex items-center justify-center w-9 h-9 sm:w-10 sm:h-10 rounded-md border-2 border-neutral-900 bg-white hover:translate-x-[2px] hover:translate-y-[2px] shadow-[3px_3px_0_#9ca3af] transition-all shrink-0">
                <svg class="w-4 h-4 sm:w-5 sm:h-5 text-black" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
            </a>
            <div class="flex flex-col min-w-0">
                <span
                    class="text-[10px] sm:text-[11px] font-black tracking-widest uppercase border-2 border-neutral-900 bg-neutral-100 text-neutral-900 px-2 py-0.5 rounded-sm w-fit mb-0.5 sm:mb-1">
                    VOTING PARTISIPATIF
                </span>
                <h1 class="text-xl sm:text-3xl font-black text-neutral-900 leading-tight uppercase tracking-tight truncate">Lapor Masuk</h1>
            </div>
        </div>

        <!-- Strip Status GPS & Ringkasan Minimalis Terpadu -->
        <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
            <!-- Indikator Sinyal GPS -->
            <div class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-sm border-2 border-neutral-900 text-[11px] font-black uppercase tracking-wide shadow-[2px_2px_0_#9ca3af]"
                :class="{
                    'bg-emerald-50 text-emerald-900': gpsStatus === 'ready',
                    'bg-amber-50 text-amber-900': gpsStatus === 'searching',
                    'bg-red-50 text-red-900': gpsStatus === 'denied' || gpsStatus === 'unavailable' || gpsStatus === 'error'
                }">
                <span class="w-2 h-2 rounded-full shrink-0"
                    :class="{
                        'bg-emerald-600': gpsStatus === 'ready',
                        'bg-amber-500 animate-pulse': gpsStatus === 'searching',
                        'bg-red-600': gpsStatus === 'denied' || gpsStatus === 'unavailable' || gpsStatus === 'error'
                    }"></span>
                <span class="hidden md:inline"
                    x-text="gpsStatus === 'ready' ? `GPS ±${userAccuracy || 0}m` : (gpsStatus === 'searching' ? 'Mencari GPS' : 'GPS Off')"></span>
                <span class="md:hidden"
                    x-text="gpsStatus === 'ready' ? `±${userAccuracy || 0}m` : (gpsStatus === 'searching' ? 'GPS...' : 'GPS!')"></span>
            </div>

            <!-- Chip Jangkauan Aktif -->
            <div class="hidden sm:inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-sm border-2 border-neutral-400 bg-neutral-50 text-[11px] font-black uppercase text-neutral-800">
                <span>Dalam Radius:</span>
                <span class="font-mono text-emerald-700" x-text="`${reachableCount}/${reports.length}`"></span>
            </div>

            <!-- Pusatkan Posisi Saya -->
            <button type="button" @click="centerOnUser()"
                title="Pusatkan ke Posisi Saya"
                aria-label="Pusatkan ke Posisi Saya"
                class="inline-flex items-center justify-center w-8 h-8 sm:w-auto sm:h-auto sm:px-2.5 sm:py-1.5 gap-1.5 text-[11px] font-black uppercase rounded-sm border-2 border-neutral-900 bg-white text-neutral-900 hover:bg-neutral-100 hover:translate-x-[1px] hover:translate-y-[1px] shadow-[2px_2px_0_#171717] transition-all">
                <svg class="w-3.5 h-3.5 text-sky-700 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3">
                    <circle cx="12" cy="12" r="3" />
                    <path stroke-linecap="round" d="M12 2v3m0 14v3M2 12h3m14 0h3" />
                </svg>
                <span class="hidden lg:inline">Lokasi Saya</span>
            </button>

            <!-- Refresh GPS -->
            <button type="button" @click="startGpsTracking()"
                title="Perbarui Sinyal GPS"
                aria-label="Perbarui Sinyal GPS"
                class="inline-flex items-center justify-center w-8 h-8 sm:px-2.5 sm:py-1.5 text-[11px] font-black uppercase rounded-sm border-2 border-neutral-400 bg-white text-neutral-700 hover:border-neutral-900 hover:text-neutral-900 transition-colors">
                <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
            </button>
        </div>
    </div>

    <!-- PERINGATAN GPS RINGKAS (Hanya muncul bila izin GPS ditolak / bermasalah) -->
    <div x-show="gpsStatus === 'denied' || gpsStatus === 'unavailable' || gpsStatus === 'error'" x-cloak
        class="mb-3.5 flex items-center justify-between gap-2.5 px-3 py-2 rounded-sm border-2 border-red-600 bg-red-50 text-red-900 text-xs font-bold">
        <span class="truncate" x-text="gpsMessage"></span>
        <button type="button" @click="startGpsTracking()"
            class="shrink-0 px-2 py-0.5 border border-neutral-900 bg-white text-neutral-900 text-[10px] font-black uppercase">
            Coba Lagi
        </button>
    </div>

    <!-- BANNER NOTIFIKASI DUKUNGAN DUPLIKAT -->
    @if (session('duplicate_support_success'))
        @php
            $supportedMeta = session('duplicate_support_report', $highlightedReportInfo);
        @endphp
        <div x-data="{ showBanner: true }" x-show="showBanner" x-transition
            class="mb-3.5 rounded-sm border-2 border-neutral-900 bg-emerald-50 px-3.5 py-2.5 text-emerald-950 shadow-[3px_3px_0_#171717] flex items-start justify-between gap-3">
            <div class="text-xs space-y-0.5 min-w-0">
                <p class="font-black uppercase tracking-wider text-neutral-900">✓ Dukungan Partisipatif Tercatat</p>
                <p class="font-semibold text-emerald-900">{{ session('duplicate_support_success') }}</p>
                @if (! empty($supportedMeta))
                    <p class="text-[11px] font-medium text-neutral-700">
                        Kode <span class="font-mono font-black text-neutral-900">{{ $supportedMeta['kode'] ?? ('#' . ($supportedMeta['id'] ?? '')) }}</span>
                        — {{ $supportedMeta['judul'] ?? '-' }} ({{ ($supportedMeta['status'] ?? '') === 'Menunggu' ? 'Menunggu Verifikasi Admin' : 'Voting Publik' }})
                    </p>
                @endif
            </div>
            <button type="button" @click="showBanner = false"
                class="shrink-0 border border-neutral-900 bg-white px-1.5 py-0.5 text-[10px] font-black text-neutral-900"
                aria-label="Tutup notifikasi">✕</button>
        </div>
    @endif

    <!-- MOBILE: SEGMENTED SWITCH [Mode Peta] vs [Daftar Terdekat] -->
    <div class="sm:hidden mb-3">
        <div class="grid grid-cols-2 gap-1 p-1 rounded-md border-2 border-neutral-900 bg-neutral-100 shadow-[2px_2px_0_#9ca3af]"
            role="tablist" aria-label="Pilih Mode Tampilan Validasi">
            <button type="button"
                role="tab"
                :aria-selected="(mobileViewMode === 'map').toString()"
                @click="setMobileViewMode('map')"
                :class="mobileViewMode === 'map'
                    ? 'bg-neutral-900 text-white'
                    : 'bg-transparent text-neutral-700'"
                class="flex items-center justify-center gap-1.5 py-2 px-2 rounded-sm text-[11px] font-black uppercase tracking-wider transition-colors min-h-[38px]">
                <span>Mode Peta</span>
                <span class="px-1.5 py-0.2 font-mono text-[10px] font-black rounded-sm"
                    :class="mobileViewMode === 'map' ? 'bg-emerald-400 text-neutral-900' : 'bg-white text-neutral-800 border border-neutral-300'"
                    x-text="`${reachableCount}/${reports.length}`"></span>
            </button>
            <button type="button"
                role="tab"
                :aria-selected="(mobileViewMode === 'list').toString()"
                @click="setMobileViewMode('list')"
                :class="mobileViewMode === 'list'
                    ? 'bg-neutral-900 text-white'
                    : 'bg-transparent text-neutral-700'"
                class="flex items-center justify-center gap-1.5 py-2 px-2 rounded-sm text-[11px] font-black uppercase tracking-wider transition-colors min-h-[38px]">
                <span>Daftar Terdekat</span>
                <span class="px-1.5 py-0.2 font-mono text-[10px] font-black rounded-sm"
                    :class="mobileViewMode === 'list' ? 'bg-amber-400 text-neutral-900' : 'bg-white text-neutral-800 border border-neutral-300'"
                    x-text="filteredReports.length"></span>
            </button>
        </div>
    </div>

    <!-- WORKSPACE UTAMA SPLIT-VIEW MINIMALIS (7 Kolom Peta : 5 Kolom Antrian Validasi di Desktop) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">

        <!-- KOLOM KIRI: PETA INTERAKTIF & RADAR SPASIAL -->
        <div class="relative z-0 lg:col-span-7 lg:sticky lg:top-20 space-y-2.5"
            :class="{ 'validasi-mobile-hidden': mobileViewMode !== 'map' }">

            <div class="relative isolate z-0 rounded-md border-2 border-neutral-400 bg-neutral-100 shadow-[4px_4px_0_#9ca3af] overflow-hidden">
                <!-- Peta Leaflet -->
                <div id="map" wire:ignore class="h-[360px] sm:h-[440px] lg:h-[540px] w-full relative z-0"></div>

                <!-- Overlay Toolbar Peta Atas Kanan -->
                <div class="absolute top-2.5 right-2.5 z-20 flex items-center gap-1.5">
                    <button type="button" @click="fitAllReports()"
                        title="Tampilkan Semua Titik"
                        class="px-2.5 py-1 bg-white/95 hover:bg-white border-2 border-neutral-900 rounded-sm text-[10px] font-black uppercase tracking-wider text-neutral-900 shadow-[2px_2px_0_#171717]">
                        Semua Titik
                    </button>
                    <button type="button" @click="showLegend = !showLegend"
                        :aria-expanded="showLegend.toString()"
                        class="px-2.5 py-1 border-2 border-neutral-900 rounded-sm text-[10px] font-black uppercase tracking-wider shadow-[2px_2px_0_#171717]"
                        :class="showLegend ? 'bg-neutral-900 text-white' : 'bg-white/95 text-neutral-900 hover:bg-white'">
                        Info Peta
                    </button>
                </div>

                <!-- Popover Legenda Ringkas -->
                <div x-show="showLegend" x-transition.opacity x-cloak
                    class="absolute top-11 right-2.5 z-30 w-60 bg-white border-2 border-neutral-900 p-2.5 shadow-[3px_3px_0_#171717] text-[11px] font-bold text-neutral-800 space-y-1.5">
                    <div class="flex items-center justify-between border-b border-neutral-200 pb-1">
                        <span class="font-black uppercase text-[10px] tracking-wider text-neutral-900">Keterangan Simbol</span>
                        <button type="button" @click="showLegend = false" class="text-[10px] font-black text-neutral-500 hover:text-neutral-900">✕</button>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="w-3 h-3 rounded-full bg-sky-600 border border-neutral-900 shrink-0"></span>
                        <span>Posisi GPS Anda</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="w-3 h-3 rounded-full bg-sky-100 border border-dashed border-sky-600 shrink-0"></span>
                        <span>Batas Radius Voting Laporan</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="w-3 h-3 rounded-xs bg-emerald-600 border border-neutral-900 shrink-0"></span>
                        <span>Dalam Radius (Bisa Voting)</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="w-3 h-3 rounded-xs bg-blue-600 border border-neutral-900 shrink-0"></span>
                        <span>Sudah Anda Validasi</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <span class="w-3 h-3 rounded-xs bg-neutral-700 border border-neutral-900 shrink-0"></span>
                        <span>Di Luar Radius (Terkunci)</span>
                    </div>
                </div>

                <!-- Kartu Mengambang Ringkas Saat Marker Diklik -->
                <div x-show="focusedReport" x-transition.opacity x-cloak
                    class="absolute bottom-2.5 left-2.5 right-2.5 z-20 bg-white border-2 border-neutral-900 p-2.5 sm:p-3 shadow-[4px_4px_0_#171717]">
                    <div class="flex items-start gap-2.5">
                        <template x-if="focusedReport?.img">
                            <img :src="focusedReport?.img" :alt="focusedReport?.title || ''"
                                loading="lazy" decoding="async"
                                class="w-14 h-14 sm:w-16 sm:h-16 rounded-xs object-cover border border-neutral-900 bg-neutral-100 shrink-0">
                        </template>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between gap-1.5 mb-0.5">
                                <div class="flex items-center gap-1.5 min-w-0">
                                    <span class="px-1.5 py-0.2 bg-neutral-900 text-white font-mono text-[10px] font-black"
                                        x-text="focusedReport?.kode || ('#' + focusedReport?.id)"></span>
                                    <span class="px-1.5 py-0.2 border text-[10px] font-black uppercase"
                                        :class="severityBadgeClass(getEffectiveSeverity(focusedReport))"
                                        x-text="severityText(getEffectiveSeverity(focusedReport))"></span>
                                </div>
                                <button type="button" @click="focusedReport = null; renderReportMarkers(false)"
                                    class="text-xs font-black text-neutral-500 hover:text-neutral-900 px-1"
                                    aria-label="Tutup pratinjau marker">✕</button>
                            </div>
                            <p class="text-xs sm:text-sm font-black text-neutral-900 truncate" x-text="focusedReport?.title"></p>
                            <p class="text-[11px] font-semibold text-neutral-600 truncate"
                                x-text="`${focusedReport?.kategori || 'Umum'}${focusedReport?.detail_kategori ? ' (' + focusedReport.detail_kategori + ')' : ''}`"></p>
                            <div class="flex flex-wrap items-center justify-between gap-2 mt-1.5">
                                <div class="flex items-center gap-1.5 text-[11px] font-bold">
                                    <span class="px-1.5 py-0.5 border text-[10px] font-black"
                                        :class="isReportWithinRadius(focusedReport) ? 'bg-emerald-50 text-emerald-800 border-emerald-500' : 'bg-neutral-100 text-neutral-700 border-neutral-400'"
                                        x-text="userLat !== null ? `${focusedReport?._distanceText || formatDistance(getReportDistance(focusedReport))} / ${getReportRadius(focusedReport)}m` : `Radius ${getReportRadius(focusedReport)}m`"></span>
                                    <span class="font-mono text-[11px] text-emerald-700 font-black">+<span x-text="focusedReport?.setujuCount ?? 0"></span></span>
                                    <span class="font-mono text-[11px] text-red-700 font-black">-<span x-text="focusedReport?.tidakCount ?? 0"></span></span>
                                </div>
                                <button type="button" @click="openModal(focusedReport)"
                                    :class="focusedReport?.hasVoted
                                        ? 'bg-emerald-50 text-emerald-900 border-neutral-900'
                                        : ((userLat !== null && !isReportWithinRadius(focusedReport)) ? 'bg-neutral-100 text-neutral-800 border-neutral-400' : 'bg-neutral-900 text-white border-neutral-900')"
                                    class="px-3 py-1 border-2 text-[10px] font-black uppercase tracking-wider">
                                    <span x-text="focusedReport?.hasVoted ? '✓ Detail' : ((userLat !== null && !isReportWithinRadius(focusedReport)) ? 'Detail' : 'Vote')"></span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Baris Info Bawah Peta Ringkas -->
            <div class="flex flex-wrap items-center justify-between gap-2 px-1 text-[11px] font-bold text-neutral-600">
                <div class="flex items-center gap-3">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-xs bg-emerald-600 border border-neutral-900 inline-block"></span>
                        <span>Dalam Radius</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-xs bg-blue-600 border border-neutral-900 inline-block"></span>
                        <span>Sudah Divalidasi</span>
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-xs bg-neutral-700 border border-neutral-900 inline-block"></span>
                        <span>Luar Radius</span>
                    </span>
                </div>
                <span class="font-mono text-[10px] text-neutral-500"
                    x-text="userLat !== null && userLng !== null ? `${userLat.toFixed(5)}, ${userLng.toFixed(5)}` : 'Menunggu koordinat GPS...'"></span>
            </div>
        </div>

        <!-- KOLOM KANAN: FILTER RINGKAS & DAFTAR LAPORAN PADAT -->
        <div class="lg:col-span-5 flex flex-col gap-3"
            :class="{ 'validasi-mobile-hidden': mobileViewMode !== 'list' }">

            <!-- Panel Pencarian & Filter Satu Kotak Bersih -->
            <div class="bg-white border-2 border-neutral-400 rounded-md p-3 shadow-[4px_4px_0_#9ca3af] space-y-2.5">
                <!-- Input Cari -->
                <div class="relative">
                    <input type="text" x-model="searchQuery"
                        placeholder="Cari kode, judul kerusakan, atau gedung..."
                        class="w-full pl-8 pr-7 py-2 rounded-sm border-2 border-neutral-400 bg-neutral-50 focus:bg-white text-xs font-semibold text-neutral-900 focus:border-neutral-900 focus:outline-none">
                    <svg class="h-3.5 w-3.5 text-neutral-500 absolute left-2.5 top-2.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                    <button type="button" x-show="searchQuery.length > 0" x-cloak @click="searchQuery = ''"
                        class="absolute right-2 top-1.5 px-1 text-xs font-black text-neutral-500 hover:text-neutral-900"
                        aria-label="Bersihkan pencarian">✕</button>
                </div>

                <!-- Baris Filter Pills & Sortir -->
                <div class="flex flex-wrap items-center justify-between gap-1.5">
                    <div class="flex flex-wrap items-center gap-1.5">
                        <!-- Filter Dalam Radius -->
                        <button type="button" @click="onlyWithinRadius = !onlyWithinRadius"
                            :aria-pressed="onlyWithinRadius.toString()"
                            :class="onlyWithinRadius
                                ? 'bg-emerald-600 text-white border-neutral-900'
                                : 'bg-white text-neutral-800 border-neutral-400 hover:border-neutral-900'"
                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-sm border-2 text-[10px] font-black uppercase tracking-wider transition-colors cursor-pointer">
                            <span class="sm:hidden">Dalam Radius</span>
                            <span class="hidden sm:inline">Hanya yang Dalam Radius Saya</span>
                            <span class="font-mono text-[10px]" x-text="`(${reachableCount})`"></span>
                        </button>

                        <!-- Filter Belum Divalidasi -->
                        <button type="button" @click="filterUnvotedOnly = !filterUnvotedOnly"
                            :aria-pressed="filterUnvotedOnly.toString()"
                            :class="filterUnvotedOnly
                                ? 'bg-neutral-900 text-white border-neutral-900'
                                : 'bg-white text-neutral-800 border-neutral-400 hover:border-neutral-900'"
                            class="inline-flex items-center gap-1 px-2.5 py-1 rounded-sm border-2 text-[10px] font-black uppercase tracking-wider transition-colors cursor-pointer">
                            <span>Belum Vote</span>
                        </button>
                    </div>

                    <!-- Dropdown Urutan -->
                    <select id="validasiSort" x-model="sortBy" @change="userChangedSort = true"
                        aria-label="Urutkan daftar laporan"
                        class="rounded-sm border-2 border-neutral-400 bg-white px-2 py-1 text-[10px] font-black uppercase tracking-wider text-neutral-900 focus:border-neutral-900 focus:outline-none cursor-pointer">
                        <option value="terdekat">Terdekat</option>
                        <option value="terbaru">Terbaru</option>
                        <option value="dukungan">Suara Terbanyak</option>
                    </select>
                </div>

                <!-- Sub-baris Jumlah Laporan -->
                <div class="flex items-center justify-between pt-1.5 border-t border-neutral-200 text-[11px] font-bold text-neutral-500">
                    <span x-text="`${filteredReports.length} dari ${reports.length} laporan ditampilkan`"></span>
                    <template x-if="searchQuery || onlyWithinRadius || filterUnvotedOnly">
                        <button type="button" @click="searchQuery = ''; onlyWithinRadius = false; filterUnvotedOnly = false;"
                            class="text-[10px] font-black uppercase text-neutral-900 underline">
                            Reset
                        </button>
                    </template>
                </div>
            </div>

            <!-- Daftar Kartu Laporan Minimalis -->
            <div class="space-y-2.5 lg:max-h-[470px] lg:overflow-y-auto lg:pr-1">
                <template x-for="item in filteredReports" :key="item.id">
                    <article
                        @click="openModal(item)"
                        :class="Number(highlightReportId) === Number(item.id) || (focusedReport && Number(focusedReport.id) === Number(item.id))
                            ? 'border-neutral-900 bg-amber-50/40 shadow-[4px_4px_0_#171717]'
                            : 'border-neutral-400 bg-white hover:border-neutral-900 shadow-[4px_4px_0_#9ca3af]'"
                        class="border-2 rounded-md p-3 transition-all cursor-pointer group">

                        <div class="flex items-start gap-3">
                            <!-- Thumbnail Foto Persegi Bersih -->
                            <div class="w-20 h-20 rounded-xs border-2 border-neutral-900 bg-neutral-100 overflow-hidden shrink-0 relative">
                                <template x-if="item.img">
                                    <img :src="item.img" alt="" loading="lazy" decoding="async" class="w-full h-full object-cover">
                                </template>
                                <template x-if="!item.img">
                                    <div class="w-full h-full flex items-center justify-center text-[10px] font-black uppercase text-neutral-400">No Foto</div>
                                </template>
                                <span class="absolute bottom-0 inset-x-0 bg-neutral-900/90 text-white font-mono text-[9px] font-bold text-center py-0.5 truncate px-1"
                                    x-text="item.kode || ('#' + item.id)"></span>
                            </div>

                            <!-- Informasi Inti -->
                            <div class="flex-1 min-w-0">
                                <!-- Baris Badge Atas: Jarak/Radius + Tingkat Dampak -->
                                <div class="flex flex-wrap items-center justify-between gap-1 mb-1">
                                    <div class="flex flex-wrap items-center gap-1">
                                        <span class="inline-flex items-center px-1.5 py-0.5 text-[10px] font-black border rounded-xs"
                                            :class="userLat === null
                                                ? 'bg-amber-50 text-amber-900 border-amber-400'
                                                : (item._withinRadius
                                                    ? 'bg-emerald-50 text-emerald-900 border-emerald-500'
                                                    : 'bg-neutral-100 text-neutral-600 border-neutral-300')"
                                            x-text="userLat === null
                                                ? `Radius ${item._radius || getReportRadius(item)}m`
                                                : `${item._distanceText} · ${item._withinRadius ? 'Dalam Radius' : 'Luar Radius'}`"></span>

                                        <span class="inline-flex items-center px-1.5 py-0.5 text-[10px] font-black uppercase border rounded-xs"
                                            :class="severityBadgeClass(getEffectiveSeverity(item))"
                                            x-text="severityText(getEffectiveSeverity(item))"></span>
                                    </div>

                                    <span class="text-[10px] font-semibold text-neutral-400 shrink-0" x-text="item.waktu"></span>
                                </div>

                                <!-- Judul & Lokasi -->
                                <h3 class="text-sm font-black text-neutral-900 leading-snug line-clamp-1 group-hover:underline" x-text="item.title"></h3>
                                <p class="text-xs font-medium text-neutral-600 truncate mt-0.5"
                                    x-text="`${item.kategori || 'Umum'}${item.detail_kategori ? ' (' + item.detail_kategori + ')' : ''} · ${item.lokasi || '-'}`"></p>

                                <!-- Baris Bawah: Suara & Tombol Aksi -->
                                <div class="flex items-center justify-between gap-2 mt-2 pt-2 border-t border-neutral-100">
                                    <div class="flex items-center gap-1.5 text-[11px] font-black">
                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 bg-emerald-50 text-emerald-800 border border-emerald-300 rounded-xs">
                                            <span>Setuju</span>
                                            <span class="font-mono" x-text="item.setujuCount ?? 0"></span>
                                        </span>
                                        <span class="inline-flex items-center gap-1 px-1.5 py-0.5 bg-red-50 text-red-800 border border-red-300 rounded-xs">
                                            <span>Tidak</span>
                                            <span class="font-mono" x-text="item.tidakCount ?? 0"></span>
                                        </span>
                                    </div>

                                    <div class="flex items-center gap-1.5 shrink-0">
                                        <!-- Fokus ke Peta -->
                                        <button type="button"
                                            @click.stop="focusReportOnMap(item)"
                                            title="Fokus Titik di Peta"
                                            aria-label="Fokus Titik di Peta"
                                            class="inline-flex items-center justify-center w-7 h-7 rounded-xs border border-neutral-400 bg-white text-neutral-700 hover:border-neutral-900 hover:text-neutral-900">
                                            <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.828 0l-4.243-4.243a8 8 0 1111.314 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                            </svg>
                                        </button>

                                        <!-- Label CTA -->
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-xs border-2 text-[10px] font-black uppercase tracking-wider"
                                            :class="item.hasVoted
                                                ? 'bg-emerald-50 text-emerald-900 border-neutral-900'
                                                : ((userLat !== null && !item._withinRadius)
                                                    ? 'bg-neutral-100 text-neutral-600 border-neutral-300'
                                                    : 'bg-neutral-900 text-white border-neutral-900')"
                                            x-text="item.hasVoted ? '✓ Sudah Validasi' : ((userLat !== null && !item._withinRadius) ? 'Detail' : 'Vote')"></span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </article>
                </template>

                <!-- Empty State Minimalis -->
                <div x-show="filteredReports.length === 0"
                    class="text-center py-10 px-4 bg-neutral-50 rounded-md border-2 border-dashed border-neutral-400">
                    <p class="text-xs font-black uppercase tracking-wider text-neutral-700"
                        x-text="reports.length === 0
                            ? 'Belum ada laporan aktif untuk divalidasi.'
                            : (onlyWithinRadius && userLat === null
                                ? 'Aktifkan GPS untuk menyaring laporan dalam radius Anda.'
                                : 'Tidak ada laporan yang sesuai filter.')"></p>
                    <template x-if="reports.length > 0 && (searchQuery || onlyWithinRadius || filterUnvotedOnly)">
                        <button type="button" @click="searchQuery = ''; onlyWithinRadius = false; filterUnvotedOnly = false;"
                            class="mt-3 inline-flex items-center px-3.5 py-1.5 rounded-xs border-2 border-neutral-900 bg-white text-[11px] font-black uppercase tracking-wider shadow-[2px_2px_0_#171717]">
                            Tampilkan Semua Laporan
                        </button>
                    </template>
                </div>
            </div>
        </div>
    </div>

    <!-- TOAST UMPAN BALIK -->
    <div x-show="flash" x-transition.opacity.duration.150ms x-cloak
        class="fixed bottom-[calc(5rem+env(safe-area-inset-bottom))] sm:bottom-6 left-1/2 -translate-x-1/2 z-[60] max-w-[90vw] px-4 py-2.5 bg-neutral-900 text-white font-bold text-xs text-center rounded-sm border-2 border-neutral-900 shadow-[4px_4px_0_#9ca3af]">
        <span x-text="flash"></span>
    </div>

    <!-- MODAL VOTING MINIMALIS (Responsive Bottom Sheet di Mobile, Modal Tengah di Desktop) -->
    <div x-show="modalOpen" x-cloak
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-[55] flex items-end sm:items-center justify-center p-0 sm:p-4">

        <!-- Backdrop -->
        <div @click="closeModal()" class="absolute inset-0 bg-neutral-950/60"></div>

        <!-- Panel Dialog -->
        <div x-show="modalOpen"
            x-transition:enter="transition ease-out duration-200 transform"
            x-transition:enter-start="opacity-0 translate-y-full sm:translate-y-2 sm:scale-95"
            x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave="transition ease-in duration-150 transform"
            x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
            x-transition:leave-end="opacity-0 translate-y-full sm:translate-y-2 sm:scale-95"
            :style="sheetDragY > 0 ? `transform: translateY(${sheetDragY}px)` : ''"
            class="validasi-modal-panel relative mx-auto w-full sm:max-w-md bg-white border-t-2 sm:border-2 border-neutral-900 shadow-[0_-4px_24px_rgba(0,0,0,0.25)] sm:shadow-[6px_6px_0_#171717] rounded-t-2xl sm:rounded-md z-10 flex flex-col max-h-[88dvh] sm:max-h-[90dvh] overflow-hidden">

            <!-- Drag Handle Mobile -->
            <div class="sm:hidden flex justify-center pt-2 pb-1 bg-white cursor-grab shrink-0"
                @touchstart.passive="sheetStartY = $event.touches[0].clientY; sheetDragY = 0"
                @touchmove.passive="if (sheetStartY !== null) { sheetDragY = Math.max(0, $event.touches[0].clientY - sheetStartY) }"
                @touchend="if (sheetDragY > 75) { closeModal() } sheetStartY = null; sheetDragY = 0">
                <span class="h-1 w-10 rounded-full bg-neutral-300"></span>
            </div>

            <!-- Header Modal Ringkas -->
            <div class="flex items-center justify-between px-4 sm:px-5 py-3 border-b-2 border-neutral-900 bg-neutral-50 shrink-0"
                @touchstart.passive="sheetStartY = $event.touches[0].clientY; sheetDragY = 0"
                @touchmove.passive="if (sheetStartY !== null) { sheetDragY = Math.max(0, $event.touches[0].clientY - sheetStartY) }"
                @touchend="if (sheetDragY > 75) { closeModal() } sheetStartY = null; sheetDragY = 0">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="px-2 py-0.5 font-mono text-[11px] font-black bg-neutral-900 text-white"
                        x-text="selected?.kode || ('#' + (selected?.id || ''))"></span>
                    <span class="text-xs font-black uppercase tracking-wider text-neutral-900 truncate">Validasi Lapangan</span>
                </div>
                <button type="button" @click="closeModal()"
                    class="w-7 h-7 inline-flex items-center justify-center rounded-xs border-2 border-neutral-900 bg-white hover:bg-neutral-100 text-neutral-900 text-xs font-black"
                    aria-label="Tutup">✕</button>
            </div>

            <!-- Body Modal -->
            <div class="px-4 sm:px-5 py-4 overflow-y-auto overscroll-contain space-y-4"
                style="padding-bottom: max(1.25rem, env(safe-area-inset-bottom));">

                <!-- Foto & Ringkasan Laporan Terpadu -->
                <div class="border-2 border-neutral-900 rounded-sm overflow-hidden bg-white">
                    <div x-show="Boolean(selected?.img)" class="relative h-44 w-full bg-neutral-100 border-b-2 border-neutral-900">
                        <img :src="selected?.img || ''" class="w-full h-full object-cover" loading="lazy" decoding="async" alt="Foto Laporan">
                        <div class="absolute top-2 left-2 flex items-center gap-1.5">
                            <span class="px-2 py-0.5 text-[10px] font-black uppercase border bg-white/95"
                                :class="severityBadgeClass(getEffectiveSeverity(selected))"
                                x-text="`Dampak: ${severityText(getEffectiveSeverity(selected))}`"></span>
                        </div>
                        <div class="absolute bottom-2 right-2">
                            <span class="px-2 py-0.5 text-[10px] font-mono font-black border border-neutral-900"
                                :class="selectedWithinRadius ? 'bg-emerald-500 text-white' : 'bg-neutral-900 text-white'"
                                x-text="`${selectedDistanceText} / ${selectedRadius}m`"></span>
                        </div>
                    </div>

                    <div class="p-3 space-y-2">
                        <h4 class="font-black text-neutral-900 text-base leading-snug" x-text="selected?.title || ''"></h4>
                        <div class="text-xs font-medium text-neutral-600 space-y-0.5">
                            <p><span class="font-bold text-neutral-800" x-text="selected?.kategori || 'Umum'"></span>
                                <template x-if="selected?.detail_kategori">
                                    <span x-text="` · ${selected.detail_kategori}`"></span>
                                </template>
                            </p>
                            <p x-text="selected?.lokasi || '-'"></p>
                            <p class="text-[11px] text-neutral-500"
                                x-text="selected?.is_severity_verified ? 'Tingkat dampak telah diverifikasi Admin' : 'Penilaian dampak awal dari pelapor'"></p>
                        </div>

                        <!-- Bar Proporsi Suara -->
                        <div class="pt-2 border-t border-neutral-200 space-y-1.5">
                            <div class="flex items-center justify-between text-[11px] font-black">
                                <span class="text-emerald-800">Setuju: <span class="font-mono" x-text="selected?.setujuCount ?? 0"></span></span>
                                <span class="text-red-800">Tidak Setuju: <span class="font-mono" x-text="selected?.tidakCount ?? 0"></span></span>
                            </div>
                            <div class="h-2 w-full bg-neutral-200 rounded-xs overflow-hidden flex">
                                <div class="bg-emerald-600 h-full transition-all"
                                    :style="`width: ${getVotePercent(selected)}%`"></div>
                                <div class="bg-red-500 h-full transition-all"
                                    :style="`width: ${(Number(selected?.setujuCount || 0) + Number(selected?.tidakCount || 0)) > 0 ? (100 - getVotePercent(selected)) : 0}%`"></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Status: Sudah Anda Validasi -->
                <div x-show="selected?.hasVoted" x-cloak
                    class="p-3 rounded-sm border-2 border-neutral-900 bg-emerald-50 text-emerald-950 flex items-center justify-between gap-2">
                    <div>
                        <p class="text-xs font-black uppercase tracking-wider">✓ Sudah Anda Validasi</p>
                        <p class="text-[11px] font-medium text-neutral-700 mt-0.5">Suara Anda telah tersimpan (1 akun = 1 validasi).</p>
                    </div>
                    <span class="px-2 py-1 border-2 border-neutral-900 text-[10px] font-black uppercase shrink-0"
                        :class="selected?.userVote === 'tidak' ? 'bg-red-100 text-red-900' : 'bg-emerald-200 text-emerald-950'"
                        x-text="selected?.userVote === 'tidak' ? 'Tidak Setuju' : 'Setuju'"></span>
                </div>

                <!-- Peringatan Di Luar Radius -->
                <div x-show="selected && !selected.hasVoted && userLat !== null && !selectedWithinRadius" x-cloak
                    class="p-3 rounded-sm border-2 border-red-600 bg-red-50 text-red-900 text-xs font-bold">
                    Di luar jangkauan validasi (<span class="font-mono" x-text="`${selectedDistanceText} > ${selectedRadius}m`"></span>). Dekati titik lokasi kerusakan untuk memberikan suara.
                </div>

                <!-- Pesan Error Inline Pengiriman -->
                <div x-show="submitError" x-cloak
                    class="p-3 rounded-sm border-2 border-red-600 bg-red-50 text-red-800 text-xs font-bold flex items-start justify-between gap-2">
                    <span x-text="submitError"></span>
                    <button type="button" @click="submitError = ''" class="font-black text-red-900">✕</button>
                </div>

                <!-- Form Voting (Hanya Tampil Jika Belum Voting) -->
                <div x-show="!selected?.hasVoted" class="space-y-3.5">
                    <!-- Pilihan Suara -->
                    <div>
                        <label class="block text-[11px] font-black uppercase tracking-wider text-neutral-700 mb-1.5">Verifikasi Kondisi di Lokasi</label>
                        <div class="grid grid-cols-2 gap-2.5">
                            <button type="button" @click="selectVote('setuju')"
                                :disabled="Boolean(selected?.hasVoted)"
                                :class="vote === 'setuju'
                                    ? 'bg-neutral-900 text-white border-neutral-900 shadow-[3px_3px_0_#9ca3af]'
                                    : 'bg-white text-neutral-900 border-neutral-400 hover:border-neutral-900'"
                                class="h-11 text-xs font-black uppercase tracking-wider inline-flex items-center justify-center gap-1.5 rounded-sm border-2 transition-all">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                                <span>Setuju</span>
                            </button>

                            <button type="button" @click="selectVote('tidak')"
                                :disabled="Boolean(selected?.hasVoted)"
                                :class="vote === 'tidak'
                                    ? 'bg-red-600 text-white border-neutral-900 shadow-[3px_3px_0_#9ca3af]'
                                    : 'bg-white text-neutral-900 border-neutral-400 hover:border-red-700 hover:text-red-700'"
                                class="h-11 text-xs font-black uppercase tracking-wider inline-flex items-center justify-center gap-1.5 rounded-sm border-2 transition-all">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.8">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                                <span>Tidak</span>
                            </button>
                        </div>
                    </div>

                    <!-- Komentar Singkat -->
                    <div>
                        <div class="flex items-center justify-between mb-1">
                            <label class="text-[11px] font-black uppercase tracking-wider text-neutral-700">Catatan Lapangan <span class="text-red-600">*</span></label>
                            <span class="text-[10px] font-bold"
                                :class="comment.trim().length > 0 && comment.trim().length < 5 ? 'text-red-600' : 'text-neutral-400'">Min. 5 karakter</span>
                        </div>
                        <textarea x-model="comment" rows="2"
                            placeholder="Tulis kondisi aktual yang Anda lihat di lokasi..."
                            class="w-full rounded-sm border-2 px-3 py-2 text-xs sm:text-sm font-medium text-neutral-900 focus:outline-none focus:border-neutral-900 placeholder-neutral-400"
                            :class="comment.trim().length > 0 && comment.trim().length < 5 ? 'border-red-500' : 'border-neutral-400'"></textarea>
                    </div>

                    <!-- Unggah Foto Pendukung (Opsional & Ringkas) -->
                    <div class="space-y-2">
                        <input type="file" x-ref="votePhotoInput" accept="image/jpeg,image/png,image/webp,image/gif"
                            @change="handleVotePhoto($event)" class="hidden">

                        <template x-if="votePhotoCompressing">
                            <div class="rounded-sm border-2 border-neutral-900 bg-amber-50 px-3 py-2.5 text-amber-950 flex items-center gap-2.5 text-xs font-bold">
                                <svg class="animate-spin h-4 w-4 text-neutral-900 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                                <span>Mengompresi foto pendukung...</span>
                            </div>
                        </template>

                        <template x-if="!votePhotoPreview && !votePhotoCompressing">
                            <button type="button" @click="$refs.votePhotoInput && $refs.votePhotoInput.click()"
                                class="w-full py-2.5 px-3 rounded-sm border-2 border-dashed border-neutral-400 bg-neutral-50 hover:border-neutral-900 text-[11px] font-black uppercase tracking-wider text-neutral-700 flex items-center justify-center gap-2 transition-colors">
                                <svg class="w-4 h-4 text-neutral-800" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                <span>Lampirkan Foto Bukti (Opsional)</span>
                            </button>
                        </template>

                        <template x-if="votePhotoPreview">
                            <div class="rounded-sm border-2 border-neutral-900 bg-neutral-50 p-2.5 flex items-center gap-3">
                                <img :src="votePhotoPreview" alt="Preview Foto" class="w-14 h-14 object-cover rounded-xs border border-neutral-400 shrink-0">
                                <div class="flex-1 min-w-0">
                                    <p class="text-xs font-mono font-bold text-neutral-800 truncate" x-text="votePhotoName"></p>
                                    <template x-if="votePhotoMeta && votePhotoMeta.sizeFormatted">
                                        <p class="text-[10px] font-bold text-neutral-500"
                                            x-text="`${votePhotoMeta.width}×${votePhotoMeta.height} · ${votePhotoMeta.sizeFormatted}`"></p>
                                    </template>
                                    <div class="flex items-center gap-2 mt-1">
                                        <button type="button" @click="$refs.votePhotoInput && $refs.votePhotoInput.click()"
                                            class="text-[10px] font-black uppercase text-neutral-900 underline">Ganti</button>
                                        <button type="button" @click="clearVotePhoto()"
                                            class="text-[10px] font-black uppercase text-red-600 underline">Hapus</button>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <div x-show="votePhotoError" x-cloak
                            class="border-2 border-red-600 bg-red-50 text-red-700 text-xs font-bold p-2.5 rounded-sm flex items-center justify-between gap-2">
                            <span x-text="votePhotoError"></span>
                            <button type="button" @click="votePhotoError = ''" class="text-xs font-black text-neutral-900">✕</button>
                        </div>
                    </div>
                </div>

                <!-- Tombol Aksi Modal -->
                <div class="flex items-center justify-end gap-2.5 pt-3 border-t border-neutral-200">
                    <button @click="closeModal()" type="button"
                        class="px-4 h-10 text-xs font-black uppercase tracking-wider rounded-sm border-2 border-neutral-400 bg-white text-neutral-800 hover:border-neutral-900 transition-colors">
                        <span x-text="selected?.hasVoted ? 'Tutup' : 'Batal'"></span>
                    </button>

                    <button x-show="!selected?.hasVoted" type="button" @click="submit()"
                        :disabled="!valid() || submitting || votePhotoCompressing"
                        :class="(!valid() || submitting || votePhotoCompressing)
                            ? 'bg-neutral-200 text-neutral-500 border-neutral-300 cursor-not-allowed'
                            : 'bg-neutral-900 text-white border-neutral-900 hover:translate-x-[1px] hover:translate-y-[1px] shadow-[3px_3px_0_#9ca3af]'"
                        class="flex-1 sm:flex-none px-5 h-10 text-xs font-black uppercase tracking-wider rounded-sm border-2 transition-all inline-flex items-center justify-center gap-2">
                        <span x-show="!submitting && !votePhotoCompressing"
                            x-text="(selected && userLat !== null && !selectedWithinRadius) ? 'Di Luar Radius' : 'Kirim Validasi'"></span>
                        <span x-show="submitting || votePhotoCompressing" class="inline-flex items-center gap-1.5">
                            <svg class="animate-spin h-3.5 w-3.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span x-text="votePhotoCompressing ? 'Kompresi...' : 'Mengirim...'"></span>
                        </span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection
