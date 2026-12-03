<?php

use App\Modules\Users\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Cookie\CookieValuePrefix;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

require dirname(__DIR__).'/portal/vendor/autoload.php';
$app = require dirname(__DIR__).'/portal/bootstrap/app.php';
$app->make(ConsoleKernel::class)->bootstrap();
if (! $app->environment('testing') || config('database.connections.mysql.database') !== 'wu07_benchmark'
    || DB::table('messages')->exists() || DB::table('users')->exists()) {
    throw new RuntimeException('Wymagana pusta izolowana baza wu07_benchmark.');
}
config(['cache.default' => 'array', 'portal.seo.index' => false]);
RateLimiter::for('communication-read', static fn () => Limit::perMinute(500)->by('benchmark'));
$sampleCount = (int) (getenv('WU07_BENCH_SAMPLES') ?: 20);
if ($sampleCount < 1 || $sampleCount > 20) {
    throw new InvalidArgumentException('Liczba prób musi mieścić się w zakresie 1–20.');
}
$now = now();
$accounts = [];
for ($id = 1; $id <= 203; $id++) {
    $accounts[] = ['id' => $id, 'public_id' => '0A'.str_pad((string) $id, 24, '0', STR_PAD_LEFT),
        'name' => 'Uczestnik próby '.$id, 'email' => "komunikacja-$id@example.test", 'email_verified_at' => $now];
}
DB::table('users')->insert($accounts);
$category = DB::table('categories')->where('slug', 'uslugi')->value('id');
$location = DB::table('locations')->where('slug', 'mokotow')->value('id');
$offers = [];
for ($id = 1; $id <= 51; $id++) {
    $offers[] = ['id' => $id, 'public_id' => '0B'.str_pad((string) $id, 24, '0', STR_PAD_LEFT),
        'owner_id' => $id <= 25 || $id === 51 ? 1 : 2, 'title' => 'Próba warszawskiego serwisu '.$id,
        'description' => 'Oferta syntetyczna przeznaczona do pomiaru komunikatora.', 'slug' => 'serwis-'.$id,
        'category_id' => $category, 'location_id' => $location, 'status' => 'published',
        'published_at' => $now->copy()->subDay(), 'expires_at' => $now->copy()->addWeek()];
}
DB::table('listings')->insert($offers);
$threads = $members = [];
for ($id = 1; $id <= 1003; $id++) {
    $listing = $id > 1000 ? 51 : ($id - 1) % 50 + 1;
    $buyer = $id > 1000 ? 200 + $id - 1000 : 20 + intdiv($id - 1, 50);
    $seller = $listing <= 25 || $listing === 51 ? 1 : 2;
    $date = $now->copy()->subSeconds(1004 - $id);
    $threads[] = ['id' => $id, 'public_id' => '0C'.str_pad((string) $id, 24, '0', STR_PAD_LEFT),
        'listing_id' => $listing, 'listing_title' => 'Próba warszawskiego serwisu '.$listing,
        'initiator_id' => $buyer, 'owner_id' => $seller, 'activity_at' => $date, 'created_at' => $date];
    foreach ([$buyer, $seller] as $user) {
        $members[] = ['thread_id' => $id, 'user_id' => $user, 'activity_at' => $date];
    }
}
foreach (array_chunk($threads, 300) as $chunk) {
    DB::table('message_threads')->insert($chunk);
}
foreach (array_chunk($members, 400) as $chunk) {
    DB::table('message_members')->insert($chunk);
}
DB::statement('CREATE TABLE benchmark_digits (digit INT PRIMARY KEY)');
DB::statement('INSERT INTO benchmark_digits VALUES (0),(1),(2),(3),(4),(5),(6),(7),(8),(9)');

$session = static function (int $id) use ($app): array {
    $actor = User::query()->findOrFail($id);
    $store = $app->make('session')->driver();
    $store->setId(Str::random(40));
    $store->start();
    Auth::forgetGuards();
    Auth::login($actor);
    $store->put('identity.version', $actor->auth_version);
    $store->save();
    $crypt = $app->make('encrypter');
    $name = $store->getName();
    $cookie = $crypt->encrypt(CookieValuePrefix::create($name,$crypt->getKey()).$store->getId(), false);

    return [[$name => $cookie], $store->token()];
};
$viewer = $session(1);
$sender = [$session(201), $session(202), $session(203)];
$parallelUsers = [$session(1), $session(1), $session(1), $session(1)];
$queryTimes = [];
DB::listen(static function (QueryExecuted $event) use (&$queryTimes): void {
    $queryTimes[] = (float) $event->time;
});
$versions = ['php' => PHP_VERSION, 'mysql' => DB::selectOne('SELECT VERSION() AS version')->version];
$results = [];
$previous = 0;
$thread = '0C'.str_pad('1', 24, '0', STR_PAD_LEFT);
$requestCounter = 0;
$invoke = static function (string $path, string $method, array $parameters, array $security, bool $isJson)
    use ($app, &$requestCounter): array {
    [$cookies, $token] = $security;
    Auth::forgetGuards();
    $request = Request::create('http://localhost'.$path,$method,$parameters,$cookies,server:[
        'HTTP_USER_AGENT' => 'MessagingBenchmark',
        'HTTP_ACCEPT' => $isJson ? 'application/json' : 'text/html',
        'HTTP_X_CSRF_TOKEN' => $token,
        'REMOTE_ADDR' => sprintf('198.18.%d.%d',intdiv($requestCounter,250),$requestCounter++ % 250 + 1),
    ]);
    $kernel = $app->make(HttpKernel::class);
    $response = $kernel->handle($request);
    if ($response->getStatusCode() !== 200) {
        throw new RuntimeException("HTTP {$response->getStatusCode()} w scenariuszu $path.");
    }

    return [$kernel, $request, $response];
};
$limits = getenv('WU07_BENCH_LARGE') === '1' ? [10000,100000,1000000] : [10000,100000];
foreach ($limits as $group => $limit) {
    $started = hrtime(true);
    DB::statement("INSERT INTO messages (thread_id,position,sender_id,client_key,request_hash,body,created_at)
        SELECT t.id,FLOOR(source.n/1000)+1,IF(MOD(source.n,7)<3,t.owner_id,t.initiator_id),
            CONCAT('00000000-0000-4000-8000-',LPAD(source.n,12,'0')),SHA2(source.n,256),
            CONCAT(IF(MOD(source.n,53)=0,'Regeneracja','Naprawa lokalna'),' dziękujemy za zapytanie numer ',source.n),
            UTC_TIMESTAMP()-INTERVAL (1200-FLOOR(source.n/1000)) MINUTE
        FROM (SELECT a.digit+b.digit*10+c.digit*100+d.digit*1000+e.digit*10000+f.digit*100000 AS n
         FROM benchmark_digits a CROSS JOIN benchmark_digits b CROSS JOIN benchmark_digits c
         CROSS JOIN benchmark_digits d CROSS JOIN benchmark_digits e CROSS JOIN benchmark_digits f) source
        JOIN message_threads t ON t.id=MOD(source.n,1000)+1 WHERE source.n>=? AND source.n<?",[$previous,$limit]);
    DB::table('message_threads')->where('id','<=',1000)->update(['last_position'=>intdiv($limit,1000)]);
    DB::table('message_members')->where('thread_id','<=',1000)->update(['read_position'=>intdiv($limit,1000)-2,'unread_count'=>2]);
    DB::statement("INSERT IGNORE INTO notifications (public_id,user_id,type,event_key,in_app,created_at)
        SELECT CONCAT('0D', LPAD(m.id,24,'0')),IF(MOD(m.id,2)=0,1,2),'favorite.status',CONCAT('bench:',m.id),1,UTC_TIMESTAMP()
        FROM messages m WHERE m.thread_id<=1000 AND MOD(m.id,20)=0 AND m.id > ?",
        [(int) ($results[$group - 1]['last_id'] ?? 0)]);
    DB::select('ANALYZE TABLE messages, message_members, notifications');
    $ingest = round((hrtime(true)-$started)/1000000,2);
    $previous = $limit;
    $lastId = DB::table('messages')->max('id');
    $writing = '0C'.str_pad((string) (1001+$group),24,'0',STR_PAD_LEFT);
    $paths = [
        'skrzynka' => ['/konto/wiadomosci', false],
        'rozmowa' => ["/konto/wiadomosci/$thread", false],
        'odswiezanie' => ["/konto/wiadomosci/$thread/nowe?after=".(intdiv($limit, 1000)-2), true],
        'wysylanie' => ["/konto/wiadomosci/$writing/wyslij", true],
        'liczniki' => ['/konto/wiadomosci/liczniki', true],
        'powiadomienia' => ['/konto/powiadomienia', false],
        'szukanie' => ['/konto/wiadomosci?q=Regeneracja', false],
    ];
    $sample = [];
    foreach ($paths as $label => [$path, $json]) {
        $values = [];
        for ($rep = 0; $rep < $sampleCount; $rep++) {
            $sending = $label === 'wysylanie';
            $params = $sending ? ['body'=>'Odpowiedź w próbie syntetycznej '.$rep,'key'=>(string) Str::uuid()] : [];
            $queryTimes = [];
            memory_reset_peak_usage();
            $cpuBefore = getrusage();
            $begin = hrtime(true);
            [$kernel, $request, $response] = $invoke($path, $sending ? 'POST' : 'GET', $params, $sending ? $sender[$group] : $viewer, $json);
            $cpuAfter = getrusage();
            $cpu = static fn (array $usage): float => 1000*($usage['ru_utime.tv_sec']+$usage['ru_stime.tv_sec'])
                + ($usage['ru_utime.tv_usec']+$usage['ru_stime.tv_usec'])/1000;
            $values[] = ['request_ms' => round((hrtime(true)-$begin)/1000000,2), 'sql_ms' => round(array_sum($queryTimes),2),
                'queries' => count($queryTimes), 'cpu_ms' => round($cpu($cpuAfter)-$cpu($cpuBefore),2),
                'peak_mib' => round(memory_get_peak_usage(true)/1048576,2), 'response_bytes' => strlen((string) $response->getContent())];
            $kernel->terminate($request,$response);
        }
        $median = [];
        foreach (array_keys($values[0]) as $metric) {
            $distribution = array_column($values,$metric);
            sort($distribution,SORT_NUMERIC);
            $median[$metric] = round(($distribution[intdiv($sampleCount-1,2)]+$distribution[intdiv($sampleCount,2)])/2,2);
        }
        $times = array_column($values,'request_ms');
        sort($times,SORT_NUMERIC);
        $sample[$label] = ['samples'=>$sampleCount,'median'=>$median,'max_ms'=>max($times)];
        if ($sampleCount >= 20) {
            $sample[$label]['p95_ms'] = $times[(int) ceil($sampleCount*.95)-1];
        }
    }
    $plans = [];
    foreach ([
        'cursor' => ['SELECT position,body FROM messages WHERE thread_id=1 AND position>? ORDER BY position LIMIT 11',[intdiv($limit,1000)-2]],
        'inbox' => ['SELECT thread_id,activity_at FROM message_members WHERE user_id=1 AND archived_at IS NULL ORDER BY activity_at DESC,thread_id DESC LIMIT 17',[]],
    ] as $key=>[$query,$args]) {
        $plans[$key] = ['explain'=>DB::select('EXPLAIN '.$query,$args),'actual'=>DB::selectOne('EXPLAIN ANALYZE '.$query,$args)->EXPLAIN];
    }
    $parallel = null;
    if (function_exists('pcntl_fork')) {
        DB::disconnect();
        $begin = hrtime(true);
        $children = [];
        foreach ($parallelUsers as $participant) {
            $pid = pcntl_fork();
            if ($pid === 0) {
                DB::purge();
                $invoke($paths['odswiezanie'][0],'GET',[],$participant,true);
                exit(0);
            }
            if ($pid > 0) {
                $children[] = $pid;
            }
        }
        $ok = 0;
        foreach ($children as $pid) {
            pcntl_waitpid($pid,$status);
            $ok += pcntl_wifexited($status) && pcntl_wexitstatus($status) === 0 ? 1 : 0;
        }
        if ($ok !== 4) {
            throw new RuntimeException('Nie wszystkie równoczesne żądania zakończyły się poprawnie.');
        }
        $parallel = ['requests'=>$ok,'wall_ms'=>round((hrtime(true)-$begin)/1000000,2)];
    }
    $results[] = ['rows'=>$limit,'ingest_ms'=>$ingest,'last_id'=>$lastId,'scenarios'=>$sample,'plans'=>$plans,'parallel'=>$parallel];
    fwrite(STDERR,"Zmierzono $limit wiadomości.\n");
}
echo json_encode($versions+['results'=>$results],JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)."\n";
