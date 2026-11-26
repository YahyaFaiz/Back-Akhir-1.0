@extends('lapor.layouts.app')
@section('body-class', 'bg-white')
@section('content')

<script>
    function validasiManager() {
        return {
            reports: (@json($reports ?? [])).filter(r => r && r.status === 'Voting'),
            defaultVotingRadius: Number(@json($defaultVotingRadius ?? 20)) || 20,
            isAuthenticated: @json(auth()->check()),
            loginUrl: '{{ route('login', ['redirect' => route('validasi', [], false)]) }}',
            tag(s) {
                return ({
                    'Menunggu': 'bg-amber-50 text-amber-800 border-amber-300',
                    'Voting': 'bg-blue-50 text-blue-700 border-blue-200',
                    'Perbaikan': 'bg-indigo-50 text-indigo-700 border-indigo-200',
                    'Selesai': 'bg-emerald-50 text-emerald-700 border-emerald-200',
                    'Ditolak': 'bg-red-50 text-red-700 border-red-200'
                })[s] || 'bg-neutral-50 text-neutral-800 border-neutral-300';
            },
            modalOpen: false,
            selected: null,
            selectedDistanceText: 'Menunggu GPS',
            selectedRadius: 20,
            selectedWithinRadius: true,
            focusedReport: null,
            vote: null,
            comment: '',
            votePhotoFile: null,
            votePhotoPreview: null,
            votePhotoName: '',
            votePhotoError: '',
            searchQuery: '',
            onlyWithinRadius: false,
            sortBy: 'terbaru', // terbaru | terdekat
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
            gpsStatus: 'searching', // searching | ready | denied | unavailable | error
            gpsMessage: 'Mendeteksi posisi GPS perangkat Anda...',
            hasCenteredOnUser: false,

            init() {
                this.refreshReportMetrics();
                this.$watch('modalOpen', (isOpen) => {
                    document.body.classList.toggle('overflow-hidden', isOpen);
                });
                this.$nextTick(() => {
                    this.initMap();
                    this.startGpsTracking();
                });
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

            refreshReportMetrics() {
                const hasGps = this.userLat !== null && this.userLng !== null;
                let reachable = 0;

                this.reports.forEach(report => {
                    const radius = this.getReportRadius(report);
                    report._radius = radius;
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

            countReachableReports() {
                return this.reachableCount;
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

                    if (!q) return true;
                    const titleMatch = r.title && r.title.toLowerCase().includes(q);
                    const locMatch = r.lokasi && r.lokasi.toLowerCase().includes(q);
                    const kodeMatch = r.kode && r.kode.toLowerCase().includes(q);
                    const katMatch = r.kategori && r.kategori.toLowerCase().includes(q);
                    return Boolean(titleMatch || locMatch || kodeMatch || katMatch);
                });

                if (this.sortBy === 'terdekat') {
                    list = [...list].sort((a, b) => {
                        const distA = this.getReportDistance(a);
                        const distB = this.getReportDistance(b);
                        const valA = (typeof distA === 'number' && !isNaN(distA)) ? distA : Number.POSITIVE_INFINITY;
                        const valB = (typeof distB === 'number' && !isNaN(distB)) ? distB : Number.POSITIVE_INFINITY;
                        return valA - valB;
                    });
                }

                return list;
            },

            createUserIcon() {
                return L.divIcon({
                    className: 'validasi-user-marker-wrapper',
                    html: `
                        <div class="relative flex items-center justify-center w-11 h-11">
                            <span class="validasi-user-ping absolute inline-flex h-full w-full rounded-full bg-sky-400 opacity-35 animate-ping"></span>
                            <div class="relative flex items-center justify-center w-9 h-9 rounded-full bg-sky-600 text-white border-2 border-neutral-900 shadow-[2px_2px_0_#171717]" title="Posisi Anda">
                                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor">
                                    <path d="M12 12c2.761 0 5-2.239 5-5s-2.239-5-5-5-5 2.239-5 5 2.239 5 5 5zm0 2c-3.337 0-10 1.676-10 5v2a1 1 0 001 1h18a1 1 0 001-1v-2c0-3.324-6.663-5-10-5z"/>
                                </svg>
                            </div>
                        </div>
                    `,
                    iconSize: [44, 44],
                    iconAnchor: [22, 22],
                    popupAnchor: [0, -20]
                });
            },

            getMarkerIconState(report) {
                const hasGps = this.userLat !== null && this.userLng !== null;
                const inRadius = hasGps && this.isReportWithinRadius(report);
                const isSelected = Boolean(this.focusedReport && this.focusedReport.id === report.id);
                return `${hasGps ? 1 : 0}_${inRadius ? 1 : 0}_${isSelected ? 1 : 0}`;
            },

            createReportIcon(report) {
                const hasGps = this.userLat !== null && this.userLng !== null;
                const inRadius = hasGps && this.isReportWithinRadius(report);
                const isSelected = this.focusedReport && this.focusedReport.id === report.id;

                const bgClass = !hasGps
                    ? 'bg-amber-500 text-neutral-900'
                    : (inRadius ? 'bg-emerald-600 text-white' : 'bg-neutral-700 text-neutral-200');
                const ringClass = isSelected ? 'ring-4 ring-amber-300 scale-110' : '';
                const statusBadge = !hasGps
                    ? '!'
                    : (inRadius ? '✓' : '🔒');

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
                const dist = this.getReportDistance(report);
                const radius = this.getReportRadius(report);
                const inRadius = this.isReportWithinRadius(report);
                const hasGps = this.userLat !== null && this.userLng !== null;
                const distBadge = !hasGps
                    ? `<span class="inline-block px-2 py-0.5 text-[10px] font-bold uppercase bg-amber-100 text-amber-800 border border-amber-400 rounded">Menunggu GPS (Radius ${radius}m)</span>`
                    : (inRadius
                        ? `<span class="inline-block px-2 py-0.5 text-[10px] font-bold uppercase bg-emerald-100 text-emerald-800 border border-emerald-400 rounded">Dalam Radius (${Math.round(dist)}m / ${radius}m)</span>`
                        : `<span class="inline-block px-2 py-0.5 text-[10px] font-bold uppercase bg-red-100 text-red-800 border border-red-400 rounded">Di Luar Radius (${Math.round(dist)}m / ${radius}m)</span>`);

                const imgHtml = report.img
                    ? `<img src="${report.img}" alt="${report.title}" loading="lazy" decoding="async" class="w-full h-24 object-cover rounded border border-neutral-900 mb-2 bg-neutral-100">`
                    : '';

                const votedHtml = report.hasVoted
                    ? `<div class="mb-2 px-2 py-1 text-[10px] font-black uppercase bg-emerald-100 text-emerald-900 border border-neutral-900 rounded">✓ Sudah Anda Validasi (${report.userVote === 'tidak' ? 'Tidak Setuju' : 'Setuju'})</div>`
                    : '';

                return `
                    <div class="w-60 font-sans text-neutral-900 p-0.5">
                        <div class="flex items-center justify-between gap-1 mb-1">
                            <span class="text-[10px] font-black uppercase px-1.5 py-0.5 bg-neutral-900 text-white rounded">${report.kode || ('#' + report.id)}</span>
                            <span class="text-[10px] font-bold uppercase px-1.5 py-0.5 bg-blue-100 text-blue-800 border border-blue-300 rounded">${report.status}</span>
                        </div>
                        ${imgHtml}
                        <p class="font-black text-xs leading-snug mb-1">${report.title}</p>
                        <p class="text-[11px] font-bold text-neutral-600 mb-0.5">Kategori: <span class="text-neutral-900">${report.kategori || '-'}</span></p>
                        <p class="text-[11px] text-neutral-600 mb-1.5">Lokasi: ${report.lokasi || '-'}</p>
                        <div class="flex items-center gap-2 text-[11px] font-bold mb-2">
                            <span class="px-1.5 py-0.5 bg-emerald-50 text-emerald-800 border border-emerald-300 rounded">Setuju: ${report.setujuCount ?? 0}</span>
                            <span class="px-1.5 py-0.5 bg-red-50 text-red-800 border border-red-300 rounded">Tidak: ${report.tidakCount ?? 0}</span>
                        </div>
                        <div class="mb-2">${distBadge}</div>
                        ${votedHtml}
                        <button type="button" onclick="window.dispatchEvent(new CustomEvent('validasi-select-report', { detail: ${report.id} }))"
                            class="w-full py-1.5 px-2 text-[11px] font-black uppercase tracking-wide rounded border-2 border-neutral-900 ${report.hasVoted ? 'bg-emerald-50 text-emerald-900' : (inRadius ? 'bg-black text-white' : 'bg-neutral-200 text-neutral-800')}">
                            ${report.hasVoted ? '✓ Detail Validasi Anda' : (inRadius ? 'Vote Laporan Ini' : 'Lihat Detail Laporan')}
                        </button>
                    </div>
                `;
            },

            initMap() {
                if (typeof L === 'undefined') return;

                // Default center (UNTAN Pontianak)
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
                    attributionControl: false
                }).setView(center, 16);

                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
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

                // Invalidate size agar peta ter-render sempurna tanpa ubin terpotong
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
                    weight: 2,
                    dashArray: '6 6',
                    fillColor: '#38bdf8',
                    fillOpacity: 0.08,
                    interactive: false,
                    className: 'validasi-radar-boundary'
                }).addTo(this.mapInstance);

                const waveCircle1 = L.circle(reportLatLng, {
                    radius: radius,
                    color: '#0284c7',
                    weight: 2,
                    fillColor: '#0ea5e9',
                    fillOpacity: 0.22,
                    interactive: false,
                    className: 'validasi-radar-wave validasi-radar-wave-1'
                }).addTo(this.mapInstance);

                const waveCircle2 = L.circle(reportLatLng, {
                    radius: radius,
                    color: '#0284c7',
                    weight: 1.5,
                    fillColor: '#38bdf8',
                    fillOpacity: 0.16,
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
                const accuracyInfo = this.userAccuracy ? `<p class="text-[11px] text-neutral-600 mt-0.5">Akurasi GPS: <b>±${this.userAccuracy} meter</b></p>` : '';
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
                    this.gpsMessage = 'Perangkat/browser Anda tidak mendukung fitur geolokasi GPS. Peta tetap dapat dilihat namun Anda tidak dapat melakukan voting.';
                    return;
                }

                this.gpsStatus = 'searching';
                this.gpsMessage = 'Mendeteksi posisi GPS Anda untuk menentukan jangkauan radius validasi...';

                const onSuccess = (pos) => {
                    const nextLat = pos.coords.latitude;
                    const nextLng = pos.coords.longitude;
                    const nextAcc = Math.round(pos.coords.accuracy || 0);

                    // Abaikan fluktuasi GPS sangat kecil (< 2m) agar tidak memicu render ulang berlebih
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
                    this.gpsMessage = `Posisi GPS aktif (±${this.userAccuracy}m). Masuk ke dalam radar titik laporan untuk melakukan voting.`;

                    this.refreshReportMetrics();

                    // Hindari memanipulasi ulang DOM peta saat modal voting sedang terbuka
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
                            this.mapInstance.fitBounds(bounds, { padding: [40, 40], maxZoom: 17 });
                        } else {
                            this.mapInstance.setView([this.userLat, this.userLng], 17);
                        }
                    }
                };

                const onError = (err) => {
                    if (err && err.code === 1) {
                        this.gpsStatus = 'denied';
                        this.gpsMessage = 'Izin lokasi GPS ditolak. Aktifkan izin lokasi pada browser agar posisi Anda dan jangkauan radius voting dapat ditampilkan.';
                    } else if (err && err.code === 2) {
                        this.gpsStatus = 'unavailable';
                        this.gpsMessage = 'Sinyal lokasi GPS tidak tersedia. Pastikan layanan lokasi perangkat Anda aktif.';
                    } else {
                        this.gpsStatus = 'error';
                        this.gpsMessage = 'Waktu pembacaan GPS habis atau gagal memperoleh koordinat. Silakan tekan tombol Perbarui GPS.';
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
                if (!this.mapInstance) return;
                if (this.userLat !== null && this.userLng !== null) {
                    this.mapInstance.setView([this.userLat, this.userLng], 18, { animate: true });
                    if (this.userMarker) this.userMarker.openPopup();
                } else {
                    this.startGpsTracking();
                }
            },

            focusReportOnMap(report) {
                if (!report) return;
                this.focusedReport = report;
                this.renderReportMarkers(false);
                if (this.mapInstance && report.lat && report.lng) {
                    this.mapInstance.setView([Number(report.lat), Number(report.lng)], 18, { animate: true });
                    if (this.reportMarkers[report.id]) {
                        this.reportMarkers[report.id].openPopup();
                    }
                }
            },

            openModal(item) {
                this.selected = item;
                this.vote = item?.hasVoted ? (item.userVote || null) : null;
                this.comment = '';
                this.clearVotePhoto();
                this.syncSelectedMetrics();
                this.modalOpen = true;
            },

            closeModal() {
                this.modalOpen = false;
                this.clearVotePhoto();
            },

            handleVotePhoto(event) {
                this.votePhotoError = '';
                const file = event?.target?.files?.[0];
                if (!file) return;

                const allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/webp', 'image/gif'];
                if (!allowedTypes.includes(file.type)) {
                    this.votePhotoError = 'Format foto tidak didukung. Gunakan file JPG, PNG, WEBP, atau GIF.';
                    if (this.$refs.votePhotoInput) this.$refs.votePhotoInput.value = '';
                    return;
                }

                const maxSizeBytes = 5 * 1024 * 1024; // 5 MB
                if (file.size > maxSizeBytes) {
                    this.votePhotoError = 'Ukuran foto terlalu besar (maksimal 5 MB).';
                    if (this.$refs.votePhotoInput) this.$refs.votePhotoInput.value = '';
                    return;
                }

                if (this.votePhotoPreview) {
                    try { URL.revokeObjectURL(this.votePhotoPreview); } catch (_) {}
                }

                this.votePhotoFile = file;
                this.votePhotoName = file.name;
                this.votePhotoPreview = URL.createObjectURL(file);
            },

            clearVotePhoto() {
                if (this.votePhotoPreview) {
                    try { URL.revokeObjectURL(this.votePhotoPreview); } catch (_) {}
                }
                this.votePhotoFile = null;
                this.votePhotoPreview = null;
                this.votePhotoName = '';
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
                this.vote = choice;
            },
            valid() {
                if (!this.selected || this.selected.hasVoted || !this.selectedWithinRadius) return false;
                return Boolean(this.vote && this.comment.trim().length >= 5 && !this.votePhotoError);
            },
            calculateDistance(lat1, lon1, lat2, lon2) {
                const R = 6371e3; // metres
                const φ1 = lat1 * Math.PI/180;
                const φ2 = lat2 * Math.PI/180;
                const Δφ = (lat2-lat1) * Math.PI/180;
                const Δλ = (lon2-lon1) * Math.PI/180;

                const a = Math.sin(Δφ/2) * Math.sin(Δφ/2) +
                          Math.cos(φ1) * Math.cos(φ2) *
                          Math.sin(Δλ/2) * Math.sin(Δλ/2);
                const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1-a));

                return R * c; // in metres
            },

            async submit() {
                if (!this.isAuthenticated) {
                    window.location.href = this.loginUrl;
                    return;
                }
                if (!this.valid() || !this.selected) return;
                if (!navigator.onLine) {
                    this.flash = 'Koneksi internet terputus. Pengiriman voting membutuhkan koneksi internet ke server.';
                    setTimeout(() => this.flash = '', 4000);
                    return;
                }
                this.submitting = true;

                if (!navigator.geolocation) {
                    alert('Geolokasi tidak didukung oleh browser Anda.');
                    this.submitting = false;
                    return;
                }

                this.flash = 'Mengecek lokasi Anda...';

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
                        alert(`Anda harus berada dalam radius ${maxRadius} meter dari titik kerusakan untuk voting.\nJarak Anda saat ini: ${Math.round(distance)} meter.`);
                        this.submitting = false;
                        this.flash = '';
                        return;
                    }

                    this.flash = this.votePhotoFile ? 'Mengunggah foto & mengirim voting...' : 'Mengirim data...';

                    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                    let fetchOptions;

                    if (this.votePhotoFile) {
                        const formData = new FormData();
                        formData.append('vote', this.vote);
                        formData.append('comment', this.comment);
                        formData.append('lat', String(userLat));
                        formData.append('lng', String(userLng));
                        formData.append('photo', this.votePhotoFile);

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
                        this.flash = data.message;
                        this.selected.voting = data.voting;
                        if (typeof data.setuju_count !== 'undefined') {
                            this.selected.setujuCount = data.setuju_count;
                        }
                        if (typeof data.tidak_count !== 'undefined') {
                            this.selected.tidakCount = data.tidak_count;
                        }
                        this.selected.hasVoted = true;
                        this.selected.userVote = data.user_vote || this.vote;
                        this.clearVotePhoto();
                        this.modalOpen = false;
                        this.$nextTick(() => {
                            this.updateUserMarker();
                            this.renderReportMarkers(false);
                        });
                    } else {
                        this.flash = data.message || 'Terjadi kesalahan.';
                    }
                } catch (e) {
                    console.error(e);
                    if (e.code === 1) {
                        this.gpsStatus = 'denied';
                        alert('Akses lokasi ditolak. Aktifkan GPS untuk melakukan voting.');
                    } else if (typeof GeolocationPositionError !== 'undefined' && e instanceof GeolocationPositionError) {
                        alert('Gagal membaca koordinat GPS Anda.');
                    } else {
                        this.flash = 'Koneksi gagal.';
                    }
                } finally {
                    this.submitting = false;
                    setTimeout(() => this.flash = '', 3000);
                }
            }
        }
    }
</script>

<div class="mx-auto max-w-6xl sm:px-6 lg:px-8 py-2 sm:py-4"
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
        /* Hentikan sementara animasi kontinyu pada peta saat modal voting terbuka agar kompositor browser ringan */
        .modal-open-pause-anim path.validasi-radar-wave,
        .modal-open-pause-anim .validasi-user-ping {
            animation-play-state: paused !important;
        }
        .validasi-modal-panel {
            will-change: transform, opacity;
            contain: layout paint;
        }
    </style>

    <!-- HEADER -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div class="flex items-center gap-3">
            <a href="{{ route('home') }}"
                title="Kembali ke Beranda"
                aria-label="Kembali ke Beranda"
                class="inline-flex items-center justify-center w-10 h-10 rounded-md border-2 border-neutral-900 bg-white hover:translate-x-[2px] hover:translate-y-[2px] shadow-[3px_3px_0_#9ca3af] transition-all">
                <svg class="w-5 h-5 text-black" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
            </a>
            <div class="flex flex-col">
                <span
                    class="text-[11px] font-black tracking-widest uppercase border-2 border-neutral-900 bg-neutral-100 text-neutral-900 px-2 py-0.5 rounded-sm w-fit mb-1">
                    VOTING PARTISIPATIF
                </span>
                <h1 class="text-2xl sm:text-3xl font-black text-neutral-900 leading-tight uppercase tracking-tight">Lapor Masuk</h1>
            </div>
        </div>

        <!-- Tombol Kontrol Peta & GPS -->
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" @click="centerOnUser()"
                class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-black uppercase tracking-wide rounded-md border-2 border-neutral-900 bg-sky-50 text-sky-900 hover:bg-sky-100 shadow-[3px_3px_0_#171717] transition">
                <svg class="w-4 h-4 text-sky-700" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M12 12c2.761 0 5-2.239 5-5s-2.239-5-5-5-5 2.239-5 5 2.239 5 5 5zm0 2c-3.337 0-10 1.676-10 5v2a1 1 0 001 1h18a1 1 0 001-1v-2c0-3.324-6.663-5-10-5z"/>
                </svg>
                <span>Posisi Saya</span>
            </button>
            <button type="button" @click="startGpsTracking()"
                class="inline-flex items-center gap-1.5 px-3 py-2 text-xs font-bold uppercase tracking-wide rounded-md border-2 border-neutral-400 bg-white text-neutral-800 hover:border-neutral-900 shadow-[3px_3px_0_#9ca3af] transition">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                </svg>
                <span>Perbarui GPS</span>
            </button>
        </div>
    </div>

    <!-- PANEL STATUS GPS & INFORMASI RADAR VALIDASI -->
    <div class="mb-4 p-3.5 rounded-md border-2 border-neutral-900 shadow-[4px_4px_0_#9ca3af] flex flex-col md:flex-row md:items-center md:justify-between gap-3"
        :class="{
            'bg-emerald-50': gpsStatus === 'ready',
            'bg-amber-50': gpsStatus === 'searching',
            'bg-red-50': gpsStatus === 'denied' || gpsStatus === 'unavailable' || gpsStatus === 'error'
        }">
        <div class="flex items-start sm:items-center gap-3">
            <div class="w-9 h-9 rounded-md border-2 border-neutral-900 flex items-center justify-center shrink-0"
                :class="{
                    'bg-emerald-500 text-white': gpsStatus === 'ready',
                    'bg-amber-400 text-neutral-900': gpsStatus === 'searching',
                    'bg-red-500 text-white': gpsStatus === 'denied' || gpsStatus === 'unavailable' || gpsStatus === 'error'
                }">
                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M12 12c2.761 0 5-2.239 5-5s-2.239-5-5-5-5 2.239-5 5 2.239 5 5 5zm0 2c-3.337 0-10 1.676-10 5v2a1 1 0 001 1h18a1 1 0 001-1v-2c0-3.324-6.663-5-10-5z"/>
                </svg>
            </div>
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="text-xs font-black uppercase tracking-wide text-neutral-900"
                        x-text="gpsStatus === 'ready' ? 'Radar Validasi GPS Aktif' : (gpsStatus === 'searching' ? 'Mencari Sinyal GPS...' : 'Peringatan Lokasi GPS')"></span>
                    <span x-show="userLat !== null && userLng !== null" x-cloak
                        class="text-[11px] font-mono font-bold px-2 py-0.5 bg-white border border-neutral-400 rounded text-neutral-800"
                        x-text="userLat !== null && userLng !== null ? `${userLat.toFixed(5)}, ${userLng.toFixed(5)}` : ''"></span>
                </div>
                <p class="text-xs font-semibold text-neutral-700 mt-0.5" x-text="gpsMessage"></p>
            </div>
        </div>

        <div class="flex flex-wrap items-center gap-2 text-xs font-bold">
            <span class="px-2.5 py-1 rounded bg-white border-2 border-neutral-900 text-neutral-900 shadow-[2px_2px_0_#171717]">
                Radius Radar: <strong x-text="`${getActiveRadarRadius()} m`"></strong>
            </span>
            <span class="px-2.5 py-1 rounded bg-emerald-600 text-white border-2 border-neutral-900 shadow-[2px_2px_0_#171717]">
                Terjangkau: <strong x-text="`${reachableCount} / ${reports.length}`"></strong>
            </span>
        </div>
    </div>

    {{-- MAP LEAFLET (Tinggi responsif multi-device & z-index terkontrol) --}}
    <div class="mb-3 h-[300px] sm:h-[380px] lg:h-[420px] rounded-md overflow-hidden border-2 border-neutral-900 shadow-[6px_6px_0_#9ca3af] relative z-0 bg-neutral-200" id="map" wire:ignore></div>

    <!-- LEGENDA PETA VALIDASI -->
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3 px-3.5 py-2.5 bg-neutral-50 border-2 border-neutral-300 rounded-md text-xs font-bold text-neutral-700">
        <div class="flex flex-wrap items-center gap-4">
            <span class="inline-flex items-center gap-1.5">
                <span class="w-3.5 h-3.5 rounded-full bg-sky-600 border border-neutral-900 inline-block"></span>
                <span>Posisi Anda</span>
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="w-3.5 h-3.5 rounded-full bg-sky-200 border-2 border-dashed border-sky-600 inline-block"></span>
                <span>Radar Radius Validasi Laporan</span>
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="w-3.5 h-3.5 rounded-sm bg-emerald-600 border border-neutral-900 inline-block"></span>
                <span>Laporan Dalam Radius (Bisa Voting)</span>
            </span>
            <span class="inline-flex items-center gap-1.5">
                <span class="w-3.5 h-3.5 rounded-sm bg-neutral-700 border border-neutral-900 inline-block"></span>
                <span>Laporan Di Luar Radius (Terkunci)</span>
            </span>
        </div>
        <span class="text-[11px] text-neutral-500">Klik marker pada peta untuk melihat detail laporan & status radius</span>
    </div>

    <!-- PANEL DETAIL MARKER LAPORAN TERPILIH -->
    <div x-show="focusedReport" x-cloak
        class="mb-8 bg-white border-2 border-neutral-900 shadow-[4px_4px_0_#171717] rounded-md overflow-hidden">
        <div class="px-5 py-3 bg-neutral-900 text-white flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="text-xs font-black uppercase tracking-wider">Informasi Marker Laporan Terpilih</span>
                <span class="px-2 py-0.5 text-[11px] font-mono font-bold bg-amber-400 text-neutral-900 rounded" x-text="focusedReport?.kode || ('#' + focusedReport?.id)"></span>
            </div>
            <button type="button" @click="focusedReport = null; renderReportMarkers(false);"
                class="text-xs font-bold uppercase text-neutral-300 hover:text-white">
                Tutup ✕
            </button>
        </div>
        <div class="p-5 grid grid-cols-1 md:grid-cols-3 gap-5 items-center">
            <div class="h-44 rounded-md border-2 border-neutral-900 overflow-hidden bg-neutral-100">
                <img x-show="focusedReport?.img" :src="focusedReport?.img || ''" :alt="focusedReport?.title || 'Foto Laporan'" loading="lazy" decoding="async" class="w-full h-full object-cover">
            </div>
            <div class="md:col-span-2 space-y-3">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-0.5 text-xs font-bold rounded border-2" :class="tag(focusedReport?.status)" x-text="focusedReport?.status"></span>
                    <span class="px-2.5 py-0.5 text-xs font-bold rounded bg-neutral-100 border border-neutral-400 text-neutral-800" x-text="focusedReport?.kategori || 'Kategori Umum'"></span>
                    <span class="px-2.5 py-0.5 text-xs font-bold rounded border"
                        :class="isReportWithinRadius(focusedReport) ? 'bg-emerald-100 text-emerald-900 border-emerald-500' : 'bg-red-100 text-red-900 border-red-400'"
                        x-text="userLat !== null ? (isReportWithinRadius(focusedReport) ? `Dalam Radius (${focusedReport?._distanceText || formatDistance(getReportDistance(focusedReport))} / ${getReportRadius(focusedReport)}m)` : `Di Luar Radius (${focusedReport?._distanceText || formatDistance(getReportDistance(focusedReport))} / ${getReportRadius(focusedReport)}m)`) : `Radius Validasi: ${getReportRadius(focusedReport)}m`"></span>
                    <template x-if="focusedReport?.hasVoted">
                        <span class="px-2.5 py-0.5 text-xs font-black rounded border-2 border-neutral-900 bg-emerald-100 text-emerald-900 shadow-[2px_2px_0_#171717]">
                            ✓ Sudah Anda Validasi (<span x-text="focusedReport?.userVote === 'tidak' ? 'Tidak Setuju' : 'Setuju'"></span>)
                        </span>
                    </template>
                </div>

                <h3 class="text-lg font-black text-neutral-900 leading-snug" x-text="focusedReport?.title"></h3>
                <p class="text-sm font-semibold text-neutral-700" x-text="`Lokasi: ${focusedReport?.lokasi || '-'}`"></p>

                <div class="flex flex-wrap items-center gap-3 pt-1">
                    <div class="px-3 py-1.5 rounded border-2 border-emerald-600 bg-emerald-50 text-emerald-900 text-xs font-black">
                        👍 Setuju: <span x-text="focusedReport?.setujuCount ?? 0"></span>
                    </div>
                    <div class="px-3 py-1.5 rounded border-2 border-red-600 bg-red-50 text-red-900 text-xs font-black">
                        👎 Tidak Setuju: <span x-text="focusedReport?.tidakCount ?? 0"></span>
                    </div>
                    <button type="button" @click="openModal(focusedReport)"
                        :disabled="!focusedReport?.hasVoted && userLat !== null && !isReportWithinRadius(focusedReport)"
                        :class="focusedReport?.hasVoted
                            ? 'bg-emerald-100 text-emerald-900 border-neutral-900 shadow-[3px_3px_0_#171717]'
                            : ((userLat !== null && !isReportWithinRadius(focusedReport)) ? 'bg-neutral-200 text-neutral-500 border-neutral-400 cursor-not-allowed' : 'bg-black text-white border-neutral-900 hover:-translate-y-0.5 hover:translate-x-0.5 shadow-[3px_3px_0_#9ca3af]')"
                        class="ml-auto inline-flex items-center justify-center px-4 py-2 rounded-md text-xs font-black uppercase tracking-wide border-2 transition-transform">
                        <span x-text="focusedReport?.hasVoted ? '✓ Sudah Anda Validasi' : ((userLat !== null && !isReportWithinRadius(focusedReport)) ? 'Di Luar Radius Voting' : 'Buka Panel Voting')"></span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- HEADER DAFTAR & FILTER / PENCARIAN / PENGURUTAN LAPORAN -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
        <h2 class="text-sm font-black text-neutral-900 uppercase tracking-wide border-l-4 border-black pl-2">Daftar Laporan Layak Voting</h2>
        <span class="text-xs font-bold text-neutral-600" x-text="`Menampilkan ${filteredReports.length} dari ${reports.length} Laporan Aktif`"></span>
    </div>

    <div class="mb-6 bg-white rounded-md border-2 border-neutral-400 shadow-[4px_4px_0_#9ca3af] p-4 flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-3">
        <!-- Pencarian Judul / Lokasi -->
        <div class="relative flex-1">
            <input type="text" x-model="searchQuery"
                placeholder="Cari judul laporan, lokasi gedung, kode, atau kategori..."
                class="w-full pl-9 pr-8 py-2.5 rounded-sm border-2 border-neutral-400 bg-white text-sm font-medium text-neutral-900 focus:border-neutral-900 focus:outline-none">
            <svg class="h-4 w-4 text-neutral-500 absolute left-3 top-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
            </svg>
            <button type="button" x-show="searchQuery.length > 0" x-cloak @click="searchQuery = ''"
                class="absolute right-2.5 top-2.5 px-1.5 py-0.5 text-xs font-black text-neutral-500 hover:text-neutral-900"
                aria-label="Bersihkan pencarian">✕</button>
        </div>

        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
            <!-- Filter Hanya yang Dalam Radius Saya -->
            <button type="button" @click="onlyWithinRadius = !onlyWithinRadius"
                :aria-pressed="onlyWithinRadius.toString()"
                :class="onlyWithinRadius
                    ? 'bg-emerald-600 text-white border-neutral-900 shadow-[2px_2px_0_#171717]'
                    : 'bg-neutral-50 text-neutral-800 border-neutral-400 hover:border-neutral-900'"
                class="inline-flex items-center justify-center gap-2 px-3.5 py-2.5 rounded-sm border-2 text-xs font-black uppercase tracking-wider transition-all cursor-pointer">
                <span class="inline-flex h-4 w-4 items-center justify-center rounded-xs border text-[10px] font-black"
                    :class="onlyWithinRadius ? 'bg-white text-emerald-800 border-white' : 'bg-white text-transparent border-neutral-400'">✓</span>
                <span>Hanya yang Dalam Radius Saya</span>
            </button>

            <!-- Pengurutan Jarak / Waktu -->
            <div class="flex items-center gap-2">
                <label for="validasiSort" class="text-[11px] font-black uppercase tracking-wider text-neutral-600 shrink-0">Urutkan:</label>
                <select id="validasiSort" x-model="sortBy"
                    class="w-full sm:w-auto rounded-sm border-2 border-neutral-400 bg-white px-3 py-2.5 text-xs font-extrabold uppercase tracking-wider text-neutral-900 focus:border-neutral-900 focus:outline-none cursor-pointer">
                    <option value="terbaru">Terbaru</option>
                    <option value="terdekat">Jarak Terdekat</option>
                </select>
            </div>
        </div>
    </div>

    <!-- GRID CARDS -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <template x-for="item in filteredReports" :key="item.id">
            <article class="bg-white border-2 border-neutral-400 shadow-[4px_4px_0_#9ca3af] rounded-md overflow-hidden hover:border-black transition-colors duration-150 flex flex-col">
                <div class="h-48 border-b-2 border-neutral-400 bg-neutral-100 overflow-hidden relative cursor-pointer" @click="focusReportOnMap(item)">
                    <img :src="item.img" alt="" loading="lazy" decoding="async" class="w-full h-full object-cover">
                    <!-- Status & Kode Badge on Image -->
                    <div class="absolute top-3 left-3 flex flex-wrap items-center gap-1.5 pr-2">
                        <span class="inline-flex items-center px-2 py-0.5 text-[11px] font-mono font-black rounded-sm bg-neutral-900 text-white border border-neutral-900"
                            x-text="item.kode || ('#' + item.id)"></span>
                        <span class="inline-flex items-center px-2.5 py-0.5 text-xs font-bold rounded-sm border-2 shadow-[2px_2px_0_#171717]"
                            :class="tag(item.status)" x-text="item.status"></span>
                    </div>
                    <!-- Badge Sudah Anda Validasi -->
                    <template x-if="item.hasVoted">
                        <div class="absolute top-3 right-3">
                            <span class="inline-flex items-center px-2 py-0.5 text-[10px] font-black uppercase rounded-sm border-2 border-neutral-900 bg-emerald-400 text-neutral-900 shadow-[2px_2px_0_#171717]">
                                ✓ Sudah Anda Validasi
                            </span>
                        </div>
                    </template>
                    <!-- Distance / Radius Badge on Image -->
                    <div class="absolute bottom-2.5 right-2.5">
                        <span class="inline-flex items-center px-2 py-0.5 text-[11px] font-black rounded-sm border-2 border-neutral-900 shadow-[2px_2px_0_#171717]"
                            :class="userLat === null ? 'bg-amber-100 text-amber-900' : (item._withinRadius ? 'bg-emerald-500 text-white' : 'bg-neutral-800 text-neutral-200')"
                            x-text="userLat === null ? `Radius ${item._radius || getReportRadius(item)}m` : `${item._distanceText || 'Menunggu GPS'} / ${item._radius || getReportRadius(item)}m`"></span>
                    </div>
                </div>
                
                <div class="p-5 space-y-3 flex-grow flex flex-col justify-between">
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-1.5">
                            <span class="text-[11px] font-bold uppercase tracking-wide px-2 py-0.5 bg-neutral-100 border border-neutral-300 rounded text-neutral-700 truncate"
                                x-text="item.kategori || 'Fasilitas Kampus'"></span>
                            <button type="button" @click="focusReportOnMap(item)" class="text-[11px] font-bold text-sky-700 hover:underline shrink-0">
                                Lihat di Peta
                            </button>
                        </div>
                        <h3 class="text-lg font-black text-neutral-900 leading-tight mb-2" x-text="item.title"></h3>
                        <div class="flex flex-wrap items-center justify-between gap-1.5 text-xs font-semibold text-neutral-600 mb-2">
                            <span class="inline-flex items-center gap-1">
                                <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                                <span x-text="item.waktu"></span>
                            </span>
                            <span class="font-mono text-[11px] font-bold"
                                :class="userLat !== null ? (item._withinRadius ? 'text-emerald-700' : 'text-neutral-600') : 'text-amber-700'"
                                x-text="userLat !== null ? `Jarak: ${item._distanceText}` : 'GPS Belum Aktif'"></span>
                        </div>
                        <p class="text-sm font-medium text-neutral-700 mb-3" x-text="item.lokasi"></p>

                        <!-- Indikator Pilihan Voting Pengguna (Jika Sudah Voting) -->
                        <template x-if="item.hasVoted">
                            <div class="mb-3 rounded-sm border-2 border-neutral-900 bg-emerald-50 px-3 py-2 text-xs font-bold text-emerald-950 shadow-[2px_2px_0_#171717] flex items-center justify-between gap-2">
                                <span class="font-black uppercase tracking-wider text-[11px]">✓ Sudah Anda Validasi</span>
                                <span class="px-2 py-0.5 rounded-sm border border-neutral-900 text-[11px] font-black uppercase"
                                    :class="item.userVote === 'tidak' ? 'bg-red-100 text-red-900' : 'bg-emerald-200 text-emerald-950'"
                                    x-text="item.userVote === 'tidak' ? '👎 Tidak Setuju' : '👍 Setuju'"></span>
                            </div>
                        </template>

                        <!-- Ringkasan Suara Setuju & Tidak Setuju -->
                        <div class="flex items-center gap-2 pt-2 border-t border-neutral-200 text-xs font-bold">
                            <span class="px-2 py-1 rounded bg-emerald-50 text-emerald-800 border border-emerald-300">
                                👍 Setuju: <strong x-text="item.setujuCount ?? 0"></strong>
                            </span>
                            <span class="px-2 py-1 rounded bg-red-50 text-red-800 border border-red-300">
                                👎 Tidak: <strong x-text="item.tidakCount ?? 0"></strong>
                            </span>
                        </div>
                    </div>

                    <div>
                        <p x-show="!item.hasVoted && userLat !== null && !item._withinRadius" x-cloak class="text-[11px] font-bold text-red-600 mb-1.5">
                            Diluar jangkauan radius validasi (<span x-text="`${item._distanceText || ''} > ${item._radius || getReportRadius(item)}m`"></span>).
                        </p>
                        <button type="button" @click="openModal(item)"
                            :class="item.hasVoted
                                ? 'bg-emerald-50 text-emerald-900 border-neutral-900 shadow-[2px_2px_0_#9ca3af]'
                                : ((userLat !== null && !item._withinRadius) ? 'bg-neutral-200 text-neutral-700 border-neutral-400' : 'bg-black text-white border-neutral-900 hover:-translate-y-0.5 hover:translate-x-0.5 shadow-[3px_3px_0_#9ca3af]')"
                            class="mt-2 w-full inline-flex items-center justify-center h-11 px-4 rounded-md text-xs sm:text-sm font-black uppercase tracking-wide border-2 transition-transform duration-150">
                            <svg class="w-4 h-4 mr-2 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                            <span x-text="item.hasVoted ? '✓ Sudah Anda Validasi' : ((userLat !== null && !item._withinRadius) ? 'Detail (Di Luar Radius)' : 'Lihat & Voting')"></span>
                        </button>
                    </div>
                </div>
            </article>
        </template>

        <!-- Empty State -->
        <div x-show="filteredReports.length === 0" class="col-span-full text-center py-12 bg-white rounded-md border-2 border-neutral-400 border-dashed px-4">
            <svg class="w-10 h-10 text-neutral-400 mx-auto mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
            </svg>
            <p class="text-neutral-700 font-black uppercase tracking-wide text-sm"
                x-text="reports.length === 0 ? 'Tidak ada laporan untuk divalidasi saat ini.' : (onlyWithinRadius && userLat === null ? 'Lokasi GPS belum aktif untuk memfilter radius Anda.' : 'Tidak ada laporan yang cocok dengan filter / pencarian.')"></p>
            <template x-if="reports.length > 0 && (searchQuery || onlyWithinRadius)">
                <button type="button" @click="searchQuery = ''; onlyWithinRadius = false;"
                    class="mt-3 inline-flex items-center px-4 py-2 rounded-sm border-2 border-neutral-900 bg-neutral-900 text-white text-xs font-black uppercase tracking-wider shadow-[2px_2px_0_#9ca3af]">
                    Reset Filter
                </button>
            </template>
        </div>
    </div>

    <!-- TOAST -->
    <div x-show="flash" x-transition.opacity.duration.150ms
        class="fixed bottom-6 left-1/2 -translate-x-1/2 z-50 px-5 py-3 bg-neutral-900 text-white font-bold text-sm rounded-md border-2 border-neutral-900 shadow-[4px_4px_0_#a3a3a3]">
        <span x-text="flash"></span>
    </div>

    <!-- MODAL VOTING (Dioptimalkan tanpa backdrop-blur dan tanpa DOM teleport/inert traversal berat) -->
    <div x-show="modalOpen" x-cloak
        x-transition:enter="transition ease-out duration-150"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-100"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-50 flex items-center justify-center p-4">

        <!-- Backdrop ringan tanpa backdrop-filter blur -->
        <div @click="closeModal()" class="absolute inset-0 bg-neutral-950/65"></div>

        <!-- Dialog -->
        <div x-show="modalOpen"
            x-transition:enter="transition ease-out duration-150 transform"
            x-transition:enter-start="opacity-0 scale-95 translate-y-2"
            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
            x-transition:leave="transition ease-in duration-100 transform"
            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
            x-transition:leave-end="opacity-0 scale-95 translate-y-2"
            class="validasi-modal-panel relative mx-auto w-full max-w-lg bg-white border-2 border-neutral-900 shadow-[4px_4px_0_#171717] rounded-md z-10 flex flex-col max-h-[90dvh] overflow-y-auto">

            <!-- Header -->
            <div class="flex items-center justify-between px-6 py-4 border-b-2 border-neutral-900 bg-neutral-50 sticky top-0 z-20">
                <div>
                    <h3 class="text-xl font-black text-neutral-900 uppercase tracking-wide">Cast Your Vote</h3>
                    <p class="text-xs font-semibold text-neutral-500 mt-0.5 uppercase tracking-wide">Apakah kamu setuju laporan ini akurat?</p>
                </div>
                <button type="button" @click="closeModal()"
                    class="p-1.5 rounded-sm border-2 border-neutral-900 bg-white hover:bg-neutral-200 text-neutral-900 transition-colors shadow-[2px_2px_0_#171717]" aria-label="Tutup">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Body -->
            <div class="px-6 py-5">
                <div class="mb-5 bg-neutral-100 border-2 border-neutral-900 p-4 rounded-md shadow-[3px_3px_0_#a3a3a3]">
                    <div class="flex items-center justify-between gap-2 mb-1">
                        <p class="text-xs font-bold text-neutral-500 uppercase tracking-widest">Detail Laporan</p>
                        <span class="px-2 py-0.5 text-[11px] font-mono font-black bg-neutral-900 text-white rounded" x-text="selected?.kode || ('#' + (selected?.id || ''))"></span>
                    </div>
                    <h4 class="font-black text-neutral-900 text-lg leading-tight mb-2" x-text="selected?.title || ''"></h4>
                    <div class="space-y-1 text-sm font-semibold text-neutral-700">
                        <p class="flex items-start"><span class="w-24 inline-block text-neutral-500">Kategori:</span> <span x-text="selected?.kategori || '-'"></span></p>
                        <p class="flex items-start"><span class="w-24 inline-block text-neutral-500">Lokasi:</span> <span x-text="selected?.lokasi || '-'"></span></p>
                        <p class="flex items-start"><span class="w-24 inline-block text-neutral-500">Status:</span> <span x-text="selected?.status || '-'"></span></p>
                        <p class="flex items-start"><span class="w-24 inline-block text-neutral-500">Radius Vote:</span> <span x-text="`${selectedRadius} meter`"></span></p>
                        <p class="flex items-start"><span class="w-24 inline-block text-neutral-500">Jarak Anda:</span> <span x-text="selectedDistanceText"></span></p>
                    </div>
                    <div class="mt-3 pt-2.5 border-t border-neutral-300 flex items-center gap-2 text-xs font-black">
                        <span class="px-2.5 py-1 rounded bg-emerald-100 text-emerald-900 border border-emerald-400">👍 Setuju: <span x-text="selected?.setujuCount ?? 0"></span></span>
                        <span class="px-2.5 py-1 rounded bg-red-100 text-red-900 border border-red-400">👎 Tidak Setuju: <span x-text="selected?.tidakCount ?? 0"></span></span>
                    </div>
                </div>

                <!-- Banner Jika Pengguna Sudah Melakukan Voting -->
                <div x-show="selected?.hasVoted" x-cloak
                    class="mb-5 p-4 rounded-md border-2 border-neutral-900 bg-emerald-50 text-emerald-950 shadow-[3px_3px_0_#171717] space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-black uppercase tracking-wider text-emerald-900">✓ Sudah Anda Validasi</span>
                        <span class="px-2.5 py-0.5 rounded-sm border-2 border-neutral-900 text-xs font-black uppercase"
                            :class="selected?.userVote === 'tidak' ? 'bg-red-100 text-red-900' : 'bg-emerald-200 text-emerald-950'"
                            x-text="selected?.userVote === 'tidak' ? 'Pilihan Anda: 👎 Tidak Setuju' : 'Pilihan Anda: 👍 Setuju'"></span>
                    </div>
                    <p class="text-xs font-semibold text-neutral-700">
                        Suara validasi Anda telah tercatat untuk laporan ini. Setiap pengguna hanya dapat memberikan satu suara per laporan.
                    </p>
                </div>

                <!-- Peringatan Jika Di Luar Radius Validasi -->
                <div x-show="selected && !selected.hasVoted && userLat !== null && !selectedWithinRadius" x-cloak
                    class="mb-5 p-3.5 rounded-md border-2 border-red-700 bg-red-50 text-red-900 text-xs font-bold shadow-[2px_2px_0_#991b1b]">
                    Posisi Anda saat ini berada di luar radius validasi laporan ini (<span x-text="`${selectedDistanceText} dari batas maksimal ${selectedRadius}m`"></span>). Dekati lokasi laporan untuk memberikan voting.
                </div>

                <!-- Foto Kerusakan -->
                <div x-show="Boolean(selected?.img)" x-cloak
                    class="mb-5 w-full h-52 overflow-hidden rounded-md border-2 border-neutral-900 shadow-[3px_3px_0_#a3a3a3] bg-neutral-200">
                    <img :src="selected?.img || ''" class="w-full h-full object-cover" loading="lazy" decoding="async" alt="Foto Kerusakan">
                </div>

                <!-- Your Vote -->
                <label class="text-sm font-black text-neutral-900 uppercase tracking-wide mb-3 block border-l-4 border-black pl-2">Pilihan Kamu</label>
                <div class="flex gap-3 mb-5">
                    <!-- Setuju -->
                    <button type="button" @click="selectVote('setuju')"
                        :disabled="Boolean(selected?.hasVoted)"
                        :class="vote === 'setuju' ? 'bg-black text-white border-black shadow-[3px_3px_0_#171717] -translate-y-0.5 -translate-x-0.5' : 'bg-white text-neutral-900 border-neutral-400 hover:border-black'"
                        class="flex-1 h-12 text-sm font-bold uppercase tracking-wide inline-flex items-center justify-center gap-2 rounded-md border-2 transition-transform duration-100 disabled:opacity-60 disabled:cursor-not-allowed">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                        </svg>
                        Setuju
                    </button>

                    <!-- Tidak Setuju -->
                    <button type="button" @click="selectVote('tidak')"
                        :disabled="Boolean(selected?.hasVoted)"
                        :class="vote === 'tidak' ? 'bg-red-600 text-white border-red-900 shadow-[3px_3px_0_#7f1d1d] -translate-y-0.5 -translate-x-0.5' : 'bg-white text-neutral-900 border-neutral-400 hover:border-red-900 hover:text-red-700'"
                        class="flex-1 h-12 text-sm font-bold uppercase tracking-wide inline-flex items-center justify-center gap-2 rounded-md border-2 transition-transform duration-100 disabled:opacity-60 disabled:cursor-not-allowed">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                        Tidak
                    </button>
                </div>

                <!-- Form Komentar & Foto Pendukung (Hanya Tampil Jika Belum Voting) -->
                <div x-show="!selected?.hasVoted">
                    <!-- Comment -->
                    <label class="text-sm font-black text-neutral-900 uppercase tracking-wide mb-2 block border-l-4 border-black pl-2">Alasan & Komentar <span class="text-red-600 ml-1 text-xs">*wajib</span></label>
                    <textarea x-model="comment" rows="3" placeholder="Mengapa Anda setuju/tidak setuju? Jelaskan secara detail..."
                        class="mt-1 w-full rounded-md border-2 px-4 py-3 text-sm font-medium transition-colors focus:outline-none focus:border-neutral-900 focus:ring-0 placeholder-neutral-400"
                        :class="comment.trim().length > 0 && comment.trim().length < 5 ? 'border-red-500' : 'border-neutral-400'"></textarea>
                    <p class="mt-1.5 text-[11px] font-bold tracking-wide uppercase mb-5" :class="comment.trim().length > 0 && comment.trim().length < 5 ? 'text-red-600' : 'text-neutral-500'">
                        Minimal 5 karakter.
                    </p>

                    <!-- Foto Pendukung Voting (Opsional) -->
                    <div class="space-y-2.5 pt-3 border-t-2 border-dashed border-neutral-300">
                        <div class="flex items-center justify-between gap-2">
                            <label class="text-xs font-black text-neutral-900 uppercase tracking-wide border-l-4 border-black pl-2">
                                Foto Pendukung <span class="text-neutral-500 font-bold">(Opsional)</span>
                            </label>
                            <span class="text-[10px] font-bold uppercase text-neutral-500">JPG, PNG, WEBP • Maks. 5 MB</span>
                        </div>

                        <input type="file" x-ref="votePhotoInput" accept="image/jpeg,image/png,image/webp,image/gif"
                            @change="handleVotePhoto($event)" class="hidden">

                        <template x-if="!votePhotoPreview">
                            <button type="button" @click="$refs.votePhotoInput && $refs.votePhotoInput.click()"
                                class="w-full py-3 px-4 rounded-md border-2 border-dashed border-neutral-400 bg-neutral-50 hover:border-neutral-900 hover:bg-neutral-100 text-xs font-extrabold uppercase tracking-wider text-neutral-700 flex items-center justify-center gap-2 transition">
                                <svg class="w-4 h-4 text-neutral-800" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                <span>Tambahkan Foto Kondisi Saat Ini</span>
                            </button>
                        </template>

                        <template x-if="votePhotoPreview">
                            <div class="rounded-md border-2 border-neutral-900 bg-neutral-50 p-3 shadow-[3px_3px_0_#9ca3af] space-y-2.5">
                                <div class="relative h-40 w-full rounded overflow-hidden border border-neutral-400 bg-neutral-200">
                                    <img :src="votePhotoPreview" alt="Preview Foto Pendukung" class="w-full h-full object-cover">
                                </div>
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="text-xs font-mono font-bold text-neutral-700 truncate max-w-[180px]" x-text="votePhotoName"></span>
                                    <div class="flex items-center gap-2">
                                        <button type="button" @click="$refs.votePhotoInput && $refs.votePhotoInput.click()"
                                            class="px-2.5 py-1 rounded-sm border-2 border-neutral-900 bg-white text-[11px] font-extrabold uppercase tracking-wider text-neutral-900 hover:bg-neutral-100">
                                            Ganti Foto
                                        </button>
                                        <button type="button" @click="clearVotePhoto()"
                                            class="px-2.5 py-1 rounded-sm border-2 border-red-600 bg-red-50 text-[11px] font-extrabold uppercase tracking-wider text-red-700 hover:bg-red-100">
                                            Batalkan
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </template>

                        <div x-show="votePhotoError" x-cloak
                            class="border-2 border-red-600 bg-red-50 text-red-700 text-xs font-bold p-2.5 rounded-md shadow-[2px_2px_0_#171717] flex items-center gap-2">
                            <span class="inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-sm bg-red-600 text-white font-black text-[10px]">!</span>
                            <span x-text="votePhotoError"></span>
                        </div>
                    </div>
                </div>

                <!-- Actions -->
                <div class="mt-6 flex flex-col-reverse sm:flex-row sm:justify-end gap-3 pt-4 border-t-2 border-neutral-200">
                    <button @click="closeModal()" type="button"
                        class="inline-flex justify-center items-center px-6 h-11 text-sm font-bold uppercase tracking-wide rounded-md border-2 border-neutral-400 bg-white hover:bg-neutral-100 transition-colors">
                        <span x-text="selected?.hasVoted ? 'Tutup' : 'Batal'"></span>
                    </button>
                    <button type="button" @click="submit()" :disabled="Boolean(selected?.hasVoted) || !valid() || submitting"
                        :class="(Boolean(selected?.hasVoted) || !valid() || submitting) ? 'bg-neutral-300 text-neutral-500 border-neutral-400 cursor-not-allowed' : 'bg-blue-600 text-white border-neutral-900 hover:-translate-y-0.5 hover:translate-x-0.5 shadow-[3px_3px_0_#1e3a8a]'"
                        class="inline-flex justify-center items-center px-8 h-11 text-sm font-black uppercase tracking-wide rounded-md border-2 transition-transform duration-100 w-full sm:w-auto">
                        <span x-show="!submitting"
                            x-text="selected?.hasVoted ? '✓ Sudah Anda Validasi' : ((selected && userLat !== null && !selectedWithinRadius) ? 'Di Luar Radius' : 'Submit Vote')"></span>
                        <span x-show="submitting" class="flex items-center gap-2">
                            <svg class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <span x-text="votePhotoFile ? 'Mengunggah...' : 'Mengirim...'"></span>
                        </span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection