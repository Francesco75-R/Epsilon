@extends('layouts.admin', ['activeSection' => 'overview'])

@section('title', __('Tableau de bord Administrateur') . ' | TogoTroc')

@section('content')
<!-- EN-TÊTE DU CONTENU (Titre + Pilules d'action dont "+ Assigner un vendeur") -->
<div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-extrabold admin-text-main tracking-tight">{{ __('Tableau de bord TogoTroc') }}</h1>
        <p class="text-xs sm:text-sm admin-text-sub mt-1 font-medium">
            {{ __('Aperçu en temps réel de l\'activité, des vendeurs et des contrôles de conformité') }}
        </p>
    </div>

    <div class="flex flex-wrap items-center gap-2.5 sm:gap-3">
        <a href="{{ route('admin.journal') }}"
           class="admin-pill-secondary inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs font-bold transition hover:brightness-110 backdrop-blur-md">
            <span class="material-symbols-outlined text-[17px]">history</span>
            <span>{{ __('Journal d\'activité') }}</span>
        </a>

        <button type="button"
                onclick="openAssignVendeurModal()"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs font-bold text-white shadow-lg transition duration-200 hover:brightness-110 active:scale-95 cursor-pointer"
                style="background: #047857; box-shadow: 0 4px 18px rgba(4, 120, 87, 0.42);">
            <span class="material-symbols-outlined text-[17px]">person_add</span>
            <span>+ {{ __('Assigner un vendeur') }}</span>
        </button>

        <a href="{{ route('admin.verifications.index', ['status' => 'pending']) }}"
           class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs font-bold text-white shadow-lg transition duration-200 hover:brightness-110 active:scale-95"
           style="background: #1D4ED8; box-shadow: 0 4px 18px rgba(29, 78, 216, 0.40);">
            <span class="material-symbols-outlined text-[17px]">verified_user</span>
            <span>+ {{ __('Vérifier les KYC') }}</span>
        </a>
    </div>
</div>

<!-- 3. LES 4 CARTES KPI UTILES -->
<section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
    <!-- CARTE 1 : Total Utilisateurs -->
    <a href="{{ route('admin.users.index') }}"
       class="admin-kpi-card rounded-[20px] p-5 transition-transform hover:-translate-y-1 duration-200 shadow-xl flex flex-col justify-between">
        <div class="flex items-center justify-between gap-2">
            <div class="w-10 h-10 rounded-xl flex items-center justify-center bg-blue-50 text-blue-900 shadow-inner">
                <span class="material-symbols-outlined text-[22px]">group</span>
            </div>
            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold text-emerald-800 bg-emerald-100/90 border border-emerald-300">
                <span class="material-symbols-outlined text-[13px]">{{ $usersGrowthPct >= 0 ? 'arrow_upward' : 'arrow_downward' }}</span>
                +{{ $usersThisMonth }} {{ __('ce mois') }} ({{ $usersGrowthPct >= 0 ? '+' : '' }}{{ $usersGrowthPct }}%)
            </span>
        </div>
        <div class="mt-4">
            <span class="text-3xl font-extrabold text-slate-900 tracking-tight">{{ number_format($totalUsers, 0, ',', ' ') }}</span>
            <h3 class="text-xs font-bold text-slate-600 uppercase tracking-wider mt-1">{{ __('Total Utilisateurs') }}</h3>
        </div>
        <p class="text-[11px] text-slate-600 font-medium mt-3 pt-2.5 border-t border-slate-200/80 flex items-center gap-1">
            <span class="material-symbols-outlined text-[14px] text-emerald-600">trending_up</span>
            {{ number_format($vendeursCount, 0, ',', ' ') }} {{ __('vendeur(s)') }} • {{ number_format($clientsCount, 0, ',', ' ') }} {{ __('client(s)') }}
        </p>
    </a>

    <!-- CARTE 2 : Annonces publiées -->
    <a href="{{ route('admin.annonces.index') }}"
       class="admin-kpi-card rounded-[20px] p-5 transition-transform hover:-translate-y-1 duration-200 shadow-xl flex flex-col justify-between">
        <div class="flex items-center justify-between gap-2">
            <div class="w-10 h-10 rounded-xl flex items-center justify-center bg-blue-50 text-blue-900 shadow-inner">
                <span class="material-symbols-outlined text-[22px]">inventory_2</span>
            </div>
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold text-blue-800 bg-blue-100/90 border border-blue-300">
                {{ __('Actives') }}
            </span>
        </div>
        <div class="mt-4">
            <span class="text-3xl font-extrabold text-slate-900 tracking-tight">{{ number_format($totalAnnonces, 0, ',', ' ') }}</span>
            <h3 class="text-xs font-bold text-slate-600 uppercase tracking-wider mt-1">{{ __('Annonces publiées') }}</h3>
        </div>
        <p class="text-[11px] text-slate-600 font-medium mt-3 pt-2.5 border-t border-slate-200/80 truncate">
            {{ __('Stock global') }} : {{ number_format($totalStock, 0, ',', ' ') }} {{ __('article(s)') }}
        </p>
    </a>

    <!-- CARTE 3 : Vérifications KYC en attente -->
    <a href="{{ route('admin.verifications.index', ['status' => 'pending']) }}"
       class="admin-kpi-card rounded-[20px] p-5 transition-transform hover:-translate-y-1 duration-200 shadow-xl flex flex-col justify-between">
        <div class="flex items-center justify-between gap-2">
            <div class="w-10 h-10 rounded-xl flex items-center justify-center bg-emerald-50 text-emerald-700 shadow-inner flex-shrink-0">
                <span class="material-symbols-outlined text-[22px]">verified_user</span>
            </div>
            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-extrabold text-white bg-emerald-600 shadow-sm whitespace-nowrap">
                <span class="w-1.5 h-1.5 rounded-full bg-white {{ $pendingKycCount > 0 ? 'animate-pulse' : '' }}"></span>
                {{ __('À valider') }}
            </span>
        </div>
        <div class="mt-4">
            <span class="text-3xl font-extrabold text-slate-900 tracking-tight">{{ number_format($pendingKycCount, 0, ',', ' ') }}</span>
            <h3 class="text-xs font-bold text-slate-600 uppercase tracking-wider mt-1">{{ __('Vérifications KYC en attente') }}</h3>
        </div>
        <p class="text-[11px] text-emerald-700 font-bold mt-3 pt-2.5 border-t border-slate-200/80 flex items-center gap-1">
            <span class="material-symbols-outlined text-[14px]">pending_actions</span>
            {{ __('Dossiers vendeurs prioritaires') }}
        </p>
    </a>

    <!-- CARTE 4 : Signalements ouverts -->
    <a href="{{ route('admin.signalements.index', ['statut' => 'en_attente']) }}"
       class="admin-kpi-card rounded-[20px] p-5 transition-transform hover:-translate-y-1 duration-200 shadow-xl flex flex-col justify-between">
        <div class="flex items-center justify-between gap-2">
            <div class="w-10 h-10 rounded-xl flex items-center justify-center bg-rose-50 text-rose-700 shadow-inner flex-shrink-0">
                <span class="material-symbols-outlined text-[22px]">report_problem</span>
            </div>
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold text-rose-800 bg-rose-100 border border-rose-300 whitespace-nowrap">
                {{ __('Litiges à traiter') }}
            </span>
        </div>
        <div class="mt-4">
            <span class="text-3xl font-extrabold text-slate-900 tracking-tight">{{ number_format($openSignalementsCount, 0, ',', ' ') }}</span>
            <h3 class="text-xs font-bold text-slate-600 uppercase tracking-wider mt-1">{{ __('Signalements ouverts') }}</h3>
        </div>
        <p class="text-[11px] text-rose-700 font-semibold mt-3 pt-2.5 border-t border-slate-200/80 flex items-center gap-1">
            <span class="material-symbols-outlined text-[14px]">warning</span>
            {{ $openSignalementsCount > 0 ? __('Traitement sous 24h requis') : __('Aucun litige en attente') }}
        </p>
    </a>
</section>

<!-- 4. RANGÉE 1 DES GRAPHIQUES (60% / 40%) -->
<section class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
    <!-- GRAPHIQUE 1 : Barres mensuelles -->
    <div class="admin-glass-panel lg:col-span-7 rounded-[22px] p-5 shadow-xl flex flex-col justify-between relative overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 pb-3 border-b admin-border-divider">
            <div>
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-emerald-400 text-[20px]">bar_chart</span>
                    <h2 class="text-sm font-bold admin-text-main">{{ __('Annonces publiées chaque mois') }}</h2>
                </div>
                <p class="text-xs admin-text-muted mt-0.5">
                    {{ __('Activité mensuelle') }} {{ $currentYear }} • {{ __($currentMonthLabel) }} : <strong class="text-emerald-400">{{ $currentMonthAnnoncesCount }} {{ __('annonce(s)') }}</strong>
                </p>
            </div>
            <div class="inline-flex p-1 rounded-full admin-glass-subtle">
                <button id="btn-period-6m" onclick="switchAnnoncesPeriod('6m')" class="px-3 py-1 rounded-full text-[11px] font-medium admin-text-muted hover:admin-text-main transition cursor-pointer" type="button">{{ __('6 mois') }}</button>
                <button id="btn-period-1y" onclick="switchAnnoncesPeriod('1y')" class="px-3 py-1 rounded-full text-[11px] font-bold bg-blue-600 text-white shadow-sm transition cursor-pointer" type="button">{{ __('1 an') }}</button>
            </div>
        </div>

        <div class="pt-4 relative h-56">
            <canvas id="chart-annonces-mensuelles"></canvas>
        </div>

        <div class="mt-2 pt-3 flex flex-wrap items-center justify-between gap-2 text-xs admin-text-sub border-t admin-border-divider">
            <span class="font-medium admin-text-muted">{{ __('Moyenne mensuelle') }} ({{ $currentYear }}) : <strong class="admin-text-main">{{ $annoncesMonthlyAverage }} / {{ __('mois') }}</strong></span>
            <span class="font-bold text-emerald-400 flex items-center gap-1">
                <span class="material-symbols-outlined text-[15px]">trending_up</span>
                {{ $annoncesYoYPct >= 0 ? '+' : '' }}{{ $annoncesYoYPct }}% {{ __('vs année précédente') }}
            </span>
        </div>
    </div>

    <!-- GRAPHIQUE 2 : Anneau "Vendeurs vs Non-vendeurs" -->
    <div class="admin-glass-panel lg:col-span-5 rounded-[22px] p-5 shadow-xl flex flex-col justify-between relative overflow-hidden">
        <div class="flex items-center justify-between pb-3 border-b admin-border-divider">
            <div>
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-emerald-400 text-[20px]">pie_chart</span>
                    <h2 class="text-sm font-bold admin-text-main">{{ __('Vendeurs vs Non-vendeurs') }}</h2>
                </div>
                <p class="text-xs admin-text-muted mt-0.5">{{ __('Typologie réelle des comptes inscrits') }}</p>
            </div>
            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold admin-glass-subtle admin-text-sub">{{ __('Base active') }}</span>
        </div>

        <div class="relative flex items-center justify-center py-3 h-48">
            <canvas id="chart-vendeurs-ratio"></canvas>
            <div class="absolute inset-0 flex flex-col items-center justify-center pointer-events-none">
                <span class="text-2xl font-black admin-text-main leading-none">{{ number_format($totalUsers, 0, ',', ' ') }}</span>
                <span class="text-[10px] font-bold admin-text-muted uppercase tracking-widest mt-1">{{ __('Total') }}</span>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-3 pt-3 border-t admin-border-divider text-xs">
            <div class="p-2.5 rounded-xl admin-glass-subtle">
                <div class="flex items-center gap-2 mb-1">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 shadow-[0_0_6px_#10B981]"></span>
                    <span class="font-bold admin-text-sub">{{ __('Vendeurs vérifiés') }}</span>
                </div>
                <div class="text-sm font-extrabold admin-text-main">{{ number_format($vendeursCount, 0, ',', ' ') }} <span class="text-xs font-semibold text-emerald-400">({{ $vendeursPct }}%)</span></div>
            </div>
            <div class="p-2.5 rounded-xl admin-glass-subtle">
                <div class="flex items-center gap-2 mb-1">
                    <span class="w-2.5 h-2.5 rounded-full bg-blue-600"></span>
                    <span class="font-bold admin-text-sub">{{ __('Non-vendeurs (Clients)') }}</span>
                </div>
                <div class="text-sm font-extrabold admin-text-main">{{ number_format($clientsCount, 0, ',', ' ') }} <span class="text-xs font-semibold text-blue-400">({{ $clientsPct }}%)</span></div>
            </div>
        </div>
    </div>
</section>

<!-- 5. RANGÉE 2 : GRAPHIQUE 3 PAR CATÉGORIE & ACTIONS RAPIDES / DOSSIERS KYC -->
<section class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch pb-2">
    <!-- GRAPHIQUE 3 : Détail des annonces par catégorie -->
    <div class="admin-glass-panel lg:col-span-5 rounded-[22px] p-5 shadow-xl flex flex-col justify-between relative overflow-hidden">
        <div class="flex items-center justify-between pb-3 border-b admin-border-divider">
            <div>
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-blue-400 text-[20px]">category</span>
                    <h2 class="text-sm font-bold admin-text-main">{{ __('Détail des annonces par catégorie') }}</h2>
                </div>
                <p class="text-xs admin-text-muted mt-0.5">{{ __('Volumes réels répartis sur le catalogue') }}</p>
            </div>
            <span class="text-xs font-extrabold text-emerald-400">{{ number_format($totalAnnonces, 0, ',', ' ') }} {{ __('Active(s)') }}</span>
        </div>

        @if($categoriesBreakdown->isEmpty())
            <div class="py-12 text-center text-xs admin-text-muted">
                {{ __('Aucune annonce enregistrée dans le catalogue.') }}
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-12 gap-4 items-center my-3">
                <div class="sm:col-span-5 h-36 flex items-center justify-center relative">
                    <canvas id="chart-categories-donut"></canvas>
                </div>
                <div class="sm:col-span-7 space-y-2.5">
                    @foreach($categoriesBreakdown as $catItem)
                    <div>
                        <div class="flex justify-between text-xs font-semibold mb-1 gap-2">
                            <a href="{{ route('admin.annonces.index', ['categorie' => $catItem['categorie']]) }}" class="admin-text-sub hover:text-emerald-400 flex items-center gap-1.5 truncate">
                                <span class="w-2 h-2 rounded-full flex-shrink-0" style="background: {{ $catItem['color'] }};"></span>
                                <span class="truncate">{{ \App\Support\Categories::libelle($catItem['categorie']) }}</span>
                            </a>
                            <span class="admin-text-main font-bold whitespace-nowrap">{{ $catItem['percentage'] }}% <span class="admin-text-muted font-normal">({{ $catItem['total'] }})</span></span>
                        </div>
                        <div class="w-full h-1.5 bg-slate-800/60 rounded-full overflow-hidden">
                            <div class="h-full rounded-full" style="width: {{ $catItem['percentage'] }}%; background: {{ $catItem['color'] }};"></div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="pt-2.5 border-t admin-border-divider flex items-center justify-between text-[11px] admin-text-muted">
            <span>{{ __('Catalogue segmenté en') }} {{ $categoriesBreakdown->count() }} {{ __('filière(s)') }}</span>
            <a class="text-emerald-400 hover:underline font-semibold" href="{{ route('admin.annonces.index') }}">{{ __('Gérer les catégories') }} →</a>
        </div>
    </div>

    <!-- BLOC ACTIONS RAPIDES & DOSSIERS RÉCENTS -->
    <div class="admin-glass-panel lg:col-span-7 rounded-[22px] p-5 shadow-xl flex flex-col justify-between relative overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b admin-border-divider">
            <div>
                <div class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-emerald-400 text-[20px]">assignment_turned_in</span>
                    <h2 class="text-sm font-bold admin-text-main">{{ __('Actions rapides & Dossiers récents') }}</h2>
                </div>
                <p class="text-xs admin-text-muted mt-0.5">{{ __('Validation KYC, promotion vendeur & signalements prioritaires') }}</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button"
                        onclick="openAssignVendeurModal()"
                        class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-emerald-500/20 text-emerald-400 hover:bg-emerald-500 hover:text-white border border-emerald-500/35 transition cursor-pointer whitespace-nowrap">
                    + {{ __('Assigner un vendeur') }}
                </button>
                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 whitespace-nowrap">
                    {{ $pendingKycCount + $openSignalementsCount }} {{ __('en attente') }}
                </span>
            </div>
        </div>

        <!-- Section 1 : Demandes KYC récentes -->
        <div class="mt-3">
            <div class="text-[11px] font-bold uppercase tracking-wider admin-text-muted mb-2 flex items-center justify-between">
                <span>{{ __('Vérifications KYC récentes') }}</span>
                <a href="{{ route('admin.verifications.index') }}" class="text-[11px] text-emerald-400 hover:underline font-semibold">
                    {{ $pendingKycCount }} {{ __('en attente') }} • {{ __('Tout voir') }} →
                </a>
            </div>

            @if($recentKyc->isEmpty())
                <div class="p-4 rounded-xl admin-glass-subtle text-center text-xs admin-text-muted">
                    {{ __('Aucune demande KYC en attente pour le moment.') }}
                </div>
            @else
                <div class="space-y-2">
                    @foreach($recentKyc as $v)
                        @php
                            $vUser = $v->user;
                            $vName = $vUser ? trim("{$vUser->prenom} {$vUser->nom}") : __('Utilisateur') . " #{$v->user_id}";
                            $vInit = strtoupper(
                                mb_substr((string) ($vUser->prenom ?? 'U'), 0, 1, 'UTF-8')
                                . mb_substr((string) ($vUser->nom ?? 'S'), 0, 1, 'UTF-8')
                            );
                            $mediaDisk = \Illuminate\Support\Facades\Storage::disk(config('filesystems.media_disk'));
                            $selfieExists = $v->photo && (str_starts_with($v->photo, 'http') || $mediaDisk->exists($v->photo));
                            $carteExists = $v->carte && (str_starts_with($v->carte, 'http') || $mediaDisk->exists($v->carte));
                            $selfieUrl = $selfieExists
                                ? (str_starts_with($v->photo, 'http') ? $v->photo : $mediaDisk->url($v->photo))
                                : asset('photo/default.png');
                            $carteUrl = $carteExists
                                ? (str_starts_with($v->carte, 'http') ? $v->carte : $mediaDisk->url($v->carte))
                                : asset('photo/default.png');
                        @endphp
                        <div class="p-2.5 rounded-xl admin-glass-subtle transition flex flex-wrap sm:flex-nowrap items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-9 h-9 rounded-lg bg-emerald-500/20 text-emerald-400 flex items-center justify-center font-bold text-xs flex-shrink-0">
                                    {{ $vInit }}
                                </div>
                                <div class="min-w-0">
                                    <h4 class="text-xs font-bold admin-text-main truncate">{{ $vName }}</h4>
                                    <p class="text-[11px] admin-text-muted truncate">
                                        {{ $vUser?->email ?? __('Sans e-mail') }} • {{ __('Reçu') }} {{ $v->created_at?->format('d/m H:i') }}
                                    </p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 flex-shrink-0">
                                <span class="px-2 py-0.5 rounded text-[10px] font-semibold bg-amber-500/20 text-amber-300 border border-amber-500/30">
                                    {{ __($v->status) }}
                                </span>
                                <button type="button"
                                        data-id="{{ $v->id }}"
                                        data-name="{{ $vName }}"
                                        data-meta="{{ ($vUser?->email ?? '') . ' • ' . ($v->created_at?->format('d/m/Y H:i') ?? '') }}"
                                        data-selfie="{{ $selfieUrl }}"
                                        data-carte="{{ $carteUrl }}"
                                        data-approve-url="{{ route('admin.verifications.approve', $v->id) }}"
                                        data-reject-url="{{ route('admin.verifications.reject', $v->id) }}"
                                        onclick="openKycModal(this)"
                                        class="px-2.5 py-1 rounded-lg text-xs font-bold bg-blue-600 hover:bg-blue-500 text-white transition shadow-sm cursor-pointer">
                                    {{ __('Examiner') }}
                                </button>
                                <form action="{{ route('admin.verifications.approve', $v->id) }}" method="POST" class="inline">
                                    @csrf
                                    <button type="submit" class="px-2.5 py-1 rounded-lg text-xs font-bold bg-emerald-500 hover:bg-emerald-400 text-white transition shadow-sm cursor-pointer">
                                        {{ __('Approuver') }}
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <!-- Section 2 : Signalements urgents -->
        <div class="mt-3 pt-3 border-t admin-border-divider">
            <div class="text-[11px] font-bold uppercase tracking-wider text-rose-400 mb-2 flex items-center justify-between">
                <span>{{ __('Signalements urgents') }}</span>
                <a href="{{ route('admin.signalements.index', ['statut' => 'en_attente']) }}" class="text-[10px] text-rose-300 hover:underline font-semibold">
                    {{ $openSignalementsCount }} {{ __('alerte(s)') }} • {{ __('Gérer') }} →
                </a>
            </div>
            @if($urgentSignalements->isEmpty())
                <div class="p-3 rounded-xl admin-glass-subtle text-xs admin-text-muted text-center">
                    {{ __('Aucun signalement urgent en attente de traitement.') }}
                </div>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                    @foreach($urgentSignalements as $sigItem)
                    <div class="p-2.5 rounded-xl bg-rose-500/10 border border-rose-500/25 flex items-center justify-between gap-2">
                        <div class="min-w-0">
                            <span class="text-xs font-bold text-rose-300 block truncate">{{ __($sigItem->motif) }}</span>
                            <span class="text-[10px] admin-text-muted block truncate">
                                {{ $sigItem->annonce ? __('Annonce') . ' : ' . $sigItem->annonce->titre : __('Signalement général') }}
                            </span>
                        </div>
                        <a href="{{ route('admin.signalements.index', ['statut' => 'en_attente']) }}"
                           class="px-2.5 py-1 rounded-lg text-[11px] font-bold bg-rose-500 text-white hover:bg-rose-400 transition flex-shrink-0">
                            {{ __('Traiter') }}
                        </a>
                    </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</section>
@endsection

@push('modals')
    @include('admin.partials.assign_vendeur_modal')
    @include('admin.partials.kyc_preview_modal')
@endpush

@push('scripts')
<script>
    const yearlyLabels = @json(array_map(fn($l) => __($l), $yearlyLabels));
    const yearlyCounts = @json($yearlyCounts);
    const sixMonthsLabels = @json(array_map(fn($l) => __($l), $sixMonthsLabels));
    const sixMonthsCounts = @json($sixMonthsCounts);
    const currentMonthIndex = {{ (int) $currentMonthIndex }};
    const vendeursCountVal = {{ (int) $vendeursCount }};
    const clientsCountVal = {{ (int) $clientsCount }};
    const categoryChartLabels = @json($categoriesBreakdown->pluck('categorie')->map(fn($c) => \App\Support\Categories::libelle($c))->values());
    const categoryChartCounts = @json($categoriesBreakdown->pluck('total')->values());
    const categoryChartColors = @json($categoriesBreakdown->pluck('color')->values());
    const labelAnnoncesPubliees = @js(__('Annonces publiées'));
    const labelVendeursVerifies = @js(__('Vendeurs vérifiés'));
    const labelClientsNonVendeurs = @js(__('Non-vendeurs (Clients)'));

    let annoncesBarChart = null;
    let vendeursDonutChart = null;
    let categoriesDonutChart = null;
    let activeAnnoncesPeriod = '1y';

    function getThemeChartPalette() {
        const isLight = document.documentElement.classList.contains('light');
        return {
            tickColor: isLight ? '#475569' : '#94a3b8',
            gridColor: isLight ? 'rgba(10, 17, 40, 0.08)' : 'rgba(255, 255, 255, 0.09)',
            legendColor: isLight ? '#0A1128' : '#e2e8f0'
        };
    }

    function getAnnoncesSeries(period) {
        const labels = period === '6m' ? sixMonthsLabels : yearlyLabels;
        const data = period === '6m' ? sixMonthsCounts : yearlyCounts;
        const highlightIdx = period === '6m' ? labels.length - 1 : currentMonthIndex;
        const bgColors = labels.map((_, idx) => idx === highlightIdx ? '#10B981' : '#1D4ED8');
        const hoverColors = labels.map((_, idx) => idx === highlightIdx ? '#34D399' : '#3B82F6');
        return { labels, data, bgColors, hoverColors };
    }

    function renderAdminDashboardCharts() {
        if (typeof Chart === 'undefined') return;
        const theme = getThemeChartPalette();

        const ctxBar = document.getElementById('chart-annonces-mensuelles');
        if (ctxBar) {
            if (annoncesBarChart) annoncesBarChart.destroy();
            const series = getAnnoncesSeries(activeAnnoncesPeriod);
            annoncesBarChart = new Chart(ctxBar, {
                type: 'bar',
                data: {
                    labels: series.labels,
                    datasets: [{
                        label: labelAnnoncesPubliees,
                        data: series.data,
                        backgroundColor: series.bgColors,
                        hoverBackgroundColor: series.hoverColors,
                        borderRadius: 8,
                        borderSkipped: false,
                        maxBarThickness: 32
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#0A1128',
                            titleColor: '#ffffff',
                            bodyColor: '#6ffbbe',
                            padding: 10,
                            cornerRadius: 10
                        }
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            ticks: { color: theme.tickColor, font: { size: 11, weight: '600' } }
                        },
                        y: {
                            beginAtZero: true,
                            grid: { color: theme.gridColor },
                            ticks: { precision: 0, color: theme.tickColor, font: { size: 11, weight: '600' } }
                        }
                    }
                }
            });
        }

        const ctxVendeurs = document.getElementById('chart-vendeurs-ratio');
        if (ctxVendeurs) {
            if (vendeursDonutChart) vendeursDonutChart.destroy();
            const hasUsers = (vendeursCountVal + clientsCountVal) > 0;
            vendeursDonutChart = new Chart(ctxVendeurs, {
                type: 'doughnut',
                data: {
                    labels: [labelVendeursVerifies, labelClientsNonVendeurs],
                    datasets: [{
                        data: hasUsers ? [vendeursCountVal, clientsCountVal] : [0, 1],
                        backgroundColor: hasUsers ? ['#10B981', '#1D4ED8'] : ['rgba(148,163,184,0.2)', 'rgba(148,163,184,0.2)'],
                        borderWidth: 0,
                        hoverOffset: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '74%',
                    plugins: { legend: { display: false } }
                }
            });
        }

        const ctxCats = document.getElementById('chart-categories-donut');
        if (ctxCats && categoryChartLabels.length > 0) {
            if (categoriesDonutChart) categoriesDonutChart.destroy();
            categoriesDonutChart = new Chart(ctxCats, {
                type: 'doughnut',
                data: {
                    labels: categoryChartLabels,
                    datasets: [{
                        data: categoryChartCounts,
                        backgroundColor: categoryChartColors,
                        borderWidth: 0,
                        hoverOffset: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '65%',
                    plugins: { legend: { display: false } }
                }
            });
        }
    }

    function switchAnnoncesPeriod(period) {
        activeAnnoncesPeriod = period;
        const btn6 = document.getElementById('btn-period-6m');
        const btn12 = document.getElementById('btn-period-1y');
        if (btn6 && btn12) {
            if (period === '6m') {
                btn6.className = 'px-3 py-1 rounded-full text-[11px] font-bold bg-blue-600 text-white shadow-sm transition cursor-pointer';
                btn12.className = 'px-3 py-1 rounded-full text-[11px] font-medium admin-text-muted transition cursor-pointer';
            } else {
                btn12.className = 'px-3 py-1 rounded-full text-[11px] font-bold bg-blue-600 text-white shadow-sm transition cursor-pointer';
                btn6.className = 'px-3 py-1 rounded-full text-[11px] font-medium admin-text-muted transition cursor-pointer';
            }
        }
        renderAdminDashboardCharts();
    }

    document.addEventListener('DOMContentLoaded', renderAdminDashboardCharts);
    window.addEventListener('epsilon:theme-changed', renderAdminDashboardCharts);
</script>
@endpush
