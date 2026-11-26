<script>
    if (typeof window.laporNavbarState !== 'function') {
        window.laporNavbarState = function () {
            const pwaInit = window.LaporUntanPWA ? window.LaporUntanPWA.getState() : null;
            const matchStandalone =
                typeof window.matchMedia === 'function' &&
                (window.matchMedia('(display-mode: standalone)').matches ||
                    window.matchMedia('(display-mode: fullscreen)').matches);
            const iosStandalone = window.navigator.standalone === true;
            const isStandalone = pwaInit ? Boolean(pwaInit.isStandalone) : Boolean(matchStandalone || iosStandalone);
            const ua = window.navigator.userAgent || '';
            const isIos = pwaInit
                ? Boolean(pwaInit.isIos)
                : Boolean(/iphone|ipad|ipod/i.test(ua) || (window.navigator.platform === 'MacIntel' && Number(window.navigator.maxTouchPoints) > 1));

            return {
                mnav: false,
                userOpen: false,
                canInstall: pwaInit ? Boolean(pwaInit.canInstall) : false,
                isStandalone: isStandalone,
                isIos: isIos,
                isIosInstallable: pwaInit ? Boolean(pwaInit.isIosInstallable) : Boolean(isIos && !isStandalone),
                showIosModal: pwaInit ? Boolean(pwaInit.showIosModal) : false,
                installOutcome: pwaInit ? pwaInit.installOutcome : null,
                connectionStatus: pwaInit ? pwaInit.connectionStatus : (navigator.onLine ? 'online' : 'offline'),

                initNavbar() {
                    this.$watch('mnav', (v) => document.body.classList.toggle('overflow-hidden', v));

                    if (window.LaporUntanPWA) {
                        this.syncPwaState(window.LaporUntanPWA.getState());
                    }

                    window.addEventListener('laporuntan:pwa-state', (e) => {
                        if (e && e.detail) {
                            this.syncPwaState(e.detail);
                        }
                    });

                    window.addEventListener('online', () => {
                        if (window.LaporUntanPWA) {
                            window.LaporUntanPWA.verifyServerReachability();
                        } else {
                            this.connectionStatus = 'online';
                        }
                    });

                    window.addEventListener('offline', () => {
                        this.connectionStatus = 'offline';
                    });
                },

                syncPwaState(s) {
                    this.canInstall = Boolean(s.canInstall);
                    this.isStandalone = Boolean(s.isStandalone);
                    this.isIos = Boolean(s.isIos);
                    this.isIosInstallable = Boolean(s.isIosInstallable);
                    this.showIosModal = Boolean(s.showIosModal);
                    this.installOutcome = s.installOutcome || null;
                    this.connectionStatus = s.connectionStatus || (navigator.onLine ? 'online' : 'offline');
                },

                get showInstallButton() {
                    return !this.isStandalone && (this.canInstall || this.isIosInstallable);
                },

                async triggerInstallApp() {
                    this.mnav = false;
                    if (window.LaporUntanPWA) {
                        await window.LaporUntanPWA.triggerInstall();
                    } else if (this.isIosInstallable) {
                        this.showIosModal = true;
                    }
                },

                closeIosGuideModal() {
                    this.showIosModal = false;
                    if (window.LaporUntanPWA) {
                        window.LaporUntanPWA.closeIosGuide();
                    }
                },

                async retryServerConnection() {
                    if (window.LaporUntanPWA) {
                        await window.LaporUntanPWA.verifyServerReachability();
                    } else {
                        this.connectionStatus = navigator.onLine ? 'online' : 'offline';
                    }
                }
            };
        };
    }
</script>

<header x-data="laporNavbarState()" x-init="initNavbar()"
    @resize.window="if (window.innerWidth >= 640) { mnav = false }"
    @keydown.window.escape="mnav = false; userOpen = false; closeIosGuideModal()"
    class="sticky top-0 z-50 bg-white border-b-2 border-neutral-300">
    <nav class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between py-3.5 sm:py-4 gap-2 sm:gap-3">

            <!-- Kiri: Hamburger (mobile) + Logo + Indikator Koneksi Ringkas -->
            <div class="flex items-center gap-2.5 sm:gap-3">
                <!-- Hamburger (mobile) -->
                <button type="button" @click="mnav = true"
                    class="sm:hidden inline-flex items-center justify-center rounded-md border-2 border-neutral-400 px-2.5 py-2 text-neutral-800 hover:border-neutral-900 hover:bg-neutral-100 transition"
                    aria-label="Open menu" :aria-expanded="mnav">
                    <svg x-show="!mnav" class="size-5" fill="none" stroke="currentColor" stroke-width="2"
                        viewBox="0 0 24 24">
                        <path d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                    <svg x-show="mnav" x-cloak class="size-5" fill="none" stroke="currentColor" stroke-width="2"
                        viewBox="0 0 24 24">
                        <path d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>

                <!-- Logo -->
                <a href="{{ route('home') }}"
                    class="text-xl font-black text-neutral-900 tracking-wider flex items-center gap-2">
                    <span>TA</span>
                </a>

                <!-- Indikator Status Koneksi Ringkas -->
                <div class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-sm border-2 text-[10px] font-black uppercase tracking-wider select-none"
                    :class="{
                        'border-neutral-400 bg-neutral-50 text-neutral-700': connectionStatus === 'online',
                        'border-neutral-900 bg-red-100 text-red-900 shadow-[2px_2px_0_#171717]': connectionStatus === 'offline',
                        'border-neutral-900 bg-amber-100 text-amber-900 shadow-[2px_2px_0_#171717]': connectionStatus === 'reconnecting'
                    }"
                    :title="connectionStatus === 'online' ? 'Status Koneksi: Online' : (connectionStatus === 'reconnecting' ? 'Sedang mencoba terhubung kembali...' : 'Status Koneksi: Offline')">
                    <span class="inline-block w-2 h-2 rounded-full"
                        :class="{
                            'bg-emerald-500': connectionStatus === 'online',
                            'bg-red-600 animate-pulse': connectionStatus === 'offline',
                            'bg-amber-500 animate-ping': connectionStatus === 'reconnecting'
                        }"></span>
                    <span class="hidden md:inline"
                        x-text="connectionStatus === 'online' ? 'Online' : (connectionStatus === 'reconnecting' ? 'Menghubungkan...' : 'Offline')"></span>
                </div>
            </div>

            <!-- Kanan: Nav items + Tombol Install PWA + separator + User Dropdown -->
            <div class="flex items-center gap-2 sm:gap-3">
                <!-- Desktop Nav -->
                <ul class="hidden sm:flex items-center gap-1.5 lg:gap-2.5 text-sm font-semibold">
                    <li>
                        <a href="{{ route('home') }}"
                            class="px-3 py-1.5 rounded-md transition {{ request()->routeIs('home') ? 'bg-black text-white shadow-[2px_2px_0_#9ca3af]' : 'hover:bg-neutral-100 text-neutral-700' }}">Home</a>
                    </li>
                    <li>
                        <a href="{{ route('lapor') }}"
                            class="px-3 py-1.5 rounded-md transition {{ request()->routeIs('lapor') ? 'bg-black text-white shadow-[2px_2px_0_#9ca3af]' : 'hover:bg-neutral-100 text-neutral-700' }}">Lapor</a>
                    </li>
                    <li>
                        <a href="{{ route('validasi') }}"
                            class="px-3 py-1.5 rounded-md transition {{ request()->routeIs('validasi') ? 'bg-black text-white shadow-[2px_2px_0_#9ca3af]' : 'hover:bg-neutral-100 text-neutral-700' }}">Validasi</a>
                    </li>
                    @auth
                        @if(auth()->user()->isPelapor())
                            <li>
                                <a href="{{ route('user.riwayat') }}"
                                    class="px-3 py-1.5 rounded-md transition {{ request()->routeIs('user.riwayat') ? 'bg-black text-white shadow-[2px_2px_0_#9ca3af]' : 'hover:bg-neutral-100 text-neutral-700' }}">Riwayat Laporan</a>
                            </li>
                            <li>
                                <a href="{{ route('user.settings') }}"
                                    class="px-3 py-1.5 rounded-md transition {{ request()->routeIs('user.settings') ? 'bg-black text-white shadow-[2px_2px_0_#9ca3af]' : 'hover:bg-neutral-100 text-neutral-700' }}">Pengaturan Akun</a>
                            </li>
                        @endif
                    @endauth
                </ul>

                <!-- Tombol Install Aplikasi LaporUNTAN (Tampil hanya saat memenuhi syarat instalasi / iOS Safari non-standalone) -->
                <button type="button"
                    x-show="showInstallButton"
                    x-cloak
                    @click="triggerInstallApp()"
                    title="Install Aplikasi LaporUNTAN"
                    aria-label="Install Aplikasi LaporUNTAN"
                    class="inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-1.5 rounded-md border-2 border-neutral-900 bg-amber-400 text-neutral-900 text-xs font-black uppercase tracking-wider shadow-[2px_2px_0_#171717] hover:bg-amber-300 hover:translate-x-[1px] hover:translate-y-[1px] hover:shadow-[1px_1px_0_#171717] transition-all cursor-pointer">
                    <img src="/icons/icon.svg" alt="" class="w-4 h-4 rounded-xs border border-neutral-900 bg-white shrink-0">
                    <span class="hidden lg:inline">Install Aplikasi LaporUNTAN</span>
                    <span class="lg:hidden">Install</span>
                </button>

                <!-- Separator sebelum profil -->
                <span class="hidden sm:block text-neutral-300 select-none">|</span>

                <!-- User Dropdown -->
                <div class="relative">
                    @auth
                        <button type="button" @click="userOpen = !userOpen"
                            class="flex items-center gap-2 px-3 py-1.5 rounded-md border border-transparent hover:border-neutral-300 hover:bg-neutral-100 text-neutral-800 transition"
                            :aria-expanded="userOpen.toString()" aria-haspopup="true">
                            <span
                                class="flex h-7 w-7 items-center justify-center rounded-md border border-neutral-900 bg-neutral-900 text-white text-xs font-black uppercase">
                                {{ Str::substr(auth()->user()->name, 0, 1) }}
                            </span>
                            <span class="hidden md:block max-w-[10rem] truncate text-sm font-bold">{{ auth()->user()->name }}</span>
                            <svg :class="{ 'rotate-180': userOpen }" class="size-4 transition-transform hidden sm:block"
                                fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path d="m6 9 6 6 6-6" />
                            </svg>
                        </button>

                        <div x-show="userOpen" x-transition.origin.top.right @click.outside="userOpen = false"
                            class="absolute right-0 mt-2 w-56 bg-white border-2 border-neutral-900 shadow-[4px_4px_0_#171717] rounded-md overflow-hidden z-50 text-sm"
                            x-cloak>
                            <div class="px-4 py-2.5 bg-neutral-50 border-b border-neutral-200">
                                <p class="font-bold text-neutral-900 truncate">{{ auth()->user()->name }}</p>
                                <p class="text-xs font-mono text-neutral-500 truncate">{{ auth()->user()->email }}</p>
                            </div>
                            @if(auth()->user()->isAdmin())
                                <a href="{{ route('dashboard') }}" class="block px-4 py-2 hover:bg-neutral-100 font-bold text-neutral-900">Dashboard Admin</a>
                                <a href="{{ route('profile.edit') }}" class="block px-4 py-2 hover:bg-neutral-100 font-medium text-neutral-700">Settings</a>
                            @else
                                <a href="{{ route('user.riwayat') }}" class="block px-4 py-2 hover:bg-neutral-100 font-semibold text-neutral-800">Riwayat Laporan</a>
                                <a href="{{ route('user.settings') }}" class="block px-4 py-2 hover:bg-neutral-100 font-semibold text-neutral-800">Pengaturan Akun</a>
                            @endif
                            <form method="POST" action="{{ route('logout') }}" class="border-t border-neutral-200">
                                @csrf
                                <button type="submit" class="w-full text-left px-4 py-2 hover:bg-red-50 text-red-600 font-bold">
                                    Log Out
                                </button>
                            </form>
                        </div>
                    @else
                        <a href="{{ route('login') }}"
                            class="inline-flex items-center px-4 py-1.5 rounded-md border-2 border-neutral-900 bg-neutral-900 text-white text-xs font-black uppercase tracking-wider shadow-[3px_3px_0_#9ca3af] hover:bg-neutral-800 hover:translate-x-[1px] hover:translate-y-[1px] hover:shadow-[2px_2px_0_#9ca3af] transition-all">
                            Log in
                        </a>
                    @endauth
                </div>
            </div>
        </div>
    </nav>

    <!-- Strip Banner Status Koneksi (Tampil saat Offline atau Sedang Mencoba Terhubung Kembali) -->
    <div x-show="connectionStatus !== 'online'" x-cloak x-transition
        class="border-t-2 border-neutral-900 px-4 py-2 text-xs font-bold"
        :class="connectionStatus === 'reconnecting' ? 'bg-amber-100 text-amber-950' : 'bg-red-100 text-red-950'">
        <div class="mx-auto max-w-7xl flex flex-col sm:flex-row items-start sm:items-center justify-between gap-2">
            <div class="flex items-center gap-2">
                <span class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-xs border border-neutral-900 text-[11px] font-black text-white"
                    :class="connectionStatus === 'reconnecting' ? 'bg-amber-500 text-neutral-900' : 'bg-red-600'"
                    x-text="connectionStatus === 'reconnecting' ? '↻' : '!'"></span>
                <span x-show="connectionStatus === 'offline'">
                    <strong>Koneksi Internet Terputus:</strong> Pengiriman laporan, validasi lokasi GPS server, dan voting belum dapat dilakukan saat offline.
                </span>
                <span x-show="connectionStatus === 'reconnecting'">
                    <strong>Sedang Mencoba Terhubung Kembali...</strong> Memeriksa keterhubungan ke server LaporUNTAN.
                </span>
            </div>
            <button type="button"
                x-show="connectionStatus === 'offline'"
                @click="retryServerConnection()"
                class="shrink-0 inline-flex items-center gap-1.5 px-3 py-1 rounded-sm border-2 border-neutral-900 bg-white text-neutral-900 text-[11px] font-black uppercase tracking-wider shadow-[2px_2px_0_#171717] hover:bg-neutral-100 transition cursor-pointer">
                <span>Coba Hubungkan</span>
            </button>
        </div>
    </div>

    <!-- Backdrop (mobile sidebar) -->
    <div x-show="mnav" x-transition.opacity x-cloak class="fixed inset-0 bg-black/40 z-[60]" @click="mnav = false"
        aria-hidden="true"></div>

    <!-- Sidebar (mobile) -->
    <aside x-show="mnav" x-cloak x-transition:enter="transform transition ease-out duration-200"
        x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0"
        x-transition:leave="transform transition ease-in duration-150" x-transition:leave-start="translate-x-0"
        x-transition:leave-end="-translate-x-full"
        class="fixed left-0 top-0 z-[70] h-[100dvh] w-72 bg-white border-r-2 border-neutral-900 shadow-xl sm:hidden flex flex-col justify-between"
        role="dialog" aria-modal="true">
        <div>
            <!-- Header sidebar -->
            <div class="flex items-center justify-between px-4 py-4 border-b-2 border-neutral-200">
                <a href="{{ route('home') }}" class="text-lg font-black text-neutral-900 tracking-wider flex items-center gap-2">
                    TA
                </a>
                <button type="button" @click="mnav = false"
                    class="inline-flex items-center justify-center rounded-md border-2 border-neutral-400 px-2.5 py-2 text-neutral-700 hover:border-neutral-900 hover:bg-neutral-100 transition"
                    aria-label="Close menu">
                    <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <!-- Body sidebar -->
            <div class="px-3 py-3 space-y-1.5">
                <a href="{{ route('home') }}"
                    class="block px-3 py-2 rounded-md font-semibold transition {{ request()->routeIs('home') ? 'bg-black text-white shadow-[2px_2px_0_#9ca3af]' : 'hover:bg-neutral-100 text-neutral-700' }}">Home</a>
                <a href="{{ route('lapor') }}"
                    class="block px-3 py-2 rounded-md font-semibold transition {{ request()->routeIs('lapor') ? 'bg-black text-white shadow-[2px_2px_0_#9ca3af]' : 'hover:bg-neutral-100 text-neutral-700' }}">Lapor</a>
                <a href="{{ route('validasi') }}"
                    class="block px-3 py-2 rounded-md font-semibold transition {{ request()->routeIs('validasi') ? 'bg-black text-white shadow-[2px_2px_0_#9ca3af]' : 'hover:bg-neutral-100 text-neutral-700' }}">Validasi</a>
                @auth
                    @if(auth()->user()->isPelapor())
                        <a href="{{ route('user.riwayat') }}"
                            class="block px-3 py-2 rounded-md font-semibold transition {{ request()->routeIs('user.riwayat') ? 'bg-black text-white shadow-[2px_2px_0_#9ca3af]' : 'hover:bg-neutral-100 text-neutral-700' }}">Riwayat Laporan</a>
                        <a href="{{ route('user.settings') }}"
                            class="block px-3 py-2 rounded-md font-semibold transition {{ request()->routeIs('user.settings') ? 'bg-black text-white shadow-[2px_2px_0_#9ca3af]' : 'hover:bg-neutral-100 text-neutral-700' }}">Pengaturan Akun</a>
                    @endif
                @endauth

                <!-- Tombol Install Aplikasi LaporUNTAN di Drawer Mobile -->
                <div x-show="showInstallButton" x-cloak class="pt-2">
                    <button type="button" @click="triggerInstallApp()"
                        class="w-full flex items-center justify-center gap-2 px-3 py-2.5 rounded-md border-2 border-neutral-900 bg-amber-400 text-neutral-900 text-xs font-black uppercase tracking-wider shadow-[3px_3px_0_#171717] hover:bg-amber-300 transition">
                        <img src="/icons/icon.svg" alt="" class="w-4 h-4 rounded-xs border border-neutral-900 bg-white shrink-0">
                        <span>Install Aplikasi LaporUNTAN</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Footer sidebar: Auth Actions -->
        <div class="border-t-2 border-neutral-200 px-3 py-3 space-y-1.5 bg-neutral-50">
            @auth
                <div class="px-3 py-2 text-xs text-neutral-500 truncate">
                    Login sebagai <strong class="text-neutral-900">{{ auth()->user()->name }}</strong>
                    <span class="block font-mono text-[11px] text-neutral-500 truncate">{{ auth()->user()->email }}</span>
                </div>
                @if(auth()->user()->isAdmin())
                    <a href="{{ route('dashboard') }}"
                        class="block px-3 py-2 rounded-md hover:bg-neutral-200 text-neutral-900 font-bold">Dashboard Admin</a>
                    <a href="{{ route('profile.edit') }}"
                        class="block px-3 py-2 rounded-md hover:bg-neutral-200 text-neutral-700 font-semibold">Settings</a>
                @endif
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"
                        class="w-full text-left px-3 py-2 rounded-md hover:bg-red-50 text-red-600 font-bold">Log Out</button>
                </form>
            @else
                <a href="{{ route('login') }}"
                    class="block px-3 py-2.5 rounded-md border-2 border-neutral-900 bg-neutral-900 text-white text-center text-xs font-black uppercase tracking-wider shadow-[3px_3px_0_#9ca3af] hover:bg-neutral-800 transition">
                    Log in
                </a>
            @endauth
        </div>
    </aside>

    <!-- Modal Panduan Add to Home Screen Khusus iOS / Safari -->
    <div x-show="showIosModal" x-cloak x-transition.opacity
        class="fixed inset-0 z-[80] flex items-center justify-center bg-black/60 p-4"
        role="dialog" aria-modal="true" aria-labelledby="ios-install-title">
        <div @click.outside="closeIosGuideModal()"
            class="w-full max-w-md rounded-md border-2 border-neutral-900 bg-white shadow-[6px_6px_0_#171717] overflow-hidden">
            <div class="flex items-center justify-between px-5 py-3.5 bg-neutral-900 text-white border-b-2 border-neutral-900">
                <div class="flex items-center gap-2.5">
                    <img src="/icons/icon.svg" alt="LaporUNTAN" class="w-6 h-6 rounded-xs border border-white bg-white">
                    <h3 id="ios-install-title" class="text-xs sm:text-sm font-black uppercase tracking-wider">
                        Install Aplikasi LaporUNTAN (iOS)
                    </h3>
                </div>
                <button type="button" @click="closeIosGuideModal()"
                    class="rounded-xs border border-white/40 bg-neutral-800 px-2 py-0.5 text-xs font-black text-white hover:bg-neutral-700"
                    aria-label="Tutup panduan instalasi">
                    ✕
                </button>
            </div>

            <div class="p-5 space-y-4 text-neutral-900">
                <p class="text-xs sm:text-sm font-semibold text-neutral-700 leading-relaxed">
                    Pada perangkat iPhone atau iPad (Safari), pemasangan aplikasi ke layar utama dilakukan secara manual melalui menu <strong>Share</strong>:
                </p>

                <ol class="space-y-3 text-xs sm:text-sm font-bold text-neutral-800">
                    <li class="flex items-start gap-3 p-2.5 rounded-sm border-2 border-neutral-300 bg-neutral-50">
                        <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-xs border-2 border-neutral-900 bg-amber-400 text-neutral-900 font-black text-xs">1</span>
                        <div>
                            Ketuk tombol <strong>Share / Bagikan</strong> (ikon kotak dengan panah ke atas) pada bilah navigasi Safari.
                        </div>
                    </li>
                    <li class="flex items-start gap-3 p-2.5 rounded-sm border-2 border-neutral-300 bg-neutral-50">
                        <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-xs border-2 border-neutral-900 bg-amber-400 text-neutral-900 font-black text-xs">2</span>
                        <div>
                            Gulir daftar menu ke bawah lalu pilih <strong>Add to Home Screen</strong> (<em>Tambah ke Layar Utama</em>).
                        </div>
                    </li>
                    <li class="flex items-start gap-3 p-2.5 rounded-sm border-2 border-neutral-300 bg-neutral-50">
                        <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-xs border-2 border-neutral-900 bg-amber-400 text-neutral-900 font-black text-xs">3</span>
                        <div>
                            Ketuk <strong>Add / Tambah</strong> di pojok kanan atas untuk memasang ikon <strong>LaporUNTAN</strong>.
                        </div>
                    </li>
                </ol>

                <div class="pt-2 flex justify-end">
                    <button type="button" @click="closeIosGuideModal()"
                        class="px-5 py-2 rounded-sm border-2 border-neutral-900 bg-neutral-900 text-white text-xs font-black uppercase tracking-wider shadow-[3px_3px_0_#9ca3af] hover:bg-neutral-800 transition">
                        Mengerti
                    </button>
                </div>
            </div>
        </div>
    </div>
</header>
