@props(['annonce'])

@php
    $apercuId = 'epsilon-apercu-' . $annonce->id;
    $prixUnitaire = (int) $annonce->prix;
    $stockMax = max(0, (int) $annonce->stock);
    $quantiteInitiale = $stockMax > 0 ? 1 : 0;
@endphp

<div id="{{ $apercuId }}"
     data-epsilon-apercu
     data-prix-unitaire="{{ $prixUnitaire }}"
     data-stock-max="{{ $stockMax }}"
     role="dialog"
     aria-modal="true"
     aria-labelledby="{{ $apercuId }}-titre"
     style="display:none;position:fixed;inset:0;z-index:999;align-items:center;justify-content:center;padding:1rem;background:rgb(10 17 40/.55);backdrop-filter:blur(4px);font-family:'Plus Jakarta Sans',system-ui,-apple-system,sans-serif;">
    @once
    <style>
        .ep-preview-box{--ep-bg:#fff;--ep-soft:#f8fafc;--ep-mint:#e6f8ef;--ep-green:#006c4a;--ep-navy:#0A1128;--ep-sub:#475569;--ep-line:#e2e8f0;
            background:var(--ep-bg);color:var(--ep-navy);border:1px solid var(--ep-line);border-radius:20px;padding:1rem;max-width:440px;width:100%;max-height:90vh;overflow-y:auto;box-shadow:0 16px 40px rgb(10 17 40/.22)}
        .dark .ep-preview-box{--ep-bg:#0F2952;--ep-soft:rgb(255 255 255/.06);--ep-mint:rgb(16 185 129/.15);--ep-green:#34d399;--ep-navy:#fff;--ep-sub:#cbd5e1;--ep-line:rgb(255 255 255/.14)}
        .apercu-head{position:sticky;top:0;z-index:2;display:flex;align-items:center;gap:.75rem;background:var(--ep-bg);padding-bottom:.7rem;margin-bottom:.7rem;border-bottom:1px solid var(--ep-line)}
        .ep-prev-brand{display:inline-flex;align-items:center;gap:.45rem;font-size:.75rem;font-weight:800;color:var(--ep-green);flex-shrink:0}
        .ep-prev-logo{width:1.65rem;height:1.65rem;border-radius:10px;background:#0A1128;color:#34d399;display:inline-flex;align-items:center;justify-content:center;font-weight:800;font-size:.8rem;font-family:'JetBrains Mono',monospace}
        .apercu-titre{flex:1;min-width:0;margin:0;text-align:right;font-size:1rem;font-weight:700;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
        .apercu-fermer{flex:none;width:2.75rem;height:2.75rem;display:inline-flex;align-items:center;justify-content:center;border-radius:999px;border:1px solid var(--ep-line);background:var(--ep-soft);color:var(--ep-navy);cursor:pointer}
        .apercu-fermer svg{width:1.25rem;height:1.25rem;stroke:currentColor;fill:none;stroke-width:2.2;stroke-linecap:round}
        .apercu-fermer:focus-visible{outline:2px solid var(--ep-green);outline-offset:2px}
        .ep-prev-card{display:flex;gap:.75rem;align-items:flex-start;background:var(--ep-soft);border:1px solid var(--ep-line);border-radius:16px;padding:.7rem;margin-bottom:.7rem}
        .apercu-img{width:5.5rem;height:5.5rem;flex:none;display:block;object-fit:cover;border-radius:12px;background:#e2e8f0}
        .apercu-img.is-fallback{object-fit:contain;padding:.5rem}
        .ep-prev-meta-top{display:flex;align-items:center;gap:.4rem;flex-wrap:wrap;font-size:.75rem;font-weight:700}
        .ep-prev-cat{color:var(--ep-green);text-transform:uppercase}
        .ep-prev-etat{padding:.12rem .5rem;border-radius:999px;border:1px solid var(--ep-line);background:var(--ep-bg);color:var(--ep-sub)}
        .ep-prev-lieu{font-size:.75rem;color:var(--ep-sub);margin-bottom:.35rem}
        .ep-prev-stock{display:inline-flex;align-items:center;gap:.35rem;background:var(--ep-mint);color:var(--ep-green);font-size:.75rem;font-weight:700;padding:.22rem .58rem;border-radius:10px;font-family:'JetBrains Mono',monospace}
        .ep-prev-box{background:var(--ep-soft);border:1px solid var(--ep-line);border-radius:16px;padding:.65rem .8rem;margin-bottom:.7rem;font-size:.8125rem;line-height:1.4}
        .ep-prev-box--price{background:var(--ep-mint);border-color:color-mix(in srgb,var(--ep-green) 30%,transparent);display:flex;align-items:center;justify-content:space-between}
        .ep-prev-qty-label{font-size:.75rem;font-weight:800;letter-spacing:.05em;text-transform:uppercase;color:var(--ep-sub);margin-bottom:.35rem}
        .ep-prev-qty-bar{display:flex;align-items:center;justify-content:space-between;background:var(--ep-bg);border:1px solid var(--ep-line);border-radius:14px;padding:.3rem .55rem}
        .ep-prev-qty-btn{width:2.75rem;height:2.75rem;border-radius:10px;border:1px solid var(--ep-line);background:var(--ep-soft);color:var(--ep-navy);font-weight:700;cursor:pointer}
        .ep-prev-total{display:flex;align-items:center;justify-content:space-between;background:var(--ep-soft);border:1px solid var(--ep-line);border-radius:16px;padding:.65rem .8rem;margin-bottom:.7rem;font-size:.8125rem}
        .ep-prev-num{font-family:'JetBrains Mono',monospace;font-weight:800;font-size:.95rem}
        .ep-prev-actions{display:grid;grid-template-columns:1fr 1fr;gap:.55rem;margin-bottom:.55rem}
        .ep-prev-btn{min-height:2.75rem;border-radius:14px;font-size:.8125rem;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;gap:.4rem;text-decoration:none}
        .ep-prev-btn--cancel{background:var(--ep-bg);color:var(--ep-navy);border:1px solid var(--ep-line)}
        .ep-prev-btn--submit{background:#006c4a;color:#fff;border:0}
        .ep-prev-detail-link{display:flex;align-items:center;justify-content:center;width:100%;min-height:2.75rem;margin-bottom:.55rem;border-radius:14px;border:1px solid var(--ep-line);background:var(--ep-soft);color:var(--ep-navy);font-size:.75rem;font-weight:700;text-decoration:none}
        .ep-prev-report{width:100%;min-height:2.75rem;border-radius:14px;border:1px solid rgb(239 68 68/.25);background:rgb(254 242 242);color:#dc2626;font-size:.75rem;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;gap:.4rem}
        .ep-prev-form{position:sticky;bottom:0;z-index:2;background:var(--ep-bg);padding-top:.5rem}
    </style>
    <script>
    const APERCU_FALLBACK = 'data:image/svg+xml;utf8,' + encodeURIComponent(
      '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 96 96"><rect width="96" height="96" fill="#e2e8f0"/>' +
      '<g fill="none" stroke="#94a3b8" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">' +
      '<rect x="26" y="30" width="44" height="36" rx="4"/><circle cx="40" cy="43" r="4"/>' +
      '<path d="M26 60l12-11 10 9 8-6 14 10"/></g></svg>'
    );

    function apercuImage(img, url) {
        if (!img) return;
        img.classList.remove('is-fallback');
        img.onerror = function () {
            img.onerror = null;
            img.src = APERCU_FALLBACK;
            img.classList.add('is-fallback');
        };
        if (!url) {
            img.onerror = null;
            img.src = APERCU_FALLBACK;
            img.classList.add('is-fallback');
            return;
        }
        img.src = url;
    }

    let apercuDeclencheur = null;

    function apercuOuvrir(overlay, declencheur) {
        apercuDeclencheur = declencheur || document.activeElement;
        overlay.style.display = 'flex';
        document.body.style.overflow = 'hidden';
        const btnFermer = overlay.querySelector('.apercu-fermer');
        if (btnFermer) btnFermer.focus();
    }

    function apercuFermer(overlay) {
        overlay.style.display = 'none';
        document.body.style.overflow = '';
        if (apercuDeclencheur && apercuDeclencheur.focus) apercuDeclencheur.focus();
    }

    document.addEventListener('click', function (e) {
        if (!(e.target instanceof Element)) return;
        var box = e.target.closest('[data-epsilon-apercu]');
        if (!box) return;

        if (e.target === box || e.target.closest('[data-fermer]')) {
            apercuFermer(box);
            return;
        }

        var unitPrice = parseInt(box.dataset.prixUnitaire || '0', 10);
        var maxStock = Math.max(0, parseInt(box.dataset.stockMax || '0', 10));
        var qtyEl = box.querySelector('[data-qty-val]');
        var inputEl = box.querySelector('[data-qty-input]');
        var totalEl = box.querySelector('[data-total-val]');
        if (!qtyEl || !inputEl || !totalEl) return;

        if (maxStock < 1) return;
        var qty = parseInt(qtyEl.textContent || '0', 10) || 0;
        if (e.target.closest('[data-qty-minus]')) {
            qty = Math.max(1, qty - 1);
        } else if (e.target.closest('[data-qty-plus]')) {
            qty = Math.min(maxStock, qty + 1);
        } else {
            return;
        }

        qtyEl.textContent = String(qty);
        inputEl.value = String(qty);
        var formatted = (qty * unitPrice).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ' ');
        totalEl.innerHTML = formatted + ' <small>FCFA</small>';
    });

    document.addEventListener('keydown', function (e) {
        const overlay = Array.from(document.querySelectorAll('[data-epsilon-apercu]'))
            .find((element) => element.style.display !== 'none');
        if (!overlay) return;
        if (e.key === 'Escape') {
            apercuFermer(overlay);
            return;
        }
        if (e.key !== 'Tab') return;
        const elements = Array.from(overlay.querySelectorAll('a[href],button:not([disabled]),input,select,textarea,[tabindex]:not([tabindex="-1"])'))
            .filter((element) => element.offsetParent !== null);
        if (!elements.length) return;
        const premier = elements[0];
        const dernier = elements[elements.length - 1];
        if (!elements.includes(document.activeElement)) {
            e.preventDefault();
            (e.shiftKey ? dernier : premier).focus();
            return;
        }
        if (e.shiftKey && document.activeElement === premier) {
            e.preventDefault();
            dernier.focus();
        } else if (!e.shiftKey && document.activeElement === dernier) {
            e.preventDefault();
            premier.focus();
        }
    });
    </script>
    @endonce

    <div class="ep-preview-box">
        <header class="apercu-head">
            <span class="ep-prev-brand">
                <span class="ep-prev-logo">E</span>
                <span>TogoTroc</span>
            </span>
            <h2 id="{{ $apercuId }}-titre" class="apercu-titre">{{ $annonce->titre }}</h2>
            <button type="button" class="apercu-fermer" data-fermer aria-label="{{ __('Fermer') }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6l12 12M18 6L6 18"/></svg>
            </button>
        </header>

        <div class="ep-prev-card">
            <img class="apercu-img" data-apercu-img alt="" width="88" height="88" decoding="async">
            <div>
                <div class="ep-prev-meta-top">
                    <span class="ep-prev-cat">{{ \App\Support\Categories::libelle($annonce->categorie->nom ?? $annonce->categorie) }}</span>
                    <span class="ep-prev-etat">{{ $annonce->etat }}</span>
                </div>
                <div class="ep-prev-lieu">{{ $annonce->lieu }}</div>
                <span class="ep-prev-stock">{{ __('Stock disponible') }} : {{ $annonce->stock }}</span>
            </div>
        </div>

        <div class="ep-prev-box">
            <div class="ep-prev-qty-label">{{ __('DESCRIPTION') }}</div>
            <div>{{ $annonce->description }}</div>
        </div>

        <div class="ep-prev-box--price ep-prev-box">
            <span>{{ __('Prix unitaire') }}</span>
            <strong class="ep-prev-num" style="color:var(--ep-green);">{{ number_format($prixUnitaire, 0, ',', ' ') }} <small>FCFA</small></strong>
        </div>

        <div class="ep-prev-box">
            <div class="ep-prev-qty-label">{{ __('QUANTITÉ SOUHAITÉE') }}</div>
            <div class="ep-prev-qty-bar">
                <button type="button" class="ep-prev-qty-btn" data-qty-minus aria-label="-" {{ $stockMax < 1 ? 'disabled' : '' }}>−</button>
                <span class="ep-prev-num" data-qty-val>{{ $quantiteInitiale }}</span>
                <button type="button" class="ep-prev-qty-btn" data-qty-plus aria-label="+" {{ $stockMax < 1 ? 'disabled' : '' }}>+</button>
            </div>
        </div>

        <div class="ep-prev-total">
            <span>{{ __('Total estimé') }}</span>
            <strong class="ep-prev-num" data-total-val>{{ number_format($prixUnitaire * $quantiteInitiale, 0, ',', ' ') }} <small>FCFA</small></strong>
        </div>

        <form class="ep-prev-form" method="POST" action="{{ route('panier.store') }}">
            @csrf
            <input type="hidden" name="annonce_id" value="{{ $annonce->id }}">
            <input type="hidden" name="quantite" value="{{ $quantiteInitiale }}" data-qty-input>
            <div class="ep-prev-actions">
                <button type="button" class="ep-prev-btn ep-prev-btn--cancel" data-close-apercu data-fermer>{{ __('Annuler') }}</button>
                <button type="submit" class="ep-prev-btn ep-prev-btn--submit" {{ $stockMax < 1 ? 'disabled' : '' }}>
                    {{ $stockMax > 0 ? __('Mettre au panier') : __('Rupture de stock') }}
                </button>
            </div>
        </form>

        <a href="{{ route('annonces.show', $annonce) }}" class="ep-prev-detail-link">{{ __('Plus de détails sur l\'article') }}</a>

        @guest
            <a href="{{ route('annonces.connexion-requise', [$annonce, 'signaler']) }}" class="ep-prev-report" data-signaler>{{ __('Signaler cette annonce') }}</a>
        @else
            <a href="{{ route('annonces.show', $annonce) }}#signaler" class="ep-prev-report" data-signaler>{{ __('Signaler cette annonce') }}</a>
        @endguest
    </div>
</div>
