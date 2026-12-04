import AxeBuilder from '@axe-core/playwright';
import { expect, test } from '@playwright/test';
import { execFile } from 'node:child_process';
import { mkdir, readFile } from 'node:fs/promises';
import { join } from 'node:path';
import { promisify } from 'node:util';
import { mailLink, signIn } from './session-fixtures.js';

const run = promisify(execFile);
const web = process.env.STAGE05_WEB_CONTAINER;
const screenshots = process.env.STAGE05_SCREENSHOTS_DIR ?? 'test-results-stage08/screenshots';
const images = 'prototypes/concept-d/cards';
const password = 'haslo-izolowanej-proby-08';
const email = {
  owner: 'pracownia-katalog-test@example.test',
  buyer: 'klient-katalog-test@example.test',
  staff: 'zespol-katalog-test@example.test',
  outsider: 'gosc-katalog-test@example.test',
};
const company = 'Pracownia Światło i Forma';
const project = 'Drugie życie lamp z warszawskiej kamienicy';
const service = 'Renowacja lamp mosiężnych';
const reviewText = 'Odnowiona lampa działa cicho. Pracownia uzgodniła zakres i oddała ją w umówionym terminie.';
let id, location, category, profileUrl, projectUrl, serviceUrl, thread;
const signIns = new Map();

async function php(source, args = []) {
  const bootstrap = String.raw`
    $private = '/var/www/warszawa-private';
    require "$private/vendor/autoload.php";
    $app = require "$private/bootstrap/app.php";
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
  `;
  const result = await run('docker', ['exec', '-u', 'www-data', web, 'php', '-r', bootstrap + source, '--', ...args]);
  return result.stdout.trim();
}

async function newPage(browser, baseURL, kind = null, width = 1440, height = 1000) {
  const context = await browser.newContext({ baseURL, viewport: { width, height }, ignoreHTTPSErrors: true, storageState: signIns.get(kind) });
  const page = await context.newPage();
  page.setDefaultTimeout(8000);
  if (kind === 'admin') {
    const value = (await readFile(process.env.STAGE05_FIXTURE_SESSION_FILE, 'utf8')).trim();
    await context.addCookies([{ name: 'warszawa_uslugi_session', url: baseURL, value }]);
  } else if (kind && !signIns.has(kind)) {
    await page.goto('logowanie');
    await signIn(page, email[kind], password);
    await expect(page.getByRole('heading', { name: 'Moje konto', level: 1 })).toBeVisible();
    signIns.set(kind, await context.storageState());
  }
  return page;
}

async function open(page, url, title) {
  const response = await page.goto(url);
  expect(response.status()).toBe(200);
  if (title) await expect(page.getByRole('heading', { level: 1, name: title })).toBeVisible();
}

async function capture(page, name, section = null) {
  const { width } = page.viewportSize();
  await page.evaluate(async () => {
    await document.fonts.ready;
    await Promise.all([...document.images].filter(image => image.closest('.company-profile'))
      .map(image => { image.loading = 'eager'; return image.decode().catch(() => undefined); }));
  });
  const audit = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa']).analyze();
  expect(audit.violations.map(({ id, nodes }) => ({ id, targets: nodes.map(node => node.target) }))).toEqual([]);
  expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(width);
  await mkdir(screenshots, { recursive: true });
  const path = join(screenshots, 'firmy-' + name + '-' + width + '.png');
  if (section) await page.locator(section).screenshot({ path, animations: 'disabled' });
  else await page.screenshot({ path, animations: 'disabled', fullPage: true });
}

const click = (page, name) => page.getByRole('button', { name, exact: true }).click();
const fill = (page, name, value) => page.getByLabel(name, { exact: true }).fill(value);
const select = (page, name, value) => page.getByLabel(name).selectOption(value);
const notice = (page, text) => expect(page.getByText(text, { exact: false }).first()).toBeVisible();
const business = suffix => 'konto/biznes/' + id + (suffix ? '/' + suffix : '');

async function wizard(owner, step, update) {
  await open(owner, business('wizytowka/' + step));
  await update(owner);
  await click(owner, 'Zapisz i przejdź dalej');
  await notice(owner, 'Zapisano krok wizytówki.');
}

async function upload(page, label, file, role) {
  const input = page.getByLabel('Plik · ' + label);
  const scope = input.locator('xpath=ancestor::form');
  await input.setInputFiles(join(images, file));
  if (role) await select(scope, 'Rola zdjęcia', role);
  await scope.getByRole('checkbox').check();
  await click(scope, 'Dodaj zdjęcie · ' + label);
  await notice(page, 'Zdjęcie dodano do szkicu.');
}

async function entry(page, kind, title, description, update = async () => {}) {
  await open(page, business('zawartosc/' + kind));
  await fill(page, 'Nazwa pozycji', title);
  await fill(page, 'Opis', description);
  await update(page);
  await click(page, 'Zapisz pozycję');
  await notice(page, 'Zapisano pozycję wizytówki.');
}

async function grant(admin, tier) {
  await open(admin, 'admin/firmy/' + id);
  await select(admin, 'Pakiet', tier);
  await fill(admin, 'Liczba dni', '1');
  await fill(admin, 'Powód przyznania', 'Czasowy dostęp w teście katalogu.');
  await click(admin, 'Przyznaj pakiet');
  await notice(admin, 'Zapisano uprawnienia firmowe.');
}

test.describe.serial('Katalog firm pod /ogloszenia/ @companies', () => {
  test.setTimeout(150_000);
  test.afterEach(async ({ browser }) => {
    await Promise.all(browser.contexts().map(context => context.close()));
  });

  test('przedsiębiorca zakłada konto, uzupełnia profil i publikuje go po moderacji', async ({ browser, baseURL, request }) => {
    [location, category] = (await php(String.raw`
      $db = Illuminate\Support\Facades\DB::class;
      echo $db::table('locations')->where('slug','mokotow')->value('id').':'.$db::table('categories')->where('slug','elektrycy')->value('id');
      foreach ([$argv[1] => 'Agata Wysocka', $argv[2] => 'Marta z pracowni', $argv[3] => 'Odwiedzający z Warszawy'] as $address => $name) {
          App\Modules\Users\User::forceCreate(['name'=>$name,'email'=>$address,'password'=>$argv[4],'email_verified_at'=>now()]);
      }
    `, [email.buyer, email.staff, email.outsider, password])).split(':');
    await php(String.raw`
      $db = Illuminate\Support\Facades\DB::class;
      foreach ([
          ['Pracownia Obwód','Elektrotechnika i przeglądy mieszkań','elektrycy','wola'],
          ['Roboty przy Rondzie','Remonty wnętrz i wykończenia pod klucz','remonty','mokotow'],
          ['Stolarnia pod Wierzbą','Meble na zamówienie i renowacja drewna','uslugi','mokotow'],
          ['Zieleń na Sadybie','Projektowanie i pielęgnacja zieleni','uslugi','mokotow'],
      ] as $number => [$name,$tagline,$topic,$place]) {
          $account = App\Modules\Users\User::forceCreate([
              'name'=>$name, 'email'=>"firma-ilustracyjna-$number@example.test", 'account_type'=>'company', 'email_verified_at'=>now(),
          ]);
          $data = json_encode(['name'=>$name,'tagline'=>$tagline,'description'=>$tagline], JSON_THROW_ON_ERROR);
          $db::table('company_sites')->insert([
              'public_id'=>(string) Illuminate\Support\Str::ulid(), 'owner_id'=>$account->id,
              'nip'=>str_pad((string) ($number + 17),10,'0',STR_PAD_LEFT), 'registry'=>'{}',
              'slug'=>Illuminate\Support\Str::slug($name), 'name'=>$name,'state'=>'published','draft_data'=>$data, 'public_data'=>$data,
              'category_id'=>$db::table('categories')->where('slug',$topic)->value('id'),
              'location_id'=>$db::table('locations')->where('slug',$place)->value('id'),
              'search_text'=>$tagline, 'published_at'=>now()->subDay(), 'created_at'=>now(), 'updated_at'=>now(),
          ]);
      }
    `);
    const owner = await newPage(browser, baseURL);
    const admin = await newPage(browser, baseURL, 'admin');
    await open(owner, 'rejestracja', 'Utwórz konto');
    await owner.getByRole('radio', { name: 'Konto firmowe' }).check();
    await fill(owner, 'Imię lub nazwa wyświetlana', 'Alicja z Pracowni');
    await fill(owner, 'Adres e-mail', email.owner);
    await fill(owner, 'Nowe hasło', password);
    await fill(owner, 'Powtórz hasło', password);
    await owner.getByRole('checkbox', { name: /Akceptuję regulamin/ }).check();
    await owner.getByRole('checkbox', { name: /Zapoznałem się/ }).check();
    await click(owner, 'Utwórz konto');
    await open(owner, await mailLink(request, email.owner, 'Potwierdź adres e-mail'), 'Aktywuj konto');
    await click(owner, 'Aktywuj konto');
    await expect(owner).toHaveURL(/\/ogloszenia\/logowanie$/);
    await signIn(owner, email.owner, password);
    await open(owner, 'konto/biznes', 'Panel biznesowy');
    for (const [label, value] of Object.entries({
      'Nazwa firmy': company, NIP: '9918002307', 'Adres rejestrowy': 'Prywatna 15', 'Kod pocztowy': '00-120',
      'Miejscowość rejestrowa': 'Warszawa', 'Osoba do kontaktu administracyjnego': 'Alicja Kowalska',
      'Adres e-mail do kontaktu administracyjnego': email.owner,
    })) await fill(owner, label, value);
    await click(owner, 'Rozpocznij konfigurację');
    await expect(owner).toHaveURL(/\/ogloszenia\/konto\/biznes\/[A-Z0-9]{26}\/wizytowka\/1$/);
    id = new URL(owner.url()).pathname.split('/')[4];
    await wizard(owner, 1, p => fill(p, 'Krótkie hasło firmy', 'Przywracamy blask przedmiotom z historią'));
    await wizard(owner, 2, p => select(p, 'Forma działalności', 'sole'));
    await wizard(owner, 3, async p => {
      await select(p, 'Główna kategoria działalności', category);
      await fill(p, 'Specjalizacje', 'Mosiężne lampy, oświetlenie zabytkowe, instalacje');
    });
    await wizard(owner, 4, async p => {
      await select(p, 'Główna lokalizacja', location);
      await select(p, 'Obsługiwane dzielnice i miejscowości', location);
      await fill(p, 'Promień dojazdu (km)', '20');
    });
    await wizard(owner, 5, async p => {
      await fill(p, 'Publiczny numer telefonu', '+48123456789');
      await fill(p, 'Strona internetowa firmy', 'https://pracownia.example.test');
    });
    await open(owner, business('wizytowka/6'));
    await upload(owner, 'Zdjęcie w tle', 'firma-elektryczna.webp');
    await upload(owner, 'Galeria ogólna', 'ceramika.webp', 'main');
    await wizard(owner, 7, p => fill(p, 'Opis działalności', 'Odnawiamy lampy i kinkiety z warszawskich kamienic. W pracowni na Mokotowie dobieramy przewody, osprzęt i światło do zabytkowych opraw. Zakres pracy i cenę uzgadniamy po obejrzeniu zdjęć.'));
    await entry(owner, 'service', service, 'Czyszczenie, naprawa i wymiana przewodów z zachowaniem charakteru starej lampy.', async p => {
      await select(p, 'Rodzaj ceny', 'from');
      await fill(p, 'Cena lub dolna granica (PLN)', '240');
      await fill(p, 'Orientacyjny czas wykonania', '5–10 dni');
    });
    await owner.getByRole('link', { name: service, exact: true }).click();
    await upload(owner, 'Zdjęcia pozycji', 'firma-elektryczna.webp', 'main');
    await entry(owner, 'price', 'Diagnoza i wycena w pracowni', 'Kwota za jedną oprawę.', async p => {
      await select(p, 'Rodzaj ceny', 'fixed');
      await fill(p, 'Cena lub dolna granica (PLN)', '90');
      await select(p, 'Podatek VAT', 'gross');
      await fill(p, 'Grupa cennika', 'Serwis oświetlenia');
    });
    await entry(owner, 'price', 'Regeneracja oprawy wiszącej', 'Końcową kwotę ustalamy po sprawdzeniu stanu oprawy.', async p => {
      await select(p, 'Rodzaj ceny', 'from');
      await fill(p, 'Cena lub dolna granica (PLN)', '450');
      await select(p, 'Podatek VAT', 'gross');
      await fill(p, 'Grupa cennika', 'Serwis oświetlenia');
    });
    await entry(owner, 'project', project, 'Odtworzyliśmy ciepłe oświetlenie klatki schodowej i zachowaliśmy oryginalny mosiądz.', async p => {
      await select(p, 'Lokalizacja', location);
      await select(p, 'Kategoria', category);
      await select(p, 'Powiązane usługi', { label: service });
    });
    await owner.getByRole('link', { name: project, exact: true }).click();
    await upload(owner, 'Zdjęcia pozycji', 'elektryk.webp', 'before');
    await upload(owner, 'Zdjęcia pozycji', 'firma-elektryczna.webp', 'after');
    await entry(owner, 'branch', 'Warsztat Mokotów', 'Przyjmujemy oprawy do renowacji po umówieniu terminu.', p => select(p, 'Lokalizacja', location));
    await wizard(owner, 9, p => p.locator('select[name="hours_mode"]').selectOption('always'));
    await click(owner, 'Wyślij do moderacji');
    await notice(owner, 'Wizytówka czeka na decyzję moderatora.');
    await open(admin, 'admin/firmy?stan=pending', 'Katalog firm');
    await capture(admin, 'administracja');
    await open(admin, 'admin/firmy/' + id);
    await select(admin, 'Decyzja', 'approve');
    await fill(admin, 'Uzasadnienie', 'Przejrzano publiczne dane oraz prawa do ilustracji w próbie.');
    await click(admin, 'Zapisz decyzję');
    await notice(admin, 'Zapisano decyzję o wizytówce.');
    profileUrl = await admin.getByRole('link', { name: 'Otwórz publiczną wersję' }).getAttribute('href');
    expect(new URL(profileUrl).pathname).toContain('/ogloszenia/firmy/');
    const guest = await newPage(browser, baseURL, null, 1920, 1080);
    await open(guest, 'firmy', 'Katalog firm');
    await expect(guest.getByRole('link', { name: company, exact: true })).toBeVisible();
    await capture(guest, 'katalog');
    await fill(guest, 'Firma lub usługa', 'mosiężnych');
    await click(guest, 'Szukaj firm');
    await expect(guest.getByRole('link', { name: company, exact: true })).toBeVisible();
    await capture(guest, 'wyszukiwanie');
    await open(guest, profileUrl, company);
    await expect(guest.getByText('Prywatna 15')).toHaveCount(0);
    await capture(guest, 'wizytowka-podstawowa');
    projectUrl = await guest.getByRole('link', { name: new RegExp(project) }).getAttribute('href');
    serviceUrl = await guest.getByRole('link', { name: service, exact: true }).getAttribute('href');
    await capture(guest, 'cennik', '#cennik');
    await capture(guest, 'portfolio', '#portfolio');
    await open(guest, serviceUrl, service);
    await capture(guest, 'uslugi');
    await open(guest, projectUrl, project);
    const photo = guest.locator('[data-company-photo]').first();
    await photo.focus();
    await guest.keyboard.press('Enter');
    await expect(guest.getByRole('dialog')).toBeVisible();
    await guest.keyboard.press('ArrowRight');
    await expect(guest.getByRole('dialog').getByRole('img')).toHaveAttribute('alt', 'Po realizacji');
    await guest.keyboard.press('Escape');
    await expect(photo).toBeFocused();
    await capture(guest, 'galeria-realizacji');
  });

  test('klient wysyła zapytanie o usługę i dostaje odpowiedź ze skrzynki firmowej', async ({ browser, baseURL }) => {
    const buyer = await newPage(browser, baseURL, 'buyer');
    const owner = await newPage(browser, baseURL, 'owner');
    await open(buyer, 'firmy?q=mosiężnych');
    await buyer.getByRole('link', { name: company, exact: true }).click();
    await buyer.getByRole('link', { name: service, exact: true }).click();
    await buyer.getByRole('link', { name: 'Poproś o wycenę', exact: true }).click();
    await expect(buyer.getByLabel('Usługa').locator('option:checked')).toHaveText(service);
    const message = 'Czy można odnowić dwie mosiężne lampy na Mokotowie?';
    await fill(buyer, 'Opisz, czego potrzebujesz', message);
    await select(buyer, 'Lokalizacja prac', location);
    await fill(buyer, 'Orientacyjny budżet (PLN)', '650');
    await capture(buyer, 'zapytanie');
    await click(buyer, 'Wyślij do firmy');
    await expect(buyer).toHaveURL(/\/ogloszenia\/konto\/wiadomosci\/[A-Z0-9]{26}$/);
    thread = new URL(buyer.url()).pathname.split('/').at(-1);
    await expect(buyer.getByText(message)).toBeVisible();
    await open(owner, business('skrzynka'));
    await owner.getByRole('link', { name: 'Agata Wysocka' }).click();
    await expect(owner.getByText(message)).toBeVisible();
    const response = 'Tak. Poprosimy o zdjęcia opraw i zaproponujemy termin.';
    await fill(owner, 'Treść odpowiedzi', response);
    await click(owner, 'Odpowiedz jako firma');
    await expect(owner.getByText(response, { exact: true })).toBeVisible();
    await buyer.reload();
    await expect(buyer.locator("[data-message-list]").getByText(response, { exact: true })).toBeVisible();
    await capture(owner, 'skrzynka-firmowa');
    await open(owner, business());
    await capture(owner, 'panel-biznesowy');
    await open(owner, business('weryfikacja'));
    await fill(owner, 'Podstawa weryfikacji', 'Wpis rejestrowy firmy oraz umocowanie do zarządzania dostępne do sprawdzenia.');
    await click(owner, 'Złóż wniosek o weryfikację');
    await notice(owner, 'Wniosek oczekuje na sprawdzenie.');
    await capture(owner, 'weryfikacja');
  });

  test('opinia, odpowiedź, zgłoszenie i zmiana oceny', async ({ browser, baseURL }) => {
    const buyer = await newPage(browser, baseURL, 'buyer');
    const owner = await newPage(browser, baseURL, 'owner');
    const admin = await newPage(browser, baseURL, 'admin');
    await open(buyer, profileUrl, company);
    await buyer.getByRole('link', { name: 'Wystaw opinię' }).click();
    await buyer.getByRole('radio', { name: '5 ★' }).check();
    await fill(buyer, 'Opisz swoje doświadczenie', reviewText);
    await select(buyer, 'Terminowość', '5');
    await buyer.getByRole('checkbox', { name: /Opisuję własne doświadczenie/ }).check();
    await click(buyer, 'Zapisz opinię');
    await notice(buyer, 'W moderacji');
    await open(admin, 'admin/firmy/opinie');
    await admin.getByRole('link', { name: 'Przejrzyj opinię' }).click();
    await capture(admin, 'moderacja-opinii');
    await select(admin, 'Decyzja', 'publish');
    await fill(admin, 'Uzasadnienie', 'Treść odpowiada zasadom opinii i zgłoszonemu doświadczeniu.');
    await click(admin, 'Zapisz decyzję');
    await notice(admin, 'Zapisano decyzję o opinii.');
    await open(owner, business('opinie'));
    await fill(owner, 'Odpowiedź firmy', 'Dziękujemy za zaufanie i zdjęcia lampy z rodzinnego mieszkania.');
    await click(owner, 'Wyślij odpowiedź do moderacji');
    await notice(owner, 'Odpowiedź czeka na moderację.');
    await admin.reload();
    await select(admin, 'Decyzja', 'accept_answer');
    await fill(admin, 'Uzasadnienie', 'Odpowiedź firmy spełnia zasady publikacji.');
    await click(admin, 'Zapisz decyzję');
    await notice(admin, 'Zapisano decyzję o opinii.');
    await open(buyer, profileUrl, company);
    await notice(buyer, 'Kontakt przez portal');
    await capture(buyer, 'opinie', '#opinie');
    await buyer.getByRole('link', { name: 'Zgłoś opinię' }).click();
    await buyer.locator('textarea[name="note"]').fill('Proszę ukryć tę opinię po zmianie opisu doświadczenia.');
    await buyer.locator('textarea[name="note"]').locator('xpath=ancestor::form').locator('button[type="submit"]').click();
    await open(admin, 'admin/firmy/sprawy/review_report');
    await admin.getByRole('link', { name: 'Otwórz sprawę' }).click();
    await select(admin, 'Decyzja', 'approved');
    await fill(admin, 'Uzasadnienie', 'Rozpatrzono zgłoszenie autora i ukryto opinię.');
    await click(admin, 'Zapisz rozstrzygnięcie');
    await notice(admin, 'Zapisano rozstrzygnięcie sprawy.');
    await open(buyer, profileUrl, company);
    await expect(buyer.getByText('Ta firma nie ma jeszcze opublikowanych opinii.')).toBeVisible();
    await expect(buyer.getByText(reviewText, { exact: true })).toHaveCount(0);
  });

  test('pracownik przyjmuje zaproszenie, obsługuje zapytanie i traci dostęp po cofnięciu', async ({ browser, baseURL, request }) => {
    const owner = await newPage(browser, baseURL, 'owner');
    const staff = await newPage(browser, baseURL, 'staff');
    const outsider = await newPage(browser, baseURL, 'outsider');
    const admin = await newPage(browser, baseURL, 'admin');
    await grant(admin, 'business');
    await open(owner, business('zespol'));
    await fill(owner, 'E-mail konta pracownika', email.staff);
    await select(owner, 'Rola pracownika', 'support');
    await click(owner, 'Wyślij zaproszenie');
    await notice(owner, 'Zaproszenie trafiło do kolejki poczty.');
    const inbox = business('skrzynka/' + thread);
    expect((await outsider.goto(inbox)).status()).toBe(404);
    await open(staff, await mailLink(request, email.staff, 'Zaproszenie do zespołu firmy', 'company'), 'Zaproszenie firmowe');
    await click(staff, 'Przyjmij zaproszenie');
    await expect(staff).toHaveURL(new RegExp('/ogloszenia/konto/biznes/' + id + '$'));
    expect((await staff.goto(business('zespol'))).status()).toBe(404);
    await open(staff, inbox);
    const answer = 'Zarezerwuję dla Państwa termin w pracowni.';
    await open(owner, inbox);
    await select(owner, 'Osoba przypisana', { label: 'Marta z pracowni' });
    await click(owner, 'Przydziel');
    await owner.getByText('Historia przydziałów', { exact: true }).click();
    await notice(owner, 'Przydzielono · Marta z pracowni');
    await owner.getByText('Szablony odpowiedzi firmy', { exact: true }).click();
    await fill(owner, 'Nazwa szablonu', 'Rezerwacja konsultacji');
    await fill(owner, 'Treść szablonu', answer);
    await click(owner, 'Zapisz szablon');
    await notice(owner, 'Zapisano szablony firmy.');
    await staff.reload();
    await select(staff, 'Szablon odpowiedzi', answer);
    await expect(staff.getByLabel('Treść odpowiedzi')).toHaveValue(answer);
    await click(staff, 'Odpowiedz jako firma');
    await expect(staff.getByText(answer, { exact: true })).toBeVisible();
    await open(owner, business('zespol'));
    await expect(owner.getByRole('heading', { name: 'Marta z pracowni' })).toBeVisible();
    await capture(owner, 'zespol');
    await click(owner, 'Cofnij dostęp');
    await fill(owner, 'Aktualne hasło', password);
    await click(owner, 'Potwierdź hasło');
    await open(owner, business('zespol'));
    await click(owner, 'Cofnij dostęp');
    await notice(owner, 'Dostęp cofnięty');
    expect((await staff.goto(inbox)).status()).toBe(404);
  });

  test('limit pakietu i wygaśnięcie z zachowaniem danych, widoki od 320 do 1920 px', async ({ browser, baseURL }) => {
    const admin = await newPage(browser, baseURL, 'admin');
    const owner = await newPage(browser, baseURL, 'owner');
    const guest = await newPage(browser, baseURL, null, 1920, 1080);
    await grant(admin, 'premium');
    await entry(owner, 'branch', 'Punkt konsultacji i odbioru', 'Dodatkowy punkt w Warszawie.', p => select(p, 'Lokalizacja', location));
    const branchForm = business('zawartosc/branch');
    await open(owner, branchForm);
    await fill(owner, 'Nazwa pozycji', 'Trzeci punkt poza limitem');
    await select(owner, 'Lokalizacja', location);
    const rejected = owner.waitForResponse(response => response.request().method() === 'POST' && response.url().endsWith(branchForm));
    await click(owner, 'Zapisz pozycję');
    expect((await rejected).status()).toBe(422);
    await open(guest, profileUrl, company);
    await expect(guest.locator('.company-hero')).toHaveClass(/company-extended/);
    await capture(guest, 'wizytowka-rozszerzona');
    for (const [width, height] of [[320, 740], [390, 844], [768, 1024]]) {
      await guest.setViewportSize({ width, height });
      await open(guest, profileUrl, company);
      await capture(guest, 'wizytowka-rozszerzona');
      if (width === 390) {
        await open(guest, 'firmy');
        await capture(guest, 'katalog');
      }
    }
    await run('docker', ['exec', '-u', 'www-data', web, 'php', '/var/www/html/ogloszenia/cron-5min.php']);
    await open(owner, business('statystyki'));
    await expect(owner.getByRole('link', { name: 'Pobierz CSV' })).toBeVisible();
    await capture(owner, 'statystyki');
    await php(String.raw`
      Illuminate\Support\Facades\DB::table('company_grants')->where('company_id',
          Illuminate\Support\Facades\DB::table('company_sites')->where('public_id',$argv[1])->value('id'))
          ->whereNull('revoked_at')->update(['starts_at'=>now()->subDays(2),'ends_at'=>now()->subDay()]);
    `, [id]);
    await open(guest, profileUrl, company);
    await expect(guest.locator('.company-hero')).not.toHaveClass(/company-extended/);
    await open(owner, branchForm);
    await expect(owner.getByRole('link', { name: 'Punkt konsultacji i odbioru' })).toBeVisible();
    await open(owner, business('statystyki'));
    await expect(owner.getByRole('link', { name: 'Pobierz CSV' })).toHaveCount(0);
  });
});
