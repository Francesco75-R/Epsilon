@props(['annonce', 'mode' => 'public'])
@php
    $ad = $annonce;
    $photos = is_array($ad->photos) ? $ad->photos : (is_string($ad->photos) ? json_decode($ad->photos, true) ?? [] : []);
    $photoUrls = array_values(array_map(fn ($photo) => str_starts_with($photo, 'http') ? $photo : asset(ltrim($photo, '/')), $photos));
    $coverUrl = $photoUrls[0] ?? asset('photo/default.png');
    $photoCount = count($photoUrls);
    $stock = max(0, (int) ($ad->stock ?? 1));
    $isOwner = auth()->check() && (int) auth()->id() === (int) $ad->user_id;
@endphp

<article class="annonce-carte zoom-lg"
         data-annonce-id="{{ $ad->id }}"
         data-annonce-url="{{ route('annonces.show', $ad->id) }}"
         data-ad-id="{{ $ad->id }}"
         data-ad-titre="{{ $ad->titre }}"
         data-ad-prix="{{ $ad->prix }}"
         data-ad-stock="{{ $stock }}"
         data-ad-photo="{{ $coverUrl }}"
         data-ad-lieu="{{ $ad->lieu }}"
         data-ad-etat="{{ __($ad->etat) }}"
         data-ad-categorie="{{ __($ad->categorie) }}"
         data-ad-description="{{ $ad->description }}"
         onclick="handleAdCardClick(this)">
    <div class="annonce-carte-image">
        <img src="{{ $coverUrl }}" alt="{{ $ad->titre }}" loading="lazy"
             class="annonce-carte-cover"
             data-galerie-image
             data-annonce-id="{{ $ad->id }}"
             data-titre="{{ $ad->titre }}">
        <div class="annonce-badges">
            <span class="annonce-badge">{{ __($ad->categorie) }}</span>
            <span class="annonce-badge annonce-badge-light">{{ __($ad->etat) }}</span>
            <span class="annonce-badge annonce-badge-stock">{{ __('Stock') }} : {{ $stock }}</span>
        </div>
        @if($photoCount >= 2)
            <button type="button"
                    class="annonce-photos-badge zoom-sm"
                    data-galerie-badge
                    data-annonce-id="{{ $ad->id }}"
                    data-titre="{{ $ad->titre }}"
                    aria-label="{{ trans_choice('Photos (:count)', $photoCount, ['count' => $photoCount]) }}">
                <span class="material-symbols-outlined">photo_library</span>
                <span>{{ trans_choice('Photos (:count)', $photoCount, ['count' => $photoCount]) }}</span>
            </button>
        @endif
    </div>

    <div class="annonce-carte-body">
        <h3 class="annonce-carte-title" title="{{ $ad->titre }}">{{ $ad->titre }}</h3>
        <div class="annonce-carte-price">
            <strong>{{ number_format($ad->prix, 0, ',', ' ') }}</strong><span>FCFA</span>
        </div>
        <p class="annonce-carte-description">{{ $ad->description }}</p>

        <div class="annonce-carte-footer">
            <div class="annonce-carte-location" title="{{ $ad->lieu }}">
                <span class="material-symbols-outlined">location_on</span>
                <span class="annonce-carte-location-text">{{ $ad->lieu }}</span>
            </div>
            <div class="annonce-carte-date" title="{{ $ad->created_at }}">
                <span class="material-symbols-outlined">schedule</span>
                <span>{{ $ad->formatted_date }}</span>
            </div>
        </div>

        @if($mode === 'vendeur' && $isOwner)
            <div class="annonce-carte-actions">
                <a href="{{ route('annonces.edit', $ad->id) }}" class="annonce-action-button zoom-sm"
                   aria-label="{{ __('Modifier l\'annonce') }}" title="{{ __('Modifier l\'annonce') }}">
                    <span class="material-symbols-outlined">edit</span>
                </a>
                <form action="{{ route('annonces.destroy', $ad->id) }}" method="POST"
                      onsubmit="return confirm(@js(__('Êtes-vous sûr de vouloir supprimer cette annonce ?')));">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="annonce-action-button annonce-action-delete zoom-sm"
                            aria-label="{{ __('Supprimer l\'annonce') }}" title="{{ __('Supprimer l\'annonce') }}">
                        <span class="material-symbols-outlined">delete</span>
                    </button>
                </form>
            </div>
        @elseif($mode === 'public')
            <button type="button" class="annonce-add-cart zoom-sm"
                    data-ad-id="{{ $ad->id }}" data-ad-stock="{{ $stock }}"
                    onclick="event.preventDefault(); event.stopPropagation(); quickAddToCart(this)"
                    {{ $stock < 1 ? 'disabled' : '' }}>
                <span class="material-symbols-outlined">add_shopping_cart</span>
                <span>{{ $stock > 0 ? __('Ajouter au panier') : __('Rupture de stock') }}</span>
            </button>
        @endif
    </div>
</article>
