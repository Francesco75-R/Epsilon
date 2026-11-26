import { test, expect } from '@playwright/test';

for (const locale of ['fr', 'en', 'de', 'es', 'zh']) {
  test(`changer la langue en ${locale}`, async ({ page }) => {
    await page.goto(`/lang/${locale}`);
    await page.goto('/');
    await expect(page.locator('html')).toHaveAttribute('lang', locale === 'zh' ? 'zh' : locale);
  });
}
