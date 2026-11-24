@extends('layouts.dashboard', ['activeSection' => 'portefeuille'])

@section('title', __('Portefeuille Vendeur') . ' - Epsilon Marketplace')

@section('content')
<div class="space-y-5">
    @if(session('warning'))
    <x-dashboard.card class="border-l-4 border-amber-500 flex items-start gap-3" padding="p-4">
        <span class="material-symbols-outlined text-amber-500 text-[22px] mt-0.5">warning</span>
        <p class="text-xs sm:text-sm font-semibold client-text-main">{{ session('warning') }}</p>
    </x-dashboard.card>
    @endif

    <x-dashboard.page-header
        :title="__('Portefeuille & Virements Bancaires')"
        :subtitle="__('Gérez vos soldes sous séquestre Stripe, enregistrez votre RIB bancaire chiffré et suivez vos demandes de virement.')">
        <a href="{{ route('portefeuille.journal') }}" class="px-4 min-h-[44px] py-2.5 rounded-xl bg-[#047857] hover:bg-[#065f46] text-white text-xs font-bold inline-flex items-center gap-1.5 shadow transition">
            <span class="material-symbols-outlined text-[18px]">menu_book</span>
            <span>{{ __('Journal du portefeuille') }}</span>
        </a>
    </x-dashboard.page-header>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <x-dashboard.stat
            :label="__('Sous séquestre')"
            :value="number_format((int) $wallet->solde_sequestre, 0, ',', ' ') . ' FCFA'"
            value-id="wallet-sequestre"
            tone="amber"
            icon="lock"
            :hint="__('Libéré dès validation du code client à la livraison.')" />

        <x-dashboard.stat
            :label="__('Disponible au virement')"
            :value="number_format((int) $wallet->solde_disponible, 0, ',', ' ') . ' FCFA'"
            value-id="wallet-disponible"
            tone="emerald"
            icon="account_balance_wallet"
            :hint="__('Seuil minimum de retrait : :min FCFA.', ['min' => number_format($retraitMinimum, 0, ',', ' ')])" />

        <x-dashboard.stat
            :label="__('Retrait en cours')"
            :value="number_format((int) $wallet->solde_retrait_en_cours, 0, ',', ' ') . ' FCFA'"
            value-id="wallet-retrait"
            tone="sky"
            icon="schedule"
            :hint="__('Virements en attente d\'approbation ou d\'exécution admin.')" />
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <x-dashboard.card class="lg:col-span-6 space-y-4">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-base font-extrabold client-text-main flex items-center gap-2">
                    <span class="material-symbols-outlined text-emerald-500 text-[20px]">account_balance</span>
                    <span>{{ __('Mes comptes bancaires (RIB)') }}</span>
                </h2>
                <x-dashboard.badge tone="emerald" icon="shield">{{ __('Chiffrement AES') }}</x-dashboard.badge>
            </div>

            @if($hasPendingPayout)
                <div class="p-3 rounded-xl bg-amber-500/15 border border-amber-500/30 text-xs font-semibold text-amber-800 dark:text-amber-200">
                    {{ __('Modification et suppression des RIB verrouillées pendant le traitement de votre demande de virement en cours.') }}
                </div>
            @endif

            <div class="space-y-2.5">
                @forelse($comptes as $compte)
                    <div class="shell-chip rounded-xl p-3.5 space-y-2.5" data-rib-id="{{ $compte->id }}">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="text-xs font-extrabold client-text-main">{{ $compte->nom_banque }} • {{ $compte->pays }}</div>
                                <div class="text-xs font-mono font-bold text-emerald-700 dark:text-emerald-300 mt-0.5">{{ $compte->maskedRib() }}</div>
                                <div class="text-[11px] client-text-muted">{{ __('Titulaire : :name', ['name' => $compte->titulaire]) }}</div>
                            </div>

                            @if(!$hasPendingPayout)
                            <form action="{{ route('portefeuille.rib.destroy', $compte) }}" method="POST" onsubmit="return confirm('{{ __('Supprimer ce compte bancaire ?') }}')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-3 min-h-[44px] py-1 rounded-lg bg-rose-600/15 hover:bg-rose-600 hover:text-white text-rose-700 dark:text-rose-300 text-xs font-bold cursor-pointer transition">
                                    {{ __('Supprimer') }}
                                </button>
                            </form>
                            @endif
                        </div>

                        @if(!$hasPendingPayout)
                        <details class="text-xs">
                            <summary class="cursor-pointer font-bold text-sky-700 dark:text-sky-300 hover:underline select-none py-1">
                                {{ __('Modifier ce RIB') }}
                            </summary>
                            <form action="{{ route('portefeuille.rib.update', $compte) }}" method="POST" class="mt-2.5 grid grid-cols-1 sm:grid-cols-2 gap-2">
                                @csrf
                                @method('PUT')
                                <input type="text" name="titulaire" value="{{ $compte->titulaire }}" required placeholder="{{ __('Titulaire') }}" class="shell-input min-h-[44px] rounded-lg px-3 py-1.5 text-xs" />
                                <input type="text" name="nom_banque" value="{{ $compte->nom_banque }}" required placeholder="{{ __('Banque') }}" class="shell-input min-h-[44px] rounded-lg px-3 py-1.5 text-xs" />
                                <input type="text" name="rib" required placeholder="{{ __('Nouveau RIB / IBAN complet') }}" class="shell-input min-h-[44px] rounded-lg px-3 py-1.5 text-xs font-mono sm:col-span-2" />
                                <input type="text" name="pays" value="{{ $compte->pays }}" required placeholder="{{ __('Pays') }}" class="shell-input min-h-[44px] rounded-lg px-3 py-1.5 text-xs" />
                                <button type="submit" class="px-3 min-h-[44px] py-1.5 rounded-lg bg-[#047857] hover:bg-[#065f46] text-white text-xs font-bold cursor-pointer">
                                    {{ __('Enregistrer') }}
                                </button>
                            </form>
                        </details>
                        @endif
                    </div>
                @empty
                    <p class="text-xs client-text-muted py-3">{{ __('Aucun compte bancaire enregistré.') }}</p>
                @endforelse
            </div>

            <form action="{{ route('portefeuille.rib.store') }}" method="POST" id="form-add-rib" class="pt-3 border-t client-border-divider space-y-3">
                @csrf
                <h3 class="text-xs font-extrabold uppercase tracking-wider client-text-sub">{{ __('Ajouter un compte bancaire') }}</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <input type="text" name="titulaire" required placeholder="{{ __('Nom du titulaire du compte') }}" class="shell-input min-h-[44px] rounded-xl px-3.5 py-2 text-xs outline-none focus:border-emerald-400" />
                    <input type="text" name="nom_banque" required placeholder="{{ __('Nom de la banque (ex : Ecobank, Orabank...)') }}" class="shell-input min-h-[44px] rounded-xl px-3.5 py-2 text-xs outline-none focus:border-emerald-400" />
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <input type="text" name="rib" required minlength="8" placeholder="{{ __('RIB / IBAN complet') }}" class="sm:col-span-2 shell-input min-h-[44px] rounded-xl px-3.5 py-2 text-xs font-mono outline-none focus:border-emerald-400" />
                    <input type="text" name="pays" value="Togo" required placeholder="{{ __('Pays') }}" class="shell-input min-h-[44px] rounded-xl px-3.5 py-2 text-xs outline-none focus:border-emerald-400" />
                </div>
                <button type="submit" id="btn-save-rib" class="w-full min-h-[44px] py-2.5 px-4 rounded-xl shell-chip client-text-main hover:border-emerald-500/40 font-bold text-xs cursor-pointer transition">
                    {{ __('Enregistrer le RIB bancaire') }}
                </button>
            </form>
        </x-dashboard.card>

        <x-dashboard.card class="lg:col-span-6 space-y-4">
            <h2 class="text-base font-extrabold client-text-main flex items-center gap-2">
                <span class="material-symbols-outlined text-sky-500 text-[20px]">payments</span>
                <span>{{ __('Demander un virement bancaire') }}</span>
            </h2>

            <form action="{{ route('portefeuille.withdraw') }}" method="POST" id="form-withdraw-bank" class="space-y-4">
                @csrf
                <div>
                    <label for="withdraw-rib-id" class="block text-xs font-bold client-text-sub mb-1.5">{{ __('Compte bancaire destinataire') }}</label>
                    <select name="compte_bancaire_id" id="withdraw-rib-id" required class="shell-input w-full min-h-[44px] rounded-xl px-3.5 py-2 text-xs outline-none focus:border-emerald-400">
                        <option value="">{{ __('-- Choisir un compte bancaire --') }}</option>
                        @foreach($comptes as $compte)
                            <option value="{{ $compte->id }}">{{ $compte->nom_banque }} ({{ $compte->maskedRib() }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="withdraw-amount" class="block text-xs font-bold client-text-sub mb-1.5">
                        {{ __('Montant à virer (FCFA • minimum :min)', ['min' => number_format($retraitMinimum, 0, ',', ' ')]) }}
                    </label>
                    <input type="number" name="montant" id="withdraw-amount" min="{{ $retraitMinimum }}" step="1" required
                           value="{{ max($retraitMinimum, (int) $wallet->solde_disponible) }}"
                           class="shell-input w-full min-h-[44px] rounded-xl px-3.5 py-2 text-sm font-bold outline-none focus:border-emerald-400" />
                </div>

                <button type="submit" id="btn-request-withdraw"
                        class="w-full min-h-[44px] py-3 px-4 rounded-xl bg-[#047857] hover:bg-[#065f46] text-white font-bold text-sm shadow transition cursor-pointer flex items-center justify-center gap-2">
                    <span class="material-symbols-outlined text-[19px]">send</span>
                    <span>{{ __('Soumettre la demande de virement') }}</span>
                </button>
            </form>

            <div class="pt-4 border-t client-border-divider space-y-2.5">
                <h3 class="text-xs font-extrabold uppercase tracking-wider client-text-sub">{{ __('Suivi de mes virements') }}</h3>
                @forelse($payouts as $p)
                    @php
                        $pTone = match($p->statut) {
                            'paye' => 'emerald',
                            'approuve' => 'sky',
                            'rejete' => 'rose',
                            default => 'amber',
                        };
                    @endphp
                    <div class="shell-chip rounded-xl p-3 space-y-1" data-payout-id="{{ $p->id }}">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-extrabold client-text-main">
                                {{ number_format((int) $p->montant, 0, ',', ' ') }} FCFA
                            </span>
                            <x-dashboard.badge :tone="$pTone" icon="payments">{{ ucfirst($p->statut) }}</x-dashboard.badge>
                        </div>
                        <div class="text-[11px] client-text-muted flex flex-wrap items-center justify-between gap-2">
                            <span>RIB : {{ $p->maskedRibSnapshot() }}</span>
                            <span>{{ $p->created_at?->format('d/m/Y H:i') }}</span>
                        </div>
                        @if($p->reference_virement)
                            <div class="text-[11px] font-bold text-emerald-700 dark:text-emerald-300">
                                {{ __('Réf. virement : :ref', ['ref' => $p->reference_virement]) }}
                            </div>
                        @endif
                        @if($p->motif_rejet)
                            <div class="text-[11px] font-bold text-rose-700 dark:text-rose-300">
                                {{ __('Motif rejet : :motif', ['motif' => $p->motif_rejet]) }}
                            </div>
                        @endif
                    </div>
                @empty
                    <p class="text-xs client-text-muted">{{ __('Aucune demande de virement enregistrée.') }}</p>
                @endforelse
            </div>
        </x-dashboard.card>
    </div>
</div>
@endsection
