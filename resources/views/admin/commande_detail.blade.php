@extends('layouts.admin', ['activeSection' => 'transactions'])

@section('title', __('Cycle de vie commande | Admin Finances'))

@section('content')
<div class="space-y-5">
    <x-dashboard.page-header
        :title="__('Cycle financier :ref', ['ref' => $commande->reference])"
        :subtitle="(__('Client :') . ' ' . ($commande->client ? trim($commande->client->prenom . ' ' . $commande->client->nom) : '-') . ' • ' . $commande->maskedCardLabel())">
        <a href="{{ route('admin.transactions') }}" class="px-4 min-h-[44px] py-2 rounded-xl shell-chip admin-text-main text-xs font-bold inline-flex items-center gap-1.5">
            <span class="material-symbols-outlined text-[17px]">arrow_back</span>
            <span>{{ __('Retour au journal') }}</span>
        </a>
    </x-dashboard.page-header>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <x-dashboard.card class="space-y-3">
            <h2 class="text-sm font-extrabold admin-text-main">{{ __('Vendeurs impliqués') }}</h2>
            @foreach($commande->sousCommandes as $sc)
                <div class="p-3 rounded-xl shell-chip space-y-1 text-xs">
                    <div class="flex items-center justify-between">
                        <span class="font-extrabold admin-text-main">{{ $commande->reference }} • {{ $sc->vendeur ? trim("{$sc->vendeur->prenom} {$sc->vendeur->nom}") : '-' }}</span>
                        <x-dashboard.badge tone="sky">{{ $sc->statut }}</x-dashboard.badge>
                    </div>
                    <div class="admin-text-sub">
                        Brut : <strong>{{ number_format((int) $sc->montant, 0, ',', ' ') }} FCFA</strong>
                        • Vendeur net : <strong>{{ number_format((int) $sc->montant_vendeur, 0, ',', ' ') }} FCFA</strong>
                    </div>
                </div>
            @endforeach
        </x-dashboard.card>

        <x-dashboard.card class="space-y-3">
            <h2 class="text-sm font-extrabold admin-text-main">{{ __('Résumé Stripe') }}</h2>
            <div class="text-xs space-y-1.5 admin-text-sub">
                <div>Session Stripe : <span class="font-mono admin-text-main">{{ $commande->stripe_session_id ?? '—' }}</span></div>
                <div>PaymentIntent : <span class="font-mono admin-text-main">{{ $commande->stripe_payment_intent ?? '—' }}</span></div>
                <div>Total commande : <strong class="text-emerald-700 dark:text-emerald-300">{{ number_format((int) $commande->montant_total, 0, ',', ' ') }} FCFA</strong></div>
                <div>Payée le : <span class="admin-text-main">{{ $commande->payee_at?->format('d/m/Y à H:i:s') ?? '—' }}</span></div>
            </div>
        </x-dashboard.card>
    </div>

    <x-dashboard.card class="space-y-3">
        <h2 class="text-sm font-extrabold admin-text-main">{{ __('Timeline chronologique du grand livre') }}</h2>
        <div class="space-y-2.5">
            @foreach($commande->transactions->sortBy('id') as $tx)
                <div class="p-3 rounded-xl shell-chip flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                    <div>
                        <div class="font-bold admin-text-main">{{ $tx->type }} ({{ $tx->partie }} • {{ $tx->compartiment }})</div>
                        <div class="admin-text-sub">{{ $tx->libelle }}</div>
                    </div>
                    <div class="text-right whitespace-nowrap">
                        <div class="font-extrabold admin-text-main">{{ number_format((int) $tx->montant, 0, ',', ' ') }} FCFA</div>
                        <div class="text-[11px] admin-text-muted">{{ $tx->created_at?->format('d/m/Y H:i:s') }}</div>
                    </div>
                </div>
            @endforeach
        </div>
    </x-dashboard.card>
</div>
@endsection
