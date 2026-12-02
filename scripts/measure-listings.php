<?php

use App\Modules\Listings\Listing;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

$portal = dirname(__DIR__).'/portal';
require $portal.'/vendor/autoload.php';
$app = require $portal.'/bootstrap/app.php';
$app->make(ConsoleKernel::class)->bootstrap();

if (! $app->environment('testing') || config('database.connections.mysql.database') !== 'wu05_benchmark' || Listing::query()->exists()) {
    throw new RuntimeException('Benchmark requires an empty, dedicated MySQL database wu05_benchmark in the testing environment.');
}

$owners = [];
for ($i = 1; $i <= 100; $i++) {
    $owners[] = ['id' => $i, 'public_id' => '0A'.str_pad((string) $i, 24, '0', STR_PAD_LEFT),
        'name' => 'Użytkownik benchmarku '.$i, 'email' => "benchmark-$i@example.test", 'password' => null, 'email_verified_at' => now()];
}
DB::table('users')->insertOrIgnore($owners);
DB::statement('CREATE TABLE IF NOT EXISTS bench_digits (digit INT PRIMARY KEY)');
DB::statement('INSERT IGNORE INTO bench_digits VALUES (0),(1),(2),(3),(4),(5),(6),(7),(8),(9)');
$districts = DB::table('locations')->where('kind', 'district')->pluck('id')->all();
$categories = DB::table('categories')->orderBy('id')->pluck('id')->all();
$categoryCase = 'ELT(MOD(seq.number, '.count($categories).') + 1, '.implode(',', $categories).')';
$locationCase = 'ELT(MOD(seq.number, '.count($districts).') + 1, '.implode(',', $districts).')';
$phpVersion = PHP_VERSION;
$mysql = DB::selectOne('SELECT VERSION() AS version')->version;
$queryTimes = [];
DB::listen(static function (QueryExecuted $event) use (&$queryTimes): void {
    $queryTimes[] = (float) $event->time;
});
config(['session.driver' => 'portal-database', 'portal.seo.index' => false]);
$previous = 0;
$result = [];
foreach ([10000, 100000] as $limit) {
    $started = hrtime(true);
    DB::statement("INSERT INTO listings
        (public_id,owner_id,category_id,location_id,kind,title,description,price_grosze,status,published_at,expires_at,visibility)
        SELECT CONCAT('0B', LPAD(seq.number, 24, '0')), MOD(seq.number,100)+1, $categoryCase, $locationCase,
        'other', CONCAT('Ogłoszenie benchmarkowe ',seq.number,IF(MOD(seq.number, 4)=0, ' renowacja',' rower')),
        CONCAT('Warszawa, kontrolowany opis oferty katalogowej. Pozycja ', seq.number), 1500+MOD(seq.number*731,200000),
        IF(MOD(seq.number,11)=0,'draft','published'), UTC_TIMESTAMP()-INTERVAL MOD(seq.number,60) DAY,
        UTC_TIMESTAMP()+INTERVAL (1+MOD(seq.number,40)) DAY, IF(MOD(seq.number,13)=0,'unlisted','public')
        FROM (SELECT a.digit + b.digit*10 + c.digit*100 + d.digit*1000 + e.digit*10000 AS number
              FROM bench_digits a CROSS JOIN bench_digits b CROSS JOIN bench_digits c CROSS JOIN bench_digits d CROSS JOIN bench_digits e) seq
        WHERE seq.number >= ? AND seq.number < ?", [$previous, $limit]);
    $seedMs = (hrtime(true) - $started) / 1000000;
    DB::select('ANALYZE TABLE listings');
    $previous = $limit;
    $example = Listing::publicCatalog()->withoutEagerLoads()->orderByDesc('id')->firstOrFail(['public_id', 'slug']);
    $measurements = [];
    foreach (['glowna' => '/', 'szukaj' => '/szukaj?q=renowacja&cena_od=50', 'oferta' => '/oferta/'.$example->public_id.'/'.$example->slug] as $name => $path) {
        $runs = [];
        for ($rep = 0; $rep < 8; $rep++) {
            $queryTimes = [];
            memory_reset_peak_usage();
            $started = hrtime(true);
            $cpuBefore = getrusage();
            $request = Request::create('http://localhost'.$path, server: ['HTTP_USER_AGENT' => 'BenchmarkBrowser']);
            $response = $app->make(HttpKernel::class)->handle($request);
            if ($response->getStatusCode() !== 200) {
                throw new RuntimeException('HTTP '.$response->getStatusCode().' at '.$path);
            }
            $cpuAfter = getrusage();
            $cpu = static fn (array $usage): float => 1000 * ($usage['ru_utime.tv_sec'] + $usage['ru_stime.tv_sec'])
                + ($usage['ru_utime.tv_usec'] + $usage['ru_stime.tv_usec']) / 1000;
            $runs[] = ['request_ms' => round((hrtime(true) - $started) / 1000000, 2), 'sql_ms' => round(array_sum($queryTimes), 2),
                'queries' => count($queryTimes), 'cpu_ms' => round($cpu($cpuAfter) - $cpu($cpuBefore), 2),
                'peak_mib' => round(memory_get_peak_usage(true) / 1048576, 2), 'html_bytes' => strlen((string) $response->getContent())];
            $app->make(HttpKernel::class)->terminate($request, $response);
        }
        usort($runs, static fn (array $a, array $b): int => $a['request_ms'] <=> $b['request_ms']);
        $measurements[$name] = ['median' => $runs[3], 'max_wall_ms' => $runs[7]['request_ms'], 'samples' => count($runs)];
    }
    $result[] = ['rows' => Listing::query()->count(), 'seed_ms' => round($seedMs, 2), 'requests' => $measurements];
}

echo json_encode(['php' => $phpVersion, 'mysql' => $mysql, 'results' => $result], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR)."\n";
