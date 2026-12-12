import { createHmac } from 'node:crypto';
import { mkdir, readFile, writeFile } from 'node:fs/promises';
import { join } from 'node:path';
import AxeBuilder from '@axe-core/playwright';
import { chromium } from 'playwright';

const baseURL = new URL(process.env.PREMIUM_FINAL_URL);
const target = process.env.PREMIUM_FINAL_GALLERY ?? 'artifacts/stage13-3';
const accountsFile = process.env.PREMIUM_FINAL_ACCOUNTS;
if (baseURL.protocol !== 'https:' || !baseURL.pathname.endsWith('/ogloszenia/') || !accountsFile) {
    throw new Error('Podaj adres HTTPS zakończony /ogloszenia/ i prywatną ścieżkę PREMIUM_FINAL_ACCOUNTS.');
}

const accounts = [...(await readFile(accountsFile, 'utf8')).matchAll(/^Login: (.+)\r?\nHasło: (.+)(?:\r?\nKlucz TOTP: (.+))?/gm)];
const [administrator, user, business] = accounts;
if (accounts.length !== 3 || !administrator[3]) throw new Error('Plik powinien zawierać trzy konta demonstracyjne.');

const pin = process.env.PREMIUM_FINAL_PIN;
const browser = await chromium.launch({
    executablePath: process.env.PLAYWRIGHT_CHROMIUM_EXECUTABLE_PATH,
    args: pin ? [`--ignore-certificate-errors-spki-list=${pin}`] : [],
});
const desktop = [1440, 900];
const mobile = [390, 844];
const captures = [];
const problems = [];
await mkdir(target, { recursive: true });

function totp(secret) {
    const alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    const bits = Array.from(secret.trim(), letter => alphabet.indexOf(letter).toString(2).padStart(5, '0')).join('');
    const key = Buffer.from((bits.match(/.{8}/g) ?? []).map(part => parseInt(part, 2)));
    const counter = Buffer.alloc(8);
    counter.writeBigUInt64BE(BigInt(Math.floor(Date.now() / 30_000)));
    const digest = createHmac('sha1', key).update(counter).digest();
    return String((digest.readUInt32BE(digest.at(-1) & 15) & 0x7fff_ffff) % 1_000_000).padStart(6, '0');
}

async function signIn(context, [, email, password, secret]) {
    const page = await context.newPage();
    await page.goto('logowanie');
    await page.getByLabel('Adres e-mail', { exact: true }).fill(email);
    await page.getByLabel('Hasło', { exact: true }).fill(password);
    await page.getByRole('button', { name: 'Zaloguj się', exact: true }).click();
    if (secret) {
        await page.getByLabel('Kod weryfikacyjny').fill(totp(secret));
        await page.getByRole('button', { name: 'Potwierdź logowanie' }).click();
    }
    await page.goto('konto');
    if (!new URL(page.url()).pathname.endsWith('/konto')) throw new Error('Nie udało się zalogować na konto demonstracyjne.');
    await page.close();
}

function auditNetwork(page) {
    const report = { errors: [], assets: {} };
    const path = url => new URL(url).pathname;
    page.on('pageerror', error => report.errors.push(error.message));
    page.on('console', message => {
        if (message.type() === 'error' && !message.text().includes('404 (Not Found)')) {
            report.errors.push(message.text().replace(/https?:\/\/[^\s]+/g, '[URL]'));
        }
    });
    page.on('requestfailed', request => {
        if (request.failure()?.errorText !== 'net::ERR_ABORTED') {
            report.errors.push(`${request.failure()?.errorText} ${path(request.url())}`);
        }
    });
    page.on('response', response => {
        const request = response.request();
        if (request.resourceType() === 'document') return;
        const url = new URL(response.url());
        if (url.origin !== baseURL.origin || !url.pathname.startsWith(baseURL.pathname) || response.status() >= 400) {
            report.errors.push(`${response.status()} ${url.pathname}`);
        }
        if (['stylesheet', 'script', 'font', 'image'].includes(request.resourceType())) {
            const type = (response.headers()['content-type'] ?? '').split(';')[0];
            const group = `${response.status()} ${type}`;
            report.assets[group] = (report.assets[group] ?? 0) + 1;
            if (response.status() === 200 && (!type || type === 'text/html')) {
                report.errors.push(`MIME ${type} ${url.pathname}`);
            }
        }
    });
    return report;
}

async function measure(page) {
    await page.waitForFunction(() => window.visualMetrics.lcp > 0, undefined, { timeout: 1500 }).catch(() => {});
    return page.evaluate(async () => {
        await document.fonts.ready;
        await new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)));
        const hero = document.querySelector('.premium-hero-photo img');
        return {
            height: document.documentElement.scrollHeight,
            width: document.documentElement.scrollWidth,
            encodedBytes: performance.getEntriesByType('resource').reduce((total, entry) => total + entry.encodedBodySize, 0),
            cls: window.visualMetrics.cls,
            lcpMs: Math.round(window.visualMetrics.lcp),
            headingFont: getComputedStyle(document.querySelector('h1')).fontFamily,
            heroWidth: hero?.naturalWidth,
        };
    });
}

async function capture(context, route, label, slug, [width, height], options = {}) {
    const page = await context.newPage();
    await page.setViewportSize({ width, height });
    page.setDefaultTimeout(10_000);
    const network = auditNetwork(page);
    const file = `${slug}-${width}.jpg`;
    try {
        const response = await page.goto(route, { waitUntil: 'load' });
        if (response?.status() !== (options.status ?? 200) || new URL(page.url()).pathname !== new URL(route, baseURL).pathname) {
            throw new Error(`Odpowiedź ${response?.status()} pod ${new URL(page.url()).pathname}`);
        }
        const heading = (await page.locator('h1').first().textContent({ timeout: 5000 }))?.trim();
        const initial = await measure(page);
        if (initial.width > width) problems.push(`${file}: szerokość dokumentu ${initial.width}`);
        if (slug === 'start' && (!(initial.heroWidth > 200) || !initial.headingFont.includes('Warszawa Serif'))) {
            problems.push(`${file}: brak panoramy lub kroju nagłówka`);
        }

        await page.evaluate(async () => {
            const end = document.documentElement.scrollHeight;
            for (let y = 0; y <= end; y += Math.max(300, window.innerHeight * .8)) {
                window.scrollTo(0, y);
                await new Promise(resolve => setTimeout(resolve, 65));
            }
            const visible = [...document.images].filter(image => image.currentSrc && image.getClientRects().length);
            await Promise.race([
                Promise.allSettled(visible.map(image => image.decode())),
                new Promise(resolve => setTimeout(resolve, 3000)),
            ]);
            window.scrollTo(0, 0);
        });
        const images = await page.evaluate(() => [...document.images].filter(image => image.currentSrc && image.getClientRects().length).map(image => ({
            path: new URL(image.currentSrc).pathname, ok: image.naturalWidth > 0,
        })));
        images.filter(image => !image.ok).forEach(image => problems.push(`${file}: obraz ${image.path}`));
        const axe = options.axe ? (await new AxeBuilder({ page })
            .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']).analyze()).violations
            .map(({ id, nodes }) => ({ id, targets: nodes.map(node => node.target) })) : undefined;
        await page.screenshot({ path: join(target, file), quality: 81, fullPage: true, animations: 'disabled', scale: 'css' });
        captures.push({ file, label, width, height, heading, path: new URL(page.url()).pathname, status: response.status(),
            initial, images: images.length, csp: Boolean(response.headers()['content-security-policy']), network, axe });
        if (network.errors.length) problems.push(`${file}: ${network.errors.join(', ')}`);
        if (axe?.length) problems.push(`${file}: axe ${axe.map(problem => problem.id).join(', ')}`);
        console.log(`${file} · ${response.status()} · ${images.length} obrazów`);
    } catch (error) {
        problems.push(`${file}: ${error.message}`);
    } finally {
        await page.close();
    }
}

async function setupContext() {
    const context = await browser.newContext({ baseURL: baseURL.href, deviceScaleFactor: 1 });
    await context.addInitScript(() => {
        window.visualMetrics = { cls: 0, lcp: 0 };
        new PerformanceObserver(entries => {
            for (const entry of entries.getEntries()) if (!entry.hadRecentInput) window.visualMetrics.cls += entry.value;
        }).observe({ type: 'layout-shift', buffered: true });
        new PerformanceObserver(entries => {
            for (const entry of entries.getEntries()) window.visualMetrics.lcp = entry.startTime;
        }).observe({ type: 'largest-contentful-paint', buffered: true });
    });
    return context;
}

async function routeFrom(context, route, selector, { optional = false, canonical = false } = {}) {
    const page = await context.newPage();
    await page.goto(route);
    const link = page.locator(selector).first();
    if (optional && !await link.count()) {
        await page.close();
        return null;
    }
    let url = new URL(await link.getAttribute('href'), page.url());
    if (canonical) {
        await page.goto(url.href);
        url = new URL(page.url());
    }
    await page.close();
    if (url.origin !== baseURL.origin || !url.pathname.startsWith(baseURL.pathname)) throw new Error('Odnośnik poza podglądem');
    return url.href;
}

async function capturePair(context, pages) {
    for (const [route, label, slug] of pages) {
        for (const size of [desktop, mobile]) await capture(context, route, label, slug, size);
    }
}

try {
    const publicContext = await setupContext();
    const listing = await routeFrom(publicContext, 'szukaj?q=balkonem', '.listing-card h3 a', { canonical: true });
    const company = await routeFrom(publicContext, 'firmy', 'main a[href*="/firmy/"][href*="pracownia"]');
    const portfolio = await routeFrom(publicContext, company, '#portfolio a[href*="/realizacja/"]');
    const job = await routeFrom(publicContext, './', '.premium-job h3 a');
    for (const size of [[2560, 1440], [1920, 1080], desktop, [1200, 1312], [1024, 768], [768, 1024], mobile, [320, 740]]) {
        await capture(publicContext, './', 'Strona główna', 'start', size, { axe: [320, 390, 1440].includes(size[0]) });
    }
    await capturePair(publicContext, [
        ['kategorie', 'Kategorie', 'kategorie'], ['kategoria/mieszkania', 'Podkategoria Mieszkania', 'podkategoria'],
        ['szukaj?kategoria=motoryzacja', 'Wyniki wyszukiwania', 'wyniki'], [listing, 'Szczegóły ogłoszenia', 'ogloszenie'],
        ['firmy', 'Katalog firm', 'firmy'], [company, 'Wizytówka firmy', 'wizytowka'], [portfolio, 'Portfolio / usługa', 'portfolio'],
        ['zlecenia', 'Giełda zleceń', 'zlecenia'], [job, 'Szczegóły zlecenia', 'zlecenie'],
        ['cennik', 'Cennik', 'cennik'], ['reklama', 'Oferta reklamowa', 'reklama'], ['prywatnosc', 'Centrum prywatności', 'prywatnosc'],
        ['logowanie', 'Logowanie', 'logowanie'], ['zlecenia/dodaj', 'Kreator zlecenia', 'kreator-zlecenia'],
    ]);
    await capture(publicContext, 'brak-tej-strony', 'Strona 404', '404', mobile, { status: 404 });
    await publicContext.close();

    const userContext = await setupContext();
    await signIn(userContext, user);
    const thread = await routeFrom(userContext, 'konto/wiadomosci', 'a[href*="/konto/wiadomosci/"][href*="01M"]', { optional: true });
    await capturePair(userContext, [
        ['konto', 'Panel użytkownika', 'panel-konto'], ['ulubione', 'Ulubione', 'ulubione'],
        [thread ?? 'konto/wiadomosci', 'Komunikator', 'komunikator'], ['konto/powiadomienia', 'Powiadomienia', 'powiadomienia'],
        ['konto/koszyk', 'Koszyk', 'koszyk'], ['dodaj', 'Kreator ogłoszenia', 'kreator-ogloszenia'],
    ]);
    await userContext.close();

    const businessContext = await setupContext();
    await signIn(businessContext, business);
    const dashboard = await routeFrom(businessContext, 'konto/biznes', 'main a[href*="/konto/biznes/"]');
    const dashboardURL = dashboard.replace(/\/$/, '');
    await capturePair(businessContext, [
        [dashboard, 'Panel przedsiębiorcy', 'panel-firma'], [dashboardURL + '/abonament', 'Abonament firmy', 'abonament'],
        ['konto/reklamy', 'Panel reklamodawcy', 'panel-reklamodawcy'],
    ]);
    await businessContext.close();

    const adminContext = await setupContext();
    await signIn(adminContext, administrator);
    await capturePair(adminContext, [
        ['admin', 'Panel administratora', 'panel-admin'], ['admin/wyglad', 'Ustawienia wyglądu', 'panel-wyglad'],
        ['admin/finanse', 'Panel finansowy', 'panel-finanse'], ['admin/reklamy/raport', 'Raport reklamowy', 'panel-raport-reklam'],
    ]);
    await adminContext.close();
} finally {
    await browser.close();
    await writeFile(join(target, 'raport.json'), JSON.stringify({ captures, problems }, null, 2) + '\n');
    const rows = captures.map(({ file, label, width, height }) => `| ${label} | ${width} × ${height} | [Zrzut](${file}) |`);
    await writeFile(join(target, 'README.md'), [
        '# Galeria Warszawa Usługi Premium', '',
        `${captures.length} pełnostronicowych zrzutów aplikacji Laravel. W chwili wykonania galeria korzystała z izolowanych danych demonstracyjnych.`,
        '', '[Strona główna w rozmiarze projektu referencyjnego](start-1200.jpg) · [Raport przeglądarkowy](raport.json)',
        '', '| Widok | Okno | Zrzut |', '| --- | ---: | --- |', ...rows, '',
    ].join('\n'));
}
if (problems.length) {
    console.error(problems.join('\n'));
    process.exitCode = 1;
}
