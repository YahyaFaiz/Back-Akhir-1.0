@extends('layouts.app')

@section('content')
    <style>
        [x-cloak] {
            display: none !important
        }
    </style>

    <!-- WRAPPER -->
    <div class="max-w-5xl mx-auto px-4 md:px-10 py-5">
        <!-- HEADER -->
        <div class="flex items-center gap-3 mb-5">
            <a href="{{ url()->previous() }}"
                class="inline-flex items-center justify-center w-10 h-10 rounded-md border border-neutral-500 bg-white hover:-translate-y-0.5 hover:translate-x-0.5 shadow-[3px_3px_0_#9ca3af] transition">
                <svg class="w-5 h-5 text-black" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                </svg>
            </a>
            <div class="flex flex-col">
                <span class="text-[11px] tracking-widest uppercase border border-neutral-500 px-2 py-0.5">setting</span>
                <h1 class="text-2xl font-extrabold text-black leading-tight">Setting Profile</h1>
            </div>
        </div>

        <!-- Card Settings (Pines Tabs) -->
        <div class="bg-white rounded-xl shadow-sm ring-1 ring-neutral-200 overflow-hidden p-12" x-data="{
            tabSelected: 1,
            tabId: $id('tabs'),
            tabButtonClicked(tabButton) {
                this.tabSelected = tabButton.id.replace(this.tabId + '-', '');
                this.tabRepositionMarker(tabButton);
            },
            tabRepositionMarker(tabButton) {
                // marker mengikuti ukuran & posisi button
                this.$refs.tabMarker.style.width = tabButton.offsetWidth + 'px';
                this.$refs.tabMarker.style.height = tabButton.offsetHeight + 'px';
                this.$refs.tabMarker.style.left = tabButton.offsetLeft + 'px';
            },
            tabContentActive(tabContent) {
                return this.tabSelected == tabContent.id.replace(this.tabId + '-content-', '');
            },
            tabButtonActive(tabContent) {
                const id = tabContent.id.split('-').slice(-1);
                return this.tabSelected == id;
            }
        }"
            x-init="tabRepositionMarker($refs.tabButtons.firstElementChild)">

            <!-- Tab Buttons -->
            <div x-ref="tabButtons"
                class="relative inline-grid items-center w-full h-10 grid-cols-3 p-1 text-neutral-600 bg-neutral-50 rounded-lg select-none border border-neutral-200">
                <button :id="$id(tabId)" @click="tabButtonClicked($el)" type="button"
                    :class="{ 'bg-white text-neutral-900': tabButtonActive($el) }"
                    class="relative z-20 inline-flex items-center justify-center w-full h-8 px-3 text-sm font-medium transition-all rounded-md cursor-pointer whitespace-nowrap">
                    Profile
                </button>
                <button :id="$id(tabId)" @click="tabButtonClicked($el)" type="button"
                    :class="{ 'bg-white text-neutral-900': tabButtonActive($el) }"
                    class="relative z-20 inline-flex items-center justify-center w-full h-8 px-3 text-sm font-medium transition-all rounded-md cursor-pointer whitespace-nowrap">
                    Password
                </button>
                <button :id="$id(tabId)" @click="tabButtonClicked($el)" type="button"
                    :class="{ 'bg-white text-neutral-900': tabButtonActive($el) }"
                    class="relative z-20 inline-flex items-center justify-center w-full h-8 px-3 text-sm font-medium transition-all rounded-md cursor-pointer whitespace-nowrap">
                    Appearance
                </button>
                <!-- Marker -->
                <div x-ref="tabMarker" class="absolute left-0 z-10 h-full duration-300 ease-out" x-cloak>
                    <div class="w-full h-full bg-white rounded-md shadow-sm ring-1 ring-neutral-200"></div>
                </div>
            </div>

            <!-- Tab Contents -->
            <div class="mt-4">
                <!-- Profile -->
                <div :id="$id(tabId + '-content')" x-show="tabContentActive($el)" class="relative" x-cloak>
                    <div class="space-y-4">
                        <div class="flex items-center justify-between">
                            <h2 class="text-base font-semibold text-neutral-900">Profile</h2>
                            <span class="inline-flex h-2 w-2 rounded-full bg-neutral-900/70"></span>
                        </div>
                        <form method="POST" action="{{ route('user.settings.update') }}" class="space-y-5">
                            @csrf
                            <div>
                                <label class="block text-sm font-medium text-neutral-800 mb-1">Name</label>
                                <input type="text" name="name" value="{{ old('name', auth()->user()->name) }}"
                                    class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-neutral-200 focus:border-neutral-400">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-neutral-800 mb-1">Email</label>
                                <input type="email" name="email" value="{{ old('email', auth()->user()->email) }}"
                                    class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-neutral-200 focus:border-neutral-400">
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="submit"
                                    class="inline-flex items-center justify-center px-4 py-2 h-10 text-sm font-medium text-white rounded-md border border-neutral-900 bg-neutral-900 hover:bg-neutral-800 focus:outline-none focus:ring-2 focus:ring-neutral-900/20">Save</button>
                                <span
                                    class="h-2 w-2 rounded-full bg-neutral-900/30 shadow-[2px_2px_0_rgba(0,0,0,0.15)]"></span>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Password -->
                <div :id="$id(tabId + '-content')" x-show="tabContentActive($el)" class="relative" x-cloak>
                    <div class="space-y-4">
                        <div class="flex items-center justify-between">
                            <h2 class="text-base font-semibold text-neutral-900">Update Password</h2>
                            <span class="inline-flex h-2 w-2 rounded-full bg-neutral-900/70"></span>
                        </div>
                        <form method="POST" action="{{ route('user.settings.password') }}" class="space-y-5">
                            @csrf
                            <div>
                                <label class="block text-sm font-medium text-neutral-800 mb-1">Current Password</label>
                                <input type="password" name="current_password"
                                    class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-neutral-200 focus:border-neutral-400">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-neutral-800 mb-1">New Password</label>
                                <input type="password" name="password"
                                    class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-neutral-200 focus:border-neutral-400">
                            </div>
                            <div>
                                <label class="block text-sm font-medium text-neutral-800 mb-1">Confirm Password</label>
                                <input type="password" name="password_confirmation"
                                    class="w-full rounded-lg border border-neutral-300 bg-white px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-neutral-200 focus:border-neutral-400">
                            </div>
                            <button type="submit"
                                class="inline-flex items-center justify-center px-4 py-2 h-10 text-sm font-medium text-white rounded-md border border-neutral-900 bg-neutral-900 hover:bg-neutral-800 focus:outline-none focus:ring-2 focus:ring-neutral-900/20">Save</button>
                        </form>
                    </div>
                </div>

                <!-- Appearance -->
                <div :id="$id(tabId + '-content')" x-show="tabContentActive($el)" class="relative" x-cloak>
                    <div class="space-y-2">
                        <h2 class="text-base font-semibold text-neutral-900">Appearance</h2>
                        <p class="text-sm text-neutral-600">Switch theme (coming soon)</p>
                        <div class="mt-3 grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <button disabled
                                class="inline-flex items-center justify-between px-3 py-2 text-sm rounded-lg border border-neutral-200 bg-neutral-50 text-neutral-500">
                                Light
                                <span class="text-[10px] px-2 py-0.5 rounded bg-white border border-neutral-200">Soon</span>
                            </button>
                            <button disabled
                                class="inline-flex items-center justify-between px-3 py-2 text-sm rounded-lg border border-neutral-200 bg-neutral-50 text-neutral-500">
                                Dark
                                <span class="text-[10px] px-2 py-0.5 rounded bg-white border border-neutral-200">Soon</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @if (session('status'))
            <div
                class="fixed bottom-5 right-5 px-4 py-3 rounded-lg bg-white text-neutral-900 shadow-lg ring-1 ring-neutral-200">
                {{ session('status') }}
            </div>
        @endif
    </div>
@endsection
