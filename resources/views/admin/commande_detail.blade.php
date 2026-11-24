@extends('layouts.admin', ['activeSection' => 'transactions'])

@section('title', __('Cycle de vie commande | Admin Finances'))

@section('content')
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-extrabold admin-text-main tracking-tight">
            {{ __('Cycle financier :ref', ['ref' => $commande->reference]) }}
        </h1>
        <p class="text-xs sm:text-sm admin-text-sub mt-1">
            {{ __('Client :') }} {{ $commande->client ? trim("{$commande->client->prenom} {$commande->client->nom}") : '-' }}
            • {{ $commande->maskedCardLabel() }}
            • PI : <span class="font-mono">{{ $commande->stripe_payment_intent ?? '—' }}</span>
        </p>
    </div>

    <a href="{{ route('admin.transactions') }}" class="px-4 py-2 rounded-xl admin-glass-subtle admin-text-main text-xs font-bold inline-flex items-center gap-1.5">
        <span class="material-symbols-outlined text-[17px]">arrow_back</span>
        <span>{{ __('Retour au journal') }}</span>
    </a>
</div>

<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <div class="admin-glass-panel rounded-[22px] p-5 space-y-3">
        <h2 class="text-sm font-extrabold admin-text-main">{{ __('Sous-commandes vendeurs') }}</h2>
        @foreach($commande->sousCommandes as $sc)
            <div class="p-3 rounded-xl admin-glass-subtle space-y-1 text-xs">
                <div class="flex items-center justify-between">
                    <span class="font-extrabold admin-text-main">{{ $commande->reference }} • {{ $sc->vendeur ? trim("{$sc->vendeur->prenom} {$sc->vendeur->nom}") : '-' }}</span>
                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-500/15 text-sky-700 dark:text-sky-300">{{ $sc->statut }}</span>
                </div>
                <div class="admin-text-sub">
                    Brut : <strong>{{ number_format((int) $sc->montant, 0, ',', ' ') }} FCFA</strong>
                    • Vendeur net : <strong>{{ number_format((int) $sc->montant_vendeur, 0, ',', ' ') }} FCFA</strong>
                </div>
            </div>
        @endforeach
    </div>

    <div class="admin-glass-panel rounded-[22px] p-5 space-y-3">
        <h2 class="text-sm font-extrabold admin-text-main">{{ __('Résumé Stripe') }}</h2>
        <div class="text-xs space-y-1.5 admin-text-sub">
            <div>Session Stripe : <span class="font-mono admin-text-main">{{ $commande->stripe_session_id ?? '—' }}</span></div>
            <div>PaymentIntent : <span class="font-mono admin-text-main">{{ $commande->stripe_payment_intent ?? '—' }}</span></div>
            <div>Total commande : <strong class="text-emerald-700 dark:text-emerald-300">{{ number_format((int) $commande->montant_total, 0, ',', ' ') }} FCFA</strong></div>
            <div>Payée le : <span class="admin-text-main">{{ $commande->payee_at?->format('d/m/Y à H:i:s') ?? '—' }}</span></div>
        </div>
    </div>
</div>

<div class="admin-glass-panel rounded-[22px] p-5 space-y-3">
    <h2 class="text-sm font-extrabold admin-text-main">{{ __('Timeline chronologique du grand livre') }}</h2>
    <div class="space-y-2.5">
        @foreach($commande->transactions->sortBy('id') as $tx)
            <div class="p-3 rounded-xl admin-glass-subtle flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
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
</div>
@endsection
