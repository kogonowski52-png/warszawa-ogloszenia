<?php

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

$folder = '/var/www/warszawa-private';
require $folder.'/vendor/autoload.php';
$app = require $folder.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (PHP_SAPI !== 'cli' || ! $app->environment('testing') || config('database.connections.mysql.database') !== 'wu_adsense_ui'
    || config('adsense.live_approved') || ! config('adsense.test_enabled')) {
    exit(1);
}
switch ($argv[1] ?? '') {
    case 'seed':
        DB::table('adsense_routes')->where('route', 'home')->update(['enabled' => true]);
        $slot = DB::table('ad_placements')->where('code', 'home')->value('id');
        DB::table('adsense_placements')->where('placement_id', $slot)->update(['enabled' => true, 'unit' => '42']);
        DB::table('adsense_settings')->where('id', 1)->update(['mode' => 'test']);
        break;
    case 'empty':
        DB::table('adsense_placements')->update(['unit' => null]);
        break;
    case 'unit':
        $slot = DB::table('ad_placements')->where('code', 'home')->value('id');
        DB::table('adsense_placements')->where('placement_id', $slot)->update(['unit' => '42']);
        break;
    case 'off':
        DB::table('adsense_settings')->where('id', 1)->update(['mode' => 'off']);
        break;
    case 'test':
        DB::table('adsense_settings')->where('id', 1)->update(['mode' => 'test']);
        break;
    case 'live':
        DB::table('adsense_settings')->where('id', 1)->update(['mode' => 'live', 'publisher' => 'pub-1234567890123456']);
        break;
    default:
        exit(1);
}
