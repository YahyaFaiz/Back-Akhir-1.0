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
            <span class="hidden sm:inline text-[11px] font-bold text-neutral-500">Pilih lokasi fasilitas</span>
        </div>

        <!-- MOBILE: Grid 2 Kolom Ringkas Tanpa Contoh Panjang -->
        <div class="grid grid-cols-2 gap-2 sm:hidden">
            <template x-for="(grp, idx) in groupTabs" :key="'mob-' + grp.key">
                <button type="button"
                    @click="selectGroup(grp.key)"
                    :class="[
                        categoryGroup === grp.key
                            ? 'border-2 border-neutral-900 bg-neutral-900 text-white shadow-[2px_2px_0_#9ca3af]'
                            : 'border-2 border-neutral-400 bg-white text-neutral-800 active:bg-neutral-100',
                        idx === 4 ? 'col-span-2' : ''
                    ]"
                    class="flex items-center justify-between gap-1.5 rounded-md px-2.5 py-2.5 text-left transition-all min-h-[42px]">
                    <div class="flex items-center gap-1.5 min-w-0">
                        <span class="text-sm shrink-0 leading-none" x-text="grp.mobileIcon || grp.icon || '📌'"></span>
                        <span class="text-xs font-extrabold leading-tight truncate" x-text="grp.shortLabel || grp.label"></span>
                    </div>
                    <span x-show="categoryGroup === grp.key"
                        class="inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-xs bg-amber-400 text-neutral-900 border border-neutral-900 text-[10px] font-black leading-none">
                        ✓
                    </span>
                </button>
            </template>
        </div>

        <!-- DESKTOP: Grid 5 Tab Group Lengkap Beserta Contoh -->
        <div class="hidden sm:grid sm:grid-cols-2 gap-2.5">
            <template x-for="grp in groupTabs" :key="'desk-' + grp.key">
                <button type="button"
                    @click="selectGroup(grp.key)"
                    :class="categoryGroup === grp.key
                        ? 'border-2 border-neutral-900 bg-white text-black shadow-[3px_3px_0_#171717] -translate-x-[1px] -translate-y-[1px]'
                        : 'border-2 border-neutral-400 bg-white/80 text-neutral-700 hover:border-neutral-900 hover:bg-white'"
                    class="group flex items-start justify-between gap-2.5 rounded-lg p-3 text-left transition-all">
                    <div class="flex items-start gap-2.5 min-w-0">
                        <span
                            :class="categoryGroup === grp.key ? 'border-neutral-900 bg-neutral-900 text-white' : 'border-neutral-300 bg-neutral-100 text-neutral-700'"
                            class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-md border text-sm transition-colors"
                            x-text="grp.icon || '📌'"></span>
                        <div class="min-w-0">
                            <div class="text-xs sm:text-sm font-extrabold text-black leading-snug" x-text="grp.label"></div>
                            <div class="text-[11px] text-neutral-500 italic leading-snug mt-0.5"
                                x-text="grp.examples ? '(' + grp.examples + ')' : ''"></div>
                        </div>
                    </div>
                    <span
                        :class="categoryGroup === grp.key
                            ? 'border-neutral-900 bg-black text-white'
                            : 'border-neutral-300 bg-white text-transparent group-hover:border-neutral-500'"
                        class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-sm border text-[10px] font-black transition-colors">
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
                <!-- Tombol Info (i) Cakupan Khusus Mobile -->
                <button type="button"
                    x-show="categoryHint"
                    x-cloak
                    @click="showCategoryHint = !showCategoryHint"
                    :aria-expanded="showCategoryHint.toString()"
                    class="sm:hidden inline-flex items-center gap-1 rounded-sm border-2 border-neutral-900 bg-white px-2 py-0.5 text-[10px] font-black uppercase tracking-wider text-neutral-900 shadow-[1px_1px_0_#171717]">
                    <span class="inline-flex h-3.5 w-3.5 items-center justify-center rounded-full bg-neutral-900 text-white text-[9px] font-black">i</span>
                    <span x-text="showCategoryHint ? 'Tutup Info' : 'Cakupan'"></span>
                </button>
                <span class="hidden sm:inline-flex items-center gap-1 rounded-sm border border-neutral-400 bg-white px-2 py-0.5 text-[11px] font-bold text-neutral-700"
                    x-show="categoryGroup" x-text="categoryGroup"></span>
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

        <!-- Keterangan / Hint Singkat Kategori (Desktop selalu tampil; Mobile tampil saat tombol (i) dibuka) -->
        <div x-show="categoryHint && showCategoryHint" x-transition x-cloak
            class="desktop-always-show text-xs text-neutral-700 bg-white border-2 border-neutral-300 rounded-md px-3 py-2 leading-relaxed"
            :class="{ '!hidden': !categoryHint }">
            <span class="font-bold text-black">Cakupan:</span>
            <span x-text="categoryHint"></span>
        </div>

        <!-- Input manual jika kategori mengizinkan -->
        <div x-show="categoryAllowManual" x-transition class="space-y-1.5">
            <label class="block text-xs font-extrabold uppercase tracking-wider text-neutral-700">
                Detail Kategori Lainnya <span class="text-red-500">*</span>
            </label>
            <input type="text" x-model="categoryOther" @input="fieldErrors.categoryOther = ''" placeholder="Tulis detail kategori kerusakan…"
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
            <!-- Tombol Info (i) Contoh Kerusakan Khusus Mobile -->
            <button type="button"
                x-show="subcategoryPetunjuk"
                x-cloak
                @click="showSubHint = !showSubHint"
                :aria-expanded="showSubHint.toString()"
                class="sm:hidden inline-flex items-center gap-1 rounded-sm border-2 border-neutral-900 bg-amber-100 px-2 py-0.5 text-[10px] font-black uppercase tracking-wider text-neutral-900 shadow-[1px_1px_0_#171717]">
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

        <!-- Petunjuk atau contoh kerusakan setelah subkategori dipilih (Desktop terbuka; Mobile accordion via tombol Contoh) -->
        <div x-show="subcategoryPetunjuk && showSubHint" x-transition.opacity x-cloak
            :class="{ '!hidden': !subcategoryPetunjuk }"
            class="desktop-always-show-flex rounded-lg border-2 border-neutral-900 bg-amber-50/80 p-3 sm:p-3.5 text-xs text-neutral-800 shadow-[2px_2px_0_#171717] items-start gap-2.5">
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
            <input type="text" x-model="subcategoryOther" @input="fieldErrors.subcategoryOther = ''"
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

    <!-- RINGKASAN PILIHAN KATEGORI (Khusus Desktop agar tidak mengulang teks di Mobile) -->
    <div x-show="categoryName && (subcategoryName || subcategoryOther)" x-transition
        class="hidden sm:flex rounded-md border border-neutral-400 bg-white px-3.5 py-2.5 text-xs flex-wrap items-center gap-1.5 text-neutral-700">
        <span class="font-extrabold uppercase tracking-wider text-black">Terpilih:</span>
        <span class="font-semibold text-neutral-800" x-text="categoryGroup"></span>
        <span class="text-neutral-400 font-bold">→</span>
        <span class="font-bold text-black" x-text="categoryName"></span>
        <span class="text-neutral-400 font-bold">→</span>
        <span class="inline-flex items-center rounded-sm border border-neutral-900 bg-neutral-900 px-2 py-0.5 text-[11px] font-bold text-white"
            x-text="subAllowManual && subcategoryOther ? subcategoryOther : subcategoryName"></span>
    </div>

    <!-- 4. TINGKAT DAMPAK KERUSAKAN -->
    <div class="space-y-2.5 sm:space-y-3 pt-3.5 sm:pt-4 border-t-2 border-dashed border-neutral-300" id="section-severity">
        <div class="space-y-1">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <label class="text-xs sm:text-sm font-extrabold uppercase tracking-wide text-black flex items-center gap-2">
                    <span class="inline-flex h-5 w-5 items-center justify-center rounded-sm border border-neutral-900 bg-black text-[11px] font-black text-white shrink-0">4</span>
                    <span>Tingkat Dampak Kerusakan <span class="text-red-500">*</span></span>
                </label>
                <span class="hidden sm:inline-flex items-center rounded-sm border border-neutral-400 bg-white px-2 py-0.5 text-[10px] font-black uppercase tracking-wider text-neutral-700">
                    Penilaian Awal Pelapor
                </span>
            </div>
            <p class="hidden sm:block text-xs font-medium text-neutral-600 leading-relaxed">
                Pilih kondisi yang paling menggambarkan dampak kerusakan fasilitas yang Anda temukan.
            </p>
        </div>

        <!-- MOBILE: Segmented Pill 3 Pilihan Sejajar + 1 Kalimat Penjelasan Aktif -->
        <div class="sm:hidden space-y-2" role="radiogroup" aria-label="Tingkat Dampak Kerusakan (Mobile)">
            <div class="grid grid-cols-3 gap-1.5 p-1 rounded-lg border-2 border-neutral-900 bg-white shadow-[3px_3px_0_#9ca3af]">
                <button type="button"
                    role="radio"
                    :aria-checked="(severityLevel === 'ringan').toString()"
                    @click="selectSeverity('ringan')"
                    :class="severityLevel === 'ringan'
                        ? 'bg-emerald-500 text-white border-2 border-neutral-900 shadow-[2px_2px_0_#171717]'
                        : 'bg-transparent text-neutral-700 border-2 border-transparent hover:bg-neutral-100'"
                    class="flex items-center justify-center gap-1 py-2 px-1.5 rounded-md text-xs font-black uppercase tracking-tight transition-all min-h-[40px]">
                    <span>🟢</span>
                    <span>Ringan</span>
                </button>

                <button type="button"
                    role="radio"
                    :aria-checked="(severityLevel === 'sedang').toString()"
                    @click="selectSeverity('sedang')"
                    :class="severityLevel === 'sedang'
                        ? 'bg-amber-400 text-neutral-900 border-2 border-neutral-900 shadow-[2px_2px_0_#171717]'
                        : 'bg-transparent text-neutral-700 border-2 border-transparent hover:bg-neutral-100'"
                    class="flex items-center justify-center gap-1 py-2 px-1.5 rounded-md text-xs font-black uppercase tracking-tight transition-all min-h-[40px]">
                    <span>⚠️</span>
                    <span>Sedang</span>
                </button>

                <button type="button"
                    role="radio"
                    :aria-checked="(severityLevel === 'darurat').toString()"
                    @click="selectSeverity('darurat')"
                    :class="severityLevel === 'darurat'
                        ? 'bg-red-600 text-white border-2 border-neutral-900 shadow-[2px_2px_0_#171717]'
                        : 'bg-transparent text-neutral-700 border-2 border-transparent hover:bg-neutral-100'"
                    class="flex items-center justify-center gap-1 py-2 px-1.5 rounded-md text-xs font-black uppercase tracking-tight transition-all min-h-[40px]">
                    <span>🚨</span>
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
                        class="shrink-0 inline-flex h-5 w-5 items-center justify-center rounded-full border border-neutral-900 bg-white text-[10px] font-black text-neutral-900">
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

        <!-- DESKTOP: Grid 3 Kartu Pilihan Tingkat Dampak Lengkap -->
        <div class="hidden sm:grid grid-cols-1 sm:grid-cols-3 gap-3" role="radiogroup" aria-label="Tingkat Dampak Kerusakan">
            <!-- A. RINGAN -->
            <button type="button"
                role="radio"
                :aria-checked="(severityLevel === 'ringan').toString()"
                @click="selectSeverity('ringan')"
                :class="severityLevel === 'ringan'
                    ? 'border-2 border-neutral-900 bg-emerald-50/90 shadow-[4px_4px_0_#171717] -translate-x-[1px] -translate-y-[1px]'
                    : 'border-2 border-neutral-400 bg-white shadow-[2px_2px_0_#9ca3af] hover:border-neutral-900 hover:bg-emerald-50/30'"
                class="group relative flex flex-col justify-between rounded-lg p-3.5 text-left transition-all cursor-pointer">
                <div class="space-y-2">
                    <!-- Header Badge & Status Terpilih -->
                    <div class="flex items-center justify-between gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-sm border-2 border-neutral-900 bg-emerald-500 px-2.5 py-0.5 text-[11px] font-black uppercase tracking-wider text-white shadow-[2px_2px_0_#171717]">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>Ringan</span>
                        </span>
                        <span
                            :class="severityLevel === 'ringan'
                                ? 'border-neutral-900 bg-neutral-900 text-white'
                                : 'border-neutral-300 bg-white text-transparent group-hover:border-neutral-500'"
                            class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-sm border-2 text-[10px] font-black transition-colors">
                            ✓
                        </span>
                    </div>

                    <!-- Subjudul Kondisi -->
                    <div class="text-xs sm:text-sm font-black uppercase tracking-tight text-neutral-900 leading-snug">
                        Masih Bisa Dipakai
                    </div>

                    <!-- Deskripsi Tambahan -->
                    <p class="text-[11px] font-semibold text-neutral-700 leading-snug">
                        Kerusakan tidak terlalu mengganggu penggunaan fasilitas.
                    </p>

                    <!-- Daftar Contoh -->
                    <div class="rounded-sm border border-emerald-300 bg-white/90 p-2 text-[11px] text-neutral-700 space-y-0.5">
                        <span class="block font-extrabold uppercase text-[10px] tracking-wider text-emerald-900">Contoh:</span>
                        <ul class="list-disc pl-3.5 space-y-0.5 font-medium leading-tight">
                            <li>Cat mengelupas.</li>
                            <li>Engsel pintu berdecit.</li>
                            <li>Meja sedikit goyang.</li>
                            <li>Lampu redup tetapi masih menyala.</li>
                        </ul>
                    </div>
                </div>
            </button>

            <!-- B. SEDANG -->
            <button type="button"
                role="radio"
                :aria-checked="(severityLevel === 'sedang').toString()"
                @click="selectSeverity('sedang')"
                :class="severityLevel === 'sedang'
                    ? 'border-2 border-neutral-900 bg-amber-50/90 shadow-[4px_4px_0_#171717] -translate-x-[1px] -translate-y-[1px]'
                    : 'border-2 border-neutral-400 bg-white shadow-[2px_2px_0_#9ca3af] hover:border-neutral-900 hover:bg-amber-50/30'"
                class="group relative flex flex-col justify-between rounded-lg p-3.5 text-left transition-all cursor-pointer">
                <div class="space-y-2">
                    <!-- Header Badge & Status Terpilih -->
                    <div class="flex items-center justify-between gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-sm border-2 border-neutral-900 bg-amber-400 px-2.5 py-0.5 text-[11px] font-black uppercase tracking-wider text-neutral-900 shadow-[2px_2px_0_#171717]">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>Sedang</span>
                        </span>
                        <span
                            :class="severityLevel === 'sedang'
                                ? 'border-neutral-900 bg-neutral-900 text-white'
                                : 'border-neutral-300 bg-white text-transparent group-hover:border-neutral-500'"
                            class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-sm border-2 text-[10px] font-black transition-colors">
                            ✓
                        </span>
                    </div>

                    <!-- Subjudul Kondisi -->
                    <div class="text-xs sm:text-sm font-black uppercase tracking-tight text-neutral-900 leading-snug">
                        Mengganggu Aktivitas / Tidak Berfungsi
                    </div>

                    <!-- Deskripsi Tambahan -->
                    <p class="text-[11px] font-semibold text-neutral-700 leading-snug">
                        Kerusakan mengganggu aktivitas atau menyebabkan fasilitas tidak dapat digunakan.
                    </p>

                    <!-- Daftar Contoh -->
                    <div class="rounded-sm border border-amber-300 bg-white/90 p-2 text-[11px] text-neutral-700 space-y-0.5">
                        <span class="block font-extrabold uppercase text-[10px] tracking-wider text-amber-900">Contoh:</span>
                        <ul class="list-disc pl-3.5 space-y-0.5 font-medium leading-tight">
                            <li>AC atau proyektor mati.</li>
                            <li>Kursi rusak sehingga tidak dapat digunakan.</li>
                            <li>Keran air macet.</li>
                            <li>Pintu tidak dapat dikunci.</li>
                        </ul>
                    </div>
                </div>
            </button>

            <!-- C. DARURAT -->
            <button type="button"
                role="radio"
                :aria-checked="(severityLevel === 'darurat').toString()"
                @click="selectSeverity('darurat')"
                :class="severityLevel === 'darurat'
                    ? 'border-2 border-neutral-900 bg-red-50/90 shadow-[4px_4px_0_#171717] -translate-x-[1px] -translate-y-[1px]'
                    : 'border-2 border-neutral-400 bg-white shadow-[2px_2px_0_#9ca3af] hover:border-neutral-900 hover:bg-red-50/30'"
                class="group relative flex flex-col justify-between rounded-lg p-3.5 text-left transition-all cursor-pointer">
                <div class="space-y-2">
                    <!-- Header Badge & Status Terpilih -->
                    <div class="flex items-center justify-between gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-sm border-2 border-neutral-900 bg-red-600 px-2.5 py-0.5 text-[11px] font-black uppercase tracking-wider text-white shadow-[2px_2px_0_#171717]">
                            <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                            <span>Darurat</span>
                        </span>
                        <span
                            :class="severityLevel === 'darurat'
                                ? 'border-neutral-900 bg-neutral-900 text-white'
                                : 'border-neutral-300 bg-white text-transparent group-hover:border-neutral-500'"
                            class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-sm border-2 text-[10px] font-black transition-colors">
                            ✓
                        </span>
                    </div>

                    <!-- Subjudul Kondisi -->
                    <div class="text-xs sm:text-sm font-black uppercase tracking-tight text-neutral-900 leading-snug">
                        Membahayakan Keselamatan
                    </div>

                    <!-- Deskripsi Tambahan -->
                    <p class="text-[11px] font-semibold text-neutral-700 leading-snug">
                        Kerusakan berpotensi membahayakan keselamatan dan membutuhkan perhatian segera.
                    </p>

                    <!-- Daftar Contoh -->
                    <div class="rounded-sm border border-red-300 bg-white/90 p-2 text-[11px] text-neutral-700 space-y-0.5">
                        <span class="block font-extrabold uppercase text-[10px] tracking-wider text-red-900">Contoh:</span>
                        <ul class="list-disc pl-3.5 space-y-0.5 font-medium leading-tight">
                            <li>Kabel listrik terkelupas / risiko bahaya.</li>
                            <li>Plafon berisiko runtuh.</li>
                            <li>Kaca pecah yang membahayakan.</li>
                            <li>Kebocoran besar berpotensi bahaya.</li>
                        </ul>
                    </div>
                </div>
            </button>
        </div>

        <!-- Pesan Error Inline Tingkat Dampak -->
        <div x-show="fieldErrors.severity" x-transition x-cloak
            class="border-2 border-red-600 bg-red-50 text-red-700 text-xs font-bold p-3 rounded-md shadow-[2px_2px_0_#171717] flex items-center gap-2">
            <span class="inline-flex h-4 w-4 shrink-0 items-center justify-center rounded-sm bg-red-600 text-white font-black text-[10px]">!</span>
            <span x-text="fieldErrors.severity"></span>
        </div>

        <!-- Keterangan Keputusan Akhir Admin (Desktop tampil penuh) -->
        <p class="hidden sm:block text-[11px] font-semibold text-neutral-500 leading-relaxed">
            * Tingkat dampak yang Anda pilih merupakan penilaian awal untuk membantu prioritas pemeriksaan. Keputusan akhir tetap berada pada Admin setelah memverifikasi laporan.
        </p>
    </div>

    <!-- Safety reset -->
    <div x-effect="if(!Array.isArray(subs[category])) { subcategory=''; subcategoryName=''; subcategoryPetunjuk=''; subcategoryOther=''; subAllowManual=false; }">
    </div>
</div>
