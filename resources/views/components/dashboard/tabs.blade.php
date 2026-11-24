@props([
    'tabs' => [],
])

<div {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-2.5 p-1 zoom-parent']) }} role="tablist">
    @foreach($tabs as $tab)
        @php $active = !empty($tab['active']); @endphp
        @if(!empty($tab['href']))
            <a href="{{ $tab['href'] }}"
               @if(!empty($tab['id'])) id="{{ $tab['id'] }}" @endif
               role="tab"
               aria-selected="{{ $active ? 'true' : 'false' }}"
               class="zoom-sm px-4 py-2.5 rounded-full text-xs sm:text-sm font-bold inline-flex items-center gap-2 min-h-[44px] {{ $active ? 'bg-[#047857] text-white shadow' : 'shell-chip client-text-sub hover:client-text-main' }}">
                @if(!empty($tab['icon']))
                    <span class="material-symbols-outlined text-[18px]">{{ $tab['icon'] }}</span>
                @endif
                <span>{{ $tab['label'] }}</span>
            </a>
        @else
            <button type="button"
                    @if(!empty($tab['id'])) id="{{ $tab['id'] }}" @endif
                    @if(!empty($tab['onclick'])) onclick="{{ $tab['onclick'] }}" @endif
                    role="tab"
                    aria-selected="{{ $active ? 'true' : 'false' }}"
                    class="zoom-sm px-4 py-2.5 rounded-full text-xs sm:text-sm font-bold cursor-pointer inline-flex items-center gap-2 min-h-[44px] {{ $active ? 'bg-[#047857] text-white shadow' : 'shell-chip client-text-sub hover:client-text-main' }}">
                @if(!empty($tab['icon']))
                    <span class="material-symbols-outlined text-[18px]">{{ $tab['icon'] }}</span>
                @endif
                <span>{{ $tab['label'] }}</span>
            </button>
        @endif
    @endforeach
</div>
