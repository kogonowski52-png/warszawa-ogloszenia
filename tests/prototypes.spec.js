import AxeBuilder from '@axe-core/playwright';
import { expect, test } from '@playwright/test';

const concepts = ['concept-a', 'concept-b', 'concept-c'];
const demoListing = 'Jasne mieszkanie na Powiślu';

test('przełącznik otwiera wszystkie widoki i pozwala wrócić', async ({ page }) => {
  await page.goto('./');
  await expect(page.getByRole('heading', { name: 'Projekty graficzne' })).toBeVisible();
  for (const concept of concepts) {
    const chooser = page.locator(`article.${concept}`);
    const views = [
      ['Strona główna', 'index.html'],
      ['Lista', 'lista.html'],
      ['Szczegóły', 'ogloszenie.html?id=mieszkanie-powisle'],
    ];
    for (const [label, url] of views) {
      await chooser.getByRole('link', { name: label, exact: true }).click();
      expect(new URL(page.url()).pathname + new URL(page.url()).search).toBe(`/ogloszenia/${concept}/${url}`);
      await page.getByRole('link', { name: 'Projekty graficzne' }).first().click();
      await expect(page.getByRole('heading', { name: 'Projekty graficzne' })).toBeVisible();
    }
  }
});

for (const concept of concepts) {
  test.describe(concept, () => {
    test('strona główna zawiera wymagane sekcje', async ({ page }) => {
      await page.goto(`${concept}/`);
      await expect(page.locator('.preview-strip')).toContainText('dane demonstracyjne');
      for (const id of ['kategorie', 'promowane', 'najnowsze', 'firmy', 'uslugi', 'zlecenia', 'dzielnice', 'poradniki']) {
        await expect(page.locator(`#${id}`).getByRole('heading').first()).toBeVisible();
      }
      await expect(page.locator('#dzielnice li')).toHaveCount(18);
      await expect(page.getByRole('complementary', { name: 'Reklama demonstracyjna' }).first()).toBeVisible();
      await page.getByRole('button', { name: 'Jak wybrać fachowca w Warszawie?' }).click();
      await expect(page.getByRole('dialog')).toContainText('rozbicie ceny');
      await page.keyboard.press('Escape');
      await expect(page.getByRole('dialog')).toBeHidden();
    });

    test('wyszukiwanie lokalne, szczegóły, galeria i powrót fokusu', async ({ page }) => {
      await page.goto(`${concept}/`);
      const search = page.getByRole('search');
      await search.getByRole('searchbox').fill('powislu');
      await search.getByLabel('Lokalizacja').selectOption({ label: 'Śródmieście' });
      await search.getByRole('button', { name: 'Szukaj' }).click();
      await expect(page.getByRole('status')).toContainText('Liczba wyników: 1');
      await page.getByRole('link', { name: demoListing }).click();
      await expect(page.getByRole('heading', { level: 1 })).toHaveText(demoListing);
      await expect(page.locator('.main-image img')).toHaveAttribute('src', /mieszkanie\.webp$/);
      await page.getByRole('button', { name: 'Zdjęcie 2 z 2' }).click();
      await expect(page.locator('.main-image img')).toHaveAttribute('src', /kuchnia\.webp$/);
      const contact = page.getByRole('button', { name: 'Skontaktuj się' });
      await contact.click();
      await expect(page.getByRole('dialog')).toBeVisible();
      await page.keyboard.press('Escape');
      await expect(contact).toBeFocused();
    });

    test('filtry, walidacja ceny, sortowanie i tryb listy', async ({ page }) => {
      await page.goto(`${concept}/lista.html`);
      const filters = page.locator('#filtry');
      await filters.getByLabel('Kategoria').selectOption('dom-ogrod');
      await filters.getByLabel('Od', { exact: true }).fill('1000');
      await filters.getByLabel('Do', { exact: true }).fill('500');
      await filters.getByRole('button', { name: 'Zastosuj filtry' }).click();
      await expect.poll(() => filters.getByLabel('Do', { exact: true }).evaluate(input => input.validity.valid)).toBe(false);
      await filters.getByLabel('Od', { exact: true }).clear();
      await filters.getByRole('button', { name: 'Zastosuj filtry' }).click();
      await expect(page.getByRole('status')).toHaveText('Liczba wyników: 1');
      await expect(page.locator('#wyniki')).toContainText('Ceramika z bielańskiej pracowni');
      await page.reload();
      await expect(page.getByRole('status')).toHaveText('Liczba wyników: 1');
      await filters.getByRole('button', { name: 'Wyczyść filtry' }).click();
      await expect(page.getByRole('status')).toHaveText('Liczba wyników: 10');
      await page.getByLabel('Sortowanie').selectOption('cena-malejaco');
      await expect(page.locator('#wyniki h3').first()).toContainText('Miejskie auto');
      const list = page.getByRole('button', { name: 'Lista', exact: true });
      await page.getByRole('button', { name: 'Siatka', exact: true }).click();
      await expect(page.locator('#wyniki')).not.toHaveClass(/as-list/);
      await list.click();
      await expect(list).toHaveAttribute('aria-pressed', 'true');
      await expect(page.locator('#wyniki')).toHaveClass(/as-list/);
    });

    test('obserwowanie i usuwanie oferty z obserwowanych', async ({ page }) => {
      await page.goto(`${concept}/ogloszenie.html?id=mieszkanie-powisle`);
      const button = page.getByRole('button', { name: `Obserwuj: ${demoListing}` });
      await button.click();
      await expect(button).toHaveAttribute('aria-pressed', 'true');
      await page.getByRole('link', { name: 'Obserwowane ogłoszenia', exact: true }).click();
      await expect(page.getByRole('status')).toHaveText('Liczba wyników: 1');
      await page.reload();
      await expect(page.locator('#wyniki')).toContainText(demoListing);
      await button.click();
      await expect(page.getByRole('heading', { name: 'Brak ogłoszeń' })).toBeVisible();
    });

    test('menu mobilne i demonstracyjny podgląd szkicu', async ({ page }) => {
      await page.setViewportSize({ width: 390, height: 844 });
      await page.goto(`${concept}/`);
      const mobile = page.getByRole('navigation', { name: 'Nawigacja mobilna' });
      await mobile.getByRole('button', { name: 'Dodaj' }).click();
      const dialog = page.getByRole('dialog');
      const text = '<b>Przykładowa oferta</b>';
      await dialog.getByLabel('Tytuł').fill(text);
      await dialog.getByRole('button', { name: 'Zobacz podgląd' }).click();
      await expect(dialog.getByRole('heading')).toHaveText('Podgląd szkicu');
      await expect(dialog.getByText(text, { exact: true })).toBeVisible();
      await dialog.getByRole('button', { name: 'Zamknij' }).click();
      await mobile.getByRole('link', { name: 'Szukaj' }).click();
      await expect(page.getByRole('heading', { name: 'Ogłoszenia z Warszawy i okolic' })).toBeVisible();
      await expect(page.locator('.filter-panel')).not.toHaveAttribute('open', '');
      await page.getByText('Filtry', { exact: true }).click();
      await expect(page.getByRole('button', { name: 'Zastosuj filtry' })).toBeVisible();
    });

    test('brak oferty i wyniki dla niepasującej frazy', async ({ page }) => {
      const phrase = '<img src=x>';
      await page.goto(`${concept}/lista.html?q=${encodeURIComponent(phrase)}`);
      await expect(page.getByRole('heading', { name: `Wyniki dla „${phrase}”` })).toBeVisible();
      await expect(page.getByRole('heading', { name: 'Brak ogłoszeń' })).toBeVisible();
      await page.goto(`${concept}/ogloszenie.html?id=brak`);
      await expect(page.getByRole('heading', { name: 'Nie znaleziono ogłoszenia' })).toBeVisible();
    });

    for (const path of ['index.html', 'lista.html', 'ogloszenie.html?id=mieszkanie-powisle']) {
      test(`dostępność WCAG A/AA · ${path}`, async ({ page }) => {
        await page.goto(`${concept}/${path}`);
        await expect(page.getByRole('heading', { level: 1 })).toBeVisible();
        await page.evaluate(() => document.fonts.ready);
        const result = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa']).analyze();
        expect(result.violations.map(({ id, nodes }) => ({ id, targets: nodes.map(node => node.target) }))).toEqual([]);
      });
    }
  });
}

test('kontrakt HTTP prefiksu i nagłówki podglądu', async ({ request, baseURL }) => {
  const slash = await request.get(new URL('/ogloszenia?test=1', baseURL).href, { maxRedirects: 0 });
  expect(slash.status()).toBe(302);
  expect(slash.headers().location).toBe('/ogloszenia/?test=1');
  for (const [pathname, mime] of [
    ['./', /text\/html/],
    ['shared/base.css', /text\/css/],
    ['shared/data.js', /javascript/],
    ['shared/images/mieszkanie.webp', /image\/webp/],
    ['shared/fonts/manrope-latin.woff2', /font\/woff2/],
  ]) {
    const response = await request.head(pathname);
    expect(response.status(), pathname).toBe(200);
    expect(response.headers()['content-type'], pathname).toMatch(mime);
    expect(response.headers()['x-robots-tag']).toBe('noindex, nofollow');
    expect(response.headers()['x-content-type-options']).toBe('nosniff');
  }
  expect((await request.get('/shared/base.css')).status()).toBe(404);
  expect((await request.get('brak.html')).status()).toBe(404);
});

for (const concept of concepts) {
  test(`${concept} · szerokość pola lokalizacji na krawędziach układu`, async ({ page }) => {
    for (const [width, path] of [[320, 'index.html'], [320, 'lista.html'], [1181, 'index.html']]) {
      await page.setViewportSize({ width, height: 900 });
      await page.goto(`${concept}/${path}`);
      const location = page.getByRole('search').getByLabel('Lokalizacja');
      await expect(location).toBeVisible();
      const fits = await location.evaluate(async element => {
        await document.fonts.ready;
        const painter = document.createElement('canvas').getContext('2d');
        painter.font = getComputedStyle(element).font;
        return painter.measureText(element.selectedOptions[0].textContent).width <= element.clientWidth + 1
          && document.documentElement.scrollWidth <= innerWidth;
      });
      expect(fits, `${width} px: ${path}`).toBe(true);
    }
  });
}

test('cena w zapisie liczbowym pozostaje aktywna po odświeżeniu', async ({ page }) => {
  await page.goto('concept-a/lista.html');
  await page.getByLabel('Do', { exact: true }).fill('5e2');
  await page.getByRole('button', { name: 'Zastosuj filtry' }).click();
  await expect(page).toHaveURL(/\?do=500$/);
  const count = await page.getByRole('status').textContent();
  expect(count).not.toBe('Liczba wyników: 10');
  await page.reload();
  await expect(page.getByRole('status')).toHaveText(count);
});
