@extends('layouts.admin', ['activeSection' => 'retraits'])

@section('title', __('Retraits vendeurs | Admin Finances'))

@section('content')
<div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-extrabold admin-text-main tracking-tight">{{ __('Retraits vendeurs (Virement bancaire)') }}</h1>
        <p class="text-xs sm:text-sm admin-text-sub mt-1">
            {{ __('Approuvez les demandes, exécutez le virement bancaire sur le RIB déchiffré puis renseignez la référence du virement.') }}
        </p>
    </div>

    <div class="flex flex-wrap items-center gap-2 text-xs">
        <a href="{{ route('admin.retraits') }}" class="px-3 py-1.5 rounded-full font-bold {{ $statutFilter === '' ? 'bg-blue-700 text-white' : 'admin-glass-subtle admin-text-sub' }}">
            {{ __('Tout') }} ({{ $stats['demande'] + $stats['approuve'] + $stats['paye'] + $stats['rejete'] }})
        </a>
        <a href="{{ route('admin.retraits', ['statut' => 'demande']) }}" class="px-3 py-1.5 rounded-full font-bold {{ $statutFilter === 'demande' ? 'bg-amber-600 text-white' : 'admin-glass-subtle admin-text-sub' }}">
            {{ __('Demandes') }} ({{ $stats['demande'] }})
        </a>
        <a href="{{ route('admin.retraits', ['statut' => 'approuve']) }}" class="px-3 py-1.5 rounded-full font-bold {{ $statutFilter === 'approuve' ? 'bg-sky-600 text-white' : 'admin-glass-subtle admin-text-sub' }}">
            {{ __('À virer') }} ({{ $stats['approuve'] }})
        </a>
        <a href="{{ route('admin.retraits', ['statut' => 'paye']) }}" class="px-3 py-1.5 rounded-full font-bold {{ $statutFilter === 'paye' ? 'bg-emerald-700 text-white' : 'admin-glass-subtle admin-text-sub' }}">
            {{ __('Payés') }} ({{ $stats['paye'] }})
        </a>
    </div>
</div>

<div class="space-y-4">
    @forelse($payouts as $p)
        @php
            $pBadge = match($p->statut) {
                'paye' => 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border-emerald-500/30',
                'approuve' => 'bg-sky-500/15 text-sky-700 dark:text-sky-300 border-sky-500/30',
                'rejete' => 'bg-rose-500/15 text-rose-700 dark:text-rose-300 border-rose-500/30',
                default => 'bg-amber-500/15 text-amber-800 dark:text-amber-300 border-amber-500/30',
            };
        @endphp
        <div class="admin-glass-panel rounded-[22px] p-5 shadow-xl space-y-4" data-admin-payout-id="{{ $p->id }}">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pb-3 border-b admin-border-divider">
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <span class="text-sm font-extrabold admin-text-main">
                            {{ __('Retrait #:id', ['id' => $p->id]) }} • {{ $p->user ? trim("{$p->user->prenom} {$p->user->nom}") : '-' }}
                        </span>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $pBadge }}">{{ ucfirst($p->statut) }}</span>
                    </div>
                    <p class="text-xs admin-text-muted mt-0.5">{{ $p->user?->email }} • Demandé le {{ $p->created_at?->format('d/m/Y à H:i') }}</p>
                </div>

                <div class="text-right">
                    <div class="text-xl font-black text-emerald-700 dark:text-emerald-300">{{ number_format((int) $p->montant, 0, ',', ' ') }} FCFA</div>
                </div>
            </div>

            <!-- RIB complet déchiffré (Admin uniquement) -->
            <div class="p-3.5 rounded-xl admin-glass-subtle text-xs space-y-1">
                <div class="text-[10px] uppercase tracking-wider font-extrabold text-amber-700 dark:text-amber-300">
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
                                class="px-4 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold cursor-pointer transition shadow">
                            {{ __('Approuver le retrait') }}
                        </button>
                    </form>

                    <form action="{{ route('admin.retraits.rejeter', $p) }}" method="POST" class="flex flex-wrap items-center gap-2">
                        @csrf
                        <input type="text" name="motif_rejet" required minlength="5" placeholder="{{ __('Motif du rejet (ex : RIB incorrect)') }}"
                               class="admin-glass-input rounded-xl px-3 py-2 text-xs w-64" />
                        <button type="submit" id="btn-reject-payout-{{ $p->id }}"
                                class="px-3.5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold cursor-pointer transition">
                            {{ __('Rejeter & restituer') }}
                        </button>
                    </form>
                </div>
            @elseif($p->statut === 'approuve')
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <form action="{{ route('admin.retraits.payer', $p) }}" method="POST" class="flex flex-wrap items-center gap-2">
                        @csrf
                        <input type="text" name="reference_virement" required minlength="3" placeholder="{{ __('Référence du virement bancaire (ex : VIR-2026-001)') }}"
                               class="admin-glass-input rounded-xl px-3 py-2 text-xs font-mono w-72" />
                        <button type="submit" id="btn-pay-payout-{{ $p->id }}"
                                class="px-4 py-2 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold cursor-pointer transition shadow">
                            {{ __('Marquer comme payé') }}
                        </button>
                    </form>

                    <form action="{{ route('admin.retraits.rejeter', $p) }}" method="POST" class="flex flex-wrap items-center gap-2">
                        @csrf
                        <input type="text" name="motif_rejet" required minlength="5" placeholder="{{ __('Motif du rejet') }}"
                               class="admin-glass-input rounded-xl px-3 py-2 text-xs w-56" />
                        <button type="submit" class="px-3 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold cursor-pointer">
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
        </div>
    @empty
        <div class="admin-glass-panel rounded-[22px] p-10 text-center text-xs admin-text-muted">
            {{ __('Aucune demande de retrait bancaire.') }}
        </div>
    @endforelse

    <div>{{ $payouts->links() }}</div>
</div>
@endsection
