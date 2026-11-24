import { test, expect } from '@playwright/test';
import { execFileSync } from 'node:child_process';
import path from 'node:path';

const helperScript = path.resolve(process.cwd(), 'tests/e2e/helpers/escrow_test_helper.php');

function runHelper(action: string, ...args: (string | number)[]): any {
    const out = execFileSync('php', [helperScript, action, ...args.map(String)], {
        encoding: 'utf-8',
    });
    const lines = out.trim().split(/\r?\n/).filter(Boolean);
    return JSON.parse(lines[lines.length - 1]);
}

test.describe('Flux Standard FedaPay Séquestre, Livraison par Code/QR, Portefeuille Vendeur & Remboursement 72h', () => {
    test.describe.configure({ mode: 'serial' });

    let fixture: {
        vendeur_id: number;
        vendeur_email: string;
        client_id: number;
        client_email: string;
        password: string;
        annonce_id: number;
        initial_stock: number;
        ordered_qty: number;
        expected_total: number;
    };

    let paidSubOrder: {
        id: number;
        delivery_code: string;
        delivery_token: string;
        commande_id: number;
        reference: string;
        fedapay_transaction_id: string;
    };

    test.beforeAll(() => {
        fixture = runHelper('setup');
        expect(fixture.client_id).toBeGreaterThan(0);
        expect(fixture.vendeur_id).toBeGreaterThan(0);
    });

    test.afterAll(() => {
        const cleaned = runHelper('cleanup');
        expect(cleaned.remaining_test_users).toBe(0);
    });

    test('Scénario A : Panier sans sélecteurs -> Paiement direct FedaPay Standard -> Callback approuvé -> E-mail Unique, Stock, Code/QR & Anti-Double Paiement', async ({ page }) => {
        // 1. Connexion du compte client de test
        await page.goto('/login');
        await page.locator('input[name="login"]').first().fill(fixture.client_email);
        await page.locator('input[name="password"]').first().fill(fixture.password);
        await Promise.all([
            page.waitForURL((url) => !url.pathname.endsWith('/login')),
            page.locator('button[type="submit"]').first().click(),
        ]);

        // 2. Ouverture du panier (/dashboard/panier) et vérification de la suppression complète des sélecteurs pays et modes
        await page.goto('/dashboard/panier');
        await expect(page.locator('#select-fedapay-country')).toHaveCount(0);
        await expect(page.locator('#select-fedapay-mode')).toHaveCount(0);
        await expect(page.locator('#summary-total-qty')).toHaveText(String(fixture.ordered_qty));
        await expect(page.locator('#btn-pay-fedapay')).toContainText('Procéder au paiement sécurisé');

        // 3. Clic direct sur le bouton de paiement du panier -> redirection FedaPay standard (sans paramètre 'mode')
        await Promise.all([
            page.waitForURL(/fedapay\.com|\/checkout\/sandbox\/\d+/, { timeout: 30_000 }),
            page.click('#btn-pay-fedapay'),
        ]);

        // Récupérer l'identifiant de la commande en_attente et la transaction FedaPay générée
        const pendingOrder = runHelper('inspect_order', fixture.client_id, fixture.annonce_id);
        expect(pendingOrder.found).toBe(true);
        expect(pendingOrder.statut_paiement).toBe('en_attente');
        expect(pendingOrder.payment_method).toBeNull();
        expect(pendingOrder.fedapay_transaction_id).toBeTruthy();

        const commandeId = pendingOrder.commande_id;
        const txId = String(pendingOrder.fedapay_transaction_id);

        // 4. Retour via le callback FedaPay approuvé (ou approbation Sandbox)
        await page.goto(`/checkout/fedapay/callback/${commandeId}?status=approved&id=${encodeURIComponent(txId)}`);
        await expect(page).toHaveURL(/\/dashboard\/commandes/);
        await expect(page.locator('body')).toContainText('Payée (Sous séquestre)');
        await expect(page.locator('body')).toContainText('E-mail QR envoyé ✓');

        // 5. Vérifications Assertions DB & Backend (statut_paiement = 'payee', stock décrémenté, email_envoye = true, 1 seul email envoyé)
        const orderState = runHelper('inspect_order', fixture.client_id, fixture.annonce_id);
        expect(orderState.found).toBe(true);
        expect(orderState.statut_paiement).toBe('payee');
        expect(orderState.email_envoye).toBe(true);
        expect(orderState.single_email_lock_verified).toBe(true);
        expect(orderState.qr_has_valid_png_base64).toBe(true);
        expect(orderState.annonce_stock).toBe(fixture.initial_stock - fixture.ordered_qty); // 5 - 2 = 3
        expect(orderState.panier_count).toBe(0);
        expect(orderState.vendeur_solde_en_attente).toBe(fixture.expected_total);
        expect(orderState.vendeur_solde_disponible).toBe(0);
        expect(orderState.sous_commande.delivery_code).toMatch(/^\d{6}$/);
        expect(orderState.qr_payload).toContain(`CODE:${orderState.sous_commande.delivery_code}`);

        await expect(page.locator(`[data-delivery-code="${orderState.sous_commande.delivery_code}"]`)).toBeVisible();

        // 6. Protection anti-double paiement : tenter de re-soumettre le paiement pour une commande déjà payée
        const doublePayResp = await page.evaluate(async (cmdId) => {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const res = await fetch('/checkout/fedapay', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify({ commande_id: cmdId }),
            });
            return { status: res.status, data: await res.json() };
        }, commandeId);

        expect(doublePayResp.status).toBe(409);
        expect(doublePayResp.data.message).toContain('Cette commande a déjà été payée');

        paidSubOrder = {
            id: orderState.sous_commande.id,
            delivery_code: orderState.sous_commande.delivery_code,
            delivery_token: orderState.sous_commande.delivery_token,
            commande_id: orderState.commande_id,
            reference: orderState.reference,
            fedapay_transaction_id: String(orderState.fedapay_transaction_id),
        };
    });

    test('Scénario B : Validation chez le Livreur en Mobile 390x844 (Mauvais Code -> code_attempts++, puis Bon Code / Scan QR -> Livraison confirmée ✅ & Déblocage Séquestre + Retrait Vendeur)', async ({ browser }) => {
        expect(paidSubOrder).toBeDefined();

        // 1. Ouvrir l'URL publique GET /livraison/valider/{delivery_token} en émulation mobile 390x844
        const mobileContext = await browser.newContext({
            viewport: { width: 390, height: 844 },
            isMobile: true,
            hasTouch: true,
        });
        const courierPage = await mobileContext.newPage();

        await courierPage.goto(`/livraison/valider/${paidSubOrder.delivery_token}`);
        await expect(courierPage.locator('h1')).toContainText('Confirmation de réception Client');

        const otpBoxes = courierPage.locator('.otp-digit-box');
        await expect(otpBoxes).toHaveCount(6);
        const firstBoxRect = await otpBoxes.first().boundingBox();
        expect(firstBoxRect?.height).toBeGreaterThanOrEqual(50);
        await expect(courierPage.locator('#btn-start-qr-scanner')).toBeVisible();

        // 2. Test d'échec & sécurité : saisir un mauvais code -> message d'erreur + incrémentation de code_attempts
        const wrongCode = paidSubOrder.delivery_code === '000000' ? '999999' : '000000';
        await courierPage.fill('#delivery-code-input', wrongCode);
        await Promise.all([
            courierPage.waitForNavigation(),
            courierPage.click('#btn-submit-delivery-code'),
        ]);

        await expect(courierPage.locator('body')).toContainText('Code de livraison incorrect');
        const afterWrong = runHelper('inspect_suborder', paidSubOrder.id);
        expect(afterWrong.code_attempts).toBe(1);
        expect(afterWrong.statut).toBe('payee');

        // 3. Test de succès : saisie du bon code à 6 chiffres via les 6 cases tactiles et soumission
        const digits = paidSubOrder.delivery_code.split('');
        for (let i = 0; i < 6; i++) {
            await courierPage.locator(`.otp-digit-box[data-otp-index="${i}"]`).fill(digits[i]);
        }
        await expect(courierPage.locator('#delivery-code-input')).toHaveValue(paidSubOrder.delivery_code);

        await Promise.all([
            courierPage.waitForNavigation(),
            courierPage.click('#btn-submit-delivery-code'),
        ]);

        // 4. Vérifications Assertions UI & Base de données
        await expect(courierPage.locator('h2')).toContainText('Livraison confirmée ✅');

        const afterSuccess = runHelper('inspect_suborder', paidSubOrder.id);
        expect(afterSuccess.statut).toBe('livree');
        expect(afterSuccess.delivered_at).not.toBeNull();
        expect(afterSuccess.vendeur_solde_en_attente).toBe(0);
        expect(afterSuccess.vendeur_solde_disponible).toBe(fixture.expected_total);

        await mobileContext.close();

        // 5. Connexion du Vendeur sur /dashboard/portefeuille : enregistrement coordonnée TMoney + Retrait FedaPay
        const sellerContext = await browser.newContext();
        const sellerPage = await sellerContext.newPage();
        await sellerPage.goto('/login');
        await sellerPage.locator('input[name="login"]').first().fill(fixture.vendeur_email);
        await sellerPage.locator('input[name="password"]').first().fill(fixture.password);
        await Promise.all([
            sellerPage.waitForURL((url) => !url.pathname.endsWith('/login')),
            sellerPage.locator('button[type="submit"]').first().click(),
        ]);

        await sellerPage.goto('/dashboard/portefeuille');
        await expect(sellerPage.locator('#wallet-available-balance')).toContainText('30 000');

        await sellerPage.selectOption('#method-type-select', 'tmoney');
        await sellerPage.fill('#method-holder-input', 'Koffi VendeurTest');
        await sellerPage.fill('#method-phone-input', '+22890112233');
        await Promise.all([
            sellerPage.waitForNavigation(),
            sellerPage.click('#btn-save-payout-method'),
        ]);

        await sellerPage.fill('#withdraw-amount-input', String(fixture.expected_total));
        await Promise.all([
            sellerPage.waitForNavigation(),
            sellerPage.click('#btn-withdraw-funds'),
        ]);

        const afterWithdraw = runHelper('inspect_suborder', paidSubOrder.id);
        expect(afterWithdraw.vendeur_solde_disponible).toBe(0);
        expect(afterWithdraw.seller_payouts_count).toBe(1);
        expect(afterWithdraw.last_seller_payout_reference).toBeTruthy();

        await sellerContext.close();
    });

    test('Scénario C : Éligibilité au Remboursement (Règle des 72h : Refus si livrée, Blocage + Compte à rebours si < 72h, Déblocage & Remboursement effectif si > 72h)', async ({ page }) => {
        expect(paidSubOrder).toBeDefined();

        const refundSetup = runHelper(
            'setup_refund_scenarios',
            fixture.client_id,
            fixture.vendeur_id,
            fixture.annonce_id
        );

        // 1. Connecter le client et ouvrir /dashboard/remboursements
        await page.goto('/login');
        await page.locator('input[name="login"]').first().fill(fixture.client_email);
        await page.locator('input[name="password"]').first().fill(fixture.password);
        await Promise.all([
            page.waitForURL((url) => !url.pathname.endsWith('/login')),
            page.locator('button[type="submit"]').first().click(),
        ]);

        await page.goto('/dashboard/remboursements');
        await expect(page.locator('h1')).toContainText('Remboursements & Protection 72h');

        // 2. Tenter de demander le remboursement de la sous-commande déjà marquée 'livree' -> Refusé
        await page.selectOption('#refund-sc-select', String(paidSubOrder.id));
        await page.fill('#refund-code-input', paidSubOrder.delivery_code);
        await page.fill('#refund-phone-input', '+22891223344');
        await Promise.all([
            page.waitForNavigation(),
            page.click('#btn-submit-refund'),
        ]);

        await expect(page.locator('#flash-error')).toHaveAttribute(
            'data-message',
            /Remboursement refusé.*livrée/i
        );

        // 3. Tenter de demander le remboursement de la sous-commande en_livraison depuis < 72h (10h) -> Bloquée + Compte à rebours visible
        await expect(page.locator('.refund-countdown').first()).toBeVisible();
        await page.selectOption('#refund-sc-select', String(refundSetup.sc_recent_id));
        await page.fill('#refund-code-input', refundSetup.sc_recent_code);
        await Promise.all([
            page.waitForNavigation(),
            page.click('#btn-submit-refund'),
        ]);

        await expect(page.locator('#flash-error')).toHaveAttribute(
            'data-message',
            /après 72h/i
        );
        const recentCheck = runHelper('inspect_suborder', refundSetup.sc_recent_id);
        expect(recentCheck.statut).toBe('en_livraison');
        expect(recentCheck.remboursements_count).toBe(0);

        // 4. Demander le remboursement de la sous-commande en_livraison depuis > 72h (75h) -> Éligible & Remboursement effectif
        await page.selectOption('#refund-sc-select', String(refundSetup.sc_expired_id));
        await page.fill('#refund-code-input', refundSetup.sc_expired_code);
        await Promise.all([
            page.waitForNavigation(),
            page.click('#btn-submit-refund'),
        ]);

        await expect(page.locator('#flash-success')).toHaveAttribute(
            'data-message',
            /remboursement de 15 000 FCFA/i
        );

        const expiredCheck = runHelper('inspect_suborder', refundSetup.sc_expired_id);
        expect(expiredCheck.statut).toBe('remboursee');
        expect(expiredCheck.remboursements_count).toBe(1);
        expect(expiredCheck.last_payout_reference).toBeTruthy();
        expect(expiredCheck.annonce_stock).toBe(refundSetup.stock_before_refund + 1);
    });
});
