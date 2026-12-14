<?php

use App\Modules\Advertising\AdMedia;
use App\Modules\Finance\Finance;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

$name = 'Pracownia Równa · demo';
$advertiser = DB::table('ad_advertisers')->insertGetId([
    'scope_key' => 'company:'.$companies[0]['id'], 'owner_id' => $business->id, 'company_id' => $companies[0]['id'],
    'public_name' => $name, 'payer_name' => $name, 'terms_version' => 'demo', 'terms_at' => $date,
]);
DB::table('ad_settings')->where('id', 1)->update(['enabled' => true, 'sales_enabled' => false]);
$generation = DB::table('ad_rollup_state')->where('id', 1)->value('generation');
$starts = $date->copy()->subDays(10);
$destination = route('companies.index');
if (! AdMedia::safeUrl($destination) && config('portal.demo')) {
    $destination = 'https://example.com/';
}
foreach ([
    ['Lokalna stolarka na wymiar', 'approved', 'home-between'],
    ['Postaw na lokalną pracownię', 'approved', 'listing-search-native'],
    ['Zabudowy i renowacja · archiwum', 'ended', 'home-between'],
] as [$headline, $state, $slot]) {
    $placement = DB::table('ad_placements')->where('code', $slot)->value('id');
    $id = DB::table('ad_campaigns')->insertGetId([
        'public_id' => (string) Str::ulid(), 'created_by' => $business->id, 'advertiser_id' => $advertiser,
        'name' => $headline, 'model' => 'house', 'sale_mode' => 'rotation',
        'state' => $state === 'ended' ? 'paused' : $state,
        'devices' => '["desktop","tablet","mobile"]', 'targeting' => '{}', 'schedule' => '{}',
        'starts_at' => $starts, 'ends_at' => $state === 'ended' ? $date->copy()->subDay() : $date->copy()->addDays(35),
        'approved_identity' => Finance::json(['name' => $name, 'payer' => $name]),
        'created_at' => $starts, 'updated_at' => $date,
    ]);
    $campaign = DB::table('ad_campaigns')->where('id', $id)->first();
    $creative = AdMedia::upload($campaign, $business, [
        'title' => $headline, 'format' => 'native', 'device' => 'all',
        'description' => 'Zobacz, jak działa katalog warszawskich wykonawców. Materiał demonstracyjny.',
        'destination' => $destination, 'cta' => 'Zobacz firmy', 'alt' => 'Wnętrze demonstracyjnego mieszkania',
    ], $slot === 'home-between' ? new UploadedFile(__DIR__.'/photos/powisle-salon.webp', 'pracownia.webp', 'image/webp', UPLOAD_ERR_OK, true) : null);
    DB::table('ad_creatives')->where('public_id', $creative)->update(['state' => 'approved']);
    DB::table('ad_campaigns')->where('id', $id)->update(['state' => $state]);
    $creativeId = DB::table('ad_creatives')->where('public_id', $creative)->value('id');
    DB::table('ad_campaign_slots')->insert(['campaign_id' => $id, 'placement_id' => $placement]);
    for ($i = 1; $i <= 7; $i++) {
        DB::table('ad_daily')->insert([
            'generation' => $generation, 'campaign_id' => $id, 'creative_id' => $creativeId, 'placement_id' => $placement,
            'category_id' => 0, 'location_id' => 0, 'device' => 'desktop', 'day' => $date->copy()->subDays($i)->toDateString(),
            'loaded' => 80 + $i * 13, 'visible' => 55 + $i * 10, 'clicks' => 2 + $i % 4,
        ]);
    }
}
