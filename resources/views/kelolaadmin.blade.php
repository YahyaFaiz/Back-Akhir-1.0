<x-layouts::app :title="__('Kelola Admin')">
    <!-- ================= LOGIKA STATE ALPINE.JS ================= -->
    <script>
        window.adminManager = function(initialAdmins, faculties, allStudyPrograms, currentUser, assignableRoles, initialLogs) {
            return {
                // ─── State ──────────────────────────────────────────────────
                openModal: false,
                isEditMode: false,
                editingAdminId: null,
                editingAdmin: null,
                errors: {},
                globalError: '',
                isSubmitting: false,

                searchAdmin: '',
                searchLog: '',
                perPage: 10,
                currentPage: 1,

                form: {
                    name: '',
                    email: '',
                    password: '',
                    password_confirmation: '',
                    role: '',
                    faculty_id: '',
                    study_program_id: '',
                    is_active: true
                },

                admins: initialAdmins || [],
                faculties: faculties || [],
                allStudyPrograms: allStudyPrograms || [],
                currentUser: currentUser || {},
                assignableRoles: assignableRoles || {},
                logs: initialLogs || [],

                // ─── Computed Properties ────────────────────────────────────

                get onlineCount() {
                    return this.admins.filter(a => a.isOnline).length;
                },

                get filteredAdmins() {
                    if (!this.searchAdmin.trim()) return this.admins;
                    const q = this.searchAdmin.toLowerCase();
                    return this.admins.filter(a =>
                        (a.nama || '').toLowerCase().includes(q) ||
                        (a.email || '').toLowerCase().includes(q) ||
                        (a.instansi || '').toLowerCase().includes(q) ||
                        (a.role || '').toLowerCase().includes(q)
                    );
                },

                get paginatedAdmins() {
                    const start = (this.currentPage - 1) * this.perPage;
                    return this.filteredAdmins.slice(start, start + this.perPage);
                },

                get maxPage() {
                    return Math.ceil(this.filteredAdmins.length / this.perPage) || 1;
                },

                get startData() {
                    return this.filteredAdmins.length === 0 ? 0 : (this.currentPage - 1) * this.perPage + 1;
                },

                get endData() {
                    return Math.min(this.currentPage * this.perPage, this.filteredAdmins.length);
                },

                get filteredLogs() {
                    if (!this.searchLog.trim()) return this.logs;
                    const q = this.searchLog.toLowerCase();
                    return this.logs.filter(l =>
                        (l.user || '').toLowerCase().includes(q) ||
                        (l.aksi || '').toLowerCase().includes(q)
                    );
                },

                get filteredStudyPrograms() {
                    if (!this.form.faculty_id) return [];
                    const fid = parseInt(this.form.faculty_id);
                    return this.allStudyPrograms.filter(sp => sp.faculty_id === fid);
                },

                get showFacultyField() {
                    return this.form.role === 'admin_fakultas' || this.form.role === 'admin_prodi';
                },

                get showStudyProgramField() {
                    return this.form.role === 'admin_prodi';
                },

                get canCreate() {
                    return Object.keys(this.assignableRoles).length > 0;
                },

                // ─── Permission Helpers ─────────────────────────────────────

                roleHierarchy: { 'super_admin': 3, 'admin_fakultas': 2, 'admin_prodi': 1 },

                canEdit(admin) {
                    if (admin.id === this.currentUser.id) return false;
                    const myLevel = this.roleHierarchy[this.currentUser.role] || 0;
                    const theirLevel = this.roleHierarchy[admin.roleKey] || 0;
                    if (this.currentUser.role === 'super_admin') return true;
                    return myLevel > theirLevel;
                },

                canDelete(admin) {
                    return this.canEdit(admin);
                },

                // ─── UI Helpers ─────────────────────────────────────────────

                getRoleBadgeClass(roleKey) {
                    switch (roleKey) {
                        case 'super_admin':
                            return 'bg-purple-50 text-purple-700 ring-purple-700/10 dark:bg-purple-400/10 dark:text-purple-400';
                        case 'admin_fakultas':
                            return 'bg-blue-50 text-blue-700 ring-blue-700/10 dark:bg-blue-400/10 dark:text-blue-400';
                        case 'admin_prodi':
                            return 'bg-emerald-50 text-emerald-700 ring-emerald-700/10 dark:bg-emerald-400/10 dark:text-emerald-400';
                        default:
                            return 'bg-neutral-50 text-neutral-700 ring-neutral-700/10';
                    }
                },

                // ─── Form Handlers ──────────────────────────────────────────

                onRoleChange() {
                    if (this.form.role === 'super_admin') {
                        this.form.faculty_id = '';
                        this.form.study_program_id = '';
                    } else if (this.form.role === 'admin_fakultas') {
                        this.form.study_program_id = '';
                        if (this.currentUser.role === 'admin_fakultas') {
                            this.form.faculty_id = this.currentUser.faculty_id || '';
                        }
                    } else if (this.form.role === 'admin_prodi') {
                        if (this.currentUser.role === 'admin_fakultas') {
                            this.form.faculty_id = this.currentUser.faculty_id || '';
                        }
                    }
                },

                onFacultyChange() {
                    this.form.study_program_id = '';
                },

                openAddModal() {
                    this.isEditMode = false;
                    this.editingAdminId = null;
                    this.editingAdmin = null;
                    this.errors = {};
                    this.globalError = '';

                    const firstRole = Object.keys(this.assignableRoles)[0] || '';
                    this.form = {
                        name: '',
                        email: '',
                        password: '',
                        password_confirmation: '',
                        role: firstRole,
                        faculty_id: this.currentUser.role === 'admin_fakultas' ? (this.currentUser.faculty_id || '') : '',
                        study_program_id: '',
                        is_active: true
                    };
                    this.openModal = true;
                },

                openEditModal(admin) {
                    this.isEditMode = true;
                    this.editingAdminId = admin.id;
                    this.editingAdmin = admin;
                    this.errors = {};
                    this.globalError = '';

                    this.form = {
                        name: admin.nama,
                        email: admin.email,
                        password: '',
                        password_confirmation: '',
                        role: admin.roleKey,
                        faculty_id: admin.faculty_id || '',
                        study_program_id: admin.study_program_id || '',
                        is_active: admin.is_active
                    };
                    this.openModal = true;
                },

                // ─── CRUD Operations ────────────────────────────────────────

                async saveAdmin() {
                    if (this.isSubmitting) return;
                    this.isSubmitting = true;
                    this.errors = {};
                    this.globalError = '';

                    const url = this.isEditMode
                        ? `/admin/${this.editingAdminId}`
                        : '/admin';
                    const method = this.isEditMode ? 'PUT' : 'POST';

                    const payload = {
                        name: this.form.name,
                        email: this.form.email,
                        role: this.form.role,
                        faculty_id: this.showFacultyField ? (this.form.faculty_id || null) : null,
                        study_program_id: this.showStudyProgramField ? (this.form.study_program_id || null) : null,
                        is_active: this.form.is_active,
                    };

                    if (this.form.password) {
                        payload.password = this.form.password;
                        payload.password_confirmation = this.form.password_confirmation;
                    }

                    try {
                        const response = await fetch(url, {
                            method: method,
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                                'Accept': 'application/json',
                            },
                            body: JSON.stringify(payload),
                        });

                        const data = await response.json();

                        if (!response.ok) {
                            if (response.status === 422 && data.errors) {
                                this.errors = data.errors;
                            } else {
                                this.globalError = data.message || 'Terjadi kesalahan.';
                            }
                            return;
                        }

                        if (this.isEditMode) {
                            const index = this.admins.findIndex(a => a.id === this.editingAdminId);
                            if (index !== -1) {
                                this.admins[index] = data.admin;
                            }
                        } else {
                            this.admins.unshift(data.admin);
                        }

                        this.openModal = false;
                    } catch (error) {
                        this.globalError = 'Terjadi kesalahan jaringan. Silakan coba lagi.';
                        console.error(error);
                    } finally {
                        this.isSubmitting = false;
                    }
                },

                async deleteAdmin(admin) {
                    if (!confirm(`Apakah Anda yakin ingin menghapus akun ${admin.nama}?\n\nTindakan ini tidak dapat dibatalkan.`)) return;

                    try {
                        const response = await fetch(`/admin/${admin.id}`, {
                            method: 'DELETE',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                                'Accept': 'application/json',
                            },
                        });

                        const data = await response.json();

                        if (!response.ok) {
                            alert(data.message || 'Gagal menghapus admin.');
                            return;
                        }

                        this.admins = this.admins.filter(a => a.id !== admin.id);
                        if (this.openModal && this.editingAdminId === admin.id) {
                            this.openModal = false;
                        }
                    } catch (error) {
                        alert('Terjadi kesalahan jaringan.');
                        console.error(error);
                    }
                },

                deleteAdminFromModal() {
                    if (this.editingAdminId) {
                        const target = this.admins.find(a => a.id === this.editingAdminId);
                        if (target) {
                            this.deleteAdmin(target);
                        }
                    }
                },

                async toggleStatus(admin) {
                    const statusText = admin.is_active ? 'menonaktifkan' : 'mengaktifkan';
                    if (!confirm(`Apakah Anda yakin ingin ${statusText} akun ${admin.nama}?`)) return;

                    try {
                        const response = await fetch(`/admin/${admin.id}/toggle-status`, {
                            method: 'PATCH',
                            headers: {
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                                'Accept': 'application/json',
                            },
                        });

                        const data = await response.json();

                        if (!response.ok) {
                            alert(data.message || 'Gagal mengubah status.');
                            return;
                        }

                        admin.is_active = data.is_active;
                    } catch (error) {
                        alert('Terjadi kesalahan jaringan.');
                        console.error(error);
                    }
                },
            };
        };
    </script>

    <div class="flex h-full w-full flex-1 flex-col gap-4 rounded-xl"
        x-data="adminManager(
            {{ Js::from($adminsData) }},
            {{ Js::from($faculties) }},
            {{ Js::from($studyPrograms) }},
            {{ Js::from($currentUser) }},
            {{ Js::from($assignableRoles) }},
            {{ Js::from($logsData) }}
        )">

        <!-- ================= HEADER ================= -->
        <div class="rounded-xl border-2 border-neutral-300 bg-white p-5 shadow-[4px_4px_0_#d4d4d8] dark:border-neutral-700 dark:bg-neutral-800 dark:shadow-none">
            <div class="space-y-1">
                <h1 class="text-xl sm:text-2xl font-black uppercase tracking-tight text-neutral-900 dark:text-neutral-100">
                    DASHBOARD ADMIN / KELOLA ADMIN
                </h1>
                <p class="text-xs font-medium text-neutral-600 dark:text-neutral-400">
                    Manajemen akun operator, peran akses wilayah, dan riwayat aktivitas admin.
                </p>
            </div>
        </div>

        <!-- ================= 3 WIDGET CARDS (STATUS CEPAT) ================= -->
        <div class="grid auto-rows-min gap-4 md:grid-cols-3">
            <!-- Card 1: Total Admin/Operator -->
            <div
                class="flex flex-col justify-between rounded-xl border-2 border-neutral-300 bg-white p-6 shadow-[3px_3px_0_#d4d4d8] dark:border-neutral-700 dark:bg-neutral-800 dark:shadow-none">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-neutral-400 dark:text-neutral-500">
                        Total Admin & Operator
                    </p>
                    <h3 class="mt-2 text-3xl font-bold text-neutral-900 dark:text-neutral-100" x-text="admins.length">
                    </h3>
                </div>
                <div class="mt-4 text-xs text-neutral-400 dark:text-neutral-500">
                    Tersebar di berbagai Fakultas & Prodi UNTAN
                </div>
            </div>

            <!-- Card 2: Status Online Secara Real-time -->
            <div
                class="flex flex-col justify-between rounded-xl border-2 border-neutral-300 bg-white p-6 shadow-[3px_3px_0_#d4d4d8] dark:border-neutral-700 dark:bg-neutral-800 dark:shadow-none">
                <div>
                    <div class="flex items-center gap-2">
                        <p
                            class="text-xs font-semibold uppercase tracking-wider text-neutral-400 dark:text-neutral-500">
                            Sedang Aktif
                        </p>
                        <span class="flex h-2 w-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    </div>
                    <h3 class="mt-2 text-3xl font-bold text-neutral-900 dark:text-neutral-100" x-text="onlineCount">
                    </h3>
                </div>
                <div class="mt-4 text-xs text-emerald-600 dark:text-emerald-400">
                    ● <span x-text="onlineCount"></span> akun operator sedang membuka sistem
                </div>
            </div>

            <!-- Card 3: Jumlah Geofencing Poligon Aktif -->
            <div
                class="flex flex-col justify-between rounded-xl border-2 border-neutral-300 bg-white p-6 shadow-[3px_3px_0_#d4d4d8] dark:border-neutral-700 dark:bg-neutral-800 dark:shadow-none">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-neutral-400 dark:text-neutral-500">
                        Poligon Geofence Aktif
                    </p>
                    <h3 class="mt-2 text-3xl font-bold text-neutral-900 dark:text-neutral-100">{{ $geofenceCount ?? 0 }}</h3>
                </div>
                <div class="mt-4 text-xs text-neutral-400 dark:text-neutral-500">
                    Batas wilayah spasial terverifikasi
                </div>
            </div>
        </div>

        <!-- ================= MAIN WORKSPACE ================= -->
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3 flex-1">

            <!-- SEKTOR KIRI: Tabel Utama Kelola Admin -->
            <div
                class="lg:col-span-2 flex flex-col rounded-xl border-2 border-neutral-300 bg-white p-6 shadow-[3px_3px_0_#d4d4d8] dark:border-neutral-700 dark:bg-neutral-800 dark:shadow-none">

                <!-- Header & Tombol Tambah -->
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
                    <div>
                        <h2 class="text-lg font-bold text-neutral-900 dark:text-neutral-100">
                            Manajemen Hak Akses Admin
                        </h2>
                        <p class="text-xs text-neutral-500 dark:text-neutral-400">
                            Delegasikan hak akses serta batasan wilayah kerja (Scope) petugas harian.
                        </p>
                    </div>

                    <!-- Tombol Buka Modal Tambah (hanya jika punya izin) -->
                    <template x-if="canCreate">
                        <button @click="openAddModal()"
                            class="inline-flex items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white hover:bg-indigo-500 transition-all shadow-sm">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5"
                                stroke="currentColor" class="size-4">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                            </svg>
                            Tambah Admin
                        </button>
                    </template>
                </div>

                <!-- PANEL FILTER: SEARCH & LIMIT DATA -->
                <div
                    class="flex flex-col sm:flex-row items-center justify-between gap-4 mb-4 pb-4 border-b border-neutral-100 dark:border-neutral-700/50">
                    <!-- Pencarian Admin -->
                    <div class="relative w-full sm:max-w-xs">
                        <input type="text" x-model="searchAdmin" @input="currentPage = 1"
                            placeholder="Cari nama, email, atau wilayah..."
                            class="w-full rounded-lg border border-neutral-200 bg-white py-1.5 px-3 text-xs text-neutral-900 focus:border-indigo-500 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100" />
                    </div>

                    <!-- Dropdown Limit Data -->
                    <div class="flex items-center gap-2 text-xs text-neutral-500 dark:text-neutral-400">
                        <span>Tampilkan</span>
                        <select x-model.number="perPage" @change="currentPage = 1"
                            class="rounded-lg border border-neutral-200 bg-white px-2 py-1 text-xs font-semibold text-neutral-800 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-200">
                            <option value="5">5 data</option>
                            <option value="10">10 data</option>
                            <option value="20">20 data</option>
                        </select>
                    </div>
                </div>

                <!-- Kontainer Tabel Responsif -->
                <div class="overflow-x-auto flex-1">
                    <table class="w-full text-left text-sm text-neutral-600 dark:text-neutral-400">
                        <thead
                            class="bg-neutral-50 text-xs uppercase text-neutral-700 dark:bg-neutral-700/50 dark:text-neutral-300">
                            <tr>
                                <th scope="col" class="px-6 py-3 font-semibold">Nama & Email</th>
                                <th scope="col" class="px-6 py-3 font-semibold">Peran (Role)</th>
                                <th scope="col" class="px-6 py-3 font-semibold">Cakupan (Scope)</th>
                                <th scope="col" class="px-6 py-3 font-semibold">Aktivitas</th>
                                <th scope="col" class="px-6 py-3 text-right font-semibold">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-200 dark:divide-neutral-700">
                            <template x-for="(admin, index) in paginatedAdmins" :key="admin.id">
                                <tr class="hover:bg-neutral-50 dark:hover:bg-neutral-700/30 transition-colors"
                                    :class="{ 'opacity-50': !admin.is_active }">
                                    <td class="px-6 py-4">
                                        <div class="flex items-center gap-2">
                                            <div class="font-bold text-neutral-900 dark:text-neutral-100"
                                                x-text="admin.nama"></div>
                                            <template x-if="!admin.is_active">
                                                <span
                                                    class="inline-flex items-center rounded-md px-1.5 py-0.5 text-[9px] font-bold bg-red-50 text-red-600 ring-1 ring-inset ring-red-500/20 dark:bg-red-500/10 dark:text-red-400">Non-aktif</span>
                                            </template>
                                        </div>
                                        <div class="text-[11px] text-neutral-400" x-text="admin.email"></div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span
                                            class="inline-flex items-center rounded-md px-2 py-1 text-xs font-semibold ring-1 ring-inset"
                                            :class="getRoleBadgeClass(admin.roleKey)"
                                            x-text="admin.role"></span>
                                    </td>
                                    <td class="px-6 py-4">
                                        <template x-if="admin.scopeLvl === 'Global'">
                                            <span class="text-xs font-semibold text-neutral-500 dark:text-neutral-400">
                                                Global (Semua Wilayah)
                                            </span>
                                        </template>
                                        <template x-if="admin.scopeLvl !== 'Global'">
                                            <div>
                                                <div class="text-xs font-bold text-neutral-800 dark:text-neutral-200"
                                                    x-text="admin.scopeLvl"></div>
                                                <div class="text-[11px] text-neutral-400" x-text="admin.instansi"></div>
                                            </div>
                                        </template>
                                    </td>
                                    <td class="px-6 py-4">
                                        <template x-if="admin.isOnline">
                                            <span
                                                class="inline-flex items-center gap-1.5 text-xs font-medium text-emerald-600 dark:text-emerald-400">
                                                <span
                                                    class="h-1.5 w-1.5 rounded-full bg-emerald-600 animate-pulse"></span>
                                                Sedang Online
                                            </span>
                                        </template>
                                        <template x-if="!admin.isOnline">
                                            <span class="text-xs text-neutral-400" x-text="admin.lastActive || 'Belum pernah login'"></span>
                                        </template>
                                    </td>
                                    <td class="px-6 py-4 text-right text-xs font-bold whitespace-nowrap space-x-2">
                                        <template x-if="canEdit(admin)">
                                            <span class="space-x-2">
                                                <button @click="openEditModal(admin)"
                                                    class="text-indigo-600 hover:text-indigo-900 dark:text-indigo-400 dark:hover:text-indigo-300 transition-colors">
                                                    ✏Edit
                                                </button>
                                                <button @click="toggleStatus(admin)"
                                                    class="transition-colors"
                                                    :class="admin.is_active ? 'text-amber-600 hover:text-amber-900 dark:text-amber-400' : 'text-emerald-600 hover:text-emerald-900 dark:text-emerald-400'"
                                                    x-text="admin.is_active ? 'Nonaktifkan' : '▶Aktifkan'">
                                                </button>
                                                <button @click="deleteAdmin(admin)"
                                                    class="text-red-600 hover:text-red-900 dark:text-red-400 dark:hover:text-red-300 transition-colors">
                                                    Hapus
                                                </button>
                                            </span>
                                        </template>
                                    </td>
                                </tr>
                            </template>

                            <!-- Empty state -->
                            <template x-if="paginatedAdmins.length === 0">
                                <tr>
                                    <td colspan="5" class="px-6 py-12 text-center text-sm text-neutral-400">
                                        <div class="flex flex-col items-center gap-2">
                                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-8 text-neutral-300">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z" />
                                            </svg>
                                            <span x-text="searchAdmin ? 'Tidak ada admin yang cocok dengan pencarian.' : 'Belum ada data admin.'"></span>
                                        </div>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>

                <!-- FOOTER TABLE: PAGINATION -->
                <div
                    class="flex flex-col sm:flex-row items-center justify-between gap-4 mt-6 pt-4 border-t border-neutral-100 dark:border-neutral-700/50">
                    <p class="text-xs text-neutral-500 dark:text-neutral-400">
                        Menampilkan <span class="font-bold text-neutral-800 dark:text-neutral-200"
                            x-text="startData"></span>
                        sampai <span class="font-bold text-neutral-800 dark:text-neutral-200" x-text="endData"></span>
                        dari <span class="font-bold text-neutral-800 dark:text-neutral-200"
                            x-text="filteredAdmins.length"></span> admin
                    </p>

                    <!-- Navigasi Halaman -->
                    <div class="inline-flex gap-1.5">
                        <button @click="currentPage--" :disabled="currentPage === 1"
                            class="rounded-lg border border-neutral-200 bg-white px-3 py-1.5 text-xs font-semibold text-neutral-700 hover:bg-neutral-50 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300 disabled:opacity-40 disabled:cursor-not-allowed">
                            Sebelumnya
                        </button>
                        <button @click="currentPage++" :disabled="currentPage >= maxPage"
                            class="rounded-lg border border-neutral-200 bg-white px-3 py-1.5 text-xs font-semibold text-neutral-700 hover:bg-neutral-50 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-300 disabled:opacity-40 disabled:cursor-not-allowed">
                            Berikutnya
                        </button>
                    </div>
                </div>
            </div>

            <!-- SEKTOR KANAN: Log Aktivitas Admin (Audit Trail) -->
            <div
                class="flex flex-col rounded-xl border-2 border-neutral-300 bg-white p-6 shadow-[3px_3px_0_#d4d4d8] dark:border-neutral-700 dark:bg-neutral-800 dark:shadow-none">
                <div class="mb-4">
                    <h2 class="text-lg font-bold text-neutral-900 dark:text-neutral-100">Log Aktivitas Admin</h2>
                    <p class="text-xs text-neutral-500 dark:text-neutral-400">Rekam jejak tindakan admin pada database
                        harian.</p>
                </div>

                <div class="relative w-full mb-4">
                    <input type="text" x-model="searchLog" placeholder="Cari log aktivitas..."
                        class="w-full rounded-lg border border-neutral-200 bg-white py-1.5 px-3 text-xs text-neutral-900 focus:border-indigo-500 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100" />
                </div>

                <!-- Scrollbox Timeline Log -->
                <div class="flex-1 overflow-y-auto max-h-105 pr-2">
                    <template x-if="filteredLogs.length === 0">
                        <p class="text-xs text-center text-neutral-400 py-8">Belum ada log aktivitas.</p>
                    </template>
                    <ul class="relative border-s border-neutral-200 dark:border-neutral-700 space-y-6 ml-2" x-show="filteredLogs.length > 0">
                        <template x-for="log in filteredLogs" :key="log.id">
                            <li class="ms-4 transition-all duration-300">
                                <div
                                    class="absolute -inset-s-1.5 mt-1.5 h-3 w-3 rounded-full border border-white bg-indigo-500 dark:border-neutral-800">
                                </div>
                                <div class="flex justify-between items-center gap-2">
                                    <span class="text-[10px] text-neutral-400 dark:text-neutral-500"
                                        x-text="log.waktu"></span>
                                    <span
                                        class="inline-flex items-center rounded-md px-1.5 py-0.5 text-[9px] font-bold ring-1 ring-inset"
                                        :class="log.katClass" x-text="log.kategori"></span>
                                </div>
                                <p class="mt-1 text-xs font-bold text-neutral-800 dark:text-neutral-200"
                                    x-text="log.user"></p>
                                <p class="text-[11px] text-neutral-500 dark:text-neutral-400" x-text="log.aksi"></p>
                            </li>
                        </template>
                    </ul>
                </div>
            </div>
        </div>

        <!-- ================= MODAL KELOLA ADMIN (TAMBAH & EDIT) ================= -->
        <div x-show="openModal" x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm p-4"
            style="display: none;">
            <div @click.away="openModal = false"
                class="w-full max-w-md max-h-[90vh] overflow-y-auto transform rounded-2xl border border-neutral-200 bg-white p-6 shadow-xl dark:border-neutral-700 dark:bg-neutral-800 space-y-4">
                <div
                    class="flex items-center justify-between border-b border-neutral-100 pb-3 dark:border-neutral-700">
                    <h3 class="text-base font-bold text-neutral-900 dark:text-neutral-100"
                        x-text="isEditMode ? 'Edit Data Admin' : 'Tambah Akun Admin Baru'"></h3>
                    <button @click="openModal = false"
                        class="rounded-lg p-1 text-neutral-400 hover:bg-neutral-100 dark:hover:bg-neutral-700">✕</button>
                </div>

                <!-- Global error message -->
                <template x-if="globalError">
                    <div class="rounded-lg bg-red-50 border border-red-200 p-3 text-xs text-red-700 dark:bg-red-950/30 dark:border-red-800 dark:text-red-400" x-text="globalError"></div>
                </template>

                <form @submit.prevent="saveAdmin" class="space-y-4 mt-2">
                    <!-- Nama Lengkap -->
                    <div>
                        <label class="block text-xs font-semibold text-neutral-500 dark:text-neutral-400 mb-1">Nama
                            Lengkap</label>
                        <input type="text" x-model="form.name" required
                            class="w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs text-neutral-900 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100"
                            :class="errors.name ? 'border-red-500 dark:border-red-500' : ''"
                            placeholder="Contoh: Dr. Rifi" />
                        <template x-if="errors.name">
                            <p class="mt-1 text-[11px] text-red-500" x-text="errors.name[0]"></p>
                        </template>
                    </div>

                    <!-- Email -->
                    <div>
                        <label class="block text-xs font-semibold text-neutral-500 dark:text-neutral-400 mb-1">Email
                            Instansi</label>
                        <input type="email" x-model="form.email" required
                            class="w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs text-neutral-900 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100"
                            :class="errors.email ? 'border-red-500 dark:border-red-500' : ''"
                            placeholder="contoh@untan.ac.id" />
                        <template x-if="errors.email">
                            <p class="mt-1 text-[11px] text-red-500" x-text="errors.email[0]"></p>
                        </template>
                    </div>

                    <!-- Password -->
                    <div>
                        <label class="block text-xs font-semibold text-neutral-500 dark:text-neutral-400 mb-1">Password</label>
                        <input type="password" x-model="form.password"
                            :required="!isEditMode"
                            class="w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs text-neutral-900 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100"
                            :class="errors.password ? 'border-red-500 dark:border-red-500' : ''"
                            :placeholder="isEditMode ? 'Kosongkan jika tidak ingin mengubah' : 'Masukkan password'" />
                        <template x-if="errors.password">
                            <p class="mt-1 text-[11px] text-red-500" x-text="errors.password[0]"></p>
                        </template>
                    </div>

                    <!-- Konfirmasi Password -->
                    <div>
                        <label class="block text-xs font-semibold text-neutral-500 dark:text-neutral-400 mb-1">Konfirmasi Password</label>
                        <input type="password" x-model="form.password_confirmation"
                            :required="!isEditMode && form.password"
                            class="w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs text-neutral-900 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100"
                            placeholder="Ulangi password" />
                    </div>

                    <!-- Peran (Role) -->
                    <div>
                        <label class="block text-xs font-semibold text-neutral-500 dark:text-neutral-400 mb-1">Peran
                            (Role)</label>
                        <select x-model="form.role" @change="onRoleChange()"
                            class="w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs text-neutral-900 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100"
                            :class="errors.role ? 'border-red-500 dark:border-red-500' : ''">
                            <template x-for="(label, key) in assignableRoles" :key="key">
                                <option :value="key" x-text="label"></option>
                            </template>
                        </select>
                        <template x-if="errors.role">
                            <p class="mt-1 text-[11px] text-red-500" x-text="errors.role[0]"></p>
                        </template>
                    </div>

                    <!-- Fakultas (shown for Admin Fakultas & Admin Prodi) -->
                    <div x-show="showFacultyField" x-transition>
                        <label class="block text-xs font-semibold text-neutral-500 dark:text-neutral-400 mb-1">Fakultas</label>
                        <select x-model="form.faculty_id" @change="onFacultyChange()"
                            :disabled="currentUser.role === 'admin_fakultas'"
                            class="w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs text-neutral-900 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100 disabled:opacity-60"
                            :class="errors.faculty_id ? 'border-red-500 dark:border-red-500' : ''">
                            <option value="">-- Pilih Fakultas --</option>
                            <template x-for="fak in faculties" :key="fak.id">
                                <option :value="fak.id" x-text="fak.name"></option>
                            </template>
                        </select>
                        <template x-if="errors.faculty_id">
                            <p class="mt-1 text-[11px] text-red-500" x-text="errors.faculty_id[0]"></p>
                        </template>
                    </div>

                    <!-- Program Studi (shown only for Admin Prodi) -->
                    <div x-show="showStudyProgramField" x-transition>
                        <label class="block text-xs font-semibold text-neutral-500 dark:text-neutral-400 mb-1">Program Studi</label>
                        <select x-model="form.study_program_id"
                            class="w-full rounded-lg border border-neutral-200 bg-white px-3 py-2 text-xs text-neutral-900 dark:border-neutral-700 dark:bg-neutral-800 dark:text-neutral-100"
                            :class="errors.study_program_id ? 'border-red-500 dark:border-red-500' : ''">
                            <option value="">-- Pilih Program Studi --</option>
                            <template x-for="sp in filteredStudyPrograms" :key="sp.id">
                                <option :value="sp.id" x-text="sp.name"></option>
                            </template>
                        </select>
                        <template x-if="errors.study_program_id">
                            <p class="mt-1 text-[11px] text-red-500" x-text="errors.study_program_id[0]"></p>
                        </template>
                        <template x-if="form.faculty_id && filteredStudyPrograms.length === 0">
                            <p class="mt-1 text-[11px] text-neutral-400">Tidak ada program studi untuk fakultas ini.</p>
                        </template>
                    </div>

                    <!-- Status Aktif -->
                    <div class="flex items-center justify-between">
                        <label class="text-xs font-semibold text-neutral-500 dark:text-neutral-400">Status Akun</label>
                        <button type="button" @click="form.is_active = !form.is_active"
                            class="relative inline-flex h-5 w-9 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none"
                            :class="form.is_active ? 'bg-indigo-600' : 'bg-neutral-300 dark:bg-neutral-600'">
                            <span class="sr-only">Toggle status</span>
                            <span
                                class="pointer-events-none inline-block h-4 w-4 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out"
                                :class="form.is_active ? 'translate-x-4' : 'translate-x-0'"></span>
                        </button>
                    </div>
                    <p class="text-[11px] -mt-3" :class="form.is_active ? 'text-emerald-500' : 'text-red-500'"
                        x-text="form.is_active ? 'Akun aktif' : 'Akun non-aktif'"></p>

                    <!-- Action Buttons -->
                    <div
                        class="flex items-center justify-between border-t border-neutral-100 pt-4 dark:border-neutral-700">
                        <div>
                            <template x-if="isEditMode && canDelete(editingAdmin)">
                                <button type="button" @click="deleteAdminFromModal()"
                                    class="rounded-lg bg-red-50 border border-red-200 px-3 py-2 text-xs font-bold text-red-600 hover:bg-red-100 dark:bg-red-950/30 dark:border-red-800 dark:text-red-400 transition-colors">
                                    Hapus Akun
                                </button>
                            </template>
                        </div>
                        <div class="flex gap-2">
                            <button type="button" @click="openModal = false"
                                class="rounded-lg bg-neutral-100 px-4 py-2 text-xs font-bold text-neutral-600 hover:bg-neutral-200 dark:bg-neutral-700 dark:text-neutral-300 transition-colors">
                                Batal
                            </button>
                            <button type="submit" :disabled="isSubmitting"
                                class="rounded-lg bg-indigo-600 px-4 py-2 text-xs font-bold text-white hover:bg-indigo-500 shadow-sm transition-colors disabled:opacity-50">
                                <span x-show="!isSubmitting" x-text="isEditMode ? 'Simpan Perubahan' : 'Simpan Admin'"></span>
                                <span x-show="isSubmitting">Menyimpan...</span>
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-layouts::app>
