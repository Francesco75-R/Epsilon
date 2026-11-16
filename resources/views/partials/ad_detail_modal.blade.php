<!-- ================================================================= -->
<!-- MODALE FICHE DÉTAIL ANNONCE PUBLIQUE & AJOUT AU PANIER            -->
<!-- ================================================================= -->
<div id="add-to-cart-modal" class="fixed inset-0 z-[110] bg-black/60 backdrop-blur-sm flex items-center justify-center p-4 hidden" style="display: none;" onclick="closeAddToCartModal(event)">
    <div class="bg-white rounded-3xl shadow-2xl border border-slate-100 max-w-lg w-full max-h-[92vh] overflow-y-auto animate-[fadeIn_0.2s_ease-out] transform transition-all" onclick="event.stopPropagation()">
        <!-- En-tête modale -->
        <div class="p-5 sm:p-6 bg-gradient-to-r from-slate-900 to-slate-800 text-white flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <div class="w-10 h-10 rounded-xl bg-secondary/20 flex items-center justify-center text-secondary-fixed">
                    <span class="material-symbols-outlined text-[22px]">shopping_bag</span>
                </div>
                <div>
                    <h3 class="font-bold text-base sm:text-lg text-white">{{ __('Détails de l\'annonce') }}</h3>
                    <p class="text-xs text-slate-300">{{ __('Consultez l\'article ou ajoutez-le à votre panier') }}</p>
                </div>
            </div>
            <button type="button" onclick="closeAddToCartModal()" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center transition-colors cursor-pointer" title="{{ __('Fermer') }}">
                <span class="material-symbols-outlined text-[20px]">close</span>
            </button>
        </div>

        <!-- Corps modale -->
        <div class="p-5 sm:p-6 space-y-4">
            <!-- Détail produit sélectionné -->
            <div class="flex gap-4 items-center bg-slate-50 p-3.5 rounded-2xl border border-slate-100">
                <img id="cart-modal-photo" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" alt="{{ __('Produit') }}" class="w-20 h-20 sm:w-24 sm:h-24 rounded-xl object-cover border border-slate-200/80 flex-shrink-0">
                <div class="flex-1 min-w-0">
                    <div class="flex flex-wrap items-center gap-1.5 mb-1">
                        <span id="cart-modal-category" class="text-[11px] font-bold text-secondary uppercase tracking-wider truncate">{{ __('Catégorie') }}</span>
                        <span class="text-slate-300">•</span>
                        <span id="cart-modal-etat" class="text-[11px] font-semibold text-slate-600 bg-white px-2 py-0.5 rounded border border-slate-200">{{ __('Neuf') }}</span>
                    </div>
                    <h4 id="cart-modal-title" class="font-bold text-slate-900 text-sm sm:text-base line-clamp-2">{{ __('Titre de l\'annonce') }}</h4>
                    <div class="flex items-center gap-1.5 mt-1 text-xs text-slate-500">
                        <span class="material-symbols-outlined text-[15px] text-slate-400">location_on</span>
                        <span id="cart-modal-location" class="truncate">{{ __('Lieu') }}</span>
                    </div>
                    <div class="mt-1.5 inline-flex items-center gap-1 text-[11px] font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-md">
                        <span class="material-symbols-outlined text-[13px]">inventory_2</span>
                        <span>{{ __('Stock disponible :') }} <span id="cart-modal-stock">1</span></span>
                    </div>
                </div>
            </div>

            <!-- Description détaillée -->
            <div class="bg-slate-50/70 p-3.5 rounded-2xl border border-slate-100">
                <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 block mb-1">{{ __('Description') }}</span>
                <p id="cart-modal-description" class="text-xs sm:text-sm text-slate-700 leading-relaxed max-h-28 overflow-y-auto whitespace-pre-line"></p>
            </div>

            <!-- Prix unitaire -->
            <div class="flex items-baseline justify-between bg-emerald-50/50 p-3.5 rounded-2xl border border-emerald-100">
                <span class="text-xs font-bold text-slate-600">{{ __('Prix unitaire') }}</span>
                <div class="text-right">
                    <span id="cart-modal-price" class="text-xl sm:text-2xl font-extrabold text-secondary">0</span>
                    <span class="text-xs font-bold text-emerald-800">FCFA</span>
                </div>
            </div>

            <!-- Sélecteur de quantité -->
            <div id="cart-modal-qty-wrapper">
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-600 mb-2">{{ __('Quantité souhaitée') }}</label>
                <div class="flex items-center justify-between bg-slate-50 border border-slate-200 rounded-2xl p-2">
                    <button type="button" onclick="changeCartQuantity(-1)" class="w-10 h-10 rounded-xl bg-white border border-slate-200 hover:border-slate-300 flex items-center justify-center text-slate-700 hover:bg-slate-100 transition-colors cursor-pointer font-bold text-lg">
                        -
                    </button>
                    <input id="cart-modal-qty" type="number" min="1" max="99" value="1" readonly class="w-16 text-center font-extrabold text-lg bg-transparent border-none outline-none text-slate-800">
                    <button type="button" onclick="changeCartQuantity(1)" class="w-10 h-10 rounded-xl bg-white border border-slate-200 hover:border-slate-300 flex items-center justify-center text-slate-700 hover:bg-slate-100 transition-colors cursor-pointer font-bold text-lg">
                        +
                    </button>
                </div>
            </div>

            <!-- Total calculé en direct -->
            <div class="flex items-center justify-between p-3.5 bg-slate-50 rounded-2xl border border-slate-200/80">
                <span class="text-xs sm:text-sm font-semibold text-slate-700">{{ __('Total estimé') }}</span>
                <div class="text-right">
                    <span id="cart-modal-total" class="text-lg sm:text-xl font-extrabold text-primary">0</span>
                    <span class="text-xs font-bold text-slate-600">FCFA</span>
                </div>
            </div>
        </div>

        <!-- Boutons d'action + Contacter le vendeur + Signaler cette annonce -->
        <div class="p-5 sm:p-6 bg-slate-50/80 border-t border-slate-100 space-y-2.5">
            <div class="flex items-center gap-3">
                <button type="button" onclick="closeAddToCartModal()" class="w-1/2 py-3 px-4 rounded-xl border border-slate-200 hover:bg-slate-100 text-slate-700 font-bold text-xs sm:text-sm transition-colors cursor-pointer">
                    {{ __('Annuler') }}
                </button>
                <button type="button" id="cart-modal-confirm-btn" onclick="confirmAddToCart()" class="w-1/2 py-3 px-4 rounded-xl bg-secondary hover:bg-on-secondary-container text-white font-bold text-xs sm:text-sm shadow-md hover:shadow-lg transition-all flex items-center justify-center gap-1.5 cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                    <span class="material-symbols-outlined text-[18px]">add_shopping_cart</span>
                    <span id="cart-modal-confirm-label">{{ __('Mettre au panier') }}</span>
                </button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                <a id="btn-contact-seller-modal"
                   href="#"
                   onclick="return handleContactSellerFromModal(event);"
                   class="w-full py-2.5 px-4 rounded-xl bg-primary hover:bg-slate-800 text-white font-bold text-xs flex items-center justify-center gap-1.5 transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-[17px] text-emerald-400">chat</span>
                    <span>{{ __('Contacter le vendeur') }}</span>
                </a>

                <button type="button"
                        id="btn-open-signalement-modal"
                        onclick="openSignalementFromDetail()"
                        class="w-full py-2.5 px-4 rounded-xl border border-red-200 bg-red-50/80 hover:bg-red-100 text-red-700 font-bold text-xs flex items-center justify-center gap-1.5 transition-colors cursor-pointer">
                    <span class="material-symbols-outlined text-[17px]">flag</span>
                    <span>{{ __('Signaler cette annonce') }}</span>
                </button>
            </div>

            <div class="text-center pt-1">
                <a id="cart-modal-detail-link" href="#" class="text-[11px] font-bold text-secondary hover:underline inline-flex items-center gap-1">
                    <span>{{ __('Ouvrir la fiche complète de l\'annonce') }}</span>
                    <span class="material-symbols-outlined text-[14px]">open_in_new</span>
                </a>
            </div>
        </div>
    </div>
</div>
