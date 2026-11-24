@php
    $user = $user ?? Auth::user();
    $activeSection = $activeSection ?? 'dashboard';
    $isDashboardPage = request()->routeIs('dashboard');
    $adBadgeCount = isset($myAnnonces) ? $myAnnonces->count() : ($sidebarAdCount ?? 0);
    $cartBadgeTotal = $sidebarCartTotalCount ?? 0;
    $favBadgeTotal = $sidebarFavTotalCount ?? 0;
    $sigPendingCount = $sidebarSignalementPendingCount ?? 0;
    $unreadMsgCount = $sidebarUnreadMessagesCount ?? 0;
@endphp

<!-- Overlay Mobile pour la Sidebar -->
<div class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs z-40 hidden lg:hidden" id="sidebar-backdrop" onclick="toggleSidebar()"></div>

<!-- ================================================================= -->
<!-- SIDEBAR MEMBRE GAUCHE FLOTTANTE GLASSMORPHISM                      -->
<!-- ================================================================= -->
<aside id="member-sidebar"
       class="client-glass-sidebar fixed lg:sticky top-3 lg:top-5 bottom-3 lg:bottom-auto lg:h-[calc(100vh-2.5rem)] left-3 lg:left-auto z-50 w-[264px] flex-shrink-0 flex flex-col justify-between rounded-[24px] p-5 shadow-2xl transition-transform duration-300 -translate-x-[115%] lg:translate-x-0 overflow-y-auto no-scrollbar">
    <div class="flex flex-col space-y-5">
        <!-- Logo & Marque Epsilon -->
        <div class="pb-3 border-b client-border-divider flex items-center justify-between">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5 group">
                <svg class="h-8 w-auto object-contain" viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <rect width="100" height="100" rx="24" fill="#0A1128" />
                    <path d="M30 35H66C66 35 66 35 66 35C66 37.7614 63.7614 40 61 40H44V49H57C59.7614 49 62 51.2386 62 54C62 56.7614 59.7614 59 57 59H44V68H66C68.7614 68 71 70.2386 71 73C71 75.7614 68.7614 78 66 78H35C31.134 78 28 74.866 28 71V40C28 37.2386 30 35 30 35Z" fill="#FFFFFF" />
                    <circle cx="70" cy="35" r="11" fill="#10B981" />
                    <g transform="translate(52, 47)">
                        <path d="M0 7H15" stroke="#10B981" stroke-width="5" stroke-linecap="round" />
                        <path d="M10 2L15 7L10 12" stroke="#10B981" stroke-width="5" stroke-linecap="round" stroke-linejoin="round" />
                    </g>
                </svg>
                <div class="flex flex-col">
                    <span class="font-extrabold text-lg tracking-tight client-text-main leading-none">Epsilon</span>
                    <span class="text-[10px] font-bold text-emerald-400 tracking-wider uppercase mt-0.5">{{ __('Espace Membre') }}</span>
                </div>
            </a>
            <button type="button" class="lg:hidden p-1.5 rounded-lg client-glass-subtle client-text-muted" onclick="toggleSidebar()">
                <span class="material-symbols-outlined text-[18px]">close</span>
            </button>
        </div>

        <!-- Profil Utilisateur dans la Sidebar -->
        <div class="p-3 rounded-2xl client-glass-subtle flex items-center gap-3">
            <div class="relative flex-shrink-0">
                @if($user->photo && file_exists(public_path($user->photo)))
                <img src="{{ asset($user->photo) }}" alt="{{ $user->prenom }}" class="w-11 h-11 rounded-full object-cover ring-2 ring-emerald-400/50 shadow-sm">
                @else
                <div class="w-11 h-11 rounded-full bg-emerald-500 text-white font-bold flex items-center justify-center text-sm shadow-sm ring-2 ring-emerald-400/30">
                    {{ strtoupper(substr($user->prenom ?? 'U', 0, 1)) }}
                </div>
                @endif
                <div class="absolute bottom-0 right-0 w-3 h-3 rounded-full bg-emerald-400 ring-2 ring-[var(--client-surface-ring)] shadow-[0_0_6px_#10B981]"></div>
            </div>
            <div class="flex flex-col min-w-0">
                <span class="font-bold text-xs sm:text-sm client-text-main truncate">{{ $user->prenom }} {{ $user->nom }}</span>
                @if(($user->profil ?? 'client') === 'vendeur')
                <span class="text-[10px] font-bold text-emerald-400 bg-emerald-500/20 border border-emerald-500/30 px-2 py-0.5 rounded-full w-max mt-1 whitespace-nowrap">{{ __('Compte Vendeur') }}</span>
                @else
                <span class="text-[10px] font-bold text-blue-300 bg-blue-500/20 border border-blue-500/30 px-2 py-0.5 rounded-full w-max mt-1 whitespace-nowrap">{{ __('Compte Client') }}</span>
                @endif
            </div>
        </div>

        <!-- Bouton CTA principal : Publier une annonce -->
        <div>
            @if($isDashboardPage)
            <button type="button" onclick="switchDashboardTab('publier')" class="w-full flex items-center justify-center gap-2 py-2.5 px-3 bg-[#047857] hover:bg-[#059669] text-white rounded-xl font-bold text-xs sm:text-sm shadow-lg transition-all active:scale-[0.98] cursor-pointer min-w-0" style="box-shadow: 0 4px 16px rgba(16, 185, 129, 0.30);">
                <span class="material-symbols-outlined text-[20px] flex-shrink-0">add_circle</span>
                <span class="truncate">{{ __('Publier une annonce') }}</span>
            </button>
            @else
            <a href="{{ $user->canPublishAnnonce() ? route('dashboard', ['tab' => 'publier']) : route('annonces.create') }}" class="w-full flex items-center justify-center gap-2 py-2.5 px-3 bg-[#047857] hover:bg-[#059669] text-white rounded-xl font-bold text-xs sm:text-sm shadow-lg transition-all active:scale-[0.98] min-w-0" style="box-shadow: 0 4px 16px rgba(16, 185, 129, 0.30);">
                <span class="material-symbols-outlined text-[20px] flex-shrink-0">add_circle</span>
                <span class="truncate">{{ __('Publier une annonce') }}</span>
            </a>
            @endif
        </div>

        <!-- Menu de navigation -->
        <nav class="flex flex-col gap-1 text-[13px] min-w-0" id="sidebar-nav">
            @if($isDashboardPage)
            <button type="button" onclick="switchDashboardTab('dashboard')" id="nav-btn-dashboard" class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-semibold transition-all client-nav-active cursor-pointer text-left min-w-0">
                <span class="material-symbols-outlined text-[20px] flex-shrink-0">dashboard</span>
                <span class="truncate">{{ __('Tableau de bord') }}</span>
            </button>
            <button type="button" onclick="switchDashboardTab('mes-annonces')" id="nav-btn-mes-annonces" class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl font-medium client-nav-link transition-all cursor-pointer text-left min-w-0">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="material-symbols-outlined text-[20px] flex-shrink-0">inventory_2</span>
                    <span class="truncate">{{ __('Mes annonces') }}</span>
                </div>
                <span class="client-glass-subtle text-[11px] font-bold px-2 py-0.5 rounded-full flex-shrink-0" id="sidebar-ad-count">{{ $adBadgeCount }}</span>
            </button>
            <button type="button" onclick="switchDashboardTab('profil')" id="nav-btn-profil" class="flex items-center gap-3 px-3 py-2 rounded-xl font-medium client-nav-link transition-all cursor-pointer text-left min-w-0">
                <span class="material-symbols-outlined text-[20px] flex-shrink-0">person</span>
                <span class="truncate">{{ __('Mon Profil') }}</span>
            </button>
            @else
            <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl font-medium client-nav-link transition-all min-w-0">
                <span class="material-symbols-outlined text-[20px] flex-shrink-0">dashboard</span>
                <span class="truncate">{{ __('Tableau de bord') }}</span>
            </a>
            <a href="{{ route('dashboard', ['tab' => 'mes-annonces']) }}" class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl font-medium client-nav-link transition-all min-w-0">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="material-symbols-outlined text-[20px] flex-shrink-0">inventory_2</span>
                    <span class="truncate">{{ __('Mes annonces') }}</span>
                </div>
                <span class="client-glass-subtle text-[11px] font-bold px-2 py-0.5 rounded-full flex-shrink-0" id="sidebar-ad-count">{{ $adBadgeCount }}</span>
            </a>
            <a href="{{ route('dashboard', ['tab' => 'profil']) }}" class="flex items-center gap-3 px-3 py-2 rounded-xl font-medium client-nav-link transition-all min-w-0">
                <span class="material-symbols-outlined text-[20px] flex-shrink-0">person</span>
                <span class="truncate">{{ __('Mon Profil') }}</span>
            </a>
            @endif

            <!-- Messagerie (Onglet dédié avec pastille verte des messages non lus) -->
            <a href="{{ route('dashboard.messages') }}" id="nav-link-messages" class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl transition-all min-w-0 {{ $activeSection === 'messages' ? 'client-nav-active font-semibold' : 'client-nav-link font-medium' }}">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="material-symbols-outlined text-[20px] flex-shrink-0">chat</span>
                    <span class="truncate">{{ __('Messagerie') }}</span>
                </div>
                <span id="sidebar-unread-messages-count" class="{{ $unreadMsgCount > 0 ? 'bg-emerald-500 text-white shadow-[0_0_10px_rgba(16,185,129,0.5)]' : 'client-glass-subtle client-text-muted' }} text-[11px] font-bold px-2 py-0.5 rounded-full flex-shrink-0">{{ $unreadMsgCount }}</span>
            </a>

            <!-- Liens permanents Mon panier, Commandes, Remboursements, Portefeuille Vendeur, Mes favoris & Mes signalements -->
            <a href="{{ route('panier.index') }}" id="nav-link-panier" class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl transition-all min-w-0 {{ $activeSection === 'panier' ? 'client-nav-active font-semibold' : 'client-nav-link font-medium' }}">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="material-symbols-outlined text-[20px] flex-shrink-0">shopping_cart</span>
                    <span class="truncate">{{ __('Mon panier') }}</span>
                </div>
                <span class="client-glass-subtle text-[11px] font-bold px-2 py-0.5 rounded-full flex-shrink-0" id="sidebar-cart-total-count">{{ $cartBadgeTotal }}</span>
            </a>

            <a href="{{ route('commandes.index') }}" id="nav-link-commandes" class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl transition-all min-w-0 {{ $activeSection === 'commandes' ? 'client-nav-active font-semibold' : 'client-nav-link font-medium' }}">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="material-symbols-outlined text-[20px] flex-shrink-0">receipt_long</span>
                    <span class="truncate">{{ __('Mes commandes') }}</span>
                </div>
            </a>

            <a href="{{ route('remboursements.index') }}" id="nav-link-remboursements" class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl transition-all min-w-0 {{ $activeSection === 'remboursements' ? 'client-nav-active font-semibold' : 'client-nav-link font-medium' }}">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="material-symbols-outlined text-[20px] flex-shrink-0">currency_exchange</span>
                    <span class="truncate">{{ __('Remboursements') }}</span>
                </div>
            </a>

            <a href="{{ route('transactions.index') }}" id="nav-link-transactions" class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl transition-all min-w-0 {{ $activeSection === 'transactions' ? 'client-nav-active font-semibold' : 'client-nav-link font-medium' }}">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="material-symbols-outlined text-[20px] flex-shrink-0">payments</span>
                    <span class="truncate">{{ __('Mes transactions') }}</span>
                </div>
            </a>

            @if(($user->profil ?? 'client') === 'vendeur')
            <a href="{{ route('validation.index') }}" id="nav-link-validation" class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl transition-all min-w-0 {{ $activeSection === 'validation' ? 'client-nav-active font-semibold' : 'client-nav-link font-medium' }}">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="material-symbols-outlined text-[20px] flex-shrink-0">qr_code_scanner</span>
                    <span class="truncate">{{ __('Validation') }}</span>
                </div>
                @php $valNouveauBadge = (int) ($sidebarValidationNouveauCount ?? 0); @endphp
                <span id="sidebar-validation-nouveau-count" class="{{ $valNouveauBadge > 0 ? 'bg-emerald-500 text-white shadow-[0_0_10px_rgba(16,185,129,0.45)]' : 'client-glass-subtle client-text-muted' }} text-[11px] font-bold px-2 py-0.5 rounded-full flex-shrink-0">{{ $valNouveauBadge }}</span>
            </a>

            <a href="{{ route('portefeuille.index') }}" id="nav-link-portefeuille" class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl transition-all min-w-0 {{ $activeSection === 'portefeuille' ? 'client-nav-active font-semibold' : 'client-nav-link font-medium' }}">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="material-symbols-outlined text-[20px] flex-shrink-0">account_balance_wallet</span>
                    <span class="truncate">{{ __('Portefeuille') }}</span>
                </div>
            </a>

            <a href="{{ route('portefeuille.journal') }}" id="nav-link-portefeuille-journal" class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl transition-all min-w-0 {{ $activeSection === 'portefeuille_journal' ? 'client-nav-active font-semibold' : 'client-nav-link font-medium' }}">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="material-symbols-outlined text-[20px] flex-shrink-0">menu_book</span>
                    <span class="truncate">{{ __('Journal du portefeuille') }}</span>
                </div>
            </a>
            @endif

            <a href="{{ route('favoris.index') }}" id="nav-link-favoris" class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl transition-all min-w-0 {{ $activeSection === 'favoris' ? 'client-nav-active font-semibold' : 'client-nav-link font-medium' }}">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="material-symbols-outlined text-[20px] flex-shrink-0">favorite</span>
                    <span class="truncate">{{ __('Mes favoris') }}</span>
                </div>
                <span class="client-glass-subtle text-[11px] font-bold px-2 py-0.5 rounded-full flex-shrink-0" id="sidebar-fav-total-count">{{ $favBadgeTotal }}</span>
            </a>

            <a href="{{ route('signalements.index') }}" id="nav-link-signalements" class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl transition-all min-w-0 {{ $activeSection === 'signalements' ? 'client-nav-active font-semibold' : 'client-nav-link font-medium' }}">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="material-symbols-outlined text-[20px] flex-shrink-0">flag</span>
                    <span class="truncate">{{ __('Signalements') }}</span>
                </div>
                <span class="{{ $sigPendingCount > 0 ? 'bg-amber-500/25 text-amber-300 border border-amber-400/30' : 'client-glass-subtle client-text-muted' }} text-[11px] font-bold px-2 py-0.5 rounded-full flex-shrink-0" id="sidebar-signalement-pending-count">{{ $sigPendingCount }}</span>
            </a>

            @if($isDashboardPage)
            <button type="button" onclick="switchDashboardTab('publier')" id="nav-btn-publier" class="flex items-center gap-3 px-3 py-2 rounded-xl font-medium client-nav-link transition-all cursor-pointer text-left min-w-0">
                <span class="material-symbols-outlined text-[20px] flex-shrink-0">post_add</span>
                <span class="truncate">{{ __('Créer une annonce') }}</span>
            </button>
            @else
            <a href="{{ $user->canPublishAnnonce() ? route('dashboard', ['tab' => 'publier']) : route('annonces.create') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl font-medium client-nav-link transition-all min-w-0">
                <span class="material-symbols-outlined text-[20px] flex-shrink-0">post_add</span>
                <span class="truncate">{{ __('Créer une annonce') }}</span>
            </a>
            @endif

            <a href="{{ route('page_client') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl font-medium client-nav-link transition-all min-w-0" title="{{ __('Ma page client public') }}">
                <span class="material-symbols-outlined text-[20px] flex-shrink-0">storefront</span>
                <span class="truncate">{{ __('Ma page client public') }}</span>
            </a>

            <!-- Interrupteur Luminosité (Onde Circulaire View Transitions API) -->
            <div class="flex items-center justify-between gap-2 px-3 py-2 mt-1 rounded-xl client-text-sub min-w-0">
                <div class="flex items-center gap-2.5 min-w-0">
                    <span class="material-symbols-outlined text-[19px] client-text-muted flex-shrink-0">routine</span>
                    <span class="text-[12px] font-medium truncate">{{ __('Luminosité') }}</span>
                </div>
                <div class="flex items-center p-0.5 rounded-full client-glass-subtle shadow-inner flex-shrink-0">
                    <button id="btn-client-theme-light" onclick="setClientTheme('light', event)" class="w-7 h-7 flex items-center justify-center rounded-full transition cursor-pointer" title="{{ __('Mode clair') }}" aria-label="{{ __('Mode clair') }}" type="button">
                        <span class="material-symbols-outlined text-[14px]">light_mode</span>
                    </button>
                    <button id="btn-client-theme-dark" onclick="setClientTheme('dark', event)" class="w-7 h-7 flex items-center justify-center rounded-full transition cursor-pointer" title="{{ __('Mode sombre') }}" aria-label="{{ __('Mode sombre') }}" type="button">
                        <span class="material-symbols-outlined text-[14px]">dark_mode</span>
                    </button>
                </div>
            </div>
        </nav>
    </div>

    <!-- Bas Sidebar : 4 Icônes Circulaires (Globe, Partage, E-mail, WhatsApp) + Déconnexion -->
    <div class="mt-6 pt-4 border-t client-border-divider space-y-3">
        <!-- Groupe des 4 icônes circulaires -->
        <div class="grid grid-cols-4 justify-items-center gap-2 px-1">
            <!-- 1. Globe (Site Public) -->
            <a href="{{ url('/') }}"
               title="{{ __('Aller sur le site public') }}"
               aria-label="{{ __('Aller sur le site public') }}"
               class="w-10 h-10 rounded-full client-glass-subtle client-text-sub hover:text-white hover:bg-blue-600/80 flex items-center justify-center transition-all shadow-sm hover:-translate-y-0.5">
                <span class="material-symbols-outlined text-[19px]">public</span>
            </a>

            <!-- 2. Partage (Web Share / Copier presse-papiers) -->
            <button type="button"
                    onclick="partagerEpsilon()"
                    title="{{ __('Partager Epsilon') }}"
                    aria-label="{{ __('Partager Epsilon') }}"
                    class="w-10 h-10 rounded-full client-glass-subtle client-text-sub hover:text-white hover:bg-emerald-600/80 flex items-center justify-center transition-all shadow-sm hover:-translate-y-0.5 cursor-pointer">
                <span class="material-symbols-outlined text-[19px]">share</span>
            </button>

            <!-- 3. E-mail (Assistance Client) -->
            <a href="mailto:amenouglofrancesco0@gmail.com?subject=Assistance%20Client%20Epsilon"
               title="{{ __('Contacter l\'assistance par e-mail') }}"
               aria-label="{{ __('Contacter l\'assistance par e-mail') }}"
               class="w-10 h-10 rounded-full client-glass-subtle client-text-sub hover:text-white hover:bg-blue-500/80 flex items-center justify-center transition-all shadow-sm hover:-translate-y-0.5">
                <span class="material-symbols-outlined text-[19px]">mail</span>
            </a>

            <!-- 4. WhatsApp Assistance (+228 70 75 67 85) -->
            <a href="https://wa.me/22870756785?text=Bonjour%20l'assistance%20Epsilon,%20j'ai%20besoin%20d'aide."
               target="_blank"
               rel="noopener noreferrer"
               title="{{ __('Assistance WhatsApp') }} (+228 70 75 67 85)"
               aria-label="{{ __('Assistance WhatsApp') }}"
               class="w-10 h-10 rounded-full client-glass-subtle text-emerald-400 hover:bg-[#10B981] hover:text-white flex items-center justify-center transition-all shadow-sm hover:shadow-[0_0_16px_rgba(16,185,129,0.65)] hover:-translate-y-0.5">
                <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24" aria-hidden="true">
                    <path d="M20.52 3.48A11.86 11.86 0 0 0 12.06 0C5.46 0 .1 5.36.1 11.96c0 2.11.55 4.17 1.6 5.98L0 24l6.23-1.63a11.9 11.9 0 0 0 5.83 1.49h.01c6.6 0 11.96-5.36 11.96-11.96 0-3.19-1.24-6.19-3.51-8.42ZM12.06 21.84h-.01a9.89 9.89 0 0 1-5.04-1.38l-.36-.21-3.7.97.99-3.61-.24-.37a9.87 9.87 0 0 1-1.52-5.28c0-5.46 4.44-9.9 9.91-9.9 2.64 0 5.13 1.03 7 2.9a9.84 9.84 0 0 1 2.9 7c0 5.47-4.44 9.88-9.93 9.88Zm5.43-7.42c-.3-.15-1.76-.87-2.03-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.48-.89-.79-1.49-1.77-1.66-2.07-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.02-.52-.08-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.88 1.22 3.08c.15.2 2.1 3.21 5.09 4.5.71.31 1.27.49 1.7.63.72.23 1.37.2 1.88.12.57-.09 1.76-.72 2.01-1.41.25-.7.25-1.29.17-1.42-.07-.12-.27-.2-.57-.35Z"/>
                </svg>
            </a>
        </div>

        <!-- Bouton Déconnexion -->
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="w-full flex items-center justify-center gap-2 px-3 py-2 rounded-xl text-xs font-bold text-rose-400 hover:text-white bg-rose-500/10 hover:bg-rose-500/80 border border-rose-500/25 transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[17px]">logout</span>
                <span>{{ __('Se déconnecter') }}</span>
            </button>
        </form>
    </div>
</aside>
