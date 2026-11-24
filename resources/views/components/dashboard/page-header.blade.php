@props([
    'title',
    'subtitle' => null,
    'badge' => null,
])

<div {{ $attributes->merge(['class' => 'shell-card shell-cascade-item p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4']) }}>
    <div class="min-w-0">
        <div class="flex items-center gap-2.5 flex-wrap">
            <h1 class="text-xl sm:text-2xl font-extrabold client-text-main tracking-tight">{{ $title }}</h1>
            @if($badge)
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold text-emerald-800 dark:text-emerald-300 bg-emerald-500/15 border border-emerald-500/30">
                    {{ $badge }}
                </span>
            @endif
        </div>
        @if($subtitle)
            <p class="text-xs sm:text-sm client-text-sub mt-1 leading-relaxed max-w-3xl">{{ $subtitle }}</p>
        @endif
    </div>

    @if(trim($slot) !== '')
        <div class="flex flex-wrap items-center gap-2 flex-shrink-0">
            {{ $slot }}
        </div>
    @endif
</div>
