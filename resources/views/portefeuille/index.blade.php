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

    @if($comptes->isEmpty())
    <x-dashboard.card class="border-l-4 border-amber-500 flex flex-col sm:flex-row sm:items-center justify-between gap-3" padding="p-4" id="banner-missing-rib-wallet">
        <div class="flex items-start gap-3">
            <span class="material-symbols-outlined text-amber-500 text-[22px] mt-0.5">warning</span>
            <div class="text-xs space-y-0.5">
                <p class="font-extrabold client-text-main">{{ __('RIB manquant ⚠️ — Aucun virement automatique configuré') }}</p>
                <p class="client-text-sub">{{ __('Ajoutez votre compte bancaire dans « Mes infos » pour déclencher les virements automatiques après livraison.') }}</p>
            </div>
        </div>
        <a href="{{ route('mes-infos.index') }}" class="zoom-sm px-4 min-h-[44px] py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-extrabold text-xs inline-flex items-center justify-center gap-1.5 flex-shrink-0">
            <span class="material-symbols-outlined text-[17px]">account_balance</span>
            <span>{{ __('Ajouter dans Mes infos') }}</span>
        </a>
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
            <div class="flex items-center justify-between gap-2 flex-wrap">
                <h2 class="text-base font-extrabold client-text-main flex items-center gap-2">
                    <span class="material-symbols-outlined text-emerald-500 text-[20px]">account_balance</span>
                    <span>{{ __('Mes comptes bancaires (RIB)') }}</span>
                </h2>
                @if($comptes->isNotEmpty())
                    <x-dashboard.badge tone="emerald" icon="check_circle">{{ __('RIB renseigné ✅') }}</x-dashboard.badge>
                @else
                    <x-dashboard.badge tone="amber" icon="warning">{{ __('RIB manquant ⚠️') }}</x-dashboard.badge>
                @endif
            </div>

            <div class="space-y-2.5">
                @forelse($comptes as $compte)
                    <div class="shell-chip rounded-xl p-3.5 space-y-1.5" data-rib-id="{{ $compte->id }}">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="text-xs font-extrabold client-text-main">{{ $compte->nom_banque }} • {{ $compte->pays }}</div>
                                <div class="text-xs font-mono font-bold text-emerald-700 dark:text-emerald-300 mt-0.5">{{ $compte->maskedRib() }}</div>
                                <div class="text-[11px] client-text-muted">{{ __('Titulaire : :name', ['name' => $compte->titulaire]) }}</div>
                            </div>
                            <x-dashboard.badge tone="sky" icon="shield">{{ __('Masqué') }}</x-dashboard.badge>
                        </div>
                    </div>
                @empty
                    <p class="text-xs client-text-muted py-2">{{ __('Aucun compte bancaire enregistré.') }}</p>
                @endforelse
            </div>

            <div class="pt-3 border-t client-border-divider space-y-2.5">
                <p class="text-[11px] client-text-muted">
                    {{ __('L\'ajout et la modification de votre RIB sont sécurisés par mot de passe dans l\'onglet « Mes infos ».') }}
                </p>
                <a href="{{ route('mes-infos.index') }}" id="btn-manage-rib-mes-infos"
                   class="zoom-sm w-full min-h-[44px] py-2.5 px-4 rounded-xl shell-chip client-text-main hover:border-emerald-500/40 font-bold text-xs inline-flex items-center justify-center gap-2 transition">
                    <span class="material-symbols-outlined text-[18px]">settings</span>
                    <span>{{ __('Gérer / Modifier mon RIB dans Mes infos') }}</span>
                </a>
            </div>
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
