@extends('layouts.dashboard', ['activeSection' => 'portefeuille'])

@section('title', __('Portefeuille Vendeur & Retraits FedaPay') . ' - Epsilon Marketplace')

@section('content')
<div class="space-y-6">
    <!-- En-tête -->
    <div class="client-glass-panel rounded-[22px] p-5 sm:p-6 shadow-xl flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <div class="w-11 h-11 rounded-2xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center flex-shrink-0">
                <span class="material-symbols-outlined text-[24px]">account_balance_wallet</span>
            </div>
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold client-text-main tracking-tight">
                    {{ __('Portefeuille Vendeur & Retraits FedaPay') }}
                </h1>
                <p class="text-xs client-text-muted mt-0.5">
                    {{ __('Suivez vos fonds sous séquestre, configurez vos comptes Flooz / TMoney / Banque et retirez votre solde disponible.') }}
                </p>
            </div>
        </div>
        <a href="{{ route('commandes.index') }}" class="px-4 py-2.5 rounded-xl client-glass-subtle client-text-main hover:text-emerald-400 text-xs font-bold inline-flex items-center gap-1.5 transition">
            <span class="material-symbols-outlined text-[17px]">local_shipping</span>
            <span>{{ __('Voir mes ventes à livrer') }}</span>
        </a>
    </div>

    <!-- 2 Cartes KPI Soldes Vendeur -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <div class="client-glass-panel rounded-[22px] p-6 shadow-xl border border-amber-500/30 flex items-center justify-between">
            <div class="space-y-1">
                <span class="text-xs font-bold uppercase tracking-wider text-amber-300 flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[17px]">lock_clock</span>
                    <span>{{ __('Solde en attente (Séquestre)') }}</span>
                </span>
                <div class="text-3xl font-black client-text-main" id="wallet-pending-balance">
                    {{ number_format((float) $user->solde_en_attente, 0, ',', ' ') }} <span class="text-sm font-bold text-amber-400">FCFA</span>
                </div>
                <p class="text-[11px] client-text-muted">
                    {{ __('Débloqué automatiquement dès validation du code à 6 chiffres ou scan du QR Code à la livraison.') }}
                </p>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-amber-500/20 text-amber-300 flex items-center justify-center flex-shrink-0">
                <span class="material-symbols-outlined text-[26px]">hourglass_top</span>
            </div>
        </div>

        <div class="client-glass-panel rounded-[22px] p-6 shadow-xl border border-emerald-500/35 flex items-center justify-between">
            <div class="space-y-1">
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-400 flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[17px]">verified</span>
                    <span>{{ __('Solde disponible (Retirable)') }}</span>
                </span>
                <div class="text-3xl font-black text-emerald-400" id="wallet-available-balance">
                    {{ number_format((float) $user->solde_disponible, 0, ',', ' ') }} <span class="text-sm font-bold">FCFA</span>
                </div>
                <p class="text-[11px] client-text-muted">
                    {{ __('Disponible immédiatement pour un retrait vers Moov (Flooz), Mixx by Yas (TMoney) ou Banque.') }}
                </p>
            </div>
            <div class="w-12 h-12 rounded-2xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center flex-shrink-0">
                <span class="material-symbols-outlined text-[26px]">payments</span>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Formulaire A : Coordonnées de paiement Vendeur -->
        <div class="lg:col-span-6 client-glass-panel rounded-[22px] p-5 sm:p-6 shadow-xl space-y-5">
            <h2 class="text-base font-extrabold client-text-main border-b client-border-divider pb-3 flex items-center gap-2">
                <span class="material-symbols-outlined text-emerald-400 text-[20px]">contact_phone</span>
                <span>{{ __('Coordonnées de réception Vendeur') }}</span>
            </h2>

            <form action="{{ route('portefeuille.methods.store') }}" method="POST" class="space-y-4" id="payout-method-form">
                @csrf

                <div>
                    <label for="method-type-select" class="block text-xs font-bold uppercase tracking-wider client-text-muted mb-1.5">
                        {{ __('Mode de réception') }} <span class="text-rose-400">*</span>
                    </label>
                    <select id="method-type-select" name="type" onchange="toggleMethodFields(this.value)" required class="client-glass-input w-full rounded-xl px-3.5 py-2.5 text-xs sm:text-sm outline-none focus:border-emerald-400">
                        <option value="tmoney" {{ old('type', 'tmoney') === 'tmoney' ? 'selected' : '' }}>{{ __('Togocel (Mixx by Yas / TMoney)') }}</option>
                        <option value="flooz" {{ old('type') === 'flooz' ? 'selected' : '' }}>{{ __('Moov Money (Flooz)') }}</option>
                        <option value="banque" {{ old('type') === 'banque' ? 'selected' : '' }}>{{ __('Virement Bancaire (RIB / IBAN)') }}</option>
                    </select>
                </div>

                <div>
                    <label for="method-holder-input" class="block text-xs font-bold uppercase tracking-wider client-text-muted mb-1.5">
                        {{ __('Nom complet du titulaire') }} <span class="text-rose-400">*</span>
                    </label>
                    <input type="text"
                           id="method-holder-input"
                           name="nom_titulaire"
                           value="{{ old('nom_titulaire', trim($user->prenom . ' ' . $user->nom)) }}"
                           required
                           class="client-glass-input w-full rounded-xl px-3.5 py-2.5 text-xs sm:text-sm outline-none focus:border-emerald-400" />
                </div>

                <div id="field-phone-wrapper">
                    <label for="method-phone-input" class="block text-xs font-bold uppercase tracking-wider client-text-muted mb-1.5">
                        {{ __('Numéro Mobile Money Togo (+228...)') }} <span class="text-rose-400">*</span>
                    </label>
                    <input type="text"
                           id="method-phone-input"
                           name="numero_telephone"
                           value="{{ old('numero_telephone', $user->telephone && str_starts_with((string) $user->telephone, '+228') ? $user->telephone : '+228') }}"
                           placeholder="+22890123456"
                           class="client-glass-input w-full rounded-xl px-3.5 py-2.5 text-xs sm:text-sm outline-none focus:border-emerald-400" />
                </div>

                <div id="field-iban-wrapper" class="hidden">
                    <label for="method-iban-input" class="block text-xs font-bold uppercase tracking-wider client-text-muted mb-1.5">
                        {{ __('RIB / IBAN Bancaire') }} <span class="text-rose-400">*</span>
                    </label>
                    <input type="text"
                           id="method-iban-input"
                           name="rib_iban"
                           value="{{ old('rib_iban') }}"
                           placeholder="TG53..."
                           class="client-glass-input w-full rounded-xl px-3.5 py-2.5 text-xs sm:text-sm font-mono outline-none focus:border-emerald-400" />
                </div>

                <button type="submit" id="btn-save-payout-method" class="w-full py-3 px-4 rounded-xl bg-blue-600 hover:bg-blue-500 text-white font-extrabold text-xs sm:text-sm shadow transition cursor-pointer">
                    {{ __('Enregistrer mes coordonnées de paiement') }}
                </button>
            </form>

            @if($payoutMethods->isNotEmpty())
                <div class="pt-3 border-t client-border-divider space-y-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider client-text-muted block">{{ __('Comptes enregistrés') }}</span>
                    @foreach($payoutMethods as $pm)
                        <div class="p-3 rounded-xl client-glass-subtle flex items-center justify-between text-xs">
                            <div>
                                <span class="font-extrabold client-text-main">{{ $pm->typeLabel() }}</span>
                                <span class="client-text-muted">• {{ $pm->nom_titulaire }}</span>
                                <div class="text-[11px] text-emerald-400 font-mono">
                                    {{ $pm->numero_telephone ?? $pm->rib_iban }}
                                </div>
                            </div>
                            @if($pm->is_default)
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                                    {{ __('Par défaut') }}
                                </span>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Formulaire B : Retirer mes fonds & Historique Payouts -->
        <div class="lg:col-span-6 space-y-6">
            <div class="client-glass-panel rounded-[22px] p-5 sm:p-6 shadow-xl space-y-5">
                <h2 class="text-base font-extrabold client-text-main border-b client-border-divider pb-3 flex items-center gap-2">
                    <span class="material-symbols-outlined text-emerald-400 text-[20px]">send_money</span>
                    <span>{{ __('Retirer mes fonds (Payout FedaPay Sandbox)') }}</span>
                </h2>

                <form action="{{ route('portefeuille.withdraw') }}" method="POST" class="space-y-4" id="withdraw-funds-form">
                    @csrf

                    <div>
                        <label for="withdraw-method-select" class="block text-xs font-bold uppercase tracking-wider client-text-muted mb-1.5">
                            {{ __('Compte de réception') }} <span class="text-rose-400">*</span>
                        </label>
                        <select id="withdraw-method-select" name="payout_method_id" required class="client-glass-input w-full rounded-xl px-3.5 py-2.5 text-xs sm:text-sm outline-none focus:border-emerald-400">
                            @forelse($payoutMethods as $pm)
                                <option value="{{ $pm->id }}">
                                    {{ $pm->typeLabel() }} — {{ $pm->numero_telephone ?? $pm->rib_iban }} ({{ $pm->nom_titulaire }})
                                </option>
                            @empty
                                <option value="" disabled selected>{{ __('Enregistrez d\'abord une coordonnée à gauche') }}</option>
                            @endforelse
                        </select>
                    </div>

                    <div>
                        <label for="withdraw-amount-input" class="block text-xs font-bold uppercase tracking-wider client-text-muted mb-1.5">
                            {{ __('Montant à retirer (FCFA)') }} <span class="text-rose-400">*</span>
                        </label>
                        <input type="number"
                               id="withdraw-amount-input"
                               name="montant"
                               min="100"
                               max="{{ max(100, (int) $user->solde_disponible) }}"
                               step="1"
                               value="{{ old('montant', (int) $user->solde_disponible > 0 ? (int) $user->solde_disponible : '') }}"
                               required
                               placeholder="ex: 25000"
                               class="client-glass-input w-full rounded-xl px-3.5 py-2.5 text-sm font-extrabold outline-none focus:border-emerald-400" />
                    </div>

                    <button type="submit"
                            id="btn-withdraw-funds"
                            {{ $payoutMethods->isEmpty() || (float) $user->solde_disponible < 100 ? 'disabled' : '' }}
                            class="w-full py-3.5 px-4 rounded-xl bg-[#047857] hover:bg-[#059669] disabled:opacity-50 text-white font-extrabold text-xs sm:text-sm shadow-lg transition flex items-center justify-center gap-2 cursor-pointer">
                        <span class="material-symbols-outlined text-[19px]">account_balance_wallet</span>
                        <span>{{ __('Retirer mes fonds') }}</span>
                    </button>
                </form>
            </div>

            <!-- Historique des retraits -->
            <div class="client-glass-panel rounded-[22px] p-5 sm:p-6 shadow-xl space-y-4">
                <h2 class="text-base font-extrabold client-text-main border-b client-border-divider pb-3">
                    {{ __('Historique de mes retraits') }} ({{ $payouts->count() }})
                </h2>

                @if($payouts->isEmpty())
                    <p class="text-xs client-text-muted py-4 text-center">{{ __('Aucun retrait effectué pour le moment.') }}</p>
                @else
                    <div class="space-y-2.5">
                        @foreach($payouts as $po)
                            <div class="p-3.5 rounded-xl client-glass-subtle flex items-center justify-between text-xs">
                                <div>
                                    <span class="font-extrabold client-text-main">{{ number_format((float) $po->montant, 0, ',', ' ') }} FCFA</span>
                                    <span class="client-text-muted">• {{ $po->payoutMethod?->typeLabel() }}</span>
                                    <div class="text-[11px] client-text-muted">
                                        {{ $po->created_at?->format('d/m/Y H:i') }} • ID: {{ $po->fedapay_payout_id ?? $po->payout_reference }}
                                    </div>
                                </div>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                                    {{ __($po->statut) }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function toggleMethodFields(type) {
        const phoneWrap = document.getElementById('field-phone-wrapper');
        const ibanWrap = document.getElementById('field-iban-wrapper');
        if (type === 'banque') {
            phoneWrap?.classList.add('hidden');
            ibanWrap?.classList.remove('hidden');
        } else {
            phoneWrap?.classList.remove('hidden');
            ibanWrap?.classList.add('hidden');
        }
    }
    document.addEventListener('DOMContentLoaded', () => {
        const sel = document.getElementById('method-type-select');
        if (sel) toggleMethodFields(sel.value);
    });
</script>
@endpush
