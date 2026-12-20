@extends('layouts.dashboard', ['activeSection' => 'commandes'])

@section('title', __('Mes commandes') . ' - TogoTroc Marketplace')

@section('content')
@php
    $avisService = app(\App\Services\AvisService::class);
@endphp
<div class="space-y-5">
    @if(session('warning'))
    <x-dashboard.card class="border-l-4 border-amber-500 flex items-start gap-3" padding="p-4">
        <span class="material-symbols-outlined text-amber-500 text-[22px] mt-0.5">warning</span>
        <p class="text-xs sm:text-sm font-semibold client-text-main">{{ session('warning') }}</p>
    </x-dashboard.card>
    @endif

    <x-dashboard.page-header
        :title="__('Mes commandes & livraisons')"
        :badge="__('Séquestre Stripe')"
        :subtitle="__('Suivez vos paiements par carte bancaire, téléchargez vos reçus PDF et retrouvez vos codes de confirmation à 6 chiffres.')">
        <a href="{{ route('remboursements.index') }}" class="px-3.5 min-h-[44px] rounded-xl shell-chip client-text-main text-xs font-bold inline-flex items-center gap-1.5 transition">
            <span class="material-symbols-outlined text-[17px]">currency_exchange</span>
            <span>{{ __('Remboursements') }}</span>
        </a>
        <a href="{{ route('transactions.index') }}" class="px-3.5 min-h-[44px] rounded-xl bg-[#047857] hover:bg-[#065f46] text-white text-xs font-bold inline-flex items-center gap-1.5 shadow-sm transition">
            <span class="material-symbols-outlined text-[17px]">payments</span>
            <span>{{ __('Mes transactions') }}</span>
        </a>
    </x-dashboard.page-header>

    @php
        $isSeller = ($user->profil ?? 'client') === 'vendeur';
        $activeTab = request('tab', $isSeller && $commandes->isEmpty() && $ventes->isNotEmpty() ? 'ventes' : 'achats');
        $tabItems = [
            [
                'id' => 'btn-tab-achats',
                'onclick' => "switchOrderTab('achats')",
                'active' => $activeTab === 'achats',
                'icon' => 'shopping_bag',
                'label' => __('Mes achats') . ' (' . $commandes->count() . ')',
            ],
        ];
        if ($isSeller) {
            $tabItems[] = [
                'id' => 'btn-tab-ventes',
                'onclick' => "switchOrderTab('ventes')",
                'active' => $activeTab === 'ventes',
                'icon' => 'local_shipping',
                'label' => __('Mes ventes à expédier') . ' (' . $ventes->count() . ')',
            ];
        }
    @endphp

    <x-dashboard.tabs :tabs="$tabItems" />

    <!-- PANNEAU 1 : ACHATS DU CLIENT -->
    <div id="panel-achats" class="{{ $activeTab === 'achats' ? '' : 'hidden' }} space-y-4">
        @forelse($commandes as $commande)
            @php
                $cmdTone = match($commande->statut) {
                    'payee' => 'emerald',
                    'remboursee' => 'sky',
                    'annulee' => 'neutral',
                    default => 'amber',
                };
                $cmdIcon = match($commande->statut) {
                    'payee' => 'verified_user',
                    'remboursee' => 'currency_exchange',
                    'annulee' => 'cancel',
                    default => 'schedule',
                };
                $cmdLabel = match($commande->statut) {
                    'payee' => __('Payée sous séquestre'),
                    'remboursee' => __('Remboursée'),
                    'annulee' => __('Annulée / expirée'),
                    default => __('En attente de paiement'),
                };
            @endphp
            <x-dashboard.card class="space-y-4" data-commande-ref="{{ $commande->reference }}">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 pb-4 border-b client-border-divider">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="text-sm sm:text-base font-extrabold client-text-main">{{ $commande->reference }}</span>
                            <x-dashboard.badge :tone="$cmdTone" :icon="$cmdIcon">{{ $cmdLabel }}</x-dashboard.badge>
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
                           class="px-3.5 min-h-[44px] rounded-xl shell-chip client-text-main text-xs font-bold inline-flex items-center gap-1.5 transition">
                            <span class="material-symbols-outlined text-[17px]">picture_as_pdf</span>
                            <span>{{ __('Reçu PDF') }}</span>
                        </a>
                        @endif
                    </div>
                </div>

                <div class="space-y-3">
                    @foreach($commande->sousCommandes as $sc)
                        @php
                            $scTone = match($sc->statut) {
                                'livree' => 'emerald',
                                'en_livraison' => 'sky',
                                'litige' => 'rose',
                                'remboursee' => 'neutral',
                                default => 'amber',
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
                        <div class="shell-chip rounded-2xl p-4 space-y-3" data-sc-id="{{ $sc->id }}">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="text-xs font-extrabold client-text-main">
                                        {{ $sc->vendeur ? trim("{$sc->vendeur->prenom} {$sc->vendeur->nom}") : __('Vendeur TogoTroc') }} • {{ $commande->reference }}
                                    </span>
                                    <x-dashboard.badge :tone="$scTone" icon="local_shipping">{{ $scLabel }}</x-dashboard.badge>
                                </div>
                                <span class="text-sm font-extrabold client-text-main">
                                    {{ number_format((int) $sc->montant, 0, ',', ' ') }} FCFA
                                </span>
                            </div>

                            <ul class="divide-y client-border-divider text-xs">
                                @foreach($sc->items as $item)
                                    <li class="py-1.5 flex items-center justify-between gap-2">
                                        <span class="client-text-sub font-medium">
                                            {{ $item->annonce?->titre ?? __('Article') }}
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
                                    <summary class="cursor-pointer font-bold text-rose-700 dark:text-rose-300 hover:underline select-none py-1">
                                        {{ __('Signaler un problème / Ouvrir un litige') }}
                                    </summary>
                                    <form action="{{ route('sous_commandes.litige', $sc->id) }}" method="POST" class="mt-2.5 space-y-2 max-w-md">
                                        @csrf
                                        <textarea name="motif" rows="2" required minlength="10"
                                                  placeholder="{{ __('Décrivez précisément le litige...') }}"
                                                  class="shell-input w-full rounded-xl px-3 py-2 text-xs outline-none focus:border-rose-400"></textarea>
                                        <button type="submit" class="px-3.5 min-h-[44px] py-2 rounded-xl bg-rose-700 hover:bg-rose-800 text-white font-bold text-xs cursor-pointer transition">
                                            {{ __('Ouvrir un litige & geler le séquestre') }}
                                        </button>
                                    </form>
                                </details>

                                <a href="{{ route('remboursements.index') }}" class="text-xs font-bold text-sky-700 dark:text-sky-300 hover:underline inline-flex items-center gap-1 min-h-[44px]">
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

                            @php
                                $avisVendeur = $sc->avisVendeur;
                                $peutModifierAvis = $avisVendeur
                                    && $avisService->raisonRefusModification(auth()->user(), $sc, $avisVendeur) === null;
                                $peutNoterCommande = ! $avisVendeur
                                    && $avisService->raisonRefus(auth()->user(), $sc) === null;
                                $avisFormHasErrors = $errors->has('avis')
                                    || $errors->has('vendeur_note')
                                    || $errors->has('items')
                                    || $sc->items->contains(fn ($item) => $errors->has("items.{$item->id}.note"));
                            @endphp
                            @if($avisFormHasErrors)
                                <div class="space-y-1">
                                    @error('avis')
                                        <p class="text-xs font-semibold text-rose-700 dark:text-rose-300">{{ $message }}</p>
                                    @enderror
                                    @error('vendeur_note')
                                        <p class="text-xs font-semibold text-rose-700 dark:text-rose-300">{{ $message }}</p>
                                    @enderror
                                    @error('items')
                                        <p class="text-xs font-semibold text-rose-700 dark:text-rose-300">{{ $message }}</p>
                                    @enderror
                                    @foreach($sc->items as $item)
                                        @error("items.{$item->id}.note")
                                            <p class="text-xs font-semibold text-rose-700 dark:text-rose-300">{{ $message }}</p>
                                        @enderror
                                    @endforeach
                                </div>
                            @endif
                            @if($avisVendeur)
                                <div class="flex flex-wrap items-center gap-2">
                                    <x-dashboard.badge tone="emerald" icon="star">
                                        {{ __('Avis publié') }} — {{ $avisVendeur->note }}/5
                                    </x-dashboard.badge>
                                    @if($peutModifierAvis)
                                        <button type="button" popovertarget="avis-form-{{ $sc->id }}"
                                                class="px-3.5 min-h-[44px] rounded-xl shell-chip client-text-main text-xs font-bold transition">
                                            {{ __('Modifier mon avis') }}
                                        </button>
                                    @endif
                                </div>
                            @elseif($peutNoterCommande)
                                <button type="button" popovertarget="avis-form-{{ $sc->id }}"
                                        class="px-3.5 min-h-[44px] rounded-xl shell-chip client-text-main text-xs font-bold transition">
                                    {{ __('Noter cette commande') }}
                                </button>
                            @endif

                            @if($peutModifierAvis || $peutNoterCommande)
                                <div id="avis-form-{{ $sc->id }}" popover="auto"
                                     class="shell-chip rounded-2xl p-4 space-y-4">
                                    <div class="flex items-center justify-between gap-3">
                                        <h3 class="text-sm font-extrabold client-text-main">
                                            {{ $avisVendeur ? __('Modifier mon avis') : __('Noter cette commande') }}
                                        </h3>
                                        <button type="button" popovertarget="avis-form-{{ $sc->id }}" popovertargetaction="hide"
                                                class="px-3 min-h-[44px] rounded-xl shell-chip client-text-main text-xs font-bold">
                                            {{ __('Fermer') }}
                                        </button>
                                    </div>
                                    <form action="{{ route($avisVendeur ? 'avis.update' : 'avis.store', $sc) }}" method="POST" class="space-y-4">
                                        @csrf
                                        @if($avisVendeur)
                                            @method('PUT')
                                        @endif

                                        @error('avis')
                                            <p class="text-xs font-semibold text-rose-700 dark:text-rose-300">{{ $message }}</p>
                                        @enderror
                                        @error('items')
                                            <p class="text-xs font-semibold text-rose-700 dark:text-rose-300">{{ $message }}</p>
                                        @enderror

                                        <div class="space-y-2">
                                            <label class="block text-xs font-bold client-text-main">{{ __('Votre avis sur le vendeur (optionnel)') }}</label>
                                            <div class="flex items-center gap-2">
                                                @for($star = 1; $star <= 5; $star++)
                                                    <label class="cursor-pointer text-amber-500">
                                                        <input type="radio" name="vendeur_note" value="{{ $star }}" required
                                                               @checked((string) old('vendeur_note', $avisVendeur?->note) === (string) $star)
                                                               aria-label="{{ $star }}/5">
                                                        <span aria-hidden="true">★</span>
                                                    </label>
                                                @endfor
                                            </div>
                                            @error('vendeur_note')
                                                <p class="text-xs font-semibold text-rose-700 dark:text-rose-300">{{ $message }}</p>
                                            @enderror
                                            <textarea name="vendeur_commentaire" rows="3" maxlength="{{ config('avis.commentaire_max', 1000) }}"
                                                      placeholder="{{ __('Votre avis sur le vendeur (optionnel)') }}"
                                                      class="shell-input w-full rounded-xl px-3 py-2 text-xs outline-none">{{ old('vendeur_commentaire', $avisVendeur?->commentaire) }}</textarea>
                                        </div>

                                        @foreach($sc->items as $item)
                                            @php
                                                $noteArticle = old("items.{$item->id}.note", $item->avisAnnonce?->note);
                                                $commentaireArticle = old("items.{$item->id}.commentaire", $item->avisAnnonce?->commentaire);
                                            @endphp
                                            <div class="space-y-2 border-t client-border-divider pt-3">
                                                <p class="text-xs font-bold client-text-main">
                                                    {{ $item->annonce?->titre ?? __('Article indisponible') }}
                                                </p>
                                                <div class="flex items-center gap-2">
                                                    <label class="cursor-pointer client-text-muted">
                                                        <input type="radio" name="items[{{ $item->id }}][note]" value=""
                                                               @checked($noteArticle === null || $noteArticle === '')>
                                                        <span aria-label="×">×</span>
                                                    </label>
                                                    @for($star = 1; $star <= 5; $star++)
                                                        <label class="cursor-pointer text-amber-500">
                                                            <input type="radio" name="items[{{ $item->id }}][note]" value="{{ $star }}"
                                                                   @checked((string) $noteArticle === (string) $star)
                                                                   aria-label="{{ $star }}/5">
                                                            <span aria-hidden="true">★</span>
                                                        </label>
                                                    @endfor
                                                </div>
                                                @error("items.{$item->id}.note")
                                                    <p class="text-xs font-semibold text-rose-700 dark:text-rose-300">{{ $message }}</p>
                                                @enderror
                                                <textarea name="items[{{ $item->id }}][commentaire]" rows="3"
                                                          maxlength="{{ config('avis.commentaire_max', 1000) }}"
                                                          placeholder="{{ __('Votre avis sur cet article (optionnel)') }}"
                                                          class="shell-input w-full rounded-xl px-3 py-2 text-xs outline-none">{{ $commentaireArticle }}</textarea>
                                            </div>
                                        @endforeach

                                        <button type="submit"
                                                class="px-4 min-h-[44px] py-2 rounded-xl bg-[#047857] hover:bg-[#065f46] text-white text-xs font-bold transition">
                                            {{ __('Publier mon avis') }}
                                        </button>
                                    </form>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </x-dashboard.card>
        @empty
            <x-dashboard.empty
                icon="receipt_long"
                :title="__('Aucune commande enregistrée')"
                :description="__('Vos paiements par carte Stripe apparaîtront ici avec leur reçu PDF et vos codes de livraison sous séquestre.')">
                <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 px-4 min-h-[44px] py-2.5 rounded-xl bg-[#047857] hover:bg-[#065f46] text-white text-xs font-bold transition">
                    {{ __('Découvrir les annonces') }}
                </a>
            </x-dashboard.empty>
        @endforelse
    </div>

    <!-- PANNEAU 2 : VENTES DU VENDEUR (AUCUN CODE DE LIVRAISON EXPOSÉ) -->
    @if($isSeller)
    <div id="panel-ventes" class="{{ $activeTab === 'ventes' ? '' : 'hidden' }} space-y-4">
        @forelse($ventes as $sc)
            @php
                $scTone = match($sc->statut) {
                    'livree' => 'emerald',
                    'en_livraison' => 'sky',
                    'litige' => 'rose',
                    'remboursee', 'annulee' => 'neutral',
                    default => 'amber',
                };
            @endphp
            <x-dashboard.card class="space-y-4" data-seller-sc-id="{{ $sc->id }}">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b client-border-divider">
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="text-sm font-extrabold client-text-main">
                                {{ $sc->fullBuyerName() }} • {{ $sc->commande?->reference }}
                            </span>
                            <x-dashboard.badge :tone="$scTone" icon="store">{{ ucfirst(str_replace('_', ' ', $sc->statut)) }}</x-dashboard.badge>
                        </div>
                        <p class="text-xs client-text-muted mt-0.5">
                            {{ $sc->created_at?->format('d/m/Y à H:i') }}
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

                @if(in_array($sc->statut, ['en_preparation', 'en_livraison'], true))
                    <div class="flex flex-wrap items-center gap-2.5 pt-2">
                        @if($sc->statut === 'en_preparation')
                        <form action="{{ route('livraison.mark-shipping', $sc->id) }}" method="POST">
                            @csrf
                            <button type="submit" class="px-4 min-h-[44px] py-2 rounded-xl bg-sky-700 hover:bg-sky-800 text-white font-bold text-xs inline-flex items-center gap-1.5 cursor-pointer shadow-sm transition">
                                <span class="material-symbols-outlined text-[17px]">local_shipping</span>
                                <span>{{ __('Marquer en cours de livraison') }}</span>
                            </button>
                        </form>
                        @endif

                        @if($courierUrl = $sc->validationUrl())
                        <button type="button" onclick="copierDepuisBouton(this)"
                                data-lien="{{ $courierUrl }}"
                                data-copied-label="{{ __('Lien copié ✅') }}"
                                class="px-4 min-h-[44px] py-2 rounded-xl shell-chip client-text-main font-bold text-xs inline-flex items-center gap-1.5 cursor-pointer transition">
                            <span class="material-symbols-outlined text-[17px]">content_copy</span>
                            <span>{{ __('Copier le lien') }}</span>
                        </button>
                        @endif

                        <a href="{{ route('validation.index') }}"
                           class="px-4 min-h-[44px] py-2 rounded-xl bg-[#047857] hover:bg-[#065f46] text-white font-bold text-xs inline-flex items-center gap-1.5 shadow-sm transition">
                            <span class="material-symbols-outlined text-[17px]">qr_code_scanner</span>
                            <span>{{ __('Gérer dans Validation') }}</span>
                        </a>
                    </div>

                    <details class="text-xs pt-1">
                        <summary class="cursor-pointer font-bold text-rose-700 dark:text-rose-300 hover:underline select-none py-1">
                            {{ __('Ouvrir un litige sur cette vente') }}
                        </summary>
                        <form action="{{ route('sous_commandes.litige', $sc->id) }}" method="POST" class="mt-2.5 space-y-2 max-w-md">
                            @csrf
                            <textarea name="motif" rows="2" required minlength="10"
                                      placeholder="{{ __('Ex : client injoignable ou refus abusif à la livraison...') }}"
                                      class="shell-input w-full rounded-xl px-3 py-2 text-xs outline-none focus:border-rose-400"></textarea>
                            <button type="submit" class="px-3.5 min-h-[44px] py-2 rounded-xl bg-rose-700 hover:bg-rose-800 text-white font-bold text-xs cursor-pointer transition">
                                {{ __('Ouvrir un litige') }}
                            </button>
                        </form>
                    </details>
                @endif
            </x-dashboard.card>
        @empty
            <x-dashboard.empty
                icon="local_shipping"
                :title="__('Aucune vente payée à préparer pour le moment')"
                :description="__('Dès qu\'un acheteur paie votre article par carte Stripe, sa commande apparaît ici.')" />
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
            btnVentes?.classList.remove('shell-chip', 'client-text-sub');
            btnAchats?.classList.remove('bg-[#047857]', 'text-white', 'shadow');
            btnAchats?.classList.add('shell-chip', 'client-text-sub');
        } else {
            ventesPanel?.classList.add('hidden');
            achatsPanel?.classList.remove('hidden');
            btnAchats?.classList.add('bg-[#047857]', 'text-white', 'shadow');
            btnAchats?.classList.remove('shell-chip', 'client-text-sub');
            btnVentes?.classList.remove('bg-[#047857]', 'text-white', 'shadow');
            btnVentes?.classList.add('shell-chip', 'client-text-sub');
        }
    }
</script>
@endsection
