<x-layouts::app :title="__('Kategori & Subkategori')">
    <script>
        window.categoryManager = function() {
            return {
                activeGroup: 'Semua',
                searchQuery: '',
                perPage: 9,
                currentPage: 1,

                showModal: false,
                showGroupModal: false,
                isEditMode: false,
                selectedCatId: null,
                openHintIdx: null,

                newGroupName: '',

                groups: {{ \Illuminate\Support\Js::from($groupsData ?? []) }},
                categories: {{ \Illuminate\Support\Js::from($categoriesData ?? []) }},

                csrfToken: document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',

                form: {
                    icon: '',
                    nama: '',
                    group: '',
                    hint: '',
                    subkategori: []
                },

                countGroup(grp) {
                    return this.categories.filter(c => c.group === grp).length;
                },

                get filteredCategories() {
                    return this.categories.filter(c => {
                        const matchGrp = this.activeGroup === 'Semua' || c.group === this.activeGroup;
                        const q = this.searchQuery.toLowerCase().trim();

                        let matchQuery = true;
                        if (q) {
                            const namaMatch = c.nama && c.nama.toLowerCase().includes(q);
                            const hintMatch = c.hint && c.hint.toLowerCase().includes(q);
                            const subMatch = c.subkategori && c.subkategori.some(s => (s.nama || '').toLowerCase().includes(q));
                            matchQuery = namaMatch || hintMatch || subMatch;
                        }

                        return matchGrp && matchQuery;
                    });
                },

                get paginatedCategories() {
                    const start = (this.currentPage - 1) * this.perPage;
                    return this.filteredCategories.slice(start, start + this.perPage);
                },

                get maxPage() {
                    return Math.ceil(this.filteredCategories.length / this.perPage) || 1;
                },

                async addNewGroup() {
                    const name = this.newGroupName.trim();
                    if (!name) return;

                    if (this.groups.includes(name)) {
                        alert(`Group "${name}" sudah ada!`);
                        return;
                    }

                    try {
                        const response = await fetch('/category-group', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || this.csrfToken,
                            },
                            body: JSON.stringify({ name }),
                        });

                        const data = await response.json();
                        if (!response.ok) {
                            alert(data.message || 'Gagal menambahkan group.');
                            return;
                        }

                        this.groups.push(name);
                        this.newGroupName = '';
                        this.showNotification(data.message || 'Group ditambahkan', 'success');
                    } catch (error) {
                        console.error(error);
                        alert('Terjadi kesalahan jaringan.');
                    }
                },

                async deleteGroup(grp) {
                    if (!confirm(`Hapus group "${grp}"?`)) return;

                    try {
                        const response = await fetch(`/category-group/${encodeURIComponent(grp)}`, {
                            method: 'DELETE',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || this.csrfToken,
                            },
                        });

                        const data = await response.json();
                        if (!response.ok) {
                            alert(data.message || 'Gagal menghapus group.');
                            return;
                        }

                        this.groups = this.groups.filter(g => g !== grp);

                        if (this.activeGroup === grp) {
                            this.activeGroup = 'Semua';
                        }

                        if (this.form.group === grp) {
                            this.form.group = this.groups[0] || '';
                        }

                        this.showNotification(data.message || 'Group dihapus', 'success');
                    } catch (error) {
                        console.error(error);
                        alert('Terjadi kesalahan jaringan.');
                    }
                },

                openAddModal() {
                    this.isEditMode = false;
                    this.selectedCatId = null;
                    this.openHintIdx = null;
                    this.form = {
                        icon: '',
                        nama: '',
                        group: this.activeGroup !== 'Semua' ? this.activeGroup : (this.groups[0] || ''),
                        hint: '',
                        subkategori: [
                            { nama: '', allowManual: false, petunjuk: '' },
                            { nama: 'Lainnya (Sebutkan)', allowManual: true, petunjuk: '' }
                        ]
                    };
                    this.showModal = true;
                },

                openEditModal(cat) {
                    this.isEditMode = true;
                    this.selectedCatId = cat.id;
                    this.openHintIdx = null;
                    this.form = {
                        icon: cat.icon || '',
                        nama: cat.nama,
                        group: cat.group,
                        hint: cat.hint || '',
                        subkategori: JSON.parse(JSON.stringify(cat.subkategori || []))
                    };
                    this.showModal = true;
                },

                openQuickAddSubModal(cat) {
                    this.openEditModal(cat);
                    this.addSubRow();
                },

                closeModal() {
                    this.showModal = false;
                    this.openHintIdx = null;
                },

                addSubRow() {
                    this.form.subkategori.push({
                        nama: '',
                        allowManual: false,
                        petunjuk: ''
                    });
                },

                removeSubRow(idx) {
                    this.form.subkategori.splice(idx, 1);
                    if (this.openHintIdx === idx) {
                        this.openHintIdx = null;
                    }
                },

                async saveCategory() {
                    if (!this.form.nama.trim()) return;

                    try {
                        const payload = {
                            icon: this.form.icon || '',
                            nama: this.form.nama,
                            group: this.form.group,
                            hint: this.form.hint,
                            subkategori: this.form.subkategori
                        };

                        let url = '/category';
                        let method = 'POST';

                        if (this.isEditMode) {
                            url = `/category/${this.selectedCatId}`;
                            method = 'PUT';
                        }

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
                            alert(data.message || 'Validasi gagal.');
                            return;
                        }

                        if (this.isEditMode) {
                            const targetIdx = this.categories.findIndex(c => c.id === this.selectedCatId);
                            if (targetIdx !== -1) {
                                this.categories[targetIdx] = data.category;
                            }
                        } else {
                            this.categories.unshift(data.category);
                        }

                        this.closeModal();
                        this.showNotification(data.message || 'Tersimpan', 'success');
                    } catch (error) {
                        console.error(error);
                        alert('Terjadi kesalahan jaringan.');
                    }
                },

                async deleteCategory(cat) {
                    if (!confirm(`Hapus kategori "${cat.nama}"?`)) return;

                    try {
                        const response = await fetch(`/category/${cat.id}`, {
                            method: 'DELETE',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || this.csrfToken,
                            },
                        });

                        const data = await response.json();
                        if (!response.ok) {
                            alert(data.message || 'Gagal menghapus kategori.');
                            return;
                        }

                        this.categories = this.categories.filter(c => c.id !== cat.id);
                        if (this.currentPage > this.maxPage) {
                            this.currentPage = this.maxPage;
                        }
                        this.showNotification(data.message || 'Kategori dihapus', 'success');
                    } catch (error) {
                        console.error(error);
                        alert('Terjadi kesalahan jaringan.');
                    }
                },

                showNotification(message, type = 'success') {
                    const toast = document.createElement('div');
                    toast.className = `fixed bottom-5 right-5 z-50 px-4 py-2.5 rounded-lg border-2 border-neutral-900 shadow-[3px_3px_0_#171717] text-xs font-black text-white transition-all duration-300 ${
                        type === 'success' ? 'bg-emerald-600' : 'bg-red-600'
                    }`;
                    toast.textContent = message;
                    document.body.appendChild(toast);

                    setTimeout(() => {
                        toast.style.opacity = '0';
                        setTimeout(() => toast.remove(), 300);
                    }, 2400);
                }
            };
        };
    </script>

    <div class="flex h-full w-full flex-1 flex-col gap-4"
         x-data="categoryManager()"
         @keydown.window.escape="if (showGroupModal) { showGroupModal = false } else if (showModal) { closeModal() }">

        <!-- ================= 1. TOP BAR MINIMALIS (JUDUL + CARI + AKSI + FILTER GROUP) ================= -->
        <div class="rounded-xl border-2 border-neutral-300 bg-white p-4 shadow-[3px_3px_0_#d4d4d8] dark:border-neutral-700 dark:bg-neutral-800 dark:shadow-none space-y-3">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <h1 class="text-lg sm:text-xl font-black uppercase tracking-tight text-neutral-900 dark:text-neutral-100">
                        Kategori &amp; Subkategori
                    </h1>
                    <span class="rounded-md border border-neutral-300 bg-neutral-100 px-2 py-0.5 font-mono text-[11px] font-bold text-neutral-700 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-300"
                          x-text="categories.length + ' Kategori'"></span>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <!-- Pencarian Ringkas -->
                    <div class="relative flex-1 sm:flex-initial sm:w-56">
                        <input type="text"
                               x-model="searchQuery"
                               @input="currentPage = 1"
                               placeholder="Cari kategori / sub..."
                               class="w-full rounded-lg border border-neutral-300 bg-neutral-50 px-3 py-1.5 text-xs font-medium text-neutral-900 focus:border-neutral-900 focus:bg-white focus:outline-none dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100" />
                        <button type="button"
                                x-show="searchQuery"
                                @click="searchQuery = ''; currentPage = 1"
                                class="absolute inset-y-0 right-2 flex items-center text-xs font-bold text-neutral-400 hover:text-neutral-700">
                            ✕
                        </button>
                    </div>

                    <!-- Kelola Group -->
                    <button type="button"
                            @click="showGroupModal = true"
                            class="inline-flex items-center gap-1.5 rounded-lg border-2 border-neutral-900 bg-white px-3 py-1.5 text-xs font-black uppercase tracking-wide text-neutral-900 shadow-[2px_2px_0_#171717] hover:bg-neutral-100 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100 dark:shadow-none transition-all cursor-pointer">
                        <span>Group</span>
                        <span class="rounded bg-neutral-200 px-1.5 py-0.2 font-mono text-[10px] text-neutral-800 dark:bg-neutral-700 dark:text-neutral-200"
                              x-text="groups.length"></span>
                    </button>

                    <!-- Tambah Kategori -->
                    <button type="button"
                            @click="openAddModal()"
                            class="inline-flex items-center gap-1 rounded-lg border-2 border-neutral-900 bg-indigo-600 px-3.5 py-1.5 text-xs font-black uppercase tracking-wide text-white shadow-[2px_2px_0_#171717] hover:bg-indigo-700 transition-all cursor-pointer">
                        <span>+ Kategori</span>
                    </button>
                </div>
            </div>

            <!-- Filter Pills Group -->
            <div class="flex flex-wrap items-center gap-1.5 pt-2 border-t border-neutral-100 dark:border-neutral-700/70">
                <button type="button"
                        @click="activeGroup = 'Semua'; currentPage = 1"
                        :class="activeGroup === 'Semua'
                            ? 'border-neutral-900 bg-neutral-900 text-white dark:border-indigo-500 dark:bg-indigo-600'
                            : 'border-neutral-300 bg-white text-neutral-600 hover:border-neutral-900 hover:text-neutral-900 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300'"
                        class="rounded-md border px-2.5 py-1 text-[11px] font-bold transition-colors cursor-pointer">
                    Semua
                </button>

                <template x-for="grp in groups" :key="grp">
                    <button type="button"
                            @click="activeGroup = grp; currentPage = 1"
                            :class="activeGroup === grp
                                ? 'border-neutral-900 bg-neutral-900 text-white dark:border-indigo-500 dark:bg-indigo-600'
                                : 'border-neutral-300 bg-white text-neutral-600 hover:border-neutral-900 hover:text-neutral-900 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300'"
                            class="inline-flex items-center gap-1.5 rounded-md border px-2.5 py-1 text-[11px] font-bold transition-colors cursor-pointer">
                        <span x-text="grp"></span>
                        <span class="opacity-70 font-mono text-[10px]" x-text="countGroup(grp)"></span>
                    </button>
                </template>
            </div>
        </div>

        <!-- ================= 2. GRID CARD KATEGORI MINIMALIS ================= -->
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-3.5">
            <template x-for="cat in paginatedCategories" :key="cat.id">
                <div class="group flex flex-col justify-between rounded-xl border-2 border-neutral-300 bg-white p-4 shadow-[3px_3px_0_#d4d4d8] hover:border-neutral-900 dark:border-neutral-700 dark:bg-neutral-800 dark:hover:border-neutral-500 dark:shadow-none transition-colors gap-3">
                    <div class="space-y-2.5">
                        <!-- Baris Atas: Badge Group & Tombol Aksi Cepat -->
                        <div class="flex items-start justify-between gap-2">
                            <span class="inline-block rounded border border-indigo-200 bg-indigo-50 px-2 py-0.5 text-[10px] font-extrabold uppercase tracking-wide text-indigo-700 dark:border-indigo-800 dark:bg-indigo-950/50 dark:text-indigo-300 truncate max-w-[190px]"
                                  x-text="cat.group"></span>

                            <div class="flex items-center gap-1 shrink-0">
                                <button type="button"
                                        @click="openEditModal(cat)"
                                        class="rounded border border-neutral-300 bg-white px-2 py-0.5 text-[11px] font-bold text-neutral-700 hover:border-neutral-900 hover:text-neutral-900 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-300 cursor-pointer">
                                    Edit
                                </button>
                                <button type="button"
                                        @click="deleteCategory(cat)"
                                        class="rounded border border-red-200 bg-red-50 px-2 py-0.5 text-[11px] font-bold text-red-600 hover:border-red-600 hover:bg-red-600 hover:text-white dark:border-red-900/60 dark:bg-red-950/40 dark:text-red-400 transition-colors cursor-pointer">
                                    Hapus
                                </button>
                            </div>
                        </div>

                        <!-- Nama Kategori & Hint 1 Baris -->
                        <div>
                            <h2 class="text-sm font-black text-neutral-900 dark:text-neutral-100 leading-snug"
                                x-text="cat.nama"></h2>
                            <p x-show="cat.hint"
                               class="mt-0.5 text-[11px] text-neutral-500 dark:text-neutral-400 line-clamp-1"
                               :title="cat.hint"
                               x-text="cat.hint"></p>
                        </div>

                        <!-- Chips Subkategori Ringkas -->
                        <div class="flex flex-wrap items-center gap-1.5 pt-1">
                            <template x-for="(sub, idx) in (cat.subkategori || [])" :key="idx">
                                <span :title="sub.petunjuk || sub.nama"
                                      :class="sub.allowManual
                                          ? 'border-emerald-300 bg-emerald-50 text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/40 dark:text-emerald-300'
                                          : 'border-neutral-200 bg-neutral-50 text-neutral-700 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300'"
                                      class="inline-flex items-center gap-1 rounded-md border px-2 py-0.5 text-[11px] font-semibold">
                                    <span x-text="sub.nama"></span>
                                    <span x-show="sub.allowManual"
                                          class="text-[9px] font-black uppercase opacity-75">• Manual</span>
                                </span>
                            </template>

                            <!-- Chip Cepat Tambah Subkategori -->
                            <button type="button"
                                    @click="openQuickAddSubModal(cat)"
                                    title="Tambah Subkategori"
                                    class="inline-flex items-center rounded-md border border-dashed border-neutral-400 px-2 py-0.5 text-[11px] font-bold text-neutral-500 hover:border-indigo-600 hover:text-indigo-600 dark:border-neutral-600 dark:text-neutral-400 cursor-pointer">
                                + Sub
                            </button>
                        </div>
                    </div>
                </div>
            </template>
        </div>

        <!-- Empty State Minimalis -->
        <div x-show="filteredCategories.length === 0"
             x-cloak
             class="rounded-xl border-2 border-dashed border-neutral-300 bg-white p-8 text-center text-xs font-semibold text-neutral-500 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-400">
            Tidak ada kategori ditemukan.
        </div>

        <!-- Pagination Ringkas (Hanya muncul bila lebih dari 1 halaman) -->
        <div x-show="maxPage > 1"
             x-cloak
             class="flex items-center justify-between rounded-xl border-2 border-neutral-300 bg-white px-4 py-2.5 text-xs shadow-[3px_3px_0_#d4d4d8] dark:border-neutral-700 dark:bg-neutral-800 dark:shadow-none">
            <span class="font-semibold text-neutral-500 dark:text-neutral-400">
                Hal <strong class="text-neutral-900 dark:text-white" x-text="currentPage"></strong> / <span x-text="maxPage"></span>
            </span>
            <div class="inline-flex items-center gap-1.5">
                <button type="button"
                        @click="currentPage--"
                        :disabled="currentPage === 1"
                        class="rounded-md border border-neutral-300 bg-white px-2.5 py-1 font-bold text-neutral-700 hover:bg-neutral-100 disabled:opacity-40 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-300 cursor-pointer">
                    &larr; Prev
                </button>
                <button type="button"
                        @click="currentPage++"
                        :disabled="currentPage >= maxPage"
                        class="rounded-md border border-neutral-300 bg-white px-2.5 py-1 font-bold text-neutral-700 hover:bg-neutral-100 disabled:opacity-40 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-300 cursor-pointer">
                    Next &rarr;
                </button>
            </div>
        </div>

        <!-- ================= 3. MODAL SIMPEL: TAMBAH / EDIT KATEGORI ================= -->
        <div x-show="showModal"
             x-transition.opacity
             style="display: none;"
             class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div @click.away="closeModal()"
                 class="w-full max-w-lg rounded-xl border-2 border-neutral-900 bg-white p-5 shadow-[6px_6px_0_#171717] dark:border-neutral-600 dark:bg-neutral-800">

                <div class="flex items-center justify-between pb-3 border-b border-neutral-200 dark:border-neutral-700">
                    <h3 class="text-sm font-black uppercase tracking-wide text-neutral-900 dark:text-neutral-100"
                        x-text="isEditMode ? 'Edit Kategori' : 'Tambah Kategori'"></h3>
                    <button type="button"
                            @click="closeModal()"
                            class="inline-flex h-6 w-6 items-center justify-center rounded-md text-xs font-bold text-neutral-500 hover:bg-neutral-100 hover:text-neutral-900 dark:hover:bg-neutral-700 cursor-pointer">
                        ✕
                    </button>
                </div>

                <form @submit.prevent="saveCategory" class="mt-3.5 space-y-3 text-xs">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-[11px] font-bold text-neutral-600 dark:text-neutral-400 mb-1">
                                Nama Kategori <span class="text-red-500">*</span>
                            </label>
                            <input type="text"
                                   x-model="form.nama"
                                   required
                                   placeholder="Misal: Kelistrikan"
                                   class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 font-semibold text-neutral-900 focus:border-neutral-900 focus:outline-none dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100" />
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold text-neutral-600 dark:text-neutral-400 mb-1">
                                Group <span class="text-red-500">*</span>
                            </label>
                            <select x-model="form.group"
                                    required
                                    class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 font-semibold text-neutral-900 focus:border-neutral-900 focus:outline-none dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100">
                                <template x-for="grp in groups" :key="grp">
                                    <option :value="grp" x-text="grp"></option>
                                </template>
                            </select>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-neutral-600 dark:text-neutral-400 mb-1">
                            Cakupan Singkat <span class="font-normal text-neutral-400">(Opsional)</span>
                        </label>
                        <input type="text"
                               x-model="form.hint"
                               placeholder="Ringkasan cakupan kerusakan..."
                               class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-1.5 text-neutral-900 focus:border-neutral-900 focus:outline-none dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100" />
                    </div>

                    <!-- Subkategori Minimalis -->
                    <div class="pt-1">
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="text-[11px] font-bold text-neutral-600 dark:text-neutral-400">
                                Subkategori (<span x-text="form.subkategori.length"></span>)
                            </label>
                            <button type="button"
                                    @click="addSubRow()"
                                    class="rounded border border-indigo-200 bg-indigo-50 px-2 py-0.5 text-[11px] font-bold text-indigo-700 hover:bg-indigo-100 dark:border-indigo-800 dark:bg-indigo-950/50 dark:text-indigo-300 cursor-pointer">
                                + Tambah
                            </button>
                        </div>

                        <div class="space-y-1.5 max-h-56 overflow-y-auto pr-0.5">
                            <template x-for="(sub, index) in form.subkategori" :key="index">
                                <div class="rounded-lg border border-neutral-200 bg-neutral-50 p-2 dark:border-neutral-700 dark:bg-neutral-900/60 space-y-1.5">
                                    <div class="flex items-center gap-1.5">
                                        <input type="text"
                                               x-model="sub.nama"
                                               required
                                               placeholder="Nama subkategori..."
                                               class="flex-1 rounded-md border border-neutral-300 bg-white px-2.5 py-1.5 text-xs font-medium text-neutral-900 focus:border-neutral-900 focus:outline-none dark:border-neutral-600 dark:bg-neutral-800 dark:text-neutral-100" />

                                        <label title="Izinkan pelapor mengetik detail manual"
                                               class="inline-flex items-center gap-1 rounded-md border border-neutral-200 bg-white px-2 py-1.5 text-[10px] font-bold text-neutral-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300 cursor-pointer select-none">
                                            <input type="checkbox"
                                                   x-model="sub.allowManual"
                                                   class="rounded text-indigo-600 focus:ring-0" />
                                            <span>Manual</span>
                                        </label>

                                        <button type="button"
                                                @click="openHintIdx = (openHintIdx === index ? null : index)"
                                                :class="(openHintIdx === index || sub.petunjuk)
                                                    ? 'border-amber-400 bg-amber-50 text-amber-800 dark:border-amber-700 dark:bg-amber-950/40 dark:text-amber-300'
                                                    : 'border-neutral-200 bg-white text-neutral-500 dark:border-neutral-700 dark:bg-neutral-800'"
                                                title="Contoh / petunjuk opsional"
                                                class="rounded-md border px-2 py-1.5 text-[10px] font-bold cursor-pointer">
                                            Info
                                        </button>

                                        <button type="button"
                                                @click="removeSubRow(index)"
                                                title="Hapus baris"
                                                class="inline-flex h-7 w-7 items-center justify-center rounded-md border border-red-200 bg-white text-xs font-bold text-red-500 hover:bg-red-600 hover:text-white dark:border-red-900/50 dark:bg-neutral-800 transition-colors cursor-pointer">
                                            ✕
                                        </button>
                                    </div>

                                    <div x-show="openHintIdx === index" x-cloak>
                                        <input type="text"
                                               x-model="sub.petunjuk"
                                               placeholder="Contoh kerusakan (opsional)..."
                                               class="w-full rounded-md border border-neutral-200 bg-white px-2.5 py-1 text-[11px] text-neutral-700 focus:border-neutral-900 focus:outline-none dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200" />
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-neutral-200 dark:border-neutral-700">
                        <button type="button"
                                @click="closeModal()"
                                class="rounded-lg border border-neutral-300 bg-white px-3.5 py-1.5 font-bold text-neutral-700 hover:bg-neutral-100 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-300 cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                                class="rounded-lg border-2 border-neutral-900 bg-indigo-600 px-4 py-1.5 font-black uppercase tracking-wide text-white shadow-[2px_2px_0_#171717] hover:bg-indigo-700 cursor-pointer">
                            Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- ================= 4. MODAL SIMPEL: KELOLA GROUP ================= -->
        <div x-show="showGroupModal"
             x-transition.opacity
             style="display: none;"
             class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div @click.away="showGroupModal = false"
                 class="w-full max-w-sm rounded-xl border-2 border-neutral-900 bg-white p-5 shadow-[6px_6px_0_#171717] dark:border-neutral-600 dark:bg-neutral-800 space-y-3.5 text-xs">

                <div class="flex items-center justify-between pb-2.5 border-b border-neutral-200 dark:border-neutral-700">
                    <h3 class="text-sm font-black uppercase tracking-wide text-neutral-900 dark:text-neutral-100">
                        Kelola Group
                    </h3>
                    <button type="button"
                            @click="showGroupModal = false"
                            class="inline-flex h-6 w-6 items-center justify-center rounded-md text-xs font-bold text-neutral-500 hover:bg-neutral-100 hover:text-neutral-900 dark:hover:bg-neutral-700 cursor-pointer">
                        ✕
                    </button>
                </div>

                <form @submit.prevent="addNewGroup()" class="flex gap-1.5">
                    <input type="text"
                           x-model="newGroupName"
                           required
                           placeholder="Nama group baru..."
                           class="flex-1 rounded-lg border border-neutral-300 bg-white px-3 py-1.5 font-medium text-neutral-900 focus:border-neutral-900 focus:outline-none dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100" />
                    <button type="submit"
                            class="rounded-lg border-2 border-neutral-900 bg-indigo-600 px-3 py-1.5 font-black uppercase text-white shadow-[2px_2px_0_#171717] hover:bg-indigo-700 cursor-pointer">
                        Tambah
                    </button>
                </form>

                <div class="space-y-1.5 max-h-60 overflow-y-auto pr-0.5">
                    <template x-for="(grp, idx) in groups" :key="idx">
                        <div class="flex items-center justify-between gap-2 rounded-lg border border-neutral-200 bg-neutral-50 px-3 py-2 dark:border-neutral-700 dark:bg-neutral-900/60">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="font-bold text-neutral-800 dark:text-neutral-200 truncate"
                                      x-text="grp"></span>
                                <span class="rounded bg-neutral-200 px-1.5 py-0.5 font-mono text-[10px] font-bold text-neutral-700 dark:bg-neutral-800 dark:text-neutral-400 shrink-0"
                                      x-text="countGroup(grp)"></span>
                            </div>
                            <button type="button"
                                    @click="deleteGroup(grp)"
                                    class="rounded px-2 py-0.5 text-[11px] font-bold text-red-600 hover:bg-red-600 hover:text-white dark:text-red-400 transition-colors cursor-pointer shrink-0">
                                Hapus
                            </button>
                        </div>
                    </template>
                </div>
            </div>
        </div>

    </div>
</x-layouts::app>
