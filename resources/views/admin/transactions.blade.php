@extends('layouts.admin', ['activeSection' => 'transactions'])

@section('title', __('Journal des transactions | Admin Finances'))

@section('content')
<div class="space-y-5">
    <x-dashboard.page-header
        :title="__('Journal des transactions TogoTroc')"
        :subtitle="__('Grand livre comptable immuable multi-parties (Client / Vendeur / Plateforme).')">
        <a href="{{ route('admin.transactions', array_merge(request()->query(), ['export' => 'csv'])) }}"
           class="px-4 min-h-[44px] py-2 rounded-xl bg-[#047857] hover:bg-[#065f46] text-white text-xs font-bold inline-flex items-center gap-1.5 shadow transition">
            <span class="material-symbols-outlined text-[17px]">download</span>
            <span>{{ __('Exporter CSV') }}</span>
        </a>
    </x-dashboard.page-header>

    <x-dashboard.card padding="p-4">
        <form method="GET" action="{{ route('admin.transactions') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
            <div>
                <label class="block text-[11px] font-bold admin-text-sub mb-1">{{ __('Partie') }}</label>
                <select name="partie" class="shell-input w-full min-h-[44px] rounded-xl px-3 py-2 text-xs">
                    <option value="">{{ __('Toutes') }}</option>
                    <option value="client" @selected(request('partie') === 'client')>Client</option>
                    <option value="vendeur" @selected(request('partie') === 'vendeur')>Vendeur</option>
                    <option value="plateforme" @selected(request('partie') === 'plateforme')>Plateforme</option>
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold admin-text-sub mb-1">{{ __('Type') }}</label>
                <select name="type" class="shell-input w-full min-h-[44px] rounded-xl px-3 py-2 text-xs">
                    <option value="">{{ __('Tous') }}</option>
                    @foreach($types as $t)
                        <option value="{{ $t }}" @selected(request('type') === $t)>{{ $t }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-[11px] font-bold admin-text-sub mb-1">{{ __('Recherche') }}</label>
                <input type="text" name="search" value="{{ request('search') }}" placeholder="EPS-TX, pi_..., libellé" class="shell-input w-full min-h-[44px] rounded-xl px-3 py-2 text-xs" />
            </div>
            <div>
                <label class="block text-[11px] font-bold admin-text-sub mb-1">{{ __('Du') }}</label>
                <input type="date" name="date_from" value="{{ request('date_from') }}" class="shell-input w-full min-h-[44px] rounded-xl px-3 py-2 text-xs" />
            </div>
            <div>
                <label class="block text-[11px] font-bold admin-text-sub mb-1">{{ __('Au') }}</label>
                <input type="date" name="date_to" value="{{ request('date_to') }}" class="shell-input w-full min-h-[44px] rounded-xl px-3 py-2 text-xs" />
            </div>
            <div class="flex items-center gap-2">
                <button type="submit" class="px-4 min-h-[44px] py-2 rounded-xl bg-blue-700 hover:bg-blue-800 text-white text-xs font-bold cursor-pointer">
                    {{ __('Filtrer') }}
                </button>
                <a href="{{ route('admin.transactions') }}" class="px-3 min-h-[44px] py-2 rounded-xl shell-chip admin-text-sub text-xs font-bold inline-flex items-center">
                    {{ __('Reset') }}
                </a>
            </div>
        </form>
    </x-dashboard.card>

    @if($transactions->isEmpty())
        <x-dashboard.empty icon="receipt_long" :title="__('Aucune écriture trouvée.')" />
    @else
        <x-dashboard.card>
            <x-dashboard.table :headers="[__('Date'), __('Référence'), __('Partie / Compte'), __('Type / Compartiment'), __('Montant'), __('Solde après'), __('Commande'), __('Libellé')]">
                @foreach($transactions as $tx)
                    @php
                        $partieTone = match($tx->partie) {
                            'plateforme' => 'emerald',
                            'vendeur' => 'sky',
                            default => 'amber',
                        };
                        $sensColor = match($tx->sens) {
                            'entree' => 'text-emerald-700 dark:text-emerald-300',
                            'sortie' => 'text-rose-700 dark:text-rose-300',
                            default => 'text-sky-700 dark:text-sky-300',
                        };
                        $sign = $tx->sens === 'entree' ? '+' : ($tx->sens === 'sortie' ? '-' : '⇄');
                    @endphp
                    <tr>
                        <td data-label="{{ __('Date') }}" class="py-2.5 px-2 whitespace-nowrap admin-text-muted">{{ $tx->created_at?->format('d/m/Y H:i') }}</td>
                        <td data-label="{{ __('Référence') }}" class="py-2.5 px-2 font-mono font-bold admin-text-main whitespace-nowrap">{{ $tx->reference }}</td>
                        <td data-label="{{ __('Partie / Compte') }}" class="py-2.5 px-2 whitespace-nowrap">
                            <x-dashboard.badge :tone="$partieTone">{{ $tx->partie }}</x-dashboard.badge>
                            <div class="text-[11px] admin-text-sub mt-0.5">{{ $tx->user ? "{$tx->user->prenom} {$tx->user->nom}" : 'TogoTroc' }}</div>
                        </td>
                        <td data-label="{{ __('Type / Compartiment') }}" class="py-2.5 px-2 whitespace-nowrap">
                            <div class="font-bold admin-text-main">{{ $tx->type }}</div>
                            <div class="text-[10px] admin-text-muted">{{ $tx->compartiment }}</div>
                        </td>
                        <td data-label="{{ __('Montant') }}" class="py-2.5 px-2 font-extrabold whitespace-nowrap {{ $sensColor }}">
                            {{ $sign }} {{ number_format((int) $tx->montant, 0, ',', ' ') }} FCFA
                        </td>
                        <td data-label="{{ __('Solde après') }}" class="py-2.5 px-2 font-bold admin-text-main whitespace-nowrap">
                            {{ is_null($tx->solde_apres) ? '—' : number_format((int) $tx->solde_apres, 0, ',', ' ') . ' FCFA' }}
                        </td>
                        <td data-label="{{ __('Commande') }}" class="py-2.5 px-2 whitespace-nowrap">
                            @if($tx->commande_id)
                                <a href="{{ route('admin.transactions.commande', $tx->commande_id) }}" class="text-sky-700 dark:text-sky-300 font-bold hover:underline">
                                    {{ $tx->commande?->reference ?? 'Voir' }}
                                </a>
                            @else
                                <span class="admin-text-muted">—</span>
                            @endif
                        </td>
                        <td data-label="{{ __('Libellé') }}" class="py-2.5 px-2 admin-text-sub">{{ $tx->libelle }}</td>
                    </tr>
                @endforeach
            </x-dashboard.table>
            <div class="mt-4">{{ $transactions->links() }}</div>
        </x-dashboard.card>
    @endif
</div>
@endsection
