<style>
    :root,
    html.dark {
        /* Palette TogoTroc existante : Bleu nuit #061124 / #0A1128 / #0F2952, Vert émeraude #047857 / #10B981, Bleu royal #1D4ED8 */
        --epsilon-canvas-bg: linear-gradient(135deg, #061124 0%, #0A1128 52%, #0F2952 100%);
        --shell-bg: color-mix(in srgb, #0A1128 58%, transparent);
        --shell-border: rgba(255, 255, 255, 0.18);
        --sidebar-bg: color-mix(in srgb, #061124 52%, transparent);
        --header-bg: color-mix(in srgb, #0F2952 55%, rgba(10, 17, 40, 0.72));
        --card-bg: color-mix(in srgb, #0F2952 72%, #0A1128 28%);
        --card-border: rgba(255, 255, 255, 0.16);
        --card-highlight: inset 0 1px 0 0 rgba(255, 255, 255, 0.15);
        --chip-bg: rgba(255, 255, 255, 0.08);
        --chip-hover: rgba(255, 255, 255, 0.14);
        --chip-border: rgba(255, 255, 255, 0.16);
        --input-bg: rgba(6, 17, 36, 0.80);
        --divider-color: rgba(255, 255, 255, 0.12);
        --surface-ring: #0a1932;
        --shadow-shell: 0 30px 75px -18px rgba(4, 10, 26, 0.75);
        --shadow-card: 0 10px 28px -10px rgba(4, 10, 26, 0.45);
        --text-main: #ffffff;
        --text-sub: #cbd5e1;
        --text-muted: #a3b3c6;
        --nav-active-bg: linear-gradient(135deg, #047857 0%, #1D4ED8 100%);

        /* Compatibilité variables historiques */
        --client-canvas-bg: var(--epsilon-canvas-bg);
        --client-sidebar-bg: var(--sidebar-bg);
        --client-header-bg: var(--header-bg);
        --client-panel-bg: var(--card-bg);
        --client-modal-bg: rgba(10, 22, 46, 0.96);
        --client-subtle-bg: var(--chip-bg);
        --client-subtle-hover: var(--chip-hover);
        --client-input-bg: var(--input-bg);
        --client-border: var(--card-border);
        --client-divider: var(--divider-color);
        --client-surface-ring: var(--surface-ring);
        --client-track-bg: rgba(255, 255, 255, 0.14);
        --client-text-main: var(--text-main);
        --client-text-sub: var(--text-sub);
        --client-text-muted: var(--text-muted);
        --client-nav-active-bg: var(--nav-active-bg);

        --admin-canvas-bg: var(--epsilon-canvas-bg);
        --glass-sidebar-bg: var(--sidebar-bg);
        --glass-panel-bg: var(--card-bg);
        --glass-modal-bg: rgba(10, 22, 46, 0.96);
        --glass-border: var(--card-border);
        --glass-subtle-bg: var(--chip-bg);
        --glass-subtle-hover: var(--chip-hover);
        --glass-input-bg: var(--input-bg);
        --kpi-card-bg: rgba(255, 255, 255, 0.95);
        --kpi-card-border: rgba(255, 255, 255, 0.72);
        --admin-surface-ring: var(--surface-ring);
        --admin-track-bg: rgba(255, 255, 255, 0.14);
        --admin-text-main: var(--text-main);
        --admin-text-sub: var(--text-sub);
        --admin-text-muted: var(--text-muted);
        --admin-divider: var(--divider-color);
        --admin-nav-active-bg: var(--nav-active-bg);
        --admin-chart-text: #a3b3c6;
        --admin-chart-grid: rgba(255, 255, 255, 0.10);
        --admin-pill-glass: var(--chip-bg);
        --admin-pill-border: var(--chip-border);
    }

    html.light {
        --epsilon-canvas-bg: linear-gradient(135deg, #eff4fb 0%, #e4edf8 52%, #e8f7f0 100%);
        --shell-bg: color-mix(in srgb, #ffffff 62%, transparent);
        --shell-border: rgba(10, 17, 40, 0.12);
        --sidebar-bg: color-mix(in srgb, #f2f6fc 78%, transparent);
        --header-bg: color-mix(in srgb, #ffffff 86%, transparent);
        --card-bg: rgba(255, 255, 255, 0.95);
        --card-border: rgba(10, 17, 40, 0.11);
        --card-highlight: inset 0 1px 0 0 rgba(255, 255, 255, 0.98);
        --chip-bg: color-mix(in srgb, #0A1128 5%, #ffffff 95%);
        --chip-hover: color-mix(in srgb, #0A1128 9%, #ffffff 91%);
        --chip-border: rgba(10, 17, 40, 0.14);
        --input-bg: #ffffff;
        --divider-color: rgba(10, 17, 40, 0.10);
        --surface-ring: #ffffff;
        --shadow-shell: 0 24px 60px -18px rgba(10, 17, 40, 0.14);
        --shadow-card: 0 8px 24px -10px rgba(10, 17, 40, 0.08);
        --text-main: #0A1128;
        --text-sub: #334155;
        --text-muted: #475569;
        --nav-active-bg: linear-gradient(135deg, #006c4a 0%, #1D4ED8 100%);

        --client-canvas-bg: var(--epsilon-canvas-bg);
        --client-sidebar-bg: var(--sidebar-bg);
        --client-header-bg: var(--header-bg);
        --client-panel-bg: var(--card-bg);
        --client-modal-bg: rgba(255, 255, 255, 0.98);
        --client-subtle-bg: var(--chip-bg);
        --client-subtle-hover: var(--chip-hover);
        --client-input-bg: var(--input-bg);
        --client-border: var(--card-border);
        --client-divider: var(--divider-color);
        --client-surface-ring: var(--surface-ring);
        --client-track-bg: rgba(10, 17, 40, 0.10);
        --client-text-main: var(--text-main);
        --client-text-sub: var(--text-sub);
        --client-text-muted: var(--text-muted);
        --client-nav-active-bg: var(--nav-active-bg);

        --admin-canvas-bg: var(--epsilon-canvas-bg);
        --glass-sidebar-bg: var(--sidebar-bg);
        --glass-panel-bg: var(--card-bg);
        --glass-modal-bg: rgba(255, 255, 255, 0.98);
        --glass-border: var(--card-border);
        --glass-subtle-bg: var(--chip-bg);
        --glass-subtle-hover: var(--chip-hover);
        --glass-input-bg: var(--input-bg);
        --kpi-card-bg: rgba(255, 255, 255, 0.96);
        --kpi-card-border: rgba(10, 17, 40, 0.10);
        --admin-surface-ring: var(--surface-ring);
        --admin-track-bg: rgba(10, 17, 40, 0.10);
        --admin-text-main: var(--text-main);
        --admin-text-sub: var(--text-sub);
        --admin-text-muted: var(--text-muted);
        --admin-divider: var(--divider-color);
        --admin-nav-active-bg: var(--nav-active-bg);
        --admin-chart-text: #475569;
        --admin-chart-grid: rgba(10, 17, 40, 0.08);
        --admin-pill-glass: #ffffff;
        --admin-pill-border: rgba(10, 17, 40, 0.14);
    }

    /* Niveau 0 : Glass Shell englobant */
    .epsilon-shell-perspective {
        perspective: 1400px;
    }

    .epsilon-glass-shell {
        background: var(--shell-bg);
        border: 1px solid var(--shell-border);
        box-shadow: var(--shadow-shell);
        backdrop-filter: blur(22px) saturate(165%);
        -webkit-backdrop-filter: blur(22px) saturate(165%);
        border-radius: 30px;
        transform-origin: center bottom;
    }

    /* Fallback navigateurs sans backdrop-filter */
    @supports not (backdrop-filter: blur(1px)) {
        .epsilon-glass-shell {
            background: #0A1128;
        }
        html.light .epsilon-glass-shell {
            background: #f4f7fc;
        }
    }

    /* Mobile < 1024px : pleine largeur, rayon réduit, flou allégé (<= 8px) */
    @media (max-width: 1023px) {
        .epsilon-glass-shell {
            border-radius: 18px;
            backdrop-filter: blur(8px) saturate(140%);
            -webkit-backdrop-filter: blur(8px) saturate(140%);
        }
    }

    /* Niveau 1 : Cartes (plus opaques que le shell, highlight inset, SANS backdrop-filter imbriqué) */
    .shell-card,
    .client-glass-panel,
    .admin-glass-panel,
    .admin-kpi-card {
        background: var(--card-bg) !important;
        border: 1px solid var(--card-border) !important;
        box-shadow: var(--card-highlight), var(--shadow-card);
        backdrop-filter: none !important;
        -webkit-backdrop-filter: none !important;
        border-radius: 18px;
    }

    .shell-sidebar-panel {
        background: var(--sidebar-bg);
        border: 1px solid var(--shell-border);
        box-shadow: var(--card-highlight);
    }

    /* En mobile, le tiroir fixe de la sidebar est opaque pour éviter toute superposition de texte */
    @media (max-width: 1023px) {
        .shell-sidebar-panel {
            background: #0A1128 !important;
            box-shadow: var(--shadow-shell);
        }
        html.light .shell-sidebar-panel {
            background: #ffffff !important;
        }
    }

    @media (max-width: 1023.98px) {
        html.sidebar-drawer-open .epsilon-shell-perspective {
            perspective: none;
        }

        html.sidebar-drawer-open .epsilon-glass-shell {
            transform: none !important;
            backdrop-filter: none !important;
            -webkit-backdrop-filter: none !important;
        }

        .shell-sidebar-panel {
            position: fixed;
            top: calc(env(safe-area-inset-top, 0px) + .75rem);
            left: .75rem;
            right: auto;
            bottom: auto;
            width: min(20rem, calc(100vw - 1.5rem));
            height: auto;
            min-height: 0;
            max-height: calc(100vh - 1.5rem);
            max-height: calc(100dvh - 1.5rem - env(safe-area-inset-top, 0px) - env(safe-area-inset-bottom, 0px));
            overflow-y: auto;
            overscroll-behavior: contain;
            -webkit-overflow-scrolling: touch;
        }

        .shell-sidebar-panel > div:last-child {
            margin-top: .75rem;
        }

        #sidebar-backdrop,
        #admin-sidebar-backdrop {
            position: fixed;
            inset: 0;
        }
    }

    .shell-header-bar {
        background: var(--card-bg);
        border: 1px solid var(--card-border);
        box-shadow: var(--card-highlight), var(--shadow-card);
    }

    /* Niveau 2 : Contrôles, chips, champs */
    .shell-chip,
    .client-glass-subtle,
    .admin-glass-subtle {
        background: var(--chip-bg);
        border: 1px solid var(--chip-border);
    }
    .shell-chip:hover,
    .client-glass-subtle:hover,
    .admin-glass-subtle:hover {
        background: var(--chip-hover);
    }

    .shell-input,
    .client-glass-input,
    .admin-glass-input {
        background-color: var(--input-bg) !important;
        border: 1px solid var(--card-border) !important;
        color: var(--text-main) !important;
    }
    .shell-input::placeholder,
    .client-glass-input::placeholder,
    .admin-glass-input::placeholder {
        color: var(--text-muted);
    }

    .client-text-main, .admin-text-main { color: var(--text-main); }
    .client-text-sub, .admin-text-sub { color: var(--text-sub); }
    .client-text-muted, .admin-text-muted { color: var(--text-muted); }
    .client-border-divider, .admin-border-divider { border-color: var(--divider-color); }

    .client-nav-active, .admin-nav-active {
        background: var(--nav-active-bg) !important;
        color: #ffffff !important;
        box-shadow: 0 4px 18px rgba(16, 185, 129, 0.30);
        border: 1px solid rgba(255, 255, 255, 0.24);
    }

    .client-nav-link, .admin-nav-link {
        color: var(--text-sub);
    }
    .client-nav-link:hover, .admin-nav-link:hover {
        background: var(--chip-hover);
        color: var(--text-main);
    }

    /* Contrastes WCAG AA (>= 4.5:1) Mode Clair & Mode Sombre */
    .bg-emerald-500.text-white,
    .bg-emerald-500.text-white\/90,
    .bg-emerald-600.text-white {
        background-color: #047857 !important;
    }

    html.light :is(.client-glass-canvas, .admin-canvas) :is(.text-emerald-300, .text-emerald-400):not(.client-nav-active):not(.admin-nav-active):not([class*="from-"]):not(.bg-emerald-500):not(.bg-emerald-600) {
        color: #065f46 !important;
    }
    html.light :is(.client-glass-canvas, .admin-canvas) :is(.text-blue-300, .text-blue-400, .text-sky-300, .text-sky-400):not(.client-nav-active):not(.admin-nav-active):not(.bg-blue-600) {
        color: #1e40af !important;
    }
    html.light :is(.client-glass-canvas, .admin-canvas) :is(.text-amber-300, .text-amber-400):not(.client-nav-active):not(.admin-nav-active) {
        color: #92400e !important;
    }
    html.light :is(.client-glass-canvas, .admin-canvas) :is(.text-rose-300, .text-rose-400):not(.client-nav-active):not(.admin-nav-active):not(.bg-rose-500) {
        color: #9f1239 !important;
    }
    html.light :is(.client-glass-canvas, .admin-canvas) .dashboard-main-glass .bg-white,
    html.dark :is(.client-glass-canvas, .admin-canvas) .dashboard-main-glass .bg-white {
        background: var(--card-bg) !important;
        border-color: var(--card-border) !important;
        box-shadow: var(--card-highlight), var(--shadow-card);
        backdrop-filter: none !important;
    }
    html.dark .dashboard-main-glass .text-slate-900,
    html.dark .dashboard-main-glass .text-slate-800 {
        color: #ffffff !important;
    }
    html.dark .dashboard-main-glass .text-slate-700,
    html.dark .dashboard-main-glass .text-slate-600 {
        color: #cbd5e1 !important;
    }
    html.dark .dashboard-main-glass .text-slate-500,
    html.dark .dashboard-main-glass .text-slate-400 {
        color: #a3b3c6 !important;
    }
    html.dark .dashboard-main-glass .border-slate-200,
    html.dark .dashboard-main-glass .border-slate-200\/80 {
        border-color: var(--divider-color) !important;
    }

    /* Tables responsives transformées en cartes sous 768px */
    @media (max-width: 767px) {
        table.shell-table-cards thead {
            display: none;
        }
        table.shell-table-cards,
        table.shell-table-cards tbody,
        table.shell-table-cards tr,
        table.shell-table-cards td {
            display: block;
            width: 100%;
        }
        table.shell-table-cards tr {
            background: var(--chip-bg);
            border: 1px solid var(--chip-border);
            border-radius: 14px;
            padding: 10px 12px;
            margin-bottom: 10px;
        }
        table.shell-table-cards td {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            padding: 6px 0 !important;
            border: none !important;
            text-align: right !important;
            white-space: normal !important;
        }
        table.shell-table-cards td::before {
            content: attr(data-label);
            font-weight: 700;
            text-transform: uppercase;
            font-size: 10px;
            letter-spacing: 0.04em;
            color: var(--text-muted);
            text-align: left;
            flex-shrink: 0;
        }
    }

    :is(a, button, input, select, textarea, summary, [tabindex]):focus-visible {
        outline: 2px solid #10B981 !important;
        outline-offset: 2px;
    }

    @media (prefers-reduced-motion: reduce) {
        *, *::before, *::after {
            animation-duration: 0.01ms !important;
            animation-iteration-count: 1 !important;
            transition-duration: 0.01ms !important;
            scroll-behavior: auto !important;
        }
    }
</style>
