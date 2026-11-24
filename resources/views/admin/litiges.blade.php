@extends('layouts.admin', ['activeSection' => 'litiges'])

@section('title', __('Gestion des litiges | Admin Finances'))

@section('content')
<div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-extrabold admin-text-main tracking-tight">{{ __('Litiges Séquestre') }}</h1>
        <p class="text-xs sm:text-sm admin-text-sub mt-1">
            {{ __('Arbitrez les litiges ouverts : remboursement carte Stripe du client (avec restauration du stock) ou libération vers le vendeur.') }}
        </p>
    </div>

    <div class="flex flex-wrap items-center gap-2 text-xs">
        <a href="{{ route('admin.litiges') }}" class="px-3 py-1.5 rounded-full font-bold {{ $statutFilter === '' ? 'bg-blue-700 text-white' : 'admin-glass-subtle admin-text-sub' }}">
            {{ __('Tout') }}
        </a>
        <a href="{{ route('admin.litiges', ['statut' => 'ouvert']) }}" class="px-3 py-1.5 rounded-full font-bold {{ $statutFilter === 'ouvert' ? 'bg-rose-600 text-white' : 'admin-glass-subtle admin-text-sub' }}">
            {{ __('Ouverts') }} ({{ $stats['ouverts'] }})
        </a>
        <a href="{{ route('admin.litiges', ['statut' => 'resolu_remboursement']) }}" class="px-3 py-1.5 rounded-full font-bold {{ $statutFilter === 'resolu_remboursement' ? 'bg-sky-600 text-white' : 'admin-glass-subtle admin-text-sub' }}">
            {{ __('Remboursés') }} ({{ $stats['resolus_remboursement'] }})
        </a>
        <a href="{{ route('admin.litiges', ['statut' => 'resolu_liberation']) }}" class="px-3 py-1.5 rounded-full font-bold {{ $statutFilter === 'resolu_liberation' ? 'bg-emerald-700 text-white' : 'admin-glass-subtle admin-text-sub' }}">
            {{ __('Libérés') }} ({{ $stats['resolus_liberation'] }})
        </a>
    </div>
</div>

<div class="space-y-4">
    @forelse($litiges as $litige)
        @php
            $sc = $litige->sousCommande;
            $lBadge = match($litige->statut) {
                'resolu_remboursement' => 'bg-sky-500/15 text-sky-700 dark:text-sky-300 border-sky-500/30',
                'resolu_liberation' => 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border-emerald-500/30',
                default => 'bg-rose-500/15 text-rose-700 dark:text-rose-300 border-rose-500/30',
            };
        @endphp
        <div class="admin-glass-panel rounded-[22px] p-5 shadow-xl space-y-4" data-admin-litige-id="{{ $litige->id }}">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pb-3 border-b admin-border-divider">
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="text-sm font-extrabold admin-text-main">
                            {{ __('Litige #:id', ['id' => $litige->id]) }} • Colis #{{ $litige->sous_commande_id }}
                            ({{ $sc?->commande?->reference }})
                        </span>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $lBadge }}">{{ $litige->statut }}</span>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold admin-glass-subtle admin-text-muted">{{ __('Par : :who', ['who' => $litige->ouvert_par]) }}</span>
                    </div>
                    <p class="text-xs admin-text-muted mt-0.5">
                        Client : {{ $sc?->commande?->client ? trim("{$sc->commande->client->prenom} {$sc->commande->client->nom}") : '-' }}
                        • Vendeur : {{ $sc?->vendeur ? trim("{$sc->vendeur->prenom} {$sc->vendeur->nom}") : '-' }}
                    </p>
                </div>

                <div class="text-right">
                    <div class="text-lg font-black text-amber-700 dark:text-amber-300">
                        {{ number_format((int) ($sc?->montant ?? 0), 0, ',', ' ') }} FCFA
                    </div>
                </div>
            </div>

            <div class="p-3.5 rounded-xl admin-glass-subtle text-xs">
                <span class="font-bold admin-text-main">{{ __('Motif :') }}</span>
                <span class="admin-text-sub">{{ $litige->motif }}</span>
            </div>

            @if(in_array($litige->statut, ['ouvert', 'en_cours'], true))
                <form action="{{ route('admin.litiges.resoudre', $litige) }}" method="POST" class="space-y-3 pt-1">
                    @csrf
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-[11px] font-bold admin-text-sub mb-1">{{ __('Décision d\'arbitrage') }}</label>
                            <select name="issue" required class="admin-glass-input w-full rounded-xl px-3 py-2 text-xs font-bold">
                                <option value="resolu_remboursement">{{ __('Rembourser le client sur sa carte Stripe (+ restauration stock)') }}</option>
                                <option value="resolu_liberation">{{ __('Libérer les fonds vers le solde disponible du vendeur') }}</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-[11px] font-bold admin-text-sub mb-1">{{ __('Note explicative de décision') }}</label>
                            <input type="text" name="resolution" required minlength="5" placeholder="{{ __('Justification de la décision admin...') }}"
                                   class="admin-glass-input w-full rounded-xl px-3 py-2 text-xs" />
                        </div>
                    </div>

                    <button type="submit" id="btn-resolve-litige-{{ $litige->id }}"
                            class="px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold cursor-pointer shadow transition">
                        {{ __('Appliquer la décision et clôturer le litige') }}
                    </button>
                </form>
            @else
                <p class="text-xs font-bold text-emerald-700 dark:text-emerald-300">
                    {{ __('Clôturé le :date • Décision : :res', ['date' => $litige->resolu_at?->format('d/m/Y à H:i'), 'res' => $litige->resolution]) }}
                </p>
            @endif
        </div>
    @empty
        <div class="admin-glass-panel rounded-[22px] p-10 text-center text-xs admin-text-muted">
            {{ __('Aucun litige enregistré.') }}
        </div>
    @endforelse

    <div>{{ $litiges->links() }}</div>
</div>
@endsection
