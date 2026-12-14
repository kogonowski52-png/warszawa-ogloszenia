import AxeBuilder from '@axe-core/playwright';
import { expect, test } from '@playwright/test';
import { mkdir, readFile } from 'node:fs/promises';
import { join } from 'node:path';

const captures = process.env.STAGE05_SCREENSHOTS_DIR ?? 'test-results-stage05/screenshots';
const mobile = { width: 390, height: 844 };
const tablet = { width: 768, height: 1024 };
const desktop = { width: 1440, height: 1000 };

async function checkAndCapture(page, view, width, fullPage = false) {
  await page.evaluate(async () => {
    await Promise.all([...document.images].filter(image => image.loading !== 'lazy').map(image => image.decode()));
    await document.fonts.ready;
  });
  expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(width);
  expect(await page.evaluate(() => [...document.fonts].some(font => font.status === 'loaded' && font.family === 'Manrope'))).toBe(true);
  const audit = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']).analyze();
  expect(audit.violations.map(({ id, nodes }) => ({ id, targets: nodes.map(node => node.target) }))).toEqual([]);
  await mkdir(captures, { recursive: true });
  await page.screenshot({ path: join(captures, `portal-${view}-${width}.png`), animations: 'disabled', scale: 'css', fullPage });
}

for (const [view, route, heading] of [
  ['glowna', './', 'Wszystko, czego szukasz w Warszawie.'],
  ['kategorie', 'kategorie', 'Kategorie ogłoszeń'],
  ['wyszukiwanie', 'szukaj?kategoria=motoryzacja', 'Ogłoszenia z Warszawy i okolic'],
  ['404', 'niedostepny-adres', 'Nie znaleziono strony'],
]) {
  for (const viewport of [mobile, tablet, desktop]) {
    const { width } = viewport;
    test(`Apache /ogloszenia/ · ${view} · ${width}px`, async ({ page, baseURL }) => {
      const bad = [];
      const url = new URL(baseURL);
      page.on('request', request => {
        const destination = new URL(request.url());
        if (destination.origin !== url.origin || !destination.pathname.startsWith(url.pathname)) bad.push(destination.href);
      });
      page.on('response', response => {
        if (response.status() >= 400 && response.request().resourceType() !== 'document') bad.push(response.url());
      });
      page.on('pageerror', error => bad.push(error.message));
      page.on('console', message => {
        if (message.type() === 'error' && !message.text().includes('404 (Not Found)')) bad.push(message.text());
      });
      await page.setViewportSize(viewport);
      const response = await page.goto(route);
      expect(response.status()).toBe(view === '404' ? 404 : 200);
      await expect(page.getByRole('heading', { level: 1, name: heading })).toBeVisible();
      await checkAndCapture(page, view, width, view === 'glowna');
      expect(bad).toEqual([]);
    });
  }
}

test('działające wyszukiwanie, klawiatura i panel filtrów przez Alpine CSP', async ({page}) => {
  await page.setViewportSize(mobile);
  await page.goto('./');
  await page.keyboard.press('Tab');
  await expect(page.getByRole('link',{name:'Przejdź do treści'})).toBeFocused();
  await page.keyboard.press('Enter');
  await expect(page.getByRole('main')).toBeFocused();
  const search = page.getByRole('search');
  await search.getByLabel('Kategoria').selectOption({label:'Motoryzacja'});
  await search.getByRole('button',{name:'Szukaj',exact:true}).click();
  await expect(page).toHaveURL(/\/ogloszenia\/szukaj\?/);
  await expect(page.getByRole('heading',{name:'Brak pasujących ofert'})).toBeVisible();
  const filters=page.getByRole('button',{name:'Filtry'});
  await filters.click();
  const dialog=page.getByRole('dialog',{name:'Filtry'});
  await expect(dialog).toBeVisible();
  await page.keyboard.press('Escape');
  await expect(filters).toBeFocused();
  await filters.click();
  await dialog.getByLabel('Cena od (PLN)').fill('30');
  await dialog.getByLabel('Cena do (PLN)').fill('10');
  await dialog.getByRole('button',{name:'Zastosuj filtry'}).click();
  await expect(page).toHaveURL(/\/ogloszenia\/szukaj$/);
  await expect(page.getByRole('alert')).toContainText('Cena maksymalna');
  await page.goto('szukaj?q=ab');
  await expect(page.getByRole('alert')).toContainText('co najmniej 3 znaki');
});

test('Premium przełącza nagłówek i dolną nawigację przy 700 px', async ({ page }) => {
  await page.setViewportSize({ width: 701, height: 900 });
  await page.goto('./');
  const header = page.getByRole('banner');
  const navigation = page.getByRole('navigation', { name: 'Nawigacja mobilna' });
  await expect(header.getByRole('link', { name: 'Dodaj ogłoszenie', exact: true })).toBeVisible();
  await expect(navigation).toBeHidden();

  await page.setViewportSize({ width: 700, height: 900 });
  await expect(header.getByRole('link', { name: 'Dodaj ogłoszenie', exact: true })).toBeHidden();
  await expect(navigation).toBeVisible();
  await navigation.getByRole('link', { name: 'Dodaj', exact: true }).click();
  await expect(page).toHaveURL(/\/ogloszenia\/dodaj$/);
  await expect(page.getByText('Dodajesz ogłoszenie bez zakładania konta')).toBeVisible();
});

test('Premium mieści nagłówek w kontenerze na pośrednich szerokościach', async ({ page }) => {
  await page.goto('./');
  const header = page.locator('.premium-main-nav');
  for (const width of [911, 975, 1024, 1131, 1171, 1200, 1381, 1440, 1481]) {
    await page.setViewportSize({ width, height: 900 });
    await expect.poll(() => header.evaluate(element => {
      const bounds = element.getBoundingClientRect();
      return [...element.children].filter(child => child.getClientRects().length > 0)
        .every(child => child.getBoundingClientRect().right <= bounds.right + 1);
    }), { message: `Nagłówek przy ${width} px` }).toBe(true);
  }
});

test('budżet strony głównej i stabilność układu', async ({page}) => {
  await page.addInitScript(() => {
    window.portalCLS = 0;
    new PerformanceObserver(entries => {
      for (const entry of entries.getEntries()) if (!entry.hadRecentInput) window.portalCLS += entry.value;
    }).observe({type:'layout-shift',buffered:true});
  });
  for (const viewport of [mobile, desktop]) {
    await page.setViewportSize(viewport);
    await page.goto('./');
    const result = await page.evaluate(async () => {
      await document.fonts.ready;
      await new Promise(resolve=>requestAnimationFrame(()=>requestAnimationFrame(resolve)));
      return { bytes:performance.getEntriesByType('resource').reduce((n,r)=>n+r.encodedBodySize,0), cls:window.portalCLS };
    });
    console.log(`Portal ${viewport.width} px: ${result.bytes} B, CLS ${result.cls.toFixed(3)}`);
    expect(result.bytes).toBeLessThan(350_000);
    expect(result.cls).toBeLessThan(.1);
  }
});

test('Premium wyświetla panoramę, grafiki kategorii i dzielnic oraz działające wyszukiwanie', async ({ page }) => {
  await page.setViewportSize(desktop);
  await page.goto('./');
  const hero = page.getByRole('heading', { level: 1 });
  await expect(hero).toHaveCSS('font-family', /Warszawa Serif/);
  await expect(hero.locator('em')).toHaveCSS('color', 'rgb(244, 203, 130)');
  await expect.poll(() => page.locator('.premium-hero-photo img').evaluate(image => image.naturalWidth)).toBeGreaterThan(600);
  const categories = page.locator('.premium-category-strip');
  await expect(categories.getByRole('link')).toHaveCount(10);
  await expect(categories.getByRole('link', { name: /Motoryzacja/ })).toHaveAttribute('href', /\/ogloszenia\/kategoria\/motoryzacja$/);
  const district = page.locator('.premium-district').first();
  await district.scrollIntoViewIfNeeded();
  await expect.poll(() => district.locator('img').evaluate(image => image.naturalWidth)).toBeGreaterThan(100);
  await page.getByRole('link', { name: 'Mieszkanie na Mokotowie', exact: true }).click();
  const search = new URL(page.url());
  expect(search.pathname).toBe('/ogloszenia/szukaj');
  expect(search.searchParams.get('kategoria')).toBe('mieszkania');
  expect(search.searchParams.get('lokalizacja')).toBe('mokotow');
});

test.describe('Aplikacja z izolowanymi danymi @fixture', () => {
  test('wygląd portalu wymaga uprawnień, waliduje odnośniki i można go zmienić', async ({ page, context, baseURL }) => {
    await page.goto('admin/wyglad');
    await expect(page).toHaveURL(new URL('logowanie', baseURL).href);
    await context.addCookies([{
      name: 'warszawa_uslugi_session',
      value: await readFile(process.env.STAGE05_FIXTURE_SESSION_FILE, 'utf8'),
      url: baseURL,
    }]);
    await page.goto('admin/wyglad');
    await expect(page.getByRole('heading', { level: 1, name: 'Wygląd portalu' })).toBeVisible();
    const heading = page.getByLabel('Nagłówek', { exact: true });
    const initial = await heading.inputValue();
    await heading.fill('Sprawdź, co jest blisko');
    await page.getByLabel('Facebook').fill('http://example.test');
    await page.getByRole('button', { name: 'Zapisz wygląd' }).click();
    await expect(page.getByRole('alert')).toBeVisible();
    try {
      await page.getByLabel('Facebook').fill('');
      await page.getByRole('button', { name: 'Zapisz wygląd' }).click();
      await expect(page.getByText('Zapisano wygląd portalu.')).toBeVisible();
      await page.getByRole('link', { name: 'Otwórz stronę główną' }).click();
      await expect(page.getByRole('heading', { level: 1, name: 'Sprawdź, co jest blisko w Warszawie.' })).toBeVisible();
    } finally {
      await page.goto('admin/wyglad');
      await heading.fill(initial);
      await page.getByRole('button', { name: 'Zapisz wygląd' }).click();
    }
  });

  for (const viewport of [mobile, desktop]) {
    const { width } = viewport;

    test(`wyszukiwanie i szczegóły oferty · ${width}px`, async ({ page }) => {
      await page.setViewportSize(viewport);
      await page.goto('szukaj?q=naprawa');
      const listing = page.getByRole('link', { name: 'Testowa naprawa instalacji' });
      await expect(listing).toHaveCount(1);
      await expect(page.getByText('1 250,50 zł')).toBeVisible();
      await checkAndCapture(page, 'wynik-testowy', width);
      await listing.click();
      await expect(page).toHaveURL(/\/ogloszenia\/oferta\/01JC3S7X0N6XBPACWDT14R6T98$/);
      await expect(page.getByRole('heading', { level: 1, name: 'Testowa naprawa instalacji' })).toBeVisible();
      await expect(page.getByText('1 250,50 zł')).toBeVisible();
      await checkAndCapture(page, 'oferta-testowa', width);
    });

    test(`chroniony panel administratora · ${width}px`, async ({ page, context, baseURL }) => {
      await page.setViewportSize(viewport);
      await page.goto('admin');
      await expect(page).toHaveURL(new URL("logowanie", baseURL).href);
      await context.addCookies([{
        name: 'warszawa_uslugi_session',
        value: await readFile(process.env.STAGE05_FIXTURE_SESSION_FILE, 'utf8'),
        url: baseURL,
      }]);
      const response = await page.goto('admin');
      expect(response.status()).toBe(200);
      expect(response.headers()['cache-control']).toContain('no-store');
      await expect(page.getByRole('heading', { level: 1, name: 'Pulpit' })).toBeVisible();
      await expect(page.getByRole('banner')).toHaveCount(0);
      await expect(page.getByRole('contentinfo')).toHaveCount(0);
      await checkAndCapture(page, 'admin', width);
      if (width <= 840) await page.getByText('Menu administracji', { exact: true }).click();
      const navigation = page.getByRole('navigation', { name: 'Panel administracyjny' });
      const settings = navigation.getByRole('link', { name: 'Ustawienia systemu' });
      const group = navigation.locator('details').filter({ has: page.getByText('Ustawienia systemu', { exact: true }) });
      if (await group.getAttribute('open') === null) await group.locator('summary').click();
      await expect(settings).toBeVisible();
      await settings.click();
      await expect(page.getByRole('heading', { level: 1, name: 'Ustawienia systemu' })).toBeVisible();
    });
  }
});
