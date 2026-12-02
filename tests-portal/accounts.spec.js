import AxeBuilder from '@axe-core/playwright';
import { expect, test } from '@playwright/test';
import { createHmac } from 'node:crypto';
import { execFile } from 'node:child_process';
import { mkdir, readFile } from 'node:fs/promises';
import { join } from 'node:path';
import { promisify } from 'node:util';

const command = promisify(execFile);
const captures = process.env.STAGE04_SCREENSHOTS_DIR ?? 'test-results-stage04/screenshots';
const password = 'haslo-izolowanej-proby-04';

async function capture(page, name, fullPage = false) {
  const { width } = page.viewportSize();
  await page.evaluate(() => document.fonts.ready);
  expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(width);
  const audit = await new AxeBuilder({ page })
    .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']).analyze();
  expect(audit.violations.map(({ id, nodes }) => ({ id, targets: nodes.map(node => node.target) }))).toEqual([]);
  await mkdir(captures, { recursive: true });
  await page.screenshot({ path: join(captures, `konta-${name}-${width}.png`), animations: 'disabled', fullPage });
}

async function mailLink(request, email, title) {
  const mailbox = process.env.STAGE04_MAIL_URL;
  const container = process.env.STAGE04_WEB_CONTAINER;
  let messageId;
  await expect.poll(async () => {
    await command('docker', ['exec', '-u', 'www-data', container, 'php', '/var/www/html/ogloszenia/cron-5min.php']);
    const result = await request.get(`${mailbox}/api/v1/search`, { params: { query: `to:${email}` } });
    if (!result.ok()) return false;
    const { messages } = await result.json();
    messageId = (messages ?? []).find(message => message.Subject.startsWith(title))?.ID;
    return Boolean(messageId);
  }, { timeout: 20_000, intervals: [300, 650, 1200] }).toBe(true);
  const response = await request.get(`${mailbox}/api/v1/message/${messageId}`);
  const message = await response.json();
  const url = message.Text.match(/https:\/\/127\.0\.0\.1:[0-9]+\/ogloszenia\/potwierdzenie\/[a-z-]+\/[A-Z0-9]{26}#[a-zA-Z0-9]{48}/)?.[0];
  expect(Boolean(url)).toBe(true);
  expect(message.HTML.includes('Warszawa Usługi')).toBe(true);
  return url;
}

async function signIn(page, email, value, remember = false) {
  await page.getByLabel('Adres e-mail', { exact: true }).fill(email);
  await page.getByLabel('Hasło', { exact: true }).fill(value);
  if (remember) await page.getByRole('checkbox', { name: 'Zapamiętaj mnie' }).check();
  await page.getByRole('button', { name: 'Zaloguj się', exact: true }).click();
}

function totp(secret) {
  const alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
  const bits = [...secret].map(character => alphabet.indexOf(character).toString(2).padStart(5, '0')).join('');
  const key = Buffer.from(bits.match(/.{8}/g).map(byte => parseInt(byte, 2)));
  const counter = Buffer.alloc(8);
  counter.writeBigUInt64BE(BigInt(Math.floor(Date.now() / 30_000)));
  const hash = createHmac('sha1', key).update(counter).digest();
  return String((hash.readUInt32BE(hash.at(-1) & 15) & 0x7fffffff) % 1_000_000).padStart(6, '0');
}

test.describe('Konta pod /ogloszenia/ @accounts', () => {
  for (const [width, height] of [[320, 740], [390, 844], [768, 1024], [1440, 1000]]) {
    test(`formularze · ${width} px`, async ({ page }) => {
      await page.setViewportSize({ width, height });
      for (const [path, name, title] of [
        ['logowanie', 'logowanie', 'Zaloguj się'],
        ['rejestracja', 'rejestracja', 'Utwórz konto'],
        ['odzyskaj-haslo', 'odzyskiwanie', 'Odzyskaj dostęp'],
      ]) {
        const response = await page.goto(path);
        expect(response.status()).toBe(200);
        await expect(page.getByRole('heading', { name: title, level: 1 })).toBeVisible();
        await expect(page.getByRole('button', { name: /z Google/ })).toHaveCount(0);
        await capture(page, name, path === 'rejestracja');
      }
    });
  }

  test('rejestracja, SMTP, logowanie, profil, prywatność, sesje i odzyskanie hasła', async ({ browser, page, request, baseURL }) => {
    test.setTimeout(60_000);
    const email = 'przegladarka@example.test';
    await page.setViewportSize({ width: 390, height: 844 });
    await page.goto('rejestracja');
    await page.keyboard.press('Tab');
    await expect(page.getByRole('link', { name: 'Przejdź do treści' })).toBeFocused();
    await page.getByLabel('Imię lub nazwa wyświetlana').fill('Ewa z Warszawy');
    await page.getByLabel('Adres e-mail', { exact: true }).fill(email);
    await page.getByLabel('Telefon (opcjonalnie)').fill('+48123456789');
    await page.getByLabel('Nowe hasło', { exact: true }).fill(password);
    await page.getByLabel('Powtórz hasło').fill(password);
    await page.getByRole('checkbox', { name: /Akceptuję regulamin/ }).check();
    await page.getByRole('checkbox', { name: /Zapoznałem się/ }).check();
    await page.getByRole('button', { name: 'Utwórz konto' }).click();
    await expect(page.getByRole('heading', { name: 'Potwierdź adres e-mail' })).toBeVisible();
    await page.goto(await mailLink(request, email, 'Potwierdź adres e-mail'));
    await expect(page.getByRole('heading', { name: 'Aktywuj konto' })).toBeVisible();
    await page.getByRole('button', { name: 'Aktywuj konto' }).click();
    await expect(page).toHaveURL(/\/ogloszenia\/logowanie$/);

    await page.goto('konto/profil');
    await signIn(page, email, password);
    await expect(page).toHaveURL(/\/ogloszenia\/konto\/profil$/);
    await page.getByLabel('Opis publiczny (opcjonalnie)').fill('Sąsiedzka wymiana na Mokotowie.');
    await page.getByRole('button', { name: 'Zapisz profil' }).click();
    await expect(page.getByRole('status')).toContainText('Zapisano profil');
    await capture(page, 'moj-profil');
    await page.getByRole('link', { name: 'Prywatność i powiadomienia' }).click();
    await page.getByRole('checkbox', { name: /Pokaż nazwę/ }).check();
    await page.getByRole('button', { name: 'Zapisz preferencje' }).click();
    await expect(page.getByRole('status')).toContainText('Zapisano prywatność');
    await page.goto('konto/profil');
    const publicLink = await page.getByRole('link', { name: 'Zobacz profil publiczny' }).getAttribute('href');
    await page.goto(publicLink);
    await expect(page.getByText('Sąsiedzka wymiana na Mokotowie.')).toBeVisible();
    await expect(page.getByText(email)).toHaveCount(0);
    await expect(page.getByText('+48123456789')).toHaveCount(0);
    await capture(page, 'profil-publiczny');

    const other = await browser.newContext({ baseURL });
    try {
      const second = await other.newPage();
      await second.goto('logowanie');
      await signIn(second, email, password, true);
      await expect(second.getByRole('heading', { name: 'Moje konto', level: 1 })).toBeVisible();
      const sessionCookie = (await other.cookies()).find(cookie => cookie.name === 'warszawa_uslugi_session');
      expect(sessionCookie).toMatchObject({ path: '/ogloszenia/', secure: true, httpOnly: true, sameSite: 'Lax' });
      await page.goto('konto/bezpieczenstwo');
      await capture(page, 'bezpieczenstwo');
      await page.getByRole('button', { name: 'Wyloguj pozostałe urządzenia' }).click();
      await page.getByLabel('Aktualne hasło').fill(password);
      await page.getByRole('button', { name: 'Potwierdź hasło' }).click();
      await page.getByRole('button', { name: 'Wyloguj pozostałe urządzenia' }).click();
      await expect(page.getByRole('status')).toContainText('Wylogowano pozostałe urządzenia');
      await second.goto('konto');
      await expect(second.getByRole('heading', { name: 'Zaloguj się', level: 1 })).toBeVisible();
    } finally {
      await other.close();
    }

    await page.getByRole('button', { name: 'Wyloguj się' }).click();
    await page.goto('odzyskaj-haslo');
    await page.getByLabel('Adres e-mail').fill(email);
    await page.getByRole('button', { name: 'Wyślij instrukcję' }).click();
    await expect(page.getByRole('status')).toContainText('Jeśli adres');
    await page.goto(await mailLink(request, email, 'Ustaw nowe hasło'));
    const newPassword = 'nowe-haslo-izolowanej-proby-04';
    await page.getByLabel('Nowe hasło', { exact: true }).fill(newPassword);
    await page.getByLabel('Powtórz hasło').fill(newPassword);
    await page.getByRole('button', { name: 'Ustaw nowe hasło' }).click();
    await signIn(page, email, newPassword);
    await expect(page.getByRole('heading', { name: 'Moje konto', level: 1 })).toBeVisible();
    await capture(page, 'pulpit');
    await page.setViewportSize({ width: 1440, height: 1000 });
    await capture(page, 'pulpit');
  });

  test('instalacja superadministratora po HTTPS z 2FA, aktywacją i zarządzaniem kontami', async ({ page, request, browser, baseURL }) => {
    test.setTimeout(60_000);
    await page.setViewportSize({ width: 1440, height: 1000 });
    const email = 'superadministrator@example.test';
    await page.goto('instalacja/administrator');
    await capture(page, 'pierwszy-administrator');
    const setup = await readFile(process.env.STAGE04_INSTALLATION_SECRET_FILE, 'utf8');
    await page.getByLabel('Jednorazowy sekret instalacyjny').fill(setup);
    await page.getByLabel('Nazwa wyświetlana').fill('Administrator testowy');
    await page.getByLabel('Adres e-mail').fill(email);
    await page.getByLabel('Nowe hasło', { exact: true }).fill(password);
    await page.getByLabel('Powtórz hasło').fill(password);
    await page.getByRole('button', { name: 'Przejdź do konfiguracji 2FA' }).click();
    await expect(page.getByRole('img', { name: /Kod QR/ })).toBeVisible();
    const factor = (await page.locator('.factor-manual code').textContent()).trim();
    await page.getByLabel('Kod sześciocyfrowy').fill(totp(factor));
    await page.getByRole('button', { name: 'Włącz weryfikację dwuetapową' }).click();
    await expect(page.getByRole('heading', { name: 'Potwierdź adres e-mail', level: 1 })).toBeVisible();
    await page.goto(await mailLink(request, email, 'Potwierdź adres e-mail'));
    await page.getByRole('button', { name: 'Aktywuj konto' }).click();
    await page.goto('admin/uzytkownicy');
    await expect(page.getByRole('heading', { name: 'Użytkownicy', level: 1 })).toBeVisible();
    await expect(page.getByRole('banner')).toHaveCount(0);
    await expect(page.getByRole('contentinfo')).toHaveCount(0);
    await capture(page, 'administracja');
    await page.setViewportSize({ width: 320, height: 740 });
    await capture(page, 'administracja');
    await page.getByLabel('Szukaj').fill('Ewa');
    await page.getByRole('button', { name: 'Zastosuj' }).click();
    await page.getByRole('link', { name: 'Ewa z Warszawy' }).click();
    await expect(page.getByRole('heading', { name: 'Profil użytkownika' })).toBeVisible();
    await page.setViewportSize({ width: 1440, height: 1000 });
    await capture(page, 'profil-administracyjny');
    const editUrl = page.url();
    const updateStatus = async () => {
      await page.getByLabel('Nowy status').selectOption('blocked');
      await page.getByLabel('Uzasadnienie zmiany statusu').fill('Kontrolowana próba blokady konta.');
      await page.getByRole('checkbox', { name: /Potwierdzam zmianę statusu/ }).check();
      await page.getByRole('button', { name: 'Zmień status' }).click();
    };
    await updateStatus();
    await page.getByLabel('Aktualne hasło').fill(password);
    await page.getByRole('button', { name: 'Potwierdź hasło' }).click();
    await page.goto(editUrl);
    await updateStatus();
    await expect(page.getByRole('status')).toContainText('Zapisano status konta');
    await expect(page.getByText('Zablokowane', { exact: true }).first()).toBeVisible();
    await page.goto('admin/audyt');
    await expect(page.getByText('Kontrolowana próba blokady konta.')).toBeVisible();

    const guest = await browser.newContext({ baseURL });
    try {
      const unauthenticated = await guest.newPage();
      const result = await unauthenticated.goto('instalacja/administrator');
      expect(result.status()).toBe(404);
    } finally {
      await guest.close();
    }
  });
});
