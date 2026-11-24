@props([
    'tone' => 'neutral',
    'icon' => null,
])

@php
    $cls = match($tone) {
        'emerald' => 'text-emerald-800 dark:text-emerald-300 bg-emerald-500/15 border-emerald-500/30',
        'amber' => 'text-amber-800 dark:text-amber-300 bg-amber-500/15 border-amber-500/30',
        'sky' => 'text-sky-800 dark:text-sky-300 bg-sky-500/15 border-sky-500/30',
        'rose' => 'text-rose-800 dark:text-rose-300 bg-rose-500/15 border-rose-500/30',
        default => 'client-text-sub shell-chip',
    };
@endphp

<span {{ $attributes->merge(['class' => "zoom-sm px-2.5 py-0.5 rounded-full text-[11px] font-bold border inline-flex items-center gap-1 whitespace-nowrap {$cls}"]) }}>
    @if($icon)
        <span class="material-symbols-outlined text-[13px]">{{ $icon }}</span>
    @endif
    <span>{{ $slot }}</span>
</span>
