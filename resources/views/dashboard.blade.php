@extends('layouts.app')

@section('content')
    <div x-data="reportsPage()" class="mx-auto max-w-screen-2xl px-4 sm:px-6 lg:px-8 py-4 sm:py-6 space-y-6">


        <!-- HEADER -->
        <div class="flex items-center gap-3 mb-5">
            <a href="{{ url()->previous() }}"
                class="inline-flex items-center justify-center w-10 h-10 rounded-md border border-neutral-500 bg-white hover:-translate-y-0.5 hover:translate-x-0.5 shadow-[3px_3px_0_#9ca3af] transition">
                <svg class="w-5 h-5 text-black" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
            </a>
            <div class="flex flex-col">
                <span class="text-[11px] tracking-widest uppercase border border-neutral-500 px-2 py-0.5">Status
                    laporan</span>
                <h1 class="text-2xl font-extrabold text-black leading-tight">My Reports</h1>
            </div>
        </div>

        <!-- STICKY controls: search + tabs (tetep kelihatan di mobile) -->
        <div
            class="sticky top-0 z-30 -mx-4 sm:-mx-6 lg:-mx-8 px-4 sm:px-6 lg:px-8 pt-3 pb-3 bg-white/80 backdrop-blur supports-[backdrop-filter]:bg-white/60 border-b border-neutral-200">
            <!-- SEARCH -->
            <div class="relative">
                <label for="search" class="sr-only">Cari lapor</label>
                <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-4">
                    <svg class="h-5 w-5 text-neutral-400" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M21 21l-4.35-4.35M10 18a8 8 0 1 1 0-16 8 8 0 0 1 0 16z" />
                    </svg>
                </span>
                <input id="search" type="search" inputmode="search" x-model.debounce.250ms="q"
                    placeholder="Search by title, location, or keyword…"
                    class="w-full h-12 sm:h-12 rounded-2xl pl-12 pr-4 text-[15px] bg-white ring-1 ring-neutral-200 focus:ring-2 focus:ring-blue-600 focus:outline-none placeholder:text-neutral-400" />
            </div>

            <!-- TABS: horizontal scroll + snap biar enak di jempol -->
            <!-- Minimal Segmented Tabs (left-aligned, mobile-safe) -->
            <nav class="mt-3 -mx-4 sm:mx-0">
                <div class="relative px-4">
                    <!-- edge fade -->
                    <div
                        class="pointer-events-none absolute inset-y-0 left-0 w-6 bg-gradient-to-r from-white to-transparent">
                    </div>
                    <div
                        class="pointer-events-none absolute inset-y-0 right-0 w-6 bg-gradient-to-l from-white to-transparent">
                    </div>

                    <ul x-ref="tablist"
                        class="flex justify-start gap-1 rounded-xl bg-neutral-100 p-1 overflow-x-auto whitespace-nowrap touch-pan-x overscroll-x-contain scroll-smooth snap-x snap-mandatory no-scrollbar"
                        role="tablist">
                        <template x-for="t in tabs" :key="t.key">
                            <li class="snap-start shrink-0">
                                <button type="button" role="tab"
                                    @click="select(t.key); $nextTick(() => { const l=$el.offsetLeft; $refs.tablist?.scrollTo({ left: Math.max(l-16,0), behavior:'smooth' }) })"
                                    :aria-selected="isActive(t.key)"
                                    class="h-10 min-w-[92px] px-3 rounded-lg text-sm transition shrink-0"
                                    :class="isActive(t.key) ?
                                        'bg-white text-neutral-900 shadow-sm' :
                                        'text-neutral-600 hover:text-neutral-900'">
                                    <span x-text="t.label"></span>
                                    <span x-show="t.count" x-text="t.count"
                                        class="ml-1 text-[11px] px-1.5 py-0.5 rounded-full"
                                        :class="isActive(t.key) ?
                                            'bg-neutral-100 text-neutral-700' :
                                            'bg-neutral-200 text-neutral-700'"></span>
                                </button>
                            </li>
                        </template>
                    </ul>
                </div>
            </nav>

            <style>
                .no-scrollbar::-webkit-scrollbar {
                    display: none
                }

                .no-scrollbar {
                    -ms-overflow-style: none;
                    scrollbar-width: none
                }
            </style>

            </nav>

            <!-- util: sembunyiin scrollbar di semua device aneh -->
            <style>
                .no-scrollbar::-webkit-scrollbar {
                    display: none
                }

                .no-scrollbar {
                    -ms-overflow-style: none;
                    scrollbar-width: none
                }
            </style>


        </div>

        <!-- CONTENT -->
        <section class="py-2">
            <!-- EMPTY -->
            <template x-if="filteredItems.length === 0">
                <div class="text-center rounded-2xl border border-dashed border-neutral-200 p-8 sm:p-10">
                    <p class="text-neutral-800 font-medium">Nihil. Data nggak ketemu.</p>
                    <p class="text-neutral-500 text-sm mt-1">Coba ubah kata kunci atau tab-nya, bos.</p>
                </div>
            </template>

            <!-- LIST / GRID responsif -->
            <div x-show="filteredItems.length"
                class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4 lg:gap-6">
                <template x-for="item in filteredItems" :key="item.id">
                    <article
                        class="group rounded-2xl ring-1 ring-neutral-200 bg-white p-4 sm:p-5 hover:shadow-md transition">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h3 class="font-semibold text-neutral-900 text-sm sm:text-base truncate"
                                    x-text="item.title"></h3>
                                <p class="text-xs sm:text-sm text-neutral-500 mt-1 truncate" x-text="item.location"></p>
                            </div>
                            <span class="text-[11px] sm:text-xs px-2.5 py-1 rounded-full whitespace-nowrap"
                                :class="badgeClass(item.status)" x-text="label(item.status)"></span>
                        </div>
                        <p class="text-sm text-neutral-600 mt-3 line-clamp-2" x-text="item.summary"></p>

                        <!-- meta footer -->
                        <div class="mt-4 flex items-center justify-between text-xs text-neutral-500">
                            <span x-text="item.updated_at"></span>
                            <a :href="item.url ?? '#'" class="inline-flex items-center gap-1 text-blue-700 hover:underline">
                                Detail
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                                    stroke-width="2">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7" />
                                </svg>
                            </a>
                        </div>
                    </article>
                </template>
            </div>
        </section>
    </div>

    <!-- Alpine Component -->
    <script>
        function reportsPage() {
            return {
                q: '',
                status: 'all',
                tabs: [{
                        key: 'all',
                        label: 'All',
                        count: 0
                    },
                    {
                        key: 'accepted',
                        label: 'Accepted',
                        count: 0
                    },
                    {
                        key: 'in_progress',
                        label: 'In Progress',
                        count: 0
                    },
                    {
                        key: 'completed',
                        label: 'Completed',
                        count: 0
                    },
                    {
                        key: 'rejected',
                        label: 'Rejected',
                        count: 0
                    },
                ],

                // TODO: ganti ke data server kamu
                items: [{
                        id: 1,
                        title: 'Pintu rusak aula',
                        location: 'Gedung A',
                        status: 'accepted',
                        summary: 'Engsel patah, perlu ganti.',
                        updated_at: 'Updated 2d ago',
                        url: '#'
                    },
                    {
                        id: 2,
                        title: 'Lampu padam lorong',
                        location: 'Lantai 3',
                        status: 'in_progress',
                        summary: 'Proses pengecekan kabel.',
                        updated_at: 'Updated 1d ago',
                        url: '#'
                    },
                    {
                        id: 3,
                        title: 'Kaca pecah',
                        location: 'Ruang 205',
                        status: 'completed',
                        summary: 'Sudah diganti pekan lalu.',
                        updated_at: 'Updated 5d ago',
                        url: '#'
                    },
                    {
                        id: 4,
                        title: 'AC bocor',
                        location: 'Perpustakaan',
                        status: 'rejected',
                        summary: 'Data kurang, tolong lengkapi.',
                        updated_at: 'Updated 7d ago',
                        url: '#'
                    },
                ],

                init() {
                    this.recount();
                },

                get filteredItems() {
                    const q = this.q.trim().toLowerCase();
                    return this.items
                        .filter(i => this.status === 'all' ? true : i.status === this.status)
                        .filter(i => q === '' ? true : [i.title, i.location, i.summary].some(v => String(v)
                            .toLowerCase().includes(q)));
                },

                select(key) {
                    this.status = key;
                },
                isActive(key) {
                    return this.status === key;
                },

                recount() {
                    const counts = {
                        all: this.items.length,
                        accepted: 0,
                        in_progress: 0,
                        completed: 0,
                        rejected: 0
                    };
                    this.items.forEach(i => counts[i.status]++);
                    this.tabs = this.tabs.map(t => ({
                        ...t,
                        count: counts[t.key] ?? 0
                    }));
                },

                label(s) {
                    return ({
                        all: 'All',
                        accepted: 'Accepted',
                        in_progress: 'In Progress',
                        completed: 'Completed',
                        rejected: 'Rejected',
                    })[s] || s;
                },

                badgeClass(s) {
                    return ({
                        accepted: 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200',
                        in_progress: 'bg-amber-50 text-amber-700 ring-1 ring-amber-200',
                        completed: 'bg-blue-50 text-blue-700 ring-1 ring-blue-200',
                        rejected: 'bg-rose-50 text-rose-700 ring-1 ring-rose-200',
                    })[s] || 'bg-neutral-100 text-neutral-700';
                }
            };
        }
    </script>
@endsection
