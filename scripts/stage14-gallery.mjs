import { createHmac } from 'node:crypto';
import { mkdir, readFile, writeFile } from 'node:fs/promises';
import { join } from 'node:path';
import { chromium } from 'playwright';

const directory = process.env.STAGE14_GALLERY;
const profiles = [
    { key: 'warszawa', url: new URL(process.env.STAGE14_WARSAW_URL), credentials: process.env.STAGE14_WARSAW_ACCOUNTS, city: 'Warszawie' },
    { key: 'ostroleka', url: new URL(process.env.STAGE14_OSTROLEKA_URL), credentials: process.env.STAGE14_OSTROLEKA_ACCOUNTS, city: 'Ostrołęce' },
];
if (!directory || profiles.some(profile => profile.url.protocol !== 'https:' || !profile.credentials)) {
    throw new Error('Podaj katalog galerii, dwa adresy HTTPS i pliki prywatnych kont demonstracyjnych.');
}

const administrator = [
    ['pulpit', 'admin', 'Pulpit'],
    ['operacje', 'admin/operacje', 'Centrum operacyjne'],
    ['ogloszenia', 'admin/ogloszenia', 'Ogłoszenia'],
    ['moderacja', 'admin/ogloszenia?status=awaiting_moderation', 'Ogłoszenia'],
    ['kategorie', 'admin/katalog/category', 'Drzewo kategorii'],
    ['lokalizacje', 'admin/katalog/location', 'Lokalizacje'],
    ['import', 'admin/katalog/location/import', 'Import lokalizacji'],
    ['uzytkownicy', 'admin/uzytkownicy', 'Użytkownicy'],
    ['firmy', 'admin/firmy', 'Katalog firm'],
    ['weryfikacja', 'admin/firmy/sprawy/verify', 'Weryfikacja firmy'],
    ['opinie', 'admin/firmy/opinie', 'Moderacja opinii'],
    ['zlecenia', 'admin/zlecenia', 'Giełda zleceń'],
    ['finanse', 'admin/finanse', 'Finanse'],
    ['reklamy', 'admin/reklamy/powierzchnie', 'Reklamy'],
    ['reklamy-moderacja', 'admin/reklamy/moderacja', 'Reklamy'],
    ['adsense', 'admin/adsense', 'AdSense'],
    ['wyglad', 'admin/wyglad', 'Wygląd portalu'],
    ['sekcje', 'admin/wyglad/sekcje', 'Sekcje strony głównej'],
    ['menu', 'admin/wyglad/menu', 'Menu i stopka'],
    ['media', 'admin/media', 'Biblioteka mediów'],
    ['komunikacja', 'admin/komunikacja', 'Komunikacja'],
    ['diagnostyka', 'admin/diagnostyka', 'Diagnostyka hostingu'],
    ['kolejka', 'admin/kolejka', 'Kolejka i CRON'],
    ['audyt', 'admin/audyt', 'Dziennik audytu'],
    ['kopie', 'admin/kopie', 'Kopie zapasowe'],
    ['ustawienia', 'admin/ustawienia', 'Ustawienia systemu'],
    ['konserwacja', 'admin/konserwacja', 'Tryb konserwacji'],
];
const publicRoutes = [
    ['portal', '', 'Strona główna'], ['wyszukiwarka', 'szukaj', 'Wyszukiwarka'],
    ['firmy-publiczne', 'firmy', 'Katalog firm'], ['zlecenia-publiczne', 'zlecenia', 'Giełda zleceń'],
    ['cennik', 'cennik', 'Cennik'], ['logowanie', 'logowanie', 'Logowanie'],
];
const viewport = { desktop: { width: 1440, height: 900 }, mobile: { width: 390, height: 844 } };
const browser = await chromium.launch({
    executablePath: process.env.PLAYWRIGHT_CHROMIUM_EXECUTABLE_PATH,
    args: process.env.STAGE14_TLS_PIN ? [`--ignore-certificate-errors-spki-list=${process.env.STAGE14_TLS_PIN}`] : [],
});
const captures = [];
const problems = [];
const assetCounts = {};
await mkdir(directory, { recursive: true });

function totp(secret) {
    const alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    const bits = Array.from(secret.trim(), letter => alphabet.indexOf(letter).toString(2).padStart(5, '0')).join('');
    const key = Buffer.from((bits.match(/.{8}/g) ?? []).map(part => parseInt(part, 2)));
    const counter = Buffer.alloc(8);
    counter.writeBigUInt64BE(BigInt(Math.floor(Date.now() / 30_000)));
    const digest = createHmac('sha1', key).update(counter).digest();
    return String((digest.readUInt32BE(digest.at(-1) & 15) & 0x7fff_ffff) % 1_000_000).padStart(6, '0');
}

async function login(context, profile) {
    const accounts = [...(await readFile(profile.credentials, 'utf8')).matchAll(/^Login: (.+)\r?\nHasło: (.+)\r?\nKlucz TOTP: (.+)/gm)];
    const [, email, password, secret] = accounts.find(row => row[1].startsWith('operator@')) ?? [];
    if (!secret) throw new Error('Brak konta operatora z 2FA.');
    const page = await context.newPage();
    await page.goto(new URL('admin', profile.url).href);
    await page.getByLabel('Adres e-mail', { exact: true }).fill(email);
    await page.getByLabel('Hasło', { exact: true }).fill(password);
    await page.getByRole('button', { name: 'Zaloguj się', exact: true }).click();
    await page.waitForURL(/\/logowanie\/kod/);
    await page.getByLabel('Kod weryfikacyjny').fill(totp(secret));
    await page.getByRole('button', { name: 'Potwierdź logowanie' }).click();
    await page.getByRole('heading', { level: 1 }).waitFor();
    const result = await page.goto(new URL('admin', profile.url).href);
    if (result?.status() !== 200 || await page.getByRole('heading', { level: 1 }).innerText() !== 'Pulpit') {
        throw new Error('Po 2FA panel nie otworzył pulpitu.');
    }
    const navigation = page.getByRole('navigation', { name: 'Panel administracyjny' });
    const group = navigation.locator('details').filter({ has: page.getByText('Ustawienia systemu', { exact: true }) });
    await group.locator('summary').click();
    await navigation.getByRole('link', { name: 'Ustawienia systemu' }).click();
    await page.getByRole('heading', { name: 'Ustawienia systemu' }).waitFor();
    await page.close();
}

async function show(context, profile, [key, route, label], size) {
    const page = await context.newPage();
    await page.setViewportSize(viewport[size]);
    const path = new URL(route, profile.url);
    const filename = `${profile.key}-${key}-${size}.png`;
    const issues = [];
    page.on('pageerror', error => issues.push(error.message.slice(0, 180)));
    page.on('console', message => {
        if (message.type() === 'error') issues.push(message.text().slice(0, 160).replace(/https?:\/\/[^\s]+/g, '[URL]'));
    });
    page.on('response', response => {
        const request = response.request();
        if (!['stylesheet', 'script', 'font', 'image'].includes(request.resourceType())) return;
        const asset = new URL(response.url());
        const type = (response.headers()['content-type'] ?? '').split(';')[0];
        const group = `${response.status()} ${type}`;
        assetCounts[group] = (assetCounts[group] ?? 0) + 1;
        if (asset.origin !== profile.url.origin || !asset.pathname.startsWith(profile.url.pathname)
            || response.status() >= 400 || type === 'text/html') issues.push(`${response.status()} ${type} ${asset.pathname}`);
    });
    try {
        const response = await page.goto(path.href, { waitUntil: 'load' });
        if (response?.status() !== 200 || new URL(page.url()).pathname !== path.pathname) {
            throw new Error(`HTTP ${response?.status()} na ${new URL(page.url()).pathname}`);
        }
        await page.locator('h1').first().waitFor({ state: 'visible' });
        const visual = await page.evaluate(async () => {
            await document.fonts.ready;
            const hero = document.querySelector('.premium-hero-photo img');
            return {
                css: [...document.styleSheets].some(sheet => sheet.href?.includes('/build/assets/')),
                hero: hero ? hero.complete && hero.naturalWidth > 0 : null,
                width: document.documentElement.scrollWidth,
                styledAdmin: document.querySelector('.admin-side') ? getComputedStyle(document.querySelector('.admin-side')).position : null,
            };
        });
        if (!visual.css || visual.width > viewport[size].width + 2 || visual.hero === false
            || (visual.styledAdmin !== null && visual.styledAdmin !== (size === 'desktop' ? 'sticky' : 'static'))) {
            throw new Error(`Nieprawidłowy wygląd ${JSON.stringify(visual)}`);
        }
        if (!route && !(await page.locator('h1').innerText()).includes(profile.city)) throw new Error('Niepoprawny profil publiczny.');
        await page.screenshot({ path: join(directory, filename), fullPage: true, animations: 'disabled' });
        captures.push({ filename, profile: profile.key, label, size, path: path.pathname, heading: await page.locator('h1').first().innerText() });
    } catch (error) {
        issues.push(error.message.split('\n')[0]);
    } finally {
        for (const problem of new Set(issues)) problems.push({ view: filename, problem });
        await page.close();
    }
}

try {
    for (const profile of profiles) {
        const guest = await browser.newContext();
        for (const view of publicRoutes) await show(guest, profile, view, 'desktop');
        await show(guest, profile, publicRoutes[0], 'mobile');
        await guest.close();
        const admin = await browser.newContext();
        await login(admin, profile);
        for (const view of profile.key === 'warszawa' ? administrator : administrator.slice(0, 6)) {
            await show(admin, profile, view, 'desktop');
        }
        for (const key of ['pulpit', 'operacje', 'ogloszenia', 'wyglad', 'lokalizacje', 'ustawienia']) {
            await show(admin, profile, administrator.find(view => view[0] === key), 'mobile');
        }
        await admin.close();
    }
} finally {
    await browser.close();
    await writeFile(join(directory, 'wyniki.json'), JSON.stringify({ captures, assetCounts, problems }, null, 2));
    const articles = captures.map(({ filename, profile, label, size }) => '<figure><a href="'+filename+'"><img loading="lazy" src="'+filename+'" alt=""></a><figcaption>'+label+' · '+profile+' · '+size+'</figcaption></figure>');
    await writeFile(join(directory, 'index.html'), '<!doctype html><html lang="pl"><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Galeria Etapu 14</title><style>body{margin:2rem;color:#10243e;background:#f3f5f8;font-family:system-ui}main{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,260px),1fr));gap:1rem}figure{margin:0;padding:1rem;background:white;border-radius:.65rem}img{width:100%;height:230px;object-fit:cover;object-position:top;border:1px solid #dfe4eb}figcaption{margin-top:.55rem}</style><h1>Galeria Etapu 14</h1><main>'+articles.join('')+'</main></html>');
}
console.log(JSON.stringify({ screenshots: captures.length, assetCounts, problems }));
if (problems.length || captures.length < 40) process.exitCode = 1;
