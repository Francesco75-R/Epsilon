import { test, expect, Page } from '@playwright/test';
import { execFileSync } from 'child_process';
import * as path from 'path';

const HELPER_PATH = path.resolve(process.cwd(), 'tests/e2e/helpers/escrow_test_helper.php');

function helper(action: string): any {
  const output = execFileSync('php', [HELPER_PATH, action], {
    encoding: 'utf8',
    maxBuffer: 20 * 1024 * 1024,
  });
  const lines = output.trim().split(/\r?\n/);
  return JSON.parse(lines[lines.length - 1]);
}

async function openFirstPreview(page: Page) {
  const card = page.locator('article.ac[data-annonce-id]').first();
  const id = await card.getAttribute('data-annonce-id');
  if (!id) throw new Error('Aucune carte d’annonce avec identifiant n’est affichée.');
  const trigger = card.locator('[data-apercu-trigger]');
  const overlay = page.locator(`#epsilon-apercu-${id}`);

  await trigger.click();
  await expect(overlay).toBeVisible();

  return { card, trigger, overlay };
}

test.describe('Aperçu rapide', () => {
  let fixture: any;

  test.beforeAll(() => {
    fixture = helper('setup');
  });

  test.afterAll(() => {
    if (fixture) helper('cleanup');
  });

  test('ouvre une image chargée en clair/sombre à 375 px et 1440 px', async ({ page }) => {
    for (const viewport of [{ width: 375, height: 812 }, { width: 1440, height: 900 }]) {
      for (const dark of [false, true]) {
        await page.setViewportSize(viewport);
        await page.goto('/');
        await page.locator('html').evaluate((element, useDark) => {
          element.classList.toggle('dark', useDark);
        }, dark);

        const card = page.locator('article.ac[data-annonce-id]').first();
        const source = await card.getAttribute('data-image');
        expect(source).toBeTruthy();

        const imageUrl = new URL(source!, page.url());
        imageUrl.searchParams.set('playwright-preview', `${viewport.width}-${dark}`);
        await card.evaluate((element, url) => element.setAttribute('data-image', url), imageUrl.toString());
        await page.route(imageUrl.toString(), (route) => route.fulfill({
          status: 200,
          contentType: 'image/svg+xml',
          body: '<svg xmlns="http://www.w3.org/2000/svg" width="96" height="96"></svg>',
        }));

        const { trigger, overlay } = await openFirstPreview(page);
        const image = overlay.locator('[data-apercu-img]');
        await expect.poll(() => image.evaluate((element) => (element as HTMLImageElement).naturalWidth))
          .toBeGreaterThan(0);
        await expect(image).toHaveAttribute('src', imageUrl.toString());
        await expect(overlay.locator('.apercu-fermer')).toBeFocused();
        await expect.poll(() => page.evaluate(() => document.body.style.overflow)).toBe('hidden');

        const smallTargets = await card.locator('.ac-fav, .ac-photos, .ac-cart').evaluateAll((elements) =>
          elements.filter((element) => {
            const rect = element.getBoundingClientRect();
            return rect.width < 44 || rect.height < 44;
          }).length
        );
        expect(smallTargets).toBe(0);

        const smallPreviewTargets = await overlay.locator('button:not([disabled]), a[href]').evaluateAll((elements) =>
          elements.filter((element) => {
            const rect = element.getBoundingClientRect();
            return rect.width < 44 || rect.height < 44;
          }).length
        );
        expect(smallPreviewTargets).toBe(0);
        expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(viewport.width);

        await overlay.locator('.apercu-fermer').click();
        await expect(overlay).toBeHidden();
        await expect(trigger).toBeFocused();
        await page.unroute(imageUrl.toString());
      }
    }
  });

  test('affiche l’image de secours sans texte alternatif quand l’image échoue', async ({ page }) => {
    await page.goto('/');
    const card = page.locator('article.ac[data-annonce-id]').first();
    const source = await card.getAttribute('data-image');
    expect(source).toBeTruthy();

    const blockedUrl = new URL(source!, page.url());
    blockedUrl.searchParams.set('playwright-blocked', String(Date.now()));
    await card.evaluate((element, url) => element.setAttribute('data-image', url), blockedUrl.toString());
    await page.route(blockedUrl.toString(), (route) => route.abort());

    const { overlay } = await openFirstPreview(page);
    const image = overlay.locator('[data-apercu-img]');

    await expect(image).toHaveClass(/is-fallback/);
    await expect(image).toHaveAttribute('alt', '');
    await expect(overlay.getByRole('img')).toHaveCount(0);
    await expect.poll(() => image.evaluate((element) => (element as HTMLImageElement).naturalWidth))
      .toBeGreaterThan(0);
  });

  test('ferme avec la croix, Annuler, Échap et le fond; conserve le focus', async ({ page }) => {
    await page.setViewportSize({ width: 375, height: 812 });
    await page.goto('/');
    const { trigger, overlay } = await openFirstPreview(page);

    await overlay.locator('.ep-prev-card').click();
    await expect(overlay).toBeVisible();

    await page.keyboard.press('Shift+Tab');
    await expect(overlay.locator('.ep-prev-report')).toBeFocused();
    await page.keyboard.press('Tab');
    await expect(overlay.locator('.apercu-fermer')).toBeFocused();

    await overlay.locator('.apercu-fermer').click();
    await expect(overlay).toBeHidden();
    await expect(trigger).toBeFocused();

    await trigger.click();
    await overlay.locator('.ep-prev-btn--cancel').click();
    await expect(overlay).toBeHidden();
    await expect(trigger).toBeFocused();

    await trigger.click();
    await page.keyboard.press('Escape');
    await expect(overlay).toBeHidden();
    await expect(trigger).toBeFocused();

    await trigger.click();
    await overlay.click({ position: { x: 1, y: 1 } });
    await expect(overlay).toBeHidden();
    await expect(trigger).toBeFocused();
  });

  test('un visiteur est guidé vers la connexion puis revient à la même annonce', async ({ page }) => {
    await page.goto('/');
    const card = page.locator(`article.ac[data-annonce-id="${fixture.annonce_a.id}"]`);
    await expect(card).toBeVisible();

    await card.locator('[data-apercu-trigger]').click();
    const overlay = page.locator(`#epsilon-apercu-${fixture.annonce_a.id}`);
    await overlay.locator('[data-qty-plus]').click();
    await expect(overlay.locator('[data-qty-input]')).toHaveValue('2');
    await overlay.locator('.ep-prev-btn--submit').click();

    await expect(page).toHaveURL(new RegExp(`/login\\?.*annonce_id=${fixture.annonce_a.id}`));
    const prompt = page.locator('.cart-login-prompt');
    await expect(prompt).toBeVisible();
    await expect(prompt).toContainText(fixture.annonce_a.titre);
    await expect(prompt).toContainText(/Se connecter|Sign in/);
    await expect(prompt).toContainText(/Créer un compte|Create an account/);
    await expect(page.locator('#form-login input[name="annonce_id"]')).toHaveValue(String(fixture.annonce_a.id));
    await expect(page.locator('#form-login input[name="quantite"]')).toHaveValue('2');

    await page.fill('#login-identifier', fixture.buyer.email);
    await page.fill('#login-password', fixture.password);
    await Promise.all([
      page.waitForURL(new RegExp(`/annonces/${fixture.annonce_a.id}$`)),
      page.locator('#panel-login button[type="submit"]').click(),
    ]);
    await expect(page.locator('body')).toContainText(fixture.annonce_a.titre);
  });
});
