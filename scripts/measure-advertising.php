<?php

use App\Modules\Advertising\AdCampaigns;
use App\Modules\Advertising\AdDelivery;
use App\Modules\Advertising\AdEvents;
use App\Modules\Advertising\AdReports;
use App\Modules\Advertising\AdSense\Delivery as AdSenseDelivery;
use App\Modules\Advertising\AdSense\Policy as AdSensePolicy;
use App\Modules\Advertising\AdSense\Privacy;
use App\Modules\Finance\Finance;
use App\Modules\Users\User;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../portal/vendor/autoload.php';
$app = require __DIR__.'/../portal/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (! $app->environment('testing') || config('database.connections.mysql.database') !== 'wu12_benchmark'
    || DB::table('ad_events')->exists() || DB::table('ad_campaigns')->exists()) {
    throw new RuntimeException('Benchmark wymaga pustej, izolowanej bazy wu12_benchmark.');
}

$actor = User::forceCreate(['name' => 'Pomiar reklam', 'email' => 'benchmark@example.test', 'email_verified_at' => now()]);
$advertiser = AdCampaigns::enroll($actor, ['public_name' => 'Warszawa Usługi', 'payer_name' => 'Warszawa Usługi']);
$config = ['portal.features.advertising' => true];
config($config);
DB::table('ad_settings')->where('id', 1)->update(['enabled' => true]);
$liveCodes = ['home', 'home-between', 'home-local'];
foreach ($liveCodes as $code) {
    $id = AdCampaigns::create($actor, $advertiser, 'Scenariusz pomiarowy · '.$code, true);
    $campaign = DB::table('ad_campaigns')->where('public_id', $id)->firstOrFail();
    $slot = DB::table('ad_placements')->where('code', $code)->firstOrFail();
    if ($code !== 'home-local') {
        DB::table('ad_placements')->where('id', $slot->id)->update(['formats' => Finance::json(['native', ...Finance::decode($slot->formats)])]);
    }
    DB::table('ad_campaign_slots')->insert(['campaign_id' => $campaign->id, 'placement_id' => $slot->id]);
    $creative = DB::table('ad_creatives')->insertGetId(['public_id' => (string) Illuminate\Support\Str::ulid(),
        'advertiser_id' => $advertiser, 'format' => 'native', 'device' => 'all', 'state' => 'approved',
        'destination' => 'https://example.com/oferta', 'title' => 'Pomiar emisji w wydzielonej bazie',
        'alt' => 'Próba', 'cta' => 'Sprawdź', 'created_at' => now()]);
    DB::table('ad_campaign_creatives')->insert(['campaign_id' => $campaign->id, 'creative_id' => $creative]);
    DB::table('ad_campaigns')->where('id', $campaign->id)->update(['state' => 'approved', 'starts_at' => now()->subMinute(),
        'approved_identity' => '{"name":"Warszawa Usługi","payer":"Warszawa Usługi"}']);
}

$kernel = $app->make(Kernel::class);
$request = static fn (): Request => Request::create('http://localhost/', server: ['HTTP_USER_AGENT' => 'Mozilla/5.0 Chrome/140.0']);
$browser = $request();
$session = $app->make('session')->driver();
$session->start();
$browser->setLaravelSession($session);
$sql = ['queries' => 0, 'ms' => 0.0];
DB::listen(static function (QueryExecuted $query) use (&$sql): void {
    $sql['queries']++;
    $sql['ms'] += $query->time;
});
$measure = static function (callable $call, int $samples = 25) use (&$sql): array {
    $call();
    $times = $counts = $databaseRuntime = [];
    $startCpu = getrusage();
    for ($index = 0; $index < $samples; $index++) {
        $sql = ['queries' => 0, 'ms' => 0.0];
        $start = hrtime(true);
        $call();
        $times[] = (hrtime(true) - $start) / 1e6;
        $counts[] = $sql['queries'];
        $databaseRuntime[] = $sql['ms'];
    }
    sort($times);
    sort($databaseRuntime);
    $rusage = getrusage();
    $cpu = static fn (array $data): int => (int) (($data['ru_utime.tv_sec'] + $data['ru_stime.tv_sec']) * 1_000_000 + $data['ru_utime.tv_usec'] + $data['ru_stime.tv_usec']);

    return ['samples' => $samples, 'median_ms' => round($times[intdiv($samples, 2)], 3),
        'p95_ms' => round($times[(int) ceil($samples * .95) - 1], 3),
        'median_sql_ms' => round($databaseRuntime[intdiv($samples, 2)], 3),
        'p95_sql_ms' => round($databaseRuntime[(int) ceil($samples * .95) - 1], 3),
        'max_queries' => max($counts), 'mean_cpu_ms' => round(($cpu($rusage) - $cpu($startCpu)) / 1000 / $samples, 3),
        'peak_memory_mib' => round(memory_get_peak_usage(true) / 1024 / 1024, 2)];
};

$digits = implode(' UNION ALL ', array_map(fn (int $number): string => 'SELECT '.$number.' AS n', range(0, 9)));
DB::unprepared("CREATE TEMPORARY TABLE wu12_sequence AS WITH digits AS ($digits) SELECT one.n+10*two.n+100*three.n+1000*four.n AS seq FROM digits one CROSS JOIN digits two CROSS JOIN digits three CROSS JOIN digits four");
$home = static function () use ($kernel, $request): int {
    $req = $request();
    $response = $kernel->handle($req);
    if ($response->getStatusCode() !== 200) {
        throw new RuntimeException('Strona główna zwróciła '.$response->getStatusCode());
    }
    $kernel->terminate($req, $response);

    return strlen($response->getContent());
};
$campaignResults = [];
$old = 0;
$homeSlots = DB::table('ad_placements')->whereIn('code', $liveCodes)->orderBy('id')->pluck('id')->all();
foreach ([1000, 10000, 100000] as $count) {
    $left = $count - $old;
    while ($left > 0) {
        $rows = min($left, 10000);
        $cursor = (int) DB::table('ad_campaigns')->max('id');
        DB::insert("INSERT INTO ad_campaigns (public_id,advertiser_id,created_by,name,model,sale_mode,state,devices,targeting,schedule,starts_at,ends_at,created_at,updated_at)
            SELECT LPAD(CONV(seq+?,10,32),26,'0'), ?, ?, 'Archiwum benchmarku', 'time','rotation','ended','[\"desktop\"]',
            JSON_OBJECT('categories',JSON_ARRAY(seq MOD 120 + 1)), '{}', UTC_TIMESTAMP()-INTERVAL 90 DAY, UTC_TIMESTAMP()-INTERVAL 60 DAY, UTC_TIMESTAMP(), UTC_TIMESTAMP()
            FROM wu12_sequence WHERE seq < ?", [$old + 1, $advertiser, $actor->id, $rows]);
        DB::insert('INSERT INTO ad_campaign_slots (campaign_id,placement_id)
            SELECT id, ELT((id MOD 3)+1,?,?,?) FROM ad_campaigns WHERE id > ?', [...$homeSlots, $cursor]);
        $old += $rows;
        $left -= $rows;
    }
    DB::select('ANALYZE TABLE ad_campaigns, ad_campaign_slots');
    $campaignResults[] = ['historical_campaigns' => $count, 'active_campaigns' => 3,
        'batch' => $measure(fn () => app(AdDelivery::class)->batch($browser, $liveCodes)),
        'advertiser_panel_read' => $measure(fn () => DB::table('ad_campaigns')->where('advertiser_id', $advertiser)->orderByDesc('id')->limit(15)->get())];
}
DB::table('ad_settings')->where('id', 1)->update(['enabled' => false]);
$pageWithout = $measure($home);
$withoutSize = $home();
DB::table('ad_settings')->where('id', 1)->update(['enabled' => true]);
$pageWith = $measure($home);
$withSize = $home();

config(['adsense.test_enabled' => true]);
DB::table('adsense_settings')->where('id', 1)->update(['mode' => 'test', 'fallback_order' => 'adsense_first']);
DB::table('adsense_routes')->where('route', 'home')->update(['enabled' => true]);
DB::table('adsense_placements')->whereIn('placement_id', $homeSlots)->update(['enabled' => true, 'unit' => '1']);
$senseBrowser = static function (bool $consent) use ($request, $session): Request {
    $probe = $request();
    $probe->setLaravelSession($session);
    $probe->setRouteResolver(fn () => app('router')->getRoutes()->getByName('home'));
    $probe->cookies->set('warszawa_uslugi_privacy', Finance::json(['version' => 1, 'ads' => $consent]));

    return $probe;
};
$consentCheck = $measure(fn () => Privacy::choices($senseBrowser(true)));
$policyCheck = $measure(fn () => AdSensePolicy::allowed('home', null, []));
$selection = $measure(fn () => app(AdSenseDelivery::class)->candidate($senseBrowser(true), 'home', [], null));
$rejected = $measure(fn () => app(AdSenseDelivery::class)->candidate($senseBrowser(false), 'home', [], null));

$first = app(AdDelivery::class)->batch($browser, ['home-local'])['home-local'];
$row = $first['campaign'];
$slot = $first['placement'];
$creative = $first['creative'];
$loaded = $measure(function () use ($browser): void {
    $item = app(AdDelivery::class)->batch($browser, ['home-local'])['home-local'];
    $ticket = AdDelivery::readTicket($item['token']);
    app(AdEvents::class)->record($browser, $ticket, 'loaded');
    DB::table('ad_events')->where('token_id', $ticket['id'])->delete();
});
$clicks = $measure(function () use ($browser): void {
    $item = app(AdDelivery::class)->batch($browser, ['home-local'])['home-local'];
    $ticket = AdDelivery::readTicket($item['token']);
    app(AdEvents::class)->record($browser, $ticket, 'click');
    DB::table('ad_events')->where('token_id', $ticket['id'])->delete();
});
$visible = $measure(function () use ($browser): void {
    $item = app(AdDelivery::class)->batch($browser, ['home-local'])['home-local'];
    $ticket = AdDelivery::readTicket($item['token']);
    app(AdEvents::class)->record($browser, $ticket, 'loaded');
    DB::table('ad_events')->where('token_id', $ticket['id'])->update(['created_at' => now()->subSeconds(2)]);
    if (! app(AdEvents::class)->record($browser, $ticket, 'visible')) {
        throw new RuntimeException('Zdarzenie testowe nie przeszło kwalifikacji.');
    }
    DB::table('ad_events')->where('token_id', $ticket['id'])->delete();
});
$eventCount = filter_var(getenv('WU12_BENCH_EVENTS') ?: '1000000', FILTER_VALIDATE_INT);
if (! in_array($eventCount, [10000, 1000000, 10000000], true)) {
    throw new RuntimeException('Wolumen benchmarku powinien wynosić 10 tys., 1 mln lub 10 mln zdarzeń.');
}
$started = hrtime(true);
$paidCampaign = DB::table('ad_campaigns')->where('model', 'time')->min('id');
for ($offset = 0; $offset < $eventCount; $offset += 10000) {
    DB::insert("INSERT INTO ad_events (token_id,campaign_id,placement_id,creative_id,day,device,category_id,location_id,kind,units,cost_milli_grosze,created_at)
        SELECT LPAD(CONV(seq+?,10,32),26,'0'), IF(seq MOD 2=0,?,?), ?, ?, CURRENT_DATE-INTERVAL (100+seq MOD 30) DAY,
        ELT(seq MOD 3+1,'desktop','tablet','mobile'),seq MOD 23,seq MOD 29,ELT(seq MOD 9+1,'visible','loaded','loaded','visible','click','visible','loaded','invalid','visible'),
        seq MOD 9 IN (0,3,5,8),IF(seq MOD 2=1 AND seq MOD 9 IN (0,3,5,8),3,0),UTC_TIMESTAMP() FROM wu12_sequence",
        [$offset + 1, $row->id, $paidCampaign, $slot->id, $creative->id]);
}
$seeding = round((hrtime(true) - $started) / 1e9, 3);
$aggregateWindow = $measure(fn () => AdReports::step(), 25);
$start = hrtime(true);
while (AdReports::step(1000)) {
}
$aggregateSeconds = round((hrtime(true) - $start) / 1e9, 3);
$state = DB::table('ad_rollup_state')->where('id', 1)->firstOrFail();
$range = ['from' => now('Europe/Warsaw')->subDays(132)->toDateString(), 'until' => now('Europe/Warsaw')->addDay()->toDateString()];
$report = $measure(fn () => AdReports::totals(AdReports::query($state, $range, $row->id)));
$all = $measure(fn () => AdReports::totals(AdReports::query($state, $range, null)));
$projected = AdReports::totals(AdReports::query($state, $range, null));
$real = (int) DB::table('ad_events')->sum('units');
if ($projected['units'] !== $real) {
    throw new RuntimeException('Rozbieżność rejestru i agregatu benchmarku.');
}
DB::select('ANALYZE TABLE ad_campaigns, ad_events, ad_daily, ad_daily_archive');
DB::statement('SET SESSION information_schema_stats_expiry = 0');
$storage = static fn (): array => DB::select("SELECT table_name, data_length+index_length AS bytes FROM information_schema.tables
    WHERE table_schema=DATABASE() AND table_name IN ('ad_campaigns','ad_events','ad_daily','ad_daily_archive')");
$tables = $storage();
$archiveWindow = $measure(fn () => AdReports::archive(90), 25);
$pending = (int) DB::table('ad_events')->where('campaign_id', $row->id)->count();
$start = hrtime(true);
$archiveCpu = getrusage();
while (AdReports::archive(90, 1000) > 0) {
}
$archiveSeconds = round((hrtime(true) - $start) / 1e9, 3);
$cpuTime = static fn (array $usage): float => $usage['ru_utime.tv_sec'] + $usage['ru_stime.tv_sec']
    + ($usage['ru_utime.tv_usec'] + $usage['ru_stime.tv_usec']) / 1e6;
$archiveCpuSeconds = round($cpuTime(getrusage()) - $cpuTime($archiveCpu), 3);
$retained = DB::table('ad_events')->count();
$after = AdReports::totals(AdReports::query($state, $range, null));
if ($after !== $projected || $retained !== intdiv($eventCount, 2)) {
    throw new RuntimeException('Retencja zmieniła raport lub usunęła rekord kampanii płatnej.');
}
AdReports::startRebuild();
$rebuildStart = hrtime(true);
while (AdReports::step(1000)) {
}
$rebuilt = AdReports::totals(AdReports::query(DB::table('ad_rollup_state')->where('id', 1)->firstOrFail(), $range, null));
if ($rebuilt !== $projected) {
    throw new RuntimeException('Odbudowa po retencji zmieniła raport.');
}
DB::select('ANALYZE TABLE ad_events, ad_daily_archive');
echo json_encode(['mysql' => DB::selectOne('SELECT VERSION() AS version')->version, 'php' => PHP_VERSION,
    'campaigns' => $campaignResults, 'events' => $eventCount, 'dataset_seed_seconds' => $seeding, 'event_tables_bytes' => $tables,
    'home_without_ads' => $pageWithout + ['body_bytes' => $withoutSize], 'home_with_ads' => $pageWith + ['body_bytes' => $withSize],
    'home_median_overhead_ms' => round($pageWith['median_ms'] - $pageWithout['median_ms'], 3),
    'loaded_event' => $loaded, 'qualified_view_and_limit' => $visible, 'click_event' => $clicks, 'aggregate_250' => $aggregateWindow,
    'aggregate_remaining_seconds_at_1000' => $aggregateSeconds,
    'advertiser_report' => $report, 'admin_report' => $all, 'qualified_projection' => $real,
    'adsense_local_selection' => $selection, 'adsense_denied' => $rejected, 'privacy_choice' => $consentCheck, 'route_policy' => $policyCheck,
    'retention' => ['sample_400' => $archiveWindow, 'remaining_before_batch_1000' => $pending,
        'remaining_seconds_at_1000' => $archiveSeconds, 'cpu_seconds_at_1000' => $archiveCpuSeconds,
        'archived' => $eventCount - $retained, 'retained' => $retained, 'tables_after_bytes' => $storage(),
        'aggregates_before' => $projected, 'aggregates_after' => $after, 'aggregates_rebuilt' => $rebuilt,
        'rebuild_seconds_at_1000' => round((hrtime(true) - $rebuildStart) / 1e9, 3)]], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR).PHP_EOL;
