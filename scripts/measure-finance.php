<?php

use App\Modules\Finance\Finance;
use App\Modules\Finance\Refunds;
use App\Modules\Finance\Reports;
use App\Modules\Monetization\FinancialRollups;
use App\Modules\Users\User;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

require dirname(__DIR__).'/portal/vendor/autoload.php';
$app = require dirname(__DIR__).'/portal/bootstrap/app.php';
$app->make(ConsoleKernel::class)->bootstrap();
if (! $app->environment('testing') || config('database.connections.mysql.database') !== 'wu10_benchmark'
    || DB::table('finance_orders')->exists() || DB::table('users')->exists()) {
    throw new RuntimeException('Wymagana pusta izolowana baza wu10_benchmark.');
}
$key = bin2hex(random_bytes(32));
config(['finance.mode' => 'AUTOMATED_TEST', 'finance.test_key' => $key, 'cache.default' => 'array']);
$limit = (int) (getenv('WU10_BENCH_MAX') ?: 500000);
$scales = array_values(array_filter([10000, 100000, 500000], static fn (int $scale): bool => $scale <= $limit));
if ($scales === []) {
    throw new RuntimeException('Minimalna skala wynosi 10 tys. zamówień.');
}
$actor = User::forceCreate(['name' => 'Konto syntetyczne', 'email' => 'benchmark-finanse@example.test', 'email_verified_at' => now()]);
$tax = DB::table('finance_tax_rates')->insertGetId(['code' => '23', 'basis_points' => 2300, 'effective_at' => '2025-01-01']);
$product = DB::table('finance_products')->where('sku', 'publication')->value('id');
$price = DB::table('finance_prices')->insertGetId(['product_id' => $product, 'tax_id' => $tax, 'gross' => 1230, 'starts_at' => '2025-01-01']);
$serialized = Finance::seal(['synthetic' => true]);
DB::statement('CREATE TABLE finance_bench_digits (digit INT PRIMARY KEY) ENGINE=InnoDB');
DB::statement('INSERT INTO finance_bench_digits VALUES (0),(1),(2),(3),(4),(5),(6),(7),(8),(9)');
DB::statement('CREATE TABLE finance_bench_numbers (n INT PRIMARY KEY) ENGINE=InnoDB');
DB::statement('INSERT INTO finance_bench_numbers SELECT 1+a.digit+10*b.digit+100*c.digit+1000*d.digit+10000*e.digit+100000*f.digit
 FROM finance_bench_digits a CROSS JOIN finance_bench_digits b CROSS JOIN finance_bench_digits c
 CROSS JOIN finance_bench_digits d CROSS JOIN finance_bench_digits e CROSS JOIN finance_bench_digits f WHERE f.digit<5');

$measuring = false;
$sql = [];
DB::listen(static function (QueryExecuted $event) use (&$sql, &$measuring): void {
    if ($measuring) {
        $sql[] = (float) $event->time;
    }
});
$sample = static function (callable $action) use (&$measuring, &$sql): array {
    $sql = [];
    $measuring = true;
    memory_reset_peak_usage();
    $cpu = static fn (array $usage): float => 1000 * ($usage['ru_utime.tv_sec'] + $usage['ru_stime.tv_sec'])
        + ($usage['ru_utime.tv_usec'] + $usage['ru_stime.tv_usec']) / 1000;
    $before = getrusage();
    $start = hrtime(true);
    $action();
    $measuring = false;

    return ['elapsed_ms' => round((hrtime(true) - $start) / 1e6, 2), 'sql_ms' => round(array_sum($sql), 2),
        'queries' => count($sql), 'cpu_ms' => round($cpu(getrusage()) - $cpu($before), 2), 'peak_mib' => round(memory_get_peak_usage(true) / 1048576, 2)];
};
$summary = static function (array $samples): array {
    $median = $p95 = [];
    $count = count($samples);
    foreach (array_keys($samples[0]) as $metric) {
        $series = array_column($samples, $metric);
        sort($series, SORT_NUMERIC);
        $median[$metric] = round(($series[intdiv($count - 1, 2)] + $series[intdiv($count, 2)]) / 2, 2);
        $p95[$metric] = $series[(int) ceil(.95 * $count) - 1];
    }

    return ['samples' => $count, 'median' => $median, 'p95' => $p95];
};

$previous = 0;
$out = [];
foreach ($scales as $scale) {
    $load = hrtime(true);
    for ($first = $previous; $first < $scale; $first += 10000) {
        $last = min($first + 10000, $scale);
        DB::statement("INSERT INTO finance_orders (id,public_id,number,user_id,checkout_key,checkout_hash,mode,status,delivery_status,
            net,tax,gross,discount,buyer_cipher,seller_cipher,terms,created_at,expires_at,paid_at)
            SELECT n,CONCAT('0A',LPAD(n,24,'0')),CONCAT('BENCH-',n),?,UUID(),REPEAT('b',64),'AUTOMATED_TEST','fulfilled','done',
            1000,230,1230,0,?,?,'{}',DATE_SUB('2026-12-01', INTERVAL MOD(n,720) HOUR), '2026-12-02',
            DATE_SUB('2026-12-01', INTERVAL MOD(n,720) HOUR) FROM finance_bench_numbers WHERE n>? AND n<=?",
            [$actor->id, $serialized, $serialized, $first, $last]);
        DB::statement("INSERT INTO finance_items (order_id,product_id,price_id,tax_id,sku,name,product_version,quantity,unit_gross,discount,
            tax_code,tax_basis_points,net,tax,gross,delivery) SELECT n,?,?,?,'publication','Publikacja',1,1,1230,0,'23',2300,1000,230,1230,'{}'
            FROM finance_bench_numbers WHERE n>? AND n<=?", [$product, $price, $tax, $first, $last]);
        DB::statement("INSERT INTO finance_payments (id,reference,order_id,provider,merchant,mode,remote_id,state,gross,currency,created_at,captured_at)
            SELECT id,CONCAT('0B',LPAD(id,24,'0')),id,'test','automated-test','AUTOMATED_TEST',CONCAT('PAY-',id),'captured',1230,'PLN',created_at,paid_at
            FROM finance_orders WHERE id>? AND id<=?", [$first, $last]);
        DB::statement('UPDATE finance_orders SET captured_payment_id=id WHERE id>? AND id<=?', [$first, $last]);
        DB::statement("INSERT INTO finance_documents (public_id,order_id,payment_id,kind,number,issue_key,snapshot_cipher,net,tax,gross,issued_on)
            SELECT CONCAT('0C',LPAD(id,24,'0')),id,id,'invoice',CONCAT('TEST-BENCH-',id),CONCAT('bench:',id),?,1000,230,1230,DATE(paid_at)
            FROM finance_orders WHERE id>? AND id<=?", [$serialized, $first, $last]);
        DB::statement("INSERT INTO finance_audit (order_id,event,entity_id,details,created_at)
            SELECT id,'payment.captured',id,'{}',paid_at FROM finance_orders WHERE id>? AND id<=?", [$first, $last]);
        DB::statement("INSERT INTO finance_refunds (public_id,order_id,payment_id,request_key,request_by,reason_cipher,gross,state,two_person,created_at,confirmed_at,total_after)
            SELECT CONCAT('0D',LPAD(id,24,'0')),id,id,UUID(),?,?,123,'confirmed',0,paid_at,paid_at,123
            FROM finance_orders WHERE id>? AND id<=? AND MOD(id,20)=0", [$actor->id, $serialized, $first, $last]);
        DB::statement("UPDATE finance_orders SET refunded=123,status='partially_refunded' WHERE id>? AND id<=? AND MOD(id,20)=0", [$first, $last]);
    }
    $loadMs = round((hrtime(true) - $load) / 1e6, 2);
    $previous = $scale;
    $roller = app(FinancialRollups::class);
    FinancialRollups::rebuild('AUTOMATED_TEST');
    $build = hrtime(true);
    while ($roller->step('AUTOMATED_TEST')) {
    }
    $buildMs = round((hrtime(true) - $build) / 1e6, 2);
    [$from] = FinancialRollups::bounds('2026-11-25');
    [$until] = FinancialRollups::bounds('2026-12-02');
    $reports = app(Reports::class);
    $reference = $reports->sourceSummary('AUTOMATED_TEST', $from, $until);
    $daily = $reports->summary('AUTOMATED_TEST', $from, $until);
    if ($daily['basis'] !== 'daily' || $daily['orders'] !== $reference['orders']
        || serialize($daily['sales']) !== serialize($reference['sales']) || $daily['refunds'] !== $reference['refunds']
        || ! FinancialRollups::verifyDay('AUTOMATED_TEST', '2026-11-28')) {
        throw new RuntimeException('Rozbieżność agregatu finansowego z rejestrem.');
    }
    $scenes = ['dashboard' => [], 'dashboard_source' => [], 'list' => [], 'exports' => [], 'webhook' => []];
    for ($index = 1; $index <= 20; $index++) {
        $scenes['dashboard'][] = $sample(fn () => $reports->summary('AUTOMATED_TEST', $from, $until));
        $scenes['dashboard_source'][] = $sample(fn () => $reports->sourceSummary('AUTOMATED_TEST', $from, $until));
        $scenes['list'][] = $sample(fn () => DB::table('finance_orders')->where('user_id', $actor->id)->where('mode', 'AUTOMATED_TEST')
            ->where('id', '<', $scale - 25 * $index)->latest('id')->limit(25)->get(['public_id', 'status', 'gross', 'created_at']));
        if ($index <= 8) {
            $scenes['exports'][] = $sample(static function (): void {
                $orders = DB::table('finance_orders')->where('mode', 'AUTOMATED_TEST')->where('created_at', '>=', '2026-12-01');
                ob_start(static fn (): string => '', 32768);
                try {
                    Reports::csv('test', $orders, ['number', 'paid_at', 'gross', 'status'])->sendContent();
                } finally {
                    ob_end_clean();
                }
            });
        }
        $scenes['webhook'][] = $sample(static function () use ($key, $app, $index): void {
            $body = Finance::json(['reference' => '0B'.str_pad((string) $index, 24, '0', STR_PAD_LEFT),
                'remote_id' => 'PAY-'.$index, 'gross' => 1230, 'currency' => 'PLN']);
            $request = Request::create('http://localhost/platnosci/powiadomienia/test', 'POST', server: [
                'CONTENT_TYPE' => 'application/json', 'REMOTE_ADDR' => '198.19.1.'.$index,
                'HTTP_X_TEST_SIGNATURE' => hash_hmac('sha256', $body, $key),
            ], content: $body);
            $result = $app->make(HttpKernel::class)->handle($request);
            if ($result->getStatusCode() !== 200) {
                throw new RuntimeException('Webhook benchmarku: '.$result->getStatusCode());
            }
        });
    }
    $codes = [];
    if (function_exists('pcntl_fork')) {
        DB::disconnect();
        $order = $scale - 1;
        for ($count = 0; $count < 4; $count++) {
            $pid = pcntl_fork();
            if ($pid === 0) {
                try {
                    app(Refunds::class)->request($actor, $order, 1000, (string) Str::uuid(), 'Syntetyczny pomiar blokady');
                    exit(0);
                } catch (ValidationException) {
                    exit(2);
                }
            }
            if ($pid < 0) {
                throw new RuntimeException('Nie można uruchomić próby współbieżności.');
            }
        }
        for ($i = 0; $i < 4; $i++) {
            pcntl_wait($result);
            $codes[] = pcntl_wexitstatus($result);
        }
        sort($codes);
        if ($codes !== [0, 2, 2, 2] || (int) DB::table('finance_orders')->where('id', $order)->value('reserved_refund') !== 1000) {
            throw new RuntimeException('Niespójna równoczesna rezerwacja zwrotu.');
        }
    }
    $out[] = ['orders' => $scale, 'load_ms' => $loadMs, 'rollup_rebuild_ms' => $buildMs, 'verified_against_source' => true, 'concurrency' => $codes, 'scenarios' => array_map($summary, $scenes)];
}
echo json_encode(['currency' => 'PLN', 'external_network' => false, 'date_range' => '2026-11-25–2026-12-02 Europe/Warsaw', 'results' => $out], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR)."\n";
