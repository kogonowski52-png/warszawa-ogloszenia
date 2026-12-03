import AxeBuilder from '@axe-core/playwright';
import { expect, test } from '@playwright/test';
import { execFile } from 'node:child_process';
import { mkdir, readFile } from 'node:fs/promises';
import { join } from 'node:path';
import { promisify } from 'node:util';
import { mailLink, signIn } from './session-fixtures.js';

const run = promisify(execFile);
const captures = process.env.STAGE05_SCREENSHOTS_DIR ?? 'test-results-stage06/screenshots';
const phone = { width:390, height:844 };
const desktop = { width:1440, height:1000 };

async function capture(page, name, fullPage = false) {
  const { width } = page.viewportSize();
  await page.evaluate(() => document.fonts.ready);
  expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(width);
  const audit = await new AxeBuilder({ page }).withTags(['wcag2a','wcag2aa','wcag21a','wcag21aa','wcag22aa']).analyze();
  expect(audit.violations.map(({id,nodes}) => ({ id, targets:nodes.map(node => node.target) }))).toEqual([]);
  await mkdir(captures,{recursive:true});
  await page.screenshot({path:join(captures,`katalog-${name}-${width}.png`),animations:'disabled',fullPage});
}

async function administrator(context, baseURL) {
  await context.addCookies([{ name:'warszawa_uslugi_session', url:baseURL,
    value:await readFile(process.env.STAGE05_FIXTURE_SESSION_FILE,'utf8') }]);
}

test.describe('Katalog i wyszukiwanie @catalog', () => {
  test('megamenu, autocomplete, strony lokalne i filtry mieszkania', async ({page}) => {
    test.setTimeout(80000);
    await page.setViewportSize({width:1920,height:1080});
    await page.goto('./');
    await capture(page,'glowna',true);
    await page.getByRole('button',{name:'Otwórz megamenu kategorii'}).click();
    await expect(page.getByRole('dialog',{name:'Kategorie ogłoszeń'}).getByRole('link',{name:'Nieruchomości',exact:true})).toBeVisible();
    await capture(page,'megamenu');
    await page.keyboard.press('Escape');
    await expect(page.getByRole('button',{name:'Otwórz megamenu kategorii'})).toBeFocused();
    await page.getByLabel('Szukana fraza').fill('zabk');
    await page.locator('#portal-catalog-menu').dispatchEvent('close');
    await expect(page.getByLabel('Szukana fraza')).toBeFocused();
    await expect(page.getByRole('option',{name:/Ząbki Lokalizacje/})).toBeVisible();
    await capture(page,'autocomplete');
    await page.getByLabel('Szukana fraza').press('ArrowDown');
    await page.getByLabel('Szukana fraza').press('Enter');
    await expect(page).toHaveURL(/\/ogloszenia\/lokalizacja\/zabki$/);
    await capture(page,'miejscowosc');
    await page.goto('lokalizacja/mokotow');
    await expect(page.getByRole('heading',{name:'Mokotów',level:1})).toBeVisible();
    await capture(page,'dzielnica');
    await page.goto('kategorie');
    await capture(page,'kategorie',true);
    await page.setViewportSize(desktop);
    await page.goto('szukaj?kategoria=mieszkania&lokalizacja=mokotow');
    const filters = page.getByRole('complementary',{name:'Filtry'});
    await filters.getByLabel('Cena do (PLN)').fill('4500');
    await filters.getByLabel('Powierzchnia od',{exact:true}).fill('50');
    await filters.getByRole('button',{name:'Zastosuj filtry'}).click();
    await expect(page.getByRole('link',{name:'Jasne mieszkanie 54 m² na Mokotowie'})).toBeVisible();
    await expect(page.getByRole('link',{name:'Usuń filtr Powierzchnia'})).toBeVisible();
    await capture(page,'nieruchomosci');
    await page.setViewportSize({width:768,height:1024});
    await capture(page,'wyniki-tablet');
    await page.setViewportSize({width:320,height:740});
    await page.getByRole('button',{name:'Filtry',exact:true}).click();
    await expect(page.getByRole('dialog',{name:'Filtry'})).toBeVisible();
    await capture(page,'filtry-mobilne');
  });

  test('motoryzacja, synonim, filtr zasięgu oraz mapa przy awarii kafelków', async ({page}) => {
    test.setTimeout(80000);
    await page.setViewportSize(desktop);
    const filters = page.getByRole('complementary',{name:'Filtry'});
    await page.goto('szukaj?kategoria=samochody-osobowe&q=auto');
    await expect(page.getByRole('link',{name:/Toyota Corolla/})).toBeVisible();
    await filters.getByRole('checkbox',{name:/Toyota/}).check();
    await expect(filters.getByRole('checkbox',{name:/Golf/})).not.toBeVisible();
    await filters.getByRole('checkbox',{name:/Corolla/}).check();
    await filters.getByLabel('Rocznik od',{exact:true}).fill('2020');
    await filters.getByRole('button',{name:'Zastosuj filtry'}).click();
    await expect(page.getByRole('link',{name:/Toyota Corolla/})).toBeVisible();
    await expect(page.getByRole('link',{name:/Volkswagen Golf/})).toHaveCount(0);
    await capture(page,'motoryzacja');
    await page.goto('szukaj?kategoria=uslugi&lokalizacja=mokotow&promien=25&q=elektryk&sortuj=najblizsze');
    await expect(page.getByRole('link',{name:'Elektryk z dojazdem do Piaseczna'})).toBeVisible();
    await capture(page,'uslugi-promien');
    const tileSource = 'https://map-test.invalid/**';
    const testTile = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAABAAAAAQCAIAAACQkWg2AAAAGUlEQVR4nGN88uY7AymAiSTVoxpGNQwpDQCwVwLnp1Je4wAAAABJRU5ErkJggg==', 'base64');
    await page.route(tileSource, route => route.fulfill({ contentType:'image/png', body:testTile }));
    await page.getByRole('link',{name:'Mapa',exact:true}).click();
    await expect.poll(() => page.locator('.leaflet-tile-loaded').count()).toBeGreaterThan(0);
    await expect(page.locator('.leaflet-control-attribution')).toContainText('OpenStreetMap');
    await page.unroute(tileSource);
    await page.route(tileSource, route => route.abort());
    await page.reload();
    await expect(page.getByText(/[1-9] ofert(?:a|y)? w widocznym obszarze/)).toBeVisible();
    await expect(page.getByText('Kafelki są chwilowo niedostępne.', { exact:false })).toBeVisible();
    await expect(page.locator('.catalog-pin').first()).toBeVisible();
    await capture(page,'mapa');
    await page.setViewportSize(phone);
    await expect(page.locator('.catalog-pin').first()).toBeVisible();
    await page.locator('[data-map-canvas]').scrollIntoViewIfNeeded();
    await capture(page,'mapa-mobilna');
    await page.getByRole('link',{name:'Lista',exact:true}).click();
    await expect(page.getByRole('link',{name:'Elektryk z dojazdem do Piaseczna'})).toBeVisible();
    await capture(page,'wyniki-mobilne');
  });

  test('powiadomienie SMTP po zapisaniu kryteriów i późniejszej publikacji', async ({page,browser,baseURL,request}) => {
    test.setTimeout(100000);
    await page.setViewportSize(desktop);
    const email = 'wyszukiwanie-etap06@example.test';
    const password = 'haslo-izolowanej-proby-etap06';
    await page.goto('rejestracja');
    await page.getByLabel('Imię lub nazwa wyświetlana').fill('Czytelnik testowy');
    await page.getByLabel('Adres e-mail',{exact:true}).fill(email);
    await page.getByLabel('Nowe hasło',{exact:true}).fill(password);
    await page.getByLabel('Powtórz hasło').fill(password);
    await page.getByRole('checkbox',{name:/Akceptuję regulamin/}).check();
    await page.getByRole('checkbox',{name:/Zapoznałem się/}).check();
    await page.getByRole('button',{name:'Utwórz konto'}).click();
    await expect(page.getByRole('heading',{name:'Potwierdź adres e-mail'})).toBeVisible();
    await page.goto(await mailLink(request,email,'Potwierdź adres e-mail'));
    await page.getByRole('button',{name:'Aktywuj konto'}).click();
    await signIn(page,email,password);
    await page.goto('szukaj?kategoria=elektrycy&lokalizacja=wola');
    await page.getByRole('button',{name:'Zapisz wyszukiwanie'}).click();
    const dialog = page.getByRole('dialog',{name:'Zapisz wyszukiwanie'});
    await dialog.getByLabel('Nazwa wyszukiwania').fill('Elektrycy na Woli');
    await dialog.getByLabel('Powiadomienia').selectOption('daily');
    await dialog.getByRole('button',{name:'Zapisz',exact:true}).click();
    await expect(page.getByRole('heading',{name:'Elektrycy na Woli'})).toBeVisible();
    await capture(page,'zapisane');
    const moderator = await browser.newContext({baseURL});
    try {
      await administrator(moderator,baseURL);
      const admin = await moderator.newPage();
      await admin.goto('konto/ogloszenia');
      const offer = admin.getByRole('article').filter({hasText:'Elektryk na Woli po godzinach'});
      await offer.getByRole('button',{name:'Opublikuj',exact:true}).click();
      await expect(admin.getByRole('status')).toContainText('Opublikowane');
    } finally { await moderator.close(); }
    const container = process.env.STAGE05_WEB_CONTAINER;
    const queue = () => run('docker',['exec','-u','www-data',container,'php','/var/www/html/ogloszenia/cron-5min.php']);
    await run('docker',['exec','-u','www-data',container,'php','-r',
      'require "/var/www/warszawa-private/vendor/autoload.php"; $app=require "/var/www/warszawa-private/bootstrap/app.php"; $app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap(); Illuminate\\Support\\Facades\\DB::table("saved_searches")->where("name","Elektrycy na Woli")->update(["next_check_at"=>now()]);']);
    const mailbox = process.env.STAGE05_MAIL_URL;
    const search = async () => {
      const response = await request.get(mailbox + '/api/v1/search',{ params:{ query:'to:'+email } });
      const { messages } = await response.json();
      return messages.filter(item => item.Subject.startsWith('Nowe ogłoszenia pasują'));
    };
    await expect.poll(async () => { await queue(); return (await search()).length; },{timeout:25000}).toBe(1);
    await queue();
    const messages = await search();
    expect(messages).toHaveLength(1);
    const response = await request.get(mailbox + '/api/v1/message/' + messages[0].ID);
    expect((await response.json()).Text).toContain('Elektryk na Woli po godzinach');
  });

  test('panel tworzy kategorię i atrybut widoczny od razu w kreatorze', async ({page,context,baseURL}) => {
    test.setTimeout(90000);
    await administrator(context,baseURL);
    await page.setViewportSize(desktop);
    await page.goto('admin/katalog/category');
    await capture(page,'admin-kategorie');
    await page.getByLabel('Nazwa',{exact:true}).fill('Pracownie ceramiczne');
    await page.getByLabel('Slug',{exact:true}).fill('pracownie-ceramiczne');
    await page.getByLabel('Węzeł nadrzędny').selectOption({label:'Rękodzieło'});
    await page.getByRole('button',{name:'Zapisz węzeł'}).click();
    await expect(page.getByRole('status').filter({hasText:'Węzeł katalogu zapisany.'})).toBeVisible();
    await page.goto('admin/katalog/atrybuty');
    await capture(page,'admin-atrybuty');
    await page.getByLabel('Klucz atrybutu').fill('pottery_vessel');
    await page.getByLabel('Etykieta',{exact:true}).fill('Rodzaj naczynia');
    await page.getByRole('button',{name:'Zapisz definicję'}).click();
    await page.getByRole('combobox',{name:'Kategoria',exact:true}).selectOption({label:'Pracownie ceramiczne'});
    await page.getByRole('button',{name:'Przypisz do kategorii'}).click();
    await expect(page.getByRole('status')).toContainText('Przypisanie zapisane.');
    await page.goto('dodaj');
    await page.getByLabel('Kategoria lub podkategoria').selectOption({label:'Rękodzieło / Pracownie ceramiczne'});
    await page.getByLabel('Rodzaj ogłoszenia').selectOption({label:'Sprzedam'});
    await page.getByRole('button',{name:'Utwórz szkic'}).click();
    await page.getByLabel('Tytuł',{exact:true}).fill('Talerz ceramiczny na owoce');
    await page.getByLabel('Opis',{exact:true}).fill('Talerz wykonany ręcznie z naturalnego materiału. Odbiór osobisty na terenie Warszawy.');
    await page.getByRole('button',{name:'Zapisz i przejdź dalej'}).click();
    await expect(page.getByLabel('Rodzaj naczynia')).toBeVisible();
    await page.goto('admin/katalog/location');
    await page.getByRole('textbox',{name:'Szukaj w katalogu'}).fill('Warszawa');
    await page.getByRole('button',{name:'Szukaj',exact:true}).click();
    const warsaw = page.getByRole('listitem').filter({has:page.getByRole('heading',{name:'Warszawa',exact:true})});
    await warsaw.getByRole('link',{name:/Podrzędne/}).click();
    await expect(page.getByRole('heading',{name:'Bemowo',exact:true})).toBeVisible();
    await capture(page,'admin-lokalizacje');
    await page.goto('admin/wyszukiwanie');
    await capture(page,'admin-raporty');
  });
});
