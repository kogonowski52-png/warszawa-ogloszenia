import AxeBuilder from '@axe-core/playwright';
import { expect, test } from '@playwright/test';
import { createHmac } from 'node:crypto';
import { execFile } from 'node:child_process';
import { mkdir, readFile } from 'node:fs/promises';
import { join } from 'node:path';
import { promisify } from 'node:util';

test.describe.configure({ mode: 'serial' });
const exec = promisify(execFile);
const folder = join(process.env.STAGE11_OUTPUT_DIR ?? 'test-results-stage11', 'monetization-gallery');
let actors, target, business, bundle;

test.beforeAll(async () => {
    if (!process.env.STAGE11_TARGETS) return;
    actors = JSON.parse(await readFile(process.env.STAGE10_SESSIONS, 'utf8'));
    target = JSON.parse(await readFile(process.env.STAGE11_TARGETS, 'utf8'));
    await mkdir(folder, { recursive: true });
});
test.beforeEach(() => test.skip(!target, 'Wymaga wydzielonej bazy Etapu 11.'));

async function actor(page, role) {
    await page.context().clearCookies();
    if (role) await page.context().addCookies([{ ...actors[role], url: process.env.STAGE05_URL, httpOnly: true, secure: true }]);
}

async function shot(page, name, size = { width: 1440, height: 1000 }) {
    await page.setViewportSize(size);
    await page.evaluate(() => document.fonts.ready);
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1)).toBe(true);
    const { violations } = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa']).analyze();
    expect(violations.map(item => ({ id: item.id, nodes: item.nodes.map(node => node.target) }))).toEqual([]);
    await page.screenshot({ path: join(folder, name), fullPage: true, animations: 'disabled' });
}

async function fixture(command, ...args) {
    const { stdout } = await exec('docker', ['exec', '-u', 'www-data', process.env.STAGE10_WEB_CONTAINER,
        'php', '/tmp/monetization-fixture.php', command, ...args]);
    return stdout ? JSON.parse(stdout) : undefined;
}

async function cron() {
    await exec('docker', ['exec', '-u', 'www-data', process.env.STAGE10_WEB_CONTAINER, 'php', '/var/www/html/ogloszenia/cron-5min.php']);
}

async function status(order) {
    const { stdout } = await exec('docker', ['exec', '-u', 'www-data', process.env.STAGE10_WEB_CONTAINER,
        'php', '/tmp/finance-fixture.php', 'state', order]);
    return JSON.parse(stdout);
}

async function waitFor(order, field, value) {
    await expect.poll(async () => {
        await cron();
        return (await status(order))[field];
    }, { timeout: 24_000, intervals: [300, 500, 800] }).toBe(value);
}

async function order(page, group, sku, resource, screens = {}) {
    await page.goto('cennik?sekcja=' + group + '&produkt=' + sku);
    const card = page.locator('.mon-product').filter({ has: page.locator('input[name=sku][value="' + sku + '"]') });
    if (resource) await card.locator('[name=target]').selectOption(resource);
    await card.getByRole('button', { name: /Dodaj do koszyka|Wybierz okres/ }).click();
    await expect(page.getByRole('heading', { name: 'Koszyk', exact: true })).toBeVisible();
    if (screens.cart) await shot(page, screens.cart);
    await page.getByRole('link', { name: 'Przejdź do płatności' }).click();
    await page.getByLabel('Imię i nazwisko lub nazwa').fill(resource === target.company ? 'Stolarnia nad Wisłą' : 'Alicja Zawadzka');
    await page.getByLabel('Ulica i numer').fill('Przykładowa 12');
    await page.getByLabel('Kod pocztowy').fill('00-010');
    await page.getByLabel('Miejscowość').fill('Warszawa');
    await page.getByLabel('Operator testowy').check();
    await page.getByRole('checkbox', { name: /Akceptuję/ }).check();
    await page.getByRole('checkbox', { name: /Proszę/ }).check();
    if (screens.checkout) await shot(page, screens.checkout);
    await page.getByRole('button', { name: 'Zamawiam z obowiązkiem zapłaty' }).click();
    await expect(page.getByRole('heading', { name: 'Oczekuje na płatność' })).toBeVisible();
    const id = new URL(page.url()).pathname.split('/').at(-1);
    expect(id).toMatch(/^[0-9A-Z]{26}$/);
    await waitFor(id, 'payment', 'open');
    return id;
}

async function pay(page, id, repetitions = 1) {
    const payment = await status(id);
    const data = JSON.stringify({ reference: payment.reference, remote_id: payment.remote_id, gross: payment.gross, currency: payment.currency });
    const sign = createHmac('sha256', process.env.STAGE10_TEST_KEY).update(data).digest('hex');
    const responses = await Promise.all(Array.from({ length: repetitions }, () =>
        page.request.post('platnosci/powiadomienia/test', { data, headers: { 'Content-Type': 'application/json', 'X-Test-Signature': sign } })));
    expect(responses.map(response => response.status())).toEqual(Array(repetitions).fill(200));
    await waitFor(id, 'status', 'fulfilled');
    await waitFor(id, 'invoices', 1);
}

async function submit(page, endpoint, payload) {
    const csrf = await page.locator('input[name=_token]').first().getAttribute('value');
    return page.request.post(endpoint, { form: { ...payload, _token: csrf }, headers: { Accept: 'application/json' }, maxRedirects: 0 });
}

test('@monetization publikacja opłacona i zatwierdzona przed uruchomieniem okresu', async ({ page }) => {
    await actor(page, 'buyer');
    await page.goto('cennik/');
    await expect(page.getByRole('heading', { name: 'Cennik Warszawa Usługi' })).toBeVisible();
    await shot(page, '01-cennik-1920.png', { width: 1920, height: 1080 });
    await shot(page, '02-cennik-telefon.png', { width: 390, height: 844 });
    const bought = await order(page, 'publikacja', 'publication', target.paid);
    expect((await fixture('listing', target.paid)).grant).toBe(0);
    await pay(page, bought, 10);
    expect(await fixture('listing', target.paid)).toMatchObject({ status: 'awaiting_payment', cycles: 0, grant: 1 });
    await page.goto('konto/pakiety');
    const step = await submit(page, 'konto/ogloszenia/' + target.paid + '/wyslij', { version: 1 });
    expect(step.status()).toBe(302);
    const review = await fixture('listing', target.paid);
    expect(review.status).toBe('awaiting_moderation');
    await actor(page, 'admin');
    await page.goto(review.review_url);
    const reviewForm = page.locator('form[action$="/decyzja"]');
    const reviewUrl = await reviewForm.getAttribute('action');
    expect((await submit(page, reviewUrl, { decision: 'approve', reason: 'Weryfikacja moderacji płatnej publikacji', confirm: 1 })).status()).toBe(302);
    await actor(page, 'buyer');
    await page.goto('konto/pakiety');
    const action = await page.request.post('konto/ogloszenia/' + target.paid + '/akcja', {
        form: { action: 'publish', _token: await page.locator('input[name=_token]').first().getAttribute('value') },
        headers: { Accept: 'application/json' }, maxRedirects: 0,
    });
    expect(action.status()).toBe(302);
    expect(await fixture('listing', target.paid)).toMatchObject({ status: 'published', cycles: 1, grant: 0 });
});

test('@monetization promocja spełnia filtry i wygasa na odczycie', async ({ page }) => {
    await actor(page, 'buyer');
    await page.goto('cennik?sekcja=promowanie');
    await shot(page, '05-cennik-promocji.png');
    const bought = await order(page, 'promowanie', 'listing-combo-1d', target.public,
        { cart: '06-koszyk-promocji.png', checkout: '07-platnosc-promocji.png' });
    const before = (await fixture('listing', target.public)).published;
    await pay(page, bought);
    const impression = page.waitForResponse(response => response.url().includes('/wyswietlenie?') && response.status() === 204, { timeout: 12_000 });
    await page.goto('');
    const promoted = page.getByRole('region', { name: 'Promowane ogłoszenia' });
    await expect(promoted.getByText('Renowacja mebli na Mokotowie')).toBeVisible();
    await shot(page, '08-promowana-oferta-1920.png', { width: 1920, height: 1080 });
    await promoted.scrollIntoViewIfNeeded();
    await impression;
    await promoted.getByRole('link', { name: 'Renowacja mebli na Mokotowie' }).click();
    await expect(page.getByRole('heading', { name: 'Renowacja mebli na Mokotowie' })).toBeVisible();
    await page.goto('szukaj?cena_od=5000');
    await expect(page.getByRole('region', { name: 'Promowane ogłoszenia' })).toHaveCount(0);
    await page.goto('konto/pakiety');
    await shot(page, '09-statystyki-promocji.png');
    await fixture('expire-promotion', bought);
    await page.goto('');
    await expect(page.getByRole('region', { name: 'Promowane ogłoszenia' })).toHaveCount(0);
    expect((await fixture('listing', target.public)).published).toBe(before);
});

test('@monetization Premium wygasa z zachowaniem usług firmy', async ({ page }) => {
    await actor(page, 'company');
    await page.goto('cennik?sekcja=zlecenia');
    await shot(page, '21-pakiety-kontaktow.png');
    await page.goto('cennik?sekcja=abonamenty');
    await shot(page, '03-porownanie-planow.png');
    await shot(page, '04-porownanie-planow-tablet.png', { width: 768, height: 1024 });
    const bought = await order(page, 'abonamenty', 'plan-premium-30d', target.company,
        { checkout: '22-zakup-abonamentu.png' });
    await pay(page, bought);
    expect(await fixture('fixture-company-tier')).toMatchObject({ tier: 'premium', entries: 1, terms: 1 });
    await page.goto('konto/biznes/' + target.company + '/abonament');
    await shot(page, '10-abonament-premium.png');
    await fixture('expire-premium');
    expect(await fixture('fixture-company-tier')).toMatchObject({ tier: 'free', entries: 1 });
    await page.reload();
    await shot(page, '11-abonament-po-wygasnieciu.png');

    const campaign = await order(page, 'firmy', 'company-directory-7d', target.company);
    await pay(page, campaign);
    await page.goto('firmy/');
    await expect(page.getByRole('region', { name: 'Promowane firmy' })
        .getByRole('link', { name: 'Stolarnia nad Wisłą' })).toBeVisible();
    await shot(page, '23-promowana-firma.png');
});

test('@monetization ręczne odnowienie Business dopisuje jeden opłacony okres', async ({ page }) => {
    await actor(page, 'company');
    business = await order(page, 'abonamenty', 'plan-business-30d', target.company);
    await pay(page, business);
    await page.goto('konto/biznes/' + target.company + '/abonament');
    await expect(page.getByText('Zespół', { exact: true })).toBeVisible();
    await page.getByRole('link', { name: 'Odnów ręcznie' }).click();
    await expect(page.getByRole('heading', { name: /Firma Business/ })).toBeVisible();
    const next = await order(page, 'abonamenty', 'plan-business-30d', target.company);
    await pay(page, next, 10);
    const current = (await fixture('sale', business)).terms[0];
    const renewal = (await fixture('sale', next)).terms;
    expect(renewal).toHaveLength(1);
    expect(renewal[0].starts_at).toBe(current.ends_at);
    await page.goto('konto/biznes/' + target.company + '/abonament');
    await shot(page, '12-abonament-business-telefon.png', { width: 390, height: 844 });
});

test('@monetization dwaj pracownicy konkurują o jedną publikację firmy', async () => {
    const result = await fixture('race', ...target.race);
    expect(result).toEqual({ results: [0, 2], used: 1, remaining: 0 });
});

test('@monetization zestaw przydziela komplet uprawnień raz przy dziesięciu webhookach', async ({ page }) => {
    await actor(page, 'buyer');
    await page.goto('cennik?sekcja=pakiety');
    await shot(page, '20-pakiety-publikacji.png');
    bundle = await order(page, 'pakiety', 'bundle-start');
    await pay(page, bundle, 10);
    const detail = await fixture('sale', bundle);
    expect(detail.packs.map(pack => pack.kind).sort()).toEqual(['listing_promo', 'photos', 'publication']);
    expect(detail.documents).toHaveLength(1);
    await page.goto('konto/pakiety');
    await shot(page, '13-pakiety-i-historia.png');
});

test('@monetization wyłączenie odnowienia zachowuje opłacony dostęp bez obciążeń', async ({ page }) => {
    await actor(page, 'company');
    await page.goto('konto/biznes/' + target.company + '/abonament');
    const before = await fixture('fixture-company-tier');
    await page.getByRole('button', { name: 'Wyłącz przypomnienia o odnowieniu' }).click();
    await expect(page.getByText('Przypomnienia o zakupie kolejnego okresu są wyłączone.')).toBeVisible();
    await cron();
    expect(await fixture('fixture-company-tier')).toEqual({ ...before, cancelled: true });
});

test('@monetization przydział administratora działa do daty końca', async ({ page }) => {
    await actor(page, 'admin');
    await page.goto('admin/monetyzacja/uprawnienia');
    await page.getByLabel('Identyfikator konta').fill(target.owner);
    await page.getByLabel('Powód', { exact: true }).fill('Próba czasowego uprawnienia');
    await page.getByRole('button', { name: 'Przyznaj uprawnienie' }).click();
    await expect(page.getByText('Zapisano operację i jej historię.')).toBeVisible();
    await shot(page, '14-admin-uprawnienia.png');
    expect(await fixture('expire-manual')).toEqual({ available: false });
});

test('@monetization pełny zwrot tworzy korektę i cofa przydziały zestawu', async ({ page }) => {
    await fixture('refund', bundle);
    await waitFor(bundle, 'status', 'refunded');
    await waitFor(bundle, 'corrections', 1);
    await cron();
    const refunded = await fixture('sale', bundle);
    expect(refunded.packs.every(pack => pack.revoked_at && pack.remaining === 0)).toBe(true);
    expect(refunded.documents).toHaveLength(2);
    for (const field of ['gross', 'net', 'tax']) expect(refunded.documents.reduce((sum, doc) => sum + doc[field], 0)).toBe(0);
    await actor(page, 'buyer');
    await page.goto('konto/zakupy/' + bundle);
    await shot(page, '15-zamowienie-po-zwrocie.png');
});

test('@monetization odbudowa daje zgodność ze źródłem i raport z datą', async ({ page }) => {
    const first = await fixture('rollup');
    expect(first).toMatchObject({ basis: 'daily', verified: true, source: first.gross });
    expect(await fixture('rollup')).toEqual(first);
    await actor(page, 'admin');
    await page.goto('admin/monetyzacja/raporty');
    await shot(page, '16-admin-raport-abonamentow.png');
    await page.goto('admin/monetyzacja/agregaty');
    await shot(page, '17-admin-agregaty.png');
    await page.goto('admin/monetyzacja/promocje');
    await shot(page, '18-admin-promocje.png');
    await page.goto('admin/finanse/');
    await expect(page.getByText('Agregaty dzienne', { exact: false })).toBeVisible();
    await shot(page, '24-pulpit-finansowy.png');
});

test('@monetization niezainstalowany sprzedawca blokuje sprzedaż i tryb testowy', async ({ page }) => {
    await actor(page);
    const blocked = new URL('cennik/','' + process.env.STAGE10_DISABLED_URL).href;
    await page.goto(blocked);
    await expect(page.getByText('Zakupy są chwilowo niedostępne.')).toBeVisible();
    await expect(page.getByRole('button', { name: 'Dodaj do koszyka' })).toHaveCount(0);
    await shot(page, '19-cennik-320.png', { width: 320, height: 800 });
});
