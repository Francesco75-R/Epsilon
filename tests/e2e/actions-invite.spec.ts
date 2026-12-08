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

test.describe.serial('Favoris et signalements avec invitation', () => {
    let fixture: any;

    test.beforeAll(async () => {
        fixture = helper('setup');
    });

    test.afterAll(async () => {
        const cleaned = helper('cleanup');
        expect(cleaned.remaining_test_users).toBe(0);
        expect(cleaned.remaining_test_admins).toBe(0);
    });

    test('visiteur : cœur vers connexion puis fiche, sans favori automatique', async ({ page }) => {
        await page.setViewportSize({ width: 375, height: 812 });
        const pageErrors: Error[] = [];
        page.on('pageerror', (error) => pageErrors.push(error));

        await page.goto('/');
        const heart = page.locator(`[data-favori-invite][data-ad-id="${fixture.annonce_a.id}"]`);
        await expect(heart).toBeVisible();
        await heart.click();
        await expect(page).toHaveURL(/\/login/);
        await expect(page.locator('body')).toContainText('Connectez-vous pour ajouter cette annonce à vos favoris.');

        await loginMember(page, fixture.buyer.email, fixture.password);
        await expect(page).toHaveURL(new RegExp(`/annonces/${fixture.annonce_a.id}$`));
        expect(pageErrors).toEqual([]);
    });

    test('visiteur : aperçu puis signalement revient à la fiche', async ({ page }) => {
        await page.setViewportSize({ width: 1440, height: 900 });
        await page.goto('/');
        await page.locator(`article[data-annonce-id="${fixture.annonce_a.id}"] [data-apercu-trigger]`).click();
        const report = page.locator('[data-epsilon-apercu]:visible [data-signaler]').first();
        await expect(report).toBeVisible();
        await report.click();
        await expect(page).toHaveURL(/\/login/);
        await expect(page.locator('body')).toContainText('Connectez-vous pour signaler cette annonce.');
    });

    test('connecté : cœur bascule avec requête JSON et reste au-dessus du clic d’aperçu', async ({ page }) => {
        await page.setViewportSize({ width: 1440, height: 900 });
        await loginMember(page, fixture.buyer.email, fixture.password);
        await page.goto('/');
        const heart = page.locator(`[data-favori][data-ad-id="${fixture.annonce_a.id}"]`);
        await expect(heart).toBeVisible();
        await expect(heart).toHaveAttribute('aria-pressed', 'false');

        const responsePromise = page.waitForResponse((response) =>
            response.url().includes('/favoris/toggle') && response.request().method() === 'POST'
        );
        await heart.click();
        const response = await responsePromise;
        expect([200, 201]).toContain(response.status());
        await expect(heart).toHaveAttribute('aria-pressed', 'true');

        await page.reload();
        await expect(page.locator(`[data-favori][data-ad-id="${fixture.annonce_a.id}"]`)).toHaveAttribute('aria-pressed', 'true');

        await page.locator(`[data-favori][data-ad-id="${fixture.annonce_a.id}"]`).click();
        await expect(page.locator(`[data-favori][data-ad-id="${fixture.annonce_a.id}"]`)).toHaveAttribute('aria-pressed', 'false');
    });

    test('sécurité : actions inconnues et annonce inexistante renvoient 404', async ({ request }) => {
        const unknown = await request.get(`/annonces/${fixture.annonce_a.id}/connexion-requise/inconnue`);
        expect(unknown.status()).toBe(404);
        const missing = await request.get('/annonces/999999999/connexion-requise/favori');
        expect(missing.status()).toBe(404);
    });

    test('accessibilité : aria, taille minimale et langue anglaise', async ({ page }) => {
        await page.setViewportSize({ width: 375, height: 812 });
        await page.goto('/lang/en');
        await page.goto('/');
        const heart = page.locator(`[data-favori-invite][data-ad-id="${fixture.annonce_a.id}"]`);
        await expect(heart).toHaveAttribute('aria-label', 'Sign in to add to favorites');
        const box = await heart.boundingBox();
        expect(box?.width ?? 0).toBeGreaterThanOrEqual(44);
        expect(box?.height ?? 0).toBeGreaterThanOrEqual(44);
        await heart.focus();
        await page.keyboard.press('Enter');
        await expect(page).toHaveURL(/\/login/);
        await expect(page.locator('body')).toContainText('Sign in to add this listing to your favorites.');
    });
});
