@props([
    'role' => 'member',
    'activeSection' => 'dashboard',
])

@if($role === 'admin')
    @php
        $adminUser = Auth::guard('admin')->user();
        $adminPrenom = $adminUser->prenom ?? 'Admin';
        $adminNom = $adminUser->nom ?? 'Epsilon';
        $adminFullName = trim($adminPrenom . ' ' . $adminNom);
        $adminInitials = strtoupper(substr($adminPrenom, 0, 1) . substr($adminNom, 0, 1));
        $pendingKycBadge = (int) ($adminPendingKycCount ?? 0);
        $openSigBadge = (int) ($adminOpenSignalementsCount ?? 0);
        $retraitsBadge = (int) ($adminPendingPayoutsCount ?? 0);
        $litigesBadge = (int) ($adminOpenLitigesCount ?? 0);
        $totalAnnoncesBadge = (int) ($adminTotalAnnoncesCount ?? 0);
        $sidebarCategories = $adminSidebarCategories ?? collect();
    @endphp

    <div id="admin-sidebar-backdrop" class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs z-40 hidden lg:hidden" onclick="toggleAdminSidebar()"></div>

    <aside id="admin-sidebar"
           class="shell-sidebar-panel fixed lg:sticky top-3 lg:top-5 bottom-3 lg:bottom-auto lg:h-[calc(100vh-3.5rem)] left-3 lg:left-auto z-50 w-[264px] flex-shrink-0 flex flex-col justify-between rounded-[22px] p-4 sm:p-5 transition-transform duration-300 -translate-x-[115%] lg:translate-x-0 overflow-y-auto no-scrollbar">
        <div class="space-y-5">
            <!-- Marque Epsilon Admin -->
            <div class="flex items-center justify-between gap-2 pb-3 border-b admin-border-divider">
                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 min-w-0 group">
                    <div class="w-10 h-10 rounded-xl flex items-center justify-center shadow-lg relative overflow-hidden flex-shrink-0"
                         style="background: linear-gradient(135deg, #047857 0%, #0A1128 50%, #1D4ED8 100%);">
                        <span class="material-symbols-outlined zoom-icon text-white text-[22px]">token</span>
                    </div>
                    <div class="flex flex-col min-w-0">
                        <span class="text-base font-extrabold admin-text-main tracking-tight leading-tight truncate">{{ __('Epsilon Admin') }}</span>
                        <span class="text-[10px] font-bold text-emerald-700 dark:text-emerald-400 tracking-wider uppercase">{{ __('Centre de contrôle') }}</span>
                    </div>
                </a>
                <button type="button" onclick="toggleAdminSidebar()" aria-label="{{ __('Fermer le menu') }}" class="lg:hidden min-w-[44px] min-h-[44px] flex items-center justify-center rounded-xl shell-chip admin-text-muted cursor-pointer">
                    <span class="material-symbols-outlined zoom-icon text-[20px]">close</span>
                </button>
            </div>

            <nav class="space-y-4 text-[13px]" aria-label="{{ __('Navigation Administration') }}">
                <div class="space-y-1 min-w-0">
                    <span class="px-2.5 text-[10px] font-bold admin-text-muted uppercase tracking-widest block truncate">{{ __('Principal') }}</span>
                    <a href="{{ route('admin.dashboard') }}"
                       class="flex items-center gap-3 px-3 min-h-[44px] rounded-xl font-semibold transition-all min-w-0 {{ $activeSection === 'overview' ? 'nav-zoom admin-nav-active shadow-lg' : 'nav-zoom admin-nav-link font-medium' }}">
                        <span class="material-symbols-outlined zoom-icon text-[19px] flex-shrink-0">grid_view</span>
                        <span class="flex-1 truncate">{{ __('Vue d\'ensemble') }}</span>
                    </a>
                    <a href="{{ route('admin.verifications.index') }}"
                       class="flex items-center gap-3 px-3 min-h-[44px] rounded-xl transition min-w-0 {{ $activeSection === 'verifications' ? 'nav-zoom admin-nav-active font-semibold' : 'nav-zoom admin-nav-link font-medium' }}">
                        <span class="material-symbols-outlined zoom-icon text-[19px] flex-shrink-0 {{ $activeSection === 'verifications' ? 'text-white' : 'text-emerald-500' }}">verified_user</span>
                        <span class="flex-1 truncate">{{ __('Vérifications KYC') }}</span>
                        <span id="sidebar-kyc-count" class="px-2 py-0.5 rounded-full text-[11px] font-bold flex-shrink-0 {{ $pendingKycBadge > 0 ? 'bg-emerald-500/20 text-emerald-700 dark:text-emerald-300 border border-emerald-500/35' : 'shell-chip admin-text-muted' }}">{{ $pendingKycBadge }}</span>
                    </a>
                    <a href="{{ route('admin.rapports') }}"
                       class="flex items-center gap-3 px-3 min-h-[44px] rounded-xl transition min-w-0 {{ $activeSection === 'rapports' ? 'nav-zoom admin-nav-active font-semibold' : 'nav-zoom admin-nav-link font-medium' }}">
                        <span class="material-symbols-outlined zoom-icon text-[19px] flex-shrink-0">monitoring</span>
                        <span class="flex-1 truncate">{{ __('Rapports & Stats') }}</span>
                    </a>
                </div>

                <div class="space-y-1 min-w-0">
                    <span class="px-2.5 text-[10px] font-bold admin-text-muted uppercase tracking-widest block truncate">{{ __('Communauté') }}</span>
                    <a href="{{ route('admin.users.index') }}"
                       class="flex items-center gap-3 px-3 min-h-[44px] rounded-xl transition min-w-0 {{ $activeSection === 'users' ? 'nav-zoom admin-nav-active font-semibold' : 'nav-zoom admin-nav-link font-medium' }}">
                        <span class="material-symbols-outlined zoom-icon text-[19px] flex-shrink-0">group</span>
                        <span class="flex-1 truncate">{{ __('Utilisateurs') }}</span>
                    </a>
                    <a href="{{ route('admin.users.vendeurs') }}"
                       class="flex items-center gap-3 px-3 min-h-[44px] rounded-xl transition min-w-0 {{ $activeSection === 'vendeurs' ? 'nav-zoom admin-nav-active font-semibold' : 'nav-zoom admin-nav-link font-medium' }}">
                        <span class="material-symbols-outlined zoom-icon text-[19px] flex-shrink-0">store</span>
                        <span class="flex-1 truncate">{{ __('Vendeurs vérifiés') }}</span>
                    </a>
                    <a href="{{ route('admin.signalements.index') }}"
                       class="flex items-center gap-3 px-3 min-h-[44px] rounded-xl transition min-w-0 {{ $activeSection === 'signalements' ? 'nav-zoom admin-nav-active font-semibold' : 'nav-zoom admin-nav-link font-medium' }}">
                        <span class="material-symbols-outlined zoom-icon text-[19px] flex-shrink-0 {{ $activeSection === 'signalements' ? 'text-white' : 'text-rose-500' }}">flag</span>
                        <span class="flex-1 truncate">{{ __('Signalements') }}</span>
                        <span id="sidebar-sig-count" class="px-2 py-0.5 rounded-full text-[11px] font-bold flex-shrink-0 {{ $activeSection === 'signalements' ? 'bg-white/25 text-white border border-white/40' : ($openSigBadge > 0 ? 'bg-rose-500/20 text-rose-700 dark:text-rose-300 border border-rose-500/35' : 'shell-chip admin-text-muted') }}">{{ $openSigBadge }}</span>
                    </a>
                </div>

                <div class="space-y-1 min-w-0">
                    <span class="px-2.5 text-[10px] font-bold admin-text-muted uppercase tracking-widest block truncate">{{ __('Finances') }}</span>
                    <a href="{{ route('admin.portefeuille') }}" id="admin-nav-portefeuille"
                       class="flex items-center gap-3 px-3 min-h-[44px] rounded-xl transition min-w-0 {{ $activeSection === 'portefeuille' ? 'nav-zoom admin-nav-active font-semibold' : 'nav-zoom admin-nav-link font-medium' }}">
                        <span class="material-symbols-outlined zoom-icon text-[19px] flex-shrink-0 {{ $activeSection === 'portefeuille' ? 'text-white' : 'text-emerald-500' }}">account_balance</span>
                        <span class="flex-1 truncate">{{ __('Portefeuille Epsilon') }}</span>
                    </a>
                    <a href="{{ route('admin.transactions') }}" id="admin-nav-transactions"
                       class="flex items-center gap-3 px-3 min-h-[44px] rounded-xl transition min-w-0 {{ $activeSection === 'transactions' ? 'nav-zoom admin-nav-active font-semibold' : 'nav-zoom admin-nav-link font-medium' }}">
                        <span class="material-symbols-outlined zoom-icon text-[19px] flex-shrink-0 {{ $activeSection === 'transactions' ? 'text-white' : 'text-sky-500' }}">receipt_long</span>
                        <span class="flex-1 truncate">{{ __('Journal des transactions') }}</span>
                    </a>
                    <a href="{{ route('admin.retraits') }}" id="admin-nav-retraits"
                       class="flex items-center gap-3 px-3 min-h-[44px] rounded-xl transition min-w-0 {{ $activeSection === 'retraits' ? 'nav-zoom admin-nav-active font-semibold' : 'nav-zoom admin-nav-link font-medium' }}">
                        <span class="material-symbols-outlined zoom-icon text-[19px] flex-shrink-0 {{ $activeSection === 'retraits' ? 'text-white' : 'text-amber-500' }}">account_balance_wallet</span>
                        <span class="flex-1 truncate">{{ __('Retraits vendeurs') }}</span>
                        <span id="sidebar-retraits-count" class="px-2 py-0.5 rounded-full text-[11px] font-bold flex-shrink-0 {{ $activeSection === 'retraits' ? 'bg-white/25 text-white border border-white/40' : ($retraitsBadge > 0 ? 'bg-amber-500/20 text-amber-800 dark:text-amber-300 border border-amber-500/35' : 'shell-chip admin-text-muted') }}">{{ $retraitsBadge }}</span>
                    </a>
                    <a href="{{ route('admin.litiges') }}" id="admin-nav-litiges"
                       class="flex items-center gap-3 px-3 min-h-[44px] rounded-xl transition min-w-0 {{ $activeSection === 'litiges' ? 'nav-zoom admin-nav-active font-semibold' : 'nav-zoom admin-nav-link font-medium' }}">
                        <span class="material-symbols-outlined zoom-icon text-[19px] flex-shrink-0 {{ $activeSection === 'litiges' ? 'text-white' : 'text-rose-500' }}">gavel</span>
                        <span class="flex-1 truncate">{{ __('Litiges') }}</span>
                        <span id="sidebar-litiges-count" class="px-2 py-0.5 rounded-full text-[11px] font-bold flex-shrink-0 {{ $litigesBadge > 0 ? 'bg-rose-500/20 text-rose-800 dark:text-rose-300 border border-rose-500/35' : 'shell-chip admin-text-muted' }}">{{ $litigesBadge }}</span>
                    </a>
                </div>

                <div class="space-y-1 min-w-0">
                    <span class="px-2.5 text-[10px] font-bold admin-text-muted uppercase tracking-widest block truncate">{{ __('Catalogue') }}</span>
                    <div class="flex items-center rounded-xl transition min-w-0 {{ $activeSection === 'annonces' ? 'nav-zoom admin-nav-active font-semibold' : 'nav-zoom admin-nav-link font-medium' }}">
                        <a href="{{ route('admin.annonces.index') }}" class="flex-1 flex items-center gap-3 px-3 min-h-[44px] min-w-0 text-inherit">
                            <span class="material-symbols-outlined zoom-icon text-[19px] flex-shrink-0">view_list</span>
                            <span class="truncate">{{ __('Annonces') }}</span>
                        </a>
                        <button type="button" onclick="toggleAnnoncesCategoryMenu()" class="p-2 min-w-[44px] min-h-[44px] flex items-center justify-center rounded-r-xl cursor-pointer flex-shrink-0" aria-label="{{ __('Filtrer par catégorie') }}">
                            <span id="sidebar-annonces-chevron" class="material-symbols-outlined zoom-icon text-[18px] transition-transform {{ $activeSection === 'annonces' ? 'rotate-180' : '' }}">expand_more</span>
                        </button>
                    </div>
                    <div id="sidebar-annonces-dropdown" class="{{ $activeSection === 'annonces' ? '' : 'hidden' }} pl-4 pr-1 space-y-1">
                        <a href="{{ route('admin.annonces.index') }}" class="flex items-center justify-between gap-2 px-3 py-1.5 rounded-lg text-xs {{ ($activeSection === 'annonces' && !request('categorie')) ? 'bg-emerald-500/20 text-emerald-700 dark:text-emerald-300 font-bold' : 'admin-text-muted hover:admin-text-main' }}">
                            <span class="truncate">{{ __('Toutes les catégories') }}</span>
                            <span class="text-[10px] font-bold flex-shrink-0">{{ $totalAnnoncesBadge }}</span>
                        </a>
                        @foreach($sidebarCategories as $catRow)
                            <a href="{{ route('admin.annonces.index', ['categorie' => $catRow->categorie]) }}" class="flex items-center justify-between gap-2 px-3 py-1.5 rounded-lg text-xs transition {{ request('categorie') === $catRow->categorie ? 'bg-emerald-500/20 text-emerald-700 dark:text-emerald-300 font-bold' : 'admin-text-muted hover:admin-text-main' }}">
                                <span class="truncate">{{ __($catRow->categorie) }}</span>
                                <span class="text-[10px] font-bold flex-shrink-0">{{ $catRow->total }}</span>
                            </a>
                        @endforeach
                    </div>
                </div>

                <div class="space-y-1 min-w-0">
                    <span class="px-2.5 text-[10px] font-bold admin-text-muted uppercase tracking-widest block truncate">{{ __('Système') }}</span>
                    <a href="{{ route('admin.journal') }}"
                       class="flex items-center gap-3 px-3 min-h-[44px] rounded-xl transition min-w-0 {{ $activeSection === 'journal' ? 'nav-zoom admin-nav-active font-semibold' : 'nav-zoom admin-nav-link font-medium' }}">
                        <span class="material-symbols-outlined zoom-icon text-[19px] flex-shrink-0">history</span>
                        <span class="flex-1 truncate">{{ __('Journal d\'activité') }}</span>
                    </a>

                    <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl admin-text-sub min-w-0">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="material-symbols-outlined zoom-icon text-[19px] admin-text-muted flex-shrink-0">routine</span>
                            <span class="text-[12px] font-medium truncate">{{ __('Luminosité') }}</span>
                        </div>
                        <div class="flex items-center p-0.5 zoom-sm rounded-full shell-chip flex-shrink-0">
                            <button id="btn-theme-light" onclick="setAdminTheme('light', event)" class="w-8 h-8 flex items-center justify-center rounded-full transition cursor-pointer" title="{{ __('Mode clair') }}" aria-label="{{ __('Mode clair') }}" type="button">
                                <span class="material-symbols-outlined zoom-icon text-[15px]">light_mode</span>
                            </button>
                            <button id="btn-theme-dark" onclick="setAdminTheme('dark', event)" class="w-8 h-8 flex items-center justify-center rounded-full transition cursor-pointer" title="{{ __('Mode sombre') }}" aria-label="{{ __('Mode sombre') }}" type="button">
                                <span class="material-symbols-outlined zoom-icon text-[15px]">dark_mode</span>
                            </button>
                        </div>
                    </div>
                </div>
            </nav>
        </div>

        <!-- Pied de sidebar Admin : Statut Système + Carte Utilisateur + Déconnexion -->
        <div class="mt-5 pt-4 border-t admin-border-divider space-y-2.5">
            <div class="p-3 rounded-2xl shell-chip flex items-center gap-2.5">
                <div class="w-10 h-10 rounded-full bg-[#1D4ED8] text-white font-extrabold flex items-center justify-center text-xs flex-shrink-0">
                    {{ $adminInitials }}
                </div>
                <div class="min-w-0 flex-1">
                    <div class="text-xs font-extrabold admin-text-main truncate">{{ $adminFullName }}</div>
                    <div class="text-[10px] font-bold text-emerald-700 dark:text-emerald-300">{{ __('Administrateur') }}</div>
                </div>
            </div>

            <form action="{{ route('admin.logout') }}" method="POST">
                @csrf
                <button type="submit" class="w-full min-h-[44px] flex items-center justify-center gap-2 px-3 py-2 rounded-xl text-xs font-bold text-rose-700 dark:text-rose-300 bg-rose-500/10 hover:bg-rose-600 hover:text-white border border-rose-500/25 transition cursor-pointer">
                    <span class="material-symbols-outlined zoom-icon text-[16px]">logout</span>
                    <span>{{ __('Déconnexion') }}</span>
                </button>
            </form>
        </div>
    </aside>
@else
    @php
        $user = Auth::user();
        $isDashboardPage = request()->routeIs('dashboard');
        $adBadgeCount = isset($myAnnonces) ? $myAnnonces->count() : ($sidebarAdCount ?? 0);
        $cartBadgeTotal = $sidebarCartTotalCount ?? 0;
        $favBadgeTotal = $sidebarFavTotalCount ?? 0;
        $sigPendingCount = $sidebarSignalementPendingCount ?? 0;
        $unreadMsgCount = $sidebarUnreadMessagesCount ?? 0;
        $valNouveauBadge = (int) ($sidebarValidationNouveauCount ?? 0);
        $missingRibAlert = (bool) ($sidebarMissingRib ?? false);
    @endphp

    <div class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs z-40 hidden lg:hidden" id="sidebar-backdrop" onclick="toggleSidebar()"></div>

    <aside id="member-sidebar"
           class="shell-sidebar-panel fixed lg:sticky top-3 lg:top-5 bottom-3 lg:bottom-auto lg:min-h-[calc(100vh-3.5rem)] lg:max-h-[calc(100vh-2.5rem)] left-3 lg:left-auto z-50 w-[264px] flex-shrink-0 flex flex-col justify-between rounded-[22px] p-4 transition-transform duration-300 -translate-x-[115%] lg:translate-x-0 overflow-y-auto no-scrollbar">
        <div class="flex flex-col space-y-3">
            <div class="pb-3 border-b client-border-divider flex items-center justify-between">
                <a href="{{ route('home') }}" class="flex items-center gap-2.5 group">
                    <svg class="h-8 w-auto object-contain" viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <rect width="100" height="100" rx="24" fill="#0A1128" />
                        <path d="M30 35H66C66 35 66 35 66 35C66 37.7614 63.7614 40 61 40H44V49H57C59.7614 49 62 51.2386 62 54C62 56.7614 59.7614 59 57 59H44V68H66C68.7614 68 71 70.2386 71 73C71 75.7614 68.7614 78 66 78H35C31.134 78 28 74.866 28 71V40C28 37.2386 30 35 30 35Z" fill="#FFFFFF" />
                        <circle cx="70" cy="35" r="11" fill="#10B981" />
                    </svg>
                    <div class="flex flex-col">
                        <span class="font-extrabold text-lg tracking-tight client-text-main leading-none">Epsilon</span>
                        <span class="text-[10px] font-bold text-emerald-700 dark:text-emerald-400 tracking-wider uppercase mt-0.5">{{ __('Espace Membre') }}</span>
                    </div>
                </a>
                <button type="button" class="lg:hidden min-w-[44px] min-h-[44px] flex items-center justify-center rounded-xl shell-chip client-text-muted cursor-pointer" onclick="toggleSidebar()" aria-label="{{ __('Fermer le menu') }}">
                    <span class="material-symbols-outlined zoom-icon text-[20px]">close</span>
                </button>
            </div>

            <div>
                @if($isDashboardPage)
                <button type="button" onclick="switchDashboardTab('publier')" class="w-full min-h-[44px] flex items-center justify-center gap-2 py-2.5 px-3 bg-[#047857] hover:bg-[#065f46] text-white rounded-xl font-bold text-xs sm:text-sm shadow transition cursor-pointer min-w-0">
                    <span class="material-symbols-outlined zoom-icon text-[20px] flex-shrink-0">add_circle</span>
                    <span class="truncate">{{ __('Publier une annonce') }}</span>
                </button>
                @else
                <a href="{{ $user->canPublishAnnonce() ? route('dashboard', ['tab' => 'publier']) : route('annonces.create') }}" class="w-full min-h-[44px] flex items-center justify-center gap-2 py-2.5 px-3 bg-[#047857] hover:bg-[#065f46] text-white rounded-xl font-bold text-xs sm:text-sm shadow transition min-w-0">
                    <span class="material-symbols-outlined zoom-icon text-[20px] flex-shrink-0">add_circle</span>
                    <span class="truncate">{{ __('Publier une annonce') }}</span>
                </a>
                @endif
            </div>

            <nav class="flex flex-col gap-0.5 text-[13px] min-w-0" id="sidebar-nav" aria-label="{{ __('Navigation Membre') }}">
                @if($isDashboardPage)
                <button type="button" onclick="switchDashboardTab('dashboard')" id="nav-btn-dashboard" class="flex items-center gap-3 px-3 min-h-[44px] rounded-xl font-semibold transition-all nav-zoom client-nav-active cursor-pointer text-left min-w-0">
                    <span class="material-symbols-outlined zoom-icon text-[20px] flex-shrink-0">dashboard</span>
                    <span class="truncate">{{ __('Tableau de bord') }}</span>
                </button>
                <button type="button" onclick="switchDashboardTab('mes-annonces')" id="nav-btn-mes-annonces" class="flex items-center justify-between gap-2 px-3 min-h-[44px] rounded-xl font-medium nav-zoom client-nav-link transition-all cursor-pointer text-left min-w-0">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="material-symbols-outlined zoom-icon text-[20px] flex-shrink-0">inventory_2</span>
                        <span class="truncate">{{ __('Mes annonces') }}</span>
                    </div>
                    <span class="shell-chip text-[11px] font-bold px-2 py-0.5 rounded-full flex-shrink-0" id="sidebar-ad-count">{{ $adBadgeCount }}</span>
                </button>
                <button type="button" onclick="switchDashboardTab('profil')" id="nav-btn-profil" class="flex items-center gap-3 px-3 min-h-[44px] rounded-xl font-medium nav-zoom client-nav-link transition-all cursor-pointer text-left min-w-0">
                    <span class="material-symbols-outlined zoom-icon text-[20px] flex-shrink-0">person</span>
                    <span class="truncate">{{ __('Mon Profil') }}</span>
                </button>
                @else
                <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-3 min-h-[44px] rounded-xl font-medium nav-zoom client-nav-link transition-all min-w-0">
                    <span class="material-symbols-outlined zoom-icon text-[20px] flex-shrink-0">dashboard</span>
                    <span class="truncate">{{ __('Tableau de bord') }}</span>
                </a>
                <a href="{{ route('dashboard', ['tab' => 'mes-annonces']) }}" class="flex items-center justify-between gap-2 px-3 min-h-[44px] rounded-xl font-medium nav-zoom client-nav-link transition-all min-w-0">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="material-symbols-outlined zoom-icon text-[20px] flex-shrink-0">inventory_2</span>
                        <span class="truncate">{{ __('Mes annonces') }}</span>
                    </div>
                    <span class="shell-chip text-[11px] font-bold px-2 py-0.5 rounded-full flex-shrink-0" id="sidebar-ad-count">{{ $adBadgeCount }}</span>
                </a>
                <a href="{{ route('dashboard', ['tab' => 'profil']) }}" class="flex items-center gap-3 px-3 min-h-[44px] rounded-xl font-medium nav-zoom client-nav-link transition-all min-w-0">
                    <span class="material-symbols-outlined zoom-icon text-[20px] flex-shrink-0">person</span>
                    <span class="truncate">{{ __('Mon Profil') }}</span>
                </a>
                @endif

                <a href="{{ route('dashboard.messages') }}" id="nav-link-messages" class="flex items-center justify-between gap-2 px-3 min-h-[44px] rounded-xl transition-all min-w-0 {{ $activeSection === 'messages' ? 'nav-zoom client-nav-active font-semibold' : 'nav-zoom client-nav-link font-medium' }}">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="material-symbols-outlined zoom-icon text-[20px] flex-shrink-0">chat</span>
                        <span class="truncate">{{ __('Messagerie') }}</span>
                    </div>
                    <span id="sidebar-unread-messages-count" class="{{ $unreadMsgCount > 0 ? 'bg-emerald-600 text-white' : 'shell-chip client-text-muted' }} text-[11px] font-bold px-2 py-0.5 rounded-full flex-shrink-0">{{ $unreadMsgCount }}</span>
                </a>

                <a href="{{ route('panier.index') }}" id="nav-link-panier" class="flex items-center justify-between gap-2 px-3 min-h-[44px] rounded-xl transition-all min-w-0 {{ $activeSection === 'panier' ? 'nav-zoom client-nav-active font-semibold' : 'nav-zoom client-nav-link font-medium' }}">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="material-symbols-outlined zoom-icon text-[20px] flex-shrink-0">shopping_cart</span>
                        <span class="truncate">{{ __('Mon panier') }}</span>
                    </div>
                    <span class="shell-chip text-[11px] font-bold px-2 py-0.5 rounded-full flex-shrink-0" id="sidebar-cart-total-count">{{ $cartBadgeTotal }}</span>
                </a>

                <a href="{{ route('commandes.index') }}" id="nav-link-commandes" class="flex items-center justify-between gap-2 px-3 min-h-[44px] rounded-xl transition-all min-w-0 {{ $activeSection === 'commandes' ? 'nav-zoom client-nav-active font-semibold' : 'nav-zoom client-nav-link font-medium' }}">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="material-symbols-outlined zoom-icon text-[20px] flex-shrink-0">receipt_long</span>
                        <span class="truncate">{{ __('Mes commandes') }}</span>
                    </div>
                </a>

                <a href="{{ route('remboursements.index') }}" id="nav-link-remboursements" class="flex items-center justify-between gap-2 px-3 min-h-[44px] rounded-xl transition-all min-w-0 {{ $activeSection === 'remboursements' ? 'nav-zoom client-nav-active font-semibold' : 'nav-zoom client-nav-link font-medium' }}">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="material-symbols-outlined zoom-icon text-[20px] flex-shrink-0">currency_exchange</span>
                        <span class="truncate">{{ __('Remboursements') }}</span>
                    </div>
                </a>

                <a href="{{ route('transactions.index') }}" id="nav-link-transactions" class="flex items-center justify-between gap-2 px-3 min-h-[44px] rounded-xl transition-all min-w-0 {{ $activeSection === 'transactions' ? 'nav-zoom client-nav-active font-semibold' : 'nav-zoom client-nav-link font-medium' }}">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="material-symbols-outlined zoom-icon text-[20px] flex-shrink-0">payments</span>
                        <span class="truncate">{{ __('Mes transactions') }}</span>
                    </div>
                </a>

                @if(($user->profil ?? 'client') === 'vendeur')
                <a href="{{ route('validation.index') }}" id="nav-link-validation" class="flex items-center justify-between gap-2 px-3 min-h-[44px] rounded-xl transition-all min-w-0 {{ $activeSection === 'validation' ? 'nav-zoom client-nav-active font-semibold' : 'nav-zoom client-nav-link font-medium' }}">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="material-symbols-outlined zoom-icon text-[20px] flex-shrink-0">qr_code_scanner</span>
                        <span class="truncate">{{ __('Validation') }}</span>
                    </div>
                    <span id="sidebar-validation-nouveau-count" class="{{ $valNouveauBadge > 0 ? 'bg-emerald-600 text-white' : 'shell-chip client-text-muted' }} text-[11px] font-bold px-2 py-0.5 rounded-full flex-shrink-0">{{ $valNouveauBadge }}</span>
                </a>

                <a href="{{ route('portefeuille.index') }}" id="nav-link-portefeuille" class="flex items-center justify-between gap-2 px-3 min-h-[44px] rounded-xl transition-all min-w-0 {{ $activeSection === 'portefeuille' ? 'nav-zoom client-nav-active font-semibold' : 'nav-zoom client-nav-link font-medium' }}">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="material-symbols-outlined zoom-icon text-[20px] flex-shrink-0">account_balance_wallet</span>
                        <span class="truncate">{{ __('Portefeuille') }}</span>
                    </div>
                </a>

                <a href="{{ route('portefeuille.journal') }}" id="nav-link-portefeuille-journal" class="flex items-center justify-between gap-2 px-3 min-h-[44px] rounded-xl transition-all min-w-0 {{ $activeSection === 'portefeuille_journal' ? 'nav-zoom client-nav-active font-semibold' : 'nav-zoom client-nav-link font-medium' }}">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="material-symbols-outlined zoom-icon text-[20px] flex-shrink-0">menu_book</span>
                        <span class="truncate">{{ __('Journal du portefeuille') }}</span>
                    </div>
                </a>

                <a href="{{ route('mes-infos.index') }}" id="nav-link-mes-infos" class="flex items-center justify-between gap-2 px-3 min-h-[44px] rounded-xl transition-all min-w-0 {{ $activeSection === 'mes-infos' ? 'nav-zoom client-nav-active font-semibold' : 'nav-zoom client-nav-link font-medium' }}">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="material-symbols-outlined zoom-icon text-[20px] flex-shrink-0">account_balance</span>
                        <span class="truncate">{{ __('Mes infos') }}</span>
                    </div>
                    @if($missingRibAlert)
                        <span id="sidebar-mes-infos-rib-badge" class="bg-amber-500 text-slate-950 text-[10px] font-extrabold px-2 py-0.5 rounded-full inline-flex items-center gap-1 flex-shrink-0" title="{{ __('RIB manquant') }}">
                            <span class="material-symbols-outlined text-[12px]">warning</span>
                            <span>{{ __('RIB') }}</span>
                        </span>
                    @endif
                </a>
                @endif

                <a href="{{ route('favoris.index') }}" id="nav-link-favoris" class="flex items-center justify-between gap-2 px-3 min-h-[44px] rounded-xl transition-all min-w-0 {{ $activeSection === 'favoris' ? 'nav-zoom client-nav-active font-semibold' : 'nav-zoom client-nav-link font-medium' }}">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="material-symbols-outlined zoom-icon text-[20px] flex-shrink-0">favorite</span>
                        <span class="truncate">{{ __('Mes favoris') }}</span>
                    </div>
                    <span class="shell-chip text-[11px] font-bold px-2 py-0.5 rounded-full flex-shrink-0" id="sidebar-fav-total-count">{{ $favBadgeTotal }}</span>
                </a>

                <a href="{{ route('signalements.index') }}" id="nav-link-signalements" class="flex items-center justify-between gap-2 px-3 min-h-[44px] rounded-xl transition-all min-w-0 {{ $activeSection === 'signalements' ? 'nav-zoom client-nav-active font-semibold' : 'nav-zoom client-nav-link font-medium' }}">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="material-symbols-outlined zoom-icon text-[20px] flex-shrink-0">flag</span>
                        <span class="truncate">{{ __('Signalements') }}</span>
                    </div>
                    <span class="{{ $sigPendingCount > 0 ? 'bg-amber-500/20 text-amber-800 dark:text-amber-300 border border-amber-500/35' : 'shell-chip client-text-muted' }} text-[11px] font-bold px-2 py-0.5 rounded-full flex-shrink-0" id="sidebar-signalement-pending-count">{{ $sigPendingCount }}</span>
                </a>

                <a href="{{ route('page_client') }}" class="flex items-center gap-3 px-3 min-h-[44px] rounded-xl font-medium nav-zoom client-nav-link transition-all min-w-0">
                    <span class="material-symbols-outlined zoom-icon text-[20px] flex-shrink-0">storefront</span>
                    <span class="truncate">{{ __('Ma page client public') }}</span>
                </a>

                <div class="flex items-center justify-between gap-2 px-3 py-2 mt-1 rounded-xl client-text-sub min-w-0">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <span class="material-symbols-outlined zoom-icon text-[19px] client-text-muted flex-shrink-0">routine</span>
                        <span class="text-[12px] font-medium truncate">{{ __('Luminosité') }}</span>
                    </div>
                    <div class="flex items-center p-0.5 zoom-sm rounded-full shell-chip flex-shrink-0">
                        <button id="btn-client-theme-light" onclick="setClientTheme('light', event)" class="w-8 h-8 flex items-center justify-center rounded-full transition cursor-pointer" title="{{ __('Mode clair') }}" aria-label="{{ __('Mode clair') }}" type="button">
                            <span class="material-symbols-outlined zoom-icon text-[15px]">light_mode</span>
                        </button>
                        <button id="btn-client-theme-dark" onclick="setClientTheme('dark', event)" class="w-8 h-8 flex items-center justify-center rounded-full transition cursor-pointer" title="{{ __('Mode sombre') }}" aria-label="{{ __('Mode sombre') }}" type="button">
                            <span class="material-symbols-outlined zoom-icon text-[15px]">dark_mode</span>
                        </button>
                    </div>
                </div>
            </nav>
        </div>

        <!-- Pied de sidebar : Carte Utilisateur (avatar, nom, rôle) + liens rapides + Déconnexion -->
        <div class="mt-5 pt-4 border-t client-border-divider space-y-3">
            <div class="p-3 rounded-2xl shell-chip flex items-center gap-2.5">
                @if($user->photo && file_exists(public_path($user->photo)))
                    <img src="{{ asset($user->photo) }}" alt="{{ $user->prenom }}" class="w-10 h-10 rounded-full object-cover flex-shrink-0">
                @else
                    <div class="w-10 h-10 rounded-full bg-[#047857] text-white font-bold flex items-center justify-center text-xs flex-shrink-0">
                        {{ strtoupper(substr($user->prenom ?? 'U', 0, 1)) }}
                    </div>
                @endif
                <div class="min-w-0 flex-1">
                    <div class="text-xs font-extrabold client-text-main truncate">{{ $user->prenom }} {{ $user->nom }}</div>
                    <div class="text-[10px] font-bold {{ ($user->profil ?? 'client') === 'vendeur' ? 'text-emerald-700 dark:text-emerald-300' : 'text-blue-700 dark:text-blue-300' }}">
                        {{ ($user->profil ?? 'client') === 'vendeur' ? __('Compte Vendeur') : __('Compte Client') }}
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-4 justify-items-center gap-2 px-1">
                <a href="{{ url('/') }}" title="{{ __('Aller sur le site public') }}" aria-label="{{ __('Aller sur le site public') }}" class="w-11 h-11 zoom-sm rounded-full shell-chip client-text-sub hover:text-white hover:bg-blue-700 flex items-center justify-center transition">
                    <span class="material-symbols-outlined zoom-icon text-[18px]">public</span>
                </a>
                <button type="button" onclick="partagerEpsilon()" title="{{ __('Partager Epsilon') }}" aria-label="{{ __('Partager Epsilon') }}" class="w-11 h-11 zoom-sm rounded-full shell-chip client-text-sub hover:text-white hover:bg-emerald-700 flex items-center justify-center transition cursor-pointer">
                    <span class="material-symbols-outlined zoom-icon text-[18px]">share</span>
                </button>
                <a href="mailto:amenouglofrancesco0@gmail.com?subject=Assistance%20Client%20Epsilon" title="{{ __('Contacter l\'assistance par e-mail') }}" aria-label="{{ __('Contacter l\'assistance par e-mail') }}" class="w-11 h-11 zoom-sm rounded-full shell-chip client-text-sub hover:text-white hover:bg-blue-600 flex items-center justify-center transition">
                    <span class="material-symbols-outlined zoom-icon text-[18px]">mail</span>
                </a>
                <a href="https://wa.me/22870756785?text=Bonjour%20l'assistance%20Epsilon,%20j'ai%20besoin%20d'aide." target="_blank" rel="noopener noreferrer" title="{{ __('Assistance WhatsApp') }}" aria-label="{{ __('Assistance WhatsApp') }}" class="w-11 h-11 zoom-sm rounded-full shell-chip text-emerald-700 dark:text-emerald-400 hover:bg-[#047857] hover:text-white flex items-center justify-center transition">
                    <span class="material-symbols-outlined zoom-icon text-[18px]">support_agent</span>
                </a>
            </div>

            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="w-full min-h-[44px] flex items-center justify-center gap-2 px-3 py-2 rounded-xl text-xs font-bold text-rose-700 dark:text-rose-300 bg-rose-500/10 hover:bg-rose-600 hover:text-white border border-rose-500/25 transition cursor-pointer">
                    <span class="material-symbols-outlined zoom-icon text-[16px]">logout</span>
                    <span>{{ __('Déconnexion') }}</span>
                </button>
            </form>
        </div>
    </aside>
@endif
