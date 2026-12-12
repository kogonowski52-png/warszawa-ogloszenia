import AxeBuilder from '@axe-core/playwright';
import { expect, test } from '@playwright/test';
import { mkdir, readFile } from 'node:fs/promises';
import { join } from 'node:path';
import { mailLink, signIn } from './session-fixtures.js';

const captures = process.env.STAGE05_SCREENSHOTS_DIR ?? 'test-results-stage05/screenshots';
const password = 'haslo-izolowanej-proby-05';
const demoPhone = '+48000000000';

async function capture(page, name, fullPage = false) {
  const width = page.viewportSize().width;
  await page.evaluate(() => document.fonts.ready);
  expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(width);
  const assessment = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']).analyze();
  expect(assessment.violations.map(({ id, nodes }) => ({ id, targets: nodes.map(node => node.target) }))).toEqual([]);
  await mkdir(captures, { recursive: true });
  await page.screenshot({ path: join(captures, `ogloszenia-${name}-${width}.png`), animations: 'disabled', fullPage });
}

async function register(page, request, name, email, company = false) {
  await page.goto('rejestracja');
  if (company) await page.getByRole('radio', { name: 'Konto firmowe' }).check();
  await page.getByLabel('Imię lub nazwa wyświetlana').fill(name);
  await page.getByLabel('Adres e-mail', { exact: true }).fill(email);
  await page.getByLabel('Nowe hasło', { exact: true }).fill(password);
  await page.getByLabel('Powtórz hasło').fill(password);
  await page.getByRole('checkbox', { name: /Akceptuję regulamin/ }).check();
  await page.getByRole('checkbox', { name: /Zapoznałem się/ }).check();
  await page.getByRole('button', { name: 'Utwórz konto' }).click();
  await expect(page.getByRole('heading', { name: 'Potwierdź adres e-mail' })).toBeVisible();
  await page.goto(await mailLink(request, email, 'Potwierdź adres e-mail'));
  await page.getByRole('button', { name: 'Aktywuj konto' }).click();
  await signIn(page, email, password);
  await expect(page.getByRole('heading', { name: 'Moje konto', level: 1 })).toBeVisible();
}

async function wizard(page, name, options = {}) {
  const { screenshots = false, company = false } = options;
  const next = () => page.getByRole('button', { name: 'Zapisz i przejdź dalej', exact: true }).click();
  const shot = async step => { if (screenshots) await capture(page, `kreator-${step}`, true); };
  await page.goto('dodaj');
  await page.getByLabel('Kategoria lub podkategoria').selectOption({ label: 'Usługi' });
  await page.getByLabel('Rodzaj ogłoszenia').selectOption({ label: 'Oferuję usługę' });
  await shot(1);
  await page.getByRole('button', { name: 'Utwórz szkic' }).click();
  await page.getByLabel('Tytuł', { exact: true }).fill(name);
  await page.getByLabel('Opis', { exact: true }).fill('Profesjonalne wykonanie i indywidualnie ustalany termin. Oferta z Warszawy, szczegóły uzgadniane z klientem.');
  await expect(page.getByText('Szkic zapisany.')).toBeVisible();
  await page.reload();
  await expect(page.getByLabel('Tytuł', { exact: true })).toHaveValue(name);
  const id = (new URL(page.url()).pathname.match(/\/konto\/ogloszenia\/([A-Z0-9]{26})\//) ?? [])[1];
  expect(Boolean(id)).toBe(true);
  await shot(2);
  await next();
  await page.getByLabel(/Rodzaj usługi/).fill('Montaż i renowacja');
  await page.getByRole('checkbox', { name: 'Warszawa', exact: true }).check();
  await shot(3);
  await next();
  await page.getByLabel(/Dodaj zdjęcia JPG/).setInputFiles(['prototypes/shared/images/komoda.webp', 'prototypes/shared/images/kuchnia.webp']);
  await page.getByRole('button', { name: 'Prześlij zdjęcia' }).click();
  await expect(page.getByRole('img', { name: 'Zdjęcie 2', exact: true })).toBeVisible();
  await shot(4);
  await next();
  await page.getByLabel('Rodzaj ceny').selectOption('fixed');
  await page.getByLabel('Kwota w PLN', { exact: true }).fill('375,50');
  await shot(5);
  await next();
  await page.getByLabel('Dzielnica lub miejscowość').selectOption({ label: 'Mokotów' });
  await page.getByRole('checkbox', { name: /Udostępnij numer/ }).check();
  await page.getByLabel('Numer telefonu do kontaktu').fill(demoPhone);
  if (company) await page.getByRole('checkbox', { name: /Pokaż nazwę mojego przedsiębiorstwa/ }).check();
  await shot(6);
  await next();
  await expect(page.getByRole('heading', { name, exact: true })).toBeVisible();
  await shot(7);
  await next();
  await expect(page.getByText('Bezpłatna publikacja')).toBeVisible();
  await shot(8);
  await next();
  await expect(page.getByRole('button', { name: 'Wyślij ogłoszenie' })).toBeVisible();
  await shot(9);
  await page.getByRole('button', { name: 'Wyślij ogłoszenie' }).click();
  await expect(page.getByRole('heading', { name: 'Moje ogłoszenia', level: 1 })).toBeVisible();
  await expect(page.getByText('Oczekuje na moderację', { exact: true })).toBeVisible();
  return id;
}

async function moderate(browser, baseURL, id, first) {
  const context = await browser.newContext({ baseURL, viewport: { width: 1440, height: 1000 } });
  try {
    await context.addCookies([{
      name: 'warszawa_uslugi_session', url: baseURL,
      value: await readFile(process.env.STAGE05_FIXTURE_SESSION_FILE, 'utf8'),
    }]);
    const page = await context.newPage();
    if (first) {
      await page.goto('admin/ogloszenia?status=awaiting_moderation');
      await expect(page.getByRole('heading', { name: 'Kolejka moderacji' })).toBeVisible();
      await capture(page, 'administracja');
    }
    await page.goto(`admin/ogloszenia/${id}`);
    await expect(page.getByRole('heading', { name: 'Moderacja ogłoszenia' })).toBeVisible();
    if (first) await capture(page, 'moderacja');
    await page.getByLabel('Powód decyzji').fill('Sprawdzono zdjęcia i zgodność z kategorią.');
    await page.getByRole('checkbox', { name: 'Potwierdzam decyzję.' }).check();
    await page.getByRole('button', { name: 'Zapisz decyzję' }).click();
    await expect(page.getByRole('status')).toContainText('Zapisano decyzję moderacji.');
  } finally { await context.close(); }
}

async function publish(page, id, name) {
  await page.goto('konto/ogloszenia');
  const item = page.getByRole('article').filter({ has: page.getByRole('heading', { name, exact: true }) });
  await item.getByRole('button', { name: 'Opublikuj', exact: true }).click();
  await expect(page.getByRole('status')).toContainText('Opublikowane');
  const url = await item.getByRole('link', { name: 'Zobacz ofertę' }).getAttribute('href');
  expect(url).toContain(id);
  return url;
}

test.describe('Cykl ogłoszenia pod /ogloszenia/ @listings', () => {
  test('konto prywatne, galeria, moderacja, kontakt, ulubione, rewizja i zakończenie', async ({ page, browser, request, baseURL }) => {
    test.setTimeout(150_000);
    const name = 'Profesjonalna renowacja stołu';
    await page.setViewportSize({ width: 1440, height: 1000 });
    await register(page, request, 'Marta z Mokotowa', 'ogloszenia-osoba@example.test');
    const id = await wizard(page, name, { screenshots: true });
    const unpublished = await page.goto(`oferta/${id}`);
    expect(unpublished.status()).toBe(404);
    await moderate(browser, baseURL, id, true);
    const url = await publish(page, id, name);
    await capture(page, 'moje');
    await page.goto('./');
    await expect(page.getByRole('link', { name })).toBeVisible();
    await capture(page, 'glowna', true);
    await page.goto('szukaj?q=renowacja');
    await expect(page.getByRole('link', { name })).toBeVisible();
    await capture(page, 'lista');

    const reader = await browser.newContext({ baseURL, viewport: { width: 390, height: 844 } });
    try {
      const second = await reader.newPage();
      await second.goto(url);
      await expect(second.getByRole('heading', { name, level: 1 })).toBeVisible();
      await expect(second.getByText(demoPhone)).toHaveCount(0);
      await capture(second, 'szczegoly');
      await second.setViewportSize({ width: 1440, height: 1000 });
      await capture(second, 'szczegoly');
      await second.getByRole('button', { name: 'Powiększ zdjęcie 1' }).click();
      await expect(second.getByRole('dialog')).toBeVisible();
      await second.keyboard.press('Escape');
      await expect(second.getByRole('dialog')).toHaveCount(0);
      await second.getByRole('button', { name: 'Dodaj do ulubionych', exact: true }).click();
      await second.goto('ulubione');
      await expect(second.getByRole('link', { name })).toBeVisible();
      await register(second, request, 'Klient testowy', 'ogloszenia-klient@example.test');
      await second.goto('ulubione');
      await expect(second.getByRole('heading', { name: 'Ulubione ogłoszenia (1)' })).toBeVisible();
      await capture(second, 'ulubione');
      await second.goto(url);
      await second.getByRole('button', { name: 'Pokaż numer telefonu' }).click();
      await expect(second.getByRole('link', { name: 'Zadzwoń' })).toHaveAttribute('href', `tel:${demoPhone}`);
    } finally { await reader.close(); }

    await page.goto(`konto/ogloszenia/${id}/statystyki`);
    await expect(page.getByRole('heading', { name: 'Statystyki ogłoszenia', level: 1 })).toBeVisible();
    await capture(page, 'statystyki');
    await page.setViewportSize({ width: 320, height: 740 });
    await page.goto(`konto/ogloszenia/${id}/edytuj/2`);
    await page.getByLabel('Tytuł', { exact: true }).fill('Renowacja stołu i drewnianych krzeseł');
    await expect(page.getByText('Szkic zapisany.')).toBeVisible();
    await page.evaluate(() => window.scrollTo(0, 0));
    await capture(page, 'kreator-2');
    expect((await page.goto(url)).status()).toBe(404);
    await page.goto(`konto/ogloszenia/${id}/edytuj/9`);
    await page.getByRole('button', { name: 'Wyślij ogłoszenie' }).click();
    await expect(page.getByText('Oczekuje na moderację', { exact: true })).toBeVisible();
    await moderate(browser, baseURL, id, false);
    const revised = await publish(page, id, 'Renowacja stołu i drewnianych krzeseł');
    expect(new URL((await page.goto(url)).url()).pathname).toBe(new URL(revised).pathname);
    await page.goto('konto/ogloszenia');
    await page.getByRole('button', { name: 'Zakończ', exact: true }).click();
    expect((await page.goto(revised)).status()).toBe(410);
  });

  test('konto firmowe tworzy ofertę i pokazuje wybraną publiczną nazwę firmy', async ({ page, browser, request, baseURL }) => {
    test.setTimeout(120_000);
    await page.setViewportSize({ width: 390, height: 844 });
    await register(page, request, 'Konto firmowe testowe', 'ogloszenia-firma@example.test', true);
    await page.goto('konto/firma');
    await page.getByLabel('Nazwa przedsiębiorstwa').fill('Warsztat testowy');
    await page.getByLabel('NIP', { exact: true }).fill('5260250274');
    await page.getByLabel('Adres', { exact: true }).fill('Ulica testowa 10');
    await page.getByLabel('Kod pocztowy').fill('00-010');
    await page.getByLabel('Miejscowość').fill('Warszawa');
    await page.getByLabel('Osoba kontaktowa').fill('Dane testowe');
    await page.getByLabel('Firmowy adres e-mail').fill('prywatny-kontakt@example.test');
    await page.getByRole('button', { name: 'Zapisz dane firmy' }).click();
    const name = 'Firmowy montaż wyposażenia';
    const id = await wizard(page, name, { company: true });
    await moderate(browser, baseURL, id, false);
    const url = await publish(page, id, name);
    await capture(page, 'moje');
    await page.goto(url);
    await expect(page.getByText('Warsztat testowy')).toBeVisible();
    await expect(page.getByText('prywatny-kontakt@example.test')).toHaveCount(0);
    await capture(page, 'firma');
  });
});
