@extends('layouts.dashboard', ['activeSection' => 'portefeuille'])

@section('title', __('Portefeuille Vendeur') . ' - Epsilon Marketplace')

@section('content')
<div class="space-y-6">
    @if(session('warning'))
    <div class="client-glass-panel rounded-2xl p-4 border-l-4 border-amber-500 flex items-start gap-3">
        <span class="material-symbols-outlined text-amber-500 text-[22px] mt-0.5">warning</span>
        <p class="text-xs sm:text-sm font-semibold client-text-main">{{ session('warning') }}</p>
    </div>
    @endif

    <!-- En-tête -->
    <div class="client-glass-panel rounded-2xl p-5 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold client-text-main tracking-tight">{{ __('Portefeuille & Virements Bancaires') }}</h1>
            <p class="text-xs sm:text-sm client-text-sub mt-1">
                {{ __('Gérez vos soldes sous séquestre Stripe, enregistrez votre RIB bancaire chiffré et suivez vos demandes de virement.') }}
            </p>
        </div>
        <a href="{{ route('portefeuille.journal') }}" class="px-4 py-2.5 rounded-xl bg-[#047857] hover:bg-[#065f46] text-white text-xs font-bold inline-flex items-center gap-1.5 shadow transition">
            <span class="material-symbols-outlined text-[18px]">menu_book</span>
            <span>{{ __('Journal du portefeuille') }}</span>
        </a>
    </div>

    <!-- 3 Compartiments Portefeuille -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="client-glass-panel rounded-2xl p-5 shadow-sm">
            <div class="text-xs font-bold uppercase tracking-wider client-text-muted">{{ __('Sous séquestre') }}</div>
            <div id="wallet-sequestre" class="text-2xl font-black text-amber-700 dark:text-amber-300 mt-1">
                {{ number_format((int) $wallet->solde_sequestre, 0, ',', ' ') }} FCFA
            </div>
            <p class="text-[11px] client-text-sub mt-1">{{ __('Libéré dès validation du code client à la livraison.') }}</p>
        </div>

        <div class="client-glass-panel rounded-2xl p-5 shadow-sm border-emerald-500/30">
            <div class="text-xs font-bold uppercase tracking-wider client-text-muted">{{ __('Disponible au virement') }}</div>
            <div id="wallet-disponible" class="text-2xl font-black text-emerald-700 dark:text-emerald-300 mt-1">
                {{ number_format((int) $wallet->solde_disponible, 0, ',', ' ') }} FCFA
            </div>
            <p class="text-[11px] client-text-sub mt-1">{{ __('Seuil minimum de retrait : :min FCFA.', ['min' => number_format($retraitMinimum, 0, ',', ' ')]) }}</p>
        </div>

        <div class="client-glass-panel rounded-2xl p-5 shadow-sm">
            <div class="text-xs font-bold uppercase tracking-wider client-text-muted">{{ __('Retrait en cours') }}</div>
            <div id="wallet-retrait" class="text-2xl font-black text-sky-700 dark:text-sky-300 mt-1">
                {{ number_format((int) $wallet->solde_retrait_en_cours, 0, ',', ' ') }} FCFA
            </div>
            <p class="text-[11px] client-text-sub mt-1">{{ __('Virements en attente d\'approbation ou d\'exécution admin.') }}</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Comptes Bancaires (RIB Chiffré, Masqué à l'écran) -->
        <div class="lg:col-span-6 client-glass-panel rounded-2xl p-5 shadow-sm space-y-4">
            <div class="flex items-center justify-between gap-2">
                <h2 class="text-base font-extrabold client-text-main flex items-center gap-2">
                    <span class="material-symbols-outlined text-emerald-500 text-[20px]">account_balance</span>
                    <span>{{ __('Mes comptes bancaires (RIB)') }}</span>
                </h2>
                <span class="text-[10px] font-bold px-2.5 py-0.5 rounded-full bg-emerald-500/15 text-emerald-800 dark:text-emerald-300 border border-emerald-500/30">
                    {{ __('Chiffrement AES') }}
                </span>
            </div>

            @if($hasPendingPayout)
                <div class="p-3 rounded-xl bg-amber-500/15 border border-amber-500/30 text-xs font-semibold text-amber-800 dark:text-amber-200">
                    {{ __('Modification et suppression des RIB verrouillées pendant le traitement de votre demande de virement en cours.') }}
                </div>
            @endif

            <div class="space-y-2.5">
                @forelse($comptes as $compte)
                    <div class="client-glass-subtle rounded-xl p-3.5 space-y-2.5" data-rib-id="{{ $compte->id }}">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <div class="text-xs font-extrabold client-text-main">{{ $compte->nom_banque }} • {{ $compte->pays }}</div>
                                <div class="text-xs font-mono font-bold text-emerald-700 dark:text-emerald-300 mt-0.5">{{ $compte->maskedRib() }}</div>
                                <div class="text-[11px] client-text-muted">{{ __('Titulaire : :name', ['name' => $compte->titulaire]) }}</div>
                            </div>

                            @if(!$hasPendingPayout)
                            <form action="{{ route('portefeuille.rib.destroy', $compte) }}" method="POST" onsubmit="return confirm('{{ __('Supprimer ce compte bancaire ?') }}')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-600/15 hover:bg-rose-600 hover:text-white text-rose-700 dark:text-rose-300 text-[11px] font-bold cursor-pointer transition">
                                    {{ __('Supprimer') }}
                                </button>
                            </form>
                            @endif
                        </div>

                        @if(!$hasPendingPayout)
                        <details class="text-xs">
                            <summary class="cursor-pointer font-bold text-sky-700 dark:text-sky-300 hover:underline select-none">
                                {{ __('Modifier ce RIB') }}
                            </summary>
                            <form action="{{ route('portefeuille.rib.update', $compte) }}" method="POST" class="mt-2.5 grid grid-cols-1 sm:grid-cols-2 gap-2">
                                @csrf
                                @method('PUT')
                                <input type="text" name="titulaire" value="{{ $compte->titulaire }}" required placeholder="{{ __('Titulaire') }}" class="client-glass-input rounded-lg px-3 py-1.5 text-xs" />
                                <input type="text" name="nom_banque" value="{{ $compte->nom_banque }}" required placeholder="{{ __('Banque') }}" class="client-glass-input rounded-lg px-3 py-1.5 text-xs" />
                                <input type="text" name="rib" required placeholder="{{ __('Nouveau RIB / IBAN complet') }}" class="client-glass-input rounded-lg px-3 py-1.5 text-xs font-mono sm:col-span-2" />
                                <input type="text" name="pays" value="{{ $compte->pays }}" required placeholder="{{ __('Pays') }}" class="client-glass-input rounded-lg px-3 py-1.5 text-xs" />
                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-[#047857] hover:bg-[#065f46] text-white text-xs font-bold cursor-pointer">
                                    {{ __('Enregistrer') }}
                                </button>
                            </form>
                        </details>
                        @endif
                    </div>
                @empty
                    <p class="text-xs client-text-muted py-3">{{ __('Aucun compte bancaire enregistré.') }}</p>
                @endforelse
            </div>

            <form action="{{ route('portefeuille.rib.store') }}" method="POST" id="form-add-rib" class="pt-3 border-t client-border-divider space-y-3">
                @csrf
                <h3 class="text-xs font-extrabold uppercase tracking-wider client-text-sub">{{ __('Ajouter un compte bancaire') }}</h3>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <input type="text" name="titulaire" required placeholder="{{ __('Nom du titulaire du compte') }}" class="client-glass-input rounded-xl px-3.5 py-2 text-xs outline-none focus:border-emerald-400" />
                    <input type="text" name="nom_banque" required placeholder="{{ __('Nom de la banque (ex : Ecobank, Orabank...)') }}" class="client-glass-input rounded-xl px-3.5 py-2 text-xs outline-none focus:border-emerald-400" />
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <input type="text" name="rib" required minlength="8" placeholder="{{ __('RIB / IBAN complet') }}" class="sm:col-span-2 client-glass-input rounded-xl px-3.5 py-2 text-xs font-mono outline-none focus:border-emerald-400" />
                    <input type="text" name="pays" value="Togo" required placeholder="{{ __('Pays') }}" class="client-glass-input rounded-xl px-3.5 py-2 text-xs outline-none focus:border-emerald-400" />
                </div>
                <button type="submit" id="btn-save-rib" class="w-full py-2.5 px-4 rounded-xl client-glass-subtle client-text-main hover:border-emerald-500/40 font-bold text-xs cursor-pointer transition">
                    {{ __('Enregistrer le RIB bancaire') }}
                </button>
            </form>
        </div>

        <!-- Demande de Virement Bancaire -->
        <div class="lg:col-span-6 client-glass-panel rounded-2xl p-5 shadow-sm space-y-4">
            <h2 class="text-base font-extrabold client-text-main flex items-center gap-2">
                <span class="material-symbols-outlined text-sky-500 text-[20px]">payments</span>
                <span>{{ __('Demander un virement bancaire') }}</span>
            </h2>

            <form action="{{ route('portefeuille.withdraw') }}" method="POST" id="form-withdraw-bank" class="space-y-4">
                @csrf
                <div>
                    <label for="withdraw-rib-id" class="block text-xs font-bold client-text-sub mb-1.5">{{ __('Compte bancaire destinataire') }}</label>
                    <select name="compte_bancaire_id" id="withdraw-rib-id" required class="client-glass-input w-full rounded-xl px-3.5 py-2.5 text-xs outline-none focus:border-emerald-400">
                        <option value="">{{ __('-- Choisir un compte bancaire --') }}</option>
                        @foreach($comptes as $compte)
                            <option value="{{ $compte->id }}">{{ $compte->nom_banque }} ({{ $compte->maskedRib() }})</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="withdraw-amount" class="block text-xs font-bold client-text-sub mb-1.5">
                        {{ __('Montant à virer (FCFA • minimum :min)', ['min' => number_format($retraitMinimum, 0, ',', ' ')]) }}
                    </label>
                    <input type="number" name="montant" id="withdraw-amount" min="{{ $retraitMinimum }}" step="1" required
                           value="{{ max($retraitMinimum, (int) $wallet->solde_disponible) }}"
                           class="client-glass-input w-full rounded-xl px-3.5 py-2.5 text-sm font-bold outline-none focus:border-emerald-400" />
                </div>

                <button type="submit" id="btn-request-withdraw"
                        class="w-full py-3 px-4 rounded-xl bg-[#047857] hover:bg-[#065f46] text-white font-bold text-sm shadow transition cursor-pointer flex items-center justify-center gap-2">
                    <span class="material-symbols-outlined text-[19px]">send</span>
                    <span>{{ __('Soumettre la demande de virement') }}</span>
                </button>
            </form>

            <!-- Historique Virements -->
            <div class="pt-4 border-t client-border-divider space-y-2.5">
                <h3 class="text-xs font-extrabold uppercase tracking-wider client-text-sub">{{ __('Suivi de mes virements') }}</h3>
                @forelse($payouts as $p)
                    @php
                        $pBadge = match($p->statut) {
                            'paye' => 'text-emerald-800 dark:text-emerald-300 bg-emerald-500/15 border-emerald-500/30',
                            'approuve' => 'text-sky-800 dark:text-sky-300 bg-sky-500/15 border-sky-500/30',
                            'rejete' => 'text-rose-800 dark:text-rose-300 bg-rose-500/15 border-rose-500/30',
                            default => 'text-amber-800 dark:text-amber-300 bg-amber-500/15 border-amber-500/30',
                        };
                    @endphp
                    <div class="client-glass-subtle rounded-xl p-3 space-y-1" data-payout-id="{{ $p->id }}">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-extrabold client-text-main">
                                #{{ $p->id }} • {{ number_format((int) $p->montant, 0, ',', ' ') }} FCFA
                            </span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold border {{ $pBadge }}">{{ ucfirst($p->statut) }}</span>
                        </div>
                        <div class="text-[11px] client-text-muted flex flex-wrap items-center justify-between gap-2">
                            <span>RIB : {{ $p->maskedRibSnapshot() }}</span>
                            <span>{{ $p->created_at?->format('d/m/Y H:i') }}</span>
                        </div>
                        @if($p->reference_virement)
                            <div class="text-[11px] font-bold text-emerald-700 dark:text-emerald-300">
                                {{ __('Réf. virement : :ref', ['ref' => $p->reference_virement]) }}
                            </div>
                        @endif
                        @if($p->motif_rejet)
                            <div class="text-[11px] font-bold text-rose-700 dark:text-rose-300">
                                {{ __('Motif rejet : :motif', ['motif' => $p->motif_rejet]) }}
                            </div>
                        @endif
                    </div>
                @empty
                    <p class="text-xs client-text-muted">{{ __('Aucune demande de virement enregistrée.') }}</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
