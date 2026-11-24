@extends('layouts.dashboard', ['activeSection' => 'panier'])

@section('title', __('Mon panier') . ' - Epsilon Marketplace')

@section('content')
<div class="space-y-6">
    <!-- En-tête de section -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm">
        <div>
            <div class="flex items-center gap-2.5">
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">{{ __('Mon panier') }}</h1>
                <span id="page-cart-count-pill" class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800">
                    {{ $totalQuantite }} {{ __('article(s)') }}
                </span>
            </div>
            <p class="text-xs text-slate-500 mt-1">
                {{ __('Ajustez vos quantités dans la limite du stock disponible indiqué par chaque vendeur.') }}
            </p>
        </div>
        <a href="{{ route('home') }}" class="inline-flex items-center justify-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs sm:text-sm px-4 py-2.5 rounded-xl shadow-sm transition-all">
            <span class="material-symbols-outlined text-[18px]">storefront</span>
            <span>{{ __('Continuer mes achats') }}</span>
        </a>
    </div>

    <!-- État vide (masqué si des articles existent) -->
    <div id="cart-empty-state" class="{{ $paniers->isEmpty() ? '' : 'hidden' }} bg-white rounded-2xl p-12 text-center border border-slate-200/80 shadow-sm max-w-lg mx-auto">
        <div class="w-16 h-16 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-4">
            <span class="material-symbols-outlined text-[32px]">shopping_cart</span>
        </div>
        <h2 class="text-lg font-bold text-slate-800 mb-1">{{ __('Votre panier est vide') }}</h2>
        <p class="text-xs text-slate-500 mb-5 leading-relaxed">
            {{ __('Parcourez les annonces du marketplace ou consultez vos favoris pour ajouter des articles à votre panier.') }}
        </p>
        <div class="flex flex-wrap items-center justify-center gap-3">
            <a href="{{ route('home') }}" class="bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm px-5 py-2.5 rounded-xl shadow-sm transition-all">
                {{ __('Explorer le marketplace') }}
            </a>
            <a href="{{ route('favoris.index') }}" class="border border-slate-200 hover:bg-slate-50 text-slate-700 font-bold text-sm px-5 py-2.5 rounded-xl transition-all">
                {{ __('Voir mes favoris') }}
            </a>
        </div>
    </div>

    @if($paniers->isNotEmpty())
    <div id="cart-content-wrapper" class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Liste des articles du panier -->
        <div class="lg:col-span-8 space-y-4" id="cart-items-list">
            @foreach($paniers as $item)
            @php
                $ad = $item->annonce;
                $photos = is_array($ad->photos) ? $ad->photos : (is_string($ad->photos) ? json_decode($ad->photos, true) ?? [] : []);
                $firstPhoto = count($photos) > 0
                    ? (str_starts_with($photos[0], 'http') ? $photos[0] : asset(ltrim($photos[0], '/')))
                    : asset('photo/default.png');
                $stockDispo = max(0, (int) $ad->stock);
                $ligneTotal = (int) $item->quantite * (int) $ad->prix;
                $atMaxStock = $item->quantite >= $stockDispo;
            @endphp

            <div id="cart-row-{{ $item->id }}"
                 data-item-id="{{ $item->id }}"
                 data-qty="{{ $item->quantite }}"
                 data-stock="{{ $stockDispo }}"
                 data-prix="{{ (int) $ad->prix }}"
                 class="bg-white rounded-2xl border border-slate-200/80 p-4 sm:p-5 shadow-sm hover:border-emerald-500/30 transition-all flex flex-col sm:flex-row gap-4">
                <!-- Miniature -->
                <div class="w-full sm:w-32 h-36 sm:h-32 rounded-xl bg-slate-100 overflow-hidden flex-shrink-0 border border-slate-100">
                    <img src="{{ $firstPhoto }}" alt="{{ $ad->titre }}" class="w-full h-full object-cover" loading="lazy">
                </div>

                <!-- Détails & Actions -->
                <div class="flex-1 flex flex-col justify-between gap-3 min-w-0">
                    <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-2">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-1.5 mb-1">
                                <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-md">
                                    {{ __($ad->categorie) }}
                                </span>
                                <span class="text-[11px] font-semibold text-slate-600 bg-slate-100 px-2 py-0.5 rounded-md">
                                    {{ __($ad->etat) }}
                                </span>
                                <span id="cart-stock-badge-{{ $item->id }}" class="text-[11px] font-bold px-2 py-0.5 rounded-md {{ $stockDispo > 0 ? ($atMaxStock ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-700') : 'bg-red-50 text-red-700' }}">
                                    {{ __('Stock disponible :') }} {{ $stockDispo }}
                                </span>
                            </div>
                            <h3 class="font-bold text-base text-slate-900 truncate" title="{{ $ad->titre }}">
                                {{ $ad->titre }}
                            </h3>
                            <div class="flex flex-wrap items-center gap-2 text-xs text-slate-500 mt-1">
                                <span class="inline-flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[14px] text-slate-400">location_on</span>
                                    {{ $ad->lieu }}
                                </span>
                                @if($ad->user)
                                <span class="text-slate-300">•</span>
                                <a href="{{ route('page_client', ['id' => $ad->user_id]) }}" class="font-semibold text-emerald-700 hover:underline">
                                    {{ __('Vendeur :') }} {{ $ad->user->prenom }} {{ $ad->user->nom }}
                                </a>
                                @endif
                            </div>
                        </div>

                        <!-- Prix unitaire -->
                        <div class="text-left sm:text-right flex-shrink-0">
                            <p class="text-[11px] font-medium text-slate-400 uppercase">{{ __('Prix unitaire') }}</p>
                            <p class="text-sm font-bold text-slate-800">{{ number_format($ad->prix, 0, ',', ' ') }} FCFA</p>
                        </div>
                    </div>

                    <!-- Bas de ligne : Contrôle quantité - / + , sous-total ligne & Suppression -->
                    <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-semibold text-slate-500 mr-1">{{ __('Quantité :') }}</span>
                            <div class="inline-flex items-center bg-slate-50 border border-slate-200 rounded-xl p-1">
                                <button type="button"
                                        id="btn-dec-{{ $item->id }}"
                                        onclick="updateCartItemQty({{ $item->id }}, 'decrement')"
                                        class="w-8 h-8 rounded-lg bg-white border border-slate-200/80 hover:bg-slate-100 text-slate-700 flex items-center justify-center transition-colors cursor-pointer {{ $item->quantite <= 1 ? 'opacity-50' : '' }}"
                                        title="{{ __('Diminuer la quantité') }}">
                                    <span class="material-symbols-outlined text-[18px]">remove</span>
                                </button>
                                <span id="cart-qty-{{ $item->id }}" class="w-10 text-center text-sm font-extrabold text-slate-900">
                                    {{ $item->quantite }}
                                </span>
                                <button type="button"
                                        id="btn-inc-{{ $item->id }}"
                                        onclick="updateCartItemQty({{ $item->id }}, 'increment')"
                                        class="w-8 h-8 rounded-lg bg-white border border-slate-200/80 hover:bg-emerald-50 hover:text-emerald-700 text-slate-700 flex items-center justify-center transition-colors cursor-pointer {{ $atMaxStock ? 'opacity-60 text-amber-600 border-amber-200 bg-amber-50/40' : '' }}"
                                        title="{{ __('Augmenter la quantité') }} (max {{ $stockDispo }})">
                                    <span class="material-symbols-outlined text-[18px]">add</span>
                                </button>
                            </div>
                        </div>

                        <div class="flex items-center gap-4 ml-auto">
                            <div class="text-right">
                                <span class="text-[11px] text-slate-400 block">{{ __('Sous-total') }}</span>
                                <span id="cart-line-total-{{ $item->id }}" class="text-base sm:text-lg font-extrabold text-emerald-700">
                                    {{ number_format($ligneTotal, 0, ',', ' ') }} FCFA
                                </span>
                            </div>

                            <button type="button"
                                    onclick="deleteCartItem({{ $item->id }})"
                                    class="p-2 rounded-xl text-red-500 hover:text-red-700 hover:bg-red-50 transition-colors cursor-pointer"
                                    title="{{ __('Supprimer cet article du panier') }}">
                                <span class="material-symbols-outlined text-[20px]">delete</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
            @endforeach
        </div>

        <!-- Récapitulatif Panier -->
        <div class="lg:col-span-4 bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 shadow-sm sticky top-24 space-y-5">
            <h2 class="text-lg font-extrabold text-slate-900 border-b border-slate-100 pb-3">
                {{ __('Récapitulatif du panier') }}
            </h2>

            <div class="space-y-3 text-sm">
                <div class="flex items-center justify-between text-slate-600">
                    <span>{{ __('Articles sélectionnés') }}</span>
                    <span id="summary-total-qty" class="font-bold text-slate-900">{{ $totalQuantite }}</span>
                </div>
                <div class="flex items-center justify-between pt-3 border-t border-slate-100">
                    <span class="font-bold text-slate-900">{{ __('Total estimé') }}</span>
                    <div class="text-right">
                        <span id="summary-subtotal" class="text-2xl font-black text-emerald-700">{{ number_format($sousTotal, 0, ',', ' ') }}</span>
                        <span class="text-xs font-bold text-slate-500">FCFA</span>
                    </div>
                </div>
            </div>

            <div class="space-y-2.5 pt-2">
                <form action="{{ route('checkout.stripe') }}" method="POST" id="form-checkout-stripe" onsubmit="const b = document.getElementById('btn-pay-stripe'); if(b){ b.disabled = true; }">
                    @csrf
                    <input type="hidden" name="checkout_token" value="{{ bin2hex(random_bytes(12)) }}">
                    <button type="submit" id="btn-pay-stripe" class="btn-primary w-full py-3.5 px-4 rounded-xl bg-[#047857] hover:bg-[#059669] text-white font-semibold text-sm shadow-lg transition-all flex items-center justify-center gap-2 cursor-pointer" style="box-shadow: 0 4px 16px rgba(16, 185, 129, 0.30);">
                        <span class="material-symbols-outlined text-[20px]">credit_card</span>
                        <span>{{ __('Payer par carte (Stripe)') }}</span>
                    </button>
                </form>

                <div class="flex items-center justify-center gap-2 text-[11px] font-semibold text-slate-600 dark:text-slate-300">
                    <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800/80 border border-slate-200 dark:border-white/10">VISA</span>
                    <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800/80 border border-slate-200 dark:border-white/10">Mastercard</span>
                    <span class="px-2 py-0.5 rounded-md bg-emerald-50 dark:bg-emerald-500/15 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-500/30">Stripe Escrow</span>
                </div>

                <div class="p-3 rounded-xl bg-emerald-50/80 dark:bg-emerald-500/10 border border-emerald-200/80 dark:border-emerald-500/25 text-[11px] text-emerald-900 dark:text-emerald-200 leading-relaxed flex items-start gap-2">
                    <span class="material-symbols-outlined text-[16px] text-emerald-600 dark:text-emerald-400 flex-shrink-0 mt-0.5">lock</span>
                    <span>{{ __('Paiement par carte bancaire protégé sous séquestre : le vendeur n\'est payé qu\'après validation de votre code ou QR Code à la livraison.') }}</span>
                </div>

                <a href="{{ route('commandes.index') }}" class="w-full py-2.5 px-4 rounded-xl border border-slate-200 text-slate-700 hover:bg-slate-50 font-bold text-xs transition-all flex items-center justify-center gap-1.5">
                    <span class="material-symbols-outlined text-[17px]">receipt_long</span>
                    <span>{{ __('Voir mes commandes & codes QR') }}</span>
                </a>

                <a href="{{ route('home') }}" class="w-full py-2.5 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-800 font-bold text-xs transition-all flex items-center justify-center gap-2">
                    <span class="material-symbols-outlined text-[18px]">explore</span>
                    <span>{{ __('Poursuivre mes achats') }}</span>
                </a>
                <button type="button" onclick="clearWholeCart()" class="w-full py-2.5 px-4 rounded-xl border border-red-200 text-red-600 hover:bg-red-50 font-bold text-xs transition-colors flex items-center justify-center gap-1.5 cursor-pointer">
                    <span class="material-symbols-outlined text-[17px]">delete_sweep</span>
                    <span>{{ __('Vider le panier') }}</span>
                </button>
            </div>
        </div>
    </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const formatFcfa = (num) => new Intl.NumberFormat('fr-FR').format(num);
    const i18nCart = {
        articleUnit: @js(__('article(s)')),
        maxStockTitle: @js(__('Stock maximum atteint')),
        maxStockMsg: @js(__('Quantité maximale disponible atteinte pour cet article')),
        minQtyTitle: @js(__('Quantité minimale')),
        minQtyMsg: @js(__('La quantité minimale est 1. Utilisez l\'icône corbeille pour supprimer cet article.')),
        actionImpossible: @js(__('Action impossible')),
        networkError: @js(__('Erreur réseau')),
        updateQtyError: @js(__('Impossible de mettre à jour la quantité.')),
        removedTitle: @js(__('Article retiré')),
        deleteError: @js(__('Impossible de supprimer cet article.')),
        confirmClear: @js(__('Voulez-vous vraiment vider tout votre panier ?')),
        clearedTitle: @js(__('Panier vidé')),
        clearError: @js(__('Impossible de vider le panier.')),
        errorTitle: @js(__('Erreur'))
    };

    function syncCartSummaryDom(totalQty, subtotal) {
        const summaryQty = document.getElementById('summary-total-qty');
        const summarySubtotal = document.getElementById('summary-subtotal');
        const pagePill = document.getElementById('page-cart-count-pill');

        if (summaryQty) summaryQty.textContent = totalQty;
        if (summarySubtotal) summarySubtotal.textContent = formatFcfa(subtotal);
        if (pagePill) pagePill.textContent = `${totalQty} ${i18nCart.articleUnit}`;
    }

    async function updateCartItemQty(itemId, action) {
        const row = document.getElementById(`cart-row-${itemId}`);
        if (!row) return;

        const currentQty = parseInt(row.dataset.qty || '1', 10);
        const stockMax = parseInt(row.dataset.stock || '1', 10);

        if (action === 'increment' && currentQty >= stockMax) {
            showToast('error', i18nCart.maxStockTitle, `${i18nCart.maxStockMsg} (${stockMax}).`);
            return;
        }
        if (action === 'decrement' && currentQty <= 1) {
            showToast('info', i18nCart.minQtyTitle, i18nCart.minQtyMsg);
            return;
        }

        try {
            const response = await fetch(`{{ url('/panier') }}/${itemId}`, {
                method: 'PATCH',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ action }),
            });

            const data = await response.json();
            if (!response.ok) {
                showToast('error', i18nCart.actionImpossible, data.message || i18nCart.maxStockTitle);
                return;
            }

            row.dataset.qty = data.quantite;
            const qtyEl = document.getElementById(`cart-qty-${itemId}`);
            const lineTotalEl = document.getElementById(`cart-line-total-${itemId}`);
            const decBtn = document.getElementById(`btn-dec-${itemId}`);
            const incBtn = document.getElementById(`btn-inc-${itemId}`);
            const stockBadge = document.getElementById(`cart-stock-badge-${itemId}`);

            if (qtyEl) qtyEl.textContent = data.quantite;
            if (lineTotalEl) lineTotalEl.textContent = `${formatFcfa(data.ligne_total)} FCFA`;

            if (decBtn) {
                decBtn.classList.toggle('opacity-50', data.quantite <= 1);
            }
            if (incBtn) {
                const atMax = data.quantite >= data.stock_disponible;
                incBtn.className = `w-8 h-8 rounded-lg bg-white border border-slate-200/80 hover:bg-emerald-50 hover:text-emerald-700 text-slate-700 flex items-center justify-center transition-colors cursor-pointer ${atMax ? 'opacity-60 text-amber-600 border-amber-200 bg-amber-50/40' : ''}`;
            }
            if (stockBadge) {
                const atMax = data.quantite >= data.stock_disponible;
                stockBadge.className = `text-[11px] font-bold px-2 py-0.5 rounded-md ${atMax ? 'bg-amber-50 text-amber-700' : 'bg-slate-100 text-slate-700'}`;
            }

            syncCartSummaryDom(data.sidebar_total_count, data.sous_total);
            updateHeaderAndSidebarCounts('cart', data.header_unread_count, data.sidebar_total_count);
        } catch (err) {
            console.error(err);
            showToast('error', i18nCart.networkError, i18nCart.updateQtyError);
        }
    }

    async function deleteCartItem(itemId) {
        try {
            const response = await fetch(`{{ url('/panier') }}/${itemId}`, {
                method: 'DELETE',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
            });

            const data = await response.json();
            if (!response.ok) {
                showToast('error', i18nCart.errorTitle, data.message || i18nCart.deleteError);
                return;
            }

            const row = document.getElementById(`cart-row-${itemId}`);
            if (row) row.remove();

            syncCartSummaryDom(data.sidebar_total_count, data.sous_total);
            updateHeaderAndSidebarCounts('cart', data.header_unread_count, data.sidebar_total_count);
            showToast('success', i18nCart.removedTitle, data.message);

            const remaining = document.querySelectorAll('#cart-items-list > div[id^="cart-row-"]').length;
            if (remaining === 0) {
                const wrapper = document.getElementById('cart-content-wrapper');
                const empty = document.getElementById('cart-empty-state');
                if (wrapper) wrapper.classList.add('hidden');
                if (empty) empty.classList.remove('hidden');
            }
        } catch (err) {
            console.error(err);
            showToast('error', i18nCart.networkError, i18nCart.deleteError);
        }
    }

    async function clearWholeCart() {
        if (!confirm(i18nCart.confirmClear)) return;

        try {
            const response = await fetch(`{{ route('panier.clear') }}`, {
                method: 'DELETE',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
            });

            const data = await response.json();
            if (!response.ok) {
                showToast('error', i18nCart.errorTitle, data.message || i18nCart.clearError);
                return;
            }

            const wrapper = document.getElementById('cart-content-wrapper');
            const empty = document.getElementById('cart-empty-state');
            if (wrapper) wrapper.classList.add('hidden');
            if (empty) empty.classList.remove('hidden');

            syncCartSummaryDom(0, 0);
            updateHeaderAndSidebarCounts('cart', 0, 0);
            showToast('success', i18nCart.clearedTitle, data.message);
        } catch (err) {
            console.error(err);
            showToast('error', i18nCart.networkError, i18nCart.clearError);
        }
    }
</script>
@endpush
