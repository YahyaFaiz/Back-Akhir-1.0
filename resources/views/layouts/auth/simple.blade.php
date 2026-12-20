<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
        <style>
            html,
            body.auth-comic-body {
                background-color: #fafafa !important;
                color: #171717 !important;
                color-scheme: light !important;
            }
            .auth-comic-card [data-flux-label] {
                font-size: 0.75rem !important;
                font-weight: 900 !important;
                text-transform: uppercase !important;
                letter-spacing: 0.05em !important;
                color: #262626 !important;
            }
            .auth-comic-card input[data-flux-control],
            .auth-comic-card textarea[data-flux-control],
            .auth-comic-card select[data-flux-control] {
                border: 2px solid #a3a3a3 !important;
                border-radius: 0.125rem !important;
                background-color: #ffffff !important;
                color: #171717 !important;
                box-shadow: none !important;
                font-weight: 500 !important;
            }
            .auth-comic-card input[data-flux-control]:focus,
            .auth-comic-card textarea[data-flux-control]:focus,
            .auth-comic-card select[data-flux-control]:focus {
                border-color: #171717 !important;
                outline: none !important;
                --tw-ring-shadow: 0 0 #0000 !important;
                box-shadow: none !important;
            }
            .auth-comic-card button[type="submit"][data-flux-button],
            .auth-comic-card a[data-flux-button] {
                border-radius: 0.375rem !important;
                font-size: 0.75rem !important;
                font-weight: 900 !important;
                text-transform: uppercase !important;
                letter-spacing: 0.05em !important;
            }
            .auth-comic-card button[type="submit"][data-flux-button]:not([data-variant="ghost"]) {
                background-color: #171717 !important;
                color: #ffffff !important;
                border: 2px solid #171717 !important;
                box-shadow: 4px 4px 0 #9ca3af !important;
                transition: all 150ms ease !important;
            }
            .auth-comic-card button[type="submit"][data-flux-button]:not([data-variant="ghost"]):hover {
                background-color: #262626 !important;
                transform: translate(2px, 2px) !important;
                box-shadow: 2px 2px 0 #9ca3af !important;
            }
            .auth-comic-card [data-flux-link] {
                color: #171717 !important;
                font-weight: 700 !important;
                text-decoration: underline !important;
                text-decoration-thickness: 2px !important;
                text-underline-offset: 3px !important;
            }
            .auth-comic-card [data-flux-checkbox-indicator] {
                border: 2px solid #171717 !important;
                border-radius: 0.125rem !important;
                background-color: #ffffff !important;
            }
            .auth-comic-card [data-flux-checkbox][data-checked] [data-flux-checkbox-indicator] {
                background-color: #171717 !important;
                color: #ffffff !important;
            }
        </style>
    </head>
    <body class="auth-comic-body min-h-screen bg-neutral-50 text-neutral-900 font-sans antialiased flex flex-col">
        <!-- Navbar Ringkas Seragam dengan Sisi Pelapor -->
        <header class="sticky top-0 z-40 bg-white border-b-2 border-neutral-300">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-3 sm:py-3.5 flex items-center justify-between gap-3">
                <div class="flex items-center gap-2.5">
                    <a href="{{ route('home') }}" class="text-lg sm:text-xl font-black text-neutral-900 tracking-wider flex items-center gap-2">
                        <img src="/icons/icon.svg" alt="LaporUNTAN" class="w-7 h-7 rounded-sm border-2 border-neutral-900 bg-white shrink-0">
                        <span>TA</span>
                    </a>
                    <span class="hidden sm:inline-block px-2 py-0.5 text-[10px] font-black uppercase tracking-widest border-2 border-neutral-900 bg-neutral-100 text-neutral-900 rounded-sm">
                        LaporUNTAN WebGIS
                    </span>
                </div>

                <a href="{{ route('home') }}"
                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-md border-2 border-neutral-400 bg-white text-neutral-900 text-xs font-extrabold uppercase tracking-wider shadow-[2px_2px_0_#9ca3af] hover:border-neutral-900 hover:bg-neutral-50 transition-all">
                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                    </svg>
                    <span>Beranda</span>
                </a>
            </div>
        </header>

        <!-- Konten Utama Auth -->
        <main class="flex-1 flex flex-col items-center justify-center px-4 py-8 sm:py-12">
            <div class="w-full max-w-md">
                <div class="auth-comic-card bg-white border-2 border-neutral-900 rounded-md shadow-[6px_6px_0_#171717] p-6 sm:p-8 flex flex-col gap-6">
                    {{ $slot }}
                </div>
                <p class="mt-6 text-center text-xs font-medium text-neutral-500">
                    &copy; {{ date('Y') }} WebGIS Pelaporan Fasilitas Kampus.
                </p>
            </div>
        </main>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
