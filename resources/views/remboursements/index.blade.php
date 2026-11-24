@extends('layouts.dashboard', ['activeSection' => 'remboursements'])

@section('title', __('Remboursements (Séquestre 72h)') . ' - Epsilon Marketplace')

@section('content')
<div class="space-y-6">
    <!-- En-tête -->
    <div class="client-glass-panel rounded-[22px] p-5 sm:p-6 shadow-xl flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <div class="w-11 h-11 rounded-2xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center flex-shrink-0">
                <span class="material-symbols-outlined text-[24px]">currency_exchange</span>
            </div>
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold client-text-main tracking-tight">
                    {{ __('Remboursements & Protection 72h') }}
                </h1>
                <p class="text-xs client-text-muted mt-0.5">
                    {{ __('Récupérez vos fonds sur Flooz ou Mixx by Yas (TMoney) si votre commande n\'est pas expédiée ou si le délai de 72h en livraison est dépassé.') }}
                </p>
            </div>
        </div>
        <a href="{{ route('commandes.index') }}" class="px-4 py-2.5 rounded-xl client-glass-subtle client-text-main hover:text-emerald-400 text-xs font-bold inline-flex items-center gap-1.5 transition">
            <span class="material-symbols-outlined text-[17px]">receipt_long</span>
            <span>{{ __('Voir mes commandes') }}</span>
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Colonne gauche : Formulaire de demande de remboursement -->
        <div class="lg:col-span-5 client-glass-panel rounded-[22px] p-5 sm:p-6 shadow-xl space-y-5">
            <h2 class="text-base font-extrabold client-text-main border-b client-border-divider pb-3 flex items-center gap-2">
                <span class="material-symbols-outlined text-emerald-400 text-[20px]">payments</span>
                <span>{{ __('Demander un remboursement Mobile Money') }}</span>
            </h2>

            <form action="{{ route('remboursements.store') }}" method="POST" class="space-y-4" id="refund-request-form">
                @csrf

                <div>
                    <label for="refund-sc-select" class="block text-xs font-bold uppercase tracking-wider client-text-muted mb-1.5">
                        {{ __('Sous-commande concernée') }}
                    </label>
                    <select id="refund-sc-select" name="sous_commande_id" onchange="syncRefundCodeFromSelect(this)" class="client-glass-input w-full rounded-xl px-3.5 py-2.5 text-xs sm:text-sm outline-none focus:border-emerald-400">
                        <option value="">{{ __('-- Sélectionner une sous-commande (ou saisir le code ci-dessous) --') }}</option>
                        @foreach($sousCommandes as $sc)
                            @php $elig = $sc->refundEligibility(); @endphp
                            <option value="{{ $sc->id }}" data-code="{{ $sc->delivery_code }}">
                                #{{ $sc->id }} • {{ $sc->commande?->reference }} ({{ number_format((float) $sc->montant_vendeur, 0, ',', ' ') }} FCFA — {{ __($sc->statut) }}{{ $elig['eligible'] ? ' ✓' : '' }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="refund-code-input" class="block text-xs font-bold uppercase tracking-wider client-text-muted mb-1.5">
                        {{ __('Code de livraison à 6 chiffres') }}
                    </label>
                    <input type="text"
                           id="refund-code-input"
                           name="delivery_code"
                           value="{{ old('delivery_code') }}"
                           maxlength="10"
                           placeholder="ex: 482910"
                           class="client-glass-input w-full rounded-xl px-3.5 py-2.5 text-sm font-mono font-bold tracking-widest outline-none focus:border-emerald-400" />
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider client-text-muted mb-1.5">
                        {{ __('Opérateur Mobile Money') }} <span class="text-rose-400">*</span>
                    </label>
                    <div class="grid grid-cols-2 gap-3">
                        <label class="p-3 rounded-xl client-glass-subtle flex items-center gap-2.5 cursor-pointer hover:border-emerald-400/50">
                            <input type="radio" name="operateur" value="tmoney" {{ old('operateur', 'tmoney') === 'tmoney' ? 'checked' : '' }} required class="text-emerald-500 focus:ring-emerald-400">
                            <span class="text-xs font-bold client-text-main">{{ __('Mixx by Yas (TMoney)') }}</span>
                        </label>
                        <label class="p-3 rounded-xl client-glass-subtle flex items-center gap-2.5 cursor-pointer hover:border-emerald-400/50">
                            <input type="radio" name="operateur" value="flooz" {{ old('operateur') === 'flooz' ? 'checked' : '' }} required class="text-emerald-500 focus:ring-emerald-400">
                            <span class="text-xs font-bold client-text-main">{{ __('Moov Money (Flooz)') }}</span>
                        </label>
                    </div>
                </div>

                <div>
                    <label for="refund-phone-input" class="block text-xs font-bold uppercase tracking-wider client-text-muted mb-1.5">
                        {{ __('Numéro de réception togolais (+228...)') }} <span class="text-rose-400">*</span>
                    </label>
                    <input type="text"
                           id="refund-phone-input"
                           name="numero_reception"
                           value="{{ old('numero_reception', $user->telephone && str_starts_with((string) $user->telephone, '+228') ? $user->telephone : '+228') }}"
                           required
                           placeholder="+22890123456"
                           class="client-glass-input w-full rounded-xl px-3.5 py-2.5 text-xs sm:text-sm outline-none focus:border-emerald-400" />
                </div>

                <button type="submit" id="btn-submit-refund" class="w-full py-3 px-4 rounded-xl bg-[#047857] hover:bg-[#059669] text-white font-extrabold text-xs sm:text-sm shadow-lg transition flex items-center justify-center gap-2 cursor-pointer">
                    <span class="material-symbols-outlined text-[18px]">published_with_changes</span>
                    <span>{{ __('Déclencher mon remboursement') }}</span>
                </button>
            </form>
        </div>

        <!-- Colonne droite : Éligibilité des sous-commandes (Règle des 72h) & Historique -->
        <div class="lg:col-span-7 space-y-6">
            <div class="client-glass-panel rounded-[22px] p-5 sm:p-6 shadow-xl space-y-4">
                <h2 class="text-base font-extrabold client-text-main border-b client-border-divider pb-3">
                    {{ __('Statut d\'éligibilité de mes sous-commandes (Règle 72h)') }}
                </h2>

                @if($sousCommandes->isEmpty())
                    <p class="text-xs client-text-muted py-6 text-center">{{ __('Aucune sous-commande payée trouvée.') }}</p>
                @else
                    <div class="space-y-3">
                        @foreach($sousCommandes as $sc)
                            @php $elig = $sc->refundEligibility(); @endphp
                            <div class="p-4 rounded-2xl client-glass-subtle space-y-2.5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <span class="text-xs font-extrabold client-text-main">
                                            {{ $sc->commande?->reference }} • {{ __('Sous-commande') }} #{{ $sc->id }}
                                        </span>
                                        <span class="text-xs font-bold text-emerald-400 ml-2">
                                            {{ number_format((float) $sc->montant_vendeur, 0, ',', ' ') }} FCFA
                                        </span>
                                    </div>
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold {{ $elig['eligible'] ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/35' : 'bg-amber-500/20 text-amber-300 border border-amber-500/35' }}">
                                        {{ __($sc->statut) }}
                                    </span>
                                </div>

                                <p class="text-xs client-text-sub leading-relaxed">{{ $elig['reason'] }}</p>

                                @if($sc->statut === 'en_livraison' && !$elig['eligible'] && $elig['remaining_seconds'] > 0)
                                    <div class="p-2.5 rounded-xl bg-amber-500/15 border border-amber-500/30 flex items-center justify-between text-xs">
                                        <span class="font-bold text-amber-300 flex items-center gap-1.5">
                                            <span class="material-symbols-outlined text-[16px]">timer</span>
                                            <span>{{ __('Déblocage automatique dans :') }}</span>
                                        </span>
                                        <span class="font-mono font-extrabold text-amber-200 refund-countdown" data-seconds="{{ $elig['remaining_seconds'] }}">
                                            {{ gmdate('H:i:s', min(86399, $elig['remaining_seconds'])) }}
                                        </span>
                                    </div>
                                @endif

                                @if($elig['eligible'])
                                    <div class="pt-1">
                                        <button type="button"
                                                onclick="prefillRefundForm({{ $sc->id }}, '{{ $sc->delivery_code }}')"
                                                class="px-3 py-1.5 rounded-xl bg-emerald-500/20 hover:bg-emerald-500/30 text-emerald-300 border border-emerald-500/35 text-xs font-bold transition cursor-pointer">
                                            {{ __('Sélectionner pour remboursement immédiat') }}
                                        </button>
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <!-- Historique des remboursements effectués -->
            <div class="client-glass-panel rounded-[22px] p-5 sm:p-6 shadow-xl space-y-4">
                <h2 class="text-base font-extrabold client-text-main border-b client-border-divider pb-3">
                    {{ __('Historique de mes remboursements') }} ({{ $remboursements->count() }})
                </h2>

                @if($remboursements->isEmpty())
                    <p class="text-xs client-text-muted py-4 text-center">{{ __('Aucun remboursement demandé jusqu\'à présent.') }}</p>
                @else
                    <div class="space-y-2.5">
                        @foreach($remboursements as $remb)
                            <div class="p-3.5 rounded-xl client-glass-subtle flex flex-wrap items-center justify-between gap-2 text-xs">
                                <div>
                                    <span class="font-extrabold client-text-main">
                                        {{ number_format((float) $remb->montant, 0, ',', ' ') }} FCFA
                                    </span>
                                    <span class="client-text-muted">
                                        • {{ strtoupper($remb->operateur) }} ({{ $remb->numero_reception }})
                                    </span>
                                    <div class="text-[11px] client-text-muted">
                                        {{ __('Sous-commande') }} #{{ $remb->sous_commande_id }} • {{ $remb->created_at?->format('d/m/Y H:i') }}
                                    </div>
                                </div>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                                    {{ __($remb->statut) }} ({{ $remb->fedapay_payout_id ?? $remb->payout_reference }})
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
    function syncRefundCodeFromSelect(sel) {
        const opt = sel.options[sel.selectedIndex];
        const codeInput = document.getElementById('refund-code-input');
        if (opt && opt.dataset.code && codeInput) {
            codeInput.value = opt.dataset.code;
        }
    }

    function prefillRefundForm(scId, code) {
        const sel = document.getElementById('refund-sc-select');
        const codeInput = document.getElementById('refund-code-input');
        if (sel) sel.value = String(scId);
        if (codeInput) codeInput.value = String(code);
        document.getElementById('refund-request-form')?.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    document.addEventListener('DOMContentLoaded', () => {
        const timers = document.querySelectorAll('.refund-countdown');
        if (timers.length === 0) return;

        setInterval(() => {
            timers.forEach((el) => {
                let sec = parseInt(el.dataset.seconds || '0', 10);
                if (sec <= 0) return;
                sec -= 1;
                el.dataset.seconds = String(sec);
                const h = Math.floor(sec / 3600);
                const m = Math.floor((sec % 3600) / 60);
                const s = sec % 60;
                el.textContent = `${String(h).padStart(2, '0')}h ${String(m).padStart(2, '0')}m ${String(s).padStart(2, '0')}s`;
            });
        }, 1000);
    });
</script>
@endpush
