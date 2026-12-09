<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white dark:bg-zinc-800">
        <flux:sidebar sticky collapsible="mobile" class="border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:sidebar.header>
                <x-app-logo :sidebar="true" href="{{ route('dashboard') }}" wire:navigate />
                <flux:sidebar.collapse class="lg:hidden" />
            </flux:sidebar.header>

            <flux:sidebar.nav>
                <flux:sidebar.group :heading="__('Platform')" class="grid">
                    <flux:sidebar.item icon="home" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>
                        {{ __('Dashboard') }}
                    </flux:sidebar.item>

                    <!-- Kelompok Fitur Tambahan (Expandable) -->
                    <flux:sidebar.group expandable heading="Kelola laporan & Spasial" class="grid">
                        <flux:sidebar.item icon="map" :href="route('pemetaanwilayah')"
                            :current="request()->routeIs('pemetaanwilayah')" wire:navigate>
                            {{ __('Pemetaan Wilayah') }}
                        </flux:sidebar.item>

                        @php
                            $sidebarUser = auth()->user();
                            $sidebarAllowedNames = $sidebarUser?->getAllowedGeofenceNames();
                            $pendingLaporanQuery = \App\Models\Report::where('status', 'Menunggu');
                            if ($sidebarAllowedNames !== null) {
                                $pendingLaporanQuery->whereIn('status_geofence', $sidebarAllowedNames);
                            }
                            $pendingLaporanCount = $pendingLaporanQuery->count();
                        @endphp

                        <flux:sidebar.item icon="inbox" :href="route('laporanmasuk')"
                            :current="request()->routeIs('laporanmasuk')" wire:navigate>
                            <span class="flex w-full items-center justify-between gap-2">
                                <span>{{ __('Laporan Masuk') }}</span>
                                @if ($pendingLaporanCount > 0)
                                    <span title="{{ $pendingLaporanCount }} laporan baru menunggu konfirmasi"
                                        class="inline-flex items-center gap-1 rounded-full bg-red-600 px-1.5 py-0.5 text-[10px] font-bold leading-none text-white shadow-xs">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="size-3 shrink-0">
                                            <path fill-rule="evenodd" d="M10 2a6 6 0 0 0-6 6c0 1.887-.454 3.665-1.257 5.234a.75.75 0 0 0 .515 1.076 32.91 32.91 0 0 0 3.256.508 3.5 3.5 0 0 0 6.972 0 32.903 32.903 0 0 0 3.256-.508.75.75 0 0 0 .515-1.076A11.448 11.448 0 0 1 16 8a6 6 0 0 0-6-6ZM8.05 14.943a33.54 33.54 0 0 0 3.9 0 2 2 0 0 1-3.9 0Z" clip-rule="evenodd" />
                                        </svg>
                                        <span>{{ $pendingLaporanCount }}</span>
                                    </span>
                                @endif
                            </span>
                        </flux:sidebar.item>
                    </flux:sidebar.group>

                    <!-- Kelompok Fitur Tambahan (Expandable) -->
                    @if (auth()->user()?->isSuperAdmin() || auth()->user()?->can('viewAny', \App\Models\User::class))
                        <flux:sidebar.group expandable heading="Kelola Fasilitas & Akun" class="grid">
                            @if (auth()->user()?->isSuperAdmin())
                                <flux:sidebar.item icon="tag" :href="route('kelolaketegori')"
                                    :current="request()->routeIs('kelolaketegori')" wire:navigate>
                                    {{ __('Kategori & Subkategori') }}
                                </flux:sidebar.item>
                            @endif

                            <!-- Kelola Admin ganti pakai users atau shield-check -->
                            @can('viewAny', \App\Models\User::class)
                                <flux:sidebar.item icon="shield-check" :href="route('kelolaadmin')"
                                    :current="request()->routeIs('kelolaadmin')" wire:navigate>
                                    {{ __('Kelola Admin') }}
                                </flux:sidebar.item>
                            @endcan
                        </flux:sidebar.group>
                    @endif

                    <flux:sidebar.item icon="chart-bar" :href="route('rekapitulasi')"
                        :current="request()->routeIs('rekapitulasi*')" wire:navigate>
                        {{ __('Rekap') }}
                    </flux:sidebar.item>
                </flux:sidebar.group>
            </flux:sidebar.nav>

            <flux:spacer />

            <flux:sidebar.nav>
                <flux:sidebar.item icon="folder-git-2" href="https://github.com/laravel/livewire-starter-kit" target="_blank">
                    {{ __('Repository') }}
                </flux:sidebar.item>

                <flux:sidebar.item icon="book-open-text" href="https://laravel.com/docs/starter-kits#livewire" target="_blank">
                    {{ __('Documentation') }}
                </flux:sidebar.item>
            </flux:sidebar.nav>

            <x-desktop-user-menu class="hidden lg:block" :name="auth()->user()->name" />
        </flux:sidebar>

        <!-- Mobile User Menu -->
        <flux:header class="lg:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <flux:spacer />

            <flux:dropdown position="top" align="end">
                <flux:profile
                    :initials="auth()->user()->initials()"
                    icon-trailing="chevron-down"
                />

                <flux:menu>
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                <flux:avatar
                                    :name="auth()->user()->name"
                                    :initials="auth()->user()->initials()"
                                />

                                <div class="grid flex-1 text-start text-sm leading-tight">
                                    <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                                    <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                            {{ __('Settings') }}
                        </flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item
                            as="button"
                            type="submit"
                            icon="arrow-right-start-on-rectangle"
                            class="w-full cursor-pointer"
                            data-test="logout-button"
                        >
                            {{ __('Log out') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        {{ $slot }}

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @stack('scripts')
        @fluxScripts
    </body>
</html>
