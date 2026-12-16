import { chromium, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import { execFile } from 'node:child_process';
import { randomUUID } from 'node:crypto';
import { mkdir, readFile, rm, writeFile } from 'node:fs/promises';
import { join } from 'node:path';
import { promisify } from 'node:util';

const run = promisify(execFile);
const out = process.env.STAGE15_GALLERY;
const warsaw = process.env.STAGE15_WARSAW_URL;
const ostroleka = process.env.STAGE15_OSTROLEKA_URL;
const mailbox = process.env.STAGE15_MAIL;
const fixture = JSON.parse(await readFile(process.env.STAGE15_FIXTURE, 'utf8'));
const root = JSON.parse(await readFile(process.env.STAGE15_ROOT_FIXTURE, 'utf8'));
const clean = JSON.parse(await readFile(process.env.STAGE15_EMPTY, 'utf8'));
const browser = await chromium.launch({ executablePath: process.env.PLAYWRIGHT_CHROMIUM_EXECUTABLE_PATH,
    args: ['--ignore-certificate-errors-spki-list=' + process.env.STAGE14_TLS_PIN] });
const sizes = { desktop: { width: 1440, height: 900 }, wide: { width: 1920, height: 1080 },
    tablet: { width: 768, height: 1024 }, mobile: { width: 390, height: 844 }, narrow: { width: 320, height: 760 } };
const scenarios = {};
const captures = [];
const errors = [];
const responses = new Map();
const accepted = new Set([new URL(warsaw).origin, new URL(ostroleka).origin]);
const field = (page, name) => page.locator(`[name="${name}"]`);
const button = (page, name) => page.getByRole('button', { name, exact: true });
const link = (page, name) => page.getByRole('link', { name, exact: true });
const title = (page, name) => page.getByRole('heading', { name, level: 1, exact: true });
const current = (page, slug) => new URL(slug, page.context().cmsBase).href;
const open = (page, path) => page.goto(current(page, path));
const idOf = url => new URL(url).pathname.split('/').filter(Boolean).at(-1);
const record = (number, outcome) => { scenarios[String(number).padStart(2, '0')] = outcome; };

async function pageAt(base = warsaw, account = null, options = fixture) {
    const context = await browser.newContext({ baseURL: base, viewport: sizes.desktop, locale: 'pl-PL', timezoneId: 'Europe/Warsaw' });
    context.cmsBase = base;
    await context.route('**/*', route => accepted.has(new URL(route.request().url()).origin) || route.request().url().startsWith('data:')
        ? route.continue() : route.abort('blockedbyclient'));
    if (account) await context.addCookies([{ name: options.cookie, value: options.accounts[account].cookie, url: new URL(base).origin }]);
    const page = await context.newPage();
    page.on('pageerror', error => errors.push(error.message.split('\n')[0]));
    page.on('response', response => {
        if (['stylesheet', 'script', 'font', 'image'].includes(response.request().resourceType()) && accepted.has(new URL(response.url()).origin)) {
            responses.set(new URL(response.url()).pathname, [response.status(), response.headers()['content-type'] ?? '']);
        }
    });
    return page;
}

async function shot(page, code, name, size = 'desktop') {
    await page.setViewportSize(sizes[size]);
    await page.evaluate(async () => {
        window.scrollTo(0, 0);
        await document.fonts.ready;
    });
    const dimensions = await page.evaluate(() => [document.documentElement.scrollWidth, window.innerWidth]);
    expect(dimensions[0], code + ' · szerokość dokumentu').toBeLessThanOrEqual(dimensions[1] + 2);
    const filename = code + '-' + size + '.png';
    await page.screenshot({ path: join(out, filename), animations: 'disabled', timeout: 20000,
        mask: [field(page, 'email'), field(page, 'token'), field(page, 'buyer[nip]')] });
    captures.push({ filename, name });
    await page.setViewportSize(sizes.desktop);
}

async function cli(...args) {
    const wrapper = process.env.STAGE15_LOCAL_WRAPPER;
    const command = wrapper ?? 'docker';
    const target = wrapper ? args : ['exec', '-u', 'www-data', '-w', '/var/www/warszawa-private', process.env.STAGE15_CONTAINER, 'php', ...args];
    return (await run(command, target, { timeout: 40000 })).stdout;
}

const seed = (...args) => cli('/tests-portal/fixtures/cms.php', ...args);
const cron = () => cli('/var/www/html/ogloszenia/cron-5min.php');

async function exactMail(address, subject, route = null) {
    for (let attempt = 0; attempt < 20; attempt++) {
        const response = await fetch(mailbox + '/api/v1/search?query=' + encodeURIComponent('to:' + address));
        const items = (await response.json()).messages ?? [];
        const item = items.find(row => row.Subject.startsWith(subject));
        if (item) {
            if (!route) return item;
            const message = await (await fetch(mailbox + '/api/v1/message/' + item.ID)).json();
            const match = [...(message.HTML ?? '').matchAll(/href="([^"]+)"/g)]
                .map(item => item[1].replaceAll('&amp;', '&')).find(url => url.includes(route));
            if (match) return new URL(match).href;
        }
        await new Promise(resolve => setTimeout(resolve, 350));
    }
    throw new Error('Mailpit nie odebrał oczekiwanej wiadomości: ' + subject);
}

function later(days = 2) {
    const time = new Intl.DateTimeFormat('sv-SE', { timeZone: 'Europe/Warsaw', dateStyle: 'short', timeStyle: 'short' });
    return time.format(new Date(Date.now() + days * 86_400_000)).replace(' ', 'T');
}

async function addBlock(page, type, value) {
    await page.locator('[data-cms-block-type]').selectOption(type);
    await page.locator('[data-cms-add]').click();
    const block = page.locator('[data-cms-list] fieldset').last();
    if (['listing', 'request', 'company'].includes(type)) await block.getByLabel('Identyfikator publiczny').fill(value);
    else if (type === 'image') await block.locator('select').selectOption(value);
    else await block.getByLabel('Tekst', { exact: true }).fill(value);
}

async function write(page, type, name, options = {}) {
    await open(page, 'admin/redakcja/nowy?type=' + type);
    await field(page, 'title').fill(name);
    await field(page, 'lead').fill(options.lead ?? 'Praktyczne informacje dla mieszkańców i osób szukających lokalnych usług.');
    await field(page, 'category_id').selectOption(String(fixture.category));
    await field(page, 'author_id').selectOption(String(fixture.author));
    await field(page, 'cover').selectOption(fixture.cover.public_id);
    await field(page, 'tags[]').selectOption(String(fixture.tag));
    await addBlock(page, 'paragraph', options.body ?? 'Zaplanuj zadanie z wyprzedzeniem i porównaj lokalne możliwości.');
    for (const [type, value] of options.blocks ?? []) await addBlock(page, type, value);
    if (options.event) {
        for (const [key, value] of Object.entries(options.event)) await field(page, 'event[' + key + ']').fill(value);
        await field(page, 'sources_text').fill('Organizator | https://publisher.example.org/warsztat');
    }
    if (options.screenshot) await shot(page, '01-edytor', 'Tworzenie szkicu artykułu');
    await button(page, 'Zapisz szkic').click();
    await expect(page).toHaveURL(/\/admin\/redakcja\/materialy\/[A-Z0-9]{26}$/);
    return idOf(page.url());
}

async function decide(page, entry, action, label, expected, values = {}) {
    const response = await open(page, 'admin/redakcja/materialy/' + entry);
    expect(response.status(), `Edycja dla decyzji ${action}`).toBe(200);
    const form = page.locator(`form[action$="/${action}"]`);
    await form.locator('..').locator('summary').click();
    for (const [key, text] of Object.entries(values)) await field(form, key).fill(text);
    await button(form, label).click();
    await expect(page.locator('.cms-editor-status')).toHaveText(expected);
}

async function approve(entry, author, editor) {
    await decide(author, entry, 'submit', 'Wyślij do weryfikacji', 'Do weryfikacji');
    await decide(editor, entry, 'approve', 'Zaakceptuj', 'Zaakceptowany');
}

async function publish(entry, author, editor, publisher) {
    await approve(entry, author, editor);
    await decide(publisher, entry, 'publish', 'Opublikuj', 'Opublikowany');
    return link(publisher, 'Otwórz opublikowaną wersję').getAttribute('href');
}

async function issueNewsletter(admin, subject, previewMail = false) {
    await open(admin, 'admin/redakcja/newsletter');
    await field(admin, 'subject').fill(subject);
    await field(admin, 'body').fill('Praktyczne wiadomości z redakcji. Ten odbiór korzysta wyłącznie z lokalnej skrzynki.');
    if (previewMail) await field(admin, 'template').selectOption('plain');
    await button(admin, 'Zapisz wydanie').click();
    const item = admin.locator('li').filter({ has: link(admin, subject) });
    if (previewMail) {
        await button(item, 'Wyślij próbę na moje konto testowe').click();
        await cron();
        const proof = await exactMail('cms-admin@example.test', 'Próba newslettera · ' + subject);
        const message = await (await fetch(mailbox + '/api/v1/message/' + proof.ID)).json();
        expect(message.HTML).toContain('Praktyczne wiadomości z redakcji.');
        expect(message.HTML).not.toContain('#77490f');
    }
    await field(item, 'at').fill(later());
    await button(item, 'Zaplanuj wysyłkę testową').click();
    await seed('newsletter-due', subject);
    await cron();
    await cron();
}

await mkdir(out, { recursive: true });

try {
    const author = await pageAt(warsaw, 'author');
    const other = await pageAt(warsaw, 'other');
    const editor = await pageAt(warsaw, 'editor');
    const publisher = await pageAt(warsaw, 'publisher');
    const admin = await pageAt(warsaw, 'admin');
    const sponsor = await pageAt(warsaw, 'business');
    const visitor = await pageAt();
    const otherCity = await pageAt(ostroleka);
    const article = 'Zielone podwórka i usługi sąsiedzkie';
    const entry = await write(author, 'article', article, { screenshot: true, blocks: [
        ['heading', 'Sprawdź możliwości w okolicy'], ['listing', fixture.listings.active], ['listing', fixture.listings.expired],
        ['company', fixture.company], ['image', fixture.cover.public_id],
    ] });
    await expect(author.locator('.cms-editor-status')).toHaveText('Szkic');
    await shot(author, '02-historia-szkicu', 'Prywatny szkic i stan zapisu');
    record(1, 'Autor utworzył szkic w edytorze blokowym.');

    const guessed = await visitor.request.get('artykuly/zielone-podworka-i-uslugi-sasiedzkie');
    expect(guessed.status()).toBe(404);
    expect((await visitor.request.get('admin/redakcja/materialy/' + entry + '/podglad/1', { maxRedirects: 0 })).status()).toBe(302);
    record(4, 'Publiczny adres nie ujawnia szkicu, a podgląd redakcyjny wymaga sesji.');
    expect((await open(other, 'admin/redakcja/materialy/' + entry)).status()).toBe(404);
    record(20, 'Drugi autor nie uzyskał dostępu do cudzego szkicu.');

    await decide(author, entry, 'submit', 'Wyślij do weryfikacji', 'Do weryfikacji');
    await open(editor, 'admin/redakcja/materialy?state=review');
    await expect(link(editor, article)).toBeVisible();
    await shot(editor, '03-kolejka', 'Kolejka redakcyjna do weryfikacji');
    await decide(editor, entry, 'approve', 'Zaakceptuj', 'Zaakceptowany');
    record(2, 'Redaktor zweryfikował i zaakceptował rewizję.');
    await decide(publisher, entry, 'publish', 'Opublikuj', 'Opublikowany');
    const articleUrl = await link(publisher, 'Otwórz opublikowaną wersję').getAttribute('href');
    await visitor.goto(articleUrl);
    await expect(title(visitor, article)).toBeVisible();
    await expect(visitor.locator('.cms-page img').first()).toBeVisible();
    await expect.poll(() => visitor.locator('.cms-page img').first().evaluate(image => image.naturalWidth)).toBeGreaterThan(300);
    await shot(visitor, '04-artykul', 'Artykuł w profilu Warszawy', 'wide');
    await shot(visitor, '05-artykul', 'Artykuł na telefonie', 'mobile');
    record(3, 'Wydawca opublikował zaakceptowaną wersję i otworzył ją publicznie.');
    await expect(visitor.locator('.cms-reference').filter({ hasText: 'Serwis ogrodów na Mokotowie' })).toBeVisible();
    await expect(visitor.getByText('Wygasła prywatna oferta zieleni')).toHaveCount(0);
    record(8, 'Artykuł wyświetlił aktywne powiązane ogłoszenie i pominął wygasłe.');
    await expect(visitor.locator('.cms-reference').filter({ hasText: 'Pracownia Zielona' })).toBeVisible();
    record(9, 'Publiczny artykuł prowadzi do właściwej aktywnej wizytówki firmy.');

    await open(author, 'admin/redakcja/materialy/' + entry);
    await field(author, 'title').fill('Wersja robocza po zmianie');
    await button(author, 'Zapisz szkic').click();
    await expect(author.locator('.cms-editor-status')).toHaveText('Szkic');
    await visitor.reload();
    await expect(title(visitor, article)).toBeVisible();
    const restore = author.locator('form[action$="/przywroc/1"]');
    await restore.locator('..').locator('summary').click();
    await field(restore, 'reason').fill('Przywrócenie zweryfikowanej redakcji.');
    await button(restore, 'Przywróć do szkicu').click();
    await expect(field(author, 'title')).toHaveValue(article);
    await expect(field(author, 'version').first()).toHaveValue('3');
    await shot(author, '06-przywrocenie', 'Przywrócenie treści jako nowa rewizja');
    await open(editor, 'admin/redakcja/materialy/' + entry + '/porownaj/1');
    await shot(editor, '07-porownanie', 'Porównanie wcześniejszej wersji');
    record(5, 'Przywrócenie wersji 1 utworzyło trzecią rewizję i pozostawiło publiczny materiał dostępny.');

    const newsTitle = 'Sąsiedzki przegląd lokalnych inicjatyw';
    const scheduled = await write(author, 'news', newsTitle);
    await approve(scheduled, author, editor);
    await decide(publisher, scheduled, 'schedule', 'Zaplanuj publikację', 'Zaplanowany', { at: later() });
    await open(editor, 'admin/redakcja/kalendarz');
    await shot(editor, '08-kalendarz', 'Kalendarz redakcji');
    await seed('due', scheduled);
    await cron();
    await open(visitor, 'aktualnosci');
    await expect(visitor.getByRole('heading', { name: newsTitle, exact: true })).toBeInViewport();
    await shot(visitor, '09-aktualnosci', 'Wiadomości lokalne na szerokim ekranie', 'wide');
    await shot(visitor, '10-aktualnosci', 'Wiadomości lokalne na tablecie', 'tablet');
    await shot(visitor, '11-aktualnosci', 'Wiadomości lokalne w szerokości 320 px', 'narrow');
    record(6, 'Normalny CRON opublikował zaplanowany materiał po upływie ustawionego w fixture terminu.');

    const eventTitle = 'Sąsiedzki warsztat pielęgnacji zieleni';
    const event = await write(author, 'event', eventTitle,
        { event: { organizer: 'Pracownia Zielona', venue: 'Dom sąsiedzki', starts: later(4), ends: later(5) } });
    const eventUrl = await publish(event, author, editor, publisher);
    await visitor.goto(eventUrl);
    await shot(visitor, '12-wydarzenie', 'Szczegóły lokalnego wydarzenia');
    await open(author, 'admin/redakcja/materialy/' + event);
    await field(author, 'event[status]').selectOption('cancelled');
    await button(author, 'Zapisz szkic').click();
    await publish(event, author, editor, publisher);
    await visitor.goto(eventUrl);
    await expect(visitor.locator('.cms-page').getByText(/Odwołan/).first()).toBeVisible();
    await shot(visitor, '13-wydarzenie-odwolane', 'Wydarzenie ze statusem odwołania', 'mobile');
    await open(visitor, 'wydarzenia/kalendarz');
    await shot(visitor, '14-kalendarz-miejski', 'Publiczny kalendarz wydarzeń');
    record(7, 'Opublikowana aktualizacja pokazała odwołanie wydarzenia.');

    const sponsorTitle = 'Zielona pracownia blisko mieszkańców';
    await open(sponsor, 'konto/reklama/artykuly');
    await field(sponsor, 'advertiser').selectOption(String(fixture.advertiser));
    await field(sponsor, 'sku').selectOption(fixture.sku);
    await field(sponsor, 'subject').fill(sponsorTitle);
    await field(sponsor, 'body').fill('Pracownia Zielona przedstawia usługi pielęgnacji roślin i projektowania ogrodów.');
    await button(sponsor, 'Zapisz brief').click();
    await expect(title(sponsor, sponsorTitle)).toBeVisible();
    const brief = sponsor.url();
    await field(sponsor, 'image').setInputFiles('portal/public/assets/premium/category-dom-i-ogrod.webp');
    await field(sponsor, 'label').fill('Ogród z tarasem');
    await field(sponsor, 'alt_text').fill('Zielony ogród i taras');
    await field(sponsor, 'licence').fill('Ilustracja należąca do projektu');
    await button(sponsor, 'Dodaj zdjęcie').click();
    await field(sponsor, 'terms').check();
    await button(sponsor, 'Wyślij do redakcji').click();
    await shot(sponsor, '15-brief', 'Brief reklamodawcy przed zakupem');
    await button(sponsor, 'Przejdź do koszyka testowego').click();
    await link(sponsor, 'Przejdź do płatności').click();
    await field(sponsor, 'buyer[kind]').selectOption('company');
    for (const [key, value] of Object.entries({ name: 'Pracownia Zielona', nip: '9918002307', line: 'Laboratorium 10', postal: '00-010', city: 'Warszawa' })) {
        await field(sponsor, 'buyer[' + key + ']').fill(value);
    }
    await field(sponsor, 'terms').check();
    await field(sponsor, 'immediate').check();
    await button(sponsor, 'Zamawiam z obowiązkiem zapłaty').click();
    const order = sponsor.url();
    const orderId = idOf(order);
    expect(orderId).toMatch(/^[A-Z0-9]{26}$/);
    record(10, 'Reklamodawca przesłał brief i złożył zamówienie na pakiet.');
    await seed('work');
    await sponsor.reload();
    await link(sponsor, 'Przejdź do płatności').click();
    await button(sponsor, 'Potwierdź płatność testową').click();
    await seed('work');
    await sponsor.goto(order);
    await expect(sponsor.locator('[data-state=fulfilled]')).toBeVisible();
    const capture = JSON.parse(await seed('payment', orderId));
    expect(capture.grants).toBe(1);
    for (let attempt = 0; attempt < 2; attempt++) {
        const response = await visitor.request.post('platnosci/powiadomienia/test', {
            data: capture.webhook, headers: { 'Content-Type': 'application/json', 'X-Test-Signature': capture.signature },
        });
        expect(response.ok()).toBe(true);
    }
    await seed('work');
    const replay = JSON.parse(await seed('payment', orderId));
    expect([replay.grants, replay.grant]).toEqual([1, capture.grant]);
    await shot(sponsor, '16-zamowienie', 'Rozliczone zamówienie w bramce testowej');
    record(11, 'Dwa powtórzenia potwierdzenia nie utworzyły następnego świadczenia.');
    await open(editor, 'admin/redakcja/artykuly-sponsorowane');
    const briefForm = editor.locator(`form[action$="/brief/${idOf(brief)}"]`);
    await field(briefForm, 'reason').fill('Treść sprawdzona przez redakcję.');
    await button(briefForm, 'Zapisz decyzję briefu').click();
    if (!/\/materialy\/[A-Z0-9]{26}$/.test(editor.url())) await link(editor, 'Otwórz szkic').click();
    await addBlock(editor, 'cta', 'Oferta pracowni');
    await editor.locator('[data-cms-list] fieldset').last().getByLabel('Adres HTTPS lub ścieżka w portalu').fill('https://publisher.example.org/pracownia');
    await button(editor, 'Zapisz szkic').click();
    const sponsorEntry = idOf(editor.url());
    const publicSponsor = await publish(sponsorEntry, editor, admin, publisher);
    await visitor.goto(publicSponsor);
    await expect(title(visitor, sponsorTitle)).toBeVisible();
    await expect(visitor.locator('.cms-page').getByText('Artykuł sponsorowany', { exact: true }).first()).toBeVisible();
    await expect(link(visitor, 'Oferta pracowni')).toHaveAttribute('rel', /sponsored/);
    await shot(visitor, '17-artykul-sponsorowany', 'Oznaczony sponsor i treść partnerska');
    await shot(visitor, '18-artykul-sponsorowany', 'Materiał sponsorowany na telefonie', 'mobile');
    record(12, 'Publiczny materiał oznaczono jako sponsorowany i dodano rel=sponsored do jego linku.');

    const pageName = 'Mapa lokalnych usług';
    const custom = await write(admin, 'page', pageName);
    const pageUrl = await publish(custom, admin, editor, publisher);
    await visitor.goto(pageUrl);
    await expect(title(visitor, pageName)).toBeVisible();
    record(13, 'Administrator utworzył własną stronę i przekazał ją do normalnego obiegu.');
    await open(admin, 'admin/wyglad/menu?area=info');
    await field(admin, 'rows[0][label]').fill(pageName);
    await field(admin, 'rows[0][target]').selectOption('cms-page');
    await field(admin, 'rows[0][argument]').fill(idOf(pageUrl));
    await field(admin, 'rows[0][visible]').selectOption('all');
    await button(admin, 'Zapisz szkic menu').click();
    await shot(admin, '19-zmiana-menu', 'Powiązanie opublikowanej strony z menu');
    await link(admin, 'Publikacja i historia').click();
    await button(admin, 'Zapisz wygląd').click();
    await open(visitor, 'aktualnosci');
    await expect(visitor.locator('footer').getByRole('link', { name: pageName, exact: true })).toHaveAttribute('href', pageUrl);
    record(14, 'Opublikowane menu zawiera rzeczywisty link do strony CMS.');

    await open(admin, 'admin/wyglad/sekcje');
    const homeToggle = admin.locator('input[type="checkbox"][name="sections[cms-news][enabled]"]');
    const homeSection = homeToggle.locator('xpath=ancestor::details');
    if (await homeSection.getAttribute('open') === null) await homeSection.locator('summary').click();
    await homeToggle.check();
    const homeHeading = 'Wiadomości z sąsiedztwa';
    await field(admin, 'sections[cms-news][heading]').fill(homeHeading);
    await field(admin, 'sections[cms-news][limit]').fill('1');
    await field(admin, 'sections[cms-news][editorial_category]').selectOption('miasto-i-okolice');
    await field(admin, 'sections[cms-news][editorial_pick]').fill(scheduled);
    const subscriptionToggle = admin.locator('input[type="checkbox"][name="sections[cms-newsletter][enabled]"]');
    await subscriptionToggle.locator('xpath=ancestor::details').locator('summary').click();
    await subscriptionToggle.check();
    const subscriptionHeading = 'Wiadomości na e-mail';
    await field(admin, 'sections[cms-newsletter][heading]').fill(subscriptionHeading);
    await button(admin, 'Zapisz szkic sekcji').click();
    await link(admin, 'Publikacja i historia').click();
    await button(admin, 'Zapisz wygląd').click();
    await open(visitor, '');
    const publishedHomeSection = visitor.locator('.cms-home-section').filter({ has: visitor.getByRole('heading', { name: homeHeading, exact: true }) });
    await expect(publishedHomeSection.getByRole('heading', { name: newsTitle, exact: true })).toBeVisible();
    await expect(publishedHomeSection.locator('.cms-card')).toHaveCount(1);
    await expect(visitor.getByRole('heading', { name: subscriptionHeading, exact: true })).toBeVisible();

    await open(visitor, 'newsletter');
    await shot(visitor, '20-newsletter-formularz', 'Formularz zgody newslettera');
    await shot(visitor, '21-newsletter-formularz', 'Formularz newslettera na telefonie', 'mobile');
    const subscriber = 'czytelnik-' + randomUUID().slice(0, 8) + '@example.test';
    await field(visitor, 'email').fill(subscriber);
    await field(visitor, 'consent').check();
    await button(visitor, 'Zapisz się do newslettera').click();
    await expect(visitor.getByText(/otrzymasz wiadomość potwierdzającą/)).toBeVisible();
    await cron();
    const confirmUrl = await exactMail(subscriber, 'Potwierdź zapis do newslettera', '/newsletter/potwierdzenie');
    record(15, 'Formularz zapisał oczekującą zgodę i wysłał link do lokalnego Mailpit.');
    await visitor.goto(confirmUrl);
    await button(visitor, 'Potwierdź operację').click();
    await expect(visitor.getByText('Potwierdzono ustawienia newslettera.')).toBeVisible();
    await shot(visitor, '22-newsletter-potwierdzony', 'Potwierdzona zgoda i ustawienia');
    record(16, 'Czytelnik potwierdził zapis jednorazowym kodem, używając formularza POST.');
    await issueNewsletter(admin, 'Przegląd lokalny pierwsze wydanie', true);
    await exactMail(subscriber, 'Przegląd lokalny pierwsze wydanie');
    await button(visitor, 'Zrezygnuj z newslettera').click();
    await expect(visitor.getByText('Zapis został wycofany.')).toBeVisible();
    await issueNewsletter(admin, 'Przegląd lokalny po rezygnacji');
    const newsletter = JSON.parse(await seed('newsletter'));
    expect(newsletter.sent).toBe(1);
    const inbox = await (await fetch(mailbox + '/api/v1/search?query=' + encodeURIComponent('to:' + subscriber))).json();
    expect((inbox.messages ?? []).some(item => item.Subject.startsWith('Przegląd lokalny po rezygnacji'))).toBe(false);
    await shot(admin, '23-newsletter-wydania', 'Status rozsyłki testowej po wycofaniu zgody');
    record(17, 'Skrzynka otrzymała pierwsze wydanie. Następne pominęło adres po wycofaniu zgody.');

    await open(admin, 'admin/redakcja/ustawienia');
    await field(admin, 'import').selectOption('1');
    await field(admin, 'api').selectOption('1');
    await button(admin, 'Zapisz ustawienia').click();
    await open(admin, 'admin/redakcja/zrodla');
    await field(admin, 'name').first().fill('Biuletyn odbioru CMS');
    await field(admin, 'url').first().fill('https://publisher.example.org/feed');
    await field(admin, 'licence').first().fill('Wyłącznie metadane odsyłające do źródła');
    await field(admin, 'usage_rules').first().fill('Zapisz tytuł i odnośnik, zachowaj prawa autora.');
    await field(admin, 'active').first().selectOption('1');
    await button(admin, 'Zapisz źródło').first().click();
    expect(JSON.parse(await seed('rss'))).toEqual({ first: 1, repeat: 0 });
    await admin.reload();
    await expect(admin.getByText('Warsztat z zieleni miejskiej', { exact: true })).toBeVisible();
    await expect(admin.getByText(/prywatny tekst przykładowy/)).toHaveCount(0);
    await shot(admin, '24-rss', 'Źródło RSS oraz zapisany temat');
    await button(admin, 'Utwórz szkic z tematu').click();
    await expect(field(admin, 'title')).toHaveValue('Warsztat z zieleni miejskiej');
    record(18, 'Izolowany odczyt RSS utworzył jeden temat z odnośnikiem i nie powielił treści.');

    await open(admin, 'admin/redakcja/ustawienia');
    await field(admin, 'label').fill('Odbiór techniczny');
    await field(admin, 'owner').fill(fixture.accounts.author.id);
    for (const scope of ['draft.write', 'draft.read', 'draft.submit']) {
        await admin.locator(`input[name="scopes[]"][value="${scope}"]`).check();
    }
    await button(admin, 'Wydaj token').click();
    const token = (await admin.locator('textarea[readonly]').inputValue()).trim();
    if (!/^cm15_[A-Za-z0-9]{64}$/.test(token)) throw new Error('Panel nie wydał tokenu integracji w oczekiwanym formacie.');
    const headers = { Authorization: 'Bearer ' + token, 'Idempotency-Key': randomUUID(), Accept: 'application/json' };
    const data = { type: 'article', title: 'Szkic utworzony przez integrację',
        blocks: [{ type: 'paragraph', text: 'Treść robocza przeznaczona do sprawdzenia przez redakcję.' }] };
    const created = await visitor.request.post('api/v1/cms/drafts', { headers, data });
    expect(created.status()).toBe(201);
    const draft = await created.json();
    expect(draft.state).toBe('draft');
    const duplicate = await visitor.request.post('api/v1/cms/drafts', { headers, data });
    expect(await duplicate.json()).toEqual(draft);
    expect((await visitor.request.post('api/v1/cms/drafts/' + draft.id + '/publish', { headers })).status()).toBe(404);
    expect((await otherCity.request.get('api/v1/cms/drafts/' + draft.id, { headers })).status()).toBe(404);
    await open(admin, 'admin/redakcja/ustawienia');
    await expect(admin.locator('body')).not.toContainText(/cm15_[A-Za-z0-9]{64}/);
    await shot(admin, '25-integracja', 'Uprawnienia i metadane integracji bez sekretu');
    record(19, 'API utworzyło szkic idempotentnie. Nie udostępnia akcji publikacji ani tokenu po wydaniu.');

    await open(otherCity, 'poradniki/' + root.guide);
    await expect(title(otherCity, root.title)).toBeVisible();
    expect((await otherCity.request.get('artykuly/' + idOf(articleUrl))).status()).toBe(404);
    expect((await visitor.request.get('poradniki/' + root.guide)).status()).toBe(404);
    await shot(otherCity, '26-ostroleka-poradnik', 'Poradnik niezależnej instalacji Ostrołęka');
    await shot(otherCity, '27-ostroleka-poradnik', 'Ostrołęka na ekranie mobilnym', 'mobile');
    await open(otherCity, 'aktualnosci');
    await shot(otherCity, '28-ostroleka-aktualnosci', 'Aktualności instalacji bez historii Warszawy');
    record(21, 'Dwie instalacje pod różnymi ścieżkami nie ujawniły dokumentów ani tokenów drugiej bazy.');
    const guest = JSON.parse(await readFile(process.env.STAGE15_GUEST_RESULTS, 'utf8'));
    expect(guest['05']).toContain('opublikowaną ofertę');
    expect(guest['18']).toContain('zatwierdził');
    expect(guest['19']).toContain('zakończenie zlecenia');
    record(22, 'Regresja tego samego wydania potwierdziła pełny obieg ogłoszenia bez rejestracji.');
    record(23, 'Regresja tego samego wydania potwierdziła zlecenie bez konta do zamknięcia.');
    expect(clean).toEqual([true, true]);
    record(24, 'Przed założeniem danych odbioru obie bazy nie zawierały kont, treści CMS, ofert ani briefów.');

    await open(visitor, 'poradniki/' + fixture.guide);
    await shot(visitor, '29-warszawa-poradnik', 'Poradnik Warszawy');
    await open(visitor, 'autorzy/redakcja-lokalna');
    await shot(visitor, '30-autor', 'Profil autora i opublikowane treści');
    await open(visitor, 'tematy/miasto-i-okolice');
    await shot(visitor, '31-kategoria', 'Publiczna kategoria CMS');
    await open(visitor, 'szukaj-tresci?q=zielone');
    await expect(visitor.getByRole('heading', { name: article, exact: true })).toBeVisible();
    await shot(visitor, '32-wyszukiwarka', 'Wyszukiwarka treści redakcyjnych');
    await open(admin, 'admin/redakcja');
    await shot(admin, '33-pulpit', 'Pulpit redakcyjny');
    await shot(admin, '34-pulpit', 'Pulpit redakcyjny na tablecie', 'tablet');
    await open(admin, 'admin/redakcja/komentarze');
    await shot(admin, '35-moderacja', 'Kolejka moderacji komentarzy');
    await open(admin, 'admin/media');
    await expect(admin.getByText('Panorama miasta', { exact: true })).toBeVisible();
    await shot(admin, '36-media', 'Biblioteka mediów z wersjami WebP');
    await open(editor, 'admin/redakcja/materialy/' + entry);
    await editor.getByText('SEO i udostępnianie', { exact: true }).scrollIntoViewIfNeeded();
    await editor.screenshot({ path: join(out, '37-seo.png'), animations: 'disabled' });
    captures.push({ filename: '37-seo.png', name: 'Metadane i podgląd SEO' });

    await open(visitor, 'aktualnosci');
    const audit = await new AxeBuilder({ page: visitor }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa']).analyze();
    await writeFile(join(out, 'dostepnosc.json'), JSON.stringify(audit.violations.map(({ id, impact, nodes }) => ({ id, impact,
        elements: nodes.map(node => node.target) })), null, 2));
    expect(audit.violations.map(item => item.id)).toEqual([]);
    const resources = [...responses].map(([path, [status, mime]]) => ({ path, status, mime }));
    for (const type of ['text/css', 'javascript', 'image/webp']) {
        expect(resources.some(resource => resource.status === 200 && resource.mime.includes(type))).toBe(true);
    }
    expect(resources.filter(item => item.status >= 400)).toEqual([]);
    expect(errors).toEqual([]);
    expect(captures.length).toBeGreaterThanOrEqual(35);
    expect(Object.keys(scenarios).length).toBe(24);
    await writeFile(join(out, 'zasoby.json'), JSON.stringify(resources, null, 2) + '\n');
    await writeFile(join(out, 'scenarios.json'), JSON.stringify(scenarios, null, 2) + '\n');
    await writeFile(join(out, 'konfigurator.json'), JSON.stringify({ section: homeHeading, published: true, displayedEntries: 1, subscriptionHeading }, null, 2) + '\n');
    await writeFile(join(out, 'index.html'), `<!doctype html><html lang="pl"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Etap 15 · galeria CMS</title><style>body{font:1rem system-ui;background:#f1f3f6;color:#12243a;margin:2rem}main{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,360px),1fr));gap:1.2rem}figure{background:white;padding:.8rem;margin:0}img{width:100%;height:auto}figcaption{padding:.5rem}h1{line-height:1.1}</style>
<h1>Etap 15 · galeria CMS</h1><p>Rzeczywiste widoki Laravel, Chromium, powiększenie 100%. Środowiska testowe obu profili.</p>
<main>${captures.map(({ filename, name }) => `<figure><a href="${filename}"><img loading="lazy" src="${filename}" alt="${name}"></a><figcaption>${name}</figcaption></figure>`).join('')}</main></html>\n`);
    await rm(join(out, 'postep.json'), { force: true });
    console.log(`Odebrano ${Object.keys(scenarios).length} scenariuszy i ${captures.length} rzeczywistych zrzutów.`);
} catch (error) {
    await writeFile(join(out, 'postep.json'), JSON.stringify({ scenarios, captures, errors }, null, 2));
    const message = error.message.replace(/cm15_[A-Za-z0-9]{64}/g, '[token ukryty]')
        .replace(/(X-Test-Signature:\s*)[a-f0-9]{64}/gi, '$1[podpis ukryty]')
        .replace(/(potwierdzenie#)[A-Za-z0-9_-]+/g, '$1[kod ukryty]');
    if (message === error.message) throw error;
    throw new Error(message);
} finally {
    await browser.close();
}
