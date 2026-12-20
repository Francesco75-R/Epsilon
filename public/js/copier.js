/**
 * Utilitaire unique de copie de lien TogoTroc.
 * Priorité : Clipboard API (contexte sécurisé) -> textarea execCommand -> modale manuelle sélectionnée.
 */
(function (global) {
    'use strict';

    function notifyCopy(ok, message) {
        if (typeof global.showToast === 'function') {
            global.showToast(ok ? 'success' : 'error', ok ? 'TogoTroc' : 'Copie', message);
            return;
        }
        var existing = document.getElementById('epsilon-copy-toast');
        if (existing) existing.remove();

        var toast = document.createElement('div');
        toast.id = 'epsilon-copy-toast';
        toast.setAttribute('role', 'status');
        toast.style.cssText = 'position:fixed;top:20px;right:20px;z-index:99999;padding:12px 18px;border-radius:14px;font-weight:700;font-size:13px;color:#fff;box-shadow:0 12px 28px rgba(0,0,0,.3);background:' + (ok ? '#047857' : '#be123c');
        toast.textContent = message;
        document.body.appendChild(toast);
        setTimeout(function () {
            if (toast.parentNode) toast.parentNode.removeChild(toast);
        }, 3200);
    }

    function openManualCopyModal(texte, title) {
        var old = document.getElementById('epsilon-manual-copy-modal');
        if (old) old.remove();

        var overlay = document.createElement('div');
        overlay.id = 'epsilon-manual-copy-modal';
        overlay.style.cssText = 'position:fixed;inset:0;z-index:99998;background:rgba(6,17,36,.75);display:flex;align-items:center;justify-content:center;padding:16px;';

        var box = document.createElement('div');
        box.style.cssText = 'width:100%;max-width:440px;background:#0A1128;color:#fff;border:1px solid rgba(255,255,255,.2);border-radius:20px;padding:20px;box-shadow:0 24px 60px rgba(0,0,0,.5);font-family:inherit;';

        var heading = document.createElement('div');
        heading.style.cssText = 'font-weight:800;font-size:15px;margin-bottom:8px;';
        heading.textContent = title || 'Copier manuellement ce lien';

        var input = document.createElement('input');
        input.type = 'text';
        input.readOnly = true;
        input.value = texte;
        input.style.cssText = 'width:100%;padding:10px 12px;border-radius:10px;border:1px solid rgba(255,255,255,.25);background:rgba(255,255,255,.08);color:#fff;font-size:12px;font-family:monospace;box-sizing:border-box;margin-bottom:14px;';

        var btnClose = document.createElement('button');
        btnClose.type = 'button';
        btnClose.textContent = 'Fermer';
        btnClose.style.cssText = 'padding:10px 16px;border-radius:10px;background:#047857;color:#fff;font-weight:700;font-size:12px;border:none;cursor:pointer;min-height:44px;';
        btnClose.onclick = function () {
            overlay.remove();
        };

        overlay.onclick = function (e) {
            if (e.target === overlay) overlay.remove();
        };

        box.appendChild(heading);
        box.appendChild(input);
        box.appendChild(btnClose);
        overlay.appendChild(box);
        document.body.appendChild(overlay);

        input.focus();
        input.select();
    }

    function execCommandCopy(texte) {
        var ta = null;
        try {
            ta = document.createElement('textarea');
            ta.value = texte;
            ta.setAttribute('readonly', '');
            ta.style.cssText = 'position:fixed;left:-9999px;top:0;opacity:0;';
            document.body.appendChild(ta);
            ta.focus();
            ta.select();
            ta.setSelectionRange(0, texte.length);
            var ok = document.execCommand('copy');
            document.body.removeChild(ta);
            return !!ok;
        } catch (err) {
            if (ta && ta.parentNode) ta.parentNode.removeChild(ta);
            return false;
        }
    }

    async function copier(texte, opts) {
        opts = opts || {};
        var successMsg = opts.successMessage || 'Lien copié ✅';
        var failMsg = opts.errorMessage || 'Copie automatique impossible. Copiez le lien manuellement.';
        var value = String(texte || '').trim();

        if (!value) {
            notifyCopy(false, failMsg);
            return false;
        }

        // 1. Contexte sécurisé + Clipboard API
        if (global.isSecureContext && global.navigator && global.navigator.clipboard && typeof global.navigator.clipboard.writeText === 'function') {
            try {
                await global.navigator.clipboard.writeText(value);
                notifyCopy(true, successMsg);
                return true;
            } catch (e) {
                // Repli textarea si permission refusée
            }
        }

        // 2. Repli textarea + execCommand
        if (execCommandCopy(value)) {
            notifyCopy(true, successMsg);
            return true;
        }

        // 3. Repli ultime : modale avec champ pré-sélectionné
        openManualCopyModal(value, opts.modalTitle || failMsg);
        notifyCopy(false, failMsg);
        return false;
    }

    async function copierDepuisBouton(btn) {
        if (!btn) return false;
        var lien = btn.getAttribute('data-lien') || '';
        var successMsg = btn.getAttribute('data-copied-label') || 'Lien copié ✅';
        var ok = await copier(lien, { successMessage: successMsg });
        if (ok) {
            var orig = btn.innerHTML;
            btn.innerHTML = '<span class="material-symbols-outlined text-[17px]">check</span><span>' + successMsg + '</span>';
            setTimeout(function () {
                btn.innerHTML = orig;
            }, 2200);
        }
        return ok;
    }

    async function partagerDepuisBouton(btn) {
        if (!btn) return;
        var lien = btn.getAttribute('data-lien') || '';
        var titre = btn.getAttribute('data-titre') || 'TogoTroc Livraison';
        var texte = btn.getAttribute('data-texte') || '';
        if (global.navigator && typeof global.navigator.share === 'function') {
            try {
                await global.navigator.share({ title: titre, text: texte, url: lien });
                return;
            } catch (e) {
                if (e && e.name === 'AbortError') return;
            }
        }
        await copier(lien);
    }

    global.copier = copier;
    global.copierDepuisBouton = copierDepuisBouton;
    global.partagerDepuisBouton = partagerDepuisBouton;
})(window);
