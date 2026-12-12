import { execFileSync } from 'node:child_process';
import { mkdir } from 'node:fs/promises';
import { join } from 'node:path';
import AxeBuilder from '@axe-core/playwright';
import { expect, test } from '@playwright/test';

test.use({ userAgent: 'Mozilla/5.0 (X11; Linux x86_64) Chrome/140.0.0.0' });

const change = operation => execFileSync('docker', ['exec', '-u', 'www-data',
    process.env.STAGE13_WEB_CONTAINER, 'php', '/tmp/adsense-fixture.php', operation], { stdio: 'pipe' });

test.describe.serial('@adsense zgody i powierzchnia testowa pod Apache', () => {
    let google;
    test.beforeEach(async ({ context }) => {
        google = [];
        await context.route(/^https:\/\/[^/]*(?:google|doubleclick)[^/]*\//i, route => {
            google.push(new URL(route.request().url()).hostname);
            return route.abort();
        });
        change('unit');
        change('test');
    });
    test.afterEach(() => expect(google).toEqual([]));

    async function permit(page) {
        await page.goto('prywatnosc');
        await page.getByLabel('Reklamy Google po uzyskaniu zgody w CMP').check();
        await page.getByRole('button', { name: 'Zapisz wybór' }).click();
        await expect(page.getByText('Zapisano ustawienia prywatności.')).toBeVisible();
    }

    test('odmowa, akceptacja lokalnego testu i wycofanie w drugiej karcie', async ({ context, page }) => {
        await page.goto('');
        await expect(page.locator('[data-adsense-ticket]')).toBeHidden();
        await permit(page);
        await page.goto('');
        const slot = page.locator('[data-adsense-ticket]');
        await slot.scrollIntoViewIfNeeded();
        await expect(slot).toContainText('Miejsce reklamowe · tryb testowy');
        const choices = await context.newPage();
        await choices.goto('prywatnosc');
        await choices.getByRole('button', { name: 'Odrzuć opcjonalne' }).click();
        await expect(choices.getByText('Zapisano ustawienia prywatności.')).toBeVisible();
        await expect(slot.locator('[data-adsense-placement]')).toBeHidden();
        await page.reload();
        await expect(slot).toHaveCount(0);
    });

    test('wygaszenie na bieżącej stronie i brak wypełnienia nie powodują wywołań Google', async ({ page }) => {
        await permit(page);
        change('empty');
        await page.goto('');
        const slot = page.locator('[data-adsense-ticket]');
        await slot.scrollIntoViewIfNeeded();
        await expect(slot).toHaveAttribute('data-adsense-result', 'empty');
        await expect(slot.locator('[data-adsense-placement]')).toBeHidden();
        change('off');
        await page.reload();
        await expect(slot).toHaveCount(0);
    });

    test('niegotowy CMP i tryb LIVE w środowisku testowym nie uruchamiają reklam', async ({ page }) => {
        await permit(page);
        change('live');
        await page.goto('');
        await expect(page.locator('[data-adsense-ticket],[data-cmp-script]')).toHaveCount(0);
        await page.goto('prywatnosc');
        await expect(page.getByText('Ustawienia dostawcy reklam są obecnie niedostępne.')).toBeVisible();
    });

    test('trasy prywatne i techniczne nie zawierają integracji', async ({ page, request }) => {
        await permit(page);
        await page.goto('logowanie');
        await expect(page.locator('[data-adsense-ticket],[data-cmp-script]')).toHaveCount(0);
        for (const path of ['konto', 'admin/adsense', 'reklama/kwalifikacja']) {
            const response = await request.get(path, { maxRedirects: 0 });
            expect(response.status()).toBeGreaterThanOrEqual(300);
            expect(await response.text()).not.toContain('googlesyndication.com');
        }
    });

    for (const width of [320, 390, 768, 1440, 1920]) {
        test('centrum prywatności i stabilność miejsca reklamowego przy ' + width + ' px', async ({ page }) => {
            await page.setViewportSize({ width, height: 900 });
            await page.addInitScript(() => {
                window.demoTimings = { cls: 0, lcp: 0, shifts: [] };
                new PerformanceObserver(list => {
                    for (const entry of list.getEntries()) {
                        if (entry.hadRecentInput) continue;
                        window.demoTimings.cls += entry.value;
                        window.demoTimings.shifts.push({
                            value: entry.value,
                            sources: entry.sources.map(source => source.node?.nodeName),
                        });
                    }
                }).observe({ type: 'layout-shift', buffered: true });
                new PerformanceObserver(list => {
                    window.demoTimings.lcp = list.getEntries().at(-1)?.startTime ?? 0;
                }).observe({ type: 'largest-contentful-paint', buffered: true });
            });
            await permit(page);
            const checks = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa']).analyze();
            expect(checks.violations).toEqual([]);
            const gallery = join(process.env.STAGE12_OUTPUT_DIR, 'adsense-gallery');
            await mkdir(gallery, { recursive: true });
            await page.screenshot({ path: join(gallery, 'prywatnosc-' + width + '.png'), fullPage: true });
            await page.goto('');
            await page.waitForFunction(() => window.demoTimings.lcp > 0);
            const slot = page.locator('[data-adsense-ticket]');
            const reservedHeight = await slot.evaluate(element => element.getBoundingClientRect().height);
            await slot.scrollIntoViewIfNeeded();
            await expect(slot).toContainText('Miejsce reklamowe · tryb testowy');
            expect(await slot.evaluate(element => element.getBoundingClientRect().height)).toBeCloseTo(reservedHeight);
            const sizes = await page.evaluate(() => ({
                document: document.documentElement.scrollWidth,
                viewport: innerWidth,
                ...window.demoTimings,
            }));
            expect(sizes.document).toBeLessThanOrEqual(sizes.viewport);
            expect(sizes.cls, JSON.stringify(sizes.shifts)).toBeLessThanOrEqual(0.1);
            expect(sizes.lcp).toBeLessThan(2500);
            await test.info().attach('wydajnosc', { body: JSON.stringify(sizes), contentType: 'application/json' });
            await page.screenshot({ path: join(gallery, 'miejsce-testowe-' + width + '.png'), fullPage: true });
        });
    }
});
