@php
$unreadFavCount = $headerFavUnreadCount ?? 0;
$unreadCartCount = $headerCartUnreadCount ?? 0;
$unreadMessagesCount = Auth::check()
    ? (int) ($headerMessagesUnreadCount ?? \App\Models\Message::where('receiver_id', Auth::id())->where('lu', false)->count())
    : 0;
@endphp
<!-- ================================================================= -->
<!-- HEADER PRINCIPAL (Réorganisé, Moderne & Harmonieux)               -->
<!-- ================================================================= -->
<header class="fixed top-0 left-0 right-0 z-50 bg-white/95 backdrop-blur-xl border-b border-slate-200/80 shadow-[0_1px_12px_rgba(15,23,42,0.04)]">
    <div class="header-nav-container h-20 flex items-center justify-between gap-2 sm:gap-3 lg:gap-5">

        <!-- 1. GAUCHE: Logo officiel Epsilon & Navigation desktop -->
        <div class="flex items-center gap-3 lg:gap-6 flex-shrink-0 min-w-0">
            <!-- Logo & Marque -->
            <a class="flex items-center gap-2 sm:gap-3 group flex-shrink-0 public-header-logo" href="{{ route('home') }}" aria-label="{{ __('Epsilon Accueil') }}">
                <svg class="h-8 w-8 flex-shrink-0 object-contain" viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <rect width="100" height="100" rx="24" fill="#0A1128" />
                    <path d="M30 35H66C66 35 66 35 66 35C66 37.7614 63.7614 40 61 40H44V49H57C59.7614 49 62 51.2386 62 54C62 56.7614 59.7614 59 57 59H44V68H66C68.7614 68 71 70.2386 71 73C71 75.7614 68.7614 78 66 78H35C31.134 78 28 74.866 28 71V40C28 37.2386 30 35 30 35Z" fill="#FFFFFF" />
                    <circle cx="70" cy="35" r="11" fill="#10B981" />
                    <g transform="translate(52, 47)">
                        <path d="M0 7H15" stroke="#10B981" stroke-width="5" stroke-linecap="round" />
                        <path d="M10 2L15 7L10 12" stroke="#10B981" stroke-width="5" stroke-linecap="round" stroke-linejoin="round" />
                    </g>
                </svg>
                <div class="header-brand-text flex flex-col min-w-0">
                    <span class="font-extrabold text-xl sm:text-2xl tracking-tight text-primary leading-none">Epsilon</span>
                    <span class="text-[9px] sm:text-[10px] font-semibold text-secondary uppercase tracking-widest leading-tight mt-0.5 truncate">{{ __('Marketplace') }}</span>
                </div>
            </a>

            <!-- Liens de navigation (Grand écran) -->
            <nav class="hidden xl:flex items-center gap-1" aria-label="{{ __('Menu principal') }}">
                <a aria-current="page" class="px-2.5 2xl:px-3.5 py-2 rounded-xl text-sm font-bold bg-slate-100 text-primary whitespace-nowrap transition-all" href="{{ route('home') }}">
                    {{ __('Accueil') }}
                </a>
                <a class="px-2.5 2xl:px-3.5 py-2 rounded-xl text-sm font-medium text-slate-600 hover:text-primary hover:bg-slate-50 whitespace-nowrap transition-all" href="{{ route('home') }}#listing-feed">
                    {{ __('Explorer') }}
                </a>
                <a class="hidden 2xl:inline-flex px-3 py-2 rounded-xl text-sm font-medium text-slate-600 hover:text-primary hover:bg-slate-50 whitespace-nowrap transition-all" href="{{ route('home') }}#listing-feed">
                    {{ __('Boutiques Pro') }}
                </a>
            </nav>
        </div>

        <!-- 2. CENTRE: Barre de recherche intégrée (Desktop & Tablette - 100% Opérationnelle) -->
        <form action="{{ route('home') }}#listing-feed" method="GET" class="hidden md:flex flex-1 min-w-0 max-w-2xl items-center bg-slate-100/90 hover:bg-slate-100/100 rounded-2xl p-1.5 shadow-[0_1px_3px_rgba(15,23,42,0.04)] border border-slate-200/80 transition-all focus-within:border-secondary focus-within:bg-white focus-within:ring-2 focus-within:ring-secondary/20">
            <!-- Champ recherche textuelle -->
            <div class="flex items-center flex-1 min-w-[60px] lg:min-w-[90px] px-2 lg:px-3">
                <span class="material-symbols-outlined text-slate-500 text-[19px] mr-1.5 flex-shrink-0">search</span>
                <input id="header-search-input" name="q" value="{{ request('q') }}" class="w-full min-w-0 bg-transparent border-none outline-none text-sm text-slate-900 placeholder:text-slate-500" placeholder="{{ __('Rechercher un article...') }}" type="text" />
            </div>

            <!-- Séparateur vertical -->
            <div class="h-6 w-px bg-slate-200 flex-shrink-0"></div>

            <!-- Sélecteur de catégorie -->
            <div class="flex items-center px-1 lg:px-2 shrink min-w-0">
                <span class="material-symbols-outlined header-lg-icon text-slate-500 text-[17px] mr-1 flex-shrink-0 hidden lg:inline-flex">category</span>
                <select name="categorie" class="min-w-0 bg-transparent border-none outline-none text-xs font-medium text-slate-700 cursor-pointer pr-1 hover:text-primary transition-colors max-w-[96px] lg:max-w-[112px] xl:max-w-[140px] truncate" aria-label="{{ __('Catégories') }}">
                    <option value="">{{ __('Toutes catégories') }}</option>
                    <option value="Véhicules" {{ request('categorie') == 'Véhicules' ? 'selected' : '' }}>{{ __('Véhicules') }}</option>
                    <option value="Immobilier" {{ request('categorie') == 'Immobilier' ? 'selected' : '' }}>{{ __('Immobilier') }}</option>
                    <option value="Smartphones & Tech" {{ request('categorie') == 'Smartphones & Tech' ? 'selected' : '' }}>{{ __('High-Tech') }}</option>
                    <option value="Mode & Beauté" {{ request('categorie') == 'Mode & Beauté' ? 'selected' : '' }}>{{ __('Mode & Beauté') }}</option>
                    <option value="Maison" {{ request('categorie') == 'Maison' ? 'selected' : '' }}>{{ __('Maison') }}</option>
                    <option value="Emploi & Services" {{ request('categorie') == 'Emploi & Services' ? 'selected' : '' }}>{{ __('Emploi & Services') }}</option>
                </select>
            </div>

            <!-- Séparateur vertical -->
            <div class="h-6 w-px bg-slate-200 flex-shrink-0"></div>

            <!-- Sélecteur de localisation -->
            <div class="flex items-center px-1 lg:px-2 shrink min-w-0">
                <span class="material-symbols-outlined text-slate-500 text-[17px] mr-1 flex-shrink-0">location_on</span>
                <select name="lieu" class="min-w-0 bg-transparent border-none outline-none text-xs font-medium text-slate-700 cursor-pointer hover:text-primary transition-colors max-w-[68px] lg:max-w-[92px] xl:max-w-[115px] truncate" aria-label="{{ __('Localisation') }}">
                    <option value="">{{ __('Tout le Togo') }}</option>
                    <option value="Lomé" {{ request('lieu') == 'Lomé' ? 'selected' : '' }}>Lomé</option>
                    <option value="Kara" {{ request('lieu') == 'Kara' ? 'selected' : '' }}>Kara</option>
                    <option value="Sokodé" {{ request('lieu') == 'Sokodé' ? 'selected' : '' }}>Sokodé</option>
                    <option value="Kpalimé" {{ request('lieu') == 'Kpalimé' ? 'selected' : '' }}>Kpalimé</option>
                    <option value="Atakpamé" {{ request('lieu') == 'Atakpamé' ? 'selected' : '' }}>Atakpamé</option>
                </select>
            </div>

            <!-- Bouton de validation de recherche (Loupe) -->
            <button type="submit" class="w-9 h-9 flex items-center justify-center bg-secondary hover:bg-on-secondary-container text-white rounded-xl shadow-sm transition-all ml-1 flex-shrink-0 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-600" aria-label="{{ __('Lancer la recherche') }}">
                <span class="material-symbols-outlined text-[19px]">search</span>
            </button>
        </form>

        <!-- 3. DROITE: Actions utilisateur, Favoris, Panier, Messagerie, Langue & Connexion -->
        <div class="flex items-center lg:gap-2 flex-shrink-0 public-header-icons">
            <!-- Bouton recherche sur mobile (déploie la barre mobile) -->
            <button class="md:hidden w-8 h-8 sm:w-9 sm:h-9 rounded-xl hover:bg-slate-100 text-slate-700 transition-colors flex items-center justify-center flex-shrink-0 cursor-pointer" type="button" onclick="toggleMobileSearch()" aria-label="{{ __('Ouvrir la recherche mobile') }}">
                <span class="material-symbols-outlined text-[20px] sm:text-[21px]">search</span>
            </button>

            <!-- Favoris avec badge notification -->
            <a href="{{ Auth::check() ? route('favoris.index') : route('login') }}"
                class="relative w-8 h-8 sm:w-10 sm:h-10 rounded-xl text-slate-700 hover:text-primary hover:bg-slate-100 transition-all cursor-pointer flex items-center justify-center flex-shrink-0"
                title="{{ __('Mes favoris') }}" aria-label="{{ __('Mes favoris') }}">
                <span class="material-symbols-outlined text-[20px] sm:text-[21px]">favorite</span>
                <span class="header-fav-count {{ $unreadFavCount > 0 ? '' : 'hidden' }} absolute top-0.5 right-0.5 bg-emerald-600 text-white font-bold text-[10px] leading-none min-w-[17px] h-[17px] sm:min-w-[18px] sm:h-[18px] px-1 rounded-full flex items-center justify-center ring-2 ring-white shadow-sm">{{ $unreadFavCount }}</span>
            </a>

            <!-- Icône Panier avec pastille de notification (uniquement éléments non vus) -->
            <a href="{{ Auth::check() ? route('panier.index') : route('login') }}"
                class="relative w-8 h-8 sm:w-10 sm:h-10 rounded-xl text-slate-700 hover:text-secondary hover:bg-slate-100 transition-all cursor-pointer flex items-center justify-center flex-shrink-0"
                title="{{ __('Mon panier') }}" aria-label="{{ __('Mon panier') }}">
                <span class="material-symbols-outlined text-[20px] sm:text-[21px]">shopping_cart</span>
                <span class="header-cart-count {{ $unreadCartCount > 0 ? '' : 'hidden' }} absolute top-0.5 right-0.5 bg-emerald-600 text-white font-extrabold text-[10px] leading-none min-w-[17px] h-[17px] sm:min-w-[18px] sm:h-[18px] px-1 rounded-full flex items-center justify-center ring-2 ring-white shadow-sm">{{ $unreadCartCount }}</span>
            </a>

            <!-- Icône Messagerie synchronisée -->
            <a href="{{ Auth::check() ? route('dashboard.messages') : route('login') }}"
                class="relative w-8 h-8 sm:w-10 sm:h-10 rounded-xl text-slate-700 hover:text-primary hover:bg-slate-100 transition-all cursor-pointer flex items-center justify-center flex-shrink-0"
                title="{{ __('Messagerie') }}" aria-label="{{ __('Messagerie') }}">
                <span class="material-symbols-outlined text-[20px] sm:text-[21px]">chat_bubble</span>
                <span class="header-messages-count {{ $unreadMessagesCount > 0 ? '' : 'hidden' }} absolute top-0.5 right-0.5 bg-emerald-600 text-white font-bold text-[10px] leading-none min-w-[17px] h-[17px] sm:min-w-[18px] sm:h-[18px] px-1 rounded-full flex items-center justify-center ring-2 ring-white shadow-sm">{{ $unreadMessagesCount }}</span>
            </a>

            <!-- Sélecteur de langue -->
            @include('partials.lang_switcher', ['variant' => 'light'])

            @auth
            <!-- Profil Membre Connecté -->
            <a class="inline-flex items-center gap-1.5 sm:gap-2 h-8 sm:h-10 bg-slate-100 hover:bg-slate-200 text-primary font-bold text-xs sm:text-sm px-1.5 sm:px-3.5 rounded-xl whitespace-nowrap transition-all flex-shrink-0" href="{{ route('dashboard') }}" title="{{ __('Accéder à mon espace membre') }}">
                <div class="w-6 h-6 rounded-full bg-secondary text-white font-bold flex items-center justify-center text-[11px] flex-shrink-0">
                    {{ strtoupper(substr(Auth::user()->prenom ?? 'U', 0, 1)) }}
                </div>
                <span class="hidden sm:inline max-w-[90px] truncate">{{ Auth::user()->prenom }}</span>
            </a>
            @else
            <!-- Bouton Se Connecter (icône sur très petit mobile, texte dès sm pour éviter tout débordement multi-langues) -->
            <a class="inline-flex items-center justify-center gap-2 h-8 sm:h-10 bg-secondary hover:bg-[#0A1128] text-white font-bold text-xs xl:text-sm px-2 lg:px-4 rounded-xl shadow-md hover:shadow-lg whitespace-nowrap transition-all duration-200 ease-out flex-shrink-0" href="{{ route('login') }}" title="{{ __('Se connecter') }}" aria-label="{{ __('Se connecter') }}">
                <span class="material-symbols-outlined text-[19px] sm:text-[20px]">person</span>
                <span class="hidden lg:inline whitespace-nowrap">{{ __('Se connecter') }}</span>
            </a>
            @endauth
        </div>
    </div>

    <!-- Tiroir de recherche pour mobile (< 768px) -->
    <div id="mobile-search-bar" class="hidden md:hidden px-4 py-3 bg-slate-50 border-t border-slate-200">
        <form action="{{ route('home') }}#listing-feed" method="GET" class="flex items-center bg-white rounded-xl p-2 shadow-sm border border-slate-200">
            <span class="material-symbols-outlined text-slate-400 text-[20px] mr-2">search</span>
            <input name="q" value="{{ request('q') }}" class="w-full bg-transparent border-none outline-none text-sm text-slate-900 placeholder:text-slate-400" placeholder="{{ __('Rechercher sur Epsilon...') }}" type="text" />
            <button type="submit" class="bg-secondary text-white p-2 rounded-lg flex-shrink-0 ml-1.5" aria-label="{{ __('Valider') }}">
                <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
            </button>
        </form>
    </div>
</header>
