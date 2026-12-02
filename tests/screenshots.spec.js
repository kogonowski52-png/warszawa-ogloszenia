import { mkdir } from 'node:fs/promises';
import { join } from 'node:path';
import { expect, test } from '@playwright/test';

const destinations = [
  { width: 1440, height: 1000 },
  { width: 1920, height: 1080 },
  { width: 768, height: 1024 },
  { width: 390, height: 844 },
];
const views = [
  { name: 'home', path: 'index.html' },
  { name: 'list', path: 'lista.html' },
  { name: 'detail', path: 'ogloszenie.html?id=mieszkanie-powisle' },
];
const screenshotDir = process.env.WARSAW_SCREENSHOTS_DIR ?? 'artifacts/screenshots';
const designReviewDir = process.env.WARSAW_DESIGN_REVIEW_DIR;
const reviewNames = { home: 'strona-glowna', list: 'lista-ogloszen', detail: 'szczegoly-ogloszenia' };

for (const concept of ['concept-a', 'concept-b', 'concept-c']) {
  for (const { width, height } of destinations) {
    for (const view of views) {
      test(`${concept} ${view.name} ${width}×${height}`, async ({ page, baseURL }) => {
        const errors = [];
        const blockedRequests = [];
        page.on('pageerror', error => errors.push(error.message));
        page.on('console', message => {
          if (message.type() === 'error') errors.push(message.text());
        });
        page.on('requestfailed', request => errors.push(request.url() + ' ' + request.failure()?.errorText));
        page.on('response', response => {
          if (response.status() >= 400) errors.push(`${response.status()} ${response.url()}`);
        });
        await page.route('**/*', route => {
          const requestUrl = new URL(route.request().url());
          const base = new URL(baseURL);
          if (requestUrl.origin === base.origin && requestUrl.pathname.startsWith(base.pathname)) return route.continue();
          blockedRequests.push(route.request().url());
          return route.abort();
        });

        await page.setViewportSize({ width, height });
        await page.goto(`${concept}/${view.path}`);
        await expect(page.getByRole('main').getByRole('heading', { level: 1 })).toBeVisible();
        const layout = await page.evaluate(async () => {
          const images = [...document.images];
          for (const image of images) image.loading = 'eager';
          await Promise.all(images.map(image => image.decode()));
          await document.fonts.ready;
          return {
            viewport: [innerWidth, innerHeight],
            pageWidth: document.documentElement.scrollWidth,
            images: images.length,
          };
        });

        expect(errors).toEqual([]);
        expect(blockedRequests).toEqual([]);
        expect(layout.viewport).toEqual([width, height]);
        expect(layout.pageWidth).toBeLessThanOrEqual(width);
        expect(layout.images).toBeGreaterThanOrEqual(view.name === 'home' ? 12 : 4);
        const navigation = page.getByRole('navigation', { name: 'Nawigacja mobilna' });
        if (width <= 680) await expect(navigation).toBeVisible();
        else await expect(navigation).toBeHidden();

        await mkdir(screenshotDir, { recursive: true });
        const base = `${concept}-${view.name}-${width}x${height}`;
        await page.screenshot({ path: join(screenshotDir, base + '.png'), animations: 'disabled', scale: 'css' });
        if (view.name === 'home' && width === 1440) {
          await page.screenshot({ path: join(screenshotDir, concept + '-home-full.png'), animations: 'disabled', scale: 'css', fullPage: true });
        }
        if (designReviewDir && (width === 1920 || width === 390)) {
          const device = width === 1920 ? 'desktop' : 'mobile';
          const fullPage = view.name === 'home';
          const name = `koncepcja-${concept.at(-1)}-${reviewNames[view.name]}-${device}-${width}${fullPage ? '-pelna' : ''}.png`;
          await mkdir(designReviewDir, { recursive: true });
          await page.screenshot({
            path: join(designReviewDir, name),
            animations: 'disabled',
            scale: 'css',
            fullPage,
          });
        }
      });
    }
  }
}
