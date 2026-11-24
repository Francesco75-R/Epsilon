@extends('layouts.dashboard', ['activeSection' => 'commandes'])

@section('title', __('Passerelle FedaPay Sandbox') . ' - Epsilon Marketplace')

@section('content')
<div class="max-w-xl mx-auto py-6">
    <div class="client-glass-panel rounded-[26px] p-6 sm:p-8 shadow-2xl space-y-6">
        <div class="flex items-center justify-between border-b client-border-divider pb-4">
            <div class="flex items-center gap-3">
                <div class="w-12 h-12 rounded-2xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center">
                    <span class="material-symbols-outlined text-[26px]">shield_lock</span>
                </div>
                <div>
                    <span class="text-[10px] font-extrabold uppercase tracking-widest text-emerald-400 block">
                        FedaPay Sandbox • {{ config('services.fedapay.currency', 'XOF') }}
                    </span>
                    <h1 class="text-lg sm:text-xl font-extrabold client-text-main">
                        {{ __('Paiement sous séquestre Epsilon') }}
                    </h1>
                </div>
            </div>
            <span class="px-3 py-1 rounded-full text-xs font-bold bg-amber-500/20 text-amber-300 border border-amber-500/35">
                SANDBOX
            </span>
        </div>

        <div class="p-4 rounded-2xl client-glass-subtle space-y-2 text-xs">
            <div class="flex items-center justify-between">
                <span class="client-text-muted">{{ __('Référence commande') }}</span>
                <span class="font-extrabold client-text-main">{{ $commande->reference }}</span>
            </div>
            <div class="flex items-center justify-between">
                <span class="client-text-muted">{{ __('Transaction FedaPay ID') }}</span>
                <span class="font-mono client-text-sub">{{ $commande->fedapay_transaction_id }}</span>
            </div>
            <div class="flex items-center justify-between">
                <span class="client-text-muted">{{ __('Client') }}</span>
                <span class="font-bold client-text-main">{{ $user->prenom }} {{ $user->nom }} ({{ $user->email }})</span>
            </div>
            <div class="flex items-center justify-between pt-2 border-t client-border-divider">
                <span class="font-bold client-text-main">{{ __('Montant total à séquestrer') }}</span>
                <span class="text-xl font-black text-emerald-400">{{ number_format((float) $commande->montant_total, 0, ',', ' ') }} FCFA</span>
            </div>
        </div>

        <div class="space-y-3">
            <a href="{{ route('checkout.callback', ['commande' => $commande->id, 'status' => 'approved', 'id' => $commande->fedapay_transaction_id]) }}"
               id="btn-approve-sandbox-payment"
               class="w-full py-3.5 px-5 rounded-xl bg-[#047857] hover:bg-[#059669] text-white font-extrabold text-sm shadow-lg transition flex items-center justify-center gap-2">
                <span class="material-symbols-outlined text-[20px]">check_circle</span>
                <span>{{ __('Approuver le paiement Sandbox FedaPay (Mobile Money / Carte)') }}</span>
            </a>

            <a href="{{ route('checkout.callback', ['commande' => $commande->id, 'status' => 'canceled', 'id' => $commande->fedapay_transaction_id]) }}"
               class="w-full py-2.5 px-4 rounded-xl client-glass-subtle client-text-sub hover:text-rose-400 font-bold text-xs transition flex items-center justify-center gap-1.5">
                <span class="material-symbols-outlined text-[17px]">cancel</span>
                <span>{{ __('Annuler et retourner au panier') }}</span>
            </a>
        </div>
    </div>
</div>
@endsection
