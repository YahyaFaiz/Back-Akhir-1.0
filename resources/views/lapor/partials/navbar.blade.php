<header x-data="{ mnav: false, userOpen: false }" x-init="$watch('mnav', v => document.body.classList.toggle('overflow-hidden', v));" @resize.window="if (window.innerWidth >= 640) { mnav = false }"
    @keydown.window.escape="mnav = false; userOpen = false" class="sticky top-0 z-50 bg-white border-b-2 border-neutral-300">
    <nav class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex items-center justify-between py-4 gap-3">

            <!-- Kiri: Hamburger (mobile) + Logo -->
            <div class="flex items-center gap-3">
                <!-- Hamburger (mobile) -->
                <button type="button" @click="mnav = true"
                    class="sm:hidden inline-flex items-center justify-center rounded-md border-2 border-neutral-400 px-3 py-2 text-neutral-800 hover:border-neutral-900 hover:bg-neutral-100 transition"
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
                    TA
                </a>
            </div>

            <!-- Kanan: Nav items + separator + User Dropdown -->
            <div class="flex items-center gap-3">
                <!-- Desktop Nav -->
                <ul class="hidden sm:flex items-center gap-2 lg:gap-3 text-sm font-semibold">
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
</header>
