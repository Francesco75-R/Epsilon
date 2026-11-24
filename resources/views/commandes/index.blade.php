@extends('layouts.dashboard', ['activeSection' => 'commandes'])

@section('title', __('Mes commandes & Codes QR') . ' - Epsilon Marketplace')

@section('content')
<div class="space-y-6">
    <!-- En-tête Glassmorphism -->
    <div class="client-glass-panel rounded-[22px] p-5 sm:p-6 shadow-xl flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2.5">
                <div class="w-10 h-10 rounded-xl bg-emerald-500/20 text-emerald-400 flex items-center justify-center flex-shrink-0">
                    <span class="material-symbols-outlined text-[22px]">receipt_long</span>
                </div>
                <div>
                    <h1 class="text-xl sm:text-2xl font-extrabold client-text-main tracking-tight">{{ __('Mes commandes & Séquestre FedaPay') }}</h1>
                    <p class="text-xs client-text-muted mt-0.5">
                        {{ __('Consultez vos achats, vos QR Codes et codes à 6 chiffres à présenter uniquement à la réception du colis.') }}
                    </p>
                </div>
            </div>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
            <a href="{{ route('remboursements.index') }}" class="px-4 py-2.5 rounded-xl client-glass-subtle client-text-main hover:text-emerald-400 text-xs font-bold inline-flex items-center gap-1.5 transition">
                <span class="material-symbols-outlined text-[17px]">currency_exchange</span>
                <span>{{ __('Remboursements (72h)') }}</span>
            </a>
            @if(($user->profil ?? 'client') === 'vendeur')
                <a href="{{ route('portefeuille.index') }}" class="px-4 py-2.5 rounded-xl bg-[#047857] hover:bg-[#059669] text-white text-xs font-bold inline-flex items-center gap-1.5 shadow transition">
                    <span class="material-symbols-outlined text-[17px]">account_balance_wallet</span>
                    <span>{{ __('Portefeuille Vendeur') }}</span>
                </a>
            @endif
        </div>
    </div>

    <!-- Section 1 : Achats du client (Commandes & Sous-commandes) -->
    <div class="client-glass-panel rounded-[22px] p-5 sm:p-6 shadow-xl space-y-5">
        <div class="flex items-center justify-between border-b client-border-divider pb-3">
            <h2 class="text-base sm:text-lg font-extrabold client-text-main flex items-center gap-2">
                <span class="material-symbols-outlined text-emerald-400 text-[20px]">shopping_bag</span>
                <span>{{ __('Mes achats & Codes de livraison') }} ({{ $commandes->count() }})</span>
            </h2>
            <a href="{{ route('home') }}" class="text-xs font-bold text-emerald-400 hover:underline">
                {{ __('Nouvel achat →') }}
            </a>
        </div>

        @if($commandes->isEmpty())
            <div class="py-12 text-center space-y-3">
                <span class="material-symbols-outlined text-4xl client-text-muted opacity-60">shopping_bag</span>
                <p class="text-sm font-bold client-text-sub">{{ __('Vous n\'avez encore passé aucune commande.') }}</p>
                <p class="text-xs client-text-muted max-w-md mx-auto">
                    {{ __('Ajoutez des articles à votre panier et réglez en toute sécurité via le séquestre FedaPay.') }}
                </p>
            </div>
        @else
            <div class="space-y-5">
                @foreach($commandes as $cmd)
                    <div class="p-4 sm:p-5 rounded-2xl client-glass-subtle space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-3 border-b client-border-divider pb-3">
                            <div class="space-y-0.5">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm font-extrabold client-text-main">{{ $cmd->reference }}</span>
                                    @if($cmd->statut_paiement === 'payee')
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                                            {{ __('Payée (Sous séquestre)') }}
                                        </span>
                                    @elseif($cmd->statut_paiement === 'echouee')
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-500/20 text-rose-300 border border-rose-500/30">
                                            {{ __('Échouée') }}
                                        </span>
                                    @else
                                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-500/20 text-amber-300 border border-amber-500/30">
                                            {{ __('En attente de paiement') }}
                                        </span>
                                    @endif

                                    @if($cmd->email_envoye)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-500/20 text-blue-300 border border-blue-500/30">
                                            {{ __('E-mail QR envoyé ✓') }}
                                        </span>
                                    @endif
                                </div>
                                <p class="text-[11px] client-text-muted">
                                    {{ __('Créée le') }} {{ $cmd->created_at?->format('d/m/Y à H:i') }}
                                    @if($cmd->paid_at)
                                        • {{ __('Payée le') }} {{ $cmd->paid_at->format('d/m/Y à H:i') }}
                                    @endif
                                </p>
                            </div>

                            <div class="text-right">
                                <span class="text-[11px] client-text-muted block">{{ __('Total commande') }}</span>
                                <span class="text-lg font-black text-emerald-400">{{ number_format((float) $cmd->montant_total, 0, ',', ' ') }} FCFA</span>
                            </div>
                        </div>

                        <!-- Sous-commandes par vendeur -->
                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                            @foreach($cmd->sousCommandes as $sc)
                                @php
                                    $qrPayload = \App\Services\QrCodeService::makePayload($cmd->reference, (int) $sc->id, (string) $sc->delivery_code);
                                    $qrSvg = \App\Services\QrCodeService::generateSvg($qrPayload, 132, 2);
                                @endphp
                                <div class="p-4 rounded-2xl client-glass-panel space-y-3 flex flex-col justify-between">
                                    <div class="space-y-2.5">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <span class="text-xs font-bold client-text-main">
                                                {{ __('Vendeur :') }} {{ $sc->vendeur ? "{$sc->vendeur->prenom} {$sc->vendeur->nom}" : '#' . $sc->vendeur_id }}
                                            </span>
                                            @if($sc->statut === 'livree')
                                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-500/25 text-emerald-300 border border-emerald-500/40">
                                                    {{ __('Livraison confirmée ✅') }}
                                                </span>
                                            @elseif($sc->statut === 'remboursee')
                                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-purple-500/20 text-purple-300 border border-purple-500/30">
                                                    {{ __('Remboursée') }}
                                                </span>
                                            @elseif($sc->statut === 'en_livraison')
                                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-blue-500/20 text-blue-300 border border-blue-500/30">
                                                    {{ __('En cours de livraison') }}
                                                </span>
                                            @elseif($sc->statut === 'litige')
                                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-500/20 text-rose-300 border border-rose-500/30">
                                                    {{ __('Verrouillée (5 tentatives)') }}
                                                </span>
                                            @else
                                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-500/20 text-amber-300 border border-amber-500/30">
                                                    {{ __('Payée • En préparation') }}
                                                </span>
                                            @endif
                                        </div>

                                        <ul class="text-xs client-text-sub space-y-1">
                                            @foreach($sc->items as $item)
                                                <li class="flex items-center justify-between gap-2">
                                                    <span class="truncate">{{ $item->annonce?->titre ?? ('Article #' . $item->annonce_id) }} (x{{ $item->quantite }})</span>
                                                    <span class="font-bold whitespace-nowrap">{{ number_format((float) $item->prix_unitaire * (int) $item->quantite, 0, ',', ' ') }} FCFA</span>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </div>

                                    @if($cmd->statut_paiement === 'payee')
                                        <!-- Bloc QR Code en haut & Code 6 chiffres en bas -->
                                        <div class="pt-3 border-t client-border-divider flex flex-col items-center text-center space-y-2.5">
                                            <span class="text-[10px] font-extrabold uppercase tracking-wider text-emerald-400">
                                                {{ __('1. QR Code de réception (en haut)') }}
                                            </span>
                                            <div class="p-2 bg-white rounded-xl shadow border border-emerald-400/50 inline-block">
                                                {!! $qrSvg !!}
                                            </div>
                                            <div class="w-full p-3 rounded-xl client-glass-subtle border border-emerald-500/35">
                                                <span class="text-[10px] uppercase tracking-wider text-emerald-400 font-extrabold block">
                                                    {{ __('2. Code de confirmation à 6 chiffres (en bas)') }}
                                                </span>
                                                <span class="text-xl font-black tracking-[0.35em] font-mono client-text-main block mt-0.5" data-delivery-code="{{ $sc->delivery_code }}">
                                                    {{ $sc->delivery_code }}
                                                </span>
                                            </div>
                                            <p class="text-[11px] client-text-muted">
                                                {{ __('Ne communiquez ce code au livreur qu\'à la remise effective du colis.') }}
                                            </p>
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Section 2 : Commandes clients reçues (Espace Vendeur) -->
    @if(($user->profil ?? 'client') === 'vendeur')
        <div class="client-glass-panel rounded-[22px] p-5 sm:p-6 shadow-xl space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b client-border-divider pb-3">
                <h2 class="text-base sm:text-lg font-extrabold client-text-main flex items-center gap-2">
                    <span class="material-symbols-outlined text-emerald-400 text-[20px]">local_shipping</span>
                    <span>{{ __('Ventes à expédier & Liens Livreurs') }} ({{ $ventesVendeur->count() }})</span>
                </h2>
                <a href="{{ route('portefeuille.index') }}" class="text-xs font-bold text-emerald-400 hover:underline">
                    {{ __('Gérer mon portefeuille →') }}
                </a>
            </div>

            @if($ventesVendeur->isEmpty())
                <p class="text-xs client-text-muted py-6 text-center">{{ __('Aucune sous-commande vendeur enregistrée pour le moment.') }}</p>
            @else
                <div class="space-y-3">
                    @foreach($ventesVendeur as $vSc)
                        @php
                            $courierUrl = route('livraison.show', ['delivery_token' => $vSc->delivery_token]);
                        @endphp
                        <div class="p-4 rounded-2xl client-glass-subtle flex flex-col md:flex-row md:items-center justify-between gap-4">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-xs font-extrabold client-text-main">
                                        {{ __('Sous-commande') }} #{{ $vSc->id }} ({{ $vSc->commande?->reference }})
                                    </span>
                                    <span class="text-xs font-bold text-emerald-400">
                                        {{ number_format((float) $vSc->montant_vendeur, 0, ',', ' ') }} FCFA
                                    </span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-500/20 text-blue-300 border border-blue-500/30">
                                        {{ __($vSc->statut) }}
                                    </span>
                                </div>
                                <p class="text-xs client-text-sub">
                                    {{ __('Client :') }} {{ $vSc->commande?->client?->prenom }} {{ $vSc->commande?->client?->nom }}
                                    ({{ $vSc->commande?->client?->telephone ?? $vSc->commande?->client?->email }})
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                @if($vSc->statut === 'payee')
                                    <form action="{{ route('livraison.mark-shipping', $vSc->id) }}" method="POST" class="inline-flex m-0">
                                        @csrf
                                        <button type="submit" class="px-3 py-2 rounded-xl bg-blue-600 hover:bg-blue-500 text-white text-xs font-bold transition cursor-pointer">
                                            {{ __('Marquer en livraison') }}
                                        </button>
                                    </form>
                                @endif

                                <a href="{{ $courierUrl }}" target="_blank" class="px-3 py-2 rounded-xl bg-[#047857] hover:bg-[#059669] text-white text-xs font-bold inline-flex items-center gap-1.5 transition">
                                    <span class="material-symbols-outlined text-[16px]">qr_code_scanner</span>
                                    <span>{{ __('Terminal Livreur (Code / QR)') }}</span>
                                </a>

                                <a href="https://wa.me/?text={{ urlencode(__('Voici le lien sécurisé Epsilon pour faire valider la livraison par le client (Code 6 chiffres ou Scan QR) : ') . $courierUrl) }}"
                                   target="_blank" rel="noopener noreferrer"
                                   class="px-3 py-2 rounded-xl bg-[#25D366] text-slate-950 text-xs font-extrabold inline-flex items-center gap-1 transition">
                                    <span>{{ __('WhatsApp Livreur') }}</span>
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif
</div>
@endsection
