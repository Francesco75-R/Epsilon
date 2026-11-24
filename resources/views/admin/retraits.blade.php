@extends('layouts.admin', ['activeSection' => 'retraits'])

@section('title', __('Retraits vendeurs | Admin Finances'))

@section('content')
<div class="space-y-5">
    <x-dashboard.page-header
        :title="__('Retraits vendeurs (Virement bancaire)')"
        :subtitle="__('Approuvez les demandes, exécutez le virement bancaire sur le RIB déchiffré puis renseignez la référence du virement.')">
        <x-dashboard.tabs :tabs="[
            ['href' => route('admin.retraits'), 'active' => $statutFilter === '', 'label' => __('Tout') . ' (' . ($stats['demande'] + $stats['approuve'] + $stats['paye'] + $stats['rejete']) . ')'],
            ['href' => route('admin.retraits', ['statut' => 'demande']), 'active' => $statutFilter === 'demande', 'label' => __('Demandes') . ' (' . $stats['demande'] . ')'],
            ['href' => route('admin.retraits', ['statut' => 'approuve']), 'active' => $statutFilter === 'approuve', 'label' => __('À virer') . ' (' . $stats['approuve'] . ')'],
            ['href' => route('admin.retraits', ['statut' => 'paye']), 'active' => $statutFilter === 'paye', 'label' => __('Payés') . ' (' . $stats['paye'] . ')'],
        ]" />
    </x-dashboard.page-header>

    <div class="space-y-4">
        @forelse($payouts as $p)
                @php
                    $pTone = match($p->statut) {
                        'paye' => 'emerald',
                        'approuve' => 'sky',
                        'rejete' => 'rose',
                        default => 'amber',
                    };
                    $ribModifiedHours = null;
                    if ($p->compteBancaire && $p->compteBancaire->updated_at && $p->created_at && $p->compteBancaire->updated_at->greaterThan($p->created_at)) {
                        $ribModifiedHours = max(0, (int) $p->compteBancaire->updated_at->diffInHours(now()));
                    }
                    $orderRef = $p->sousCommande?->commande?->reference;
                @endphp
                <x-dashboard.card class="space-y-4" data-admin-payout-id="{{ $p->id }}">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pb-3 border-b admin-border-divider">
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="text-sm font-extrabold admin-text-main">
                                    {{ $p->user ? trim("{$p->user->prenom} {$p->user->nom}") : '-' }}
                                </span>
                                @if($p->auto)
                                    <x-dashboard.badge tone="sky" icon="autorenew">{{ __('Auto') }}</x-dashboard.badge>
                                @endif
                                <x-dashboard.badge :tone="$pTone" icon="payments">{{ ucfirst($p->statut) }}</x-dashboard.badge>
                                @if(!is_null($ribModifiedHours))
                                    <x-dashboard.badge tone="amber" icon="history">{{ __('RIB modifié il y a :h h', ['h' => $ribModifiedHours]) }}</x-dashboard.badge>
                                @endif
                            </div>
                            <p class="text-xs admin-text-muted mt-0.5">
                                {{ $p->user?->email }}
                                @if($orderRef)
                                    • {{ $orderRef }}
                                @endif
                                • {{ __('Demandé le :date', ['date' => $p->created_at?->format('d/m/Y à H:i')]) }}
                            </p>
                        </div>

                    <div class="text-right">
                        <div class="text-xl font-black text-emerald-700 dark:text-emerald-300">{{ number_format((int) $p->montant, 0, ',', ' ') }} FCFA</div>
                    </div>
                </div>

                <div class="p-3.5 rounded-xl shell-chip text-xs space-y-1">
                    <div class="text-[10px] uppercase tracking-wider font-extrabold text-amber-800 dark:text-amber-300">
                        {{ __('Coordonnées bancaires complètes (Visibles Admin uniquement)') }}
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                        <div><span class="admin-text-muted">{{ __('Banque :') }}</span> <strong class="admin-text-main">{{ $p->compteBancaire?->nom_banque ?? '-' }} ({{ $p->compteBancaire?->pays ?? '-' }})</strong></div>
                        <div><span class="admin-text-muted">{{ __('Titulaire :') }}</span> <strong class="admin-text-main">{{ $p->compteBancaire?->titulaire ?? '-' }}</strong></div>
                        <div><span class="admin-text-muted">{{ __('RIB / IBAN :') }}</span> <strong class="font-mono admin-text-main select-all">{{ $p->rib_snapshot }}</strong></div>
                    </div>
                </div>

                @if($p->statut === 'demande')
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <form action="{{ route('admin.retraits.approuver', $p) }}" method="POST">
                            @csrf
                            <button type="submit" id="btn-approve-payout-{{ $p->id }}"
                                    class="px-4 min-h-[44px] py-2 rounded-xl bg-sky-700 hover:bg-sky-800 text-white text-xs font-bold cursor-pointer transition shadow">
                                {{ __('Approuver le retrait') }}
                            </button>
                        </form>

                        <form action="{{ route('admin.retraits.rejeter', $p) }}" method="POST" class="flex flex-wrap items-center gap-2">
                            @csrf
                            <input type="text" name="motif_rejet" required minlength="5" placeholder="{{ __('Motif du rejet (ex : RIB incorrect)') }}"
                                   class="shell-input min-h-[44px] rounded-xl px-3 py-2 text-xs w-64" />
                            <button type="submit" id="btn-reject-payout-{{ $p->id }}"
                                    class="px-3.5 min-h-[44px] py-2 rounded-xl bg-rose-700 hover:bg-rose-800 text-white text-xs font-bold cursor-pointer transition">
                                {{ __('Rejeter & restituer') }}
                            </button>
                        </form>
                    </div>
                @elseif($p->statut === 'approuve')
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <form action="{{ route('admin.retraits.payer', $p) }}" method="POST" class="flex flex-wrap items-center gap-2">
                            @csrf
                            <input type="text" name="reference_virement" required minlength="3" placeholder="{{ __('Référence du virement bancaire (ex : VIR-2026-001)') }}"
                                   class="shell-input min-h-[44px] rounded-xl px-3 py-2 text-xs font-mono w-72" />
                            <button type="submit" id="btn-pay-payout-{{ $p->id }}"
                                    class="px-4 min-h-[44px] py-2 rounded-xl bg-[#047857] hover:bg-[#065f46] text-white text-xs font-bold cursor-pointer transition shadow">
                                {{ __('Marquer comme payé') }}
                            </button>
                        </form>

                        <form action="{{ route('admin.retraits.rejeter', $p) }}" method="POST" class="flex flex-wrap items-center gap-2">
                            @csrf
                            <input type="text" name="motif_rejet" required minlength="5" placeholder="{{ __('Motif du rejet') }}"
                                   class="shell-input min-h-[44px] rounded-xl px-3 py-2 text-xs w-56" />
                            <button type="submit" class="px-3 min-h-[44px] py-2 rounded-xl bg-rose-700 hover:bg-rose-800 text-white text-xs font-bold cursor-pointer">
                                {{ __('Rejeter') }}
                            </button>
                        </form>
                    </div>
                @elseif($p->statut === 'paye')
                    <p class="text-xs font-bold text-emerald-700 dark:text-emerald-300">
                        {{ __('Virement effectué le :date • Référence : :ref', ['date' => $p->traite_at?->format('d/m/Y à H:i'), 'ref' => $p->reference_virement]) }}
                    </p>
                @else
                    <p class="text-xs font-bold text-rose-700 dark:text-rose-300">
                        {{ __('Rejeté le :date • Motif : :motif', ['date' => $p->traite_at?->format('d/m/Y à H:i'), 'motif' => $p->motif_rejet]) }}
                    </p>
                @endif
            </x-dashboard.card>
        @empty
            <x-dashboard.empty icon="account_balance_wallet" :title="__('Aucune demande de retrait bancaire.')" />
        @endforelse

        <div>{{ $payouts->links() }}</div>
    </div>
</div>
@endsection
