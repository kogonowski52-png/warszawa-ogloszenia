<?php

use App\Modules\Finance\Checkout;
use App\Modules\Finance\Finance;
use App\Modules\GuestPublications\GuestAccess;
use App\Modules\GuestPublications\GuestAdmin;
use App\Modules\GuestPublications\GuestClaims;
use App\Modules\GuestPublications\GuestListings;
use App\Modules\GuestPublications\GuestMaintenance;
use App\Modules\GuestPublications\GuestOwner;
use App\Modules\GuestPublications\GuestSettings;
use App\Modules\Listings\Listing;
use App\Modules\Listings\ListingDrafts;
use App\Modules\Listings\ListingLifecycle;
use App\Modules\Listings\PublicationRules;
use App\Modules\Users\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Session\ArraySessionHandler;
use Illuminate\Session\Store;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

require dirname(__DIR__).'/portal/vendor/autoload.php';
$app = require dirname(__DIR__).'/portal/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! $app->environment('testing') || config('database.connections.mysql.database') !== 'wu14_1_benchmark') {
    throw new RuntimeException('Wymagana odizolowana baza wu14_1_benchmark.');
}
config(['cache.default' => 'array', 'finance.mode' => 'AUTOMATED_TEST', 'finance.test_key' => str_repeat('test-fixture-', 4)]);
Mail::fake();

$requestFor = static function (array $values = [], ?User $user = null): Request {
    $request = Request::create('https://localhost/bez-konta', 'POST', $values);
    $session = new Store('bench', new ArraySessionHandler(120));
    $session->start();
    $request->setLaravelSession($session);
    $request->setUserResolver(static fn () => $user);

    return $request;
};
$fixtureSale = static fn (string $target): array => [['sku' => 'listing-highlight-7d', 'target' => $target, 'quantity' => 1]];
$buyInput = static fn (string $key, string $quote): array => [
    'key' => $key, 'quote' => $quote, 'operator' => 'test', 'purchase_ip' => '127.0.0.1',
    'buyer' => ['kind' => 'private', 'name' => 'Nabywca testowy', 'line' => 'Laboratorium 10', 'postal' => '00-010', 'city' => 'Warszawa'],
];

if (($argv[1] ?? null) === 'worker') {
    [, , $kind, $listingId, $ownerId, $key, $quote] = $argv;
    fgets(STDIN);
    $owner = GuestOwner::findOrFail((int) $ownerId);
    $listing = Listing::findOrFail((int) $listingId);
    try {
        $result = $kind === 'publish'
            ? app(ListingLifecycle::class)->ownerAction($listing, $owner, 'publish')->status
            : app(Checkout::class)->place($owner, $fixtureSale($listing->public_id), [], $buyInput($key, $quote))->id;
        echo json_encode(['ok' => true, 'result' => $result], JSON_THROW_ON_ERROR);
    } catch (ValidationException $error) {
        echo json_encode(['ok' => false, 'fields' => array_keys($error->errors())], JSON_THROW_ON_ERROR);
    }
    exit;
}
if (DB::table('guest_publication_owners')->exists() || DB::table('users')->exists()) {
    throw new RuntimeException('Baza benchmarku powinna być świeżo zainstalowana.');
}
$rows = (int) (getenv('WU141_BENCH_ROWS') ?: 500000);
if ($rows < 1000 || $rows > 500000) {
    throw new RuntimeException('Nieprawidłowa skala pomiaru.');
}
$actors = max(100, intdiv($rows, 10));
$category = (int) DB::table('categories')->where('slug', 'uslugi')->value('id');
$location = (int) DB::table('locations')->where('slug', 'mokotow')->value('id');
$seedStarted = hrtime(true);
DB::statement('CREATE TABLE guest_bench_digit (digit INT PRIMARY KEY)');
DB::statement('INSERT INTO guest_bench_digit VALUES (0),(1),(2),(3),(4),(5),(6),(7),(8),(9)');
DB::statement('CREATE TABLE guest_bench_number (n INT PRIMARY KEY)');
DB::statement('INSERT INTO guest_bench_number SELECT 1+a.digit+10*b.digit+100*c.digit+1000*d.digit+10000*e.digit+100000*f.digit
    FROM guest_bench_digit a CROSS JOIN guest_bench_digit b CROSS JOIN guest_bench_digit c
    CROSS JOIN guest_bench_digit d CROSS JOIN guest_bench_digit e CROSS JOIN guest_bench_digit f WHERE f.digit<5');
DB::statement("INSERT INTO users (id,public_id,name,email,email_verified_at)
    SELECT n,CONCAT('0A',LPAD(n,24,'0')),'Konto pomiarowe',CONCAT('acct-',n,'@example.test'),UTC_TIMESTAMP()
    FROM guest_bench_number WHERE n<=?", [$actors]);
DB::statement("INSERT INTO guest_publication_owners (id,email_digest,email_cipher,email_verified_at,created_at,updated_at)
    SELECT n,SHA2(CONCAT('bench-guest-',n),256),?,UTC_TIMESTAMP(),UTC_TIMESTAMP(),UTC_TIMESTAMP()
    FROM guest_bench_number WHERE n<=?", [encrypt('guest-benchmark@example.test', false), $actors]);
DB::statement("INSERT INTO listings (public_id,owner_id,guest_owner_id,category_id,location_id,title,description,status,kind,slug,
    guest_verified_at,guest_terms_version,published_at,expires_at,created_at,updated_at)
    SELECT CONCAT('0B',LPAD(n,24,'0')),IF(MOD(n,5)=0,1+MOD(n,?),NULL),IF(MOD(n,5)=0,NULL,1+MOD(n,?)),?,?,
    CONCAT('Ogłoszenie do pomiaru ',n),'Opis z syntetycznego zbioru danych do pomiaru.',IF(MOD(n,5)=1,'draft','published'),'service',
    CONCAT('ogloszenie-',n),IF(MOD(n,5)=1,NULL,UTC_TIMESTAMP()),?,IF(MOD(n,5)=1,NULL,UTC_TIMESTAMP()-INTERVAL 1 DAY),
    IF(MOD(n,5)=1,NULL,UTC_TIMESTAMP()+INTERVAL 5 DAY),UTC_TIMESTAMP()-INTERVAL 3 DAY,UTC_TIMESTAMP()-INTERVAL 3 DAY
    FROM guest_bench_number WHERE n<=?", [$actors, $actors, $category, $location, GuestSettings::TERMS, $rows]);
DB::statement("INSERT INTO service_requests (public_id,creation_key,owner_id,guest_owner_id,category_id,location_id,title,search_text,state,
    draft_data,public_data,published_version,guest_verified_at,guest_terms_version,published_at,closes_at,created_at,updated_at)
    SELECT CONCAT('0C',LPAD(n,24,'0')),UUID(),IF(MOD(n,5)=0,1+MOD(n,?),NULL),IF(MOD(n,5)=0,NULL,1+MOD(n,?)),?,?,
    CONCAT('Zlecenie do pomiaru ',n),'montaz i remont',IF(MOD(n,5)=1,'draft','active'),'{}','{}',
    IF(MOD(n,5)=1,0,1),IF(MOD(n,5)=1,NULL,UTC_TIMESTAMP()),?,
    IF(MOD(n,5)=1,NULL,UTC_TIMESTAMP()-INTERVAL 8 DAY),UTC_TIMESTAMP()+INTERVAL 7 DAY,
    UTC_TIMESTAMP()-INTERVAL 3 DAY,UTC_TIMESTAMP()-INTERVAL 3 DAY
    FROM guest_bench_number WHERE n<=?", [$actors, $actors, $category, $location, GuestSettings::TERMS, $rows]);
$tokens = intdiv($rows, 2);
DB::statement("INSERT INTO guest_publication_tokens (guest_owner_id,digest,purpose,scope,access_version,expires_at,created_at)
    SELECT 1+MOD(n,?),SHA2(CONCAT('token-bench-',n),256),'recover','mailbox',1,
    UTC_TIMESTAMP()-INTERVAL 1 DAY,UTC_TIMESTAMP()-INTERVAL 2 DAY FROM guest_bench_number WHERE n<=?", [$actors, $tokens]);
$fixtureTime = round((hrtime(true) - $seedStarted) / 1e9, 2);

$sample = static function (int $count, callable $action): array {
    $durations = [];
    for ($i = 1; $i <= $count; $i++) {
        $start = hrtime(true);
        $action($i);
        $durations[] = (hrtime(true) - $start) / 1e6;
    }
    sort($durations);

    return ['samples' => $count, 'p50_ms' => round($durations[(int) ceil($count * .5) - 1], 3),
        'p95_ms' => round($durations[(int) ceil($count * .95) - 1], 3), 'max_ms' => round(max($durations), 3)];
};

$owner = GuestAccess::address('measured@example.test');
$owner->forceFill(['email_verified_at' => now()])->save();
$fields = ['category_id' => $category, 'kind' => 'service', 'location_id' => $location, 'price_mode' => 'quote',
    'visibility' => 'public', 'guest_contact_name' => 'Laboratorium', 'parameters' => ['service_type' => 'Montaż sprzętu'],
    'title' => 'Montaż urządzenia technicznego',
    'description' => 'Montaż sprzętu i przygotowanie stanowiska z bezpiecznym odbiorem przez klienta.'];
$drafts = app(ListingDrafts::class);
$proof = app(PublicationRules::class);
$panels = app(GuestListings::class);
$verifyItems = [];
for ($i = 1; $i <= 24; $i++) {
    $verifyOwner = GuestAccess::address('verify-'.$i.'@example.test');
    $item = $drafts->create($verifyOwner, $fields, (string) Str::ulid());
    $code = Str::random(48);
    DB::table('guest_publication_tokens')->insert([
        'guest_owner_id' => $verifyOwner->id, 'digest' => hash('sha256', $code), 'purpose' => 'verify',
        'scope' => 'listing:'.$item->id, 'access_version' => 1, 'expires_at' => now()->addHour(), 'created_at' => now(),
    ]);
    $verifyItems[$i] = [$item, $code, $verifyOwner];
}
$results = [];
$results['draft'] = $sample(24, function (int $i) use ($verifyItems, $drafts, $fields): void {
    $drafts->create($verifyItems[$i][2], $fields, (string) Str::ulid());
});
$results['confirm'] = $sample(24, function (int $i) use ($verifyItems, $requestFor): void {
    GuestAccess::exchange($requestFor(), $verifyItems[$i][1]);
});
$results['panel'] = $sample(24, function (int $i) use ($verifyItems, $requestFor, $panels, $proof): void {
    [$item, , $viewer] = $verifyItems[$i];
    $request = $requestFor();
    $request->session()->put('guest_publication_access', ['owner' => $viewer->id, 'version' => 1, 'scope' => 'mailbox', 'until' => now()->addHour()->timestamp]);
    $panels->panel($request, $item->fresh(), $proof);
});
$results['quota'] = $sample(24, function (int $i): void {
    GuestSettings::hasPublicationCapacity(GuestOwner::findOrFail($i), false);
});
$results['admin'] = $sample(24, function () use ($requestFor): void {
    app(GuestAdmin::class)->index($requestFor());
});
$results['claim'] = $sample(24, function (int $i) use ($verifyItems, $requestFor): void {
    $user = User::findOrFail($i);
    $request = $requestFor(['confirm' => '1'], $user);
    $request->session()->put('guest_publication_claim', ['owner' => $verifyItems[$i][2]->id, 'version' => 1,
        'user' => $user->id, 'account_version' => $user->auth_version, 'until' => now()->addHour()->timestamp]);
    app(GuestClaims::class)->apply($request);
});
$results['retention'] = $sample(24, static function (): void {
    app(GuestMaintenance::class)->tick(hrtime(true) + 850_000_000);
});

$race = static function (string $kind, array $listings, GuestOwner $owner, string $key = '', string $quote = ''): array {
    $workers = [];
    $start = hrtime(true);
    foreach ($listings as $listing) {
        $process = proc_open([PHP_BINARY, __FILE__, 'worker', $kind, (string) $listing->id, (string) $owner->id, $key, $quote],
            [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        if (! is_resource($process)) {
            throw new RuntimeException('Nie można uruchomić próby współbieżności.');
        }
        $workers[] = [$process, $pipes];
    }
    foreach ($workers as [, $pipes]) {
        fwrite($pipes[0], "go\n");
        fclose($pipes[0]);
    }
    $results = [];
    foreach ($workers as [$process, $pipes]) {
        $result = stream_get_contents($pipes[1]);
        $error = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        if (proc_close($process) !== 0) {
            throw new RuntimeException($error);
        }
        $results[] = json_decode($result, true, flags: JSON_THROW_ON_ERROR);
    }

    return ['elapsed_ms' => round((hrtime(true) - $start) / 1e6, 3), 'workers' => $results];
};
$publishable = [];
foreach ([1, 2] as $i) {
    $item = $drafts->create($owner, array_replace($fields, ['title' => $fields['title'].' — wariant '.$i]), (string) Str::ulid(), 9);
    $item->forceFill(['guest_verified_at' => now(), 'status' => 'approved', 'moderation_status' => 'approved'])->save();
    $publishable[] = $item;
}
DB::table('guest_publication_settings')->where('id', 1)->update(['options' => json_encode(['daily' => 1, 'payments' => true])]);
$parallelPublication = $race('publish', $publishable, $owner);
if (count(array_filter($parallelPublication['workers'], static fn ($result) => $result['ok'])) !== 1) {
    throw new RuntimeException('Nieprawidłowy wynik równoległych publikacji '.json_encode($parallelPublication['workers'], JSON_THROW_ON_ERROR));
}
$active = Listing::query()->where('guest_owner_id', $owner->id)->where('status', 'published')->sole();
DB::table('finance_sellers')->insert(['effective_at' => now()->subDay(), 'created_by' => 1, 'approved_by' => 1,
    'approved_at' => now(), 'profile_cipher' => Finance::seal([
        'environment' => 'AUTOMATED_TEST', 'name' => 'Laboratorium', 'nip' => '9918002307',
        'line' => 'Przykładowa 10', 'postal' => '00-010', 'city' => 'Warszawa', 'vat' => 'active', 'invoice' => 'both',
        'ksef' => 'none', 'bank' => str_repeat('0', 26), 'terms_version' => 'test-1', 'terms_url' => 'https://example.test/warunki',
        'contact' => 'billing@example.test',
    ])]);
$tax = DB::table('finance_tax_rates')->insertGetId(['code' => '23', 'basis_points' => 2300, 'effective_at' => now()->subDay()]);
$product = DB::table('finance_products')->where('sku', 'listing-highlight-7d')->firstOrFail();
DB::table('finance_products')->where('id', $product->id)->update(['state' => 'active']);
DB::table('finance_prices')->insert(['product_id' => $product->id, 'tax_id' => $tax, 'gross' => 1230, 'starts_at' => now()->subDay()]);
$quote = app(Checkout::class)->quote($owner, $fixtureSale($active->public_id), []);
$parallelOrder = $race('order', [$active, $active], $owner, (string) Str::uuid(), $quote['hash']);
$orders = DB::table('finance_orders')->where('guest_owner_id', $owner->id)->count();
if ($orders !== 1 || $parallelOrder['workers'][0] !== $parallelOrder['workers'][1] || ! $parallelOrder['workers'][0]['ok']) {
    throw new RuntimeException('Równoległe zakupy nie zachowały idempotencji.');
}

echo json_encode(['mysql' => DB::selectOne('SELECT VERSION() AS version')->version, 'php' => PHP_VERSION,
    'synthetic_rows' => ['users' => $actors, 'guests' => $actors, 'listings' => $rows, 'requests' => $rows, 'expired_tokens' => $tokens,
        'expired_drafts_each' => intdiv($rows, 5)],
    'seed_seconds' => $fixtureTime, 'scenarios' => $results,
    'concurrency' => ['publication' => $parallelPublication, 'purchase' => $parallelOrder, 'orders' => $orders]],
    JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR).PHP_EOL;
