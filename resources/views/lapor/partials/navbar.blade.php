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
                    this.$watch('showIosModal', (v) => document.body.classList.toggle('overflow-hidden', v));

                    window.addEventListener('pageshow', () => {
                        if (!this.mnav && !this.showIosModal) {
                            document.body.classList.remove('overflow-hidden');
                        }
                    });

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
        <div class="flex items-center justify-between py-2.5 sm:py-4 gap-2 sm:gap-3">

            <!-- Kiri: Logo + Indikator Koneksi Ringkas -->
            <div class="flex items-center gap-2 sm:gap-3">
                <!-- Logo -->
                <a href="{{ route('home') }}"
                    class="text-lg sm:text-xl font-black text-neutral-900 tracking-wider flex items-center gap-2 shrink-0">
                    <img src="/icons/icon.svg" alt="LaporUNTAN" class="w-7 h-7 rounded-sm border-2 border-neutral-900 bg-white shrink-0">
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
                    <span class="hidden lg:inline"
                        x-text="connectionStatus === 'online' ? 'Online' : (connectionStatus === 'reconnecting' ? 'Menghubungkan...' : 'Offline')"></span>
                </div>
            </div>

            <!-- Kanan: Nav items + Tombol Install PWA + separator + User Dropdown -->
            <div class="flex items-center gap-1.5 sm:gap-2 lg:gap-3 min-w-0">
                <!-- Desktop Nav -->
                <ul class="hidden sm:flex items-center gap-1 lg:gap-2 text-xs lg:text-sm font-semibold whitespace-nowrap">
                    <li>
                        <a href="{{ route('home') }}"
                            class="px-2 lg:px-3 py-1.5 rounded-md transition {{ request()->routeIs('home') ? 'bg-black text-white shadow-[2px_2px_0_#9ca3af]' : 'hover:bg-neutral-100 text-neutral-700' }}">Home</a>
                    </li>
                    <li>
                        <a href="{{ route('lapor') }}"
                            class="px-2 lg:px-3 py-1.5 rounded-md transition {{ request()->routeIs('lapor') ? 'bg-black text-white shadow-[2px_2px_0_#9ca3af]' : 'hover:bg-neutral-100 text-neutral-700' }}">Lapor</a>
                    </li>
                    <li>
                        <a href="{{ route('validasi') }}"
                            class="px-2 lg:px-3 py-1.5 rounded-md transition {{ request()->routeIs('validasi') ? 'bg-black text-white shadow-[2px_2px_0_#9ca3af]' : 'hover:bg-neutral-100 text-neutral-700' }}">Validasi</a>
                    </li>
                    @auth
                        @if(auth()->user()->isPelapor())
                            <li>
                                <a href="{{ route('user.riwayat') }}"
                                    class="px-2 lg:px-3 py-1.5 rounded-md transition {{ request()->routeIs('user.riwayat') ? 'bg-black text-white shadow-[2px_2px_0_#9ca3af]' : 'hover:bg-neutral-100 text-neutral-700' }}">
                                    <span class="lg:hidden">Riwayat</span>
                                    <span class="hidden lg:inline">Riwayat Laporan</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('user.settings') }}"
                                    class="px-2 lg:px-3 py-1.5 rounded-md transition {{ request()->routeIs('user.settings') ? 'bg-black text-white shadow-[2px_2px_0_#9ca3af]' : 'hover:bg-neutral-100 text-neutral-700' }}">
                                    <span class="lg:hidden">Pengaturan</span>
                                    <span class="hidden lg:inline">Pengaturan Akun</span>
                                </a>
                            </li>
                        @endif
                    @endauth
                </ul>

                <!-- Tombol install app laporuntan (Tampil hanya saat memenuhi syarat instalasi / iOS Safari non-standalone) -->
                <button type="button"
                    x-show="showInstallButton"
                    x-cloak
                    @click="triggerInstallApp()"
                    title="install app laporuntan"
                    aria-label="install app laporuntan"
                    class="inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-1.5 rounded-md border-2 border-neutral-900 bg-amber-400 text-neutral-900 text-xs font-black uppercase tracking-wider shadow-[2px_2px_0_#171717] hover:bg-amber-300 hover:translate-x-[1px] hover:translate-y-[1px] hover:shadow-[1px_1px_0_#171717] transition-all cursor-pointer shrink-0">
                    <img src="/icons/icon.svg" alt="" class="w-4 h-4 rounded-sm border border-neutral-900 bg-white shrink-0">
                    <span class="hidden xl:inline">install app laporuntan</span>
                    <span class="xl:hidden">Install</span>
                </button>

                <!-- Separator sebelum profil -->
                <span class="hidden sm:block text-neutral-300 select-none">|</span>

                <!-- User Dropdown -->
                <div class="relative shrink-0">
                    @auth
                        <button type="button" @click="userOpen = !userOpen"
                            class="flex items-center gap-1.5 lg:gap-2 px-2 lg:px-3 py-1.5 rounded-md border border-transparent hover:border-neutral-300 hover:bg-neutral-100 text-neutral-800 transition"
                            :aria-expanded="userOpen.toString()" aria-haspopup="true">
                            <span
                                class="flex h-7 w-7 items-center justify-center rounded-md border border-neutral-900 bg-neutral-900 text-white text-xs font-black uppercase">
                                {{ Str::substr(auth()->user()->name, 0, 1) }}
                            </span>
                            <span class="hidden lg:block max-w-[9rem] truncate text-sm font-bold">{{ auth()->user()->name }}</span>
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
        class="fixed left-0 top-0 z-[70] h-[100dvh] w-72 bg-white border-r-2 border-neutral-900 shadow-[6px_0_0_rgba(23,23,23,0.18)] sm:hidden flex flex-col justify-between"
        role="dialog" aria-modal="true">
        <div>
            <!-- Header sidebar -->
            <div class="flex items-center justify-between px-4 py-4 border-b-2 border-neutral-200">
                <a href="{{ route('home') }}" class="text-lg font-black text-neutral-900 tracking-wider flex items-center gap-2">
                    <img src="/icons/icon.svg" alt="LaporUNTAN" class="w-7 h-7 rounded-sm border-2 border-neutral-900 bg-white shrink-0">
                    <span>TA</span>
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

                <!-- Tombol install app laporuntan di Drawer Mobile -->
                <div x-show="showInstallButton" x-cloak class="pt-2">
                    <button type="button" @click="triggerInstallApp()"
                        class="w-full flex items-center justify-center gap-2 px-3 py-2.5 rounded-md border-2 border-neutral-900 bg-amber-400 text-neutral-900 text-xs font-black uppercase tracking-wider shadow-[3px_3px_0_#171717] hover:bg-amber-300 transition">
                        <img src="/icons/icon.svg" alt="" class="w-4 h-4 rounded-sm border border-neutral-900 bg-white shrink-0">
                        <span>install app laporuntan</span>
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

    <!-- Modal Panduan Add to Home Screen Khusus iOS / Safari (Responsive Bottom Sheet di Mobile, Modal Tengah di Desktop) -->
    <div x-show="showIosModal" x-cloak x-transition.opacity
        class="fixed inset-0 z-[80] flex items-end sm:items-center justify-center bg-black/60 p-0 sm:p-4"
        role="dialog" aria-modal="true" aria-labelledby="ios-install-title">
        <div @click.outside="closeIosGuideModal()"
            x-transition:enter="transition ease-out duration-200 transform"
            x-transition:enter-start="translate-y-full sm:translate-y-0 sm:scale-95"
            x-transition:enter-end="translate-y-0 sm:scale-100"
            x-transition:leave="transition ease-in duration-150 transform"
            x-transition:leave-start="translate-y-0 sm:scale-100"
            x-transition:leave-end="translate-y-full sm:translate-y-0 sm:scale-95"
            class="w-full sm:max-w-md max-h-[88dvh] rounded-t-2xl sm:rounded-md border-t-2 sm:border-2 border-neutral-900 bg-white shadow-[0_-4px_20px_rgba(0,0,0,0.25)] sm:shadow-[6px_6px_0_#171717] overflow-hidden flex flex-col">
            <div class="sm:hidden flex justify-center pt-2 pb-1 bg-neutral-900">
                <span class="h-1 w-10 rounded-full bg-white/40"></span>
            </div>
            <div class="flex items-center justify-between px-5 py-3 sm:py-3.5 bg-neutral-900 text-white border-b-2 border-neutral-900 shrink-0">
                <div class="flex items-center gap-2.5">
                    <img src="/icons/icon.svg" alt="LaporUNTAN" class="w-6 h-6 rounded-sm border border-white bg-white">
                    <h3 id="ios-install-title" class="text-xs sm:text-sm font-black uppercase tracking-wider">
                        install app laporuntan (iOS)
                    </h3>
                </div>
                <button type="button" @click="closeIosGuideModal()"
                    class="rounded-xs border border-white/40 bg-neutral-800 px-2.5 py-1 text-xs font-black text-white hover:bg-neutral-700"
                    aria-label="Tutup panduan instalasi">
                    ✕
                </button>
            </div>

            <div class="p-5 space-y-4 text-neutral-900 overflow-y-auto overscroll-contain"
                style="padding-bottom: max(1.25rem, env(safe-area-inset-bottom));">
                <p class="text-xs sm:text-sm font-semibold text-neutral-700 leading-relaxed">
                    Pada perangkat iPhone atau iPad (Safari), pemasangan aplikasi ke layar utama dilakukan secara manual melalui menu <strong>Share</strong>:
                </p>

                <ol class="space-y-3 text-xs sm:text-sm font-bold text-neutral-800">
                    <li class="flex items-start gap-3 p-2.5 rounded-sm border-2 border-neutral-300 bg-neutral-50">
                        <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-sm border-2 border-neutral-900 bg-amber-400 text-neutral-900 font-black text-xs">1</span>
                        <div>
                            Ketuk tombol <strong>Share / Bagikan</strong> (ikon kotak dengan panah ke atas) pada bilah navigasi Safari.
                        </div>
                    </li>
                    <li class="flex items-start gap-3 p-2.5 rounded-sm border-2 border-neutral-300 bg-neutral-50">
                        <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-sm border-2 border-neutral-900 bg-amber-400 text-neutral-900 font-black text-xs">2</span>
                        <div>
                            Gulir daftar menu ke bawah lalu pilih <strong>Add to Home Screen</strong> (<em>Tambah ke Layar Utama</em>).
                        </div>
                    </li>
                    <li class="flex items-start gap-3 p-2.5 rounded-sm border-2 border-neutral-300 bg-neutral-50">
                        <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-sm border-2 border-neutral-900 bg-amber-400 text-neutral-900 font-black text-xs">3</span>
                        <div>
                            Ketuk <strong>Add / Tambah</strong> di pojok kanan atas untuk memasang ikon <strong>LaporUNTAN</strong>.
                        </div>
                    </li>
                </ol>

                <div class="pt-2 flex justify-end">
                    <button type="button" @click="closeIosGuideModal()"
                        class="w-full sm:w-auto px-5 py-2.5 rounded-md border-2 border-neutral-900 bg-neutral-900 text-white text-xs font-black uppercase tracking-wider shadow-[3px_3px_0_#9ca3af] hover:bg-neutral-800 transition">
                        Mengerti
                    </button>
                </div>
            </div>
        </div>
    </div>
</header>

@php
    $isHomeActive = request()->routeIs('home');
    $isValidasiActive = request()->routeIs('validasi');
    $isLaporActive = request()->routeIs('lapor');
    $isRiwayatActive = request()->routeIs('user.riwayat', 'riwayat', 'riwayat-laporan');
    $riwayatHref = (auth()->check() && auth()->user()->isPelapor()) ? route('user.riwayat') : route('riwayat');
@endphp

<!-- BOTTOM NAVIGATION BAR KHUSUS MOBILE (SINGLE-HAND APP SHELL) -->
<nav id="mobile-bottom-nav" aria-label="Navigasi Utama Mobile"
    class="sm:hidden print:hidden no-print fixed bottom-0 inset-x-0 z-40 bg-white border-t-2 border-neutral-900 shadow-[0_-3px_0_rgba(23,23,23,0.08)] select-none"
    style="padding-bottom: env(safe-area-inset-bottom);">
    <div class="mx-auto max-w-md grid grid-cols-4 items-end gap-1 px-1.5 pt-1.5 pb-1.5">
        <!-- 1. BERANDA -->
        <a href="{{ route('home') }}"
            aria-current="{{ $isHomeActive ? 'page' : 'false' }}"
            class="flex flex-col items-center justify-center gap-0.5 min-h-[48px] px-1 py-1.5 rounded-md transition-all {{ $isHomeActive ? 'bg-neutral-900 text-white border-2 border-neutral-900 shadow-[2px_2px_0_#9ca3af] -translate-y-[1px]' : 'text-neutral-600 border-2 border-transparent hover:text-neutral-900 active:bg-neutral-100' }}">
            <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="{{ $isHomeActive ? '2.5' : '2' }}">
                <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5.5v-6h-5v6H4a1 1 0 01-1-1v-9.5z" />
            </svg>
            <span class="text-[10px] font-black uppercase tracking-wide leading-tight">Beranda</span>
        </a>

        <!-- 2. VALIDASI -->
        <a href="{{ route('validasi') }}"
            aria-current="{{ $isValidasiActive ? 'page' : 'false' }}"
            class="flex flex-col items-center justify-center gap-0.5 min-h-[48px] px-1 py-1.5 rounded-md transition-all {{ $isValidasiActive ? 'bg-neutral-900 text-white border-2 border-neutral-900 shadow-[2px_2px_0_#9ca3af] -translate-y-[1px]' : 'text-neutral-600 border-2 border-transparent hover:text-neutral-900 active:bg-neutral-100' }}">
            <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="{{ $isValidasiActive ? '2.5' : '2' }}">
                <path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
            </svg>
            <span class="text-[10px] font-black uppercase tracking-wide leading-tight">Validasi</span>
        </a>

            <!-- 3. LAPOR (TOMBOL UTAMA MENONJOL DI BAGIAN TENGAH) -->
        <a href="{{ route('lapor') }}"
            aria-current="{{ $isLaporActive ? 'page' : 'false' }}"
            class="relative -mt-3.5 flex flex-col items-center justify-center gap-0.5 min-h-[54px] px-1.5 py-1.5 rounded-md border-2 border-neutral-900 transition-all active:translate-x-[1px] active:translate-y-[1px] {{ $isLaporActive ? 'bg-amber-400 text-neutral-900 shadow-[3px_3px_0_#171717]' : 'bg-neutral-900 text-white shadow-[3px_3px_0_#9ca3af]' }}">
            <span class="inline-flex items-center justify-center w-6 h-6 rounded-sm {{ $isLaporActive ? 'bg-neutral-900 text-amber-300' : 'bg-amber-400 text-neutral-900 border border-neutral-900' }}">
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.6">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m3-3H9" />
                </svg>
            </span>
            <span class="text-[10px] font-black uppercase tracking-wider leading-tight">Lapor</span>
        </a>

        <!-- 4. RIWAYAT -->
        <a href="{{ $riwayatHref }}"
            aria-current="{{ $isRiwayatActive ? 'page' : 'false' }}"
            class="flex flex-col items-center justify-center gap-0.5 min-h-[48px] px-1 py-1.5 rounded-md transition-all {{ $isRiwayatActive ? 'bg-neutral-900 text-white border-2 border-neutral-900 shadow-[2px_2px_0_#9ca3af] -translate-y-[1px]' : 'text-neutral-600 border-2 border-transparent hover:text-neutral-900 active:bg-neutral-100' }}">
            <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="{{ $isRiwayatActive ? '2.5' : '2' }}">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
            </svg>
            <span class="text-[10px] font-black uppercase tracking-wide leading-tight">Riwayat</span>
        </a>
    </div>
</nav>
