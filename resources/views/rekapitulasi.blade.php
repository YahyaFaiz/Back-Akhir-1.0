<x-layouts::app :title="__('Rekapitulasi & Ekspor Data BMN')">

    <div class="flex h-full w-full flex-1 flex-col gap-6 rounded-xl" x-data="recapManager()">

        <!-- ================= 1. HEADER & DESKRIPSI HALAMAN ================= -->
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <h1 class="text-xl font-bold text-neutral-900 dark:text-neutral-100">
                    LAPORAN & AUDIT / REKAPITULASI & EKSPOR DATA BMN
                </h1>
                <p class="text-xs text-neutral-500 dark:text-neutral-400">
                    Filter rekapitulasi data kerusakan, terbitkan SPK perbaikan, dan cetak laporan resmi BMN/Fakultas.
                </p>
            </div>
        </div>

        <!-- ================= 2. PANEL FILTER REKAPITULASI DATA PERIODE & LOKASI ================= -->
        <div
            class="rounded-xl border border-neutral-200 bg-white p-5 shadow-sm dark:border-neutral-700 dark:bg-neutral-800 space-y-4">
            <h2
                class="text-xs font-bold uppercase tracking-wider text-indigo-600 dark:text-indigo-400 flex items-center gap-1.5">
                🔍 PANEL FILTER REKAPITULASI DATA PERIODE & LOKASI
            </h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
                <!-- Rentang Tanggal -->
                <div class="space-y-1">
                    <label class="block font-semibold text-neutral-600 dark:text-neutral-300">Rentang Tanggal:</label>
                    <div class="flex items-center gap-2">
                        <input type="date" x-model="filter.startDate"
                            class="w-full rounded-lg border border-neutral-200 bg-white p-2 text-neutral-900 focus:border-indigo-500 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-100" />
                        <span class="text-neutral-400 font-bold">s/d</span>
                        <input type="date" x-model="filter.endDate"
                            class="w-full rounded-lg border border-neutral-200 bg-white p-2 text-neutral-900 focus:border-indigo-500 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-100" />
                    </div>
                </div>

                <!-- Scope / Fakultas -->
                <div class="space-y-1">
                    <label class="block font-semibold text-neutral-600 dark:text-neutral-300">Scope / Wilayah:</label>
                    <select x-model="filter.scope"
                        class="w-full rounded-lg border border-neutral-200 bg-white p-2 font-bold text-neutral-800 focus:border-indigo-500 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-100">
                        <option value="Semua">Semua Scope</option>
                        @foreach($fakultas as $f)
                            <option value="{{ $f->nama }}">{{ $f->nama }}</option>
                        @endforeach
                        <optgroup label="Prodi">
                            @foreach($prodis as $p)
                                <option value="{{ $p->nama }}">{{ $p->nama }}</option>
                            @endforeach
                        </optgroup>
                    </select>
                </div>

                <!-- Kategori Fasilitas -->
                <div class="space-y-1">
                    <label class="block font-semibold text-neutral-600 dark:text-neutral-300">Kategori Laporan:</label>
                    <select x-model="filter.category"
                        class="w-full rounded-lg border border-neutral-200 bg-white p-2 font-bold text-neutral-800 focus:border-indigo-500 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-100">
                        <option value="Semua">Semua Kategori</option>
                        @foreach($categories ?? [] as $cat)
                            <option value="{{ $cat->nama }}">{{ $cat->nama }}</option>
                        @endforeach
                    </select>
                </div>

                <!-- Status Perbaikan -->
                <div class="space-y-1">
                    <label class="block font-semibold text-neutral-600 dark:text-neutral-300">Status Perbaikan:</label>
                    <select x-model="filter.status"
                        class="w-full rounded-lg border border-neutral-200 bg-white p-2 font-bold text-neutral-800 focus:border-indigo-500 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-100">
                        <option value="Semua">Semua Status</option>
                        <option value="Menunggu">Menunggu / Voting</option>
                        <option value="In Progress">In Progress (Dalam Perbaikan)</option>
                        <option value="Completed">Completed (Selesai)</option>
                        <option value="Ditolak">Ditolak</option>
                    </select>
                </div>
            </div>

            <div class="flex items-center gap-2 pt-2 border-t border-neutral-100 dark:border-neutral-700/60">
                <button type="button" @click="applyFilter()"
                    class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-600 px-4 py-2 text-xs font-bold text-white hover:bg-indigo-500 transition-all shadow-sm">
                    🔍 Terapkan Filter
                </button>
                <button type="button" @click="resetFilter()"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-neutral-200 bg-white px-4 py-2 text-xs font-bold text-neutral-700 hover:bg-neutral-50 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200 transition-all">
                    🔄 Reset Filter
                </button>
            </div>
        </div>

        <!-- ================= 3. RINGKASAN DATA TERSARING (SUMMARY STATS) ================= -->
        <div
            class="rounded-xl border border-neutral-200 bg-neutral-50/80 p-4 dark:border-neutral-700 dark:bg-neutral-900/50 shadow-sm">
            <h3 class="text-xs font-bold uppercase tracking-wider text-neutral-500 dark:text-neutral-400 mb-2">
                📊 RINGKASAN DATA TERSARING (SUMMARY STATS)
            </h3>
            <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 text-xs">
                <div
                    class="p-2.5 rounded-lg bg-white dark:bg-neutral-800 border border-neutral-200 dark:border-neutral-700">
                    <span class="text-neutral-400 block text-[10px]">TOTAL LAPORAN:</span>
                    <strong class="text-base text-neutral-900 dark:text-neutral-100"
                        x-text="summary.total + ' Data'"></strong>
                </div>

                <div
                    class="p-2.5 rounded-lg bg-emerald-50/60 dark:bg-emerald-950/20 border border-emerald-200 dark:border-emerald-900/40">
                    <span class="text-emerald-600 dark:text-emerald-400 block text-[10px]">PERBAIKAN SELESAI:</span>
                    <strong class="text-base text-emerald-700 dark:text-emerald-300"
                        x-text="summary.completed + ' Data'"></strong>
                </div>

                <div
                    class="p-2.5 rounded-lg bg-purple-50/60 dark:bg-purple-950/20 border border-purple-200 dark:border-purple-900/40">
                    <span class="text-purple-600 dark:text-purple-400 block text-[10px]">DALAM PROSES (SPK):</span>
                    <strong class="text-base text-purple-700 dark:text-purple-300"
                        x-text="summary.inProgress + ' Data'"></strong>
                </div>

                <div
                    class="p-2.5 rounded-lg bg-red-50/60 dark:bg-red-950/20 border border-red-200 dark:border-red-900/40">
                    <span class="text-red-600 dark:text-red-400 block text-[10px]">DITOLAK:</span>
                    <strong class="text-base text-red-700 dark:text-red-300"
                        x-text="summary.rejected + ' Data'"></strong>
                </div>

                <div
                    class="p-2.5 rounded-lg bg-indigo-50/60 dark:bg-indigo-950/20 border border-indigo-200 dark:border-indigo-900/40">
                    <span class="text-indigo-600 dark:text-indigo-400 block text-[10px]">TOTAL SPK DITERBITKAN:</span>
                    <strong class="text-base text-indigo-700 dark:text-indigo-300"
                        x-text="summary.totalSpk + ' SPK'"></strong>
                </div>
            </div>
        </div>

        <!-- ================= 4. AKSI EKSPOR & CETAK LAPORAN RESMI ================= -->
        <div class="flex flex-wrap items-center gap-3">
            <span class="text-xs font-bold text-neutral-700 dark:text-neutral-300">AKSI EKSPOR & CETAK LAPORAN
                RESMI:</span>
            <button type="button" @click="exportPDF()"
                class="inline-flex items-center gap-2 rounded-lg bg-red-600 px-4 py-2 text-xs font-bold text-white hover:bg-red-500 shadow-sm transition-all">
                📄 Ekspor PDF Laporan Resmi
            </button>
            <button type="button" @click="exportExcel()"
                class="inline-flex items-center gap-2 rounded-lg bg-emerald-600 px-4 py-2 text-xs font-bold text-white hover:bg-emerald-500 shadow-sm transition-all">
                📊 Ekspor Data CSV / Excel
            </button>
            <button type="button" @click="printAllSPK()"
                class="inline-flex items-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-xs font-bold text-white hover:bg-indigo-500 shadow-sm transition-all">
                🖨️ Cetak Rekap SPK Perbaikan
            </button>
        </div>

        <!-- ================= 5. TABEL DATA REKAPITULASI LAPORAN ================= -->
        <div
            class="flex flex-col rounded-xl border border-neutral-200 bg-white p-6 shadow-sm dark:border-neutral-700 dark:bg-neutral-800 flex-1">

            <div
                class="flex flex-col sm:flex-row items-center justify-between gap-4 mb-4 pb-4 border-b border-neutral-100 dark:border-neutral-700">
                <h3 class="text-xs font-bold uppercase tracking-wider text-neutral-700 dark:text-neutral-300">
                    📋 TABEL DATA AUDIT BMN TERFILTER
                </h3>
                <div class="relative w-full sm:w-64">
                    <input type="text" x-model="searchQuery" placeholder="🔍 Cari ID / SPK / Lokasi..."
                        class="w-full rounded-lg border border-neutral-200 bg-white py-1.5 px-3 text-xs text-neutral-900 focus:border-indigo-500 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-100" />
                </div>
            </div>

            <div class="overflow-x-auto flex-1">
                <table class="w-full text-left text-sm text-neutral-600 dark:text-neutral-400">
                    <thead
                        class="bg-neutral-50 text-xs uppercase font-bold text-neutral-700 dark:bg-neutral-700/50 dark:text-neutral-300">
                        <tr>
                            <th scope="col" class="px-5 py-3.5">ID LAPORAN</th>
                            <th scope="col" class="px-5 py-3.5">TANGGAL</th>
                            <th scope="col" class="px-5 py-3.5">JUDUL LAPORAN KERUSAKAN</th>
                            <th scope="col" class="px-5 py-3.5">GEDUNG / LOKASI</th>
                            <th scope="col" class="px-5 py-3.5">NO SPK BMN</th>
                            <th scope="col" class="px-5 py-3.5">STATUS</th>
                            <th scope="col" class="px-5 py-3.5 text-right">AKSI</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200 dark:divide-neutral-700">
                        <template x-for="item in paginatedRecords" :key="item.id">
                            <tr
                                class="hover:bg-neutral-50/80 dark:hover:bg-neutral-700/30 transition-colors align-top">
                                <!-- ID Laporan -->
                                <td class="px-5 py-4 whitespace-nowrap font-mono font-bold text-xs text-neutral-900 dark:text-neutral-100"
                                    x-text="item.id"></td>

                                <!-- Tanggal -->
                                <td class="px-5 py-4 whitespace-nowrap text-xs text-neutral-600 dark:text-neutral-400"
                                    x-text="item.tanggal"></td>

                                <!-- Judul Laporan Kerusakan -->
                                <td class="px-5 py-4 min-w-50">
                                    <div class="font-bold text-neutral-900 dark:text-neutral-100 text-xs"
                                        x-text="item.judul"></div>
                                    <div class="text-[11px] text-neutral-400 mt-0.5"
                                        x-text="'Kategori: ' + item.kategori"></div>
                                </td>

                                <!-- Gedung / Lokasi -->
                                <td class="px-5 py-4 whitespace-nowrap text-xs">
                                    <div class="font-bold text-neutral-800 dark:text-neutral-200"
                                        x-text="item.gedung"></div>
                                    <div class="text-[11px] text-neutral-400" x-text="'(' + item.lokasiDetail + ')'">
                                    </div>
                                </td>

                                <!-- No SPK BMN -->
                                <td class="px-5 py-4 whitespace-nowrap text-xs">
                                    <template x-if="item.noSpk">
                                        <div>
                                            <div class="font-mono font-bold text-indigo-600 dark:text-indigo-400"
                                                x-text="item.noSpk"></div>
                                            <div class="text-[10px] text-neutral-400" x-text="'Tgl: ' + item.tglSpk">
                                            </div>
                                        </div>
                                    </template>
                                    <template x-if="!item.noSpk">
                                        <span class="text-neutral-400 italic text-[11px]">- Belum ada SPK -</span>
                                    </template>
                                </td>

                                <!-- Status -->
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <span
                                        class="inline-flex items-center gap-1 text-xs font-bold px-2.5 py-1 rounded-md"
                                        :class="{
                                            'bg-yellow-50 text-yellow-700 dark:bg-yellow-950/40 dark:text-yellow-400': item.status === 'Menunggu',
                                            'bg-purple-50 text-purple-700 dark:bg-purple-950/40 dark:text-purple-400': item.status === 'In Progress',
                                            'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/40 dark:text-emerald-400': item.status === 'Completed',
                                            'bg-red-50 text-red-700 dark:bg-red-950/40 dark:text-red-400': item.status === 'Ditolak'
                                        }">
                                        <span class="h-1.5 w-1.5 rounded-full"
                                            :class="{
                                                'bg-yellow-600': item.status === 'Menunggu',
                                                'bg-purple-600': item.status === 'In Progress',
                                                'bg-emerald-600': item.status === 'Completed',
                                                'bg-red-600': item.status === 'Ditolak'
                                            }"></span>
                                        <span x-text="getStatusLabel(item.status)"></span>
                                    </span>
                                </td>

                                <!-- Aksi -->
                                <td class="px-5 py-4 text-right whitespace-nowrap">
                                    <template x-if="item.noSpk">
                                        <button type="button" @click="printSingleSPK(item)"
                                            class="text-xs font-bold text-indigo-600 hover:text-indigo-800 dark:text-indigo-400 hover:underline">
                                            [🖨️ Cetak SPK]
                                        </button>
                                    </template>
                                    <template x-if="!item.noSpk">
                                        <span class="text-neutral-400 text-xs">-</span>
                                    </template>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <!-- FOOTER PAGINASI -->
            <div
                class="flex flex-col sm:flex-row items-center justify-between gap-4 mt-6 pt-4 border-t border-neutral-100 dark:border-neutral-700 text-xs text-neutral-500 dark:text-neutral-400">
                <div>
                    Showing <span class="font-bold text-neutral-800 dark:text-neutral-200"
                        x-text="paginatedRecords.length"></span> of
                    <span class="font-bold text-neutral-800 dark:text-neutral-200"
                        x-text="filteredRecords.length"></span> Filtered Records
                </div>

                <div class="inline-flex gap-1.5">
                    <button @click="currentPage--" :disabled="currentPage === 1"
                        class="rounded-lg border border-neutral-200 bg-white px-3 py-1.5 font-semibold text-neutral-700 hover:bg-neutral-50 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300 disabled:opacity-40">&lt;
                        Prev</button>
                    <span class="px-2 py-1.5 font-bold text-neutral-800 dark:text-neutral-200"
                        x-text="currentPage"></span>
                    <button @click="currentPage++" :disabled="currentPage >= maxPage"
                        class="rounded-lg border border-neutral-200 bg-white px-3 py-1.5 font-semibold text-neutral-700 hover:bg-neutral-50 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300 disabled:opacity-40">Next
                        &gt;</button>
                </div>
            </div>
        </div>

        <!-- ================= 6. MODAL PRATINJAU CETAK SPK BMN ================= -->
        <div x-show="showSpkModal" x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" style="display: none;">
            <div @click.away="showSpkModal = false"
                class="w-full max-w-2xl rounded-2xl border border-neutral-200 bg-white p-6 shadow-2xl dark:border-neutral-700 dark:bg-neutral-800 space-y-4">

                <div
                    class="flex items-center justify-between border-b border-neutral-100 pb-3 dark:border-neutral-700">
                    <h3 class="text-base font-bold text-neutral-900 dark:text-neutral-100 flex items-center gap-2">
                        📄 SURAT PERINTAH KERJA (SPK) PERBAIKAN BMN
                    </h3>
                    <button type="button" @click="showSpkModal = false"
                        class="rounded-lg p-1.5 text-neutral-400 hover:bg-neutral-100 dark:hover:bg-neutral-700">✕</button>
                </div>

                <template x-if="selectedSpk">
                    <div
                        class="space-y-3 text-xs text-neutral-800 dark:text-neutral-200 border border-neutral-200 p-4 rounded-xl dark:border-neutral-700 bg-neutral-50 dark:bg-neutral-900">
                        <div
                            class="text-center font-bold text-sm border-b pb-2 border-neutral-200 dark:border-neutral-700">
                            UNIVERSITAS TANJUNGPURA - SUBBAGIAN BMN & SARPRAS
                            <div class="text-[11px] font-mono font-normal text-indigo-600 dark:text-indigo-400 mt-1"
                                x-text="'NO SPK: ' + selectedSpk.noSpk"></div>
                        </div>

                        <div class="grid grid-cols-2 gap-2 pt-2">
                            <div><span class="text-neutral-400">ID Laporan:</span> <strong
                                    x-text="selectedSpk.id"></strong></div>
                            <div><span class="text-neutral-400">Tanggal SPK:</span> <strong
                                    x-text="selectedSpk.tglSpk"></strong></div>
                            <div><span class="text-neutral-400">Lokasi Gedung:</span> <span
                                    x-text="selectedSpk.gedung"></span></div>
                            <div><span class="text-neutral-400">Detail Ruang:</span> <span
                                    x-text="selectedSpk.lokasiDetail"></span></div>
                        </div>

                        <div class="pt-2 border-t border-neutral-200 dark:border-neutral-700">
                            <span class="text-neutral-400 block font-semibold">Uraian Pekerjaan Kerusakan:</span>
                            <div class="font-bold text-neutral-900 dark:text-neutral-100 mt-1"
                                x-text="selectedSpk.judul"></div>
                            <div class="text-neutral-500 italic mt-0.5" x-text="'Kategori: ' + selectedSpk.kategori">
                            </div>
                        </div>

                        <div
                            class="pt-2 border-t border-neutral-200 dark:border-neutral-700 flex justify-between items-center text-[11px]">
                            <div>Status Pekerjaan: <strong class="text-indigo-600"
                                    x-text="selectedSpk.status"></strong></div>
                            <div class="text-neutral-400">Tanda Tangan Petugas BMN: [TERVERIFIKASI SISTEM]</div>
                        </div>
                    </div>
                </template>

                <div
                    class="flex items-center justify-end gap-2 border-t border-neutral-100 pt-4 dark:border-neutral-700">
                    <button type="button" @click="showSpkModal = false"
                        class="rounded-lg bg-neutral-100 px-4 py-2 text-xs font-bold text-neutral-600 hover:bg-neutral-200 dark:bg-neutral-700 dark:text-neutral-300">BATAL</button>
                    <button type="button" @click="executePrintWindow()"
                        class="rounded-lg bg-indigo-600 px-4 py-2 text-xs font-bold text-white hover:bg-indigo-500 shadow-sm">🖨️
                        CETAK DOKUMEN SPK</button>
                </div>
            </div>
        </div>
    </div>

    <!-- ================= LOGIKA ALPINE.JS REKAPITULASI ================= -->
    <script>
        window.recapManager = function() {
            return {
                searchQuery: '',
                perPage: 5,
                currentPage: 1,

                showSpkModal: false,
                selectedSpk: null,

                filter: {
                    startDate: '',
                    endDate: '',
                    scope: 'Semua',
                    category: 'Semua',
                    status: 'Semua'
                },

                // DATA AUDIT SAMPLING BMN
                // DATA AUDIT SAMPLING BMN (Sinkronisasi Database)
                records: @json($reports ?? []).map(r => {
                    let st = r.status;
                    if (st === 'Perbaikan') st = 'In Progress';
                    else if (st === 'Selesai') st = 'Completed';
                    else if (st === 'Voting' || st === 'Menunggu') st = 'Menunggu';

                    return {
                        id: '#LAP-' + r.id,
                        tanggal: r.tanggal,
                        judul: r.judul,
                        kategori: r.kategori + (r.detailKategori ? ' / ' + r.detailKategori : ''),
                        gedung: r.statusGeofence,
                        lokasiDetail: r.lokasiFisik,
                        scope: r.statusGeofence,
                        noSpk: r.nomorSPK,
                        tglSpk: r.nomorSPK ? r.tglSpk : null, // hanya set tgl SPK jika nomor ada
                        status: st,
                        raw: r
                    };
                }),

                getStatusLabel(st) {
                    const map = {
                        'In Progress': 'In Progress (Diperbaiki)',
                        'Completed': 'Completed (Selesai)',
                        'Ditolak': 'Ditolak',
                        'Menunggu': 'Menunggu / Voting'
                    };
                    return map[st] || st;
                },

                get filteredRecords() {
                    const q = this.searchQuery.toLowerCase().trim();
                    return this.records.filter(r => {
                        const matchScope = this.filter.scope === 'Semua' || r.scope === this.filter.scope;
                        const matchCategory = this.filter.category === 'Semua' || (r.kategori && r.kategori.includes(this.filter.category));
                        const matchStatus = this.filter.status === 'Semua' || r.status === this.filter.status;
                        
                        // Date filter
                        let matchDate = true;
                        if (this.filter.startDate && this.filter.endDate) {
                            // r.tanggal format: d/m/Y. Convert to Date.
                            const parts = r.tanggal.split('/');
                            if (parts.length === 3) {
                                const reportDate = new Date(`${parts[2]}-${parts[1]}-${parts[0]}`);
                                const start = new Date(this.filter.startDate);
                                const end = new Date(this.filter.endDate);
                                // Set time to midnight for accurate comparison
                                reportDate.setHours(0,0,0,0); start.setHours(0,0,0,0); end.setHours(0,0,0,0);
                                matchDate = reportDate >= start && reportDate <= end;
                            }
                        }

                        const matchQ = !q || r.id.toLowerCase().includes(q) ||
                            r.judul.toLowerCase().includes(q) ||
                            (r.gedung && r.gedung.toLowerCase().includes(q)) ||
                            (r.noSpk && r.noSpk.toLowerCase().includes(q));

                        return matchScope && matchCategory && matchStatus && matchDate && matchQ;
                    });
                },

                get paginatedRecords() {
                    const start = (this.currentPage - 1) * this.perPage;
                    return this.filteredRecords.slice(start, start + this.perPage);
                },

                get maxPage() {
                    return Math.ceil(this.filteredRecords.length / this.perPage) || 1;
                },

                get summary() {
                    const total = this.filteredRecords.length;
                    const completed = this.filteredRecords.filter(r => r.status === 'Completed').length;
                    const inProgress = this.filteredRecords.filter(r => r.status === 'In Progress').length;
                    const rejected = this.filteredRecords.filter(r => r.status === 'Ditolak').length;
                    const totalSpk = this.filteredRecords.filter(r => r.noSpk !== null).length;

                    return {
                        total,
                        completed,
                        inProgress,
                        rejected,
                        totalSpk
                    };
                },

                applyFilter() {
                    this.currentPage = 1;
                },

                resetFilter() {
                    this.filter = {
                        startDate: '',
                        endDate: '',
                        scope: 'Semua',
                        category: 'Semua',
                        status: 'Semua'
                    };
                    this.searchQuery = '';
                    this.currentPage = 1;
                },

                exportPDF() {
                    window.print();
                },

                exportExcel() {
                    const headers = ['ID Laporan', 'Tanggal', 'Judul', 'Kategori', 'Wilayah/Gedung', 'Lokasi Detail', 'No SPK', 'Tanggal SPK', 'Status'];
                    const escapeCsv = (val) => `"${String(val ?? '').replace(/"/g, '""')}"`;
                    const rows = this.filteredRecords.map(r => [
                        r.id,
                        r.tanggal,
                        r.judul,
                        r.kategori,
                        r.gedung,
                        r.lokasiDetail,
                        r.noSpk || '-',
                        r.tglSpk || '-',
                        this.getStatusLabel(r.status)
                    ].map(escapeCsv).join(','));

                    const csvContent = '\uFEFF' + [headers.map(escapeCsv).join(','), ...rows].join('\r\n');
                    const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
                    const url = URL.createObjectURL(blob);
                    const link = document.createElement('a');
                    link.href = url;
                    link.setAttribute('download', `rekapitulasi-bmn-${new Date().toISOString().slice(0, 10)}.csv`);
                    document.body.appendChild(link);
                    link.click();
                    document.body.removeChild(link);
                    URL.revokeObjectURL(url);
                },

                printAllSPK() {
                    window.print();
                },

                printSingleSPK(item) {
                    this.selectedSpk = item;
                    this.showSpkModal = true;
                },

                executePrintWindow() {
                    window.print();
                }
            };
        };
    </script>
</x-layouts::app>
