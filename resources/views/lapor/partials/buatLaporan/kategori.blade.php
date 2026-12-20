<!-- KATEGORI UTAMA & CHIP OBJEK KERUSAKAN (dinamis dari database, muncul setelah foto diambil) -->
<div class="space-y-4 sm:space-y-5 rounded-md border-2 border-neutral-400 bg-neutral-50/70 p-3.5 sm:p-5 shadow-[3px_3px_0_#9ca3af]"
    x-show="categoryOpen" x-transition.opacity.duration.300ms>

    <!-- 1. PILIH KATEGORI UTAMA -->
    <div class="space-y-2.5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <label class="text-xs sm:text-sm font-extrabold uppercase tracking-wide text-black flex items-center gap-2">
                <span class="inline-flex h-5 w-5 items-center justify-center rounded-sm border border-neutral-900 bg-black text-[11px] font-black text-white shrink-0">1</span>
                <span>Kategori Kerusakan <span class="text-red-500">*</span></span>
            </label>

            <button type="button"
                x-show="categoryHint"
                x-cloak
                @click="showCategoryHint = !showCategoryHint"
                :aria-expanded="showCategoryHint.toString()"
                class="inline-flex items-center gap-1 rounded-sm border-2 border-neutral-900 bg-white px-2 py-0.5 text-[10px] font-black uppercase tracking-wider text-neutral-900 shadow-[1px_1px_0_#171717] cursor-pointer">
                <span class="inline-flex h-3.5 w-3.5 items-center justify-center rounded-full bg-neutral-900 text-white text-[9px] font-black">i</span>
                <span x-text="showCategoryHint ? 'Tutup Info' : 'Cakupan'"></span>
            </button>
        </div>

        <!-- Grid Pilihan Kategori Utama (Dinamis dari Database) -->
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 sm:gap-2.5" role="radiogroup" aria-label="Kategori Kerusakan">
            <template x-for="cat in categoryList" :key="'main-cat-' + cat.id">
                <button type="button"
                    role="radio"
                    :aria-checked="(String(category) === String(cat.id)).toString()"
                    @click="selectCategory(cat)"
                    :class="String(category) === String(cat.id)
                        ? 'border-2 border-neutral-900 bg-neutral-900 text-white shadow-[3px_3px_0_#9ca3af]'
                        : (fieldErrors.category
                            ? 'border-2 border-red-500 bg-red-50/40 text-neutral-900 hover:border-neutral-900'
                            : 'border-2 border-neutral-400 bg-white text-neutral-900 shadow-[2px_2px_0_#d4d4d8] hover:border-neutral-900 hover:translate-x-[1px] hover:translate-y-[1px] active:bg-neutral-100')"
                    class="flex items-center justify-between gap-2 rounded-md px-3 py-2.5 text-left transition-all min-h-[48px] cursor-pointer">
                    <div class="flex items-center gap-2 min-w-0">
                        <span x-show="cat.icon" class="text-base shrink-0 leading-none" x-text="cat.icon"></span>
                        <span class="text-xs font-extrabold leading-snug line-clamp-2" x-text="cat.name"></span>
                    </div>
                    <span x-show="String(category) === String(cat.id)"
                        class="inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-xs bg-amber-400 text-neutral-900 border border-neutral-900 text-[10px] font-black leading-none">
                        ✓
                    </span>
                </button>
            </template>
        </div>

        <!-- State Kosong Bila Belum Ada Kategori Aktif di Database -->
        <template x-if="!categoriesLoading && categoryList.length === 0">
            <div class="rounded-md border-2 border-dashed border-neutral-400 bg-white p-3 text-xs font-bold text-neutral-600 text-center">
                Daftar kategori kerusakan belum tersedia. Silakan muat ulang halaman.
            </div>
        </template>

        <!-- Keterangan Cakupan Kategori (Tampil saat tombol (i) dibuka) -->
        <div x-show="categoryHint && showCategoryHint" x-transition x-cloak
            class="text-xs text-neutral-700 bg-white border-2 border-neutral-300 rounded-md px-3 py-2 leading-relaxed">
            <span class="font-bold text-black">Cakupan:</span>
            <span x-text="categoryHint"></span>
        </div>

        <!-- Pesan Error Inline Kategori -->
        <div x-show="fieldErrors.category" x-transition x-cloak
            class="border-2 border-red-600 bg-red-50 text-red-700 text-xs font-bold p-3 rounded-md shadow-[2px_2px_0_#171717] flex items-center gap-2">
            <span class="inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-sm bg-red-600 text-white font-black text-[10px]">!</span>
            <span x-text="fieldErrors.category"></span>
        </div>
    </div>

    <!-- 2. PILIH OBJEK YANG RUSAK (CHIP OBJEK — PILIHAN TUNGGAL) -->
    <div class="space-y-2.5 pt-3.5 border-t-2 border-dashed border-neutral-300"
        x-show="Boolean(category)"
        x-transition>
        <div class="flex flex-wrap items-center justify-between gap-2">
            <label class="text-xs sm:text-sm font-extrabold uppercase tracking-wide text-black flex items-center gap-2">
                <span class="inline-flex h-5 w-5 items-center justify-center rounded-sm border border-neutral-900 bg-black text-[11px] font-black text-white shrink-0">2</span>
                <span>Pilih Objek Kerusakan <span class="text-red-500">*</span></span>
            </label>
            <span class="text-[10px] font-bold uppercase tracking-wider text-neutral-500">
                Pilih 1 Objek
            </span>
        </div>

        <!-- Daftar Chip Objek Sesuai Kategori Terpilih -->
        <div class="flex flex-wrap gap-2" role="radiogroup" aria-label="Pilih Objek Kerusakan">
            <template x-for="obj in currentCategoryObjects" :key="`chip-${category}-${obj.id}-${obj.name}`">
                <button type="button"
                    role="radio"
                    :aria-checked="(subcategoryName === obj.name).toString()"
                    @click="selectObjectChip(obj)"
                    :class="subcategoryName === obj.name
                        ? 'border-2 border-neutral-900 bg-amber-300 text-neutral-900 font-black shadow-[2px_2px_0_#171717]'
                        : (fieldErrors.subcategory
                            ? 'border-2 border-red-500 bg-red-50/40 text-neutral-900 font-bold hover:border-neutral-900'
                            : 'border-2 border-neutral-400 bg-white text-neutral-800 font-bold shadow-[2px_2px_0_#d4d4d8] hover:border-neutral-900 hover:bg-neutral-100')"
                    class="inline-flex items-center gap-1.5 rounded-sm px-3.5 py-2 min-h-[40px] text-xs sm:text-sm transition-all cursor-pointer">
                    <span x-show="subcategoryName === obj.name"
                        class="inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-xs bg-neutral-900 text-amber-300 text-[10px] font-black leading-none">
                        ✓
                    </span>
                    <span x-text="obj.name"></span>
                </button>
            </template>
        </div>

        <template x-if="category && currentCategoryObjects.length === 0">
            <div class="rounded-md border-2 border-amber-500 bg-amber-50 p-2.5 text-xs font-bold text-amber-900">
                Belum ada objek aktif pada kategori ini. Silakan pilih kategori lain.
            </div>
        </template>

        <!-- Pesan Error Inline Chip Objek -->
        <div x-show="fieldErrors.subcategory" x-transition x-cloak
            class="border-2 border-red-600 bg-red-50 text-red-700 text-xs font-bold p-3 rounded-md shadow-[2px_2px_0_#171717] flex items-center gap-2">
            <span class="inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-sm bg-red-600 text-white font-black text-[10px]">!</span>
            <span x-text="fieldErrors.subcategory"></span>
        </div>
    </div>

    <!-- 3. TINGKAT DAMPAK KERUSAKAN -->
    <div class="space-y-2.5 sm:space-y-3 pt-3.5 sm:pt-4 border-t-2 border-dashed border-neutral-300" id="section-severity">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <label class="text-xs sm:text-sm font-extrabold uppercase tracking-wide text-black flex items-center gap-2">
                <span class="inline-flex h-5 w-5 items-center justify-center rounded-sm border border-neutral-900 bg-black text-[11px] font-black text-white shrink-0">3</span>
                <span>Tingkat Dampak Kerusakan <span class="text-red-500">*</span></span>
            </label>
        </div>

        <!-- Segmented Pill 3 Pilihan Sejajar + 1 Kalimat Penjelasan Aktif (Mobile & Desktop) -->
        <div class="space-y-2" role="radiogroup" aria-label="Tingkat Dampak Kerusakan">
            <div class="grid grid-cols-3 gap-1.5 p-1 rounded-md border-2 border-neutral-900 bg-white shadow-[3px_3px_0_#9ca3af]">
                <button type="button"
                    role="radio"
                    :aria-checked="(severityLevel === 'ringan').toString()"
                    @click="selectSeverity('ringan')"
                    :class="severityLevel === 'ringan'
                        ? 'bg-emerald-500 text-white border-2 border-neutral-900 shadow-[2px_2px_0_#171717]'
                        : 'bg-transparent text-neutral-700 border-2 border-transparent hover:bg-neutral-100'"
                    class="flex items-center justify-center gap-1 py-2 px-1.5 rounded-sm text-xs font-black uppercase tracking-tight transition-all min-h-[40px] cursor-pointer">
                    <span>Ringan</span>
                </button>

                <button type="button"
                    role="radio"
                    :aria-checked="(severityLevel === 'sedang').toString()"
                    @click="selectSeverity('sedang')"
                    :class="severityLevel === 'sedang'
                        ? 'bg-amber-400 text-neutral-900 border-2 border-neutral-900 shadow-[2px_2px_0_#171717]'
                        : 'bg-transparent text-neutral-700 border-2 border-transparent hover:bg-neutral-100'"
                    class="flex items-center justify-center gap-1 py-2 px-1.5 rounded-sm text-xs font-black uppercase tracking-tight transition-all min-h-[40px] cursor-pointer">
                    <span>Sedang</span>
                </button>

                <button type="button"
                    role="radio"
                    :aria-checked="(severityLevel === 'darurat').toString()"
                    @click="selectSeverity('darurat')"
                    :class="severityLevel === 'darurat'
                        ? 'bg-red-600 text-white border-2 border-neutral-900 shadow-[2px_2px_0_#171717]'
                        : 'bg-transparent text-neutral-700 border-2 border-transparent hover:bg-neutral-100'"
                    class="flex items-center justify-center gap-1 py-2 px-1.5 rounded-sm text-xs font-black uppercase tracking-tight transition-all min-h-[40px] cursor-pointer">
                    <span>Darurat</span>
                </button>
            </div>

            <!-- Satu kalimat penjelasan dinamis sesuai pilihan aktif + tombol (i) opsional -->
            <div class="rounded-md border-2 px-3 py-2 text-xs transition-colors"
                :class="{
                    'border-emerald-500 bg-emerald-50/90 text-emerald-950': severityLevel === 'ringan',
                    'border-amber-500 bg-amber-50/90 text-amber-950': severityLevel === 'sedang',
                    'border-red-600 bg-red-50/90 text-red-950': severityLevel === 'darurat'
                }">
                <div class="flex items-start justify-between gap-2">
                    <p class="font-bold leading-snug"
                        x-text="severityLevel === 'darurat'
                            ? 'Berpotensi membahayakan keselamatan (keputusan akhir diverifikasi Admin).'
                            : (severityLevel === 'sedang'
                                ? 'Mengganggu aktivitas atau fasilitas tidak berfungsi.'
                                : 'Kerusakan tidak terlalu mengganggu penggunaan fasilitas.')">
                    </p>
                    <button type="button"
                        @click="showSeverityInfo = !showSeverityInfo"
                        :aria-expanded="showSeverityInfo.toString()"
                        aria-label="Lihat contoh tingkat dampak"
                        class="shrink-0 inline-flex h-5 w-5 items-center justify-center rounded-full border border-neutral-900 bg-white text-[10px] font-black text-neutral-900 cursor-pointer">
                        i
                    </button>
                </div>
                <div x-show="showSeverityInfo" x-transition x-cloak class="mt-2 pt-2 border-t border-neutral-300/80 text-[11px] font-medium text-neutral-700 space-y-1">
                    <p x-show="severityLevel === 'ringan'"><strong>Contoh Ringan:</strong> Cat mengelupas, engsel berdecit, meja sedikit goyang, lampu redup.</p>
                    <p x-show="severityLevel === 'sedang'"><strong>Contoh Sedang:</strong> Perangkat mati, fasilitas patah/macet, pintu tak bisa dikunci.</p>
                    <p x-show="severityLevel === 'darurat'"><strong>Contoh Darurat:</strong> Kabel listrik terkelupas, plafon nyaris runtuh, kaca pecah tajam, kebocoran besar.</p>
                    <p class="text-[10px] text-neutral-500">* Penilaian awal pelapor akan diverifikasi kembali oleh Admin.</p>
                </div>
            </div>
        </div>

        <!-- Pesan Error Inline Tingkat Dampak -->
        <div x-show="fieldErrors.severity" x-transition x-cloak
            class="border-2 border-red-600 bg-red-50 text-red-700 text-xs font-bold p-3 rounded-md shadow-[2px_2px_0_#171717] flex items-center gap-2">
            <span class="inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-sm bg-red-600 text-white font-black text-[10px]">!</span>
            <span x-text="fieldErrors.severity"></span>
        </div>
    </div>
</div>
