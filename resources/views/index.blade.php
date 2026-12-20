@extends('layouts.app')

@php
    $annonces = $annonces ?? collect();
    $categoryCounts = $categoryCounts ?? [];
    $totalCount = $totalCount ?? $annonces->count();
    $showAll = $showAll ?? false;
    $hasActiveFilters = $hasActiveFilters ?? false;
    $totalAnnoncesExact = (int) ($categoryCounts['total'] ?? $totalCount);
    $unreadMessagesMobile = Auth::check()
        ? (int) ($headerMessagesUnreadCount ?? \App\Models\Message::where('receiver_id', Auth::id())->where('lu', false)->count())
        : 0;
@endphp

@section('title', __('TogoTroc Marketplace | Place de marché nationale n°1 au Togo'))

@section('content')
<div class="flex flex-col w-full">

    <!-- ================================================================= -->
    <!-- 1. HERO SECTION (Moderne, Aéré & Épuré)                           -->
    <!-- ================================================================= -->
    <section class="hero-main-section w-full pt-10 pb-16 md:pt-16 md:pb-24 border-b border-outline-variant/20">
        <!-- Arrière-plan de 5 images collées + fondu de lisibilité -->
        @include('layouts.hero_images')

        <div class="hero-section-container">
            <!-- Contenu au premier plan (z-index: 3, max-width: 650px) -->
            <div class="hero-foreground-content">
                <!-- Badge statut national avec point animé -->
                <div class="flex items-center mb-5">
                    <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/95 backdrop-blur-md text-secondary font-semibold text-xs sm:text-sm shadow-sm border border-secondary/20">
                        <span class="w-2 h-2 rounded-full bg-secondary animate-pulse"></span>
                        {{ __('Place de marché nationale n°1 au Togo') }}
                    </span>
                </div>

                <!-- Titre et sous-titre agrandis & aérés -->
                <div class="mb-8">
                    <h1 class="hero-title text-3xl sm:text-4xl xl:text-5xl font-extrabold text-white tracking-tight leading-[1.15] mb-4">
                        {{ __('Achetez et vendez près de chez vous') }} <span class="hero-title-highlight text-emerald-400">{{ __('en toute confiance.') }}</span>
                    </h1>
                    <p class="hero-subtitle text-base sm:text-lg text-slate-100 font-medium leading-relaxed">
                        {{ __('Des milliers de bonnes affaires vérifiées chaque jour. Transactions directes, locales et sécurisées entre particuliers et commerçants certifiés.') }}
                    </p>
                </div>

                @include('partials.hero_search_bar', ['searchActionUrl' => route('home')])
            </div>

            <!-- Métriques de réassurance claires & aérées -->
            <div class="hero-metrics-grid grid grid-cols-1 sm:grid-cols-3 gap-4 md:gap-6 pt-4">
                <div class="flex items-center gap-4 p-4 md:p-5 rounded-2xl bg-white/95 backdrop-blur-sm shadow-sm border border-slate-200/70 hover:shadow-md transition-shadow">
                    <div class="w-12 h-12 rounded-xl bg-secondary-container/40 flex items-center justify-center text-secondary flex-shrink-0">
                        <span class="material-symbols-outlined text-[28px]">inventory_2</span>
                    </div>
                    <div>
                        <p class="font-extrabold text-xl text-primary leading-none">{{ number_format($totalAnnoncesExact, 0, ',', ' ') }}</p>
                        <p class="text-xs sm:text-sm text-on-surface-variant mt-1">{{ $totalAnnoncesExact > 1 ? __('Annonces actives et modérées') : __('Annonce active et modérée') }}</p>
                    </div>
                </div>
                <div class="flex items-center gap-4 p-4 md:p-5 rounded-2xl bg-white/95 backdrop-blur-sm shadow-sm border border-slate-200/70 hover:shadow-md transition-shadow">
                    <div class="w-12 h-12 rounded-xl bg-primary-fixed/50 flex items-center justify-center text-primary flex-shrink-0">
                        <span class="material-symbols-outlined text-[28px]">verified_user</span>
                    </div>
                    <div>
                        <p class="font-extrabold text-xl text-primary leading-none">{{ __('Vendeurs certifiés') }}</p>
                        <p class="text-xs sm:text-sm text-on-surface-variant mt-1">{{ __('Identité vérifiée à 100%') }}</p>
                    </div>
                </div>
                <div class="flex items-center gap-4 p-4 md:p-5 rounded-2xl bg-white/95 backdrop-blur-sm shadow-sm border border-slate-200/70 hover:shadow-md transition-shadow">
                    <div class="w-12 h-12 rounded-xl bg-secondary-fixed/40 flex items-center justify-center text-secondary flex-shrink-0">
                        <span class="material-symbols-outlined text-[28px]">toll</span>
                    </div>
                    <div>
                        <p class="font-extrabold text-xl text-primary leading-none">{{ __('100% Gratuit') }}</p>
                        <p class="text-xs sm:text-sm text-on-surface-variant mt-1">{{ __('Pour déposer et chatter') }}</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    @include('partials.explorer_categories', ['searchBaseUrl' => route('home')])

    <!-- ================================================================= -->
    <!-- 3. SECTION PRODUITS (Marge 1cm G/D, Cartes Agrandies, Grille Aérée)-->
    <!-- ================================================================= -->
    <section class="w-full py-14 md:py-20 bg-surface-container-low/70 border-y border-outline-variant/20" id="listing-feed">
        <div class="product-section-wrapper">
            <div class="max-w-[1400px] mx-auto">
                @include('partials.listing_tabs_and_filters', ['isVendorShop' => false])

                @include('partials.listing_grid', ['resetUrl' => route('home')])

                <!-- Bloc Découvrir plus (Menu déroulant interactif & Extension) -->
                <div class="mt-14 flex flex-col items-center justify-center relative" id="discover-more-section">
                    <div class="relative inline-block text-left" id="discover-dropdown-wrapper">
                        <button type="button"
                                id="discover-more-btn"
                                onclick="toggleDiscoverDropdown()"
                                class="inline-flex items-center gap-2.5 px-8 py-3.5 bg-white hover:bg-slate-50 text-primary font-bold text-sm sm:text-base rounded-2xl shadow-sm hover:shadow-md transition-all border border-slate-200/80 cursor-pointer group">
                            <span class="material-symbols-outlined text-secondary text-[22px] group-hover:rotate-180 transition-transform duration-300">expand_circle_down</span>
                            <span>{{ __('Découvrir plus') }}</span>
                            <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 border border-slate-200/60 ml-1">
                                @if($showAll)
                                    {{ __('Toutes affichées') }} ({{ $totalCount }})
                                @else
                                    {{ min(10, $annonces->count()) }} / {{ $totalCount }}
                                @endif
                            </span>
                            <span class="material-symbols-outlined text-[20px] text-slate-400 group-hover:text-primary transition-transform">expand_more</span>
                        </button>

                        <!-- Menu Déroulant interactif -->
                        <div id="discover-dropdown-menu" class="hidden absolute left-1/2 -translate-x-1/2 mt-2 w-72 sm:w-80 bg-white rounded-2xl shadow-2xl border border-slate-200/80 py-2 z-40 transition-all">
                            <div class="px-4 py-2 border-b border-slate-100 text-[11px] font-bold text-slate-400 uppercase tracking-wider">
                                {{ __('Options d\'affichage') }} ({{ $totalCount }} {{ __('annonces') }})
                            </div>

                            <!-- Option 1 : Voir toutes les annonces -->
                            <a href="{{ request()->fullUrlWithQuery(['all' => 1, 'limit' => null]) }}#listing-feed"
                               class="flex items-center justify-between px-4 py-2.5 text-xs sm:text-sm font-semibold text-slate-800 hover:bg-secondary-container/20 hover:text-secondary transition-colors {{ $showAll ? 'bg-secondary-container/20 text-secondary' : '' }}">
                                <div class="flex items-center gap-2.5">
                                    <span class="material-symbols-outlined text-[18px] text-secondary">view_module</span>
                                    <span>{{ __('Afficher tout le catalogue') }}</span>
                                </div>
                                <span class="text-[11px] font-bold px-2 py-0.5 rounded bg-secondary-container/40 text-secondary">{{ $totalCount }}</span>
                            </a>

                            <!-- Option 2 : 10 plus récentes (Par défaut) -->
                            <a href="{{ request()->fullUrlWithQuery(['all' => null, 'limit' => null]) }}#listing-feed"
                               class="flex items-center justify-between px-4 py-2.5 text-xs sm:text-sm font-semibold text-slate-800 hover:bg-slate-50 hover:text-primary transition-colors {{ !$showAll && (!request('limit') || request('limit') == 10) ? 'bg-slate-100 text-primary' : '' }}">
                                <div class="flex items-center gap-2.5">
                                    <span class="material-symbols-outlined text-[18px] text-slate-500">history</span>
                                    <span>{{ __('10 plus récentes (Par défaut)') }}</span>
                                </div>
                                @if(!$showAll && (!request('limit') || request('limit') == 10))
                                    <span class="material-symbols-outlined text-[18px] text-secondary">check</span>
                                @endif
                            </a>

                            @if($totalCount > 10)
                                <!-- Option 3 : 20 plus récentes -->
                                <a href="{{ request()->fullUrlWithQuery(['limit' => 20, 'all' => null]) }}#listing-feed"
                                   class="flex items-center justify-between px-4 py-2.5 text-xs sm:text-sm font-semibold text-slate-800 hover:bg-slate-50 hover:text-primary transition-colors {{ request('limit') == 20 ? 'bg-slate-100 text-primary' : '' }}">
                                    <div class="flex items-center gap-2.5">
                                        <span class="material-symbols-outlined text-[18px] text-slate-500">filter_2</span>
                                        <span>{{ __('20 plus récentes') }}</span>
                                    </div>
                                    @if(request('limit') == 20)
                                        <span class="material-symbols-outlined text-[18px] text-secondary">check</span>
                                    @endif
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ================================================================= -->
    <!-- 4. BANNIÈRE PROMOTIONNELLE & DÉPÔT D'ANNONCE (CTA Banner)         -->
    <!-- ================================================================= -->
    <section class="w-full py-16 md:py-24 bg-surface">
        <div class="max-w-[1360px] mx-auto px-4 sm:px-6 lg:px-10">
            <div class="relative bg-gradient-to-br from-primary via-[#0d1b32] to-primary-container rounded-3xl overflow-hidden shadow-2xl p-6 sm:p-10 md:p-14 text-on-primary border border-primary-fixed-dim/20">
                <div class="absolute top-0 right-0 w-96 h-96 bg-secondary/20 rounded-full blur-3xl pointer-events-none"></div>
                <div class="absolute -bottom-20 -left-20 w-80 h-80 bg-primary-container/80 rounded-full blur-2xl pointer-events-none"></div>

                <div class="relative z-10 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-8 mb-12">
                    <div class="max-w-xl">
                        <span class="inline-block px-3.5 py-1.5 bg-white/10 backdrop-blur-md text-secondary-fixed font-semibold text-xs uppercase tracking-wider rounded-lg mb-4 border border-white/10">
                            {{ __('Dépôt ultra rapide & 100% Gratuit') }}
                        </span>
                        <h2 class="text-2xl sm:text-4xl lg:text-5xl font-extrabold text-on-primary mb-4 leading-tight">
                            {{ __('Donnez une seconde vie à vos objets en 2 minutes.') }}
                        </h2>
                        <p class="text-sm sm:text-base text-slate-300 leading-relaxed">
                            {{ __('Rejoignez plus de 80 000 vendeurs togolais. Touchez des acheteurs sérieux dès aujourd\'hui sans intermédiaire ni commission cachée.') }}
                        </p>
                    </div>
                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-4">
                        <a class="inline-flex items-center justify-center gap-2.5 bg-secondary hover:bg-on-secondary-container text-white font-bold text-base px-8 py-4 rounded-xl shadow-lg hover:shadow-xl transition-all text-center cursor-pointer" href="{{ route('dashboard', ['tab' => 'publier']) }}">
                            <span class="material-symbols-outlined text-[22px]">add_circle</span>
                            <span>{{ __('Déposer une annonce gratuitement') }}</span>
                        </a>
                    </div>
                </div>

                <!-- Guide en 3 étapes -->
                <div class="relative z-10 grid grid-cols-1 md:grid-cols-3 gap-6 sm:gap-8 pt-8 border-t border-white/10">
                    <div class="flex items-start gap-4">
                        <div class="w-11 h-11 rounded-xl bg-secondary text-white flex items-center justify-center font-extrabold text-lg flex-shrink-0 shadow-md">1</div>
                        <div>
                            <h3 class="font-bold text-base text-white mb-1.5">{{ __('Photographiez votre bien') }}</h3>
                            <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">{{ __('Prenez 3 photos nettes sous une bonne lumière naturelle avec votre smartphone.') }}</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-4">
                        <div class="w-11 h-11 rounded-xl bg-secondary text-white flex items-center justify-center font-extrabold text-lg flex-shrink-0 shadow-md">2</div>
                        <div>
                            <h3 class="font-bold text-base text-white mb-1.5">{{ __('Fixez votre juste prix') }}</h3>
                            <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">{{ __('Rédigez une description claire et indiquez votre ville ou quartier de résidence.') }}</p>
                        </div>
                    </div>
                    <div class="flex items-start gap-4">
                        <div class="w-11 h-11 rounded-xl bg-secondary text-white flex items-center justify-center font-extrabold text-lg flex-shrink-0 shadow-md">3</div>
                        <div>
                            <h3 class="font-bold text-base text-white mb-1.5">{{ __('Concluez la vente') }}</h3>
                            <p class="text-xs sm:text-sm text-slate-300 leading-relaxed">{{ __('Échangez via la messagerie instantanée sécurisée et recevez vos fonds en direct.') }}</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ================================================================= -->
    <!-- 5. PILIERS DE SÉCURITÉ & CONFIANCE (Trust Pillars)                -->
    <!-- ================================================================= -->
    <section class="w-full py-16 md:py-24 bg-surface-container-low/60 border-t border-outline-variant/20">
        <div class="max-w-[1360px] mx-auto px-4 sm:px-6 lg:px-10">
            <div class="text-center max-w-2xl mx-auto mb-14">
                <span class="text-xs font-bold text-secondary uppercase tracking-widest block mb-2">{{ __('Confiance & Sécurité') }}</span>
                <h2 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-primary">{{ __('Pourquoi commercer sur TogoTroc ?') }}</h2>
                <p class="text-sm sm:text-base text-on-surface-variant mt-3 leading-relaxed">
                    {{ __('Nous établissons le nouveau standard de confiance du commerce de proximité grâce à des processus stricts et des outils protecteurs.') }}
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                <div class="p-6 md:p-7 bg-white rounded-2xl shadow-sm flex flex-col items-start border border-slate-200/80 hover:shadow-md transition-shadow">
                    <div class="w-13 h-13 rounded-2xl bg-secondary-container/40 text-secondary flex items-center justify-center mb-5">
                        <span class="material-symbols-outlined text-[28px]">payments</span>
                    </div>
                    <h3 class="font-bold text-lg text-primary mb-2">{{ __('Paiements sécurisés') }}</h3>
                    <p class="text-xs sm:text-sm text-on-surface-variant leading-relaxed">
                        {{ __('Paiement sécurisé par carte bancaire via Stripe. Les fonds sont protégés sous séquestre jusqu\'à validation de la remise en main propre.') }}
                    </p>
                </div>

                <div class="p-6 md:p-7 bg-white rounded-2xl shadow-sm flex flex-col items-start border border-slate-200/80 hover:shadow-md transition-shadow">
                    <div class="w-13 h-13 rounded-2xl bg-primary-fixed/50 text-primary flex items-center justify-center mb-5">
                        <span class="material-symbols-outlined text-[28px]">lock</span>
                    </div>
                    <h3 class="font-bold text-lg text-primary mb-2">{{ __('Messagerie chiffrée') }}</h3>
                    <p class="text-xs sm:text-sm text-on-surface-variant leading-relaxed">
                        {{ __('Discutez sans dévoiler votre numéro personnel. Filtre automatique anti-fraude et détection des messages suspects.') }}
                    </p>
                </div>

                <div class="p-6 md:p-7 bg-white rounded-2xl shadow-sm flex flex-col items-start border border-slate-200/80 hover:shadow-md transition-shadow">
                    <div class="w-13 h-13 rounded-2xl bg-secondary-fixed/40 text-secondary flex items-center justify-center mb-5">
                        <span class="material-symbols-outlined text-[28px]">stars</span>
                    </div>
                    <h3 class="font-bold text-lg text-primary mb-2">{{ __('Profils vérifiés') }}</h3>
                    <p class="text-xs sm:text-sm text-on-surface-variant leading-relaxed">
                        {{ __('Avis vérifiés post-achat et contrôle systématique des pièces d\'identité pour les marchands et boutiques pros.') }}
                    </p>
                </div>

                <div class="p-6 md:p-7 bg-white rounded-2xl shadow-sm flex flex-col items-start border border-slate-200/80 hover:shadow-md transition-shadow">
                    <div class="w-13 h-13 rounded-2xl bg-surface-container-high text-primary flex items-center justify-center mb-5">
                        <span class="material-symbols-outlined text-[28px]">gavel</span>
                    </div>
                    <h3 class="font-bold text-lg text-primary mb-2">{{ __('Modération 24h/7j') }}</h3>
                    <p class="text-xs sm:text-sm text-on-surface-variant leading-relaxed">
                        {{ __('Une équipe dédiée veille en continu pour supprimer les contrefaçons et faire respecter nos standards éthiques d\'échange.') }}
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- ================================================================= -->
    <!-- 6. BARRE D'UTILITAIRES MOBILE FIXE (< 768px - Navigation tactile)  -->
    <!-- ================================================================= -->
    <nav class="md:hidden fixed bottom-0 left-0 right-0 z-50 bg-white/95 backdrop-blur-md border-t border-slate-200/90 py-1.5 px-2 shadow-[0_-2px_12px_rgba(0,0,0,0.06)]" aria-label="{{ __('Navigation mobile') }}">
        <div class="max-w-md mx-auto grid grid-cols-5 items-end gap-0.5">
            <a href="{{ route('home') }}" class="flex flex-col items-center justify-center text-secondary py-1 px-1 min-w-0 transition-colors">
                <span class="material-symbols-outlined text-[23px]">home</span>
                <span class="text-[10px] sm:text-[11px] font-bold mt-0.5 truncate max-w-full leading-tight">{{ __('Accueil') }}</span>
            </a>

            <a href="{{ route('home') }}#listing-feed" class="flex flex-col items-center justify-center text-slate-600 hover:text-primary py-1 px-1 min-w-0 transition-colors">
                <span class="material-symbols-outlined text-[23px]">search</span>
                <span class="text-[10px] sm:text-[11px] font-medium mt-0.5 truncate max-w-full leading-tight">{{ __('Explorer') }}</span>
            </a>

            <a href="{{ route('dashboard', ['tab' => 'publier']) }}" class="flex flex-col items-center justify-center -mt-5 min-w-0 group" title="{{ __('Déposer une annonce') }}">
                <div class="w-12 h-12 rounded-full bg-secondary text-white flex items-center justify-center shadow-lg group-hover:scale-105 transition-transform border-4 border-white">
                    <span class="material-symbols-outlined text-[24px]">add</span>
                </div>
                <span class="text-[10px] sm:text-[11px] font-bold text-secondary mt-0.5 truncate max-w-full leading-tight">{{ __('Déposer') }}</span>
            </a>

            <a href="{{ Auth::check() ? route('dashboard.messages') : route('login') }}" class="flex flex-col items-center justify-center text-slate-600 hover:text-primary py-1 px-1 min-w-0 transition-colors">
                <span class="relative inline-flex items-center justify-center">
                    <span class="material-symbols-outlined text-[23px]">chat_bubble</span>
                    <span class="header-messages-count {{ $unreadMessagesMobile > 0 ? '' : 'hidden' }} absolute -top-1 -right-2 flex items-center justify-center min-w-[16px] h-4 px-1 bg-emerald-600 text-white font-bold text-[10px] leading-none rounded-full shadow-sm ring-2 ring-white">{{ $unreadMessagesMobile }}</span>
                </span>
                <span class="text-[10px] sm:text-[11px] font-medium mt-0.5 truncate max-w-full leading-tight">{{ __('Messagerie') }}</span>
            </a>

            <a href="{{ route('dashboard') }}" class="flex flex-col items-center justify-center text-slate-600 hover:text-primary py-1 px-1 min-w-0 transition-colors">
                <span class="material-symbols-outlined text-[23px]">person</span>
                <span class="text-[10px] sm:text-[11px] font-medium mt-0.5 truncate max-w-full leading-tight">{{ __('Compte') }}</span>
            </a>
        </div>
    </nav>

</div>

@push('scripts')
<script>
    function toggleDiscoverDropdown() {
        const menu = document.getElementById('discover-dropdown-menu');
        if (menu) {
            menu.classList.toggle('hidden');
        }
    }

    document.addEventListener('click', function(e) {
        const wrapper = document.getElementById('discover-dropdown-wrapper');
        const menu = document.getElementById('discover-dropdown-menu');
        if (wrapper && menu && !wrapper.contains(e.target)) {
            menu.classList.add('hidden');
        }
    });
</script>
@endpush
@endsection
