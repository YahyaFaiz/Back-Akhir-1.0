<!-- KATEGORI & SUBKATEGORI KERUSAKAN (muncul otomatis setelah klik Gunakan Foto) -->
<div class="space-y-5 rounded-xl border-2 border-neutral-400 bg-neutral-50/70 p-4 sm:p-5 shadow-[3px_3px_0_#9ca3af]"
    x-show="categoryOpen" x-transition.opacity.duration.300ms>

    <!-- 1. PILIH KELOMPOK AREA / FASILITAS (5 TAB GROUP) -->
    <div class="space-y-2.5">
        <div class="flex items-center justify-between gap-2">
            <label class="text-sm font-extrabold uppercase tracking-wide text-black flex items-center gap-2">
                <span class="inline-flex h-5 w-5 items-center justify-center rounded-sm border border-neutral-900 bg-black text-[11px] font-black text-white">1</span>
                <span>Area / Kelompok Fasilitas <span class="text-red-500">*</span></span>
            </label>
            <span class="text-[11px] font-bold text-neutral-500">Pilih lokasi fasilitas</span>
        </div>

        <!-- Grid 5 Tab Group -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
            <template x-for="grp in groupTabs" :key="grp.key">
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
    <div class="space-y-2.5 pt-3 border-t border-dashed border-neutral-300">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <label class="text-sm font-extrabold uppercase tracking-wide text-black flex items-center gap-2" for="categorySelect">
                <span class="inline-flex h-5 w-5 items-center justify-center rounded-sm border border-neutral-900 bg-black text-[11px] font-black text-white">2</span>
                <span>Kategori Kerusakan <span class="text-red-500">*</span></span>
            </label>
            <span class="inline-flex items-center gap-1 rounded-sm border border-neutral-400 bg-white px-2 py-0.5 text-[11px] font-bold text-neutral-700"
                x-show="categoryGroup" x-text="categoryGroup"></span>
        </div>

        <!-- Dropdown Kategori -->
        <div class="relative">
            <select id="categorySelect"
                x-model="category"
                @change="onCategoryChange($event.target.value)"
                :class="fieldErrors.category ? 'border-red-600 bg-red-50/40' : 'border-neutral-400 bg-white'"
                class="w-full appearance-none rounded-lg border-2 px-4 py-3 pr-10 text-sm font-semibold text-black focus:border-neutral-900 focus:outline-none transition-all cursor-pointer">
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

        <!-- Keterangan / Hint Singkat Kategori -->
        <template x-if="categoryHint">
            <p class="text-xs text-neutral-600 bg-white border-2 border-neutral-300 rounded-md px-3 py-2 leading-relaxed">
                <span class="font-bold text-black">Cakupan:</span>
                <span x-text="categoryHint"></span>
            </p>
        </template>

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
    <div class="space-y-2.5 pt-3 border-t border-dashed border-neutral-300"
        x-show="category && Array.isArray(subs[category]) && (subs[category] || []).length"
        x-transition>
        <label class="text-sm font-extrabold uppercase tracking-wide text-black flex items-center gap-2" for="subcategorySelect">
            <span class="inline-flex h-5 w-5 items-center justify-center rounded-sm border border-neutral-900 bg-black text-[11px] font-black text-white">3</span>
            <span>Subkategori / Objek Kerusakan <span class="text-red-500">*</span></span>
        </label>

        <!-- Dropdown Subkategori -->
        <div class="relative">
            <select id="subcategorySelect"
                x-model="subcategory"
                @change="onSubcategoryChange($event.target.value)"
                :class="fieldErrors.subcategory ? 'border-red-600 bg-red-50/40' : 'border-neutral-400 bg-white'"
                class="w-full appearance-none rounded-lg border-2 px-4 py-3 pr-10 text-sm font-semibold text-black focus:border-neutral-900 focus:outline-none transition-all cursor-pointer">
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

        <!-- Petunjuk atau contoh kerusakan setelah subkategori dipilih -->
        <div x-show="subcategoryPetunjuk" x-transition.opacity
            class="rounded-lg border-2 border-neutral-900 bg-amber-50/80 p-3.5 text-xs text-neutral-800 shadow-[2px_2px_0_#171717] flex items-start gap-2.5">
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

    <!-- RINGKASAN PILIHAN KATEGORI -->
    <div x-show="categoryName && (subcategoryName || subcategoryOther)" x-transition
        class="rounded-md border border-neutral-400 bg-white px-3.5 py-2.5 text-xs flex flex-wrap items-center gap-1.5 text-neutral-700">
        <span class="font-extrabold uppercase tracking-wider text-black">Terpilih:</span>
        <span class="font-semibold text-neutral-800" x-text="categoryGroup"></span>
        <span class="text-neutral-400 font-bold">→</span>
        <span class="font-bold text-black" x-text="categoryName"></span>
        <span class="text-neutral-400 font-bold">→</span>
        <span class="inline-flex items-center rounded-sm border border-neutral-900 bg-neutral-900 px-2 py-0.5 text-[11px] font-bold text-white"
            x-text="subAllowManual && subcategoryOther ? subcategoryOther : subcategoryName"></span>
    </div>

    <!-- Safety reset -->
    <div x-effect="if(!Array.isArray(subs[category])) { subcategory=''; subcategoryName=''; subcategoryPetunjuk=''; subcategoryOther=''; subAllowManual=false; }">
    </div>
</div>
