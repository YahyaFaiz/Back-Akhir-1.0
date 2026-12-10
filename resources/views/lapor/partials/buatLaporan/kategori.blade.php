<!-- KATEGORI & SUBKATEGORI KERUSAKAN (muncul otomatis setelah klik Gunakan Foto) -->
<div class="space-y-4 sm:space-y-5 rounded-xl border-2 border-neutral-400 bg-neutral-50/70 p-3.5 sm:p-5 shadow-[3px_3px_0_#9ca3af]"
    x-show="categoryOpen" x-transition.opacity.duration.300ms>

    <!-- 1. PILIH KELOMPOK AREA / FASILITAS (5 TAB GROUP) -->
    <div class="space-y-2 sm:space-y-2.5">
        <div class="flex items-center justify-between gap-2">
            <label class="text-xs sm:text-sm font-extrabold uppercase tracking-wide text-black flex items-center gap-2">
                <span class="inline-flex h-5 w-5 items-center justify-center rounded-sm border border-neutral-900 bg-black text-[11px] font-black text-white shrink-0">1</span>
                <span>Area Fasilitas <span class="text-red-500">*</span></span>
            </label>
        </div>

        <!-- Grid Ringkas Area Fasilitas (Mobile & Desktop) -->
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
            <template x-for="(grp, idx) in groupTabs" :key="'grp-' + grp.key">
                <button type="button"
                    @click="selectGroup(grp.key)"
                    :class="[
                        categoryGroup === grp.key
                            ? 'border-2 border-neutral-900 bg-neutral-900 text-white shadow-[2px_2px_0_#9ca3af]'
                            : 'border-2 border-neutral-400 bg-white text-neutral-800 hover:border-neutral-900 active:bg-neutral-100',
                        idx === 4 ? 'col-span-2 sm:col-span-1' : ''
                    ]"
                    class="flex items-center justify-between gap-1.5 rounded-md px-2.5 py-2.5 text-left transition-all min-h-[42px] cursor-pointer">
                    <div class="flex items-center gap-1.5 min-w-0">
                        <span class="text-sm shrink-0 leading-none" x-text="grp.mobileIcon || grp.icon || ''"></span>
                        <span class="text-xs font-extrabold leading-tight truncate" x-text="grp.shortLabel || grp.label"></span>
                    </div>
                    <span x-show="categoryGroup === grp.key"
                        class="inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-xs bg-amber-400 text-neutral-900 border border-neutral-900 text-[10px] font-black leading-none">
                        ✓
                    </span>
                </button>
            </template>
        </div>
    </div>

    <!-- 2. KATEGORI KERUSAKAN -->
    <div class="space-y-2 sm:space-y-2.5 pt-3 border-t border-dashed border-neutral-300">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <label class="text-xs sm:text-sm font-extrabold uppercase tracking-wide text-black flex items-center gap-2" for="categorySelect">
                <span class="inline-flex h-5 w-5 items-center justify-center rounded-sm border border-neutral-900 bg-black text-[11px] font-black text-white shrink-0">2</span>
                <span>Kategori Kerusakan <span class="text-red-500">*</span></span>
            </label>
            <div class="flex items-center gap-1.5">
                <!-- Tombol Info (i) Cakupan (Opsional, Mobile & Desktop) -->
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
        </div>

        <!-- Dropdown Kategori -->
        <div class="relative">
            <select id="categorySelect"
                x-model="category"
                @change="onCategoryChange($event.target.value)"
                :class="fieldErrors.category ? 'border-red-600 bg-red-50/40' : 'border-neutral-400 bg-white'"
                class="w-full appearance-none rounded-lg border-2 px-3.5 sm:px-4 py-2.5 sm:py-3 pr-10 text-sm font-semibold text-black focus:border-neutral-900 focus:outline-none transition-all cursor-pointer">
                <option value="" disabled selected>-- Pilih Kategori Kerusakan --</option>
                <template x-for="opt in (categories[categoryGroup] || [])" :key="opt.value">
                    <option :value="opt.value"
                        x-text="(opt.icon ? opt.icon + ' ' : '') + opt.label"
                        :selected="String(category) === String(opt.value)"></option>
                </template>
            </select>
            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3.5 text-neutral-600">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                </svg>
            </div>
        </div>

        <!-- Pesan Error Inline Kategori -->
        <div x-show="fieldErrors.category" x-transition x-cloak
            class="border-2 border-red-600 bg-red-50 text-red-700 text-xs font-bold p-3 rounded-md shadow-[2px_2px_0_#171717] flex items-center gap-2">
            <span class="inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-sm bg-red-600 text-white font-black text-[10px]">!</span>
            <span x-text="fieldErrors.category"></span>
        </div>

        <!-- Keterangan / Hint Singkat Kategori (Tampil saat tombol (i) dibuka) -->
        <div x-show="categoryHint && showCategoryHint" x-transition x-cloak
            class="text-xs text-neutral-700 bg-white border-2 border-neutral-300 rounded-md px-3 py-2 leading-relaxed">
            <span class="font-bold text-black">Cakupan:</span>
            <span x-text="categoryHint"></span>
        </div>

        <!-- Input manual jika kategori mengizinkan -->
        <div x-show="categoryAllowManual" x-transition class="space-y-1.5">
            <label class="block text-xs font-extrabold uppercase tracking-wider text-neutral-700">
                Detail Kategori Lainnya <span class="text-red-500">*</span>
            </label>
            <input type="text" x-model="categoryOther" @input="fieldErrors.categoryOther = ''; resetDuplicateConfirmationIfChanged()" placeholder="Tulis detail kategori kerusakan…"
                :class="fieldErrors.categoryOther ? 'border-red-600 bg-red-50/40' : 'border-neutral-400 bg-white'"
                class="w-full rounded-lg border-2 px-4 py-2.5 text-sm font-medium text-black focus:border-neutral-900 focus:outline-none transition-all">
            <div x-show="fieldErrors.categoryOther" x-transition x-cloak
                class="border-2 border-red-600 bg-red-50 text-red-700 text-xs font-bold p-3 rounded-md shadow-[2px_2px_0_#171717] flex items-center gap-2">
                <span class="inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-sm bg-red-600 text-white font-black text-[10px]">!</span>
                <span x-text="fieldErrors.categoryOther"></span>
            </div>
        </div>
    </div>

    <!-- 3. SUBKATEGORI KERUSAKAN (tampil setelah kategori dipilih) -->
    <div class="space-y-2 sm:space-y-2.5 pt-3 border-t border-dashed border-neutral-300"
        x-show="category && Array.isArray(subs[category]) && (subs[category] || []).length"
        x-transition>
        <div class="flex flex-wrap items-center justify-between gap-2">
            <label class="text-xs sm:text-sm font-extrabold uppercase tracking-wide text-black flex items-center gap-2" for="subcategorySelect">
                <span class="inline-flex h-5 w-5 items-center justify-center rounded-sm border border-neutral-900 bg-black text-[11px] font-black text-white shrink-0">3</span>
                <span>Subkategori / Objek <span class="text-red-500">*</span></span>
            </label>
            <!-- Tombol Info (i) Contoh Kerusakan (Opsional, Mobile & Desktop) -->
            <button type="button"
                x-show="subcategoryPetunjuk"
                x-cloak
                @click="showSubHint = !showSubHint"
                :aria-expanded="showSubHint.toString()"
                class="inline-flex items-center gap-1 rounded-sm border-2 border-neutral-900 bg-amber-100 px-2 py-0.5 text-[10px] font-black uppercase tracking-wider text-neutral-900 shadow-[1px_1px_0_#171717] cursor-pointer">
                <span class="inline-flex h-3.5 w-3.5 items-center justify-center rounded-full bg-neutral-900 text-white text-[9px] font-black">i</span>
                <span x-text="showSubHint ? 'Tutup Contoh' : 'Contoh'"></span>
            </button>
        </div>

        <!-- Dropdown Subkategori -->
        <div class="relative">
            <select id="subcategorySelect"
                x-model="subcategory"
                @change="onSubcategoryChange($event.target.value)"
                :class="fieldErrors.subcategory ? 'border-red-600 bg-red-50/40' : 'border-neutral-400 bg-white'"
                class="w-full appearance-none rounded-lg border-2 px-3.5 sm:px-4 py-2.5 sm:py-3 pr-10 text-sm font-semibold text-black focus:border-neutral-900 focus:outline-none transition-all cursor-pointer">
                <option value="" disabled selected>-- Pilih Subkategori / Objek yang Rusak --</option>
                <template x-for="opt in (subs[category] || [])" :key="opt.value">
                    <option :value="opt.value" x-text="opt.label" :selected="String(subcategory) === String(opt.value)"></option>
                </template>
            </select>
            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3.5 text-neutral-600">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                </svg>
            </div>
        </div>

        <!-- Pesan Error Inline Subkategori -->
        <div x-show="fieldErrors.subcategory" x-transition x-cloak
            class="border-2 border-red-600 bg-red-50 text-red-700 text-xs font-bold p-3 rounded-md shadow-[2px_2px_0_#171717] flex items-center gap-2">
            <span class="inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-sm bg-red-600 text-white font-black text-[10px]">!</span>
            <span x-text="fieldErrors.subcategory"></span>
        </div>

        <!-- Petunjuk atau contoh kerusakan (Tampil saat tombol Contoh dibuka) -->
        <div x-show="subcategoryPetunjuk && showSubHint" x-transition.opacity x-cloak
            class="flex rounded-lg border-2 border-neutral-900 bg-amber-50/80 p-3 sm:p-3.5 text-xs text-neutral-800 shadow-[2px_2px_0_#171717] items-start gap-2.5">
            <div class="w-5 h-5 rounded-sm border border-neutral-900 bg-black text-white flex items-center justify-center shrink-0 mt-0.5 font-black text-[11px]">
                i
            </div>
            <div class="space-y-0.5">
                <span class="font-extrabold uppercase tracking-wider text-black block text-[11px]">Petunjuk / Contoh Kerusakan:</span>
                <span class="text-neutral-700 font-medium leading-relaxed block" x-text="subcategoryPetunjuk"></span>
            </div>
        </div>

        <!-- Input manual jika subkategori 'Lainnya (Sebutkan)' atau flag allowManual -->
        <div x-show="subAllowManual" x-transition class="space-y-1.5 pt-1">
            <label class="block text-xs font-extrabold uppercase tracking-wider text-neutral-800">
                Sebutkan Objek / Detail Subkategori <span class="text-red-500">*</span>
            </label>
            <input type="text" x-model="subcategoryOther" @input="fieldErrors.subcategoryOther = ''; resetDuplicateConfirmationIfChanged()"
                placeholder="Contoh: Kipas angin dinding kelas mati, keran koridor patah..."
                :class="fieldErrors.subcategoryOther ? 'border-red-600 bg-red-50/40' : 'border-neutral-400 bg-white'"
                class="w-full rounded-lg border-2 px-4 py-2.5 text-sm font-medium text-black focus:border-neutral-900 focus:outline-none transition-all">
            <div x-show="fieldErrors.subcategoryOther" x-transition x-cloak
                class="border-2 border-red-600 bg-red-50 text-red-700 text-xs font-bold p-3 rounded-md shadow-[2px_2px_0_#171717] flex items-center gap-2">
                <span class="inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-sm bg-red-600 text-white font-black text-[10px]">!</span>
                <span x-text="fieldErrors.subcategoryOther"></span>
            </div>
        </div>
    </div>

    <!-- 4. TINGKAT DAMPAK KERUSAKAN -->
    <div class="space-y-2.5 sm:space-y-3 pt-3.5 sm:pt-4 border-t-2 border-dashed border-neutral-300" id="section-severity">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <label class="text-xs sm:text-sm font-extrabold uppercase tracking-wide text-black flex items-center gap-2">
                <span class="inline-flex h-5 w-5 items-center justify-center rounded-sm border border-neutral-900 bg-black text-[11px] font-black text-white shrink-0">4</span>
                <span>Tingkat Dampak Kerusakan <span class="text-red-500">*</span></span>
            </label>
        </div>

        <!-- Segmented Pill 3 Pilihan Sejajar + 1 Kalimat Penjelasan Aktif (Mobile & Desktop) -->
        <div class="space-y-2" role="radiogroup" aria-label="Tingkat Dampak Kerusakan">
            <div class="grid grid-cols-3 gap-1.5 p-1 rounded-lg border-2 border-neutral-900 bg-white shadow-[3px_3px_0_#9ca3af]">
                <button type="button"
                    role="radio"
                    :aria-checked="(severityLevel === 'ringan').toString()"
                    @click="selectSeverity('ringan')"
                    :class="severityLevel === 'ringan'
                        ? 'bg-emerald-500 text-white border-2 border-neutral-900 shadow-[2px_2px_0_#171717]'
                        : 'bg-transparent text-neutral-700 border-2 border-transparent hover:bg-neutral-100'"
                    class="flex items-center justify-center gap-1 py-2 px-1.5 rounded-md text-xs font-black uppercase tracking-tight transition-all min-h-[40px] cursor-pointer">
                    <span></span>
                    <span>Ringan</span>
                </button>

                <button type="button"
                    role="radio"
                    :aria-checked="(severityLevel === 'sedang').toString()"
                    @click="selectSeverity('sedang')"
                    :class="severityLevel === 'sedang'
                        ? 'bg-amber-400 text-neutral-900 border-2 border-neutral-900 shadow-[2px_2px_0_#171717]'
                        : 'bg-transparent text-neutral-700 border-2 border-transparent hover:bg-neutral-100'"
                    class="flex items-center justify-center gap-1 py-2 px-1.5 rounded-md text-xs font-black uppercase tracking-tight transition-all min-h-[40px] cursor-pointer">
                    <span></span>
                    <span>Sedang</span>
                </button>

                <button type="button"
                    role="radio"
                    :aria-checked="(severityLevel === 'darurat').toString()"
                    @click="selectSeverity('darurat')"
                    :class="severityLevel === 'darurat'
                        ? 'bg-red-600 text-white border-2 border-neutral-900 shadow-[2px_2px_0_#171717]'
                        : 'bg-transparent text-neutral-700 border-2 border-transparent hover:bg-neutral-100'"
                    class="flex items-center justify-center gap-1 py-2 px-1.5 rounded-md text-xs font-black uppercase tracking-tight transition-all min-h-[40px] cursor-pointer">
                    <span></span>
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
                    <p x-show="severityLevel === 'sedang'"><strong>Contoh Sedang:</strong> AC/proyektor mati, kursi patah, keran macet, pintu tak bisa dikunci.</p>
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

    <!-- Safety reset -->
    <div x-effect="if(!Array.isArray(subs[category])) { subcategory=''; subcategoryName=''; subcategoryPetunjuk=''; subcategoryOther=''; subAllowManual=false; }">
    </div>
</div>
