import AxeBuilder from '@axe-core/playwright';
import { test, expect } from '@playwright/test';
import { execFile } from 'node:child_process';
import { createHmac } from 'node:crypto';
import { readFile, mkdir, writeFile } from 'node:fs/promises';
import { join } from 'node:path';
import { promisify } from 'node:util';

test.describe.configure({ mode: 'serial' });
const exec = promisify(execFile);
const folder = join(process.env.STAGE10_OUTPUT_DIR ?? 'test-results-stage10', 'finance-gallery');
let fixture;
let firstOrder;
let companyOrder;

test.beforeAll(async () => {
    if (!process.env.STAGE10_SESSIONS) return;
    fixture = JSON.parse(await readFile(process.env.STAGE10_SESSIONS, 'utf8'));
    await mkdir(folder, { recursive: true });
});

test.beforeEach(() => test.skip(!fixture, 'Wymaga wydzielonej bazy i testowego Apache.'));

async function actor(page, role) {
    await page.context().clearCookies();
    await page.context().addCookies([{ ...fixture[role], url: process.env.STAGE05_URL, httpOnly: true, secure: true }]);
}

async function audit(page) {
    const { violations } = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa']).analyze();
    expect(violations.map(item => ({ id: item.id, nodes: item.nodes.map(node => node.target) }))).toEqual([]);
}

async function shot(page, file) {
    await page.screenshot({ path: join(folder, file), fullPage: true, animations: 'disabled' });
}

async function fixtureCommand(...args) {
    const { stdout } = await exec('docker', ['exec', '-u', 'www-data', process.env.STAGE10_WEB_CONTAINER,
        'php', '/tmp/finance-fixture.php', ...args]);
    return stdout ? JSON.parse(stdout) : undefined;
}

async function cron() {
    await exec('docker', ['exec', '-u', 'www-data', process.env.STAGE10_WEB_CONTAINER, 'php', '/var/www/html/ogloszenia/cron-5min.php']);
}

async function awaitState(order, key, value) {
    await expect.poll(async () => {
        await cron();
        return (await fixtureCommand('state', order))[key];
    }, { timeout: 18_000, intervals: [300, 400, 800] }).toBe(value);
}

async function createOrder(page, sku, target, save = false) {
    await page.goto('sklep');
    const card = page.locator('.finance-card').filter({ has: page.locator('input[name=sku][value="' + sku + '"]') });
    await card.locator('select').selectOption(target);
    await card.getByRole('button', { name: 'Dodaj do koszyka' }).click();
    await expect(page.getByRole('heading', { name: 'Koszyk', exact: true })).toBeVisible();
    if (save) await shot(page, '02-koszyk.png');
    await page.getByRole('link', { name: 'Przejdź do płatności' }).click();
    await page.getByLabel('Imię i nazwisko lub nazwa').fill(sku === 'publication' ? 'Alicja Zawadzka' : 'Pracownia Mokotów');
    await page.getByLabel('Ulica i numer').fill('Przykładowa 12');
    await page.getByLabel('Kod pocztowy').fill('00-010');
    await page.getByLabel('Miejscowość').fill('Warszawa');
    await page.getByLabel('Operator testowy').check();
    await page.getByRole('checkbox', { name: /Akceptuję/ }).check();
    await page.getByRole('checkbox', { name: /Proszę/ }).check();
    if (save) {
        await audit(page);
        await shot(page, '03-checkout.png');
        await page.locator('fieldset').filter({ has: page.getByText('Operator płatności', { exact: true }) })
            .screenshot({ path: join(folder, '04-wybor-platnosci.png') });
    }
    await page.getByRole('button', { name: 'Zamawiam z obowiązkiem zapłaty' }).click();
    await expect(page.getByRole('heading', { name: 'Oczekuje na płatność' })).toBeVisible();
    const order = new URL(page.url()).pathname.split('/').at(-1);
    expect(order).toMatch(/^[0-9A-Z]{26}$/);
    if (save) await shot(page, '05-oczekiwanie.png');
    await awaitState(order, 'payment', 'open');
    return order;
}

async function signedPost(page, state, override = {}) {
    const body = JSON.stringify({ reference: state.reference, remote_id: state.remote_id, gross: state.gross, currency: state.currency, ...override });
    const sign = createHmac('sha256', process.env.STAGE10_TEST_KEY).update(body).digest('hex');
    return page.request.post('platnosci/powiadomienia/test', { data: body,
        headers: { 'Content-Type': 'application/json', 'X-Test-Signature': sign } });
}

test('@finance zakup publikacji przez sklep, koszyk i operatora testowego', async ({ page }) => {
    await actor(page, 'buyer');
    await page.setViewportSize({ width: 1920, height: 1080 });
    await page.goto('sklep');
    await expect(page.getByRole('heading', { name: 'Sklep Warszawa Usługi' })).toBeVisible();
    await audit(page);
    await shot(page, '01-katalog.png');
    firstOrder = await createOrder(page, 'publication', fixture.listings[0], true);
    await page.reload();
    await page.getByRole('link', { name: 'Przejdź do płatności' }).click();
    await expect(page.getByRole('heading', { name: 'Płatność testowa', exact: true })).toBeVisible();
    await page.getByRole('button', { name: 'Potwierdź płatność testową' }).click();
    await awaitState(firstOrder, 'status', 'fulfilled');
    await page.reload();
    await expect(page.getByRole('heading', { name: 'Zrealizowane' })).toBeVisible();
    expect((await fixtureCommand('state', firstOrder)).listing_grants).toBe(1);
    await shot(page, '06-potwierdzenie.png');
    await page.goto('konto/zakupy');
    await shot(page, '07-historia-zakupow.png');
});

test('@finance dziesięć równoczesnych webhooków daje jedną fakturę i przydział', async ({ page }) => {
    await actor(page, 'buyer');
    const order = await createOrder(page, 'publication', fixture.listings[1]);
    const state = await fixtureCommand('state', order);
    const results = await Promise.all(Array.from({ length: 10 }, () => signedPost(page, state)));
    expect(results.map(response => response.status())).toEqual(Array(10).fill(200));
    await awaitState(order, 'status', 'fulfilled');
    const confirmed = await fixtureCommand('state', order);
    expect(confirmed.events).toBe(1);
    expect(confirmed.invoices).toBe(1);
    expect(confirmed.listing_grants).toBe(1);
});

test('@finance cudze dokumenty, podrobione powiadomienie i cena spoza koszyka', async ({ page }) => {
    await actor(page, 'other');
    const sale = await fixtureCommand('state', firstOrder);
    expect((await page.request.get('konto/zakupy/' + firstOrder + '/dokument/' + sale.document + '/pdf')).status()).toBe(404);
    const fake = await page.request.post('platnosci/powiadomienia/test', {
        headers: { 'X-Test-Signature': 'fake' }, data: { reference: sale.reference, gross: 1 } });
    expect(fake.status()).toBe(400);
    expect((await signedPost(page, sale, { gross: 1 })).status()).toBe(409);
    expect((await fixtureCommand('state', firstOrder)).gross).toBe(1230);
});

test('@finance równoczesna rezerwacja zwrotu i decyzja administratora', async ({ page }) => {
    await actor(page, 'buyer');
    await page.goto('konto/zakupy/' + firstOrder);
    const form = page.locator('form[action$="/zwrot"]');
    const csrf = await form.locator('input[name=_token]').getAttribute('value');
    const results = await Promise.all(['270d3aad-8e2c-4bd0-8dff-33fbbc2191b0','270d3aad-8e2c-4bd0-8dff-33fbbc2191b1'].map(key =>
        page.request.post('konto/zakupy/' + firstOrder + '/zwrot', { headers: { Accept: 'application/json' },
            form: { _token: csrf, key, reason: 'Wniosek kontrolny o częściowy zwrot', gross: 800 }, maxRedirects: 0 })));
    expect(results.map(response => response.status()).sort()).toEqual([302, 422]);
    expect((await fixtureCommand('state', firstOrder)).reserved).toBe(800);
    await actor(page, 'admin');
    await page.goto('admin/finanse/zwroty');
    await shot(page, '13-zwroty.png');
    await page.getByRole('button', { name: 'Zatwierdź zwrot' }).click();
    await awaitState(firstOrder, 'status', 'partially_refunded');
    await awaitState(firstOrder, 'corrections', 1);
});

test('@finance kredyty są przyznane na koncie właściwej firmy tylko raz', async ({ page }) => {
    await actor(page, 'company');
    companyOrder = await createOrder(page, 'lead-answers-10', fixture.site);
    const state = await fixtureCommand('state', companyOrder);
    expect((await signedPost(page, state)).status()).toBe(200);
    await awaitState(companyOrder, 'status', 'fulfilled');
    expect(Number((await fixtureCommand('state', companyOrder)).credits)).toBe(10);
    await page.goto('konto/biznes/' + fixture.site + '/rozliczenia');
    await expect(page.getByText('Dostępne odpowiedzi')).toBeVisible();
    await shot(page, '09-finanse-firmy.png');
});

test('@finance potwierdzona wpłata przeżywa chwilową awarię przydziału', async ({ page }) => {
    await actor(page, 'company');
    const order = await createOrder(page, 'company-premium-30', fixture.site);
    await fixtureCommand('suspend', fixture.site);
    expect((await signedPost(page, await fixtureCommand('state', order))).status()).toBe(200);
    await awaitState(order, 'payment', 'captured');
    expect((await fixtureCommand('state', order)).status).toBe('paid');
    await fixtureCommand('resume', fixture.site);
    await awaitState(order, 'status', 'fulfilled');
});

test('@finance faktura PDF, XML FA(3) i widoki administracyjne', async ({ page }) => {
    await actor(page, 'buyer');
    const state = await fixtureCommand('state', firstOrder, 'xml');
    expect(state.xml).toContain('<RodzajFaktury>VAT</RodzajFaktury>');
    const pdf = await page.request.get('konto/zakupy/' + firstOrder + '/dokument/' + state.document + '/pdf');
    expect((await pdf.body()).subarray(0, 5).toString()).toBe('%PDF-');
    await writeFile(join(folder, '08-faktura-testowa.pdf'), await pdf.body());
    // Chromium renders the actual PDF through its native PDF viewer in the full browser.
    await page.goto('konto/zakupy/' + firstOrder);
    await expect(page.getByText('Faktura', { exact: true })).toBeVisible();
    await actor(page, 'admin');
    for (const [view, name] of [['', '10-pulpit-finansowy'], ['produkty','11-produkty'], ['kupony','12-kupony'], ['ksef','14-ksef'],
        ['uzgadnianie','15-uzgadnianie'], ['raporty','16-raporty']]) {
        const response = await page.goto('admin/finanse' + (view ? '/' + view : ''));
        expect(response.status()).toBe(200);
        if (view === '') await audit(page);
        await shot(page, name + '.png');
    }
});

test('@finance domyślna paczka blokuje produkcyjne płatności i widoki mieszczą się na telefonie', async ({ page }) => {
    const live = await page.goto(process.env.STAGE10_DISABLED_URL + 'sklep');
    expect(live.status()).toBe(200);
    await expect(page.getByText('Zakupy są chwilowo niedostępne.')).toBeVisible();
    const disabled = await page.request.post(process.env.STAGE10_DISABLED_URL + 'platnosci/powiadomienia/test', { data: {} });
    expect(disabled.status()).toBe(404);
    await actor(page, 'buyer');
    await page.setViewportSize({ width: 320, height: 740 });
    await page.goto('sklep');
    expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(320);
    for (const [width, height, file] of [[390,844,'17-katalog-mobile'], [768,1024,'18-zamowienie-tablet'], [390,844,'19-zamowienie-mobile']]) {
        await page.setViewportSize({ width, height });
        await page.goto(file.includes('katalog') ? 'sklep' : 'konto/zakupy/' + firstOrder);
        expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(width);
        await shot(page, file + '.png');
    }
});
