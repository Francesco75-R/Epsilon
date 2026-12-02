@php
    $unreadCart = $headerCartUnreadCount ?? 0;
    $unreadFav = $headerFavUnreadCount ?? 0;
    $unreadMessages = $headerMessagesUnreadCount ?? $sidebarUnreadMessagesCount ?? (Auth::check() ? (int) \App\Models\Message::where('receiver_id', Auth::id())->where('lu', false)->count() : 0);
@endphp

<!-- Header supérieur Dashboard Glassmorphism -->
<header class="shell-header-bar h-16 w-full rounded-[20px] sticky top-3 z-30 flex items-center justify-between gap-2 px-3 sm:px-5">
    <div class="flex items-center gap-1.5 sm:gap-3 min-w-0 flex-1">
        <button id="member-mobile-menu-btn" class="lg:hidden min-w-[44px] min-h-[44px] flex items-center justify-center shell-chip client-text-main rounded-xl cursor-pointer flex-shrink-0" onclick="toggleSidebar()" type="button" aria-label="{{ __('Ouvrir le menu') }}">
            <span class="material-symbols-outlined text-[22px]">menu</span>
        </button>
        <div class="flex items-center gap-2 min-w-0">
            <span class="inline-flex items-center justify-center gap-1.5 text-[11px] font-bold uppercase tracking-wider text-emerald-700 dark:text-emerald-400 bg-emerald-500/15 border border-emerald-500/30 w-9 h-9 sm:w-auto sm:h-auto sm:px-2.5 sm:py-1 rounded-xl sm:rounded-full whitespace-nowrap flex-shrink-0" title="{{ __('Espace Membre') }}">
                <span class="material-symbols-outlined text-[16px]">shield_person</span>
                <span class="hidden sm:inline">{{ __('Espace Membre') }}</span>
            </span>
            <span class="client-text-muted hidden md:inline flex-shrink-0">|</span>
            <span class="text-xs sm:text-sm font-semibold client-text-sub hidden md:inline truncate">
                {{ __('Bienvenue') }}, {{ Auth::user()->prenom }}
            </span>
        </div>
    </div>

    <div class="flex items-center justify-end gap-1 sm:gap-2 flex-shrink-0">
        <!-- Pastille Messagerie non lue -->
        <a href="{{ route('dashboard.messages') }}" class="relative w-9 h-9 sm:w-10 sm:h-10 rounded-xl client-text-sub hover:text-emerald-400 hover:bg-white/10 transition-colors flex items-center justify-center flex-shrink-0" title="{{ __('Messagerie') }}" aria-label="{{ __('Messagerie') }}">
            <span class="material-symbols-outlined text-[21px]">chat</span>
            <span class="header-messages-count {{ $unreadMessages > 0 ? '' : 'hidden' }} absolute -top-0.5 -right-0.5 bg-emerald-500 text-white font-extrabold text-[10px] leading-none min-w-[18px] h-[18px] px-1 rounded-full flex items-center justify-center ring-2 ring-[var(--client-surface-ring)] shadow-sm">{{ $unreadMessages }}</span>
        </a>

        <!-- Pastille notification Favoris non vus -->
        <a href="{{ route('favoris.index') }}" class="relative w-9 h-9 sm:w-10 sm:h-10 rounded-xl client-text-sub hover:text-emerald-400 hover:bg-white/10 transition-colors flex items-center justify-center flex-shrink-0" title="{{ __('Mes favoris') }}" aria-label="{{ __('Mes favoris') }}">
            <span class="material-symbols-outlined text-[21px]">favorite</span>
            <span class="header-fav-count {{ $unreadFav > 0 ? '' : 'hidden' }} absolute -top-0.5 -right-0.5 bg-emerald-500 text-white font-extrabold text-[10px] leading-none min-w-[18px] h-[18px] px-1 rounded-full flex items-center justify-center ring-2 ring-[var(--client-surface-ring)] shadow-sm">{{ $unreadFav }}</span>
        </a>

        <!-- Pastille notification Panier non vus -->
        <a href="{{ route('panier.index') }}" class="relative w-9 h-9 sm:w-10 sm:h-10 rounded-xl client-text-sub hover:text-emerald-400 hover:bg-white/10 transition-colors flex items-center justify-center flex-shrink-0" title="{{ __('Mon panier') }}" aria-label="{{ __('Mon panier') }}">
            <span class="material-symbols-outlined text-[21px]">shopping_cart</span>
            <span class="header-cart-count {{ $unreadCart > 0 ? '' : 'hidden' }} absolute -top-0.5 -right-0.5 bg-emerald-500 text-white font-extrabold text-[10px] leading-none min-w-[18px] h-[18px] px-1 rounded-full flex items-center justify-center ring-2 ring-[var(--client-surface-ring)] shadow-sm">{{ $unreadCart }}</span>
        </a>

        <!-- Sélecteur de langue -->
        @include('partials.lang_switcher', ['variant' => 'glass', 'glassPrefix' => 'client'])

        <a href="{{ route('home') }}" class="hidden sm:inline-flex items-center justify-center gap-1.5 text-xs font-bold client-glass-subtle client-text-sub hover:text-emerald-400 h-9 w-9 xl:w-auto xl:px-3 rounded-xl transition-all whitespace-nowrap flex-shrink-0" title="{{ __('Accueil Public') }}" aria-label="{{ __('Accueil Public') }}">
            <span class="material-symbols-outlined text-[17px]">home</span>
            <span class="hidden xl:inline whitespace-nowrap">{{ __('Accueil Public') }}</span>
        </a>

        <!-- Avatar Profil Header -->
        <a href="{{ route('page_client') }}" class="flex items-center gap-2 pl-0.5 sm:pl-1 group flex-shrink-0" title="{{ __('Voir ma page client') }}">
            @php
                $userPhoto = Auth::user()->photo;
                $userPhotoUrl = $userPhoto && str_starts_with($userPhoto, 'http')
                    ? $userPhoto
                    : ($userPhoto && \Illuminate\Support\Facades\Storage::disk(config('filesystems.media_disk'))->exists($userPhoto)
                        ? \Illuminate\Support\Facades\Storage::disk(config('filesystems.media_disk'))->url($userPhoto)
                        : null);
            @endphp
            @if($userPhotoUrl)
            <img src="{{ $userPhotoUrl }}" alt="{{ Auth::user()->prenom }}" class="w-8 h-8 rounded-full object-cover ring-2 ring-emerald-400/40">
            @else
            <div class="w-8 h-8 rounded-full bg-emerald-500 text-white font-bold flex items-center justify-center text-xs shadow">
                {{ strtoupper(substr(Auth::user()->prenom ?? 'U', 0, 1)) }}
            </div>
            @endif
            <span class="hidden md:inline text-xs font-bold client-text-main">{{ Auth::user()->prenom }}</span>
        </a>
    </div>
</header>
