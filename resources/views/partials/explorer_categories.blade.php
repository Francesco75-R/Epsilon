@php
    $searchBaseUrl = $searchBaseUrl ?? route('home');
    $categoryCards = \App\Support\Categories::liste();
    $categoryComptes = \App\Support\Categories::comptes();
    $categoryTotal = (int) ($categoryComptes['_total'] ?? 0);
@endphp

<!-- ================================================================= -->
<!-- 2. CATÉGORIES (Comptages exacts en base de données)               -->
<!-- ================================================================= -->
<section class="w-full py-14 md:py-20 bg-surface">
    <div class="max-w-[1360px] mx-auto px-4 sm:px-6 lg:px-10">
        <!-- En-tête de section -->
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 mb-8">
            <div>
                <span class="text-xs font-bold text-secondary uppercase tracking-widest block mb-1">{{ __('Navigation directe') }}</span>
                <h2 class="text-2xl sm:text-3xl font-extrabold text-primary">{{ __('Explorer par catégorie') }}</h2>
            </div>
            <a class="inline-flex items-center gap-1.5 text-sm font-semibold text-secondary hover:text-on-secondary-container transition-colors group" href="{{ $searchBaseUrl }}#listing-feed">
                <span>{{ __('Voir toutes les annonces') }} ({{ number_format($categoryTotal, 0, ',', ' ') }})</span>
                <span class="material-symbols-outlined text-[18px] group-hover:translate-x-1 transition-transform">chevron_right</span>
            </a>
        </div>

        <!-- Grille des 6 catégories -->
        <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-4 sm:gap-5">
            @foreach($categoryCards as $slug => $catCard)
            <a class="group flex flex-col p-5 bg-white rounded-2xl shadow-sm hover:shadow-lg transition-all duration-200 ease-out hover:-translate-y-1 border border-slate-200/70"
               href="{{ $searchBaseUrl }}?categorie={{ urlencode($slug) }}#listing-feed">
                <div class="w-13 h-13 rounded-xl {{ $catCard['couleur'] }} flex items-center justify-center mb-4 group-hover:scale-110 transition-transform">
                    <span class="material-symbols-outlined text-[28px]">{{ $catCard['icone'] }}</span>
                </div>
                <h3 class="font-bold text-base text-primary mb-1">{{ __($catCard['label']) }}</h3>
                <p class="text-xs text-on-surface-variant line-clamp-1 mb-3">{{ __($catCard['description']) }}</p>
                <span class="mt-auto text-xs font-semibold text-secondary bg-secondary-container/30 px-2.5 py-1 rounded-full w-max">
                    {{ number_format((int) $categoryComptes[$slug], 0, ',', ' ') }} {{ $categoryComptes[$slug] > 1 ? __('annonces') : __('annonce') }}
                </span>
            </a>
            @endforeach
        </div>
    </div>
</section>
