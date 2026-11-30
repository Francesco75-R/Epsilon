@php
    $variant = $variant ?? 'light';
    $glassPrefix = $glassPrefix ?? 'client';
    $currentLocale = app()->getLocale();
    $localesMap = [
        'fr' => ['flag' => '🇫🇷', 'code' => 'FR', 'name' => 'Français'],
        'en' => ['flag' => '🇬🇧', 'code' => 'EN', 'name' => 'English'],
        'de' => ['flag' => '🇩🇪', 'code' => 'DE', 'name' => 'Deutsch'],
        'es' => ['flag' => '🇪🇸', 'code' => 'ES', 'name' => 'Español'],
        'zh' => ['flag' => '🇨🇳', 'code' => 'ZH', 'name' => '中文'],
    ];
    if (!isset($localesMap[$currentLocale])) {
        $currentLocale = 'fr';
    }
    $activeLang = $localesMap[$currentLocale];

    $btnClass = $variant === 'glass'
        ? "{$glassPrefix}-glass-subtle {$glassPrefix}-text-main hover:text-emerald-600 dark:hover:text-emerald-400 inline-flex items-center justify-center gap-1 sm:gap-1.5 h-8 sm:h-10 px-1.5 sm:px-2.5 rounded-xl text-[11px] sm:text-xs font-bold transition-all cursor-pointer flex-shrink-0 whitespace-nowrap focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-500/70"
        : 'inline-flex items-center justify-center gap-1 sm:gap-1.5 h-8 sm:h-10 px-1.5 sm:px-2.5 rounded-xl border border-slate-200/85 bg-slate-50/90 hover:bg-slate-100 text-slate-800 text-[11px] sm:text-xs font-bold transition-all cursor-pointer flex-shrink-0 whitespace-nowrap focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600/60';

    $menuClass = $variant === 'glass'
        ? "{$glassPrefix}-glass-modal absolute right-0 mt-2 w-44 max-w-[calc(100vw-1.5rem)] rounded-2xl shadow-2xl py-1.5 z-50"
        : 'bg-white border border-slate-200/90 absolute right-0 mt-2 w-44 max-w-[calc(100vw-1.5rem)] rounded-2xl shadow-xl py-1.5 z-50';
@endphp

<div class="relative lang-switcher-wrapper flex-shrink-0">
    <button type="button"
            onclick="toggleLangSwitcherMenu(this, event)"
            aria-expanded="false"
            aria-haspopup="menu"
            class="{{ $btnClass }}"
            title="{{ __('Changer de langue') }}"
            aria-label="{{ __('Changer de langue') }}">
        <span class="text-sm leading-none inline-flex items-center">{{ $activeLang['flag'] }}</span>
        <span class="tracking-wide leading-none">{{ $activeLang['code'] }}</span>
        <span class="hidden sm:inline-flex header-sm-icon material-symbols-outlined text-[15px] opacity-75 leading-none">expand_more</span>
    </button>

    <div class="lang-switcher-menu hidden {{ $menuClass }}" role="menu">
        @foreach($localesMap as $locCode => $locMeta)
            @php
                $isActiveLoc = $locCode === $currentLocale;
                $itemClass = $variant === 'glass'
                    ? ($isActiveLoc
                        ? 'bg-emerald-500/20 text-emerald-700 dark:text-emerald-300 font-extrabold'
                        : "{$glassPrefix}-text-sub hover:bg-slate-900/5 dark:hover:bg-white/10 font-semibold")
                    : ($isActiveLoc
                        ? 'bg-emerald-50 text-emerald-800 font-extrabold'
                        : 'text-slate-700 hover:bg-slate-50 font-semibold');
            @endphp
            <a href="{{ route('lang.switch', ['locale' => $locCode]) }}"
               role="menuitem"
               class="flex items-center justify-between gap-2 px-3.5 py-2 text-xs transition-colors whitespace-nowrap {{ $itemClass }}">
                <span class="flex items-center gap-2 min-w-0">
                    <span class="text-sm leading-none inline-flex items-center flex-shrink-0">{{ $locMeta['flag'] }}</span>
                    <span class="truncate">{{ $locMeta['name'] }}</span>
                </span>
                <span class="text-[10px] opacity-75 uppercase flex-shrink-0">{{ $locMeta['code'] }}</span>
            </a>
        @endforeach
    </div>
</div>

@once
<script>
    function toggleLangSwitcherMenu(btn, event) {
        if (event) event.stopPropagation();
        var wrapper = btn.closest('.lang-switcher-wrapper');
        if (!wrapper) return;
        var menu = wrapper.querySelector('.lang-switcher-menu');
        if (!menu) return;

        document.querySelectorAll('.lang-switcher-menu').forEach(function (other) {
            if (other !== menu) {
                other.classList.add('hidden');
                var otherBtn = other.closest('.lang-switcher-wrapper')?.querySelector('button[aria-haspopup="menu"]');
                if (otherBtn) otherBtn.setAttribute('aria-expanded', 'false');
            }
        });
        var willOpen = menu.classList.contains('hidden');
        menu.classList.toggle('hidden');
        btn.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
    }

    document.addEventListener('click', function (event) {
        if (!event.target.closest('.lang-switcher-wrapper')) {
            document.querySelectorAll('.lang-switcher-menu').forEach(function (menu) {
                menu.classList.add('hidden');
                var btn = menu.closest('.lang-switcher-wrapper')?.querySelector('button[aria-haspopup="menu"]');
                if (btn) btn.setAttribute('aria-expanded', 'false');
            });
        }
    });
</script>
@endonce
