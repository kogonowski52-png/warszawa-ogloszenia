import { expect } from '@playwright/test';
import { execFile } from 'node:child_process';
import { promisify } from 'node:util';

const command = promisify(execFile);

export async function mailLink(request, email, title, kind = 'account') {
  const mailbox = process.env.STAGE05_MAIL_URL;
  const container = process.env.STAGE05_WEB_CONTAINER;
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
  const pattern = kind === 'company'
    ? /https:\/\/127\.0\.0\.1:[0-9]+\/ogloszenia\/zaproszenie-firmowe\/[A-Z0-9]{26}#[a-zA-Z0-9]{48}/
    : /https:\/\/127\.0\.0\.1:[0-9]+\/ogloszenia\/potwierdzenie\/[a-z-]+\/[A-Z0-9]{26}#[a-zA-Z0-9]{48}/;
  const url = message.Text.match(pattern)?.[0];
  expect(Boolean(url)).toBe(true);
  expect(message.HTML.includes('Warszawa Usługi')).toBe(true);
  return url;
}

export async function signIn(page, email, value, remember = false) {
  await page.getByLabel('Adres e-mail', { exact: true }).fill(email);
  await page.getByLabel('Hasło', { exact: true }).fill(value);
  if (remember) await page.getByRole('checkbox', { name: 'Zapamiętaj mnie' }).check();
  await page.getByRole('button', { name: 'Zaloguj się', exact: true }).click();
}
