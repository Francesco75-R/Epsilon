(function (global) {
    'use strict';

    const DEFAULT_I18N = {
        preTitle: 'Scanner le QR Code du client',
        preDesc: 'TogoTroc a besoin de la caméra pour scanner le QR Code du client et confirmer la remise du colis.',
        allowBtn: 'Autoriser la caméra',
        closeBtn: 'Fermer',
        manualBtn: 'Saisir les 6 chiffres à la place',
        torchOn: 'Allumer la torche',
        torchOff: 'Éteindre la torche',
        scanningHint: 'Placez le QR Code du client dans le cadre ci-dessus.',
        invalidQr: 'QR Code non reconnu : seul un code à 6 chiffres TogoTroc est accepté.',
        detectedTitle: 'QR Code scanné ✅',
        confirmBtn: 'Valider',
        cancelBtn: 'Annuler',
        httpsRequired: 'La caméra nécessite une connexion HTTPS. Ouvrez ce lien en HTTPS ou saisissez manuellement les 6 chiffres.',
        deniedTitle: 'Accès à la caméra refusé',
        deniedDesc: 'Vous avez bloqué la caméra pour ce site. Cliquez sur l’icône de cadenas/réglages dans la barre d’adresse de votre navigateur → Autorisations → Caméra → Autoriser, puis réessayez.',
        noCameraTitle: 'Aucune caméra détectée',
        noCameraDesc: 'Aucune caméra utilisable n’a été détectée sur cet appareil. Utilisez la saisie manuelle à 6 chiffres.',
        inUseTitle: 'Caméra indisponible',
        inUseDesc: 'La caméra est actuellement utilisée par une autre application ou bloquée par le système.',
        retryBtn: 'Réessayer'
    };

    let activeStream = null;
    let scanTimer = null;
    let activeOptions = null;
    let torchEnabled = false;
    let barcodeDetector = null;
    let offscreenCanvas = null;
    let offscreenCtx = null;

    function t(key) {
        const custom = (activeOptions && activeOptions.i18n) || (global.EPSILON_SCANNER_I18N || {});
        return custom[key] || DEFAULT_I18N[key] || '';
    }

    function stopTracks() {
        if (scanTimer) {
            clearInterval(scanTimer);
            scanTimer = null;
        }
        torchEnabled = false;
        const video = document.getElementById('eps-scanner-video');
        if (video) {
            try { video.pause(); } catch (e) {}
            video.srcObject = null;
        }
        if (activeStream) {
            try {
                activeStream.getTracks().forEach((track) => {
                    try { track.stop(); } catch (e) {}
                });
            } catch (e) {}
            activeStream = null;
        }
    }

    function ensureModal() {
        let modal = document.getElementById('eps-qr-scanner-modal');
        if (modal) return modal;

        modal = document.createElement('div');
        modal.id = 'eps-qr-scanner-modal';
        modal.setAttribute('role', 'dialog');
        modal.setAttribute('aria-modal', 'true');
        modal.setAttribute('aria-labelledby', 'eps-scanner-heading');
        modal.className = 'hidden fixed inset-0 z-[9999] bg-slate-950/90 backdrop-blur-md flex items-center justify-center p-3 sm:p-5';
        modal.innerHTML = `
            <div class="w-full max-w-md rounded-3xl border border-white/15 bg-slate-900/95 text-white shadow-2xl overflow-hidden flex flex-col max-h-[94vh]">
                <div class="flex items-center justify-between gap-3 px-4 py-3.5 border-b border-white/10">
                    <div class="flex items-center gap-2 min-w-0">
                        <span class="material-symbols-outlined text-emerald-400 text-[22px]">qr_code_scanner</span>
                        <h2 id="eps-scanner-heading" class="text-sm font-extrabold truncate"></h2>
                    </div>
                    <button type="button" id="eps-scanner-close-btn"
                            class="min-w-[44px] min-h-[44px] px-3 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-bold inline-flex items-center justify-center gap-1 cursor-pointer transition">
                        <span class="material-symbols-outlined text-[18px]">close</span>
                        <span id="eps-scanner-close-label"></span>
                    </button>
                </div>

                <div class="p-4 sm:p-5 space-y-4 overflow-y-auto">
                    <div id="eps-scanner-pre-screen" class="space-y-4 text-center py-2">
                        <div class="w-16 h-16 mx-auto rounded-2xl bg-emerald-500/20 border border-emerald-400/30 text-emerald-300 flex items-center justify-center">
                            <span class="material-symbols-outlined text-[34px]">photo_camera</span>
                        </div>
                        <p id="eps-scanner-pre-desc" class="text-xs sm:text-sm text-slate-200 leading-relaxed"></p>
                        <button type="button" id="eps-scanner-allow-btn"
                                class="w-full min-h-[48px] py-3 px-4 rounded-xl bg-[#047857] hover:bg-[#065f46] text-white font-extrabold text-sm shadow-lg inline-flex items-center justify-center gap-2 cursor-pointer transition">
                            <span class="material-symbols-outlined text-[20px]">videocam</span>
                            <span id="eps-scanner-allow-label"></span>
                        </button>
                    </div>

                    <div id="eps-scanner-live-screen" class="hidden space-y-3">
                        <div class="relative rounded-2xl overflow-hidden bg-black aspect-[4/3] border border-white/15">
                            <video id="eps-scanner-video" playsinline muted autoplay class="w-full h-full object-cover"></video>
                            <div class="pointer-events-none absolute inset-0 flex items-center justify-center">
                                <div class="w-48 h-48 sm:w-52 sm:h-52 rounded-2xl border-2 border-emerald-400 shadow-[0_0_0_9999px_rgba(2,6,23,0.45)] relative">
                                    <div class="absolute inset-x-3 top-1/2 h-0.5 bg-emerald-400/70"></div>
                                </div>
                            </div>
                        </div>

                        <div class="flex items-center justify-between gap-2">
                            <p id="eps-scanner-live-status" class="text-xs text-slate-200 flex-1"></p>
                            <button type="button" id="eps-scanner-torch-btn"
                                    class="hidden min-h-[44px] px-3 rounded-xl bg-white/10 hover:bg-white/20 text-xs font-bold inline-flex items-center gap-1.5 cursor-pointer flex-shrink-0">
                                <span class="material-symbols-outlined text-[18px]">flashlight_on</span>
                                <span id="eps-scanner-torch-label"></span>
                            </button>
                        </div>

                        <div id="eps-scanner-invalid-warn" class="hidden p-2.5 rounded-xl bg-amber-500/20 border border-amber-400/40 text-amber-200 text-xs font-semibold"></div>
                    </div>

                    <div id="eps-scanner-error-screen" class="hidden space-y-3 p-4 rounded-2xl bg-rose-500/15 border border-rose-400/35">
                        <div class="flex items-start gap-2.5">
                            <span class="material-symbols-outlined text-rose-300 text-[22px] mt-0.5">videocam_off</span>
                            <div class="space-y-1">
                                <h3 id="eps-scanner-error-title" class="text-sm font-extrabold text-rose-200"></h3>
                                <p id="eps-scanner-error-desc" class="text-xs text-slate-200 leading-relaxed"></p>
                            </div>
                        </div>
                        <div class="flex flex-wrap gap-2 pt-1">
                            <button type="button" id="eps-scanner-retry-btn"
                                    class="min-h-[44px] px-3.5 rounded-xl bg-white/15 hover:bg-white/25 text-white text-xs font-bold cursor-pointer">
                            </button>
                            <button type="button" id="eps-scanner-manual-btn"
                                    class="min-h-[44px] px-3.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold cursor-pointer">
                            </button>
                        </div>
                    </div>

                    <div id="eps-scanner-confirm-screen" class="hidden space-y-4 text-center py-2">
                        <div class="w-16 h-16 mx-auto rounded-full bg-emerald-500/25 text-emerald-300 flex items-center justify-center">
                            <span class="material-symbols-outlined text-[36px]">check_circle</span>
                        </div>
                        <div class="space-y-1">
                            <h3 id="eps-scanner-confirm-title" class="text-lg font-extrabold text-emerald-300"></h3>
                            <p id="eps-scanner-confirm-desc" class="text-xs sm:text-sm text-slate-200"></p>
                        </div>
                        <div class="flex flex-col sm:flex-row gap-2.5">
                            <button type="button" id="eps-scanner-confirm-cancel"
                                    class="flex-1 min-h-[48px] px-4 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-bold cursor-pointer">
                            </button>
                            <button type="button" id="eps-scanner-confirm-submit"
                                    class="flex-1 min-h-[48px] px-4 rounded-xl bg-[#047857] hover:bg-[#065f46] text-white text-sm font-extrabold cursor-pointer shadow-lg">
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        `;

        document.body.appendChild(modal);

        document.getElementById('eps-scanner-close-btn').addEventListener('click', closeModal);
        document.getElementById('eps-scanner-allow-btn').addEventListener('click', startCamera);
        document.getElementById('eps-scanner-retry-btn').addEventListener('click', startCamera);
        document.getElementById('eps-scanner-manual-btn').addEventListener('click', () => {
            const onFallback = activeOptions && activeOptions.onManualFallback;
            closeModal();
            if (typeof onFallback === 'function') onFallback();
        });
        document.getElementById('eps-scanner-torch-btn').addEventListener('click', toggleTorch);
        document.getElementById('eps-scanner-confirm-cancel').addEventListener('click', closeModal);
        document.getElementById('eps-scanner-confirm-submit').addEventListener('click', () => {
            const onConfirm = activeOptions && activeOptions.onConfirmSubmit;
            closeModal();
            if (typeof onConfirm === 'function') onConfirm();
        });

        modal.addEventListener('click', (e) => {
            if (e.target === modal) closeModal();
        });

        return modal;
    }

    function showSection(sectionId) {
        ['eps-scanner-pre-screen', 'eps-scanner-live-screen', 'eps-scanner-error-screen', 'eps-scanner-confirm-screen'].forEach((id) => {
            const el = document.getElementById(id);
            if (el) el.classList.toggle('hidden', id !== sectionId);
        });
    }

    function showError(title, desc, allowRetry) {
        stopTracks();
        document.getElementById('eps-scanner-error-title').textContent = title;
        document.getElementById('eps-scanner-error-desc').textContent = desc;
        const retryBtn = document.getElementById('eps-scanner-retry-btn');
        retryBtn.textContent = t('retryBtn');
        retryBtn.classList.toggle('hidden', !allowRetry);
        document.getElementById('eps-scanner-manual-btn').textContent = t('manualBtn');
        showSection('eps-scanner-error-screen');
    }

    async function toggleTorch() {
        if (!activeStream) return;
        const track = activeStream.getVideoTracks()[0];
        if (!track || typeof track.applyConstraints !== 'function') return;
        try {
            torchEnabled = !torchEnabled;
            await track.applyConstraints({ advanced: [{ torch: torchEnabled }] });
            document.getElementById('eps-scanner-torch-label').textContent = torchEnabled ? t('torchOff') : t('torchOn');
        } catch (e) {
            torchEnabled = false;
        }
    }

    function setupTorchButton() {
        const btn = document.getElementById('eps-scanner-torch-btn');
        const label = document.getElementById('eps-scanner-torch-label');
        if (!btn || !activeStream) return;
        const track = activeStream.getVideoTracks()[0];
        let canTorch = false;
        try {
            const caps = track && typeof track.getCapabilities === 'function' ? track.getCapabilities() : null;
            canTorch = Boolean(caps && caps.torch);
        } catch (e) {}
        torchEnabled = false;
        if (label) label.textContent = t('torchOn');
        btn.classList.toggle('hidden', !canTorch);
    }

    async function decodeFrame(video) {
        if (!video || video.readyState < 2 || !video.videoWidth || !video.videoHeight) return null;

        if (barcodeDetector) {
            try {
                const codes = await barcodeDetector.detect(video);
                if (codes && codes.length > 0 && codes[0].rawValue) {
                    return String(codes[0].rawValue);
                }
            } catch (e) {}
        }

        if (typeof global.jsQR === 'function') {
            try {
                if (!offscreenCanvas) {
                    offscreenCanvas = document.createElement('canvas');
                    offscreenCtx = offscreenCanvas.getContext('2d', { willReadFrequently: true });
                }
                const maxW = 480;
                const scale = video.videoWidth > maxW ? (maxW / video.videoWidth) : 1;
                const w = Math.max(1, Math.round(video.videoWidth * scale));
                const h = Math.max(1, Math.round(video.videoHeight * scale));
                if (offscreenCanvas.width !== w) offscreenCanvas.width = w;
                if (offscreenCanvas.height !== h) offscreenCanvas.height = h;
                offscreenCtx.drawImage(video, 0, 0, w, h);
                const img = offscreenCtx.getImageData(0, 0, w, h);
                const result = global.jsQR(img.data, w, h, { inversionAttempts: 'dontInvert' });
                if (result && result.data) {
                    return String(result.data);
                }
            } catch (e) {}
        }

        return null;
    }

    function handleDecodedRaw(raw) {
        if (!raw) return;
        const cleaned = String(raw).trim();
        if (!/^\d{6}$/.test(cleaned)) {
            const warn = document.getElementById('eps-scanner-invalid-warn');
            if (warn) {
                warn.textContent = t('invalidQr');
                warn.classList.remove('hidden');
            }
            return;
        }

        stopTracks();

        const mode = (activeOptions && activeOptions.mode) || 'confirm';
        if (typeof activeOptions.onCode === 'function') {
            activeOptions.onCode(cleaned);
        }
        document.querySelectorAll('.otp-digit').forEach(function (caseEl, index) {
            if (!caseEl.value && cleaned[index]) {
                caseEl.value = cleaned[index];
            }
            caseEl.dispatchEvent(new Event('input', { bubbles: true }));
        });
        document.dispatchEvent(new CustomEvent('epsilon:code-scanne'));

        if (mode === 'confirm') {
            document.getElementById('eps-scanner-confirm-title').textContent = t('detectedTitle');
            document.getElementById('eps-scanner-confirm-desc').textContent = (activeOptions && activeOptions.confirmText) || '';
            document.getElementById('eps-scanner-confirm-cancel').textContent = t('cancelBtn');
            document.getElementById('eps-scanner-confirm-submit').textContent = t('confirmBtn');
            showSection('eps-scanner-confirm-screen');
        } else {
            closeModal();
        }
    }

    async function startCamera() {
        const isLocalBypass = location.hostname === 'localhost' || location.hostname === '127.0.0.1';
        if (!global.isSecureContext && !isLocalBypass) {
            showError(t('inUseTitle'), t('httpsRequired'), false);
            return;
        }

        if (!navigator.mediaDevices || typeof navigator.mediaDevices.getUserMedia !== 'function') {
            showError(t('noCameraTitle'), t('httpsRequired'), false);
            return;
        }

        stopTracks();

        try {
            activeStream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: { ideal: 'environment' } },
                audio: false
            });
        } catch (err) {
            const name = (err && err.name) || '';
            if (name === 'NotAllowedError' || name === 'PermissionDeniedError' || name === 'SecurityError') {
                showError(t('deniedTitle'), t('deniedDesc'), true);
            } else if (name === 'NotFoundError' || name === 'DevicesNotFoundError' || name === 'OverconstrainedError') {
                showError(t('noCameraTitle'), t('noCameraDesc'), true);
            } else {
                showError(t('inUseTitle'), t('inUseDesc'), true);
            }
            return;
        }

        const modal = document.getElementById('eps-qr-scanner-modal');
        if (!modal || modal.classList.contains('hidden')) {
            stopTracks();
            return;
        }

        const video = document.getElementById('eps-scanner-video');
        video.srcObject = activeStream;
        try { await video.play(); } catch (e) {}

        document.getElementById('eps-scanner-live-status').textContent = t('scanningHint');
        document.getElementById('eps-scanner-invalid-warn').classList.add('hidden');
        setupTorchButton();
        showSection('eps-scanner-live-screen');

        if (!barcodeDetector && 'BarcodeDetector' in global) {
            try {
                barcodeDetector = new global.BarcodeDetector({ formats: ['qr_code'] });
            } catch (e) {
                barcodeDetector = null;
            }
        }

        let busy = false;
        scanTimer = setInterval(async () => {
            if (busy || !activeStream) return;
            busy = true;
            try {
                const raw = await decodeFrame(video);
                if (raw) handleDecodedRaw(raw);
            } finally {
                busy = false;
            }
        }, 160);
    }

    function open(options) {
        activeOptions = options || {};
        const modal = ensureModal();

        document.getElementById('eps-scanner-heading').textContent = t('preTitle');
        document.getElementById('eps-scanner-close-label').textContent = t('closeBtn');
        document.getElementById('eps-scanner-pre-desc').textContent = t('preDesc');
        document.getElementById('eps-scanner-allow-label').textContent = t('allowBtn');

        showSection('eps-scanner-pre-screen');
        modal.classList.remove('hidden');
        document.getElementById('eps-scanner-allow-btn')?.focus();
    }

    function closeModal() {
        stopTracks();
        const modal = document.getElementById('eps-qr-scanner-modal');
        if (modal) modal.classList.add('hidden');
        activeOptions = null;
    }

    document.addEventListener('visibilitychange', () => {
        if (document.hidden) stopTracks();
    });
    global.addEventListener('pagehide', stopTracks);
    global.addEventListener('beforeunload', stopTracks);
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            const modal = document.getElementById('eps-qr-scanner-modal');
            if (modal && !modal.classList.contains('hidden')) closeModal();
        }
    });

    global.EpsilonScanner = {
        open: open,
        close: closeModal,
        stop: stopTracks,
        testDecodeRaw: handleDecodedRaw
    };
})(window);
