<!-- MODALE : ASSIGNER UN VENDEUR (PROMOTION RAPIDE CLIENT -> VENDEUR) -->
<div id="assign-vendeur-modal"
     class="fixed inset-0 z-[100] bg-slate-950/75 backdrop-blur-sm hidden items-center justify-center p-4"
     style="display: none;"
     onclick="if (event.target === this) closeAssignVendeurModal()">
    <div class="admin-glass-modal rounded-[24px] max-w-xl w-full p-6 shadow-2xl space-y-5 max-h-[90vh] flex flex-col">
        <div class="flex items-center justify-between pb-3 border-b admin-border-divider">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center">
                    <span class="material-symbols-outlined text-[22px]">storefront</span>
                </div>
                <div>
                    <h3 class="text-base font-extrabold admin-text-main">{{ __('Activer un Vendeur vérifié (KYC)') }}</h3>
                    <p class="text-xs admin-text-muted">{{ __('Uniquement parmi les comptes disposant déjà d\'un dossier KYC approuvé') }}</p>
                </div>
            </div>
            <button type="button" onclick="closeAssignVendeurModal()" class="p-1.5 rounded-xl admin-glass-subtle admin-text-muted hover:admin-text-main cursor-pointer" aria-label="{{ __('Fermer') }}">
                <span class="material-symbols-outlined text-[20px]">close</span>
            </button>
        </div>

        <!-- Filtre instantané de recherche client -->
        <div class="relative">
            <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none admin-text-muted text-[19px]">search</span>
            <input type="text"
                   id="assign-vendeur-search"
                   oninput="filterAssignVendeurList(this.value)"
                   placeholder="{{ __('Filtrer par nom, prénom, e-mail ou téléphone...') }}"
                   class="admin-glass-input w-full rounded-xl pl-10 pr-4 py-2 text-xs sm:text-sm outline-none focus:border-emerald-400">
        </div>

        <form action="{{ route('admin.users.assign-vendeur') }}" method="POST" class="flex-1 flex flex-col min-h-0 space-y-4">
            @csrf

            <div id="assign-vendeur-list" class="flex-1 overflow-y-auto space-y-2 pr-1 max-h-72">
                @forelse($clientUsers ?? [] as $clientItem)
                    @php
                        $cInitials = strtoupper(
                            mb_substr((string) $clientItem->prenom, 0, 1, 'UTF-8')
                            . mb_substr((string) $clientItem->nom, 0, 1, 'UTF-8')
                        );
                        $searchBlob = mb_strtolower("{$clientItem->prenom} {$clientItem->nom} {$clientItem->email} {$clientItem->telephone}", 'UTF-8');
                    @endphp
                    <label data-search="{{ $searchBlob }}"
                           class="assign-client-row flex items-center justify-between gap-3 p-3 rounded-xl admin-glass-subtle cursor-pointer transition hover:border-emerald-400/50">
                        <div class="flex items-center gap-3 min-w-0">
                            <input type="radio"
                                   name="user_id"
                                   value="{{ $clientItem->id }}"
                                   required
                                   class="text-emerald-500 focus:ring-emerald-400 bg-transparent border-slate-400">
                            <div class="w-9 h-9 rounded-lg bg-blue-500/20 text-blue-300 flex items-center justify-center font-bold text-xs flex-shrink-0">
                                {{ $cInitials }}
                            </div>
                            <div class="min-w-0">
                                <div class="text-xs sm:text-sm font-bold admin-text-main truncate">
                                    {{ $clientItem->prenom }} {{ $clientItem->nom }}
                                </div>
                                <div class="text-[11px] admin-text-muted truncate">
                                    {{ $clientItem->email }}
                                    @if(!empty($clientItem->telephone))
                                        • {{ $clientItem->telephone }}
                                    @endif
                                </div>
                            </div>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-500/20 text-blue-300 border border-blue-400/30 flex-shrink-0">
                            {{ __('Client') }}
                        </span>
                    </label>
                @empty
                    <div class="py-10 text-center text-xs admin-text-muted">
                        {{ __("Aucun client éligible avec dossier KYC validé n'est disponible. Toute promotion requiert d'abord une demande dans Vérifications KYC.") }}
                    </div>
                @endforelse
            </div>

            <div class="pt-3 border-t admin-border-divider flex items-center justify-end gap-3">
                <button type="button" onclick="closeAssignVendeurModal()" class="px-4 py-2 rounded-xl admin-glass-subtle admin-text-sub text-xs font-bold cursor-pointer">
                    {{ __('Annuler') }}
                </button>
                <button type="submit"
                        {{ empty($clientUsers) || count($clientUsers) === 0 ? 'disabled' : '' }}
                        class="px-5 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-white text-xs font-extrabold shadow-lg transition cursor-pointer disabled:opacity-50 inline-flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[17px]">verified_user</span>
                    <span>{{ __('Promouvoir Vendeur') }}</span>
                </button>
            </div>
        </form>
    </div>
</div>
