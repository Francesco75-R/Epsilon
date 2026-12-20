@extends('layouts.dashboard', ['activeSection' => 'transactions'])

@section('title', __('Mes transactions') . ' - TogoTroc Marketplace')

@section('content')
<div class="space-y-5">
    <x-dashboard.page-header
        :title="__('Mes transactions (Acheteur)')"
        :subtitle="__('Consultez le journal détaillé et immuable de tous vos paiements par carte Stripe et remboursements.')">
        <a href="{{ route('transactions.index', array_merge(request()->query(), ['export' => 'csv'])) }}"
           class="px-4 min-h-[44px] py-2.5 rounded-xl bg-[#047857] hover:bg-[#065f46] text-white text-xs font-bold inline-flex items-center gap-1.5 shadow transition">
            <span class="material-symbols-outlined text-[17px]">download</span>
            <span>{{ __('Exporter CSV') }}</span>
        </a>
    </x-dashboard.page-header>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <x-dashboard.stat :label="__('Total payé par carte')" :value="number_format($totaux['paiements'], 0, ',', ' ') . ' FCFA'" icon="credit_card" />
        <x-dashboard.stat :label="__('Remboursements reçus')" :value="number_format($totaux['remboursements'], 0, ',', ' ') . ' FCFA'" tone="emerald" icon="currency_exchange" />
        <x-dashboard.stat :label="__('Nombre d\'écritures')" :value="$totaux['count']" tone="sky" icon="receipt_long" />
    </div>

    <x-dashboard.card padding="p-4">
        <form method="GET" action="{{ route('transactions.index') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
            <div>
                <label class="block text-[11px] font-bold client-text-sub mb-1">{{ __('Type') }}</label>
                <select name="type" class="shell-input w-full min-h-[44px] rounded-xl px-3 py-2 text-xs">
                    <option value="">{{ __('Tous') }}</option>
                    @foreach($types as $t)
                        <option value="{{ $t }}" @selected(request('type') === $t)>{{ $t }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold client-text-sub mb-1">{{ __('Du') }}</label>
                <input type="date" name="date_from" value="{{ request('date_from') }}" class="shell-input w-full min-h-[44px] rounded-xl px-3 py-2 text-xs" />
            </div>
            <div>
                <label class="block text-[11px] font-bold client-text-sub mb-1">{{ __('Au') }}</label>
                <input type="date" name="date_to" value="{{ request('date_to') }}" class="shell-input w-full min-h-[44px] rounded-xl px-3 py-2 text-xs" />
            </div>
            <div class="flex items-center gap-2">
                <button type="submit" class="px-4 min-h-[44px] py-2 rounded-xl bg-[#047857] hover:bg-[#065f46] text-white text-xs font-bold cursor-pointer">
                    {{ __('Filtrer') }}
                </button>
                <a href="{{ route('transactions.index') }}" class="px-3 min-h-[44px] py-2 rounded-xl shell-chip client-text-sub text-xs font-bold inline-flex items-center">
                    {{ __('Réinitialiser') }}
                </a>
            </div>
        </form>
    </x-dashboard.card>

    @if($transactions->isEmpty())
        <x-dashboard.empty icon="payments" :title="__('Aucune transaction acheteur trouvée.')" />
    @else
        <x-dashboard.card>
            <x-dashboard.table :headers="[__('Date'), __('Référence'), __('Opération'), __('Montant'), __('Réf. Stripe'), __('Détail')]">
                @foreach($transactions as $tx)
                    @php
                        $sensColor = match($tx->sens) {
                            'entree' => 'text-emerald-700 dark:text-emerald-300',
                            'sortie' => 'text-rose-700 dark:text-rose-300',
                            default => 'text-sky-700 dark:text-sky-300',
                        };
                        $sign = $tx->sens === 'entree' ? '+' : ($tx->sens === 'sortie' ? '-' : '⇄');
                    @endphp
                    <tr>
                        <td data-label="{{ __('Date') }}" class="py-3 px-2.5 whitespace-nowrap client-text-muted">{{ $tx->created_at?->format('d/m/Y H:i') }}</td>
                        <td data-label="{{ __('Référence') }}" class="py-3 px-2.5 font-mono font-bold client-text-main whitespace-nowrap">{{ $tx->reference }}</td>
                        <td data-label="{{ __('Opération') }}" class="py-3 px-2.5 whitespace-nowrap">
                            <x-dashboard.badge tone="neutral">{{ $tx->type }}</x-dashboard.badge>
                        </td>
                        <td data-label="{{ __('Montant') }}" class="py-3 px-2.5 font-extrabold whitespace-nowrap {{ $sensColor }}">
                            {{ $sign }} {{ number_format((int) $tx->montant, 0, ',', ' ') }} FCFA
                        </td>
                        <td data-label="{{ __('Réf. Stripe') }}" class="py-3 px-2.5 font-mono text-[11px] client-text-muted whitespace-nowrap">{{ $tx->stripe_ref ?? '—' }}</td>
                        <td data-label="{{ __('Détail') }}" class="py-3 px-2.5 client-text-sub">{{ $tx->libelle }}</td>
                    </tr>
                @endforeach
            </x-dashboard.table>
            <div class="mt-4">{{ $transactions->links() }}</div>
        </x-dashboard.card>
    @endif
</div>
@endsection
