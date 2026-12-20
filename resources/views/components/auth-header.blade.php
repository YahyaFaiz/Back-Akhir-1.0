@props([
    'title',
    'description',
])

<div class="flex w-full flex-col text-left border-b-2 border-neutral-200 pb-4">
    <span class="text-[10px] font-black tracking-widest uppercase border-2 border-neutral-900 bg-neutral-100 text-neutral-900 px-2 py-0.5 rounded-sm w-fit mb-2">
        Autentikasi
    </span>
    <h1 class="text-xl sm:text-2xl font-black uppercase tracking-tight text-neutral-900 leading-tight">{{ $title }}</h1>
    <p class="mt-1 text-sm font-medium text-neutral-600 leading-snug">{{ $description }}</p>
</div>
