import AxeBuilder from '@axe-core/playwright';
import { expect, test } from '@playwright/test';
import { execFile } from 'node:child_process';
import { mkdir, readFile } from 'node:fs/promises';
import { join } from 'node:path';
import { promisify } from 'node:util';
import { randomUUID } from 'node:crypto';
import { signIn } from './session-fixtures.js';

const run = promisify(execFile);
const folder = process.env.STAGE05_SCREENSHOTS_DIR ?? 'test-results-stage07/screenshots';
const web = process.env.STAGE05_WEB_CONTAINER;
const password = 'haslo-izolowanej-proby-etap07';
const buyer = 'kupujacy-07@example.test';
const seller = 'sprzedajacy-07@example.test';
const outsider = 'pozostaly-07@example.test';
const browserDesktop = { width: 1440, height: 1000 };

async function capture(page, name) {
  const width = page.viewportSize().width;
  await page.evaluate(() => document.fonts.ready);
  expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(width);
  const audit = await new AxeBuilder({ page }).withTags(['wcag2a','wcag2aa','wcag21a','wcag21aa','wcag22aa']).analyze();
  expect(audit.violations.map(({ id,nodes }) => ({ id, targets:nodes.map(node => node.target) }))).toEqual([]);
  await mkdir(folder,{ recursive:true });
  await page.evaluate(() => window.scrollTo(0,0));
  await page.screenshot({path:join(folder,'komunikacja-'+name+'-'+width+'.png'),animations:'disabled',fullPage:name==='ustawienia'});
}
const bootstrap = String.raw`$private="/var/www/warszawa-private"; require "$private/vendor/autoload.php";
$app=require "$private/bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();`;
async function php(source, args = []) {
  const result = await run('docker',['exec','-u','www-data',web,'php','-r',bootstrap+source,'--',...args]);
  return result.stdout.trim();
}
async function account(browser, baseURL) {
  const context = await browser.newContext({baseURL, viewport:browserDesktop, ignoreHTTPSErrors:true});
  return [context, await context.newPage()];
}
async function enter(page, email) {
  await page.goto('logowanie');
  await signIn(page,email,password);
  await expect(page.getByRole('heading',{name:'Moje konto',level:1})).toBeVisible();
}
const worker = (mode = []) => run('docker',['exec',...mode,'-u','www-data',web,'php',
  '-d','disable_functions=pcntl_alarm,pcntl_signal,pcntl_async_signals','/var/www/html/ogloszenia/cron-5min.php']);

test('dwie skrzynki, zdjęcia, odczyt, ponowienie, SMTP i moderacja @communications', async ({ browser, baseURL, request }) => {
  test.setTimeout(150000);
  const offer = await php(String.raw`
    foreach ([$argv[1]=>"Aleksandra Nowak",$argv[2]=>"Pracownia Światła",$argv[3]=>"Inne konto"] as $email=>$name) {
        $people[$email]=App\Modules\Users\User::forceCreate(["name"=>$name,"email"=>$email,"password"=>$argv[4],
            "account_type"=>$email===$argv[2] ? "company" : "private","email_verified_at"=>now()]);
    }
    $item=App\Modules\Listings\Listing::forceCreate(["public_id"=>(string) Illuminate\Support\Str::ulid(),
        "owner_id"=>$people[$argv[2]]->id,"title"=>"Renowacja oświetlenia na Mokotowie","slug"=>"renowacja-oswietlenia",
        "status"=>"published","kind"=>"service","description"=>"Pracownia naprawia lampy i kinkiety z odbiorem na Mokotowie.",
        "category_id"=>Illuminate\Support\Facades\DB::table("categories")->where("slug","uslugi")->value("id"),
        "location_id"=>Illuminate\Support\Facades\DB::table("locations")->where("slug","mokotow")->value("id"),
        "cover_filename"=>"elektryk_test.webp","price_grosze"=>19000,"published_at"=>now()->subDay(),"expires_at"=>now()->addWeek()]);
    echo $item->url();
  `,[buyer,seller,outsider,password]);
  const [buyerContext,a] = await account(browser,baseURL);
  const [sellerContext,b] = await account(browser,baseURL);
  const [otherContext,c] = await account(browser,baseURL);
  const [adminContext,moderator] = await account(browser,baseURL);
  try {
    await enter(b,seller);
    await enter(c,outsider);
    await b.goto('konto/powiadomienia/ustawienia');
    await b.getByLabel('E-mail · Wiadomości prywatne',{exact:true}).selectOption('instant');
    await b.getByRole('button',{name:'Zapisz ustawienia'}).click();
    await expect(b.getByText('Ustawienia powiadomień zostały zapisane.')).toBeVisible();
    await capture(b,'ustawienia');

    await a.goto(offer);
    await a.getByRole('link',{name:'Napisz wiadomość'}).click();
    await expect(a).toHaveURL(/\/ogloszenia\/logowanie$/);
    await signIn(a,buyer,password);
    await a.getByRole('button',{name:'Rozpocznij rozmowę'}).click();
    await expect(a.getByRole('heading',{name:'Pracownia Światła'})).toBeVisible();
    const thread = a.url();
    await expect(a.getByRole('complementary',{name:'Kontekst ogłoszenia'})).toContainText('Renowacja oświetlenia na Mokotowie');
    await capture(a,'kontekst');

    let allowUpload;
    const uploadHold = new Promise(resolve => { allowUpload = resolve; });
    await a.route('**/zalacznik', async route => { await uploadHold; await route.continue(); },{times:1});
    await a.getByLabel('Dodaj zdjęcia').setInputFiles('prototypes/concept-d/cards/elektryk.webp');
    try {
      await expect(a.getByRole('progressbar',{name:'Postęp przesyłania zdjęcia'})).toBeVisible();
      await capture(a,'przesylanie');
    } finally { allowUpload(); }
    await expect(a.getByAltText('Zdjęcie do wysłania')).toBeVisible();
    const text = 'Czy można przywieźć tę lampę w piątek?';
    await a.getByLabel('Treść wiadomości').fill(text);
    await a.route('**/wyslij',async route => {
      const committed = await route.fetch();
      expect(committed.status()).toBe(200);
      await route.abort('failed');
    },{times:1});
    await a.getByRole('button',{name:'Wyślij',exact:true}).click();
    await expect(a.getByRole('button',{name:'Ponów wysłanie'})).toBeVisible();
    await a.getByRole('button',{name:'Ponów wysłanie'}).click();
    const sent = a.locator('.message-bubble').filter({ hasText:text });
    await expect(sent).toHaveCount(1);
    await expect(sent.getByText('Wysłano',{exact:true})).toBeVisible();
    const image = await sent.getByRole('link',{name:'Powiększ zdjęcie'}).getAttribute('href');
    expect((await c.request.get(thread)).status()).toBe(404);
    expect((await c.request.get(thread+'/nowe?after=0')).status()).toBe(404);
    expect((await c.request.get(image)).status()).toBe(404);
    const rejected = await a.request.post(thread+'/wyslij',{ data:{ key:'00000000-0000-4000-8000-000000000001',body:'Żądanie bez tokenu' },maxRedirects:0 });
    expect(rejected.status()).toBe(419);

    await b.goto('konto/powiadomienia');
    await expect(b.getByRole('heading',{name:'Nowa wiadomość',exact:true})).toBeVisible();
    await capture(b,'powiadomienia');
    await php(String.raw`
      Illuminate\Support\Facades\DB::table("notifications")->where("type","message")
        ->where("user_id",Illuminate\Support\Facades\DB::table("users")->where("email",$argv[1])->value("id"))
        ->update(["mail_due_at"=>now()->subMinute()]);`,[seller]);
    await expect.poll(async () => {
      await worker(['-e','MAIL_PORT=1']);
      return Number(await php(String.raw`
        echo Illuminate\Support\Facades\DB::table("notification_deliveries")->where("user_id",
          Illuminate\Support\Facades\DB::table("users")->where("email",$argv[1])->value("id"))
          ->where("state","queued")->max("attempts");`,[seller]));
    },{timeout:18000}).toBe(1);
    await php(String.raw`
      Illuminate\Support\Facades\DB::table("jobs")->where("queue","default")->where("available_at",">",now()->timestamp)
        ->update(["available_at"=>now()->timestamp]);`);
    const mailbox = process.env.STAGE05_MAIL_URL;
    const emails = async () => {
      const response = await request.get(mailbox+'/api/v1/search',{params:{query:'to:'+seller}});
      return ((await response.json()).messages ?? []).filter(message => message.Subject.startsWith('Nowa wiadomość'));
    };
    await expect.poll(async () => { await worker(); return (await emails()).length; },{timeout:22000}).toBe(1);
    await worker();
    const delivered = await emails();
    expect(delivered).toHaveLength(1);
    const envelope = await request.get(mailbox+'/api/v1/message/'+delivered[0].ID);
    const mail = await envelope.json();
    expect(mail.Text).toContain('/ogloszenia/konto/wiadomosci/');
    expect(mail.Text).not.toContain(text);
    expect(mail.HTML).toContain('Warszawa Usługi');

    await b.getByRole('article').filter({hasText:'Nowa wiadomość'}).getByRole('button',{name:'Otwórz'}).click();
    await expect(b.locator('.message-bubble').getByText(text,{exact:true})).toBeVisible();
    expect((await b.request.get(image)).status()).toBe(200);
    await expect(sent.getByText('Przeczytano',{exact:true})).toBeVisible({timeout:15000});
    const answer = 'Tak, pracownia jest otwarta w piątek do 17.';
    await b.getByRole('button',{name:'Odpowiedz',exact:true}).click();
    await b.getByLabel('Treść wiadomości').fill(answer);
    await b.getByRole('button',{name:'Wyślij',exact:true}).click();
    await expect(a.locator('.message-text').filter({hasText:answer})).toBeVisible({timeout:15000});
    await a.getByLabel('Treść wiadomości').focus();
    await expect(a.getByLabel('Treść wiadomości')).toBeFocused();
    await expect(a.getByRole('button',{name:'Wyślij',exact:true})).toBeInViewport();
    await capture(a,'rozmowa');
    await b.setViewportSize({width:768,height:1024});
    await capture(b,'rozmowa-tablet');
    await b.setViewportSize({width:390,height:844});
    await capture(b,'rozmowa-mobilna');
    await b.setViewportSize({width:320,height:740});
    await expect(b.getByRole('button',{name:'Wyślij',exact:true})).toBeInViewport();
    const mobileOptions = b.locator('summary').filter({hasText:'Opcje rozmowy'});
    await mobileOptions.focus();
    await b.keyboard.press('Enter');
    await expect(b.getByRole('button',{name:'Zablokuj rozmówcę'})).toBeVisible();
    await b.keyboard.press('Enter');
    await mobileOptions.blur();
    await capture(b,'rozmowa-mobilna');
    await b.getByRole('link',{name:'Wróć do skrzynki'}).click();
    await expect(b.getByRole('heading',{name:'Wiadomości',level:1})).toBeVisible();
    await b.setViewportSize({width:320,height:740});
    await capture(b,'skrzynka-mobilna');
    await b.setViewportSize(browserDesktop);
    await capture(b,'skrzynka');
    await b.getByRole('link',{name:/Aleksandra Nowak/}).click();
    await b.getByRole('link',{name:'Zgłoś wiadomość',exact:true}).click();
    await b.getByLabel('Powód').selectOption('spam');
    await b.getByLabel('Informacja dla moderatora').fill('Kontrolowane zgłoszenie z próby komunikatora.');
    await capture(b,'zgloszenie');
    await b.getByRole('button',{name:'Wyślij zgłoszenie'}).click();
    await expect(b.getByText('Zgłoszenie jest w kolejce moderacji.')).toBeVisible();
    await b.getByText('Opcje rozmowy',{exact:true}).click();
    await b.getByRole('button',{name:'Zablokuj rozmówcę',exact:true}).click();
    await expect(b.getByText('Wysyłanie w tej rozmowie jest niedostępne.')).toBeVisible();
    await capture(b,'blokada');

    const adminSession = await readFile(process.env.STAGE05_FIXTURE_SESSION_FILE,'utf8');
    await adminContext.addCookies([{ name:'warszawa_uslugi_session',url:baseURL,value:adminSession }]);
    await moderator.goto('admin/komunikacja/zgloszenia');
    await expect(moderator.getByRole('heading',{name:'Spam',exact:true})).toBeVisible();
    await capture(moderator,'moderacja');
    await moderator.getByRole('link',{name:'Otwórz zgłoszenie'}).click();
    await expect(moderator.getByText(text,{exact:true})).toBeVisible();
    await expect(moderator.getByText(answer,{exact:true})).toHaveCount(0);
    const evidence = await moderator.getByRole('link',{name:'Otwórz zdjęcie 1'}).getAttribute('href');
    expect((await moderator.request.get(evidence)).status()).toBe(200);
    expect((await c.request.get(evidence)).status()).toBe(403);
    await moderator.goto('admin/komunikacja');
    await expect(moderator.getByRole('heading',{name:'Monitorowanie kolejki'})).toBeVisible();
    await capture(moderator,'kolejka');

    await b.getByText('Opcje rozmowy',{exact:true}).click();
    await b.getByRole('button',{name:'Odblokuj rozmówcę',exact:true}).click();
    const [buyerToken,sellerToken] = await Promise.all([a,b].map(page => page.locator('[data-thread]').getAttribute('data-csrf')));
    const post = (context, token, data) => context.request.post(thread+'/wyslij',{
      data, headers:{'X-CSRF-TOKEN':token, Accept:'application/json'},
    });
    const replay = {key:randomUUID(),body:'Sprawdzam dostępność części.'};
    const simultaneous = await Promise.all([
      post(buyerContext,buyerToken,replay),
      post(sellerContext,sellerToken,{key:randomUUID(),body:'Przygotuję stanowisko do naprawy.'}),
      post(buyerContext,buyerToken,replay),
    ]);
    expect(simultaneous.map(result => result.status())).toEqual([200,200,200]);
    const [one,two,duplicate] = await Promise.all(simultaneous.map(result => result.json()));
    expect(one.position).toBe(duplicate.position);
    expect([one.position,two.position].sort()).toEqual([3,4]);

    await b.setViewportSize({width:320,height:740});
    await b.goto('konto/powiadomienia/ustawienia');
    await capture(b,'ustawienia');
  } finally {
    await Promise.all([buyerContext.close(),sellerContext.close(),otherContext.close(),adminContext.close()]);
  }
});
