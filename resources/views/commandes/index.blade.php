@extends('layouts.dashboard', ['activeSection' => 'commandes'])

@section('title', __('Mes commandes') . ' - Epsilon Marketplace')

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
            <div class="flex items-center gap-2.5 flex-wrap">
                <h1 class="text-2xl font-extrabold client-text-main tracking-tight">{{ __('Mes commandes & livraisons') }}</h1>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold text-emerald-800 dark:text-emerald-300 bg-emerald-500/15 border border-emerald-500/30">
                    {{ __('Séquestre Stripe') }}
                </span>
            </div>
            <p class="text-xs sm:text-sm client-text-sub mt-1">
                {{ __('Suivez vos paiements par carte bancaire, téléchargez vos reçus PDF et retrouvez vos codes de confirmation à 6 chiffres.') }}
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('remboursements.index') }}" class="px-3.5 py-2 rounded-xl client-glass-subtle client-text-main text-xs font-bold inline-flex items-center gap-1.5 transition">
                <span class="material-symbols-outlined text-[17px]">currency_exchange</span>
                <span>{{ __('Remboursements') }}</span>
            </a>
            <a href="{{ route('transactions.index') }}" class="px-3.5 py-2 rounded-xl bg-[#047857] hover:bg-[#065f46] text-white text-xs font-bold inline-flex items-center gap-1.5 shadow-sm transition">
                <span class="material-symbols-outlined text-[17px]">payments</span>
                <span>{{ __('Mes transactions') }}</span>
            </a>
        </div>
    </div>

    @php
        $isSeller = ($user->profil ?? 'client') === 'vendeur';
        $activeTab = request('tab', $isSeller && $commandes->isEmpty() && $ventes->isNotEmpty() ? 'ventes' : 'achats');
    @endphp

    <!-- Onglets Achats / Ventes -->
    <div class="flex flex-wrap items-center gap-2">
        <button type="button" id="btn-tab-achats" onclick="switchOrderTab('achats')"
                class="order-tab-btn px-4 py-2 rounded-full text-xs sm:text-sm font-bold transition cursor-pointer inline-flex items-center gap-2 {{ $activeTab === 'achats' ? 'bg-[#047857] text-white shadow' : 'client-glass-subtle client-text-sub' }}">
            <span class="material-symbols-outlined text-[18px]">shopping_bag</span>
            <span>{{ __('Mes achats') }} ({{ $commandes->count() }})</span>
        </button>

        @if($isSeller)
        <button type="button" id="btn-tab-ventes" onclick="switchOrderTab('ventes')"
                class="order-tab-btn px-4 py-2 rounded-full text-xs sm:text-sm font-bold transition cursor-pointer inline-flex items-center gap-2 {{ $activeTab === 'ventes' ? 'bg-[#047857] text-white shadow' : 'client-glass-subtle client-text-sub' }}">
            <span class="material-symbols-outlined text-[18px]">local_shipping</span>
            <span>{{ __('Mes ventes à expédier') }} ({{ $ventes->count() }})</span>
        </button>
        @endif
    </div>

    <!-- PANNEAU 1 : ACHATS DU CLIENT -->
    <div id="panel-achats" class="{{ $activeTab === 'achats' ? '' : 'hidden' }} space-y-4">
        @forelse($commandes as $commande)
            @php
                $cmdBadge = match($commande->statut) {
                    'payee' => 'text-emerald-800 dark:text-emerald-300 bg-emerald-500/15 border-emerald-500/30',
                    'remboursee' => 'text-sky-800 dark:text-sky-300 bg-sky-500/15 border-sky-500/30',
                    'annulee' => 'text-slate-700 dark:text-slate-300 bg-slate-500/15 border-slate-500/30',
                    default => 'text-amber-800 dark:text-amber-300 bg-amber-500/15 border-amber-500/30',
                };
                $cmdLabel = match($commande->statut) {
                    'payee' => __('Payée sous séquestre'),
                    'remboursee' => __('Remboursée'),
                    'annulee' => __('Annulée / expirée'),
                    default => __('En attente de paiement'),
                };
            @endphp
            <div class="client-glass-panel rounded-2xl p-5 shadow-sm space-y-4" data-commande-ref="{{ $commande->reference }}">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pb-4 border-b client-border-divider">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="text-sm sm:text-base font-extrabold client-text-main">{{ $commande->reference }}</span>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $cmdBadge }}">{{ $cmdLabel }}</span>
                        </div>
                        <p class="text-xs client-text-muted">
                            {{ $commande->created_at?->format('d/m/Y à H:i') }} • {{ $commande->maskedCardLabel() }}
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <div class="text-right">
                            <div class="text-[11px] uppercase font-bold client-text-muted">{{ __('Total commande') }}</div>
                            <div class="text-lg font-extrabold text-emerald-700 dark:text-emerald-300">
                                {{ number_format((int) $commande->montant_total, 0, ',', ' ') }} FCFA
                            </div>
                        </div>

                        @if(in_array($commande->statut, ['payee', 'remboursee'], true))
                        <a href="{{ route('commandes.receipt', $commande) }}"
                           class="px-3.5 py-2 rounded-xl client-glass-subtle client-text-main text-xs font-bold inline-flex items-center gap-1.5 transition">
                            <span class="material-symbols-outlined text-[17px]">picture_as_pdf</span>
                            <span>{{ __('Reçu PDF') }}</span>
                        </a>
                        @endif
                    </div>
                </div>

                <!-- Sous-commandes (un colis par vendeur) -->
                <div class="space-y-3">
                    @foreach($commande->sousCommandes as $sc)
                        @php
                            $scBadge = match($sc->statut) {
                                'livree' => 'text-emerald-800 dark:text-emerald-300 bg-emerald-500/15 border-emerald-500/30',
                                'en_livraison' => 'text-sky-800 dark:text-sky-300 bg-sky-500/15 border-sky-500/30',
                                'litige' => 'text-rose-800 dark:text-rose-300 bg-rose-500/15 border-rose-500/30',
                                'remboursee' => 'text-slate-700 dark:text-slate-300 bg-slate-500/15 border-slate-500/30',
                                default => 'text-amber-800 dark:text-amber-300 bg-amber-500/15 border-amber-500/30',
                            };
                            $scLabel = match($sc->statut) {
                                'en_preparation' => __('En préparation'),
                                'en_livraison' => __('En cours de livraison'),
                                'livree' => __('Livrée — Fonds libérés'),
                                'litige' => __('Litige ouvert — Fonds gelés'),
                                'remboursee' => __('Remboursée sur carte'),
                                'annulee' => __('Annulée'),
                                default => __('En attente'),
                            };
                        @endphp
                        <div class="client-glass-subtle rounded-xl p-4 space-y-3" data-sc-id="{{ $sc->id }}">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="text-xs font-extrabold client-text-main">
                                        {{ __('Colis #:id', ['id' => $sc->id]) }} • {{ $sc->vendeur ? trim("{$sc->vendeur->prenom} {$sc->vendeur->nom}") : 'Vendeur Epsilon' }}
                                    </span>
                                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $scBadge }}">{{ $scLabel }}</span>
                                </div>
                                <span class="text-sm font-extrabold client-text-main">
                                    {{ number_format((int) $sc->montant, 0, ',', ' ') }} FCFA
                                </span>
                            </div>

                            <ul class="divide-y client-border-divider text-xs">
                                @foreach($sc->items as $item)
                                    <li class="py-1.5 flex items-center justify-between gap-2">
                                        <span class="client-text-sub font-medium">
                                            {{ $item->annonce?->titre ?? __('Article #:id', ['id' => $item->annonce_id]) }}
                                            <strong class="client-text-main">(x{{ $item->quantite }})</strong>
                                        </span>
                                        <span class="client-text-main font-bold">
                                            {{ number_format((int) $item->prix_unitaire * (int) $item->quantite, 0, ',', ' ') }} FCFA
                                        </span>
                                    </li>
                                @endforeach
                            </ul>

                            @if(in_array($sc->statut, ['en_preparation', 'en_livraison'], true) && !empty($sc->delivery_code))
                            <div class="rounded-xl bg-[#0A1128] text-white p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 border border-emerald-500/40">
                                <div>
                                    <div class="text-[11px] uppercase tracking-wider font-extrabold text-emerald-400">
                                        {{ __('Votre code secret de remise en main propre') }}
                                    </div>
                                    <p class="text-[11px] text-slate-300 mt-0.5">
                                        {{ __('Ne le communiquez au livreur qu\'après inspection de votre colis.') }}
                                    </p>
                                </div>
                                <div class="px-4 py-2 rounded-lg bg-white/10 border border-white/20 text-2xl font-black tracking-[0.25em] font-mono text-white text-center select-all"
                                     data-testid="buyer-delivery-code-{{ $sc->id }}">
                                    {{ $sc->delivery_code }}
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                                <details class="text-xs">
                                    <summary class="cursor-pointer font-bold text-rose-700 dark:text-rose-300 hover:underline select-none">
                                        {{ __('Signaler un problème / Ouvrir un litige') }}
                                    </summary>
                                    <form action="{{ route('sous_commandes.litige', $sc->id) }}" method="POST" class="mt-2.5 space-y-2 max-w-md">
                                        @csrf
                                        <textarea name="motif" rows="2" required minlength="10"
                                                  placeholder="{{ __('Décrivez précisément le litige (colis endommagé, article manquant, retard...)') }}"
                                                  class="client-glass-input w-full rounded-xl px-3 py-2 text-xs outline-none focus:border-rose-400"></textarea>
                                        <button type="submit" class="px-3.5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs cursor-pointer transition">
                                            {{ __('Ouvrir un litige & geler le séquestre') }}
                                        </button>
                                    </form>
                                </details>

                                <a href="{{ route('remboursements.index') }}" class="text-xs font-bold text-sky-700 dark:text-sky-300 hover:underline inline-flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[15px]">currency_exchange</span>
                                    <span>{{ __('Demander un remboursement') }}</span>
                                </a>
                            </div>
                            @elseif($sc->statut === 'livree')
                                <p class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-300 flex items-center gap-1.5">
                                    <span class="material-symbols-outlined text-[16px]">verified</span>
                                    <span>{{ __('Livraison validée le :date • Fonds libérés au vendeur.', ['date' => $sc->livree_at?->format('d/m/Y à H:i') ?? '-']) }}</span>
                                </p>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @empty
            <div class="client-glass-panel rounded-2xl p-12 text-center space-y-3">
                <div class="w-14 h-14 rounded-full bg-emerald-500/15 text-emerald-600 dark:text-emerald-300 flex items-center justify-center mx-auto">
                    <span class="material-symbols-outlined text-[28px]">receipt_long</span>
                </div>
                <h2 class="text-base font-bold client-text-main">{{ __('Aucune commande enregistrée') }}</h2>
                <p class="text-xs client-text-sub max-w-md mx-auto">
                    {{ __('Vos paiements par carte Stripe apparaîtront ici avec leur reçu PDF et vos codes de livraison sous séquestre.') }}
                </p>
                <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-[#047857] hover:bg-[#065f46] text-white text-xs font-bold transition">
                    {{ __('Découvrir les annonces') }}
                </a>
            </div>
        @endforelse
    </div>

    <!-- PANNEAU 2 : VENTES DU VENDEUR (AUCUN CODE DE LIVRAISON EXPOSÉ) -->
    @if($isSeller)
    <div id="panel-ventes" class="{{ $activeTab === 'ventes' ? '' : 'hidden' }} space-y-4">
        @forelse($ventes as $sc)
            @php
                $scBadge = match($sc->statut) {
                    'livree' => 'text-emerald-800 dark:text-emerald-300 bg-emerald-500/15 border-emerald-500/30',
                    'en_livraison' => 'text-sky-800 dark:text-sky-300 bg-sky-500/15 border-sky-500/30',
                    'litige' => 'text-rose-800 dark:text-rose-300 bg-rose-500/15 border-rose-500/30',
                    'remboursee' => 'text-slate-700 dark:text-slate-300 bg-slate-500/15 border-slate-500/30',
                    default => 'text-amber-800 dark:text-amber-300 bg-amber-500/15 border-amber-500/30',
                };
            @endphp
            <div class="client-glass-panel rounded-2xl p-5 shadow-sm space-y-4" data-seller-sc-id="{{ $sc->id }}">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b client-border-divider">
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="text-sm font-extrabold client-text-main">
                                {{ __('Vente #:id', ['id' => $sc->id]) }} • {{ $sc->commande?->reference }}
                            </span>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $scBadge }}">
                                {{ ucfirst(str_replace('_', ' ', $sc->statut)) }}
                            </span>
                        </div>
                        <p class="text-xs client-text-muted mt-0.5">
                            {{ __('Client :') }} {{ $sc->commande?->client ? trim("{$sc->commande->client->prenom} {$sc->commande->client->nom}") : '-' }}
                            • {{ $sc->created_at?->format('d/m/Y à H:i') }}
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
                                {{ $item->annonce?->titre ?? __('Article #:id', ['id' => $item->annonce_id]) }} <strong>(x{{ $item->quantite }})</strong>
                            </span>
                            <span class="client-text-main font-bold">
                                {{ number_format((int) $item->prix_unitaire * (int) $item->quantite, 0, ',', ' ') }} FCFA
                            </span>
                        </li>
                    @endforeach
                </ul>

                @if(in_array($sc->statut, ['en_preparation', 'en_livraison'], true))
                    @php
                        $courierUrl = !empty($sc->delivery_token) ? route('livraison.show', $sc->delivery_token) : null;
                    @endphp
                    <div class="flex flex-wrap items-center gap-2.5 pt-2">
                        @if($sc->statut === 'en_preparation')
                        <form action="{{ route('livraison.mark-shipping', $sc->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="px-4 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-bold text-xs inline-flex items-center gap-1.5 cursor-pointer transition shadow-sm">
                                <span class="material-symbols-outlined text-[17px]">local_shipping</span>
                                <span>{{ __('Marquer en cours de livraison') }}</span>
                            </button>
                        </form>
                        @endif

                        @if($courierUrl)
                        <button type="button" onclick="copyCourierLink('{{ $courierUrl }}', this)"
                                class="px-4 py-2 rounded-xl client-glass-subtle client-text-main font-bold text-xs inline-flex items-center gap-1.5 cursor-pointer transition">
                            <span class="material-symbols-outlined text-[17px]">content_copy</span>
                            <span>{{ __('Copier le lien livreur') }}</span>
                        </button>

                        <a href="{{ $courierUrl }}" target="_blank" rel="noopener"
                           class="px-4 py-2 rounded-xl bg-[#047857] hover:bg-[#065f46] text-white font-bold text-xs inline-flex items-center gap-1.5 transition shadow-sm">
                            <span class="material-symbols-outlined text-[17px]">qr_code_scanner</span>
                            <span>{{ __('Ouvrir validation livreur') }}</span>
                        </a>
                        @endif
                    </div>

                    <details class="text-xs pt-1">
                        <summary class="cursor-pointer font-bold text-rose-700 dark:text-rose-300 hover:underline select-none">
                            {{ __('Ouvrir un litige sur cette vente') }}
                        </summary>
                        <form action="{{ route('sous_commandes.litige', $sc->id) }}" method="POST" class="mt-2.5 space-y-2 max-w-md">
                            @csrf
                            <textarea name="motif" rows="2" required minlength="10"
                                      placeholder="{{ __('Ex : client injoignable ou refus abusif à la livraison...') }}"
                                      class="client-glass-input w-full rounded-xl px-3 py-2 text-xs outline-none focus:border-rose-400"></textarea>
                            <button type="submit" class="px-3.5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs cursor-pointer transition">
                                {{ __('Ouvrir un litige') }}
                            </button>
                        </form>
                    </details>
                @endif
            </div>
        @empty
            <div class="client-glass-panel rounded-2xl p-10 text-center space-y-2">
                <p class="text-sm font-bold client-text-main">{{ __('Aucune vente payée à préparer pour le moment') }}</p>
                <p class="text-xs client-text-sub">{{ __('Dès qu\'un acheteur paie votre article par carte Stripe, sa commande apparaît ici.') }}</p>
            </div>
        @endforelse
    </div>
    @endif
</div>

<script>
    function switchOrderTab(tab) {
        const achatsPanel = document.getElementById('panel-achats');
        const ventesPanel = document.getElementById('panel-ventes');
        const btnAchats = document.getElementById('btn-tab-achats');
        const btnVentes = document.getElementById('btn-tab-ventes');

        if (tab === 'ventes' && ventesPanel) {
            achatsPanel?.classList.add('hidden');
            ventesPanel.classList.remove('hidden');
            btnVentes?.classList.add('bg-[#047857]', 'text-white', 'shadow');
            btnVentes?.classList.remove('client-glass-subtle', 'client-text-sub');
            btnAchats?.classList.remove('bg-[#047857]', 'text-white', 'shadow');
            btnAchats?.classList.add('client-glass-subtle', 'client-text-sub');
        } else {
            ventesPanel?.classList.add('hidden');
            achatsPanel?.classList.remove('hidden');
            btnAchats?.classList.add('bg-[#047857]', 'text-white', 'shadow');
            btnAchats?.classList.remove('client-glass-subtle', 'client-text-sub');
            btnVentes?.classList.remove('bg-[#047857]', 'text-white', 'shadow');
            btnVentes?.classList.add('client-glass-subtle', 'client-text-sub');
        }
    }

    function copyCourierLink(url, btn) {
        navigator.clipboard?.writeText(url).then(() => {
            const orig = btn.innerHTML;
            btn.innerHTML = '<span class="material-symbols-outlined text-[17px]">check</span><span>{{ __("Lien copié !") }}</span>';
            setTimeout(() => { btn.innerHTML = orig; }, 2200);
        }).catch(() => {
            prompt('{{ __("Copiez ce lien livreur :") }}', url);
        });
    }
</script>
@endsection
