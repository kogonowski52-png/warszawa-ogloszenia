<?php

use App\Modules\Finance\Finance;
use App\Modules\Listings\Listing;
use App\Modules\Monetization\PromotionInventory;
use App\Modules\Monetization\SubscriptionReports;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;

require dirname(__DIR__).'/portal/vendor/autoload.php';
$app = require dirname(__DIR__).'/portal/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (! $app->environment('testing') || config('database.connections.mysql.database') !== 'wu10_benchmark'
    || DB::table('mon_promotions')->exists() || DB::table('company_sites')->exists() || DB::table('listings')->exists()) {
    throw new RuntimeException('Wymagana izolowana baza benchmarku Etapu 11 bez ogłoszeń, firm i promocji.');
}

$actor = DB::table('users')->where('email', 'benchmark-finanse@example.test')->value('id');
$category = DB::table('categories')->where('slug', 'elektrycy')->value('id');
$location = DB::table('locations')->where('slug', 'mokotow')->value('id');
$today = now('Europe/Warsaw')->format('Y-m');
DB::statement("INSERT INTO listings (id,public_id,owner_id,category_id,location_id,title,description,kind,status,visibility,slug,published_at,expires_at,created_at,updated_at)
    SELECT n, CONCAT('0E',LPAD(n,24,'0')), ?,?,?, CONCAT('Elektryk na Mokotowie ',n), 'Opis syntetyczny', 'service', 'published','public',
    CONCAT('elektryk-',n), UTC_TIMESTAMP()-INTERVAL 1 DAY, UTC_TIMESTAMP()+INTERVAL 1 MONTH, UTC_TIMESTAMP(),UTC_TIMESTAMP()
    FROM finance_bench_numbers WHERE n<=10000", [$actor, $category, $location]);
DB::statement("INSERT INTO mon_promotions (id,public_id,source_key,authority_id,listing_id,variant,duration_hours,state,starts_at,ends_at,created_at,category_id,location_id)
    SELECT n,CONCAT('0F',LPAD(n,24,'0')),CONCAT('perf:active:',n),?,n,'combo',168,'running',UTC_TIMESTAMP()-INTERVAL 1 DAY,
    UTC_TIMESTAMP()+INTERVAL 6 DAY,UTC_TIMESTAMP(),?,? FROM finance_bench_numbers WHERE n<=10000", [$actor, $category, $location]);
DB::statement("INSERT INTO mon_promotion_slots (promotion_id,surface,rotation,category_id,location_id)
    SELECT p.id,'search',CRC32(p.public_id),p.category_id,p.location_id FROM mon_promotions p WHERE state='running'");

$collecting = false;
$queries = [];
DB::listen(function (QueryExecuted $query) use (&$collecting, &$queries): void {
    if ($collecting) {
        $queries[] = (float) $query->time;
    }
});
$measure = static function (callable $work) use (&$collecting, &$queries): array {
    $observations = [];
    for ($i = 0; $i < 20; $i++) {
        $queries = [];
        $collecting = true;
        memory_reset_peak_usage();
        $cpu = static fn (array $usage): float => 1000 * ($usage['ru_utime.tv_sec'] + $usage['ru_stime.tv_sec'])
            + ($usage['ru_utime.tv_usec'] + $usage['ru_stime.tv_usec']) / 1000;
        $before = getrusage();
        $start = hrtime(true);
        $work();
        $collecting = false;
        $observations[] = ['elapsed_ms' => (hrtime(true) - $start) / 1e6, 'sql_ms' => array_sum($queries),
            'queries' => count($queries), 'cpu_ms' => $cpu(getrusage()) - $cpu($before), 'peak_mib' => memory_get_peak_usage(true) / 1048576];
    }
    $median = $p95 = [];
    foreach (array_keys($observations[0]) as $field) {
        $values = array_column($observations, $field);
        sort($values, SORT_NUMERIC);
        $median[$field] = round(($values[9] + $values[10]) / 2, 2);
        $p95[$field] = round($values[18], 2);
    }

    return ['samples' => count($observations), 'median' => $median, 'p95' => $p95];
};

$previous = 0;
$promotions = [];
foreach ([0, 100000, 500000] as $history) {
    $load = hrtime(true);
    for ($offset = $previous; $offset < $history; $offset += 10000) {
        DB::statement("INSERT INTO mon_promotions (public_id,source_key,authority_id,listing_id,variant,duration_hours,state,starts_at,ends_at,created_at)
            SELECT CONCAT('0G',LPAD(n,24,'0')),CONCAT('perf:ended:',n),?,1+MOD(n,10000),'combo',168,'ended',
            UTC_TIMESTAMP()-INTERVAL 90 DAY, UTC_TIMESTAMP()-INTERVAL 83 DAY,UTC_TIMESTAMP()-INTERVAL 90 DAY
            FROM finance_bench_numbers WHERE n>? AND n<=?", [$actor, $offset, $offset + 10000]);
    }
    $scenes = [
        'selection' => $measure(static function () use ($category, $location): void {
            $matching = Listing::publicCatalog()->where('status', 'published')->where('category_id', $category)->where('location_id', $location);
            if (PromotionInventory::select($matching, 'listings', ['search'], [$category], [$location])->count() !== 3) {
                throw new RuntimeException('Nieprawidłowa pula emisji.');
            }
        }),
        'wallet' => $measure(fn () => DB::table('mon_promotions')->where('authority_id', $actor)->latest('id')->limit(20)->get()),
    ];
    $promotions[] = ['active' => 10000, 'historical' => $history, 'load_and_measure_ms' => round((hrtime(true) - $load) / 1e6, 2), 'scenarios' => $scenes];
    $previous = $history;
}

$previous = 0;
$subscriptions = [];
foreach ([10000, 100000] as $scale) {
    $load = hrtime(true);
    for ($offset = $previous; $offset < $scale; $offset += 10000) {
        DB::statement("INSERT INTO company_sites (id,public_id,owner_id,nip,registry,slug,name,state,draft_data,public_data,category_id,location_id,search_text,created_at,updated_at)
            SELECT n,CONCAT('0H',LPAD(n,24,'0')),?,LPAD(n,10,'0'),'{}',CONCAT('firma-',n),CONCAT('Firma ',n),'published','{}','{}',?,?,'firma syntetyczna',
            UTC_TIMESTAMP(),UTC_TIMESTAMP() FROM finance_bench_numbers WHERE n>? AND n<=?", [$actor, $category, $location, $offset, $offset + 10000]);
        DB::statement("INSERT INTO company_grants (company_id,tier,actor_id,reason,starts_at,ends_at,finance_item_id,origin,term_days)
            SELECT i.order_id,'business',?,'Pomiar',UTC_TIMESTAMP()-INTERVAL 1 DAY,UTC_TIMESTAMP()+INTERVAL 29 DAY,i.id,'subscription',30
            FROM finance_items i WHERE i.order_id>? AND i.order_id<=?", [$actor, $offset, $offset + 10000]);
    }
    $subscriptions[] = ['active' => $scale, 'load_ms' => round((hrtime(true) - $load) / 1e6, 2),
        'report' => $measure(fn () => SubscriptionReports::forMonth('AUTOMATED_TEST', $today))];
    $previous = $scale;
}
echo Finance::json(['promotions' => $promotions, 'subscriptions' => $subscriptions, 'external_network' => false])."\n";
