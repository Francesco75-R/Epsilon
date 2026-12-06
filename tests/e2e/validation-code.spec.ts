import { test, expect, Page } from '@playwright/test';
import { execFileSync } from 'child_process';
import * as path from 'path';

const HELPER_PATH = path.resolve(process.cwd(), 'tests/e2e/helpers/escrow_test_helper.php');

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

test.setTimeout(180_000);

test.describe.serial('Validation code livraison', () => {
    let fixture: any;
    let deliveryUrl: string;

    test.beforeAll(async ({ browser }) => {
        fixture = helper('setup');
        const context = await browser.newContext();
        const page = await context.newPage();

        await loginMember(page, fixture.buyer.email, fixture.password);
        await page.goto('/');
        await page.evaluate(async (adId) => {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            await fetch('/panier/ajouter', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
                body: JSON.stringify({ annonce_id: adId, quantite: 1 }),
            });
        }, fixture.annonce_a.id);

        await page.goto('/panier');
        await page.click('#btn-pay-stripe');
        await page.waitForTimeout(3000);

        const order = helper('latest_commande', fixture.buyer.id);
        const pi = helper('create_test_pi', 15000);
        const webhookEvent = {
            id: `evt_validation_code_${Date.now()}`,
            object: 'event',
            type: 'checkout.session.completed',
            data: {
                object: {
                    object: 'checkout.session',
                    payment_status: 'paid',
                    client_reference_id: order.reference,
                    metadata: { commande_id: String(order.id), reference: order.reference },
                },
            },
        };
        const payload = Buffer.from(JSON.stringify(webhookEvent)).toString('base64');
        const signed = helper('sign_webhook', payload);

        await page.request.post('/stripe/webhook', {
            headers: { 'Content-Type': 'application/json', 'Stripe-Signature': signed.header },
            data: JSON.stringify(webhookEvent),
        });

        const paidOrder = helper('latest_commande', fixture.buyer.id);
        const subOrder = paidOrder.sous_commandes[0];
        helper('set_shipping_age', subOrder.id, 1);
        deliveryUrl = `/livraison/valider/${subOrder.delivery_token}`;
        await context.close();
        expect(pi.payment_intent_id).toMatch(/^pi_/);
    });

    test.afterAll(async () => {
        const cleaned = helper('cleanup');
        expect(cleaned.remaining_test_users).toBe(0);
        expect(cleaned.remaining_test_admins).toBe(0);
    });

    test('active et synchronise le code OTP', async ({ page }) => {
        const pageErrors: Error[] = [];
        page.on('pageerror', (error) => pageErrors.push(error));

        await page.goto(deliveryUrl);
        const button = page.locator('[data-valider]');
        const aid = page.locator('[data-valider-aide]');
        await expect(button).toBeDisabled();
        await expect(button).toHaveAttribute('aria-disabled', 'true');
        await expect(aid).toBeVisible();

        for (let i = 0; i < 5; i++) {
            await page.locator(`#otp-${i}`).pressSequentially(String(i + 1));
        }
        await expect(button).toBeDisabled();
        await page.locator('#otp-5').pressSequentially('6');
        await expect(button).toBeEnabled({ timeout: 2000 });
        await expect(aid).toBeHidden();

        await page.locator('#otp-5').fill('');
        await expect(button).toBeDisabled();

        await page.locator('#otp-0').fill('123456');
        await expect(button).toBeEnabled({ timeout: 2000 });

        await page.evaluate(() => {
            const cases = Array.from(document.querySelectorAll('.otp-digit')) as HTMLInputElement[];
            cases.forEach((el, i) => { el.value = String(i + 1); });
        });
        await expect(button).toBeEnabled({ timeout: 2000 });

        await page.evaluate(() => {
            const cases = Array.from(document.querySelectorAll('.otp-digit')) as HTMLInputElement[];
            cases.forEach((el, i) => { el.value = String(i + 6); });
            document.dispatchEvent(new CustomEvent('epsilon:code-scanne'));
        });
        await expect(button).toBeEnabled({ timeout: 2000 });
        expect(pageErrors).toEqual([]);
    });

    test('reste utilisable sans JavaScript et refuse un envoi vide', async ({ page }) => {
        await page.route('**/*.js', (route) => route.abort());
        await page.goto(deliveryUrl);
        const button = page.locator('[data-valider]');
        expect(await button.evaluate((el) => el.hasAttribute('disabled'))).toBe(false);

        await Promise.all([
            page.waitForURL(deliveryUrl),
            button.click(),
        ]);
        await expect(page).toHaveURL(deliveryUrl);
        await expect(page.locator('body')).not.toContainText(/Page Expirée|Internal Server Error|Error 500/i);
    });

    test('un code faux revient avec les tentatives restantes', async ({ page }) => {
        await page.goto(deliveryUrl);
        for (let i = 0; i < 6; i++) {
            await page.locator(`#otp-${i}`).fill('0');
        }
        await expect(page.locator('[data-valider]')).toBeEnabled({ timeout: 2000 });
        await Promise.all([
            page.waitForURL(deliveryUrl),
            page.locator('[data-valider]').click(),
        ]);
        await expect(page).toHaveURL(deliveryUrl);
        await expect(page.locator('body')).toContainText(/tentative|Tentative/i);
        await expect(page.locator('[data-valider]')).toBeDisabled();
        for (let i = 0; i < 6; i++) {
            await expect(page.locator(`#otp-${i}`)).toHaveValue('');
        }
    });
});
