import { test, expect, BrowserContext, Page, APIRequestContext } from '@playwright/test';
import { execFileSync } from 'child_process';
import * as path from 'path';
import * as fs from 'fs';

const HELPER_PATH = path.resolve(process.cwd(), 'tests/e2e/helpers/escrow_test_helper.php');
const SCREENSHOT_DIR = path.resolve(process.cwd(), 'test-results/glass-shell-audit');

function helper(action: string, ...args: (string | number)[]): any {
    const out = execFileSync('php', [HELPER_PATH, action, ...args.map(String)], {
        encoding: 'utf8',
        maxBuffer: 20 * 1024 * 1024,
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

async function addItemsToCartAndCheckout(
    page: Page,
    request: APIRequestContext,
    buyerId: number,
    annonceIds: number[],
    totalAmount: number
) {
    await page.goto('/');
    for (const id of annonceIds) {
        const resStatus = await page.evaluate(async (adId) => {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const res = await fetch('/panier/ajouter', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
                body: JSON.stringify({ annonce_id: adId, quantite: 1 }),
            });
            return res.status;
        }, id);
        expect([200, 201]).toContain(resStatus);
    }

    await page.goto('/panier');
    await expect(page.locator('#btn-pay-stripe')).toBeVisible();

    const bodyText = await page.locator('body').innerText();
    expect(bodyText).not.toMatch(/fedapay|tmoney|t-money|flooz|mixx|togocel|moov/i);

    await Promise.all([
        page.waitForURL(/^https:\/\/checkout\.stripe\.com\//, { timeout: 25_000 }),
        page.click('#btn-pay-stripe'),
    ]);
    expect(page.url()).toContain('checkout.stripe.com');

    const pendingOrder = helper('latest_commande', buyerId);
    expect(pendingOrder.statut).toBe('en_attente_paiement');

    const pi = helper('create_test_pi', totalAmount);
    expect(pi.payment_intent_id).toMatch(/^pi_/);

    const webhookEvent = {
        id: `evt_multi_${Date.now()}_${pendingOrder.id}`,
        object: 'event',
        type: 'checkout.session.completed',
        data: {
            object: {
                id: pendingOrder.stripe_session_id,
                object: 'checkout.session',
                payment_status: 'paid',
                payment_intent: pi.payment_intent_id,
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

    // Webhook non signé rejeté (400)
    const badRes = await request.post('/stripe/webhook', {
        headers: { 'Content-Type': 'application/json', 'Stripe-Signature': 't=123,v1=invalid' },
        data: payloadJson,
    });
    expect(badRes.status()).toBe(400);

    // Webhook signé -> 200
    const okRes = await request.post('/stripe/webhook', {
        headers: { 'Content-Type': 'application/json', 'Stripe-Signature': signed.header },
        data: payloadJson,
    });
    expect(okRes.status()).toBe(200);

    return {
        order: helper('latest_commande', buyerId),
        payloadJson,
        signedHeader: signed.header as string,
    };
}

test.describe.serial('Epsilon E2E • Validation par Vendeur, Isolation, Libellés & Glass Shell', () => {
    let fixture: any;
    let ctxBuyer: BrowserContext;
    let ctxSellerA: BrowserContext;
    let ctxSellerB: BrowserContext;
    let ctxAdmin: BrowserContext;
    let buyerPage: Page;
    let sellerAPage: Page;
    let sellerBPage: Page;
    let adminPage: Page;

    test.beforeAll(async ({ browser }) => {
        fs.mkdirSync(SCREENSHOT_DIR, { recursive: true });
        fixture = helper('setup');

        ctxBuyer = await browser.newContext();
        ctxSellerA = await browser.newContext();
        ctxSellerB = await browser.newContext();
        ctxAdmin = await browser.newContext();

        buyerPage = await ctxBuyer.newPage();
        sellerAPage = await ctxSellerA.newPage();
        sellerBPage = await ctxSellerB.newPage();
        adminPage = await ctxAdmin.newPage();

        await loginMember(buyerPage, fixture.buyer.email, fixture.password);
        await loginMember(sellerAPage, fixture.seller_a.email, fixture.password);
        await loginMember(sellerBPage, fixture.seller_b.email, fixture.password);
        await loginAdmin(adminPage, fixture.admin.email, fixture.password);
    });

    test.afterAll(async () => {
        await ctxBuyer?.close();
        await ctxSellerA?.close();
        await ctxSellerB?.close();
        await ctxAdmin?.close();

        const cleaned = helper('cleanup');
        expect(cleaned.remaining_test_users).toBe(0);
        expect(cleaned.remaining_test_admins).toBe(0);
        expect(cleaned.reconcile.ok).toBe(true);
    });

    test('1. Panier multi-vendeurs, deux liens distincts, e-mails vendeurs isolés, idempotence & zéro « Colis # »', async ({ request }) => {
        const snapBefore = helper('state_snapshot', fixture.seller_a.id, fixture.seller_b.id, fixture.annonce_a.id, fixture.annonce_b.id, fixture.buyer.id);
        const initialPlatformEscrow = snapBefore.platform_wallet.fonds_sequestre;
        const logStart = helper('log_offset').offset;

        const { order, payloadJson, signedHeader } = await addItemsToCartAndCheckout(
            buyerPage,
            request,
            fixture.buyer.id,
            [fixture.annonce_a.id, fixture.annonce_b.id],
            25000
        );

        expect(order.statut).toBe('payee');
        expect(order.sous_commandes).toHaveLength(2);
        const scA = order.sous_commandes.find((s: any) => s.vendeur_id === fixture.seller_a.id);
        const scB = order.sous_commandes.find((s: any) => s.vendeur_id === fixture.seller_b.id);
        expect(scA).toBeTruthy();
        expect(scB).toBeTruthy();
        expect(scA.delivery_token).toBeTruthy();
        expect(scB.delivery_token).toBeTruthy();
        expect(scA.delivery_token).not.toBe(scB.delivery_token);
        expect(scA.vendeur_notifie_at).toBeTruthy();
        expect(scB.vendeur_notifie_at).toBeTruthy();

        // Idempotence webhook : rejeu 2 fois supplémentaires ne doit envoyer aucun e-mail vendeur en double
        for (let k = 0; k < 2; k++) {
            const r = await request.post('/stripe/webhook', {
                headers: { 'Content-Type': 'application/json', 'Stripe-Signature': signedHeader },
                data: payloadJson,
            });
            expect(r.status()).toBe(200);
        }

        const mails = helper('emails_since', logStart, fixture.seller_a.email, fixture.seller_b.email, fixture.buyer.email);
        expect(mails.buyer_emails).toHaveLength(1);
        expect(mails.seller_a_emails).toHaveLength(1);
        expect(mails.seller_b_emails).toHaveLength(1);

        // Vérifier contenu e-mail Client : QR + codes + aucun Colis #
        const clientBody = mails.buyer_emails[0].body;
        expect(clientBody).toContain(scA.delivery_code);
        expect(clientBody).toContain(scB.delivery_code);
        expect(clientBody).not.toMatch(/Colis\s*#\d+/i);

        // Vérifier isolation stricte e-mail Vendeur A : ses articles + son lien, AUCUN code/QR/contact/article B
        const bodyA = mails.seller_a_emails[0].body;
        expect(bodyA).toContain(fixture.annonce_a.titre);
        expect(bodyA).toContain(scA.delivery_token);
        expect(bodyA).toContain(fixture.buyer.full_name);
        expect(bodyA).toContain('Transmettez ce lien');
        expect(bodyA).not.toContain(fixture.annonce_b.titre);
        expect(bodyA).not.toContain(scB.delivery_token);
        expect(bodyA).not.toContain(scA.delivery_code);
        expect(bodyA).not.toContain(scB.delivery_code);
        expect(bodyA).not.toContain(fixture.buyer.email);
        expect(bodyA).not.toContain(fixture.buyer.telephone);
        expect(bodyA).not.toMatch(/qr-sc-/i);
        expect(bodyA).not.toMatch(/Colis\s*#\d+/i);

        // Vérifier isolation stricte e-mail Vendeur B
        const bodyB = mails.seller_b_emails[0].body;
        expect(bodyB).toContain(fixture.annonce_b.titre);
        expect(bodyB).toContain(scB.delivery_token);
        expect(bodyB).not.toContain(fixture.annonce_a.titre);
        expect(bodyB).not.toContain(scA.delivery_token);
        expect(bodyB).not.toContain(scB.delivery_code);
        expect(bodyB).not.toContain(fixture.buyer.email);
        expect(bodyB).not.toMatch(/Colis\s*#\d+/i);

        // Vérifier /dashboard/commandes client : Reçu PDF & zéro Colis #
        await buyerPage.goto('/dashboard/commandes');
        const buyerCmdText = await buyerPage.locator('body').innerText();
        expect(buyerCmdText).not.toMatch(/Colis\s*#\d+/i);
        const pdfRes = await buyerPage.request.get(`/dashboard/commandes/${order.id}/recu`);
        expect(pdfRes.status()).toBe(200);
        expect((await pdfRes.body()).subarray(0, 4).toString('utf8')).toBe('%PDF');

        // Vérifier soldes séquestre
        const snap = helper('state_snapshot', fixture.seller_a.id, fixture.seller_b.id, fixture.annonce_a.id, fixture.annonce_b.id, fixture.buyer.id);
        expect(snap.wallet_a.solde_sequestre).toBe(15000);
        expect(snap.wallet_b.solde_sequestre).toBe(10000);
        expect(snap.platform_wallet.fonds_sequestre).toBe(initialPlatformEscrow + 25000);
        expect(snap.reconcile.ok).toBe(true);

        (fixture as any).initialPlatformEscrow = initialPlatformEscrow;
        (fixture as any).multiOrder = { order, scA, scB };
    });

    test('2. Page Validation vendeur (Nouveau/Déjà validé), régénération de lien, isolation 403 & page livreur', async ({ browser }) => {
        const { scA, scB } = (fixture as any).multiOrder;

        // Vendeur A voit son lien sous « Nouveau » avec le nom complet de l'acheteur et zéro Colis #
        await sellerAPage.goto('/dashboard/validation');
        await expect(sellerAPage.locator('#nav-link-validation')).toBeVisible();
        const valTextA = await sellerAPage.locator('body').innerText();
        expect(valTextA).toContain(fixture.buyer.full_name);
        expect(valTextA).not.toContain(fixture.annonce_b.titre);
        expect(valTextA).not.toContain(scA.delivery_code);
        expect(valTextA).not.toMatch(/Colis\s*#\d+/i);
        await expect(sellerAPage.locator(`[data-testid="whatsapp-validation-link-${scA.id}"]`)).toBeVisible();

        // Isolation : Vendeur A ne peut jamais régénérer le lien de Vendeur B (403)
        const csrfA = await sellerAPage.locator('meta[name="csrf-token"]').getAttribute('content');
        const idorRegen = await sellerAPage.request.post(`/dashboard/validation/${scB.id}/regenerer-lien`, {
            headers: { 'X-CSRF-TOKEN': csrfA || '', Accept: 'application/json' },
        });
        expect([403, 404]).toContain(idorRegen.status());

        // Régénération du lien pour Vendeur A -> ancien token refusé, nouveau token valide
        const oldTokenA = scA.delivery_token;
        sellerAPage.once('dialog', (d) => d.accept());
        await sellerAPage.click(`[data-testid="regenerate-link-${scA.id}"]`);
        await sellerAPage.waitForLoadState('networkidle');

        const updatedScA = helper('sc_by_id', scA.id);
        expect(updatedScA.delivery_token).toBeTruthy();
        expect(updatedScA.delivery_token).not.toBe(oldTokenA);

        const courierCtx = await browser.newContext({ viewport: { width: 390, height: 844 } });
        const courierPage = await courierCtx.newPage();

        // Ancien lien rejeté sans fuite
        await courierPage.goto(`/livraison/valider/${oldTokenA}`);
        await expect(courierPage.locator('#courier-invalid-card')).toBeVisible();

        // Nouveau lien affiche « Remise à : Paul A. » (Prénom + initiale uniquement, pas de contact)
        await courierPage.goto(`/livraison/valider/${updatedScA.delivery_token}`);
        const courierText = await courierPage.locator('body').innerText();
        expect(courierText).toContain('Remise à : Paul A.');
        expect(courierText).not.toContain('Paul Acheteur');
        expect(courierText).not.toContain(fixture.buyer.email);
        expect(courierText).not.toContain(fixture.buyer.telephone);
        expect(courierText).not.toMatch(/Colis\s*#\d+/i);

        for (let i = 0; i < 6; i++) {
            await courierPage.fill(`#otp-${i}`, scA.delivery_code[i]);
        }
        await courierPage.click('#btn-submit-delivery-code');
        await expect(courierPage.locator('#courier-confirmed-card')).toContainText('Livraison confirmée ✅');

        // Ancien et nouveau token désormais invalides
        await courierPage.goto(`/livraison/valider/${updatedScA.delivery_token}`);
        await expect(courierPage.locator('#courier-invalid-card')).toBeVisible();

        // Passe de « Nouveau » à « Déjà validé » chez Vendeur A
        await sellerAPage.goto('/dashboard/validation?onglet=nouveau');
        await expect(sellerAPage.locator(`[data-validation-sc-id="${scA.id}"]`)).toHaveCount(0);
        await sellerAPage.goto('/dashboard/validation?onglet=valide');
        await expect(sellerAPage.locator(`[data-validation-sc-id="${scA.id}"]`)).toBeVisible();

        // Valider également le colis de Vendeur B pour réconcilier à 0 en séquestre
        await courierPage.goto(`/livraison/valider/${scB.delivery_token}`);
        for (let i = 0; i < 6; i++) {
            await courierPage.fill(`#otp-${i}`, scB.delivery_code[i]);
        }
        await courierPage.click('#btn-submit-delivery-code');
        await expect(courierPage.locator('#courier-confirmed-card')).toBeVisible();

        await courierCtx.close();

        const snap = helper('state_snapshot', fixture.seller_a.id, fixture.seller_b.id, fixture.annonce_a.id, fixture.annonce_b.id, fixture.buyer.id);
        expect(snap.wallet_a.solde_disponible).toBe(15000);
        expect(snap.wallet_b.solde_disponible).toBe(10000);
        expect(snap.platform_wallet.fonds_sequestre).toBe((fixture as any).initialPlatformEscrow);
        expect(snap.reconcile.ok).toBe(true);
    });

    test('3. Remboursement Stripe réel (>= 72h), RIB/Retrait, Admin zéro « Colis # » & réconciliation', async ({ request }) => {
        const { order: orderR } = await addItemsToCartAndCheckout(
            buyerPage,
            request,
            fixture.buyer.id,
            [fixture.annonce_a.id],
            15000
        );
        const scR = orderR.sous_commandes[0];
        helper('set_shipping_age', scR.id, 75);

        await buyerPage.goto('/dashboard/remboursements');
        expect(await buyerPage.locator('body').innerText()).not.toMatch(/Colis\s*#\d+/i);
        await buyerPage.selectOption('#refund-sc-select', String(scR.id));
        await buyerPage.fill('#refund-code-input', scR.delivery_code);
        await buyerPage.fill('#refund-motif', 'Délai 72h dépassé');
        await buyerPage.click('#btn-submit-refund');
        await buyerPage.waitForLoadState('networkidle');

        const scRAfter = helper('sc_by_id', scR.id);
        expect(scRAfter.statut).toBe('remboursee');
        expect(scRAfter.last_remboursement.stripe_refund_id).toMatch(/^re_/);

        // Vendeur A ajoute RIB + retrait bancaire -> Admin approuve + paie
        await sellerAPage.goto('/dashboard/portefeuille');
        await sellerAPage.fill('#form-add-rib input[name="titulaire"]', 'Kofi Alpha');
        await sellerAPage.fill('#form-add-rib input[name="nom_banque"]', 'Orabank Togo');
        await sellerAPage.fill('#form-add-rib input[name="rib"]', 'TG53TG001234567890123456');
        await sellerAPage.fill('#form-add-rib input[name="pays"]', 'Togo');
        await sellerAPage.click('#btn-save-rib');
        await sellerAPage.waitForLoadState('networkidle');

        await sellerAPage.selectOption('#withdraw-rib-id', { index: 1 });
        await sellerAPage.fill('#withdraw-amount', '10000');
        await sellerAPage.click('#btn-request-withdraw');
        await sellerAPage.waitForLoadState('networkidle');

        const payoutId = helper('state_snapshot', fixture.seller_a.id, fixture.seller_b.id, fixture.annonce_a.id, fixture.annonce_b.id, fixture.buyer.id).latest_payout_a.id;

        await adminPage.goto('/admin/retraits');
        await adminPage.click(`#btn-approve-payout-${payoutId}`);
        await adminPage.waitForLoadState('networkidle');
        const payoutCard = adminPage.locator(`[data-admin-payout-id="${payoutId}"]`);
        await payoutCard.locator('input[name="reference_virement"]').fill('VIR-EPSILON-2026-002');
        await payoutCard.locator(`#btn-pay-payout-${payoutId}`).click();
        await adminPage.waitForLoadState('networkidle');

        // Vérifier pages Admin : zéro Colis # + Réconciliation OK
        await adminPage.goto('/admin/litiges');
        expect(await adminPage.locator('body').innerText()).not.toMatch(/Colis\s*#\d+/i);
        await adminPage.goto('/admin/transactions');
        expect(await adminPage.locator('body').innerText()).not.toMatch(/Colis\s*#\d+/i);
        await adminPage.goto('/admin/portefeuille');
        await expect(adminPage.locator('#reconcile-status-badge')).toContainText('Réconciliation : OK (0 écart)');
    });

    test('4. Audit Glass Shell : Clair & Sombre à 375px / 768px / 1440px, tiroir mobile & captures', async () => {
        const viewports = [
            { name: '375', width: 375, height: 812 },
            { name: '768', width: 768, height: 1024 },
            { name: '1440', width: 1440, height: 900 },
        ];

        const surfaces: Array<{ role: string; page: Page; url: string; themeKey: string; sidebarId: string; menuBtnId: string }> = [
            { role: 'client', page: buyerPage, url: '/dashboard/commandes', themeKey: 'epsilon_client_theme', sidebarId: '#member-sidebar', menuBtnId: '#member-mobile-menu-btn' },
            { role: 'vendeur', page: sellerAPage, url: '/dashboard/validation', themeKey: 'epsilon_client_theme', sidebarId: '#member-sidebar', menuBtnId: '#member-mobile-menu-btn' },
            { role: 'admin', page: adminPage, url: '/admin/portefeuille', themeKey: 'epsilon_admin_theme', sidebarId: '#admin-sidebar', menuBtnId: '#admin-mobile-menu-btn' },
        ];

        for (const s of surfaces) {
            for (const theme of ['dark', 'light']) {
                for (const vp of viewports) {
                    await s.page.setViewportSize({ width: vp.width, height: vp.height });
                    await s.page.goto(s.url);
                    await s.page.evaluate(({ key, mode }) => {
                        try { localStorage.setItem(key, mode); } catch (e) {}
                    }, { key: s.themeKey, mode: theme });
                    await s.page.reload({ waitUntil: 'networkidle' });
                    await s.page.waitForTimeout(350);

                    await expect(s.page.locator('#epsilon-glass-shell')).toBeVisible();

                    // Aucun défilement horizontal
                    const overflow = await s.page.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth + 2);
                    expect(overflow).toBe(false);

                    // Aucun flou imbriqué sur les cartes de niveau 1
                    const cardHasNestedBlur = await s.page.evaluate(() => {
                        const card = document.querySelector('.shell-card');
                        if (!card) return false;
                        const bf = getComputedStyle(card).backdropFilter || '';
                        return bf !== '' && bf !== 'none';
                    });
                    expect(cardHasNestedBlur).toBe(false);

                    // Test ouverture / fermeture du tiroir sidebar sur mobile & tablette (< 1024px)
                    if (vp.width < 1024) {
                        const sidebar = s.page.locator(s.sidebarId);
                        await s.page.click(s.menuBtnId);
                        await s.page.waitForTimeout(350);
                        await expect(sidebar).not.toHaveClass(/-translate-x-\[115%\]/);
                        const closeBtn = sidebar.locator('button[aria-label*="Fermer"]');
                        await closeBtn.click();
                        await s.page.waitForTimeout(350);
                        await expect(sidebar).toHaveClass(/-translate-x-\[115%\]/);
                    }

                    await s.page.screenshot({
                        path: path.join(SCREENSHOT_DIR, `${s.role}-${theme}-${vp.name}.png`),
                        fullPage: false,
                    });
                }
            }
        }

        const reconcile = helper('reconcile');
        expect(reconcile.ok).toBe(true);
    });
});
