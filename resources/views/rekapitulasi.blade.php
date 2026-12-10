<x-layouts::app :title="__('Rekap & Tugas SPK')">

    <style>
        @media print {
            .no-print {
                display: none !important;
            }
        }
    </style>

    @php
        $allProdiNames = $prodis->pluck('name')->values()->all();
        $alpineConfig = [
            'selectedFakultas' => $filters['fakultas'],
            'selectedProdi' => $filters['prodi'],
            'selectedKategori' => $filters['kategori'],
            'selectedSubkategori' => $filters['subkategori'],
            'prodiByFaculty' => $prodiOptionsByFaculty,
            'allProdiNames' => $allProdiNames,
            'subcategoriesByCategory' => $subcategoriesByCategory,
        ];

        $severityBadgeClasses = [
            'darurat' => 'bg-red-50 text-red-700 border-red-300 dark:bg-red-950/50 dark:text-red-300 dark:border-red-700/60',
            'sedang' => 'bg-amber-50 text-amber-800 border-amber-300 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-700/60',
            'ringan' => 'bg-emerald-50 text-emerald-700 border-emerald-300 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-700/60',
        ];

        $statusBadgeClasses = [
            'Menunggu' => 'bg-amber-50 text-amber-800 border-amber-300 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-700/50',
            'Voting' => 'bg-blue-50 text-blue-700 border-blue-300 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-700/50',
            'Perbaikan' => 'bg-indigo-50 text-indigo-700 border-indigo-300 dark:bg-indigo-950/40 dark:text-indigo-300 dark:border-indigo-700/50',
            'Selesai' => 'bg-emerald-50 text-emerald-700 border-emerald-300 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-700/50',
            'Ditolak' => 'bg-red-50 text-red-700 border-red-300 dark:bg-red-950/40 dark:text-red-300 dark:border-red-700/50',
        ];

        $advancedFilterCount = 0;
        if ($user->isSuperAdmin() && $filters['fakultas'] !== 'Semua') $advancedFilterCount++;
        if (($user->isSuperAdmin() || $user->isAdminFakultas()) && $filters['prodi'] !== 'Semua') $advancedFilterCount++;
        if ($filters['gedung'] !== 'Semua') $advancedFilterCount++;
        if ($filters['kategori'] !== 'Semua') $advancedFilterCount++;
        if ($filters['subkategori'] !== 'Semua') $advancedFilterCount++;
        if (! empty($filters['nomor_spk'])) $advancedFilterCount++;
        if ($user->isAdminProdi() && $filters['group_by'] === 'kategori_group') $advancedFilterCount++;
        if ((int) $filters['per_page'] !== 5) $advancedFilterCount++;
    @endphp

    <script>
        window.recapManager = function () {
            const config = {{ \Illuminate\Support\Js::from($alpineConfig) }};

            return {
                activeView: 'laporan',
                dispatchMode: '{{ ($spkDispatch['sorted_items']->count() > 0) ? 'spk' : 'operational' }}',
                showAdvancedFilter: {{ $advancedFilterCount > 0 ? 'true' : 'false' }},

                selectedFakultas: config.selectedFakultas || 'Semua',
                selectedProdi: config.selectedProdi || 'Semua',
                selectedKategori: config.selectedKategori || 'Semua',
                selectedSubkategori: config.selectedSubkategori || 'Semua',
                prodiByFaculty: config.prodiByFaculty || {},
                allProdiNames: config.allProdiNames || [],
                subcategoriesByCategory: config.subcategoriesByCategory || {},

                expandedGroups: {},
                detailModalOpen: false,
                selectedItem: null,

                copyToastMessage: '',
                copiedReportId: null,
                fallbackWaModalOpen: false,
                fallbackWaText: '',

                get availableProdis() {
                    if (!this.selectedFakultas || this.selectedFakultas === 'Semua') {
                        return this.allProdiNames;
                    }
                    if (this.selectedFakultas === '{{ \App\Services\ReportRecapService::FILTER_ZONA_UMUM }}') {
                        return [];
                    }
                    return this.prodiByFaculty[this.selectedFakultas] || [];
                },

                get availableSubcategories() {
                    if (!this.selectedKategori || this.selectedKategori === 'Semua') {
                        const all = new Set();
                        Object.values(this.subcategoriesByCategory).forEach((arr) => {
                            (arr || []).forEach((s) => all.add(s));
                        });
                        return Array.from(all).sort();
                    }
                    return this.subcategoriesByCategory[this.selectedKategori] || [];
                },

                onFakultasChange() {
                    if (this.selectedFakultas === '{{ \App\Services\ReportRecapService::FILTER_ZONA_UMUM }}') {
                        this.selectedProdi = 'Semua';
                        return;
                    }
                    if (
                        this.selectedProdi !== 'Semua' &&
                        this.selectedProdi !== '{{ \App\Services\ReportRecapService::FILTER_FASILITAS_FAKULTAS }}' &&
                        !this.availableProdis.includes(this.selectedProdi)
                    ) {
                        this.selectedProdi = 'Semua';
                    }
                },

                onKategoriChange() {
                    if (
                        this.selectedSubkategori !== 'Semua' &&
                        !this.availableSubcategories.includes(this.selectedSubkategori)
                    ) {
                        this.selectedSubkategori = 'Semua';
                    }
                },

                toggleMatrixRow(no) {
                    this.expandedGroups[no] = !this.expandedGroups[no];
                },

                isMatrixExpanded(no) {
                    return Boolean(this.expandedGroups[no]);
                },

                openDetail(item) {
                    this.selectedItem = item;
                    this.detailModalOpen = true;
                },

                closeDetail() {
                    this.detailModalOpen = false;
                    this.selectedItem = null;
                },

                buildWaSummaryText(item) {
                    if (item && item.wa_summary_text) {
                        return item.wa_summary_text;
                    }
                    const gedung = (item?.gedung_group_label || item?.gedung || 'Lokasi Lainnya');
                    const lokasi = (item?.lokasi_fisik || item?.lokasi_baris_2 || '-');
                    const sub = (item?.subkategori && item.subkategori !== '-') ? item.subkategori : '-';
                    const maps = item?.google_maps_url || 'Lokasi Maps tidak tersedia';
                    const spk = item?.nomor_spk || '-';

                    return [
                        'TUGAS PERBAIKAN LaporUNTAN',
                        '',
                        `Kode Laporan: ${item?.kode_laporan || '-'}`,
                        `Prioritas: ${item?.effective_severity_label || 'Ringan'}`,
                        `Gedung: ${gedung}`,
                        `Lokasi: ${lokasi}`,
                        `Judul: ${item?.judul || '-'}`,
                        `Kategori: ${item?.kategori || '-'} - ${sub}`,
                        '',
                        'Lokasi Google Maps:',
                        maps,
                        '',
                        `Nomor SPK: ${spk}`
                    ].join('\n');
                },

                fallbackExecCopy(text) {
                    const ta = document.createElement('textarea');
                    ta.value = text;
                    ta.setAttribute('readonly', '');
                    ta.style.position = 'fixed';
                    ta.style.top = '-9999px';
                    ta.style.left = '-9999px';
                    document.body.appendChild(ta);
                    ta.focus();
                    ta.select();
                    let ok = false;
                    try {
                        ok = document.execCommand('copy');
                    } catch (e) {
                        ok = false;
                    }
                    document.body.removeChild(ta);
                    return ok;
                },

                async copyWaSummary(item) {
                    if (!item) return;
                    const text = this.buildWaSummaryText(item);

                    let copied = false;
                    if (navigator.clipboard && window.isSecureContext) {
                        try {
                            await navigator.clipboard.writeText(text);
                            copied = true;
                        } catch (e) {
                            copied = this.fallbackExecCopy(text);
                        }
                    } else {
                        copied = this.fallbackExecCopy(text);
                    }

                    if (copied) {
                        this.copiedReportId = item.id;
                        this.copyToastMessage = `Ringkasan ${item.kode_laporan} disalin untuk WA`;
                        clearTimeout(this._waToastTimer);
                        this._waToastTimer = setTimeout(() => {
                            this.copyToastMessage = '';
                            if (this.copiedReportId === item.id) {
                                this.copiedReportId = null;
                            }
                        }, 2400);
                    } else {
                        this.fallbackWaText = text;
                        this.fallbackWaModalOpen = true;
                    }
                }
            };
        };
    </script>

    <div class="flex h-full w-full flex-1 flex-col gap-4"
         x-data="recapManager()"
         @keydown.window.escape="if (fallbackWaModalOpen) { fallbackWaModalOpen = false } else { closeDetail() }">

        <!-- Toast Notifikasi Salin WA -->
        <div x-show="copyToastMessage !== ''"
             x-transition.opacity
             x-cloak
             role="status"
             aria-live="polite"
             class="no-print fixed bottom-5 right-5 z-50 rounded-lg border-2 border-neutral-900 bg-emerald-600 px-4 py-2.5 text-xs font-black text-white shadow-[3px_3px_0_#171717]">
            <span x-text="copyToastMessage"></span>
        </div>

        <!-- ================= 1. TOP BAR MINIMALIS (JUDUL + TOMBOL OUTPUT + STRIP METRIK RINGKAS) ================= -->
        <div class="rounded-xl border-2 border-neutral-300 bg-white p-4 shadow-[3px_3px_0_#d4d4d8] dark:border-neutral-700 dark:bg-neutral-800 dark:shadow-none space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-lg sm:text-xl font-black uppercase tracking-tight text-neutral-900 dark:text-neutral-100">
                        Rekap &amp; SPK
                    </h1>
                    <span class="rounded-md border border-indigo-200 bg-indigo-50 px-2 py-0.5 text-[11px] font-bold text-indigo-700 dark:border-indigo-800 dark:bg-indigo-950/50 dark:text-indigo-300">
                        {{ $metadata['cakupan_wilayah_label'] }}
                    </span>
                </div>

                <!-- 3 Tombol Output Ringkas -->
                <div class="no-print flex flex-wrap items-center gap-1.5">
                    <a href="{{ route('rekapitulasi.cetak', $activeQuery) }}"
                       target="_blank"
                       rel="noopener"
                       class="inline-flex items-center rounded-lg border-2 border-neutral-900 bg-red-600 px-3 py-1.5 text-xs font-black uppercase tracking-wide text-white shadow-[2px_2px_0_#171717] hover:bg-red-700 transition-all">
                        Cetak Rekap
                    </a>

                    @if ($summary['spk_aktif_count'] > 0)
                        <a href="{{ route('rekapitulasi.spk', $activeQuery) }}"
                           target="_blank"
                           rel="noopener"
                           class="inline-flex items-center gap-1 rounded-lg border-2 border-neutral-900 bg-indigo-600 px-3 py-1.5 text-xs font-black uppercase tracking-wide text-white shadow-[2px_2px_0_#171717] hover:bg-indigo-700 transition-all">
                            <span>Cetak SPK</span>
                            <span class="rounded bg-white/20 px-1.5 font-mono text-[10px]">{{ $summary['spk_aktif_count'] }}</span>
                        </a>
                    @else
                        <button type="button"
                                disabled
                                title="Belum ada SPK aktif"
                                class="inline-flex items-center rounded-lg border border-neutral-300 bg-neutral-100 px-3 py-1.5 text-xs font-bold uppercase text-neutral-400 cursor-not-allowed dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-600">
                            Cetak SPK (0)
                        </button>
                    @endif

                    <a href="{{ route('rekapitulasi.export', $activeQuery) }}"
                       class="inline-flex items-center rounded-lg border-2 border-neutral-900 bg-emerald-600 px-3 py-1.5 text-xs font-black uppercase tracking-wide text-white shadow-[2px_2px_0_#171717] hover:bg-emerald-700 transition-all">
                        CSV / Excel
                    </a>
                </div>
            </div>

            <!-- Strip Statistik Mini (1 Baris Padat) -->
            <div class="grid grid-cols-3 sm:grid-cols-6 gap-2 pt-2 border-t border-neutral-100 dark:border-neutral-700/70 text-xs">
                <div class="rounded-lg border border-neutral-200 bg-neutral-50 px-2.5 py-2 dark:border-neutral-700 dark:bg-neutral-900">
                    <span class="block text-[10px] font-bold uppercase text-neutral-500">Total</span>
                    <strong class="font-mono text-base font-black text-neutral-900 dark:text-white">{{ $summary['total'] }}</strong>
                </div>
                <div class="rounded-lg border border-red-200 bg-red-50/70 px-2.5 py-2 dark:border-red-900/60 dark:bg-red-950/30">
                    <span class="block text-[10px] font-bold uppercase text-red-700 dark:text-red-400">Darurat</span>
                    <strong class="font-mono text-base font-black text-red-800 dark:text-red-300">{{ $summary['darurat'] }}</strong>
                </div>
                <div class="rounded-lg border border-indigo-200 bg-indigo-50/70 px-2.5 py-2 dark:border-indigo-900/60 dark:bg-indigo-950/30">
                    <span class="block text-[10px] font-bold uppercase text-indigo-700 dark:text-indigo-400">Perbaikan</span>
                    <strong class="font-mono text-base font-black text-indigo-800 dark:text-indigo-300">{{ $summary['perbaikan'] }}</strong>
                </div>
                <div class="rounded-lg border border-emerald-200 bg-emerald-50/70 px-2.5 py-2 dark:border-emerald-900/60 dark:bg-emerald-950/30">
                    <span class="block text-[10px] font-bold uppercase text-emerald-700 dark:text-emerald-400">Selesai</span>
                    <strong class="font-mono text-base font-black text-emerald-800 dark:text-emerald-300">{{ $summary['selesai'] }}</strong>
                </div>
                <div class="rounded-lg border border-amber-200 bg-amber-50/70 px-2.5 py-2 dark:border-amber-900/60 dark:bg-amber-950/30">
                    <span class="block text-[10px] font-bold uppercase text-amber-800 dark:text-amber-400">% Selesai</span>
                    <strong class="font-mono text-base font-black text-amber-900 dark:text-amber-300">{{ $summary['rasio_selesai_formatted'] }}</strong>
                </div>
                <div class="rounded-lg border border-neutral-200 bg-neutral-50 px-2.5 py-2 dark:border-neutral-700 dark:bg-neutral-900">
                    <span class="block text-[10px] font-bold uppercase text-neutral-500">Ditolak</span>
                    <strong class="font-mono text-base font-black text-neutral-700 dark:text-neutral-300">{{ $summary['ditolak'] }}</strong>
                </div>
            </div>
        </div>

        @if ($errors->any())
            <div class="rounded-xl border-2 border-red-600 bg-red-50 p-3 text-xs font-bold text-red-800 dark:bg-red-950/50 dark:text-red-200">
                @foreach ($errors->all() as $err)
                    <div>• {{ $err }}</div>
                @endforeach
            </div>
        @endif

        <!-- ================= 2. BAR FILTER & TAB MODE TAMPILAN ================= -->
        <div class="no-print rounded-xl border-2 border-neutral-300 bg-white p-4 shadow-[3px_3px_0_#d4d4d8] dark:border-neutral-700 dark:bg-neutral-800 dark:shadow-none space-y-3">
            <form method="GET" action="{{ route('rekapitulasi') }}" class="space-y-2.5 text-xs">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2 items-center">
                    <div class="lg:col-span-3">
                        <input type="text"
                               name="q"
                               value="{{ $filters['q'] }}"
                               placeholder="Cari kode, judul, lokasi..."
                               class="w-full rounded-lg border border-neutral-300 bg-neutral-50 px-3 py-1.5 font-medium text-neutral-900 focus:border-neutral-900 focus:bg-white focus:outline-none dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100" />
                    </div>

                    <div class="lg:col-span-3 grid grid-cols-2 gap-1.5">
                        <input type="date"
                               name="start_date"
                               value="{{ $filters['start_date'] }}"
                               title="Tanggal Mulai"
                               class="w-full rounded-lg border border-neutral-300 bg-neutral-50 px-2 py-1.5 font-medium text-neutral-900 focus:border-neutral-900 focus:bg-white focus:outline-none dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100" />
                        <input type="date"
                               name="end_date"
                               value="{{ $filters['end_date'] }}"
                               title="Tanggal Akhir"
                               class="w-full rounded-lg border border-neutral-300 bg-neutral-50 px-2 py-1.5 font-medium text-neutral-900 focus:border-neutral-900 focus:bg-white focus:outline-none dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100" />
                    </div>

                    <div class="lg:col-span-2">
                        <select name="status"
                                class="w-full rounded-lg border border-neutral-300 bg-neutral-50 px-2.5 py-1.5 font-semibold text-neutral-900 focus:border-neutral-900 focus:bg-white focus:outline-none dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100">
                            <option value="Semua" @selected($filters['status'] === 'Semua')>Semua Status</option>
                            <option value="Menunggu" @selected($filters['status'] === 'Menunggu')>Menunggu</option>
                            <option value="Voting" @selected($filters['status'] === 'Voting')>Voting</option>
                            <option value="Menunggu & Voting" @selected($filters['status'] === 'Menunggu & Voting')>Menunggu &amp; Voting</option>
                            <option value="Perbaikan" @selected($filters['status'] === 'Perbaikan')>Perbaikan</option>
                            <option value="Selesai" @selected($filters['status'] === 'Selesai')>Selesai</option>
                            <option value="Ditolak" @selected($filters['status'] === 'Ditolak')>Ditolak</option>
                        </select>
                    </div>

                    <div class="lg:col-span-2">
                        <select name="dampak"
                                class="w-full rounded-lg border border-neutral-300 bg-neutral-50 px-2.5 py-1.5 font-semibold text-neutral-900 focus:border-neutral-900 focus:bg-white focus:outline-none dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100">
                            <option value="Semua" @selected($filters['dampak'] === 'Semua')>Semua Dampak</option>
                            <option value="darurat" @selected($filters['dampak'] === 'darurat')>Darurat</option>
                            <option value="sedang" @selected($filters['dampak'] === 'sedang')>Sedang</option>
                            <option value="ringan" @selected($filters['dampak'] === 'ringan')>Ringan</option>
                        </select>
                    </div>

                    <div class="lg:col-span-2 flex items-center gap-1.5">
                        <button type="submit"
                                class="flex-1 rounded-lg border-2 border-neutral-900 bg-neutral-900 px-3 py-1.5 font-black uppercase text-white shadow-[2px_2px_0_#9ca3af] hover:bg-neutral-800 dark:border-indigo-500 dark:bg-indigo-600 dark:shadow-none cursor-pointer">
                            Filter
                        </button>
                        <a href="{{ route('rekapitulasi') }}"
                           class="rounded-lg border border-neutral-300 bg-white px-2.5 py-1.5 font-bold text-neutral-600 hover:bg-neutral-100 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-300">
                            Reset
                        </a>
                        <button type="button"
                                @click="showAdvancedFilter = !showAdvancedFilter"
                                :class="showAdvancedFilter ? 'border-neutral-900 bg-neutral-200 dark:bg-neutral-700' : 'border-neutral-300 bg-white dark:bg-neutral-900'"
                                title="Filter Lanjutan"
                                class="inline-flex items-center gap-1 rounded-lg border px-2.5 py-1.5 font-bold text-neutral-700 dark:border-neutral-600 dark:text-neutral-200 cursor-pointer">
                            <span x-text="showAdvancedFilter ? '−' : '+'"></span>
                            @if ($advancedFilterCount > 0)
                                <span class="rounded-full bg-indigo-600 px-1.5 text-[10px] font-black text-white">{{ $advancedFilterCount }}</span>
                            @endif
                        </button>
                    </div>
                </div>

                <!-- Filter Lanjutan (Buka / Tutup) -->
                <div x-show="showAdvancedFilter"
                     x-transition
                     x-cloak
                     class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2 pt-2 border-t border-dashed border-neutral-200 dark:border-neutral-700">
                    <div>
                        <label class="block text-[10px] font-bold uppercase text-neutral-500 mb-0.5">Fakultas / Zona</label>
                        @if ($user->isSuperAdmin())
                            <select name="fakultas"
                                    x-model="selectedFakultas"
                                    @change="onFakultasChange()"
                                    class="w-full rounded-lg border border-neutral-300 bg-white px-2.5 py-1.5 font-semibold text-neutral-900 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100">
                                <option value="Semua">Semua Fakultas &amp; Zona</option>
                                <option value="{{ \App\Services\ReportRecapService::FILTER_ZONA_UMUM }}">{{ \App\Services\ReportRecapService::LABEL_ZONA_UMUM }}</option>
                                @foreach ($faculties as $fac)
                                    <option value="{{ $fac->name }}">{{ $fac->name }}</option>
                                @endforeach
                            </select>
                        @else
                            <div class="rounded-lg border border-neutral-200 bg-neutral-100 px-2.5 py-1.5 font-bold text-neutral-600 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300 truncate">
                                {{ $filters['fakultas'] !== 'Semua' ? $filters['fakultas'] : '-' }}
                            </div>
                        @endif
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold uppercase text-neutral-500 mb-0.5">Prodi / Unit</label>
                        @if ($user->isSuperAdmin())
                            <select name="prodi"
                                    x-model="selectedProdi"
                                    :disabled="selectedFakultas === '{{ \App\Services\ReportRecapService::FILTER_ZONA_UMUM }}'"
                                    class="w-full rounded-lg border border-neutral-300 bg-white px-2.5 py-1.5 font-semibold text-neutral-900 disabled:opacity-50 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100">
                                <option value="Semua">Semua Prodi &amp; Unit</option>
                                <option value="{{ \App\Services\ReportRecapService::FILTER_FASILITAS_FAKULTAS }}">Fasilitas Bersama Fakultas</option>
                                <template x-for="pName in availableProdis" :key="pName">
                                    <option :value="pName" x-text="pName" :selected="pName === selectedProdi"></option>
                                </template>
                            </select>
                        @elseif ($user->isAdminFakultas())
                            <select name="prodi"
                                    class="w-full rounded-lg border border-neutral-300 bg-white px-2.5 py-1.5 font-semibold text-neutral-900 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100">
                                <option value="Semua" @selected($filters['prodi'] === 'Semua')>Semua Unit Fakultas</option>
                                <option value="{{ \App\Services\ReportRecapService::FILTER_FASILITAS_FAKULTAS }}" @selected($filters['prodi'] === \App\Services\ReportRecapService::FILTER_FASILITAS_FAKULTAS)>
                                    Fasilitas Bersama {{ $user->faculty?->name }}
                                </option>
                                @foreach ($prodis as $prodi)
                                    <option value="{{ $prodi->name }}" @selected($filters['prodi'] === $prodi->name)>Prodi {{ $prodi->name }}</option>
                                @endforeach
                            </select>
                        @else
                            <div class="rounded-lg border border-neutral-200 bg-neutral-100 px-2.5 py-1.5 font-bold text-neutral-600 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300 truncate">
                                {{ $filters['prodi'] }}
                            </div>
                        @endif
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold uppercase text-neutral-500 mb-0.5">Gedung</label>
                        <select name="gedung"
                                class="w-full rounded-lg border border-neutral-300 bg-white px-2.5 py-1.5 font-semibold text-neutral-900 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100">
                            <option value="Semua" @selected($filters['gedung'] === 'Semua')>Semua Gedung</option>
                            @foreach ($gedungOptions as $gName)
                                <option value="{{ $gName }}" @selected($filters['gedung'] === $gName)>{{ $gName }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold uppercase text-neutral-500 mb-0.5">Kategori</label>
                        <select name="kategori"
                                x-model="selectedKategori"
                                @change="onKategoriChange()"
                                class="w-full rounded-lg border border-neutral-300 bg-white px-2.5 py-1.5 font-semibold text-neutral-900 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100">
                            <option value="Semua">Semua Kategori</option>
                            @foreach ($categoryNames as $catName)
                                <option value="{{ $catName }}">{{ $catName }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold uppercase text-neutral-500 mb-0.5">Subkategori</label>
                        <select name="subkategori"
                                x-model="selectedSubkategori"
                                class="w-full rounded-lg border border-neutral-300 bg-white px-2.5 py-1.5 font-semibold text-neutral-900 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100">
                            <option value="Semua">Semua Subkategori</option>
                            <template x-for="sub in availableSubcategories" :key="sub">
                                <option :value="sub" x-text="sub" :selected="sub === selectedSubkategori"></option>
                            </template>
                        </select>
                    </div>

                    <div>
                        <label class="block text-[10px] font-bold uppercase text-neutral-500 mb-0.5">Nomor SPK</label>
                        <input type="text"
                               name="nomor_spk"
                               value="{{ $filters['nomor_spk'] }}"
                               placeholder="SPK/BMN/..."
                               class="w-full rounded-lg border border-neutral-300 bg-white px-2.5 py-1.5 font-mono text-neutral-900 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100" />
                    </div>

                    @if ($user->isAdminProdi())
                        <div>
                            <label class="block text-[10px] font-bold uppercase text-neutral-500 mb-0.5">Kelompok Prodi</label>
                            <select name="group_by"
                                    class="w-full rounded-lg border border-neutral-300 bg-white px-2.5 py-1.5 font-semibold text-neutral-900 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100">
                                <option value="gedung" @selected($filters['group_by'] !== 'kategori_group')>Gedung / Ruangan</option>
                                <option value="kategori_group" @selected($filters['group_by'] === 'kategori_group')>Kelompok Kategori</option>
                            </select>
                        </div>
                    @endif

                    <div>
                        <label class="block text-[10px] font-bold uppercase text-neutral-500 mb-0.5">Per Halaman</label>
                        <select name="per_page"
                                class="w-full rounded-lg border border-neutral-300 bg-white px-2.5 py-1.5 font-semibold text-neutral-900 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100">
                            @foreach ([5, 10, 25, 50] as $size)
                                <option value="{{ $size }}" @selected((int) $filters['per_page'] === $size)>{{ $size }} item</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </form>

            <!-- Tab Pills Mode Tampilan (Seperti Filter Pills di Kelola Kategori) -->
            <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-neutral-100 dark:border-neutral-700/70">
                <div class="flex flex-wrap items-center gap-1.5">
                    <button type="button"
                            @click="activeView = 'laporan'"
                            :class="activeView === 'laporan'
                                ? 'border-neutral-900 bg-neutral-900 text-white dark:border-indigo-500 dark:bg-indigo-600'
                                : 'border-neutral-300 bg-white text-neutral-600 hover:border-neutral-900 hover:text-neutral-900 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300'"
                            class="inline-flex items-center gap-1.5 rounded-md border px-3 py-1 text-[11px] font-bold transition-colors cursor-pointer">
                        <span>Rincian Laporan</span>
                        <span class="font-mono text-[10px] opacity-75">{{ $paginator->total() }}</span>
                    </button>

                    <button type="button"
                            @click="activeView = 'tugas'"
                            :class="activeView === 'tugas'
                                ? 'border-neutral-900 bg-neutral-900 text-white dark:border-indigo-500 dark:bg-indigo-600'
                                : 'border-neutral-300 bg-white text-neutral-600 hover:border-neutral-900 hover:text-neutral-900 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300'"
                            class="inline-flex items-center gap-1.5 rounded-md border px-3 py-1 text-[11px] font-bold transition-colors cursor-pointer">
                        <span>Tugas Teknisi (Prioritas &rarr; Gedung)</span>
                        <span class="font-mono text-[10px] opacity-75">{{ $operationalDispatch['sorted_items']->count() }}</span>
                    </button>

                    <button type="button"
                            @click="activeView = 'matriks'"
                            :class="activeView === 'matriks'
                                ? 'border-neutral-900 bg-neutral-900 text-white dark:border-indigo-500 dark:bg-indigo-600'
                                : 'border-neutral-300 bg-white text-neutral-600 hover:border-neutral-900 hover:text-neutral-900 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300'"
                            class="inline-flex items-center gap-1.5 rounded-md border px-3 py-1 text-[11px] font-bold transition-colors cursor-pointer">
                        <span>Matriks Wilayah</span>
                        <span class="font-mono text-[10px] opacity-75">{{ count($matrix['rows']) }}</span>
                    </button>
                </div>

                @if ($user->isAdminProdi() && $roleInsights['needs_escalation_count'] > 0)
                    <span class="rounded-md border border-amber-300 bg-amber-50 px-2.5 py-0.5 text-[11px] font-bold text-amber-900 dark:border-amber-700 dark:bg-amber-950/30 dark:text-amber-300">
                        Belum SPK: {{ $roleInsights['needs_escalation_count'] }}
                    </span>
                @endif
            </div>
        </div>

        <!-- ================= 3A. VIEW 1: GRID CARD RINCIAN LAPORAN MINIMALIS ================= -->
        <div x-show="activeView === 'laporan'" class="space-y-3.5">
            @if ($paginator->count() > 0)
                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3.5">
                    @foreach ($paginator as $item)
                        @php
                            $sevClass = $severityBadgeClasses[$item['effective_severity_key']] ?? $severityBadgeClasses['ringan'];
                            $stClass = $statusBadgeClasses[$item['status']] ?? $statusBadgeClasses['Menunggu'];
                        @endphp
                        <div class="flex flex-col justify-between rounded-xl border-2 border-neutral-300 bg-white p-4 shadow-[3px_3px_0_#d4d4d8] hover:border-neutral-900 dark:border-neutral-700 dark:bg-neutral-800 dark:hover:border-neutral-500 dark:shadow-none transition-colors gap-3">
                            <div class="space-y-2">
                                <!-- Kode + Badges -->
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <span class="font-mono text-xs font-black text-neutral-900 dark:text-white">
                                            {{ $item['kode_laporan'] }}
                                        </span>
                                        <span class="ml-1.5 text-[10px] font-semibold text-neutral-400">
                                            {{ $item['tanggal_lapor'] }}
                                        </span>
                                    </div>
                                    <div class="flex items-center gap-1 shrink-0">
                                        <span class="rounded border px-1.5 py-0.5 text-[10px] font-extrabold uppercase {{ $sevClass }}">
                                            {{ $item['effective_severity_label'] }}
                                        </span>
                                        <span class="rounded border px-1.5 py-0.5 text-[10px] font-bold {{ $stClass }}">
                                            {{ $item['status'] }}
                                        </span>
                                    </div>
                                </div>

                                <!-- Judul & Kategori -->
                                <div>
                                    <h2 class="text-sm font-black text-neutral-900 dark:text-neutral-100 leading-snug line-clamp-1"
                                        title="{{ $item['judul'] }}">
                                        {{ $item['judul'] }}
                                    </h2>
                                    <p class="mt-0.5 text-[11px] text-neutral-500 dark:text-neutral-400 line-clamp-1">
                                        {{ $item['kategori'] }}@if ($item['subkategori'] !== '-') • {{ $item['subkategori'] }}@endif
                                    </p>
                                </div>

                                <!-- Chips Info Lokasi & SPK -->
                                <div class="flex flex-wrap items-center gap-1.5 pt-0.5 text-[11px]">
                                    <span class="rounded-md border border-neutral-200 bg-neutral-50 px-2 py-0.5 font-semibold text-neutral-700 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300 truncate max-w-full"
                                          title="{{ $item['lokasi_baris_1'] }} — {{ $item['lokasi_baris_2'] }}">
                                        {{ $item['gedung_group_label'] !== 'Lokasi Lainnya' ? $item['gedung_group_label'] : $item['lokasi_baris_1'] }}
                                    </span>

                                    @if ($item['has_spk'])
                                        <span class="rounded-md border border-indigo-200 bg-indigo-50 px-2 py-0.5 font-mono text-[10px] font-bold text-indigo-700 dark:border-indigo-800 dark:bg-indigo-950/50 dark:text-indigo-300">
                                            {{ $item['nomor_spk'] }}
                                        </span>
                                    @endif

                                    <span class="rounded-md border border-neutral-200 bg-white px-2 py-0.5 text-[10px] font-medium text-neutral-500 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-400">
                                        {{ $item['durasi'] }}
                                    </span>
                                </div>
                            </div>

                            <!-- Bar Aksi Ringkas -->
                            <div class="no-print flex items-center justify-between gap-1.5 pt-2.5 border-t border-neutral-100 dark:border-neutral-700/70">
                                <button type="button"
                                        @click="copyWaSummary({{ \Illuminate\Support\Js::from($item) }})"
                                        class="rounded-md border border-emerald-700 bg-emerald-600 px-2.5 py-1 text-[11px] font-bold text-white hover:bg-emerald-700 transition-colors cursor-pointer">
                                    <span x-text="copiedReportId === {{ $item['id'] }} ? '✓ Tersalin' : 'Salin Ringkasan untuk WA'"></span>
                                </button>

                                <div class="flex items-center gap-1">
                                    <button type="button"
                                            @click="openDetail({{ \Illuminate\Support\Js::from($item) }})"
                                            class="rounded-md border border-neutral-300 bg-white px-2.5 py-1 text-[11px] font-bold text-neutral-700 hover:border-neutral-900 hover:text-neutral-900 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-300 cursor-pointer">
                                        Detail
                                    </button>
                                    @if ($item['has_spk'])
                                        <a href="{{ route('rekapitulasi.spk.single', $item['id']) }}"
                                           target="_blank"
                                           rel="noopener"
                                           class="rounded-md border border-indigo-600 bg-indigo-600 px-2.5 py-1 text-[11px] font-bold text-white hover:bg-indigo-700">
                                            SPK
                                        </a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="rounded-xl border-2 border-dashed border-neutral-300 bg-white p-8 text-center text-xs font-semibold text-neutral-500 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-400">
                    Tidak ada laporan pada filter saat ini.
                </div>
            @endif

            <!-- Paginasi Ringkas -->
            @if ($paginator->hasPages())
                <div class="no-print flex items-center justify-between rounded-xl border-2 border-neutral-300 bg-white px-4 py-2.5 text-xs shadow-[3px_3px_0_#d4d4d8] dark:border-neutral-700 dark:bg-neutral-800 dark:shadow-none">
                    <span class="font-semibold text-neutral-500 dark:text-neutral-400">
                        Hal <strong class="text-neutral-900 dark:text-white">{{ $paginator->currentPage() }}</strong> / {{ $paginator->lastPage() }}
                        <span class="hidden sm:inline">({{ $paginator->firstItem() }}–{{ $paginator->lastItem() }} dari {{ $paginator->total() }})</span>
                    </span>
                    <div class="inline-flex items-center gap-1.5">
                        @if ($paginator->onFirstPage())
                            <span class="rounded-md border border-neutral-200 px-2.5 py-1 text-neutral-400 dark:border-neutral-700">&larr; Prev</span>
                        @else
                            <a href="{{ $paginator->previousPageUrl() }}"
                               class="rounded-md border border-neutral-300 bg-white px-2.5 py-1 font-bold text-neutral-700 hover:bg-neutral-100 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-200">
                                &larr; Prev
                            </a>
                        @endif

                        @if ($paginator->hasMorePages())
                            <a href="{{ $paginator->nextPageUrl() }}"
                               class="rounded-md border border-neutral-300 bg-white px-2.5 py-1 font-bold text-neutral-700 hover:bg-neutral-100 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-200">
                                Next &rarr;
                            </a>
                        @else
                            <span class="rounded-md border border-neutral-200 px-2.5 py-1 text-neutral-400 dark:border-neutral-700">Next &rarr;</span>
                        @endif
                    </div>
                </div>
            @endif
        </div>

        <!-- ================= 3B. VIEW 2: DAFTAR TUGAS TEKNISI (PRIORITAS -> GEDUNG) MINIMALIS ================= -->
        <div x-show="activeView === 'tugas'" x-cloak class="space-y-3.5">
            <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border-2 border-neutral-300 bg-white px-4 py-2.5 shadow-[3px_3px_0_#d4d4d8] dark:border-neutral-700 dark:bg-neutral-800 dark:shadow-none">
                <span class="text-xs font-bold text-neutral-700 dark:text-neutral-300">
                    Urutan: <strong>Darurat &rarr; Sedang &rarr; Ringan</strong> per Gedung
                </span>
                <div class="inline-flex rounded-lg border border-neutral-300 bg-neutral-100 p-0.5 text-[11px] font-bold dark:border-neutral-700 dark:bg-neutral-900">
                    <button type="button"
                            @click="dispatchMode = 'spk'"
                            :class="dispatchMode === 'spk' ? 'bg-neutral-900 text-white dark:bg-indigo-600' : 'text-neutral-600 dark:text-neutral-400'"
                            class="rounded-md px-2.5 py-1 transition-colors cursor-pointer">
                        Ber-SPK ({{ $spkDispatch['sorted_items']->count() }})
                    </button>
                    <button type="button"
                            @click="dispatchMode = 'operational'"
                            :class="dispatchMode === 'operational' ? 'bg-neutral-900 text-white dark:bg-indigo-600' : 'text-neutral-600 dark:text-neutral-400'"
                            class="rounded-md px-2.5 py-1 transition-colors cursor-pointer">
                        Semua Aktif ({{ $operationalDispatch['sorted_items']->count() }})
                    </button>
                </div>
            </div>

            @foreach (['spk' => $spkDispatch['priority_groups'], 'operational' => $operationalDispatch['priority_groups']] as $modeKey => $priorityGroups)
                <div x-show="dispatchMode === '{{ $modeKey }}'" class="space-y-3.5">
                    @forelse ($priorityGroups as $tier)
                        @php
                            $tierHeaderClasses = match ($tier['severity_key']) {
                                'darurat' => 'bg-red-600 text-white',
                                'sedang' => 'bg-amber-400 text-neutral-900',
                                default => 'bg-emerald-600 text-white',
                            };
                        @endphp
                        <div class="rounded-xl border-2 border-neutral-300 bg-white shadow-[3px_3px_0_#d4d4d8] overflow-hidden dark:border-neutral-700 dark:bg-neutral-800 dark:shadow-none">
                            <div class="flex items-center justify-between px-4 py-2 {{ $tierHeaderClasses }}">
                                <span class="text-xs font-black uppercase tracking-wider">{{ $tier['priority_title'] }}</span>
                                <span class="rounded bg-white/90 px-2 py-0.5 font-mono text-[10px] font-black text-neutral-900">{{ $tier['total_items'] }}</span>
                            </div>

                            <div class="divide-y divide-neutral-200 dark:divide-neutral-700 p-3.5 space-y-3">
                                @foreach ($tier['buildings'] as $bGroup)
                                    <div class="{{ ! $loop->first ? 'pt-3' : '' }} space-y-2">
                                        <div class="flex items-center gap-2">
                                            <span class="rounded-md border border-neutral-900 bg-neutral-100 px-2.5 py-0.5 text-[11px] font-black text-neutral-900 dark:border-neutral-600 dark:bg-neutral-900 dark:text-white">
                                                {{ $bGroup['gedung_label'] }}
                                            </span>
                                            <span class="font-mono text-[11px] font-bold text-neutral-400">{{ $bGroup['count'] }}</span>
                                        </div>

                                        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-2.5">
                                            @foreach ($bGroup['items'] as $task)
                                                <div class="flex flex-col justify-between rounded-lg border border-neutral-200 bg-neutral-50/70 p-3 text-xs gap-2.5 dark:border-neutral-700 dark:bg-neutral-900/70">
                                                    <div class="space-y-1">
                                                        <div class="flex items-center justify-between gap-1.5">
                                                            <div class="flex items-center gap-1.5">
                                                                <span class="rounded bg-neutral-900 px-1.5 py-0.5 font-mono text-[10px] font-black text-white dark:bg-neutral-700">
                                                                    #{{ $task['dispatch_order'] }}
                                                                </span>
                                                                <span class="font-mono font-bold text-neutral-900 dark:text-white">
                                                                    {{ $task['kode_laporan'] }}
                                                                </span>
                                                            </div>
                                                            @if ($task['has_spk'])
                                                                <span class="rounded border border-indigo-200 bg-indigo-50 px-1.5 py-0.5 font-mono text-[10px] font-bold text-indigo-700 dark:border-indigo-800 dark:bg-indigo-950/50 dark:text-indigo-300 truncate max-w-[120px]">
                                                                    {{ $task['nomor_spk'] }}
                                                                </span>
                                                            @endif
                                                        </div>
                                                        <div class="font-bold text-neutral-900 dark:text-neutral-100 line-clamp-1" title="{{ $task['judul'] }}">
                                                            {{ $task['judul'] }}
                                                        </div>
                                                        <div class="text-[11px] text-neutral-500 dark:text-neutral-400 line-clamp-1">
                                                            {{ $task['detail_ruang'] ?? $task['lokasi_fisik'] }}
                                                        </div>
                                                    </div>

                                                    <div class="flex items-center justify-between gap-1.5 pt-2 border-t border-neutral-200/70 dark:border-neutral-700/70">
                                                        <button type="button"
                                                                @click="copyWaSummary({{ \Illuminate\Support\Js::from($task) }})"
                                                                class="rounded border border-emerald-700 bg-emerald-600 px-2 py-1 text-[10px] font-bold text-white hover:bg-emerald-700 cursor-pointer">
                                                            <span x-text="copiedReportId === {{ $task['id'] }} ? '✓ Tersalin' : 'Salin Ringkasan untuk WA'"></span>
                                                        </button>

                                                        <div class="flex items-center gap-1">
                                                            <button type="button"
                                                                    @click="openDetail({{ \Illuminate\Support\Js::from($task) }})"
                                                                    class="rounded border border-neutral-300 bg-white px-2 py-1 text-[10px] font-bold text-neutral-700 hover:border-neutral-900 dark:border-neutral-600 dark:bg-neutral-800 dark:text-neutral-300 cursor-pointer">
                                                                Detail
                                                            </button>
                                                            @if ($task['has_spk'])
                                                                <a href="{{ route('rekapitulasi.spk.single', $task['id']) }}"
                                                                   target="_blank"
                                                                   rel="noopener"
                                                                   class="rounded border border-indigo-600 bg-indigo-600 px-2 py-1 text-[10px] font-bold text-white hover:bg-indigo-700">
                                                                    SPK
                                                                </a>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @empty
                        <div class="rounded-xl border-2 border-dashed border-neutral-300 bg-white p-8 text-center text-xs font-semibold text-neutral-500 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-400">
                            {{ $modeKey === 'spk' ? 'Belum ada tugas ber-SPK pada filter ini.' : 'Tidak ada tugas aktif pada filter ini.' }}
                        </div>
                    @endforelse
                </div>
            @endforeach
        </div>

        <!-- ================= 3C. VIEW 3: MATRIKS WILAYAH RINGKAS ================= -->
        <div x-show="activeView === 'matriks'"
             x-cloak
             class="rounded-xl border-2 border-neutral-300 bg-white p-4 shadow-[3px_3px_0_#d4d4d8] dark:border-neutral-700 dark:bg-neutral-800 dark:shadow-none">
            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-xs">
                    <thead>
                        <tr class="border-b-2 border-neutral-900 bg-neutral-100 text-[10px] font-black uppercase tracking-wider text-neutral-800 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-200">
                            <th class="px-3 py-2.5 w-10 text-center">No</th>
                            <th class="px-3 py-2.5">Wilayah / Unit</th>
                            <th class="px-3 py-2.5 text-right">Total</th>
                            <th class="px-3 py-2.5 text-center">D / S / R</th>
                            <th class="px-3 py-2.5 text-right">SPK</th>
                            <th class="px-3 py-2.5 text-right">Selesai</th>
                            <th class="px-3 py-2.5 text-right">Ditolak</th>
                            <th class="px-3 py-2.5 text-right">%</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200 dark:divide-neutral-700">
                        @forelse ($matrix['rows'] as $mRow)
                            <tr class="hover:bg-neutral-50 dark:hover:bg-neutral-700/40 cursor-pointer"
                                @click="toggleMatrixRow({{ $mRow['no'] }})">
                                <td class="px-3 py-2.5 text-center font-mono font-bold text-neutral-500">{{ $mRow['no'] }}</td>
                                <td class="px-3 py-2.5 font-bold text-neutral-900 dark:text-neutral-100">
                                    <span class="inline-flex h-4 w-4 items-center justify-center rounded border border-neutral-300 bg-neutral-50 text-[10px] font-black mr-1.5 dark:border-neutral-600 dark:bg-neutral-900"
                                          x-text="isMatrixExpanded({{ $mRow['no'] }}) ? '−' : '+'">+</span>
                                    <span>{{ $mRow['wilayah'] }}</span>
                                </td>
                                <td class="px-3 py-2.5 text-right font-mono font-black text-neutral-900 dark:text-white">{{ $mRow['total'] }}</td>
                                <td class="px-3 py-2.5 text-center font-mono text-[11px] font-bold">
                                    <span class="text-red-600">{{ $mRow['darurat'] }}</span> /
                                    <span class="text-amber-600">{{ $mRow['sedang'] }}</span> /
                                    <span class="text-emerald-600">{{ $mRow['ringan'] }}</span>
                                </td>
                                <td class="px-3 py-2.5 text-right font-mono font-semibold text-indigo-700 dark:text-indigo-300">{{ $mRow['perbaikan'] }}</td>
                                <td class="px-3 py-2.5 text-right font-mono font-semibold text-emerald-700 dark:text-emerald-300">{{ $mRow['selesai'] }}</td>
                                <td class="px-3 py-2.5 text-right font-mono font-semibold text-red-700 dark:text-red-300">{{ $mRow['ditolak'] }}</td>
                                <td class="px-3 py-2.5 text-right font-mono font-black text-neutral-900 dark:text-white">{{ $mRow['rasio_selesai_formatted'] }}</td>
                            </tr>

                            @foreach ($mRow['children'] as $child)
                                <tr x-show="isMatrixExpanded({{ $mRow['no'] }})"
                                    style="display: none;"
                                    class="bg-neutral-50/80 text-[11px] dark:bg-neutral-900/60">
                                    <td class="px-3 py-1.5 text-center text-neutral-400">↳</td>
                                    <td class="px-3 py-1.5 pl-8 text-neutral-600 dark:text-neutral-300">{{ $child['label'] }}</td>
                                    <td class="px-3 py-1.5 text-right font-mono font-bold">{{ $child['total'] }}</td>
                                    <td class="px-3 py-1.5 text-center font-mono text-neutral-500">{{ $child['darurat'] }} / {{ $child['sedang'] }} / {{ $child['ringan'] }}</td>
                                    <td class="px-3 py-1.5 text-right font-mono text-indigo-600">{{ $child['perbaikan'] }}</td>
                                    <td class="px-3 py-1.5 text-right font-mono text-emerald-600">{{ $child['selesai'] }}</td>
                                    <td class="px-3 py-1.5 text-right font-mono text-red-600">{{ $child['ditolak'] }}</td>
                                    <td class="px-3 py-1.5 text-right font-mono font-bold">{{ $child['rasio_selesai_formatted'] }}</td>
                                </tr>
                            @endforeach
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-6 text-center font-semibold text-neutral-500">Tidak ada data wilayah.</td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if (! empty($matrix['rows']))
                        <tfoot>
                            <tr class="border-t-2 border-neutral-900 bg-neutral-100 font-black text-neutral-900 dark:border-neutral-600 dark:bg-neutral-900 dark:text-white">
                                <td colspan="2" class="px-3 py-2.5 uppercase">TOTAL</td>
                                <td class="px-3 py-2.5 text-right font-mono">{{ $matrix['total']['total'] }}</td>
                                <td class="px-3 py-2.5 text-center font-mono">{{ $matrix['total']['darurat'] }} / {{ $matrix['total']['sedang'] }} / {{ $matrix['total']['ringan'] }}</td>
                                <td class="px-3 py-2.5 text-right font-mono text-indigo-700 dark:text-indigo-300">{{ $matrix['total']['perbaikan'] }}</td>
                                <td class="px-3 py-2.5 text-right font-mono text-emerald-700 dark:text-emerald-300">{{ $matrix['total']['selesai'] }}</td>
                                <td class="px-3 py-2.5 text-right font-mono text-red-700 dark:text-red-300">{{ $matrix['total']['ditolak'] }}</td>
                                <td class="px-3 py-2.5 text-right font-mono">{{ $matrix['total']['rasio_selesai_formatted'] }}</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>

        <!-- ================= 4. MODAL DETAIL SIMPEL (TANPA DATA VOTING) ================= -->
        <div x-show="detailModalOpen"
             x-transition.opacity
             style="display: none;"
             class="no-print fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div @click.away="closeDetail()"
                 class="w-full max-w-lg max-h-[88vh] overflow-y-auto rounded-xl border-2 border-neutral-900 bg-white p-5 shadow-[6px_6px_0_#171717] dark:border-neutral-600 dark:bg-neutral-800 space-y-3.5 text-xs">

                <div class="flex items-start justify-between gap-2 pb-2.5 border-b border-neutral-200 dark:border-neutral-700">
                    <div class="min-w-0">
                        <div class="flex items-center gap-2">
                            <span class="font-mono text-xs font-black text-indigo-600 dark:text-indigo-400" x-text="selectedItem?.kode_laporan"></span>
                            <span class="rounded border border-neutral-300 bg-neutral-100 px-1.5 py-0.5 text-[10px] font-bold text-neutral-700 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-300"
                                  x-text="selectedItem?.status"></span>
                        </div>
                        <h3 class="mt-0.5 text-sm font-black text-neutral-900 dark:text-white leading-snug" x-text="selectedItem?.judul"></h3>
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
                                <strong class="text-neutral-900 dark:text-white" x-text="selectedItem.effective_severity_label"></strong>
                                <span class="block text-[10px] text-neutral-500"
                                      x-text="selectedItem.verified_severity_label ? ('Awal: ' + selectedItem.initial_severity_label) : 'Penilaian Pelapor'"></span>
                            </div>
                            <div>
                                <span class="text-[10px] font-bold uppercase text-neutral-400 block">Tanggal &amp; Durasi</span>
                                <strong class="text-neutral-900 dark:text-white" x-text="selectedItem.tanggal_lapor"></strong>
                                <span class="block text-[10px] text-neutral-500" x-text="selectedItem.durasi"></span>
                            </div>
                            <div>
                                <span class="text-[10px] font-bold uppercase text-neutral-400 block">Gedung &amp; Lokasi</span>
                                <strong class="text-neutral-900 dark:text-white" x-text="selectedItem.gedung_group_label"></strong>
                                <span class="block text-[10px] text-neutral-500" x-text="selectedItem.lokasi_baris_2"></span>
                            </div>
                            <div>
                                <span class="text-[10px] font-bold uppercase text-neutral-400 block">Kategori</span>
                                <strong class="text-neutral-900 dark:text-white" x-text="selectedItem.kategori"></strong>
                                <span class="block text-[10px] text-neutral-500" x-text="selectedItem.subkategori"></span>
                            </div>
                            <div>
                                <span class="text-[10px] font-bold uppercase text-neutral-400 block">Nomor SPK</span>
                                <strong class="font-mono text-indigo-700 dark:text-indigo-300" x-text="selectedItem.nomor_spk || '-'"></strong>
                                <span x-show="selectedItem.tgl_spk" class="block text-[10px] text-neutral-500" x-text="selectedItem.tgl_spk"></span>
                            </div>
                            <div>
                                <span class="text-[10px] font-bold uppercase text-neutral-400 block">Koordinat</span>
                                <strong class="font-mono text-[11px] text-neutral-900 dark:text-white"
                                        x-text="selectedItem.has_valid_coordinates ? (selectedItem.lat_clean + ', ' + selectedItem.lng_clean) : 'Tidak tersedia'"></strong>
                            </div>
                        </div>

                        <template x-if="selectedItem.catatan_pelapor">
                            <div class="rounded-lg border border-neutral-200 px-3 py-2 dark:border-neutral-700">
                                <span class="text-[10px] font-bold uppercase text-neutral-400 block">Catatan Pelapor</span>
                                <p class="mt-0.5 text-neutral-800 dark:text-neutral-200 whitespace-pre-line" x-text="selectedItem.catatan_pelapor"></p>
                            </div>
                        </template>

                        <template x-if="selectedItem.follow_up_entries && selectedItem.follow_up_entries.length > 0">
                            <div class="rounded-lg border border-neutral-200 px-3 py-2 space-y-1.5 dark:border-neutral-700">
                                <span class="text-[10px] font-bold uppercase text-neutral-400 block">Tindak Lanjut</span>
                                <template x-for="(entry, idx) in selectedItem.follow_up_entries" :key="idx">
                                    <div>
                                        <strong class="text-neutral-900 dark:text-white" x-text="entry.label + ': '"></strong>
                                        <span class="text-neutral-700 dark:text-neutral-300" x-text="entry.text"></span>
                                    </div>
                                </template>
                            </div>
                        </template>

                        <template x-if="selectedItem.foto_url">
                            <img :src="selectedItem.foto_url"
                                 alt="Foto Bukti"
                                 class="max-h-48 w-full rounded-lg border border-neutral-200 bg-neutral-50 object-contain dark:border-neutral-700 dark:bg-neutral-900" />
                        </template>

                        <div class="flex flex-wrap items-center justify-between gap-2 pt-2.5 border-t border-neutral-200 dark:border-neutral-700">
                            <button type="button"
                                    @click="copyWaSummary(selectedItem)"
                                    class="rounded-lg border-2 border-neutral-900 bg-emerald-600 px-3 py-1.5 font-black uppercase text-white shadow-[2px_2px_0_#171717] hover:bg-emerald-700 cursor-pointer">
                                <span x-text="copiedReportId === selectedItem?.id ? '✓ Tersalin' : 'Salin Ringkasan untuk WA'"></span>
                            </button>

                            <div class="flex items-center gap-1.5">
                                <template x-if="selectedItem.has_spk">
                                    <a :href="'{{ url('rekapitulasi/spk') }}/' + selectedItem.id"
                                       target="_blank"
                                       rel="noopener"
                                       class="rounded-lg border-2 border-neutral-900 bg-indigo-600 px-3 py-1.5 font-black uppercase text-white shadow-[2px_2px_0_#171717] hover:bg-indigo-700">
                                        Cetak SPK
                                    </a>
                                </template>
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

        <!-- Modal Fallback Salin Manual WA -->
        <div x-show="fallbackWaModalOpen"
             x-transition.opacity
             x-cloak
             class="no-print fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div @click.away="fallbackWaModalOpen = false"
                 class="w-full max-w-sm rounded-xl border-2 border-neutral-900 bg-white p-4 shadow-[6px_6px_0_#171717] dark:border-neutral-600 dark:bg-neutral-800 space-y-2.5 text-xs">
                <div class="flex items-center justify-between">
                    <h3 class="text-xs font-black uppercase text-neutral-900 dark:text-white">Salin Manual untuk WA</h3>
                    <button type="button" @click="fallbackWaModalOpen = false" class="font-bold text-neutral-500">✕</button>
                </div>
                <textarea readonly rows="10"
                          x-model="fallbackWaText"
                          @focus="$event.target.select()"
                          class="w-full rounded-lg border border-neutral-300 bg-neutral-50 p-2 font-mono text-[11px] text-neutral-900 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-100"></textarea>
            </div>
        </div>

    </div>
</x-layouts::app>
