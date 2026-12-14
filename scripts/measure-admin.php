<?php

use App\Modules\Administration\DashboardTotals;
use App\Modules\Advertising\AdReports;
use App\Modules\Finance\Finance;
use App\Modules\Identity\Totp;
use App\Modules\Monetization\FinancialRollups;
use App\Modules\Users\User;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Cookie\CookieValuePrefix;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

require __DIR__.'/../portal/vendor/autoload.php';
$app = require __DIR__.'/../portal/bootstrap/app.php';
$app->make(ConsoleKernel::class)->bootstrap();
$reuse = in_array('--reuse', $argv, true);
if (! $app->environment('testing') || config('database.connections.mysql.database') !== 'wu14_benchmark'
    || (! $reuse && (DB::table('users')->exists() || DB::table('ad_events')->exists()))) {
    throw new RuntimeException('Benchmark administracji wymaga pustej bazy wu14_benchmark.');
}
config(['cache.default' => 'array', 'portal.demo' => true]);
DB::statement("SET SESSION time_zone = '+00:00'");
$actor = $reuse ? User::query()->where('email', 'benchmark-panel@example.test')->firstOrFail() : User::forceCreate([
    'name' => 'Operator pomiaru', 'email' => 'benchmark-panel@example.test',
    'email_verified_at' => now(), 'two_factor_secret' => app(Totp::class)->secret(),
]);
if (! $reuse) {
    $actor->roles()->attach(DB::table('roles')->where('slug', 'superadministrator')->value('id'));
    $category = DB::table('categories')->where('slug', 'uslugi')->value('id');
    $location = DB::table('locations')->where('slug', 'mokotow')->value('id');
    $sealed = Finance::seal(['synthetic' => true]);
    $template = '{"title":"Dane syntetyczne","description":"Dane tylko do pomiaru"}';
    $began = hrtime(true);
    $digits = implode(' UNION ALL ', array_map(static fn (int $n): string => 'SELECT '.$n.' AS n', range(0, 9)));
    DB::unprepared("CREATE TEMPORARY TABLE admin_bench_n (n int PRIMARY KEY) ENGINE=InnoDB");
    DB::unprepared("INSERT INTO admin_bench_n WITH digits AS ($digits)
        SELECT 1+a.n+10*b.n+100*c.n+1000*d.n FROM digits a CROSS JOIN digits b CROSS JOIN digits c CROSS JOIN digits d");

    for ($offset = 0; $offset < 100_000; $offset += 10_000) {
        DB::insert("INSERT INTO users (id,public_id,name,email,email_verified_at,created_at)
            SELECT 1+n+?,CONCAT('0A',LPAD(n+?,24,'0')),CONCAT('Konto ',n+?),CONCAT('bench-admin-',n+?,'@example.test'),
            UTC_TIMESTAMP(),UTC_TIMESTAMP()-INTERVAL MOD(n+?,365) DAY FROM admin_bench_n ORDER BY n",
            array_fill(0, 5, $offset));
        DB::insert("INSERT INTO company_sites (public_id,owner_id,nip,registry,slug,name,state,draft_data,public_data,category_id,location_id,
            published_version,published_at,search_text,created_at,updated_at)
            SELECT CONCAT('0B',LPAD(n+?,24,'0')),1+n+?,LPAD(n+?,10,'0'),'{}',CONCAT('firma-',n+?),CONCAT('Firma ',n+?),'published',?,?,
            ?,?,1,UTC_TIMESTAMP()-INTERVAL MOD(n+?,365) DAY,'Firma syntetyczna',UTC_TIMESTAMP(),UTC_TIMESTAMP()
            FROM admin_bench_n ORDER BY n", [$offset, $offset, $offset, $offset, $offset, $template, $template, $category, $location, $offset]);
    }
    for ($offset = 0; $offset < 500_000; $offset += 10_000) {
        DB::insert("INSERT INTO listings (public_id,owner_id,category_id,location_id,title,description,status,moderation_status,published_at,expires_at,created_at,updated_at)
            SELECT CONCAT('0C',LPAD(n+?,24,'0')),2+MOD(n+?,100000),?,?,'Oferta syntetyczna','Dane do pomiaru',
            IF(MOD(n,100)=0,'awaiting_moderation','published'),'approved',UTC_TIMESTAMP()-INTERVAL MOD(n+?,365) DAY,
            UTC_TIMESTAMP()+INTERVAL MOD(n,60) DAY,UTC_TIMESTAMP(),UTC_TIMESTAMP() FROM admin_bench_n ORDER BY n",
            [$offset, $offset, $category, $location, $offset]);
        DB::insert("INSERT INTO service_requests (public_id,owner_id,creation_key,state,published_version,draft_data,public_data,title,slug,category_id,location_id,
            search_text,published_at,closes_at,created_at,updated_at)
            SELECT CONCAT('0D',LPAD(n+?,24,'0')),2+MOD(n+?,100000),UUID(),'active',1,?,?,'Zlecenie syntetyczne',CONCAT('zlecenie-',n+?),?,?,
            'Zlecenie syntetyczne',UTC_TIMESTAMP()-INTERVAL MOD(n+?,365) DAY,UTC_TIMESTAMP()+INTERVAL 30 DAY,UTC_TIMESTAMP(),UTC_TIMESTAMP()
            FROM admin_bench_n ORDER BY n", [$offset, $offset, $template, $template, $offset, $category, $location, $offset]);
        DB::insert("INSERT INTO finance_orders (public_id,number,user_id,checkout_key,checkout_hash,mode,status,delivery_status,
            net,tax,gross,discount,buyer_cipher,seller_cipher,terms,created_at,expires_at,paid_at)
            SELECT CONCAT('0E',LPAD(n+?,24,'0')),CONCAT('BENCH-ADMIN-',n+?),2+MOD(n+?,100000),UUID(),REPEAT('b',64),
            'AUTOMATED_TEST','fulfilled','done',1000,230,1230,0,?,?,'{}',
            UTC_TIMESTAMP()-INTERVAL MOD(n+?,90) DAY,UTC_TIMESTAMP()+INTERVAL 1 DAY,UTC_TIMESTAMP()-INTERVAL MOD(n+?,90) DAY
            FROM admin_bench_n ORDER BY n", [$offset, $offset, $offset, $sealed, $sealed, $offset, $offset]);
    }
    $placement = DB::table('ad_placements')->where('code', 'home')->value('id');
    for ($offset = 0; $offset < 1_000_000; $offset += 10_000) {
        DB::insert("INSERT INTO ad_events (token_id,campaign_id,placement_id,creative_id,day,device,kind,units,cost_milli_grosze,created_at)
            SELECT CONCAT('0F',LPAD(n+?,24,'0')),1,?,1,CURRENT_DATE-INTERVAL MOD(n+?,90) DAY,
            'desktop',IF(MOD(n,10)=0,'click','visible'),MOD(n,10)<>0,0,UTC_TIMESTAMP()
            FROM admin_bench_n ORDER BY n", [$offset, $placement, $offset]);
    }
    $load = round((hrtime(true) - $began) / 1e9, 2);
    $began = hrtime(true);
    FinancialRollups::rebuild('AUTOMATED_TEST');
    $finance = app(FinancialRollups::class);
    while ($finance->step('AUTOMATED_TEST')) {
    }
    while (AdReports::step(1000)) {
    }
    $aggregates = round((hrtime(true) - $began) / 1e9, 2);
}
$totalsBuild = hrtime(true);
$totals = app(DashboardTotals::class);
foreach (['listings', 'companies', 'requests'] as $surface) {
    while ($totals->advance($surface)) {
    }
}
$totalsSeconds = round((hrtime(true) - $totalsBuild) / 1e9, 2);

$session = $app->make('session')->driver();
$session->start();
Auth::login($actor);
$session->put(['identity.version' => $actor->auth_version, 'identity.factor' => true]);
$session->save();
$crypt = $app->make('encrypter');
$cookie = $crypt->encrypt(CookieValuePrefix::create($session->getName(), $crypt->getKey()).$session->getId(), false);
$timings = [];
$collect = false;
DB::listen(static function (QueryExecuted $query) use (&$timings, &$collect): void {
    if ($collect) {
        $timings[] = (float) $query->time;
    }
});
$request = static function (string $period, bool $cold, string $path = '', string $expected = 'Sprzedaż brutto') use ($app, $session, $cookie, &$collect, &$timings): array {
    if ($cold) {
        Cache::flush();
    }
    Auth::forgetGuards();
    $url = $path ?: 'admin?period='.$period;
    $probe = Request::create('http://localhost/'.$url, cookies: [$session->getName() => $cookie], server: ['HTTP_ACCEPT' => 'text/html']);
    $kernel = $app->make(HttpKernel::class);
    $timings = [];
    $collect = true;
    memory_reset_peak_usage();
    $start = hrtime(true);
    $response = $kernel->handle($probe);
    $result = ['http_ms' => (hrtime(true) - $start) / 1e6, 'sql_ms' => array_sum($timings),
        'queries' => count($timings), 'peak_mib' => memory_get_peak_usage(true) / 1048576];
    $kernel->terminate($probe, $response);
    $collect = false;
    if ($response->getStatusCode() !== 200 || ! str_contains((string) $response->getContent(), $expected)) {
        throw new RuntimeException('Nieprawidłowa odpowiedź próby '.$url.' · HTTP '.$response->getStatusCode());
    }

    return $result;
};
$results = [];
foreach (['week', 'month'] as $period) {
    foreach ([true, false] as $cold) {
        $samples = [];
        $request($period, $cold);
        for ($run = 0; $run < 25; $run++) {
            $samples[] = $request($period, $cold);
        }
        $result = ['samples' => count($samples)];
        foreach (array_keys($samples[0]) as $metric) {
            $values = array_column($samples, $metric);
            sort($values, SORT_NUMERIC);
            $result[$metric] = ['median' => round($values[12], 2), 'p95' => round($values[23], 2)];
        }
        $results[$period.($cold ? '_cold' : '_warm')] = $result;
    }
}
$fixRows = [
    'support' => 'support_tickets', 'registrations' => 'registration_cases', 'queue' => 'queue_history', 'audit' => 'admin_audit_events',
];
if (! DB::table('support_tickets')->exists()) {
    if ($reuse) {
        $digits = implode(' UNION ALL ', array_map(static fn (int $n): string => 'SELECT '.$n.' AS n', range(0, 9)));
        DB::unprepared("CREATE TEMPORARY TABLE admin_bench_n (n int PRIMARY KEY) ENGINE=InnoDB");
        DB::unprepared("INSERT INTO admin_bench_n WITH digits AS ($digits)
            SELECT 1+a.n+10*b.n+100*c.n+1000*d.n FROM digits a CROSS JOIN digits b CROSS JOIN digits c CROSS JOIN digits d");
    }
    DB::insert("INSERT INTO support_tickets (public_id,verified_at,subject,category,state,created_at,updated_at)
        SELECT CONCAT('0G',LPAD(n,24,'0')),UTC_TIMESTAMP(),'Sprawa syntetyczna','technical',
        IF(MOD(n,5)=0,'new','closed'),UTC_TIMESTAMP()-INTERVAL MOD(n,90) DAY,UTC_TIMESTAMP() FROM admin_bench_n");
    DB::insert("INSERT INTO registration_cases (public_id,signal_kind,risk,state,hits,created_at,updated_at)
        SELECT CONCAT('0H',LPAD(n,24,'0')),'register-volume',IF(MOD(n,5)=0,'elevated','review'),
        IF(MOD(n,10)=0,'open','dismissed'),MOD(n,22),UTC_TIMESTAMP()-INTERVAL MOD(n,90) DAY,UTC_TIMESTAMP() FROM admin_bench_n");
    DB::insert("INSERT INTO queue_history (correlation,job_type,queue_name,state,attempts,result,created_at,updated_at)
        SELECT UUID(),'probe','portal-system',IF(MOD(n,5)=0,'failed','completed'),1,'finished',
        UTC_TIMESTAMP()-INTERVAL MOD(n,90) DAY,UTC_TIMESTAMP() FROM admin_bench_n");
    DB::insert("INSERT INTO admin_audit_events (correlation,actor_id,operation,object_type,object_key,fields,result,occurred_at)
        SELECT CONCAT('0J',LPAD(n,24,'0')),?,'listing.category.batch','listing-batch',CONCAT('0J',LPAD(n,24,'0')),
        JSON_OBJECT('success',8),'success',UTC_TIMESTAMP()-INTERVAL MOD(n,90) DAY FROM admin_bench_n", [$actor->id]);
}
$fix = [];
foreach ([
    'support' => ['admin/pomoc?state=new', 'Zgłoszenia pomocy'],
    'registrations' => ['admin/rejestracje?state=open&risk=elevated', 'Podejrzane rejestracje'],
    'queue' => ['admin/kolejka?state=completed&type=probe', 'Historia zadań'],
    'audit' => ['admin/audyt?module=bulk&operation=listing.category.batch', 'Dziennik audytu'],
] as $module => [$url, $title]) {
    $request('', true, $url, $title);
    $readings = [];
    for ($run = 0; $run < 25; $run++) {
        $readings[] = $request('', true, $url, $title);
    }
    $fix[$module] = ['rows' => DB::table($fixRows[$module])->count(), 'samples' => count($readings)];
    foreach (array_keys($readings[0]) as $metric) {
        $values = array_column($readings, $metric);
        sort($values, SORT_NUMERIC);
        $fix[$module][$metric] = ['median' => round($values[12], 2), 'p95' => round($values[23], 2)];
    }
}
$counts = [];
foreach (['users', 'listings', 'company_sites', 'service_requests', 'finance_orders', 'ad_events'] as $table) {
    $counts[$table] = DB::table($table)->count();
}
$counts['users']--;
echo json_encode([
    'php' => PHP_VERSION, 'mysql' => DB::selectOne('SELECT VERSION() AS version')->version,
    'rows' => $counts, 'seed_seconds' => $load ?? null, 'aggregate_seconds' => $aggregates ?? null,
    'dashboard_totals_seconds' => $totalsSeconds, 'dashboard' => $results, 'admin_fix' => $fix,
], JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT)."\n";
