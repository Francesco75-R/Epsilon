@php
$catLower = mb_strtolower(trim($ad->categorie ?? ''), 'UTF-8');
$catSlugs = [];
if (str_contains($catLower, 'véhicule') || str_contains($catLower, 'vehicule') || str_contains($catLower, 'auto') || str_contains($catLower, 'moto')) {
$catSlugs[] = 'vehicules';
}
if (str_contains($catLower, 'immo')) {
$catSlugs[] = 'immo';
}
if (str_contains($catLower, 'tech') || str_contains($catLower, 'infor') || str_contains($catLower, 'téléphon') || str_contains($catLower, 'telephon') || str_contains($catLower, 'électro') || str_contains($catLower, 'electro') || str_contains($catLower, 'smartphone')) {
$catSlugs[] = 'tech';
}
if (str_contains($catLower, 'mode') || str_contains($catLower, 'beauté') || str_contains($catLower, 'beaute') || str_contains($catLower, 'vêtement') || str_contains($catLower, 'vetement') || str_contains($catLower, 'chaussure')) {
$catSlugs[] = 'mode';
}
if (str_contains($catLower, 'maison') || str_contains($catLower, 'meuble') || str_contains($catLower, 'déco') || str_contains($catLower, 'deco')) {
$catSlugs[] = 'maison';
}
if (str_contains($catLower, 'service') || str_contains($catLower, 'emploi')) {
$catSlugs[] = 'services';
}
if (empty($catSlugs)) {
$catSlugs[] = 'services';
}
$catSlug = implode(' ', array_unique($catSlugs));

$photos = is_array($ad->photos) ? $ad->photos : (is_string($ad->photos) ? json_decode($ad->photos, true) ?? [] : []);
$photoUrls = array_values(array_map(fn($p) => $ad->photoUrl($p), $photos));
$coverUrl = !empty($photoUrls) ? $photoUrls[0] : asset('photo/default.png');
$photoCount = count($photoUrls);

$stockDispo = max(0, (int) ($ad->stock ?? 1));
$isFav = in_array((int) $ad->id, $userFavoriIds ?? [], true);
@endphp

<div class="listing-item product-card group bg-white rounded-2xl border border-slate-200/80 hover:border-secondary/40 shadow-[0_2px_12px_rgba(15,23,42,0.04)] hover:shadow-[0_16px_32px_rgba(15,23,42,0.09)] transition-all duration-300 hover:-translate-y-1.5 flex flex-col overflow-hidden cursor-pointer"
    data-cat="{{ $catSlug }}"
    data-ad-id="{{ $ad->id }}"
    data-ad-detail-url="{{ route('annonces.show', $ad->id) }}"
    data-ad-user-id="{{ $ad->user_id }}"
    data-ad-titre="{{ $ad->titre }}"
    data-ad-prix="{{ $ad->prix }}"
    data-ad-stock="{{ $stockDispo }}"
    data-ad-photo="{{ $coverUrl }}"
    data-ad-lieu="{{ $ad->lieu }}"
    data-ad-etat="{{ __($ad->etat) }}"
    data-ad-categorie="{{ \App\Support\Categories::libelle($ad->categorie) }}"
    data-ad-description="{{ $ad->description }}"
    onclick="handleAdCardClick(this)">
    <!-- Image / Vignette (Uniquement photos[0]) -->
    <div class="relative w-full h-56 sm:h-52 md:h-60 overflow-hidden bg-slate-100">
        <img class="product-card-img w-full h-full object-cover group-hover:scale-105 transition-transform duration-500 ease-out"
            alt="{{ $ad->titre }}"
            src="{{ $coverUrl }}"
            loading="lazy" />

        <div class="absolute top-3 left-3 flex flex-wrap gap-1.5 pointer-events-none">
            <span class="bg-secondary text-white px-2.5 py-1 rounded-lg text-xs font-bold shadow-sm flex items-center gap-1">
                {{ \App\Support\Categories::libelle($ad->categorie) }}
            </span>
            <span class="bg-white/95 backdrop-blur-md text-primary px-2.5 py-1 rounded-lg text-xs font-semibold shadow-sm">
                {{ __($ad->etat) }}
            </span>
        </div>

        <!-- Bouton Favoris -->
        <button type="button"
            data-ad-id="{{ $ad->id }}"
            data-favori
            data-url="{{ route('favoris.toggle') }}"
            data-connexion="{{ route('annonces.connexion-requise', [$ad, 'favori']) }}"
            aria-pressed="{{ $isFav ? 'true' : 'false' }}"
            aria-label="{{ $isFav ? __('Retirer des favoris') : __('Ajouter aux favoris') }}"
            class="fav-btn {{ $isFav ? 'active text-red-500' : 'text-slate-500 hover:text-red-500' }} absolute top-3 right-3 w-9 h-9 rounded-full bg-white/90 backdrop-blur-md hover:bg-white flex items-center justify-center transition-all shadow-sm cursor-pointer z-10"
            onclick="event.stopPropagation(); toggleFav(this);"
            title="{{ $isFav ? __('Retirer des favoris') : __('Ajouter aux favoris') }}">
            <span class="material-symbols-outlined text-[20px]" style="font-variation-settings: 'FILL' {{ $isFav ? '1' : '0' }};">favorite</span>
        </button>

        <!-- Bouton Photos -->
        <button type="button"
            data-photos="{{ json_encode($photoUrls) }}"
            data-titre="{{ $ad->titre }}"
            onclick="event.stopPropagation(); openGalleryFromElement(this);"
            class="absolute bottom-3 right-3 bg-slate-900/85 hover:bg-secondary text-white text-xs font-bold px-3 py-1.5 rounded-xl backdrop-blur-md shadow-md inline-flex items-center gap-1.5 transition-all cursor-pointer z-10">
            <span class="material-symbols-outlined text-[16px] text-secondary-fixed">photo_library</span>
            <span>{{ __('Photos') }} ({{ $photoCount }})</span>
        </button>
    </div>

    <!-- Contenu interne -->
    <div class="p-5 md:p-6 flex flex-col flex-1 justify-between gap-3">
        <div>
            <div class="flex items-center justify-between gap-2 mb-1">
                <span class="text-xs font-semibold text-secondary uppercase tracking-wider truncate">
                    {{ \App\Support\Categories::libelle($ad->categorie) }}
                </span>
                <span class="text-[11px] font-bold px-2 py-0.5 rounded-md {{ $stockDispo > 0 ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">
                    {{ __('Stock') }} : {{ $stockDispo }}
                </span>
            </div>
            <h3 class="text-base sm:text-lg font-bold text-primary line-clamp-1 group-hover:text-secondary transition-colors" title="{{ $ad->titre }}">
                {{ $ad->titre }}
            </h3>
            <div class="flex items-baseline gap-1 mt-2">
                <span class="text-xl sm:text-2xl font-extrabold text-secondary tracking-tight">
                    {{ number_format($ad->prix, 0, ',', ' ') }}
                </span>
                <span class="text-xs font-bold text-slate-500">FCFA</span>
            </div>
            <p class="text-xs text-on-surface-variant line-clamp-2 mt-2 leading-relaxed">
                {{ $ad->description }}
            </p>
        </div>

        <div class="space-y-3">
            <button type="button"
                data-ad-id="{{ $ad->id }}"
                data-ad-titre="{{ $ad->titre }}"
                data-ad-stock="{{ $stockDispo }}"
                onclick="event.stopPropagation(); quickAddToCart(this);"
                class="w-full py-2.5 px-3.5 rounded-xl {{ $stockDispo > 0 ? 'bg-emerald-50 hover:bg-secondary text-emerald-800 hover:text-white border border-emerald-200 hover:border-secondary' : 'bg-slate-100 text-slate-400 cursor-not-allowed' }} font-bold text-xs transition-all flex items-center justify-center gap-1.5 cursor-pointer"
                {{ $stockDispo < 1 ? 'disabled' : '' }}>
                <span class="material-symbols-outlined text-[17px]">add_shopping_cart</span>
                <span>{{ $stockDispo > 0 ? __('Ajouter au panier') : __('Rupture de stock') }}</span>
            </button>

            <div class="pt-3 border-t border-slate-100 flex justify-between items-center w-full text-xs text-slate-500">
                <div class="flex items-center gap-1.5 truncate">
                    <span class="flex items-center gap-1 truncate text-slate-600 font-medium" title="{{ $ad->lieu }}">
                        <span class="material-symbols-outlined text-[15px] text-slate-400">location_on</span>
                        <span class="truncate">{{ $ad->lieu }}</span>
                    </span>
                    @if($ad->user)
                    <span class="text-slate-300">•</span>
                    <a href="{{ route('page_client', ['id' => $ad->user_id]) }}" onclick="event.stopPropagation();" class="inline-flex items-center gap-1 font-semibold text-secondary hover:text-primary transition-colors text-xs truncate max-w-[100px]" title="{{ __('Voir les annonces de') }} {{ $ad->user->prenom }}">
                        <span class="w-1.5 h-1.5 rounded-full bg-secondary"></span>
                        <span>{{ $ad->user->prenom }}</span>
                    </a>
                    @else
                    <span class="inline-flex items-center gap-1 font-semibold text-secondary bg-secondary-container/30 px-2 py-0.5 rounded text-xs">
                        <span class="w-1.5 h-1.5 rounded-full bg-secondary"></span> {{ __('Particulier') }}
                    </span>
                    @endif
                </div>
                <div class="flex items-center gap-1 text-[11px] font-medium text-slate-600 whitespace-nowrap ml-2 flex-shrink-0" title="{{ $ad->created_at }}">
                    <span class="material-symbols-outlined text-[13px]">schedule</span>
                    <span>{{ $ad->formatted_date }}</span>
                </div>
            </div>
        </div>
    </div>
</div>