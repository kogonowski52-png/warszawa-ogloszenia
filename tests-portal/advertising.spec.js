import AxeBuilder from '@axe-core/playwright';
import { devices, expect, test } from '@playwright/test';
import { createHmac } from 'node:crypto';
import { execFile } from 'node:child_process';
import { mkdir, readFile } from 'node:fs/promises';
import { join } from 'node:path';
import { promisify } from 'node:util';

const exec = promisify(execFile);
const folder = join(process.env.STAGE12_OUTPUT_DIR ?? 'test-results-stage12', 'advertising-gallery');
const baseURL = process.env.STAGE05_URL;
const desktop = { width: 1440, height: 1000 };
let targets;
let actors;
let campaign;
let order;

test.describe.configure({ mode: 'serial', timeout: 100_000 });
test.use({ locale: 'pl-PL', actionTimeout: 15000 });
test.beforeAll(async () => {
    if (!process.env.STAGE12_TARGETS) return;
    actors = JSON.parse(await readFile(process.env.STAGE12_SESSIONS ?? process.env.STAGE10_SESSIONS, 'utf8'));
    targets = JSON.parse(await readFile(process.env.STAGE12_TARGETS, 'utf8'));
    await mkdir(folder, { recursive: true });
});
test.beforeEach(() => test.skip(!targets, 'Wymaga wydzielonej bazy Etapu 12.'));

function docker(...args) {
    return exec('docker', ['exec', '-u', 'www-data', process.env.STAGE10_WEB_CONTAINER, ...args]);
}
async function fixture(command, ...args) {
    const { stdout } = await docker('php', '/tmp/advertising-fixture.php', command, ...args);
    return stdout ? JSON.parse(stdout) : undefined;
}
async function cron() {
    await docker('php', '/var/www/html/ogloszenia/cron-5min.php');
}
async function actor(page, role) {
    await page.context().clearCookies();
    if (role) await page.context().addCookies([{ ...actors[role], url: baseURL, httpOnly: true, secure: true }]);
}
async function shot(page, name, size = desktop, axe = true) {
    await page.setViewportSize(size);
    await page.evaluate(async () => {
        await document.fonts.ready;
        await Promise.all([...document.images].filter((img) => img.closest('.ad-slot, .ads-preview-frame') && img.getClientRects().length)
            .map((img) => { img.loading = 'eager'; return img.decode().catch(() => undefined); }));
    });
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= innerWidth + 1)).toBe(true);
    if (axe) {
        const { violations } = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa']).analyze();
        expect(violations.map(({ id, nodes }) => ({ id, targets: nodes.map((node) => node.target) }))).toEqual([]);
    }
    await page.screenshot({ path: join(folder, name), fullPage: true, animations: 'disabled', scale: 'css', timeout: 15_000 });
}
async function pay(page, id) {
    const { stdout } = await docker('php', '/tmp/finance-fixture.php', 'state', id);
    const { reference, remote_id, gross, currency } = JSON.parse(stdout);
    const data = JSON.stringify({ reference, remote_id, gross, currency });
    const sign = createHmac('sha256', process.env.STAGE10_TEST_KEY).update(data).digest('hex');
    const response = await page.request.post('platnosci/powiadomienia/test', {
        headers: { 'Content-Type': 'application/json', 'X-Test-Signature': sign }, data,
    });
    expect(response.status()).toBe(200);
}
async function checkout(page) {
    await page.getByRole('link', { name: 'Przejdź do płatności' }).click();
    await page.getByLabel('Imię i nazwisko lub nazwa').fill('Alicja Zawadzka');
    await page.getByLabel('Ulica i numer').fill('Przykładowa 12');
    await page.getByLabel('Kod pocztowy').fill('00-010');
    await page.getByLabel('Miejscowość').fill('Warszawa');
    await page.getByLabel('Operator testowy').check();
    await page.getByRole('checkbox', { name: /Akceptuję/ }).check();
    await page.getByRole('checkbox', { name: /Proszę/ }).check();
}
async function checkoutOrder(page) {
    await page.getByRole('button', { name: 'Zamawiam z obowiązkiem zapłaty' }).click();
    await expect(page.getByRole('heading', { name: 'Oczekuje na płatność' })).toBeVisible();
    const id = new URL(page.url()).pathname.split('/').filter(Boolean).at(-1);
    expect(id).toMatch(/^[0-9A-Z]{26}$/);
    await expect.poll(async () => {
        await cron();
        const { stdout } = await docker('php', '/tmp/finance-fixture.php', 'state', id);
        return JSON.parse(stdout).payment;
    }, { timeout: 24_000 }).toBe('open');
    return id;
}
async function inSlot(page, code) {
    return page.locator('.ad-slot[data-placement="' + code + '"]');
}

test('@advertising publiczna oferta, puste miejsca i responsywność 320–1920', async ({ page }) => {
    await fixture('enable', 'no');
    await page.goto('./');
    await expect(page.locator('.ad-slot')).toHaveCount(0);
    await shot(page, '01-home-bez-reklam-1920.png', { width: 1920, height: 1050 });
    await page.goto('reklama/');
    await expect(page.getByRole('heading', { name: 'Reklama w Warszawa Usługi' })).toBeVisible();
    await shot(page, '02-oferta-publiczna-1920.png', { width: 1920, height: 1050 });
    await shot(page, '03-oferta-publiczna-320.png', { width: 320, height: 900 });
    await actor(page, 'buyer');
    await page.goto('konto/reklamy/kalendarz');
    await expect(page.getByText('Rotacja dostępna').first()).toBeVisible();
    await shot(page, '04-kalendarz-1440.png');
    await shot(page, '05-kalendarz-768.png', { width: 768, height: 1000 });
});

test('@advertising reklamodawca tworzy, przesyła plik, kupuje, moderacja odblokowuje emisję', async ({ page }) => {
    await actor(page, 'buyer');
    await page.goto('konto/reklamy');
    const enroll = page.locator('form').filter({ has: page.getByLabel('Publiczna nazwa reklamodawcy') });
    await enroll.getByLabel('Publiczna nazwa reklamodawcy').fill('Studio Ogrodów Warszawa');
    await enroll.getByLabel('Publiczna nazwa podmiotu finansującego').fill('Studio Ogrodów Warszawa');
    await enroll.getByRole('checkbox').check();
    await enroll.getByRole('button', { name: 'Zapisz profil' }).click();
    await page.getByLabel('Nazwa kampanii').fill('Projekt ogrodu · Warszawa');
    await page.getByRole('button', { name: 'Utwórz szkic' }).click();
    campaign = new URL(page.url()).pathname.split('/').at(-3);
    await page.getByLabel('Cel kampanii').fill('Zapytania o projekt ogrodu i pomiar');
    await expect(page.getByRole('status')).toContainText('Szkic zapisany');
    await shot(page, '06-kreator-cel-1440.png');
    const next = () => page.getByRole('button', { name: 'Zapisz i przejdź dalej' }).click();
    await next();
    await page.locator('label').filter({ hasText: 'Strona główna · pod nowymi ogłoszeniami' }).getByRole('checkbox').check();
    await next();
    await page.getByRole('checkbox', { name: 'Tablet', exact: true }).uncheck();
    await page.getByRole('checkbox', { name: 'Telefon', exact: true }).uncheck();
    await next();
    await next();
    await shot(page, '07-kreator-harmonogram-1440.png');
    await next();
    const { stdout: banner } = await exec('docker', ['exec', '-u', 'www-data', process.env.STAGE10_WEB_CONTAINER, 'php',
        '/tmp/advertising-fixture.php', 'banner', '970', '250'], { encoding: 'buffer' });
    await page.getByLabel('Tytuł', { exact: true }).fill('Sprawdź projekty ogrodów');
    await page.getByRole('combobox', { name: 'Format', exact: true }).selectOption('billboard');
    await page.getByRole('combobox', { name: 'Urządzenie', exact: true }).selectOption('desktop');
    await page.getByLabel('Adres docelowy HTTPS').fill('https://example.com/ogrody');
    await page.getByLabel('Opis alternatywny obrazu').fill('Projekty ogrodów w Warszawie');
    await page.getByText('Przygotuj baner w przeglądarce', { exact: true }).click();
    await page.getByRole('button', { name: 'Wygeneruj statyczny baner' }).click();
    await expect(page.getByRole('img', { name: 'Podgląd wygenerowanego banera' })).toBeVisible();
    await shot(page, '25-generator-banera-1440.png');
    await page.getByText('Przygotuj baner w przeglądarce', { exact: true }).click();
    await page.getByLabel('Plik kreacji').setInputFiles({ name: 'warszawa.webp', mimeType: 'image/webp', buffer: banner });
    await shot(page, '08-upload-1440.png');
    await page.getByRole('button', { name: 'Dodaj materiał' }).click();
    await expect(page.locator('.ads-preview-card img')).toBeVisible();
    await shot(page, '09-podglad-kreacji-1440.png');
    await page.getByRole('button', { name: 'Telefon', exact: true }).click();
    await expect(page.locator('.ads-preview-card img')).toBeHidden();
    await page.getByRole('button', { name: 'Komputer', exact: true }).click();
    await page.goto('konto/reklamy/' + campaign + '/krok/9');
    await page.getByRole('button', { name: 'Zgłoś kampanię' }).click();
    await page.getByRole('button', { name: 'Zarezerwuj i przejdź do koszyka' }).click();
    await checkout(page);
    await shot(page, '10-checkout-1440.png');
    order = await checkoutOrder(page);
    await pay(page, order);
    await expect.poll(async () => { await cron(); return (await fixture('state', campaign)).booking; }, { timeout: 24_000 }).toBe('confirmed');
    await page.goto('./');
    await expect(page.getByText('Studio Ogrodów Warszawa', { exact: true })).toHaveCount(0);

    await actor(page, 'admin');
    await page.goto('admin/reklamy/moderacja');
    const card = page.locator('[data-ad-campaign="' + campaign + '"]');
    await expect(card).toBeVisible();
    await shot(page, '11-moderacja-1440.png');
    const media = card.locator('form').filter({ has: page.getByRole('button', { name: 'Zapisz decyzję o materiale' }) });
    await media.getByLabel('Powód').fill('Sprawdzono statyczny plik i zaakceptowano adres HTTPS.');
    await media.getByRole('button', { name: 'Zapisz decyzję o materiale' }).click();
    const approve = card.locator('form').filter({ has: page.getByRole('button', { name: 'Zapisz decyzję o kampanii' }) });
    await approve.getByLabel('Powód').fill('Sprawdzono reklamodawcę, podmiot finansujący i powierzchnię.');
    await approve.getByRole('button', { name: 'Zapisz decyzję o kampanii' }).click();
    await expect.poll(async () => { await cron(); return (await fixture('state', campaign)).state; }).toBe('approved');
    await fixture('enable', 'yes');
    await actor(page, null);
    await page.goto('./');
    await expect((await inSlot(page, 'home')).getByText('Studio Ogrodów Warszawa')).toBeVisible();
    await shot(page, '12-home-z-reklamami-1920.png', { width: 1920, height: 1050 });
});

test('@advertising dwóch kupujących rywalizuje o wyłączność w MySQL', async () => {
    for (let round = 0; round < 6; round++) {
        const ids = await Promise.all([fixture('candidate', 'owner', 'listing-search-top'), fixture('candidate', 'other', 'listing-search-top')]);
        const holds = await Promise.all(ids.map((id) => fixture('hold', id)));
        expect(holds.filter((entry) => entry.id)).toHaveLength(1);
        await fixture('release-cart', ids[holds.findIndex((entry) => entry.id)]);
    }
});

test('@advertising płatność po wygaśnięciu i nowa rezerwacja', async ({ page }) => {
    const old = await fixture('candidate', 'owner', 'listing-search-side');
    await actor(page, 'buyer');
    await page.goto('konto/reklamy/' + old + '/krok/10');
    await page.getByRole('button', { name: 'Zarezerwuj i przejdź do koszyka' }).click();
    await checkout(page);
    const late = await checkoutOrder(page);
    await fixture('expire-hold', late);
    const next = await fixture('candidate', 'other', 'listing-search-side');
    expect((await fixture('hold', next)).id).not.toBeNull();
    await pay(page, late);
    await expect.poll(async () => { await cron(); return (await fixture('state', old)).booking; }, { timeout: 24_000 }).toBe('review');
    expect((await fixture('state', next)).booking).toBe('held');
    await actor(page, 'admin');
    await page.goto('admin/reklamy/rezerwacje');
    const proposal = page.locator('details').filter({ hasText: 'Zaproponuj nowy termin' }).first();
    await proposal.locator('summary').click();
    await proposal.getByLabel('Nowy początek w czasie warszawskim').fill(await fixture('reschedule-date', '2'));
    await proposal.getByLabel('Powód').fill('Nowy termin po spóźnionej wpłacie.');
    await proposal.getByRole('button', { name: 'Wyślij propozycję do panelu kampanii' }).click();
    await actor(page, 'buyer');
    await page.goto('konto/reklamy/' + old);
    await page.getByRole('button', { name: 'Akceptuję nowy termin' }).click();
    await expect.poll(async () => { await cron(); return (await fixture('state', old)).booking; }, { timeout: 24_000 }).toBe('confirmed');
    expect((await fixture('state', next)).booking).toBe('held');
});

test('@advertising target ogrodzenia i Mokotów, widoki kategorii, lokalizacji i karta natywna', async ({ page }) => {
    await page.goto('szukaj?kategoria=ogrodzenia&lokalizacja=mokotow');
    await expect((await inSlot(page, 'listing-search-native')).getByText('Ogrodzenia w Twojej okolicy')).toBeVisible();
    await shot(page, '13-wyniki-reklama-natywna-1440.png');
    await shot(page, '14-wyniki-reklama-natywna-390.png', { width: 390, height: 950 });
    await page.goto('szukaj?kategoria=ogrodzenia&lokalizacja=wola');
    await expect(await inSlot(page, 'listing-search-native')).toHaveCount(0);
    await page.goto('kategoria/ogrodzenia');
    await expect(await inSlot(page, 'catalog-category')).toBeVisible();
    await shot(page, '15-reklama-kategorii-1440.png');
    await page.goto('lokalizacja/mokotow');
    await expect(await inSlot(page, 'catalog-location')).toBeVisible();
    await shot(page, '16-reklama-lokalizacji-1440.png');
});

test('@advertising telefon dostaje właściwą kreację bez przepełnienia', async ({ browser }) => {
    const { defaultBrowserType, ...phone } = devices['iPhone 13'];
    expect(defaultBrowserType).toBe('webkit');
    const context = await browser.newContext({ ...phone, baseURL });
    const page = await context.newPage();
    await page.goto('./');
    await expect(await inSlot(page, 'home')).toHaveCount(0);
    await expect(await inSlot(page, 'home-mobile')).toBeVisible();
    await shot(page, '17-home-reklama-mobilna-390.png', { width: 390, height: 950 });
    await shot(page, '18-home-reklama-mobilna-320.png', { width: 320, height: 950 });
    await context.close();
});

test('@advertising nowa wersja obrazu nie zastępuje zaakceptowanego celu', async ({ page }) => {
    await actor(page, 'buyer');
    await page.goto('konto/reklamy/' + campaign + '/krok/6');
    await page.getByRole('combobox', { name: 'Poprzednia wersja', exact: true }).selectOption({ label: 'Sprawdź projekty ogrodów · billboard' });
    const { stdout: banner } = await exec('docker', ['exec', '-u', 'www-data', process.env.STAGE10_WEB_CONTAINER, 'php',
        '/tmp/advertising-fixture.php', 'banner', '970', '250'], { encoding: 'buffer' });
    await page.getByLabel('Tytuł', { exact: true }).fill('Kolejny wariant kreacji');
    await page.getByRole('combobox', { name: 'Format', exact: true }).selectOption('billboard');
    await page.getByRole('combobox', { name: 'Urządzenie', exact: true }).selectOption('desktop');
    await page.getByLabel('Adres docelowy HTTPS').fill('https://example.org/inny-cel');
    await page.getByLabel('Plik kreacji').setInputFiles({ name: 'nowa.webp', mimeType: 'image/webp', buffer: banner });
    await page.getByRole('button', { name: 'Dodaj materiał' }).click();
    await expect(page.locator('.ads-preview-card img')).toHaveCount(2);
    await page.goto('./');
    const href = await (await inSlot(page, 'home')).locator('.ad-material').getAttribute('href');
    const response = await page.request.get(href, { maxRedirects: 0 });
    expect(response.headers().location).toBe('https://example.com/ogrody');
});

test('@advertising zdarzenia są deduplikowane, ostatnia jednostka chroniona przez transakcję', async ({ page }) => {
    await fixture('arm', targets.lastUnit);
    await page.goto('./');
    const slot = await inSlot(page, 'home-between');
    await expect(slot).toBeVisible();
    const one = await slot.getAttribute('data-ad-ticket');
    const csrf = await slot.getAttribute('data-ad-csrf');
    await page.reload();
    const two = await slot.getAttribute('data-ad-ticket');
    const beacon = (key, kind) => page.request.post('reklama/zdarzenie', { headers: { 'X-CSRF-TOKEN': csrf, 'User-Agent': devices['Desktop Chrome'].userAgent },
        data: { key, kind } });
    expect((await beacon(one, 'loaded')).status()).toBe(204);
    expect((await beacon(two, 'loaded')).status()).toBe(204);
    await new Promise((resolve) => setTimeout(resolve, 1150));
    const results = await Promise.all([beacon(one, 'visible'), beacon(two, 'visible'), beacon(one, 'visible')]);
    expect(results.map((result) => result.status())).toEqual([204, 204, 204]);
    const state = await fixture('state', targets.lastUnit);
    expect(state.units).toBe(1);
    expect(state.events.visible).toBe(1);
    const href = await slot.locator('.ad-material').getAttribute('href');
    const clicks = await Promise.all(Array.from({ length: 3 }, () => page.request.get(href, {
        headers: { 'User-Agent': devices['Desktop Chrome'].userAgent }, maxRedirects: 0,
    })));
    expect(clicks.map((response) => response.status())).toEqual([302, 302, 302]);
    expect((await fixture('state', targets.lastUnit)).events.click).toBe(1);
});

test('@advertising wygaśnięcie przed CRON i prywatne zasoby kampanii', async ({ page }) => {
    await page.goto('./');
    await expect(await inSlot(page, 'home-local')).toBeVisible();
    await fixture('expire', targets.local);
    await page.reload();
    await expect(await inSlot(page, 'home-local')).toHaveCount(0);
    const mediaId = (await fixture('state', campaign)).media;
    expect(mediaId).toMatch(/^[0-9A-Z]{26}$/);
    const media = 'konto/reklamy/material/' + mediaId;
    await actor(page, 'buyer');
    expect((await page.request.get(media, { maxRedirects: 0 })).status()).toBe(200);
    await actor(page, 'other');
    for (const path of ['konto/reklamy/' + campaign, 'konto/reklamy/' + campaign + '/raport', media, 'konto/zakupy/' + order]) {
        expect((await page.request.get(path, { maxRedirects: 0 })).status()).toBe(404);
    }
    await page.goto('konto/reklamy');
    await expect(page.locator('.ad-slot')).toHaveCount(0);
});

test('@advertising wyłącznik globalny, raporty i panel finansowy', async ({ page }) => {
    await actor(page, 'admin');
    await docker('php', '/var/www/warszawa-private/artisan', 'config:cache');
    await page.goto('admin/reklamy/powierzchnie');
    await shot(page, '19-administracja-powierzchni-1440.png');
    await page.getByRole('combobox', { name: 'Przełącznik globalny', exact: true }).selectOption('0');
    await page.locator('form').filter({ has: page.getByRole('combobox', { name: 'Przełącznik globalny', exact: true }) }).getByLabel('Powód zmiany').fill('Test globalnego zatrzymania emisji.');
    await page.getByRole('button', { name: 'Zapisz ustawienia', exact: true }).click();
    await page.goto('./');
    await expect(page.locator('.ad-slot')).toHaveCount(0);
    await page.goto('admin/reklamy/ruch');
    await page.getByLabel('Powód', { exact: true }).last().fill('Odbudowa kontrolna po weryfikacji zdarzeń.');
    await page.getByRole('button', { name: 'Zleć odbudowę raportów' }).click();
    await expect.poll(async () => { await cron(); return (await fixture('rollup', targets.lastUnit)).generation; }, { timeout: 24_000 }).toBeGreaterThan(1);
    const counts = await fixture('rollup', targets.lastUnit);
    expect(counts.projected).toBe(counts.events);
    await page.goto('admin/reklamy/raport');
    await shot(page, '20-raport-administratora-1440.png');
    await page.goto('admin/finanse');
    await shot(page, '21-panel-finansowy-1440.png');
    await page.goto('admin/reklamy/sprzedaz?mode=AUTOMATED_TEST');
    await expect(page.getByRole('heading', { name: 'Sprzedaż reklam' })).toBeVisible();
    await expect(page.getByText('Przyjęte brutto')).toBeVisible();
    await shot(page, '26-sprzedaz-reklam-1440.png');
    await page.goto('admin/reklamy/artykuly');
    await expect(page.getByRole('heading', { name: 'Briefy artykułów sponsorowanych' })).toBeVisible();
    await shot(page, '27-briefy-sponsorowane-1440.png');
    await actor(page, 'buyer');
    await page.goto('konto/reklamy');
    await shot(page, '22-panel-reklamodawcy-1440.png');
    await shot(page, '23-panel-reklamodawcy-390.png', { width: 390, height: 950 });
    await page.goto('konto/reklamy/' + campaign + '/raport');
    await shot(page, '24-statystyki-kampanii-1440.png');
    const csv = await page.request.get('konto/reklamy/' + campaign + '/raport?format=csv');
    expect(csv.ok()).toBe(true);
    expect(await csv.text()).toContain('ctr_percent');
});

test('@advertising produkcyjny profil bez kampanii testowych i bez AdSense', async ({ page }) => {
    const disabled = process.env.STAGE10_DISABLED_URL;
    await page.goto(disabled);
    await expect(page.locator('.ad-slot, script[src*="adsbygoogle"], script[src*="pagead2"]').first()).toHaveCount(0);
    await page.goto(disabled + 'reklama');
    await expect(page.getByText('Sprzedaż obecnie wyłączona')).toBeVisible();
    await expect(page.getByText('Reklama testowa · wyłączność')).toHaveCount(0);
});
