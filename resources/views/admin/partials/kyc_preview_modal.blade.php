<!-- MODALE : PRÉVISUALISATION DOSSIER KYC (SELFIE & CARTE D'IDENTITÉ) -->
<div id="kyc-preview-modal"
     class="fixed inset-0 z-[100] bg-slate-950/80 backdrop-blur-sm hidden items-center justify-center p-4"
     style="display: none;"
     onclick="if (event.target === this) closeKycModal()">
    <div class="admin-glass-modal rounded-[24px] max-w-3xl w-full p-6 shadow-2xl space-y-5 max-h-[92vh] overflow-y-auto">
        <div class="flex items-center justify-between pb-3 border-b admin-border-divider">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center">
                    <span class="material-symbols-outlined text-[22px]">verified_user</span>
                </div>
                <div>
                    <h3 id="kyc-modal-name" class="text-base font-extrabold admin-text-main">{{ __('Examen dossier KYC') }}</h3>
                    <p id="kyc-modal-meta" class="text-xs admin-text-muted">{{ __('Détails du demandeur') }}</p>
                </div>
            </div>
            <button type="button" onclick="closeKycModal()" class="p-1.5 rounded-xl admin-glass-subtle admin-text-muted hover:admin-text-main cursor-pointer" aria-label="{{ __('Fermer') }}">
                <span class="material-symbols-outlined text-[20px]">close</span>
            </button>
        </div>

        <!-- Pièces justificatives côte à côte -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="p-3.5 rounded-2xl admin-glass-subtle space-y-2">
                <div class="flex items-center justify-between text-xs font-bold admin-text-sub">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[16px] text-emerald-400">face</span>
                        {{ __('Selfie de vérification') }}
                    </span>
                    <a id="kyc-modal-selfie-link" href="#" target="_blank" class="text-emerald-400 hover:underline text-[11px]">{{ __('Ouvrir ↗') }}</a>
                </div>
                <div class="h-56 rounded-xl overflow-hidden bg-slate-950/60 flex items-center justify-center border admin-border-divider">
                    <img id="kyc-modal-selfie-img" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" alt="{{ __('Selfie client') }}" class="w-full h-full object-contain">
                </div>
            </div>

            <div class="p-3.5 rounded-2xl admin-glass-subtle space-y-2">
                <div class="flex items-center justify-between text-xs font-bold admin-text-sub">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[16px] text-blue-400">badge</span>
                        {{ __("Carte d'identité officielle") }}
                    </span>
                    <a id="kyc-modal-carte-link" href="#" target="_blank" class="text-emerald-400 hover:underline text-[11px]">{{ __('Ouvrir ↗') }}</a>
                </div>
                <div class="h-56 rounded-xl overflow-hidden bg-slate-950/60 flex items-center justify-center border admin-border-divider">
                    <img id="kyc-modal-carte-img" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" alt="{{ __("Carte d'identité client") }}" class="w-full h-full object-contain">
                </div>
            </div>
        </div>

        <!-- Décision Administrative -->
        <div class="pt-3 border-t admin-border-divider flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
            <form id="kyc-reject-form" action="#" method="POST" class="flex-1 flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                @csrf
                <input type="text"
                       name="motif"
                       placeholder="{{ __('Motif du rejet (optionnel)...') }}"
                       class="admin-glass-input flex-1 rounded-xl px-3 py-2 text-xs outline-none focus:border-rose-400">
                <button type="submit"
                        onclick="return confirm(@js(__('Confirmez-vous le rejet de ce dossier KYC ?')));"
                        class="px-4 py-2 rounded-xl bg-rose-500/20 hover:bg-rose-500 text-rose-300 hover:text-white border border-rose-500/35 text-xs font-bold transition cursor-pointer">
                    {{ __('Rejeter') }}
                </button>
            </form>

            <form id="kyc-approve-form" action="#" method="POST">
                @csrf
                <button type="submit"
                        class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-white text-xs font-extrabold shadow-lg transition cursor-pointer inline-flex items-center justify-center gap-1.5">
                    <span class="material-symbols-outlined text-[17px]">check_circle</span>
                    <span>{{ __('Approuver (Passer Vendeur)') }}</span>
                </button>
            </form>
        </div>
    </div>
</div>
