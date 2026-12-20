@props([
    'status',
])

@if ($status)
    <div {{ $attributes->merge(['class' => 'rounded-sm border-2 border-emerald-400 bg-emerald-50 px-3.5 py-2.5 text-xs font-bold text-emerald-800']) }}>
        {{ $status }}
    </div>
@endif
