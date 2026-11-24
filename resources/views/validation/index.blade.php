@extends('layouts.dashboard', ['activeSection' => 'validation'])

@section('title', __('Validation') . ' - Epsilon Marketplace')

@section('content')
<div class="space-y-5">
    @if(session('warning'))
    <x-dashboard.card class="border-l-4 border-amber-500 flex items-start gap-3" padding="p-4">
        <span class="material-symbols-outlined text-amber-500 text-[22px] mt-0.5">warning</span>
        <p class="text-xs sm:text-sm font-semibold client-text-main">{{ session('warning') }}</p>
    </x-dashboard.card>
    @endif

    @if(!empty($sidebarMissingRib))
    <x-dashboard.card class="border-l-4 border-amber-500 flex flex-col sm:flex-row sm:items-center justify-between gap-3" padding="p-4" id="banner-missing-rib-validation">
        <div class="flex items-start gap-3">
            <span class="material-symbols-outlined text-amber-500 text-[22px] mt-0.5">account_balance</span>
            <div class="text-xs space-y-0.5">
                <p class="font-extrabold client-text-main">{{ __('RIB manquant — Virements automatiques inactifs') }}</p>
                <p class="client-text-sub">{{ __('Renseignez votre RIB dans « Mes infos » pour recevoir automatiquement vos fonds dès confirmation de livraison.') }}</p>
            </div>
        </div>
        <a href="{{ route('mes-infos.index') }}" class="zoom-sm px-4 min-h-[44px] py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-slate-950 font-extrabold text-xs inline-flex items-center justify-center gap-1.5 flex-shrink-0">
            <span class="material-symbols-outlined text-[17px]">settings</span>
            <span>{{ __('Renseigner mon RIB') }}</span>
        </a>
    </x-dashboard.card>
    @endif

    <x-dashboard.page-header
        :title="__('Validation des livraisons')"
        :badge="$nouveauCount . ' ' . __('Nouveau')"
        :subtitle="__('Transmettez à votre livreur le lien sécurisé pour scanner le QR Code du client au moment exact de la remise.')">
        <form method="GET" action="{{ route('validation.index') }}" class="flex items-center gap-2 w-full lg:w-80">
            <input type="hidden" name="onglet" value="{{ $onglet }}" />
            <div class="relative flex-1">
                <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-[18px] client-text-muted pointer-events-none">search</span>
                <input type="search" name="q" value="{{ $search }}" placeholder="{{ __('Rechercher par nom d\'acheteur...') }}"
                       aria-label="{{ __('Rechercher par nom d\'acheteur') }}"
                       class="shell-input w-full min-h-[44px] rounded-xl pl-9 pr-3 py-2 text-xs outline-none focus:border-emerald-400" />
            </div>
            <button type="submit" class="px-4 min-h-[44px] rounded-xl bg-[#047857] hover:bg-[#065f46] text-white text-xs font-bold cursor-pointer">
                {{ __('Filtrer') }}
            </button>
        </form>
    </x-dashboard.page-header>

    <x-dashboard.tabs :tabs="[
        [
            'id' => 'tab-validation-nouveau',
            'href' => route('validation.index', array_filter(['onglet' => 'nouveau', 'q' => $search])),
            'active' => $onglet === 'nouveau',
            'icon' => 'qr_code_scanner',
            'label' => __('Nouveau') . ' (' . $nouveauCount . ')',
        ],
        [
            'id' => 'tab-validation-valide',
            'href' => route('validation.index', array_filter(['onglet' => 'valide', 'q' => $search])),
            'active' => $onglet === 'valide',
            'icon' => 'verified',
            'label' => __('Déjà validé') . ' (' . $valideCount . ')',
        ],
    ]" />

    <div class="space-y-4">
        @forelse($sousCommandes as $sc)
            @php
                $buyerFull = $sc->fullBuyerName();
                $ref = $sc->commande?->reference ?? '-';
                $courierUrl = $sc->validationUrl();
                $waMessage = $courierUrl
                    ? __('Bonjour, voici le lien de validation Epsilon pour la remise de la commande :ref (:buyer) : :url', [
                        'ref' => $ref,
                        'buyer' => $buyerFull,
                        'url' => $courierUrl,
                    ])
                    : '';
                $tone = match($sc->statut) {
                    'livree' => 'emerald',
                    'en_livraison' => 'sky',
                    default => 'amber',
                };
                $statusLabel = match($sc->statut) {
                    'livree' => __('Déjà validé'),
                    'en_livraison' => __('En cours de livraison'),
                    default => __('En préparation'),
                };
            @endphp

            <x-dashboard.card class="space-y-4" data-validation-sc-id="{{ $sc->id }}">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b client-border-divider">
                    <div>
                        <div class="flex items-center gap-2.5 flex-wrap">
                            <h2 class="text-base font-extrabold client-text-main">{{ $buyerFull }}</h2>
                            <x-dashboard.badge :tone="$tone" :icon="$sc->statut === 'livree' ? 'check_circle' : 'local_shipping'">
                                {{ $statusLabel }}
                            </x-dashboard.badge>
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
                    <div class="flex flex-wrap items-center gap-2.5 pt-1 zoom-parent">
                        @if($courierUrl)
                            <button type="button" onclick="openSellerScanner(this)"
                                    data-sc-id="{{ $sc->id }}"
                                    data-buyer="{{ $buyerFull }}"
                                    data-testid="scanner-qr-sc-{{ $sc->id }}"
                                    class="zoom-sm px-3.5 py-2.5 rounded-xl bg-sky-700 hover:bg-sky-800 text-white font-bold text-xs inline-flex items-center gap-1.5 cursor-pointer min-h-[44px] shadow">
                                <span class="material-symbols-outlined text-[17px]">qr_code_scanner</span>
                                <span>{{ __('Scanner le QR du client') }}</span>
                            </button>

                            <form id="form-scan-sc-{{ $sc->id }}" action="{{ route('livraison.validate', $sc->delivery_token) }}" method="POST" class="hidden">
                                @csrf
                                <input type="hidden" name="code" id="scan-code-sc-{{ $sc->id }}" value="">
                                <input type="hidden" name="return_to" value="validation">
                            </form>

                            <button type="button" onclick="copierDepuisBouton(this)"
                                    data-lien="{{ $courierUrl }}"
                                    data-copied-label="{{ __('Lien copié ✅') }}"
                                    data-testid="copy-validation-link-{{ $sc->id }}"
                                    class="zoom-sm px-3.5 py-2.5 rounded-xl bg-[#047857] hover:bg-[#065f46] text-white font-bold text-xs inline-flex items-center gap-1.5 cursor-pointer min-h-[44px]">
                                <span class="material-symbols-outlined text-[17px]">content_copy</span>
                                <span>{{ __('Copier le lien') }}</span>
                            </button>

                            <a href="https://wa.me/?text={{ rawurlencode($waMessage) }}" target="_blank" rel="noopener noreferrer"
                               data-testid="whatsapp-validation-link-{{ $sc->id }}"
                               class="zoom-sm px-3.5 py-2.5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-bold text-xs inline-flex items-center gap-1.5 min-h-[44px]">
                                <span class="material-symbols-outlined text-[17px]">share</span>
                                <span>{{ __('Partager sur WhatsApp') }}</span>
                            </a>

                            <button type="button" onclick="partagerDepuisBouton(this)"
                                    data-lien="{{ $courierUrl }}"
                                    data-titre="{{ __('Validation Epsilon • :ref', ['ref' => $ref]) }}"
                                    data-texte="{{ __('Lien livreur pour :buyer', ['buyer' => $buyerFull]) }}"
                                    class="share-native-btn hidden zoom-sm px-3.5 py-2.5 rounded-xl shell-chip client-text-main font-bold text-xs inline-flex items-center gap-1.5 cursor-pointer min-h-[44px]">
                                <span class="material-symbols-outlined text-[17px]">ios_share</span>
                                <span>{{ __('Partager') }}</span>
                            </button>
                        @endif

                        @if($sc->statut === 'en_preparation')
                            <form action="{{ route('livraison.mark-shipping', $sc->id) }}" method="POST">
                                @csrf
                                <button type="submit" class="zoom-sm px-3.5 py-2.5 rounded-xl bg-sky-700 hover:bg-sky-800 text-white font-bold text-xs inline-flex items-center gap-1.5 cursor-pointer min-h-[44px]">
                                    <span class="material-symbols-outlined text-[17px]">local_shipping</span>
                                    <span>{{ __('Marquer en cours de livraison') }}</span>
                                </button>
                            </form>
                        @endif

                        <form action="{{ route('validation.resend-email', $sc->id) }}" method="POST">
                            @csrf
                            <button type="submit" data-testid="resend-email-{{ $sc->id }}"
                                    class="zoom-sm px-3.5 py-2.5 rounded-xl shell-chip client-text-main font-bold text-xs inline-flex items-center gap-1.5 cursor-pointer min-h-[44px]">
                                <span class="material-symbols-outlined text-[17px]">forward_to_inbox</span>
                                <span>{{ __('Renvoyer l\'e-mail') }}</span>
                            </button>
                        </form>

                        <form action="{{ route('validation.regenerate', $sc->id) }}" method="POST"
                              onsubmit="return confirm('{{ __('Régénérer le lien de validation ? L\'ancien lien deviendra immédiatement inutilisable.') }}')">
                            @csrf
                            <button type="submit" data-testid="regenerate-link-{{ $sc->id }}"
                                    class="zoom-sm px-3.5 py-2.5 rounded-xl shell-chip client-text-main font-bold text-xs inline-flex items-center gap-1.5 cursor-pointer min-h-[44px]">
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
                                      class="shell-input w-full rounded-xl px-3 py-2 text-xs outline-none focus:border-rose-400"></textarea>
                            <button type="submit" class="px-3.5 py-2 rounded-xl bg-rose-700 hover:bg-rose-800 text-white font-bold text-xs cursor-pointer transition min-h-[44px]">
                                {{ __('Confirmer l\'ouverture du litige') }}
                            </button>
                        </form>
                    </details>
                @endif
            </x-dashboard.card>
        @empty
            <x-dashboard.empty
                icon="qr_code_scanner"
                :title="$onglet === 'valide' ? __('Aucune livraison validée pour le moment') : __('Aucune livraison en attente de validation')"
                :description="$onglet === 'valide'
                    ? __('Les commandes dont le QR Code client a été validé par le livreur apparaîtront ici.')
                    : __('Dès qu\'un acheteur paie un de vos articles, le lien de validation livreur apparaît ici.')" />
        @endforelse
    </div>

    @if($sousCommandes->hasPages())
        <div>{{ $sousCommandes->links() }}</div>
    @endif
</div>

<script>
    if (navigator && typeof navigator.share === 'function') {
        document.querySelectorAll('.share-native-btn').forEach(function (el) {
            el.classList.remove('hidden');
        });
    }

    function openSellerScanner(btn) {
        if (!window.EpsilonScanner || !btn) return;
        const scId = btn.getAttribute('data-sc-id');
        const buyer = btn.getAttribute('data-buyer') || '';
        const confirmTemplate = @js(__('Confirmer la remise à :buyer ? Cliquez sur « Valider » pour libérer les fonds.'));
        window.EpsilonScanner.open({
            mode: 'confirm',
            confirmText: confirmTemplate.replace(':buyer', buyer),
            onCode: function (code) {
                const input = document.getElementById('scan-code-sc-' + scId);
                if (input) input.value = code;
            },
            onConfirmSubmit: function () {
                const form = document.getElementById('form-scan-sc-' + scId);
                if (form) form.submit();
            }
        });
    }
</script>
@endsection
