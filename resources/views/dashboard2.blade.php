<x-layouts::app :title="__('Welcome Admin')">
    <div class="flex h-full w-full flex-1 flex-col gap-6 rounded-xl p-6">
        <div class="flex flex-col items-center justify-center h-full text-neutral-500 min-h-[400px] rounded-xl border border-neutral-200 bg-white dark:border-neutral-700 dark:bg-neutral-800 p-8 text-center space-y-4">
            <h2 class="text-xl font-bold text-neutral-900 dark:text-neutral-100">Selamat Datang di Portal Admin LaporUNTAN</h2>
            <p class="text-xs text-neutral-500 dark:text-neutral-400 max-w-md">
                Pilih modul operasional di bawah ini atau gunakan navigasi sidebar untuk mengelola pemetaan wilayah spasial, laporan masuk, dan fasilitas kampus.
            </p>
            <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
                <a href="{{ route('dashboard') }}" wire:navigate
                    class="rounded-lg bg-indigo-600 px-4 py-2 text-xs font-bold text-white hover:bg-indigo-500 transition-colors">
                    📊 Buka Dashboard Utama
                </a>
                <a href="{{ route('pemetaanwilayah') }}" wire:navigate
                    class="rounded-lg border border-neutral-200 bg-neutral-50 px-4 py-2 text-xs font-bold text-neutral-700 hover:bg-neutral-100 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200 transition-colors">
                    🗺️ Pemetaan Wilayah
                </a>
                <a href="{{ route('laporanmasuk') }}" wire:navigate
                    class="rounded-lg border border-neutral-200 bg-neutral-50 px-4 py-2 text-xs font-bold text-neutral-700 hover:bg-neutral-100 dark:border-neutral-700 dark:bg-neutral-900 dark:text-neutral-200 transition-colors">
                    📥 Laporan Masuk
                </a>
            </div>
        </div>
    </div>
</x-layouts::app>
