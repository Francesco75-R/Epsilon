import { test, expect } from '@playwright/test';

test.describe('Annonces', () => {
  test('affiche un lien Modifier vers le formulaire dédié', async ({ page }) => {
    await page.goto('/dashboard?tab=mes-annonces');
    const editLink = page.locator('a[href*="/annonces/"][href$="/modifier"]').first();
    await expect(editLink).toBeVisible();
  });

  test('ouvre la galerie au clavier et referme avec Échap', async ({ page }) => {
    await page.goto('/');
    const image = page.locator('[data-galerie-image]').first();
    await image.focus();
    await page.keyboard.press('Enter');
    const dialog = page.getByRole('dialog');
    await expect(dialog).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(dialog).toBeHidden();
  });
});
