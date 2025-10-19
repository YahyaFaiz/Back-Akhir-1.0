<x-layouts.app :title="__('Admin Dashboard')">
    <div class="max-w-full mx-auto py-8 px-6 space-y-8">
        <!-- Header -->
        <div class="flex items-center justify-between">
            <h1 class="text-3xl font-extrabold text-gray-900 dark:text-white">Admin</h1>
        </div>

        <!-- Grid: Sidebar + Map -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Sidebar: Damage Reports -->
            <aside
                class="lg:col-span-4 xl:col-span-4 bg-white dark:bg-neutral-900 rounded-xl border shadow-sm overflow-hidden flex flex-col">
                <div class="flex items-center justify-between p-4 border-b dark:border-neutral-700">
                    <h2 class="font-bold text-gray-800 dark:text-gray-100">Damage Reports</h2>
                    <div class="hidden sm:flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                        <span class="inline-flex items-center gap-1"><span
                                class="w-2.5 h-2.5 rounded-full bg-yellow-400 border"></span>Open</span>
                        <span class="inline-flex items-center gap-1"><span
                                class="w-2.5 h-2.5 rounded-full bg-red-500 border"></span>Urgent</span>
                        <span class="inline-flex items-center gap-1"><span
                                class="w-2.5 h-2.5 rounded-full bg-emerald-500 border"></span>Resolved</span>
                    </div>
                </div>

                <!-- Search -->
                <div class="p-4 border-b dark:border-neutral-800">
                    <label class="relative block">
                        <span class="absolute inset-y-0 left-3 flex items-center pointer-events-none">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-gray-400" viewBox="0 0 24 24"
                                fill="none" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="m21 21-4.35-4.35M17 10a7 7 0 1 1-14 0 7 7 0 0 1 14 0Z" />
                            </svg>
                        </span>
                        <input id="report-search" type="text" placeholder="Search reports..."
                            class="w-full rounded-lg border px-10 py-2.5 text-sm bg-white/70 dark:bg-neutral-900/70 border-gray-200 dark:border-neutral-700 focus:outline-none focus:ring-2 focus:ring-blue-500" />
                    </label>
                    <div class="mt-3 flex gap-2">
                        <button data-filter="all"
                            class="filter-chip px-3 py-1.5 text-xs rounded-full border border-gray-200 dark:border-neutral-700 text-gray-600 dark:text-gray-300 bg-gray-50 dark:bg-neutral-800">All</button>
                        <button data-filter="Open"
                            class="filter-chip px-3 py-1.5 text-xs rounded-full border border-yellow-300 text-yellow-700 bg-yellow-50">Open</button>
                        <button data-filter="Urgent"
                            class="filter-chip px-3 py-1.5 text-xs rounded-full border border-red-300 text-red-700 bg-red-50">Urgent</button>
                        <button data-filter="Resolved"
                            class="filter-chip px-3 py-1.5 text-xs rounded-full border border-emerald-300 text-emerald-700 bg-emerald-50">Resolved</button>
                    </div>
                </div>

                <!-- List -->
                <div class="grow overflow-y-auto" style="max-height: 640px">
                    <ul id="report-list" class="divide-y dark:divide-neutral-800"></ul>
                </div>
            </aside>

            <!-- Map Card -->
            <section
                class="lg:col-span-8 xl:col-span-8 bg-white dark:bg-neutral-900 rounded-xl border shadow-sm overflow-hidden relative">
                <div class="flex items-center justify-between p-4 border-b dark:border-neutral-700">
                    <h2 class="font-semibold text-gray-700 dark:text-gray-200">🗺️ Map Overview</h2>
                </div>
                <div id="map" class="w-full h-[700px]"></div>

                <!-- Legend overlay -->
                <div
                    class="absolute bottom-3 right-3 bg-white/90 dark:bg-neutral-900/90 backdrop-blur rounded-lg shadow border px-3 py-2 text-xs text-gray-700 dark:text-gray-200 space-y-1">
                    <div class="font-medium">Legend</div>
                    <div class="flex items-center gap-2"><span
                            class="w-2.5 h-2.5 rounded-full bg-yellow-400 border"></span>Open</div>
                    <div class="flex items-center gap-2"><span
                            class="w-2.5 h-2.5 rounded-full bg-red-500 border"></span>Urgent</div>
                    <div class="flex items-center gap-2"><span
                            class="w-2.5 h-2.5 rounded-full bg-emerald-500 border"></span>Resolved</div>
                </div>
            </section>
        </div>
    </div>

    <!-- Leaflet CSS -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
        integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="anonymous" />
    <!-- Leaflet JS -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin="anonymous"></script>

    <script>
        (function() {
            const CENTER = [-0.056, 109.343];

            const reports = [{
                    id: 'r1',
                    title: 'Pothole on Elm Street',
                    status: 'Open',
                    where: 'Near the library entrance',
                    when: 'Reported 2 hours ago',
                    img: 'https://images.unsplash.com/photo-1617575520173-0e2b5e3077ab?q=80&w=256&auto=format&fit=crop',
                    latlng: [-0.0568, 109.3418]
                },
                {
                    id: 'r2',
                    title: 'Broken Sidewalk Tile',
                    status: 'Open',
                    where: 'In front of the main building',
                    when: 'Reported 3 hours ago',
                    img: 'https://images.unsplash.com/photo-1523419409543-a5e549c6ba51?q=80&w=256&auto=format&fit=crop',
                    latlng: [-0.0556, 109.3450]
                },
                {
                    id: 'r3',
                    title: 'Graffiti on Wall',
                    status: 'Resolved',
                    where: 'Behind the student union',
                    when: 'Reported 5 hours ago',
                    img: 'https://images.unsplash.com/photo-1470071459604-3b5ec3a7fe05?q=80&w=256&auto=format&fit=crop',
                    latlng: [-0.0572, 109.3425]
                },
                {
                    id: 'r4',
                    title: 'Fallen Tree Branch',
                    status: 'Open',
                    where: 'Near the sports field',
                    when: 'Reported 7 hours ago',
                    img: 'https://images.unsplash.com/photo-1523978591478-c753949ff840?q=80&w=256&auto=format&fit=crop',
                    latlng: [-0.0552, 109.3437]
                },
                {
                    id: 'r4',
                    title: 'Fallen Tree Branch',
                    status: 'Open',
                    where: 'Near the sports field',
                    when: 'Reported 7 hours ago',
                    img: 'https://images.unsplash.com/photo-1523978591478-c753949ff840?q=80&w=256&auto=format&fit=crop',
                    latlng: [-0.0552, 109.3437]
                },
                {
                    id: 'r4',
                    title: 'Fallen Tree Branch',
                    status: 'Open',
                    where: 'Near the sports field',
                    when: 'Reported 7 hours ago',
                    img: 'https://images.unsplash.com/photo-1523978591478-c753949ff840?q=80&w=256&auto=format&fit=crop',
                    latlng: [-0.0552, 109.3437]
                },
                {
                    id: 'r5',
                    title: 'Leaking Water Fountain',
                    status: 'Urgent',
                    where: 'Outside the cafeteria',
                    when: 'Reported 9 hours ago',
                    img: 'https://images.unsplash.com/photo-1514512364185-4c2b1cb80d49?q=80&w=256&auto=format&fit=crop',
                    latlng: [-0.0563, 109.3462]
                }
            ];

            // Utilities
            const statusColor = (s) => ({
                'Open': {
                    stroke: '#eab308',
                    fill: '#facc15'
                },
                'Urgent': {
                    stroke: '#ef4444',
                    fill: '#ef4444'
                },
                'Resolved': {
                    stroke: '#10b981',
                    fill: '#10b981'
                }
            })[s] || {
                stroke: '#64748b',
                fill: '#94a3b8'
            };

            function pillHTML(status) {
                const map = {
                    Open: 'bg-yellow-50 text-yellow-800 border border-yellow-300',
                    Urgent: 'bg-red-50 text-red-700 border border-red-300',
                    Resolved: 'bg-emerald-50 text-emerald-700 border border-emerald-300'
                };
                return `<span class="ml-auto text-[11px] px-2 py-0.5 rounded-full ${map[status]||'bg-gray-50 text-gray-600 border'}">${status}</span>`;
            }

            // DOM refs
            const listEl = () => document.getElementById('report-list');
            const searchEl = () => document.getElementById('report-search');

            // Map init with bfcache safety
            function initMap() {
                const el = document.getElementById('map');
                if (!el) return;

                if (window.__leafletMap && window.__leafletMap._container !== el) {
                    try {
                        window.__leafletMap.remove();
                    } catch (e) {}
                    window.__leafletMap = null;
                }

                if (!window.__leafletMap) {
                    const map = L.map(el, {
                        center: CENTER,
                        zoom: 16,
                        maxZoom: 19
                    });
                    L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                        attribution: '&copy; OpenStreetMap contributors'
                    }).addTo(map);

                    // Markers layer
                    const markerLayer = L.layerGroup().addTo(map);

                    // Create markers & index
                    const idx = new Map();
                    reports.forEach(r => {
                        const c = statusColor(r.status);
                        const m = L.circleMarker(r.latlng, {
                                radius: 8,
                                color: c.stroke,
                                weight: 2,
                                fillColor: c.fill,
                                fillOpacity: 1
                            })
                            .bindPopup(
                                `<div class='text-sm font-semibold mb-0.5'>${r.title}</div><div class='text-xs text-gray-600'>${r.where}</div><div class='text-[11px] mt-1 opacity-70'>${r.when}</div>`
                            );
                        m.addTo(markerLayer);
                        idx.set(r.id, m);
                    });

                    // Expose for other handlers
                    map.__markerLayer = markerLayer;
                    map.__markerIndex = idx;

                    window.__leafletMap = map;
                }

                // size fix
                requestAnimationFrame(() => window.__leafletMap.invalidateSize());
                setTimeout(() => window.__leafletMap.invalidateSize(), 300);
            }

            // Render list
            function renderList(items) {
                const ul = listEl();
                if (!ul) return;
                ul.innerHTML = '';
                items.forEach(r => {
                    const li = document.createElement('li');
                    li.className = 'p-4 hover:bg-gray-50 dark:hover:bg-neutral-800/60 cursor-pointer';
                    li.innerHTML = `
              <div class="flex gap-3 items-start">
                <img src="${r.img}" alt="${r.title}" class="w-16 h-16 rounded-lg object-cover border"/>
                <div class="min-w-0 grow">
                  <div class="flex items-center gap-2">
                    <h3 class="font-semibold text-gray-800 dark:text-gray-100 truncate">${r.title}</h3>
                    ${pillHTML(r.status)}
                  </div>
                  <p class="text-sm text-gray-600 dark:text-gray-300 truncate">${r.where}</p>
                  <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">${r.when}</p>
                </div>
              </div>`;
                    li.addEventListener('click', () => focusReport(r.id));
                    ul.appendChild(li);
                });
            }

            function focusReport(id) {
                const map = window.__leafletMap;
                if (!map) return;
                const m = map.__markerIndex.get(id);
                if (!m) return;
                map.setView(m.getLatLng(), 18, {
                    animate: true
                });
                m.openPopup();
            }

            function applyFilter() {
                const q = (searchEl().value || '').toLowerCase();
                const active = document.querySelector('.filter-chip.active')?.dataset.filter || 'all';
                const filtered = reports.filter(r => {
                    const matchText = r.title.toLowerCase().includes(q) || r.where.toLowerCase().includes(q);
                    const matchStatus = active === 'all' ? true : r.status === active;
                    return matchText && matchStatus;
                });
                renderList(filtered);

                // Toggle markers visibility to match filter
                const map = window.__leafletMap;
                if (!map) return;
                map.__markerIndex.forEach((m, id) => {
                    const show = filtered.some(r => r.id === id);
                    if (show) {
                        m.addTo(map.__markerLayer);
                    } else {
                        map.__markerLayer.removeLayer(m);
                    }
                });
            }

            function initFilters() {
                document.querySelectorAll('.filter-chip').forEach(btn => {
                    btn.addEventListener('click', () => {
                        document.querySelectorAll('.filter-chip').forEach(b => b.classList.remove(
                            'active', 'ring-1', 'ring-blue-500'));
                        btn.classList.add('active', 'ring-1', 'ring-blue-500');
                        applyFilter();
                    });
                });
                const first = document.querySelector('.filter-chip[data-filter="all"]');
                if (first) first.classList.add('active', 'ring-1', 'ring-blue-500');
            }

            function initUI() {
                renderList(reports);
                initFilters();
                searchEl().addEventListener('input', applyFilter);
            }

            // Boot
            window.addEventListener('DOMContentLoaded', () => {
                initMap();
                initUI();
            });
            window.addEventListener('pageshow', initMap);
            document.addEventListener('turbo:load', initMap);
            document.addEventListener('livewire:navigated', initMap);
            document.addEventListener('inertia:render', initMap);
            document.addEventListener('htmx:afterSettle', initMap);
        })();
    </script>
</x-layouts.app>
