<?php

use App\Modules\Advertising\AdBookings;
use App\Modules\Advertising\AdCampaigns;
use App\Modules\Advertising\AdMedia;
use App\Modules\Finance\Finance;
use App\Modules\Listings\Listing;
use App\Modules\Users\User;
use Illuminate\Cookie\CookieValuePrefix;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

$root = '/var/www/warszawa-private';
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (PHP_SAPI !== 'cli' || Finance::mode() !== 'AUTOMATED_TEST' || config('database.connections.mysql.database') !== 'wu_finance_ui') {
    exit(1);
}

$command = $argv[1] ?? '';
$owner = User::query()->where('email', 'finance-buyer@example.test')->firstOrFail();
$other = User::query()->where('email', 'finance-other@example.test')->firstOrFail();
$admin = User::query()->where('email', 'finance-admin@example.test')->firstOrFail();
$category = (int) DB::table('categories')->where('slug', 'ogrodzenia')->value('id');
$location = (int) DB::table('locations')->where('slug', 'mokotow')->value('id');
if ($command === 'sessions') {
    $result = [];
    foreach (['buyer' => $owner, 'other' => $other, 'admin' => $admin] as $role => $actor) {
        Auth::forgetGuards();
        $session = $app->make('session')->driver();
        $session->setId(Str::random(40));
        $session->start();
        Auth::login($actor);
        $session->put(['identity.version' => $actor->auth_version, 'identity.factor' => (bool) $actor->two_factor_secret,
            'identity.confirmed' => time(), 'identity.admin_last' => time()]);
        $session->save();
        $encrypter = $app->make('encrypter');
        $prefix = CookieValuePrefix::create($session->getName(), $encrypter->getKey());
        $result[$role] = ['name' => $session->getName(), 'value' => $encrypter->encrypt($prefix.$session->getId(), false)];
    }
    echo Finance::json($result);
    exit;
}
if ($command === 'banner') {
    [$width, $height] = [(int) $argv[2], (int) $argv[3]];
    if (! in_array([$width, $height], [[970, 250], [728, 90], [320, 100], [300, 250], [600, 400]], true)) {
        exit(1);
    }
    $source = imagecreatefromwebp($root.'/resources/images/warszawa.webp');
    $photo = imagecreatetruecolor($width, $height);
    $crop = min(imagesy($source), (int) round(imagesx($source) * $height / $width));
    $cropWidth = min(imagesx($source), (int) round($crop * $width / $height));
    imagecopyresampled($photo, $source, 0, 0, 0, (int) max(0, (imagesy($source) - $crop) * .5), $width, $height, $cropWidth, $crop);
    imagewebp($photo, null, 86);
    exit;
}
if ($command === 'enable') {
    DB::table('ad_settings')->where('id', 1)->update(['enabled' => $argv[2] === 'yes', 'sales_enabled' => true]);
    exit;
}
if ($command === 'release-cart') {
    $row = DB::table('ad_campaigns')->where('public_id', $argv[2])->firstOrFail();
    AdBookings::releaseCart($row->id, $row->created_by);
    exit;
}
if ($command === 'reschedule-date') {
    $days = max(1, min(7, (int) ($argv[2] ?? 2)));
    echo Finance::json(now('Europe/Warsaw')->addDays($days)->format('Y-m-d\\TH:i'));
    exit;
}
if ($command === 'hold') {
    $row = DB::table('ad_campaigns')->where('public_id', $argv[2])->firstOrFail();
    try {
        $booking = AdBookings::hold($row->id, $row->created_by);
        echo Finance::json(['id' => $booking->id]);
    } catch (ValidationException) {
        echo Finance::json(['id' => null]);
    }
    exit;
}
if (in_array($command, ['state', 'expire', 'arm'], true)) {
    $row = DB::table('ad_campaigns')->where('public_id', $argv[2])->firstOrFail();
    if ($command === 'arm') {
        DB::table('ad_placements')->where('code', 'home-between')->update(['formats' => '["leaderboard","responsive","mobile","native"]']);
        DB::table('ad_campaigns')->where('id', $row->id)->update(['state' => 'approved']);
        exit;
    }
    if ($command === 'expire') {
        DB::table('ad_campaigns')->where('id', $row->id)->update(['starts_at' => now()->subDays(2), 'ends_at' => now()->subSecond()]);
        exit;
    }
    $booking = DB::table('ad_bookings')->where('campaign_id', $row->id)->latest('id')->first();
    $media = DB::table('ad_creatives as m')->join('ad_campaign_creatives as c', 'c.creative_id', '=', 'm.id')
        ->where('c.campaign_id', $row->id)->whereNotNull('m.storage_key')->orderBy('m.id')->value('m.public_id');
    $state = ['id' => $row->id, 'state' => $row->state, 'units' => $row->used_units, 'booking' => $booking?->state,
        'order' => $booking?->order_id, 'media' => $media,
        'events' => DB::table('ad_events')->where('campaign_id', $row->id)->selectRaw('kind, COUNT(*) AS quantity')->groupBy('kind')->pluck('quantity', 'kind')];
    echo Finance::json($state);
    exit;
}
if ($command === 'expire-hold') {
    $order = DB::table('finance_orders')->where('public_id', $argv[2])->firstOrFail();
    DB::table('finance_orders')->where('id', $order->id)->update(['expires_at' => now()->subSecond()]);
    DB::table('ad_bookings')->where('order_id', $order->id)->update(['hold_until' => now()->subSecond()]);
    exit;
}
if ($command === 'rollup') {
    $id = (int) DB::table('ad_campaigns')->where('public_id', $argv[2])->value('id');
    $generation = DB::table('ad_rollup_state')->where('id', 1)->value('generation');
    echo Finance::json(['generation' => $generation, 'events' => (int) DB::table('ad_events')->where('campaign_id', $id)->sum('units'),
        'projected' => (int) DB::table('ad_daily')->where(['generation' => $generation, 'campaign_id' => $id])->sum('units')]);
    exit;
}
if ($command === 'candidate' || $command === 'seed') {
    $new = static function (User $actor, string $name, string $placement, array $fields, bool $house = true) : string {
        $advertiser = AdCampaigns::enroll($actor, ['public_name' => $house ? 'Warszawa Usługi' : 'Warszawskie Ogrodzenia',
            'payer_name' => $house ? 'Warszawa Usługi' : 'Pracownia Ogrodzeń']);
        $id = AdCampaigns::create($actor, $advertiser, $name, $house);
        $campaign = DB::table('ad_campaigns')->where('public_id', $id)->firstOrFail();
        $slot = DB::table('ad_placements')->where('code', $placement)->firstOrFail();
        DB::table('ad_campaign_slots')->insert(['campaign_id' => $campaign->id, 'placement_id' => $slot->id]);
        DB::table('ad_campaigns')->where('id', $campaign->id)->update($fields + [
            'state' => 'approved', 'starts_at' => now()->subMinutes(4)->startOfMinute(), 'ends_at' => now()->subMinutes(4)->startOfMinute()->addDay(),
            'approved_identity' => Finance::json(['name' => $house ? 'Warszawa Usługi' : 'Warszawskie Ogrodzenia',
                'payer' => $house ? 'Warszawa Usługi' : 'Pracownia Ogrodzeń']),
        ]);
        if (! $house) {
            return $id;
        }
        $device = $placement === 'home-mobile' ? 'mobile' : 'all';
        $format = $placement === 'home-mobile' ? 'mobile' : ($placement === 'home' ? 'billboard' : 'native');
        $file = null;
        if ($format !== 'native') {
            $temp = tempnam(sys_get_temp_dir(), 'ad-photo-');
            $size = $format === 'mobile' ? [320, 100] : [970, 250];
            $canvas = imagecreatetruecolor(...$size);
            $source = imagecreatefromwebp('/var/www/warszawa-private/resources/images/warszawa.webp');
            $crop = min(imagesy($source), (int) round(imagesx($source) * $size[1] / $size[0]));
            imagecopyresampled($canvas, $source, 0, 0, 0, (int) max(0, (imagesy($source) - $crop) * .5), ...[...$size, imagesx($source), $crop]);
            imagewebp($canvas, $temp, 92);
            $file = new UploadedFile($temp, 'warszawa.webp', 'image/webp', UPLOAD_ERR_OK, true);
        }
        $creative = AdMedia::upload($campaign, $actor, ['title' => $name, 'format' => $format, 'device' => $device,
            'description' => 'Poznaj miejsca i usługi działające w Twojej dzielnicy.',
            'destination' => 'https://example.com/warszawa', 'alt' => 'Panorama Warszawy', 'cta' => 'Więcej informacji'], $file);
        if ($file) {
            unlink($file->getPathname());
        }
        DB::table('ad_creatives')->where('public_id', $creative)->update(['state' => 'approved']);

        return $id;
    };
    if ($command === 'candidate') {
        $actor = $argv[2] === 'owner' ? $owner : $other;
        echo Finance::json($new($actor, 'Zakup konkurencyjny '.Str::random(4), $argv[3], ['state' => 'submitted', 'sale_mode' => 'exclusive'], false));
        exit;
    }
    if (DB::table('ad_campaigns')->exists()) {
        exit(1);
    }
    $tax = DB::table('finance_tax_rates')->where('code', '23')->value('id');
    foreach (['rotation', 'exclusive'] as $mode) {
        $product = DB::table('finance_products')->insertGetId(['public_id' => (string) Str::ulid(), 'sku' => 'ad-test-'.$mode,
            'name' => $mode === 'exclusive' ? 'Reklama testowa · wyłączność' : 'Reklama testowa · dzień w rotacji',
            'description' => 'Kontrolowana oferta wyłącznie w bazie automatycznych testów.', 'kind' => 'ad_campaign', 'state' => 'active',
            'period_days' => 1, 'delivery' => Finance::json(['model' => 'time', 'sale_mode' => $mode])]);
        DB::table('finance_prices')->insert(['product_id' => $product, 'tax_id' => $tax, 'gross' => 39900, 'starts_at' => now()->subDay()]);
    }
    foreach (['Montaż ogrodzeń na Mokotowie', 'Brama wjazdowa z montażem', 'Ogrodzenia drewniane na zamówienie'] as $name) {
        Listing::forceCreate(['public_id' => (string) Str::ulid(), 'owner_id' => $owner->id, 'category_id' => $category, 'location_id' => $location,
            'kind' => 'service', 'title' => $name, 'slug' => Str::slug($name), 'status' => 'published',
            'published_at' => now()->subDays(2), 'expires_at' => now()->addDays(30), 'price_grosze' => 129900,
            'price_mode' => 'fixed', 'moderation_status' => 'approved', 'description' => 'Pomiar, przygotowanie i montaż w Warszawie. Ustal termin z wykonawcą.']);
    }
    $target = Finance::json(['categories' => [$category], 'locations' => [$location]]);
    $data = ['home' => $new($admin, 'Odkryj Warszawę z bliska', 'home', ['devices' => '["desktop"]']),
        'mobile' => $new($admin, 'Warszawa w Twojej okolicy', 'home-mobile', ['devices' => '["mobile"]']),
        'local' => $new($admin, 'Zobacz usługi w dzielnicach', 'home-local', []),
        'native' => $new($admin, 'Ogrodzenia w Twojej okolicy', 'listing-search-native', ['targeting' => $target]),
        'category' => $new($admin, 'Katalog wykonawców ogrodzeń', 'catalog-category', ['targeting' => Finance::json(['categories' => [$category]])]),
        'place' => $new($admin, 'Sprawdź usługi na Mokotowie', 'catalog-location', ['targeting' => Finance::json(['locations' => [$location]])]),
        'lastUnit' => $new($admin, 'Sprawdź ofertę dzielnicy', 'home-between', ['units' => 1, 'state' => 'paused']), 'category_id' => $category, 'location_id' => $location];
    DB::table('ad_settings')->where('id', 1)->update(['sales_enabled' => true, 'enabled' => false]);
    echo Finance::json($data);
    exit;
}
exit(1);
