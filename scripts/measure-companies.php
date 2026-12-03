<?php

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
if (! $app->environment('testing') || config('database.connections.mysql.database') !== 'wu08_benchmark'
    || DB::table('company_sites')->exists() || DB::table('users')->exists()) {
    throw new RuntimeException('Wymagana pusta izolowana baza wu08_benchmark.');
}

$maxSize = (int) (getenv('WU08_BENCH_MAX') ?: 100_000);
$scales = array_values(array_filter([1000, 10000, 50000, 100000], static fn (int $scale): bool => $scale <= $maxSize));
if ($scales === []) {
    throw new InvalidArgumentException('Maksymalna skala musi wynosić co najmniej 1000 firm.');
}
config(['cache.default' => 'array', 'portal.seo.index' => false, 'search.maps.enabled' => true]);
$category = DB::table('categories')->where('slug', 'elektrycy')->value('id');
$location = DB::table('locations')->where('slug', 'mokotow')->value('id');

DB::statement('CREATE TABLE benchmark_digits (digit INT PRIMARY KEY)');
DB::statement('INSERT INTO benchmark_digits VALUES (0),(1),(2),(3),(4),(5),(6),(7),(8),(9)');
DB::statement('CREATE TABLE benchmark_numbers (n INT PRIMARY KEY)');
DB::statement("INSERT INTO benchmark_numbers
    SELECT 1+a.digit+b.digit*10+c.digit*100+d.digit*1000+e.digit*10000
    FROM benchmark_digits a CROSS JOIN benchmark_digits b CROSS JOIN benchmark_digits c
    CROSS JOIN benchmark_digits d CROSS JOIN benchmark_digits e");
DB::statement("INSERT INTO users (id,public_id,name,email,email_verified_at)
    SELECT 100000+n,CONCAT('0A',LPAD(n,24,'0')),CONCAT('Recenzent ',n),CONCAT('recenzent-',n,'@example.test'),UTC_TIMESTAMP()
    FROM benchmark_numbers WHERE n<=18");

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

    return [$name => $crypt->encrypt(CookieValuePrefix::create($name, $crypt->getKey()).$store->getId(), false)];
};

$queryTimes = [];
DB::listen(static function (QueryExecuted $event) use (&$queryTimes): void {
    $queryTimes[] = (float) $event->time;
});
$versions = ['php' => PHP_VERSION, 'mysql' => DB::selectOne('SELECT VERSION() AS version')->version];
$counter = 0;
$invoke = static function (string $path, array $cookies = [], bool $json = false) use ($app, &$counter, &$queryTimes): array {
    Auth::forgetGuards();
    $request = Request::create('http://localhost'.$path, 'GET', cookies: $cookies, server: [
        'HTTP_USER_AGENT' => 'CompanyDirectoryBenchmark',
        'HTTP_ACCEPT' => $json ? 'application/json' : 'text/html',
        'REMOTE_ADDR' => sprintf('198.18.%d.%d', intdiv($counter, 250) % 255, $counter++ % 250 + 1),
    ]);
    $kernel = $app->make(HttpKernel::class);
    $queryTimes = [];
    memory_reset_peak_usage();
    $before = getrusage();
    $start = hrtime(true);
    $response = $kernel->handle($request);
    $cpu = static fn (array $usage): float => 1000 * ($usage['ru_utime.tv_sec'] + $usage['ru_stime.tv_sec'])
        + ($usage['ru_utime.tv_usec'] + $usage['ru_stime.tv_usec']) / 1000;
    $result = ['request_ms' => round((hrtime(true) - $start) / 1000000, 2), 'sql_ms' => round(array_sum($queryTimes), 2),
        'queries' => count($queryTimes), 'cpu_ms' => round($cpu(getrusage()) - $cpu($before), 2),
        'peak_mib' => round(memory_get_peak_usage(true) / 1048576, 2), 'response_bytes' => strlen((string) $response->getContent())];
    $kernel->terminate($request, $response);
    if ($response->getStatusCode() !== 200) {
        throw new RuntimeException("HTTP {$response->getStatusCode()} w scenariuszu $path.");
    }

    return $result;
};
$summarize = static function (array $samples): array {
    $size = count($samples);
    $median = $p95 = [];
    foreach (array_keys($samples[0]) as $metric) {
        $values = array_column($samples, $metric);
        sort($values, SORT_NUMERIC);
        $median[$metric] = round(($values[intdiv($size - 1, 2)] + $values[intdiv($size, 2)]) / 2, 2);
        $p95[$metric] = $values[(int) ceil($size * .95) - 1];
    }

    return ['samples' => $size, 'median' => $median, 'p95' => $p95];
};

$previous = 0;
$results = [];
$publicId = '0B'.str_pad('1', 24, '0', STR_PAD_LEFT);
$slug = 'serwis-1-'.$publicId;
$entryId = '0C'.str_pad('4', 24, '0', STR_PAD_LEFT);
foreach ($scales as $scale) {
    $ingestStart = hrtime(true);
    DB::statement("INSERT INTO users (id,public_id,name,email,email_verified_at,account_type)
        SELECT n,CONCAT('0A',LPAD(n+100000,24,'0')),CONCAT('Właściciel ',n),CONCAT('firma-',n,'@example.test'),UTC_TIMESTAMP(),'company'
        FROM benchmark_numbers WHERE n>? AND n<=?", [$previous, $scale]);
    DB::statement("INSERT INTO company_sites
        (id,public_id,owner_id,nip,registry,slug,name,state,draft_data,public_data,category_id,location_id,lat,lng,published_at,
         rating_count,rating_total,rating_rank,rating_summary,verified_until,has_phone,has_website,has_portfolio,search_text,created_at,updated_at)
        SELECT n,CONCAT('0B',LPAD(n,24,'0')),n,LPAD(n,10,'0'),JSON_OBJECT(),CONCAT('serwis-',n),CONCAT('Warszawski serwis ',n),
         'published',JSON_OBJECT(),JSON_OBJECT('description','Opis usługi i zakres realizacji w warszawskiej dzielnicy Mokotów.',
           'phone','48123456789','website','https://firma.example.test','hours_mode','always'),
         ?,?,52.19+MOD(n,300)*0.00015,20.98+MOD(n,450)*0.00015,UTC_TIMESTAMP()-INTERVAL MOD(n,1000) MINUTE,
         2+MOD(n,5),4*(2+MOD(n,5)),3.6,JSON_OBJECT('distribution',JSON_OBJECT('4',2+MOD(n,5)),'answered',1),
         IF(MOD(n,5)=0,UTC_TIMESTAMP()+INTERVAL 30 DAY,NULL),MOD(n,3)<>0,MOD(n,7)<>0,TRUE,
         IF(MOD(n,13)=0,'renowacja zabytkowej lampy instalacja', 'serwis instalacji lokalne oswietlenie'),UTC_TIMESTAMP(),UTC_TIMESTAMP()
        FROM benchmark_numbers WHERE n>? AND n<=?", [$category, $location, $previous, $scale]);
    DB::statement("INSERT INTO company_topics SELECT id,category_id FROM company_sites WHERE id>? AND id<=?", [$previous, $scale]);
    DB::statement("INSERT INTO company_areas SELECT id,location_id FROM company_sites WHERE id>? AND id<=?", [$previous, $scale]);
    DB::statement("INSERT INTO company_entries (id,public_id,company_id,kind,title,draft_data,public_data,category_id,location_id,created_at,updated_at)
        SELECT (c.id-1)*4+d.digit,CONCAT('0C',LPAD((c.id-1)*4+d.digit,24,'0')),c.id,
            IF(d.digit=4,'project','service'),IF(d.digit=4,'Warszawska realizacja','Usługa serwisowa'),JSON_OBJECT(),
            JSON_OBJECT('title',IF(d.digit=4,'Warszawska realizacja','Usługa serwisowa'),'description','Syntetyczny przykładowy zakres prac.',
                'price_mode','from','price_grosze',45000,'category_id',c.category_id,'location_id',c.location_id),
            c.category_id,c.location_id,UTC_TIMESTAMP(),UTC_TIMESTAMP()
        FROM company_sites c JOIN benchmark_digits d ON d.digit BETWEEN 1 AND 4 WHERE c.id>? AND c.id<=?", [$previous, $scale]);
    DB::statement("INSERT INTO company_assets (public_id,company_id,entry_id,uploader_id,kind,label,position,public_label,public_position,
        file_key,bytes,width,height,created_at,published_at)
        SELECT CONCAT('0D',LPAD((c.id-1)*3+d.digit,24,'0')),c.id,IF(d.digit=1,NULL,c.id*4),c.owner_id,
            IF(d.digit=1,'logo','entry'),'other',d.digit,'other',d.digit,MD5(CONCAT(c.id,':',d.digit)),24000,300,200,
            UTC_TIMESTAMP(),UTC_TIMESTAMP()
        FROM company_sites c JOIN benchmark_digits d ON d.digit BETWEEN 1 AND 3 WHERE c.id>? AND c.id<=?", [$previous, $scale]);
    DB::statement("INSERT INTO company_reviews (public_id,company_id,user_id,basis,state,rating,body,scores,fingerprint,created_at,updated_at,published_at,answer)
        SELECT CONCAT('0E',LPAD((c.id-1)*6+d.digit,24,'0')),c.id,100000+d.digit,'account','published',4,
            'Opis doświadczenia w syntetycznej próbie obciążenia katalogu.',JSON_OBJECT('quality',4),SHA2(CONCAT(c.id,':',d.digit),256),
            UTC_TIMESTAMP(),UTC_TIMESTAMP(),UTC_TIMESTAMP()-INTERVAL d.digit DAY,IF(d.digit=1,'Odpowiedź w próbie.',NULL)
        FROM company_sites c JOIN benchmark_digits d ON d.digit BETWEEN 1 AND c.rating_count WHERE c.id>? AND c.id<=?", [$previous, $scale]);
    if ($previous === 0) {
        DB::statement("INSERT INTO company_daily_metrics(company_id,day,kind,total)
            SELECT 1,UTC_DATE()-INTERVAL n DAY,'profile',MOD(n,11)+1 FROM benchmark_numbers WHERE n<=180");
        DB::statement("INSERT INTO company_reviews (public_id,company_id,user_id,basis,state,rating,body,scores,fingerprint,created_at,updated_at,published_at)
            SELECT CONCAT('0F',LPAD(n,24,'0')),1,100000+n,'account','published',4,
                'Dłuższa lista opinii w syntetycznej próbie.',JSON_OBJECT('quality',4),SHA2(CONCAT('extra:',n),256),
                UTC_TIMESTAMP(),UTC_TIMESTAMP(),UTC_TIMESTAMP()-INTERVAL n DAY FROM benchmark_numbers WHERE n BETWEEN 7 AND 18");
        DB::table('company_sites')->where('id', 1)->update(['rating_count' => 15, 'rating_total' => 60]);
        $expectedCursor = DB::table('company_reviews')->where('company_id', 1)->orderByDesc('published_at')->orderByDesc('id')
            ->offset(7)->first(['id', 'published_at']);
        $cursor = (new Illuminate\Pagination\Cursor(['r.published_at' => $expectedCursor->published_at, 'r.id' => $expectedCursor->id]))->encode();
        $owner = $session(1);
    }
    DB::select('ANALYZE TABLE company_sites, company_entries, company_reviews, company_assets, company_topics');
    $ingest = round((hrtime(true) - $ingestStart) / 1000000, 2);
    $paths = [
        'directory' => ['/firmy'],
        'search' => ['/firmy?q=renowacja+lampy'],
        'filters' => ['/firmy?kategoria=elektrycy&lokalizacja=mokotow&promien=15&ocena=4&telefon=1&portfolio=1&zweryfikowane=1&sortuj=rating'],
        'profile' => ["/firmy/$slug"],
        'reviews' => ["/firmy/$slug?opinie=$cursor"],
        'portfolio' => ["/firmy/$slug/realizacja/$entryId"],
        'map' => ['/firmy/mapa?south=52.17&north=52.27&west=20.96&east=21.11', [], true],
        'business' => ["/konto/biznes/$publicId", $owner],
        'statistics' => ["/konto/biznes/$publicId/statystyki", $owner],
    ];
    $scenarioResults = [];
    foreach ($paths as $label => $arguments) {
        $invoke(...$arguments);
        $samples = [];
        for ($rep = 0; $rep < 20; $rep++) {
            $samples[] = $invoke(...$arguments);
        }
        $scenarioResults[$label] = $summarize($samples);
    }
    $parallel = null;
    if (function_exists('pcntl_fork')) {
        DB::disconnect();
        $start = hrtime(true);
        $workers = [];
        foreach (['search', 'filters', 'profile', 'map'] as $label) {
            $file = tempnam(sys_get_temp_dir(), 'wu08-bench-');
            $pid = pcntl_fork();
            if ($pid === 0) {
                DB::purge();
                file_put_contents($file, json_encode($invoke(...$paths[$label]), JSON_THROW_ON_ERROR));
                exit(0);
            }
            if ($pid < 0) {
                unlink($file);
                throw new RuntimeException('Nie można uruchomić równoczesnej próby.');
            }
            $workers[$pid] = [$label, $file];
        }
        $metrics = [];
        foreach ($workers as $pid => [$label, $file]) {
            pcntl_waitpid($pid, $status);
            $payload = file_get_contents($file);
            unlink($file);
            if (! pcntl_wifexited($status) || pcntl_wexitstatus($status) !== 0) {
                throw new RuntimeException("Błąd równoczesnego żądania $label.");
            }
            $metrics[$label] = json_decode($payload, true, flags: JSON_THROW_ON_ERROR);
        }
        $parallel = ['requests' => count($workers), 'wall_ms' => round((hrtime(true) - $start) / 1000000, 2), 'metrics' => $metrics];
    }
    $results[] = ['companies' => $scale, 'entries' => 4 * $scale, 'photos' => 3 * $scale,
        'reviews' => DB::table('company_reviews')->count(), 'ingest_ms' => $ingest, 'scenarios' => $scenarioResults, 'parallel' => $parallel];
    $previous = $scale;
    fwrite(STDERR, "Zmierzono $scale firm.\n");
}
echo json_encode($versions + ['results' => $results], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)."\n";
