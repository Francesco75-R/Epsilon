<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('Validation de Livraison • Code & Scanner QR') }} | Epsilon</title>

    <script>
        (function () {
            try {
                var saved = localStorage.getItem('epsilon_client_theme') || 'dark';
                document.documentElement.classList.remove('light', 'dark');
                document.documentElement.classList.add(saved === 'light' ? 'light' : 'dark');
            } catch (e) {}
        })();
    </script>

    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800;900&display=swap" rel="stylesheet" />
    <script src="https://cdn.tailwindcss.com?plugins=forms"></script>
    <script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>

    <style>
        :root {
            --bg-canvas: linear-gradient(135deg, #061124 0%, #0F172A 50%, #0F2952 100%);
            --panel-bg: rgba(15, 23, 42, 0.84);
            --panel-border: rgba(255, 255, 255, 0.16);
            --subtle-bg: rgba(255, 255, 255, 0.06);
            --input-bg: rgba(6, 17, 36, 0.78);
            --text-main: #ffffff;
            --text-sub: #cbd5e1;
            --text-muted: #94a3b8;
            --accent-emerald: #34d399;
        }
        html.light {
            --bg-canvas: linear-gradient(135deg, #f0f5fb 0%, #e4edf8 52%, #e8f7f0 100%);
            --panel-bg: rgba(255, 255, 255, 0.94);
            --panel-border: rgba(15, 23, 42, 0.15);
            --subtle-bg: rgba(15, 23, 42, 0.05);
            --input-bg: rgba(255, 255, 255, 0.98);
            --text-main: #0F172A;
            --text-sub: #334155;
            --text-muted: #475569;
            --accent-emerald: #047857;
        }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: var(--bg-canvas);
            color: var(--text-main);
        }
        ::view-transition-old(root),
        ::view-transition-new(root) {
            animation: none;
            mix-blend-mode: normal;
        }
        ::view-transition-new(root) {
            z-index: 9999;
        }
        .glass-card {
            background: var(--panel-bg);
            border: 1px solid var(--panel-border);
            backdrop-filter: blur(22px) saturate(165%);
            -webkit-backdrop-filter: blur(22px) saturate(165%);
        }
        .glass-subtle {
            background: var(--subtle-bg);
            border: 1px solid var(--panel-border);
        }
        .glass-divider {
            border-color: var(--panel-border);
        }
        .otp-digit-box {
            background: var(--input-bg);
            color: var(--text-main);
            border: 2px solid rgba(16, 185, 129, 0.45);
            min-height: 54px;
            transition: border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .otp-digit-box:focus {
            border-color: #10B981;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.25);
            outline: none;
        }
        html.light :is(.text-emerald-200, .text-emerald-300, .text-emerald-400) {
            color: #065f46 !important;
        }
        html.light :is(.text-rose-200, .text-rose-300, .text-rose-400) {
            color: #9f1239 !important;
        }
        html.light .bg-emerald-500\/20 {
            background-color: rgba(4, 120, 87, 0.12) !important;
            border-color: rgba(4, 120, 87, 0.32) !important;
        }
        html.light .bg-rose-500\/20 {
            background-color: rgba(190, 18, 60, 0.10) !important;
            border-color: rgba(190, 18, 60, 0.30) !important;
        }
        #qr-reader {
            max-width: 320px;
            margin: 0 auto;
        }
        #qr-reader video {
            width: 100% !important;
            height: auto !important;
            max-height: 280px !important;
            object-fit: cover !important;
            border-radius: 14px;
        }
    </style>
</head>
<body class="min-h-screen flex flex-col justify-between p-4 sm:p-6">
    @php
        $commande = $sousCommande->commande;
        $client = $commande?->client;
        $vendeur = $sousCommande->vendeur;
        $remainingAttempts = max(0, 5 - (int) $sousCommande->code_attempts);
    @endphp

    <!-- Topbar -->
    <header class="max-w-lg w-full mx-auto flex items-center justify-between py-2">
        <a href="{{ route('home') }}" class="flex items-center gap-2.5">
            <div class="w-9 h-9 rounded-xl bg-[#0A1128] border border-emerald-400/40 flex items-center justify-center text-emerald-400 font-black">
                E
            </div>
            <div>
                <span class="font-extrabold text-base tracking-tight block leading-none">Epsilon</span>
                <span class="text-[10px] font-bold text-emerald-400 uppercase tracking-widest">{{ __('Terminal Livraison') }}</span>
            </div>
        </a>

        <div class="flex items-center gap-2">
            <button type="button"
                    id="btn-courier-theme-toggle"
                    onclick="toggleCourierTheme(event)"
                    aria-label="{{ __('Basculer le mode Clair / Sombre (Plein soleil)') }}"
                    class="w-10 h-10 rounded-xl glass-subtle flex items-center justify-center cursor-pointer hover:border-emerald-400/60 transition">
                <span class="material-symbols-outlined text-[20px] text-emerald-400" id="courier-theme-icon">light_mode</span>
            </button>
            @include('partials.lang_switcher', ['variant' => 'glass', 'glassPrefix' => 'client'])
        </div>
    </header>

    <!-- Carte principale Glassmorphism -->
    <main class="max-w-lg w-full mx-auto my-auto py-4">
        <div class="glass-card rounded-[26px] p-5 sm:p-7 shadow-2xl space-y-5">
            <div class="flex items-start justify-between gap-3 border-b glass-divider pb-4">
                <div>
                    <span class="text-[11px] font-extrabold uppercase tracking-wider text-emerald-400 block">
                        {{ $commande?->reference }} • {{ __('Sous-commande') }} #{{ $sousCommande->id }}
                    </span>
                    <h1 class="text-lg sm:text-xl font-extrabold mt-0.5">
                        {{ __('Confirmation de réception Client') }}
                    </h1>
                    <p class="text-xs opacity-75 mt-0.5">
                        {{ __('Vendeur :') }} {{ $vendeur ? "{$vendeur->prenom} {$vendeur->nom}" : '#' . $sousCommande->vendeur_id }}
                        @if($client)
                            • {{ __('Destinataire :') }} {{ $client->prenom }} {{ $client->nom }}
                        @endif
                    </p>
                </div>
                <span class="px-2.5 py-1 rounded-full text-xs font-extrabold bg-emerald-500/20 text-emerald-300 border border-emerald-500/35 whitespace-nowrap">
                    {{ number_format((float) $sousCommande->montant_vendeur, 0, ',', ' ') }} FCFA
                </span>
            </div>

            <!-- Messages Flash -->
            @if(session('success'))
                <div class="p-4 rounded-2xl bg-emerald-500/20 border border-emerald-400/50 text-emerald-200 text-xs sm:text-sm font-bold flex items-center gap-2.5">
                    <span class="material-symbols-outlined text-emerald-400 text-[22px]">verified</span>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            @if(session('error') || (isset($errors) && $errors->any()))
                <div class="p-4 rounded-2xl bg-rose-500/20 border border-rose-400/50 text-rose-200 text-xs sm:text-sm font-bold flex items-center gap-2.5">
                    <span class="material-symbols-outlined text-rose-400 text-[22px]">error</span>
                    <span>{{ session('error') ?? $errors->first() }}</span>
                </div>
            @endif

            <!-- Récapitulatif des articles du colis -->
            <div class="p-3.5 rounded-2xl glass-subtle space-y-2 text-xs">
                <span class="text-[10px] font-extrabold uppercase tracking-wider opacity-70 block">{{ __('Contenu du colis') }}</span>
                @foreach($sousCommande->items as $item)
                    <div class="flex items-center justify-between gap-2">
                        <span class="font-semibold truncate">{{ $item->annonce?->titre ?? ('Article #' . $item->annonce_id) }} (x{{ $item->quantite }})</span>
                        <span class="font-bold text-emerald-400">{{ number_format((float) $item->prix_unitaire * (int) $item->quantite, 0, ',', ' ') }} FCFA</span>
                    </div>
                @endforeach
            </div>

            @if($sousCommande->statut === 'livree')
                <!-- État livré confirmé -->
                <div class="p-6 rounded-2xl bg-emerald-500/20 border-2 border-emerald-400/60 text-center space-y-2">
                    <div class="w-14 h-14 rounded-2xl bg-emerald-500 text-white flex items-center justify-center mx-auto shadow-lg">
                        <span class="material-symbols-outlined text-[32px]">task_alt</span>
                    </div>
                    <h2 class="text-xl font-black text-emerald-300">{{ __('Livraison confirmée ✅') }}</h2>
                    <p class="text-xs opacity-85">
                        {{ __('Validée le') }} {{ $sousCommande->delivered_at?->format('d/m/Y à H:i') }}.
                        {{ __('Les fonds sous séquestre ont été transférés sur le solde disponible du vendeur.') }}
                    </p>
                </div>
            @elseif($sousCommande->statut === 'remboursee')
                <div class="p-5 rounded-2xl bg-rose-500/20 border border-rose-400/40 text-center text-xs font-bold text-rose-200">
                    {{ __('Cette sous-commande a été annulée et remboursée au client.') }}
                </div>
            @elseif($remainingAttempts <= 0 || $sousCommande->statut === 'litige')
                <div class="p-5 rounded-2xl bg-rose-500/20 border border-rose-400/40 text-center space-y-1">
                    <span class="material-symbols-outlined text-rose-400 text-3xl">lock</span>
                    <p class="text-sm font-extrabold text-rose-200">{{ __('Validation verrouillée (5/5 tentatives utilisées)') }}</p>
                    <p class="text-xs opacity-80">{{ __('Contactez le support Epsilon pour débloquer ce colis.') }}</p>
                </div>
            @else
                <!-- 1. Formulaire de saisie du code à 6 chiffres (Signature Client : 6 cases tactiles + champ maître synchronisé) -->
                <form id="delivery-validation-form" action="{{ route('livraison.validate', ['delivery_token' => $sousCommande->delivery_token]) }}" method="POST" class="space-y-4">
                    @csrf
                    <div class="space-y-2.5">
                        <div class="flex items-center justify-between">
                            <label for="delivery-code-input" class="text-xs font-extrabold uppercase tracking-wider text-emerald-400">
                                {{ __('Code de confirmation client (6 chiffres)') }}
                            </label>
                            <span class="text-[11px] font-bold opacity-80">
                                {{ __('Tentatives restantes :') }} {{ $remainingAttempts }}/5
                            </span>
                        </div>

                        <!-- 6 cases tactiles larges et lisibles au soleil -->
                        <div class="grid grid-cols-6 gap-2 sm:gap-2.5" id="otp-boxes-container" role="group" aria-label="{{ __('6 chiffres du code de livraison') }}">
                            @for($i = 0; $i < 6; $i++)
                                <input type="text"
                                       inputmode="numeric"
                                       pattern="[0-9]*"
                                       maxlength="1"
                                       data-otp-index="{{ $i }}"
                                       aria-label="{{ __('Chiffre') }} {{ $i + 1 }}"
                                       class="otp-digit-box w-full h-14 rounded-xl text-center text-2xl font-black font-mono" />
                            @endfor
                        </div>

                        <!-- Champ maître synchronisé (compatible saisie directe, collage et scan QR) -->
                        <input type="text"
                               id="delivery-code-input"
                               name="delivery_code"
                               inputmode="numeric"
                               maxlength="60"
                               required
                               autocomplete="one-time-code"
                               placeholder="••••••"
                               aria-label="{{ __('Saisie complète du code à 6 chiffres') }}"
                               class="w-full text-center text-lg font-black tracking-[0.35em] font-mono py-2.5 px-4 rounded-xl glass-subtle focus:outline-none focus:ring-2 focus:ring-emerald-400" />
                    </div>

                    <button type="submit" id="btn-submit-delivery-code" class="w-full min-h-[48px] py-3.5 px-5 rounded-2xl bg-[#047857] hover:bg-[#059669] text-white font-extrabold text-sm shadow-lg transition flex items-center justify-center gap-2 cursor-pointer">
                        <span class="material-symbols-outlined text-[20px]">draw</span>
                        <span>{{ __('Valider le code & Confirmer la livraison') }}</span>
                    </button>
                </form>

                <!-- 2. Juste en dessous du formulaire de code : Bouton "Scanner le code QR" -->
                <div class="pt-3 border-t glass-divider space-y-3">
                    <button type="button"
                            id="btn-start-qr-scanner"
                            onclick="toggleQrScanner()"
                            class="w-full min-h-[46px] py-3 px-4 rounded-2xl glass-subtle hover:border-emerald-400/60 font-extrabold text-xs sm:text-sm transition flex items-center justify-center gap-2 cursor-pointer">
                        <span class="material-symbols-outlined text-emerald-400 text-[21px]">qr_code_scanner</span>
                        <span id="qr-btn-label">{{ __('Scanner le code QR') }}</span>
                    </button>

                    <div id="qr-reader-wrapper" class="hidden space-y-2">
                        <div id="qr-reader" class="w-full rounded-2xl overflow-hidden border-2 border-emerald-400/60 bg-black/80"></div>
                        <p id="qr-scanner-status" class="text-[11px] text-center opacity-80">
                            {{ __('Pointez la caméra vers le QR Code présent en haut de l\'e-mail du client.') }}
                        </p>
                    </div>
                </div>
            @endif
        </div>
    </main>

    <footer class="max-w-lg w-full mx-auto text-center text-[11px] opacity-60 py-2">
        Epsilon Marketplace • {{ __('Protection Séquestre FedaPay') }}
    </footer>

    <script>
        let html5QrScanner = null;
        let qrScannerActive = false;

        function syncCourierThemeIcon() {
            const icon = document.getElementById('courier-theme-icon');
            if (!icon) return;
            const isLight = document.documentElement.classList.contains('light');
            icon.textContent = isLight ? 'dark_mode' : 'light_mode';
        }

        function toggleCourierTheme(evt) {
            const html = document.documentElement;
            const nextMode = html.classList.contains('light') ? 'dark' : 'light';

            const applyTheme = () => {
                html.classList.remove('light', 'dark');
                html.classList.add(nextMode);
                try {
                    localStorage.setItem('epsilon_client_theme', nextMode);
                } catch (e) {}
                syncCourierThemeIcon();
            };

            const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            if (prefersReducedMotion || typeof document.startViewTransition !== 'function') {
                applyTheme();
                return;
            }

            const e = evt || window.event;
            const x = (e && typeof e.clientX === 'number') ? e.clientX : (window.innerWidth / 2);
            const y = (e && typeof e.clientY === 'number') ? e.clientY : (window.innerHeight / 2);
            const endRadius = Math.hypot(
                Math.max(x, window.innerWidth - x),
                Math.max(y, window.innerHeight - y)
            );

            const transition = document.startViewTransition(() => {
                applyTheme();
            });

            transition.ready.then(() => {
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

        document.addEventListener('DOMContentLoaded', () => {
            syncCourierThemeIcon();

            const masterInput = document.getElementById('delivery-code-input');
            const otpBoxes = Array.from(document.querySelectorAll('.otp-digit-box'));
            if (!masterInput || otpBoxes.length !== 6) return;

            const syncBoxesToMaster = () => {
                masterInput.value = otpBoxes.map((b) => (b.value || '').replace(/[^0-9]/g, '')).join('');
            };

            const syncMasterToBoxes = (val) => {
                const digits = String(val || '').replace(/[^0-9]/g, '').slice(0, 6);
                otpBoxes.forEach((box, idx) => {
                    box.value = digits[idx] || '';
                });
            };

            otpBoxes.forEach((box, idx) => {
                box.addEventListener('input', (e) => {
                    const digit = (e.target.value || '').replace(/[^0-9]/g, '').slice(-1);
                    e.target.value = digit;
                    syncBoxesToMaster();
                    if (digit && idx < 5) {
                        otpBoxes[idx + 1].focus();
                    }
                });

                box.addEventListener('keydown', (e) => {
                    if (e.key === 'Backspace' && !box.value && idx > 0) {
                        otpBoxes[idx - 1].focus();
                        otpBoxes[idx - 1].value = '';
                        syncBoxesToMaster();
                    }
                });

                box.addEventListener('paste', (e) => {
                    const pasted = (e.clipboardData || window.clipboardData)?.getData('text') || '';
                    const digits = pasted.replace(/[^0-9]/g, '').slice(0, 6);
                    if (digits.length > 0) {
                        e.preventDefault();
                        syncMasterToBoxes(digits);
                        masterInput.value = digits;
                        otpBoxes[Math.min(5, digits.length - 1)].focus();
                    }
                });
            });

            masterInput.addEventListener('input', () => {
                syncMasterToBoxes(masterInput.value);
            });
        });

        function extractSixDigitCode(decodedText) {
            if (!decodedText) return '';
            const codeMatch = String(decodedText).match(/CODE:(\d{6})\b/i) || String(decodedText).match(/\b(\d{6})\b/);
            return codeMatch ? codeMatch[1] : '';
        }

        function onQrCodeDecoded(decodedText) {
            const sixDigits = extractSixDigitCode(decodedText);
            const input = document.getElementById('delivery-code-input');
            const form = document.getElementById('delivery-validation-form');

            if (input) {
                input.value = sixDigits || decodedText;
            }

            if (html5QrScanner && qrScannerActive) {
                html5QrScanner.stop().catch(() => {});
                qrScannerActive = false;
            }

            if (form && (sixDigits.length === 6 || decodedText)) {
                form.submit();
            }
        }

        async function toggleQrScanner() {
            const wrapper = document.getElementById('qr-reader-wrapper');
            const statusEl = document.getElementById('qr-scanner-status');
            const labelEl = document.getElementById('qr-btn-label');

            if (!wrapper) return;

            if (qrScannerActive && html5QrScanner) {
                try {
                    await html5QrScanner.stop();
                } catch (e) {}
                qrScannerActive = false;
                wrapper.classList.add('hidden');
                if (labelEl) labelEl.textContent = @js(__('Scanner le code QR'));
                return;
            }

            wrapper.classList.remove('hidden');
            if (labelEl) labelEl.textContent = @js(__('Fermer la caméra QR'));

            if (typeof Html5Qrcode === 'undefined') {
                if (statusEl) statusEl.textContent = @js(__('Module caméra QR indisponible sur cet appareil.'));
                return;
            }

            try {
                html5QrScanner = new Html5Qrcode('qr-reader');
                qrScannerActive = true;
                await html5QrScanner.start(
                    { facingMode: 'environment' },
                    { fps: 10, qrbox: { width: 220, height: 220 } },
                    (decodedText) => onQrCodeDecoded(decodedText),
                    () => {}
                );
            } catch (err) {
                qrScannerActive = false;
                if (statusEl) {
                    statusEl.textContent = @js(__('Impossible d\'accéder à la caméra. Autorisez l\'accès caméra ou saisissez le code à 6 chiffres ci-dessus.'));
                }
            }
        }
    </script>
</body>
</html>
