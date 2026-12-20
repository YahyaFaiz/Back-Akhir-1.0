<x-layouts::app :title="__('Kelola Kategori')">
    <style>
        [x-cloak] {
            display: none !important;
        }
    </style>

    <script>
        window.categoryManager = function () {
            const initialCategories = {{ \Illuminate\Support\Js::from($categoriesData ?? []) }};

            return {
                categories: Array.isArray(initialCategories) ? initialCategories : [],
                iconPresets: ['⚡', '🪑', '💻', '🏢', '🚿', '🌳', '🔧', '❄️', '💡', '🔒'],

                selectedCategoryId: initialCategories.length > 0 ? initialCategories[0].id : null,
                areaFilter: 'Semua',
                statusFilter: 'Semua',
                searchQuery: '',
                showAllObjectsWhenSearching: false,

                busyKey: null,

                // Inline Add Object
                newObjectInput: '',
                addObjectError: '',

                // Inline Edit Object (tanpa modal kedua)
                editingObjectIndex: null,
                inlineObjectError: '',
                inlineObjectForm: {
                    nama: '',
                    targetCategoryId: null,
                    is_active: true,
                },

                // Inline 2-step Delete Confirmation (tanpa browser confirm())
                confirmDeleteCategoryId: null,
                confirmDeleteObjectIndex: null,

                // Single Compact Modal: Tambah / Edit Kategori
                showCategoryModal: false,
                isEditCategory: false,
                editingCategoryId: null,
                categoryModalError: '',
                categoryForm: {
                    nama: '',
                    area_type: 'Indoor',
                    icon: '⚡',
                    hint: '',
                    is_active: true,
                    initial_objects: '',
                    reports_count: 0,
                },

                get csrfToken() {
                    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                },

                get activeCategoriesCount() {
                    return this.categories.filter((c) => !!c.is_active).length;
                },

                get totalObjectsCount() {
                    return this.categories.reduce((sum, c) => sum + ((c.objects || []).length), 0);
                },

                get activeObjectsCount() {
                    return this.categories.reduce((sum, c) => {
                        if (!c.is_active) return sum;
                        return sum + (c.objects || []).filter((o) => !!o.is_active).length;
                    }, 0);
                },

                get hasActiveFilter() {
                    return (
                        this.areaFilter !== 'Semua' ||
                        this.statusFilter !== 'Semua' ||
                        this.searchQuery.trim() !== ''
                    );
                },

                get filteredCategories() {
                    const q = this.searchQuery.toLowerCase().trim();

                    return this.categories.filter((cat) => {
                        if (this.statusFilter === 'Aktif' && !cat.is_active) return false;
                        if (this.statusFilter === 'Nonaktif' && cat.is_active) return false;
                        if (this.areaFilter !== 'Semua' && cat.area_type !== this.areaFilter) return false;

                        if (!q) return true;

                        const namaMatch = (cat.nama || '').toLowerCase().includes(q);
                        const hintMatch = (cat.hint || '').toLowerCase().includes(q);
                        const objMatch = (cat.objects || []).some((o) => (o.nama || '').toLowerCase().includes(q));

                        return namaMatch || hintMatch || objMatch;
                    });
                },

                get activeCategory() {
                    const list = this.filteredCategories;
                    if (list.length === 0) return null;

                    const found = list.find((c) => Number(c.id) === Number(this.selectedCategoryId));
                    return found || list[0];
                },

                get displayedObjects() {
                    const cat = this.activeCategory;
                    if (!cat) return [];

                    const objs = Array.isArray(cat.objects) ? cat.objects : [];
                    const q = this.searchQuery.toLowerCase().trim();

                    if (!q || this.showAllObjectsWhenSearching) {
                        return objs;
                    }

                    const catDirectlyMatches =
                        (cat.nama || '').toLowerCase().includes(q) ||
                        (cat.hint || '').toLowerCase().includes(q);

                    const matchedObjs = objs.filter((o) => (o.nama || '').toLowerCase().includes(q));
                    if (matchedObjs.length > 0) {
                        return matchedObjs;
                    }

                    return catDirectlyMatches ? objs : [];
                },

                activeObjectsOf(cat) {
                    return (cat?.objects || []).filter((o) => !!o.is_active).length;
                },

                matchingObjectsCount(cat) {
                    const q = this.searchQuery.toLowerCase().trim();
                    if (!q || !cat) return 0;
                    return (cat.objects || []).filter((o) => (o.nama || '').toLowerCase().includes(q)).length;
                },

                isObjectMatchedBySearch(obj) {
                    const q = this.searchQuery.toLowerCase().trim();
                    if (!q || !obj) return false;
                    return (obj.nama || '').toLowerCase().includes(q);
                },

                selectCategory(catId) {
                    if (Number(this.selectedCategoryId) === Number(catId)) return;
                    this.selectedCategoryId = catId;
                    this.resetInlineStates();
                },

                resetFilters() {
                    this.areaFilter = 'Semua';
                    this.statusFilter = 'Semua';
                    this.searchQuery = '';
                    this.showAllObjectsWhenSearching = false;
                    this.resetInlineStates();
                },

                resetInlineStates() {
                    this.newObjectInput = '';
                    this.addObjectError = '';
                    this.editingObjectIndex = null;
                    this.inlineObjectError = '';
                    this.confirmDeleteCategoryId = null;
                    this.confirmDeleteObjectIndex = null;
                },

                handleEscape() {
                    if (this.showCategoryModal) {
                        this.closeCategoryModal();
                    } else if (this.editingObjectIndex !== null) {
                        this.cancelObjectEdit();
                    } else {
                        this.confirmDeleteCategoryId = null;
                        this.confirmDeleteObjectIndex = null;
                    }
                },

                replaceCategoryInState(updatedCat) {
                    if (!updatedCat || !updatedCat.id) return;
                    const idx = this.categories.findIndex((c) => Number(c.id) === Number(updatedCat.id));
                    if (idx !== -1) {
                        this.categories.splice(idx, 1, updatedCat);
                    } else {
                        this.categories.push(updatedCat);
                    }
                },

                // ── KATEGORI CRUD ────────────────────────────────────────────────
                openAddCategoryModal() {
                    this.isEditCategory = false;
                    this.editingCategoryId = null;
                    this.categoryModalError = '';
                    this.categoryForm = {
                        nama: '',
                        area_type: this.areaFilter !== 'Semua' ? this.areaFilter : 'Indoor',
                        icon: this.areaFilter === 'Outdoor' ? '🌳' : '⚡',
                        hint: '',
                        is_active: true,
                        initial_objects: '',
                        reports_count: 0,
                    };
                    this.showCategoryModal = true;
                },

                openEditCategoryModal(cat) {
                    if (!cat) return;
                    this.isEditCategory = true;
                    this.editingCategoryId = cat.id;
                    this.categoryModalError = '';
                    this.categoryForm = {
                        nama: cat.nama || '',
                        area_type: cat.area_type || 'Indoor',
                        icon: cat.icon || '',
                        hint: cat.hint || '',
                        is_active: !!cat.is_active,
                        initial_objects: '',
                        reports_count: Number(cat.reports_count || 0),
                    };
                    this.showCategoryModal = true;
                },

                closeCategoryModal() {
                    if (this.busyKey === 'save-category') return;
                    this.showCategoryModal = false;
                    this.categoryModalError = '';
                },

                async saveCategory() {
                    const nama = (this.categoryForm.nama || '').trim();
                    if (!nama) {
                        this.categoryModalError = 'Nama kategori wajib diisi.';
                        return;
                    }

                    this.busyKey = 'save-category';
                    this.categoryModalError = '';

                    try {
                        const payload = {
                            nama: nama,
                            area_type: this.categoryForm.area_type || 'Indoor',
                            icon: (this.categoryForm.icon || '').trim(),
                            hint: (this.categoryForm.hint || '').trim(),
                            is_active: !!this.categoryForm.is_active,
                        };

                        if (!this.isEditCategory && (this.categoryForm.initial_objects || '').trim() !== '') {
                            payload.initial_objects = this.categoryForm.initial_objects.trim();
                        }

                        const url = this.isEditCategory ? `/category/${this.editingCategoryId}` : '/category';
                        const method = this.isEditCategory ? 'PUT' : 'POST';

                        const response = await fetch(url, {
                            method,
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': this.csrfToken,
                            },
                            body: JSON.stringify(payload),
                        });

                        const data = await response.json();
                        if (!response.ok) {
                            this.categoryModalError = this.extractErrorMessage(data, 'Gagal menyimpan kategori.');
                            return;
                        }

                        this.replaceCategoryInState(data.category);
                        if (data.category?.id) {
                            this.selectedCategoryId = data.category.id;
                            if (this.areaFilter !== 'Semua' && this.areaFilter !== data.category.area_type) {
                                this.areaFilter = 'Semua';
                            }
                            if (this.statusFilter !== 'Semua') {
                                this.statusFilter = 'Semua';
                            }
                        }

                        this.showCategoryModal = false;
                        this.resetInlineStates();
                        this.showNotification(data.message || 'Kategori tersimpan.', 'success');
                    } catch (err) {
                        console.error(err);
                        this.categoryModalError = 'Terjadi gangguan jaringan saat menghubungi server.';
                    } finally {
                        this.busyKey = null;
                    }
                },

                async toggleCategoryStatus(cat) {
                    if (!cat || this.busyKey) return;
                    this.busyKey = `toggle-cat-${cat.id}`;

                    try {
                        const response = await fetch(`/category/${cat.id}/toggle-status`, {
                            method: 'PATCH',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': this.csrfToken,
                            },
                        });

                        const data = await response.json();
                        if (!response.ok) {
                            this.showNotification(this.extractErrorMessage(data, 'Gagal mengubah status kategori.'), 'error');
                            return;
                        }

                        this.replaceCategoryInState(data.category);
                        this.showNotification(data.message || 'Status kategori diperbarui.', 'success');
                    } catch (err) {
                        console.error(err);
                        this.showNotification('Terjadi gangguan jaringan.', 'error');
                    } finally {
                        this.busyKey = null;
                    }
                },

                async confirmDeleteCategory(cat) {
                    if (!cat || this.busyKey) return;
                    if (Number(cat.reports_count || 0) > 0) {
                        this.showNotification(`Kategori "${cat.nama}" tercatat pada ${cat.reports_count} laporan. Nonaktifkan saja.`, 'error');
                        this.confirmDeleteCategoryId = null;
                        return;
                    }

                    this.busyKey = `del-cat-${cat.id}`;
                    try {
                        const response = await fetch(`/category/${cat.id}`, {
                            method: 'DELETE',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': this.csrfToken,
                            },
                        });

                        const data = await response.json();
                        if (!response.ok) {
                            this.showNotification(this.extractErrorMessage(data, 'Gagal menghapus kategori.'), 'error');
                            return;
                        }

                        this.categories = this.categories.filter((c) => Number(c.id) !== Number(cat.id));
                        this.confirmDeleteCategoryId = null;
                        this.showCategoryModal = false;
                        this.selectedCategoryId = this.filteredCategories[0]?.id ?? this.categories[0]?.id ?? null;
                        this.resetInlineStates();
                        this.showNotification(data.message || 'Kategori dihapus.', 'success');
                    } catch (err) {
                        console.error(err);
                        this.showNotification('Terjadi gangguan jaringan.', 'error');
                    } finally {
                        this.busyKey = null;
                    }
                },

                // ── SUBKATEGORI / OBJEK KERUSAKAN INLINE CRUD ────────────────────
                async quickAddObject() {
                    const cat = this.activeCategory;
                    if (!cat || this.busyKey) return;

                    const rawInput = (this.newObjectInput || '').trim();
                    if (!rawInput) return;

                    this.busyKey = `add-obj-${cat.id}`;
                    this.addObjectError = '';

                    try {
                        const response = await fetch(`/category/${cat.id}/objects`, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': this.csrfToken,
                            },
                            body: JSON.stringify({ nama: rawInput }),
                        });

                        const data = await response.json();
                        if (!response.ok) {
                            this.addObjectError = this.extractErrorMessage(data, 'Gagal menambahkan objek kerusakan.');
                            return;
                        }

                        this.newObjectInput = '';
                        this.addObjectError = '';
                        this.replaceCategoryInState(data.category);
                        this.showNotification(data.message || 'Objek kerusakan ditambahkan.', 'success');
                    } catch (err) {
                        console.error(err);
                        this.addObjectError = 'Terjadi gangguan jaringan saat menambahkan objek.';
                    } finally {
                        this.busyKey = null;
                    }
                },

                startObjectEdit(cat, obj) {
                    if (!cat || !obj || this.busyKey) return;
                    this.confirmDeleteObjectIndex = null;
                    this.inlineObjectError = '';
                    this.editingObjectIndex = obj.index;
                    this.inlineObjectForm = {
                        nama: obj.nama || '',
                        targetCategoryId: Number(cat.id),
                        is_active: !!obj.is_active,
                    };
                },

                cancelObjectEdit() {
                    if (this.busyKey === 'save-object') return;
                    this.editingObjectIndex = null;
                    this.inlineObjectError = '';
                },

                async saveInlineObjectEdit() {
                    const cat = this.activeCategory;
                    if (!cat || this.editingObjectIndex === null || this.busyKey) return;

                    const nama = (this.inlineObjectForm.nama || '').trim();
                    if (!nama) {
                        this.inlineObjectError = 'Nama objek wajib diisi.';
                        return;
                    }

                    this.busyKey = 'save-object';
                    this.inlineObjectError = '';

                    try {
                        const response = await fetch(`/category/${cat.id}/objects/${this.editingObjectIndex}`, {
                            method: 'PUT',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': this.csrfToken,
                            },
                            body: JSON.stringify({
                                nama: nama,
                                is_active: !!this.inlineObjectForm.is_active,
                                target_category_id: Number(this.inlineObjectForm.targetCategoryId || cat.id),
                            }),
                        });

                        const data = await response.json();
                        if (!response.ok) {
                            this.inlineObjectError = this.extractErrorMessage(data, 'Gagal memperbarui objek.');
                            return;
                        }

                        this.replaceCategoryInState(data.category);
                        if (data.target_category) {
                            this.replaceCategoryInState(data.target_category);
                        }
                        this.editingObjectIndex = null;
                        this.inlineObjectError = '';
                        this.showNotification(data.message || 'Objek diperbarui.', 'success');
                    } catch (err) {
                        console.error(err);
                        this.inlineObjectError = 'Terjadi gangguan jaringan.';
                    } finally {
                        this.busyKey = null;
                    }
                },

                async toggleObjectStatus(cat, obj) {
                    if (!cat || !obj || this.busyKey) return;
                    this.busyKey = `toggle-obj-${cat.id}-${obj.index}`;

                    try {
                        const response = await fetch(`/category/${cat.id}/objects/${obj.index}/toggle-status`, {
                            method: 'PATCH',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': this.csrfToken,
                            },
                        });

                        const data = await response.json();
                        if (!response.ok) {
                            this.showNotification(this.extractErrorMessage(data, 'Gagal mengubah status objek.'), 'error');
                            return;
                        }

                        this.replaceCategoryInState(data.category);
                        this.showNotification(data.message || 'Status objek diperbarui.', 'success');
                    } catch (err) {
                        console.error(err);
                        this.showNotification('Terjadi gangguan jaringan.', 'error');
                    } finally {
                        this.busyKey = null;
                    }
                },

                async confirmDeleteObject(cat, obj) {
                    if (!cat || !obj || this.busyKey) return;
                    if (Number(obj.reports_count || 0) > 0) {
                        this.showNotification(`Objek "${obj.nama}" tercatat pada ${obj.reports_count} laporan. Nonaktifkan saja.`, 'error');
                        this.confirmDeleteObjectIndex = null;
                        return;
                    }

                    this.busyKey = `del-obj-${cat.id}-${obj.index}`;
                    try {
                        const response = await fetch(`/category/${cat.id}/objects/${obj.index}`, {
                            method: 'DELETE',
                            headers: {
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': this.csrfToken,
                            },
                        });

                        const data = await response.json();
                        if (!response.ok) {
                            this.showNotification(this.extractErrorMessage(data, 'Gagal menghapus objek.'), 'error');
                            return;
                        }

                        this.replaceCategoryInState(data.category);
                        this.confirmDeleteObjectIndex = null;
                        if (this.editingObjectIndex === obj.index) {
                            this.editingObjectIndex = null;
                        }
                        this.showNotification(data.message || 'Objek dihapus.', 'success');
                    } catch (err) {
                        console.error(err);
                        this.showNotification('Terjadi gangguan jaringan.', 'error');
                    } finally {
                        this.busyKey = null;
                    }
                },

                extractErrorMessage(data, fallback) {
                    if (data && data.errors && typeof data.errors === 'object') {
                        const firstKey = Object.keys(data.errors)[0];
                        if (firstKey && Array.isArray(data.errors[firstKey]) && data.errors[firstKey][0]) {
                            return data.errors[firstKey][0];
                        }
                    }
                    return data && data.message ? data.message : fallback;
                },

                showNotification(message, type = 'success') {
                    const toast = document.createElement('div');
                    toast.className = `fixed bottom-5 right-5 z-50 px-3.5 py-2 rounded-lg border-2 border-neutral-900 shadow-[3px_3px_0_#171717] text-xs font-black text-white transition-all duration-300 ${
                        type === 'success' ? 'bg-emerald-600' : 'bg-red-600'
                    }`;
                    toast.textContent = message;
                    document.body.appendChild(toast);

                    setTimeout(() => {
                        toast.style.opacity = '0';
                        setTimeout(() => toast.remove(), 250);
                    }, 2400);
                },
            };
        };
    </script>

    <div class="flex h-full w-full flex-1 flex-col gap-3.5"
         x-data="categoryManager()"
         @keydown.window.escape="handleEscape()">

        <!-- ================= 1. TOP BAR MINIMALIS TERPADU ================= -->
        <div class="rounded-xl border-2 border-neutral-300 bg-white px-4 py-3 shadow-[3px_3px_0_#d4d4d8] dark:border-neutral-700 dark:bg-neutral-800 dark:shadow-none">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                <!-- Judul & Ringkasan Ringkas -->
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="text-base sm:text-lg font-black uppercase tracking-tight text-neutral-900 dark:text-neutral-100">
                        Kelola Kategori
                    </h1>
                    <span class="rounded-md border border-emerald-300 bg-emerald-50 px-2 py-0.5 font-mono text-[11px] font-bold text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300"
                          x-text="`${activeCategoriesCount}/${categories.length} Kategori`"></span>
                    <span class="rounded-md border border-indigo-200 bg-indigo-50 px-2 py-0.5 font-mono text-[11px] font-bold text-indigo-700 dark:border-indigo-800 dark:bg-indigo-950/50 dark:text-indigo-300"
                          x-text="`${activeObjectsCount}/${totalObjectsCount} Objek`"></span>
                </div>

                <!-- Filter Segmented, Pencarian, & Tombol + Kategori -->
                <div class="flex flex-wrap items-center gap-2">
                    <!-- Segmented Filter Area -->
                    <div class="inline-flex rounded-lg border border-neutral-300 bg-neutral-100 p-0.5 dark:border-neutral-700 dark:bg-neutral-900">
                        <template x-for="area in ['Semua', 'Indoor', 'Outdoor']" :key="'area-' + area">
                            <button type="button"
                                    @click="areaFilter = area; resetInlineStates()"
                                    :class="areaFilter === area
                                        ? 'bg-neutral-900 text-white shadow-xs dark:bg-indigo-600'
                                        : 'text-neutral-600 hover:text-neutral-900 dark:text-neutral-400 dark:hover:text-white'"
                                    class="rounded-md px-2.5 py-1 text-[11px] font-bold transition-colors cursor-pointer"
                                    x-text="area">
                            </button>
                        </template>
                    </div>

                    <!-- Segmented Filter Status -->
                    <div class="inline-flex rounded-lg border border-neutral-300 bg-neutral-100 p-0.5 dark:border-neutral-700 dark:bg-neutral-900">
                        <template x-for="st in ['Semua', 'Aktif', 'Nonaktif']" :key="'st-' + st">
                            <button type="button"
                                    @click="statusFilter = st; resetInlineStates()"
                                    :class="statusFilter === st
                                        ? 'bg-white text-neutral-900 shadow-xs dark:bg-neutral-700 dark:text-white'
                                        : 'text-neutral-500 hover:text-neutral-900 dark:text-neutral-400 dark:hover:text-white'"
                                    class="rounded-md px-2 py-1 text-[11px] font-bold transition-colors cursor-pointer"
                                    x-text="st">
                            </button>
                        </template>
                    </div>

                    <!-- Pencarian Cepat -->
                    <div class="relative flex-1 sm:flex-initial sm:w-56">
                        <input type="text"
                               x-model="searchQuery"
                               @input="showAllObjectsWhenSearching = false"
                               placeholder="Cari kategori / objek..."
                               class="w-full rounded-lg border border-neutral-300 bg-neutral-50 px-3 py-1.5 pr-7 text-xs font-medium text-neutral-900 focus:border-neutral-900 focus:bg-white focus:outline-none dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100" />
                        <button type="button"
                                x-show="searchQuery"
                                x-cloak
                                @click="searchQuery = ''; showAllObjectsWhenSearching = false"
                                class="absolute inset-y-0 right-2 flex items-center text-xs font-bold text-neutral-400 hover:text-neutral-700 cursor-pointer">
                            ✕
                        </button>
                    </div>

                    <!-- Tambah Kategori Baru -->
                    <button type="button"
                            @click="openAddCategoryModal()"
                            class="inline-flex items-center gap-1 rounded-lg border-2 border-neutral-900 bg-indigo-600 px-3 py-1.5 text-xs font-black uppercase tracking-wide text-white shadow-[2px_2px_0_#171717] hover:bg-indigo-700 transition-all cursor-pointer">
                        <span>+ Kategori</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- ================= 2. WORKSPACE 2-PANEL: KATEGORI (KIRI) & OBJEK KERUSAKAN (KANAN) ================= -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-start">

            <!-- ── PANEL KIRI: DAFTAR KATEGORI ── -->
            <div class="lg:col-span-4 rounded-xl border-2 border-neutral-300 bg-white shadow-[3px_3px_0_#d4d4d8] dark:border-neutral-700 dark:bg-neutral-800 dark:shadow-none overflow-hidden">
                <div class="flex items-center justify-between px-3.5 py-2.5 border-b border-neutral-200 bg-neutral-50/80 dark:border-neutral-700 dark:bg-neutral-900/50">
                    <span class="text-[11px] font-black uppercase tracking-wider text-neutral-500 dark:text-neutral-400">
                        Kategori Fasilitas
                    </span>
                    <span class="font-mono text-[11px] font-bold text-neutral-500 dark:text-neutral-400"
                          x-text="`${filteredCategories.length} kategori`"></span>
                </div>

                <div class="divide-y divide-neutral-100 dark:divide-neutral-700/70" x-show="filteredCategories.length > 0">
                    <template x-for="cat in filteredCategories" :key="'cat-nav-' + cat.id">
                        <div @click="selectCategory(cat.id)"
                             :class="activeCategory && Number(activeCategory.id) === Number(cat.id)
                                 ? 'border-l-4 border-l-indigo-600 bg-indigo-50/70 dark:border-l-indigo-400 dark:bg-indigo-950/35'
                                 : 'border-l-4 border-l-transparent hover:bg-neutral-50 dark:hover:bg-neutral-700/35'"
                             class="flex items-center justify-between gap-2.5 px-3.5 py-2.5 transition-colors cursor-pointer">

                            <div class="flex items-center gap-2.5 min-w-0 flex-1">
                                <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-neutral-300 bg-white text-sm dark:border-neutral-600 dark:bg-neutral-900"
                                      x-text="cat.icon || '📁'"></span>

                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-1.5">
                                        <p class="text-xs sm:text-[13px] font-extrabold text-neutral-900 dark:text-neutral-100 truncate"
                                           :class="!cat.is_active ? 'line-through opacity-55' : ''"
                                           x-text="cat.nama"></p>
                                    </div>

                                    <div class="mt-0.5 flex flex-wrap items-center gap-1.5 text-[10px]">
                                        <span :class="cat.is_outdoor
                                                ? 'border-emerald-300 bg-emerald-50 text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300'
                                                : 'border-indigo-200 bg-indigo-50 text-indigo-700 dark:border-indigo-800 dark:bg-indigo-950/50 dark:text-indigo-300'"
                                              class="rounded border px-1.5 py-0.2 font-bold uppercase tracking-wide"
                                              x-text="cat.is_outdoor ? 'Outdoor' : 'Indoor'"></span>

                                        <span class="font-mono font-semibold text-neutral-500 dark:text-neutral-400"
                                              x-text="`${activeObjectsOf(cat)}/${(cat.objects || []).length} objek`"></span>

                                        <template x-if="searchQuery.trim() && matchingObjectsCount(cat) > 0">
                                            <span class="rounded bg-amber-200 px-1.5 py-0.2 font-bold text-neutral-900 dark:bg-amber-400"
                                                  x-text="`${matchingObjectsCount(cat)} cocok`"></span>
                                        </template>
                                    </div>
                                </div>
                            </div>

                            <!-- Switch Aktif/Nonaktif 1-Klik -->
                            <div class="shrink-0" @click.stop>
                                <button type="button"
                                        role="switch"
                                        :aria-checked="(!!cat.is_active).toString()"
                                        @click="toggleCategoryStatus(cat)"
                                        :disabled="busyKey === ('toggle-cat-' + cat.id)"
                                        :title="cat.is_active ? 'Nonaktifkan kategori' : 'Aktifkan kategori'"
                                        :class="cat.is_active
                                            ? 'bg-emerald-500 dark:bg-emerald-600'
                                            : 'bg-neutral-300 dark:bg-neutral-600'"
                                        class="relative inline-flex h-5 w-9 shrink-0 items-center rounded-full transition-colors cursor-pointer disabled:opacity-50">
                                    <span :class="cat.is_active ? 'translate-x-4.5' : 'translate-x-0.5'"
                                          class="inline-block h-4 w-4 transform rounded-full bg-white shadow-xs transition-transform"></span>
                                </button>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Empty State Panel Kiri -->
                <div x-show="filteredCategories.length === 0"
                     x-cloak
                     class="p-6 text-center space-y-2">
                    <p class="text-xs font-semibold text-neutral-500 dark:text-neutral-400">
                        Tidak ada kategori yang sesuai filter.
                    </p>
                    <button type="button"
                            x-show="hasActiveFilter"
                            @click="resetFilters()"
                            class="rounded-md border border-neutral-300 bg-white px-2.5 py-1 text-[11px] font-bold text-neutral-700 hover:border-neutral-900 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-300 cursor-pointer">
                        Reset Filter
                    </button>
                </div>
            </div>

            <!-- ── PANEL KANAN: SUBKATEGORI & OBJEK KERUSAKAN ── -->
            <div class="lg:col-span-8 rounded-xl border-2 border-neutral-300 bg-white shadow-[3px_3px_0_#d4d4d8] dark:border-neutral-700 dark:bg-neutral-800 dark:shadow-none overflow-hidden">

                <template x-if="activeCategory">
                    <div>
                        <!-- Header Detail Kategori Terpilih -->
                        <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3 p-4 border-b border-neutral-200 bg-neutral-50/60 dark:border-neutral-700 dark:bg-neutral-900/40">
                            <div class="flex items-start gap-3 min-w-0">
                                <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border-2 border-neutral-900 bg-amber-50 text-lg shadow-[2px_2px_0_#171717] dark:border-neutral-600 dark:bg-neutral-900 dark:shadow-none"
                                      x-text="activeCategory.icon || '📁'"></span>

                                <div class="min-w-0 space-y-1">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <h2 class="text-sm sm:text-base font-black text-neutral-900 dark:text-neutral-100"
                                            :class="!activeCategory.is_active ? 'line-through opacity-60' : ''"
                                            x-text="activeCategory.nama"></h2>

                                        <span :class="activeCategory.is_outdoor
                                                ? 'border-emerald-300 bg-emerald-50 text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300'
                                                : 'border-indigo-200 bg-indigo-50 text-indigo-700 dark:border-indigo-800 dark:bg-indigo-950/50 dark:text-indigo-300'"
                                              class="rounded border px-2 py-0.5 text-[10px] font-extrabold uppercase tracking-wide"
                                              x-text="activeCategory.is_outdoor ? 'Outdoor · Tanpa Lantai/Ruang' : 'Indoor · Tampil Lantai & Ruang'"></span>

                                        <span :class="activeCategory.is_active
                                                ? 'border-emerald-300 bg-emerald-50 text-emerald-800 dark:border-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-300'
                                                : 'border-neutral-300 bg-neutral-200/70 text-neutral-600 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-400'"
                                              class="rounded border px-1.5 py-0.5 text-[10px] font-bold uppercase"
                                              x-text="activeCategory.is_active ? 'Aktif' : 'Nonaktif'"></span>

                                        <template x-if="Number(activeCategory.reports_count || 0) > 0">
                                            <span class="rounded border border-neutral-200 bg-white px-1.5 py-0.5 font-mono text-[10px] font-bold text-neutral-600 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-400"
                                                  x-text="`${activeCategory.reports_count} laporan`"></span>
                                        </template>
                                    </div>

                                    <p x-show="activeCategory.hint"
                                       class="text-xs text-neutral-500 dark:text-neutral-400 leading-relaxed"
                                       x-text="activeCategory.hint"></p>
                                </div>
                            </div>

                            <!-- Aksi Kategori Terpilih -->
                            <div class="flex items-center gap-1.5 shrink-0">
                                <button type="button"
                                        @click="openEditCategoryModal(activeCategory)"
                                        class="rounded-lg border border-neutral-300 bg-white px-2.5 py-1.5 text-xs font-bold text-neutral-700 hover:border-neutral-900 hover:text-neutral-900 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-200 cursor-pointer">
                                    Edit Kategori
                                </button>

                                <template x-if="Number(activeCategory.reports_count || 0) === 0">
                                    <div class="inline-flex items-center gap-1">
                                        <button type="button"
                                                x-show="confirmDeleteCategoryId !== activeCategory.id"
                                                @click="confirmDeleteCategoryId = activeCategory.id"
                                                class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1.5 text-xs font-bold text-red-600 hover:bg-red-600 hover:text-white dark:border-red-900/60 dark:bg-red-950/40 dark:text-red-300 transition-colors cursor-pointer">
                                            Hapus
                                        </button>

                                        <template x-if="confirmDeleteCategoryId === activeCategory.id">
                                            <div class="inline-flex items-center gap-1 rounded-lg border border-red-400 bg-red-50 px-2 py-1 dark:border-red-800 dark:bg-red-950/60">
                                                <span class="text-[11px] font-bold text-red-700 dark:text-red-300">Hapus?</span>
                                                <button type="button"
                                                        @click="confirmDeleteCategory(activeCategory)"
                                                        :disabled="busyKey === ('del-cat-' + activeCategory.id)"
                                                        class="rounded bg-red-600 px-2 py-0.5 text-[11px] font-black text-white hover:bg-red-700 cursor-pointer">
                                                    Ya
                                                </button>
                                                <button type="button"
                                                        @click="confirmDeleteCategoryId = null"
                                                        class="rounded px-1.5 py-0.5 text-[11px] font-bold text-neutral-600 hover:text-neutral-900 dark:text-neutral-300 cursor-pointer">
                                                    Batal
                                                </button>
                                            </div>
                                        </template>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <!-- Bar Tambah Cepat Subkategori / Objek Kerusakan -->
                        <div class="px-4 py-3 border-b border-neutral-200 bg-white dark:border-neutral-700 dark:bg-neutral-800 space-y-2">
                            <form @submit.prevent="quickAddObject()" class="flex items-center gap-2">
                                <input type="text"
                                       x-model="newObjectInput"
                                       @input="addObjectError = ''"
                                       maxlength="500"
                                       :placeholder="`Tambah objek kerusakan di ${activeCategory.nama} (pisahkan koma untuk banyak)...`"
                                       class="flex-1 min-w-0 rounded-lg border border-neutral-300 bg-neutral-50 px-3 py-2 text-xs font-medium text-neutral-900 focus:border-neutral-900 focus:bg-white focus:outline-none dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100" />
                                <button type="submit"
                                        :disabled="!(newObjectInput || '').trim() || busyKey === ('add-obj-' + activeCategory.id)"
                                        class="shrink-0 rounded-lg border-2 border-neutral-900 bg-neutral-900 px-3.5 py-2 text-xs font-black uppercase tracking-wide text-white hover:bg-neutral-800 disabled:opacity-40 disabled:cursor-not-allowed dark:border-indigo-500 dark:bg-indigo-600 cursor-pointer">
                                    <span x-text="busyKey === ('add-obj-' + activeCategory.id) ? 'Menambah...' : '+ Tambah Objek'"></span>
                                </button>
                            </form>

                            <p x-show="addObjectError"
                               x-cloak
                               class="rounded-md border border-red-300 bg-red-50 px-2.5 py-1.5 text-[11px] font-bold text-red-700 dark:border-red-800 dark:bg-red-950/50 dark:text-red-300"
                               x-text="addObjectError"></p>
                        </div>

                        <!-- Header Daftar Objek Kerusakan -->
                        <div class="flex items-center justify-between px-4 py-2 bg-neutral-50/70 border-b border-neutral-100 dark:bg-neutral-900/30 dark:border-neutral-700/60">
                            <span class="text-[10px] font-black uppercase tracking-wider text-neutral-500 dark:text-neutral-400">
                                Subkategori / Objek Kerusakan
                            </span>

                            <div class="flex items-center gap-2 text-[11px]">
                                <template x-if="searchQuery.trim() && displayedObjects.length < (activeCategory.objects || []).length">
                                    <button type="button"
                                            @click="showAllObjectsWhenSearching = true"
                                            class="font-bold text-indigo-600 hover:underline dark:text-indigo-400 cursor-pointer">
                                        Tampilkan semua (<span x-text="(activeCategory.objects || []).length"></span>)
                                    </button>
                                </template>
                                <span class="font-mono text-[11px] font-bold text-neutral-500 dark:text-neutral-400"
                                      x-text="`${activeObjectsOf(activeCategory)} aktif / ${(activeCategory.objects || []).length} objek`"></span>
                            </div>
                        </div>

                        <!-- Baris-Baris Objek Kerusakan (Inline Edit, Toggle, & Hapus Tanpa Modal Kedua) -->
                        <div class="divide-y divide-neutral-100 dark:divide-neutral-700/70">
                            <template x-if="displayedObjects.length === 0">
                                <div class="p-8 text-center text-xs font-semibold text-neutral-400">
                                    Belum ada objek kerusakan pada kategori ini. Ketik nama objek pada kolom di atas lalu tekan Enter.
                                </div>
                            </template>

                            <template x-for="obj in displayedObjects" :key="`obj-row-${activeCategory.id}-${obj.index}`">
                                <div class="px-4 py-2.5 hover:bg-neutral-50/80 dark:hover:bg-neutral-700/25 transition-colors">

                                    <!-- MODE TAMPIL NORMAL -->
                                    <div x-show="editingObjectIndex !== obj.index"
                                         class="flex items-center justify-between gap-3">
                                        <div class="flex items-center gap-3 min-w-0 flex-1">
                                            <!-- Switch Aktif / Nonaktif Objek -->
                                            <button type="button"
                                                    role="switch"
                                                    :aria-checked="(!!obj.is_active).toString()"
                                                    @click="toggleObjectStatus(activeCategory, obj)"
                                                    :disabled="busyKey === `toggle-obj-${activeCategory.id}-${obj.index}`"
                                                    :title="obj.is_active ? `Nonaktifkan ${obj.nama}` : `Aktifkan ${obj.nama}`"
                                                    :class="obj.is_active
                                                        ? 'bg-emerald-500 dark:bg-emerald-600'
                                                        : 'bg-neutral-300 dark:bg-neutral-600'"
                                                    class="relative inline-flex h-4.5 w-8 shrink-0 items-center rounded-full transition-colors cursor-pointer disabled:opacity-50">
                                                <span :class="obj.is_active ? 'translate-x-4' : 'translate-x-0.5'"
                                                      class="inline-block h-3.5 w-3.5 transform rounded-full bg-white shadow-xs transition-transform"></span>
                                            </button>

                                            <!-- Nama Objek (Klik untuk Edit Cepat) -->
                                            <button type="button"
                                                    @click="startObjectEdit(activeCategory, obj)"
                                                    :class="[
                                                        !obj.is_active ? 'line-through text-neutral-400 dark:text-neutral-500' : 'text-neutral-900 dark:text-neutral-100',
                                                        isObjectMatchedBySearch(obj) ? 'bg-amber-100 px-1.5 py-0.5 rounded dark:bg-amber-500/20' : ''
                                                    ]"
                                                    class="text-xs sm:text-[13px] font-bold text-left hover:text-indigo-600 dark:hover:text-indigo-400 truncate cursor-pointer"
                                                    x-text="obj.nama">
                                            </button>

                                            <template x-if="Number(obj.reports_count || 0) > 0">
                                                <span class="shrink-0 rounded border border-neutral-200 bg-neutral-100 px-1.5 py-0.5 font-mono text-[10px] font-bold text-neutral-500 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-400"
                                                      :title="`Tercatat pada ${obj.reports_count} laporan`"
                                                      x-text="`${obj.reports_count} laporan`"></span>
                                            </template>
                                        </div>

                                        <!-- Aksi Objek: Edit Inline & Hapus 1-Baris -->
                                        <div class="flex items-center gap-1.5 shrink-0">
                                            <button type="button"
                                                    @click="startObjectEdit(activeCategory, obj)"
                                                    class="rounded border border-neutral-300 bg-white px-2 py-1 text-[11px] font-bold text-neutral-700 hover:border-neutral-900 hover:text-neutral-900 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-300 cursor-pointer">
                                                Edit
                                            </button>

                                            <template x-if="Number(obj.reports_count || 0) === 0">
                                                <div class="inline-flex items-center">
                                                    <button type="button"
                                                            x-show="confirmDeleteObjectIndex !== obj.index"
                                                            @click="confirmDeleteObjectIndex = obj.index"
                                                            class="rounded border border-red-200 bg-red-50 px-2 py-1 text-[11px] font-bold text-red-600 hover:bg-red-600 hover:text-white dark:border-red-900/60 dark:bg-red-950/40 dark:text-red-300 transition-colors cursor-pointer">
                                                        Hapus
                                                    </button>

                                                    <template x-if="confirmDeleteObjectIndex === obj.index">
                                                        <div class="inline-flex items-center gap-1 rounded border border-red-400 bg-red-50 px-1.5 py-0.5 dark:border-red-800 dark:bg-red-950/60">
                                                            <button type="button"
                                                                    @click="confirmDeleteObject(activeCategory, obj)"
                                                                    :disabled="busyKey === `del-obj-${activeCategory.id}-${obj.index}`"
                                                                    class="rounded bg-red-600 px-1.5 py-0.5 text-[10px] font-black text-white hover:bg-red-700 cursor-pointer">
                                                                Ya
                                                            </button>
                                                            <button type="button"
                                                                    @click="confirmDeleteObjectIndex = null"
                                                                    class="px-1 text-[10px] font-bold text-neutral-600 hover:text-neutral-900 dark:text-neutral-300 cursor-pointer">
                                                                Batal
                                                            </button>
                                                        </div>
                                                    </template>
                                                </div>
                                            </template>
                                        </div>
                                    </div>

                                    <!-- MODE EDIT INLINE (LANGSUNG DI BARIS TANPA MODAL) -->
                                    <form x-show="editingObjectIndex === obj.index"
                                          x-cloak
                                          @submit.prevent="saveInlineObjectEdit()"
                                          class="space-y-1.5">
                                        <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                                            <input type="text"
                                                   x-model="inlineObjectForm.nama"
                                                   maxlength="100"
                                                   required
                                                   placeholder="Nama objek kerusakan..."
                                                   class="flex-1 min-w-0 rounded-lg border-2 border-indigo-500 bg-white px-2.5 py-1.5 text-xs font-bold text-neutral-900 focus:outline-none dark:bg-neutral-900 dark:text-neutral-100" />

                                            <select x-model.number="inlineObjectForm.targetCategoryId"
                                                    title="Kategori induk"
                                                    class="sm:w-48 rounded-lg border border-neutral-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-neutral-700 focus:border-neutral-900 focus:outline-none dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-200">
                                                <template x-for="pCat in categories" :key="'move-cat-' + pCat.id">
                                                    <option :value="pCat.id"
                                                            :selected="Number(pCat.id) === Number(inlineObjectForm.targetCategoryId)"
                                                            x-text="pCat.nama"></option>
                                                </template>
                                            </select>

                                            <div class="flex items-center gap-1.5 shrink-0">
                                                <button type="submit"
                                                        :disabled="busyKey === 'save-object'"
                                                        class="rounded-lg border border-neutral-900 bg-indigo-600 px-3 py-1.5 text-[11px] font-black uppercase text-white hover:bg-indigo-700 disabled:opacity-50 cursor-pointer">
                                                    Simpan
                                                </button>
                                                <button type="button"
                                                        @click="cancelObjectEdit()"
                                                        class="rounded-lg border border-neutral-300 bg-white px-2.5 py-1.5 text-[11px] font-bold text-neutral-600 hover:bg-neutral-100 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-300 cursor-pointer">
                                                    Batal
                                                </button>
                                            </div>
                                        </div>

                                        <p x-show="inlineObjectError"
                                           class="text-[11px] font-bold text-red-600 dark:text-red-400"
                                           x-text="inlineObjectError"></p>
                                    </form>

                                </div>
                            </template>
                        </div>
                    </div>
                </template>

                <!-- Empty State Panel Kanan Bila Tidak Ada Kategori -->
                <div x-show="!activeCategory"
                     x-cloak
                     class="p-10 text-center text-xs font-semibold text-neutral-500 dark:text-neutral-400">
                    Pilih atau tambahkan kategori fasilitas untuk mengelola daftar objek kerusakan.
                </div>
            </div>
        </div>

        <!-- ================= 3. MODAL TUNGGAL MINIMALIS: TAMBAH / EDIT KATEGORI ================= -->
        <div x-show="showCategoryModal"
             x-transition.opacity
             x-cloak
             class="fixed inset-0 z-50 flex items-center justify-center bg-black/55 p-4">
            <div @click.away="closeCategoryModal()"
                 class="w-full max-w-md rounded-xl border-2 border-neutral-900 bg-white p-5 shadow-[6px_6px_0_#171717] dark:border-neutral-600 dark:bg-neutral-800 space-y-3.5 text-xs">

                <div class="flex items-center justify-between pb-2.5 border-b border-neutral-200 dark:border-neutral-700">
                    <h3 class="text-sm font-black uppercase tracking-wide text-neutral-900 dark:text-neutral-100"
                        x-text="isEditCategory ? 'Edit Kategori' : 'Tambah Kategori Baru'"></h3>
                    <button type="button"
                            @click="closeCategoryModal()"
                            class="inline-flex h-6 w-6 items-center justify-center rounded-md text-xs font-bold text-neutral-500 hover:bg-neutral-100 hover:text-neutral-900 dark:hover:bg-neutral-700 cursor-pointer">
                        ✕
                    </button>
                </div>

                <div x-show="categoryModalError"
                     x-cloak
                     class="rounded-lg border-2 border-red-600 bg-red-50 p-2.5 text-xs font-bold text-red-700 dark:bg-red-950/50 dark:text-red-300"
                     x-text="categoryModalError"></div>

                <form @submit.prevent="saveCategory()" class="space-y-3">
                    <div class="grid grid-cols-4 gap-2.5">
                        <div class="col-span-3">
                            <label class="block text-[11px] font-bold text-neutral-700 dark:text-neutral-300 mb-1">
                                Nama Kategori <span class="text-red-500">*</span>
                            </label>
                            <input type="text"
                                   x-model="categoryForm.nama"
                                   required
                                   maxlength="150"
                                   placeholder="Misal: Kelistrikan, Lampu & AC"
                                   class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 font-semibold text-neutral-900 focus:border-neutral-900 focus:outline-none dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100" />
                        </div>

                        <div>
                            <label class="block text-[11px] font-bold text-neutral-700 dark:text-neutral-300 mb-1">
                                Ikon
                            </label>
                            <input type="text"
                                   x-model="categoryForm.icon"
                                   maxlength="10"
                                   placeholder="⚡"
                                   class="w-full rounded-lg border border-neutral-300 bg-white px-2.5 py-2 text-center text-sm text-neutral-900 focus:border-neutral-900 focus:outline-none dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100" />
                        </div>
                    </div>

                    <!-- Pilihan Cepat Ikon -->
                    <div class="flex flex-wrap items-center gap-1">
                        <template x-for="ic in iconPresets" :key="'ic-' + ic">
                            <button type="button"
                                    @click="categoryForm.icon = ic"
                                    :class="categoryForm.icon === ic
                                        ? 'border-neutral-900 bg-amber-100 dark:border-indigo-400 dark:bg-indigo-950'
                                        : 'border-neutral-200 bg-neutral-50 hover:border-neutral-400 dark:border-neutral-700 dark:bg-neutral-900'"
                                    class="inline-flex h-7 w-7 items-center justify-center rounded-md border text-sm transition cursor-pointer"
                                    x-text="ic"></button>
                        </template>
                    </div>

                    <!-- Pilihan Tipe Area (Indoor vs Outdoor) -->
                    <div>
                        <label class="block text-[11px] font-bold text-neutral-700 dark:text-neutral-300 mb-1">
                            Tipe Lokasi <span class="text-red-500">*</span>
                        </label>
                        <div class="grid grid-cols-2 gap-2">
                            <button type="button"
                                    @click="categoryForm.area_type = 'Indoor'"
                                    :class="categoryForm.area_type === 'Indoor'
                                        ? 'border-2 border-neutral-900 bg-indigo-50 text-indigo-950 dark:border-indigo-400 dark:bg-indigo-950/60 dark:text-white'
                                        : 'border border-neutral-300 bg-white text-neutral-600 hover:border-neutral-900 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300'"
                                    class="rounded-lg p-2.5 text-left transition cursor-pointer">
                                <span class="block font-black text-xs">Indoor</span>
                                <span class="block text-[10px] opacity-80 mt-0.5">Tampil Lantai &amp; Ruangan</span>
                            </button>

                            <button type="button"
                                    @click="categoryForm.area_type = 'Outdoor'"
                                    :class="categoryForm.area_type === 'Outdoor'
                                        ? 'border-2 border-neutral-900 bg-emerald-50 text-emerald-950 dark:border-emerald-400 dark:bg-emerald-950/60 dark:text-white'
                                        : 'border border-neutral-300 bg-white text-neutral-600 hover:border-neutral-900 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-300'"
                                    class="rounded-lg p-2.5 text-left transition cursor-pointer">
                                <span class="block font-black text-xs">Outdoor</span>
                                <span class="block text-[10px] opacity-80 mt-0.5">Tanpa Lantai &amp; Ruangan</span>
                            </button>
                        </div>
                    </div>

                    <div>
                        <label class="block text-[11px] font-bold text-neutral-700 dark:text-neutral-300 mb-1">
                            Keterangan Cakupan <span class="font-normal text-neutral-400">(Opsional)</span>
                        </label>
                        <input type="text"
                               x-model="categoryForm.hint"
                               maxlength="255"
                               placeholder="Ringkasan singkat cakupan fasilitas..."
                               class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-1.5 text-neutral-900 focus:border-neutral-900 focus:outline-none dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100" />
                    </div>

                    <div x-show="!isEditCategory">
                        <label class="block text-[11px] font-bold text-neutral-700 dark:text-neutral-300 mb-1">
                            Objek Kerusakan Awal <span class="font-normal text-neutral-400">(Opsional, pisahkan koma)</span>
                        </label>
                        <input type="text"
                               x-model="categoryForm.initial_objects"
                               placeholder="Contoh: APAR, Hydrant, Alarm Kebakaran"
                               class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-1.5 text-neutral-900 focus:border-neutral-900 focus:outline-none dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-100" />
                    </div>

                    <label class="flex items-center justify-between gap-2 rounded-lg border border-neutral-200 bg-neutral-50 px-3 py-2 dark:border-neutral-700 dark:bg-neutral-900 cursor-pointer">
                        <div>
                            <span class="block font-bold text-neutral-900 dark:text-white">Aktif di Formulir Pelaporan</span>
                            <span class="block text-[10px] text-neutral-500">Nonaktifkan jika kategori sedang tidak dipakai</span>
                        </div>
                        <input type="checkbox"
                               x-model="categoryForm.is_active"
                               class="h-4 w-4 rounded text-indigo-600 focus:ring-0" />
                    </label>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-neutral-200 dark:border-neutral-700">
                        <button type="button"
                                @click="closeCategoryModal()"
                                class="rounded-lg border border-neutral-300 bg-white px-3.5 py-1.5 font-bold text-neutral-700 hover:bg-neutral-100 dark:border-neutral-600 dark:bg-neutral-900 dark:text-neutral-300 cursor-pointer">
                            Batal
                        </button>
                        <button type="submit"
                                :disabled="busyKey === 'save-category'"
                                class="rounded-lg border-2 border-neutral-900 bg-indigo-600 px-4 py-1.5 font-black uppercase tracking-wide text-white shadow-[2px_2px_0_#171717] hover:bg-indigo-700 disabled:opacity-50 cursor-pointer">
                            <span x-text="busyKey === 'save-category' ? 'Menyimpan...' : 'Simpan'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</x-layouts::app>
