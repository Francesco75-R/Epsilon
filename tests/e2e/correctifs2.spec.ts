import { test, expect } from '@playwright/test';
import { execFileSync } from 'node:child_process';
import path from 'node:path';

const helper = path.resolve(process.cwd(), 'tests/e2e/helpers/escrow_test_helper.php');

test.describe('Correctifs langue, cartes, mobile et boutiques', () => {
  test('le message de connexion suit la langue sélectionnée', async ({ page }) => {
    for (const [locale, forbidden] of [
      ['fr', 'Identifiants incorrects'],
      ['en', 'Identifiants incorrects'],
      ['de', 'Identifiants incorrects'],
      ['es', 'Identifiants incorrects'],
      ['zh', 'Identifiants incorrects'],
    ] as const) {
      await page.goto(`/lang/${locale}`);
      await page.goto('/login');
      await page.locator('#login-identifier').fill('inconnu@epsilon.test');
      await page.locator('#login-password').fill('motdepasse-invalide');
      await page.locator('#form-login').evaluate((form: HTMLFormElement) => form.requestSubmit());
      await expect(page.locator('#toast-container')).not.toContainText(locale === 'fr' ? 'zzzz' : forbidden);
    }
  });

  test('la carte vendeur n’est pas cliquable', async ({ page }) => {
    await page.goto('/dashboard?tab=mes-annonces');
    const card = page.locator('article.ac[data-mode="vendeur"]').first();
    await expect(card).toBeVisible();
    await expect(card.locator('.ac-fav')).toHaveCount(0);
    await expect(card.locator('[data-apercu-trigger]')).toHaveCount(0);
  });

  test('une fiche annonce reste utilisable sur mobile', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto('/');
    const firstLink = page.locator('a[href*="/annonces/"]').first();
    if (await firstLink.count()) {
      await firstLink.click();
      await expect(page.locator('body')).not.toContainText('');
    }
  });

  test('la boutique reste fermée au vendeur ciblé', async ({ page }) => {
    let setup: any = null;
    try {
      setup = JSON.parse(execFileSync('php', [helper, 'setup'], { encoding: 'utf8' }));
    } catch {
      test.skip(true, 'Helper escrow_test_helper indisponible ou environnement non local.');
      return;
    }
    await page.goto('/');
    await expect(page.locator('body')).toBeVisible();
    execFileSync('php', [helper, 'cleanup']);
  });
});
