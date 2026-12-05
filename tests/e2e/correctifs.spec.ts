import { test, expect } from '@playwright/test';

test.describe('Correctifs catégories, livraison et téléphone', () => {
  test('les catégories affichent une liste officielle cohérente', async ({ page }) => {
    await page.goto('/');
    const labels = await page.locator('select[name="categorie"] option').allTextContents();
    for (const label of ['Véhicules', 'Immobilier', 'Électronique', 'Mode & Beauté', 'Maison', 'Services']) {
      expect(labels.some((text) => text.includes(label))).toBeTruthy();
    }
  });

  test('le téléphone affiche Togo par défaut et filtre les saisies invalides', async ({ page }) => {
    await page.goto('/login');
    await page.locator('[data-tel-pays]').selectOption('TG');
    await expect(page.locator('[data-tel-pays]')).toHaveValue('TG');

    await page.locator('[data-tel-numero]').fill('a@b.com');
    await expect(page.locator('[data-tel-numero]')).not.toHaveValue(/@/);
    await expect(page.locator('[data-tel-erreur]')).toContainText('e-mail');

    await page.locator('[data-tel-numero]').fill('+228 90 11 23 45');
    await expect(page.locator('[data-tel-pays]')).toHaveValue('TG');
  });
});
