@extends('layouts.admin', ['activeSection' => 'rapports'])

@section('title', __('Rapports & Statistiques') . ' | TogoTroc Admin')

@section('content')
<div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
    <div>
        <h1 class="text-2xl font-extrabold admin-text-main tracking-tight">{{ __('Rapports & Statistiques') }}</h1>
        <p class="text-xs sm:text-sm admin-text-sub mt-1">
            {{ __('Analyse détaillée des comptes, du catalogue par catégorie et de la modération sur TogoTroc.') }}
        </p>
    </div>
    <a href="{{ route('admin.dashboard') }}" class="admin-pill-secondary inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs font-bold">
        <span class="material-symbols-outlined text-[17px]">arrow_back</span>
        <span>{{ __('Retour à la vue d\'ensemble') }}</span>
    </a>
</div>

<section class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
    <div class="admin-kpi-card rounded-[20px] p-5 shadow-xl">
        <span class="text-xs font-bold text-slate-600 uppercase tracking-wider">{{ __('Taux Vendeurs') }}</span>
        <p class="text-3xl font-extrabold text-slate-900 mt-2">{{ $vendeursPct }}%</p>
        <p class="text-[11px] text-emerald-700 font-semibold mt-2">{{ $vendeursCount }} {{ __('vendeur(s)') }} / {{ $totalUsers }} {{ __('utilisateur(s)') }}</p>
    </div>
    <div class="admin-kpi-card rounded-[20px] p-5 shadow-xl">
        <span class="text-xs font-bold text-slate-600 uppercase tracking-wider">{{ __('Stock Global') }}</span>
        <p class="text-3xl font-extrabold text-slate-900 mt-2">{{ number_format($totalStock, 0, ',', ' ') }}</p>
        <p class="text-[11px] text-blue-700 font-semibold mt-2">{{ __('Réparti sur') }} {{ $totalAnnonces }} {{ __('annonce(s)') }}</p>
    </div>
    <div class="admin-kpi-card rounded-[20px] p-5 shadow-xl">
        <span class="text-xs font-bold text-slate-600 uppercase tracking-wider">{{ __('Moyenne Mensuelle') }} ({{ $currentYear }})</span>
        <p class="text-3xl font-extrabold text-slate-900 mt-2">{{ $annoncesMonthlyAverage }}</p>
        <p class="text-[11px] text-slate-600 font-semibold mt-2">{{ __('Annonces publiées / mois') }}</p>
    </div>
    <div class="admin-kpi-card rounded-[20px] p-5 shadow-xl">
        <span class="text-xs font-bold text-slate-600 uppercase tracking-wider">{{ __('Total Signalements') }}</span>
        <p class="text-3xl font-extrabold text-slate-900 mt-2">{{ $signalementStats['total'] }}</p>
        <p class="text-[11px] text-rose-700 font-semibold mt-2">{{ $signalementStats['en_attente'] }} {{ __('en attente') }} • {{ $signalementStats['traite'] }} {{ __('traité(s)') }}</p>
    </div>
</section>

<section class="grid grid-cols-1 lg:grid-cols-12 gap-5">
    <div class="admin-glass-panel lg:col-span-7 rounded-[22px] p-5 shadow-xl">
        <h2 class="text-sm font-bold admin-text-main pb-3 border-b admin-border-divider">{{ __('Volume mensuel des annonces') }} ({{ $currentYear }})</h2>
        <div class="h-64 pt-4">
            <canvas id="rapports-bar-chart"></canvas>
        </div>
    </div>

    <div class="admin-glass-panel lg:col-span-5 rounded-[22px] p-5 shadow-xl flex flex-col justify-between">
        <div>
            <h2 class="text-sm font-bold admin-text-main pb-3 border-b admin-border-divider">{{ __('Top Vendeurs actifs') }}</h2>
            <div class="space-y-2.5 mt-4">
                @forelse($topVendeurs as $tv)
                    <div class="p-3 rounded-xl admin-glass-subtle flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="text-xs font-bold admin-text-main truncate">{{ $tv->prenom }} {{ $tv->nom }}</div>
                            <div class="text-[11px] admin-text-muted truncate">{{ $tv->email }}</div>
                        </div>
                        <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 flex-shrink-0">
                            {{ $tv->annonces_count }} {{ __('annonce(s)') }}
                        </span>
                    </div>
                @empty
                    <p class="text-xs admin-text-muted text-center py-8">{{ __('Aucun vendeur actif pour le moment.') }}</p>
                @endforelse
            </div>
        </div>
        <a href="{{ route('admin.users.vendeurs') }}" class="text-xs font-bold text-emerald-400 hover:underline pt-4 inline-block">
            {{ __('Voir tous les vendeurs vérifiés') }} →
        </a>
    </div>
</section>
@endsection

@push('scripts')
<script>
    const rapportLabels = @json(array_map(fn($l) => __($l), $yearlyLabels));
    const rapportDatasetLabel = @js(__('Annonces'));

    function renderRapportsChart() {
        if (typeof Chart === 'undefined') return;
        const ctx = document.getElementById('rapports-bar-chart');
        if (!ctx) return;
        const isLight = document.documentElement.classList.contains('light');
        const tickColor = isLight ? '#475569' : '#94a3b8';
        const gridColor = isLight ? 'rgba(10, 17, 40, 0.08)' : 'rgba(255, 255, 255, 0.09)';

        const labels = rapportLabels;
        const counts = @json($yearlyCounts);
        const highlightIdx = {{ (int) $currentMonthIndex }};

        if (window._rapportsBar) window._rapportsBar.destroy();
        window._rapportsBar = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: labels,
                datasets: [{
                    label: rapportDatasetLabel,
                    data: counts,
                    backgroundColor: labels.map((_, i) => i === highlightIdx ? '#10B981' : '#1D4ED8'),
                    borderRadius: 8
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { grid: { display: false }, ticks: { color: tickColor } },
                    y: { beginAtZero: true, grid: { color: gridColor }, ticks: { precision: 0, color: tickColor } }
                }
            }
        });
    }
    document.addEventListener('DOMContentLoaded', renderRapportsChart);
    window.addEventListener('epsilon:theme-changed', renderRapportsChart);
</script>
@endpush
