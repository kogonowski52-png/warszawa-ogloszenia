import { expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { execFile } from 'node:child_process';
import { createHmac, randomUUID } from 'node:crypto';
import { mkdir, readFile, writeFile } from 'node:fs/promises';
import { join } from 'node:path';
import { promisify } from 'node:util';
import { chromium } from 'playwright';

const run = promisify(execFile);
const out = process.env.STAGE14_1_GALLERY;
const warsaw = process.env.STAGE14_1_WARSAW_URL;
const ostroleka = process.env.STAGE14_1_OSTROLEKA_URL;
const mailbox = process.env.STAGE14_1_MAIL;
const fixture = JSON.parse(await readFile(process.env.STAGE14_1_FIXTURE, 'utf8'));
const browser = await chromium.launch({
    executablePath: process.env.PLAYWRIGHT_CHROMIUM_EXECUTABLE_PATH,
    args: process.env.STAGE14_TLS_PIN ? ['--ignore-certificate-errors-spki-list=' + process.env.STAGE14_TLS_PIN] : [],
});
const scenarios = {};
const captures = [];
const widths = [[1920, 1080], [1440, 900], [768, 1024], [390, 844], [320, 844]];
await mkdir(out, { recursive: true });

function totp(secret) {
    const alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    const bits = Array.from(secret.trim(), value => alphabet.indexOf(value).toString(2).padStart(5, '0')).join('');
    const key = Buffer.from((bits.match(/.{8}/g) ?? []).map(part => parseInt(part, 2)));
    const buffer = Buffer.alloc(8);
    buffer.writeBigUInt64BE(BigInt(Math.floor(Date.now() / 30_000)));
    const hash = createHmac('sha1', key).update(buffer).digest();
    return String((hash.readUInt32BE(hash.at(-1) & 15) & 0x7fff_ffff) % 1_000_000).padStart(6, '0');
}

async function pageAt(baseURL = warsaw) {
    const context = await browser.newContext({ baseURL, viewport: { width: 1440, height: 900 } });
    return context.newPage();
}

const button = (page, name) => page.getByRole('button', { name, exact: true });
const link = (page, name) => page.getByRole('link', { name, exact: true });
const field = (page, name) => page.locator(':is(input, select, textarea)[name="' + name + '"]');
const output = async (label, check) => { scenarios[label] = check; };

async function capture(page, name, label, matrix = false) {
    for (const [width, height] of matrix ? widths : [[1440, 900]]) {
        await page.setViewportSize({ width, height });
        await page.evaluate(() => document.fonts.ready);
        expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(width + 2);
        const file = name + '-' + width + '.png';
        await page.screenshot({ path: join(out, file), fullPage: true, animations: 'disabled', mask: [page.locator('input[type=password]')] });
        captures.push({ file, label, width });
    }
    await page.setViewportSize({ width: 1440, height: 900 });
}

async function login(account) {
    const page = await pageAt();
    await page.goto(account.secret ? 'admin' : 'logowanie');
    await field(page, 'email').fill(account.email);
    await field(page, 'password').fill(account.password);
    await button(page, 'Zaloguj się').click();
    if (account.secret) {
        await page.getByLabel('Kod weryfikacyjny').fill(totp(account.secret));
        await button(page, 'Potwierdź logowanie').click();
        await expect(page.getByRole('heading', { name: 'Pulpit', exact: true })).toBeVisible();
        await confirmPassword(page, account.password);
    }
    return page;
}

async function confirmPassword(page, password) {
    await page.goto('konto/bezpieczenstwo/potwierdz');
    await page.getByLabel('Aktualne hasło').fill(password);
    await button(page, 'Potwierdź hasło').click();
    await expect(page).not.toHaveURL(/\/bezpieczenstwo\/potwierdz/);
}

async function cli(...args) {
    const options = ['exec', '-u', 'www-data', '-w', '/var/www/warszawa-private', process.env.STAGE14_1_CONTAINER, 'php', ...args];
    if (process.env.STAGE14_1_LOCAL_WRAPPER) {
        const { stdout } = await run(process.env.STAGE14_1_LOCAL_WRAPPER, args);
        return stdout.trim();
    }
    const { stdout } = await run('docker', options);
    return stdout.trim();
}

const fixtureFile = '/tests-portal/fixtures/guest-publications.php';
const seenMail = new Set();

async function mail(address, subject, route) {
    let found;
    await expect.poll(async () => {
        await cli('/var/www/html/ogloszenia/cron-5min.php');
        const response = await fetch(mailbox + '/api/v1/search?query=' + encodeURIComponent('to:' + address));
        if (!response.ok) return false;
        for (const item of (await response.json()).messages ?? []) {
            if (seenMail.has(item.ID) || !item.Subject.startsWith(subject)) continue;
            const message = await (await fetch(mailbox + '/api/v1/message/' + item.ID)).json();
            const match = (message.Text ?? '').match(/https?:\/\/[^\s]+#[A-Za-z0-9]{48}/);
            if (match && new URL(match[0]).pathname.includes(route)) {
                seenMail.add(item.ID);
                found = { url: match[0], html: message.HTML };
                return true;
            }
        }
        return false;
    }, { timeout: 50_000, intervals: [1000, 1500, 2000] }).toBe(true);
    return found;
}

async function access(page, email) {
    await page.goto(email.url);
    await expect.poll(() => page.evaluate(() => location.hash === '')).toBe(true);
    await button(page, 'Potwierdź i przejdź dalej').click();
}

async function nextListing(page, step) {
    await button(page, 'Zapisz i przejdź dalej').click();
    await expect(page).toHaveURL(new RegExp('/edytuj/' + step + '$'));
}

async function decideListing(admin, id) {
    await admin.goto('admin/ogloszenia/' + id);
    const form = admin.locator('form').filter({ has: field(admin, 'decision') });
    await form.getByLabel('Powód decyzji').fill('Sprawdzono publiczny opis i zdjęcie w scenariuszu odbiorowym.');
    await form.locator('[name="confirm"]').check();
    await button(form, 'Zapisz decyzję').click();
    await expect(admin.getByText('Zatwierdzone', { exact: true }).first()).toBeVisible();
}

function idFrom(url) {
    return url.match(/[A-Z0-9]{26}/)?.[0];
}

async function checkSkin(page) {
    const skin = await page.evaluate(async () => {
        const css = await fetch(document.querySelector('link[rel=stylesheet]').href);
        const heading = document.querySelector('main h1') ?? document.querySelector('h1');
        return { status: css.status, mime: css.headers.get('content-type'), font: getComputedStyle(heading).fontFamily };
    });
    expect(skin.status).toBe(200);
    expect(skin.mime).toContain('text/css');
    expect(skin.font).not.toBe('Times New Roman');
}

try {
    await cli(fixtureFile, 'settings');
    const admin = await login(fixture.admin);
    const guest = await pageAt();
    const publicPage = await pageAt();
    const root = await pageAt(ostroleka);
    const stamp = randomUUID().slice(0, 8);
    const email = 'gosc-' + stamp + '@example.test';
    const prospect = 'pytanie-' + stamp + '@example.test';
    const title = 'Renowacja drewnianych mebli do mieszkania';
    const revised = 'Renowacja drewnianych mebli z odbiorem';
    const text = 'Renowacja starych mebli z drewna. Odbieram krzesła i stoły oraz uzgadniam zakres prac przed rozpoczęciem.';
    const photo = 'portal/public/assets/premium/category-budownictwo-i-remonty.webp';

    await guest.goto('dodaj');
    await checkSkin(guest);
    await capture(guest, '01-dodawanie-ogloszenia', 'Dodawanie ogłoszenia na pięciu ekranach', true);
    await field(guest, 'category_id').selectOption({ label: 'Usługi' });
    await field(guest, 'kind').selectOption('service');
    await field(guest, 'email').fill(email);
    await field(guest, 'terms').check();
    await button(guest, 'Dodaj bez rejestracji').click();
    await expect(guest).toHaveURL(/\/edytuj\/2$/);
    const id = idFrom(guest.url());
    const panel = 'bez-konta/ogloszenia/' + id;
    await output('01', 'Szkic ogłoszenia powstał w rzeczywistym kreatorze bez konta.');
    await field(guest, 'title').fill(title);
    await field(guest, 'description').fill(text);
    await nextListing(guest, 3);
    const serviceField = field(guest, 'parameters[service_type]');
    if (await serviceField.count()) await serviceField.fill('Renowacja stolarska');
    await nextListing(guest, 4);
    await field(guest, 'image').setInputFiles(photo);
    await button(guest, 'Prześlij zdjęcia').click();
    const uploaded = guest.locator('.media-tile img');
    await expect(uploaded).toBeVisible();
    await expect.poll(() => uploaded.evaluate(image => image.complete && image.naturalWidth > 0)).toBe(true);
    await capture(guest, '02-zdjecia-szkicu', 'Prywatna galeria zdjęć ogłoszenia', true);
    await output('07', 'Zdjęcie przesłano, zakodowano i wczytano do prywatnego kreatora.');
    await nextListing(guest, 5);
    await field(guest, 'price_mode').selectOption('quote');
    await nextListing(guest, 6);
    await field(guest, 'location_id').selectOption({ label: 'Mokotów' });
    await field(guest, 'guest_contact_name').fill('Pracownia testowa');
    await capture(guest, '03-kontakt-ogloszenia', 'Kontakt i lokalizacja ogłoszenia', true);
    await nextListing(guest, 7);
    await capture(guest, '04-podglad-szkicu', 'Podgląd przed weryfikacją');
    await nextListing(guest, 8);
    await nextListing(guest, 9);
    await button(guest, 'Wyślij link potwierdzający').click();
    await expect(guest).toHaveURL(new RegExp(id + '$'));
    await expect(guest.getByText('Sprawdź pocztę i potwierdź adres e-mail.', { exact: false })).toBeVisible();
    const proof = await mail(email, 'Potwierdź adres e-mail publikacji', '/bez-konta/dostep');
    await output('02', 'Mailpit odebrał jednorazowy link po przebiegu CRON.');
    const mailPage = await pageAt();
    const secret = new URL(proof.url).hash.slice(1);
    await mailPage.setContent(proof.html.replaceAll(secret, '[kod ukryty]').replaceAll(/href="https?:[^"]+"/g, 'href="#"'));
    await capture(mailPage, '05-poczta-potwierdzajaca', 'Wiadomość z Mailpit z zasłoniętym kodem');
    const before = await publicPage.request.get(proof.url.split('#')[0]);
    expect(before.status()).toBe(200);
    expect(before.headers()['referrer-policy']).toBe('no-referrer');
    expect(before.headers()['x-robots-tag']).toBe('noindex, nofollow');
    expect((await publicPage.request.get(panel)).status()).toBe(404);
    await guest.goto(proof.url);
    await expect.poll(() => guest.evaluate(() => location.hash === '')).toBe(true);
    await capture(guest, '06-weryfikacja', 'Weryfikacja adresu przed wymianą sekretu');
    await button(guest, 'Potwierdź i przejdź dalej').click();
    await expect(guest.getByText('Adres e-mail potwierdzony.', { exact: false })).toBeVisible();
    await output('03', 'Odczyt linku nie zużył kodu. Dopiero formularz POST otworzył zasób.');
    await button(guest, 'Przekaż do moderacji').click();
    await expect(guest.getByText('Twoje ogłoszenie oczekuje na zatwierdzenie.')).toBeVisible();
    await admin.goto('admin/ogloszenia/' + id);
    await capture(admin, '07-moderacja', 'Decyzja moderacyjna');
    await decideListing(admin, id);
    await output('04', 'Moderator zatwierdził ogłoszenie w panelu.');
    await guest.goto(panel);
    await button(guest, 'Opublikuj').click();
    await expect(guest.getByText('Twoje ogłoszenie zostało opublikowane.')).toBeVisible();
    let published = await link(guest, 'Otwórz publiczne ogłoszenie').getAttribute('href');
    await publicPage.goto(published);
    await expect(publicPage.getByRole('heading', { name: title, exact: true })).toBeVisible();
    await expect(publicPage.locator('body')).not.toContainText(email);
    await output('05', 'Odwiedzający zobaczył opublikowaną ofertę bez prywatnego adresu.');
    await capture(guest, '08-panel-goscia', 'Status, historia i działania właściciela', true);
    await capture(publicPage, '09-ogloszenie-publiczne', 'Publiczne ogłoszenie ze zdjęciem');
    await guest.goto(panel + '/edytuj/2');
    await field(guest, 'title').fill(revised);
    await nextListing(guest, 3);
    expect((await publicPage.request.get(published)).status()).toBe(404);
    await capture(guest, '10-edycja', 'Edycja publicznego ogłoszenia po cofnięciu widoczności');
    await guest.goto(panel + '/edytuj/9');
    await button(guest, 'Wyślij ogłoszenie').click();
    await expect(guest.getByText('Twoje ogłoszenie oczekuje na zatwierdzenie.')).toBeVisible();
    await decideListing(admin, id);
    await guest.goto(panel);
    await button(guest, 'Opublikuj').click();
    await output('06', 'Zmiana treści zatrzymała widoczność do zatwierdzenia rewizji.');
    published = await link(guest, 'Otwórz publiczne ogłoszenie').getAttribute('href');
    await publicPage.goto(published);
    await link(publicPage, 'Napisz wiadomość').click();
    await field(publicPage, 'email').fill(prospect);
    await field(publicPage, 'body').fill('Czy mogę dostarczyć meble do pracowni w przyszłym tygodniu?');
    await button(publicPage, 'Przejdź do potwierdzenia').click();
    await access(publicPage, await mail(prospect, 'Otwórz prywatną rozmowę', '/bez-konta/dostep'));
    await button(publicPage, 'Wyślij wiadomość').click();
    await expect(publicPage.getByText('Czy mogę dostarczyć meble', { exact: false })).toBeVisible();
    await output('08', 'Drugi gość zweryfikował adres i wysłał wiadomość w portalu.');
    await guest.goto(panel);
    await guest.getByRole('link', { name: /Otwórz rozmowę/ }).click();
    await field(guest, 'body').fill('Tak, termin uzgodnimy w prywatnym wątku.');
    await button(guest, 'Wyślij wiadomość').click();
    await publicPage.reload();
    await expect(publicPage.getByText('Tak, termin uzgodnimy', { exact: false })).toBeVisible();
    await capture(guest, '11-rozmowa', 'Prywatna odpowiedź ogłoszeniodawcy');
    await output('09', 'Odpowiedź gościa trafiła do ograniczonego wątku.');
    const recovered = await pageAt();
    await recovered.goto('bez-konta');
    await capture(recovered, '12-odzyskiwanie', 'Neutralny formularz odzyskania dostępu');
    await field(recovered, 'email').fill(email);
    await button(recovered, 'Wyślij link do publikacji').click();
    await access(recovered, await mail(email, 'Otwórz panel publikacji bez konta', '/bez-konta/dostep'));
    await expect(link(recovered, revised)).toBeVisible();
    await output('10', 'Nowa przeglądarka odzyskała potwierdzone publikacje.');
    expect((await publicPage.request.get(panel)).status()).toBe(404);
    await output('23', 'Uczestnik wątku nie miał dostępu do panelu ogłoszeniodawcy.');
    await recovered.goto(panel);
    await button(recovered, 'Wstrzymaj').click();
    await button(recovered, 'Odnów').click();
    await expect(recovered.getByText('Twoje ogłoszenie oczekuje na zatwierdzenie.')).toBeVisible();
    await decideListing(admin, id);
    await recovered.goto(panel);
    await button(recovered, 'Opublikuj').click();
    await output('11', 'Odnowienie przeszło ponowną moderację i publikację.');

    await capture(recovered, '13-promowanie', 'Produkty promocji w panelu gościa');
    await recovered.goto(panel + '/zakup/' + fixture.sku);
    await expect(recovered.getByRole('heading', { name: 'Podsumowanie zakupu' })).toBeVisible();
    await capture(recovered, '14-checkout', 'Checkout w kontrolowanym trybie testowym', true);
    await field(recovered, 'buyer[name]').fill('Nabywca testowy');
    await field(recovered, 'buyer[line]').fill('Laboratorium 10');
    await field(recovered, 'buyer[postal]').fill('00-010');
    await field(recovered, 'buyer[city]').fill('Warszawa');
    await field(recovered, 'terms').check();
    await field(recovered, 'immediate').check();
    await button(recovered, 'Zamawiam z obowiązkiem zapłaty').click();
    await expect(recovered).toHaveURL(/\/bez-konta\/zakupy\/[A-Z0-9]{26}$/);
    const orderUrl = recovered.url();
    const orderId = idFrom(orderUrl);
    await cli(fixtureFile, 'work');
    await recovered.reload();
    await link(recovered, 'Przejdź do płatności').click();
    await button(recovered, 'Potwierdź płatność testową').click();
    await cli(fixtureFile, 'work');
    await recovered.goto(orderUrl);
    await expect(recovered.locator('[data-state=fulfilled]')).toBeVisible();
    await output('12', 'Płatność testowa uruchomiła zakupioną promocję.');
    const evidence = JSON.parse(await cli(fixtureFile, 'evidence', orderId));
    for (let attempt = 0; attempt < 3; attempt++) {
        const hook = await publicPage.request.post('platnosci/powiadomienia/test', {
            data: evidence.webhook, headers: { 'Content-Type': 'application/json', 'X-Test-Signature': evidence.signature },
        });
        expect(hook.ok()).toBe(true);
    }
    await cli(fixtureFile, 'work');
    const after = JSON.parse(await cli(fixtureFile, 'evidence', orderId));
    expect(after.promotions).toBe(1);
    await output('13', 'Powtórne podpisane powiadomienia nie przyznały kolejnych promocji.');
    await recovered.reload();
    const pdf = await recovered.getByRole('link', { name: 'Pobierz PDF', exact: true }).last().getAttribute('href');
    const document = await recovered.request.get(pdf);
    expect(document.headers()['content-type']).toBe('application/pdf');
    expect((await publicPage.request.get(pdf)).status()).toBe(404);
    await capture(recovered, '15-dokumenty', 'Rozliczenie i prywatne dokumenty');
    await output('14', 'Nabywca pobrał PDF. Druga sesja otrzymała 404.');

    await recovered.goto('zlecenia/dodaj');
    await field(recovered, 'email').fill(email);
    await field(recovered, 'terms').check();
    await capture(recovered, '16-start-zlecenia', 'Rozpoczęcie zlecenia bez konta');
    await button(recovered, 'Dodaj zlecenie bez konta').click();
    await expect(recovered).toHaveURL(/\/[A-Z0-9]{26}\/1$/);
    const jobId = idFrom(recovered.url());
    const nextJob = async step => {
        await recovered.getByRole('button', { name: 'Zapisz i przejdź dalej' }).click();
        await expect(recovered).toHaveURL(new RegExp('/' + jobId + '/' + step + '$'));
    };
    await recovered.getByText('Budowa i wykończenie', { exact: true }).click();
    await nextJob(2);
    await field(recovered, 'category_id').selectOption({ label: 'Montaż ogrodzeń' });
    await nextJob(3);
    await field(recovered, 'parameters[length]').fill('30');
    await field(recovered, 'parameters[material_type]').selectOption({ label: 'Panelowe' });
    await nextJob(4);
    await field(recovered, 'title').fill('Montaż ogrodzenia wokół działki');
    await field(recovered, 'description').fill('Zlecę montaż paneli ogrodzeniowych na przygotowanej działce oraz osadzenie furtki wejściowej.');
    await nextJob(5);
    await field(recovered, 'images[]').setInputFiles(photo);
    await field(recovered, 'rights').check();
    await button(recovered, 'Dodaj zdjęcia').click();
    await expect(recovered.locator('.jobs-photo-controls img')).toBeVisible();
    await capture(recovered, '16b-zalacznik-zlecenia', 'Prywatny załącznik obrazowy zlecenia');
    await link(recovered, 'Dalej').click();
    await field(recovered, 'location_id').selectOption({ label: 'Mokotów' });
    await nextJob(7);
    await nextJob(8);
    await nextJob(9);
    await nextJob(10);
    await button(recovered, 'Wyślij link potwierdzający').click();
    await access(recovered, await mail(email, 'Potwierdź adres e-mail publikacji', '/bez-konta/dostep'));
    await expect(recovered.getByRole('heading', { name: 'Montaż ogrodzenia wokół działki' })).toBeVisible();
    await link(recovered, 'Edytuj zlecenie').click();
    const jobEditor = recovered.url().replace(/\/1$/, '/10');
    await recovered.goto(jobEditor);
    await button(recovered, 'Wyślij do moderacji').click();
    await expect(recovered.getByText('W moderacji', { exact: true })).toBeVisible();
    await admin.goto('admin/zlecenia/' + jobId);
    await field(admin, 'action').selectOption('approve');
    await field(admin, 'reason').fill('Zatwierdzono poprawne zlecenie branżowe.');
    await button(admin, 'Zapisz decyzję').click();
    await expect(admin.getByText('Zapisano decyzję moderacji.')).toBeVisible();
    await output('15', 'Zlecenie branżowe gościa zostało potwierdzone i zatwierdzone.');
    const company = await login(fixture.business);
    const companyJob = 'konto/biznes/' + fixture.company + '/zlecenia/' + jobId;
    await company.goto(companyJob);
    await field(company, 'amount').fill('3500');
    await field(company, 'scope').fill('Dostawa paneli i kompletny montaż z osadzeniem słupków oraz furtki.');
    await button(company, 'Złóż ofertę').click();
    await expect(company.getByText('Oferta przekazana klientowi.')).toBeVisible();
    await output('16', 'Firma złożyła ofertę przez standardowy formularz giełdy.');
    const jobPanel = 'bez-konta/zlecenia/' + jobId;
    await recovered.goto(jobPanel);
    await link(recovered, 'Porównaj wykonawców').click();
    await expect(recovered.getByText('Warsztat Testowy', { exact: true })).toBeVisible();
    await capture(recovered, '17-porownanie', 'Prywatne porównanie wykonawców');
    await output('17', 'Gość odczytał porównanie z aktualną ofertą firmy.');
    await link(recovered, 'Szczegóły oferty').click();
    await link(recovered, 'Wybierz wykonawcę').click();
    await capture(recovered, '18-wybor-wykonawcy', 'Potwierdzenie warunków wyboru wykonawcy');
    await field(recovered, 'confirmed').check();
    await button(recovered, 'Potwierdź wybór').click();
    await expect(recovered.getByRole('heading', { name: 'Wybrany wykonawca' })).toBeVisible();
    await output('18', 'Gość zatwierdził wybraną wersję oferty.');
    await company.goto(companyJob);
    await button(company, 'Potwierdź przyjęcie zlecenia').click();
    await button(company, 'Zgłoś wykonanie prac').click();
    await recovered.goto(jobPanel);
    await button(recovered, 'Potwierdź zakończenie prac').click();
    await expect(recovered.getByText('Realizacja potwierdzona', { exact: true }).first()).toBeVisible();
    await output('19', 'Firma zgłosiła wykonanie, a gość potwierdził zakończenie zlecenia.');

    const parallel = JSON.parse(await cli(fixtureFile, 'race'));
    const racer = await pageAt();
    await access(racer, await mail(parallel.email, 'Otwórz panel publikacji bez konta', '/bez-konta/dostep'));
    const tabs = await Promise.all(parallel.drafts.map(() => racer.context().newPage()));
    await Promise.all(tabs.map((tab, index) => tab.goto('bez-konta/ogloszenia/' + parallel.drafts[index])));
    await Promise.all(tabs.map(tab => button(tab, 'Opublikuj').click()));
    let active = 0;
    for (const [index, tab] of tabs.entries()) {
        await tab.goto('bez-konta/ogloszenia/' + parallel.drafts[index]);
        active += await tab.getByText('Twoje ogłoszenie zostało opublikowane.').count();
    }
    expect(active).toBe(1);
    await output('24', 'Dwie równoległe próby w przeglądarce przy limicie jeden dały jedną publikację.');

    await root.goto('./');
    await expect(root.getByRole('heading', { name: 'Czekamy na pierwsze ogłoszenia' })).toBeVisible();
    await output('28', 'Czysty profil działał bez przykładowych ofert.');
    await root.goto('dodaj');
    await checkSkin(root);
    expect(await root.getByRole('heading', { name: 'Dodaj ogłoszenie' }).count()).toBe(1);
    expect((await root.request.get(panel)).status()).toBe(404);
    const [rootCookies, guestCookies] = await Promise.all([root.context().cookies(), guest.context().cookies()]);
    expect(rootCookies.some(cookie => cookie.name === 'xostroleka_session' && cookie.path === '/')).toBe(true);
    expect(guestCookies.some(cookie => cookie.name === 'warszawa_uslugi_session' && cookie.path === '/ogloszenia/')).toBe(true);
    await capture(root, '19-profil-ostroleka', 'Ostrołęka i kreator w głównym katalogu', true);
    await output('25', 'Ostrołęka i Warszawa korzystają z odrębnych baz, sesji i tras.');
    await admin.goto('admin/publikacje-gosci');
    await capture(admin, '20-administracja', 'Konfiguracja i przegląd publikacji gości');
    await field(admin, 'listings').last().uncheck();
    await button(admin, 'Zapisz ustawienia').click();
    await expect(admin.getByText('Ustawienia publikacji gości zapisane.')).toBeVisible();
    await publicPage.goto('dodaj');
    await expect(publicPage).toHaveURL(/\/logowanie$/);
    await output('26', 'Wyłączenie tworzenia ogłoszeń gości obowiązuje na publicznej trasie.');
    await guest.goto(panel);
    await button(guest, 'Wstrzymaj').click();
    await expect(guest.getByText('Wstrzymane', { exact: true }).first()).toBeVisible();
    await output('27', 'Istniejąca publikacja pozostała dostępna w zarządzaniu.');

    await cli(fixtureFile, 'old-link', id);
    const unused = await mail(email, 'Otwórz panel publikacji bez konta', '/bez-konta/dostep');
    const password = 'Test-14-1-'+randomUUID()+'!';
    await recovered.goto('rejestracja');
    await field(recovered, 'name').fill('Autor testowy');
    await field(recovered, 'email').fill(email);
    await field(recovered, 'password').fill(password);
    await field(recovered, 'password_confirmation').fill(password);
    await field(recovered, 'terms').check();
    await field(recovered, 'privacy').check();
    await button(recovered, 'Utwórz konto').click();
    const activation = await mail(email, 'Potwierdź adres e-mail', '/potwierdzenie/aktywacja/');
    await recovered.goto(activation.url);
    await expect.poll(() => recovered.evaluate(() => location.hash === '')).toBe(true);
    await button(recovered, 'Aktywuj konto').click();
    await recovered.goto('logowanie');
    if (new URL(recovered.url()).pathname.endsWith('/logowanie')) {
        await field(recovered, 'email').fill(email);
        await field(recovered, 'password').fill(password);
        await button(recovered, 'Zaloguj się').click();
    }
    await confirmPassword(recovered, password);
    await output('20', 'Gość utworzył i zweryfikował osobne konto z własnym hasłem.');
    await recovered.goto('bez-konta');
    await button(recovered, 'Wyślij link do przypisania publikacji').click();
    await access(recovered, await mail(email, 'Potwierdź przeniesienie publikacji do konta', '/bez-konta/dostep'));
    await capture(recovered, '21-przypisanie-konta', 'Potwierdzenie przypisania do zweryfikowanego konta');
    await field(recovered, 'confirm').check();
    await button(recovered, 'Przenieś do konta').click();
    await expect(recovered.getByText('Potwierdzone publikacje przypisano do Twojego konta.')).toBeVisible();
    await recovered.goto('konto/ogloszenia');
    await expect(recovered.getByText(revised, { exact: true })).toBeVisible();
    await recovered.goto('konto/zlecenia/' + jobId);
    await expect(recovered.getByRole('heading', { name: 'Montaż ogrodzenia wokół działki' })).toBeVisible();
    await recovered.goto(orderUrl.replace('/bez-konta/', '/konto/'));
    await expect(recovered.locator('[data-state=fulfilled]')).toBeVisible();
    await output('21', 'Ogłoszenie, zlecenie i oryginalne zamówienie są dostępne po przypisaniu.');
    expect((await guest.request.get(panel)).status()).toBe(404);
    await access(guest, unused);
    await expect(guest.getByText('Link wygasł lub został wykorzystany.', { exact: false })).toBeVisible();
    await output('22', 'Dawna sesja oraz wcześniej nieużyty link straciły dostęp.');
    await publicPage.goto('bez-konta');
    const audit = await new AxeBuilder({ page: publicPage }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa']).analyze();
    expect(audit.violations.map(item => item.id)).toEqual([]);
} finally {
    await browser.close();
    await writeFile(join(out, 'scenarios.json'), JSON.stringify(scenarios, null, 2) + '\n');
    const safeTitle = 'Etap 14.1 · Publikacje bez konta';
    await writeFile(join(out, 'index.html'), '<!doctype html><html lang="pl"><meta charset="utf-8"><title>' + safeTitle
        + '</title><style>body{margin:2rem;color:#101f37;font:1rem system-ui}main{display:grid;grid-template-columns:repeat(auto-fit,minmax(18rem,1fr));gap:1rem}img{width:100%;height:auto}figure{margin:0;border:1px solid #ddd;padding:.7rem}</style><h1>'
        + safeTitle + '</h1><p>Nasze testy na działających profilach Warszawy i Ostrołęki.</p><main>'
        + captures.map(({ file, label, width }) => '<figure><a href="' + file + '"><img loading="lazy" src="' + file
            + '" alt="' + label + '"></a><figcaption>' + label + ' · ' + width + ' px</figcaption></figure>').join('') + '</main>');
    console.log(Object.keys(scenarios).length + ' sprawdzonych scenariuszy, zrzuty: ' + captures.length);
}
