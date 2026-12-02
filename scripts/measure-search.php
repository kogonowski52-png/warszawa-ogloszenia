<?php

use App\Modules\Search\SearchCriteria;
use App\Modules\Search\SearchQuery;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

$portal = dirname(__DIR__).'/portal';
require $portal.'/vendor/autoload.php';
$app = require $portal.'/bootstrap/app.php';
$app->make(ConsoleKernel::class)->bootstrap();
if (! $app->environment('testing') || config('database.connections.mysql.database') !== 'wu06_benchmark'
    || DB::table('listings')->exists()) {
    throw new RuntimeException('Wymagana pusta i odizolowana baza wu06_benchmark w środowisku testowym.');
}
config(['session.driver'=>'portal-database','cache.default'=>'array','search.metrics'=>false,'portal.seo.index'=>false]);
$owners = [];
for ($i=1; $i<=100; $i++) {
    $owners[] = ['id'=>$i,'public_id'=>'0A'.str_pad((string) $i,24,'0',STR_PAD_LEFT),
        'name'=>'Czytelnik próby '.$i,'email'=>"catalog-$i@example.test",'email_verified_at'=>now()];
}
DB::table('users')->insert($owners);
DB::statement('CREATE TABLE benchmark_digits (digit INT PRIMARY KEY)');
DB::statement('INSERT INTO benchmark_digits VALUES (0),(1),(2),(3),(4),(5),(6),(7),(8),(9)');
$districts = DB::table('locations')->where('kind','district')->pluck('id')->all();
$categories = DB::table('categories')->whereIn('slug',['elektrycy','mieszkania-na-wynajem','samochody-osobowe','uslugi-remontowe','dom-i-ogrod'])->pluck('id')->all();
$category = 'ELT(MOD(seq.n, '.count($categories).') + 1, '.implode(',', $categories).')';
$location = 'ELT(MOD(seq.n, '.count($districts).') + 1, '.implode(',', $districts).')';
$lookups = [
    'popularne' => ['/szukaj',['q'=>'rower']],
    'fraza_cena' => ['/szukaj',['q'=>'renowacja','cena_od'=>'50']],
    'kategoria_fasety' => ['/szukaj',['kategoria'=>'mieszkania','cena_do'=>2000,'lokalizacja'=>'warszawa']],
    'atrybuty' => ['/szukaj',['kategoria'=>'samochody-osobowe','param'=>['brand'=>['toyota'],'model'=>['corolla'],'year'=>['od'=>2016,'do'=>2024]]]],
    'sortowanie' => ['/szukaj',['kategoria'=>'mieszkania','sortuj'=>'najdrozsze']],
    'geografia' => ['/szukaj',['kategoria'=>'uslugi','lokalizacja'=>'mokotow','promien'=>10,'sortuj'=>'najblizsze']],
    'mapa' => ['/szukaj/mapa',['south'=>52.16,'north'=>52.30,'west'=>20.90,'east'=>21.10,'kategoria'=>'mieszkania']],
    'podpowiedzi' => ['/szukaj/podpowiedzi',['q'=>'piase']],
    'rzadkie' => ['/szukaj',['q'=>'specjalistyczny']],
    'zero' => ['/szukaj',['q'=>'zupelniebrakwpolskimindeksie']],
];
$queryTimes = [];
DB::listen(static function (QueryExecuted $event) use (&$queryTimes): void {
    $queryTimes[] = (float) $event->time;
});
$versions = ['php'=>PHP_VERSION,'mysql'=>DB::selectOne('SELECT VERSION() AS version')->version];
$results = [];
$previous = 0;
$limits = getenv('WU06_BENCH_LARGE') === '1' ? [10000,100000,500000] : [10000,100000];
$requestNumber = 0;
$sampleCount = (int) (getenv('WU06_BENCH_SAMPLES') ?: 12);
foreach ($limits as $limit) {
    $begin = hrtime(true);
    DB::statement("INSERT INTO listings (public_id,owner_id,category_id,location_id,kind,title,slug,description,price_grosze,status,published_at,expires_at,visibility)
        SELECT CONCAT('0B',LPAD(seq.n,24,'0')), MOD(seq.n,100)+1, $category, $location, 'other',
          CONCAT(IF(MOD(seq.n,4)=0,'Renowacja','Rower'),' kontrolowany ',seq.n,IF(MOD(seq.n,101)=0,' specjalistyczny','')),
          CONCAT('kontrola-',seq.n),'Przykładowy opis porównawczy o znanym rozkładzie cen i kategorii.',
          1500+MOD(seq.n*731,200000),IF(MOD(seq.n,11)=0,'draft','published'),
          UTC_TIMESTAMP()-INTERVAL MOD(seq.n,60) DAY,UTC_TIMESTAMP()+INTERVAL 30 DAY,IF(MOD(seq.n,13)=0,'unlisted','public')
        FROM (SELECT a.digit+b.digit*10+c.digit*100+d.digit*1000+e.digit*10000+f.digit*100000 AS n
         FROM benchmark_digits a CROSS JOIN benchmark_digits b CROSS JOIN benchmark_digits c
         CROSS JOIN benchmark_digits d CROSS JOIN benchmark_digits e CROSS JOIN benchmark_digits f) seq
        WHERE seq.n>=? AND seq.n<?", [$previous,$limit]);
    DB::statement("INSERT IGNORE INTO listing_search_documents (listing_id,headline,searchable,revision)
        SELECT listings.id,LOWER(listings.title),CONCAT(listings.title,' ',listings.description,' ',categories.name,' ',locations.name),1
        FROM listings JOIN categories ON categories.id=listings.category_id JOIN locations ON locations.id=listings.location_id
        WHERE listings.id>?", [(int) ($results[array_key_last($results)]['last_id'] ?? 0)]);
    $lastId = (int) DB::table('listings')->max('id');
    $oldId = (int) ($results[array_key_last($results)]['last_id'] ?? 0);
    $residentialId = (int) DB::table('categories')->where('slug','mieszkania-na-wynajem')->value('id');
    $vehicleId = (int) DB::table('categories')->where('slug','samochody-osobowe')->value('id');
    DB::statement("INSERT INTO listing_search_values (listing_id,attribute_key,item_no,exact_value,value_min,value_max)
        SELECT id,'property_heating',0,IF(MOD(id,3)=0,'gas','city'),NULL,NULL FROM listings WHERE category_id=? AND id>?
        UNION ALL SELECT id,'brand',0,IF(MOD(id,3)=0,'volkswagen','toyota'),NULL,NULL FROM listings WHERE category_id=? AND id>?
        UNION ALL SELECT id,'model',0,IF(MOD(id,3)=0,'golf','corolla'),NULL,NULL FROM listings WHERE category_id=? AND id>?
        UNION ALL SELECT id,'year',0,NULL,2000+MOD(id,25),2000+MOD(id,25) FROM listings WHERE category_id=? AND id>?",
        [$residentialId,$oldId,$vehicleId,$oldId,$vehicleId,$oldId,$vehicleId,$oldId]);
    DB::table('listings')->where('id', '>', $oldId)->update(['catalog_index_revision' => 1]);
    DB::select('ANALYZE TABLE listings, listing_search_documents, listing_search_values');
    $ingest = round((hrtime(true)-$begin)/1000000,2);
    $previous = $limit;
    $measurements = [];
    foreach ($lookups as $label=>[$path,$parameters]) {
        $runs = [];
        for ($rep=0;$rep<$sampleCount;$rep++) {
            $queryTimes = [];
            memory_reset_peak_usage();
            $cpuBefore = getrusage();
            $started = hrtime(true);
            $request = Request::create('http://localhost'.$path.'?'.http_build_query($parameters), server:[
                'REMOTE_ADDR'=>sprintf('198.18.%d.%d',intdiv($requestNumber,250),$requestNumber++ % 250 + 1),
                'HTTP_USER_AGENT'=>'CatalogBenchmark','HTTP_ACCEPT'=>str_contains($path,'/szukaj/') ? 'application/json' : 'text/html',
            ]);
            $response = $app->make(HttpKernel::class)->handle($request);
            if ($response->getStatusCode() !== 200) {
                throw new RuntimeException("HTTP {$response->getStatusCode()} w scenariuszu $label.");
            }
            $cpuAfter = getrusage();
            $cpu = static fn (array $usage): float => 1000*($usage['ru_utime.tv_sec']+$usage['ru_stime.tv_sec'])
                + ($usage['ru_utime.tv_usec']+$usage['ru_stime.tv_usec'])/1000;
            $runs[] = ['request_ms'=>round((hrtime(true)-$started)/1000000,2),'sql_ms'=>round(array_sum($queryTimes),2),
                'queries'=>count($queryTimes),'cpu_ms'=>round($cpu($cpuAfter)-$cpu($cpuBefore),2),
                'peak_mib'=>round(memory_get_peak_usage(true)/1048576,2),'response_bytes'=>strlen((string) $response->getContent())];
            $app->make(HttpKernel::class)->terminate($request,$response);
        }
        $median = [];
        foreach (array_keys($runs[0]) as $metric) {
            $values = array_column($runs, $metric);
            sort($values, SORT_NUMERIC);
            $median[$metric] = round(($values[intdiv($sampleCount - 1, 2)] + $values[intdiv($sampleCount, 2)]) / 2, 2);
        }
        $requestTimes = array_column($runs, 'request_ms');
        sort($requestTimes, SORT_NUMERIC);
        $measurements[$label] = ['median'=>$median,'max_ms'=>max($requestTimes),'samples'=>$sampleCount];
        if ($sampleCount >= 20) {
            $measurements[$label]['p95_ms'] = $requestTimes[(int) ceil($sampleCount * .95) - 1];
        }
    }
    $plans = [];
    foreach (['fraza_cena','atrybuty','geografia'] as $label) {
        $criteria = SearchCriteria::parse($lookups[$label][1]);
        $query = $app->make(SearchQuery::class)->matching($criteria)->withoutEagerLoads()->limit(12);
        $app->make(SearchQuery::class)->sort($query,$criteria);
        $plans[$label] = [
            'explain'=>DB::select('EXPLAIN '.$query->toSql(),$query->getBindings()),
            'actual'=>DB::selectOne('EXPLAIN ANALYZE '.$query->toSql(),$query->getBindings())->EXPLAIN,
        ];
    }
    $parallel = null;
    if (function_exists('pcntl_fork')) {
        DB::disconnect();
        $begin = hrtime(true);
        $children = [];
        for ($worker=0;$worker<4;$worker++) {
            $pid = pcntl_fork();
            if ($pid === 0) {
                DB::purge();
                $request = Request::create('http://localhost/szukaj?q=renowacja&cena_od=50',server:['HTTP_USER_AGENT'=>'CatalogBenchmarkParallel']);
                exit($app->make(HttpKernel::class)->handle($request)->getStatusCode() === 200 ? 0 : 1);
            }
            if ($pid > 0) {
                $children[] = $pid;
            }
        }
        $completed = 0;
        foreach ($children as $pid) {
            pcntl_waitpid($pid,$status);
            $completed += pcntl_wifexited($status) && pcntl_wexitstatus($status) === 0 ? 1 : 0;
        }
        if ($completed !== 4) {
            throw new RuntimeException('Nie powiodło się jedno z czterech równoczesnych żądań.');
        }
        $parallel = ['requests'=>$completed,'wall_ms'=>round((hrtime(true)-$begin)/1000000,2)];
    }
    $results[] = ['rows'=>$limit,'last_id'=>$lastId,'ingest_ms'=>$ingest,'scenarios'=>$measurements,
        'plans'=>$plans,'parallel'=>$parallel];
    fwrite(STDERR,"Zestaw $limit zmierzony.\n");
}

echo json_encode($versions + ['results'=>$results], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR)."\n";
