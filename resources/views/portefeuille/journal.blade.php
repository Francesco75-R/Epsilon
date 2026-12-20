@extends('layouts.dashboard', ['activeSection' => 'portefeuille_journal'])

@section('title', __('Journal du portefeuille') . ' - TogoTroc Marketplace')

@section('content')
<div class="space-y-5">
    <x-dashboard.page-header
        :title="__('Journal financier du vendeur')"
        :subtitle="__('Historique immuable (audit) de toutes vos entrées sous séquestre, libérations et virements bancaires.')">
        <a href="{{ route('portefeuille.journal', array_merge(request()->query(), ['export' => 'csv'])) }}"
           class="px-3.5 min-h-[44px] py-2 rounded-xl shell-chip client-text-main text-xs font-bold inline-flex items-center gap-1.5 transition">
            <span class="material-symbols-outlined text-[17px]">download</span>
            <span>{{ __('Exporter CSV') }}</span>
        </a>
        <a href="{{ route('portefeuille.index') }}"
           class="px-3.5 min-h-[44px] py-2 rounded-xl bg-[#047857] hover:bg-[#065f46] text-white text-xs font-bold inline-flex items-center gap-1.5 transition">
            <span class="material-symbols-outlined text-[17px]">account_balance_wallet</span>
            <span>{{ __('Mon portefeuille') }}</span>
        </a>
    </x-dashboard.page-header>

    <x-dashboard.card padding="p-4">
        <form method="GET" action="{{ route('portefeuille.journal') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
            <div>
                <label class="block text-[11px] font-bold client-text-sub mb-1">{{ __('Type d\'opération') }}</label>
                <select name="type" class="shell-input w-full min-h-[44px] rounded-xl px-3 py-2 text-xs">
                    <option value="">{{ __('Tous les types') }}</option>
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
                <a href="{{ route('portefeuille.journal') }}" class="px-3 min-h-[44px] py-2 rounded-xl shell-chip client-text-sub text-xs font-bold inline-flex items-center">
                    {{ __('Réinitialiser') }}
                </a>
            </div>
        </form>
    </x-dashboard.card>

    @if($transactions->isEmpty())
        <x-dashboard.empty icon="menu_book" :title="__('Aucune écriture comptable enregistrée pour ces critères.')" />
    @else
        <x-dashboard.card>
            <x-dashboard.table :headers="[__('Date'), __('Référence'), __('Type / Compartiment'), __('Montant'), __('Solde après'), __('Libellé')]">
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
                        <td data-label="{{ __('Type / Compartiment') }}" class="py-3 px-2.5 whitespace-nowrap">
                            <x-dashboard.badge tone="neutral">{{ $tx->type }}</x-dashboard.badge>
                            <span class="text-[10px] client-text-muted ml-1">({{ $tx->compartiment }})</span>
                        </td>
                        <td data-label="{{ __('Montant') }}" class="py-3 px-2.5 font-extrabold whitespace-nowrap {{ $sensColor }}">
                            {{ $sign }} {{ number_format((int) $tx->montant, 0, ',', ' ') }} FCFA
                        </td>
                        <td data-label="{{ __('Solde après') }}" class="py-3 px-2.5 font-bold client-text-main whitespace-nowrap">
                            {{ is_null($tx->solde_apres) ? '—' : number_format((int) $tx->solde_apres, 0, ',', ' ') . ' FCFA' }}
                        </td>
                        <td data-label="{{ __('Libellé') }}" class="py-3 px-2.5 client-text-sub">{{ $tx->libelle }}</td>
                    </tr>
                @endforeach
            </x-dashboard.table>
            <div class="mt-4">{{ $transactions->links() }}</div>
        </x-dashboard.card>
    @endif
</div>
@endsection
