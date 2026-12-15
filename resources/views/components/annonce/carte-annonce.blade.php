@props(['annonce', 'mode' => 'public'])

@php
    $ad = $annonce;
    $photos = is_array($ad->photos) ? $ad->photos : (is_string($ad->photos) ? json_decode($ad->photos, true) ?? [] : []);
    $photoUrls = array_values(array_map(fn ($photo) => $ad->photoUrl($photo), $photos));
    $coverUrl = $photoUrls[0] ?? asset('photo/default.png');
    $nbPhotos = count($photoUrls);
    $stock = max(0, (int) ($ad->stock ?? 1));
    $isOwner = auth()->check() && (int) auth()->id() === (int) $ad->user_id;
    $isFav = in_array((int) $ad->id, $userFavoriIds ?? [], true);
    $auteur = data_get($ad, 'user.prenom') ?: data_get($ad, 'user.name', '');
    $auteurPrenom = (string) \Illuminate\Support\Str::of((string) $auteur)->before(' ')->trim();
@endphp

@once
<style>
.ac{--ac-bg:#fff;--ac-text:#0A1128;--ac-sub:#475569;--ac-line:#e2e8f0;--ac-green:#006c4a;--ac-soft:#e6f8ef;
    background:var(--ac-bg);color:var(--ac-text);border:1px solid var(--ac-line);border-radius:20px;
    position:relative;font-family:'Plus Jakarta Sans',system-ui,-apple-system,sans-serif;
    overflow:hidden;display:flex;flex-direction:column;height:100%;box-shadow:0 2px 8px rgb(10 17 40/.06)}
.dark .ac{--ac-bg:#0F2952;--ac-text:#fff;--ac-sub:#cbd5e1;--ac-line:rgb(255 255 255/.14);--ac-green:#34d399;--ac-soft:rgb(16 185 129/.15)}
.ac-preview-trigger{position:absolute;inset:0;z-index:1;width:100%;height:100%;padding:0;border:0;border-radius:20px;background:transparent;cursor:pointer}
.ac-preview-trigger:focus-visible{outline:3px solid var(--ac-green);outline-offset:-3px}

/* Photo + badges */
.ac-photo{position:relative;width:100%;aspect-ratio:3/2;flex-shrink:0;overflow:hidden;border-radius:16px;background:#e2e8f0}
.ac-photo-link{display:block;width:100%;height:100%}
.ac-photo img{width:100%;height:100%;object-fit:cover;display:block}
.ac-badges{position:absolute;top:.75rem;left:.75rem;right:3.5rem;display:flex;flex-wrap:wrap;gap:.375rem;pointer-events:none;z-index:2}
.ac-badge{font-size:.75rem;font-weight:600;line-height:1.2;padding:.25rem .65rem;border-radius:999px}
.ac-badge--cat{background:#0b7a57;color:#fff}
.ac-badge--etat{background:#fff;color:#0A1128}
.ac-badge--stock{background:var(--ac-soft);color:var(--ac-green);border:1px solid color-mix(in srgb,var(--ac-green) 35%,transparent);font-family:'JetBrains Mono',ui-monospace,monospace}
.ac-fav{position:absolute;top:.75rem;right:.75rem;z-index:3;width:2.75rem;height:2.75rem;display:inline-flex;align-items:center;justify-content:center;
    border:0;border-radius:999px;cursor:pointer;background:rgb(255 255 255/.92);color:#0A1128;box-shadow:0 2px 6px rgb(10 17 40/.14)}
.ac-fav.active{color:#dc2626}
.ac-fav.active svg path{fill:currentColor}
.dark .ac-fav{background:rgb(15 41 82/.9);color:#fff}
.dark .ac-fav.active{color:#dc2626}
.ac-photos{position:absolute;right:.75rem;bottom:.75rem;z-index:3;display:inline-flex;align-items:center;gap:.4rem;
    min-height:2.75rem;padding:.4rem .8rem;border:0;border-radius:12px;cursor:pointer;
    background:rgb(10 17 40/.85);color:#fff;font-size:.75rem;font-weight:600}

/* Corps */
.ac-body{display:flex;flex-direction:column;gap:.5rem;flex:1;padding:1rem 1.1rem 1.1rem}
.ac-top-meta{display:flex;align-items:center;justify-content:space-between;gap:.5rem;flex-wrap:wrap}
.ac-title{margin:0;font-size:1rem;font-weight:700;line-height:1.35}
.ac-price{margin:0;font-size:1.25rem;font-weight:700;color:var(--ac-green);font-family:'JetBrains Mono',ui-monospace,monospace}
.ac-price small{font-size:.75rem;font-weight:600;color:var(--ac-sub)}
.ac-desc{margin:0;font-size:.8125rem;color:var(--ac-sub);display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}

/* Bouton panier (au-dessus de lieu + auteur + date) */
.ac-cart{margin-top:auto;position:relative;z-index:2;display:flex;justify-content:center;align-items:center;gap:.5rem;width:100%;min-height:2.75rem;
    border-radius:14px;cursor:pointer;font-size:.875rem;font-weight:700;color:var(--ac-green);
    background:var(--ac-soft);border:1px solid color-mix(in srgb,var(--ac-green) 35%,transparent)}

/* Lieu + auteur + date (en bas de carte) */
.ac-meta{padding-top:.75rem;border-top:1px solid var(--ac-line);
    display:grid;grid-template-columns:minmax(0,1fr) auto minmax(0,1fr);align-items:center;gap:.4rem;
    font-size:.75rem;color:var(--ac-sub)}
.ac-meta span{display:inline-flex;align-items:center;gap:.3rem;min-width:0}
.ac-meta .ac-lieu{justify-self:start;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:100%}
.ac-meta .ac-auteur{justify-self:center;white-space:nowrap;font-weight:600;color:var(--ac-green);padding:0 .25rem}
.ac-meta .ac-auteur::before{content:"•";margin-right:.3rem;color:var(--ac-sub);font-weight:400}
.ac-meta .ac-date{justify-self:end;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:100%}
.ac svg{width:1.15em;height:1.15em;flex:none;stroke:currentColor;fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}

/* Mode vendeur */
.ac-actions{margin-top:auto;position:relative;z-index:2;display:flex;justify-content:flex-end;gap:.5rem}
.ac[data-mode="vendeur"]{cursor:default}
.ac-icon{width:2.75rem;height:2.75rem;display:inline-flex;align-items:center;justify-content:center;
    border-radius:12px;border:1px solid var(--ac-line);background:transparent;color:var(--ac-green);cursor:pointer}
.ac-icon--danger{color:#dc2626}
.ac-icon svg{width:1.1rem;height:1.1rem}

/* Grille (optionnelle) */
.ac-grid{display:grid;gap:1rem;grid-template-columns:repeat(auto-fill,minmax(250px,1fr))}
</style>
@endonce

<article class="ac" data-mode="{{ $mode }}" data-annonce-id="{{ $ad->id }}" data-image="{{ $coverUrl }}">
    @if($mode !== 'vendeur')
        <button type="button" class="ac-preview-trigger" data-apercu-trigger
                @guest data-invite-signaler="{{ route('annonces.connexion-requise', [$ad, 'signaler']) }}" @endguest
                aria-label="{{ __('Ouvrir l\'aperçu de :annonce', ['annonce' => $ad->titre]) }}"
                aria-haspopup="dialog" aria-controls="epsilon-apercu-{{ $ad->id }}"></button>
    @endif
    <div class="ac-photo">
        <div class="ac-photo-link">
            <img src="{{ $coverUrl }}" alt="{{ $ad->titre }}" loading="lazy">
        </div>

        <div class="ac-badges">
            <span class="ac-badge ac-badge--cat">{{ \App\Support\Categories::libelle($ad->categorie) }}</span>
            <span class="ac-badge ac-badge--etat">{{ __($ad->etat) }}</span>
        </div>

        @if($mode !== 'vendeur')
        @guest
            <a href="{{ route('annonces.connexion-requise', [$ad, 'favori']) }}"
               class="ac-fav fav-btn {{ $isFav ? 'active text-red-500' : 'text-slate-500' }}"
               data-favori-invite data-ad-id="{{ $ad->id }}"
               aria-label="{{ __('Se connecter pour ajouter aux favoris') }}"
               title="{{ __('Se connecter pour ajouter aux favoris') }}"
               onclick="event.stopPropagation();">
                <svg viewBox="0 0 24 24"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.6l-1-1a5.5 5.5 0 0 0-7.8 7.8l1 1L12 21l7.8-7.6 1-1a5.5 5.5 0 0 0 0-7.8Z"/></svg>
            </a>
        @else
            <button type="button" class="ac-fav fav-btn {{ $isFav ? 'active text-red-500' : 'text-slate-500' }}"
                    data-favori data-ad-id="{{ $ad->id }}"
                    data-url="{{ route('favoris.toggle') }}"
                    data-connexion="{{ route('annonces.connexion-requise', [$ad, 'favori']) }}"
                    aria-pressed="{{ $isFav ? 'true' : 'false' }}"
                    aria-label="{{ $isFav ? __('Retirer des favoris') : __('Ajouter aux favoris') }}"
                    title="{{ $isFav ? __('Retirer des favoris') : __('Ajouter aux favoris') }}"
                    onclick="event.stopPropagation();">
                <svg viewBox="0 0 24 24"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.6l-1-1a5.5 5.5 0 0 0-7.8 7.8l1 1L12 21l7.8-7.6 1-1a5.5 5.5 0 0 0 0-7.8Z"/></svg>
            </button>
        @endguest
        @endif

        @if($nbPhotos >= 2)
            <button type="button" class="ac-photos" data-galerie-badge
                    data-annonce-id="{{ $ad->id }}" data-titre="{{ $ad->titre }}"
                    data-photos="{{ json_encode($photoUrls) }}"
                    aria-label="{{ trans_choice('Photos (:count)', $nbPhotos, ['count' => $nbPhotos]) }}"
                    onclick="event.stopPropagation(); openGalleryFromElement(this)">
                <svg viewBox="0 0 24 24"><rect x="3" y="3" width="14" height="14" rx="2"/><path d="M21 7v12a2 2 0 0 1-2 2H7"/></svg>
                {{ __('Photos') }} ({{ $nbPhotos }})
            </button>
        @endif
    </div>

    <div class="ac-body">
        <div class="ac-top-meta">
            <span class="ac-badge ac-badge--stock">{{ __('Stock') }} : {{ $stock }}</span>
            <x-avis.etoiles :moyenne="$ad->avis_moyenne" :nombre="$ad->avis_count" />
        </div>

        <h3 class="ac-title">{{ $ad->titre }}</h3>
        <p class="ac-price">{{ number_format($ad->prix, 0, ',', ' ') }} <small>FCFA</small></p>
        <p class="ac-desc">{{ $ad->description }}</p>

        @if($mode === 'vendeur' && $isOwner)
            <div class="ac-actions" onclick="event.stopPropagation()">
                <a class="ac-icon" href="{{ route('annonces.edit', $ad->id) }}" aria-label="{{ __('Modifier') }}">
                    <svg viewBox="0 0 24 24"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                </a>
                <form method="POST" action="{{ route('annonces.destroy', $ad->id) }}"
                      onsubmit="return confirm(@js(__('Supprimer cette annonce ?')))">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="ac-icon ac-icon--danger" aria-label="{{ __('Supprimer') }}">
                        <svg viewBox="0 0 24 24"><path d="M3 6h18"/><path d="M8 6V4h8v2"/><path d="M19 6l-1 14H6L5 6"/></svg>
                    </button>
                </form>
            </div>
        @elseif($mode === 'public')
            <button type="button" class="ac-cart" data-ad-id="{{ $ad->id }}" data-ad-titre="{{ $ad->titre }}"
                    data-ad-stock="{{ $stock }}"
                    onclick="event.preventDefault(); event.stopPropagation(); quickAddToCart(this)"
                    {{ $stock < 1 ? 'disabled' : '' }}>
                <svg viewBox="0 0 24 24"><circle cx="8" cy="21" r="1"/><circle cx="19" cy="21" r="1"/><path d="M2 2h2l2.7 12.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L22 7H5"/><path d="M12 8v4M10 10h4"/></svg>
                {{ $stock > 0 ? __('Ajouter au panier') : __('Rupture de stock') }}
            </button>
        @endif

        <div class="ac-meta">
            <span class="ac-lieu" title="{{ $ad->lieu }}">
                <svg viewBox="0 0 24 24"><path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                {{ $ad->lieu }}
            </span>
            @if($auteurPrenom !== '')
                <span class="ac-auteur" title="{{ $auteurPrenom }}">{{ $auteurPrenom }}</span>
            @endif
            <span class="ac-date">
                <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                {{ ucfirst($ad->created_at->diffForHumans()) }}
            </span>
        </div>
    </div>
    <x-annonce-apercu-div :annonce="$ad" />
</article>

@once
<script>
document.addEventListener('click', function (e) {
    if (e.target instanceof Element && e.target.closest('[data-favori], [data-favori-invite]')) return;
    var carte = e.target.closest('[data-mode="vendeur"]');
    if (carte && !e.target.closest('[data-galerie-badge]')) { return; }
    if (e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;
    if (!(e.target instanceof Element)) return;
    const trigger = e.target.closest('[data-apercu-trigger]');
    if (trigger) {
        const card = trigger.closest('article.ac[data-annonce-id]');
        const apercu = card && document.getElementById(`epsilon-apercu-${card.dataset.annonceId}`);
        if (apercu) {
            apercuOuvrir(apercu, trigger);
            apercuImage(apercu.querySelector('[data-apercu-img]'), card.dataset.image);
        }
        return;
    }
    if (e.target.closest('a, button, input, select, textarea, label, form, .ac-actions, [data-epsilon-apercu]')) return;
    const card = e.target.closest('article.ac[data-annonce-id]');
    if (!card) return;
    const apercu = document.getElementById(`epsilon-apercu-${card.dataset.annonceId}`);
    if (apercu) {
        apercuOuvrir(apercu, card);
        apercuImage(apercu.querySelector('[data-apercu-img]'), card.dataset.image);
    }
});
</script>
@endonce
