@extends('layouts.dashboard', ['activeSection' => 'transactions'])

@section('title', __('Mes transactions') . ' - Epsilon Marketplace')

@section('content')
<div class="space-y-6">
    <div class="client-glass-panel rounded-2xl p-5 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold client-text-main tracking-tight">{{ __('Mes transactions (Acheteur)') }}</h1>
            <p class="text-xs sm:text-sm client-text-sub mt-1">
                {{ __('Consultez le journal détaillé et immuable de tous vos paiements par carte Stripe et remboursements.') }}
            </p>
        </div>
        <a href="{{ route('transactions.index', array_merge(request()->query(), ['export' => 'csv'])) }}"
           class="px-4 py-2.5 rounded-xl bg-[#047857] hover:bg-[#065f46] text-white text-xs font-bold inline-flex items-center gap-1.5 shadow transition">
            <span class="material-symbols-outlined text-[17px]">download</span>
            <span>{{ __('Exporter CSV') }}</span>
        </a>
    </div>

    <!-- Compteurs -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="client-glass-panel rounded-2xl p-4 shadow-sm">
            <div class="text-xs font-bold uppercase tracking-wider client-text-muted">{{ __('Total payé par carte') }}</div>
            <div class="text-xl font-black client-text-main mt-1">{{ number_format($totaux['paiements'], 0, ',', ' ') }} FCFA</div>
        </div>
        <div class="client-glass-panel rounded-2xl p-4 shadow-sm">
            <div class="text-xs font-bold uppercase tracking-wider client-text-muted">{{ __('Remboursements reçus') }}</div>
            <div class="text-xl font-black text-emerald-700 dark:text-emerald-300 mt-1">{{ number_format($totaux['remboursements'], 0, ',', ' ') }} FCFA</div>
        </div>
        <div class="client-glass-panel rounded-2xl p-4 shadow-sm">
            <div class="text-xs font-bold uppercase tracking-wider client-text-muted">{{ __('Nombre d\'écritures') }}</div>
            <div class="text-xl font-black text-sky-700 dark:text-sky-300 mt-1">{{ $totaux['count'] }}</div>
        </div>
    </div>

    <!-- Filtres -->
    <form method="GET" action="{{ route('transactions.index') }}" class="client-glass-panel rounded-2xl p-4 grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
        <div>
            <label class="block text-[11px] font-bold client-text-sub mb-1">{{ __('Type') }}</label>
            <select name="type" class="client-glass-input w-full rounded-xl px-3 py-2 text-xs">
                <option value="">{{ __('Tous') }}</option>
                @foreach($types as $t)
                    <option value="{{ $t }}" @selected(request('type') === $t)>{{ $t }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="block text-[11px] font-bold client-text-sub mb-1">{{ __('Du') }}</label>
            <input type="date" name="date_from" value="{{ request('date_from') }}" class="client-glass-input w-full rounded-xl px-3 py-2 text-xs" />
        </div>
        <div>
            <label class="block text-[11px] font-bold client-text-sub mb-1">{{ __('Au') }}</label>
            <input type="date" name="date_to" value="{{ request('date_to') }}" class="client-glass-input w-full rounded-xl px-3 py-2 text-xs" />
        </div>
        <div class="flex items-center gap-2">
            <button type="submit" class="px-4 py-2 rounded-xl bg-[#047857] hover:bg-[#065f46] text-white text-xs font-bold cursor-pointer">
                {{ __('Filtrer') }}
            </button>
            <a href="{{ route('transactions.index') }}" class="px-3 py-2 rounded-xl client-glass-subtle client-text-sub text-xs font-bold">
                {{ __('Réinitialiser') }}
            </a>
        </div>
    </form>

    <!-- Table -->
    <div class="client-glass-panel rounded-2xl p-5 shadow-sm overflow-x-auto">
        @if($transactions->isEmpty())
            <p class="py-10 text-center text-xs client-text-muted">{{ __('Aucune transaction acheteur trouvée.') }}</p>
        @else
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="client-text-muted uppercase tracking-wider border-b client-border-divider">
                        <th class="py-3 px-2.5">{{ __('Date') }}</th>
                        <th class="py-3 px-2.5">{{ __('Référence') }}</th>
                        <th class="py-3 px-2.5">{{ __('Opération') }}</th>
                        <th class="py-3 px-2.5 text-right">{{ __('Montant') }}</th>
                        <th class="py-3 px-2.5">{{ __('Réf. Stripe') }}</th>
                        <th class="py-3 px-2.5">{{ __('Détail') }}</th>
                    </tr>
                </thead>
                <tbody class="divide-y client-border-divider">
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
                            <td class="py-3 px-2.5 whitespace-nowrap client-text-muted">{{ $tx->created_at?->format('d/m/Y H:i') }}</td>
                            <td class="py-3 px-2.5 font-mono font-bold client-text-main whitespace-nowrap">{{ $tx->reference }}</td>
                            <td class="py-3 px-2.5 whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold client-glass-subtle client-text-main">{{ $tx->type }}</span>
                            </td>
                            <td class="py-3 px-2.5 text-right font-extrabold whitespace-nowrap {{ $sensColor }}">
                                {{ $sign }} {{ number_format((int) $tx->montant, 0, ',', ' ') }} FCFA
                            </td>
                            <td class="py-3 px-2.5 font-mono text-[11px] client-text-muted whitespace-nowrap">{{ $tx->stripe_ref ?? '—' }}</td>
                            <td class="py-3 px-2.5 client-text-sub">{{ $tx->libelle }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <div class="mt-4">{{ $transactions->links() }}</div>
        @endif
    </div>
</div>
@endsection
