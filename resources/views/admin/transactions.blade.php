@extends('layouts.admin', ['activeSection' => 'transactions'])

@section('title', __('Journal des transactions | Admin Finances'))

@section('content')
<div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-extrabold admin-text-main tracking-tight">{{ __('Journal des transactions Epsilon') }}</h1>
        <p class="text-xs sm:text-sm admin-text-sub mt-1">
            {{ __('Grand livre comptable immuable multi-parties (Client / Vendeur / Plateforme).') }}
        </p>
    </div>

    <a href="{{ route('admin.transactions', array_merge(request()->query(), ['export' => 'csv'])) }}"
       class="px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold inline-flex items-center gap-1.5 shadow transition">
        <span class="material-symbols-outlined text-[17px]">download</span>
        <span>{{ __('Exporter CSV') }}</span>
    </a>
</div>

<form method="GET" action="{{ route('admin.transactions') }}" class="admin-glass-panel rounded-[22px] p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
    <div>
        <label class="block text-[11px] font-bold admin-text-sub mb-1">{{ __('Partie') }}</label>
        <select name="partie" class="admin-glass-input w-full rounded-xl px-3 py-2 text-xs">
            <option value="">{{ __('Toutes') }}</option>
            <option value="client" @selected(request('partie') === 'client')>Client</option>
            <option value="vendeur" @selected(request('partie') === 'vendeur')>Vendeur</option>
            <option value="plateforme" @selected(request('partie') === 'plateforme')>Plateforme</option>
        </select>
    </div>
    <div>
        <label class="block text-[11px] font-bold admin-text-sub mb-1">{{ __('Type') }}</label>
        <select name="type" class="admin-glass-input w-full rounded-xl px-3 py-2 text-xs">
            <option value="">{{ __('Tous') }}</option>
            @foreach($types as $t)
                <option value="{{ $t }}" @selected(request('type') === $t)>{{ $t }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="block text-[11px] font-bold admin-text-sub mb-1">{{ __('Recherche') }}</label>
        <input type="text" name="search" value="{{ request('search') }}" placeholder="EPS-TX, pi_..., libellé" class="admin-glass-input w-full rounded-xl px-3 py-2 text-xs" />
    </div>
    <div>
        <label class="block text-[11px] font-bold admin-text-sub mb-1">{{ __('Du') }}</label>
        <input type="date" name="date_from" value="{{ request('date_from') }}" class="admin-glass-input w-full rounded-xl px-3 py-2 text-xs" />
    </div>
    <div>
        <label class="block text-[11px] font-bold admin-text-sub mb-1">{{ __('Au') }}</label>
        <input type="date" name="date_to" value="{{ request('date_to') }}" class="admin-glass-input w-full rounded-xl px-3 py-2 text-xs" />
    </div>
    <div class="flex items-center gap-2">
        <button type="submit" class="px-4 py-2 rounded-xl bg-blue-700 hover:bg-blue-800 text-white text-xs font-bold cursor-pointer">
            {{ __('Filtrer') }}
        </button>
        <a href="{{ route('admin.transactions') }}" class="px-3 py-2 rounded-xl admin-glass-subtle admin-text-sub text-xs font-bold">
            {{ __('Reset') }}
        </a>
    </div>
</form>

<div class="admin-glass-panel rounded-[22px] p-5 shadow-xl overflow-x-auto">
    @if($transactions->isEmpty())
        <p class="py-10 text-center text-xs admin-text-muted">{{ __('Aucune écriture trouvée.') }}</p>
    @else
        <table class="w-full text-left border-collapse text-xs">
            <thead>
                <tr class="admin-text-muted uppercase tracking-wider border-b admin-border-divider">
                    <th class="py-3 px-2">{{ __('Date') }}</th>
                    <th class="py-3 px-2">{{ __('Référence') }}</th>
                    <th class="py-3 px-2">{{ __('Partie / Compte') }}</th>
                    <th class="py-3 px-2">{{ __('Type / Compartiment') }}</th>
                    <th class="py-3 px-2 text-right">{{ __('Montant') }}</th>
                    <th class="py-3 px-2 text-right">{{ __('Solde après') }}</th>
                    <th class="py-3 px-2">{{ __('Commande') }}</th>
                    <th class="py-3 px-2">{{ __('Libellé') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y admin-border-divider">
                @foreach($transactions as $tx)
                    @php
                        $partieClass = match($tx->partie) {
                            'plateforme' => 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border-emerald-500/30',
                            'vendeur' => 'bg-sky-500/15 text-sky-700 dark:text-sky-300 border-sky-500/30',
                            default => 'bg-amber-500/15 text-amber-800 dark:text-amber-300 border-amber-500/30',
                        };
                        $sensColor = match($tx->sens) {
                            'entree' => 'text-emerald-700 dark:text-emerald-300',
                            'sortie' => 'text-rose-700 dark:text-rose-300',
                            default => 'text-sky-700 dark:text-sky-300',
                        };
                        $sign = $tx->sens === 'entree' ? '+' : ($tx->sens === 'sortie' ? '-' : '⇄');
                    @endphp
                    <tr>
                        <td class="py-2.5 px-2 whitespace-nowrap admin-text-muted">{{ $tx->created_at?->format('d/m/Y H:i') }}</td>
                        <td class="py-2.5 px-2 font-mono font-bold admin-text-main whitespace-nowrap">{{ $tx->reference }}</td>
                        <td class="py-2.5 px-2 whitespace-nowrap">
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $partieClass }}">{{ $tx->partie }}</span>
                            <div class="text-[11px] admin-text-sub mt-0.5">{{ $tx->user ? "{$tx->user->prenom} {$tx->user->nom}" : 'Epsilon' }}</div>
                        </td>
                        <td class="py-2.5 px-2 whitespace-nowrap">
                            <div class="font-bold admin-text-main">{{ $tx->type }}</div>
                            <div class="text-[10px] admin-text-muted">{{ $tx->compartiment }}</div>
                        </td>
                        <td class="py-2.5 px-2 text-right font-extrabold whitespace-nowrap {{ $sensColor }}">
                            {{ $sign }} {{ number_format((int) $tx->montant, 0, ',', ' ') }} FCFA
                        </td>
                        <td class="py-2.5 px-2 text-right font-bold admin-text-main whitespace-nowrap">
                            {{ is_null($tx->solde_apres) ? '—' : number_format((int) $tx->solde_apres, 0, ',', ' ') . ' FCFA' }}
                        </td>
                        <td class="py-2.5 px-2 whitespace-nowrap">
                            @if($tx->commande_id)
                                <a href="{{ route('admin.transactions.commande', $tx->commande_id) }}" class="text-sky-700 dark:text-sky-300 font-bold hover:underline">
                                    #{{ $tx->commande_id }}
                                </a>
                            @else
                                <span class="admin-text-muted">—</span>
                            @endif
                        </td>
                        <td class="py-2.5 px-2 admin-text-sub">{{ $tx->libelle }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <div class="mt-4">{{ $transactions->links() }}</div>
    @endif
</div>
@endsection
