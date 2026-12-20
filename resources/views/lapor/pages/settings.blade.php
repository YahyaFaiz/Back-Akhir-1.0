@extends('lapor.layouts.app')
@section('body-class', 'bg-white')
@section('content')

<div class="mx-auto max-w-7xl sm:px-6 lg:px-8 py-2 sm:py-4">
    <style>
        [x-cloak] { display: none !important; }
    </style>

    <!-- HEADER -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-center mb-4 sm:mb-6 gap-4">
        <div class="flex items-center gap-2.5 sm:gap-3">
            <a href="{{ route('home') }}"
                aria-label="Kembali ke Beranda"
                class="inline-flex items-center justify-center w-9 h-9 sm:w-10 sm:h-10 rounded-md border-2 border-neutral-900 bg-white hover:translate-x-[2px] hover:translate-y-[2px] shadow-[3px_3px_0_#9ca3af] transition-all shrink-0">
                <svg class="w-4 h-4 sm:w-5 sm:h-5 text-black" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
            </a>
            <div class="flex flex-col">
                <span class="text-[10px] sm:text-[11px] font-black tracking-widest uppercase border-2 border-neutral-900 bg-neutral-100 text-neutral-900 px-2 py-0.5 rounded-sm w-fit mb-0.5 sm:mb-1">
                    PENGATURAN AKUN
                </span>
                <h1 class="text-xl sm:text-3xl font-black uppercase tracking-tight text-neutral-900 leading-tight">Profil & Keamanan</h1>
            </div>
        </div>
        <div class="hidden sm:flex flex-wrap items-center gap-3 w-full md:w-auto">
            <a href="{{ route('user.riwayat') }}"
                class="inline-flex items-center justify-center gap-2 rounded-md border-2 border-neutral-400 bg-white text-neutral-900 px-4 py-2.5 text-xs font-extrabold uppercase tracking-wider shadow-[3px_3px_0_#9ca3af] hover:border-neutral-900 hover:bg-neutral-50 transition-all">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                </svg>
                Riwayat Laporan
            </a>
            <a href="{{ route('lapor') }}"
                class="inline-flex items-center justify-center gap-2 rounded-md border-2 border-neutral-900 bg-neutral-900 text-white px-5 py-2.5 text-xs font-black uppercase tracking-wider shadow-[4px_4px_0_#9ca3af] hover:bg-neutral-800 hover:translate-x-[2px] hover:translate-y-[2px] hover:shadow-[2px_2px_0_#9ca3af] transition-all">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                </svg>
                Buat Laporan
            </a>
        </div>
    </div>

    <!-- FLASH NOTIFICATIONS -->
    @if (session('success_profile'))
        <div x-data="{ show: true }" x-show="show" x-transition
            class="mb-6 rounded-md border-2 border-neutral-900 bg-emerald-50 p-4 text-emerald-900 shadow-[4px_4px_0_#171717]">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-start gap-3">
                    <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-sm border-2 border-neutral-900 bg-emerald-600 text-white font-black text-xs">
                        ✓
                    </span>
                    <div>
                        <p class="text-xs font-black uppercase tracking-wider text-neutral-900">Profil Diperbarui</p>
                        <p class="mt-0.5 text-sm font-semibold text-emerald-800">{{ session('success_profile') }}</p>
                    </div>
                </div>
                <button type="button" @click="show = false"
                    class="rounded-sm border-2 border-neutral-900 bg-white px-2 py-0.5 text-xs font-black text-neutral-900 shadow-[2px_2px_0_#171717] hover:translate-x-[1px] hover:translate-y-[1px] hover:shadow-[1px_1px_0_#171717] transition-all">
                    ✕
                </button>
            </div>
        </div>
    @endif

    @if (session('success_password'))
        <div x-data="{ show: true }" x-show="show" x-transition
            class="mb-6 rounded-md border-2 border-neutral-900 bg-emerald-50 p-4 text-emerald-900 shadow-[4px_4px_0_#171717]">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-start gap-3">
                    <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-sm border-2 border-neutral-900 bg-emerald-600 text-white font-black text-xs">
                        ✓
                    </span>
                    <div>
                        <p class="text-xs font-black uppercase tracking-wider text-neutral-900">Password Diperbarui</p>
                        <p class="mt-0.5 text-sm font-semibold text-emerald-800">{{ session('success_password') }}</p>
                    </div>
                </div>
                <button type="button" @click="show = false"
                    class="rounded-sm border-2 border-neutral-900 bg-white px-2 py-0.5 text-xs font-black text-neutral-900 shadow-[2px_2px_0_#171717] hover:translate-x-[1px] hover:translate-y-[1px] hover:shadow-[1px_1px_0_#171717] transition-all">
                    ✕
                </button>
            </div>
        </div>
    @endif

    @if ($errors->any())
        <div x-data="{ show: true }" x-show="show" x-transition
            class="mb-6 rounded-md border-2 border-red-600 bg-red-50 p-4 text-red-900 shadow-[4px_4px_0_#171717]">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-start gap-3">
                    <span class="inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-sm border-2 border-neutral-900 bg-red-600 text-white font-black text-xs">
                        !
                    </span>
                    <div>
                        <p class="text-xs font-black uppercase tracking-wider text-red-800">Validasi Perubahan Gagal</p>
                        <ul class="mt-1.5 list-disc pl-4 space-y-0.5 text-xs font-bold text-red-700">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
                <button type="button" @click="show = false"
                    class="rounded-sm border-2 border-neutral-900 bg-white px-2 py-0.5 text-xs font-black text-neutral-900 shadow-[2px_2px_0_#171717] hover:translate-x-[1px] hover:translate-y-[1px] hover:shadow-[1px_1px_0_#171717] transition-all">
                    ✕
                </button>
            </div>
        </div>
    @endif

    <!-- GRID KONTEN UTAMA -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- KOLOM KIRI: KARTU IDENTITAS AKUN -->
        <div class="lg:col-span-4 space-y-6">
            <div class="bg-white border-2 border-neutral-900 rounded-md p-6 shadow-[6px_6px_0_#171717]">
                <div class="flex items-center gap-4 pb-5 border-b-2 border-neutral-200">
                    <div class="w-14 h-14 rounded-md border-2 border-neutral-900 bg-neutral-900 text-white flex items-center justify-center text-xl font-black uppercase shadow-[3px_3px_0_#9ca3af] shrink-0">
                        {{ $user->initials() }}
                    </div>
                    <div class="min-w-0">
                        <h2 class="text-lg font-black text-neutral-900 truncate">{{ $user->name }}</h2>
                        <p class="text-xs font-mono font-semibold text-neutral-600 truncate">{{ $user->email }}</p>
                    </div>
                </div>

                <div class="mt-5 space-y-3.5 text-sm">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-extrabold uppercase tracking-wider text-neutral-500">Email Identitas</span>
                        <span class="text-xs font-mono font-bold text-neutral-900 truncate max-w-[180px]" title="{{ $user->email }}">{{ $user->email }}</span>
                    </div>

                    <div class="flex items-center justify-between">
                        <span class="text-xs font-extrabold uppercase tracking-wider text-neutral-500">Peran Akun</span>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-sm text-[11px] font-black uppercase tracking-wider border-2 border-neutral-900 bg-neutral-100 text-neutral-900">
                            {{ $user->role_label }}
                        </span>
                    </div>

                    <div class="flex items-center justify-between">
                        <span class="text-xs font-extrabold uppercase tracking-wider text-neutral-500">Status Akun</span>
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-sm text-[11px] font-extrabold uppercase tracking-wider border-2 {{ $user->is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-400' : 'bg-red-50 text-red-700 border-red-400' }}">
                            {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                        </span>
                    </div>

                    <div class="flex items-center justify-between">
                        <span class="text-xs font-extrabold uppercase tracking-wider text-neutral-500">Terdaftar Sejak</span>
                        <span class="text-xs font-bold text-neutral-800">
                            {{ $user->created_at ? $user->created_at->format('d/m/Y') : '-' }}
                        </span>
                    </div>

                    <div class="flex items-center justify-between pt-3 border-t-2 border-neutral-200">
                        <span class="text-xs font-extrabold uppercase tracking-wider text-neutral-500">Total Laporan Saya</span>
                        <a href="{{ route('user.riwayat') }}" class="inline-flex items-center gap-1.5 text-xs font-black text-neutral-900 underline decoration-2 underline-offset-4 hover:text-neutral-700">
                            {{ $reportCount }} Laporan
                        </a>
                    </div>
                </div>
            </div>

            <div class="bg-neutral-50 border-2 border-neutral-400 rounded-md p-4 shadow-[4px_4px_0_#9ca3af]">
                <p class="text-xs font-black uppercase tracking-wider text-neutral-900 mb-1">Keamanan Akun</p>
                <p class="text-xs font-medium leading-relaxed text-neutral-600">
                    Seluruh perubahan profil dan kata sandi hanya berlaku untuk akun Anda yang sedang aktif. Peran serta hak akses dikunci oleh sistem demi menjaga integritas data pelaporan.
                </p>
            </div>
        </div>

        <!-- KOLOM KANAN: FORMULIR PROFIL & PASSWORD -->
        <div class="lg:col-span-8 space-y-6">
            <!-- KARTU 1: INFORMASI PROFIL -->
            <div class="bg-white border-2 border-neutral-400 rounded-md p-5 sm:p-6 shadow-[4px_4px_0_#9ca3af]">
                <div class="border-b-2 border-neutral-200 pb-4 mb-5">
                    <h2 class="text-base sm:text-lg font-black uppercase tracking-wide text-neutral-900">Informasi Profil</h2>
                    <p class="text-sm font-medium text-neutral-600 mt-1">Perbarui nama tampilan dan alamat email identitas akun Anda.</p>
                </div>

                <form method="POST" action="{{ route('user.settings.profile') }}" class="space-y-5"
                    x-data="{ submittingProfile: false }"
                    @submit="if (submittingProfile) { $event.preventDefault(); return; } submittingProfile = true">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="name" class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-1.5">
                            Nama Pengguna
                        </label>
                        <input id="name" name="name" type="text" required maxlength="255"
                            value="{{ old('name', $user->name) }}"
                            autocomplete="name"
                            class="w-full rounded-sm border-2 border-neutral-400 bg-white px-3.5 py-2.5 text-sm font-medium text-neutral-900 focus:border-neutral-900 focus:outline-none">
                        @error('name')
                            <p class="mt-1.5 text-xs font-bold text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="email" class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-1.5">
                            Email Akun (Identitas Login)
                        </label>
                        <input id="email" name="email" type="email" required maxlength="255"
                            value="{{ old('email', $user->email) }}"
                            autocomplete="email"
                            class="w-full rounded-sm border-2 border-neutral-400 bg-white px-3.5 py-2.5 text-sm font-mono font-medium text-neutral-900 focus:border-neutral-900 focus:outline-none">
                        <p class="mt-1 text-[11px] font-medium text-neutral-500">Email ini digunakan sebagai identitas autentikasi akun Anda.</p>
                        @error('email')
                            <p class="mt-1.5 text-xs font-bold text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-1.5">
                            Peran & Hak Akses
                        </label>
                        <input type="text" disabled readonly
                            value="{{ $user->role_label }} (Terkunci oleh Sistem)"
                            class="w-full rounded-sm border-2 border-neutral-300 bg-neutral-100 px-3.5 py-2.5 text-sm font-bold text-neutral-500 cursor-not-allowed">
                    </div>

                    <div class="pt-2 flex justify-end">
                        <button type="submit" :disabled="submittingProfile"
                            class="w-full sm:w-auto inline-flex items-center justify-center gap-2 bg-neutral-900 text-white border-2 border-neutral-900 px-5 py-2.5 rounded-md text-xs font-black uppercase tracking-wider shadow-[4px_4px_0_#9ca3af] hover:bg-neutral-800 hover:translate-x-[2px] hover:translate-y-[2px] hover:shadow-[2px_2px_0_#9ca3af] disabled:opacity-50 disabled:cursor-not-allowed transition-all">
                            <template x-if="submittingProfile">
                                <svg class="animate-spin h-4 w-4 text-white shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                            </template>
                            <span x-text="submittingProfile ? 'Menyimpan...' : 'Simpan Perubahan Profil'"></span>
                        </button>
                    </div>
                </form>
            </div>

            <!-- KARTU 2: UBAH PASSWORD -->
            <div class="bg-white border-2 border-neutral-400 rounded-md p-5 sm:p-6 shadow-[4px_4px_0_#9ca3af]"
                 x-data="{ showCurrent: false, showNew: false, showConfirm: false, submittingPassword: false }">
                <div class="border-b-2 border-neutral-200 pb-4 mb-5">
                    <h2 class="text-base sm:text-lg font-black uppercase tracking-wide text-neutral-900">Ubah Password</h2>
                    <p class="text-sm font-medium text-neutral-600 mt-1">Masukkan password lama Anda untuk verifikasi sebelum menetapkan password baru.</p>
                </div>

                <form method="POST" action="{{ route('user.settings.password') }}" class="space-y-5"
                    @submit="if (submittingPassword) { $event.preventDefault(); return; } submittingPassword = true">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="current_password" class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-1.5">
                            Password Lama (Saat Ini)
                        </label>
                        <div class="relative">
                            <input id="current_password" name="current_password" :type="showCurrent ? 'text' : 'password'" required
                                autocomplete="current-password"
                                placeholder="Masukkan password saat ini"
                                class="w-full rounded-sm border-2 border-neutral-400 bg-white pl-3.5 pr-16 py-2.5 text-sm font-medium text-neutral-900 focus:border-neutral-900 focus:outline-none">
                            <button type="button" @click="showCurrent = !showCurrent"
                                class="absolute right-2.5 top-2 px-2 py-1 text-[10px] font-black uppercase tracking-wider border-2 border-neutral-400 bg-neutral-50 text-neutral-700 rounded-sm hover:border-neutral-900"
                                x-text="showCurrent ? 'Tutup' : 'Lihat'"></button>
                        </div>
                        @error('current_password')
                            <p class="mt-1.5 text-xs font-bold text-red-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="password" class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-1.5">
                                Password Baru
                            </label>
                            <div class="relative">
                                <input id="password" name="password" :type="showNew ? 'text' : 'password'" required
                                    autocomplete="new-password"
                                    placeholder="Minimal 8 karakter"
                                    class="w-full rounded-sm border-2 border-neutral-400 bg-white pl-3.5 pr-16 py-2.5 text-sm font-medium text-neutral-900 focus:border-neutral-900 focus:outline-none">
                                <button type="button" @click="showNew = !showNew"
                                    class="absolute right-2.5 top-2 px-2 py-1 text-[10px] font-black uppercase tracking-wider border-2 border-neutral-400 bg-neutral-50 text-neutral-700 rounded-sm hover:border-neutral-900"
                                    x-text="showNew ? 'Tutup' : 'Lihat'"></button>
                            </div>
                            @error('password')
                                <p class="mt-1.5 text-xs font-bold text-red-600">{{ $message }}</p>
                            @enderror
                        </div>

                        <div>
                            <label for="password_confirmation" class="block text-xs font-black uppercase tracking-wider text-neutral-700 mb-1.5">
                                Konfirmasi Password Baru
                            </label>
                            <div class="relative">
                                <input id="password_confirmation" name="password_confirmation" :type="showConfirm ? 'text' : 'password'" required
                                    autocomplete="new-password"
                                    placeholder="Ulangi password baru"
                                    class="w-full rounded-sm border-2 border-neutral-400 bg-white pl-3.5 pr-16 py-2.5 text-sm font-medium text-neutral-900 focus:border-neutral-900 focus:outline-none">
                                <button type="button" @click="showConfirm = !showConfirm"
                                    class="absolute right-2.5 top-2 px-2 py-1 text-[10px] font-black uppercase tracking-wider border-2 border-neutral-400 bg-neutral-50 text-neutral-700 rounded-sm hover:border-neutral-900"
                                    x-text="showConfirm ? 'Tutup' : 'Lihat'"></button>
                            </div>
                            @error('password_confirmation')
                                <p class="mt-1.5 text-xs font-bold text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="pt-2 flex justify-end">
                        <button type="submit" :disabled="submittingPassword"
                            class="w-full sm:w-auto inline-flex items-center justify-center gap-2 bg-neutral-900 text-white border-2 border-neutral-900 px-5 py-2.5 rounded-md text-xs font-black uppercase tracking-wider shadow-[4px_4px_0_#9ca3af] hover:bg-neutral-800 hover:translate-x-[2px] hover:translate-y-[2px] hover:shadow-[2px_2px_0_#9ca3af] disabled:opacity-50 disabled:cursor-not-allowed transition-all">
                            <template x-if="submittingPassword">
                                <svg class="animate-spin h-4 w-4 text-white shrink-0" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                </svg>
                            </template>
                            <span x-text="submittingPassword ? 'Memperbarui...' : 'Perbarui Password'"></span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@endsection
