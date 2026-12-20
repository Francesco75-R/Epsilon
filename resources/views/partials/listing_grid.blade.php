@php
    $resetUrl = $resetUrl ?? url()->current();
@endphp

<!-- Grille des produits optimisée : Cartes agrandies, espacement aéré (gap-6 à gap-8) -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 lg:gap-8">
    @forelse($annonces as $ad)
        <x-annonce.carte-annonce :annonce="$ad" mode="public" />
    @empty
        <div class="col-span-full py-16 px-6 text-center bg-white rounded-3xl border border-slate-200/80 shadow-sm max-w-xl mx-auto my-6">
            <div class="w-20 h-20 rounded-2xl bg-secondary-container/30 text-secondary flex items-center justify-center mx-auto mb-5">
                <span class="material-symbols-outlined text-[40px]">{{ !empty($hasActiveFilters) ? 'search_off' : 'inventory_2' }}</span>
            </div>
            @if(!empty($hasActiveFilters))
                <h3 class="text-xl font-extrabold text-primary mb-2">{{ __('Aucune annonce ne correspond à votre recherche') }}</h3>
                <p class="text-sm text-on-surface-variant mb-6 leading-relaxed">
                    {{ __('Essayez avec d\'autres mots-clés, élargissez la catégorie ou réinitialisez les filtres pour afficher tout le catalogue disponible.') }}
                </p>
                <a href="{{ $resetUrl }}#listing-feed" class="inline-flex items-center gap-2 bg-secondary hover:bg-on-secondary-container text-white font-bold text-sm px-6 py-3 rounded-xl shadow-md hover:shadow-lg transition-all">
                    <span class="material-symbols-outlined text-[20px]">restart_alt</span>
                    <span>{{ __('Afficher toutes les annonces') }}</span>
                </a>
            @else
                <h3 class="text-xl font-extrabold text-primary mb-2">{{ __('Aucune annonce publiée pour le moment') }}</h3>
                <p class="text-sm text-on-surface-variant mb-6 leading-relaxed">
                    {{ __('Soyez le premier à profiter de la marketplace TogoTroc pour mettre en vente vos biens et services auprès de milliers d\'acheteurs.') }}
                </p>
                <a href="{{ route('dashboard', ['tab' => 'publier']) }}" class="inline-flex items-center gap-2 bg-secondary hover:bg-on-secondary-container text-white font-bold text-sm px-6 py-3 rounded-xl shadow-md hover:shadow-lg transition-all">
                    <span class="material-symbols-outlined text-[20px]">add_circle</span>
                    <span>{{ __('Déposer la première annonce') }}</span>
                </a>
            @endif
        </div>
    @endforelse
</div>

<!-- Message si aucun produit ne correspond au filtre d'onglet -->
<div id="no-listings-notice" class="hidden text-center py-16">
    <span class="material-symbols-outlined text-5xl text-slate-400 mb-2">search_off</span>
    <p class="text-primary font-bold text-lg">{{ __('Aucune annonce trouvée dans cette catégorie') }}</p>
    <p class="text-on-surface-variant text-sm mt-1 mb-5">{{ __('Sélectionnez l\'onglet « Tout » ou réinitialisez les filtres pour découvrir toutes les offres.') }}</p>
    @if(!empty($hasActiveFilters))
        <a href="{{ $resetUrl }}#listing-feed" class="inline-flex items-center gap-1.5 bg-secondary hover:bg-on-secondary-container text-white font-bold text-xs px-5 py-2.5 rounded-xl shadow-sm transition-all">
            <span class="material-symbols-outlined text-[16px]">restart_alt</span>
            <span>{{ __('Réinitialiser les filtres') }}</span>
        </a>
    @else
        <button type="button" onclick="filterCategory('all', document.querySelector('.tab-btn[data-filter-slug=&quot;all&quot;]'))" class="inline-flex items-center gap-1.5 bg-primary hover:bg-slate-800 text-white font-bold text-xs px-5 py-2.5 rounded-xl shadow-sm transition-all cursor-pointer">
            <span>{{ __('Afficher tout') }}</span>
        </button>
    @endif
</div>
