@extends('layouts.admin', ['activeSection' => 'portefeuille'])

@section('title', __('Portefeuille TogoTroc | Admin Finances'))

@section('content')
<div class="space-y-5">
    <x-dashboard.page-header
        :title="__('Portefeuille Plateforme TogoTroc')"
        :subtitle="__('Supervision globale des fonds sous séquestre Stripe, commissions et virements bancaires à exécuter.')">
        <span id="reconcile-status-badge"
              class="px-3.5 min-h-[44px] py-2 rounded-full text-xs font-extrabold border inline-flex items-center gap-1.5 {{ $reconcile['ok'] ? 'bg-emerald-500/15 text-emerald-800 dark:text-emerald-300 border-emerald-500/35' : 'bg-rose-500/20 text-rose-800 dark:text-rose-300 border-rose-500/40' }}">
            <span class="material-symbols-outlined text-[16px]">{{ $reconcile['ok'] ? 'verified' : 'warning' }}</span>
            <span>{{ $reconcile['ok'] ? __('Réconciliation : OK (0 écart)') : __('ALERTE : Écart détecté (:n)', ['n' => count($reconcile['discrepancies'])]) }}</span>
        </span>
        <a href="{{ route('admin.transactions') }}" class="px-4 min-h-[44px] py-2 rounded-xl shell-chip admin-text-main text-xs font-bold inline-flex items-center transition">
            {{ __('Journal complet') }}
        </a>
    </x-dashboard.page-header>

    @if(!$reconcile['ok'])
    <x-dashboard.card class="border-l-4 border-rose-500 space-y-1" padding="p-4">
        <div class="text-sm font-extrabold text-rose-700 dark:text-rose-300">{{ __('Anomalies de réconciliation détectées :') }}</div>
        <ul class="list-disc pl-5 text-xs admin-text-main">
            @foreach($reconcile['discrepancies'] as $disc)
                <li>{{ $disc }}</li>
            @endforeach
        </ul>
    </x-dashboard.card>
    @endif

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <x-dashboard.stat
            :label="__('Fonds sous séquestre (Total)')"
            :value="number_format((int) $platformWallet->fonds_sequestre, 0, ',', ' ') . ' FCFA'"
            value-id="platform-fonds-sequestre"
            tone="amber"
            icon="lock"
            :hint="__('Dont part vendeurs : :v FCFA', ['v' => number_format((int) ($sellerAggregate->total_sequestre ?? 0), 0, ',', ' ')])" />

        <x-dashboard.stat
            :label="__('Commissions acquises TogoTroc')"
            :value="number_format((int) $platformWallet->commissions, 0, ',', ' ') . ' FCFA'"
            value-id="platform-commissions"
            tone="emerald"
            icon="savings"
            :hint="__('Taux configuré : :rate%', ['rate' => (float) config('epsilon.commission_rate', 0) * 100])" />

        <x-dashboard.stat
            :label="__('Retraits approuvés à virer')"
            :value="number_format((int) $platformWallet->retraits_a_verser, 0, ',', ' ') . ' FCFA'"
            value-id="platform-retraits-a-verser"
            tone="sky"
            icon="account_balance_wallet"
            :hint="__('Soldes disponibles vendeurs : :d FCFA', ['d' => number_format((int) ($sellerAggregate->total_disponible ?? 0), 0, ',', ' ')])" />
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <a href="{{ route('admin.retraits', ['statut' => 'demande']) }}" class="shell-card shell-cascade-item p-4 hover:border-amber-500/40 transition block">
            <div class="text-xs font-bold admin-text-muted">{{ __('Retraits en attente') }}</div>
            <div class="text-2xl font-extrabold admin-text-main mt-1">{{ $counts['retraits_demande'] }}</div>
        </a>
        <a href="{{ route('admin.retraits', ['statut' => 'approuve']) }}" class="shell-card shell-cascade-item p-4 hover:border-sky-500/40 transition block">
            <div class="text-xs font-bold admin-text-muted">{{ __('Virements à exécuter') }}</div>
            <div class="text-2xl font-extrabold admin-text-main mt-1">{{ $counts['retraits_approuve'] }}</div>
        </a>
        <a href="{{ route('admin.litiges') }}" class="shell-card shell-cascade-item p-4 hover:border-rose-500/40 transition block">
            <div class="text-xs font-bold admin-text-muted">{{ __('Litiges ouverts') }}</div>
            <div class="text-2xl font-extrabold admin-text-main mt-1">{{ $counts['litiges_ouverts'] }}</div>
        </a>
        <x-dashboard.stat :label="__('Écritures journal vérifiées')" :value="$reconcile['summary']['transactions_totales']" tone="emerald" icon="verified" />
    </div>

    <x-dashboard.card class="space-y-4">
        <h2 class="text-base font-extrabold admin-text-main">{{ __('Derniers mouvements Plateforme') }}</h2>

        @if($recentTransactions->isEmpty())
            <p class="text-xs admin-text-muted py-6 text-center">{{ __('Aucun mouvement plateforme enregistré pour le moment.') }}</p>
        @else
            <x-dashboard.table :headers="[__('Date'), __('Référence'), __('Type'), __('Montant'), __('Solde après'), __('Libellé')]">
                @foreach($recentTransactions as $tx)
                    <tr>
                        <td data-label="{{ __('Date') }}" class="py-2.5 px-2 whitespace-nowrap admin-text-muted">{{ $tx->created_at?->format('d/m/Y H:i') }}</td>
                        <td data-label="{{ __('Référence') }}" class="py-2.5 px-2 font-mono font-bold admin-text-main whitespace-nowrap">{{ $tx->reference }}</td>
                        <td data-label="{{ __('Type') }}" class="py-2.5 px-2"><x-dashboard.badge tone="neutral">{{ $tx->type }}</x-dashboard.badge></td>
                        <td data-label="{{ __('Montant') }}" class="py-2.5 px-2 font-extrabold admin-text-main whitespace-nowrap">{{ number_format((int) $tx->montant, 0, ',', ' ') }} FCFA</td>
                        <td data-label="{{ __('Solde après') }}" class="py-2.5 px-2 font-bold admin-text-sub whitespace-nowrap">{{ is_null($tx->solde_apres) ? '—' : number_format((int) $tx->solde_apres, 0, ',', ' ') . ' FCFA' }}</td>
                        <td data-label="{{ __('Libellé') }}" class="py-2.5 px-2 admin-text-sub">{{ $tx->libelle }}</td>
                    </tr>
                @endforeach
            </x-dashboard.table>
        @endif
    </x-dashboard.card>
</div>
@endsection
