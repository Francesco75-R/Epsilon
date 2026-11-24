@props([
    'label',
    'value',
    'hint' => null,
    'tone' => 'neutral',
    'icon' => null,
    'valueId' => null,
    'progress' => null,
])

@php
    $valueClass = match($tone) {
        'emerald' => 'text-emerald-700 dark:text-emerald-300',
        'amber' => 'text-amber-800 dark:text-amber-300',
        'sky' => 'text-sky-800 dark:text-sky-300',
        'rose' => 'text-rose-800 dark:text-rose-300',
        default => 'client-text-main',
    };
    $barClass = match($tone) {
        'emerald' => 'bg-emerald-500',
        'amber' => 'bg-amber-500',
        'sky' => 'bg-sky-500',
        'rose' => 'bg-rose-500',
        default => 'bg-[#047857]',
    };
@endphp

<div {{ $attributes->merge(['class' => 'shell-card shell-cascade-item zoom-md p-5 flex flex-col justify-between gap-2']) }}>
    <div class="flex items-center justify-between gap-2">
        <span class="text-xs font-bold uppercase tracking-wider client-text-muted">{{ $label }}</span>
        @if($icon)
            <span class="material-symbols-outlined text-[19px] client-text-muted">{{ $icon }}</span>
        @endif
    </div>

    <div @if($valueId) id="{{ $valueId }}" @endif class="text-2xl font-black tracking-tight {{ $valueClass }}">
        {{ $value }}
    </div>

    @if(!is_null($progress))
        <div class="w-full h-1.5 rounded-full shell-chip overflow-hidden mt-1">
            <div class="h-full rounded-full {{ $barClass }}" style="width: {{ max(0, min(100, (int) $progress)) }}%"></div>
        </div>
    @endif

    @if($hint)
        <p class="text-[11px] client-text-sub leading-relaxed">{{ $hint }}</p>
    @endif
</div>
