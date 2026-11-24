@props([
    'icon' => 'inbox',
    'title',
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'shell-card shell-cascade-item p-10 text-center space-y-3']) }}>
    <div class="w-12 h-12 rounded-full shell-chip text-emerald-700 dark:text-emerald-300 flex items-center justify-center mx-auto">
        <span class="material-symbols-outlined text-[26px]">{{ $icon }}</span>
    </div>
    <h2 class="text-sm sm:text-base font-extrabold client-text-main">{{ $title }}</h2>
    @if($description)
        <p class="text-xs client-text-sub max-w-md mx-auto leading-relaxed">{{ $description }}</p>
    @endif
    @if(trim($slot) !== '')
        <div class="pt-1">
            {{ $slot }}
        </div>
    @endif
</div>
