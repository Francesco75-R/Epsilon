@php
    $user = $user ?? Auth::user();
    $activeSection = $activeSection ?? 'dashboard';
    $galleryTranslations = [
        'Galerie indisponible' => __('Galerie indisponible'),
        'Chargement...' => __('Chargement...'),
        'Aucune photo disponible' => __('Aucune photo disponible'),
        'Impossible de charger les photos.' => __('Impossible de charger les photos.'),
        'Fermer' => __('Fermer'),
        'Photo précédente' => __('Photo précédente'),
        'Photo suivante' => __('Photo suivante'),
        'La taille totale des photos dépasse 30 Mo.' => __('La taille totale des photos dépasse 30 Mo.'),
        "Une des photos n'a pas pu être réduite et dépasse 10 Mo." => __("Une des photos n'a pas pu être réduite et dépasse 10 Mo."),
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark h-full">

<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#00704f">
    <meta property="og:site_name" content="TogoTroc">
    <script>
        window.T = @json($galleryTranslations);
    </script>
    <link rel="stylesheet" href="{{ asset('css/annonces.css') }}">
    <title>@yield('title', __('Espace Membre - TogoTroc Marketplace'))</title>

    <!-- Script inline anti-flash : restaure la luminosité choisie avant l'affichage -->
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('epsilon_client_theme');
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

    <!-- Google Fonts & Material Symbols -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@400;500;600;700;800&display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet" />

    <script src="https://cdn.tailwindcss.com"></script>
    <script id="tailwind-config">
        tailwind.config = {
            darkMode: "class",
            theme: {
                extend: {
                    colors: {
                        "primary": "#0A1128",
                        "primary-container": "#131b2e",
                        "on-primary": "#ffffff",
                        "secondary": "#006c4a",
                        "secondary-container": "#82f5c1",
                        "on-secondary": "#ffffff",
                        "surface": "#f7f9fb",
                        "surface-container": "#eceef0",
                        "surface-container-low": "#f2f4f6",
                        "surface-container-high": "#e6e8ea",
                        "surface-container-highest": "#e0e3e5",
                        "surface-container-lowest": "#ffffff",
                        "on-surface": "#191c1e",
                        "on-surface-variant": "#45464d",
                        "error": "#ba1a1a",
                        "error-container": "#ffdad6",
                    },
                    fontFamily: {
                        sans: ["Plus Jakarta Sans", "sans-serif"]
                    }
                }
            }
        };
    </script>

    <style>
        :root {
            --client-canvas-bg: linear-gradient(135deg, #061124 0%, #0A1128 52%, #0F2952 100%);
            --client-sidebar-bg: rgba(10, 17, 40, 0.84);
            --client-header-bg: rgba(10, 25, 50, 0.80);
            --client-panel-bg: rgba(10, 25, 50, 0.80);
            --client-modal-bg: rgba(10, 22, 46, 0.95);
            --client-subtle-bg: rgba(255, 255, 255, 0.06);
            --client-subtle-hover: rgba(255, 255, 255, 0.12);
            --client-input-bg: rgba(6, 17, 36, 0.68);
            --client-border: rgba(255, 255, 255, 0.16);
            --client-divider: rgba(255, 255, 255, 0.11);
            --client-surface-ring: #0a1932;
            --client-track-bg: rgba(255, 255, 255, 0.12);
            --client-text-main: #ffffff;
            --client-text-sub: #cbd5e1;
            --client-text-muted: #a3b3c6;
            --client-nav-active-bg: linear-gradient(135deg, #047857 0%, #1D4ED8 100%);
        }

        html.light {
            --client-canvas-bg: linear-gradient(135deg, #eff4fb 0%, #e4edf8 52%, #e8f7f0 100%);
            --client-sidebar-bg: rgba(255, 255, 255, 0.90);
            --client-header-bg: rgba(255, 255, 255, 0.88);
            --client-panel-bg: rgba(255, 255, 255, 0.92);
            --client-modal-bg: rgba(255, 255, 255, 0.98);
            --client-subtle-bg: rgba(10, 17, 40, 0.045);
            --client-subtle-hover: rgba(10, 17, 40, 0.09);
            --client-input-bg: rgba(255, 255, 255, 0.96);
            --client-border: rgba(10, 17, 40, 0.12);
            --client-divider: rgba(10, 17, 40, 0.10);
            --client-surface-ring: #ffffff;
            --client-track-bg: rgba(10, 17, 40, 0.10);
            --client-text-main: #0A1128;
            --client-text-sub: #334155;
            --client-text-muted: #475569;
            --client-nav-active-bg: linear-gradient(135deg, #006c4a 0%, #1D4ED8 100%);
        }

        @layer base {
            html, body {
                margin: 0;
                padding: 0;
                font-family: 'Plus Jakarta Sans', sans-serif;
            }
            body {
                overscroll-behavior-y: none;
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

        /* Règles CSS obligatoires pour l'animation circulaire View Transitions API */
        ::view-transition-old(root),
        ::view-transition-new(root) {
            animation: none;
            mix-blend-mode: normal;
        }
        ::view-transition-new(root) {
            z-index: 9999;
        }

        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }

        .client-glass-canvas {
            background: var(--client-canvas-bg);
            color: var(--client-text-main);
        }

        .client-glass-sidebar {
            background: var(--client-sidebar-bg);
            border: 1px solid var(--client-border);
            backdrop-filter: blur(22px) saturate(160%);
            -webkit-backdrop-filter: blur(22px) saturate(160%);
        }

        .client-glass-header {
            background: var(--client-header-bg);
            border: 1px solid var(--client-border);
            backdrop-filter: blur(20px) saturate(160%);
            -webkit-backdrop-filter: blur(20px) saturate(160%);
        }

        .client-glass-panel {
            background: var(--client-panel-bg);
            border: 1px solid var(--client-border);
            backdrop-filter: blur(18px) saturate(165%);
            -webkit-backdrop-filter: blur(18px) saturate(165%);
        }

        .client-glass-modal {
            background: var(--client-modal-bg);
            border: 1px solid var(--client-border);
            backdrop-filter: blur(26px) saturate(180%);
            -webkit-backdrop-filter: blur(26px) saturate(180%);
        }

        .client-glass-subtle {
            background: var(--client-subtle-bg);
            border: 1px solid var(--client-divider);
        }
        .client-glass-subtle:hover {
            background: var(--client-subtle-hover);
        }

        .client-glass-input {
            background: var(--client-input-bg);
            border: 1px solid var(--client-border);
            color: var(--client-text-main);
        }
        .client-glass-input::placeholder {
            color: var(--client-text-muted);
        }

        .client-text-main { color: var(--client-text-main); }
        .client-text-sub { color: var(--client-text-sub); }
        .client-text-muted { color: var(--client-text-muted); }
        .client-border-divider { border-color: var(--client-divider); }

        .client-nav-active {
            background: var(--client-nav-active-bg) !important;
            color: #ffffff !important;
            box-shadow: 0 4px 18px rgba(16, 185, 129, 0.30);
            border: 1px solid rgba(255, 255, 255, 0.22);
        }

        .client-nav-link {
            color: var(--client-text-sub);
        }
        .client-nav-link:hover {
            background: var(--client-subtle-hover);
            color: var(--client-text-main);
        }

        /* Garantit un contraste WCAG AA (>= 5.4:1) sur tous les badges/boutons émeraude à texte blanc */
        .bg-emerald-500.text-white,
        .bg-emerald-500.text-white\/90,
        .bg-emerald-600.text-white {
            background-color: #047857 !important;
        }
        .bg-emerald-500.text-white.hover\:bg-emerald-400:hover,
        .hover\:bg-emerald-500.text-white:hover,
        .hover\:bg-emerald-700.text-white:hover {
            background-color: #065f46 !important;
        }

        /* Adaptation automatique Glassmorphism pour les vues existantes (Panier, Favoris, Signalements, Dashboard) */
        html.dark .dashboard-main-glass .bg-white,
        html.dark .client-modal-glass-scope .bg-white {
            background-color: rgba(10, 25, 50, 0.80) !important;
            backdrop-filter: blur(18px) saturate(165%);
            -webkit-backdrop-filter: blur(18px) saturate(165%);
            border-color: rgba(255, 255, 255, 0.15) !important;
        }
        html.dark .dashboard-main-glass .bg-slate-50,
        html.dark .dashboard-main-glass .bg-slate-50\/50,
        html.dark .dashboard-main-glass .bg-slate-50\/70,
        html.dark .dashboard-main-glass .bg-slate-100,
        html.dark .dashboard-main-glass .bg-slate-100\/70,
        html.dark .client-modal-glass-scope .bg-slate-50,
        html.dark .client-modal-glass-scope .bg-slate-100 {
            background-color: rgba(255, 255, 255, 0.06) !important;
            border-color: rgba(255, 255, 255, 0.12) !important;
        }
        html.dark .dashboard-main-glass .bg-slate-200,
        html.dark .dashboard-main-glass .bg-slate-300,
        html.dark .client-modal-glass-scope .bg-slate-200 {
            background-color: rgba(255, 255, 255, 0.12) !important;
            border-color: rgba(255, 255, 255, 0.16) !important;
        }
        html.dark .dashboard-main-glass .hover\:bg-slate-50:hover,
        html.dark .dashboard-main-glass .hover\:bg-slate-50\/70:hover,
        html.dark .dashboard-main-glass .hover\:bg-slate-100:hover,
        html.dark .client-modal-glass-scope .hover\:bg-slate-100:hover {
            background-color: rgba(255, 255, 255, 0.12) !important;
        }
        html.dark .dashboard-main-glass .border-slate-200,
        html.dark .dashboard-main-glass .border-slate-200\/80,
        html.dark .dashboard-main-glass .border-slate-300,
        html.dark .dashboard-main-glass .border-slate-100,
        html.dark .dashboard-main-glass .divide-slate-100 > :not([hidden]) ~ :not([hidden]),
        html.dark .client-modal-glass-scope .border-slate-200,
        html.dark .client-modal-glass-scope .border-slate-300,
        html.dark .client-modal-glass-scope .border-slate-100 {
            border-color: rgba(255, 255, 255, 0.13) !important;
        }
        html.dark .dashboard-main-glass .text-slate-900,
        html.dark .dashboard-main-glass .text-slate-800,
        html.dark .client-modal-glass-scope .text-slate-900,
        html.dark .client-modal-glass-scope .text-slate-800 {
            color: #ffffff !important;
        }
        html.dark .dashboard-main-glass .text-slate-700,
        html.dark .dashboard-main-glass .text-slate-600,
        html.dark .client-modal-glass-scope .text-slate-700,
        html.dark .client-modal-glass-scope .text-slate-600 {
            color: #cbd5e1 !important;
        }
        html.dark .dashboard-main-glass .text-slate-500,
        html.dark .dashboard-main-glass .text-slate-400,
        html.dark .client-modal-glass-scope .text-slate-500,
        html.dark .client-modal-glass-scope .text-slate-400 {
            color: #a3b3c6 !important;
        }
        html.dark .dashboard-main-glass .bg-emerald-50,
        html.dark .dashboard-main-glass .bg-emerald-50\/20,
        html.dark .dashboard-main-glass .bg-emerald-50\/30,
        html.dark .dashboard-main-glass .bg-emerald-50\/50,
        html.dark .dashboard-main-glass .bg-emerald-50\/70,
        html.dark .dashboard-main-glass .bg-emerald-100,
        html.dark .client-modal-glass-scope .bg-emerald-50,
        html.dark .client-modal-glass-scope .bg-emerald-100 {
            background-color: rgba(16, 185, 129, 0.18) !important;
            border-color: rgba(16, 185, 129, 0.32) !important;
        }
        html.dark .dashboard-main-glass .hover\:bg-emerald-50:hover,
        html.dark .dashboard-main-glass .hover\:bg-emerald-100:hover {
            background-color: rgba(16, 185, 129, 0.28) !important;
        }
        html.dark .dashboard-main-glass .border-emerald-200 {
            border-color: rgba(16, 185, 129, 0.35) !important;
        }
        html.dark .dashboard-main-glass .text-emerald-600,
        html.dark .dashboard-main-glass .text-emerald-700,
        html.dark .dashboard-main-glass .text-emerald-800,
        html.dark .dashboard-main-glass .text-emerald-900,
        html.dark .dashboard-main-glass .text-emerald-950,
        html.dark .client-modal-glass-scope .text-emerald-600,
        html.dark .client-modal-glass-scope .text-emerald-700,
        html.dark .client-modal-glass-scope .text-emerald-800 {
            color: #6ee7b7 !important;
        }
        html.dark .dashboard-main-glass .bg-blue-50,
        html.dark .dashboard-main-glass .bg-blue-100,
        html.dark .client-modal-glass-scope .bg-blue-50 {
            background-color: rgba(59, 130, 246, 0.18) !important;
            border-color: rgba(59, 130, 246, 0.30) !important;
        }
        html.dark .dashboard-main-glass .border-blue-200 {
            border-color: rgba(59, 130, 246, 0.32) !important;
        }
        html.dark .dashboard-main-glass .text-blue-600,
        html.dark .dashboard-main-glass .text-blue-700,
        html.dark .dashboard-main-glass .text-blue-800 {
            color: #93c5fd !important;
        }
        html.dark .dashboard-main-glass .bg-purple-50 {
            background-color: rgba(168, 85, 247, 0.18) !important;
        }
        html.dark .dashboard-main-glass .text-purple-600,
        html.dark .dashboard-main-glass .text-purple-700 {
            color: #c084fc !important;
        }
        html.dark .dashboard-main-glass .bg-amber-50,
        html.dark .dashboard-main-glass .bg-amber-50\/40,
        html.dark .dashboard-main-glass .bg-amber-50\/70,
        html.dark .dashboard-main-glass .bg-amber-100 {
            background-color: rgba(245, 158, 11, 0.18) !important;
            border-color: rgba(245, 158, 11, 0.32) !important;
        }
        html.dark .dashboard-main-glass .border-amber-200 {
            border-color: rgba(245, 158, 11, 0.35) !important;
        }
        html.dark .dashboard-main-glass .text-amber-600,
        html.dark .dashboard-main-glass .text-amber-700,
        html.dark .dashboard-main-glass .text-amber-800 {
            color: #fcd34d !important;
        }
        html.dark .dashboard-main-glass .bg-red-50,
        html.dark .dashboard-main-glass .bg-red-100,
        html.dark .dashboard-main-glass .bg-rose-50,
        html.dark .dashboard-main-glass .bg-rose-100,
        html.dark .client-modal-glass-scope .bg-red-50,
        html.dark .client-modal-glass-scope .bg-rose-50 {
            background-color: rgba(244, 63, 94, 0.18) !important;
            border-color: rgba(244, 63, 94, 0.32) !important;
        }
        html.dark .dashboard-main-glass .hover\:bg-red-50:hover,
        html.dark .dashboard-main-glass .hover\:bg-red-100:hover,
        html.dark .dashboard-main-glass .hover\:bg-rose-50:hover {
            background-color: rgba(244, 63, 94, 0.28) !important;
        }
        html.dark .dashboard-main-glass .border-red-200,
        html.dark .dashboard-main-glass .border-rose-200 {
            border-color: rgba(244, 63, 94, 0.35) !important;
        }
        html.dark .dashboard-main-glass .text-red-500,
        html.dark .dashboard-main-glass .text-red-600,
        html.dark .dashboard-main-glass .text-red-700,
        html.dark .dashboard-main-glass .text-red-800,
        html.dark .dashboard-main-glass .text-rose-600,
        html.dark .dashboard-main-glass .text-rose-700,
        html.dark .client-modal-glass-scope .text-red-600,
        html.dark .client-modal-glass-scope .text-rose-600 {
            color: #fda4af !important;
        }
        html.dark .dashboard-main-glass input:not([type="file"]):not([type="radio"]):not([type="checkbox"]),
        html.dark .dashboard-main-glass textarea,
        html.dark .dashboard-main-glass select,
        html.dark .client-modal-glass-scope input:not([type="file"]):not([type="radio"]):not([type="checkbox"]),
        html.dark .client-modal-glass-scope textarea,
        html.dark .client-modal-glass-scope select {
            background-color: rgba(6, 17, 36, 0.72) !important;
            color: #ffffff !important;
            border-color: rgba(255, 255, 255, 0.18) !important;
        }
        html.dark .dashboard-main-glass input::placeholder,
        html.dark .dashboard-main-glass textarea::placeholder,
        html.dark .client-modal-glass-scope input::placeholder,
        html.dark .client-modal-glass-scope textarea::placeholder {
            color: #a3b3c6 !important;
        }

        /* Contrastes Mode Clair sur les conteneurs Glassmorphism (Sidebar, Header, Messagerie, Modales) */
        html.light .dashboard-main-glass .bg-white {
            background-color: rgba(255, 255, 255, 0.92) !important;
            backdrop-filter: blur(18px) saturate(165%);
            -webkit-backdrop-filter: blur(18px) saturate(165%);
            border-color: rgba(10, 17, 40, 0.11) !important;
        }
        html.light :is(.client-glass-sidebar, .client-glass-header, .client-glass-panel, .client-glass-modal, .client-modal-glass-scope) :is(.text-emerald-200, .text-emerald-300, .text-emerald-400) {
            color: #065f46 !important;
        }
        html.light :is(.client-glass-sidebar, .client-glass-header, .client-glass-panel, .client-glass-modal, .client-modal-glass-scope) :is(.text-blue-200, .text-blue-300, .text-blue-400) {
            color: #1e40af !important;
        }
        html.light :is(.client-glass-sidebar, .client-glass-header, .client-glass-panel, .client-glass-modal, .client-modal-glass-scope) :is(.text-amber-200, .text-amber-300, .text-amber-400) {
            color: #92400e !important;
        }
        html.light :is(.client-glass-sidebar, .client-glass-header, .client-glass-panel, .client-glass-modal, .client-modal-glass-scope) :is(.text-purple-200, .text-purple-300, .text-purple-400) {
            color: #6b21a8 !important;
        }
        html.light :is(.client-glass-sidebar, .client-glass-header, .client-glass-panel, .client-glass-modal, .client-modal-glass-scope) :is(.text-rose-200, .text-rose-300, .text-rose-400, .text-red-400) {
            color: #9f1239 !important;
        }
        html.light :is(.client-glass-sidebar, .client-glass-header, .client-glass-panel, .client-glass-modal) .hover\:text-emerald-400:hover {
            color: #065f46 !important;
        }
        html.light :is(.client-glass-sidebar, .client-glass-header, .client-glass-panel, .client-glass-modal) .hover\:bg-white\/10:hover,
        html.light :is(.client-glass-sidebar, .client-glass-header, .client-glass-panel, .client-glass-modal) .hover\:bg-white\/5:hover {
            background-color: rgba(10, 17, 40, 0.08) !important;
        }
        html.light :is(.client-glass-sidebar, .client-glass-header, .client-glass-panel, .client-glass-modal) :is(.bg-white\/5, .bg-white\/10, .bg-white\/15):not(.client-nav-active):not([class*="from-"]) {
            background-color: rgba(10, 17, 40, 0.06) !important;
            border-color: rgba(10, 17, 40, 0.10) !important;
        }
        html.light :is(.client-glass-sidebar, .client-glass-header, .client-glass-panel, .client-glass-modal) :is(.bg-emerald-500\/15, .bg-emerald-500\/20) {
            background-color: rgba(4, 120, 87, 0.12) !important;
            border-color: rgba(4, 120, 87, 0.28) !important;
        }
        html.light :is(.client-glass-sidebar, .client-glass-header, .client-glass-panel, .client-glass-modal) :is(.bg-blue-500\/15, .bg-blue-500\/20) {
            background-color: rgba(29, 78, 216, 0.12) !important;
            border-color: rgba(29, 78, 216, 0.25) !important;
        }
        html.light :is(.client-glass-sidebar, .client-glass-header, .client-glass-panel, .client-glass-modal) :is(.bg-amber-500\/20, .bg-amber-500\/25) {
            background-color: rgba(180, 83, 9, 0.13) !important;
            border-color: rgba(180, 83, 9, 0.28) !important;
        }
        html.light :is(.client-glass-sidebar, .client-glass-header, .client-glass-panel, .client-glass-modal) :is(.bg-rose-500\/10, .bg-rose-500\/20) {
            background-color: rgba(190, 18, 60, 0.10) !important;
            border-color: rgba(190, 18, 60, 0.25) !important;
        }
        html.light :is(.client-glass-sidebar, .client-glass-header, .client-glass-panel, .client-glass-modal) .hover\:bg-rose-500:hover {
            background-color: #e11d48 !important;
            color: #ffffff !important;
        }

        @keyframes toastIn {
            from { transform: translateX(110%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        @keyframes toastOut {
            from { transform: translateX(0); opacity: 1; }
            to { transform: translateX(110%); opacity: 0; }
        }
        .animate-toast-in { animation: toastIn 0.35s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
        .animate-toast-out { animation: toastOut 0.3s ease forwards; }
    </style>

    <x-dashboard.theme-styles />

    @stack('styles')
</head>

<body class="client-glass-canvas font-sans antialiased min-h-screen relative overflow-x-hidden">
    <!-- Halos lumineux floutés Bleu Océan & Vert Émeraude -->
    <div class="fixed inset-0 pointer-events-none z-0 overflow-hidden">
        <div class="absolute -top-32 -left-20 w-[520px] h-[520px] rounded-full bg-blue-600/20 blur-[130px]"></div>
        <div class="absolute top-1/4 right-0 w-[580px] h-[580px] rounded-full bg-emerald-500/15 blur-[150px]"></div>
        <div class="absolute bottom-10 left-1/3 w-[600px] h-[600px] rounded-full bg-blue-500/10 blur-[160px]"></div>
    </div>

    <!-- Notifications Flottantes (Toasts) -->
    <div id="toast-container" class="fixed top-5 right-5 z-[120] flex flex-col gap-3 pointer-events-none max-w-sm w-full"></div>

    @if(session('success'))
    <div id="flash-success" data-message="{{ session('success') }}" class="hidden"></div>
    @endif
    @if(session('error') || (isset($errors) && $errors->any()))
    <div id="flash-error" data-message="{{ session('error') ?? $errors->first() }}" class="hidden"></div>
    @endif
    @if(session('info'))
    <div id="flash-info" data-message="{{ session('info') }}" class="hidden"></div>
    @endif

    <!-- Conteneur Glass Shell Global -->
    <x-dashboard.shell role="member" :active-section="$activeSection">
        <x-slot:topbar>
            @include('partials.dashboard_header')
        </x-slot:topbar>

        @yield('content')
    </x-dashboard.shell>

    <div class="client-modal-glass-scope relative z-50">
        @stack('modals')
    </div>

    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('member-sidebar');
            const backdrop = document.getElementById('sidebar-backdrop');
            if (sidebar) {
                const isClosed = sidebar.classList.toggle('-translate-x-[115%]');
                document.documentElement.classList.toggle('sidebar-drawer-open', !isClosed);
            }
            if (backdrop) backdrop.classList.toggle('hidden');
        }

        document.addEventListener('keydown', function (event) {
            const sidebar = document.getElementById('member-sidebar');
            if (event.key === 'Escape' && window.innerWidth < 1024 && sidebar && !sidebar.classList.contains('-translate-x-[115%]')) {
                toggleSidebar();
            }
        });

        function applyClientThemeButtons(mode) {
            const lightBtn = document.getElementById('btn-client-theme-light');
            const darkBtn = document.getElementById('btn-client-theme-dark');
            if (!lightBtn || !darkBtn) return;

            if (mode === 'light') {
                lightBtn.className = 'w-7 h-7 flex items-center justify-center rounded-full bg-emerald-500 text-white shadow-sm cursor-pointer';
                darkBtn.className = 'w-7 h-7 flex items-center justify-center rounded-full text-slate-600 hover:text-slate-900 cursor-pointer';
            } else {
                darkBtn.className = 'w-7 h-7 flex items-center justify-center rounded-full bg-emerald-500 text-white shadow-sm cursor-pointer';
                lightBtn.className = 'w-7 h-7 flex items-center justify-center rounded-full text-slate-300 hover:text-white cursor-pointer';
            }
        }

        function setClientTheme(mode, evt) {
            const html = document.documentElement;
            if (mode !== 'light') {
                mode = 'dark';
            }

            const applyChange = function () {
                if (mode === 'light') {
                    html.classList.remove('dark');
                    html.classList.add('light');
                } else {
                    html.classList.remove('light');
                    html.classList.add('dark');
                }
                try {
                    localStorage.setItem('epsilon_client_theme', mode);
                } catch (e) {}
                applyClientThemeButtons(mode);
            };

            const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            if (prefersReducedMotion || typeof document.startViewTransition !== 'function') {
                applyChange();
                return;
            }

            const e = evt || window.event;
            const x = (e && typeof e.clientX === 'number') ? e.clientX : (window.innerWidth / 2);
            const y = (e && typeof e.clientY === 'number') ? e.clientY : (window.innerHeight / 2);
            const endRadius = Math.hypot(
                Math.max(x, window.innerWidth - x),
                Math.max(y, window.innerHeight - y)
            );

            const transition = document.startViewTransition(function () {
                applyChange();
            });

            transition.ready.then(function () {
                document.documentElement.animate(
                    {
                        clipPath: [
                            `circle(0px at ${x}px ${y}px)`,
                            `circle(${endRadius}px at ${x}px ${y}px)`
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

        function showToast(type, title, message) {
            const container = document.getElementById('toast-container');
            if (!container) return;

            const toast = document.createElement('div');
            toast.className = 'client-glass-modal pointer-events-auto p-4 rounded-2xl shadow-xl flex items-start gap-3 animate-toast-in';

            let icon = 'check_circle';
            let iconColor = 'text-emerald-400 bg-emerald-500/20';
            if (type === 'error') {
                icon = 'error';
                iconColor = 'text-rose-400 bg-rose-500/20';
            } else if (type === 'info') {
                icon = 'info';
                iconColor = 'text-blue-400 bg-blue-500/20';
            }

            toast.innerHTML = `
                <div class="w-8 h-8 rounded-xl ${iconColor} flex items-center justify-center flex-shrink-0">
                    <span class="material-symbols-outlined text-[20px]">${icon}</span>
                </div>
                <div class="flex-1 min-w-0">
                    <h5 class="text-xs font-bold client-text-main">${title}</h5>
                    <p class="text-xs client-text-muted mt-0.5 leading-relaxed">${message}</p>
                </div>
                <button type="button" class="client-text-muted hover:client-text-main cursor-pointer" onclick="this.parentElement.remove()">
                    <span class="material-symbols-outlined text-[18px]">close</span>
                </button>
            `;

            container.appendChild(toast);
            setTimeout(() => {
                toast.classList.remove('animate-toast-in');
                toast.classList.add('animate-toast-out');
                setTimeout(() => toast.remove(), 300);
            }, 4500);
        }

        function fallbackCopyToClipboard(text) {
            try {
                const ta = document.createElement('textarea');
                ta.value = text;
                ta.setAttribute('readonly', '');
                ta.style.position = 'fixed';
                ta.style.left = '-9999px';
                document.body.appendChild(ta);
                ta.select();
                document.execCommand('copy');
                document.body.removeChild(ta);
                showToast('success', @js(__('Partage TogoTroc')), @js(__('Lien copié dans le presse-papiers !')));
            } catch (err) {
                showToast('info', @js(__('Partager TogoTroc')), text);
            }
        }

        async function partagerEpsilon() {
            const shareData = {
                title: 'TogoTroc',
                text: @js(__('Découvrez mon espace sur TogoTroc')),
                url: window.location.origin
            };

            if (navigator.share) {
                try {
                    await navigator.share(shareData);
                    return;
                } catch (err) {
                    if (err && err.name === 'AbortError') return;
                }
            }

            if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
                try {
                    await navigator.clipboard.writeText(window.location.origin);
                    showToast('success', @js(__('Partage TogoTroc')), @js(__('Lien copié dans le presse-papiers !')));
                    return;
                } catch (e) {}
            }

            fallbackCopyToClipboard(window.location.origin);
        }

        function updateHeaderAndSidebarCounts(type, unreadCount, totalCount) {
            const headerSelector = type === 'cart' ? '.header-cart-count' : '.header-fav-count';
            const sidebarId = type === 'cart' ? 'sidebar-cart-total-count' : 'sidebar-fav-total-count';

            document.querySelectorAll(headerSelector).forEach((badge) => {
                badge.textContent = unreadCount;
                if (unreadCount > 0) {
                    badge.classList.remove('hidden');
                } else {
                    badge.classList.add('hidden');
                }
            });

            const sidebarBadge = document.getElementById(sidebarId);
            if (sidebarBadge && typeof totalCount !== 'undefined') {
                sidebarBadge.textContent = totalCount;
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            const isLight = document.documentElement.classList.contains('light');
            applyClientThemeButtons(isLight ? 'light' : 'dark');

            const flashSuccess = document.getElementById('flash-success');
            if (flashSuccess && flashSuccess.dataset.message) {
                showToast('success', @js(__('Succès')), flashSuccess.dataset.message);
            }
            const flashError = document.getElementById('flash-error');
            if (flashError && flashError.dataset.message) {
                showToast('error', @js(__('Attention')), flashError.dataset.message);
            }
            const flashInfo = document.getElementById('flash-info');
            if (flashInfo && flashInfo.dataset.message) {
                showToast('info', @js(__('Information')), flashInfo.dataset.message);
            }
        });
    </script>

    <script>
        window.EPSILON_SCANNER_I18N = {
            preTitle: @js(__('Scanner le QR Code du client')),
            preDesc: @js(__('TogoTroc a besoin de la caméra pour scanner le QR Code du client et confirmer la remise du colis.')),
            allowBtn: @js(__('Autoriser la caméra')),
            closeBtn: @js(__('Fermer')),
            manualBtn: @js(__('Saisir les 6 chiffres à la place')),
            torchOn: @js(__('Allumer la torche')),
            torchOff: @js(__('Éteindre la torche')),
            scanningHint: @js(__('Placez le QR Code du client dans le cadre ci-dessus.')),
            invalidQr: @js(__('QR Code non reconnu : seul un code à 6 chiffres TogoTroc est accepté.')),
            detectedTitle: @js(__('QR Code scanné ✅')),
            confirmBtn: @js(__('Valider')),
            cancelBtn: @js(__('Annuler')),
            httpsRequired: @js(__('La caméra nécessite une connexion HTTPS. Ouvrez ce lien en HTTPS ou saisissez manuellement les 6 chiffres.')),
            deniedTitle: @js(__('Accès à la caméra refusé')),
            deniedDesc: @js(__('Vous avez bloqué la caméra pour ce site. Cliquez sur l’icône de cadenas/réglages dans la barre d’adresse de votre navigateur → Autorisations → Caméra → Autoriser, puis réessayez.')),
            noCameraTitle: @js(__('Aucune caméra détectée')),
            noCameraDesc: @js(__('Aucune caméra utilisable n’a été détectée sur cet appareil. Utilisez la saisie manuelle à 6 chiffres.')),
            inUseTitle: @js(__('Caméra indisponible')),
            inUseDesc: @js(__('La caméra est actuellement utilisée par une autre application ou bloquée par le système.')),
            retryBtn: @js(__('Réessayer'))
        };
    </script>
    <script src="{{ asset('js/copier.js') }}?v={{ @filemtime(public_path('js/copier.js')) }}"></script>
    <script src="{{ asset('js/qr-decoder.js') }}?v={{ @filemtime(public_path('js/qr-decoder.js')) }}" defer></script>
    <script src="{{ asset('js/scanner.js') }}?v={{ @filemtime(public_path('js/scanner.js')) }}" defer></script>
    <script src="{{ asset('js/langue.js') }}"></script>
    <script src="{{ asset('js/galerie.js') }}"></script>
    @stack('scripts')
</body>

</html>
