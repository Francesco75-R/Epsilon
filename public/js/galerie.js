(function () {
    'use strict';
    let active = null;
    let photosCache = new Map();
    let previousOverflow = '';

    function t(key, fallback) {
        return window.T && window.T[key] ? window.T[key] : fallback;
    }

    function escapeHtml(value) {
        const div = document.createElement('div');
        div.textContent = value || '';
        return div.innerHTML;
    }

    function trapFocus(event) {
        if (!active || event.key !== 'Tab') return;
        const items = Array.from(active.dialog.querySelectorAll('button, [href], [tabindex]:not([tabindex="-1"])')).filter(el => !el.disabled);
        if (!items.length) return;
        const first = items[0], last = items[items.length - 1];
        if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
        else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
    }

    async function loadPhotos(id) {
        if (photosCache.has(id)) return photosCache.get(id);
        const response = await fetch(`/annonces/${encodeURIComponent(id)}/photos`, { headers: { Accept: 'application/json' } });
        if (!response.ok) throw new Error(t('Galerie indisponible', 'Galerie indisponible'));
        const data = await response.json();
        const photos = Array.isArray(data.photos) ? data.photos : [];
        photosCache.set(id, photos);
        return photos;
    }

    function closeGallery() {
        if (!active) return;
        active.dialog.remove();
        document.removeEventListener('keydown', active.keyHandler, true);
        document.removeEventListener('keydown', trapFocus, true);
        document.body.style.overflow = previousOverflow;
        const origin = active.origin;
        active = null;
        if (origin && document.contains(origin)) origin.focus();
    }

    function showGallery(id, title, origin) {
        const dialog = document.createElement('div');
        dialog.className = 'eps-galerie';
        dialog.setAttribute('role', 'dialog');
        dialog.setAttribute('aria-modal', 'true');
        dialog.setAttribute('aria-label', escapeHtml(title));
        dialog.innerHTML = '<div class="eps-galerie-panel"><button type="button" class="eps-galerie-close" aria-label="' + escapeHtml(t('Fermer', 'Fermer')) + '">&times;</button><div class="eps-galerie-stage"><button type="button" class="eps-galerie-nav eps-galerie-prev" aria-label="' + escapeHtml(t('Photo précédente', 'Photo précédente')) + '">‹</button><img class="eps-galerie-main" alt="' + escapeHtml(title) + '"><button type="button" class="eps-galerie-nav eps-galerie-next" aria-label="' + escapeHtml(t('Photo suivante', 'Photo suivante')) + '">›</button></div><div class="eps-galerie-counter"></div><div class="eps-galerie-thumbs"></div><p class="eps-galerie-message" role="status"></p></div>';
        document.body.appendChild(dialog);
        previousOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';

        active = { id, title, origin, dialog, index: 0, photos: [], zoomed: false };
        const state = active;
        const main = dialog.querySelector('.eps-galerie-main');
        const message = dialog.querySelector('.eps-galerie-message');
        message.textContent = t('Chargement...', 'Chargement...');

        function render() {
            if (!state.photos.length) return;
            state.index = (state.index + state.photos.length) % state.photos.length;
            main.classList.remove('eps-galerie-zoomed');
            state.zoomed = false;
            main.src = state.photos[state.index];
            main.alt = title;
            dialog.querySelector('.eps-galerie-counter').textContent = `${state.index + 1} / ${state.photos.length}`;
            dialog.querySelectorAll('.eps-galerie-thumb').forEach((thumb, i) => thumb.classList.toggle('active', i === state.index));
            if (state.photos[state.index + 1]) {
                const next = new Image(); next.src = state.photos[state.index + 1]; next.loading = 'eager';
            }
        }

        dialog.querySelector('.eps-galerie-close').addEventListener('click', closeGallery);
        dialog.querySelector('.eps-galerie-prev').addEventListener('click', () => { state.index--; render(); });
        dialog.querySelector('.eps-galerie-next').addEventListener('click', () => { state.index++; render(); });
        dialog.addEventListener('click', event => { if (event.target === dialog) closeGallery(); });
        main.addEventListener('dblclick', () => { state.zoomed = !state.zoomed; main.classList.toggle('eps-galerie-zoomed', state.zoomed); });
        let lastTap = 0;
        main.addEventListener('touchend', () => { const now = Date.now(); if (now - lastTap < 350) { state.zoomed = !state.zoomed; main.classList.toggle('eps-galerie-zoomed', state.zoomed); } lastTap = now; }, { passive: true });
        let startX = null;
        dialog.addEventListener('touchstart', event => { startX = event.changedTouches[0].clientX; }, { passive: true });
        dialog.addEventListener('touchend', event => { if (startX === null) return; const diff = event.changedTouches[0].clientX - startX; if (Math.abs(diff) > 45) { diff > 0 ? state.index-- : state.index++; render(); } startX = null; }, { passive: true });

        state.keyHandler = event => {
            if (event.key === 'Escape') closeGallery();
            if (event.key === 'ArrowLeft') { state.index--; render(); }
            if (event.key === 'ArrowRight') { state.index++; render(); }
        };
        document.addEventListener('keydown', state.keyHandler, true);
        document.addEventListener('keydown', trapFocus, true);

        loadPhotos(id).then(photos => {
            state.photos = photos;
            message.textContent = '';
            if (!photos.length) throw new Error(t('Aucune photo disponible', 'Aucune photo disponible'));
            const thumbs = dialog.querySelector('.eps-galerie-thumbs');
            photos.forEach((url, i) => {
                const img = document.createElement('img');
                img.className = 'eps-galerie-thumb';
                img.src = i === 0 || i === 1 ? url : '';
                if (i > 1) img.loading = 'lazy';
                img.dataset.src = url;
                img.alt = `${title} ${i + 1}`;
                img.addEventListener('click', () => { state.index = i; render(); });
                if (i > 1) img.addEventListener('mouseenter', () => { if (!img.src) img.src = img.dataset.src; }, { once: true });
                thumbs.appendChild(img);
            });
            render();
            dialog.querySelector('.eps-galerie-close').focus();
        }).catch(() => {
            message.textContent = t('Impossible de charger les photos.', 'Impossible de charger les photos.');
        });
    }

    document.addEventListener('click', function (event) {
        const badge = event.target.closest('[data-galerie-badge]');
        const image = event.target.closest('[data-galerie-image]');
        if (!badge && !image) return;
        event.preventDefault();
        event.stopPropagation();
        const origin = badge || image;
        showGallery(origin.dataset.annonceId, origin.dataset.titre || '', origin);
    });
})();
