<x-layouts::app :title="__('Pemetaan Wilayah Spasial')">

    <!-- ================= LOGIKA ALPINE.JS & LEAFLET-GEOMAN ================= -->
    <script>
        window.pemetaanMap = function () {
            const allowedScopesData = {{ \Illuminate\Support\Js::from($allowedScopesData ?? []) }};
            const parentOptionsData = {{ \Illuminate\Support\Js::from($parentOptionsData ?? []) }};
            const prodiParentMap = {{ \Illuminate\Support\Js::from($prodiParentMap ?? []) }};
            const gedungMasterList = {{ \Illuminate\Support\Js::from($gedungMasterList ?? []) }};
            const initialGeofences = {{ \Illuminate\Support\Js::from($geofencesData ?? []) }};
            const referencePolygons = {{ \Illuminate\Support\Js::from($referencePolygonsData ?? []) }};

            let defaultScope = 'Prodi';
            if ('UNTAN' in allowedScopesData) defaultScope = 'UNTAN';
            else if ('Fakultas' in allowedScopesData) defaultScope = 'Fakultas';
            else if ('Prodi' in allowedScopesData) defaultScope = 'Prodi';
            else if ('Gedung' in allowedScopesData) defaultScope = 'Gedung';

            const defaultParent = parentOptionsData.length > 0
                ? parentOptionsData[0]
                : 'Kawasan Universitas Tanjungpura (UNTAN)';

            return {
                map: null,
                drawnItems: null,
                savedLayerGroup: null,
                referenceLayerGroup: null,
                activeEditableLayer: null,
                polygonMap: {},
                activeScope: 'Semua',
                searchQuery: '',
                isEditMode: false,
                selectedId: null,
                originalEditItem: null,
                isSaving: false,
                customGedungMode: false,
                validationWarning: '',

                form: {
                    nama: '',
                    scope: defaultScope,
                    parent_nama: defaultParent,
                    kode: '',
                    deskripsi: '',
                    luas: '0 m²',
                    coordinates: []
                },

                geofences: initialGeofences,
                referencePolygons: referencePolygons,
                allowedScopesData: allowedScopesData,
                parentOptionsData: parentOptionsData,
                prodiParentMap: prodiParentMap,
                gedungMasterList: gedungMasterList,

                get availableScopesList() {
                    return Object.keys(this.allowedScopesData);
                },

                get availableNamesForScope() {
                    if (this.form.scope === 'UNTAN') {
                        return null;
                    }
                    if (this.form.scope === 'Gedung' && this.customGedungMode) {
                        return null;
                    }
                    const list = this.allowedScopesData[this.form.scope] ?? null;
                    if (Array.isArray(list)) {
                        if (this.isEditMode && this.form.nama && !list.includes(this.form.nama)) {
                            return [this.form.nama, ...list];
                        }
                        if (this.form.scope === 'Gedung' && list.length === 0) {
                            return null;
                        }
                    }
                    return list;
                },

                get resolvedParentLabel() {
                    if (this.form.scope === 'UNTAN') {
                        return 'Induk Utama Kampus (Root)';
                    }
                    if (this.form.scope === 'Fakultas') {
                        return 'Kawasan Universitas Tanjungpura (UNTAN)';
                    }
                    if (this.form.scope === 'Prodi') {
                        return this.prodiParentMap[this.form.nama] || 'Pilih Prodi untuk melihat Fakultas Induk';
                    }
                    return this.form.parent_nama || defaultParent;
                },

                csrfToken: document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',

                countScope(sc) {
                    return this.geofences.filter(g => g.scope === sc).length;
                },

                get filteredGeofences() {
                    const q = this.searchQuery.toLowerCase().trim();
                    return this.geofences.filter(g => {
                        const matchScope = this.activeScope === 'Semua' || g.scope === this.activeScope;
                        const parentStr = (g.parent_nama || '').toLowerCase();
                        const matchQuery = !q ||
                            (g.nama || '').toLowerCase().includes(q) ||
                            (g.scope || '').toLowerCase().includes(q) ||
                            parentStr.includes(q);
                        return matchScope && matchQuery;
                    });
                },

                onScopeChange() {
                    this.form.nama = '';
                    this.validationWarning = '';
                    if (this.form.scope === 'UNTAN') {
                        this.form.parent_nama = 'Induk Utama Kampus';
                    } else if (this.form.scope === 'Fakultas') {
                        const fakList = this.allowedScopesData['Fakultas'] || [];
                        if (fakList.length === 1) {
                            this.form.nama = fakList[0];
                        }
                        this.form.parent_nama = 'Kawasan Universitas Tanjungpura (UNTAN)';
                    } else if (this.form.scope === 'Prodi') {
                        const prodiList = this.allowedScopesData['Prodi'] || [];
                        if (prodiList.length === 1) {
                            this.form.nama = prodiList[0];
                            this.form.parent_nama = this.prodiParentMap[this.form.nama] || defaultParent;
                        }
                    } else if (this.form.scope === 'Gedung') {
                        this.form.parent_nama = defaultParent;
                    }
                    this.validateGeometryFrontend();
                },

                onNamaChange() {
                    if (this.form.scope === 'Prodi') {
                        this.form.parent_nama = this.prodiParentMap[this.form.nama] || defaultParent;
                    } else if (this.form.scope === 'Gedung') {
                        const found = this.gedungMasterList.find(g => g.nama === this.form.nama);
                        if (found) {
                            if (found.scope) this.form.parent_nama = found.scope;
                            if (found.kode) this.form.kode = found.kode;
                            if (found.deskripsi) this.form.deskripsi = found.deskripsi;
                        }
                    }
                    this.validateGeometryFrontend();
                },

                getLayerStyle(scope, isReference = false) {
                    const styles = {
                        'UNTAN': {
                            color: '#9333ea',
                            fillColor: '#c084fc',
                            fillOpacity: isReference ? 0.06 : 0.12,
                            weight: 2.5,
                            dashArray: '6, 4'
                        },
                        'Fakultas': {
                            color: '#4f46e5',
                            fillColor: '#818cf8',
                            fillOpacity: isReference ? 0.10 : 0.25,
                            weight: 2.5,
                            dashArray: null
                        },
                        'Prodi': {
                            color: '#2563eb',
                            fillColor: '#60a5fa',
                            fillOpacity: 0.35,
                            weight: 2,
                            dashArray: null
                        },
                        'Gedung': {
                            color: '#059669',
                            fillColor: '#34d399',
                            fillOpacity: 0.45,
                            weight: 2,
                            dashArray: null
                        }
                    };
                    return styles[scope] || styles['Prodi'];
                },

                // 1. Inisialisasi Peta & Leaflet-Geoman
                initMap() {
                    this.$nextTick(() => {
                        const mapEl = document.getElementById('leaflet-map');
                        if (!mapEl || typeof L === 'undefined') return;

                        if (this.map) {
                            try {
                                this.map.remove();
                            } catch (e) {}
                            this.map = null;
                        }
                        if (mapEl._leaflet_id) {
                            mapEl._leaflet_id = null;
                            mapEl.innerHTML = '';
                        }

                        this.map = L.map('leaflet-map', {
                            zoomControl: true,
                            doubleClickZoom: false,
                            attributionControl: false,
                            minZoom: 13,
                            maxZoom: 24,
                            maxBounds: [
                                [-0.110, 109.270],
                                [-0.005, 109.420]
                            ],
                            maxBoundsViscosity: 0.8
                        }).setView([-0.0585, 109.3455], 15);

                        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                            maxZoom: 24,
                            maxNativeZoom: 19,
                            attribution: '&copy; OpenStreetMap contributors'
                        }).addTo(this.map);

                        this.referenceLayerGroup = new L.FeatureGroup().addTo(this.map);
                        this.savedLayerGroup = new L.FeatureGroup().addTo(this.map);
                        this.drawnItems = new L.FeatureGroup().addTo(this.map);

                        // Integrasi Leaflet-Geoman Toolbar
                        if (this.map.pm) {
                            this.map.pm.addControls({
                                position: 'topleft',
                                drawMarker: false,
                                drawCircleMarker: false,
                                drawPolyline: false,
                                drawRectangle: false,
                                drawCircle: false,
                                drawText: false,
                                drawPolygon: true,
                                editMode: true,
                                dragMode: true,
                                cutPolygon: false,
                                removalMode: true,
                                rotateMode: false
                            });

                            this.map.pm.setGlobalOptions({
                                allowSelfIntersection: false,
                                snappable: true,
                                snapDistance: 12,
                                snapMiddle: true,
                                layerGroup: this.drawnItems,
                                pathOptions: {
                                    color: '#f59e0b',
                                    fillColor: '#fbbf24',
                                    fillOpacity: 0.45,
                                    weight: 3
                                }
                            });

                            // Event ketika mulai menggambar di Leaflet-Geoman
                            this.map.on('pm:drawstart', ({ workingLayer }) => {
                                this.validationWarning = '';
                                if (!this.isEditMode) {
                                    this.drawnItems.clearLayers();
                                    this.form.coordinates = [];
                                    this.form.luas = '0 m²';
                                }
                                if (workingLayer) {
                                    workingLayer.on('pm:vertexadded', () => {
                                        this.extractSpatialData(workingLayer);
                                    });
                                }
                            });

                            // Event ketika polygon baru selesai digambar via Geoman
                            this.map.on('pm:create', (e) => {
                                const layer = e.layer;
                                this.drawnItems.clearLayers();
                                this.drawnItems.addLayer(layer);
                                this.activeEditableLayer = layer;

                                this.bindGeomanLayerListeners(layer);
                                this.extractSpatialData(layer);

                                // Aktifkan vertex editing pada layer yang baru digambar agar mudah dirapikan
                                if (layer.pm) {
                                    layer.pm.enable({
                                        allowSelfIntersection: false,
                                        snappable: true,
                                        snapDistance: 12
                                    });
                                }
                            });

                            // Event ketika layer dihapus menggunakan tombol Removal Geoman
                            this.map.on('pm:remove', (e) => {
                                if (this.drawnItems.getLayers().length === 0 || e.layer === this.activeEditableLayer) {
                                    this.form.coordinates = [];
                                    this.form.luas = '0 m²';
                                    this.activeEditableLayer = null;
                                    this.validationWarning = '';
                                }
                            });
                        }

                        // Delegasi klik tombol di dalam popup Leaflet (Edit / Hapus langsung dari peta)
                        mapEl.addEventListener('click', (evt) => {
                            const editBtn = evt.target.closest('[data-popup-edit-id]');
                            if (editBtn) {
                                const id = Number(editBtn.getAttribute('data-popup-edit-id'));
                                const item = this.geofences.find(g => Number(g.id) === id);
                                if (item) {
                                    this.map.closePopup();
                                    this.editGeofence(item);
                                }
                                return;
                            }

                            const delBtn = evt.target.closest('[data-popup-delete-id]');
                            if (delBtn) {
                                const id = Number(delBtn.getAttribute('data-popup-delete-id'));
                                const item = this.geofences.find(g => Number(g.id) === id);
                                if (item) {
                                    this.map.closePopup();
                                    this.deleteGeofence(item);
                                }
                            }
                        });

                        this.renderSavedPolygons(true);

                        setTimeout(() => {
                            if (this.map) this.map.invalidateSize();
                        }, 150);
                    });
                },

                bindGeomanLayerListeners(layer) {
                    if (!layer) return;

                    const syncHandler = () => {
                        this.extractSpatialData(layer);
                    };

                    layer.on('pm:edit', syncHandler);
                    layer.on('pm:vertexadded', syncHandler);
                    layer.on('pm:vertexremoved', syncHandler);
                    layer.on('pm:markerdragend', syncHandler);
                    layer.on('pm:dragend', syncHandler);
                    layer.on('pm:cut', syncHandler);
                    layer.on('pm:remove', () => {
                        this.form.coordinates = [];
                        this.form.luas = '0 m²';
                        this.activeEditableLayer = null;
                        this.validationWarning = '';
                    });
                },

                // 2. Perpindahan Tab Scope Wilayah
                switchScope(scope) {
                    this.activeScope = scope;
                    if (!this.isEditMode) {
                        if (scope !== 'Semua' && (scope in this.allowedScopesData)) {
                            this.form.scope = scope;
                            this.onScopeChange();
                        }
                    }
                    this.renderSavedPolygons(true);
                },

                // 3. Render Poligon Sesuai Urutan Layer (UNTAN -> Fakultas -> Prodi -> Gedung)
                renderSavedPolygons(shouldFitBounds = false) {
                    if (!this.map || !this.savedLayerGroup || !this.referenceLayerGroup) return;

                    this.savedLayerGroup.clearLayers();
                    this.referenceLayerGroup.clearLayers();
                    this.polygonMap = {};

                    // Render reference parent boundaries (UNTAN / Fakultas) for non-super-admin context
                    this.referencePolygons.forEach(refItem => {
                        if (refItem.coordinates && refItem.coordinates.length >= 3) {
                            const style = this.getLayerStyle(refItem.scope, true);
                            const refPoly = L.polygon(refItem.coordinates, {
                                ...style,
                                pmIgnore: true,
                                snapIgnore: false,
                                interactive: true
                            }).addTo(this.referenceLayerGroup);

                            refPoly.bindPopup(`
                                <div class="p-1.5 text-xs space-y-1">
                                    <div class="font-bold text-neutral-900">${this.escapeHtml(refItem.nama)}</div>
                                    <div class="text-[11px] font-semibold text-purple-600">Layer Referensi: ${this.escapeHtml(refItem.scope)}</div>
                                    <div class="text-[11px] text-neutral-500">Batas Wilayah Induk (Read-Only)</div>
                                </div>
                            `);
                        }
                    });

                    const scopePriority = { 'UNTAN': 1, 'Fakultas': 2, 'Prodi': 3, 'Gedung': 4 };

                    const targets = (this.activeScope === 'Semua'
                        ? [...this.geofences]
                        : this.geofences.filter(g => g.scope === this.activeScope)
                    ).sort((a, b) => (scopePriority[a.scope] || 99) - (scopePriority[b.scope] || 99));

                    targets.forEach(item => {
                        // Jangan render di savedLayerGroup jika sedang diedit di drawnItems
                        if (this.isEditMode && Number(item.id) === Number(this.selectedId)) return;

                        if (item.coordinates && item.coordinates.length >= 3) {
                            const style = this.getLayerStyle(item.scope, false);

                            // pmIgnore: true menjaga agar poligon lain tidak ikut terubah saat mengedit poligon aktif
                            // snapIgnore: false memungkinkan snapping ke batas poligon tetangga
                            const poly = L.polygon(item.coordinates, {
                                ...style,
                                pmIgnore: true,
                                snapIgnore: false
                            }).addTo(this.savedLayerGroup);

                            const parentInfo = item.parent_nama
                                ? `<div class="text-[11px] text-neutral-600">Induk: <span class="font-semibold">${this.escapeHtml(item.parent_nama)}</span></div>`
                                : '';

                            const actionButtons = item.can_edit !== false
                                ? `<div class="flex items-center gap-2 pt-1.5 mt-1.5 border-t border-neutral-200">
                                        <button type="button" data-popup-edit-id="${item.id}" class="px-2 py-0.5 rounded bg-amber-500 text-white font-bold text-[10px] hover:bg-amber-600">✏Edit</button>
                                        <button type="button" data-popup-delete-id="${item.id}" class="px-2 py-0.5 rounded bg-red-600 text-white font-bold text-[10px] hover:bg-red-700">Hapus</button>
                                   </div>`
                                : '';

                            poly.bindPopup(`
                                <div class="p-1 text-xs space-y-0.5 min-w-[180px]">
                                    <div class="font-bold text-neutral-900 text-sm">${this.escapeHtml(item.nama)}</div>
                                    <div class="text-indigo-600 font-bold">Layer: ${this.escapeHtml(item.scope)}</div>
                                    ${parentInfo}
                                    <div class="text-neutral-500">Luas: ${this.escapeHtml(item.luas || '0 m²')} (${item.coordinates.length} Titik)</div>
                                    ${actionButtons}
                                </div>
                            `);

                            this.polygonMap[item.id] = poly;
                        }
                    });

                    if (shouldFitBounds && !this.isEditMode) {
                        if (this.savedLayerGroup.getLayers().length > 0) {
                            this.map.fitBounds(this.savedLayerGroup.getBounds(), {
                                padding: [30, 30],
                                maxZoom: 18
                            });
                        } else if (this.referenceLayerGroup.getLayers().length > 0) {
                            this.map.fitBounds(this.referenceLayerGroup.getBounds(), {
                                padding: [30, 30],
                                maxZoom: 17
                            });
                        }
                    }
                },

                escapeHtml(str) {
                    return String(str ?? '')
                        .replace(/&/g, '&amp;')
                        .replace(/</g, '&lt;')
                        .replace(/>/g, '&gt;')
                        .replace(/"/g, '&quot;')
                        .replace(/'/g, '&#039;');
                },

                // 4. Ekstrak Lat/Lng, Hitung Luas, & Validasi Geometri Real-time (Turf.js)
                extractSpatialData(layer) {
                    if (!layer || typeof layer.getLatLngs !== 'function') return;

                    let latlngs = layer.getLatLngs();
                    while (Array.isArray(latlngs) && Array.isArray(latlngs[0]) && typeof latlngs[0].lat === 'undefined') {
                        latlngs = latlngs[0];
                    }

                    if (Array.isArray(latlngs) && latlngs.length > 0) {
                        this.form.coordinates = latlngs.map(pt => [
                            Number(Number(pt.lat).toFixed(6)),
                            Number(Number(pt.lng).toFixed(6))
                        ]);
                        this.form.luas = this.calculateArea(latlngs);
                        this.validateGeometryFrontend();
                    } else {
                        this.form.coordinates = [];
                        this.form.luas = '0 m²';
                    }
                },

                calculateArea(latlngs) {
                    if (!latlngs || latlngs.length < 3) return '0 m²';
                    if (typeof turf !== 'undefined' && latlngs.length >= 3) {
                        try {
                            const ring = latlngs.map(pt => [Number(pt.lng), Number(pt.lat)]);
                            ring.push([Number(latlngs[0].lng), Number(latlngs[0].lat)]);
                            const poly = turf.polygon([ring]);
                            const areaSqm = Math.round(turf.area(poly));
                            if (!isNaN(areaSqm) && areaSqm > 0) {
                                return `${areaSqm.toLocaleString('id-ID')} m²`;
                            }
                        } catch (e) {}
                    }
                    let area = 0;
                    const num = latlngs.length;
                    for (let i = 0; i < num; i++) {
                        const p1 = latlngs[i];
                        const p2 = latlngs[(i + 1) % num];
                        area += (p2.lng - p1.lng) * (2 + Math.sin(p1.lat * Math.PI / 180) + Math.sin(p2.lat * Math.PI / 180));
                    }
                    area = Math.abs(area * 6378137 * 6378137 * Math.PI / 360);
                    return `${Math.round(area).toLocaleString('id-ID')} m²`;
                },

                // Validasi Geometri menggunakan Turf.js di Frontend
                validateGeometryFrontend() {
                    this.validationWarning = '';
                    const coords = this.form.coordinates;
                    if (!coords || coords.length < 3) return true;

                    if (typeof turf === 'undefined') return true;

                    try {
                        const ring = coords.map(pt => [Number(pt[1]), Number(pt[0])]);
                        ring.push([Number(coords[0][1]), Number(coords[0][0])]);
                        const currentPoly = turf.polygon([ring]);

                        // 1. Cek Self-Intersection (Kinks)
                        const kinks = turf.kinks(currentPoly);
                        if (kinks && kinks.features && kinks.features.length > 0) {
                            this.validationWarning = 'Garis polygon saling berpotongan (self-intersection). Silakan rapikan titik sudut.';
                            return false;
                        }

                        // 2. Cek batas wilayah UNTAN untuk layer anak (Fakultas, Prodi, Gedung)
                        if (this.form.scope !== 'UNTAN') {
                            const allKnownPolygons = [...this.geofences, ...this.referencePolygons];
                            const untanPolys = allKnownPolygons.filter(g => g.scope === 'UNTAN' && Array.isArray(g.coordinates) && g.coordinates.length >= 3);

                            if (untanPolys.length > 0) {
                                for (const pt of coords) {
                                    const turfPt = turf.point([Number(pt[1]), Number(pt[0])]);
                                    let insideAny = false;
                                    for (const u of untanPolys) {
                                        const uRing = u.coordinates.map(c => [Number(c[1]), Number(c[0])]);
                                        uRing.push([Number(u.coordinates[0][1]), Number(u.coordinates[0][0])]);
                                        const uPoly = turf.polygon([uRing]);
                                        const buffered = turf.buffer(uPoly, 0.025, { units: 'kilometers' });
                                        if (turf.booleanPointInPolygon(turfPt, buffered || uPoly)) {
                                            insideAny = true;
                                            break;
                                        }
                                    }
                                    if (!insideAny) {
                                        this.validationWarning = `Titik polygon ${this.form.scope} berada di luar batas utama Kampus UNTAN.`;
                                        return false;
                                    }
                                }
                            }
                        }

                        // 3. Cek Overlap pada Layer yang Sama
                        const sameLayer = this.geofences.filter(g =>
                            g.scope === this.form.scope &&
                            (!this.isEditMode || Number(g.id) !== Number(this.selectedId)) &&
                            Array.isArray(g.coordinates) &&
                            g.coordinates.length >= 3
                        );

                        for (const other of sameLayer) {
                            const oRing = other.coordinates.map(c => [Number(c[1]), Number(c[0])]);
                            oRing.push([Number(other.coordinates[0][1]), Number(other.coordinates[0][0])]);
                            const otherPoly = turf.polygon([oRing]);
                            const intersection = turf.intersect(currentPoly, otherPoly);
                            if (intersection) {
                                const overlapArea = turf.area(intersection);
                                if (overlapArea > 1.0) {
                                    this.validationWarning = `Polygon bertumpukan dengan "${other.nama}" pada layer ${this.form.scope}.`;
                                    return false;
                                }
                            }
                        }
                    } catch (err) {
                        // Fallback ke validasi backend jika Turf.js menemui topologi kompleks
                    }

                    return true;
                },

                // 5. Simpan / Update Geofence (AJAX ke Database)
                async saveGeofence() {
                    if (!this.form.nama || !this.form.nama.trim()) {
                        this.showNotification('Silakan pilih atau isi Nama Wilayah / Gedung terlebih dahulu!', 'error');
                        return;
                    }
                    if (!this.form.coordinates || this.form.coordinates.length < 3) {
                        this.showNotification('Silakan gambar polygon minimal 3 titik koordinat pada peta!', 'error');
                        return;
                    }

                    if (!this.validateGeometryFrontend()) {
                        this.showNotification(this.validationWarning, 'error');
                        return;
                    }

                    if (this.isSaving) return;
                    this.isSaving = true;

                    try {
                        const payload = {
                            nama: this.form.nama.trim(),
                            scope: this.form.scope,
                            parent_nama: this.form.parent_nama,
                            kode: this.form.kode,
                            deskripsi: this.form.deskripsi,
                            luas: this.form.luas,
                            coordinates: this.form.coordinates,
                        };

                        const url = this.isEditMode ? `/geofence/${this.selectedId}` : '/geofence';
                        const method = this.isEditMode ? 'PUT' : 'POST';

                        const response = await fetch(url, {
                            method: method,
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || this.csrfToken,
                            },
                            body: JSON.stringify(payload),
                        });

                        const data = await response.json();

                        if (!response.ok) {
                            if (data.errors) {
                                const messages = Object.values(data.errors).flat().join(' ');
                                this.validationWarning = messages;
                                this.showNotification(messages, 'error');
                            } else {
                                this.showNotification(data.message || 'Terjadi kesalahan saat menyimpan polygon.', 'error');
                            }
                            return;
                        }

                        if (this.isEditMode) {
                            const idx = this.geofences.findIndex(g => Number(g.id) === Number(this.selectedId));
                            if (idx !== -1) {
                                this.geofences[idx] = data.geofence;
                            }
                        } else {
                            this.geofences.unshift(data.geofence);
                        }

                        if (data.geofence.scope === 'UNTAN') {
                            if (Array.isArray(this.parentOptionsData) && !this.parentOptionsData.includes(data.geofence.nama)) {
                                this.parentOptionsData.unshift(data.geofence.nama);
                            }
                        } else if (data.geofence.scope === 'Gedung') {
                            if (Array.isArray(this.allowedScopesData['Gedung']) && !this.allowedScopesData['Gedung'].includes(data.geofence.nama)) {
                                this.allowedScopesData['Gedung'].push(data.geofence.nama);
                            }
                            const masterIdx = this.gedungMasterList.findIndex(g => g.nama === data.geofence.nama);
                            const masterPayload = {
                                id: data.geofence.gedung_id || null,
                                kode: data.geofence.kode || '',
                                nama: data.geofence.nama,
                                deskripsi: data.geofence.deskripsi || '',
                                scope: data.geofence.parent_nama || '',
                                geofence_id: data.geofence.geofence_id || null,
                            };
                            if (masterIdx !== -1) {
                                this.gedungMasterList[masterIdx] = masterPayload;
                            } else {
                                this.gedungMasterList.push(masterPayload);
                            }
                        }

                        this.resetForm();
                        this.renderSavedPolygons(false);
                        this.showNotification(data.message || 'Polygon wilayah berhasil disimpan!', 'success');

                    } catch (error) {
                        console.error('Save geofence error:', error);
                        this.showNotification('Terjadi kesalahan jaringan. Silakan coba lagi.', 'error');
                    } finally {
                        this.isSaving = false;
                    }
                },

                // 6. Edit Data Poligon menggunakan Leaflet-Geoman
                editGeofence(item) {
                    if (item.can_edit === false) {
                        this.showNotification('Anda tidak memiliki akses untuk mengedit wilayah ini.', 'error');
                        return;
                    }

                    // Nonaktifkan mode gambar global jika sedang aktif
                    if (this.map && this.map.pm) {
                        this.map.pm.disableDraw();
                        this.map.pm.disableGlobalEditMode();
                        this.map.pm.disableGlobalRemovalMode();
                    }

                    this.isEditMode = true;
                    this.selectedId = item.id;
                    this.originalEditItem = JSON.parse(JSON.stringify(item));
                    this.validationWarning = '';

                    if (this.activeScope !== 'Semua' && this.activeScope !== item.scope) {
                        this.activeScope = item.scope;
                    }

                    this.form = {
                        nama: item.nama,
                        scope: item.scope,
                        parent_nama: item.parent_nama || defaultParent,
                        kode: item.kode || '',
                        deskripsi: item.deskripsi || '',
                        luas: item.luas,
                        coordinates: item.coordinates.map(pt => [Number(pt[0]), Number(pt[1])])
                    };

                    this.drawnItems.clearLayers();
                    const polyLayer = L.polygon(this.form.coordinates, {
                        color: '#f59e0b',
                        fillColor: '#fbbf24',
                        fillOpacity: 0.45,
                        weight: 3,
                        pmIgnore: false
                    });

                    this.drawnItems.addLayer(polyLayer);
                    this.activeEditableLayer = polyLayer;
                    this.bindGeomanLayerListeners(polyLayer);

                    // Aktifkan Geoman vertex edit mode langsung pada poligon terpilih
                    if (polyLayer.pm) {
                        polyLayer.pm.enable({
                            allowSelfIntersection: false,
                            snappable: true,
                            snapDistance: 12
                        });
                    }

                    this.renderSavedPolygons(false);

                    if (this.map) {
                        this.map.fitBounds(polyLayer.getBounds(), {
                            padding: [60, 60],
                            maxZoom: 19
                        });
                    }

                    document.getElementById('leaflet-map')?.scrollIntoView({
                        behavior: 'smooth',
                        block: 'center'
                    });

                    this.showNotification(`Mode Edit aktif untuk "${item.nama}". Geser titik sudut pada peta lalu klik Update.`, 'info');
                },

                // Batalkan pengeditan dan kembalikan poligon ke bentuk semula
                cancelEdit() {
                    if (this.activeEditableLayer && this.activeEditableLayer.pm) {
                        try {
                            this.activeEditableLayer.pm.disable();
                        } catch (e) {}
                    }
                    this.resetForm();
                    this.showNotification('Pengeditan poligon dibatalkan.', 'info');
                },

                // 7. Hapus Data (AJAX ke Database)
                async deleteGeofence(item) {
                    if (!confirm(`Apakah Anda yakin ingin menghapus polygon wilayah "${item.nama}" (Layer: ${item.scope})?\n\nCatatan: Data master Fakultas, Prodi, atau Gedung tidak akan ikut terhapus.`)) {
                        return;
                    }

                    try {
                        const response = await fetch(`/geofence/${item.id}`, {
                            method: 'DELETE',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || this.csrfToken,
                            },
                        });

                        const data = await response.json();

                        if (!response.ok) {
                            this.showNotification(data.message || 'Gagal menghapus polygon wilayah.', 'error');
                            return;
                        }

                        this.geofences = this.geofences.filter(g => Number(g.id) !== Number(item.id));

                        if (Number(this.selectedId) === Number(item.id)) {
                            this.resetForm();
                        } else {
                            this.renderSavedPolygons(false);
                        }

                        this.showNotification(data.message || 'Polygon wilayah berhasil dihapus!', 'success');

                    } catch (error) {
                        console.error('Delete geofence error:', error);
                        this.showNotification('Terjadi kesalahan jaringan. Silakan coba lagi.', 'error');
                    }
                },

                // 8. Fokus Peta ke Poligon
                focusOnMap(item) {
                    if (this.activeScope !== 'Semua' && this.activeScope !== item.scope) {
                        this.activeScope = item.scope;
                        this.renderSavedPolygons(false);
                    }

                    if (this.map && item.coordinates && item.coordinates.length >= 3) {
                        const poly = L.polygon(item.coordinates);
                        this.map.fitBounds(poly.getBounds(), {
                            maxZoom: 19,
                            padding: [60, 60]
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
                    if (this.map && this.map.pm) {
                        this.map.pm.disableDraw();
                        this.map.pm.disableGlobalEditMode();
                        this.map.pm.disableGlobalDragMode();
                        this.map.pm.disableGlobalRemovalMode();
                    }
                    if (this.activeEditableLayer && this.activeEditableLayer.pm) {
                        try {
                            this.activeEditableLayer.pm.disable();
                        } catch (e) {}
                    }

                    this.isEditMode = false;
                    this.selectedId = null;
                    this.originalEditItem = null;
                    this.activeEditableLayer = null;
                    this.validationWarning = '';
                    this.customGedungMode = false;

                    const targetScope = (this.activeScope !== 'Semua' && (this.activeScope in this.allowedScopesData))
                        ? this.activeScope
                        : defaultScope;

                    this.form = {
                        nama: '',
                        scope: targetScope,
                        parent_nama: defaultParent,
                        kode: '',
                        deskripsi: '',
                        luas: '0 m²',
                        coordinates: []
                    };

                    if (this.drawnItems) this.drawnItems.clearLayers();
                    this.renderSavedPolygons(false);
                },

                // 10. Notifikasi Floating (Toast)
                showNotification(message, type = 'success') {
                    const colors = {
                        success: 'bg-emerald-600',
                        error: 'bg-red-600',
                        info: 'bg-indigo-600'
                    };
                    const toast = document.createElement('div');
                    toast.className = `fixed bottom-6 right-6 z-50 max-w-md px-5 py-3 rounded-xl shadow-xl text-xs sm:text-sm font-bold text-white transition-all duration-500 ${
                        colors[type] || colors.success
                    }`;
                    toast.textContent = message;
                    document.body.appendChild(toast);

                    setTimeout(() => {
                        toast.style.opacity = '0';
                        toast.style.transform = 'translateY(20px)';
                        setTimeout(() => toast.remove(), 500);
                    }, 3500);
                }
            };
        };
    </script>

    <div class="flex h-full w-full flex-1 flex-col gap-6 rounded-xl" x-data="pemetaanMap()" x-init="initMap()">

        <!-- ================= CARD 1: PETA INTERAKTIF & PANEL FILTER ================= -->
        <div
            class="relative flex flex-col rounded-xl border-2 border-neutral-300 bg-white p-6 shadow-[3px_3px_0_#d4d4d8] dark:border-neutral-700 dark:bg-neutral-800 dark:shadow-none space-y-4">

            <!-- HEADER HALAMAN -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h1 class="text-xl sm:text-2xl font-black uppercase tracking-tight text-neutral-900 dark:text-neutral-100">
                        PEMETAAN WILAYAH / DIGITASI BATAS GEOFENCE (LEAFLET-GEOMAN)
                    </h1>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400">
                        Kelola dan petakan poligon spasial wilayah kampus (Scope UNTAN, Fakultas, Prodi, dan Gedung) menggunakan alat digitasi presisi.
                    </p>
                </div>

                <!-- Legenda Layer Wilayah -->
                <div class="flex flex-wrap items-center gap-3 text-[11px] font-semibold text-neutral-600 dark:text-neutral-300">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-2.5 w-2.5 rounded-sm bg-purple-500 ring-1 ring-purple-700"></span> UNTAN
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-2.5 w-2.5 rounded-sm bg-indigo-500 ring-1 ring-indigo-700"></span> Fakultas
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-2.5 w-2.5 rounded-sm bg-blue-500 ring-1 ring-blue-700"></span> Prodi
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="h-2.5 w-2.5 rounded-sm bg-emerald-500 ring-1 ring-emerald-700"></span> Gedung
                    </span>
                </div>
            </div>

            <!-- PANEL FILTER: TAB GROUP 4 LAYER WILAYAH & PENCARIAN -->
            <div
                class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4 pb-4 border-b border-neutral-100 dark:border-neutral-700/60">

                <!-- Tab Filter Group Scope Wilayah -->
                <div class="flex flex-wrap items-center gap-1.5 bg-neutral-100 p-1 rounded-xl dark:bg-neutral-900/60">
                    <button type="button" @click="switchScope('Semua')"
                        :class="activeScope === 'Semua' ?
                            'bg-white text-neutral-900 shadow-sm dark:bg-neutral-800 dark:text-neutral-100' :
                            'text-neutral-500 hover:text-neutral-800 dark:text-neutral-400 dark:hover:text-neutral-200'"
                        class="rounded-lg px-3 py-1.5 text-xs font-bold transition-all">
                        Semua Scope (<span x-text="geofences.length"></span>)
                    </button>

                    @if($isSuperAdmin)
                    <button type="button" @click="switchScope('UNTAN')"
                        :class="activeScope === 'UNTAN' ?
                            'bg-white text-purple-700 shadow-sm dark:bg-neutral-800 dark:text-purple-300' :
                            'text-neutral-500 hover:text-neutral-800 dark:text-neutral-400 dark:hover:text-neutral-200'"
                        class="rounded-lg px-3 py-1.5 text-xs font-bold transition-all">
                        UNTAN (<span x-text="countScope('UNTAN')"></span>)
                    </button>
                    @endif

                    @if($isSuperAdmin || $isAdminFakultas)
                    <button type="button" @click="switchScope('Fakultas')"
                        :class="activeScope === 'Fakultas' ?
                            'bg-white text-indigo-700 shadow-sm dark:bg-neutral-800 dark:text-indigo-300' :
                            'text-neutral-500 hover:text-neutral-800 dark:text-neutral-400 dark:hover:text-neutral-200'"
                        class="rounded-lg px-3 py-1.5 text-xs font-bold transition-all">
                        Fakultas (<span x-text="countScope('Fakultas')"></span>)
                    </button>
                    @endif

                    @if($isSuperAdmin || $isAdminFakultas || $isAdminProdi)
                    <button type="button" @click="switchScope('Prodi')"
                        :class="activeScope === 'Prodi' ?
                            'bg-white text-blue-700 shadow-sm dark:bg-neutral-800 dark:text-blue-300' :
                            'text-neutral-500 hover:text-neutral-800 dark:text-neutral-400 dark:hover:text-neutral-200'"
                        class="rounded-lg px-3 py-1.5 text-xs font-bold transition-all">
                        Prodi (<span x-text="countScope('Prodi')"></span>)
                    </button>

                    <button type="button" @click="switchScope('Gedung')"
                        :class="activeScope === 'Gedung' ?
                            'bg-white text-emerald-700 shadow-sm dark:bg-neutral-800 dark:text-emerald-300' :
                            'text-neutral-500 hover:text-neutral-800 dark:text-neutral-400 dark:hover:text-neutral-200'"
                        class="rounded-lg px-3 py-1.5 text-xs font-bold transition-all">
                        Gedung (<span x-text="countScope('Gedung')"></span>)
                    </button>
                    @endif
                </div>

                <!-- Input Pencarian Area / Geofence -->
                <div class="relative w-full sm:w-72">
                    <input type="text" x-model="searchQuery" placeholder="Cari Wilayah, Layer, atau Induk..."
                        class="w-full rounded-lg border border-neutral-200 bg-white py-1.5 px-3 text-xs text-neutral-900 focus:border-indigo-500 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-100" />
                </div>
            </div>

            <!-- CANVAS PETA LEAFLET -->
            <div
                class="relative w-full h-[560px] rounded-xl border border-neutral-200 dark:border-neutral-700 overflow-hidden">
                <div id="leaflet-map" wire:ignore class="w-full h-full z-0"></div>

                <!-- FLOATING PANEL OVERLAY (ATRIBUT & FORM CRUD) DI ATAS PETA -->
                <div x-data="{ panelMinimized: false }"
                    :class="panelMinimized ? 'w-auto' : 'w-72 sm:w-80'"
                    class="absolute top-3 right-3 z-10 pointer-events-none max-h-[535px] flex flex-col transition-all">
                    <div
                        :class="panelMinimized ? 'px-3 py-2' : 'p-4 space-y-3'"
                        class="pointer-events-auto overflow-y-auto rounded-xl border border-neutral-200/90 bg-white/95 backdrop-blur-md shadow-xl dark:border-neutral-700/90 dark:bg-neutral-900/95">

                        <div
                            :class="panelMinimized ? '' : 'border-b border-neutral-100 pb-2 dark:border-neutral-800'"
                            class="flex items-center justify-between gap-2">
                            <button type="button" @click="panelMinimized = !panelMinimized"
                                class="text-xs font-bold uppercase tracking-wider text-indigo-600 dark:text-indigo-400 flex items-center gap-1 cursor-pointer">
                                Atribut & Geometri
                            </button>
                            <div class="flex items-center gap-1.5">
                                <span x-show="!panelMinimized" class="rounded px-2 py-0.5 text-[10px] font-bold"
                                    :class="isEditMode ? 'bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300' :
                                        'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/40 dark:text-emerald-300'"
                                    x-text="isEditMode ? 'Mode Edit #' + selectedId : 'Mode Buat Baru'"></span>
                                <button type="button" @click="panelMinimized = !panelMinimized"
                                    :title="panelMinimized ? 'Buka Panel' : 'Minimize Panel'"
                                    :aria-expanded="(!panelMinimized).toString()"
                                    class="inline-flex h-6 w-6 items-center justify-center rounded-md border border-neutral-200 bg-neutral-50 text-xs font-bold text-neutral-600 hover:bg-neutral-100 hover:text-neutral-900 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300 dark:hover:bg-neutral-700 transition-colors cursor-pointer">
                                    <span x-text="panelMinimized ? '+' : '−'"></span>
                                </button>
                            </div>
                        </div>

                        <!-- Pilihan Jenis Wilayah (Layer) -->
                        <div x-show="!panelMinimized" x-transition class="space-y-2.5 text-xs">
                            <div
                                class="rounded-lg bg-indigo-50/70 p-2 dark:bg-indigo-950/40 border border-indigo-100 dark:border-indigo-900/40 flex items-center justify-between gap-2">
                                <span class="text-[10px] font-semibold text-neutral-600 dark:text-neutral-300">Jenis Layer Wilayah:</span>
                                <select x-model="form.scope" @change="onScopeChange()"
                                    class="rounded-md border border-indigo-200 bg-white px-2 py-1 text-xs font-extrabold text-indigo-700 dark:border-indigo-800 dark:bg-neutral-800 dark:text-indigo-300 focus:ring-1 focus:ring-indigo-500">
                                    <template x-for="sc in availableScopesList" :key="sc">
                                        <option :value="sc" x-text="sc"></option>
                                    </template>
                                </select>
                            </div>

                            <!-- Nama Wilayah / Gedung -->
                            <div>
                                <div class="flex items-center justify-between mb-1">
                                    <label class="block font-semibold text-neutral-600 dark:text-neutral-400">
                                        Nama <span x-text="form.scope"></span>:
                                    </label>
                                    <template x-if="form.scope === 'Gedung' && (allowedScopesData['Gedung'] || []).length > 0">
                                        <button type="button" @click="customGedungMode = !customGedungMode; form.nama = ''"
                                            class="text-[10px] font-bold text-indigo-600 hover:underline dark:text-indigo-400"
                                            x-text="customGedungMode ? 'Pilih dari Daftar' : '+ Input Gedung Baru'"></button>
                                    </template>
                                </div>

                                <template x-if="availableNamesForScope === null">
                                    <input type="text" x-model="form.nama" @input="onNamaChange()"
                                        :placeholder="form.scope === 'UNTAN' ? 'Misal: UNTAN 1 / UNTAN 2' : 'Misal: Gedung Kuliah Bersama A'"
                                        class="w-full rounded-lg border border-neutral-200 bg-white px-2.5 py-1.5 font-bold text-neutral-900 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100 focus:ring-2 focus:ring-indigo-500" />
                                </template>

                                <template x-if="availableNamesForScope !== null">
                                    <select x-model="form.nama" @change="onNamaChange()"
                                        class="w-full rounded-lg border border-neutral-200 bg-white px-2.5 py-1.5 font-bold text-neutral-900 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100 focus:ring-2 focus:ring-indigo-500">
                                        <option value="">-- Pilih Wilayah --</option>
                                        <template x-for="nameOption in availableNamesForScope" :key="nameOption">
                                            <option :value="nameOption" x-text="nameOption"></option>
                                        </template>
                                    </select>
                                </template>
                            </div>

                            <!-- Relasi Wilayah Induk -->
                            <div>
                                <label class="block font-semibold text-neutral-600 dark:text-neutral-400 mb-1">
                                    Relasi Wilayah Induk:
                                </label>
                                <template x-if="form.scope === 'Gedung'">
                                    <select x-model="form.parent_nama"
                                        class="w-full rounded-lg border border-neutral-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-neutral-800 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200">
                                        <template x-for="pOpt in parentOptionsData" :key="pOpt">
                                            <option :value="pOpt" x-text="pOpt"></option>
                                        </template>
                                    </select>
                                </template>
                                <template x-if="form.scope !== 'Gedung'">
                                    <div class="rounded-lg border border-neutral-200 bg-neutral-50 px-2.5 py-1.5 text-[11px] font-semibold text-neutral-700 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300"
                                        x-text="resolvedParentLabel"></div>
                                </template>
                            </div>

                            <!-- Kode Gedung Opsional (Khusus Layer Gedung) -->
                            <template x-if="form.scope === 'Gedung'">
                                <div>
                                    <label class="block font-semibold text-neutral-600 dark:text-neutral-400 mb-1">Kode Gedung (Opsional):</label>
                                    <input type="text" x-model="form.kode" placeholder="Misal: GKB-A / LAB-IF"
                                        class="w-full rounded-lg border border-neutral-200 bg-white px-2.5 py-1 text-xs font-mono text-neutral-900 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100" />
                                </div>
                            </template>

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

                            <!-- Peringatan Validasi Spasial -->
                            <template x-if="validationWarning">
                                <div class="rounded-lg border border-red-200 bg-red-50 p-2 text-[11px] font-semibold text-red-700 dark:border-red-900/50 dark:bg-red-950/40 dark:text-red-300"
                                    x-text="'' + validationWarning">
                                </div>
                            </template>

                            <!-- Live Preview Koordinat -->
                            <div
                                class="max-h-20 overflow-y-auto rounded-md bg-neutral-50 p-2 dark:bg-neutral-800 border border-neutral-100 dark:border-neutral-700/50 font-mono text-[10px]">
                                <template x-if="form.coordinates.length === 0">
                                    <span class="text-neutral-400 italic">Klik ikon Draw Polygon pada kiri atas peta untuk mulai menggambar...</span>
                                </template>
                                <template x-for="(pt, idx) in form.coordinates" :key="idx">
                                    <div class="flex justify-between text-neutral-600 dark:text-neutral-300">
                                        <span x-text="'P' + (idx + 1) + ':'"></span>
                                        <span x-text="pt[0] + ', ' + pt[1]"></span>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <!-- Tombol Aksi Simpan / Batal Edit / Reset -->
                        <div x-show="!panelMinimized" x-transition class="flex items-center gap-2 pt-2 border-t border-neutral-100 dark:border-neutral-800">
                            <template x-if="isEditMode">
                                <button type="button" @click="cancelEdit()"
                                    class="rounded-lg border border-amber-300 bg-amber-50 px-3 py-1.5 text-xs font-bold text-amber-800 hover:bg-amber-100 dark:border-amber-700 dark:bg-amber-950/50 dark:text-amber-300 transition-colors">
                                    Batal Edit
                                </button>
                            </template>
                            <template x-if="!isEditMode">
                                <button type="button" @click="resetForm()"
                                    class="rounded-lg border border-neutral-200 bg-neutral-50 px-3 py-1.5 text-xs font-bold text-neutral-600 hover:bg-neutral-100 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300 transition-colors">
                                    Reset
                                </button>
                            </template>

                            <button type="button" @click="saveGeofence()" :disabled="isSaving"
                                class="flex-1 rounded-lg bg-indigo-600 py-1.5 text-xs font-bold text-white hover:bg-indigo-500 disabled:opacity-50 shadow-sm transition-colors">
                                <span x-text="isSaving ? 'Menyimpan...' : (isEditMode ? 'Update Poligon' : 'Simpan Poligon')"></span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ================= CARD 2: DAFTAR POLYGON AREA TERDAFTAR ================= -->
        <div
            class="flex flex-col rounded-xl border-2 border-neutral-300 bg-white p-5 shadow-[3px_3px_0_#d4d4d8] dark:border-neutral-700 dark:bg-neutral-800 dark:shadow-none space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h2 class="text-base font-bold text-neutral-900 dark:text-neutral-100 flex items-center gap-2">
                        DAFTAR POLYGON AREA TERDAFTAR
                        <span class="text-xs font-normal text-neutral-400"
                            x-text="'(Filter Scope: ' + activeScope + ')'"></span>
                    </h2>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400">
                        Master data batas geofence spasial (UNTAN, Fakultas, Prodi, dan Gedung) yang tersimpan di database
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
                            <th scope="col" class="px-5 py-3 font-bold">LAYER WILAYAH</th>
                            <th scope="col" class="px-5 py-3 font-bold">WILAYAH INDUK</th>
                            <th scope="col" class="px-5 py-3 font-bold">LUAS SPASIAL</th>
                            <th scope="col" class="px-5 py-3 font-bold">TITIK VERTEX</th>
                            <th scope="col" class="px-5 py-3 font-bold">STATUS</th>
                            <th scope="col" class="px-5 py-3 text-right font-bold">AKSI</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200 dark:divide-neutral-700">
                        <template x-for="item in filteredGeofences" :key="item.id">
                            <tr class="hover:bg-neutral-50/80 dark:hover:bg-neutral-700/30 transition-colors"
                                :class="Number(selectedId) === Number(item.id) ? 'bg-amber-50/60 dark:bg-amber-950/20' : ''">
                                <td class="px-5 py-3 font-bold text-neutral-900 dark:text-neutral-100 text-xs">
                                    <div x-text="item.nama"></div>
                                    <template x-if="item.kode">
                                        <span class="text-[10px] font-mono text-neutral-400" x-text="'Kode: ' + item.kode"></span>
                                    </template>
                                </td>
                                <td class="px-5 py-3">
                                    <span
                                        class="inline-flex items-center rounded-md px-2 py-0.5 text-xs font-bold ring-1 ring-inset"
                                        :class="{
                                            'bg-purple-50 text-purple-700 ring-purple-600/20 dark:bg-purple-950/40 dark:text-purple-400': item.scope === 'UNTAN',
                                            'bg-indigo-50 text-indigo-700 ring-indigo-600/20 dark:bg-indigo-950/40 dark:text-indigo-400': item.scope === 'Fakultas',
                                            'bg-blue-50 text-blue-700 ring-blue-600/20 dark:bg-blue-950/40 dark:text-blue-400': item.scope === 'Prodi',
                                            'bg-emerald-50 text-emerald-700 ring-emerald-600/20 dark:bg-emerald-950/40 dark:text-emerald-400': item.scope === 'Gedung'
                                        }"
                                        x-text="item.scope"></span>
                                </td>
                                <td class="px-5 py-3 text-xs text-neutral-600 dark:text-neutral-300"
                                    x-text="item.parent_nama || '-'"></td>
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
                                        class="text-xs font-bold text-indigo-600 hover:underline dark:text-indigo-400">[Fokus]</button>
                                    <button type="button" @click="editGeofence(item)"
                                        class="text-xs font-bold text-amber-600 hover:underline dark:text-amber-400">[✏Edit]</button>
                                    <button type="button" @click="deleteGeofence(item)"
                                        class="text-xs font-bold text-red-600 hover:underline dark:text-red-400">[Hapus]</button>
                                </td>
                            </tr>
                        </template>
                        <template x-if="filteredGeofences.length === 0">
                            <tr>
                                <td colspan="7" class="px-5 py-8 text-center text-xs text-neutral-400 italic">
                                    Tidak ada data poligon geofence untuk scope / pencarian ini.
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-layouts::app>
