@extends('layouts.dashboard', ['activeSection' => 'favoris'])

@section('title', __('Mes favoris') . ' - TogoTroc Marketplace')

@section('content')
<div class="space-y-6">
    <!-- En-tête de section -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm">
        <div>
            <div class="flex items-center gap-2.5">
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">{{ __('Mes favoris') }}</h1>
                <span id="page-fav-count-pill" class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">
                    {{ $favoris->count() }} {{ __('favori(s)') }}
                </span>
            </div>
            <p class="text-xs text-slate-500 mt-1">
                {{ __('Retrouvez vos annonces sauvegardées et ajoutez-les au panier en un clic.') }}
            </p>
        </div>
        <a href="{{ route('home') }}" class="inline-flex items-center justify-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs sm:text-sm px-4 py-2.5 rounded-xl shadow-sm transition-all">
            <span class="material-symbols-outlined text-[18px]">explore</span>
            <span>{{ __('Explorer le marketplace') }}</span>
        </a>
    </div>

    <!-- État vide -->
    <div id="favoris-empty-state" class="{{ $favoris->isEmpty() ? '' : 'hidden' }} bg-white rounded-2xl p-12 text-center border border-slate-200/80 shadow-sm max-w-lg mx-auto">
        <div class="w-16 h-16 rounded-full bg-rose-50 text-rose-500 flex items-center justify-center mx-auto mb-4">
            <span class="material-symbols-outlined text-[32px]">favorite</span>
        </div>
        <h2 class="text-lg font-bold text-slate-800 mb-1">{{ __('Aucun favori enregistré') }}</h2>
        <p class="text-xs text-slate-500 mb-5 leading-relaxed">
            {{ __('Cliquez sur le cœur d\'une annonce sur TogoTroc Marketplace pour la sauvegarder ici et la retrouver rapidement.') }}
        </p>
        <a href="{{ route('home') }}" class="inline-block bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm px-5 py-2.5 rounded-xl shadow-sm transition-all">
            {{ __('Découvrir les annonces') }}
        </a>
    </div>

    @if($favoris->isNotEmpty())
    <div id="favoris-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-5">
        @foreach($favoris as $fav)
            @if($fav->annonce)
                <x-annonce.carte-annonce :annonce="$fav->annonce" mode="public" />
            @endif
        @endforeach
    </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const i18nFav = {
        favUnit: @js(__('favori(s)')),
        outOfStock: @js(__('Rupture de stock')),
        noLongerAvail: @js(__('Cet article n\'est plus disponible.')),
        maxStockTitle: @js(__('Stock maximum atteint')),
        maxStockMsg: @js(__('Quantité maximale disponible atteinte pour cet article')),
        limitedStock: @js(__('Stock limité')),
        addCartError: @js(__('Impossible d\'ajouter cet article au panier.')),
        cartUpdated: @js(__('Panier mis à jour')),
        networkError: @js(__('Erreur réseau')),
        errorTitle: @js(__('Erreur')),
        removeFavError: @js(__('Impossible de retirer ce favori.')),
        deleteFavError: @js(__('Impossible de supprimer ce favori.')),
        favRemoved: @js(__('Favori retiré'))
    };

    async function addFavoriteToCart(annonceId, stockMax, btn) {
        if (stockMax < 1) {
            showToast('error', i18nFav.outOfStock, i18nFav.noLongerAvail);
            return;
        }

        const currentInCart = parseInt(btn?.dataset.inCart || '0', 10);
        if (currentInCart + 1 > stockMax) {
            showToast('error', i18nFav.maxStockTitle, `${i18nFav.maxStockMsg} (${stockMax}).`);
            return;
        }

        try {
            const response = await fetch(`{{ route('panier.store') }}`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    annonce_id: annonceId,
                    quantite: 1,
                }),
            });

            const data = await response.json();
            if (!response.ok) {
                showToast('error', i18nFav.limitedStock, data.message || i18nFav.addCartError);
                return;
            }

            if (btn) btn.dataset.inCart = data.item_quantite;
            updateHeaderAndSidebarCounts('cart', data.header_unread_count, data.sidebar_total_count);
            showToast('success', i18nFav.cartUpdated, data.message);
        } catch (err) {
            console.error(err);
            showToast('error', i18nFav.networkError, i18nFav.addCartError);
        }
    }

    async function removeFavori(favId) {
        try {
            const response = await fetch(`{{ url('/favoris') }}/${favId}`, {
                method: 'DELETE',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
            });

            const data = await response.json();
            if (!response.ok) {
                showToast('error', i18nFav.errorTitle, data.message || i18nFav.removeFavError);
                return;
            }

            const card = document.getElementById(`favori-card-${favId}`);
            if (card) card.remove();

            updateHeaderAndSidebarCounts('fav', data.header_unread_count, data.sidebar_total_count);

            const pagePill = document.getElementById('page-fav-count-pill');
            if (pagePill) pagePill.textContent = `${data.sidebar_total_count} ${i18nFav.favUnit}`;

            showToast('success', i18nFav.favRemoved, data.message);

            const remaining = document.querySelectorAll('#favoris-grid > div[id^="favori-card-"]').length;
            if (remaining === 0) {
                const grid = document.getElementById('favoris-grid');
                const empty = document.getElementById('favoris-empty-state');
                if (grid) grid.classList.add('hidden');
                if (empty) empty.classList.remove('hidden');
            }
        } catch (err) {
            console.error(err);
            showToast('error', i18nFav.networkError, i18nFav.deleteFavError);
        }
    }
</script>
@endpush
