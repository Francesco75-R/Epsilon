<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Trop de requêtes - 429 | Epsilon Marketplace') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet">

    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        (function () {
            try {
                const t = localStorage.getItem('epsilon_admin_theme') || localStorage.getItem('epsilon_theme') || 'dark';
                document.documentElement.classList.toggle('dark', t === 'dark');
                document.documentElement.classList.toggle('light', t === 'light');
            } catch (e) {}
        })();

        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <style>
        .glass-429-card {
            background: rgba(255, 255, 255, 0.88);
            border: 1px solid rgba(148, 163, 184, 0.38);
            backdrop-filter: blur(22px);
            -webkit-backdrop-filter: blur(22px);
            box-shadow: 0 24px 60px -16px rgba(6, 17, 36, 0.18);
        }
        html.dark .glass-429-card {
            background: rgba(15, 41, 82, 0.72);
            border: 1px solid rgba(255, 255, 255, 0.16);
            box-shadow: 0 24px 60px -16px rgba(0, 0, 0, 0.55);
        }
    </style>
</head>
<body class="min-h-full font-sans antialiased flex flex-col justify-between bg-slate-100 text-slate-900 dark:bg-[#061124] dark:text-white relative overflow-x-hidden">
    <!-- Halos Glassmorphism Bleu Marine / Émeraude -->
    <div class="pointer-events-none fixed inset-0 overflow-hidden z-0">
        <div class="absolute -top-32 -left-24 w-96 h-96 rounded-full bg-emerald-500/15 blur-3xl"></div>
        <div class="absolute bottom-0 -right-24 w-[28rem] h-[28rem] rounded-full bg-amber-500/10 dark:bg-blue-500/15 blur-3xl"></div>
    </div>

    <header class="relative z-10 w-full border-b border-slate-200/80 dark:border-white/10 bg-white/75 dark:bg-[#0B1D3A]/60 backdrop-blur-xl py-4 px-5 sm:px-10">
        <div class="max-w-6xl mx-auto flex items-center justify-between gap-4">
            <a href="{{ route('home') }}" class="flex items-center gap-3 group">
                <svg width="36" height="36" viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg" class="transition-transform group-hover:scale-105 flex-shrink-0">
                    <rect width="100" height="100" rx="24" fill="#0A1128" />
                    <path d="M30 35H66C66 37.7614 63.7614 40 61 40H44V49H57C59.7614 49 62 51.2386 62 54C62 56.7614 59.7614 59 57 59H44V68H66C68.7614 68 71 70.2386 71 73C71 75.7614 68.7614 78 66 78H35C31.134 78 28 74.866 28 71V40C28 37.2386 30 35 30 35Z" fill="#FFFFFF" />
                    <circle cx="70" cy="35" r="11" fill="#10B981" />
                    <g transform="translate(52, 47)">
                        <path d="M0 7H15" stroke="#10B981" stroke-width="5" stroke-linecap="round" />
                        <path d="M10 2L15 7L10 12" stroke="#10B981" stroke-width="5" stroke-linecap="round" stroke-linejoin="round" />
                    </g>
                </svg>
                <div class="flex flex-col">
                    <span class="text-xl font-extrabold text-[#0A1128] dark:text-white tracking-tight leading-tight">Epsilon</span>
                    <span class="text-[10px] uppercase font-bold text-emerald-700 dark:text-emerald-400 tracking-widest leading-none">{{ __('Marketplace') }}</span>
                </div>
            </a>

            <a href="{{ route('home') }}" class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-bold px-4 py-2 rounded-xl bg-slate-900/5 hover:bg-slate-900/10 dark:bg-white/10 dark:hover:bg-white/15 text-slate-800 dark:text-white transition">
                <span class="material-symbols-outlined text-[18px]">home</span>
                <span>{{ __('Accueil') }}</span>
            </a>
        </div>
    </header>

    <main class="relative z-10 flex-grow flex items-center justify-center px-4 sm:px-6 py-12">
        <div class="glass-429-card max-w-xl w-full rounded-[28px] p-7 sm:p-10 text-center space-y-6">
            <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-amber-500/15 text-amber-800 dark:text-amber-300 border border-amber-500/35 font-bold text-xs uppercase tracking-wider">
                <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                <span>{{ __('Code Erreur HTTP 429 • Sécurité Anti-Abus') }}</span>
            </div>

            <div class="relative py-2 select-none">
                <h1 class="text-7xl sm:text-8xl font-black text-slate-200 dark:text-white/10 tracking-tighter">429</h1>
                <div class="absolute inset-0 flex items-center justify-center">
                    <div class="w-16 h-16 rounded-2xl bg-[#0A1128] dark:bg-emerald-500/20 text-amber-400 flex items-center justify-center shadow-xl border border-amber-400/30">
                        <span class="material-symbols-outlined text-[34px]">speed</span>
                    </div>
                </div>
            </div>

            <div class="space-y-3">
                <h2 class="text-xl sm:text-2xl font-extrabold text-slate-900 dark:text-white tracking-tight">
                    {{ __('Trop de requêtes effectuées') }}
                </h2>
                <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed max-w-md mx-auto">
                    {{ __('Afin de protéger la plateforme Epsilon contre les sollicitations excessives, votre accès a été temporairement mis en pause.') }}
                </p>
                <div class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-slate-900/5 dark:bg-white/10 border border-slate-200/80 dark:border-white/15 text-xs font-bold text-slate-700 dark:text-slate-200">
                    <span class="material-symbols-outlined text-[18px] text-emerald-600 dark:text-emerald-400">hourglass_top</span>
                    <span>
                        {{ __('Veuillez patienter environ :seconds seconde(s) avant de réessayer.', ['seconds' => max(1, (int) ($retryAfter ?? 60))]) }}
                    </span>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row items-center justify-center gap-3 pt-2">
                <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('home') }}"
                   class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs sm:text-sm shadow-lg shadow-emerald-600/20 transition">
                    <span class="material-symbols-outlined text-[18px]">refresh</span>
                    <span>{{ __('Réessayer') }}</span>
                </a>
                <a href="{{ route('home') }}"
                   class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl bg-slate-200/80 hover:bg-slate-200 dark:bg-white/10 dark:hover:bg-white/15 text-slate-800 dark:text-white font-bold text-xs sm:text-sm transition">
                    <span class="material-symbols-outlined text-[18px]">home</span>
                    <span>{{ __("Retour à l'accueil") }}</span>
                </a>
            </div>
        </div>
    </main>

    <footer class="relative z-10 py-4 px-6 text-center text-xs text-slate-500 dark:text-slate-400">
        &copy; {{ date('Y') }} Epsilon Marketplace • {{ __('Protection active des services') }}
    </footer>
</body>
</html>
