@extends('layouts.dashboard', ['activeSection' => 'portefeuille_journal'])

@section('title', __('Journal du portefeuille') . ' - Epsilon Marketplace')

@section('content')
<div class="space-y-6">
    <div class="client-glass-panel rounded-2xl p-5 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold client-text-main tracking-tight">{{ __('Journal financier du vendeur') }}</h1>
            <p class="text-xs sm:text-sm client-text-sub mt-1">
                {{ __('Historique immuable (audit) de toutes vos entrées sous séquestre, libérations et virements bancaires.') }}
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('portefeuille.journal', array_merge(request()->query(), ['export' => 'csv'])) }}"
               class="px-3.5 py-2 rounded-xl client-glass-subtle client-text-main text-xs font-bold inline-flex items-center gap-1.5 transition">
                <span class="material-symbols-outlined text-[17px]">download</span>
                <span>{{ __('Exporter CSV') }}</span>
            </a>
            <a href="{{ route('portefeuille.index') }}"
               class="px-3.5 py-2 rounded-xl bg-[#047857] hover:bg-[#065f46] text-white text-xs font-bold inline-flex items-center gap-1.5 transition">
                <span class="material-symbols-outlined text-[17px]">account_balance_wallet</span>
                <span>{{ __('Mon portefeuille') }}</span>
            </a>
        </div>
    </div>

    <!-- Filtres -->
    <form method="GET" action="{{ route('portefeuille.journal') }}" class="client-glass-panel rounded-2xl p-4 grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
        <div>
            <label class="block text-[11px] font-bold client-text-sub mb-1">{{ __('Type d\'opération') }}</label>
            <select name="type" class="client-glass-input w-full rounded-xl px-3 py-2 text-xs">
                <option value="">{{ __('Tous les types') }}</option>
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
            <a href="{{ route('portefeuille.journal') }}" class="px-3 py-2 rounded-xl client-glass-subtle client-text-sub text-xs font-bold">
                {{ __('Réinitialiser') }}
            </a>
        </div>
    </form>

    <!-- Table immuable -->
    <div class="client-glass-panel rounded-2xl p-5 shadow-sm overflow-x-auto">
        @if($transactions->isEmpty())
            <p class="py-10 text-center text-xs client-text-muted">{{ __('Aucune écriture comptable enregistrée pour ces critères.') }}</p>
        @else
            <table class="w-full text-left border-collapse text-xs">
                <thead>
                    <tr class="client-text-muted uppercase tracking-wider border-b client-border-divider">
                        <th class="py-3 px-2.5">{{ __('Date') }}</th>
                        <th class="py-3 px-2.5">{{ __('Référence') }}</th>
                        <th class="py-3 px-2.5">{{ __('Type / Compartiment') }}</th>
                        <th class="py-3 px-2.5 text-right">{{ __('Montant') }}</th>
                        <th class="py-3 px-2.5 text-right">{{ __('Solde après') }}</th>
                        <th class="py-3 px-2.5">{{ __('Libellé') }}</th>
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
                                <span class="text-[10px] client-text-muted ml-1">({{ $tx->compartiment }})</span>
                            </td>
                            <td class="py-3 px-2.5 text-right font-extrabold whitespace-nowrap {{ $sensColor }}">
                                {{ $sign }} {{ number_format((int) $tx->montant, 0, ',', ' ') }} FCFA
                            </td>
                            <td class="py-3 px-2.5 text-right font-bold client-text-main whitespace-nowrap">
                                {{ is_null($tx->solde_apres) ? '—' : number_format((int) $tx->solde_apres, 0, ',', ' ') . ' FCFA' }}
                            </td>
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
