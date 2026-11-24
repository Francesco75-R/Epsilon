import { test, expect, chromium, BrowserContext, Page, APIRequestContext } from '@playwright/test';
import { execFileSync } from 'child_process';
import * as path from 'path';
import * as fs from 'fs';
import * as os from 'os';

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

test.describe.serial('Epsilon E2E • Zoom, Copie, Mes infos/RIB auto, Scanner QR caméra & Audit Glass Shell', () => {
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

    test('1. Panier multi-vendeurs, e-mails fiables (échec -> null, succès -> timestamp), copie lien HTTP/HTTPS & throttle renvoi', async ({ request }) => {
        // Client ne voit pas « Mes infos » et reçoit 403 dessus ; Vendeur sans RIB voit l'alerte
        await buyerPage.goto('/dashboard/commandes');
        await expect(buyerPage.locator('#nav-link-mes-infos')).toHaveCount(0);
        const clientMesInfosRes = await buyerPage.request.get('/dashboard/mes-infos');
        expect(clientMesInfosRes.status()).toBe(403);

        await sellerAPage.goto('/dashboard/validation');
        await expect(sellerAPage.locator('#nav-link-mes-infos')).toBeVisible();
        await expect(sellerAPage.locator('#sidebar-mes-infos-rib-badge')).toBeVisible();
        await expect(sellerAPage.locator('#banner-missing-rib-validation')).toBeVisible();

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
        expect(scA?.delivery_token).toBeTruthy();
        expect(scB?.delivery_token).toBeTruthy();
        expect(scA.delivery_token).not.toBe(scB.delivery_token);
        expect(scA.vendeur_notifie_at).toBeTruthy();
        expect(scB.vendeur_notifie_at).toBeTruthy();

        // Idempotence webhook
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

        // Résilience envoi mail : en cas d'échec, vendeur_notifie_at reste null ; après succès, timbré & idempotent
        const resLog = helper('test_mail_failure_resilience', scA.id);
        expect(resLog.failed_result).toBe(false);
        expect(resLog.notifie_after_fail).toBeNull();
        expect(resLog.recovered_result).toBe(true);
        expect(resLog.notifie_after_recover).toBeTruthy();
        expect(resLog.idempotent_result).toBe(false);

        // Vérifier contenu e-mail Vendeur A (lien direct texte + bouton, aucun code client ni article B)
        const bodyA = mails.seller_a_emails[0].body;
        expect(bodyA).toContain(fixture.annonce_a.titre);
        expect(bodyA).toContain(scA.delivery_token);
        expect(bodyA).toContain(fixture.buyer.full_name);
        expect(bodyA).not.toContain(fixture.annonce_b.titre);
        expect(bodyA).not.toContain(scA.delivery_code);
        expect(bodyA).not.toMatch(/Colis\s*#\d+/i);

        // Copier le lien avec et sans navigator.clipboard
        await sellerAPage.goto('/dashboard/validation');
        const copyBtn = sellerAPage.locator(`[data-testid="copy-validation-link-${scA.id}"]`);
        await expect(copyBtn).toBeVisible();
        const dataLien = await copyBtn.getAttribute('data-lien');
        expect(dataLien).toContain(`/livraison/valider/${scA.delivery_token}`);

        // Simulation absence de navigator.clipboard (HTTP non sécurisé) -> copier.js ne plante pas et affiche feedback/modal
        await sellerAPage.evaluate(() => {
            Object.defineProperty(navigator, 'clipboard', { value: undefined, configurable: true });
        });
        await copyBtn.click();
        const afterCopyText = await sellerAPage.locator('body').innerText();
        expect(afterCopyText).toMatch(/Lien copié|Copier manuellement ce lien/i);
        const closeCopyModalBtn = sellerAPage.locator('#epsilon-manual-copy-modal button:has-text("Fermer")');
        if (await closeCopyModalBtn.count()) {
            await closeCopyModalBtn.first().click();
        }

        // Simulation Clipboard API active via mock léger -> écrit le lien exact & bascule le libellé "✅"
        await sellerAPage.reload({ waitUntil: 'networkidle' });
        await sellerAPage.evaluate(() => {
            (window as any).__copiedClip = '';
            Object.defineProperty(navigator, 'clipboard', {
                value: {
                    writeText: async (txt: string) => { (window as any).__copiedClip = txt; },
                },
                configurable: true,
            });
            Object.defineProperty(window, 'isSecureContext', { value: true, configurable: true });
        });
        await sellerAPage.locator(`[data-testid="copy-validation-link-${scA.id}"]`).click();
        await sellerAPage.waitForTimeout(150);
        const writtenClip = await sellerAPage.evaluate(() => (window as any).__copiedClip);
        expect(writtenClip).toContain(scA.delivery_token);

        // Renvoyer l'e-mail (1er OK -> 2e immédiat bloqué 1/min)
        const resendOffset = helper('log_offset').offset;
        await sellerAPage.click(`[data-testid="resend-email-${scA.id}"]`);
        await sellerAPage.waitForLoadState('networkidle');
        const resendMails = helper('emails_since', resendOffset, fixture.seller_a.email, '', '');
        expect(resendMails.seller_a_emails).toHaveLength(1);

        const csrfA = await sellerAPage.locator('meta[name="csrf-token"]').getAttribute('content');
        const secondResend = await sellerAPage.request.post(`/dashboard/validation/${scA.id}/renvoyer-email`, {
            headers: { 'X-CSRF-TOKEN': csrfA || '', Accept: 'application/json' },
        });
        expect(secondResend.status()).toBe(429);

        // Recu PDF & zéro Colis # côté client
        await buyerPage.goto('/dashboard/commandes');
        expect(await buyerPage.locator('body').innerText()).not.toMatch(/Colis\s*#\d+/i);
        const pdfRes = await buyerPage.request.get(`/dashboard/commandes/${order.id}/recu`);
        expect(pdfRes.status()).toBe(200);
        expect((await pdfRes.body()).subarray(0, 4).toString('utf8')).toBe('%PDF');

        (fixture as any).multiOrder = { order, scA, scB };
    });

    test('2. Mes infos (mot de passe requis), Virements automatiques avec/sans RIB, snapshot figé, paiement & rejet Admin', async ({ browser, request }) => {
        const { scA, scB } = (fixture as any).multiOrder;

        // Vendeur A renseigne son RIB dans Mes infos -> mauvais mot de passe refusé, bon mot de passe accepté
        await sellerAPage.goto('/dashboard/mes-infos');
        await expect(sellerAPage.locator('#mes-infos-rib-status')).toContainText('RIB manquant');

        await sellerAPage.fill('#form-mes-infos-rib input[name="titulaire"]', 'Kofi Alpha');
        await sellerAPage.fill('#form-mes-infos-rib input[name="nom_banque"]', 'Orabank Togo');
        await sellerAPage.fill('#form-mes-infos-rib input[name="rib"]', 'TG53TG001234567890123456');
        await sellerAPage.fill('#form-mes-infos-rib input[name="pays"]', 'Togo');
        await sellerAPage.fill('#form-mes-infos-rib input[name="current_password"]', 'MauvaisMdp999!');
        await sellerAPage.click('#btn-save-mes-infos-rib');
        await sellerAPage.waitForLoadState('networkidle');
        await expect(sellerAPage.locator('#mes-infos-rib-status')).toContainText('RIB manquant');

        const ribMailOffset = helper('log_offset').offset;
        await sellerAPage.fill('#form-mes-infos-rib input[name="titulaire"]', 'Kofi Alpha');
        await sellerAPage.fill('#form-mes-infos-rib input[name="nom_banque"]', 'Orabank Togo');
        await sellerAPage.fill('#form-mes-infos-rib input[name="rib"]', 'TG53TG001234567890123456');
        await sellerAPage.fill('#form-mes-infos-rib input[name="pays"]', 'Togo');
        await sellerAPage.fill('#form-mes-infos-rib input[name="current_password"]', fixture.password);
        await sellerAPage.click('#btn-save-mes-infos-rib');
        await sellerAPage.waitForLoadState('networkidle');

        await expect(sellerAPage.locator('#mes-infos-rib-status')).toContainText('RIB renseigné');
        await expect(sellerAPage.locator('#sidebar-mes-infos-rib-badge')).toHaveCount(0);
        expect(await sellerAPage.locator('body').innerText()).toContain('•••• 3456');
        expect(await sellerAPage.locator('body').innerText()).not.toContain('TG53TG001234567890123456');

        const ribMails = helper('emails_since', ribMailOffset, fixture.seller_a.email, '', '');
        expect(ribMails.seller_a_emails.length).toBeGreaterThanOrEqual(1);

        // Vendeur A régénère le lien scA ; Livreur valide scA -> Auto Payout + VirementEnCoursMail (pas encore « versés »)
        await sellerAPage.goto('/dashboard/validation');
        sellerAPage.once('dialog', (d) => d.accept());
        await sellerAPage.click(`[data-testid="regenerate-link-${scA.id}"]`);
        await sellerAPage.waitForLoadState('networkidle');
        const updatedScA = helper('sc_by_id', scA.id);

        const courierCtx = await browser.newContext({ viewport: { width: 390, height: 844 } });
        const courierPage = await courierCtx.newPage();

        const autoMailOffset = helper('log_offset').offset;
        await courierPage.goto(`/livraison/valider/${updatedScA.delivery_token}`);
        for (let i = 0; i < 6; i++) {
            await courierPage.fill(`#otp-${i}`, scA.delivery_code[i]);
        }
        await courierPage.click('#btn-submit-delivery-code');
        await expect(courierPage.locator('#courier-confirmed-card')).toContainText('Livraison confirmée ✅');

        const scAAfter = helper('sc_by_id', scA.id);
        expect(scAAfter.statut).toBe('livree');
        expect(scAAfter.auto_payout).toBeTruthy();
        expect(scAAfter.auto_payout.auto).toBe(true);
        expect(scAAfter.auto_payout.statut).toBe('demande');
        expect(scAAfter.auto_payout.rib_snapshot).toBe('TG53TG001234567890123456');
        expect(scAAfter.virement_en_cours_notifie_at).toBeTruthy();

        const autoMails = helper('emails_since', autoMailOffset, fixture.seller_a.email, '', '');
        expect(autoMails.seller_a_emails).toHaveLength(1);
        expect(autoMails.seller_a_emails[0].subject).toMatch(/Virement en cours/i);
        expect(autoMails.seller_a_emails[0].body).not.toMatch(/ont été versés/i);

        // Vendeur B SANS RIB valide scB -> pas d'auto payout, solde disponible = 10000, mail invitant à ajouter RIB
        const bMailOffset = helper('log_offset').offset;
        await courierPage.goto(`/livraison/valider/${scB.delivery_token}`);
        for (let i = 0; i < 6; i++) {
            await courierPage.fill(`#otp-${i}`, scB.delivery_code[i]);
        }
        await courierPage.click('#btn-submit-delivery-code');
        await expect(courierPage.locator('#courier-confirmed-card')).toBeVisible();
        await courierCtx.close();

        const scBAfter = helper('sc_by_id', scB.id);
        expect(scBAfter.auto_payout).toBeNull();
        const bMails = helper('emails_since', bMailOffset, '', fixture.seller_b.email, '');
        expect(bMails.seller_b_emails).toHaveLength(1);
        expect(bMails.seller_b_emails[0].body).toMatch(/Mes infos/i);

        // Vendeur A modifie son RIB malgré le virement en cours -> autorisé, mais snapshot du virement existant reste figé !
        await sellerAPage.waitForTimeout(1100);
        await sellerAPage.goto('/dashboard/mes-infos');
        const detailsUpdate = sellerAPage.locator('details:has(form[data-testid^="form-update-rib-"])').first();
        await detailsUpdate.locator('summary').click();
        await detailsUpdate.locator('input[name="rib"]').fill('TG99TG009999888877776666');
        await detailsUpdate.locator('input[name="current_password"]').fill(fixture.password);
        await detailsUpdate.locator('button[type="submit"]').click();
        await sellerAPage.waitForLoadState('networkidle');
        expect(await sellerAPage.locator('body').innerText()).toContain('•••• 6666');

        const scACheckSnapshot = helper('sc_by_id', scA.id);
        expect(scACheckSnapshot.auto_payout.rib_snapshot).toBe('TG53TG001234567890123456');

        // Admin Retraits voit Auto + RIB complet + badge « RIB modifié » et paie -> VirementEffectueMail (1 fois)
        const payoutId = scACheckSnapshot.auto_payout.id;
        await adminPage.goto('/admin/retraits');
        const payoutCard = adminPage.locator(`[data-admin-payout-id="${payoutId}"]`);
        await expect(payoutCard).toBeVisible();
        const cardText = await payoutCard.innerText();
        expect(cardText).toMatch(/Auto/i);
        expect(cardText).toContain('TG53TG001234567890123456');
        expect(cardText).toMatch(/RIB modifié/i);

        const payMailOffset = helper('log_offset').offset;
        await adminPage.click(`#btn-approve-payout-${payoutId}`);
        await adminPage.waitForLoadState('networkidle');
        await adminPage.locator(`[data-admin-payout-id="${payoutId}"] input[name="reference_virement"]`).fill('VIR-AUTO-E2E-001');
        await adminPage.locator(`#btn-pay-payout-${payoutId}`).click();
        await adminPage.waitForLoadState('networkidle');

        const paidMails = helper('emails_since', payMailOffset, fixture.seller_a.email, '', '');
        expect(paidMails.seller_a_emails).toHaveLength(1);
        expect(paidMails.seller_a_emails[0].subject).toMatch(/Virement bancaire effectué/i);
        expect(paidMails.seller_a_emails[0].body).toContain('VIR-AUTO-E2E-001');
        expect(helper('sc_by_id', scA.id).auto_payout.notification_payee_at).toBeTruthy();

        // Commande 2 Vendeur A -> Auto payout puis Rejet Admin -> fonds rendus au solde disponible + email court
        const { order: order2 } = await addItemsToCartAndCheckout(
            buyerPage,
            request,
            fixture.buyer.id,
            [fixture.annonce_a.id],
            15000
        );
        const scA2 = order2.sous_commandes[0];
        const rejCtx = await browser.newContext();
        const rejPage = await rejCtx.newPage();
        await rejPage.goto(`/livraison/valider/${scA2.delivery_token}`);
        for (let i = 0; i < 6; i++) await rejPage.fill(`#otp-${i}`, scA2.delivery_code[i]);
        await rejPage.click('#btn-submit-delivery-code');
        await expect(rejPage.locator('#courier-confirmed-card')).toBeVisible();
        await rejCtx.close();

        const payout2Id = helper('sc_by_id', scA2.id).auto_payout.id;
        const rejectMailOffset = helper('log_offset').offset;
        await adminPage.goto('/admin/retraits');
        const rejectCard = adminPage.locator(`[data-admin-payout-id="${payout2Id}"]`);
        await rejectCard.locator('input[name="motif_rejet"]').fill('IBAN temporairement indisponible');
        await rejectCard.locator(`#btn-reject-payout-${payout2Id}`).click();
        await adminPage.waitForLoadState('networkidle');

        const snapAfterReject = helper('state_snapshot', fixture.seller_a.id, fixture.seller_b.id, fixture.annonce_a.id, fixture.annonce_b.id, fixture.buyer.id);
        expect(snapAfterReject.wallet_a.solde_disponible).toBe(15000);
        expect(snapAfterReject.wallet_a.solde_retrait_en_cours).toBe(0);
        const rejMails = helper('emails_since', rejectMailOffset, fixture.seller_a.email, '', '');
        expect(rejMails.seller_a_emails).toHaveLength(1);
        expect(rejMails.seller_a_emails[0].subject).toMatch(/Virement rejeté/i);
        expect(rejMails.seller_a_emails[0].body).toContain('IBAN temporairement indisponible');
        expect(snapAfterReject.reconcile.ok).toBe(true);
    });

    test('3. Scanner QR caméra local (Permissions-Policy, fake stream Chrome, refus caméra, code masqué côté vendeur) + Remboursement 72h', async ({ request }) => {
        const baseURL = process.env.APP_URL || 'http://epsilon.local';

        // Permissions-Policy HTTP header vérifié
        const hdrRes = await request.get('/');
        expect(hdrRes.headers()['permissions-policy'] || '').toContain('camera=(self)');

        const { order: orderCam } = await addItemsToCartAndCheckout(
            buyerPage,
            request,
            fixture.buyer.id,
            [fixture.annonce_a.id],
            15000
        );
        const scCam = orderCam.sous_commandes[0];

        // En contexte HTTP non sécurisé (http://epsilon.local sans flag), le scanner affiche le message HTTPS clair + fallback
        await sellerAPage.goto('/dashboard/validation');
        await sellerAPage.click(`[data-testid="scanner-qr-sc-${scCam.id}"]`);
        await sellerAPage.click('#eps-scanner-allow-btn');
        await expect(sellerAPage.locator('#eps-scanner-error-screen')).toContainText(/HTTPS/i);
        await sellerAPage.click('#eps-scanner-close-btn');

        // Chrome fake camera via launchPersistentContext (requis par Chrome pour --unsafely-treat-insecure-origin-as-secure)
        const camUserDir = fs.mkdtempSync(path.join(os.tmpdir(), 'epsilon-pw-cam-'));
        const camCtx = await chromium.launchPersistentContext(camUserDir, {
            channel: 'chrome',
            headless: true,
            baseURL,
            args: [
                '--use-fake-device-for-media-stream',
                '--use-fake-ui-for-media-stream',
                `--unsafely-treat-insecure-origin-as-secure=${baseURL}`,
            ],
        });

        try {
            const camSellerPage = await camCtx.newPage();
            await loginMember(camSellerPage, fixture.seller_a.email, fixture.password);
            await camSellerPage.goto('/dashboard/validation');

            // Vérifier absence de CDN html5-qrcode
            const htmlContent = await camSellerPage.content();
            expect(htmlContent).not.toContain('html5-qrcode');

            // Cliquer "Scanner le QR du client" -> écran pré-permission
            await camSellerPage.click(`[data-testid="scanner-qr-sc-${scCam.id}"]`);
            await expect(camSellerPage.locator('#eps-scanner-pre-screen')).toBeVisible();
            await expect(camSellerPage.locator('#eps-scanner-allow-btn')).toBeVisible();

            // Autoriser caméra -> stream actif détecté
            await camSellerPage.click('#eps-scanner-allow-btn');
            await expect(camSellerPage.locator('#eps-scanner-live-screen')).toBeVisible();
            const isTrackLive = await camSellerPage.evaluate(() => {
                const video = document.getElementById('eps-scanner-video') as HTMLVideoElement | null;
                const stream = video?.srcObject as MediaStream | null;
                return Boolean(stream && stream.getVideoTracks().some((tr) => tr.readyState === 'live'));
            });
            expect(isTrackLive).toBe(true);

            // QR invalide ignoré (non-6 chiffres)
            await camSellerPage.evaluate(() => (window as any).EpsilonScanner.testDecodeRaw('https://not-a-code.test'));
            await expect(camSellerPage.locator('#eps-scanner-invalid-warn')).toBeVisible();

            // QR valide (6 chiffres) -> tracks arrêtés, écran confirmation affiché, JAMAIS de soumission auto, code NON affiché au vendeur !
            await camSellerPage.evaluate((code) => (window as any).EpsilonScanner.testDecodeRaw(code), scCam.delivery_code);
            await expect(camSellerPage.locator('#eps-scanner-confirm-screen')).toBeVisible();
            const modalText = await camSellerPage.locator('#eps-qr-scanner-modal').innerText();
            expect(modalText).not.toContain(scCam.delivery_code);

            const tracksStoppedAfterScan = await camSellerPage.evaluate(() => {
                const video = document.getElementById('eps-scanner-video') as HTMLVideoElement | null;
                return !video || video.srcObject === null;
            });
            expect(tracksStoppedAfterScan).toBe(true);

            // Cliquer Valider -> confirme la sous-commande & redirige vers « Déjà validé »
            await Promise.all([
                camSellerPage.waitForURL(/onglet=valide/),
                camSellerPage.click('#eps-scanner-confirm-submit'),
            ]);
            expect(helper('sc_by_id', scCam.id).statut).toBe('livree');

            // Test refus caméra / erreur propre côté livreur + bouton fallback manuel
            const { order: orderCourier } = await addItemsToCartAndCheckout(
                buyerPage,
                request,
                fixture.buyer.id,
                [fixture.annonce_b.id],
                10000
            );
            const scCourier = orderCourier.sous_commandes[0];

            const courierCamPage = await camCtx.newPage();
            await courierCamPage.goto(`/livraison/valider/${scCourier.delivery_token}`);
            await courierCamPage.evaluate(() => {
                Object.defineProperty(navigator.mediaDevices, 'getUserMedia', {
                    configurable: true,
                    value: async () => {
                        const err: any = new Error('Permission denied');
                        err.name = 'NotAllowedError';
                        throw err;
                    },
                });
            });
            await courierCamPage.click('#btn-start-qr');
            await courierCamPage.click('#eps-scanner-allow-btn');
            await expect(courierCamPage.locator('#eps-scanner-error-screen')).toBeVisible();
            await courierCamPage.click('#eps-scanner-manual-btn');
            await expect(courierCamPage.locator('#eps-qr-scanner-modal')).toBeHidden();

            // Puis test OTP rempli par scanner sans auto-submit -> validation manuelle
            await courierCamPage.evaluate((code) => {
                (window as any).EpsilonScanner.open({
                    mode: 'otp',
                    onCode: function (c: string) {
                        c.split('').forEach((d: string, k: number) => {
                            const el = document.getElementById('otp-' + k) as HTMLInputElement | null;
                            if (el) el.value = d;
                        });
                        const hid = document.getElementById('hidden-delivery-code') as HTMLInputElement | null;
                        if (hid) hid.value = c;
                    },
                });
                (window as any).EpsilonScanner.testDecodeRaw(code);
            }, scCourier.delivery_code);
            await expect(courierCamPage.locator('#btn-submit-delivery-code')).toBeVisible();
            await courierCamPage.click('#btn-submit-delivery-code');
            await expect(courierCamPage.locator('#courier-confirmed-card')).toBeVisible();
        } finally {
            await camCtx.close();
            fs.rmSync(camUserDir, { recursive: true, force: true });
        }

        // Remboursement >= 72h Stripe réel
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
        await buyerPage.selectOption('#refund-sc-select', String(scR.id));
        await buyerPage.fill('#refund-code-input', scR.delivery_code);
        await buyerPage.fill('#refund-motif', 'Délai 72h dépassé');
        await buyerPage.click('#btn-submit-refund');
        await buyerPage.waitForLoadState('networkidle');

        const scRAfter = helper('sc_by_id', scR.id);
        expect(scRAfter.statut).toBe('remboursee');
        expect(scRAfter.last_remboursement.stripe_refund_id).toMatch(/^re_/);
    });

    test('4. Audit Zoom CSS, reduced-motion, Glass Shell Clair & Sombre à 375px / 768px / 1440px & captures', async () => {
        // Test zoom hover à 1440px (pointer: fine) + reduced-motion + zéro scale sur #epsilon-glass-shell
        await sellerAPage.setViewportSize({ width: 1440, height: 900 });
        await sellerAPage.goto('/dashboard/mes-infos');

        const btn = sellerAPage.locator('#btn-save-mes-infos-rib');
        await btn.hover();
        await sellerAPage.waitForTimeout(260);
        const btnTransform = await btn.evaluate((el) => getComputedStyle(el).transform);
        expect(btnTransform).not.toBe('none');

        const shellTransform = await sellerAPage.locator('#epsilon-glass-shell').evaluate((el) => getComputedStyle(el).transform);
        expect(shellTransform).toBe('none');

        await sellerAPage.emulateMedia({ reducedMotion: 'reduce' });
        const reducedDur = await btn.evaluate((el) => getComputedStyle(el).transitionDuration);
        expect(reducedDur).toMatch(/^0(\.0+)?s$/);
        await sellerAPage.emulateMedia({ reducedMotion: 'no-preference' });

        const viewports = [
            { name: '375', width: 375, height: 812 },
            { name: '768', width: 768, height: 1024 },
            { name: '1440', width: 1440, height: 900 },
        ];

        const surfaces: Array<{ role: string; page: Page; url: string; themeKey: string; sidebarId: string; menuBtnId: string }> = [
            { role: 'client-commandes', page: buyerPage, url: '/dashboard/commandes', themeKey: 'epsilon_client_theme', sidebarId: '#member-sidebar', menuBtnId: '#member-mobile-menu-btn' },
            { role: 'vendeur-validation', page: sellerAPage, url: '/dashboard/validation', themeKey: 'epsilon_client_theme', sidebarId: '#member-sidebar', menuBtnId: '#member-mobile-menu-btn' },
            { role: 'vendeur-mes-infos', page: sellerAPage, url: '/dashboard/mes-infos', themeKey: 'epsilon_client_theme', sidebarId: '#member-sidebar', menuBtnId: '#member-mobile-menu-btn' },
            { role: 'vendeur-portefeuille', page: sellerAPage, url: '/dashboard/portefeuille', themeKey: 'epsilon_client_theme', sidebarId: '#member-sidebar', menuBtnId: '#member-mobile-menu-btn' },
            { role: 'admin-retraits', page: adminPage, url: '/admin/retraits', themeKey: 'epsilon_admin_theme', sidebarId: '#admin-sidebar', menuBtnId: '#admin-mobile-menu-btn' },
            { role: 'admin-portefeuille', page: adminPage, url: '/admin/portefeuille', themeKey: 'epsilon_admin_theme', sidebarId: '#admin-sidebar', menuBtnId: '#admin-mobile-menu-btn' },
        ];

        for (const s of surfaces) {
            for (const theme of ['dark', 'light']) {
                for (const vp of viewports) {
                    await s.page.setViewportSize({ width: vp.width, height: vp.height });
                    await s.page.goto(s.url);
                    await s.page.evaluate(({ key, mode }) => {
                        try { localStorage.setItem(key, mode); } catch (e) { }
                    }, { key: s.themeKey, mode: theme });
                    await s.page.reload({ waitUntil: 'networkidle' });
                    await s.page.waitForTimeout(250);

                    await expect(s.page.locator('#epsilon-glass-shell')).toBeVisible();

                    const overflow = await s.page.evaluate(() => document.documentElement.scrollWidth > document.documentElement.clientWidth + 2);
                    expect(overflow).toBe(false);

                    const cardHasNestedBlur = await s.page.evaluate(() => {
                        const card = document.querySelector('.shell-card');
                        if (!card) return false;
                        const bf = getComputedStyle(card).backdropFilter || '';
                        return bf !== '' && bf !== 'none';
                    });
                    expect(cardHasNestedBlur).toBe(false);

                    if (vp.width < 1024) {
                        const sidebar = s.page.locator(s.sidebarId);
                        await s.page.click(s.menuBtnId);
                        await expect(sidebar).not.toHaveClass(/-translate-x-\[115%\]/);
                        const closeBtn = sidebar.locator('button[aria-label*="Fermer"]');
                        await closeBtn.click();
                        await expect(sidebar).toHaveClass(/-translate-x-\[115%\]/);
                    }

                    // Captures ciblées à 375 et 1440 pour revue visuelle Impeccable
                    if (vp.width === 375 || vp.width === 1440) {
                        await s.page.screenshot({
                            path: path.join(SCREENSHOT_DIR, `${s.role}-${theme}-${vp.name}.png`),
                            fullPage: false,
                        });
                    }
                }
            }
        }

        const reconcile = helper('reconcile');
        expect(reconcile.ok).toBe(true);
    });
});
