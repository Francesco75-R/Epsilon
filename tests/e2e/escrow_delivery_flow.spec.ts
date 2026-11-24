import { test, expect, Browser, BrowserContext, Page, APIRequestContext } from '@playwright/test';
import { execFileSync } from 'child_process';
import * as path from 'path';

const HELPER_PATH = path.resolve(process.cwd(), 'tests/e2e/helpers/escrow_test_helper.php');

function helper(action: string, ...args: (string | number)[]): any {
    const out = execFileSync('php', [HELPER_PATH, action, ...args.map(String)], {
        encoding: 'utf8',
    });
    const lines = out.trim().split(/\r?\n/);
    return JSON.parse(lines[lines.length - 1]);
}

async function loginMember(page: Page, email: string, password: string) {
    await page.goto('/login');
    await page.fill('#login-identifier', email);
    await page.fill('#login-password', password);
    await Promise.all([
        page.waitForURL((url) => !url.pathname.includes('/login')),
        page.click('#panel-login button[type="submit"]'),
    ]);
}

async function loginAdmin(page: Page, email: string, password: string) {
    await page.goto('/admin/login');
    await page.fill('#login-identifier', email);
    await page.fill('#login-password', password);
    await Promise.all([
        page.waitForURL(/\/admin\/dashboard/),
        page.click('#panel-login button[type="submit"]'),
    ]);
}

async function addProductAndGoToCart(page: Page, annonceId: number) {
    await page.goto('/');
    const addStatus = await page.evaluate(async (id) => {
        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const res = await fetch('/panier/ajouter', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrf,
                Accept: 'application/json',
            },
            body: JSON.stringify({ annonce_id: id, quantite: 1 }),
        });
        return res.status;
    }, annonceId);
    expect([200, 201]).toContain(addStatus);
    await page.goto('/panier');
    await expect(page.locator('#btn-pay-stripe')).toBeVisible();
}

/**
 * Initialise un paiement Stripe Checkout depuis le panier :
 * 1. Intercepte la redirection réelle vers checkout.stripe.com (ou cs_test_...)
 * 2. Vérifie que la commande avant paiement est en_attente_paiement SANS code
 * 3. Crée un vrai PaymentIntent test Stripe (pm_card_visa) + signe et poste le webhook officiel
 */
async function performCartCheckoutAndSignedWebhook(
    page: Page,
    request: APIRequestContext,
    buyerId: number,
    annonceId: number,
    amount: number = 15000
) {
    await addProductAndGoToCart(page, annonceId);

    // Vérifier absence totale de sélecteurs mobiles / FedaPay
    const bodyText = await page.locator('body').innerText();
    expect(bodyText).not.toMatch(/fedapay|tmoney|t-money|flooz|mixx|togocel|moov/i);
    await expect(page.locator('#btn-pay-stripe')).toContainText('Payer par carte (Stripe)');

    await Promise.all([
        page.waitForURL(/^https:\/\/checkout\.stripe\.com\//, { timeout: 25_000 }),
        page.click('#btn-pay-stripe'),
    ]);
    expect(page.url()).toContain('checkout.stripe.com');

    // Vérifier avant webhook : commande en_attente_paiement, aucun code de livraison
    const pendingOrder = helper('latest_commande', buyerId);
    expect(pendingOrder.statut).toBe('en_attente_paiement');
    expect(pendingOrder.stripe_session_id).toMatch(/^cs_test_/);
    expect(pendingOrder.sous_commande.delivery_code).toBeNull();

    // Créer un vrai PaymentIntent Stripe Test (pm_card_visa) pour que StripeService::refund fonctionne réellement plus tard
    const realPi = helper('create_test_pi', amount);
    expect(realPi.payment_intent_id).toMatch(/^pi_/);
    expect(realPi.status).toBe('succeeded');

    const webhookEvent = {
        id: `evt_test_${Date.now()}_${pendingOrder.id}`,
        object: 'event',
        type: 'checkout.session.completed',
        data: {
            object: {
                id: pendingOrder.stripe_session_id,
                object: 'checkout.session',
                payment_status: 'paid',
                payment_intent: realPi.payment_intent_id,
                client_reference_id: pendingOrder.reference,
                metadata: {
                    commande_id: String(pendingOrder.id),
                    reference: pendingOrder.reference,
                },
            },
        },
    };

    const payloadJson = JSON.stringify(webhookEvent);
    const payloadB64 = Buffer.from(payloadJson, 'utf8').toString('base64');
    const signed = helper('sign_webhook', payloadB64);

    // Rejet obligatoire sans signature valide
    const badRes = await request.post('/stripe/webhook', {
        headers: {
            'Content-Type': 'application/json',
            'Stripe-Signature': 't=123456,v1=invalid_signature_hash',
        },
        data: payloadJson,
    });
    expect(badRes.status()).toBe(400);

    // Envoi officiel signé avec STRIPE_WEBHOOK_SECRET
    const okRes = await request.post('/stripe/webhook', {
        headers: {
            'Content-Type': 'application/json',
            'Stripe-Signature': signed.header,
        },
        data: payloadJson,
    });
    expect(okRes.status()).toBe(200);

    const finalized = helper('order_by_id', pendingOrder.id);
    expect(finalized.statut).toBe('payee');
    expect(finalized.sous_commande.delivery_code).toMatch(/^\d{6}$/);
    expect(finalized.sous_commande.delivery_token).toBeTruthy();

    return {
        commandeId: pendingOrder.id as number,
        reference: pendingOrder.reference as string,
        subOrderId: finalized.sous_commande.id as number,
        deliveryCode: finalized.sous_commande.delivery_code as string,
        deliveryToken: finalized.sous_commande.delivery_token as string,
        payloadJson,
        signedHeader: signed.header as string,
    };
}

test.describe.serial('Epsilon E2E • Stripe Checkout, Séquestre, Wallets, RIB & Litiges (Scénarios A–F)', () => {
    let fixture: any;
    let ctxBuyer: BrowserContext;
    let ctxSeller: BrowserContext;
    let ctxAdmin: BrowserContext;
    let buyerPage: Page;
    let sellerPage: Page;
    let adminPage: Page;

    test.beforeAll(async ({ browser }) => {
        fixture = helper('setup');
        ctxBuyer = await browser.newContext();
        ctxSeller = await browser.newContext();
        ctxAdmin = await browser.newContext();

        buyerPage = await ctxBuyer.newPage();
        sellerPage = await ctxSeller.newPage();
        adminPage = await ctxAdmin.newPage();

        await loginMember(buyerPage, fixture.buyer.email, fixture.password);
        await loginMember(sellerPage, fixture.seller.email, fixture.password);
        await loginAdmin(adminPage, fixture.admin.email, fixture.password);
    });

    test.afterAll(async () => {
        await ctxBuyer?.close();
        await ctxSeller?.close();
        await ctxAdmin?.close();

        const cleaned = helper('cleanup');
        expect(cleaned.remaining_test_users).toBe(0);
        expect(cleaned.remaining_test_admins).toBe(0);
        expect(cleaned.reconcile.ok).toBe(true);
        expect(cleaned.reconcile.discrepancies).toHaveLength(0);
    });

    test('Scénarios A & D : Stripe Checkout, Reçu PDF, QR PNG, isolation code vendeur & Idempotence Webhook', async ({ request }) => {
        const orderA = await performCartCheckoutAndSignedWebhook(buyerPage, request, fixture.buyer.id, fixture.annonce.id, 15000);

        // Vérifier stock (6 -> 5) + QR PNG généré
        const cmdAfterFirst = helper('latest_commande', fixture.buyer.id);
        expect(cmdAfterFirst.email_envoye).toBe(true);
        expect(cmdAfterFirst.sous_commande.qr_png_magic).toBe('89504e470d0a1a0a');
        expect(cmdAfterFirst.tx_paiement_carte_count).toBe(1);

        const snapAfterFirst = helper('state_snapshot', fixture.seller.id, fixture.annonce.id, fixture.buyer.id);
        expect(snapAfterFirst.stock).toBe(5);
        expect(snapAfterFirst.seller_wallet.solde_sequestre).toBe(15000);
        expect(snapAfterFirst.seller_wallet.solde_disponible).toBe(0);
        expect(snapAfterFirst.platform_wallet.fonds_sequestre).toBe(15000);
        expect(snapAfterFirst.reconcile.ok).toBe(true);

        // Scénario D : Rejeu du même webhook signé -> strictement idempotent
        const replayRes = await request.post('/stripe/webhook', {
            headers: {
                'Content-Type': 'application/json',
                'Stripe-Signature': orderA.signedHeader,
            },
            data: orderA.payloadJson,
        });
        expect(replayRes.status()).toBe(200);

        const snapAfterReplay = helper('state_snapshot', fixture.seller.id, fixture.annonce.id, fixture.buyer.id);
        expect(snapAfterReplay.stock).toBe(5); // Toujours 5
        expect(snapAfterReplay.seller_wallet.solde_sequestre).toBe(15000);
        expect(snapAfterReplay.platform_wallet.fonds_sequestre).toBe(15000);
        expect(helper('latest_commande', fixture.buyer.id).tx_paiement_carte_count).toBe(1);

        // Client : /dashboard/commandes affiche carte, code à 6 chiffres et Reçu PDF téléchargeable
        await buyerPage.goto('/dashboard/commandes');
        await expect(buyerPage.locator(`[data-testid="buyer-delivery-code-${orderA.subOrderId}"]`)).toContainText(orderA.deliveryCode);
        await expect(buyerPage.locator('body')).toContainText('VISA');

        const pdfRes = await buyerPage.request.get(`/dashboard/commandes/${orderA.commandeId}/recu`);
        expect(pdfRes.status()).toBe(200);
        expect(pdfRes.headers()['content-type']).toContain('application/pdf');
        const pdfBytes = await pdfRes.body();
        expect(pdfBytes.subarray(0, 4).toString('utf8')).toBe('%PDF');

        // Vendeur : /dashboard/commandes?tab=ventes NE DOIT JAMAIS exposer le code à 6 chiffres
        await sellerPage.goto('/dashboard/commandes?tab=ventes');
        await expect(sellerPage.locator(`[data-seller-sc-id="${orderA.subOrderId}"]`)).toBeVisible();
        const sellerHtml = await sellerPage.content();
        expect(sellerHtml).not.toContain(orderA.deliveryCode);

        // Sauvegarder orderA pour le Scénario B juste après
        (fixture as any).orderA = orderA;
    });

    test('Scénario B : Livraison mobile, libération des fonds, invalidation lien & blocage 5 échecs -> Litige', async ({ browser, request }) => {
        const orderA = (fixture as any).orderA;

        // Vendeur passe le colis "En cours de livraison"
        await sellerPage.goto('/dashboard/commandes?tab=ventes');
        const scCard = sellerPage.locator(`[data-seller-sc-id="${orderA.subOrderId}"]`);
        await scCard.getByRole('button', { name: /Marquer en cours de livraison/i }).click();
        await sellerPage.waitForLoadState('networkidle');

        // Contexte Livreur anonyme en viewport mobile (390x844)
        const courierCtx = await browser.newContext({ viewport: { width: 390, height: 844 } });
        const courierPage = await courierCtx.newPage();

        await courierPage.goto(`/livraison/valider/${orderA.deliveryToken}`);
        const hasHorizontalOverflow = await courierPage.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth + 2);
        expect(hasHorizontalOverflow).toBe(false);

        // 1 tentative erronée -> message d'erreur + fonds encore en séquestre
        const wrongCode = orderA.deliveryCode === '111111' ? '222222' : '111111';
        for (let i = 0; i < 6; i++) {
            await courierPage.fill(`#otp-${i}`, wrongCode[i]);
        }
        await courierPage.click('#btn-submit-delivery-code');
        await expect(courierPage.locator('body')).toContainText(/incorrect|tentative/i);

        // Saisie du bon code -> confirmation + fonds libérés
        for (let i = 0; i < 6; i++) {
            await courierPage.fill(`#otp-${i}`, orderA.deliveryCode[i]);
        }
        await courierPage.click('#btn-submit-delivery-code');
        await expect(courierPage.locator('#courier-confirmed-card')).toBeVisible();

        // Vérifier soldes vendeur & plateforme après livraison
        const snapAfterDelivery = helper('state_snapshot', fixture.seller.id, fixture.annonce.id, fixture.buyer.id);
        expect(snapAfterDelivery.seller_wallet.solde_sequestre).toBe(0);
        expect(snapAfterDelivery.seller_wallet.solde_disponible).toBe(15000);
        expect(snapAfterDelivery.platform_wallet.fonds_sequestre).toBe(0);
        expect(snapAfterDelivery.reconcile.ok).toBe(true);

        // Vérifier invalidation définitive du lien livreur après rechargement
        await courierPage.goto(`/livraison/valider/${orderA.deliveryToken}`);
        await expect(courierPage.locator('#courier-invalid-card')).toBeVisible();

        // Vérifier que le remboursement sur colis livré est refusé
        await buyerPage.goto('/dashboard/remboursements');
        await buyerPage.selectOption('#refund-sc-select', String(orderA.subOrderId));
        await buyerPage.fill('#refund-code-input', orderA.deliveryCode);
        await buyerPage.click('#btn-submit-refund');
        await expect(buyerPage.locator('body')).toContainText(/déjà été validé lors de la livraison/i);

        // Sous-test B2 : 5 codes erronés sur un 2e colis -> passage en litige + résolution Admin libération
        const orderB2 = await performCartCheckoutAndSignedWebhook(buyerPage, request, fixture.buyer.id, fixture.annonce.id, 15000);
        for (let attempt = 1; attempt <= 5; attempt++) {
            await courierPage.goto(`/livraison/valider/${orderB2.deliveryToken}`);
            const bad = orderB2.deliveryCode === '999999' ? '888888' : '999999';
            for (let i = 0; i < 6; i++) {
                await courierPage.fill(`#otp-${i}`, bad[i]);
            }
            await courierPage.click('#btn-submit-delivery-code');
        }
        await expect(courierPage.locator('body')).toContainText(/verrouillée en litige/i);
        const stateB2 = helper('order_by_id', orderB2.commandeId);
        expect(stateB2.sous_commande.statut).toBe('litige');
        expect(stateB2.sous_commande.delivery_token).toBeNull();
        expect(stateB2.sous_commande.last_litige.ouvert_par).toBe('systeme');

        // Admin arbitre ce litige en faveur du vendeur (libération -> +15 000 disponible => 30 000 total)
        await adminPage.goto('/admin/litiges');
        const litigeCardB2 = adminPage.locator(`[data-admin-litige-id="${stateB2.sous_commande.last_litige.id}"]`);
        await litigeCardB2.locator('select[name="issue"]').selectOption('resolu_liberation');
        await litigeCardB2.locator('input[name="resolution"]').fill('Preuve de remise confirmée par le client.');
        await litigeCardB2.locator(`#btn-resolve-litige-${stateB2.sous_commande.last_litige.id}`).click();
        await adminPage.waitForLoadState('networkidle');

        await courierCtx.close();

        const snapFinalB = helper('state_snapshot', fixture.seller.id, fixture.annonce.id, fixture.buyer.id);
        expect(snapFinalB.seller_wallet.solde_disponible).toBe(30000);
        expect(snapFinalB.seller_wallet.solde_sequestre).toBe(0);
        expect(snapFinalB.reconcile.ok).toBe(true);
    });

    test('Scénario C : Remboursements Stripe réels (< 72h -> Litige Admin ; >= 72h -> Remboursement immédiat & stock restauré)', async ({ request }) => {
        // Cas 1 : < 72h en livraison -> ouvre un Litige Admin puis Admin rembourse sur carte Stripe
        const orderEarly = await performCartCheckoutAndSignedWebhook(buyerPage, request, fixture.buyer.id, fixture.annonce.id, 15000);
        helper('set_shipping_age', orderEarly.subOrderId, 10);

        const stockBeforeEarlyRefund = helper('state_snapshot', fixture.seller.id, fixture.annonce.id).stock;

        await buyerPage.goto('/dashboard/remboursements');
        // Vérifier absence totale de champ téléphone/opérateur mobile
        await expect(buyerPage.locator('#form-request-refund')).not.toContainText(/TMoney|Flooz|Mixx|Opérateur/i);

        await buyerPage.selectOption('#refund-sc-select', String(orderEarly.subOrderId));
        await buyerPage.fill('#refund-code-input', orderEarly.deliveryCode);
        await buyerPage.fill('#refund-motif', 'Colis bloqué en transit depuis 10h.');
        await buyerPage.click('#btn-submit-refund');

        await expect(buyerPage.locator('body')).toContainText(/Litige Admin/i);
        const earlyState = helper('order_by_id', orderEarly.commandeId);
        expect(earlyState.sous_commande.statut).toBe('litige');

        // Admin arbitre en faveur du client -> vrai Stripe Refund + stock restauré
        await adminPage.goto('/admin/litiges');
        const litigeId = earlyState.sous_commande.last_litige.id;
        const litigeCard = adminPage.locator(`[data-admin-litige-id="${litigeId}"]`);
        await litigeCard.locator('select[name="issue"]').selectOption('resolu_remboursement');
        await litigeCard.locator('input[name="resolution"]').fill('Colis égaré confirmé : remboursement Stripe client.');
        await litigeCard.locator(`#btn-resolve-litige-${litigeId}`).click();
        await adminPage.waitForLoadState('networkidle');

        const earlyResolved = helper('order_by_id', orderEarly.commandeId);
        expect(earlyResolved.sous_commande.statut).toBe('remboursee');
        expect(earlyResolved.sous_commande.last_remboursement.stripe_refund_id).toMatch(/^re_/);
        expect(helper('state_snapshot', fixture.seller.id, fixture.annonce.id).stock).toBe(stockBeforeEarlyRefund + 1);

        // Cas 2 : >= 72h en livraison -> Remboursement carte Stripe immédiat + stock restauré
        const orderAged = await performCartCheckoutAndSignedWebhook(buyerPage, request, fixture.buyer.id, fixture.annonce.id, 15000);
        helper('set_shipping_age', orderAged.subOrderId, 75);
        const stockBeforeAgedRefund = helper('state_snapshot', fixture.seller.id, fixture.annonce.id).stock;

        await buyerPage.goto('/dashboard/remboursements');
        await buyerPage.selectOption('#refund-sc-select', String(orderAged.subOrderId));
        await buyerPage.fill('#refund-code-input', orderAged.deliveryCode);
        await buyerPage.fill('#refund-motif', 'Délai des 72h dépassé sans livraison.');
        await buyerPage.click('#btn-submit-refund');
        await buyerPage.waitForLoadState('networkidle');

        const agedResolved = helper('order_by_id', orderAged.commandeId);
        expect(agedResolved.sous_commande.statut).toBe('remboursee');
        expect(agedResolved.sous_commande.last_remboursement.stripe_refund_id).toMatch(/^re_/);

        const snapAfterAged = helper('state_snapshot', fixture.seller.id, fixture.annonce.id, fixture.buyer.id);
        expect(snapAfterAged.stock).toBe(stockBeforeAgedRefund + 1);
        expect(snapAfterAged.seller_wallet.solde_sequestre).toBe(0);
        expect(snapAfterAged.platform_wallet.fonds_sequestre).toBe(0);
        expect(snapAfterAged.reconcile.ok).toBe(true);
    });

    test('Scénario E : RIB chiffré/masqué, Retraits Vendeur (Approbation/Paiement & Rejet Admin)', async () => {
        const plainRib = 'TG53TG001234567890123456';

        // Vendeur ajoute un RIB -> masqué sur sa page
        await sellerPage.goto('/dashboard/portefeuille');
        await sellerPage.fill('#form-add-rib input[name="titulaire"]', 'Kofi Vendeur');
        await sellerPage.fill('#form-add-rib input[name="nom_banque"]', 'Orabank Togo');
        await sellerPage.fill('#form-add-rib input[name="rib"]', plainRib);
        await sellerPage.fill('#form-add-rib input[name="pays"]', 'Togo');
        await sellerPage.click('#btn-save-rib');
        await sellerPage.waitForLoadState('networkidle');

        const sellerWalletHtml = await sellerPage.content();
        expect(sellerWalletHtml).toContain('3456');
        expect(sellerWalletHtml).not.toContain(plainRib); // Jamais en clair chez le vendeur !

        // Test retrait > solde disponible (30 000) -> refusé
        await sellerPage.selectOption('#withdraw-rib-id', { index: 1 });
        await sellerPage.fill('#withdraw-amount', '95000');
        await sellerPage.click('#btn-request-withdraw');
        await expect(sellerPage.locator('#wallet-disponible')).toContainText('30 000');

        // Retrait valide de 12 000 FCFA
        await sellerPage.selectOption('#withdraw-rib-id', { index: 1 });
        await sellerPage.fill('#withdraw-amount', '12000');
        await sellerPage.click('#btn-request-withdraw');
        await sellerPage.waitForLoadState('networkidle');

        const snapAfterReq = helper('state_snapshot', fixture.seller.id, fixture.annonce.id);
        expect(snapAfterReq.seller_wallet.solde_disponible).toBe(18000);
        expect(snapAfterReq.seller_wallet.solde_retrait_en_cours).toBe(12000);
        const payout1Id = snapAfterReq.latest_payout.id;

        // Modification du RIB bloquée pendant un retrait actif
        await expect(sellerPage.locator('#form-add-rib')).toBeVisible();
        await expect(sellerPage.locator('body')).toContainText(/verrouillées/i);

        // Admin voit le RIB COMPLET déchiffré, approuve puis paie avec référence virement
        await adminPage.goto('/admin/retraits');
        const payoutCard = adminPage.locator(`[data-admin-payout-id="${payout1Id}"]`);
        await expect(payoutCard).toContainText(plainRib);
        await payoutCard.locator(`#btn-approve-payout-${payout1Id}`).click();
        await adminPage.waitForLoadState('networkidle');

        const snapAfterApprove = helper('state_snapshot', fixture.seller.id, fixture.annonce.id);
        expect(snapAfterApprove.platform_wallet.retraits_a_verser).toBe(12000);

        const approvedCard = adminPage.locator(`[data-admin-payout-id="${payout1Id}"]`);
        await approvedCard.locator('input[name="reference_virement"]').fill('VIR-EPSILON-2026-001');
        await approvedCard.locator(`#btn-pay-payout-${payout1Id}`).click();
        await adminPage.waitForLoadState('networkidle');

        const snapAfterPay = helper('state_snapshot', fixture.seller.id, fixture.annonce.id);
        expect(snapAfterPay.seller_wallet.solde_retrait_en_cours).toBe(0);
        expect(snapAfterPay.platform_wallet.retraits_a_verser).toBe(0);
        expect(snapAfterPay.latest_payout.statut).toBe('paye');
        expect(snapAfterPay.reconcile.ok).toBe(true);

        // Rejet Admin d'un second retrait de 8 000 FCFA -> restitution immédiate vers solde_disponible
        await sellerPage.goto('/dashboard/portefeuille');
        await sellerPage.selectOption('#withdraw-rib-id', { index: 1 });
        await sellerPage.fill('#withdraw-amount', '8000');
        await sellerPage.click('#btn-request-withdraw');
        await sellerPage.waitForLoadState('networkidle');

        const payout2Id = helper('state_snapshot', fixture.seller.id, fixture.annonce.id).latest_payout.id;
        await adminPage.goto('/admin/retraits');
        const payoutCard2 = adminPage.locator(`[data-admin-payout-id="${payout2Id}"]`);
        await payoutCard2.locator('input[name="motif_rejet"]').fill('Test rejet admin pour restitution.');
        await payoutCard2.locator(`#btn-reject-payout-${payout2Id}`).click();
        await adminPage.waitForLoadState('networkidle');

        const snapAfterReject = helper('state_snapshot', fixture.seller.id, fixture.annonce.id);
        expect(snapAfterReject.latest_payout.statut).toBe('rejete');
        expect(snapAfterReject.seller_wallet.solde_disponible).toBe(18000);
        expect(snapAfterReject.seller_wallet.solde_retrait_en_cours).toBe(0);
        expect(snapAfterReject.reconcile.ok).toBe(true);
    });

    test('Scénario F : Sidebars par rôle, Journaux, Contrôle IDOR & Réconciliation Finale', async ({ browser }) => {
        const snap = helper('state_snapshot', fixture.seller.id, fixture.annonce.id, fixture.buyer.id);

        // 1. Sidebar Client (Acheteur) : Mes transactions OUI, Portefeuille / Journal portefeuille NON
        await buyerPage.goto('/dashboard/transactions');
        await expect(buyerPage.locator('#nav-link-transactions')).toBeVisible();
        await expect(buyerPage.locator('#nav-link-portefeuille')).toHaveCount(0);
        await expect(buyerPage.locator('#nav-link-portefeuille-journal')).toHaveCount(0);

        // Contrôle IDOR : Acheteur ne peut accéder ni à /dashboard/portefeuille, ni à une écriture vendeur, ni à /admin/*
        const buyerWalletRes = await buyerPage.request.get('/dashboard/portefeuille');
        expect(buyerWalletRes.status()).toBe(403);

        if (snap.seller_first_tx_id) {
            const buyerReadSellerTx = await buyerPage.request.get(`/dashboard/transactions/${snap.seller_first_tx_id}`);
            expect(buyerReadSellerTx.status()).toBe(403);
        }

        // Autre membre ne peut pas voir la transaction de l'acheteur
        if (snap.buyer_first_tx_id) {
            const otherCtx = await browser.newContext();
            const otherPage = await otherCtx.newPage();
            await loginMember(otherPage, fixture.other_user.email, fixture.password);
            const idorRes = await otherPage.request.get(`/dashboard/transactions/${snap.buyer_first_tx_id}`);
            expect(idorRes.status()).toBe(403);
            await otherCtx.close();
        }

        // 2. Sidebar Vendeur : Mes transactions + Portefeuille + Journal du portefeuille
        await sellerPage.goto('/dashboard/portefeuille/journal');
        await expect(sellerPage.locator('#nav-link-transactions')).toBeVisible();
        await expect(sellerPage.locator('#nav-link-portefeuille')).toBeVisible();
        await expect(sellerPage.locator('#nav-link-portefeuille-journal')).toBeVisible();
        await expect(sellerPage.locator('body')).toContainText('EPS-TX-');

        // 3. Sidebar Admin + Portefeuille Epsilon + Réconciliation finale 0 écart
        await adminPage.goto('/admin/portefeuille');
        await expect(adminPage.locator('#admin-nav-portefeuille')).toBeVisible();
        await expect(adminPage.locator('#admin-nav-transactions')).toBeVisible();
        await expect(adminPage.locator('#admin-nav-retraits')).toBeVisible();
        await expect(adminPage.locator('#admin-nav-litiges')).toBeVisible();
        await expect(adminPage.locator('#reconcile-status-badge')).toContainText('Réconciliation : OK (0 écart)');

        await adminPage.goto('/admin/transactions');
        await expect(adminPage.locator('body')).toContainText('EPS-TX-');

        // Vérification finale stricte en ligne de commande
        const reconcileFinal = helper('reconcile');
        expect(reconcileFinal.ok).toBe(true);
        expect(reconcileFinal.discrepancies).toHaveLength(0);
    });
});
