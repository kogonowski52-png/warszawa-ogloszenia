import assert from 'node:assert/strict';
import { mkdir, writeFile } from 'node:fs/promises';
import path from 'node:path';
import AxeBuilder from '@axe-core/playwright';
import { chromium, expect } from '@playwright/test';

const root = new URL(process.env.PREMIUM_URL);
const detail = process.env.PREMIUM_DETAIL;
const output = process.env.PREMIUM_CAPTURE_DIR || 'artifacts/premium-2';
assert(root.protocol === 'https:' && root.pathname.endsWith('/ogloszenia/premium/'));
assert.match(detail, /^oferta\/[0-7][0-9A-HJKMNP-TV-Z]{25}\/[a-z0-9-]+$/);
await mkdir(output, { recursive: true });

const report = { base: root.href, viewports: [], interactions: [], accessibility: [], networkErrors: [] };
const pin = process.env.PREMIUM_CERT_PIN;
const browser = await chromium.launch({
  executablePath: process.env.PLAYWRIGHT_CHROMIUM_EXECUTABLE_PATH || undefined,
  args: pin ? ['--ignore-certificate-errors-spki-list=' + pin] : [],
});

const screens = [
  ['start', '', { a: 'Warszawa po sąsiedzku.', b: 'Dobra okazja jest blisko.', c: 'Dobry fachowiec jest bliżej, niż myślisz.' }],
  ['wyniki', 'szukaj', 'Ogłoszenia z Warszawy i okolic'],
  ['ogloszenie', detail, 'Mieszkanie z balkonem na Powiślu'],
];
const sizes = [[1920, 1080], [1440, 900], [768, 1024], [390, 844], [320, 800]];
const expectedMime = {
  stylesheet: /^text\/css\b/,
  script: /^(?:application|text)\/(?:x-)?javascript\b/,
  image: /^image\//,
  font: /^(?:font\/woff2|application\/font-woff)\b/,
};

function route(variant, suffix = '') {
  return new URL(variant + '/' + suffix, root).href;
}

function shownUrl(url) {
  return new URL(url).pathname;
}

async function newPage() {
  const context = await browser.newContext({ locale: 'pl-PL', reducedMotion: 'reduce' });
  await context.addInitScript(() => {
    window.reviewMedia = { cls: 0, lcp: null, blocked: [] };
    addEventListener('securitypolicyviolation', event => {
      window.reviewMedia.blocked.push({ directive: event.violatedDirective, resource: event.blockedURI });
    });
    new PerformanceObserver(list => {
      for (const entry of list.getEntries()) if (!entry.hadRecentInput) window.reviewMedia.cls += entry.value;
    }).observe({ type: 'layout-shift', buffered: true });
    new PerformanceObserver(list => {
      window.reviewMedia.lcp = list.getEntries().at(-1)?.startTime;
    }).observe({ type: 'largest-contentful-paint', buffered: true });
  });
  const page = await context.newPage();
  page.setDefaultTimeout(7500);
  page.on('request', request => {
    const url = new URL(request.url());
    if (['data:', 'blob:'].includes(url.protocol)) return;
    if (url.origin !== root.origin || !url.pathname.startsWith(root.pathname)) {
      report.networkErrors.push({ wrongOriginOrPrefix: url.origin + url.pathname });
    }
  });
  page.on('requestfailed', request => {
    if (request.failure()?.errorText !== 'net::ERR_ABORTED') {
      report.networkErrors.push({ failed: shownUrl(request.url()), error: request.failure()?.errorText });
    }
  });
  page.on('response', response => {
    const resource = response.request().resourceType();
    const status = response.status();
    const mime = response.headers()['content-type'] ?? '';
    if (status >= 400 || (status === 200 && expectedMime[resource] && !expectedMime[resource].test(mime))) {
      report.networkErrors.push({ path: shownUrl(response.url()), status, resource, mime });
    }
  });
  page.on('pageerror', error => report.networkErrors.push({ pageError: error.message }));
  page.on('console', message => {
    if (message.type() === 'error') report.networkErrors.push({ console: message.text() });
  });
  return page;
}

async function open(page, url, heading) {
  const result = await page.goto(url, { waitUntil: 'load' });
  assert.equal(result.status(), 200, url);
  assert(result.headers()['content-security-policy']?.includes("default-src 'self'"));
  await expect(page.getByRole('heading', { name: heading, level: 1, exact: true })).toBeVisible();
}

async function measurement(page, fullPage) {
  return page.evaluate(async capture => {
    const images = [...document.images].filter(image => image.getAttribute('src') || image.getAttribute('srcset'));
    if (capture) for (const image of images) if (image.loading === 'lazy') image.loading = 'eager';
    const visible = images.filter(image => capture || image.getBoundingClientRect().top < innerHeight + 60);
    await Promise.allSettled(visible.map(image => image.decode()));
    await document.fonts.ready;
    await new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)));
    const logo = document.querySelector('.p-brand img');
    const css = [...document.styleSheets].some(sheet => sheet.href?.endsWith('/design/premium.css'));
    return {
      logo: logo?.naturalWidth ?? 0, css,
      width: innerWidth, actual: document.documentElement.scrollWidth,
      imageCount: visible.length, broken: visible.filter(image => !image.naturalWidth).map(image => new URL(image.src).pathname),
      font: [...document.fonts].some(font => font.status === 'loaded' && font.family === 'Manrope'),
      ...window.reviewMedia,
    };
  }, fullPage);
}

try {
  for (const variant of ['a', 'b', 'c']) {
    const page = await newPage();
    for (const [width, height] of sizes) {
      await page.setViewportSize({ width, height });
      for (const [screen, suffix, heading] of screens) {
        await open(page, route(variant, suffix), typeof heading === 'string' ? heading : heading[variant]);
        const capture = width === 1920 || width === 390;
        const observed = await measurement(page, capture);
        assert(observed.css && observed.logo > 0 && observed.font, JSON.stringify({ variant, screen, width, observed }));
        assert(observed.actual <= width, JSON.stringify({ variant, screen, width, actual: observed.actual }));
        assert.deepEqual(observed.broken, [], variant + ' ' + screen + ' ' + width + ' broken images');
        assert.deepEqual(observed.blocked, [], variant + ' ' + screen + ' ' + width + ' CSP');
        report.viewports.push({ variant, screen, height, ...observed });
        if (capture) {
          await page.screenshot({ path: path.join(output, [variant, screen, width].join('-') + '.jpg'),
            type: 'jpeg', quality: 87, fullPage: true, animations: 'disabled', scale: 'css' });
          if (width === 1920 || screen !== 'start') {
            const axe = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']).analyze();
            report.accessibility.push({ variant, screen, width,
              violations: axe.violations.map(({ id, nodes }) => ({ id, targets: nodes.map(node => node.target) })) });
          }
        }
      }
    }

    await page.setViewportSize({ width: 1440, height: 900 });
    await open(page, route(variant), screens[0][2][variant]);
    await page.keyboard.press('Tab');
    await expect(page.getByRole('link', { name: 'Przejdź do treści' })).toBeFocused();
    const mega = page.getByRole('button', { name: 'Kategorie' });
    await mega.click();
    const dialog = page.getByRole('dialog', { name: 'Kategorie ogłoszeń' });
    await expect(dialog).toBeVisible();
    await expect(dialog.getByRole('link', { name: 'Nieruchomości', exact: true }).first()).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(dialog).not.toBeVisible();
    const search = page.getByRole('search');
    await search.getByLabel('Kategoria').selectOption('nieruchomosci');
    await search.getByRole('button', { name: 'Szukaj', exact: true }).click();
    await expect(page).toHaveURL(url => url.pathname.endsWith('/' + variant + '/szukaj') && url.searchParams.get('kategoria') === 'nieruchomosci');
    await expect(page.getByRole('link', { name: 'Mieszkanie z balkonem na Powiślu', exact: true }).first()).toBeVisible();
    await page.getByRole('link', { name: 'Mapa', exact: true }).click();
    await expect(page.locator('.results-map')).toBeVisible();
    await expect(page.locator('.leaflet-container')).toBeVisible();
    await page.getByRole('link', { name: 'Lista', exact: true }).click();
    await expect(page.locator('.listing-result-list').first()).toBeVisible();
    await open(page, route(variant, detail), screens[2][2]);
    await page.getByRole('button', { name: 'Powiększ zdjęcie 1' }).click();
    await expect(page.getByRole('dialog', { name: 'Powiększone zdjęcie' })).toBeVisible();
    await expect.poll(() => page.locator('[data-gallery-full]').evaluate(image => image.naturalWidth)).toBeGreaterThan(700);
    await page.getByRole('button', { name: 'Następne zdjęcie' }).click();
    await expect.poll(() => page.locator('[data-gallery-full]').evaluate(image => image.naturalWidth)).toBeGreaterThan(700);
    await page.keyboard.press('Escape');
    await expect(page.getByRole('dialog', { name: 'Powiększone zdjęcie' })).not.toBeVisible();
    await page.getByRole('button', { name: 'Dodaj do ulubionych', exact: true }).click();
    await expect(page.getByRole('button', { name: 'Usuń z ulubionych', exact: true })).toBeVisible();
    await page.getByRole('button', { name: 'Usuń z ulubionych', exact: true }).click();
    await expect(page.getByRole('button', { name: 'Dodaj do ulubionych', exact: true })).toBeVisible();
    const next = { a: 'Marketplace Pro', b: 'Business & Local', c: 'Metropolitan Premium' }[variant];
    await page.getByRole('link', { name: next, exact: true }).click();
    await expect(page.getByRole('heading', { name: screens[2][2], exact: true })).toBeVisible();
    report.interactions.push({ variant, checks: ['klawiatura', 'megamenu', 'wyszukiwanie kategorii', 'mapa', 'lista', 'galeria', 'ulubione', 'przełączanie wariantu'] });
    await page.context().close();
  }
  assert.deepEqual(report.networkErrors, []);
  assert.deepEqual(report.accessibility.flatMap(check => check.violations), []);
} catch (error) {
  report.failure = error.message;
  throw error;
} finally {
  await browser.close();
  await writeFile(path.join(output, 'verification.json'), JSON.stringify(report, null, 2) + '\n');
}
