<?php

use App\Modules\ServiceRequests\LeadAccess;
use App\Modules\ServiceRequests\RequestCatalog;
use App\Modules\ServiceRequests\RequestMatching;
use App\Modules\ServiceRequests\RequestWorkflow;
use App\Modules\Users\User;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Cookie\CookieValuePrefix;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

require dirname(__DIR__).'/portal/vendor/autoload.php';
$app = require dirname(__DIR__).'/portal/bootstrap/app.php';
$app->make(ConsoleKernel::class)->bootstrap();
if (! $app->environment('testing') || config('database.connections.mysql.database') !== 'wu09_benchmark'
    || DB::table('service_requests')->exists() || DB::table('users')->exists()) {
    throw new RuntimeException('Wymagana pusta izolowana baza wu09_benchmark.');
}
config(['cache.default' => 'array', 'portal.seo.index' => false]);
$scales = array_values(array_filter([10000, 100000, 500000], static fn (int $n): bool => $n <= (int) (getenv('WU09_BENCH_MAX') ?: 500000)));
if ($scales === []) {
    throw new RuntimeException('Minimalna skala to 10 000 zleceń.');
}
$category = DB::table('categories')->where('slug', 'montaz-ogrodzen')->value('id');
$place = DB::table('locations')->where('slug', 'mokotow')->value('id');
$other = DB::table('locations')->where('slug', 'bialoleka')->value('id') ?: $place;
DB::statement('CREATE TABLE bench_digits (digit INT PRIMARY KEY)');
DB::statement('INSERT INTO bench_digits VALUES (0),(1),(2),(3),(4),(5),(6),(7),(8),(9)');
DB::statement('CREATE TABLE bench_number (n INT PRIMARY KEY)');
DB::statement('INSERT INTO bench_number SELECT 1+a.digit+10*b.digit+100*c.digit+1000*d.digit+10000*e.digit+100000*f.digit
    FROM bench_digits a CROSS JOIN bench_digits b CROSS JOIN bench_digits c CROSS JOIN bench_digits d
    CROSS JOIN bench_digits e CROSS JOIN bench_digits f WHERE f.digit<5');
DB::statement("INSERT INTO users (id,public_id,name,email,email_verified_at)
    SELECT n,CONCAT('0A',LPAD(n,24,'0')),CONCAT('Konto testowe ',n),CONCAT('bench-',n,'@example.test'),UTC_TIMESTAMP()
    FROM bench_number WHERE n<=10001");
DB::statement("INSERT INTO company_sites (id,public_id,owner_id,nip,registry,slug,name,state,draft_data,public_data,category_id,
    location_id,lat,lng,verified_until,published_at,search_text,created_at,updated_at)
    SELECT n,CONCAT('0B',LPAD(n,24,'0')),n+1,LPAD(n,10,'0'),'{}',CONCAT('firma-',n),CONCAT('Wykonawca ',n),'published','{}','{}',
    ?,?,52.17+MOD(n,250)/5000,20.98+MOD(n,300)/3000,UTC_TIMESTAMP()+INTERVAL 1 MONTH,UTC_TIMESTAMP(),
    'prace zewnetrzne i ogrodzenia',UTC_TIMESTAMP(),UTC_TIMESTAMP() FROM bench_number WHERE n<=10000", [$category, $place]);
DB::statement('INSERT INTO company_topics SELECT id,category_id FROM company_sites');
DB::statement('INSERT INTO company_areas SELECT id,location_id FROM company_sites');

$cookie = static function (int $id) use ($app): array {
    Auth::forgetGuards();
    $actor = User::query()->findOrFail($id);
    $session = $app->make('session')->driver();
    $session->setId(Str::random(40));
    $session->start();
    Auth::login($actor);
    $session->put('identity.version', $actor->auth_version);
    $session->save();
    $encrypter = $app->make('encrypter');

    return [$session->getName() => $encrypter->encrypt(CookieValuePrefix::create($session->getName(), $encrypter->getKey()).$session->getId(), false)];
};
$buyer = $cookie(1);
$seller = $cookie(2);
$actor = User::query()->findOrFail(2);
$company = DB::table('company_sites')->where('id', 1)->first();
$companyId = $company->public_id;
$firstJob = '0C'.str_pad('1', 24, '0', STR_PAD_LEFT);
$elapsed = [];
DB::listen(static function (QueryExecuted $event) use (&$elapsed): void {
    $elapsed[] = (float) $event->time;
});
$measure = static function (callable $work) use (&$elapsed): array {
    $elapsed = [];
    memory_reset_peak_usage();
    $cpu = static fn (array $usage): float => 1000 * ($usage['ru_utime.tv_sec'] + $usage['ru_stime.tv_sec'])
        + ($usage['ru_utime.tv_usec'] + $usage['ru_stime.tv_usec']) / 1000;
    $before = getrusage();
    $start = hrtime(true);
    $bytes = $work();

    return ['request_ms' => round((hrtime(true) - $start) / 1e6, 2), 'sql_ms' => round(array_sum($elapsed), 2), 'queries' => count($elapsed),
        'cpu_ms' => round($cpu(getrusage()) - $cpu($before), 2), 'peak_mib' => round(memory_get_peak_usage(true) / 1048576, 2), 'response_bytes' => $bytes ?? 0];
};
$counter = 0;
$http = static function (string $path, array $cookies = [], array $values = []) use ($app, &$counter): int {
    Auth::forgetGuards();
    $request = Request::create('http://localhost'.$path, $values === [] ? 'GET' : 'POST', $values, cookies: $cookies,
        server: ['REMOTE_ADDR' => sprintf('198.19.%d.%d', intdiv($counter, 250) % 255, $counter++ % 250 + 1)]);
    $kernel = $app->make(HttpKernel::class);
    $response = $kernel->handle($request);
    $kernel->terminate($request, $response);
    if ($response->getStatusCode() !== ($values === [] ? 200 : 302)) {
        throw new RuntimeException("HTTP {$response->getStatusCode()} w $path.");
    }

    return strlen((string) $response->getContent());
};
$summary = static function (array $samples): array {
    $median = $p95 = [];
    $n = count($samples);
    foreach (array_keys($samples[0]) as $metric) {
        $sample = array_column($samples, $metric);
        sort($sample, SORT_NUMERIC);
        $median[$metric] = round(($sample[intdiv($n - 1, 2)] + $sample[intdiv($n, 2)]) / 2, 2);
        $p95[$metric] = $sample[(int) ceil(.95 * $n) - 1];
    }

    return ['samples' => $n, 'median' => $median, 'p95' => $p95];
};

$previous = 0;
$results = [];
foreach ($scales as $scale) {
    \Illuminate\Support\Carbon::setTestNow(now()->addMinutes(2));
    $start = hrtime(true);
    for ($lower = $previous; $lower < $scale; $lower += 10000) {
        $upper = min($lower + 10000, $scale);
        DB::statement("INSERT INTO service_requests (id,public_id,owner_id,creation_key,state,published_version,draft_data,public_data,title,slug,
            category_id,location_id,lat,lng,search_text,budget_public_low,budget_public_high,schedule,offer_count,published_at,closes_at,created_at,updated_at)
            SELECT n,CONCAT('0C',LPAD(n,24,'0')),1,UUID(),IF(MOD(n,11)=0,'completed','active'),1,'{}',
            JSON_OBJECT('title',CONCAT('Prace przy ogrodzeniu ',n),'description','Zakres prac w próbie obciążeniowej.',
                'schedule','flexible','budget',JSON_OBJECT('mode','fixed','low',600000,'high',600000)),
            CONCAT('Prace przy ogrodzeniu ',n),CONCAT('prace-przy-ogrodzeniu-',n),?,IF(MOD(n,3)=0,?,?),
            52.17+MOD(n,600)/5000,20.98+MOD(n,600)/6000,IF(MOD(n,19)=0,'panelowe nietypowe ogrodzenie','naprawa ogrodzenia i roboty zewnetrzne'),
            600000,600000,'flexible',IF(MOD(n,7)=0,1,0),UTC_TIMESTAMP()-INTERVAL MOD(n,20000) MINUTE,
            UTC_TIMESTAMP()+INTERVAL 7 DAY,UTC_TIMESTAMP(),UTC_TIMESTAMP()
            FROM bench_number WHERE n>? AND n<=?", [$category, $other, $place, $lower, $upper]);
        DB::statement("INSERT INTO request_offers (id,public_id,request_id,company_id,authority_id,actor_id,state,version,draft_data,amount_grosze,
            valid_until,first_sent_at,created_at,updated_at)
            SELECT n*1000,CONCAT('0D',LPAD(n,24,'0')),n,2,3,3,'sent',1,'{}',745000,UTC_TIMESTAMP()+INTERVAL 2 DAY,
            UTC_TIMESTAMP(),UTC_TIMESTAMP(),UTC_TIMESTAMP() FROM bench_number WHERE n>? AND n<=? AND (MOD(n,7)=0 OR n=1)", [$lower, $upper]);
        DB::statement("INSERT INTO request_offer_versions
            SELECT id,1,1,JSON_OBJECT('scope','Montaż w próbie obciążeniowej','price_mode','fixed','rate','gross','amount_grosze',745000,
                'maximum_grosze',745000,'valid_until',DATE(UTC_DATE()+INTERVAL 2 DAY)),authority_id,UTC_TIMESTAMP()
            FROM request_offers WHERE request_id>? AND request_id<=?", [$lower, $upper]);
        DB::statement("INSERT INTO message_threads (public_id,company_site_id,initiator_id,owner_id,listing_title,service_request_id,request_offer_id,company_state,created_at,activity_at)
            SELECT CONCAT('0E',LPAD(id,24,'0')),company_id,1,authority_id,'Rozmowa w próbie obciążeniowej',request_id,id,'new',UTC_TIMESTAMP(),UTC_TIMESTAMP()
            FROM request_offers WHERE request_id>? AND request_id<=? AND MOD(request_id,21)=0", [$lower, $upper]);
        DB::statement("INSERT INTO request_events (request_id,actor_id,kind,next_state,created_at)
            SELECT n,1,'moderation.approve','active',UTC_TIMESTAMP() FROM bench_number WHERE n>? AND n<=?", [$lower, $upper]);
    }
    DB::select('ANALYZE TABLE service_requests, request_offers, request_offer_versions, request_events');
    $ingest = round((hrtime(true) - $start) / 1e6, 2);
    $actions = [
        'list' => fn () => $http('/zlecenia'),
        'search' => fn () => $http('/zlecenia?q=nietypowe+ogrodzenie'),
        'geography' => fn () => $http("/zlecenia?place=$place&radius=15&state=active"),
        'compare' => fn () => $http("/konto/zlecenia/$firstJob/porownanie", $buyer),
        'customer' => fn () => $http("/konto/zlecenia/$firstJob", $buyer),
        'company' => fn () => $http("/konto/biznes/$companyId/zlecenia", $seller),
        'statistics' => static function (): int {
            Illuminate\Support\Facades\Cache::forget('jobs.stats');

            return strlen(json_encode(\App\Modules\ServiceRequests\RequestMetrics::marketplace(), JSON_THROW_ON_ERROR));
        },
        'matching_batch' => static function (): void {
            RequestWorkflow::queueMatches(1, 1);
            app(RequestMatching::class)->tick(hrtime(true) + 200_000_000);
        },
    ];
    $sampleJob = $previous + 100;
    $actions['submit_offer'] = static function () use ($http, $seller, $companyId, &$sampleJob): int {
        do {
            $n = ++$sampleJob;
        } while ($n % 11 === 0);
        $id = '0C'.str_pad((string) $n, 24, '0', STR_PAD_LEFT);

        $bytes = $http("/konto/biznes/$companyId/zlecenia/$id", $seller, ['action' => 'send', 'version' => 0, 'price_mode' => 'fixed',
            'rate' => 'gross', 'amount' => '6000', 'scope' => 'Komplet prac testowych na terenie działki.', 'valid_until' => now()->addDay()->toDateString()]);
        if (! DB::table('request_offers')->where(['request_id' => $n, 'company_id' => 1, 'state' => 'sent'])->exists()) {
            throw new RuntimeException('Oferta pomiarowa nie została zapisana.');
        }

        return $bytes;
    };
    $leadJob = $previous + 200;
    $actions['consume_entitlement'] = static function () use (&$leadJob, $company, $actor): void {
        DB::transaction(static function () use (&$leadJob, $company, $actor): void {
            $job = DB::table('service_requests')->where('id', ++$leadJob)->lockForUpdate()->first();
            DB::table('company_sites')->where('id', $company->id)->lockForUpdate()->first();
            app(LeadAccess::class)->consume($job, $company, $actor, 'contact');
        }, 3);
    };
    $statistics = [];
    foreach ($actions as $label => $work) {
        $measure($work);
        $samples = [];
        for ($rep = 0; $rep < 20; $rep++) {
            $samples[] = $measure($work);
        }
        $statistics[$label] = $summary($samples);
    }
    $list = app(RequestCatalog::class)->query(Request::create('/zlecenia'))->limit(19);
    $search = app(RequestCatalog::class)->query(Request::create('/zlecenia?q=nietypowe+ogrodzenie'))->limit(19);
    $plans = [];
    foreach (['list' => $list, 'search' => $search] as $name => $query) {
        $plans[$name] = DB::select('EXPLAIN '.$query->toSql(), $query->getBindings());
    }
    $parallel = null;
    if (function_exists('pcntl_fork')) {
        DB::disconnect();
        $workers = [];
        $parallelStart = hrtime(true);
        foreach (['list', 'search', 'geography', 'compare'] as $name) {
            $file = tempnam(sys_get_temp_dir(), 'wu09-perf-');
            $pid = pcntl_fork();
            if ($pid === 0) {
                DB::purge();
                file_put_contents($file, json_encode($measure($actions[$name]), JSON_THROW_ON_ERROR));
                exit(0);
            }
            if ($pid < 0) {
                throw new RuntimeException('Nie udało się uruchomić procesu pomiaru.');
            }
            $workers[$pid] = [$name, $file];
        }
        $data = [];
        foreach ($workers as $pid => [$name, $file]) {
            pcntl_waitpid($pid, $status);
            if (! pcntl_wifexited($status) || pcntl_wexitstatus($status) !== 0) {
                throw new RuntimeException("Błąd równoczesnego pomiaru $name.");
            }
            $data[$name] = json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);
            unlink($file);
        }
        $parallel = ['requests' => count($data), 'wall_ms' => round((hrtime(true) - $parallelStart) / 1e6, 2), 'metrics' => $data];
    }
    $results[] = ['requests' => $scale, 'companies' => 10000, 'offers' => DB::table('request_offers')->count(),
        'conversations' => DB::table('message_threads')->count(), 'events' => DB::table('request_events')->count(), 'ingest_ms' => $ingest,
        'scenarios' => $statistics, 'parallel' => $parallel, 'explain' => $plans];
    $previous = $scale;
    fwrite(STDERR, "Zmierzono $scale zleceń.\n");
}
echo json_encode(['php' => PHP_VERSION, 'mysql' => DB::selectOne('SELECT VERSION() AS version')->version, 'results' => $results],
    JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)."\n";
