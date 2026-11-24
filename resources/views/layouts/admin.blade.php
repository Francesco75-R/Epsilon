@php
    $activeSection = $activeSection ?? 'overview';
    $adminAccount = Auth::guard('admin')->user() ?? Auth::user();
    $adminInitials = strtoupper(
        mb_substr((string) ($adminAccount->prenom ?? 'A'), 0, 1, 'UTF-8')
        . mb_substr((string) ($adminAccount->nom ?? 'E'), 0, 1, 'UTF-8')
    );
    $adminFullName = trim(($adminAccount->prenom ?? 'Admin') . ' ' . ($adminAccount->nom ?? 'Epsilon'));
    $pendingKycBadge = (int) ($adminPendingKycCount ?? 0);
    $openSigBadge = (int) ($adminOpenSignalementsCount ?? 0);
    $totalAnnoncesBadge = (int) ($adminTotalAnnoncesCount ?? 0);
    $sidebarCategories = $adminSidebarCategories ?? collect();
    $headerAlerts = $adminHeaderAlerts ?? collect();
    $totalAlertsCount = $pendingKycBadge + $openSigBadge;
@endphp
<!DOCTYPE html>
<html class="dark" lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('Epsilon Admin - Tableau de bord'))</title>

    <!-- Restaure immédiatement la luminosité choisie avant le premier rendu -->
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('epsilon_admin_theme');
                if (saved === 'light') {
                    document.documentElement.classList.remove('dark');
                    document.documentElement.classList.add('light');
                } else {
                    document.documentElement.classList.remove('light');
                    document.documentElement.classList.add('dark');
                }
            } catch (e) {}
        })();
    </script>

    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet" />
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        navy: '#0A1128',
                        emeraldEpsilon: '#006c4a',
                    },
                    fontFamily: {
                        sans: ['Plus Jakarta Sans', 'sans-serif'],
                        inter: ['Inter', 'sans-serif'],
                    }
                }
            }
        };
    </script>

    <style>
        :root {
            --admin-canvas-bg: linear-gradient(135deg, #061124 0%, #0A1128 50%, #0F2952 100%);
            --glass-sidebar-bg: rgba(10, 17, 40, 0.84);
            --glass-panel-bg: rgba(10, 25, 50, 0.80);
            --glass-modal-bg: rgba(10, 22, 46, 0.95);
            --glass-border: rgba(255, 255, 255, 0.16);
            --glass-subtle-bg: rgba(255, 255, 255, 0.06);
            --glass-subtle-hover: rgba(255, 255, 255, 0.12);
            --glass-input-bg: rgba(6, 17, 36, 0.68);
            --kpi-card-bg: rgba(255, 255, 255, 0.94);
            --kpi-card-border: rgba(255, 255, 255, 0.72);
            --admin-surface-ring: #0a1932;
            --admin-track-bg: rgba(255, 255, 255, 0.12);
            --admin-text-main: #ffffff;
            --admin-text-sub: #cbd5e1;
            --admin-text-muted: #a3b3c6;
            --admin-divider: rgba(255, 255, 255, 0.11);
            --admin-nav-active-bg: linear-gradient(135deg, #047857 0%, #1D4ED8 100%);
            --admin-chart-text: #a3b3c6;
            --admin-chart-grid: rgba(255, 255, 255, 0.09);
            --admin-pill-glass: rgba(255, 255, 255, 0.09);
            --admin-pill-border: rgba(255, 255, 255, 0.22);
        }

        html.light {
            --admin-canvas-bg: linear-gradient(135deg, #f0f5fb 0%, #e4edf8 52%, #e8f7f0 100%);
            --glass-sidebar-bg: rgba(255, 255, 255, 0.90);
            --glass-panel-bg: rgba(255, 255, 255, 0.88);
            --glass-modal-bg: rgba(255, 255, 255, 0.98);
            --glass-border: rgba(10, 17, 40, 0.12);
            --glass-subtle-bg: rgba(10, 17, 40, 0.045);
            --glass-subtle-hover: rgba(10, 17, 40, 0.09);
            --glass-input-bg: rgba(255, 255, 255, 0.96);
            --kpi-card-bg: rgba(255, 255, 255, 0.96);
            --kpi-card-border: rgba(10, 17, 40, 0.10);
            --admin-surface-ring: #ffffff;
            --admin-track-bg: rgba(10, 17, 40, 0.10);
            --admin-text-main: #0A1128;
            --admin-text-sub: #334155;
            --admin-text-muted: #475569;
            --admin-divider: rgba(10, 17, 40, 0.10);
            --admin-nav-active-bg: linear-gradient(135deg, #006c4a 0%, #1D4ED8 100%);
            --admin-chart-text: #475569;
            --admin-chart-grid: rgba(10, 17, 40, 0.08);
            --admin-pill-glass: rgba(255, 255, 255, 0.92);
            --admin-pill-border: rgba(10, 17, 40, 0.15);
        }

        @layer base {
            html, body {
                margin: 0;
                padding: 0;
                font-family: 'Plus Jakarta Sans', sans-serif;
            }
            :is(a, button, input, select, textarea, [tabindex]):focus-visible {
                outline: 2px solid #10b981;
                outline-offset: 2px;
            }
            ::-webkit-scrollbar { width: 6px; height: 6px; }
            ::-webkit-scrollbar-track { background: transparent; }
            ::-webkit-scrollbar-thumb { background: rgba(148, 163, 184, 0.35); border-radius: 9999px; }
        }

        .material-symbols-outlined {
            line-height: 1;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            vertical-align: middle;
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: 0.01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: 0.01ms !important;
                scroll-behavior: auto !important;
            }
        }

        ::view-transition-old(root),
        ::view-transition-new(root) {
            animation: none;
            mix-blend-mode: normal;
        }
        ::view-transition-new(root) {
            z-index: 9999;
        }

        .admin-canvas {
            background: var(--admin-canvas-bg);
            color: var(--admin-text-main);
        }

        .admin-glass-sidebar {
            background: var(--glass-sidebar-bg);
            border: 1px solid var(--glass-border);
            backdrop-filter: blur(22px) saturate(160%);
            -webkit-backdrop-filter: blur(22px) saturate(160%);
        }

        .admin-glass-panel {
            background: var(--glass-panel-bg);
            border: 1px solid var(--glass-border);
            backdrop-filter: blur(20px) saturate(170%);
            -webkit-backdrop-filter: blur(20px) saturate(170%);
        }

        .admin-glass-modal {
            background: var(--glass-modal-bg);
            border: 1px solid var(--glass-border);
            backdrop-filter: blur(26px) saturate(180%);
            -webkit-backdrop-filter: blur(26px) saturate(180%);
        }

        .admin-kpi-card {
            background: var(--kpi-card-bg);
            border: 1px solid var(--kpi-card-border);
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
        }

        .admin-glass-subtle {
            background: var(--glass-subtle-bg);
            border: 1px solid var(--admin-divider);
        }
        .admin-glass-subtle:hover {
            background: var(--glass-subtle-hover);
        }

        .admin-glass-input {
            background: var(--glass-input-bg);
            border: 1px solid var(--glass-border);
            color: var(--admin-text-main);
        }
        .admin-glass-input::placeholder {
            color: var(--admin-text-muted);
        }

        .admin-pill-secondary {
            background: var(--admin-pill-glass);
            border: 1px solid var(--admin-pill-border);
            color: var(--admin-text-main);
        }

        .admin-text-main { color: var(--admin-text-main); }
        .admin-text-sub { color: var(--admin-text-sub); }
        .admin-text-muted { color: var(--admin-text-muted); }
        .admin-border-divider { border-color: var(--admin-divider); }

        .admin-nav-active {
            background: var(--admin-nav-active-bg);
            box-shadow: 0 4px 18px rgba(16, 185, 129, 0.32);
            border: 1px solid rgba(255, 255, 255, 0.25);
            color: #ffffff !important;
        }

        .admin-nav-link {
            color: var(--admin-text-sub);
        }
        .admin-nav-link:hover {
            background: var(--glass-subtle-hover);
            color: var(--admin-text-main);
        }

        /* Garantit un contraste WCAG AA (>= 5.4:1) sur tous les badges/boutons émeraude à texte blanc */
        .bg-emerald-500.text-white,
        .bg-emerald-500.text-white\/90,
        .bg-emerald-600.text-white {
            background-color: #047857 !important;
        }
        .bg-emerald-500.text-white.hover\:bg-emerald-400:hover,
        .hover\:bg-emerald-500.text-white:hover,
        .hover\:bg-emerald-500:hover.text-white,
        .hover\:bg-emerald-700.text-white:hover {
            background-color: #065f46 !important;
        }

        html.dark .admin-glass-panel option,
        html.dark .admin-glass-modal option {
            background-color: #0A1128;
            color: #ffffff;
        }
        html.light .admin-glass-panel option,
        html.light .admin-glass-modal option {
            background-color: #ffffff;
            color: #0A1128;
        }

        /* Contrastes WCAG Mode Clair sur les composants Glassmorphism & Bannières Admin */
        html.light .admin-canvas :is(.text-emerald-300, .text-emerald-400):not(.admin-nav-active):not([class*="from-"]):not(.bg-emerald-500):not(.bg-emerald-600) {
            color: #065f46 !important;
        }
        html.light .admin-canvas :is(.text-blue-300, .text-blue-400):not(.admin-nav-active):not(.bg-blue-600) {
            color: #1e40af !important;
        }
        html.light .admin-canvas :is(.text-rose-300, .text-rose-400):not(.admin-nav-active):not(.bg-rose-500) {
            color: #9f1239 !important;
        }
        html.light .admin-canvas :is(.text-amber-300, .text-amber-400):not(.admin-nav-active) {
            color: #92400e !important;
        }
        html.light .admin-canvas :is(.text-purple-300, .text-purple-400):not(.admin-nav-active) {
            color: #6b21a8 !important;
        }
        html.light .admin-canvas :is(.bg-emerald-500\/15, .bg-emerald-500\/20, .bg-emerald-500\/25) {
            background-color: rgba(4, 120, 87, 0.12) !important;
            border-color: rgba(4, 120, 87, 0.30) !important;
        }
        html.light .admin-canvas :is(.bg-blue-500\/15, .bg-blue-500\/20) {
            background-color: rgba(30, 64, 175, 0.12) !important;
            border-color: rgba(30, 64, 175, 0.28) !important;
        }
        html.light .admin-canvas :is(.bg-rose-500\/10, .bg-rose-500\/15, .bg-rose-500\/20, .bg-rose-500\/25) {
            background-color: rgba(159, 18, 57, 0.10) !important;
            border-color: rgba(159, 18, 57, 0.28) !important;
        }
        html.light .admin-canvas :is(.bg-amber-500\/15, .bg-amber-500\/20, .bg-amber-500\/25) {
            background-color: rgba(146, 64, 14, 0.12) !important;
            border-color: rgba(146, 64, 14, 0.28) !important;
        }
        html.light .admin-canvas .hover\:bg-emerald-500:hover {
            background-color: #047857 !important;
            color: #ffffff !important;
        }
        html.light .admin-canvas .hover\:bg-rose-500:hover {
            background-color: #e11d48 !important;
            color: #ffffff !important;
        }
        html.light .admin-canvas :is(.bg-slate-800\/60, .bg-slate-800\/70) {
            background-color: rgba(10, 17, 40, 0.10) !important;
        }
        html.light .admin-canvas :is(.bg-white\/5, .bg-white\/10, .bg-white\/15):not(.admin-nav-active):not([class*="from-"]) {
            background-color: rgba(10, 17, 40, 0.06) !important;
        }
        html.light .admin-canvas :is(.hover\:bg-white\/5:hover, .hover\:bg-white\/10:hover) {
            background-color: rgba(10, 17, 40, 0.08) !important;
        }
        html.light .admin-glass-subtle.hover\:text-white:hover {
            color: #0A1128 !important;
        }
    </style>

    @stack('styles')
</head>

<body class="admin-canvas min-h-screen antialiased selection:bg-emerald-500 selection:text-white relative overflow-x-hidden">
    <!-- Halos lumineux floutés d'arrière-plan (Bleu Marine + Vert Émeraude Epsilon) -->
    <div class="fixed inset-0 pointer-events-none z-0 overflow-hidden">
        <div class="absolute -top-32 -left-20 w-[520px] h-[520px] rounded-full bg-blue-600/20 blur-[130px]"></div>
        <div class="absolute top-1/4 right-0 w-[580px] h-[580px] rounded-full bg-emerald-500/15 blur-[150px]"></div>
        <div class="absolute bottom-10 left-1/3 w-[620px] h-[620px] rounded-full bg-blue-500/10 blur-[160px]"></div>
    </div>

    <!-- Overlay Mobile Sidebar -->
    <div id="admin-sidebar-backdrop" class="fixed inset-0 bg-slate-950/60 backdrop-blur-xs z-40 hidden lg:hidden" onclick="toggleAdminSidebar()"></div>

    <!-- Conteneur Desktop Global 1440px max centré -->
    <div class="relative z-10 mx-auto max-w-[1440px] flex min-h-screen p-3 sm:p-5 gap-5 lg:gap-6">

        <!-- 1. SIDEBAR GAUCHE FLOTTANTE EN VERRE DÉPOLI -->
        <aside id="admin-sidebar"
               class="admin-glass-sidebar fixed lg:sticky top-3 lg:top-5 bottom-3 lg:bottom-auto lg:h-[calc(100vh-2.5rem)] left-3 lg:left-auto z-50 w-[264px] flex-shrink-0 flex flex-col justify-between rounded-[24px] p-5 shadow-2xl transition-transform duration-300 -translate-x-[115%] lg:translate-x-0 overflow-y-auto">
            <!-- Haut Sidebar -->
            <div class="space-y-5">
                <!-- Logo & Titre Epsilon Admin -->
                <div class="flex items-center justify-between gap-2 pb-3 border-b admin-border-divider">
                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3 min-w-0 group">
                        <div class="w-10 h-10 rounded-xl flex items-center justify-center shadow-lg relative overflow-hidden flex-shrink-0"
                             style="background: linear-gradient(135deg, #10B981 0%, #0A1128 50%, #1D4ED8 100%);">
                            <span class="material-symbols-outlined text-white text-[22px]">token</span>
                            <div class="absolute inset-0 bg-white/15 mix-blend-overlay"></div>
                        </div>
                        <div class="flex flex-col min-w-0">
                            <span class="text-base font-extrabold admin-text-main tracking-tight leading-tight truncate">{{ __('Epsilon Admin') }}</span>
                            <span class="text-[10px] font-bold text-emerald-400 tracking-wider uppercase">{{ __('Centre de contrôle') }}</span>
                        </div>
                    </a>
                    <button type="button" onclick="toggleAdminSidebar()" class="lg:hidden p-1.5 rounded-lg admin-glass-subtle admin-text-muted">
                        <span class="material-symbols-outlined text-[18px]">close</span>
                    </button>
                </div>

                <!-- Navigation Sections -->
                <nav class="space-y-5 text-[13px]" aria-label="{{ __('Navigation Administration') }}">
                    <!-- Section PRINCIPAL -->
                    <div class="space-y-1.5 min-w-0">
                        <span class="px-2.5 text-[10px] font-bold admin-text-muted uppercase tracking-widest block truncate">{{ __('Principal') }}</span>
                        <a href="{{ route('admin.dashboard') }}"
                           class="flex items-center gap-3 px-3 py-2.5 rounded-xl font-semibold transition-all min-w-0 {{ $activeSection === 'overview' ? 'admin-nav-active shadow-lg' : 'admin-nav-link font-medium' }}">
                            <span class="material-symbols-outlined text-[19px] flex-shrink-0">grid_view</span>
                            <span class="flex-1 truncate">{{ __('Vue d\'ensemble') }}</span>
                        </a>

                        <a href="{{ route('admin.verifications.index') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl transition min-w-0 {{ $activeSection === 'verifications' ? 'admin-nav-active font-semibold' : 'admin-nav-link font-medium' }}" title="{{ __('Vérifications KYC') }}">
                            <span class="material-symbols-outlined text-[19px] flex-shrink-0 {{ $activeSection === 'verifications' ? 'text-white' : 'text-emerald-400' }}">verified_user</span>
                            <span class="flex-1 truncate">{{ __('Vérifications KYC') }}</span>
                            <span id="sidebar-kyc-count" class="px-2 py-0.5 rounded-full text-[11px] font-bold flex-shrink-0 {{ $pendingKycBadge > 0 ? 'bg-emerald-500/25 text-emerald-300 border border-emerald-500/40' : 'admin-glass-subtle admin-text-muted' }}">
                                {{ $pendingKycBadge }}
                            </span>
                        </a>

                        <a href="{{ route('admin.rapports') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl transition min-w-0 {{ $activeSection === 'rapports' ? 'admin-nav-active font-semibold' : 'admin-nav-link font-medium' }}">
                            <span class="material-symbols-outlined text-[19px] flex-shrink-0">monitoring</span>
                            <span class="flex-1 truncate">{{ __('Rapports & Stats') }}</span>
                        </a>
                    </div>

                    <!-- Section COMMUNAUTÉ -->
                    <div class="space-y-1.5 min-w-0">
                        <span class="px-2.5 text-[10px] font-bold admin-text-muted uppercase tracking-widest block truncate">{{ __('Communauté') }}</span>
                        <a href="{{ route('admin.users.index') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl transition min-w-0 {{ $activeSection === 'users' ? 'admin-nav-active font-semibold' : 'admin-nav-link font-medium' }}">
                            <span class="material-symbols-outlined text-[19px] flex-shrink-0">group</span>
                            <span class="flex-1 truncate">{{ __('Utilisateurs') }}</span>
                        </a>

                        <a href="{{ route('admin.users.vendeurs') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl transition min-w-0 {{ $activeSection === 'vendeurs' ? 'admin-nav-active font-semibold' : 'admin-nav-link font-medium' }}" title="{{ __('Vendeurs vérifiés') }}">
                            <span class="material-symbols-outlined text-[19px] flex-shrink-0">store</span>
                            <span class="flex-1 truncate">{{ __('Vendeurs vérifiés') }}</span>
                        </a>

                        <a href="{{ route('admin.signalements.index') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl transition min-w-0 {{ $activeSection === 'signalements' ? 'admin-nav-active font-semibold' : 'admin-nav-link font-medium' }}">
                            <span class="material-symbols-outlined text-[19px] flex-shrink-0 {{ $activeSection === 'signalements' ? 'text-white' : 'text-rose-400' }}">flag</span>
                            <span class="flex-1 truncate">{{ __('Signalements') }}</span>
                            <span id="sidebar-sig-count" class="px-2 py-0.5 rounded-full text-[11px] font-bold flex-shrink-0 {{ $openSigBadge > 0 ? 'bg-rose-500/25 text-rose-300 border border-rose-500/40' : 'admin-glass-subtle admin-text-muted' }}">
                                {{ $openSigBadge }}
                            </span>
                        </a>
                    </div>

                    <!-- Section FINANCES (Séquestre Stripe, Retraits Vendeurs & Litiges) -->
                    <div class="space-y-1">
                        <p class="px-3 text-[10px] font-bold uppercase tracking-wider admin-text-muted mb-1">{{ __('Finances') }}</p>

                        <a href="{{ route('admin.portefeuille') }}" id="admin-nav-portefeuille"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl transition min-w-0 {{ $activeSection === 'portefeuille' ? 'admin-nav-active font-semibold' : 'admin-nav-link font-medium' }}">
                            <span class="material-symbols-outlined text-[19px] flex-shrink-0 {{ $activeSection === 'portefeuille' ? 'text-white' : 'text-emerald-400' }}">account_balance</span>
                            <span class="flex-1 truncate">{{ __('Portefeuille Epsilon') }}</span>
                        </a>

                        <a href="{{ route('admin.transactions') }}" id="admin-nav-transactions"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl transition min-w-0 {{ $activeSection === 'transactions' ? 'admin-nav-active font-semibold' : 'admin-nav-link font-medium' }}">
                            <span class="material-symbols-outlined text-[19px] flex-shrink-0 {{ $activeSection === 'transactions' ? 'text-white' : 'text-sky-400' }}">receipt_long</span>
                            <span class="flex-1 truncate">{{ __('Journal des transactions') }}</span>
                        </a>

                        <a href="{{ route('admin.retraits') }}" id="admin-nav-retraits"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl transition min-w-0 {{ $activeSection === 'retraits' ? 'admin-nav-active font-semibold' : 'admin-nav-link font-medium' }}">
                            <span class="material-symbols-outlined text-[19px] flex-shrink-0 {{ $activeSection === 'retraits' ? 'text-white' : 'text-amber-400' }}">account_balance_wallet</span>
                            <span class="flex-1 truncate">{{ __('Retraits vendeurs') }}</span>
                            @php $retraitsBadge = (int) ($adminPendingPayoutsCount ?? 0); @endphp
                            <span id="sidebar-retraits-count" class="px-2 py-0.5 rounded-full text-[11px] font-bold flex-shrink-0 {{ $retraitsBadge > 0 ? 'bg-amber-500/25 text-amber-300 border border-amber-500/40' : 'admin-glass-subtle admin-text-muted' }}">
                                {{ $retraitsBadge }}
                            </span>
                        </a>

                        <a href="{{ route('admin.litiges') }}" id="admin-nav-litiges"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl transition min-w-0 {{ $activeSection === 'litiges' ? 'admin-nav-active font-semibold' : 'admin-nav-link font-medium' }}">
                            <span class="material-symbols-outlined text-[19px] flex-shrink-0 {{ $activeSection === 'litiges' ? 'text-white' : 'text-rose-400' }}">gavel</span>
                            <span class="flex-1 truncate">{{ __('Litiges') }}</span>
                            @php $litigesBadge = (int) ($adminOpenLitigesCount ?? 0); @endphp
                            <span id="sidebar-litiges-count" class="px-2 py-0.5 rounded-full text-[11px] font-bold flex-shrink-0 {{ $litigesBadge > 0 ? 'bg-rose-500/25 text-rose-300 border border-rose-500/40' : 'admin-glass-subtle admin-text-muted' }}">
                                {{ $litigesBadge }}
                            </span>
                        </a>
                    </div>

                    <!-- Section CATALOGUE (Annonces avec filtre déroulant par catégorie) -->
                    <div class="space-y-1.5 min-w-0">
                        <span class="px-2.5 text-[10px] font-bold admin-text-muted uppercase tracking-widest block truncate">{{ __('Catalogue') }}</span>
                        <div class="space-y-1">
                            <div class="flex items-center rounded-xl transition min-w-0 {{ $activeSection === 'annonces' ? 'admin-nav-active font-semibold' : 'admin-nav-link font-medium' }}">
                                <a href="{{ route('admin.annonces.index') }}" class="flex-1 flex items-center gap-3 px-3 py-2 min-w-0 text-inherit">
                                    <span class="material-symbols-outlined text-[19px] flex-shrink-0">view_list</span>
                                    <span class="truncate {{ $activeSection === 'annonces' ? '' : 'admin-text-sub' }}">{{ __('Annonces') }}</span>
                                </a>
                                <button type="button"
                                        onclick="toggleAnnoncesCategoryMenu()"
                                        class="p-2 rounded-r-xl hover:bg-white/10 transition cursor-pointer flex-shrink-0"
                                        aria-label="{{ __('Filtrer les annonces par catégorie') }}"
                                        title="{{ __('Filtrer par catégorie') }}">
                                    <span id="sidebar-annonces-chevron" class="material-symbols-outlined text-[18px] transition-transform {{ $activeSection === 'annonces' ? 'rotate-180' : '' }}">expand_more</span>
                                </button>
                            </div>

                            <!-- Liste déroulante des catégories -->
                            <div id="sidebar-annonces-dropdown" class="{{ $activeSection === 'annonces' ? '' : 'hidden' }} pl-4 pr-1 space-y-1">
                                <a href="{{ route('admin.annonces.index') }}"
                                   class="flex items-center justify-between gap-2 px-3 py-1.5 rounded-lg text-xs {{ ($activeSection === 'annonces' && !request('categorie')) ? 'bg-emerald-500/20 text-emerald-400 font-bold' : 'admin-text-muted hover:bg-white/5 admin-text-sub' }}">
                                    <span class="truncate">{{ __('Toutes les catégories') }}</span>
                                    <span class="text-[10px] font-bold flex-shrink-0">{{ $totalAnnoncesBadge }}</span>
                                </a>
                                @foreach($sidebarCategories as $catRow)
                                    @php $isCatCurrent = request('categorie') === $catRow->categorie; @endphp
                                    <a href="{{ route('admin.annonces.index', ['categorie' => $catRow->categorie]) }}"
                                       class="flex items-center justify-between gap-2 px-3 py-1.5 rounded-lg text-xs transition {{ $isCatCurrent ? 'bg-emerald-500/20 text-emerald-400 font-bold' : 'admin-text-muted hover:bg-white/5' }}">
                                        <span class="truncate">{{ __($catRow->categorie) }}</span>
                                        <span class="text-[10px] font-bold flex-shrink-0">{{ $catRow->total }}</span>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    <!-- Section SYSTÈME -->
                    <div class="space-y-1.5 min-w-0">
                        <span class="px-2.5 text-[10px] font-bold admin-text-muted uppercase tracking-widest block truncate">{{ __('Système') }}</span>
                        <a href="{{ route('admin.journal') }}"
                           class="flex items-center gap-3 px-3 py-2 rounded-xl transition min-w-0 {{ $activeSection === 'journal' ? 'admin-nav-active font-semibold' : 'admin-nav-link font-medium' }}" title="{{ __('Journal d\'activité') }}">
                            <span class="material-symbols-outlined text-[19px] flex-shrink-0">history</span>
                            <span class="flex-1 truncate">{{ __('Journal d\'activité') }}</span>
                        </a>

                        <!-- Toggle Clair / Sombre (Luminosité) -->
                        <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl admin-text-sub min-w-0">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="material-symbols-outlined text-[19px] admin-text-muted flex-shrink-0">routine</span>
                                <span class="text-[12px] font-medium truncate">{{ __('Luminosité') }}</span>
                            </div>
                            <div class="flex items-center p-0.5 rounded-full admin-glass-subtle shadow-inner flex-shrink-0">
                                <button id="btn-theme-light" onclick="setAdminTheme('light', event)" class="w-7 h-7 flex items-center justify-center rounded-full transition cursor-pointer" title="{{ __('Mode clair') }}" aria-label="{{ __('Mode clair') }}" type="button">
                                    <span class="material-symbols-outlined text-[14px]">light_mode</span>
                                </button>
                                <button id="btn-theme-dark" onclick="setAdminTheme('dark', event)" class="w-7 h-7 flex items-center justify-center rounded-full transition cursor-pointer" title="{{ __('Mode sombre') }}" aria-label="{{ __('Mode sombre') }}" type="button">
                                    <span class="material-symbols-outlined text-[14px]">dark_mode</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </nav>
            </div>

            <!-- Bas Sidebar : Statut Système + Déconnexion -->
            <div class="mt-6 space-y-2.5">
                <div class="p-3.5 rounded-2xl admin-glass-subtle backdrop-blur-md">
                    <div class="flex items-center justify-between mb-2">
                        <div class="flex items-center gap-2">
                            <span class="relative flex h-2.5 w-2.5">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-400 shadow-[0_0_8px_#10B981]"></span>
                            </span>
                            <span class="text-[12px] font-semibold admin-text-main">{{ __('Système Epsilon') }}</span>
                        </div>
                        <span class="text-[12px] font-bold text-emerald-400">99.8%</span>
                    </div>
                    <div class="w-full h-1.5 bg-slate-800/70 rounded-full overflow-hidden flex">
                        <div class="w-[82%] bg-emerald-400 h-full rounded-full"></div>
                        <div class="w-[18%] bg-blue-500 h-full rounded-full"></div>
                    </div>
                </div>

                <form action="{{ route('admin.logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full flex items-center justify-center gap-2 px-3 py-2 rounded-xl text-xs font-bold text-rose-400 hover:text-white bg-rose-500/10 hover:bg-rose-500/80 border border-rose-500/25 transition cursor-pointer">
                        <span class="material-symbols-outlined text-[16px]">logout</span>
                        <span>{{ __('Déconnexion') }}</span>
                    </button>
                </form>
            </div>
        </aside>

        <!-- 2. ZONE PRINCIPALE À DROITE -->
        <div class="flex-1 flex flex-col gap-5 sm:gap-6 min-w-0">

            <!-- TOPBAR FLOTTANTE EN VERRE GIVRÉ -->
            <header class="admin-glass-panel h-16 w-full rounded-[22px] px-3 sm:px-5 flex items-center justify-between gap-2 sm:gap-4 shadow-lg relative z-30">
                <div class="flex items-center gap-2 sm:gap-3 flex-1 min-w-0">
                    <!-- Bouton Menu Mobile -->
                    <button type="button" onclick="toggleAdminSidebar()" class="lg:hidden w-9 h-9 flex items-center justify-center rounded-xl admin-glass-subtle admin-text-main cursor-pointer flex-shrink-0" aria-label="{{ __('Ouvrir le menu') }}">
                        <span class="material-symbols-outlined text-[20px]">menu</span>
                    </button>

                    <!-- Barre de recherche globale avec ⌘K -->
                    <form action="{{ route('admin.users.index') }}" method="GET" class="flex-1 max-w-xl relative flex items-center min-w-0">
                        <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 admin-text-muted text-[20px] pointer-events-none">search</span>
                        <input id="admin-global-search"
                               name="q"
                               value="{{ request('q') }}"
                               class="admin-glass-input w-full text-sm rounded-xl pl-10 pr-4 sm:pr-14 py-2 outline-none focus:border-emerald-400 focus:ring-1 focus:ring-emerald-400 transition"
                               placeholder="{{ __('Rechercher un utilisateur, une annonce, un dossier...') }}"
                               type="search" />
                        <kbd class="hidden sm:inline-block absolute right-3 top-1/2 -translate-y-1/2 px-1.5 py-0.5 rounded text-[11px] font-mono font-semibold admin-glass-subtle admin-text-muted">⌘K</kbd>
                    </form>
                </div>

                <!-- Droite : Langue, Notifications, Profil Admin -->
                <div class="flex items-center gap-1.5 sm:gap-3 flex-shrink-0">
                    @include('partials.lang_switcher', ['variant' => 'glass', 'glassPrefix' => 'admin'])

                    <!-- Notification Bell Dropdown -->
                    <div class="relative" id="admin-notif-wrapper">
                        <button aria-label="{{ __('Notifications') }}"
                                onclick="toggleAdminNotifs()"
                                class="relative w-9 h-9 sm:w-10 sm:h-10 rounded-xl admin-text-sub hover:bg-white/10 transition cursor-pointer flex items-center justify-center"
                                type="button">
                            <span class="material-symbols-outlined text-[21px]">notifications</span>
                            @if($totalAlertsCount > 0)
                                <span class="absolute top-2 right-2 w-2.5 h-2.5 rounded-full bg-emerald-400 ring-2 ring-[var(--admin-surface-ring)] shadow-[0_0_8px_#10B981]"></span>
                            @endif
                        </button>

                        <div id="admin-notif-dropdown" class="hidden admin-glass-modal absolute right-0 mt-2 w-[min(20rem,calc(100vw-1.5rem))] rounded-2xl shadow-2xl p-3 space-y-2 z-50">
                            <div class="flex items-center justify-between px-2 py-1 border-b admin-border-divider">
                                <span class="text-xs font-extrabold admin-text-main">{{ __('Alertes prioritaires') }}</span>
                                <span class="text-[11px] font-bold text-emerald-400">{{ $totalAlertsCount }} {{ __('active(s)') }}</span>
                            </div>
                            @forelse($headerAlerts as $alert)
                                <a href="{{ $alert['url'] }}" class="block p-2.5 rounded-xl admin-glass-subtle transition">
                                    <div class="flex items-center gap-2">
                                        <span class="w-2 h-2 rounded-full flex-shrink-0 {{ $alert['type'] === 'kyc' ? 'bg-emerald-400' : 'bg-rose-400' }}"></span>
                                        <span class="text-xs font-bold admin-text-main truncate">{{ $alert['title'] }}</span>
                                    </div>
                                    <p class="text-[11px] admin-text-muted truncate pl-4 mt-0.5">{{ __($alert['sub']) }}</p>
                                </a>
                            @empty
                                <p class="text-xs admin-text-muted text-center py-4">{{ __('Aucune alerte en attente.') }}</p>
                            @endforelse
                        </div>
                    </div>

                    <div class="h-7 border-l admin-border-divider hidden sm:block"></div>

                    <!-- Avatar & Statut -->
                    <div class="flex items-center gap-2.5 pl-0.5 sm:pl-1">
                        <div class="relative flex-shrink-0">
                            <div class="w-9 h-9 rounded-xl flex items-center justify-center font-bold text-white shadow-md text-sm"
                                 style="background: linear-gradient(135deg, #1D4ED8 0%, #0A1128 100%); border: 1px solid rgba(255,255,255,0.25);">
                                {{ $adminInitials }}
                            </div>
                            <span class="absolute -bottom-0.5 -right-0.5 w-2.5 h-2.5 rounded-full bg-emerald-400 ring-2 ring-[var(--admin-surface-ring)] shadow-[0_0_6px_#10B981]"></span>
                        </div>
                        <div class="hidden md:flex flex-col text-left min-w-0">
                            <span class="text-xs font-bold admin-text-main tracking-wide max-w-[170px] truncate">{{ $adminFullName }} • {{ __('Admin') }}</span>
                            <span class="text-[11px] font-semibold text-emerald-400">{{ __('En ligne') }}</span>
                        </div>
                    </div>
                </div>
            </header>

            <!-- NOTIFICATIONS FLASH SERVEUR -->
            @if(session('success'))
            <div class="rounded-2xl p-4 bg-emerald-500/15 border border-emerald-400/40 backdrop-blur-md flex items-start gap-3 shadow-lg">
                <span class="material-symbols-outlined text-emerald-400 text-[22px] flex-shrink-0">check_circle</span>
                <div class="flex-1 min-w-0">
                    <h4 class="text-xs font-extrabold text-emerald-300 uppercase tracking-wider">{{ __('Succès') }}</h4>
                    <p class="text-xs sm:text-sm admin-text-main mt-0.5">{{ session('success') }}</p>
                </div>
            </div>
            @endif

            @if(session('info'))
            <div class="rounded-2xl p-4 bg-blue-500/15 border border-blue-400/40 backdrop-blur-md flex items-start gap-3 shadow-lg">
                <span class="material-symbols-outlined text-blue-300 text-[22px] flex-shrink-0">info</span>
                <div class="flex-1 min-w-0">
                    <h4 class="text-xs font-extrabold text-blue-300 uppercase tracking-wider">{{ __('Information') }}</h4>
                    <p class="text-xs sm:text-sm admin-text-main mt-0.5">{{ session('info') }}</p>
                </div>
            </div>
            @endif

            @if(session('error') || (isset($errors) && $errors->any()))
            <div class="rounded-2xl p-4 bg-rose-500/15 border border-rose-400/40 backdrop-blur-md flex items-start gap-3 shadow-lg">
                <span class="material-symbols-outlined text-rose-400 text-[22px] flex-shrink-0">error</span>
                <div class="flex-1 min-w-0">
                    <h4 class="text-xs font-extrabold text-rose-300 uppercase tracking-wider">{{ __('Attention') }}</h4>
                    <p class="text-xs sm:text-sm admin-text-main mt-0.5">{{ session('error') ?? $errors->first() }}</p>
                </div>
            </div>
            @endif

            <!-- CONTENU SPÉCIFIQUE DE LA PAGE -->
            @yield('content')
        </div>
    </div>

    @stack('modals')

    <!-- Chart.js CDN pour les visualisations dynamiques -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>

    <script>
        function applyAdminThemeButtons(mode) {
            var lightBtn = document.getElementById('btn-theme-light');
            var darkBtn = document.getElementById('btn-theme-dark');
            if (!lightBtn || !darkBtn) return;

            if (mode === 'light') {
                lightBtn.className = 'w-7 h-7 flex items-center justify-center rounded-full bg-emerald-500 text-white shadow-sm cursor-pointer';
                darkBtn.className = 'w-7 h-7 flex items-center justify-center rounded-full text-slate-600 hover:text-slate-900 cursor-pointer';
            } else {
                darkBtn.className = 'w-7 h-7 flex items-center justify-center rounded-full bg-emerald-500 text-white shadow-sm cursor-pointer';
                lightBtn.className = 'w-7 h-7 flex items-center justify-center rounded-full text-slate-300 hover:text-white cursor-pointer';
            }
        }

        function setAdminTheme(mode, evt) {
            var html = document.documentElement;
            if (mode !== 'light') {
                mode = 'dark';
            }

            var applyChange = function () {
                if (mode === 'light') {
                    html.classList.remove('dark');
                    html.classList.add('light');
                } else {
                    html.classList.remove('light');
                    html.classList.add('dark');
                }
                try {
                    localStorage.setItem('epsilon_admin_theme', mode);
                } catch (e) {}
                applyAdminThemeButtons(mode);
                window.dispatchEvent(new CustomEvent('epsilon:theme-changed', { detail: { mode: mode } }));
            };

            var prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            if (prefersReducedMotion || typeof document.startViewTransition !== 'function') {
                applyChange();
                return;
            }

            var e = evt || window.event;
            var x = (e && typeof e.clientX === 'number') ? e.clientX : (window.innerWidth / 2);
            var y = (e && typeof e.clientY === 'number') ? e.clientY : (window.innerHeight / 2);
            var endRadius = Math.hypot(
                Math.max(x, window.innerWidth - x),
                Math.max(y, window.innerHeight - y)
            );

            var transition = document.startViewTransition(function () {
                applyChange();
            });

            transition.ready.then(function () {
                document.documentElement.animate(
                    {
                        clipPath: [
                            'circle(0px at ' + x + 'px ' + y + 'px)',
                            'circle(' + endRadius + 'px at ' + x + 'px ' + y + 'px)'
                        ]
                    },
                    {
                        duration: 2800,
                        easing: 'cubic-bezier(0.22, 1, 0.36, 1)',
                        pseudoElement: '::view-transition-new(root)'
                    }
                );
            });
        }

        function toggleAdminSidebar() {
            var sidebar = document.getElementById('admin-sidebar');
            var backdrop = document.getElementById('admin-sidebar-backdrop');
            if (sidebar) sidebar.classList.toggle('-translate-x-[115%]');
            if (backdrop) backdrop.classList.toggle('hidden');
        }

        function toggleAnnoncesCategoryMenu() {
            var menu = document.getElementById('sidebar-annonces-dropdown');
            var chev = document.getElementById('sidebar-annonces-chevron');
            if (menu) menu.classList.toggle('hidden');
            if (chev) chev.classList.toggle('rotate-180');
        }

        function toggleAdminNotifs() {
            var dd = document.getElementById('admin-notif-dropdown');
            if (dd) dd.classList.toggle('hidden');
        }

        document.addEventListener('click', function (e) {
            var wrap = document.getElementById('admin-notif-wrapper');
            var dd = document.getElementById('admin-notif-dropdown');
            if (wrap && dd && !wrap.contains(e.target)) {
                dd.classList.add('hidden');
            }
        });

        document.addEventListener('keydown', function (e) {
            if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'k') {
                e.preventDefault();
                var searchInput = document.getElementById('admin-global-search');
                if (searchInput) searchInput.focus();
            } else if (e.key === 'Escape') {
                closeAssignVendeurModal();
                closeKycModal();
            }
        });

        document.addEventListener('DOMContentLoaded', function () {
            var isLight = document.documentElement.classList.contains('light');
            applyAdminThemeButtons(isLight ? 'light' : 'dark');
        });

        function openAssignVendeurModal() {
            var modal = document.getElementById('assign-vendeur-modal');
            if (modal) {
                modal.style.display = 'flex';
                modal.classList.remove('hidden');
                var input = document.getElementById('assign-vendeur-search');
                if (input) input.focus();
            }
        }

        function closeAssignVendeurModal() {
            var modal = document.getElementById('assign-vendeur-modal');
            if (modal) {
                modal.style.display = 'none';
                modal.classList.add('hidden');
            }
        }

        function filterAssignVendeurList(term) {
            var q = (term || '').trim().toLowerCase();
            document.querySelectorAll('.assign-client-row').forEach(function (row) {
                var hay = row.getAttribute('data-search') || '';
                row.style.display = (!q || hay.includes(q)) ? 'flex' : 'none';
            });
        }

        function openKycModal(btn) {
            var modal = document.getElementById('kyc-preview-modal');
            if (!modal || !btn) return;

            document.getElementById('kyc-modal-name').textContent = btn.getAttribute('data-name') || 'Dossier KYC';
            document.getElementById('kyc-modal-meta').textContent = btn.getAttribute('data-meta') || '';

            var selfieUrl = btn.getAttribute('data-selfie') || '';
            var carteUrl = btn.getAttribute('data-carte') || '';
            document.getElementById('kyc-modal-selfie-img').src = selfieUrl;
            document.getElementById('kyc-modal-selfie-link').href = selfieUrl;
            document.getElementById('kyc-modal-carte-img').src = carteUrl;
            document.getElementById('kyc-modal-carte-link').href = carteUrl;

            document.getElementById('kyc-approve-form').action = btn.getAttribute('data-approve-url') || '#';
            document.getElementById('kyc-reject-form').action = btn.getAttribute('data-reject-url') || '#';

            modal.style.display = 'flex';
            modal.classList.remove('hidden');
        }

        function closeKycModal() {
            var modal = document.getElementById('kyc-preview-modal');
            if (modal) {
                modal.style.display = 'none';
                modal.classList.add('hidden');
            }
        }
    </script>

    @stack('scripts')
</body>
</html>
