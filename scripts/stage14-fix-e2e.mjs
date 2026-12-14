import { expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { execFile } from 'node:child_process';
import { createHmac } from 'node:crypto';
import { mkdir, readFile, writeFile } from 'node:fs/promises';
import { join } from 'node:path';
import { promisify } from 'node:util';
import { chromium } from 'playwright';

const command = promisify(execFile);
const directory = process.env.STAGE14_FIX_GALLERY;
const warsaw = process.env.STAGE14_WARSAW_URL;
const ostroleka = process.env.STAGE14_OSTROLEKA_URL;
const container = process.env.STAGE14_FIX_CONTAINER;
const mailbox = process.env.STAGE14_FIX_MAIL;
const fixture = JSON.parse(await readFile(process.env.STAGE14_FIX_FIXTURE, 'utf8'));
const browser = await chromium.launch({
    executablePath: process.env.PLAYWRIGHT_CHROMIUM_EXECUTABLE_PATH,
    args: process.env.STAGE14_TLS_PIN ? [`--ignore-certificate-errors-spki-list=${process.env.STAGE14_TLS_PIN}`] : [],
});
const proved = [];
const captures = [];
await mkdir(directory, { recursive: true });

function totp(secret) {
    const alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    const bits = Array.from(secret.trim(), value => alphabet.indexOf(value).toString(2).padStart(5, '0')).join('');
    const key = Buffer.from((bits.match(/.{8}/g) ?? []).map(part => parseInt(part, 2)));
    const buffer = Buffer.alloc(8);
    buffer.writeBigUInt64BE(BigInt(Math.floor(Date.now() / 30_000)));
    const hash = createHmac('sha1', key).update(buffer).digest();
    return String((hash.readUInt32BE(hash.at(-1) & 15) & 0x7fff_ffff) % 1_000_000).padStart(6, '0');
}

async function newPage() {
    const context = await browser.newContext({ baseURL: warsaw, viewport: { width: 1440, height: 900 } });
    return context.newPage();
}

async function login(account, confirm = false) {
    const page = await newPage();
    await page.goto(account.secret ? 'admin' : 'logowanie');
    await page.getByLabel('Adres e-mail', { exact: true }).fill(account.email);
    await page.getByLabel('Hasło', { exact: true }).fill(account.password);
    await page.getByRole('button', { name: 'Zaloguj się', exact: true }).click();
    if (account.secret) {
        await expect(page).toHaveURL(/\/logowanie\/kod/);
        await page.getByLabel('Kod weryfikacyjny').fill(totp(account.secret));
        await page.getByRole('button', { name: 'Potwierdź logowanie' }).click();
        await expect(page.getByRole('heading', { name: 'Pulpit', exact: true })).toBeVisible();
    }
    if (confirm) {
        await page.goto('konto/bezpieczenstwo/potwierdz');
        await page.getByLabel('Aktualne hasło').fill(account.password);
        await page.getByRole('button', { name: 'Potwierdź hasło' }).click();
        await expect(page).not.toHaveURL(/\/bezpieczenstwo\/potwierdz/);
    }

    return page;
}

async function capture(page, name, label, checkAccess = false) {
    const width = page.viewportSize().width;
    await page.evaluate(() => document.fonts.ready);
    expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(width + 2);
    if (checkAccess) {
        const audit = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']).analyze();
        expect(audit.violations.map(({ id, nodes }) => ({ id, targets: nodes.map(node => node.target) }))).toEqual([]);
    }
    const filename = `${name}-${width}.png`;
    await page.screenshot({ path: join(directory, filename), fullPage: true, animations: 'disabled' });
    captures.push({ filename, label, width });
}

async function cli(...args) {
    const flags = args[0].startsWith('/tests-portal/') ? ['-e', 'PORTAL_DEMO=true'] : [];
    const result = await command('docker', ['exec', ...flags, '-u', 'www-data', '-w', '/var/www/warszawa-private', container, 'php', ...args]);
    return result.stdout.trim();
}

async function supportLink(ticket, email) {
    let link;
    await expect.poll(async () => {
        await cli('/var/www/html/ogloszenia/cron-5min.php');
        const result = await fetch(`${mailbox}/api/v1/search?query=${encodeURIComponent('to:'+email)}`);
        if (!result.ok) return false;
        const messages = (await result.json()).messages?.filter(item => item.Subject.startsWith('Dostęp do zgłoszenia pomocy')) ?? [];
        for (const item of messages.slice(0, 10)) {
            const message = await (await fetch(`${mailbox}/api/v1/message/${item.ID}`)).json();
            const matching = message.Text.match(/https:\/\/127\.0\.0\.1:[0-9]+\/ogloszenia\/pomoc\/[A-Z0-9]{26}\/dostep#[a-zA-Z0-9]{48}/);
            if (matching?.[0].includes(ticket+'/dostep')) {
                link = matching[0];
                return true;
            }
        }
        return false;
    }, { timeout: 40_000, intervals: [1000, 1500, 2000] }).toBe(true);
    return link;
}

async function visibility(page, action) {
    await page.goto('admin/ogloszenia/'+fixture.paid);
    const form = page.locator('form').filter({ has: page.getByLabel('Działanie administracyjne') });
    await form.getByLabel('Działanie administracyjne').selectOption(action);
    await form.getByLabel('Uzasadnienie', { exact: true }).fill('Decyzja w próbie opłaconej publikacji.');
    await form.getByLabel('Potwierdzam decyzję administracyjną').check();
    await form.getByRole('button', { name: 'Zapisz widoczność' }).click();
    await expect(page.getByText('Zapisano decyzję o widoczności i kwalifikacji oferty.')).toBeVisible();
}

try {
    const admin = await login(fixture.admin, true);
    proved.push('Dwuetapowe logowanie administratora i potwierdzenie tożsamości.');
    await admin.goto('admin/ogloszenia?q=Pr%C3%B3ba');
    for (const id of [fixture.valid, fixture.invalid, fixture.paid]) {
        await admin.locator(`input[name="listing_ids[]"][value="${id}"]`).check();
    }
    await admin.getByLabel('Uzasadnienie decyzji').fill('Kontrolowana zmiana kategorii w odbiorze.');
    await admin.getByText('Przeniesienie do innej kategorii', { exact: true }).click();
    await admin.getByLabel('Kategoria docelowa').selectOption(String(fixture.destination));
    await admin.getByRole('button', { name: 'Podgląd przeniesienia' }).click();
    await expect(admin.getByRole('heading', { name: 'Podgląd przeniesienia ogłoszeń' })).toBeVisible();
    await expect(admin.getByText('Wartość atrybutu', { exact: false })).toBeVisible();
    await expect(admin.getByText('Płatna publikacja wymaga', { exact: false })).toBeVisible();
    await capture(admin, 'przeniesienie-podglad', 'Skutki przeniesienia kategorii', true);
    const both = await admin.evaluate(async () => {
        const form = document.querySelector('form[action*="/przeniesienie/"][method="post"]');
        const values = new FormData(form);
        values.set('confirm', '1');
        const responses = await Promise.all([1, 2].map(() => fetch(form.action, { method: 'POST', body: new URLSearchParams(values) })));
        return responses.map(response => response.status);
    });
    expect(both).toEqual([200, 200]);
    await admin.reload();
    await expect(admin.getByText('Zastosowano.', { exact: false })).toHaveCount(1);
    await capture(admin, 'przeniesienie-raport', 'Raport operacji zbiorczej');
    const browserGuest = await newPage();
    expect((await browserGuest.goto(fixture.paidUrl)).status()).toBe(200);
    await visibility(admin, 'suspend');
    expect((await browserGuest.goto(fixture.paidUrl)).status()).toBe(404);
    await capture(admin, 'promocja-wstrzymana', 'Wstrzymana emisja opłaconej oferty');
    await visibility(admin, 'resume');
    expect((await browserGuest.goto(fixture.paidUrl)).status()).toBe(200);
    proved.push('Przeniesienie zbiorcze z podglądem, zgodny słownik, odrzucenie niezgodnego atrybutu i płatnego cyklu, dwa równoczesne potwierdzenia, wstrzymanie i przywrócenie emisji.');

    await admin.goto('admin/finanse/ceny');
    const price = admin.locator('form').filter({ has: admin.getByRole('button', { name: 'Dodaj cenę' }) });
    await price.getByLabel('Produkt').selectOption(String(fixture.product));
    await price.getByLabel('Wersja stawki VAT').selectOption(String(fixture.tax));
    await price.getByLabel('Brutto w groszach').fill('7654');
    await price.getByLabel('Obowiązuje od, czas polski').fill(fixture.priceDate);
    await price.getByRole('button', { name: 'Dodaj cenę' }).click();
    await expect(admin.getByText('76,54 zł', { exact: true })).toBeVisible();
    const historical = JSON.parse(await cli('/tests-portal/fixtures/admin-fix.php', 'snapshot'));
    expect(historical.history).toBe(fixture.snapshot.history);
    expect(historical.promotion).toEqual(fixture.snapshot.promotion);
    expect(historical.publications).toBe(1);
    proved.push('Nowa wersja cennika oraz decyzje o widoczności zachowały zamówienie, fakturę, świadczenie i daty promocji.');

    await browserGuest.setViewportSize({ width: 390, height: 844 });
    await browserGuest.goto('pomoc');
    await capture(browserGuest, 'pomoc-formularz', 'Formularz dla gościa', true);
    const email = 'pomoc-etap14@example.test';
    const subject = 'Próba pomocy bez rejestracji';
    await browserGuest.getByLabel('Adres e-mail', { exact: true }).fill(email);
    await browserGuest.getByLabel('Temat', { exact: true }).fill(subject);
    await browserGuest.locator('select[name=category]').selectOption('technical');
    await browserGuest.getByLabel('Opis', { exact: true }).fill('Przykładowy opis zgłoszenia pomocy wysłanego z przeglądarki.');
    await browserGuest.getByRole('button', { name: 'Wyślij zgłoszenie' }).click();
    await expect(browserGuest).toHaveURL(/\/pomoc\/[A-Z0-9]{26}\/dostep$/);
    const ticket = new URL(browserGuest.url()).pathname.split('/').at(-2);
    expect((await admin.goto('admin/pomoc/'+ticket)).status()).toBe(404);
    const link = await supportLink(ticket, email);
    await browserGuest.goto(link);
    await expect.poll(async () => (await browserGuest.getByLabel('Kod z wiadomości').inputValue()).length).toBe(48);
    await browserGuest.getByRole('button', { name: 'Otwórz zgłoszenie' }).click();
    await expect(browserGuest.getByRole('heading', { name: subject })).toBeVisible();
    await admin.goto('admin/operacje?source=support');
    await admin.getByRole('link', { name: subject }).click();
    await expect(admin.getByRole('heading', { name: subject })).toBeVisible();
    await admin.getByLabel('Treść wpisu').fill('Potwierdzamy przyjęcie zgłoszenia.');
    await admin.getByRole('button', { name: 'Zapisz wpis' }).click();
    await expect(admin.getByText('Zapisano wpis w sprawie.')).toBeVisible();
    await admin.getByLabel('Rodzaj wpisu').selectOption('note');
    await admin.getByLabel('Treść wpisu').fill('Notatka wewnętrzna próby.');
    await admin.getByRole('button', { name: 'Zapisz wpis' }).click();
    await capture(admin, 'pomoc-obsluga', 'Zgłoszenie i notatki w administracji', true);
    await browserGuest.reload();
    await expect(browserGuest.getByText('Potwierdzamy przyjęcie zgłoszenia.')).toBeVisible();
    await expect(browserGuest.getByText('Notatka wewnętrzna próby.')).toHaveCount(0);
    await browserGuest.getByRole('button', { name: 'Zamknij sprawę' }).click();
    await browserGuest.getByRole('button', { name: 'Otwórz ponownie' }).click();
    await expect(browserGuest.getByText('Zmieniono status sprawy.')).toBeVisible();
    await capture(browserGuest, 'pomoc-watek', 'Korespondencja gościa');
    const customer = await login(fixture.customer);
    expect((await customer.goto('pomoc/'+ticket)).status()).toBe(404);
    expect((await customer.goto(`konto/zakupy/${fixture.order}/dokument/${fixture.document}/pdf`)).status()).toBe(404);
    expect((await customer.goto('admin/audyt/eksport')).status()).toBe(403);
    proved.push('Zgłoszenie gościa, potwierdzenie przez SMTP, odpowiedź, prywatna notatka, zamknięcie i wznowienie oraz odmowa dostępu do cudzej sprawy, dokumentu i eksportu.');

    await admin.goto('admin/rejestracje/'+fixture.risk);
    for (const action of ['checking', 'held', 'released']) {
        await admin.locator('select[name=action]').selectOption(action);
        await admin.getByLabel('Uzasadnienie na podstawie weryfikacji').fill('Ręczne sprawdzenie sygnału w próbie.');
        await admin.getByLabel('Potwierdzam decyzję').check();
        await admin.getByRole('button', { name: 'Zapisz decyzję' }).click();
        await expect(admin.getByText('Zapisano decyzję o rejestracji.')).toBeVisible();
    }
    await capture(admin, 'rejestracja-decyzja', 'Weryfikacja podejrzanej rejestracji', true);
    proved.push('Podejrzana rejestracja przeszła ręczną weryfikację, kontrolowane wstrzymanie i zwolnienie.');

    await admin.goto('admin/kolejka/'+fixture.probe);
    await expect(admin.getByText('Praca zadania zakończona')).toBeVisible();
    await capture(admin, 'kolejka-zakonczona', 'Historia zakończonego zadania', true);
    await admin.goto('admin/kolejka');
    await admin.getByRole('button', { name: 'Ponów próbę kontrolną' }).first().click();
    await expect(admin.getByText('Wysłano nowe zadanie kontrolne kolejki.')).toBeVisible();
    await cli('artisan', 'queue:work', 'database', '--queue=portal-system', '--once');
    const afterRetry = JSON.parse(await cli('/tests-portal/fixtures/admin-fix.php', 'snapshot'));
    expect(afterRetry.completed_probes).toBe(1);
    expect(afterRetry.history).toBe(historical.history);
    expect(afterRetry.publications).toBe(1);
    expect(Number(await cli('/tests-portal/fixtures/admin-fix.php', 'retention', fixture.probe))).toBeGreaterThan(0);
    expect((await admin.goto('admin/kolejka/'+fixture.probe)).status()).toBe(404);
    proved.push('Historia CRON i kolejki, bezpieczne ponowienie oraz retencja szczegółów z zachowaniem agregatu i rozliczenia.');

    const moderator = await login(fixture.moderator);
    await moderator.goto('admin/ogloszenia/'+fixture.pending);
    await moderator.getByLabel('Powód decyzji', { exact: true }).fill('Zweryfikowano treść ogłoszenia.');
    await moderator.getByLabel('Potwierdzam decyzję.').check();
    await moderator.getByRole('button', { name: 'Zapisz decyzję' }).click();
    await expect(moderator.getByText('Zapisano decyzję moderacji.')).toBeVisible();
    expect((await moderator.goto('admin/finanse')).status()).toBe(403);
    await moderator.goto('admin/audyt?module=payments');
    await expect(moderator.getByText('Brak zdarzeń spełniających filtry w dostępnym zakresie.')).toBeVisible();
    await moderator.goto('admin/audyt?module=bulk');
    await expect(moderator.getByText('listing.category.batch', { exact: true })).toBeVisible();
    await capture(moderator, 'audyt-moderator', 'Audyt w zakresie moderatora');
    proved.push('Moderator zatwierdza ofertę, widzi przeniesienie w audycie i ma blokadę finansów.');

    const adOperator = await login(fixture.advertiser, true);
    await adOperator.goto('admin/reklamy/moderacja');
    const ad = adOperator.locator(`[data-ad-campaign="${fixture.campaign}"]`);
    await ad.locator('form[action$="/kampania"] select[name=state], form[action$="/campaign"] select[name=state]').selectOption('changes');
    await ad.getByLabel('Powód', { exact: true }).fill('Materiały wymagają weryfikacji w próbie.');
    await ad.getByRole('button', { name: 'Zapisz decyzję o kampanii' }).click();
    await expect(ad.locator('.ad-label')).toContainText(/popraw/i);
    expect((await adOperator.goto('admin/finanse')).status()).toBe(403);
    proved.push('Operator reklam moderuje kampanię z przypisaną rolą.');

    const rootGuest = await browser.newPage();
    await rootGuest.goto(ostroleka);
    const rootHeading = await rootGuest.locator('h1').innerText();
    expect(rootHeading).toContain('Ostrołęce');
    const warsawCookies = await admin.context().cookies();
    const rootCookies = await rootGuest.context().cookies();
    expect(warsawCookies.some(cookie => cookie.name === 'warszawa_uslugi_session' && cookie.path === '/ogloszenia/')).toBe(true);
    expect(rootCookies.some(cookie => cookie.name === 'xostroleka_session' && cookie.path === '/')).toBe(true);
    await admin.goto(new URL('admin', ostroleka).href);
    await expect(admin).toHaveURL(new URL('logowanie', ostroleka).href);
    expect((await rootGuest.goto(new URL('pomoc/'+ticket, ostroleka).href)).status()).toBe(404);
    await admin.goto('admin/wyglad');
    const original = await admin.getByLabel('Nagłówek', { exact: true }).inputValue();
    await admin.getByLabel('Nagłówek', { exact: true }).fill('Próba wersji wyglądu w Warszawie');
    await admin.getByRole('combobox', { name: 'Logo', exact: true }).selectOption('original');
    await admin.getByRole('button', { name: 'Zapisz szkic', exact: true }).click();
    await expect(admin.getByText('Zapisano wersję roboczą.')).toBeVisible();
    await admin.getByRole('link', { name: /Podgląd szkicu #/ }).click();
    await expect(admin.locator('h1')).toContainText('Próba wersji wyglądu');
    expect(await admin.locator('.premium-main-nav .brand img').getAttribute('src')).toMatch(/\/assets\/logo\.svg$/);
    await admin.goto('admin/wyglad/sekcje');
    const panel = admin.locator('details').filter({ has: admin.locator('input[name="sections[categories][order]"]') });
    await panel.locator('summary').click();
    const orderInput = panel.getByLabel('Kolejność');
    const originalOrder = await orderInput.inputValue();
    await orderInput.fill('57');
    await admin.getByRole('button', { name: 'Zapisz szkic sekcji' }).click();
    await expect(admin.getByText('Zapisano sekcje w szkicu wyglądu.')).toBeVisible();
    await admin.goto('admin/wyglad');
    await admin.getByRole('button', { name: /Opublikuj #/ }).first().click();
    await expect(admin.getByText('Opublikowano wybraną konfigurację portalu.')).toBeVisible();
    await browserGuest.goto(warsaw);
    await expect(browserGuest.locator('h1')).toContainText('Próba wersji wyglądu');
    await rootGuest.goto(ostroleka);
    await expect(rootGuest.locator('h1')).toHaveText(rootHeading, { useInnerText: true });
    await capture(rootGuest, 'ostroleka-profil', 'Niezależna instalacja Ostrołęki');
    await admin.goto('admin/wyglad/sekcje');
    await expect(admin.locator('input[name="sections[categories][order]"]')).toHaveValue('57');
    await admin.goto('admin/wyglad');
    await admin.getByRole('button', { name: 'Przywróć domyślny Premium' }).click();
    await expect(admin.getByText('Przywrócono wartości domyślne profilu.')).toBeVisible();
    await browserGuest.goto(warsaw);
    await expect(browserGuest.locator('h1')).toContainText(original, { useInnerText: true });
    await admin.goto('admin/wyglad/sekcje');
    await expect(admin.locator('input[name="sections[categories][order]"]')).toHaveValue(originalOrder);
    await capture(browserGuest, 'warszawa-przywrocona', 'Przywrócony wygląd Warszawy');
    proved.push('Izolacja profili, oddzielne sesje, szkic logo i nagłówka, kolejność sekcji, publikacja oraz przywrócenie wyglądu.');

    expect((await browserGuest.goto(new URL('konto/zakup', warsaw).href)).url()).toContain('/logowanie');
    await browserGuest.goto(warsaw);
    expect(await browserGuest.locator('script[src*="googlesyndication"]').count()).toBe(0);
    expect([403, 404]).toContain((await browserGuest.goto(new URL('cron-5min.php', warsaw).href)).status());
    proved.push('W podglądzie działają HTTPS i zasoby. CRON jest dostępny wyłącznie w CLI. Integracje produkcyjne pozostają wyłączone.');
} finally {
    await browser.close();
    await writeFile(join(directory, 'wyniki.json'), JSON.stringify({ proved, captures }, null, 2));
    const images = captures.map(({ filename, label }) => `<figure><a href="${filename}"><img src="${filename}" alt="${label}"></a><figcaption>${label}</figcaption></figure>`);
    await writeFile(join(directory, 'index.html'), `<!doctype html><html lang="pl"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Etap 14 FIX</title><style>
    body{font-family:system-ui;background:#f4f6fb;color:#10243e;margin:2rem}main{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,300px),1fr));gap:1rem}
    figure{margin:0;padding:1rem;background:white;border-radius:.65rem}img{width:100%;height:230px;object-fit:cover;object-position:top;border:1px solid #dfe4eb}figcaption{margin-top:.55rem}</style><h1>Galeria Etapu 14 FIX</h1><main>${images.join('')}</main></html>`);
}
console.log(proved.join('\n'));
