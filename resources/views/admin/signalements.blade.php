@extends('layouts.admin', ['activeSection' => 'signalements'])

@section('title', __('Gestion des Signalements | TogoTroc Admin'))

@section('content')
<div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-extrabold admin-text-main tracking-tight">{{ __('Signalements & Modération') }}</h1>
        <p class="text-xs sm:text-sm admin-text-sub mt-1">
            {{ __('Traitez les signalements envoyés par la communauté et répondez directement aux utilisateurs.') }}
        </p>
    </div>

    <div class="flex flex-wrap items-center gap-2 text-xs">
        <a href="{{ route('admin.signalements.index', ['statut' => 'all', 'q' => $search]) }}"
            class="px-3.5 py-2 rounded-full font-bold transition whitespace-nowrap {{ $statutFilter === 'all' ? 'bg-blue-700 text-white shadow' : 'admin-glass-subtle admin-text-sub' }}">
            {{ __('Tous') }} ({{ $stats['total'] }})
        </a>
        <a href="{{ route('admin.signalements.index', ['statut' => 'en_attente', 'q' => $search]) }}"
            class="px-3.5 py-2 rounded-full font-bold transition whitespace-nowrap {{ $statutFilter === 'en_attente' ? 'bg-rose-700 text-white shadow' : 'admin-glass-subtle admin-text-sub' }}">
            {{ __('En attente') }} ({{ $stats['en_attente'] }})
        </a>
        <a href="{{ route('admin.signalements.index', ['statut' => 'en_cours', 'q' => $search]) }}"
            class="px-3.5 py-2 rounded-full font-bold transition whitespace-nowrap {{ $statutFilter === 'en_cours' ? 'bg-blue-700 text-white shadow' : 'admin-glass-subtle admin-text-sub' }}">
            {{ __('En cours') }} ({{ $stats['en_cours'] }})
        </a>
        <a href="{{ route('admin.signalements.index', ['statut' => 'traite', 'q' => $search]) }}"
            class="px-3.5 py-2 rounded-full font-bold transition whitespace-nowrap {{ $statutFilter === 'traite' ? 'bg-emerald-700 text-white shadow' : 'admin-glass-subtle admin-text-sub' }}">
            {{ __('Traités') }} ({{ $stats['traite'] }})
        </a>
        <a href="{{ route('admin.signalements.index', ['statut' => 'rejete', 'q' => $search]) }}"
            class="px-3.5 py-2 rounded-full font-bold transition whitespace-nowrap {{ $statutFilter === 'rejete' ? 'bg-slate-700 text-white shadow' : 'admin-glass-subtle admin-text-sub' }}">
            {{ __('Rejetés') }} ({{ $stats['rejete'] }})
        </a>
    </div>
</div>

<!-- 4 Cartes KPI Signalements -->
<section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
    <div class="admin-kpi-card rounded-[20px] p-5 shadow-xl flex flex-col justify-between">
        <div class="flex items-center justify-between gap-2">
            <div class="w-10 h-10 rounded-xl flex items-center justify-center bg-blue-50 text-blue-900 shadow-inner flex-shrink-0">
                <span class="material-symbols-outlined text-[22px]">flag</span>
            </div>
            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold text-blue-800 bg-blue-100 border border-blue-300 whitespace-nowrap">{{ __('Total') }}</span>
        </div>
        <div class="mt-3">
            <span class="text-3xl font-extrabold text-slate-900 tracking-tight">{{ number_format($stats['total'], 0, ',', ' ') }}</span>
            <h3 class="text-xs font-bold text-slate-600 uppercase tracking-wider mt-1">{{ __('Total Signalements') }}</h3>
        </div>
    </div>

    <div class="admin-kpi-card rounded-[20px] p-5 shadow-xl flex flex-col justify-between">
        <div class="flex items-center justify-between gap-2">
            <div class="w-10 h-10 rounded-xl flex items-center justify-center bg-rose-50 text-rose-800 shadow-inner flex-shrink-0">
                <span class="material-symbols-outlined text-[22px]">hourglass_top</span>
            </div>
            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold text-rose-800 bg-rose-100 border border-rose-300 whitespace-nowrap">{{ __('Action requise') }}</span>
        </div>
        <div class="mt-3">
            <span class="text-3xl font-extrabold text-slate-900 tracking-tight">{{ number_format($stats['en_attente'], 0, ',', ' ') }}</span>
            <h3 class="text-xs font-bold text-slate-600 uppercase tracking-wider mt-1">{{ __('Dossiers en attente') }}</h3>
        </div>
    </div>

    <div class="admin-kpi-card rounded-[20px] p-5 shadow-xl flex flex-col justify-between">
        <div class="flex items-center justify-between gap-2">
            <div class="w-10 h-10 rounded-xl flex items-center justify-center bg-amber-50 text-amber-800 shadow-inner flex-shrink-0">
                <span class="material-symbols-outlined text-[22px]">manage_search</span>
            </div>
            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold text-amber-900 bg-amber-100 border border-amber-300 whitespace-nowrap">{{ __('Analyse active') }}</span>
        </div>
        <div class="mt-3">
            <span class="text-3xl font-extrabold text-slate-900 tracking-tight">{{ number_format($stats['en_cours'], 0, ',', ' ') }}</span>
            <h3 class="text-xs font-bold text-slate-600 uppercase tracking-wider mt-1">{{ __("En cours d'examen") }}</h3>
        </div>
    </div>

    <div class="admin-kpi-card rounded-[20px] p-5 shadow-xl flex flex-col justify-between">
        <div class="flex items-center justify-between gap-2">
            <div class="w-10 h-10 rounded-xl flex items-center justify-center bg-emerald-50 text-emerald-800 shadow-inner flex-shrink-0">
                <span class="material-symbols-outlined text-[22px]">task_alt</span>
            </div>
            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold text-emerald-800 bg-emerald-100 border border-emerald-300 whitespace-nowrap">{{ __('Clôturés') }}</span>
        </div>
        <div class="mt-3">
            <span class="text-3xl font-extrabold text-slate-900 tracking-tight">{{ number_format($stats['traite'], 0, ',', ' ') }}</span>
            <h3 class="text-xs font-bold text-slate-600 uppercase tracking-wider mt-1">{{ __('Résolus & Traités') }}</h3>
        </div>
    </div>
</section>

<div class="admin-glass-panel rounded-[22px] p-5 shadow-xl space-y-4">
    <form action="{{ route('admin.signalements.index') }}" method="GET" class="flex flex-col sm:flex-row gap-3">
        <input type="hidden" name="statut" value="{{ $statutFilter }}">
        <div class="relative flex-1">
            <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none admin-text-muted text-[19px]">search</span>
            <input type="text" name="q" value="{{ $search }}" placeholder="{{ __('Rechercher par motif, description, annonce ou auteur...') }}"
                class="admin-glass-input w-full rounded-xl pl-10 pr-4 py-2 text-xs sm:text-sm outline-none focus:border-emerald-400">
        </div>
        <button type="submit" class="px-5 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-white text-xs font-bold transition cursor-pointer">
            {{ __('Filtrer') }}
        </button>
    </form>

    @if($signalements->isEmpty())
    <div class="py-12 text-center admin-text-muted text-sm">
        <span class="material-symbols-outlined text-4xl mb-2 opacity-60">flag</span>
        <p>{{ __('Aucun signalement trouvé pour ce filtre.') }}</p>
    </div>
    @else
    <div class="space-y-4">
        @foreach($signalements as $sig)
        @php
        $badge = $sig->statutBadge();
        $reporter = $sig->user;
        $ad = $sig->annonce;
        $vendeur = $ad?->user ?? $sig->reportedUser;
        $adStats = $ad ? ($annonceReportStats[$ad->id] ?? null) : null;
        $totalAdReports = (int) ($adStats->total_reports ?? ($ad ? 1 : 0));
        $distinctReporters = (int) ($adStats->distinct_reporters ?? ($ad ? 1 : 0));
        $defaultWarningMsg = $ad
            ? __("⚠️ Avertissement de l'administration TogoTroc : Votre annonce « :title » a fait l'objet d'un signalement pour « :motif ». Merci de vérifier et corriger votre publication sans délai sous peine de suppression ou de suspension de vos droits vendeur.", [
                'title' => $ad->titre,
                'motif' => __($sig->motif),
            ])
            : __("⚠️ Avertissement de l'administration TogoTroc : Votre compte a fait l'objet d'un signalement pour « :motif ». Merci de respecter strictement les règles de la plateforme sous peine de sanction.", [
                'motif' => __($sig->motif),
            ]);
        @endphp
        <div class="p-4 sm:p-5 rounded-2xl admin-glass-subtle space-y-4">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="space-y-1.5 min-w-0 flex-1">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-2.5 py-0.5 rounded-lg text-xs font-bold bg-rose-500/20 text-rose-300 border border-rose-500/30">
                            {{ __($sig->motif) }}
                        </span>
                        <span class="text-xs admin-text-muted">
                            {{ __('Signalé le') }} {{ $sig->created_at?->format('d/m/Y H:i') }}
                        </span>
                        <span class="text-xs admin-text-sub font-semibold">
                            {{ __('par') }} {{ $reporter ? "{$reporter->prenom} {$reporter->nom}" : __('Utilisateur') . " #{$sig->user_id}" }}
                        </span>
                    </div>

                    <div class="text-xs admin-text-muted pt-1 space-y-1.5">
                        @if($ad)
                        <div class="flex flex-wrap items-center gap-2">
                            <span>{{ __('Annonce visée :') }}</span>
                            <a href="{{ route('admin.annonces.index', ['highlight' => $ad->id]) }}#annonce-{{ $ad->id }}"
                               class="font-bold admin-text-main hover:text-emerald-400 underline-offset-2 hover:underline">
                                {{ $ad->titre }}
                            </a>
                            <a href="{{ route('annonces.show', $ad->id) }}" target="_blank" rel="noopener noreferrer"
                               class="inline-flex items-center gap-0.5 text-[11px] font-bold text-emerald-400 hover:underline whitespace-nowrap"
                               title="{{ __('Ouvrir la fiche publique') }}">
                                <span>({{ __('Fiche publique ↗') }})</span>
                            </a>
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-500/20 text-amber-300 border border-amber-500/35 whitespace-nowrap">
                                <span class="material-symbols-outlined text-[14px]">warning</span>
                                <span>{{ __(':total signalement(s) par :clients client(s) différent(s)', ['total' => $totalAdReports, 'clients' => $distinctReporters]) }}</span>
                            </span>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span>{{ \App\Support\Categories::libelle($ad->categorie) }} • {{ __('Vendeur :') }}</span>
                            @if($vendeur)
                                <a href="{{ route('admin.users.index', ['highlight' => $vendeur->id]) }}#user-{{ $vendeur->id }}"
                                   class="font-bold admin-text-main hover:text-emerald-400 underline-offset-2 hover:underline">
                                    {{ $vendeur->prenom }} {{ $vendeur->nom }}
                                </a>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $vendeur->profil === 'vendeur' ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30' : 'bg-blue-500/20 text-blue-300 border border-blue-500/30' }}">
                                    {{ __(ucfirst((string) ($vendeur->profil ?? 'client'))) }}
                                </span>
                            @else
                                <span>{{ __('Utilisateur') }} #{{ $ad->user_id }}</span>
                            @endif
                        </div>
                        @elseif($sig->reportedUser)
                        <div class="flex flex-wrap items-center gap-2">
                            <span>{{ __('Utilisateur visé :') }}</span>
                            <a href="{{ route('admin.users.index', ['highlight' => $sig->reportedUser->id]) }}#user-{{ $sig->reportedUser->id }}"
                               class="font-bold admin-text-main hover:text-emerald-400 hover:underline">
                                {{ $sig->reportedUser->prenom }} {{ $sig->reportedUser->nom }}
                            </a>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $sig->reportedUser->profil === 'vendeur' ? 'bg-emerald-500/20 text-emerald-300 border border-emerald-500/30' : 'bg-blue-500/20 text-blue-300 border border-blue-500/30' }}">
                                {{ __(ucfirst((string) ($sig->reportedUser->profil ?? 'client'))) }}
                            </span>
                            <a href="{{ route('page_client', ['id' => $sig->reportedUser->id]) }}" target="_blank" rel="noopener noreferrer"
                               class="text-[11px] font-bold text-emerald-400 hover:underline">
                                ({{ __('Profil public ↗') }})
                            </a>
                        </div>
                        @else
                        <div>{{ __('Signalement général sur la plateforme') }}</div>
                        @endif
                    </div>
                </div>

                <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-bold border whitespace-nowrap {{ $badge['classes'] }}">
                    <span class="material-symbols-outlined text-[14px]">{{ $badge['icon'] }}</span>
                    <span>{{ __($badge['label']) }}</span>
                </span>
            </div>

            <p class="text-xs sm:text-sm admin-text-sub leading-relaxed whitespace-pre-line">{{ $sig->description }}</p>

            @if($sig->preuve_url)
            <div class="flex flex-wrap items-center gap-3">
                <button type="button"
                        onclick="openAdminSigProofModal(@js($sig->preuve_url), @js(__($sig->motif)))"
                        class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl admin-glass-subtle text-xs font-bold text-emerald-400 hover:underline cursor-pointer">
                    <img src="{{ $sig->preuve_url }}" alt="{{ __('Preuve justificative') }}" class="w-8 h-8 rounded-lg object-cover border admin-border-divider flex-shrink-0">
                    <span>{{ __('Agrandir la preuve') }}</span>
                </button>
                <a href="{{ $sig->preuve_url }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-xs font-bold text-emerald-400 hover:underline whitespace-nowrap">
                    <span>{{ __('Ouvrir l\'original ↗') }}</span>
                </a>
            </div>
            @endif

            @if($ad || $vendeur)
            <!-- Panneau Sanctions & Actions rapides Admin -->
            <div class="pt-3 border-t admin-border-divider space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="text-[11px] font-bold uppercase tracking-wider admin-text-muted flex items-center gap-1.5">
                        <span class="material-symbols-outlined text-[16px] text-amber-400">gavel</span>
                        <span>{{ __('Sanctions & Actions rapides') }}</span>
                    </span>

                    <div class="flex flex-wrap items-center gap-2">
                        @if($vendeur)
                            <button type="button"
                                    onclick="toggleAdminWarnBox('warn-box-{{ $sig->id }}')"
                                    data-warn-toggle="{{ $sig->id }}"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-amber-500/20 hover:bg-amber-500/30 text-amber-300 border border-amber-500/35 text-xs font-bold transition cursor-pointer whitespace-nowrap">
                                <span class="material-symbols-outlined text-[15px]">forward_to_inbox</span>
                                <span>{{ __('Envoyer un avertissement au vendeur') }}</span>
                            </button>
                        @endif

                        @if($ad)
                            <a href="{{ route('admin.annonces.index', ['highlight' => $ad->id]) }}#annonce-{{ $ad->id }}"
                               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-rose-500/15 hover:bg-rose-500 hover:text-white text-rose-300 border border-rose-500/30 text-xs font-bold transition whitespace-nowrap">
                                <span class="material-symbols-outlined text-[15px]">delete_sweep</span>
                                <span>{{ __("Voir / Supprimer l'annonce") }}</span>
                            </a>
                        @endif

                        @if($vendeur)
                            <a href="{{ route('admin.users.index', ['highlight' => $vendeur->id]) }}#user-{{ $vendeur->id }}"
                               class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl admin-glass-subtle admin-text-sub hover:text-emerald-400 text-xs font-bold transition whitespace-nowrap">
                                <span class="material-symbols-outlined text-[15px]">manage_accounts</span>
                                <span>{{ __('Gérer le vendeur / Retirer le badge') }}</span>
                            </a>

                            @if($vendeur->profil === 'vendeur')
                                <form action="{{ route('admin.users.revoke-vendeur', $vendeur->id) }}" method="POST"
                                      onsubmit="return confirm(@js(__('Retirer immédiatement le statut Vendeur vérifié de ce compte ?')));"
                                      class="inline">
                                    @csrf
                                    <button type="submit"
                                            class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-xl bg-rose-500/15 hover:bg-rose-500 text-rose-300 hover:text-white border border-rose-500/30 text-xs font-bold transition cursor-pointer whitespace-nowrap">
                                        <span class="material-symbols-outlined text-[15px]">person_off</span>
                                        <span>{{ __('Révoquer') }}</span>
                                    </button>
                                </form>
                            @endif
                        @endif
                    </div>
                </div>

                @if($vendeur)
                <form id="warn-box-{{ $sig->id }}"
                      action="{{ route('admin.signalements.warn', $sig->id) }}"
                      method="POST"
                      class="hidden p-3.5 rounded-2xl admin-glass-panel border border-amber-500/30 space-y-2.5">
                    @csrf
                    <div class="flex items-center justify-between gap-2">
                        <label for="warn-msg-{{ $sig->id }}" class="text-[11px] font-bold uppercase tracking-wider text-amber-300 flex items-center gap-1.5">
                            <span class="material-symbols-outlined text-[15px]">mail</span>
                            <span>{{ __('Message direct à') }} {{ $vendeur->prenom }} {{ $vendeur->nom }}</span>
                        </label>
                        <button type="button" onclick="toggleAdminWarnBox('warn-box-{{ $sig->id }}')" class="text-xs admin-text-muted hover:admin-text-main cursor-pointer">
                            {{ __('Fermer') }}
                        </button>
                    </div>
                    <textarea id="warn-msg-{{ $sig->id }}"
                              name="message"
                              rows="3"
                              required
                              minlength="10"
                              maxlength="2000"
                              class="admin-glass-input w-full rounded-xl px-3.5 py-2.5 text-xs leading-relaxed outline-none focus:border-amber-400">{{ $defaultWarningMsg }}</textarea>
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="text-[11px] admin-text-muted">
                            {{ __("Le message sera livré instantanément dans l'onglet Messagerie du vendeur.") }}
                        </span>
                        <button type="submit"
                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-white text-xs font-bold shadow transition cursor-pointer whitespace-nowrap">
                            <span class="material-symbols-outlined text-[16px]">send</span>
                            <span>{{ __("Envoyer l'avertissement") }}</span>
                        </button>
                    </div>
                </form>
                @endif
            </div>
            @endif

            <!-- Formulaire de réponse et changement de statut -->
            <form action="{{ route('admin.signalements.update', $sig->id) }}" method="POST"
                class="pt-3 border-t admin-border-divider grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                @csrf
                @method('PATCH')

                <div class="md:col-span-3">
                    <label class="block text-[11px] font-bold uppercase tracking-wider admin-text-muted mb-1">{{ __('Statut') }}</label>
                    <select name="statut" class="admin-glass-input w-full rounded-xl px-3 py-2 text-xs outline-none focus:border-emerald-400">
                        <option value="en_attente" {{ $sig->statut === 'en_attente' ? 'selected' : '' }}>{{ __('En attente') }}</option>
                        <option value="en_cours" {{ $sig->statut === 'en_cours' ? 'selected' : '' }}>{{ __("En cours d'examen") }}</option>
                        <option value="traite" {{ $sig->statut === 'traite' ? 'selected' : '' }}>{{ __('Traité') }}</option>
                        <option value="resolu" {{ $sig->statut === 'resolu' ? 'selected' : '' }}>{{ __('Résolu') }}</option>
                        <option value="rejete" {{ $sig->statut === 'rejete' ? 'selected' : '' }}>{{ __('Rejeté') }}</option>
                    </select>
                </div>

                <div class="md:col-span-7">
                    <label class="block text-[11px] font-bold uppercase tracking-wider admin-text-muted mb-1">{{ __("Réponse de l'administration") }}</label>
                    <input type="text" name="reponse_admin" value="{{ $sig->reponse_admin }}"
                        placeholder="{{ __("Indiquez la décision prise ou un message pour l'utilisateur...") }}"
                        class="admin-glass-input w-full rounded-xl px-3 py-2 text-xs outline-none focus:border-emerald-400">
                </div>

                <div class="md:col-span-2">
                    <button type="submit" class="w-full py-2 px-3 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-white font-bold text-xs shadow transition cursor-pointer whitespace-nowrap">
                        {{ __('Enregistrer') }}
                    </button>
                </div>
            </form>
        </div>
        @endforeach
    </div>
    @endif
</div>
@endsection

@push('modals')
<div id="admin-sig-proof-modal" class="fixed inset-0 z-50 hidden bg-slate-950/75 backdrop-blur-sm flex items-center justify-center p-4" onclick="closeAdminSigProofModal(event)">
    <div class="admin-glass-modal rounded-3xl max-w-2xl w-full p-5 shadow-2xl space-y-4" onclick="event.stopPropagation()">
        <div class="flex items-center justify-between gap-3 border-b admin-border-divider pb-3">
            <div class="flex items-center gap-2 min-w-0">
                <span class="material-symbols-outlined text-emerald-400 text-[20px] flex-shrink-0">image</span>
                <h3 id="admin-sig-proof-title" class="text-sm font-extrabold admin-text-main truncate">{{ __('Pièce justificative du signalement') }}</h3>
            </div>
            <button type="button" onclick="closeAdminSigProofModal()" class="p-1.5 rounded-xl admin-glass-subtle admin-text-muted hover:admin-text-main cursor-pointer" aria-label="{{ __('Fermer') }}">
                <span class="material-symbols-outlined text-[20px]">close</span>
            </button>
        </div>
        <div class="rounded-2xl overflow-hidden bg-slate-950/60 border admin-border-divider flex items-center justify-center max-h-[70vh]">
            <img id="admin-sig-proof-img" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" alt="{{ __('Preuve justificative') }}" class="max-h-[68vh] w-auto max-w-full object-contain">
        </div>
        <div class="flex justify-end">
            <a id="admin-sig-proof-link" href="#" target="_blank" rel="noopener noreferrer" class="px-4 py-2 rounded-xl bg-[#047857] hover:bg-[#065f46] text-white text-xs font-bold inline-flex items-center gap-1.5">
                <span>{{ __('Ouvrir l\'original ↗') }}</span>
            </a>
        </div>
    </div>
</div>
@endpush

@push('scripts')
<script>
    function openAdminSigProofModal(url, title) {
        const modal = document.getElementById('admin-sig-proof-modal');
        const img = document.getElementById('admin-sig-proof-img');
        const link = document.getElementById('admin-sig-proof-link');
        const heading = document.getElementById('admin-sig-proof-title');
        if (img) img.src = url;
        if (link) link.href = url;
        if (heading && title) heading.textContent = title;
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
    }
    function closeAdminSigProofModal(evt) {
        if (evt && evt.target && evt.currentTarget && evt.target !== evt.currentTarget) return;
        const modal = document.getElementById('admin-sig-proof-modal');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    }

    function toggleAdminWarnBox(boxId) {
        const box = document.getElementById(boxId);
        if (!box) return;
        box.classList.toggle('hidden');
        if (!box.classList.contains('hidden')) {
            const textarea = box.querySelector('textarea');
            if (textarea) {
                textarea.focus();
            }
        }
    }
</script>
@endpush