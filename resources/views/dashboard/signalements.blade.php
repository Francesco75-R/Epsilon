@extends('layouts.dashboard', ['activeSection' => 'signalements'])

@section('title', __('Mes signalements') . ' - TogoTroc Marketplace')

@section('content')
<div class="space-y-6">
    <!-- En-tête de section -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white p-5 rounded-2xl border border-slate-200/80 shadow-sm">
        <div>
            <div class="flex flex-wrap items-center gap-2.5">
                <h1 class="text-2xl font-extrabold text-slate-900 tracking-tight">{{ __('Mes signalements') }}</h1>
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-slate-100 text-slate-700">
                    {{ $signalements->count() }} {{ __('signalement(s)') }}
                </span>
                @if(($pendingCount ?? 0) > 0)
                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800">
                    {{ $pendingCount }} {{ __('en attente') }}
                </span>
                @endif
            </div>
            <p class="text-xs text-slate-500 mt-1">
                {{ __('Signalez une annonce suspecte ou suivez les réponses de notre équipe de modération.') }}
            </p>
        </div>
        <a href="{{ route('home') }}" class="inline-flex items-center justify-center gap-2 bg-[#047857] hover:bg-[#059669] text-white font-bold text-xs sm:text-sm px-4 py-2.5 rounded-xl shadow-sm transition-all whitespace-nowrap flex-shrink-0">
            <span class="material-symbols-outlined text-[18px]">storefront</span>
            <span>{{ __('Explorer le marketplace') }}</span>
        </a>
    </div>

    <!-- Alertes inline -->
    @if(session('success'))
    <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm font-semibold flex items-center gap-2.5">
        <span class="material-symbols-outlined text-[20px] text-emerald-600">check_circle</span>
        <span>{{ session('success') }}</span>
    </div>
    @endif

    @if(session('error'))
    <div class="p-4 rounded-2xl bg-red-50 border border-red-200 text-red-800 text-xs sm:text-sm font-semibold flex items-center gap-2.5">
        <span class="material-symbols-outlined text-[20px] text-red-600">error</span>
        <span>{{ session('error') }}</span>
    </div>
    @endif

    @if(isset($errors) && $errors->any())
    <div class="p-4 rounded-2xl bg-red-50 border border-red-200 text-red-800 text-xs sm:text-sm space-y-1">
        <div class="font-bold flex items-center gap-2">
            <span class="material-symbols-outlined text-[18px] text-red-600">warning</span>
            <span>{{ __('Veuillez corriger les erreurs suivantes :') }}</span>
        </div>
        <ul class="list-disc list-inside pl-1 space-y-0.5">
            @foreach($errors->all() as $err)
                <li>{{ $err }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <!-- Formulaire pour soumettre un nouveau signalement -->
        <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sm:p-6">
            <div class="flex items-center gap-2.5 pb-4 mb-4 border-b border-slate-100">
                <div class="w-9 h-9 rounded-xl bg-red-50 text-red-600 flex items-center justify-center flex-shrink-0">
                    <span class="material-symbols-outlined text-[20px]">report_problem</span>
                </div>
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">{{ __('Nouveau signalement') }}</h2>
                    <p class="text-xs text-slate-500">{{ __('Déclarez un abus, une arnaque ou un problème technique.') }}</p>
                </div>
            </div>

            @php
                $selectedAdId = (string) old('annonce_id', $preselectedAnnonceId ?? '');
                $selectedUserId = (string) old('reported_user_id', $preselectedUserId ?? '');
            @endphp
            <form action="{{ route('signalements.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf

                <!-- Annonce concernée (optionnel) -->
                <div>
                    <label for="dash-sig-annonce" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        {{ __('Annonce concernée (optionnel)') }}
                    </label>
                    <select id="dash-sig-annonce" name="annonce_id" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-600 cursor-pointer">
                        <option value="">{{ __('-- Signalement général (sans annonce précise) --') }}</option>
                        @foreach($annoncesDisponibles ?? [] as $adOption)
                            <option value="{{ $adOption->id }}" {{ $selectedAdId === (string) $adOption->id ? 'selected' : '' }}>
                                {{ $adOption->titre }} ({{ \App\Support\Categories::libelle($adOption->categorie) }} • {{ $adOption->lieu }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Utilisateur ou vendeur signalé (optionnel) -->
                <div>
                    <label for="dash-sig-user" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        {{ __('Utilisateur ou vendeur signalé (optionnel)') }}
                    </label>
                    <select id="dash-sig-user" name="reported_user_id" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-600 cursor-pointer">
                        <option value="">{{ __('-- Aucun utilisateur spécifique --') }}</option>
                        @foreach($utilisateursSignalables ?? [] as $uOption)
                            <option value="{{ $uOption->id }}" {{ $selectedUserId === (string) $uOption->id ? 'selected' : '' }}>
                                {{ $uOption->prenom }} {{ $uOption->nom }} ({{ __(ucfirst($uOption->profil ?? 'client')) }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Motif -->
                <div>
                    <label for="dash-sig-motif" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        {{ __('Motif') }} <span class="text-red-500">*</span>
                    </label>
                    <select id="dash-sig-motif" name="motif" required class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-600 cursor-pointer">
                        <option value="" disabled {{ old('motif') ? '' : 'selected' }}>{{ __('Sélectionner un motif') }}</option>
                        @foreach(\App\Models\Signalement::MOTIFS as $motifOption)
                            <option value="{{ $motifOption }}" {{ old('motif') === $motifOption ? 'selected' : '' }}>
                                {{ __($motifOption) }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Description -->
                <div>
                    <label for="dash-sig-description" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        {{ __('Description du problème') }} <span class="text-red-500">*</span>
                    </label>
                    <textarea id="dash-sig-description" name="description" rows="4" minlength="10" maxlength="2000" required
                              placeholder="{{ __('Décrivez les faits avec précision (au moins 10 caractères)...') }}"
                              class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500/20 focus:border-emerald-600">{{ old('description') }}</textarea>
                </div>

                <!-- Preuve optionnelle -->
                <div>
                    <label for="dash-sig-preuve" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        {{ __('Image justificative / Preuve (optionnelle)') }}
                    </label>
                    <input type="file" id="dash-sig-preuve" name="preuve" accept="image/jpeg,image/png,image/jpg,image/webp"
                           class="w-full text-xs text-slate-600 file:mr-3 file:py-2 file:px-3.5 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-emerald-50 file:text-emerald-800 hover:file:bg-emerald-100 cursor-pointer">
                    <p class="text-[11px] text-slate-500 mt-1">{{ __('JPG, JPEG, PNG ou WEBP • Maximum 5 Mo.') }}</p>
                </div>

                <button type="submit" class="w-full py-3 px-4 rounded-xl bg-[#047857] hover:bg-[#059669] text-white font-bold text-sm shadow-sm hover:shadow transition-all flex items-center justify-center gap-2 cursor-pointer whitespace-nowrap">
                    <span class="material-symbols-outlined text-[18px]">send</span>
                    <span>{{ __('Soumettre le signalement') }}</span>
                </button>
            </form>
        </div>

        <!-- Historique des signalements -->
        <div class="lg:col-span-7 space-y-4">
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-5 sm:p-6">
                <div class="flex items-center justify-between pb-4 mb-4 border-b border-slate-100">
                    <div>
                        <h2 class="text-base font-extrabold text-slate-900">{{ __('Historique de mes signalements') }}</h2>
                        <p class="text-xs text-slate-500">{{ __('Liste chronologique de toutes vos demandes envoyées.') }}</p>
                    </div>
                </div>

                @if($signalements->isEmpty())
                <div class="py-12 px-4 text-center">
                    <div class="w-14 h-14 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto mb-3">
                        <span class="material-symbols-outlined text-[28px]">flag</span>
                    </div>
                    <h3 class="text-sm font-bold text-slate-800 mb-1">{{ __('Aucun signalement envoyé') }}</h3>
                    <p class="text-xs text-slate-500 max-w-sm mx-auto">
                        {{ __('Utilisez le formulaire ci-contre ou le bouton « Signaler cette annonce » sur une annonce publique pour alerter notre modération.') }}
                    </p>
                </div>
                @else
                <div class="space-y-4">
                    @foreach($signalements as $sig)
                    @php
                        $badge = $sig->statutBadge();
                        $ad = $sig->annonce;
                        $adPhoto = null;
                        if ($ad) {
                            $photos = is_array($ad->photos) ? $ad->photos : (is_string($ad->photos) ? json_decode($ad->photos, true) ?? [] : []);
                            $adPhoto = count($photos) > 0
                                ? $ad->photoUrl($photos[0])
                                : asset('photo/default.png');
                        }
                    @endphp
                    <div class="rounded-2xl border border-slate-200/80 bg-slate-50/50 p-4 sm:p-5 space-y-3 hover:border-slate-300 transition-colors">
                        <!-- Ligne supérieure : Date + Motif + Badge de statut -->
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="inline-flex items-center gap-1 text-xs font-bold text-slate-800 bg-white px-2.5 py-1 rounded-lg border border-slate-200">
                                    <span class="material-symbols-outlined text-[15px] text-red-500">flag</span>
                                    {{ __($sig->motif) }}
                                </span>
                                <span class="text-xs text-slate-500 flex items-center gap-1">
                                    <span class="material-symbols-outlined text-[14px]">calendar_today</span>
                                    {{ $sig->created_at ? $sig->created_at->format('d/m/Y H:i') : __('Récemment') }}
                                </span>
                            </div>

                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold border {{ $badge['classes'] }}">
                                <span class="material-symbols-outlined text-[14px]">{{ $badge['icon'] }}</span>
                                <span>{{ __($badge['label']) }}</span>
                            </span>
                        </div>

                        <!-- Annonce liée -->
                        <div class="bg-white rounded-xl border border-slate-200/70 p-3 flex items-center gap-3">
                            @if($ad)
                                <img src="{{ $adPhoto }}" alt="{{ $ad->titre }}" class="w-12 h-12 rounded-lg object-cover border border-slate-100 flex-shrink-0">
                                <div class="min-w-0 flex-1">
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-700 block">{{ \App\Support\Categories::libelle($ad->categorie) }} • {{ $ad->lieu }}</span>
                                    <a href="{{ route('page_client', ['id' => $ad->user_id]) }}" class="text-sm font-bold text-slate-900 hover:text-emerald-700 truncate block">
                                        {{ $ad->titre }}
                                    </a>
                                </div>
                            @elseif($sig->reportedUser)
                                <div class="w-10 h-10 rounded-lg bg-slate-100 text-emerald-700 flex items-center justify-center flex-shrink-0">
                                    <span class="material-symbols-outlined text-[20px]">person_alert</span>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <span class="text-[11px] font-bold uppercase tracking-wider text-slate-500 block">{{ __('Signalement visant un utilisateur') }}</span>
                                    <a href="{{ route('page_client', ['id' => $sig->reportedUser->id]) }}" class="text-sm font-bold text-slate-900 hover:text-emerald-700 truncate block">
                                        {{ $sig->reportedUser->prenom }} {{ $sig->reportedUser->nom }}
                                    </a>
                                </div>
                            @elseif($sig->annonce_id)
                                <div class="w-10 h-10 rounded-lg bg-slate-100 text-slate-500 flex items-center justify-center flex-shrink-0">
                                    <span class="material-symbols-outlined text-[20px]">inventory_2</span>
                                </div>
                                <div class="text-xs text-slate-600 font-medium">
                                    {{ __('Annonce associée supprimée') }} (#{{ $sig->annonce_id }})
                                </div>
                            @else
                                <div class="w-10 h-10 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center flex-shrink-0">
                                    <span class="material-symbols-outlined text-[20px]">public</span>
                                </div>
                                <div class="text-xs text-slate-700 font-semibold">
                                    {{ __('Signalement général sur la plateforme') }}
                                </div>
                            @endif
                        </div>

                        <!-- Description -->
                        <p class="text-xs sm:text-sm text-slate-700 leading-relaxed whitespace-pre-line">{{ $sig->description }}</p>

                        <!-- Preuve éventuelle -->
                        @if($sig->preuve_url)
                        <div class="flex flex-wrap items-center gap-3">
                            <button type="button"
                                    onclick="openClientSigProofModal(@js($sig->preuve_url), @js(__($sig->motif)))"
                                    class="inline-flex items-center gap-2 text-xs font-bold text-emerald-700 hover:text-emerald-800 bg-emerald-50 hover:bg-emerald-100 px-3 py-1.5 rounded-xl transition-colors cursor-pointer">
                                <img src="{{ $sig->preuve_url }}" alt="{{ __('Preuve justificative') }}" class="w-6 h-6 rounded object-cover border border-emerald-200 flex-shrink-0">
                                <span>{{ __('Voir la preuve jointe') }}</span>
                            </button>
                            <a href="{{ $sig->preuve_url }}" target="_blank" rel="noopener noreferrer" class="text-[11px] font-bold text-slate-600 hover:text-emerald-700 hover:underline whitespace-nowrap">
                                {{ __('Ouvrir l\'original ↗') }}
                            </a>
                        </div>
                        @endif

                        <!-- Réponse de l'administrateur -->
                        <div class="pt-3 border-t border-slate-200/70">
                            @if(!empty($sig->reponse_admin))
                                <div class="p-3 rounded-xl bg-emerald-50/70 border border-emerald-200 text-xs text-emerald-950 space-y-1">
                                    <span class="font-bold flex items-center gap-1 text-emerald-800">
                                        <span class="material-symbols-outlined text-[16px]">admin_panel_settings</span>
                                        {{ __('Réponse de l\'administration :') }}
                                    </span>
                                    <p class="leading-relaxed whitespace-pre-line">{{ $sig->reponse_admin }}</p>
                                </div>
                            @else
                                <p class="text-[11px] text-slate-500 italic flex items-center gap-1.5">
                                    <span class="material-symbols-outlined text-[15px] text-slate-400">schedule</span>
                                    <span>{{ __('En attente de traitement par l\'équipe de modération.') }}</span>
                                </p>
                            @endif
                        </div>
                    </div>
                    @endforeach
                </div>
                @endif
            </div>
        </div>
    </div>
</div>

@push('modals')
<div id="client-sig-proof-modal" class="fixed inset-0 z-50 hidden bg-slate-950/75 backdrop-blur-sm flex items-center justify-center p-4" onclick="closeClientSigProofModal(event)">
    <div class="client-glass-modal rounded-3xl max-w-2xl w-full p-5 shadow-2xl space-y-4" onclick="event.stopPropagation()">
        <div class="flex items-center justify-between gap-3 border-b client-border-divider pb-3">
            <div class="flex items-center gap-2 min-w-0">
                <span class="material-symbols-outlined text-emerald-400 text-[20px] flex-shrink-0">image</span>
                <h3 id="client-sig-proof-title" class="text-sm font-extrabold client-text-main truncate">{{ __('Pièce justificative du signalement') }}</h3>
            </div>
            <button type="button" onclick="closeClientSigProofModal()" class="p-1.5 rounded-xl client-glass-subtle client-text-muted hover:client-text-main cursor-pointer" aria-label="{{ __('Fermer') }}">
                <span class="material-symbols-outlined text-[20px]">close</span>
            </button>
        </div>
        <div class="rounded-2xl overflow-hidden bg-slate-950/50 border client-border-divider flex items-center justify-center max-h-[70vh]">
            <img id="client-sig-proof-img" src="data:image/gif;base64,R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7" alt="{{ __('Preuve justificative') }}" class="max-h-[68vh] w-auto max-w-full object-contain">
        </div>
        <div class="flex justify-end">
            <a id="client-sig-proof-link" href="#" target="_blank" rel="noopener noreferrer" class="px-4 py-2 rounded-xl bg-[#047857] hover:bg-[#059669] text-white text-xs font-bold inline-flex items-center gap-1.5">
                <span>{{ __('Ouvrir l\'original ↗') }}</span>
            </a>
        </div>
    </div>
</div>
@endpush

@push('scripts')
<script>
    function openClientSigProofModal(url, title) {
        const modal = document.getElementById('client-sig-proof-modal');
        const img = document.getElementById('client-sig-proof-img');
        const link = document.getElementById('client-sig-proof-link');
        const heading = document.getElementById('client-sig-proof-title');
        if (img) img.src = url;
        if (link) link.href = url;
        if (heading && title) heading.textContent = title;
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
    }
    function closeClientSigProofModal(evt) {
        if (evt && evt.target && evt.currentTarget && evt.target !== evt.currentTarget) return;
        const modal = document.getElementById('client-sig-proof-modal');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    }
</script>
<script src="{{ asset('js/compresser-images.js') }}" defer></script>
@endpush
@endsection
