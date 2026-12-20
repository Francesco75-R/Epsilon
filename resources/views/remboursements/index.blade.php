@extends('layouts.dashboard', ['activeSection' => 'remboursements'])

@section('title', __('Remboursements & Litiges') . ' - TogoTroc Marketplace')

@section('content')
<div class="space-y-5">
    @if(session('warning'))
    <x-dashboard.card class="border-l-4 border-amber-500 flex items-start gap-3" padding="p-4">
        <span class="material-symbols-outlined text-amber-500 text-[22px] mt-0.5">warning</span>
        <p class="text-xs sm:text-sm font-semibold client-text-main">{{ session('warning') }}</p>
    </x-dashboard.card>
    @endif

    <x-dashboard.page-header
        :title="__('Remboursements sur carte bancaire')"
        :subtitle="__('Règle TogoTroc : remboursement immédiat si le colis n\'est pas encore expédié ou en livraison depuis au moins 72h. En deçà de 72h, un Litige Admin est ouvert et gèle le séquestre.')">
        <a href="{{ route('commandes.index') }}" class="px-4 min-h-[44px] py-2 rounded-xl shell-chip client-text-main text-xs font-bold inline-flex items-center gap-1.5 transition">
            <span class="material-symbols-outlined text-[17px]">arrow_back</span>
            <span>{{ __('Mes commandes') }}</span>
        </a>
    </x-dashboard.page-header>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
        <div class="lg:col-span-5">
            <x-dashboard.card class="space-y-4">
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-emerald-500 text-[22px]">credit_score</span>
                    <h2 class="text-base font-extrabold client-text-main">{{ __('Demander un remboursement') }}</h2>
                </div>

                <div class="p-3 rounded-xl bg-sky-500/10 border border-sky-500/25 text-xs text-sky-900 dark:text-sky-200 leading-relaxed">
                    {{ __('Le remboursement est effectué directement sur la carte bancaire Stripe utilisée lors du paiement. Aucun numéro de téléphone requis.') }}
                </div>

                <form action="{{ route('remboursements.store') }}" method="POST" id="form-request-refund" class="space-y-4">
                    @csrf
                    <div>
                        <label for="refund-sc-select" class="block text-xs font-bold client-text-sub mb-1.5">
                            {{ __('Commande concernée') }}
                        </label>
                        <select name="sous_commande_id" id="refund-sc-select" required
                                class="shell-input w-full min-h-[44px] rounded-xl px-3.5 py-2 text-xs sm:text-sm outline-none focus:border-emerald-400">
                            <option value="">{{ __('-- Sélectionnez une commande --') }}</option>
                            @foreach($sousCommandes as $sc)
                                @php $elig = $sc->refundEligibility(); @endphp
                                <option value="{{ $sc->id }}" data-reason="{{ $elig['reason'] }}">
                                    {{ $sc->commande?->reference }} — {{ $sc->vendeur ? trim("{$sc->vendeur->prenom} {$sc->vendeur->nom}") : __('Vendeur TogoTroc') }} ({{ number_format((int) $sc->montant, 0, ',', ' ') }} FCFA — {{ $sc->statut }})
                                </option>
                            @endforeach
                        </select>
                        <p id="refund-eligibility-hint" class="mt-1.5 text-[11px] font-medium client-text-muted"></p>
                    </div>

                    <div>
                        <label for="refund-code-input" class="block text-xs font-bold client-text-sub mb-1.5">
                            {{ __('Code secret de livraison à 6 chiffres') }}
                        </label>
                        <input type="text" name="code" id="refund-code-input" required maxlength="6" pattern="\d{6}" inputmode="numeric"
                               placeholder="000000"
                               class="shell-input w-full min-h-[44px] rounded-xl px-4 py-2 text-center text-lg font-black tracking-[0.35em] font-mono outline-none focus:border-emerald-400" />
                    </div>

                    <div>
                        <label for="refund-motif" class="block text-xs font-bold client-text-sub mb-1.5">
                            {{ __('Motif (optionnel)') }}
                        </label>
                        <textarea name="motif" id="refund-motif" rows="2" maxlength="500"
                                  placeholder="{{ __('Ex : retard de livraison ou annulation avant remise...') }}"
                                  class="shell-input w-full rounded-xl px-3.5 py-2 text-xs outline-none focus:border-emerald-400"></textarea>
                    </div>

                    <button type="submit" id="btn-submit-refund"
                            class="w-full min-h-[44px] py-3 px-4 rounded-xl bg-[#047857] hover:bg-[#065f46] text-white font-bold text-sm shadow transition cursor-pointer flex items-center justify-center gap-2">
                        <span class="material-symbols-outlined text-[19px]">currency_exchange</span>
                        <span>{{ __('Confirmer la demande') }}</span>
                    </button>
                </form>
            </x-dashboard.card>
        </div>

        <div class="lg:col-span-7 space-y-5">
            <x-dashboard.card class="space-y-3">
                <h2 class="text-base font-extrabold client-text-main flex items-center gap-2">
                    <span class="material-symbols-outlined text-sky-500 text-[20px]">receipt_long</span>
                    <span>{{ __('Mes remboursements Stripe') }}</span>
                </h2>

                @forelse($remboursements as $remb)
                    <div class="shell-chip rounded-xl p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div class="space-y-0.5">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="text-xs font-extrabold client-text-main">
                                    {{ $remb->sousCommande?->commande?->reference }} — {{ $remb->sousCommande?->vendeur ? trim("{$remb->sousCommande->vendeur->prenom} {$remb->sousCommande->vendeur->nom}") : __('Vendeur TogoTroc') }}
                                </span>
                                <x-dashboard.badge tone="emerald" icon="check_circle">{{ __('Remboursé sur carte') }}</x-dashboard.badge>
                            </div>
                            <p class="text-[11px] client-text-muted">
                                {{ $remb->created_at?->format('d/m/Y H:i') }} • Réf Stripe : <span class="font-mono">{{ $remb->stripe_refund_id }}</span>
                            </p>
                        </div>
                        <div class="text-sm font-extrabold text-emerald-700 dark:text-emerald-300 whitespace-nowrap">
                            +{{ number_format((int) $remb->montant, 0, ',', ' ') }} FCFA
                        </div>
                    </div>
                @empty
                    <p class="text-xs client-text-muted py-4 text-center">{{ __('Aucun remboursement effectué pour le moment.') }}</p>
                @endforelse
            </x-dashboard.card>

            <x-dashboard.card class="space-y-3">
                <h2 class="text-base font-extrabold client-text-main flex items-center gap-2">
                    <span class="material-symbols-outlined text-rose-500 text-[20px]">gavel</span>
                    <span>{{ __('Mes litiges en cours ou clôturés') }}</span>
                </h2>

                @forelse($litiges as $litige)
                    @php
                        $lTone = match($litige->statut) {
                            'resolu_remboursement' => 'sky',
                            'resolu_liberation' => 'emerald',
                            default => 'rose',
                        };
                    @endphp
                    <div class="shell-chip rounded-xl p-3.5 space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-extrabold client-text-main">{{ $litige->sousCommande?->commande?->reference ?? '-' }} • {{ $litige->sousCommande?->vendeur ? trim("{$litige->sousCommande->vendeur->prenom} {$litige->sousCommande->vendeur->nom}") : __('Vendeur TogoTroc') }}</span>
                            <x-dashboard.badge :tone="$lTone" icon="gavel">{{ $litige->statut }}</x-dashboard.badge>
                        </div>
                        <p class="text-xs client-text-sub">{{ $litige->motif }}</p>
                        @if($litige->resolution)
                            <p class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-300">
                                {{ __('Décision Admin :') }} {{ $litige->resolution }}
                            </p>
                        @endif
                    </div>
                @empty
                    <p class="text-xs client-text-muted py-4 text-center">{{ __('Aucun litige ouvert.') }}</p>
                @endforelse
            </x-dashboard.card>
        </div>
    </div>
</div>

<script>
    document.getElementById('refund-sc-select')?.addEventListener('change', function () {
        const opt = this.options[this.selectedIndex];
        const hint = document.getElementById('refund-eligibility-hint');
        if (hint) {
            hint.textContent = opt?.dataset?.reason || '';
        }
    });
</script>
@endsection
