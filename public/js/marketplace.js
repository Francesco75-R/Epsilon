/**
 * Epsilon Marketplace - Client-side Interactions (Public Standalone)
 * Gestion des favoris, recherche, galerie photos et formulaire flottant "Mettre au panier"
 */

function setSearchTerm(term) {
    const heroInput = document.getElementById('hero-input');
    const headerInput = document.getElementById('header-search-input');
    const heroForm = document.getElementById('hero-search-form') || heroInput?.closest('form');
    const headerForm = document.getElementById('header-search-form') || headerInput?.closest('form');

    if (heroInput) {
        heroInput.value = term;
        if (heroForm) {
            heroForm.submit();
            return;
        }
        heroInput.focus();
    } else if (headerInput) {
        headerInput.value = term;
        if (headerForm) {
            headerForm.submit();
            return;
        }
        headerInput.focus();
    }
}

function getCsrfToken() {
    return window.csrfToken || document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

function updateHeaderBadge(selector, count) {
    const num = parseInt(count, 10) || 0;
    document.querySelectorAll(selector).forEach((badge) => {
        badge.innerText = num;
        if (num > 0) {
            badge.classList.remove('hidden');
        } else {
            badge.classList.add('hidden');
        }
    });
}

// -------------------------------------------------------------
// 1. Bouton Favoris (♡) synchronisé en base de données
// -------------------------------------------------------------
async function toggleFav(btn) {
    if (!btn) return;

    // Si le visiteur n'est pas connecté, redirection immédiate vers la page de connexion client
    if (!window.isUserLoggedIn) {
        showToast("Veuillez vous connecter pour ajouter cette annonce à vos favoris.", "error");
        setTimeout(() => {
            window.location.href = window.loginUrl || '/login';
        }, 800);
        return;
    }

    const card = btn.closest('.listing-item');
    const annonceId = btn.getAttribute('data-ad-id') || (card ? card.getAttribute('data-ad-id') : '');
    if (!annonceId) return;

    const endpoint = (window.marketplaceRoutes && window.marketplaceRoutes.favToggle) || '/favoris/toggle';

    try {
        btn.disabled = true;
        const response = await fetch(endpoint, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
            },
            body: JSON.stringify({ annonce_id: parseInt(annonceId, 10) }),
        });

        if (response.status === 401) {
            window.location.href = window.loginUrl || '/login';
            return;
        }

        const data = await response.json();
        if (!response.ok) {
            showToast(data.message || "Impossible de mettre à jour vos favoris.", "error");
            return;
        }

        const icon = btn.querySelector('.material-symbols-outlined');
        if (data.is_favorite) {
            btn.classList.add('text-red-500', 'active');
            btn.classList.remove('text-slate-500', 'text-on-surface-variant');
            btn.title = 'Retirer des favoris';
            if (icon) icon.style.fontVariationSettings = "'FILL' 1";
        } else {
            btn.classList.remove('text-red-500', 'text-error', 'active');
            btn.classList.add('text-slate-500');
            btn.title = 'Ajouter aux favoris';
            if (icon) icon.style.fontVariationSettings = "'FILL' 0";
        }

        updateHeaderBadge('.header-fav-count', data.header_unread_count);
        showToast(data.message || "Favoris mis à jour !", "success");
    } catch (err) {
        console.error('Erreur toggle favori:', err);
        showToast("Erreur réseau lors de la gestion des favoris.", "error");
    } finally {
        btn.disabled = false;
    }
}

// -------------------------------------------------------------
// 2. Clic sur la Carte d'Annonce & Ajout rapide au panier
// -------------------------------------------------------------
function handleAdCardClick(card) {
    if (!card) return;

    // Si non connecté : redirection immédiate vers login_client
    if (!window.isUserLoggedIn) {
        showToast("Veuillez vous connecter pour voir l'annonce et ajouter au panier.", "info");
        setTimeout(() => {
            window.location.href = window.loginUrl || '/login';
        }, 600);
        return;
    }

    const id = card.getAttribute('data-ad-id') || '';
    const userIdAttr = card.getAttribute('data-ad-user-id');
    const userId = userIdAttr ? parseInt(userIdAttr, 10) : null;
    const titre = card.getAttribute('data-ad-titre') || 'Produit Epsilon';
    const prix = parseFloat(card.getAttribute('data-ad-prix')) || 0;
    const stockAttr = card.getAttribute('data-ad-stock');
    const stock = stockAttr !== null ? parseInt(stockAttr, 10) : 1;
    const photo = card.getAttribute('data-ad-photo') || '';
    const lieu = card.getAttribute('data-ad-lieu') || 'Togo';
    const etat = card.getAttribute('data-ad-etat') || 'Neuf';
    const categorie = card.getAttribute('data-ad-categorie') || 'Annonce';
    const description = card.getAttribute('data-ad-description') || '';

    openAddToCartModal({ id, userId, titre, prix, stock, photo, lieu, etat, categorie, description });
}

async function quickAddToCart(btn) {
    if (!btn) return;

    if (!window.isUserLoggedIn) {
        showToast("Veuillez vous connecter pour ajouter cet article à votre panier.", "info");
        setTimeout(() => {
            window.location.href = window.loginUrl || '/login';
        }, 600);
        return;
    }

    const annonceId = parseInt(btn.getAttribute('data-ad-id') || '0', 10);
    const titre = btn.getAttribute('data-ad-titre') || 'Article';
    const stock = parseInt(btn.getAttribute('data-ad-stock') || '1', 10);

    if (!annonceId) return;
    if (stock < 1) {
        showToast("Cet article est actuellement en rupture de stock.", "error");
        return;
    }

    const existingQty = (window.userPanierQuantities && window.userPanierQuantities[annonceId])
        ? parseInt(window.userPanierQuantities[annonceId], 10)
        : 0;

    if (existingQty + 1 > stock) {
        showToast(`Quantité maximale disponible atteinte pour cet article (stock disponible : ${stock}).`, "error");
        return;
    }

    btn.disabled = true;
    await submitAddToCartRequest(annonceId, 1, titre);
    btn.disabled = false;
}

// -------------------------------------------------------------
// 3. Formulaire Flottant : Ajouter au Panier (DB + contrôle stock)
// -------------------------------------------------------------
let currentCartItem = null;
let currentCartQuantity = 1;

function openAddToCartModal(item) {
    currentCartItem = item;
    currentCartQuantity = 1;

    const modal = document.getElementById('add-to-cart-modal');
    if (!modal) return;

    // Remplissage des données
    const titleEl = document.getElementById('cart-modal-title');
    const catEl = document.getElementById('cart-modal-cat') || document.getElementById('cart-modal-category');
    const etatEl = document.getElementById('cart-modal-etat');
    const descEl = document.getElementById('cart-modal-description');
    const lieuEl = document.getElementById('cart-modal-lieu') || document.getElementById('cart-modal-location');
    const stockEl = document.getElementById('cart-modal-stock');
    const imgEl = document.getElementById('cart-modal-img') || document.getElementById('cart-modal-photo');
    const priceEl = document.getElementById('cart-modal-price');
    const qtyEl = document.getElementById('cart-modal-qty');
    const totalEl = document.getElementById('cart-modal-total');
    const qtyWrapper = document.getElementById('cart-modal-qty-wrapper');
    const confirmBtn = document.getElementById('cart-modal-confirm-btn');
    const confirmLabel = document.getElementById('cart-modal-confirm-label');

    if (titleEl) titleEl.innerText = item.titre;
    if (catEl) catEl.innerText = item.categorie;
    if (etatEl) etatEl.innerText = item.etat || 'Neuf';
    if (descEl) descEl.innerText = item.description || 'Aucune description détaillée fournie.';
    if (lieuEl) lieuEl.innerText = item.lieu;
    if (stockEl) stockEl.innerText = item.stock ?? 1;
    if (imgEl) imgEl.src = item.photo || (window.assetBaseUrl + 'photo/default.png');
    if (priceEl) priceEl.innerText = formatNumber(item.prix);
    if (qtyEl) {
        qtyEl.max = item.stock || 99;
        if (qtyEl.tagName === 'INPUT') qtyEl.value = currentCartQuantity;
        else qtyEl.innerText = currentCartQuantity;
    }
    if (totalEl) totalEl.innerText = formatNumber(item.prix * currentCartQuantity);

    const outOfStock = (parseInt(item.stock ?? 1, 10) < 1);
    if (qtyWrapper) qtyWrapper.classList.toggle('hidden', outOfStock);
    if (confirmBtn) confirmBtn.disabled = outOfStock;
    if (confirmLabel) confirmLabel.innerText = outOfStock ? 'Rupture de stock' : 'Mettre au panier';

    const contactBtn = document.getElementById('btn-contact-seller-modal');
    const detailLink = document.getElementById('cart-modal-detail-link');
    const isOwner = Boolean(window.currentUserId && item.userId && parseInt(item.userId, 10) === parseInt(window.currentUserId, 10));

    if (contactBtn) {
        if (isOwner || !item.userId) {
            contactBtn.classList.add('hidden');
        } else {
            contactBtn.classList.remove('hidden');
            contactBtn.href = `/dashboard/messages?user=${encodeURIComponent(item.userId)}&annonce=${encodeURIComponent(item.id)}`;
        }
    }

    if (detailLink && item.id) {
        detailLink.href = `/annonces/${encodeURIComponent(item.id)}`;
    }

    if (item.id && !isOwner) {
        fetch(`/annonces/${encodeURIComponent(item.id)}/vue`, {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken()
            }
        }).catch(() => {});
    }

    modal.style.display = 'flex';
    modal.classList.remove('hidden');
}

function handleContactSellerFromModal(e) {
    if (!window.isUserLoggedIn) {
        if (e) e.preventDefault();
        showToast("Veuillez vous connecter pour contacter le vendeur.", "info");
        setTimeout(() => {
            window.location.href = window.loginUrl || '/login';
        }, 600);
        return false;
    }
    return true;
}

function closeAddToCartModal(e) {
    if (e && e.target && e.target.id !== 'add-to-cart-modal' && !e.target.closest('button')) {
        return;
    }
    const modal = document.getElementById('add-to-cart-modal');
    if (modal) {
        modal.style.display = 'none';
        modal.classList.add('hidden');
    }
}

function openSignalementFromDetail() {
    if (!window.isUserLoggedIn) {
        showToast("Veuillez vous connecter pour signaler une annonce.", "info");
        setTimeout(() => {
            window.location.href = window.loginUrl || '/login';
        }, 600);
        return;
    }

    if (!currentCartItem || !currentCartItem.id) {
        return;
    }

    if (window.currentUserId && currentCartItem.userId && parseInt(currentCartItem.userId, 10) === parseInt(window.currentUserId, 10)) {
        showToast("Vous ne pouvez pas signaler votre propre annonce.", "error");
        return;
    }

    const sigModal = document.getElementById('signalement-modal');
    const sigForm = document.getElementById('signalement-modal-form');
    const annonceIdInput = document.getElementById('sig-modal-annonce-id');
    const titleEl = document.getElementById('sig-modal-annonce-title');
    const photoEl = document.getElementById('sig-modal-annonce-photo');

    if (sigForm) sigForm.reset();
    if (annonceIdInput) annonceIdInput.value = currentCartItem.id;
    if (titleEl) titleEl.innerText = currentCartItem.titre || 'Annonce Epsilon';
    if (photoEl) photoEl.src = currentCartItem.photo || (window.assetBaseUrl + 'photo/default.png');

    closeAddToCartModal();

    if (sigModal) {
        sigModal.style.display = 'flex';
        sigModal.classList.remove('hidden');
    }
}

function closeSignalementModal(e) {
    if (e && e.target && e.target.id !== 'signalement-modal' && !e.target.closest('button')) {
        return;
    }
    const sigModal = document.getElementById('signalement-modal');
    if (sigModal) {
        sigModal.style.display = 'none';
        sigModal.classList.add('hidden');
    }
}

function changeCartQuantity(delta) {
    if (!currentCartItem) return;

    const stockMax = Math.max(1, parseInt(currentCartItem.stock || '1', 10));
    const alreadyInCart = (window.userPanierQuantities && window.userPanierQuantities[currentCartItem.id])
        ? parseInt(window.userPanierQuantities[currentCartItem.id], 10)
        : 0;
    const targetQty = currentCartQuantity + delta;

    if (delta > 0 && (alreadyInCart + targetQty) > stockMax) {
        showToast(`Quantité maximale disponible atteinte pour cet article (stock disponible : ${stockMax}).`, 'error');
        return;
    }

    currentCartQuantity = Math.max(1, Math.min(stockMax, targetQty));
    const qtyEl = document.getElementById('cart-modal-qty');
    const totalEl = document.getElementById('cart-modal-total');

    if (qtyEl) {
        if (qtyEl.tagName === 'INPUT') qtyEl.value = currentCartQuantity;
        else qtyEl.innerText = currentCartQuantity;
    }
    if (totalEl && currentCartItem) {
        totalEl.innerText = formatNumber(currentCartItem.prix * currentCartQuantity);
    }
}

async function confirmAddToCart() {
    if (!currentCartItem) return;

    const ok = await submitAddToCartRequest(currentCartItem.id, currentCartQuantity, currentCartItem.titre);
    if (ok) {
        closeAddToCartModal();
    }
}

async function submitAddToCartRequest(annonceId, quantite, titre = '') {
    const endpoint = (window.marketplaceRoutes && window.marketplaceRoutes.cartStore) || '/panier/ajouter';

    try {
        const response = await fetch(endpoint, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': getCsrfToken(),
            },
            body: JSON.stringify({
                annonce_id: parseInt(annonceId, 10),
                quantite: parseInt(quantite, 10),
            }),
        });

        if (response.status === 401) {
            window.location.href = window.loginUrl || '/login';
            return false;
        }

        const data = await response.json();
        if (!response.ok) {
            showToast(data.message || "Quantité maximale disponible atteinte pour cet article.", "error");
            return false;
        }

        if (!window.userPanierQuantities) window.userPanierQuantities = {};
        window.userPanierQuantities[annonceId] = data.item_quantite;

        updateHeaderBadge('.header-cart-count', data.header_unread_count);
        showToast(data.message || `"${titre}" a été ajouté à votre panier !`, 'success');
        return true;
    } catch (err) {
        console.error('Erreur ajout panier:', err);
        showToast("Erreur réseau lors de l'ajout au panier.", "error");
        return false;
    }
}

function openCartPreview() {
    if (!window.isUserLoggedIn) {
        window.location.href = window.loginUrl || '/login';
        return;
    }
    window.location.href = (window.marketplaceRoutes && window.marketplaceRoutes.panierIndex) || '/dashboard/panier';
}

function formatNumber(num) {
    return new Intl.NumberFormat('fr-FR').format(num);
}

// -------------------------------------------------------------
// 4. Filtrage Catégories
// -------------------------------------------------------------
function filterCategory(category, button) {
    const url = new URL(window.location.href);
    const hasServerCategoryFilter = url.searchParams.has('categorie') && url.searchParams.get('categorie').trim() !== '';

    if (hasServerCategoryFilter) {
        const catQuery = button?.getAttribute('data-categorie-value') || '';
        if (category === 'all' || !catQuery) {
            url.searchParams.delete('categorie');
        } else {
            url.searchParams.set('categorie', catQuery);
        }
        url.hash = 'listing-feed';
        window.location.href = url.toString();
        return;
    }

    const buttons = document.querySelectorAll('.tab-btn');
    buttons.forEach(b => {
        b.className = 'tab-btn px-4 py-2.5 rounded-xl font-semibold text-xs sm:text-sm bg-white text-on-surface hover:bg-slate-100 transition-all border border-slate-200/80 cursor-pointer whitespace-nowrap';
    });

    if (button) {
        button.className = 'tab-btn px-4 py-2.5 rounded-xl font-semibold text-xs sm:text-sm bg-primary text-on-primary transition-all shadow-sm cursor-pointer whitespace-nowrap';
    }

    const items = document.querySelectorAll('.listing-item');
    let visibleCount = 0;
    items.forEach(item => {
        const itemCat = (item.getAttribute('data-cat') || '').trim();
        const catTokens = itemCat ? itemCat.split(/\s+/) : [];
        if (category === 'all' || catTokens.includes(category)) {
            item.style.display = 'flex';
            visibleCount++;
        } else {
            item.style.display = 'none';
        }
    });

    const dbCount = parseInt(button?.getAttribute('data-db-count') || '0', 10);
    const catQuery = button?.getAttribute('data-categorie-value') || '';
    if (visibleCount === 0 && dbCount > 0 && category !== 'all' && catQuery) {
        url.searchParams.set('categorie', catQuery);
        url.hash = 'listing-feed';
        window.location.href = url.toString();
        return;
    }

    const emptyNotice = document.getElementById('no-listings-notice');
    if (emptyNotice) {
        emptyNotice.style.display = visibleCount === 0 ? 'block' : 'none';
    }
}

function toggleMobileSearch() {
    const mobileSearchBar = document.getElementById('mobile-search-bar');
    if (mobileSearchBar) {
        mobileSearchBar.classList.toggle('hidden');
        const input = mobileSearchBar.querySelector('input');
        if (input && !mobileSearchBar.classList.contains('hidden')) {
            input.focus();
        }
    }
}

// -------------------------------------------------------------
// 5. Notifications Toast
// -------------------------------------------------------------
function showToast(message, type = 'success') {
    let toast = document.getElementById('toast-notification');
    if (!toast) {
        toast = document.createElement('div');
        toast.id = 'toast-notification';
        document.body.appendChild(toast);
    }

    const isError = (type === 'error');
    const isInfo = (type === 'info');
    
    let bgClass = 'bg-primary text-on-primary border-white/10';
    let icon = 'check_circle';
    let iconColor = 'text-secondary-fixed';

    if (isError) {
        bgClass = 'bg-red-900/95 text-white border-red-500/40';
        icon = 'error';
        iconColor = 'text-red-400';
    } else if (isInfo) {
        bgClass = 'bg-slate-900/95 text-white border-slate-700';
        icon = 'info';
        iconColor = 'text-emerald-400';
    }

    toast.className = `fixed bottom-20 md:bottom-6 right-6 z-[200] flex items-center gap-2.5 px-4 py-3 rounded-2xl ${bgClass} shadow-2xl text-sm font-semibold transition-all duration-300 opacity-0 translate-y-4 pointer-events-none border`;
    toast.innerHTML = `<span class="material-symbols-outlined text-[20px] ${iconColor}">${icon}</span><span>${message}</span>`;
    
    toast.classList.remove('opacity-0', 'translate-y-4', 'pointer-events-none');
    toast.classList.add('opacity-100', 'translate-y-0');

    setTimeout(() => {
        toast.classList.add('opacity-0', 'translate-y-4', 'pointer-events-none');
        toast.classList.remove('opacity-100', 'translate-y-0');
    }, 2800);
}

// -------------------------------------------------------------
// 6. Galerie Photos / Lightbox (Peu importe connecté ou pas)
// -------------------------------------------------------------
let currentGalleryPhotos = [];
let currentGalleryIndex = 0;

function openPhotoGallery(photos, title) {
    if (!photos || photos.length === 0) {
        showToast('Aucune photo disponible pour cette annonce.', 'info');
        return;
    }

    // Normalisation des URLs des photos
    const baseUrl = (window.assetBaseUrl || '/').replace(/\/+$/, '') + '/';
    currentGalleryPhotos = photos.map(p => {
        if (!p) return baseUrl + 'photo/default.png';
        if (p.startsWith('http://') || p.startsWith('https://')) return p;
        return baseUrl + p.replace(/^\/+/, '');
    });

    currentGalleryIndex = 0;
    const titleEl = document.getElementById('gallery-title');
    if (titleEl) titleEl.innerText = title || 'Galerie photos';
    
    updateGalleryUI();

    const modal = document.getElementById('gallery-lightbox-modal');
    if (modal) {
        modal.style.display = 'flex';
        modal.classList.remove('hidden');
    }
}

function closePhotoGallery() {
    const modal = document.getElementById('gallery-lightbox-modal');
    if (modal) {
        modal.style.display = 'none';
        modal.classList.add('hidden');
    }
}

function updateGalleryUI() {
    const mainImg = document.getElementById('gallery-main-img');
    const counter = document.getElementById('gallery-counter');
    const strip = document.getElementById('gallery-thumbnails-strip');

    if (!mainImg || currentGalleryPhotos.length === 0) return;

    mainImg.src = currentGalleryPhotos[currentGalleryIndex];
    if (counter) counter.innerText = `Photo ${currentGalleryIndex + 1} / ${currentGalleryPhotos.length}`;

    if (strip) {
        strip.innerHTML = '';
        currentGalleryPhotos.forEach((src, idx) => {
            const thumb = document.createElement('img');
            thumb.src = src;
            thumb.className = `w-14 h-14 object-cover rounded-xl cursor-pointer transition-all border-2 ${idx === currentGalleryIndex ? 'border-secondary scale-105' : 'border-transparent opacity-60 hover:opacity-100'}`;
            thumb.onclick = (e) => {
                if (e) e.stopPropagation();
                currentGalleryIndex = idx;
                updateGalleryUI();
            };
            strip.appendChild(thumb);
        });
    }
}

function nextGalleryPhoto() {
    if (currentGalleryPhotos.length <= 1) return;
    currentGalleryIndex = (currentGalleryIndex + 1) % currentGalleryPhotos.length;
    updateGalleryUI();
}

function prevGalleryPhoto() {
    if (currentGalleryPhotos.length <= 1) return;
    currentGalleryIndex = (currentGalleryIndex - 1 + currentGalleryPhotos.length) % currentGalleryPhotos.length;
    updateGalleryUI();
}

function openGalleryFromElement(el) {
    if (!el) return;
    try {
        let rawPhotos = el.getAttribute('data-photos');
        let photos = [];
        if (rawPhotos) {
            if (typeof rawPhotos === 'string') {
                const cleaned = rawPhotos.replace(/&quot;/g, '"').replace(/&#039;/g, "'").replace(/&amp;/g, '&');
                photos = JSON.parse(cleaned);
                if (typeof photos === 'string') {
                    photos = JSON.parse(photos);
                }
            } else if (Array.isArray(rawPhotos)) {
                photos = rawPhotos;
            }
        }
        const title = el.getAttribute('data-titre') || el.getAttribute('alt') || 'Galerie photos';
        openPhotoGallery(photos, title);
    } catch (e) {
        console.error('Erreur ouverture galerie photos:', e);
    }
}

// Navigation au clavier pour la galerie
document.addEventListener('keydown', (e) => {
    const gallery = document.getElementById('gallery-lightbox-modal');
    if (gallery && gallery.style.display !== 'none' && !gallery.classList.contains('hidden')) {
        if (e.key === 'ArrowRight') nextGalleryPhoto();
        else if (e.key === 'ArrowLeft') prevGalleryPhoto();
        else if (e.key === 'Escape') closePhotoGallery();
    }

    const cartModal = document.getElementById('add-to-cart-modal');
    if (cartModal && cartModal.style.display !== 'none' && !cartModal.classList.contains('hidden')) {
        if (e.key === 'Escape') closeAddToCartModal();
    }

    const sigModal = document.getElementById('signalement-modal');
    if (sigModal && sigModal.style.display !== 'none' && !sigModal.classList.contains('hidden')) {
        if (e.key === 'Escape') closeSignalementModal();
    }
});

document.addEventListener('DOMContentLoaded', () => {
    const params = new URLSearchParams(window.location.search);
    const hasSearchQuery = ['q', 'categorie', 'lieu'].some((k) => (params.get(k) || '').trim() !== '');
    const listingFeed = document.getElementById('listing-feed');
    if (hasSearchQuery && listingFeed) {
        listingFeed.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    const flashSuccess = document.getElementById('flash-success');
    if (flashSuccess && flashSuccess.dataset.message) {
        showToast(flashSuccess.dataset.message, 'success');
    }

    const flashError = document.getElementById('flash-error');
    if (flashError && flashError.dataset.message) {
        showToast(flashError.dataset.message, 'error');
    }
});

function fallbackShareCopy(text) {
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
        showToast("Lien copié dans le presse-papiers !", "success");
    } catch (err) {
        showToast(text, "info");
    }
}

async function partagerEpsilon() {
    const shareData = {
        title: 'Epsilon',
        text: 'Découvrez mon espace sur Epsilon',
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
            showToast("Lien copié dans le presse-papiers !", "success");
            return;
        } catch (e) {}
    }

    fallbackShareCopy(window.location.origin);
}

// Exposition globale des fonctions
window.setSearchTerm = setSearchTerm;
window.toggleFav = toggleFav;
window.filterCategory = filterCategory;
window.toggleMobileSearch = toggleMobileSearch;
window.showToast = showToast;
window.handleAdCardClick = handleAdCardClick;
window.handleContactSellerFromModal = handleContactSellerFromModal;
window.partagerEpsilon = partagerEpsilon;
window.quickAddToCart = quickAddToCart;
window.openAddToCartModal = openAddToCartModal;
window.closeAddToCartModal = closeAddToCartModal;
window.openSignalementFromDetail = openSignalementFromDetail;
window.closeSignalementModal = closeSignalementModal;
window.changeCartQuantity = changeCartQuantity;
window.confirmAddToCart = confirmAddToCart;
window.updateHeaderBadge = updateHeaderBadge;
window.openCartPreview = openCartPreview;
window.openPhotoGallery = openPhotoGallery;
window.openGalleryFromElement = openGalleryFromElement;
window.closePhotoGallery = closePhotoGallery;
window.nextGalleryPhoto = nextGalleryPhoto;
window.prevGalleryPhoto = prevGalleryPhoto;
