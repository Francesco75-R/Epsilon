@php
    $reqCatLower = mb_strtolower(trim((string) request('categorie', '')), 'UTF-8');
    $activeTabSlug = match(true) {
        $reqCatLower === '' || $reqCatLower === 'all' || str_contains($reqCatLower, 'toutes') => 'all',
        str_contains($reqCatLower, 'véhicule') || str_contains($reqCatLower, 'vehicule') || str_contains($reqCatLower, 'auto') || str_contains($reqCatLower, 'moto') => 'vehicules',
        str_contains($reqCatLower, 'immo') => 'immo',
        str_contains($reqCatLower, 'tech') || str_contains($reqCatLower, 'électro') || str_contains($reqCatLower, 'electro') || str_contains($reqCatLower, 'smartphone') => 'tech',
        str_contains($reqCatLower, 'mode') && !str_contains($reqCatLower, 'maison') => 'mode',
        str_contains($reqCatLower, 'maison') => 'maison',
        str_contains($reqCatLower, 'service') || str_contains($reqCatLower, 'emploi') => 'services',
        default => 'all',
    };

    $filterTabs = [
        ['slug' => 'all', 'label' => 'Tout', 'query' => '', 'count' => $categoryCounts['total'] ?? $totalCount],
        ['slug' => 'vehicules', 'label' => 'Véhicules', 'query' => 'Véhicules', 'count' => $categoryCounts['vehicules'] ?? 0],
        ['slug' => 'immo', 'label' => 'Immobilier', 'query' => 'Immobilier', 'count' => $categoryCounts['immo'] ?? 0],
        ['slug' => 'tech', 'label' => 'High-Tech', 'query' => 'Smartphones & Tech', 'count' => $categoryCounts['tech'] ?? 0],
        ['slug' => 'mode', 'label' => 'Mode & Beauté', 'query' => 'Mode & Beauté', 'count' => $categoryCounts['mode'] ?? 0],
        ['slug' => 'maison', 'label' => 'Maison', 'query' => 'Maison', 'count' => $categoryCounts['maison'] ?? 0],
        ['slug' => 'services', 'label' => 'Emploi & Services', 'query' => 'Emploi & Services', 'count' => $categoryCounts['services'] ?? 0],
    ];
@endphp

<!-- En-tête des annonces & Onglets de filtrage -->
<div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 mb-6">
    <div>
        <div class="flex flex-wrap items-center gap-2 mb-2">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-secondary text-on-secondary font-semibold text-xs shadow-sm">
                <span class="material-symbols-outlined text-[14px]">star</span>
                @if(!empty($isVendorShop) && isset($client))
                    {{ __('Boutique de') }} {{ $client->prenom }} {{ $client->nom }}
                @else
                    {{ __('Sélection du jour') }}
                @endif
            </span>
            <span class="text-xs sm:text-sm text-on-surface-variant font-medium">
                • {{ number_format($totalCount, 0, ',', ' ') }} {{ __('annonce(s)') }}
            </span>
            @if(!empty($isVendorShop))
                <a href="{{ route('page_client') }}#listing-feed" class="inline-flex items-center gap-1 text-xs font-bold text-secondary hover:underline ml-1">
                    <span>{{ __('Voir tout le catalogue') }}</span>
                    <span class="material-symbols-outlined text-[14px]">arrow_forward</span>
                </a>
            @endif
        </div>
        <h2 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-primary">
            @if(!empty($hasActiveFilters))
                {{ __('Résultats de recherche') }}
            @elseif(!empty($isVendorShop) && isset($client))
                {{ __('Annonces de') }} {{ $client->prenom }}
            @else
                {{ __('Annonces à la une') }}
            @endif
        </h2>
    </div>

    <!-- Boutons d'onglets pour TOUTES les catégories -->
    <div class="flex items-center gap-2 overflow-x-auto pb-1 max-w-full">
        @foreach($filterTabs as $tab)
            @php $isActiveTab = $activeTabSlug === $tab['slug']; @endphp
            <button type="button"
                    data-filter-slug="{{ $tab['slug'] }}"
                    data-categorie-value="{{ $tab['query'] }}"
                    data-db-count="{{ (int) $tab['count'] }}"
                    onclick="filterCategory('{{ $tab['slug'] }}', this)"
                    class="tab-btn px-4 py-2.5 rounded-xl font-semibold text-xs sm:text-sm transition-all cursor-pointer whitespace-nowrap {{ $isActiveTab ? 'bg-primary text-on-primary shadow-sm' : 'bg-white text-on-surface hover:bg-slate-100 border border-slate-200/80' }}">
                <span>{{ __($tab['label']) }}</span>
                <span class="ml-1 text-[11px] opacity-75">({{ number_format((int) $tab['count'], 0, ',', ' ') }})</span>
            </button>
        @endforeach
    </div>
</div>

@if(!empty($hasActiveFilters))
<div class="mb-8 p-4 rounded-2xl bg-white border border-slate-200/80 shadow-sm flex flex-wrap items-center justify-between gap-3">
    <div class="flex flex-wrap items-center gap-2 text-xs">
        <span class="font-bold text-slate-700 flex items-center gap-1">
            <span class="material-symbols-outlined text-[17px] text-secondary">filter_alt</span>
            {{ __('Filtres actifs :') }}
        </span>
        @if(request()->filled('q'))
            <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-800 font-semibold border border-emerald-200">
                {{ __('Recherche') }} : « {{ request('q') }} »
            </span>
        @endif
        @if(request()->filled('categorie'))
            <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-800 font-semibold">
                {{ __('Catégorie') }} : {{ __(request('categorie')) }}
            </span>
        @endif
        @if(request()->filled('lieu'))
            <span class="px-2.5 py-1 rounded-full bg-slate-100 text-slate-800 font-semibold">
                {{ __('Lieu') }} : {{ request('lieu') }}
            </span>
        @endif
    </div>
    <a href="{{ url()->current() }}#listing-feed" class="inline-flex items-center gap-1 text-xs font-bold text-red-600 hover:text-red-700 bg-red-50 hover:bg-red-100 px-3 py-1.5 rounded-xl transition-colors">
        <span class="material-symbols-outlined text-[16px]">close</span>
        <span>{{ __('Réinitialiser') }}</span>
    </a>
</div>
@endif
