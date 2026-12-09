<x-layouts::app :title="__('Rekapitulasi & Ekspor Data BMN')">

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
            'darurat' => 'bg-red-50 text-red-800 border-red-400 dark:bg-red-950/50 dark:text-red-300 dark:border-red-500/50',
            'sedang' => 'bg-amber-50 text-amber-900 border-amber-400 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-500/50',
            'ringan' => 'bg-emerald-50 text-emerald-800 border-emerald-400 dark:bg-emerald-950/50 dark:text-emerald-300 dark:border-emerald-500/50',
        ];

        $statusBadgeClasses = [
            'Menunggu' => 'bg-amber-50 text-amber-800 border-amber-300 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-600/40',
            'Voting' => 'bg-blue-50 text-blue-700 border-blue-300 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-600/40',
            'Perbaikan' => 'bg-indigo-50 text-indigo-700 border-indigo-300 dark:bg-indigo-950/40 dark:text-indigo-300 dark:border-indigo-600/40',
            'Selesai' => 'bg-emerald-50 text-emerald-700 border-emerald-300 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-600/40',
            'Ditolak' => 'bg-red-50 text-red-700 border-red-300 dark:bg-red-950/40 dark:text-red-300 dark:border-red-600/40',
        ];
    @endphp

    <script>
        window.recapManager = function () {
            const config = {{ \Illuminate\Support\Js::from($alpineConfig) }};

            return {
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
                }
            };
        };
    </script>

    <div class="flex h-full w-full flex-1 flex-col gap-6"
         x-data="recapManager()"
         @keydown.window.escape="closeDetail()">

        <!-- ================= 1. HEADER & TOMBOL AKSI DOKUMEN TERPISAH ================= -->
        <div class="rounded-xl border-2 border-neutral-300 bg-white p-5 shadow-[4px_4px_0_#d4d4d8] dark:border-neutral-700 dark:bg-neutral-800 dark:shadow-none">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div class="space-y-1.5">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center rounded-sm border-2 border-neutral-900 bg-neutral-900 px-2.5 py-0.5 text-[10px] font-black uppercase tracking-wider text-white dark:border-neutral-200 dark:bg-neutral-100 dark:text-neutral-900">
                            {{ $user->role_label }}
                        </span>
                        <span class="inline-flex items-center rounded-sm border border-indigo-300 bg-indigo-50 px-2.5 py-0.5 text-[11px] font-bold text-indigo-800 dark:border-indigo-700 dark:bg-indigo-950/50 dark:text-indigo-300">
                            Cakupan: {{ $metadata['cakupan_wilayah_label'] }}
                        </span>
                    </div>
                    <h1 class="text-xl sm:text-2xl font-black uppercase tracking-tight text-neutral-900 dark:text-neutral-100">
                        Rekapitulasi Hierarkis, Dokumen Resmi, SPK & Ekspor Data
                    </h1>
                    <p class="text-xs font-medium text-neutral-600 dark:text-neutral-400">
                        Hirarki Aktif: <strong class="text-neutral-800 dark:text-neutral-200">{{ $roleInsights['hierarchy_path'] }}</strong>
                    </p>
                </div>

                <!-- Tiga Tombol Output Terpisah -->
                <div class="no-print flex flex-wrap items-center gap-2.5">
                    <a href="{{ route('rekapitulasi.cetak', $activeQuery) }}"
                       target="_blank"
                       rel="noopener"
                       class="inline-flex items-center gap-2 rounded-lg border-2 border-neutral-900 bg-red-600 px-4 py-2.5 text-xs font-black uppercase tracking-wider text-white shadow-[3px_3px_0_#171717] hover:bg-red-700 hover:translate-x-[1px] hover:translate-y-[1px] hover:shadow-[2px_2px_0_#171717] transition-all">
                        <span>Cetak Rekapitulasi Resmi</span>
                    </a>

                    @if ($summary['spk_aktif_count'] > 0)
                        <a href="{{ route('rekapitulasi.spk', $activeQuery) }}"
                           target="_blank"
                           rel="noopener"
                           class="inline-flex items-center gap-2 rounded-lg border-2 border-neutral-900 bg-indigo-600 px-4 py-2.5 text-xs font-black uppercase tracking-wider text-white shadow-[3px_3px_0_#171717] hover:bg-indigo-700 hover:translate-x-[1px] hover:translate-y-[1px] hover:shadow-[2px_2px_0_#171717] transition-all">
                            <span>Cetak SPK ({{ $summary['spk_aktif_count'] }})</span>
                        </a>
                    @else
                        <button type="button"
                                disabled
                                title="Belum ada laporan dengan Nomor SPK aktif pada filter saat ini"
                                class="inline-flex items-center gap-2 rounded-lg border-2 border-neutral-300 bg-neutral-100 px-4 py-2.5 text-xs font-black uppercase tracking-wider text-neutral-400 cursor-not-allowed dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-600">
                            <span>Cetak SPK (0)</span>
                        </button>
                    @endif

                    <a href="{{ route('rekapitulasi.export', $activeQuery) }}"
                       class="inline-flex items-center gap-2 rounded-lg border-2 border-neutral-900 bg-emerald-600 px-4 py-2.5 text-xs font-black uppercase tracking-wider text-white shadow-[3px_3px_0_#171717] hover:bg-emerald-700 hover:translate-x-[1px] hover:translate-y-[1px] hover:shadow-[2px_2px_0_#171717] transition-all">
                        <span>Ekspor CSV / Excel</span>
                    </a>
                </div>
            </div>
        </div>

        @if ($errors->any())
            <div class="rounded-lg border-2 border-red-600 bg-red-50 p-4 text-xs font-bold text-red-800 dark:bg-red-950/50 dark:text-red-200">
                <div class="uppercase tracking-wider font-black mb-1">Periksa Input Filter:</div>
                <ul class="list-disc pl-5 space-y-0.5">
                    @foreach ($errors->all() as $err)
                        <li>{{ $err }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- ================= 2. RINGKASAN STATISTIK EKSEKUTIF ================= -->
        <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-6 gap-3.5">
            <div class="rounded-xl border-2 border-neutral-300 bg-white p-4 shadow-[3px_3px_0_#d4d4d8] dark:border-neutral-700 dark:bg-neutral-800 dark:shadow-none">
                <span class="block text-[10px] font-extrabold uppercase tracking-wider text-neutral-500 dark:text-neutral-400">
                    Total Laporan
                </span>
                <div class="mt-1 text-2xl font-black text-neutral-900 dark:text-white">
                    {{ $summary['total'] }}
                </div>
                <span class="mt-1 block text-[11px] font-medium text-neutral-500 dark:text-neutral-400">
                    Menunggu & Status Voting: {{ $summary['menunggu_voting'] }}
                </span>
            </div>

            <div class="rounded-xl border-2 border-red-300 bg-red-50/70 p-4 shadow-[3px_3px_0_#fca5a5] dark:border-red-900/60 dark:bg-red-950/20 dark:shadow-none">
                <span class="block text-[10px] font-extrabold uppercase tracking-wider text-red-700 dark:text-red-400">
                    Dampak Darurat
                </span>
                <div class="mt-1 text-2xl font-black text-red-800 dark:text-red-300">
                    {{ $summary['darurat'] }}
                </div>
                <span class="mt-1 block text-[11px] font-semibold text-red-700/80 dark:text-red-400/80">
                    Sedang: {{ $summary['sedang'] }} • Ringan: {{ $summary['ringan'] }}
                </span>
            </div>

            <div class="rounded-xl border-2 border-indigo-300 bg-indigo-50/70 p-4 shadow-[3px_3px_0_#a5b4fc] dark:border-indigo-900/60 dark:bg-indigo-950/20 dark:shadow-none">
                <span class="block text-[10px] font-extrabold uppercase tracking-wider text-indigo-700 dark:text-indigo-400">
                    Dalam Perbaikan (SPK)
                </span>
                <div class="mt-1 text-2xl font-black text-indigo-800 dark:text-indigo-300">
                    {{ $summary['perbaikan'] }}
                </div>
                <span class="mt-1 block text-[11px] font-semibold text-indigo-700/80 dark:text-indigo-400/80">
                    Dokumen SPK Aktif: {{ $summary['spk_aktif_count'] }}
                </span>
            </div>

            <div class="rounded-xl border-2 border-emerald-300 bg-emerald-50/70 p-4 shadow-[3px_3px_0_#6ee7b7] dark:border-emerald-900/60 dark:bg-emerald-950/20 dark:shadow-none">
                <span class="block text-[10px] font-extrabold uppercase tracking-wider text-emerald-700 dark:text-emerald-400">
                    Selesai Diperbaiki
                </span>
                <div class="mt-1 text-2xl font-black text-emerald-800 dark:text-emerald-300">
                    {{ $summary['selesai'] }}
                </div>
                <span class="mt-1 block text-[11px] font-semibold text-emerald-700/80 dark:text-emerald-400/80">
                    Penanganan tuntas
                </span>
            </div>

            <div class="rounded-xl border-2 border-neutral-900 bg-amber-50/80 p-4 shadow-[3px_3px_0_#171717] dark:border-amber-600/60 dark:bg-amber-950/20 dark:shadow-none">
                <span class="block text-[10px] font-extrabold uppercase tracking-wider text-amber-900 dark:text-amber-300">
                    Rasio Penyelesaian
                </span>
                <div class="mt-1 text-2xl font-black text-neutral-900 dark:text-amber-200">
                    {{ $summary['rasio_selesai_formatted'] }}
                </div>
                <span class="mt-1 block text-[11px] font-semibold text-neutral-600 dark:text-neutral-400">
                    {{ $summary['selesai'] }} dari {{ $summary['total'] }} laporan
                </span>
            </div>

            <div class="rounded-xl border-2 border-neutral-300 bg-neutral-50 p-4 shadow-[3px_3px_0_#d4d4d8] dark:border-neutral-700 dark:bg-neutral-800/80 dark:shadow-none">
                <span class="block text-[10px] font-extrabold uppercase tracking-wider text-neutral-600 dark:text-neutral-400">
                    Laporan Ditolak
                </span>
                <div class="mt-1 text-2xl font-black text-neutral-800 dark:text-neutral-200">
                    {{ $summary['ditolak'] }}
                </div>
                <span class="mt-1 block text-[11px] font-medium text-neutral-500 dark:text-neutral-400">
                    Tidak memenuhi kriteria
                </span>
            </div>
        </div>

        <!-- Ringkasan Operasional Khusus Role (Terutama Admin Prodi & Fakultas) -->
        @if (! empty($roleInsights['top_categories']) || $user->isAdminProdi())
            <div class="rounded-xl border border-neutral-200 bg-neutral-50/90 px-4 py-3 text-xs dark:border-neutral-700 dark:bg-neutral-900/50 flex flex-col md:flex-row md:items-center md:justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="font-black uppercase tracking-wider text-neutral-700 dark:text-neutral-300">
                        Kategori Kerusakan Terbanyak:
                    </span>
                    @forelse ($roleInsights['top_categories'] as $topCat)
                        <span class="inline-flex items-center gap-1 rounded-md border border-neutral-300 bg-white px-2.5 py-1 font-bold text-neutral-800 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200">
                            {{ $topCat['kategori'] }}: <strong>{{ $topCat['total'] }}</strong>
                            @if ($topCat['darurat'] > 0)
                                <span class="text-red-600 dark:text-red-400">({{ $topCat['darurat'] }} Darurat)</span>
                            @endif
                        </span>
                    @empty
                        <span class="text-neutral-500">Belum ada data kerusakan pada filter ini.</span>
                    @endforelse
                </div>

                @if ($user->isAdminProdi())
                    <div class="inline-flex items-center gap-2 rounded-md border border-amber-300 bg-amber-50 px-3 py-1.5 font-bold text-amber-900 dark:border-amber-700/60 dark:bg-amber-950/30 dark:text-amber-300">
                        <span>Perlu Tindak Lanjut / Usulan ke Fakultas & BMN (Belum SPK):</span>
                        <strong class="font-mono text-sm">{{ $roleInsights['needs_escalation_count'] }}</strong>
                    </div>
                @endif
            </div>
        @endif

        <!-- ================= 3. PANEL FILTER MINIMALIS (BACKEND) ================= -->
        @php
            $advancedFilterCount = 0;
            if ($user->isSuperAdmin() && $filters['fakultas'] !== 'Semua') $advancedFilterCount++;
            if (($user->isSuperAdmin() || $user->isAdminFakultas()) && $filters['prodi'] !== 'Semua') $advancedFilterCount++;
            if ($filters['gedung'] !== 'Semua') $advancedFilterCount++;
            if ($filters['kategori'] !== 'Semua') $advancedFilterCount++;
            if ($filters['subkategori'] !== 'Semua') $advancedFilterCount++;
            if (! empty($filters['nomor_spk'])) $advancedFilterCount++;
            if ($user->isAdminProdi() && $filters['group_by'] === 'kategori_group') $advancedFilterCount++;
            if ((int) $filters['per_page'] !== 10) $advancedFilterCount++;
        @endphp
        <form method="GET"
              action="{{ route('rekapitulasi') }}"
              x-data="{ showAdvanced: {{ $advancedFilterCount > 0 ? 'true' : 'false' }} }"
              class="no-print rounded-xl border-2 border-neutral-300 bg-white p-4 shadow-[3px_3px_0_#d4d4d8] dark:border-neutral-700 dark:bg-neutral-800 dark:shadow-none space-y-3">

            <!-- Baris Filter Utama (Ringkas) -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-2.5 items-end text-xs">
                <!-- Pencarian Cepat -->
                <div class="lg:col-span-3 space-y-1">
                    <label class="block text-[10px] font-extrabold uppercase tracking-wider text-neutral-600 dark:text-neutral-400">
                        Cari Laporan
                    </label>
                    <input type="text"
                           name="q"
                           value="{{ $filters['q'] }}"
                           placeholder="Kode LPR-..., judul, ruangan..."
                           class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 font-medium text-neutral-900 focus:border-neutral-900 focus:outline-none dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100" />
                </div>

                <!-- Periode Tanggal -->
                <div class="lg:col-span-3 space-y-1">
                    <label class="block text-[10px] font-extrabold uppercase tracking-wider text-neutral-600 dark:text-neutral-400">
                        Periode Tanggal
                    </label>
                    <div class="grid grid-cols-2 gap-1.5">
                        <input type="date"
                               name="start_date"
                               value="{{ $filters['start_date'] }}"
                               aria-label="Tanggal Mulai"
                               class="w-full rounded-lg border border-neutral-300 bg-white px-2 py-2 font-medium text-neutral-900 focus:border-neutral-900 focus:outline-none dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100" />
                        <input type="date"
                               name="end_date"
                               value="{{ $filters['end_date'] }}"
                               aria-label="Tanggal Akhir"
                               class="w-full rounded-lg border border-neutral-300 bg-white px-2 py-2 font-medium text-neutral-900 focus:border-neutral-900 focus:outline-none dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100" />
                    </div>
                </div>

                <!-- Status -->
                <div class="lg:col-span-2 space-y-1">
                    <label class="block text-[10px] font-extrabold uppercase tracking-wider text-neutral-600 dark:text-neutral-400">
                        Status
                    </label>
                    <select name="status"
                            class="w-full rounded-lg border border-neutral-300 bg-white px-2.5 py-2 font-semibold text-neutral-900 focus:border-neutral-900 focus:outline-none dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100">
                        <option value="Semua" @selected($filters['status'] === 'Semua')>Semua Status</option>
                        <option value="Menunggu" @selected($filters['status'] === 'Menunggu')>Menunggu</option>
                        <option value="Voting" @selected($filters['status'] === 'Voting')>Voting</option>
                        <option value="Menunggu & Voting" @selected($filters['status'] === 'Menunggu & Voting')>Menunggu & Voting</option>
                        <option value="Perbaikan" @selected($filters['status'] === 'Perbaikan')>Perbaikan</option>
                        <option value="Selesai" @selected($filters['status'] === 'Selesai')>Selesai</option>
                        <option value="Ditolak" @selected($filters['status'] === 'Ditolak')>Ditolak</option>
                    </select>
                </div>

                <!-- Tingkat Dampak -->
                <div class="lg:col-span-2 space-y-1">
                    <label class="block text-[10px] font-extrabold uppercase tracking-wider text-neutral-600 dark:text-neutral-400">
                        Dampak
                    </label>
                    <select name="dampak"
                            class="w-full rounded-lg border border-neutral-300 bg-white px-2.5 py-2 font-semibold text-neutral-900 focus:border-neutral-900 focus:outline-none dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100">
                        <option value="Semua" @selected($filters['dampak'] === 'Semua')>Semua Dampak</option>
                        <option value="darurat" @selected($filters['dampak'] === 'darurat')>Darurat</option>
                        <option value="sedang" @selected($filters['dampak'] === 'sedang')>Sedang</option>
                        <option value="ringan" @selected($filters['dampak'] === 'ringan')>Ringan</option>
                    </select>
                </div>

                <!-- Tombol Aksi -->
                <div class="lg:col-span-2 flex items-center gap-1.5">
                    <button type="submit"
                            class="flex-1 inline-flex items-center justify-center rounded-lg border-2 border-neutral-900 bg-neutral-900 px-3 py-2 text-xs font-black uppercase tracking-wider text-white shadow-[2px_2px_0_#9ca3af] hover:bg-neutral-800 transition-all dark:border-indigo-500 dark:bg-indigo-600 dark:shadow-none cursor-pointer">
                        Filter
                    </button>
                    <a href="{{ route('rekapitulasi') }}"
                       title="Reset semua filter"
                       class="inline-flex items-center justify-center rounded-lg border border-neutral-300 bg-white px-2.5 py-2 text-xs font-bold text-neutral-700 hover:bg-neutral-100 transition-all dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-200">
                        Reset
                    </a>
                </div>
            </div>

            <!-- Baris Toggle Filter Lanjutan + Info Jumlah -->
            <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-neutral-100 dark:border-neutral-700/70">
                <button type="button"
                        @click="showAdvanced = !showAdvanced"
                        class="inline-flex items-center gap-1.5 text-xs font-bold text-neutral-700 hover:text-neutral-900 dark:text-neutral-300 dark:hover:text-white cursor-pointer">
                    <span class="inline-flex h-4 w-4 items-center justify-center rounded border border-neutral-400 text-[10px] font-black leading-none"
                          x-text="showAdvanced ? '−' : '+'"></span>
                    <span x-text="showAdvanced ? 'Sembunyikan Filter Lanjutan' : 'Filter Lanjutan (Wilayah, Kategori, SPK)'"></span>
                    @if ($advancedFilterCount > 0)
                        <span class="rounded-full bg-indigo-600 px-1.5 py-0.5 text-[10px] font-black text-white">
                            {{ $advancedFilterCount }}
                        </span>
                    @endif
                </button>
                <span class="text-[11px] font-semibold text-neutral-500 dark:text-neutral-400">
                    Menampilkan <strong>{{ $summary['total'] }}</strong> laporan
                </span>
            </div>

            <!-- Filter Lanjutan (Collapsible) -->
            <div x-show="showAdvanced" x-transition x-cloak
                 class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 pt-2 border-t border-dashed border-neutral-200 dark:border-neutral-700 text-xs">
                <!-- Fakultas / Zona Umum -->
                <div class="space-y-1">
                    <label class="block text-[10px] font-extrabold uppercase tracking-wider text-neutral-600 dark:text-neutral-400">
                        Fakultas / Zona Umum
                    </label>
                    @if ($user->isSuperAdmin())
                        <select name="fakultas"
                                x-model="selectedFakultas"
                                @change="onFakultasChange()"
                                class="w-full rounded-lg border border-neutral-300 bg-white px-2.5 py-2 font-semibold text-neutral-900 focus:border-neutral-900 focus:outline-none dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100">
                            <option value="Semua">Semua Fakultas & Zona</option>
                            <option value="{{ \App\Services\ReportRecapService::FILTER_ZONA_UMUM }}">
                                {{ \App\Services\ReportRecapService::LABEL_ZONA_UMUM }}
                            </option>
                            @foreach ($faculties as $fac)
                                <option value="{{ $fac->name }}">{{ $fac->name }}</option>
                            @endforeach
                        </select>
                    @else
                        <div class="rounded-lg border border-neutral-300 bg-neutral-100 px-2.5 py-2 font-bold text-neutral-700 dark:border-neutral-700 dark:bg-neutral-900/70 dark:text-neutral-300 truncate">
                            {{ $filters['fakultas'] !== 'Semua' ? $filters['fakultas'] : '-' }}
                        </div>
                    @endif
                </div>

                <!-- Program Studi / Unit -->
                <div class="space-y-1">
                    <label class="block text-[10px] font-extrabold uppercase tracking-wider text-neutral-600 dark:text-neutral-400">
                        Program Studi / Unit
                    </label>
                    @if ($user->isSuperAdmin())
                        <select name="prodi"
                                x-model="selectedProdi"
                                :disabled="selectedFakultas === '{{ \App\Services\ReportRecapService::FILTER_ZONA_UMUM }}'"
                                class="w-full rounded-lg border border-neutral-300 bg-white px-2.5 py-2 font-semibold text-neutral-900 focus:border-neutral-900 focus:outline-none disabled:opacity-50 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100">
                            <option value="Semua">Semua Prodi & Fasilitas Bersama</option>
                            <option value="{{ \App\Services\ReportRecapService::FILTER_FASILITAS_FAKULTAS }}">
                                Khusus Fasilitas Bersama Fakultas
                            </option>
                            <template x-for="pName in availableProdis" :key="pName">
                                <option :value="pName" x-text="pName" :selected="pName === selectedProdi"></option>
                            </template>
                        </select>
                    @elseif ($user->isAdminFakultas())
                        <select name="prodi"
                                class="w-full rounded-lg border border-neutral-300 bg-white px-2.5 py-2 font-semibold text-neutral-900 focus:border-neutral-900 focus:outline-none dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100">
                            <option value="Semua" @selected($filters['prodi'] === 'Semua')>Semua Unit Fakultas</option>
                            <option value="{{ \App\Services\ReportRecapService::FILTER_FASILITAS_FAKULTAS }}"
                                    @selected($filters['prodi'] === \App\Services\ReportRecapService::FILTER_FASILITAS_FAKULTAS)>
                                Fasilitas Bersama {{ $user->faculty?->name }}
                            </option>
                            @foreach ($prodis as $prodi)
                                <option value="{{ $prodi->name }}" @selected($filters['prodi'] === $prodi->name)>
                                    Prodi {{ $prodi->name }}
                                </option>
                            @endforeach
                        </select>
                    @else
                        <div class="rounded-lg border border-neutral-300 bg-neutral-100 px-2.5 py-2 font-bold text-neutral-700 dark:border-neutral-700 dark:bg-neutral-900/70 dark:text-neutral-300 truncate">
                            {{ $filters['prodi'] }}
                        </div>
                    @endif
                </div>

                <!-- Gedung -->
                <div class="space-y-1">
                    <label class="block text-[10px] font-extrabold uppercase tracking-wider text-neutral-600 dark:text-neutral-400">
                        Gedung / Bangunan
                    </label>
                    <select name="gedung"
                            class="w-full rounded-lg border border-neutral-300 bg-white px-2.5 py-2 font-semibold text-neutral-900 focus:border-neutral-900 focus:outline-none dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100">
                        <option value="Semua" @selected($filters['gedung'] === 'Semua')>Semua Gedung</option>
                        @foreach ($gedungOptions as $gName)
                            <option value="{{ $gName }}" @selected($filters['gedung'] === $gName)>{{ $gName }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Kategori -->
                <div class="space-y-1">
                    <label class="block text-[10px] font-extrabold uppercase tracking-wider text-neutral-600 dark:text-neutral-400">
                        Kategori
                    </label>
                    <select name="kategori"
                            x-model="selectedKategori"
                            @change="onKategoriChange()"
                            class="w-full rounded-lg border border-neutral-300 bg-white px-2.5 py-2 font-semibold text-neutral-900 focus:border-neutral-900 focus:outline-none dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100">
                        <option value="Semua">Semua Kategori</option>
                        @foreach ($categoryNames as $catName)
                            <option value="{{ $catName }}">{{ $catName }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Subkategori -->
                <div class="space-y-1">
                    <label class="block text-[10px] font-extrabold uppercase tracking-wider text-neutral-600 dark:text-neutral-400">
                        Subkategori
                    </label>
                    <select name="subkategori"
                            x-model="selectedSubkategori"
                            class="w-full rounded-lg border border-neutral-300 bg-white px-2.5 py-2 font-semibold text-neutral-900 focus:border-neutral-900 focus:outline-none dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100">
                        <option value="Semua">Semua Subkategori</option>
                        <template x-for="sub in availableSubcategories" :key="sub">
                            <option :value="sub" x-text="sub" :selected="sub === selectedSubkategori"></option>
                        </template>
                    </select>
                </div>

                <!-- Nomor SPK -->
                <div class="space-y-1">
                    <label class="block text-[10px] font-extrabold uppercase tracking-wider text-neutral-600 dark:text-neutral-400">
                        Nomor SPK
                    </label>
                    <input type="text"
                           name="nomor_spk"
                           value="{{ $filters['nomor_spk'] }}"
                           placeholder="SPK/BMN/2026..."
                           class="w-full rounded-lg border border-neutral-300 bg-white px-2.5 py-2 font-mono font-medium text-neutral-900 focus:border-neutral-900 focus:outline-none dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100" />
                </div>

                @if ($user->isAdminProdi())
                    <div class="space-y-1">
                        <label class="block text-[10px] font-extrabold uppercase tracking-wider text-neutral-600 dark:text-neutral-400">
                            Pengelompokan Prodi
                        </label>
                        <select name="group_by"
                                class="w-full rounded-lg border border-neutral-300 bg-white px-2.5 py-2 font-semibold text-neutral-900 focus:border-neutral-900 focus:outline-none dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100">
                            <option value="gedung" @selected($filters['group_by'] !== 'kategori_group')>Gedung / Ruangan</option>
                            <option value="kategori_group" @selected($filters['group_by'] === 'kategori_group')>Kelompok Kategori Fasilitas</option>
                        </select>
                    </div>
                @endif

                <!-- Baris per halaman -->
                <div class="space-y-1">
                    <label class="block text-[10px] font-extrabold uppercase tracking-wider text-neutral-600 dark:text-neutral-400">
                        Baris / Halaman
                    </label>
                    <select name="per_page"
                            class="w-full rounded-lg border border-neutral-300 bg-white px-2.5 py-2 font-semibold text-neutral-900 focus:border-neutral-900 focus:outline-none dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100">
                        @foreach ([5, 10, 25, 50] as $size)
                            <option value="{{ $size }}" @selected((int) $filters['per_page'] === $size)>{{ $size }} / Halaman</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </form>

        <!-- ================= 4. TABEL 1: MATRIKS RINGKASAN PER WILAYAH ================= -->
        <div class="rounded-xl border-2 border-neutral-300 bg-white p-5 shadow-[3px_3px_0_#d4d4d8] dark:border-neutral-700 dark:bg-neutral-800 dark:shadow-none space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <div>
                    <h2 class="text-sm font-black uppercase tracking-wider text-neutral-900 dark:text-neutral-100">
                        Tabel 1 — Matriks Ringkasan Wilayah / Unit
                    </h2>
                    <p class="text-[11px] text-neutral-500 dark:text-neutral-400">
                        Klik baris wilayah untuk melihat rincian sub-unit di bawahnya. Kolom <em>Menunggu &amp; Voting</em> menghitung jumlah laporan pada tahapan status tersebut.
                    </p>
                </div>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full border-collapse text-left text-xs">
                    <thead>
                        <tr class="border-y-2 border-neutral-900 bg-neutral-100 text-[11px] font-black uppercase tracking-wider text-neutral-800 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-200">
                            <th class="px-3 py-3 text-center w-12">No</th>
                            <th class="px-3 py-3">Wilayah / Unit</th>
                            <th class="px-3 py-3 text-right">Total</th>
                            <th class="px-3 py-3 text-center">Dampak (Darurat / Sedang / Ringan)</th>
                            <th class="px-3 py-3 text-right">Menunggu &amp; Voting</th>
                            <th class="px-3 py-3 text-right">Perbaikan (SPK)</th>
                            <th class="px-3 py-3 text-right">Selesai</th>
                            <th class="px-3 py-3 text-right">Ditolak</th>
                            <th class="px-3 py-3 text-right">% Selesai</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200 dark:divide-neutral-700">
                        @forelse ($matrix['rows'] as $mRow)
                            <tr class="hover:bg-neutral-50 dark:hover:bg-neutral-700/40 cursor-pointer transition-colors"
                                @click="toggleMatrixRow({{ $mRow['no'] }})">
                                <td class="px-3 py-3 text-center font-mono font-bold text-neutral-700 dark:text-neutral-300">
                                    {{ $mRow['no'] }}
                                </td>
                                <td class="px-3 py-3 font-bold text-neutral-900 dark:text-neutral-100">
                                    <div class="flex items-center gap-2">
                                        <span class="inline-flex h-5 w-5 items-center justify-center rounded border border-neutral-300 bg-neutral-50 text-[10px] font-black dark:border-neutral-600 dark:bg-neutral-900"
                                              x-text="isMatrixExpanded({{ $mRow['no'] }}) ? '−' : '+'">+</span>
                                        <span>{{ $mRow['wilayah'] }}</span>
                                    </div>
                                </td>
                                <td class="px-3 py-3 text-right font-mono font-black text-neutral-900 dark:text-neutral-100">
                                    {{ $mRow['total'] }}
                                </td>
                                <td class="px-3 py-3 text-center">
                                    <div class="inline-flex items-center gap-1.5 font-mono text-[11px] font-bold">
                                        <span class="rounded bg-red-100 px-1.5 py-0.5 text-red-800 dark:bg-red-950/60 dark:text-red-300" title="Darurat">{{ $mRow['darurat'] }}</span>
                                        <span class="text-neutral-400">/</span>
                                        <span class="rounded bg-amber-100 px-1.5 py-0.5 text-amber-900 dark:bg-amber-950/60 dark:text-amber-300" title="Sedang">{{ $mRow['sedang'] }}</span>
                                        <span class="text-neutral-400">/</span>
                                        <span class="rounded bg-emerald-100 px-1.5 py-0.5 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300" title="Ringan">{{ $mRow['ringan'] }}</span>
                                    </div>
                                </td>
                                <td class="px-3 py-3 text-right font-mono font-semibold text-neutral-700 dark:text-neutral-300">
                                    {{ $mRow['menunggu_voting'] }}
                                </td>
                                <td class="px-3 py-3 text-right font-mono font-semibold text-indigo-700 dark:text-indigo-300">
                                    {{ $mRow['perbaikan'] }}
                                </td>
                                <td class="px-3 py-3 text-right font-mono font-semibold text-emerald-700 dark:text-emerald-300">
                                    {{ $mRow['selesai'] }}
                                </td>
                                <td class="px-3 py-3 text-right font-mono font-semibold text-red-700 dark:text-red-300">
                                    {{ $mRow['ditolak'] }}
                                </td>
                                <td class="px-3 py-3 text-right font-mono font-black text-neutral-900 dark:text-neutral-100">
                                    {{ $mRow['rasio_selesai_formatted'] }}
                                </td>
                            </tr>

                            <!-- Sub-baris Hierarki (Expandable) -->
                            @foreach ($mRow['children'] as $child)
                                <tr x-show="isMatrixExpanded({{ $mRow['no'] }})"
                                    style="display: none;"
                                    class="bg-neutral-50/90 text-[11px] dark:bg-neutral-900/60">
                                    <td class="px-3 py-2 text-center text-neutral-400">↳</td>
                                    <td class="px-3 py-2 pl-9 font-medium text-neutral-700 dark:text-neutral-300">
                                        {{ $child['label'] }}
                                    </td>
                                    <td class="px-3 py-2 text-right font-mono font-bold text-neutral-800 dark:text-neutral-200">
                                        {{ $child['total'] }}
                                    </td>
                                    <td class="px-3 py-2 text-center font-mono text-neutral-600 dark:text-neutral-400">
                                        {{ $child['darurat'] }} / {{ $child['sedang'] }} / {{ $child['ringan'] }}
                                    </td>
                                    <td class="px-3 py-2 text-right font-mono text-neutral-600 dark:text-neutral-400">
                                        {{ $child['menunggu_voting'] }}
                                    </td>
                                    <td class="px-3 py-2 text-right font-mono text-indigo-600 dark:text-indigo-400">
                                        {{ $child['perbaikan'] }}
                                    </td>
                                    <td class="px-3 py-2 text-right font-mono text-emerald-600 dark:text-emerald-400">
                                        {{ $child['selesai'] }}
                                    </td>
                                    <td class="px-3 py-2 text-right font-mono text-red-600 dark:text-red-400">
                                        {{ $child['ditolak'] }}
                                    </td>
                                    <td class="px-3 py-2 text-right font-mono font-bold text-neutral-700 dark:text-neutral-300">
                                        {{ $child['rasio_selesai_formatted'] }}
                                    </td>
                                </tr>
                            @endforeach
                        @empty
                            <tr>
                                <td colspan="9" class="px-4 py-8 text-center font-semibold text-neutral-500 dark:text-neutral-400">
                                    Tidak ada data laporan yang sesuai dengan filter aktif.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if (! empty($matrix['rows']))
                        <tfoot>
                            <tr class="border-t-2 border-neutral-900 bg-neutral-100 font-black text-neutral-900 dark:border-neutral-500 dark:bg-neutral-900 dark:text-white">
                                <td colspan="2" class="px-3 py-3 uppercase tracking-wider">TOTAL KESELURUHAN</td>
                                <td class="px-3 py-3 text-right font-mono">{{ $matrix['total']['total'] }}</td>
                                <td class="px-3 py-3 text-center font-mono">
                                    {{ $matrix['total']['darurat'] }} / {{ $matrix['total']['sedang'] }} / {{ $matrix['total']['ringan'] }}
                                </td>
                                <td class="px-3 py-3 text-right font-mono">{{ $matrix['total']['menunggu_voting'] }}</td>
                                <td class="px-3 py-3 text-right font-mono text-indigo-700 dark:text-indigo-300">{{ $matrix['total']['perbaikan'] }}</td>
                                <td class="px-3 py-3 text-right font-mono text-emerald-700 dark:text-emerald-300">{{ $matrix['total']['selesai'] }}</td>
                                <td class="px-3 py-3 text-right font-mono text-red-700 dark:text-red-300">{{ $matrix['total']['ditolak'] }}</td>
                                <td class="px-3 py-3 text-right font-mono">{{ $matrix['total']['rasio_selesai_formatted'] }}</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>

        <!-- ================= 5. TABEL 2: RINCIAN LAPORAN DENGAN GROUP HEADER ================= -->
        <div class="rounded-xl border-2 border-neutral-300 bg-white p-5 shadow-[3px_3px_0_#d4d4d8] dark:border-neutral-700 dark:bg-neutral-800 dark:shadow-none space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-neutral-200 pb-3 dark:border-neutral-700">
                <div>
                    <h2 class="text-sm font-black uppercase tracking-wider text-neutral-900 dark:text-neutral-100">
                        Tabel 2 — Rincian Laporan Berdasarkan Wilayah
                    </h2>
                    <p class="text-[11px] text-neutral-500 dark:text-neutral-400">
                        Dashboard menggunakan paginasi. Gunakan tombol <strong>Cetak Rekapitulasi Resmi</strong> atau <strong>Ekspor CSV / Excel</strong> untuk memuat seluruh {{ $paginator->total() }} data terfilter.
                    </p>
                </div>
                <div class="text-xs font-bold text-neutral-600 dark:text-neutral-300">
                    Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}
                </div>
            </div>

            <!-- Tampilan Desktop & Tablet -->
            <div class="hidden md:block overflow-x-auto">
                <table class="w-full border-collapse text-left text-xs">
                    <thead>
                        <tr class="border-y-2 border-neutral-900 bg-neutral-100 text-[11px] font-black uppercase tracking-wider text-neutral-800 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-200">
                            <th class="px-3 py-3 w-10 text-center">No</th>
                            <th class="px-3 py-3">Kode &amp; Tanggal</th>
                            <th class="px-3 py-3">Lokasi Spesifik</th>
                            <th class="px-3 py-3">Judul &amp; Kategori</th>
                            <th class="px-3 py-3">Tingkat Dampak</th>
                            <th class="px-3 py-3">Nomor SPK &amp; Tgl</th>
                            <th class="px-3 py-3">Status &amp; Durasi</th>
                            <th class="px-3 py-3">Keterangan &amp; Tindak Lanjut</th>
                            <th class="px-3 py-3 text-right no-print">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200 dark:divide-neutral-700">
                        @forelse ($pageGroups as $group)
                            <!-- Sub-Header Kelompok Wilayah -->
                            <tr class="bg-neutral-200/70 dark:bg-neutral-900/90">
                                <td colspan="9" class="px-3.5 py-2 font-black uppercase tracking-wider text-neutral-900 dark:text-neutral-100">
                                    {{ $group['group_label'] }}
                                    <span class="ml-1 font-semibold normal-case text-neutral-600 dark:text-neutral-400">
                                        ({{ $group['count'] }} laporan pada halaman ini)
                                    </span>
                                </td>
                            </tr>

                            @foreach ($group['items'] as $item)
                                @php
                                    $sevClass = $severityBadgeClasses[$item['effective_severity_key']] ?? $severityBadgeClasses['ringan'];
                                    $stClass = $statusBadgeClasses[$item['status']] ?? $statusBadgeClasses['Menunggu'];
                                @endphp
                                <tr class="align-top hover:bg-neutral-50/80 dark:hover:bg-neutral-700/30 transition-colors">
                                    <td class="px-3 py-3.5 text-center font-mono font-bold text-neutral-600 dark:text-neutral-400">
                                        {{ $item['row_number'] }}
                                    </td>

                                    <!-- Kode & Tanggal -->
                                    <td class="px-3 py-3.5 whitespace-nowrap">
                                        <div class="font-mono font-bold text-neutral-900 dark:text-white">
                                            {{ $item['kode_laporan'] }}
                                        </div>
                                        <div class="mt-0.5 text-[11px] text-neutral-500 dark:text-neutral-400">
                                            {{ $item['tanggal_lapor'] }}
                                        </div>
                                    </td>

                                    <!-- Lokasi Spesifik -->
                                    <td class="px-3 py-3.5 max-w-[200px]">
                                        <div class="font-bold text-neutral-900 dark:text-neutral-100">
                                            {{ $item['lokasi_baris_1'] }}
                                        </div>
                                        <div class="mt-0.5 text-[11px] text-neutral-500 dark:text-neutral-400">
                                            {{ $item['lokasi_baris_2'] }}
                                        </div>
                                    </td>

                                    <!-- Judul & Kategori -->
                                    <td class="px-3 py-3.5 max-w-[240px]">
                                        <div class="font-bold text-neutral-900 dark:text-neutral-100">
                                            {{ $item['judul'] }}
                                        </div>
                                        <div class="mt-0.5 text-[11px] text-neutral-500 dark:text-neutral-400">
                                            {{ $item['category_group'] }} • {{ $item['kategori'] }}
                                            @if ($item['subkategori'] !== '-')
                                                ({{ $item['subkategori'] }})
                                            @endif
                                        </div>
                                    </td>

                                    <!-- Tingkat Dampak -->
                                    <td class="px-3 py-3.5 whitespace-nowrap">
                                        <span class="inline-flex items-center rounded border px-2 py-0.5 text-[11px] font-extrabold uppercase {{ $sevClass }}">
                                            {{ $item['effective_severity_label'] }}
                                        </span>
                                        <div class="mt-1 text-[10px] text-neutral-500 dark:text-neutral-400">
                                            @if ($item['is_severity_verified'])
                                                Awal: {{ $item['initial_severity_label'] }} → Admin: {{ $item['verified_severity_label'] }}
                                            @else
                                                Awal (Pelapor): {{ $item['initial_severity_label'] }}
                                            @endif
                                        </div>
                                    </td>

                                    <!-- Nomor SPK & Tanggal -->
                                    <td class="px-3 py-3.5 whitespace-nowrap font-mono">
                                        @if ($item['has_spk'])
                                            <div class="font-bold text-indigo-700 dark:text-indigo-300">
                                                {{ $item['nomor_spk'] }}
                                            </div>
                                            <div class="mt-0.5 text-[11px] text-neutral-500 dark:text-neutral-400">
                                                {{ $item['tgl_spk'] ?? '-' }}
                                            </div>
                                        @else
                                            <span class="text-neutral-400">-</span>
                                        @endif
                                    </td>

                                    <!-- Status & Durasi -->
                                    <td class="px-3 py-3.5 whitespace-nowrap">
                                        <span class="inline-flex items-center rounded border px-2 py-0.5 text-[11px] font-bold {{ $stClass }}">
                                            {{ $item['status'] }}
                                        </span>
                                        <div class="mt-1 text-[11px] font-medium text-neutral-600 dark:text-neutral-400">
                                            Durasi: {{ $item['durasi'] }}
                                        </div>
                                    </td>

                                    <!-- Keterangan & Tindak Lanjut -->
                                    <td class="px-3 py-3.5 max-w-[240px]">
                                        @if (! empty($item['follow_up_entries']))
                                            <p class="line-clamp-2 text-[11px] text-neutral-700 dark:text-neutral-300">
                                                {{ $item['follow_up_summary'] }}
                                            </p>
                                        @else
                                            <span class="text-neutral-400">-</span>
                                        @endif
                                    </td>

                                    <!-- Aksi -->
                                    <td class="px-3 py-3.5 text-right whitespace-nowrap no-print">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button type="button"
                                                    @click="openDetail({{ \Illuminate\Support\Js::from($item) }})"
                                                    class="rounded border border-neutral-300 bg-white px-2.5 py-1 text-[11px] font-bold text-neutral-800 hover:bg-neutral-100 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-200">
                                                Detail
                                            </button>
                                            @if ($item['has_spk'])
                                                <a href="{{ route('rekapitulasi.spk.single', $item['id']) }}"
                                                   target="_blank"
                                                   rel="noopener"
                                                   class="rounded border border-indigo-600 bg-indigo-600 px-2.5 py-1 text-[11px] font-bold text-white hover:bg-indigo-700">
                                                    SPK
                                                </a>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        @empty
                            <tr>
                                <td colspan="9" class="px-4 py-8 text-center font-semibold text-neutral-500 dark:text-neutral-400">
                                    Tidak ditemukan rincian laporan pada filter yang dipilih.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Tampilan Mobile (Kartu Ringkas Berkelompok) -->
            <div class="md:hidden space-y-4">
                @forelse ($pageGroups as $group)
                    <div class="space-y-2.5">
                        <div class="rounded-md bg-neutral-200 px-3 py-2 text-xs font-black uppercase tracking-wider text-neutral-900 dark:bg-neutral-900 dark:text-neutral-100">
                            {{ $group['group_label'] }} ({{ $group['count'] }})
                        </div>

                        @foreach ($group['items'] as $item)
                            @php
                                $sevClass = $severityBadgeClasses[$item['effective_severity_key']] ?? $severityBadgeClasses['ringan'];
                                $stClass = $statusBadgeClasses[$item['status']] ?? $statusBadgeClasses['Menunggu'];
                            @endphp
                            <div class="rounded-lg border-2 border-neutral-300 bg-white p-3.5 space-y-2 text-xs dark:border-neutral-700 dark:bg-neutral-900/70">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <span class="font-mono font-bold text-neutral-900 dark:text-white">{{ $item['kode_laporan'] }}</span>
                                        <span class="block text-[11px] text-neutral-500">{{ $item['tanggal_lapor'] }}</span>
                                    </div>
                                    <div class="flex flex-wrap items-center justify-end gap-1">
                                        <span class="rounded border px-2 py-0.5 text-[10px] font-extrabold uppercase {{ $sevClass }}">
                                            {{ $item['effective_severity_label'] }}
                                        </span>
                                        <span class="rounded border px-2 py-0.5 text-[10px] font-bold {{ $stClass }}">
                                            {{ $item['status'] }}
                                        </span>
                                    </div>
                                </div>

                                <div>
                                    <div class="font-bold text-neutral-900 dark:text-neutral-100">{{ $item['judul'] }}</div>
                                    <div class="text-[11px] text-neutral-500">
                                        {{ $item['category_group'] }} • {{ $item['kategori'] }}
                                        @if ($item['subkategori'] !== '-')
                                            ({{ $item['subkategori'] }})
                                        @endif
                                    </div>
                                </div>

                                <div class="grid grid-cols-2 gap-2 border-t border-neutral-100 pt-2 text-[11px] dark:border-neutral-800">
                                    <div>
                                        <span class="text-neutral-400 block">Lokasi:</span>
                                        <strong class="text-neutral-800 dark:text-neutral-200">{{ $item['lokasi_baris_1'] }}</strong>
                                        <span class="block text-neutral-500">{{ $item['lokasi_baris_2'] }}</span>
                                    </div>
                                    <div>
                                        <span class="text-neutral-400 block">SPK &amp; Durasi:</span>
                                        <strong class="font-mono text-indigo-700 dark:text-indigo-300">{{ $item['nomor_spk'] ?? '-' }}</strong>
                                        <span class="block text-neutral-500">Durasi: {{ $item['durasi'] }}</span>
                                    </div>
                                </div>

                                @if ($item['follow_up_summary'] !== '-')
                                    <div class="rounded bg-neutral-50 p-2 text-[11px] text-neutral-700 dark:bg-neutral-800 dark:text-neutral-300">
                                        {{ $item['follow_up_summary'] }}
                                    </div>
                                @endif

                                <div class="flex items-center justify-end gap-2 pt-1">
                                    <button type="button"
                                            @click="openDetail({{ \Illuminate\Support\Js::from($item) }})"
                                            class="rounded border border-neutral-300 px-3 py-1.5 text-[11px] font-bold text-neutral-800 dark:border-neutral-600 dark:text-neutral-200">
                                        Lihat Detail
                                    </button>
                                    @if ($item['has_spk'])
                                        <a href="{{ route('rekapitulasi.spk.single', $item['id']) }}"
                                           target="_blank"
                                           rel="noopener"
                                           class="rounded bg-indigo-600 px-3 py-1.5 text-[11px] font-bold text-white">
                                            Cetak SPK
                                        </a>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                @empty
                    <div class="rounded-lg border border-neutral-200 p-6 text-center text-xs text-neutral-500">
                        Tidak ditemukan rincian laporan pada filter yang dipilih.
                    </div>
                @endforelse
            </div>

            <!-- Footer Paginasi Server-Side -->
            <div class="no-print flex flex-col sm:flex-row items-center justify-between gap-3 border-t border-neutral-200 pt-4 text-xs dark:border-neutral-700">
                <div class="text-neutral-600 dark:text-neutral-400">
                    @if ($paginator->total() > 0)
                        Menampilkan <strong>{{ $paginator->firstItem() }}</strong> – <strong>{{ $paginator->lastItem() }}</strong> dari <strong>{{ $paginator->total() }}</strong> laporan terfilter
                    @else
                        Menampilkan 0 laporan
                    @endif
                </div>

                @if ($paginator->hasPages())
                    <div class="flex flex-wrap items-center gap-1.5">
                        @if ($paginator->onFirstPage())
                            <span class="rounded-lg border border-neutral-200 px-3 py-1.5 text-neutral-400 dark:border-neutral-700">&laquo; Sebelumnya</span>
                        @else
                            <a href="{{ $paginator->previousPageUrl() }}"
                               class="rounded-lg border border-neutral-300 bg-white px-3 py-1.5 font-bold text-neutral-800 hover:bg-neutral-100 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-200">
                                &laquo; Sebelumnya
                            </a>
                        @endif

                        <span class="px-2.5 py-1.5 font-mono font-bold text-neutral-800 dark:text-neutral-200">
                            {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}
                        </span>

                        @if ($paginator->hasMorePages())
                            <a href="{{ $paginator->nextPageUrl() }}"
                               class="rounded-lg border border-neutral-300 bg-white px-3 py-1.5 font-bold text-neutral-800 hover:bg-neutral-100 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-200">
                                Berikutnya &raquo;
                            </a>
                        @else
                            <span class="rounded-lg border border-neutral-200 px-3 py-1.5 text-neutral-400 dark:border-neutral-700">Berikutnya &raquo;</span>
                        @endif
                    </div>
                @endif
            </div>
        </div>

        <!-- ================= 6. MODAL DETAIL TINDAK LANJUT (TANPA DATA VOTING) ================= -->
        <div x-show="detailModalOpen"
             x-transition.opacity
             style="display: none;"
             class="no-print fixed inset-0 z-50 flex items-center justify-center bg-black/60 p-4">
            <div @click.away="closeDetail()"
                 class="w-full max-w-2xl max-h-[90vh] overflow-y-auto rounded-xl border-2 border-neutral-900 bg-white p-6 shadow-[6px_6px_0_#171717] dark:border-neutral-600 dark:bg-neutral-800 space-y-4">
                <div class="flex items-start justify-between gap-3 border-b border-neutral-200 pb-3 dark:border-neutral-700">
                    <div>
                        <span class="font-mono text-xs font-black text-indigo-600 dark:text-indigo-400" x-text="selectedItem?.kode_laporan"></span>
                        <h3 class="text-base font-black text-neutral-900 dark:text-white" x-text="selectedItem?.judul"></h3>
                    </div>
                    <button type="button"
                            @click="closeDetail()"
                            class="rounded-lg border border-neutral-300 px-2.5 py-1 text-xs font-bold text-neutral-600 hover:bg-neutral-100 dark:border-neutral-600 dark:text-neutral-300">
                        ✕
                    </button>
                </div>

                <template x-if="selectedItem">
                    <div class="space-y-4 text-xs">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 rounded-lg border border-neutral-200 bg-neutral-50 p-3.5 dark:border-neutral-700 dark:bg-neutral-900">
                            <div>
                                <span class="text-neutral-500 block">Tanggal Laporan:</span>
                                <strong class="text-neutral-900 dark:text-white" x-text="selectedItem.tanggal_lapor_waktu"></strong>
                            </div>
                            <div>
                                <span class="text-neutral-500 block">Status &amp; Durasi Penanganan:</span>
                                <strong class="text-neutral-900 dark:text-white" x-text="selectedItem.status + ' (' + selectedItem.durasi + ')'"></strong>
                            </div>
                            <div>
                                <span class="text-neutral-500 block">Wilayah / Unit:</span>
                                <strong class="text-neutral-900 dark:text-white" x-text="selectedItem.group_label"></strong>
                                <span class="block text-neutral-500" x-text="selectedItem.lokasi_baris_1 + ' — ' + selectedItem.lokasi_baris_2"></span>
                            </div>
                            <div>
                                <span class="text-neutral-500 block">Koordinat Lokasi:</span>
                                <strong class="font-mono text-neutral-900 dark:text-white" x-text="(selectedItem.lat && selectedItem.lng) ? (selectedItem.lat + ', ' + selectedItem.lng) : '-'"></strong>
                            </div>
                            <div>
                                <span class="text-neutral-500 block">Kategori &amp; Subkategori:</span>
                                <strong class="text-neutral-900 dark:text-white" x-text="selectedItem.category_group + ' / ' + selectedItem.kategori"></strong>
                                <span class="block text-neutral-500" x-text="selectedItem.subkategori"></span>
                            </div>
                            <div>
                                <span class="text-neutral-500 block">Tingkat Dampak:</span>
                                <strong class="text-neutral-900 dark:text-white" x-text="'Efektif: ' + selectedItem.effective_severity_label"></strong>
                                <span class="block text-neutral-500"
                                      x-text="'Awal Pelapor: ' + selectedItem.initial_severity_label + (selectedItem.verified_severity_label ? (' | Verifikasi Admin: ' + selectedItem.verified_severity_label) : ' (Belum diverifikasi ulang)')"></span>
                            </div>
                            <div>
                                <span class="text-neutral-500 block">Nomor SPK:</span>
                                <strong class="font-mono text-indigo-700 dark:text-indigo-300" x-text="selectedItem.nomor_spk || '-'"></strong>
                            </div>
                            <div>
                                <span class="text-neutral-500 block">Tanggal Penerbitan SPK:</span>
                                <strong class="font-mono text-neutral-900 dark:text-white" x-text="selectedItem.tgl_spk || '-'"></strong>
                            </div>
                        </div>

                        <template x-if="selectedItem.catatan_pelapor">
                            <div class="rounded-lg border border-neutral-200 p-3 dark:border-neutral-700">
                                <span class="font-extrabold uppercase tracking-wider text-neutral-500 block mb-1">Deskripsi / Catatan Pelapor:</span>
                                <p class="text-neutral-800 dark:text-neutral-200 whitespace-pre-line" x-text="selectedItem.catatan_pelapor"></p>
                            </div>
                        </template>

                        <div class="rounded-lg border border-neutral-200 p-3 space-y-2 dark:border-neutral-700">
                            <span class="font-extrabold uppercase tracking-wider text-neutral-500 block">Keterangan &amp; Tindak Lanjut Lengkap:</span>
                            <template x-if="selectedItem.follow_up_entries && selectedItem.follow_up_entries.length > 0">
                                <div class="space-y-2">
                                    <template x-for="(entry, idx) in selectedItem.follow_up_entries" :key="idx">
                                        <div class="rounded bg-neutral-50 p-2.5 dark:bg-neutral-900">
                                            <strong class="block text-neutral-900 dark:text-white" x-text="entry.label + ':'"></strong>
                                            <p class="mt-0.5 text-neutral-700 dark:text-neutral-300 whitespace-pre-line" x-text="entry.text"></p>
                                        </div>
                                    </template>
                                </div>
                            </template>
                            <template x-if="!selectedItem.follow_up_entries || selectedItem.follow_up_entries.length === 0">
                                <p class="text-neutral-500 italic">Belum ada catatan teknisi, penyelesaian, atau penolakan.</p>
                            </template>
                        </div>

                        <template x-if="selectedItem.foto_url">
                            <div class="rounded-lg border border-neutral-200 p-3 dark:border-neutral-700">
                                <span class="font-extrabold uppercase tracking-wider text-neutral-500 block mb-2">Foto Bukti Kerusakan (Before):</span>
                                <img :src="selectedItem.foto_url"
                                     alt="Foto Bukti Kerusakan"
                                     class="max-h-60 rounded border border-neutral-300 object-contain" />
                            </div>
                        </template>

                        <div class="flex items-center justify-end gap-2 border-t border-neutral-200 pt-3 dark:border-neutral-700">
                            <button type="button"
                                    @click="closeDetail()"
                                    class="rounded-lg border border-neutral-300 px-4 py-2 font-bold text-neutral-700 hover:bg-neutral-100 dark:border-neutral-600 dark:text-neutral-200">
                                Tutup
                            </button>
                            <template x-if="selectedItem.has_spk">
                                <a :href="'{{ url('rekapitulasi/spk') }}/' + selectedItem.id"
                                   target="_blank"
                                   rel="noopener"
                                   class="rounded-lg bg-indigo-600 px-4 py-2 font-bold text-white hover:bg-indigo-700">
                                    Cetak Dokumen SPK
                                </a>
                            </template>
                        </div>
                    </div>
                </template>
            </div>
        </div>

    </div>
</x-layouts::app>
