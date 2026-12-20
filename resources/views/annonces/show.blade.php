@extends(Auth::check() ? 'layouts.acueil' : 'layouts.app')

@php
    $photos = is_array($annonce->photos) ? $annonce->photos : (is_string($annonce->photos) ? json_decode($annonce->photos, true) ?? [] : []);
    $photoUrls = array_values(array_map(fn ($p) => $annonce->photoUrl($p), $photos));
    $coverUrl = !empty($photoUrls) ? $photoUrls[0] : asset('photo/default.png');
    $stockDispo = max(0, (int) ($annonce->stock ?? 1));
    $isOwner = Auth::check() && ((int) Auth::id() === (int) $annonce->user_id);
    $isFav = in_array((int) $annonce->id, $userFavoriIds ?? [], true);
@endphp

@section('title', $annonce->titre . ' | TogoTroc Marketplace')

@section('content')
<div class="max-w-[1280px] mx-auto px-4 sm:px-6 lg:px-10 py-8 sm:py-12 space-y-8">
    <!-- Fil d'Ariane -->
    <nav class="flex flex-wrap items-center gap-2 text-xs font-semibold text-slate-500">
        <a href="{{ route('home') }}" class="hover:text-secondary transition-colors">{{ __('Accueil') }}</a>
        <span>/</span>
        <a href="{{ route('home', ['categorie' => \App\Support\Categories::slugPour($annonce->categorie)]) }}#listing-feed" class="hover:text-secondary transition-colors">{{ \App\Support\Categories::libelle($annonce->categorie) }}</a>
        <span>/</span>
        <span class="text-primary font-bold truncate max-w-xs">{{ $annonce->titre }}</span>
    </nav>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <!-- Colonne gauche : Galerie photos -->
        <div class="lg:col-span-7 space-y-4">
            <div class="relative rounded-3xl overflow-hidden bg-slate-100 border border-slate-200/80 shadow-sm h-[340px] sm:h-[440px]">
                <img id="show-main-photo" src="{{ $coverUrl }}" alt="{{ $annonce->titre }}" class="w-full h-full object-cover">

                <div class="absolute top-4 left-4 flex flex-wrap gap-2">
                    <span class="bg-secondary text-white px-3 py-1 rounded-xl text-xs font-bold shadow">{{ \App\Support\Categories::libelle($annonce->categorie) }}</span>
                    <span class="bg-white/95 text-primary px-3 py-1 rounded-xl text-xs font-bold shadow">{{ __($annonce->etat) }}</span>
                </div>

                <button type="button"
                        data-photos="{{ json_encode($photoUrls) }}"
                        data-titre="{{ $annonce->titre }}"
                        onclick="openGalleryFromElement(this)"
                        class="absolute bottom-4 right-4 bg-slate-900/85 hover:bg-secondary text-white text-xs font-bold px-4 py-2 rounded-xl backdrop-blur-md shadow-md inline-flex items-center gap-1.5 transition cursor-pointer">
                    <span class="material-symbols-outlined text-[17px]">zoom_in</span>
                    <span>{{ __('Agrandir') }} ({{ count($photoUrls) }})</span>
                </button>
            </div>

            @if(count($photoUrls) > 1)
                <div class="flex items-center gap-3 overflow-x-auto pb-1">
                    @foreach($photoUrls as $pUrl)
                        <button type="button" onclick="document.getElementById('show-main-photo').src = '{{ $pUrl }}'"
                                class="w-20 h-20 rounded-2xl overflow-hidden border-2 border-slate-200 hover:border-secondary transition flex-shrink-0 cursor-pointer">
                            <img src="{{ $pUrl }}" alt="{{ $annonce->titre }}" class="w-full h-full object-cover">
                        </button>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Colonne droite : Détails, Stock, Contacter le vendeur, Panier, Signalement -->
        <div class="lg:col-span-5 bg-white rounded-3xl border border-slate-200/80 shadow-sm p-6 sm:p-7 space-y-5">
            <div class="space-y-2">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="text-xs font-bold uppercase tracking-wider text-secondary">{{ \App\Support\Categories::libelle($annonce->categorie) }}</span>
                    <div class="flex items-center gap-2">
                        <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 inline-flex items-center gap-1">
                            <span class="material-symbols-outlined text-[14px]">visibility</span>
                            <span>{{ number_format((int) ($annonce->vues ?? 0), 0, ',', ' ') }} {{ __('vue(s)') }}</span>
                        </span>
                        <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full {{ $stockDispo > 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">
                            {{ __('Stock') }} : {{ $stockDispo }}
                        </span>
                    </div>
                </div>

                <h1 class="text-2xl sm:text-3xl font-extrabold text-primary leading-tight">{{ $annonce->titre }}</h1>

                <div class="flex items-baseline gap-1.5 pt-1">
                    <span class="text-3xl font-black text-secondary">{{ number_format($annonce->prix, 0, ',', ' ') }}</span>
                    <span class="text-sm font-bold text-slate-500">FCFA</span>
                </div>
                <div class="avis-fiche">
                    <x-avis.etoiles :moyenne="$annonce->avis_moyenne" :nombre="$annonce->avis_count" taille="md" />
                </div>

                <div class="flex flex-wrap items-center gap-3 text-xs text-slate-500 pt-1">
                    <span class="inline-flex items-center gap-1 font-medium text-slate-700">
                        <span class="material-symbols-outlined text-[16px] text-slate-400">location_on</span>
                        {{ $annonce->lieu }}
                    </span>
                    <span>•</span>
                    <span>{{ __('Publié') }} {{ $annonce->formatted_date }}</span>
                </div>
            </div>

            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-100 space-y-1.5">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500">{{ __('Description') }}</span>
                <p class="text-xs sm:text-sm text-slate-700 leading-relaxed whitespace-pre-line">{{ $annonce->description }}</p>
            </div>

            @if($annonce->user)
            <div class="p-4 rounded-2xl bg-slate-50/80 border border-slate-200/70 flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="w-11 h-11 rounded-full bg-secondary text-white font-bold flex items-center justify-center text-sm flex-shrink-0">
                        {{ strtoupper(substr($annonce->user->prenom ?? 'V', 0, 1)) }}
                    </div>
                    <div class="min-w-0">
                        <div class="text-sm font-bold text-primary truncate">{{ $annonce->user->prenom }} {{ $annonce->user->nom }}</div>
                        <div class="text-[11px] text-slate-500">{{ __(ucfirst($annonce->user->profil ?? 'vendeur')) }}</div>
                    </div>
                </div>
                <a href="{{ route('page_client', ['id' => $annonce->user_id]) }}" class="text-xs font-bold text-secondary hover:underline whitespace-nowrap">
                    {{ __('Voir sa boutique') }} →
                </a>
            </div>
            @endif

            <!-- Actions Acheteur -->
            <div class="space-y-3 pt-2">
                <div class="flex items-center gap-3">
                    <button type="button"
                            data-ad-id="{{ $annonce->id }}"
                            data-ad-titre="{{ $annonce->titre }}"
                            data-ad-stock="{{ $stockDispo }}"
                            onclick="quickAddToCart(this)"
                            class="flex-1 py-3 px-4 rounded-xl {{ $stockDispo > 0 ? 'bg-secondary hover:bg-on-secondary-container text-white' : 'bg-slate-200 text-slate-400 cursor-not-allowed' }} font-bold text-sm shadow-md transition flex items-center justify-center gap-2 cursor-pointer"
                            {{ $stockDispo < 1 ? 'disabled' : '' }}>
                        <span class="material-symbols-outlined text-[19px]">add_shopping_cart</span>
                        <span>{{ $stockDispo > 0 ? __('Ajouter au panier') : __('Rupture de stock') }}</span>
                    </button>

                    <button type="button"
                            data-ad-id="{{ $annonce->id }}"
                            data-favori
                            data-url="{{ route('favoris.toggle') }}"
                            data-connexion="{{ Auth::check() ? route('annonces.connexion-requise', [$annonce, 'favori']) : route('annonces.connexion-requise', [$annonce, 'favori']) }}"
                            onclick="toggleFav(this)"
                            class="fav-btn {{ $isFav ? 'active text-red-500 border-red-200 bg-red-50' : 'text-slate-600 border-slate-200 bg-white' }} p-3 rounded-xl border hover:text-red-500 transition cursor-pointer"
                            aria-pressed="{{ $isFav ? 'true' : 'false' }}"
                            aria-label="{{ $isFav ? __('Retirer des favoris') : __('Ajouter aux favoris') }}"
                            title="{{ $isFav ? __('Retirer des favoris') : __('Ajouter aux favoris') }}">
                        <span class="material-symbols-outlined text-[22px]" style="font-variation-settings: 'FILL' {{ $isFav ? '1' : '0' }};">favorite</span>
                    </button>
                </div>

                @if(!$isOwner)
                    @if(Auth::check())
                        <a href="{{ route('dashboard.messages', ['user' => $annonce->user_id, 'annonce' => $annonce->id]) }}"
                           class="w-full py-3 px-4 rounded-xl bg-primary hover:bg-slate-800 text-white font-bold text-sm shadow transition flex items-center justify-center gap-2">
                            <span class="material-symbols-outlined text-[19px] text-emerald-400">chat</span>
                            <span>{{ __('Contacter le vendeur') }}</span>
                        </a>
                    @else
                        <a href="{{ route('login') }}"
                           class="w-full py-3 px-4 rounded-xl bg-primary hover:bg-slate-800 text-white font-bold text-sm shadow transition flex items-center justify-center gap-2">
                            <span class="material-symbols-outlined text-[19px] text-emerald-400">chat</span>
                            <span>{{ __('Contacter le vendeur') }}</span>
                        </a>
                    @endif

                    <button type="button"
                            onclick="openSignalementForSingleAd({{ $annonce->id }}, @js($annonce->titre), @js($coverUrl))"
                            class="w-full py-2.5 px-4 rounded-xl border border-red-200 bg-red-50/80 hover:bg-red-100 text-red-700 font-bold text-xs flex items-center justify-center gap-1.5 transition cursor-pointer">
                        <span class="material-symbols-outlined text-[17px]">flag</span>
                        <span>{{ __('Signaler cette annonce') }}</span>
                    </button>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    if (location.hash === '#signaler') {
        var reportButton = document.querySelector('[data-signaler]') || document.querySelector('[onclick*="openSignalementForSingleAd"]');
        if (reportButton) reportButton.click();
    }

    function openSignalementForSingleAd(id, titre, photoUrl) {
        if (!window.isUserLoggedIn) {
            showToast(@js(__('Veuillez vous connecter pour signaler cette annonce.')), "info");
            setTimeout(() => { window.location.href = window.loginUrl || '/login'; }, 600);
            return;
        }
        const form = document.getElementById('signalement-modal-form');
        if (form) form.reset();
        const idInput = document.getElementById('sig-modal-annonce-id');
        if (idInput) idInput.value = id;
        const titleEl = document.getElementById('sig-modal-annonce-title');
        if (titleEl) titleEl.innerText = titre;
        const photoEl = document.getElementById('sig-modal-annonce-photo');
        if (photoEl) photoEl.src = photoUrl;
        const modal = document.getElementById('signalement-modal');
        if (modal) {
            modal.style.display = 'flex';
            modal.classList.remove('hidden');
        }
    }
</script>
@endpush
