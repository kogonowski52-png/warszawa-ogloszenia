import AxeBuilder from '@axe-core/playwright';
import { expect, test } from '@playwright/test';
import { execFile } from 'node:child_process';
import { mkdir, readFile } from 'node:fs/promises';
import { join } from 'node:path';
import { promisify } from 'node:util';
import { mailLink, signIn } from './session-fixtures.js';

const command = promisify(execFile);
const web = process.env.STAGE05_WEB_CONTAINER;
const output = process.env.STAGE09_OUTPUT_DIR ?? 'test-results-stage09';
const gallery = join(output, 'gallery');
const password = 'Izolowany-Projekt-Warszawa09!';
const customerEmail = 'zleceniodawca-etap09@example.test';
const first = 'Warszawska Pracownia Ogrodzeń';
const second = 'Panel i Brama';
const title = 'Montaż ogrodzenia panelowego na Mokotowie';
let ids, id, privatePhoto, publicUrl, selections, comparison, completed;
const sessions = new Map();

async function php(source, args = []) {
    const setup = 'require "/var/www/warszawa-private/vendor/autoload.php"; $app = require "/var/www/warszawa-private/bootstrap/app.php"; $app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap(); $db = Illuminate\\Support\\Facades\\DB::class; $str = Illuminate\\Support\\Str::class; $users = App\\Modules\\Users\\User::class;';
    const result = await command('docker', ['exec', '-u', 'www-data', web, 'php', '-r', setup + source, '--', ...args]);
    return result.stdout.trim();
}

async function fixtureSession(account) {
    return php(String.raw`
        $user=$users::query()->where('email',$argv[1])->firstOrFail();
        $session=$app->make('session')->driver();
        $session->setId($str::random(40));
        $session->start();
        Illuminate\Support\Facades\Auth::login($user);
        $session->put('identity.version',$user->auth_version);
        $session->save();
        $key=$app->make('encrypter');
        $prefix=Illuminate\Cookie\CookieValuePrefix::create($session->getName(),$key->getKey());
        echo $key->encrypt($prefix.$session->getId(),false);
    `, [account]);
}

async function open(browser, baseURL, account, width = 1440) {
    const buffer = await browser.newContext({ baseURL, viewport: { width, height: 920 }, ignoreHTTPSErrors: true, storageState: sessions.get(account) });
    const page = await buffer.newPage();
    page.setDefaultTimeout(12_000);
    if (account === 'admin') {
        const value = (await readFile(process.env.STAGE05_FIXTURE_SESSION_FILE, 'utf8')).trim();
        await buffer.addCookies([{ name: 'warszawa_uslugi_session', url: baseURL, value }]);
    } else if (account && !sessions.has(account)) {
        // Existing fixture accounts enter with separate cookies. The new customer's actual login is exercised in the registration scenario.
        const value = await fixtureSession(account);
        await buffer.addCookies([{ name: 'warszawa_uslugi_session', url: baseURL, value }]);
        await page.goto('konto');
        await expect(page).toHaveURL(/\/konto$/);
        sessions.set(account, await buffer.storageState());
    }
    return page;
}

async function capture(page, name) {
    await mkdir(gallery, { recursive: true });
    await page.evaluate(async () => {
        await document.fonts.ready;
        await Promise.all([...document.images].map(image => {
            image.loading = 'eager';
            return image.decode().catch(() => undefined);
        }));
    });
    await page.screenshot({ path: join(gallery, name + '.png'), fullPage: true, animations: 'disabled' });
}

async function action(page, name) {
    await page.getByRole('button', { name, exact: true }).click();
}

async function next(page, step) {
    await action(page, 'Zapisz i przejdź dalej');
    await expect(page).toHaveURL(new RegExp('/dodaj/[0-7A-Z0-9]{26}/' + step + '$'));
}

function offerPath(company, job = id) {
    return 'konto/biznes/' + company + '/zlecenia/' + job;
}

async function fillOffer(page, amount, provider, rich = true) {
    await page.getByLabel('Zakres prac').fill(provider === 'a'
        ? 'Wykonamy podmurówkę, montaż paneli i regulację furtki. Materiały z demontażu zostaną uprzątnięte.'
        : 'Dostarczymy ocynkowane panele oraz słupki, wykonamy montaż z kotwami i wystawimy gwarancję.');
    if (!rich) {
        await page.getByLabel('Cena (zł)', { exact: true }).fill(String(amount));
        return;
    }
    await page.getByLabel('Materiały', { exact: true }).fill(provider === 'a' ? 'Panele 153 cm, stal ocynkowana' : 'Panele 153 cm z powłoką proszkową');
    await page.getByLabel('Czas realizacji').fill(provider === 'a' ? '3 dni robocze' : '5 dni roboczych');
    await page.getByLabel('Gwarancja').fill(provider === 'a' ? '24 miesiące na montaż' : '36 miesięcy na montaż');
    await page.getByText('Kosztorys szczegółowy', { exact: true }).click();
    for (const [index, name, group, unit, quantity, price] of [
        [0, 'Montaż paneli i furtki', 'labor', 'mb', '40', '60'],
        [1, 'Panele, słupki i podmurówka', 'materials', 'kpl.', '1', String(amount - 2600)],
        [2, 'Dostawa na miejsce', 'transport', 'kurs', '1', '200'],
    ]) {
        const row = page.locator('[data-estimate-row]').nth(index);
        await row.getByLabel('Nazwa').fill(name);
        await row.getByLabel('Rodzaj').selectOption(group);
        await row.getByLabel('Jednostka').fill(unit);
        await row.getByLabel('Ilość').fill(quantity);
        await row.getByLabel('Cena jednostkowa (zł)').fill(price);
        await row.getByLabel('Podatek VAT').selectOption('23');
    }
}

async function browserCheck(page) {
    const report = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa']).analyze();
    expect(report.violations.map(item => [item.id, item.nodes.map(node => node.target)])).toEqual([]);
    expect(await page.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1)).toBe(true);
}

const fixtureCompany = String.raw`
    $group = $db::table('categories')->where('slug','budowa-i-wykonczenie')->value('id');
    $category = $db::table('categories')->where('slug','montaz-ogrodzen')->value('id');
    $place = $db::table('locations')->where('slug','mokotow')->first();
    $ids = ['category'=>$category,'group'=>$group,'place'=>$place->id];
    foreach (['a'=>[$argv[1],'8800008901'],'b'=>[$argv[2],'8800008902']] as $key=>[$name,$nip]) {
        $owner=$users::forceCreate(['name'=>$name,'email'=>"$key-zlecenia@example.test",'password'=>$argv[3],'email_verified_at'=>now()]);
        $site=$db::table('company_sites')->insertGetId(['public_id'=>$public=(string)$str::ulid(),'owner_id'=>$owner->id,'nip'=>$nip,'registry'=>'{}','slug'=>$str::slug($name),'name'=>$name,'state'=>'published','draft_data'=>'{}','public_data'=>'{}','category_id'=>$category,'location_id'=>$place->id,'lat'=>$place->reference_latitude,'lng'=>$place->reference_longitude,'verified_until'=>now()->addDay(),'published_at'=>now(),'created_at'=>now(),'updated_at'=>now(),'search_text'=>'ogrodzenia bramy']);
        $db::table('company_topics')->insert(['company_id'=>$site,'category_id'=>$category]);
        $db::table('company_areas')->insert(['company_id'=>$site,'location_id'=>$place->id]);
        $db::table('company_entries')->insert(['public_id'=>(string)$str::ulid(),'company_id'=>$site,'kind'=>'project','title'=>'Ogrodzenie w ogrodzie na Sadybie','public_data'=>'{"title":"Ogrodzenie w ogrodzie na Sadybie"}','draft_data'=>'{}','created_at'=>now(),'updated_at'=>now()]);
        $ids[$key]=$public;
    }
    echo json_encode($ids, JSON_THROW_ON_ERROR);
`;

async function addGalleryRequests() {
    const images = ['kuchnia.webp', 'elektryk.webp', 'poradnik-przeprowadzka.webp'];
    for (const photo of images) {
        const destination = '/tmp/stage09-' + photo;
        await command('docker', ['cp', 'prototypes/concept-d/cards/' + photo, web + ':' + destination]);
        await command('docker', ['exec', web, 'chmod', '644', destination]);
    }
    await php(String.raw`
        $owner=$db::table('users')->where('email',$argv[1])->value('id');
        $market=App\Modules\ServiceRequests\RequestData::class;
        $imageEncoder=app(App\Modules\Security\SafeImageEncoder::class);
        foreach ([
            ['Odświeżenie kuchni i montaż blatu','uslugi-remontowe','wola','kuchnia.webp','flexible',650000],
            ['Przegląd instalacji przed remontem','elektrycy','praga-poludnie','elektryk.webp','urgent',45000],
            ['Przeprowadzka mieszkania w sobotę','przeprowadzki','ursynow','poradnik-przeprowadzka.webp','agreed',175000]
        ] as [$title,$slug,$placeSlug,$photo,$schedule,$budget]) {
            $category=$db::table('categories')->where('slug',$slug)->value('id');
            $place=$db::table('locations')->where('slug',$placeSlug)->first();
            if (!$category || !$place) continue;
            $payload=['title'=>$title,'description'=>'Proszę o określenie dostępnego terminu i szczegółowej wyceny. Zakres prac do potwierdzenia w wiadomości.','category_id'=>$category,'location_id'=>$place->id,'schedule'=>$schedule,'remote_work'=>false,'budget'=>['mode'=>'estimate','low'=>$budget,'high'=>$budget]];
            $image=$imageEncoder->encode('/tmp/stage09-'.$photo,'image/webp',storage_path('app/private/request-images'),[240,1280],5000,10000000,82);
            $now=now();
            $cover=(string)$str::ulid();
            $job=$db::table('service_requests')->insertGetId(['public_id'=>(string)$str::ulid(),'creation_key'=>(string)$str::uuid(),'owner_id'=>$owner,'state'=>'active','published_version'=>1,'draft_data'=>'{}','public_data'=>$market::json($payload),'title'=>$title,'slug'=>$str::slug($title),'category_id'=>$category,'location_id'=>$place->id,'lat'=>$place->reference_latitude,'lng'=>$place->reference_longitude,'search_text'=>App\Modules\Search\SearchText::fold($title),'budget_public_low'=>$budget,'budget_public_high'=>$budget,'schedule'=>$schedule,'public_cover'=>$cover,'published_at'=>$now->copy()->subMinutes(5),'closes_at'=>$now->copy()->addDays(12),'created_at'=>$now,'updated_at'=>$now]);
            $db::table('request_images')->insert($image+['request_id'=>$job,'public_id'=>$cover,'upload_key'=>(string)$str::uuid(),'private'=>false,'position'=>1,'public_position'=>1,'cover'=>true,'created_at'=>$now]);
        }
    `, [customerEmail]);
}

test.describe.serial('Giełda i oferty w rzeczywistym Apache @jobs', () => {
    test('gość tworzy szkic, rejestruje konto, dodaje zdjęcia i przechodzi moderację', async ({ browser, baseURL, request }) => {
        test.setTimeout(120_000);
        ids = JSON.parse(await php(fixtureCompany, [first, second, password]));
        const page = await open(browser, baseURL);
        const admin = await open(browser, baseURL, 'admin');
        await page.goto('zlecenia/');
        await page.getByRole('main').getByRole('link', { name: 'Dodaj zlecenie', exact: true }).click();
        await action(page, 'Rozpocznij szkic i zarejestruj się później');
        id = page.url().split('/').at(-2);
        await capture(page, '04-kreator-1440');
        await page.locator('[name=service_group][value="' + ids.group + '"]').check();
        await next(page, 2);
        await page.getByLabel('Kategoria lub specjalizacja').selectOption(String(ids.category));
        await next(page, 3);
        await page.getByLabel('Rodzaj ogrodzenia').selectOption('Panelowe');
        await page.getByLabel('Długość ogrodzenia (m)').fill('40');
        await page.getByLabel('Wysokość ogrodzenia (cm)').fill('153');
        await page.getByLabel('Podmurówka').selectOption('1');
        await page.getByLabel('Liczba furtek').fill('1');
        await expect(page.locator('[data-save-status]')).toHaveText('Szkic zapisany');
        await capture(page, '05-formularz-ogrodzenia-1440');
        await next(page, 4);
        await page.getByLabel('Tytuł zlecenia').fill(title);
        await page.getByLabel('Opis zlecenia').fill('Zlecę montaż ogrodzenia panelowego na przygotowanej działce. Prace obejmują podmurówkę, osadzenie słupków i montaż furtki. Proszę o osobną cenę robocizny i materiałów.');
        await next(page, 5);
        for (const [level, photo] of [['0','poradnik-remont.webp'],['1','kuchnia.webp']]) {
            await page.locator('input[type=file]').setInputFiles('prototypes/concept-d/cards/' + photo);
            await page.getByLabel('Widoczność zdjęć').selectOption(level);
            await page.getByRole('checkbox', { name: /Mam prawo/ }).check();
            const navigation = page.waitForEvent('load');
            await action(page, 'Dodaj zdjęcia');
            await navigation;
        }
        privatePhoto = await php(String.raw`echo $db::table('request_images')->where('private',true)->value('public_id');`);
        await page.getByRole('link', { name: 'Dalej', exact: true }).click();
        await page.getByLabel('Dzielnica lub miejscowość').selectOption(String(ids.place));
        await page.getByLabel('Okolica (pole publiczne)').fill('okolice Parku Arkadia');
        await page.getByLabel('Dokładny adres prac (pole prywatne)').fill('Prywatny adres działki 71');
        await next(page, 7);
        await page.getByLabel('Rodzaj budżetu').selectOption('range');
        await page.getByLabel('Kwota lub dolna granica (zł)').fill('8000');
        await page.getByLabel('Górna granica (zł)').fill('12000');
        await page.getByRole('checkbox', { name: /Pokaż budżet/ }).check();
        await next(page, 8);
        await page.getByLabel('Preferowany termin').selectOption('flexible');
        await page.getByLabel('Przewidywany czas prac').fill('Do pięciu dni roboczych');
        await next(page, 9);
        await page.getByLabel('Telefon (pole prywatne)').fill('691555435');
        await page.getByLabel('E-mail (pole prywatne)').fill('kontakt-prywatny-zlecenia@example.test');
        await next(page, 10);
        await page.getByRole('link', { name: 'Utwórz konto' }).click();
        await page.locator('input[name=name]').fill('Aleksandra z Mokotowa');
        await page.locator('input[name=email]').fill(customerEmail);
        await page.locator('input[name=password]').fill(password);
        await page.locator('input[name=password_confirmation]').fill(password);
        await page.locator('input[name=terms]').check();
        await page.locator('input[name=privacy]').check();
        await action(page, 'Utwórz konto');
        const activation = await mailLink(request, customerEmail, 'Potwierdź adres e-mail');
        await page.goto(activation);
        await page.locator('main form button[type=submit]').click();
        await page.goto('logowanie');
        await signIn(page, customerEmail, password);
        await expect(page).toHaveURL(/\/dodaj\/[0-7A-Z0-9]{26}\/10$/);
        await action(page, 'Wyślij do moderacji');
        await expect(page.getByText('W moderacji', { exact: true })).toBeVisible();
        sessions.set(customerEmail, await page.context().storageState());
        await admin.goto('admin/zlecenia/' + id);
        await admin.getByLabel('Uzasadnienie').fill('Poprawnie opisany zakres i bezpieczna publikacja.');
        await capture(admin, '15-moderacja-1440');
        await action(admin, 'Zapisz decyzję');
        publicUrl = 'zlecenia/montaz-ogrodzenia-panelowego-na-mokotowie-' + id;
        await addGalleryRequests();
        const guest = await open(browser, baseURL, null, 1920);
        await guest.goto('zlecenia/');
        await expect(guest.getByRole('heading', { name: title })).toBeVisible();
        await capture(guest, '01-gielda-1920');
        await guest.goto('zlecenia/?q=ogrodzenia&view=list&photos=1');
        await expect(guest.getByRole('heading', { name: title })).toBeVisible();
        await capture(guest, '02-lista-1920');
        await guest.goto(publicUrl);
        await expect(guest.getByRole('heading', { name: title, level: 1 })).toBeVisible();
        await expect(guest.getByText('691555435')).toHaveCount(0);
        await expect(guest.getByText('Prywatny adres działki 71')).toHaveCount(0);
        await capture(guest, '03-szczegoly-1920');
        await browserCheck(guest);
    });

    test('dwie firmy otrzymują dopasowania i składają wyceny, klient wybiera konkretną ofertę', async ({ browser, baseURL }) => {
        test.setTimeout(100_000);
        await command('docker', ['exec', '-u', 'www-data', web, 'php', '/var/www/html/ogloszenia/cron-5min.php']);
        const a = await open(browser, baseURL, 'a-zlecenia@example.test');
        const b = await open(browser, baseURL, 'b-zlecenia@example.test');
        const buyer = await open(browser, baseURL, customerEmail);
        await a.goto('konto/biznes/' + ids.a + '/zlecenia');
        await expect(a.getByRole('heading', { name: title })).toBeVisible();
        await capture(a, '06-dopasowania-1440');
        await a.getByRole('link', { name: 'Zobacz zlecenie' }).first().click();
        await fillOffer(a, 9450, 'a');
        await capture(a, '07-oferta-wykonawcy-1440');
        await action(a, 'Złóż ofertę');
        await expect(a.getByText('Oferta przekazana klientowi.')).toBeVisible();
        await b.goto(offerPath(ids.b));
        await fillOffer(b, 10350, 'b');
        await action(b, 'Złóż ofertę');
        await expect(b.getByText('Oferta przekazana klientowi.')).toBeVisible();
        await buyer.goto('konto/zlecenia/' + id);
        await capture(buyer, '12-panel-klienta-1440');
        await buyer.getByRole('link', { name: 'Porównaj wykonawców' }).click();
        comparison = buyer.url();
        await expect(buyer.getByRole('heading', { name: first })).toBeVisible();
        await expect(buyer.getByRole('heading', { name: second })).toBeVisible();
        await capture(buyer, '09-porownanie-1440');
        const card = buyer.locator('article').filter({ has: buyer.getByRole('heading', { name: first }) });
        const estimate = await card.getByRole('link', { name: 'Otwórz kosztorys' }).getAttribute('href');
        selections = [];
        for (const link of await buyer.getByRole('link', { name: 'Szczegóły oferty' }).all()) selections.push(await link.getAttribute('href'));
        const chosen = await card.getByRole('link', { name: 'Szczegóły oferty' }).getAttribute('href');
        await buyer.goto(estimate);
        await expect(buyer.getByRole('heading', { name: 'Kosztorys', level: 1 })).toBeVisible();
        await capture(buyer, '08-kosztorys-1440');
        await buyer.goto(chosen);
        await action(buyer, 'Otwórz rozmowę');
        await buyer.locator('textarea[name=body]').fill('Czy w kosztorysie uwzględniono montaż furtki przy wejściu od ogrodu?');
        await action(buyer, 'Wyślij');
        await expect(buyer.getByText('Czy w kosztorysie uwzględniono montaż furtki przy wejściu od ogrodu?')).toBeVisible();
        await a.goto(offerPath(ids.a));
        await action(a, 'Otwórz negocjacje');
        await expect(a.getByText('Czy w kosztorysie uwzględniono montaż furtki przy wejściu od ogrodu?')).toBeVisible();
        await a.getByLabel('Treść odpowiedzi').fill('Tak, w cenie zawarliśmy również montaż i regulację furtki.');
        await action(a, 'Odpowiedz jako firma');
        await expect(a.getByText('Tak, w cenie zawarliśmy również montaż i regulację furtki.')).toBeVisible();
        await capture(a, '10-negocjacje-1440');
        await buyer.goto(chosen);
        await buyer.getByRole('link', { name: 'Wybierz wykonawcę' }).click();
        await capture(buyer, '11-wybor-wykonawcy-1440');
        await buyer.getByRole('checkbox', { name: 'Potwierdzam wybór tej wersji oferty' }).check();
        await action(buyer, 'Potwierdź wybór');
        await expect(buyer.getByRole('heading', { name: 'Wybrany wykonawca' })).toBeVisible();
    });

    test('wykonawca zgłasza wykonanie, klient potwierdza i ocenia', async ({ browser, baseURL }) => {
        const a = await open(browser, baseURL, 'a-zlecenia@example.test');
        const buyer = await open(browser, baseURL, customerEmail);
        await a.goto(offerPath(ids.a));
        await action(a, 'Potwierdź przyjęcie zlecenia');
        await action(a, 'Zgłoś wykonanie prac');
        await buyer.goto('konto/zlecenia/' + id);
        await action(buyer, 'Potwierdź zakończenie prac');
        await expect(buyer.getByText('Realizacja potwierdzona', { exact: true })).toBeVisible();
        await buyer.getByRole('link', { name: 'Wystaw opinię po realizacji' }).click();
        await buyer.locator('input[name=rating][value="5"]').check();
        await buyer.locator('textarea[name=body]').fill('Firma zrealizowała montaż paneli i furtki w uzgodnionym zakresie. Prace przebiegły terminowo.');
        await buyer.locator('input[name=experience]').check();
        await action(buyer, 'Zapisz opinię');
        expect(await php(String.raw`echo $db::table('company_reviews')->where('body','like','Firma zrealizowała montaż%')->value('basis');`)).toBe('confirmed_service');
        completed = true;
    });

    test('delegowany pracownik może złożyć ofertę, pozostały i cofnięty pracownik otrzymują odmowę', async ({ browser, baseURL }) => {
        const source = String.raw`
            $site=$db::table('company_sites')->where('public_id',$argv[1])->first();
            $db::table('company_grants')->insert(['company_id'=>$site->id,'tier'=>'pro','actor_id'=>$site->owner_id,'reason'=>'Organizacja zespołu E2E','starts_at'=>now(),'ends_at'=>now()->addWeek()]);
            foreach (['delegowany'=>['listings','job_offers'],'niedelegowany'=>['listings']] as $role=>$caps) {
                $person=$users::forceCreate(['name'=>$role,'email'=>"$role-zlecenia@example.test",'password'=>$argv[2],'email_verified_at'=>now()]);
                $db::table('company_members')->insert(['company_id'=>$site->id,'user_id'=>$person->id,'role'=>'employee','capabilities'=>json_encode($caps),'joined_at'=>now()]);
            }
            $prototype=$db::table('service_requests')->where('public_id',$argv[3])->first();
            for ($i=1;$i<=2;$i++) {
                $clone=(array)$prototype;
                unset($clone['id'],$clone['guest_pending_at']);
                $job=$db::table('service_requests')->insertGetId(array_replace($clone,['public_id'=>$uid=(string)$str::ulid(),'creation_key'=>(string)$str::uuid(),'title'=>"Prace dodatkowe przy ogrodzeniu, część $i",'state'=>'active','active_award_id'=>null,'offer_count'=>0,'first_offer_at'=>null,'public_cover'=>null]));
                $db::table('request_private_details')->insert(['request_id'=>$job,'cipher'=>Illuminate\Support\Facades\Crypt::encryptString('{"phone":"691555435"}'),'changed_at'=>now()]);
                $result[]=$uid;
            }
            echo json_encode($result);
        `;
        ids.extra = JSON.parse(await php(source, [ids.a, password, id]));
        const delegated = await open(browser, baseURL, 'delegowany-zlecenia@example.test');
        const outsider = await open(browser, baseURL, 'niedelegowany-zlecenia@example.test');
        await delegated.goto(offerPath(ids.a, ids.extra[0]));
        await fillOffer(delegated, 800, 'a', false);
        await action(delegated, 'Złóż ofertę');
        await expect(delegated.getByText('Oferta przekazana klientowi.')).toBeVisible();
        expect((await outsider.goto(offerPath(ids.a, ids.extra[1]))).status()).toBe(404);
        await php(String.raw`$db::table('company_members')->where('user_id',$db::table('users')->where('email','delegowany-zlecenia@example.test')->value('id'))->update(['revoked_at'=>now()]);`);
        expect((await delegated.goto(offerPath(ids.a, ids.extra[0]))).status()).toBe(404);
    });

    test('ostatni kredyt jest rozliczony tylko przy jednym z dwóch równoczesnych żądań', async ({ browser, baseURL }) => {
        const a = await open(browser, baseURL, 'a-zlecenia@example.test');
        const buyer = await open(browser, baseURL, customerEmail);
        const admin = await open(browser, baseURL, 'admin');
        await a.goto(offerPath(ids.a, ids.extra[1]));
        await fillOffer(a, 1100, 'a', false);
        await action(a, 'Złóż ofertę');
        await expect(a.getByText('Oferta przekazana klientowi.')).toBeVisible();
        for (const job of ids.extra) {
            await buyer.goto('konto/zlecenia/' + job);
            await buyer.getByText('Udostępnij kontakt', { exact: true }).click();
            await buyer.getByRole('checkbox', { name: 'Telefon', exact: true }).check();
            await action(buyer, 'Zapisz zakres udostępnienia');
        }
        await php(String.raw`$db::table('request_market_settings')->where('id',1)->update(['options'=>$db::raw("JSON_SET(options,'$.contact_mode','credits')")]); Illuminate\Support\Facades\Cache::forget('jobs.settings');`);
        await admin.goto('admin/zlecenia/kredyty?company=' + ids.a);
        await admin.getByLabel('Powód przydziału').fill('Kontrolowany przydział w próbie równoległego dostępu.');
        await action(admin, 'Przyznaj uprawnienia');
        await expect(admin.getByText('Przydział kredytów zapisany.')).toBeVisible();
        await capture(admin, '16-zarzadzanie-kredytami-1440');
        await a.goto(offerPath(ids.a, ids.extra[0]) + '/kontakt');
        const token = await a.locator('main form input[name=_token]').first().inputValue();
        const paths = ids.extra.map(job => new URL(offerPath(ids.a, job) + '/kontakt', baseURL).href);
        const outcomes = await Promise.all(paths.map(path => a.request.post(path, { headers: { Accept: 'application/json' },
            form: { _token: token, confirmed: 1 }, maxRedirects: 0 })));
        expect(outcomes.map(response => response.status()).sort()).toEqual([302, 422]);
        const result = await php(String.raw`$company=$db::table('company_sites')->where('public_id',$argv[1])->value('id'); echo $db::table('lead_grants')->where('company_id',$company)->value('available').':'.$db::table('lead_access')->where(['company_id'=>$company,'kind'=>'contact','state'=>'consumed'])->count();`, [ids.a]);
        expect(result).toBe('0:1');
    });

    test('konkurencja nie ma dostępu do kontaktu, cudzej oferty ani prywatnego zdjęcia', async ({ browser, baseURL }) => {
        const competitor = await open(browser, baseURL, 'b-zlecenia@example.test');
        expect(completed).toBe(true);
        for (const url of [...selections, offerPath(ids.b) + '/kontakt', offerPath(ids.b) + '/kontakt/' + privatePhoto + '/240',
            'zlecenia/' + id + '/zdjecie/' + privatePhoto + '/240', 'konto/zlecenia/' + id + '/zdjecie/' + privatePhoto + '/240']) {
            const response = await competitor.goto(url);
            expect(response.status()).toBe(404);
            expect(await response.text()).not.toContain('691555435');
        }
        const saved = await open(browser, baseURL, customerEmail, 390);
        await saved.goto(comparison);
        await capture(saved, '17-porownanie-mobile-390');
        await browserCheck(saved);
        const guest = await open(browser, baseURL, null, 390);
        await guest.goto('zlecenia/');
        await capture(guest, '18-gielda-mobile-390');
        await guest.goto(publicUrl);
        await capture(guest, '19-szczegoly-mobile-390');
        for (const width of [320, 390, 768, 1024, 1920]) {
            await guest.setViewportSize({ width, height: 900 });
            await guest.goto('zlecenia/?view=grid');
            await browserCheck(guest);
        }
        const owner = await open(browser, baseURL, 'a-zlecenia@example.test');
        await owner.goto('konto/biznes/' + ids.a + '/zlecenia?tab=offers');
        await capture(owner, '13-panel-biznesowy-1440');
        const admin = await open(browser, baseURL, 'admin');
        await admin.goto('admin/zlecenia/statystyki');
        await capture(admin, '14-statystyki-1440');
    });

    test('awaria SMTP oraz przerwa pomiędzy kolejką i wykonawcą zachowują alert i kredyt', async ({ request }) => {
        test.setTimeout(60_000);
        const script = '/var/www/html/ogloszenia/cron-5min.php';
        await php(String.raw`
            $r=$db::table('service_requests')->where('public_id',$argv[1])->first();
            $p=$db::table('company_sites')->where('public_id',$argv[2])->first();
            App\Modules\ServiceRequests\RequestWorkflow::queueMatches($r->id,$r->published_version);
            $db::table('notification_preferences')->updateOrInsert(['user_id'=>$p->owner_id,'topic'=>'jobs'],['in_app'=>true,'email'=>'instant']);
            app(App\Modules\Notifications\Notify::class)->record($p->owner_id,App\Modules\Notifications\NotificationType::RequestCompany,'stage09-smtp-outage',$p->public_id);
            app(App\Modules\Notifications\NotificationMailWork::class)->tick(hrtime(true)+2000000000);
        `, [ids.extra[0], ids.a]);
        const delivery = () => php(String.raw`
            $event=$db::table('notifications')->where('event_key','stage09-smtp-outage')->first();
            $x=$db::table('notification_deliveries')->where('id',$event->delivery_id)->first();
            echo "$x->state:$x->attempts";
        `);
        expect(await delivery()).toBe('queued:0');
        const mail = process.env.STAGE09_MAIL_CONTAINER;
        expect(mail).toBeTruthy();
        await command('docker', ['stop', mail]);
        try {
            await command('docker', ['exec', '-u', 'www-data', web, 'php', script]);
            expect(await delivery()).toBe('queued:1');
        } finally {
            await command('docker', ['start', mail]);
        }
        const mailbox = process.env.STAGE05_MAIL_URL + '/api/v1/search';
        await expect.poll(async () => {
            try {
                return (await request.get(mailbox, { params: { query: 'to:a-zlecenia@example.test' }, timeout: 2000 })).ok();
            } catch (error) {
                if (!/ECONN(?:RESET|REFUSED)|socket hang up|timed out|Timeout/i.test(error.message)) throw error;
                return false;
            }
        }, { timeout: 15_000 }).toBe(true);
        await php(String.raw`$db::table('jobs')->where('queue','default')->whereNull('reserved_at')->update(['available_at'=>now()->timestamp]);`);
        await command('docker', ['exec', '-u', 'www-data', web, 'php', script]);
        await command('docker', ['exec', '-u', 'www-data', web, 'php', script]);
        const result = await php(String.raw`
            $j=$db::table('service_requests')->where('public_id',$argv[1])->first();
            echo $j->state.':'.$db::table('notifications')->where('event_key','stage09-smtp-outage')->count().':'.$db::table('lead_grants')->where('kind','contact')->count().':'.$db::table('request_match_work')->where('request_id',$j->id)->count();
        `, [ids.extra[0]]);
        expect(result).toBe('active:1:1:0');
        expect(await delivery()).toBe('sent:2');
        await expect.poll(async () => {
            const received = await request.get(mailbox, { params: { query: 'to:a-zlecenia@example.test' } });
            const { messages } = await received.json();
            return (messages ?? []).filter(message => message.Subject === 'Zmiana dotycząca oferty wykonawcy · Warszawa Usługi').length;
        }).toBe(1);
    });
});
