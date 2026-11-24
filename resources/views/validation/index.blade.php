@extends('layouts.dashboard', ['activeSection' => 'validation'])

@section('title', __('Validation') . ' - Epsilon Marketplace')

@section('content')
<div class="space-y-6">
    @if(session('warning'))
    <div class="client-card rounded-2xl p-4 border-l-4 border-amber-500 flex items-start gap-3">
        <span class="material-symbols-outlined text-amber-500 text-[22px] mt-0.5">warning</span>
        <p class="text-xs sm:text-sm font-semibold client-text-main">{{ session('warning') }}</p>
    </div>
    @endif

    <!-- En-tête -->
    <div class="client-glass-panel rounded-2xl p-5 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2.5 flex-wrap">
                <h1 class="text-2xl font-extrabold client-text-main tracking-tight">{{ __('Validation des livraisons') }}</h1>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold text-emerald-800 dark:text-emerald-300 bg-emerald-500/15 border border-emerald-500/30">
                    {{ $nouveauCount }} {{ __('Nouveau') }}
                </span>
            </div>
            <p class="text-xs sm:text-sm client-text-sub mt-1">
                {{ __('Transmettez à votre livreur le lien sécurisé pour scanner le QR Code du client au moment exact de la remise.') }}
            </p>
        </div>

        <form method="GET" action="{{ route('validation.index') }}" class="flex items-center gap-2 w-full lg:w-80">
            <input type="hidden" name="onglet" value="{{ $onglet }}" />
            <div class="relative flex-1">
                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-[18px] client-text-muted pointer-events-none">search</span>
                <input type="search" name="q" value="{{ $search }}" placeholder="{{ __('Rechercher par nom d\'acheteur...') }}"
                       aria-label="{{ __('Rechercher par nom d\'acheteur') }}"
                       class="client-glass-input w-full rounded-xl pl-9 pr-3 py-2 text-xs outline-none focus:border-emerald-400" />
            </div>
            <button type="submit" class="px-3.5 py-2 rounded-xl bg-[#047857] hover:bg-[#065f46] text-white text-xs font-bold cursor-pointer min-h-[38px]">
                {{ __('Filtrer') }}
            </button>
        </form>
    </div>

    <!-- Onglets serveur Nouveau / Déjà validé -->
    <div class="flex flex-wrap items-center gap-2" role="tablist">
        <a href="{{ route('validation.index', array_filter(['onglet' => 'nouveau', 'q' => $search])) }}"
           id="tab-validation-nouveau" role="tab" aria-selected="{{ $onglet === 'nouveau' ? 'true' : 'false' }}"
           class="px-4 py-2.5 rounded-full text-xs sm:text-sm font-bold transition inline-flex items-center gap-2 {{ $onglet === 'nouveau' ? 'bg-[#047857] text-white shadow' : 'client-glass-subtle client-text-sub' }}">
            <span class="material-symbols-outlined text-[18px]">qr_code_scanner</span>
            <span>{{ __('Nouveau') }} ({{ $nouveauCount }})</span>
        </a>

        <a href="{{ route('validation.index', array_filter(['onglet' => 'valide', 'q' => $search])) }}"
           id="tab-validation-valide" role="tab" aria-selected="{{ $onglet === 'valide' ? 'true' : 'false' }}"
           class="px-4 py-2.5 rounded-full text-xs sm:text-sm font-bold transition inline-flex items-center gap-2 {{ $onglet === 'valide' ? 'bg-[#047857] text-white shadow' : 'client-glass-subtle client-text-sub' }}">
            <span class="material-symbols-outlined text-[18px]">verified</span>
            <span>{{ __('Déjà validé') }} ({{ $valideCount }})</span>
        </a>
    </div>

    <!-- Liste des sous-commandes -->
    <div class="space-y-4">
        @forelse($sousCommandes as $sc)
            @php
                $buyerFull = $sc->fullBuyerName();
                $ref = $sc->commande?->reference ?? '-';
                $courierUrl = !empty($sc->delivery_token) ? route('livraison.show', $sc->delivery_token) : null;
                $waMessage = $courierUrl
                    ? __('Bonjour, voici le lien de validation Epsilon pour la remise de la commande :ref (:buyer) : :url', [
                        'ref' => $ref,
                        'buyer' => $buyerFull,
                        'url' => $courierUrl,
                    ])
                    : '';
                $statusClass = match($sc->statut) {
                    'livree' => 'text-emerald-800 dark:text-emerald-300 bg-emerald-500/15 border-emerald-500/30',
                    'en_livraison' => 'text-sky-800 dark:text-sky-300 bg-sky-500/15 border-sky-500/30',
                    default => 'text-amber-800 dark:text-amber-300 bg-amber-500/15 border-amber-500/30',
                };
                $statusLabel = match($sc->statut) {
                    'livree' => __('Déjà validé'),
                    'en_livraison' => __('En cours de livraison'),
                    default => __('En préparation'),
                };
            @endphp

            <div class="client-glass-panel rounded-2xl p-5 shadow-sm space-y-4" data-validation-sc-id="{{ $sc->id }}">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b client-border-divider">
                    <div>
                        <div class="flex items-center gap-2.5 flex-wrap">
                            <h2 class="text-base font-extrabold client-text-main">{{ $buyerFull }}</h2>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $statusClass }} inline-flex items-center gap-1">
                                <span class="material-symbols-outlined text-[13px]">{{ $sc->statut === 'livree' ? 'check_circle' : 'local_shipping' }}</span>
                                <span>{{ $statusLabel }}</span>
                            </span>
                        </div>
                        <p class="text-xs client-text-muted mt-0.5">
                            {{ $ref }} • {{ $sc->created_at?->format('d/m/Y à H:i') }}
                            @if($sc->statut === 'livree' && $sc->livree_at)
                                • {{ __('Validée le :date', ['date' => $sc->livree_at->format('d/m/Y à H:i')]) }}
                            @endif
                        </p>
                    </div>

                    <div class="text-right">
                        <div class="text-[11px] uppercase font-bold client-text-muted">{{ __('Part nette vendeur') }}</div>
                        <div class="text-lg font-extrabold text-emerald-700 dark:text-emerald-300">
                            {{ number_format((int) $sc->montant_vendeur, 0, ',', ' ') }} FCFA
                        </div>
                    </div>
                </div>

                <ul class="divide-y client-border-divider text-xs">
                    @foreach($sc->items as $item)
                        <li class="py-1.5 flex items-center justify-between gap-2">
                            <span class="client-text-sub font-medium">
                                {{ $item->annonce?->titre ?? __('Article') }} <strong>(x{{ $item->quantite }})</strong>
                            </span>
                            <span class="client-text-main font-bold">
                                {{ number_format((int) $item->prix_unitaire * (int) $item->quantite, 0, ',', ' ') }} FCFA
                            </span>
                        </li>
                    @endforeach
                </ul>

                @if($onglet === 'nouveau' && in_array($sc->statut, ['en_preparation', 'en_livraison'], true))
                    <div class="flex flex-wrap items-center gap-2 pt-1">
                        @if($courierUrl)
                            <button type="button" onclick="copyValidationLink('{{ $courierUrl }}', this)"
                                    data-testid="copy-validation-link-{{ $sc->id }}"
                                    class="px-3.5 py-2.5 rounded-xl bg-[#047857] hover:bg-[#065f46] text-white font-bold text-xs inline-flex items-center gap-1.5 cursor-pointer transition min-h-[44px]">
                                <span class="material-symbols-outlined text-[17px]">content_copy</span>
                                <span>{{ __('Copier le lien') }}</span>
                            </button>

                            <a href="https://wa.me/?text={{ rawurlencode($waMessage) }}" target="_blank" rel="noopener noreferrer"
                               data-testid="whatsapp-validation-link-{{ $sc->id }}"
                               class="px-3.5 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-bold text-xs inline-flex items-center gap-1.5 transition min-h-[44px]">
                                <span class="material-symbols-outlined text-[17px]">share</span>
                                <span>{{ __('Partager sur WhatsApp') }}</span>
                            </a>
                        @endif

                        @if($sc->statut === 'en_preparation')
                            <form action="{{ route('livraison.mark-shipping', $sc->id) }}" method="POST">
                                @csrf
                                <button type="submit" class="px-3.5 py-2.5 rounded-xl bg-sky-700 hover:bg-sky-800 text-white font-bold text-xs inline-flex items-center gap-1.5 cursor-pointer transition min-h-[44px]">
                                    <span class="material-symbols-outlined text-[17px]">local_shipping</span>
                                    <span>{{ __('Marquer en cours de livraison') }}</span>
                                </button>
                            </form>
                        @endif

                        <form action="{{ route('validation.regenerate', $sc->id) }}" method="POST"
                              onsubmit="return confirm('{{ __('Régénérer le lien de validation ? L\'ancien lien deviendra immédiatement inutilisable.') }}')">
                            @csrf
                            <button type="submit" data-testid="regenerate-link-{{ $sc->id }}"
                                    class="px-3.5 py-2.5 rounded-xl client-glass-subtle client-text-main font-bold text-xs inline-flex items-center gap-1.5 cursor-pointer transition min-h-[44px]">
                                <span class="material-symbols-outlined text-[17px]">refresh</span>
                                <span>{{ __('Régénérer le lien') }}</span>
                            </button>
                        </form>
                    </div>

                    <details class="text-xs pt-1">
                        <summary class="cursor-pointer font-bold text-rose-700 dark:text-rose-300 hover:underline select-none py-1">
                            {{ __('Ouvrir un litige') }}
                        </summary>
                        <form action="{{ route('sous_commandes.litige', $sc->id) }}" method="POST" class="mt-2.5 space-y-2 max-w-md">
                            @csrf
                            <textarea name="motif" rows="2" required minlength="10"
                                      placeholder="{{ __('Décrivez le motif du litige...') }}"
                                      class="client-glass-input w-full rounded-xl px-3 py-2 text-xs outline-none focus:border-rose-400"></textarea>
                            <button type="submit" class="px-3.5 py-2 rounded-xl bg-rose-700 hover:bg-rose-800 text-white font-bold text-xs cursor-pointer transition min-h-[44px]">
                                {{ __('Confirmer l\'ouverture du litige') }}
                            </button>
                        </form>
                    </details>
                @endif
            </div>
        @empty
            <div class="client-glass-panel rounded-2xl p-12 text-center space-y-2">
                <div class="w-12 h-12 rounded-full bg-emerald-500/15 text-emerald-600 dark:text-emerald-300 flex items-center justify-center mx-auto">
                    <span class="material-symbols-outlined text-[24px]">qr_code_scanner</span>
                </div>
                <h2 class="text-sm font-bold client-text-main">
                    {{ $onglet === 'valide' ? __('Aucune livraison validée pour le moment') : __('Aucune livraison en attente de validation') }}
                </h2>
                <p class="text-xs client-text-sub">
                    {{ $onglet === 'valide'
                        ? __('Les commandes dont le QR Code client a été validé par le livreur apparaîtront ici.')
                        : __('Dès qu\'un acheteur paie un de vos articles, le lien de validation livreur apparaît ici.') }}
                </p>
            </div>
        @endforelse
    </div>

    @if($sousCommandes->hasPages())
        <div>{{ $sousCommandes->links() }}</div>
    @endif
</div>

<script>
    function copyValidationLink(url, btn) {
        navigator.clipboard?.writeText(url).then(() => {
            const orig = btn.innerHTML;
            btn.innerHTML = '<span class="material-symbols-outlined text-[17px]">check</span><span>{{ __("Lien copié !") }}</span>';
            setTimeout(() => { btn.innerHTML = orig; }, 2200);
        }).catch(() => {
            prompt('{{ __("Copiez ce lien :") }}', url);
        });
    }
</script>
@endsection
