<?php

use App\Modules\Administration\PortalMediaController;
use App\Modules\Advertising\Ads;
use App\Modules\Cms\Cms;
use App\Modules\Cms\CmsFeedFetcher;
use App\Modules\Cms\CmsFeeds;
use App\Modules\Cms\CmsWorkflow;
use App\Modules\Finance\Finance;
use App\Modules\Finance\FinanceWork;
use App\Modules\Identity\Role;
use App\Modules\Identity\Totp;
use App\Modules\Security\SafeImageEncoder;
use App\Modules\Users\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Cookie\CookieValuePrefix;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

require getcwd().'/vendor/autoload.php';
$app = require getcwd().'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (PHP_SAPI !== 'cli' || ! $app->environment('testing') || Finance::mode() !== 'AUTOMATED_TEST'
    || ! in_array((string) config('database.connections.mysql.database'), ['wu15_warszawa', 'wu15_ostroleka', 'wu15_local_warszawa', 'wu15_local_ostroleka'], true)
    || parse_url((string) config('app.url'), PHP_URL_HOST) !== '127.0.0.1') {
    throw new RuntimeException('Wymagana odizolowana baza odbioru i kontrolowana bramka.');
}

$action = $argv[1] ?? '';
if ($action === 'empty') {
    foreach (['users', 'listings', 'service_requests', 'cms_entries', 'cms_subscribers', 'ad_sponsored_briefs'] as $table) {
        if (DB::table($table)->exists()) {
            throw new RuntimeException('Baza instalacyjna zawiera rekordy: '.$table);
        }
    }
    echo 'true';
    exit;
}
if ($action === 'due') {
    DB::table('cms_entries')->where(['public_id' => $argv[2], 'state' => 'scheduled'])->update(['scheduled_at' => now()->subSecond()]);
    exit;
}
if ($action === 'work') {
    app(FinanceWork::class)->tick(hrtime(true) + 10_000_000_000, 30);
    exit;
}
if ($action === 'payment') {
    $order = DB::table('finance_orders')->where('public_id', $argv[2])->firstOrFail();
    $payment = DB::table('finance_payments')->where('order_id', $order->id)->firstOrFail();
    $briefs = DB::table('ad_sponsored_briefs')->where('order_id', $order->id)->whereNotNull('granted_item_id');
    $body = Finance::json(['reference' => $payment->reference, 'remote_id' => $payment->remote_id,
        'gross' => $payment->gross, 'currency' => $payment->currency]);
    echo Cms::json(['state' => $order->status, 'grants' => $briefs->count(), 'grant' => $briefs->value('granted_item_id'),
        'webhook' => $body, 'signature' => hash_hmac('sha256', $body, (string) config('finance.test_key'))]);
    exit;
}
if ($action === 'rss') {
    $source = DB::table('cms_sources')->where('name', 'Biuletyn odbioru CMS')->firstOrFail();
    $client = new class implements CmsFeedFetcher
    {
        public function read(string $url, int $timeoutMilliseconds): string
        {
            return '<rss version="2.0"><channel><title>Biuletyn odbioru CMS</title><link>https://publisher.example.org/</link>'
                .'<item><guid>urn:wu15:topic:1</guid><title>Warsztat z zieleni miejskiej</title><link>https://publisher.example.org/warsztat</link>'
                .'<description>Ten prywatny tekst przykładowy nie może zostać skopiowany.</description></item></channel></rss>';
        }
    };
    $feeds = new CmsFeeds($client);
    echo Cms::json(['first' => $feeds->pull($source, 300), 'repeat' => $feeds->pull($source, 300)]);
    exit;
}
if ($action === 'newsletter') {
    echo Cms::json(['sent' => DB::table('cms_newsletter_deliveries')->where('state', 'accepted')->count(),
        'subscribers' => DB::table('cms_subscribers')->count()]);
    exit;
}
if ($action === 'newsletter-due') {
    DB::table('cms_newsletters')->where(['subject' => $argv[2], 'state' => 'scheduled'])->update(['scheduled_at' => now()]);
    exit;
}
if ($action !== 'seed') {
    throw new RuntimeException('Nieznana operacja fixture.');
}

$root = config('installation.id') === 'ostroleka';
$label = $root ? 'Ostrołęka' : 'Warszawa';
$accounts = [];
$people = [];
$store = $app->make('session')->driver();
$encrypter = $app->make('encrypter');
$sessionPrefix = CookieValuePrefix::create($store->getName(), $encrypter->getKey());
foreach (['author' => 'cms-autor', 'other' => 'cms-autor', 'editor' => 'cms-redaktor',
    'publisher' => 'cms-wydawca', 'admin' => 'administrator', 'business' => 'firma'] as $name => $role) {
    $user = User::forceCreate([
        'name' => ['author' => 'Redakcja '.$label, 'other' => 'Autor testowy', 'editor' => 'Redaktor prowadzący',
            'publisher' => 'Wydawca portalu', 'admin' => 'Administrator CMS', 'business' => 'Pracownia usług lokalnych'][$name],
        'email' => 'cms-'.$name.'@example.test', 'password' => Str::random(36).'!7',
        'email_verified_at' => now(), 'account_type' => $role === 'firma' ? 'company' : 'private',
        'two_factor_secret' => $role !== 'firma' ? app(Totp::class)->secret() : null,
    ]);
    $user->roles()->attach(Role::query()->where('slug', $role)->firstOrFail());
    $store->flush();
    $store->migrate(false);
    $store->start();
    $store->put([$app['auth']->guard()->getName() => $user->id, 'identity.version' => $user->auth_version,
        'identity.factor' => true, 'identity.confirmed' => time()]);
    $store->save();
    $accounts[$name] = ['id' => $user->public_id, 'cookie' => $encrypter->encrypt($sessionPrefix.$store->getId(), false)];
    $people[$name] = $user;
}
$actor = $people['author'];
$admin = $people['admin'];
$business = $people['business'];
$photo = $argv[2] ?? '/var/www/html/ogloszenia/assets/premium/panorama-mid.webp';
app(PortalMediaController::class)->storeImage($admin, new UploadedFile($photo, 'panorama.webp', 'image/webp', null, true),
    ['kind' => 'image', 'label' => 'Panorama miasta', 'alt_text' => 'Zabudowa miejska o zmierzchu',
        'credit' => 'Warszawa Usługi Premium', 'licence' => 'Ilustracja należąca do projektu'], app(SafeImageEncoder::class));
$cover = DB::table('portal_media')->where('label', 'Panorama miasta')->firstOrFail();
$location = DB::table('locations')->where('slug', $root ? 'ostroleka' : 'mokotow')->first() ?? DB::table('locations')->firstOrFail();
$catalogCategory = (int) DB::table('categories')->where('slug', 'uslugi')->value('id');
$category = DB::table('cms_categories')->insertGetId(['label' => 'Miasto i okolice', 'slug' => 'miasto-i-okolice',
    'description' => 'Rozmowy i praktyczne informacje dla okolicy.', 'catalog_category_id' => $catalogCategory, 'media_id' => $cover->id]);
$author = DB::table('cms_authors')->insertGetId(['user_id' => $actor->id, 'display_name' => $actor->name, 'slug' => 'redakcja-lokalna',
    'specialty' => 'Usługi i życie miasta', 'biography' => 'Zespół przygotowuje lokalne poradniki i rozmowy ze specjalistami.',
    'avatar_id' => $cover->id, 'visible' => true, 'links' => '[]']);
$tag = DB::table('cms_tags')->insertGetId(['slug' => 'srodowisko-lokalne', 'label' => 'Środowisko lokalne']);
$company = (string) Str::ulid();
$site = DB::table('company_sites')->insertGetId([
    'public_id' => $company, 'owner_id' => $business->id, 'nip' => '9918002307',
    'name' => 'Pracownia Zielona', 'slug' => 'pracownia-zielona', 'state' => 'published',
    'registry' => '{}', 'draft_data' => '{}', 'public_data' => '{}', 'search_text' => 'zieleń',
    'category_id' => $catalogCategory, 'location_id' => $location->id, 'verified_until' => now()->addMonth(),
    'published_at' => now(), 'created_at' => now(), 'updated_at' => now(),
]);
$advertiser = DB::table('ad_advertisers')->insertGetId(['owner_id' => $business->id, 'company_id' => $site,
    'scope_key' => 'company:'.$site, 'public_name' => 'Pracownia Zielona', 'payer_name' => 'Pracownia Zielona',
    'terms_version' => Ads::settings()->terms_version, 'terms_at' => now()]);
DB::table('ad_settings')->where('id', 1)->update(['sales_enabled' => true]);
$listings = [];
foreach (['active' => 'Serwis ogrodów na Mokotowie', 'expired' => 'Wygasła prywatna oferta zieleni'] as $state => $title) {
    $identifier = (string) Str::ulid();
    DB::table('listings')->insert(['public_id' => $identifier, 'owner_id' => $business->id, 'category_id' => $catalogCategory,
        'location_id' => $location->id, 'kind' => 'service', 'status' => 'published', 'title' => $title, 'description' => 'Usługi ogrodnicze.',
        'published_at' => now()->subDay(), 'expires_at' => $state === 'active' ? now()->addWeek() : now()->subHour(),
        'created_at' => now(), 'updated_at' => now()]);
    $listings[$state] = $identifier;
}
$sku = 'cms-sponsored-standard';
DB::table('finance_sellers')->insert(['effective_at' => now()->subDay(), 'created_by' => $admin->id,
    'approved_by' => $admin->id, 'approved_at' => now(), 'profile_cipher' => Finance::seal([
        'environment' => 'AUTOMATED_TEST', 'name' => 'Sprzedawca odbioru CMS', 'nip' => '9918002307',
        'line' => 'Laboratorium 10', 'postal' => '00-010', 'city' => $label, 'vat' => 'active', 'invoice' => 'both',
        'ksef' => 'none', 'bank' => str_repeat('0', 26), 'contact' => 'cms-fixture@example.test',
        'terms_version' => 'test-15', 'terms_url' => route('guest.terms'),
    ])]);
$tax = DB::table('finance_tax_rates')->insertGetId(['code' => '23', 'basis_points' => 2300, 'effective_at' => now()->subDay()]);
$product = DB::table('finance_products')->where('sku', $sku)->firstOrFail();
DB::table('finance_products')->where('id', $product->id)->update(['state' => 'active']);
DB::table('finance_prices')->insert(['product_id' => $product->id, 'tax_id' => $tax, 'gross' => 9990, 'starts_at' => now()->subDay()]);

$workflow = app(CmsWorkflow::class);
$title = $root ? 'Ostrołęka nad Narwią – miejsca na spacer' : 'Jak wybrać fachowca do prac domowych';
$entry = $workflow->create($actor, 'guide', ['title' => $title, 'lead' => 'Sprawdź przygotowanie, terminy i warunki przed zamówieniem lokalnej usługi.',
    'category_id' => $category, 'author_id' => $author, 'location_id' => $location->id, 'cover' => $cover->public_id, 'tags' => [$tag],
    'blocks' => [['type' => 'paragraph', 'text' => 'Opisz zakres prac, uzgodnij warunki odbioru i zachowaj potwierdzenie zamówienia.']]]);
$workflow->change($actor, $entry->public_id, $entry->version, 'submit');
$workflow->change($people['editor'], $entry->public_id, $entry->version, 'approve');
$workflow->change($people['publisher'], $entry->public_id, $entry->version, 'publish');
echo Cms::json(compact('accounts', 'category', 'author', 'location', 'cover', 'tag', 'company', 'advertiser', 'listings', 'sku', 'title')
    + ['cookie' => $store->getName(), 'guide' => Cms::decode(Cms::revision($entry)->body)['slug']]);
