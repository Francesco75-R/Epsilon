@extends('layouts.admin', ['activeSection' => 'litiges'])

@section('title', __('Gestion des litiges | Admin Finances'))

@section('content')
<div class="space-y-5">
    <x-dashboard.page-header
        :title="__('Litiges Séquestre')"
        :subtitle="__('Arbitrez les litiges ouverts : remboursement carte Stripe du client (avec restauration du stock) ou libération vers le vendeur.')">
        <x-dashboard.tabs :tabs="[
            ['href' => route('admin.litiges'), 'active' => $statutFilter === '', 'label' => __('Tout')],
            ['href' => route('admin.litiges', ['statut' => 'ouvert']), 'active' => $statutFilter === 'ouvert', 'label' => __('Ouverts') . ' (' . $stats['ouverts'] . ')'],
            ['href' => route('admin.litiges', ['statut' => 'resolu_remboursement']), 'active' => $statutFilter === 'resolu_remboursement', 'label' => __('Remboursés') . ' (' . $stats['resolus_remboursement'] . ')'],
            ['href' => route('admin.litiges', ['statut' => 'resolu_liberation']), 'active' => $statutFilter === 'resolu_liberation', 'label' => __('Libérés') . ' (' . $stats['resolus_liberation'] . ')'],
        ]" />
    </x-dashboard.page-header>

    <div class="space-y-4">
        @forelse($litiges as $litige)
            @php
                $sc = $litige->sousCommande;
                $lTone = match($litige->statut) {
                    'resolu_remboursement' => 'sky',
                    'resolu_liberation' => 'emerald',
                    default => 'rose',
                };
            @endphp
            <x-dashboard.card class="space-y-4" data-admin-litige-id="{{ $litige->id }}">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pb-3 border-b admin-border-divider">
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="text-sm font-extrabold admin-text-main">
                                {{ $sc?->commande?->reference ?? '-' }} • {{ $sc?->vendeur ? trim("{$sc->vendeur->prenom} {$sc->vendeur->nom}") : '-' }}
                            </span>
                            <x-dashboard.badge :tone="$lTone" icon="gavel">{{ $litige->statut }}</x-dashboard.badge>
                            <x-dashboard.badge tone="neutral">{{ __('Par : :who', ['who' => $litige->ouvert_par]) }}</x-dashboard.badge>
                        </div>
                        <p class="text-xs admin-text-muted mt-0.5">
                            Client : {{ $sc?->commande?->client ? trim("{$sc->commande->client->prenom} {$sc->commande->client->nom}") : '-' }}
                            • Vendeur : {{ $sc?->vendeur ? trim("{$sc->vendeur->prenom} {$sc->vendeur->nom}") : '-' }}
                        </p>
                    </div>

                    <div class="text-right">
                        <div class="text-lg font-black text-amber-800 dark:text-amber-300">
                            {{ number_format((int) ($sc?->montant ?? 0), 0, ',', ' ') }} FCFA
                        </div>
                    </div>
                </div>

                <div class="p-3.5 rounded-xl shell-chip text-xs">
                    <span class="font-bold admin-text-main">{{ __('Motif :') }}</span>
                    <span class="admin-text-sub">{{ $litige->motif }}</span>
                </div>

                @if(in_array($litige->statut, ['ouvert', 'en_cours'], true))
                    <form action="{{ route('admin.litiges.resoudre', $litige) }}" method="POST" class="space-y-3 pt-1">
                        @csrf
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                            <div>
                                <label class="block text-[11px] font-bold admin-text-sub mb-1">{{ __('Décision d\'arbitrage') }}</label>
                                <select name="issue" required class="shell-input w-full min-h-[44px] rounded-xl px-3 py-2 text-xs font-bold">
                                    <option value="resolu_remboursement">{{ __('Rembourser le client sur sa carte Stripe (+ restauration stock)') }}</option>
                                    <option value="resolu_liberation">{{ __('Libérer les fonds vers le solde disponible du vendeur') }}</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-bold admin-text-sub mb-1">{{ __('Note explicative de décision') }}</label>
                                <input type="text" name="resolution" required minlength="5" placeholder="{{ __('Justification de la décision admin...') }}"
                                       class="shell-input w-full min-h-[44px] rounded-xl px-3 py-2 text-xs" />
                            </div>
                        </div>

                        <button type="submit" id="btn-resolve-litige-{{ $litige->id }}"
                                class="px-4 min-h-[44px] py-2 rounded-xl bg-[#047857] hover:bg-[#065f46] text-white text-xs font-bold cursor-pointer shadow transition">
                            {{ __('Appliquer la décision et clôturer le litige') }}
                        </button>
                    </form>
                @else
                    <p class="text-xs font-bold text-emerald-700 dark:text-emerald-300">
                        {{ __('Clôturé le :date • Décision : :res', ['date' => $litige->resolu_at?->format('d/m/Y à H:i'), 'res' => $litige->resolution]) }}
                    </p>
                @endif
            </x-dashboard.card>
        @empty
            <x-dashboard.empty icon="gavel" :title="__('Aucun litige enregistré.')" />
        @endforelse

        <div>{{ $litiges->links() }}</div>
    </div>
</div>
@endsection
