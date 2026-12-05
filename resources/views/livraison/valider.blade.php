<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark min-h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('Validation Livreur | Epsilon Marketplace') }}</title>
    <script>
        (function () {
            try {
                var saved = localStorage.getItem('epsilon_client_theme');
                if (saved === 'light') {
                    document.documentElement.classList.remove('dark');
                    document.documentElement.classList.add('light');
                }
            } catch (e) {}
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>tailwind.config = { darkMode: 'class' };</script>
    <style>
        :root {
            --bg-canvas: linear-gradient(135deg, #061124 0%, #0A1128 52%, #0F2952 100%);
            --panel-bg: rgba(10, 25, 50, 0.86);
            --panel-border: rgba(255, 255, 255, 0.16);
            --text-main: #ffffff;
            --text-sub: #cbd5e1;
            --input-bg: rgba(6, 17, 36, 0.72);
        }
        html.light {
            --bg-canvas: linear-gradient(135deg, #eff4fb 0%, #e4edf8 52%, #e8f7f0 100%);
            --panel-bg: rgba(255, 255, 255, 0.94);
            --panel-border: rgba(10, 17, 40, 0.12);
            --text-main: #0A1128;
            --text-sub: #334155;
            --input-bg: #ffffff;
        }
        body { font-family: 'Plus Jakarta Sans', sans-serif; background: var(--bg-canvas); color: var(--text-main); min-height: 100vh; }
        .glass-panel { background: var(--panel-bg); border: 1px solid var(--panel-border); backdrop-filter: blur(18px); }
        .otp-digit { background: var(--input-bg); border: 2px solid var(--panel-border); color: var(--text-main); }
        .otp-digit:focus { border-color: #10B981; outline: none; box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.25); }
        ::view-transition-old(root), ::view-transition-new(root) { animation: none; mix-blend-mode: normal; }
        ::view-transition-new(root) { z-index: 9999; }
        [data-valider]:disabled,
        [data-valider][aria-disabled="true"] {
          filter: grayscale(1);
          opacity: .5;
          cursor: not-allowed;
          box-shadow: none;
        }
    </style>
</head>
<body class="p-4 sm:p-6 flex items-center justify-center">
    <div class="w-full max-w-lg space-y-5">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-2.5">
                <div class="w-10 h-10 rounded-xl bg-[#047857] text-white flex items-center justify-center shadow-lg">
                    <span class="material-symbols-outlined text-[22px]">verified_user</span>
                </div>
                <div>
                    <div class="text-base font-extrabold tracking-tight">Epsilon Livraison</div>
                    <div class="text-[11px] font-semibold" style="color: var(--text-sub);">{{ __('Validation sécurisée sous séquestre') }}</div>
                </div>
            </div>
            <button type="button" onclick="toggleCourierTheme(event)"
                    class="w-11 h-11 rounded-xl glass-panel flex items-center justify-center cursor-pointer"
                    aria-label="{{ __('Changer le thème') }}">
                <span class="material-symbols-outlined text-[20px]">contrast</span>
            </button>
        </div>

        @if(session('error'))
        <div class="glass-panel rounded-2xl p-4 border-l-4 border-rose-500 flex items-start gap-3">
            <span class="material-symbols-outlined text-rose-500 text-[22px] mt-0.5">error</span>
            <p class="text-xs sm:text-sm font-bold text-rose-600 dark:text-rose-300">{{ session('error') }}</p>
        </div>
        @endif
        @if($errors->any())
        <div class="glass-panel rounded-2xl p-4 border-l-4 border-rose-500 flex items-start gap-3" role="alert">
            <span class="material-symbols-outlined text-rose-500 text-[22px] mt-0.5">error</span>
            <p class="text-xs sm:text-sm font-bold text-rose-600 dark:text-rose-300">{{ $errors->first('code') }}</p>
        </div>
        @endif

        @if($justConfirmed)
        <div class="glass-panel rounded-3xl p-7 text-center space-y-4 shadow-2xl border-emerald-500/40" id="courier-confirmed-card">
            <div class="w-16 h-16 rounded-full bg-emerald-500/20 text-emerald-500 flex items-center justify-center mx-auto">
                <span class="material-symbols-outlined text-[38px]">check_circle</span>
            </div>
            <h1 class="text-2xl font-extrabold text-emerald-700 dark:text-emerald-300">{{ __('Livraison confirmée ✅') }}</h1>
            <p class="text-sm leading-relaxed" style="color: var(--text-sub);">
                {{ __('Remise à : :buyer • :ref', [
                    'buyer' => $justConfirmed['buyer_masked'] ?? __('Client'),
                    'ref' => $justConfirmed['reference'] ?? '-',
                ]) }}
            </p>
            <div class="p-4 rounded-2xl bg-emerald-500/15 border border-emerald-500/30">
                <div class="text-xs font-bold uppercase text-emerald-800 dark:text-emerald-300">{{ __('Montant libéré au vendeur') }}</div>
                <div class="text-2xl font-black text-emerald-800 dark:text-emerald-300 mt-1">
                    {{ number_format((int) ($justConfirmed['montant_vendeur'] ?? 0), 0, ',', ' ') }} FCFA
                </div>
            </div>
            <p class="text-xs" style="color: var(--text-sub);">
                {{ __('Ce lien de validation est désormais verrouillé et invalidé par sécurité.') }}
            </p>
        </div>
        @elseif(!$sousCommande)
        <div class="glass-panel rounded-3xl p-7 text-center space-y-3 shadow-2xl" id="courier-invalid-card">
            <div class="w-14 h-14 rounded-full bg-amber-500/15 text-amber-500 flex items-center justify-center mx-auto">
                <span class="material-symbols-outlined text-[32px]">link_off</span>
            </div>
            <h1 class="text-xl font-extrabold">{{ __('Lien de livraison expiré ou invalide') }}</h1>
            <p class="text-xs sm:text-sm leading-relaxed" style="color: var(--text-sub);">
                {{ __('Ce lien a déjà été utilisé, régénéré ou n\'est plus actif.') }}
            </p>
        </div>
        @else
        <div class="glass-panel rounded-3xl p-6 shadow-2xl space-y-5">
            <!-- En-tête : Remise à : Prénom N., référence et articles -->
            <div class="pb-4 border-b space-y-3" style="border-color: var(--panel-border);">
                <div class="flex items-center justify-between gap-2 flex-wrap">
                    <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-500/15 text-emerald-800 dark:text-emerald-300 border border-emerald-500/30">
                        {{ __('Remise à :') }} {{ $sousCommande->maskedBuyerName() }}
                    </span>
                    <span class="text-xs font-mono font-bold" style="color: var(--text-sub);">{{ $sousCommande->commande?->reference }}</span>
                </div>

                <h1 class="text-xl font-extrabold">{{ __('Scanner ou saisir le code client') }}</h1>

                <div class="rounded-2xl p-3.5 border space-y-2 text-xs" style="border-color: var(--panel-border);">
                    <div class="font-bold uppercase tracking-wider text-[10px]" style="color: var(--text-sub);">
                        {{ __('Articles à remettre') }}
                    </div>
                    <ul class="space-y-1">
                        @foreach($sousCommande->items as $item)
                            <li class="flex items-center justify-between gap-2">
                                <span class="font-medium">{{ $item->annonce?->titre ?? __('Article') }}</span>
                                <span class="font-extrabold">x{{ $item->quantite }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <div class="pt-2 border-t flex items-center justify-between font-bold" style="border-color: var(--panel-border);">
                        <span style="color: var(--text-sub);">{{ __('Montant sous séquestre') }}</span>
                        <span class="text-emerald-700 dark:text-emerald-300 font-extrabold">{{ number_format((int) $sousCommande->montant, 0, ',', ' ') }} FCFA</span>
                    </div>
                </div>
            </div>

            @if(!in_array($sousCommande->statut, ['en_preparation', 'en_livraison'], true))
                <div class="p-4 rounded-2xl bg-amber-500/15 border border-amber-500/30 text-xs font-bold text-amber-800 dark:text-amber-200">
                    {{ __('Cette livraison ne peut plus être validée.') }}
                </div>
            @else
                <div class="space-y-2.5">
                    <button type="button" id="btn-start-qr" onclick="openCourierScanner()"
                            class="w-full py-3 px-4 rounded-xl bg-sky-700 hover:bg-sky-800 text-white font-bold text-sm flex items-center justify-center gap-2 cursor-pointer transition shadow min-h-[48px]">
                        <span class="material-symbols-outlined text-[20px]">qr_code_scanner</span>
                        <span>{{ __('Scanner le QR Code du client') }}</span>
                    </button>
                    <div id="qr-scan-ready-banner" class="hidden p-3 rounded-xl bg-emerald-500/15 border border-emerald-500/35 text-xs font-bold text-emerald-700 dark:text-emerald-300 text-center">
                        {{ __('QR Code détecté ✅ Vérifiez puis cliquez sur « Valider la livraison et libérer les fonds ».') }}
                    </div>
                </div>

                <form action="{{ route('livraison.validate', $deliveryToken) }}" method="POST" id="form-validate-delivery" class="space-y-4">
                    @csrf
                    <div class="space-y-2 text-center">
                        <label for="otp-0" class="block text-xs font-bold uppercase tracking-wider" style="color: var(--text-sub);">
                            {{ __('Ou saisir les 6 chiffres donnés par le client') }}
                        </label>
                        <div class="flex items-center justify-center gap-2 sm:gap-2.5" id="otp-boxes-container">
                            @for($i = 0; $i < 6; $i++)
                                <input type="text" inputmode="numeric" pattern="[0-9]*" maxlength="1"
                                       id="otp-{{ $i }}" data-otp-index="{{ $i }}"
                                       autocomplete="{{ $i === 0 ? 'one-time-code' : 'off' }}"
                                       aria-label="{{ __('Chiffre :n du code', ['n' => $i + 1]) }}"
                                       class="otp-digit w-11 h-14 sm:w-12 sm:h-16 rounded-xl text-center text-2xl font-black font-mono transition" />
                            @endfor
                        </div>
                        <input type="hidden" name="code" id="hidden-delivery-code" value="">
                        <p class="text-[11px]" style="color: var(--text-sub);">
                            {{ __('Tentatives restantes avant litige automatique : :rem / 5', ['rem' => max(0, 5 - (int) $sousCommande->tentatives_code)]) }}
                        </p>
                    </div>

                    <button type="submit" id="btn-submit-delivery-code" data-valider disabled aria-disabled="true"
                            class="w-full py-3.5 px-4 rounded-xl bg-[#047857] hover:bg-[#065f46] text-white font-extrabold text-sm shadow-lg flex items-center justify-center gap-2 cursor-pointer transition min-h-[48px]">
                        <span class="material-symbols-outlined text-[20px]">check_circle</span>
                        <span>{{ __('Valider la livraison et libérer les fonds') }}</span>
                    </button>
                    <p data-valider-aide class="text-[11px]" style="color: var(--text-sub);">{{ __('Entrez les 6 chiffres ou scannez le QR Code pour activer la validation.') }}</p>
                </form>
            @endif
        </div>
        @endif
    </div>

    <script>
        window.EPSILON_SCANNER_I18N = {
            preTitle: @js(__('Scanner le QR Code du client')),
            preDesc: @js(__('Epsilon a besoin de la caméra pour scanner le QR Code du client et confirmer la remise du colis.')),
            allowBtn: @js(__('Autoriser la caméra')),
            closeBtn: @js(__('Fermer')),
            manualBtn: @js(__('Saisir les 6 chiffres à la place')),
            torchOn: @js(__('Allumer la torche')),
            torchOff: @js(__('Éteindre la torche')),
            scanningHint: @js(__('Placez le QR Code du client dans le cadre ci-dessus.')),
            invalidQr: @js(__('QR Code non reconnu : seul un code à 6 chiffres Epsilon est accepté.')),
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
    <script src="{{ asset('js/qr-decoder.js') }}?v={{ @filemtime(public_path('js/qr-decoder.js')) }}" defer></script>
    <script src="{{ asset('js/scanner.js') }}?v={{ @filemtime(public_path('js/scanner.js')) }}" defer></script>
    <script>
        function toggleCourierTheme(event) {
            const apply = () => {
                const isLight = document.documentElement.classList.contains('light');
                document.documentElement.classList.toggle('light', !isLight);
                document.documentElement.classList.toggle('dark', isLight);
                try { localStorage.setItem('epsilon_client_theme', isLight ? 'dark' : 'light'); } catch (e) {}
            };
            if (!document.startViewTransition || window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                return apply();
            }
            const t = document.startViewTransition(apply);
            t.ready.then(() => {
                const x = event.clientX || window.innerWidth / 2;
                const y = event.clientY || 30;
                const maxR = Math.hypot(Math.max(x, window.innerWidth - x), Math.max(y, window.innerHeight - y));
                document.documentElement.animate(
                    { clipPath: [`circle(0px at ${x}px ${y}px)`, `circle(${maxR}px at ${x}px ${y}px)`] },
                    { duration: 2800, easing: 'ease-in-out', pseudoElement: '::view-transition-new(root)' }
                );
            });
        }

        const otpInputs = Array.from(document.querySelectorAll('.otp-digit'));
        const hiddenCode = document.getElementById('hidden-delivery-code');

        function syncHiddenCode() {
            if (hiddenCode) {
                hiddenCode.value = otpInputs.map(el => el.value.replace(/\D/g, '').slice(0, 1)).join('');
            }
        }

        otpInputs.forEach((input, idx) => {
            input.addEventListener('input', (e) => {
                const digits = e.target.value.replace(/\D/g, '');
                if (digits.length > 1) {
                    digits.slice(0, 6).split('').forEach((d, k) => {
                        if (otpInputs[k]) otpInputs[k].value = d;
                    });

                    (function () {
                      var form = document.querySelector('#form-validate-delivery');
                      if (!form) return;
                      var cases = Array.prototype.slice.call(form.querySelectorAll('.otp-digit'));
                      var bouton = form.querySelector('[data-valider]');
                      var aide = form.querySelector('[data-valider-aide]');
                      if (!bouton || !cases.length) return;
                      var verrou = false;

                      function code() {
                        return cases.map(function (c) { return (c.value || '').replace(/\D/g, ''); }).join('');
                      }
                      function maj() {
                        var ok = /^\d{6}$/.test(code()) && !verrou;
                        bouton.disabled = !ok;
                        bouton.setAttribute('aria-disabled', ok ? 'false' : 'true');
                        if (aide) aide.hidden = ok;
                      }

                      cases.forEach(function (c) {
                        ['input', 'change', 'keyup', 'paste'].forEach(function (ev) { c.addEventListener(ev, function () { setTimeout(maj, 0); }); });
                      });
                      document.addEventListener('epsilon:code-scanne', maj);

                      form.addEventListener('submit', function (e) {
                        if (!/^\d{6}$/.test(code()) || verrou) {
                          e.preventDefault();
                          var vide = cases.filter(function (c) { return !c.value; })[0];
                          (vide || cases[0]).focus();
                          return;
                        }
                        verrou = true;
                        bouton.disabled = true;
                        bouton.setAttribute('aria-busy', 'true');
                        setTimeout(function () { verrou = false; bouton.removeAttribute('aria-busy'); maj(); }, 8000);
                      });

                      window.addEventListener('pageshow', function () { verrou = false; bouton.removeAttribute('aria-busy'); maj(); });
                      maj();
                    })();
                    syncHiddenCode();
                    otpInputs[Math.min(5, digits.length - 1)]?.focus();
                    return;
                }
                e.target.value = digits;
                syncHiddenCode();
                if (digits && idx < 5) otpInputs[idx + 1]?.focus();
            });

            input.addEventListener('keydown', (e) => {
                if (e.key === 'Backspace' && !input.value && idx > 0) {
                    otpInputs[idx - 1]?.focus();
                }
            });
        });

        function openCourierScanner() {
            if (!window.EpsilonScanner) return;
            window.EpsilonScanner.open({
                mode: 'otp',
                onCode: function (code) {
                    code.split('').forEach((d, k) => {
                        if (otpInputs[k]) otpInputs[k].value = d;
                    });
                    syncHiddenCode();
                    const banner = document.getElementById('qr-scan-ready-banner');
                    if (banner) banner.classList.remove('hidden');
                    setTimeout(() => {
                        document.getElementById('btn-submit-delivery-code')?.focus();
                    }, 80);
                },
                onManualFallback: function () {
                    otpInputs[0]?.focus();
                }
            });
        }
    </script>
</body>
</html>
