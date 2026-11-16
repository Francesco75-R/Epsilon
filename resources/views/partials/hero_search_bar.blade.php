@php
    $searchActionUrl = $searchActionUrl ?? route('home');
    $villesTogo = ['Lomé', 'Kara', 'Sokodé', 'Kpalimé', 'Atakpamé'];
    $categoriesOptions = [
        'Véhicules' => 'Véhicules',
        'Immobilier' => 'Immobilier',
        'Smartphones & Tech' => 'Smartphones & Tech',
        'Mode & Beauté' => 'Mode & Beauté',
        'Maison' => 'Maison',
        'Emploi & Services' => 'Emploi & Services',
    ];
    $reqCategorie = request('categorie');
@endphp

<!-- Barre de recherche flottante premium (100% Opérationnelle) -->
<form id="hero-search-form" action="{{ $searchActionUrl }}#listing-feed" method="GET" class="hero-search-form bg-white p-2 rounded-2xl shadow-[0_8px_30px_rgb(0,0,0,0.06)] mb-6 border border-slate-200/80">
    <div class="flex flex-col md:flex-row items-center gap-1">
        <!-- Recherche textuelle -->
        <div class="hero-search-input-box flex items-center flex-1 w-full min-w-0 px-2 py-2">
            <span class="material-symbols-outlined text-outline text-[20px] mr-1.5 flex-shrink-0">search</span>
            <input class="w-full min-w-0 bg-transparent outline-none font-body-md text-xs sm:text-sm text-on-surface placeholder:text-outline"
                   id="hero-input"
                   name="q"
                   value="{{ request('q') }}"
                   placeholder="{{ __('Que recherchez-vous ?') }}"
                   type="text" />
        </div>

        <!-- Séparateur vertical (desktop) -->
        <div class="hidden md:block w-px h-7 bg-slate-200"></div>

        <!-- Filtre catégorie -->
        <div class="flex items-center w-full md:w-auto px-1.5 py-2 flex-shrink-0">
            <span class="material-symbols-outlined text-outline text-[18px] mr-1">category</span>
            <select name="categorie" class="bg-transparent outline-none font-medium text-xs text-on-surface cursor-pointer pr-1" aria-label="{{ __('Toutes catégories') }}">
                <option value="">{{ __('Toutes catégories') }}</option>
                @foreach($categoriesOptions as $optValue => $optLabel)
                    @php
                        $isCatSelected = ($reqCategorie == $optValue) || ($optValue === 'Mode & Beauté' && $reqCategorie === 'Mode & Maison');
                    @endphp
                    <option value="{{ $optValue }}" {{ $isCatSelected ? 'selected' : '' }}>{{ __($optLabel) }}</option>
                @endforeach
            </select>
        </div>

        <!-- Séparateur vertical (desktop) -->
        <div class="hidden md:block w-px h-7 bg-slate-200"></div>

        <!-- Sélecteur de ville -->
        <div class="flex items-center w-full md:w-auto px-1.5 py-2 flex-shrink-0">
            <span class="material-symbols-outlined text-outline text-[18px] mr-1">location_on</span>
            <select name="lieu" class="bg-transparent outline-none font-medium text-xs text-on-surface cursor-pointer pr-1" aria-label="{{ __('Choisir la ville') }}">
                <option value="">{{ __('Tout le Togo') }}</option>
                @foreach($villesTogo as $ville)
                    <option value="{{ $ville }}" {{ request('lieu') == $ville ? 'selected' : '' }}>{{ $ville }}</option>
                @endforeach
            </select>
        </div>

        <!-- Bouton d'action CTA vert émeraude -->
        <button class="w-full md:w-auto flex items-center justify-center gap-1.5 bg-secondary hover:bg-on-secondary-container text-on-secondary font-semibold text-xs sm:text-sm px-4 py-2.5 rounded-xl shadow-md hover:shadow-lg transition-all cursor-pointer flex-shrink-0" type="submit">
            <span>{{ __('Rechercher') }}</span>
            <span class="material-symbols-outlined text-[17px]">arrow_forward</span>
        </button>
    </div>
</form>

<!-- Mots-clés tendances (Pills cliquables sur une seule ligne) -->
<div class="hero-trends-row mb-10">
    <span class="hero-trends-label text-xs font-semibold text-white flex items-center gap-1 mr-1">
        <span class="material-symbols-outlined text-[15px] text-emerald-400">trending_up</span> {{ __('Tendances :') }}
    </span>
    <button type="button" class="hero-trend-pill bg-white/95 hover:bg-slate-100 rounded-full text-xs font-medium text-primary transition-all border border-slate-200/80 shadow-2xs cursor-pointer" onclick="setSearchTerm('Toyota Corolla')">Toyota Corolla</button>
    <button type="button" class="hero-trend-pill bg-white/95 hover:bg-slate-100 rounded-full text-xs font-medium text-primary transition-all border border-slate-200/80 shadow-2xs cursor-pointer" onclick="setSearchTerm('iPhone 15 Pro')">iPhone 15 Pro</button>
    <button type="button" class="hero-trend-pill bg-white/95 hover:bg-slate-100 rounded-full text-xs font-medium text-primary transition-all border border-slate-200/80 shadow-2xs cursor-pointer" onclick="setSearchTerm('Villa avec piscine')">{{ __('Villa avec piscine') }}</button>
    <button type="button" class="hero-trend-pill bg-white/95 hover:bg-slate-100 rounded-full text-xs font-medium text-primary transition-all border border-slate-200/80 shadow-2xs cursor-pointer" onclick="setSearchTerm('MacBook Air M2')">MacBook Air M2</button>
    <button type="button" class="hero-trend-pill bg-white/95 hover:bg-slate-100 rounded-full text-xs font-medium text-primary transition-all border border-slate-200/80 shadow-2xs cursor-pointer" onclick="setSearchTerm('Appartement Lomé 2')">{{ __('Appartement Lomé 2') }}</button>
</div>
