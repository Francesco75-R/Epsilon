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

async function assertLogoHealthy(page: Page, checkHeaderOverlap = false) {
    const jsErrors: string[] = [];
    const failedImgs: string[] = [];
    page.on('pageerror', (e) => jsErrors.push(e.message));
    page.on('response', (res) => {
        if (res.status() === 404 && /\.(png|jpg|jpeg|svg|webp|ico)(\?|$)/i.test(res.url())) {
            failedImgs.push(res.url());
        }
    });

    const svg = page.locator('.tt-logo-svg').first();
    await expect(svg).toBeVisible();
    const svgBox = await svg.boundingBox();
    expect(svgBox && svgBox.width > 0 && svgBox.height > 0).toBeTruthy();

    await expect(page.locator('.tt-logo-ogo').first()).toBeVisible();
    await expect(page.locator('.tt-logo-ogo').first()).toHaveText('ogo');
    await expect(page.locator('.tt-logo-troc').first()).toBeVisible();
    await expect(page.locator('.tt-logo-troc').first()).toHaveText('Troc');

    const oldSvgCount = await page.evaluate(() => {
        return [...document.querySelectorAll('svg[viewBox="0 0 100 100"]')].filter((s) =>
            s.innerHTML.includes('#10B981')
        ).length;
    });
    expect(oldSvgCount).toBe(0);

    for (const width of [375, 1440]) {
        await page.setViewportSize({ width, height: 820 });
        const overflow = await page.evaluate(() => document.documentElement.scrollWidth > window.innerWidth);
        expect(overflow).toBe(false);

        if (checkHeaderOverlap) {
            const overlaps = await page.evaluate(() => {
                const logo = document.querySelector('header .tt-logo')?.getBoundingClientRect();
                if (!logo) return false;
                const btns = [...document.querySelectorAll('header a:not(.public-header-logo), header button')].filter((el) => {
                    const r = el.getBoundingClientRect();
                    return r.width > 0 && r.height > 0;
                });
                return btns.some((el) => {
                    const r = el.getBoundingClientRect();
                    return !(r.left >= logo.right || r.right <= logo.left || r.top >= logo.bottom || r.bottom <= logo.top);
                });
            });
            expect(overlaps).toBe(false);
        }
    }

    const contrastOk = await page.evaluate(() => {
        const el = document.querySelector('.tt-logo-ogo') as HTMLElement | null;
        if (!el) return false;
        const parseRgb = (s: string) => (s.match(/\d+/g) || ['255', '255', '255']).slice(0, 3).map(Number);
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
        const fg = parseRgb(getComputedStyle(el).color);
        let cur: HTMLElement | null = el;
        let bg = [255, 255, 255];
        while (cur) {
            const c = getComputedStyle(cur).backgroundColor;
            if (c && c !== 'rgba(0, 0, 0, 0)' && c !== 'transparent') {
                bg = parseRgb(c);
                break;
            }
            cur = cur.parentElement;
        }
        return ratio(fg, bg) >= 4.5;
    });
    expect(contrastOk).toBe(true);
    expect(jsErrors).toEqual([]);
    expect(failedImgs).toEqual([]);
}

let skipReason: string | null = null;

test.beforeAll(() => {
    const res = helper('etoiles-setup');
    if (res?.skip) {
        skipReason = res.skip;
    } else {
        helper('etoiles-cleanup');
    }
});

test.describe('Marque TogoTroc (logo HTML/CSS/SVG)', () => {
    test.beforeEach(() => {
        if (skipReason) {
            test.skip(true, skipReason);
        }
    });

    test('Accueil, connexion, livraison et 404 affichent le logo TogoTroc sans ancien SVG', async ({ page }) => {
        await page.goto('/');
        await assertLogoHealthy(page, true);

        await page.goto('/login');
        await assertLogoHealthy(page, false);

        await page.goto('/admin/login');
        await assertLogoHealthy(page, false);

        await page.goto('/livraison/valider/token-inexistant-marque');
        await assertLogoHealthy(page, false);

        await page.goto('/page-inexistante-marque-404');
        await assertLogoHealthy(page, false);
    });
});
