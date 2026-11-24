@extends('layouts.admin', ['activeSection' => 'portefeuille'])

@section('title', __('Portefeuille Epsilon | Admin Finances'))

@section('content')
<div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-extrabold admin-text-main tracking-tight">{{ __('Portefeuille Plateforme Epsilon') }}</h1>
        <p class="text-xs sm:text-sm admin-text-sub mt-1">
            {{ __('Supervision globale des fonds sous séquestre Stripe, commissions et virements bancaires à exécuter.') }}
        </p>
    </div>

    <div class="flex flex-wrap items-center gap-2">
        <span id="reconcile-status-badge"
              class="px-3.5 py-2 rounded-full text-xs font-extrabold border {{ $reconcile['ok'] ? 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border-emerald-500/35' : 'bg-rose-500/20 text-rose-700 dark:text-rose-300 border-rose-500/40' }}">
            {{ $reconcile['ok'] ? __('Réconciliation : OK (0 écart)') : __('ALERTE : Écart détecté (:n)', ['n' => count($reconcile['discrepancies'])]) }}
        </span>
        <a href="{{ route('admin.transactions') }}" class="px-4 py-2 rounded-xl admin-glass-subtle admin-text-main text-xs font-bold transition">
            {{ __('Journal complet') }}
        </a>
    </div>
</div>

@if(!$reconcile['ok'])
<div class="admin-glass-panel rounded-2xl p-4 border-l-4 border-rose-500 space-y-1">
    <div class="text-sm font-extrabold text-rose-600 dark:text-rose-300">{{ __('Anomalies de réconciliation détectées :') }}</div>
    <ul class="list-disc pl-5 text-xs admin-text-main">
        @foreach($reconcile['discrepancies'] as $disc)
            <li>{{ $disc }}</li>
        @endforeach
    </ul>
</div>
@endif

<!-- KPI Plateforme -->
<div class="grid grid-cols-1 md:grid-cols-3 gap-4">
    <div class="admin-glass-panel rounded-[22px] p-5 shadow-xl">
        <div class="text-xs font-bold uppercase tracking-wider admin-text-muted">{{ __('Fonds sous séquestre (Total)') }}</div>
        <div id="platform-fonds-sequestre" class="text-2xl font-black text-amber-700 dark:text-amber-300 mt-1">
            {{ number_format((int) $platformWallet->fonds_sequestre, 0, ',', ' ') }} FCFA
        </div>
        <p class="text-[11px] admin-text-sub mt-1">
            {{ __('Dont part vendeurs : :v FCFA', ['v' => number_format((int) ($sellerAggregate->total_sequestre ?? 0), 0, ',', ' ')]) }}
        </p>
    </div>

    <div class="admin-glass-panel rounded-[22px] p-5 shadow-xl">
        <div class="text-xs font-bold uppercase tracking-wider admin-text-muted">{{ __('Commissions acquises Epsilon') }}</div>
        <div id="platform-commissions" class="text-2xl font-black text-emerald-700 dark:text-emerald-300 mt-1">
            {{ number_format((int) $platformWallet->commissions, 0, ',', ' ') }} FCFA
        </div>
        <p class="text-[11px] admin-text-sub mt-1">{{ __('Taux configuré : :rate%', ['rate' => (float) config('epsilon.commission_rate', 0) * 100]) }}</p>
    </div>

    <div class="admin-glass-panel rounded-[22px] p-5 shadow-xl">
        <div class="text-xs font-bold uppercase tracking-wider admin-text-muted">{{ __('Retraits approuvés à virer') }}</div>
        <div id="platform-retraits-a-verser" class="text-2xl font-black text-sky-700 dark:text-sky-300 mt-1">
            {{ number_format((int) $platformWallet->retraits_a_verser, 0, ',', ' ') }} FCFA
        </div>
        <p class="text-[11px] admin-text-sub mt-1">
            {{ __('Soldes disponibles vendeurs : :d FCFA', ['d' => number_format((int) ($sellerAggregate->total_disponible ?? 0), 0, ',', ' ')]) }}
        </p>
    </div>
</div>

<!-- Raccourcis Opérationnels -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
    <a href="{{ route('admin.retraits', ['statut' => 'demande']) }}" class="admin-glass-panel rounded-2xl p-4 hover:border-amber-500/40 transition block">
        <div class="text-xs font-bold admin-text-muted">{{ __('Retraits en attente') }}</div>
        <div class="text-2xl font-extrabold admin-text-main mt-1">{{ $counts['retraits_demande'] }}</div>
    </a>
    <a href="{{ route('admin.retraits', ['statut' => 'approuve']) }}" class="admin-glass-panel rounded-2xl p-4 hover:border-sky-500/40 transition block">
        <div class="text-xs font-bold admin-text-muted">{{ __('Virements à exécuter') }}</div>
        <div class="text-2xl font-extrabold admin-text-main mt-1">{{ $counts['retraits_approuve'] }}</div>
    </a>
    <a href="{{ route('admin.litiges') }}" class="admin-glass-panel rounded-2xl p-4 hover:border-rose-500/40 transition block">
        <div class="text-xs font-bold admin-text-muted">{{ __('Litiges ouverts') }}</div>
        <div class="text-2xl font-extrabold admin-text-main mt-1">{{ $counts['litiges_ouverts'] }}</div>
    </a>
    <div class="admin-glass-panel rounded-2xl p-4">
        <div class="text-xs font-bold admin-text-muted">{{ __('Écritures journal vérifiées') }}</div>
        <div class="text-2xl font-extrabold text-emerald-700 dark:text-emerald-300 mt-1">{{ $reconcile['summary']['transactions_totales'] }}</div>
    </div>
</div>

<!-- Derniers mouvements Plateforme -->
<div class="admin-glass-panel rounded-[22px] p-5 shadow-xl space-y-4">
    <h2 class="text-base font-extrabold admin-text-main">{{ __('Derniers mouvements Plateforme') }}</h2>

    @if($recentTransactions->isEmpty())
        <p class="text-xs admin-text-muted py-6 text-center">{{ __('Aucun mouvement plateforme enregistré pour le moment.') }}</p>
    @else
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="admin-text-muted uppercase tracking-wider border-b admin-border-divider">
                        <th class="py-2.5 px-2">{{ __('Date') }}</th>
                        <th class="py-2.5 px-2">{{ __('Référence') }}</th>
                        <th class="py-2.5 px-2">{{ __('Type') }}</th>
                        <th class="py-2.5 px-2 text-right">{{ __('Montant') }}</th>
                        <th class="py-2.5 px-2 text-right">{{ __('Solde après') }}</th>
                        <th class="py-2.5 px-2">{{ __('Libellé') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y admin-border-divider">
                    @foreach($recentTransactions as $tx)
                        <tr>
                            <td class="py-2.5 px-2 whitespace-nowrap admin-text-muted">{{ $tx->created_at?->format('d/m/Y H:i') }}</td>
                            <td class="py-2.5 px-2 font-mono font-bold admin-text-main whitespace-nowrap">{{ $tx->reference }}</td>
                            <td class="py-2.5 px-2"><span class="px-2 py-0.5 rounded-full text-[10px] font-bold admin-glass-subtle admin-text-main">{{ $tx->type }}</span></td>
                            <td class="py-2.5 px-2 text-right font-extrabold admin-text-main whitespace-nowrap">{{ number_format((int) $tx->montant, 0, ',', ' ') }} FCFA</td>
                            <td class="py-2.5 px-2 text-right font-bold admin-text-sub whitespace-nowrap">{{ is_null($tx->solde_apres) ? '—' : number_format((int) $tx->solde_apres, 0, ',', ' ') . ' FCFA' }}</td>
                            <td class="py-2.5 px-2 admin-text-sub">{{ $tx->libelle }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@endsection
