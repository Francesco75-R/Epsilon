# Instructions

- Following Playwright test failed.
- Explain why, be concise, respect Playwright best practices.
- Provide a snippet of code with the fix, if possible.

# Test info

- Name: apercu.spec.ts >> Aperçu rapide >> ferme avec la croix, Annuler, Échap et le fond; conserve le focus
- Location: tests\e2e\apercu.spec.ts:116:3

# Error details

```
Error: expect(locator).toBeFocused() failed

Locator:  locator('#epsilon-apercu-177').locator('.ep-prev-report')
Expected: focused
Received: inactive
Timeout:  15000ms

Call log:
  - Expect "toBeFocused" locator('#epsilon-apercu-177').locator('.ep-prev-report') with timeout 15000ms
  - waiting for locator('#epsilon-apercu-177').locator('.ep-prev-report')
    33 × locator resolved to <button type="button" class="ep-prev-report" data-signaler-annonce="">Signaler cette annonce</button>
       - unexpected value "inactive"

```

```yaml
- button "Signaler cette annonce"
```

# Test source

```ts
  25  | 
  26  |   return { card, trigger, overlay };
  27  | }
  28  | 
  29  | test.describe('Aperçu rapide', () => {
  30  |   let fixture: any;
  31  | 
  32  |   test.beforeAll(() => {
  33  |     fixture = helper('setup');
  34  |   });
  35  | 
  36  |   test.afterAll(() => {
  37  |     if (fixture) helper('cleanup');
  38  |   });
  39  | 
  40  |   test('ouvre une image chargée en clair/sombre à 375 px et 1440 px', async ({ page }) => {
  41  |     for (const viewport of [{ width: 375, height: 812 }, { width: 1440, height: 900 }]) {
  42  |       for (const dark of [false, true]) {
  43  |         await page.setViewportSize(viewport);
  44  |         await page.goto('/');
  45  |         await page.locator('html').evaluate((element, useDark) => {
  46  |           element.classList.toggle('dark', useDark);
  47  |         }, dark);
  48  | 
  49  |         const card = page.locator('article.ac[data-annonce-id]').first();
  50  |         const source = await card.getAttribute('data-image');
  51  |         expect(source).toBeTruthy();
  52  | 
  53  |         const imageUrl = new URL(source!, page.url());
  54  |         imageUrl.searchParams.set('playwright-preview', `${viewport.width}-${dark}`);
  55  |         await card.evaluate((element, url) => element.setAttribute('data-image', url), imageUrl.toString());
  56  |         await page.route(imageUrl.toString(), (route) => route.fulfill({
  57  |           status: 200,
  58  |           contentType: 'image/svg+xml',
  59  |           body: '<svg xmlns="http://www.w3.org/2000/svg" width="96" height="96"></svg>',
  60  |         }));
  61  | 
  62  |         const { trigger, overlay } = await openFirstPreview(page);
  63  |         const image = overlay.locator('[data-apercu-img]');
  64  |         await expect.poll(() => image.evaluate((element) => (element as HTMLImageElement).naturalWidth))
  65  |           .toBeGreaterThan(0);
  66  |         await expect(image).toHaveAttribute('src', imageUrl.toString());
  67  |         await expect(overlay.locator('.apercu-fermer')).toBeFocused();
  68  |         await expect.poll(() => page.evaluate(() => document.body.style.overflow)).toBe('hidden');
  69  | 
  70  |         const smallTargets = await card.locator('.ac-fav, .ac-photos, .ac-cart').evaluateAll((elements) =>
  71  |           elements.filter((element) => {
  72  |             const rect = element.getBoundingClientRect();
  73  |             return rect.width < 44 || rect.height < 44;
  74  |           }).length
  75  |         );
  76  |         expect(smallTargets).toBe(0);
  77  | 
  78  |         const smallPreviewTargets = await overlay.locator('button:not([disabled]), a[href]').evaluateAll((elements) =>
  79  |           elements.filter((element) => {
  80  |             const rect = element.getBoundingClientRect();
  81  |             return rect.width < 44 || rect.height < 44;
  82  |           }).length
  83  |         );
  84  |         expect(smallPreviewTargets).toBe(0);
  85  |         expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(viewport.width);
  86  | 
  87  |         await overlay.locator('.apercu-fermer').click();
  88  |         await expect(overlay).toBeHidden();
  89  |         await expect(trigger).toBeFocused();
  90  |         await page.unroute(imageUrl.toString());
  91  |       }
  92  |     }
  93  |   });
  94  | 
  95  |   test('affiche l’image de secours sans texte alternatif quand l’image échoue', async ({ page }) => {
  96  |     await page.goto('/');
  97  |     const card = page.locator('article.ac[data-annonce-id]').first();
  98  |     const source = await card.getAttribute('data-image');
  99  |     expect(source).toBeTruthy();
  100 | 
  101 |     const blockedUrl = new URL(source!, page.url());
  102 |     blockedUrl.searchParams.set('playwright-blocked', String(Date.now()));
  103 |     await card.evaluate((element, url) => element.setAttribute('data-image', url), blockedUrl.toString());
  104 |     await page.route(blockedUrl.toString(), (route) => route.abort());
  105 | 
  106 |     const { overlay } = await openFirstPreview(page);
  107 |     const image = overlay.locator('[data-apercu-img]');
  108 | 
  109 |     await expect(image).toHaveClass(/is-fallback/);
  110 |     await expect(image).toHaveAttribute('alt', '');
  111 |     await expect(overlay.getByRole('img')).toHaveCount(0);
  112 |     await expect.poll(() => image.evaluate((element) => (element as HTMLImageElement).naturalWidth))
  113 |       .toBeGreaterThan(0);
  114 |   });
  115 | 
  116 |   test('ferme avec la croix, Annuler, Échap et le fond; conserve le focus', async ({ page }) => {
  117 |     await page.setViewportSize({ width: 375, height: 812 });
  118 |     await page.goto('/');
  119 |     const { trigger, overlay } = await openFirstPreview(page);
  120 | 
  121 |     await overlay.locator('.ep-prev-card').click();
  122 |     await expect(overlay).toBeVisible();
  123 | 
  124 |     await page.keyboard.press('Shift+Tab');
> 125 |     await expect(overlay.locator('.ep-prev-report')).toBeFocused();
      |                                                      ^ Error: expect(locator).toBeFocused() failed
  126 |     await page.keyboard.press('Tab');
  127 |     await expect(overlay.locator('.apercu-fermer')).toBeFocused();
  128 | 
  129 |     await overlay.locator('.apercu-fermer').click();
  130 |     await expect(overlay).toBeHidden();
  131 |     await expect(trigger).toBeFocused();
  132 | 
  133 |     await trigger.click();
  134 |     await overlay.locator('.ep-prev-btn--cancel').click();
  135 |     await expect(overlay).toBeHidden();
  136 |     await expect(trigger).toBeFocused();
  137 | 
  138 |     await trigger.click();
  139 |     await page.keyboard.press('Escape');
  140 |     await expect(overlay).toBeHidden();
  141 |     await expect(trigger).toBeFocused();
  142 | 
  143 |     await trigger.click();
  144 |     await overlay.click({ position: { x: 1, y: 1 } });
  145 |     await expect(overlay).toBeHidden();
  146 |     await expect(trigger).toBeFocused();
  147 |   });
  148 | 
  149 |   test('un visiteur est guidé vers la connexion puis revient à la même annonce', async ({ page }) => {
  150 |     await page.goto('/');
  151 |     const card = page.locator(`article.ac[data-annonce-id="${fixture.annonce_a.id}"]`);
  152 |     await expect(card).toBeVisible();
  153 | 
  154 |     await card.locator('[data-apercu-trigger]').click();
  155 |     const overlay = page.locator(`#epsilon-apercu-${fixture.annonce_a.id}`);
  156 |     await overlay.locator('[data-qty-plus]').click();
  157 |     await expect(overlay.locator('[data-qty-input]')).toHaveValue('2');
  158 |     await overlay.locator('.ep-prev-btn--submit').click();
  159 | 
  160 |     await expect(page).toHaveURL(new RegExp(`/login\\?.*annonce_id=${fixture.annonce_a.id}`));
  161 |     const prompt = page.locator('.cart-login-prompt');
  162 |     await expect(prompt).toBeVisible();
  163 |     await expect(prompt).toContainText(fixture.annonce_a.titre);
  164 |     await expect(prompt).toContainText(/Se connecter|Sign in/);
  165 |     await expect(prompt).toContainText(/Créer un compte|Create an account/);
  166 |     await expect(page.locator('#form-login input[name="annonce_id"]')).toHaveValue(String(fixture.annonce_a.id));
  167 |     await expect(page.locator('#form-login input[name="quantite"]')).toHaveValue('2');
  168 | 
  169 |     await page.fill('#login-identifier', fixture.buyer.email);
  170 |     await page.fill('#login-password', fixture.password);
  171 |     await Promise.all([
  172 |       page.waitForURL(new RegExp(`/annonces/${fixture.annonce_a.id}$`)),
  173 |       page.locator('#panel-login button[type="submit"]').click(),
  174 |     ]);
  175 |     await expect(page.locator('body')).toContainText(fixture.annonce_a.titre);
  176 |   });
  177 | });
  178 | 
```