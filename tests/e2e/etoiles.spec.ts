import { test, expect, Page } from '@playwright/test';
import { execFileSync } from 'child_process';
import * as path from 'path';

const HELPER_PATH = path.resolve(process.cwd(), 'tests/e2e/helpers/escrow_test_helper.php');

function helper(action: string, ...args: (string | number)[]): any {
    const out = execFileSync('php', [HELPER_PATH, action, ...args.map(String)], {
        encoding: 'utf8',
        maxBuffer: 10 * 1024 * 1024,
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

let seedData: any = null;
let skipReason: string | null = null;

test.beforeAll(() => {
    const res = helper('etoiles-setup');
    if (res?.skip) {
        skipReason = res.skip;
    } else {
        seedData = res;
    }
});

test.afterAll(() => {
    if (!skipReason) {
        helper('etoiles-cleanup');
    }
});

test.describe('Affichage des notes en étoiles', () => {
    test.beforeEach(() => {
        if (skipReason) {
            test.skip(true, skipReason);
        }
    });

    test('Accueil, favoris, boutique, fiche, langues, responsive 375px et contraste', async ({ page }, testInfo) => {
        // 1. Accueil (carte notée + carte sans avis + alignement sur ligne Stock)
        await page.goto('/');
        const carteNotee = page.locator(`article.ac[data-annonce-id="${seedData.annonceNotee.id}"]`);
        await expect(carteNotee).toBeVisible();
        const etoilesNotee = carteNotee.locator('.avis-etoiles');
        await expect(etoilesNotee).toContainText('3,5');
        await expect(etoilesNotee).toContainText('(53)');
        await expect(carteNotee.locator('.avis-barre')).toHaveAttribute('style', /--pct:\s*70%/);
        await expect(carteNotee).not.toContainText('4,6');
        await expect(carteNotee).not.toContainText('4,2');

        const stockBox = await carteNotee.locator('.ac-badge--stock').boundingBox();
        const etoilesBox = await etoilesNotee.boundingBox();
        expect(stockBox && etoilesBox).toBeTruthy();
        expect(etoilesBox!.x).toBeGreaterThan(stockBox!.x);
        expect(Math.abs(etoilesBox!.y - stockBox!.y)).toBeLessThan(stockBox!.height);

        const carteSansAvis = page.locator(`article.ac[data-annonce-id="${seedData.annonceSansAvis.id}"]`);
        await expect(carteSansAvis.locator('.avis-vide')).toContainText("Pas encore d'avis");

        // 2. Favoris (en acheteur)
        await loginMember(page, seedData.acheteur.email, seedData.password);
        await page.goto('/dashboard/favoris');
        const favCarte = page.locator(`article.ac[data-annonce-id="${seedData.annonceNotee.id}"]`);
        await expect(favCarte.locator('.avis-etoiles')).toContainText('3,5');
        await expect(favCarte.locator('.avis-etoiles')).toContainText('(53)');

        // 3. Boutique du vendeur A (note vendeur présente, note vendeur B absente)
        await page.goto(`/page-client/${seedData.vendeurA.id}`);
        const boutiqueLigne = page.locator('.boutique-ligne .avis-etoiles');
        await expect(boutiqueLigne).toContainText('4,6');
        await expect(boutiqueLigne).toContainText('(8)');
        await expect(page.locator('.boutique-ligne')).not.toContainText('4,2');
        await expect(page.locator(`article.ac[data-annonce-id="${seedData.annonceNotee.id}"] .avis-etoiles`)).toContainText('3,5');

        // 4. Fiche annonce (note article visible, note vendeur absente)
        await page.goto(`/annonces/${seedData.annonceNotee.id}`);
        await expect(page.locator('.avis-fiche .avis-etoiles')).toContainText('3,5');
        await expect(page.locator('.avis-fiche .avis-etoiles')).toContainText('(53)');
        await expect(page.locator('body')).not.toContainText('4,6');

        // 5. Langues (fr -> en -> de)
        const frLabel = await page.locator('.avis-fiche .avis-etoiles').getAttribute('aria-label');
        await page.goto('/lang/en');
        await page.goto(`/annonces/${seedData.annonceNotee.id}`);
        await expect(page.locator('.avis-fiche .avis-etoiles')).toContainText('3.5');
        await page.goto('/lang/de');
        await page.goto(`/annonces/${seedData.annonceNotee.id}`);
        const deLabel = await page.locator('.avis-fiche .avis-etoiles').getAttribute('aria-label');
        expect(deLabel && deLabel !== frLabel).toBeTruthy();
        await page.goto('/lang/fr');

        // 6. Responsive 375px + captures Clair & Sombre + contraste & teinte jaune
        await page.setViewportSize({ width: 375, height: 812 });
        await page.goto('/');
        const overflow = await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth);
        expect(overflow).toBe(false);

        const sBox = await page.locator(`article.ac[data-annonce-id="${seedData.annonceNotee.id}"] .ac-badge--stock`).boundingBox();
        const eBox = await page.locator(`article.ac[data-annonce-id="${seedData.annonceNotee.id}"] .avis-etoiles`).boundingBox();
        expect(sBox && eBox).toBeTruthy();
        const overlap = !(eBox!.x >= sBox!.x + sBox!.width || eBox!.x + eBox!.width <= sBox!.x || eBox!.y >= sBox!.y + sBox!.height || eBox!.y + eBox!.height <= sBox!.y);
        expect(overlap).toBe(false);

        await page.screenshot({ path: testInfo.outputPath('etoiles-375-clair.png'), fullPage: false });

        const checkContrastAndHue = async () => {
            return await page.evaluate((id) => {
                const card = document.querySelector(`article.ac[data-annonce-id="${id}"]`) as HTMLElement;
                const note = card.querySelector('.avis-note') as HTMLElement;
                const nombre = card.querySelector('.avis-nombre') as HTMLElement;
                const barre = card.querySelector('.avis-barre') as HTMLElement;
                const parseRgb = (s: string) => s.match(/\d+/g)!.slice(0, 3).map(Number);
                const lum = ([r, g, b]: number[]) => {
                    const f = (c: number) => {
                        const v = c / 255;
                        return v <= 0.03928 ? v / 12.92 : Math.pow((v + 0.055) / 1.055, 2.4);
                    };
                    return 0.2126 * f(r) + 0.7152 * f(g) + 0.0722 * f(b);
                };
                const ratio = (a: number[], b: number[]) => {
                    const l1 = lum(a), l2 = lum(b);
                    return (Math.max(l1, l2) + 0.05) / (Math.min(l1, l2) + 0.05);
                };
                const bg = parseRgb(getComputedStyle(card).backgroundColor);
                const noteFg = parseRgb(getComputedStyle(note).color);
                const nombreFg = parseRgb(getComputedStyle(nombre).color);
                const tmp = document.createElement('span');
                tmp.style.color = getComputedStyle(barre).getPropertyValue('--pleine').trim();
                document.body.appendChild(tmp);
                const starFg = parseRgb(getComputedStyle(tmp).color);
                tmp.remove();
                const [r, g, b] = starFg.map((v) => v / 255);
                const max = Math.max(r, g, b), min = Math.min(r, g, b), d = max - min;
                const hue = d === 0 ? 0 : 60 * (((g === max ? (b - r) / d + 2 : b === max ? (r - g) / d + 4 : ((g - b) / d + (g < b ? 6 : 0)))) % 6);
                return {
                    noteRatio: ratio(noteFg, bg),
                    nombreRatio: ratio(nombreFg, bg),
                    starRatio: ratio(starFg, bg),
                    hue: hue < 0 ? hue + 360 : hue,
                };
            }, seedData.annonceNotee.id);
        };

        const clairMetrics = await checkContrastAndHue();
        expect(clairMetrics.noteRatio).toBeGreaterThanOrEqual(4.5);
        expect(clairMetrics.nombreRatio).toBeGreaterThanOrEqual(4.5);
        expect(clairMetrics.hue).toBeGreaterThanOrEqual(40);
        expect(clairMetrics.hue).toBeLessThanOrEqual(60);
        testInfo.annotations.push({ type: 'contrast-clair-etoiles', description: `ratio=${clairMetrics.starRatio.toFixed(2)}` });

        await page.evaluate(() => document.documentElement.classList.add('dark'));
        await page.screenshot({ path: testInfo.outputPath('etoiles-375-sombre.png'), fullPage: false });
        const sombreMetrics = await checkContrastAndHue();
        expect(sombreMetrics.noteRatio).toBeGreaterThanOrEqual(4.5);
        expect(sombreMetrics.nombreRatio).toBeGreaterThanOrEqual(4.5);
        expect(sombreMetrics.starRatio).toBeGreaterThanOrEqual(3);
        expect(sombreMetrics.hue).toBeGreaterThanOrEqual(40);
        expect(sombreMetrics.hue).toBeLessThanOrEqual(60);

        // 7. Mes annonces (vendeur A) : carte non cliquable
        await page.setViewportSize({ width: 1280, height: 800 });
        await loginMember(page, seedData.vendeurA.email, seedData.password);
        await page.goto('/dashboard?tab=mes-annonces');
        const carteVendeur = page.locator(`article.ac[data-mode="vendeur"][data-annonce-id="${seedData.annonceNotee.id}"]`);
        await expect(carteVendeur.locator('.avis-etoiles')).toContainText('3,5');
        await carteVendeur.locator('.avis-etoiles').click();
        await expect(page.locator(`#epsilon-apercu-${seedData.annonceNotee.id}`)).toBeHidden();
        expect(page.url()).toContain('/dashboard');
    });
});
