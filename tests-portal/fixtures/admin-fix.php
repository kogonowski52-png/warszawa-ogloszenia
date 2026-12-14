<?php

use App\Modules\Advertising\AdCampaigns;
use App\Modules\Finance\Finance;
use App\Modules\Identity\Totp;
use App\Modules\Listings\Listing;
use App\Modules\Monetization\Promotions;
use App\Modules\Security\AbuseSignals;
use App\Modules\System\QueueHistory;
use App\Modules\System\RecordQueueProbe;
use App\Modules\Users\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;

if (PHP_SAPI !== 'cli') {
    exit(2);
}
require getcwd().'/vendor/autoload.php';
$app = require getcwd().'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$database = config('database.connections.mysql.database');
$scratch = preg_match('/\Awu14_fix_e2e_[0-9]+\z/', $database) === 1;
if (! config('portal.demo') || ! app()->environment('local') || ($database !== 'wu14_warszawa' && ! $scratch)
    || parse_url(config('app.url'), PHP_URL_HOST) !== '127.0.0.1' || Finance::mode() !== 'DISABLED' || config('adsense.live_approved')) {
    throw new RuntimeException('Wymagana odizolowana lokalna baza demonstracyjna i wyłączone integracje.');
}
$window = 770000000;
$number = 'ETAP-14-FIX-FV';
$snapshot = static function () use ($number, $window): array {
    $document = DB::table('finance_documents')->where('number', $number)->firstOrFail();
    $order = DB::table('finance_orders')->where('id', $document->order_id)->firstOrFail();
    $promo = DB::table('mon_promotions')->where('source_key', 'fixture-etap-14-fix')->firstOrFail();
    return ['history' => hash('sha256', serialize([$document, $order])), 'promotion' => [$promo->starts_at, $promo->ends_at],
        'publications' => DB::table('listing_publications')->where('listing_id', $promo->listing_id)->count(),
        'completed_probes' => DB::table('audit_events')->where('event_key', 'queue-probe:'.$window)->count()];
};
$mode = $argv[1] ?? '';
if ($mode === 'snapshot') {
    echo json_encode($snapshot(), JSON_THROW_ON_ERROR);
    exit;
}
if ($mode === 'retention') {
    $id = $argv[2] ?? '';
    DB::table('queue_history')->where(['correlation' => $id, 'job_type' => 'probe', 'state' => 'completed'])
        ->update(['updated_at' => now()->subDays(32)]);
    app(QueueHistory::class)->prune();
    echo (int) DB::table('queue_history_days')->where(['job_type' => 'probe', 'state' => 'completed'])->sum('events');
    exit;
}
if ($mode !== 'seed') {
    exit(2);
}
$account = static function (string $role): array {
    $email = $role.'-fix@example.test';
    $pass = Str::password(25);
    $secret = $role === 'prywatny' ? null : app(Totp::class)->secret();
    $user = User::forceCreate(['name' => 'Konto próby Etapu 14 FIX', 'email' => $email, 'password' => $pass,
        'email_verified_at' => now(), 'two_factor_secret' => $secret]);
    $user->roles()->attach(DB::table('roles')->where('slug', $role)->value('id'));

    return ['email' => $email, 'password' => $pass, 'secret' => $secret, 'id' => $user->id, 'key' => $user->public_id];
};
$admin = $account('superadministrator');
$moderator = $account('moderator');
$advertiser = $account('operator-reklam');
$customer = $account('prywatny');
$owner = User::query()->where('email', 'wystawca@warszawa.preview.test')->first();
if ($owner === null && $scratch) {
    $owner = User::forceCreate(['name' => 'Wystawca próby', 'email' => 'wystawca@warszawa.preview.test',
        'email_verified_at' => now(), 'password' => Str::password(24)]);
}
if ($owner === null) {
    throw new RuntimeException('Brak użytkownika danych demonstracyjnych.');
}
$location = DB::table('locations')->where('slug', 'mokotow')->value('id');
$category = static function (string $slug, bool $required): int {
    $id = DB::table('categories')->insertGetId(['name' => 'Próba '.$slug, 'slug' => $slug, 'created_at' => now(), 'updated_at' => now()]);
    $definition = [['id' => 'fix_type', 'name' => 'Rodzaj testowy', 'required' => $required, 'type' => 'select',
        'options' => ['ok' => 'Zgodny typ'], 'filterable' => true, 'visible' => true, 'order' => 1, 'rules' => []]];
    DB::table('category_listing_rules')->insert(['category_id' => $id, 'policy' => '{"active_limit":100,"free_per_month":50}',
        'definitions' => json_encode($definition, JSON_THROW_ON_ERROR)]);
    return $id;
};
$source = $category('fix-zrodlo', false);
$destination = $category('fix-cel', true);
$offer = static function (string $title, array $parameters, string $status = 'published') use ($owner, $source, $location): Listing {
    return Listing::forceCreate(['owner_id' => $owner->id, 'category_id' => $source, 'public_id' => (string) Str::ulid(),
        'location_id' => $location, 'kind' => 'other', 'title' => $title, 'slug' => Str::slug($title),
        'description' => 'Treść izolowanej próby przenoszenia i utrzymania okresu publikacji ogłoszenia.',
        'price_mode' => 'quote', 'parameters' => $parameters, 'status' => $status,
        'moderation_status' => $status === 'published' ? 'approved' : 'pending',
        'published_at' => $status === 'published' ? now()->subDay() : null, 'expires_at' => now()->addDays(3)]);
};
$good = $offer('Próba zgodnego przeniesienia', ['fix_type' => 'ok']);
$bad = $offer('Próba niezgodnego słownika', ['fix_type' => 'wrong']);
$paid = $offer('Próba opłaconej publikacji', ['fix_type' => 'ok']);
$pending = $offer('Próba decyzji moderatora', ['fix_type' => 'ok'], 'awaiting_moderation');
$sales = DB::table('finance_orders')->where('number', 'DEMO-14-1');
if (! (clone $sales)->exists() && $scratch) {
    DB::table('finance_orders')->insert(['public_id' => (string) Str::ulid(), 'number' => 'DEMO-14-1', 'user_id' => $owner->id,
        'checkout_key' => (string) Str::uuid(), 'checkout_hash' => hash('sha256', 'fixture-etap-14-fix'), 'mode' => 'AUTOMATED_TEST',
        'status' => 'fulfilled', 'delivery_status' => 'done', 'net' => 1000, 'tax' => 230, 'gross' => 1230, 'discount' => 0,
        'buyer_cipher' => Finance::seal(['synthetic' => true]), 'seller_cipher' => Finance::seal(['synthetic' => true]),
        'terms' => '{}', 'created_at' => now()->subDay(), 'paid_at' => now()->subDay(), 'expires_at' => now()]);
}
$sale = $sales->firstOrFail();
$document = (string) Str::ulid();
DB::table('finance_documents')->insert(['public_id' => $document, 'order_id' => $sale->id, 'payment_id' => $sale->captured_payment_id,
    'kind' => 'invoice', 'number' => $number, 'issue_key' => 'fixture-etap-14-fix', 'snapshot_cipher' => Finance::seal(['synthetic' => true]),
    'gross' => $sale->gross, 'tax' => $sale->tax, 'net' => $sale->net, 'issued_on' => now()->toDateString()]);
$grant = DB::table('listing_publication_grants')->insertGetId(['listing_id' => $paid->id, 'user_id' => $owner->id, 'category_id' => $source,
    'kind' => $paid->kind, 'source_reference' => 'fixture-etap-14-fix', 'amount_grosze' => $sale->gross, 'consumed_at' => $paid->published_at,
    'expires_at' => $paid->expires_at]);
DB::table('listing_publications')->insert(['listing_id' => $paid->id, 'user_id' => $owner->id, 'policy_category_id' => $source,
    'kind' => $paid->kind, 'grant_id' => $grant, 'created_at' => $paid->published_at, 'expires_at' => $paid->expires_at]);
Promotions::create('fixture-etap-14-fix', $owner->id, $paid, null, 'highlight', 24, null);
$tax = DB::table('finance_tax_rates')->insertGetId(['code' => 'FIX-VAT', 'basis_points' => 2300, 'effective_at' => now()->subDay()]);
$profile = AdCampaigns::enroll($owner, ['public_name' => 'Próba operatora', 'payer_name' => 'Próba operatora']);
$campaign = AdCampaigns::create($owner, $profile, 'Próba moderacji kampanii');
DB::table('ad_campaigns')->where('public_id', $campaign)->update(['state' => 'submitted']);
$subject = User::forceCreate(['name' => 'Konto w próbie weryfikacji', 'email' => 'pending-risk@example.test', 'password' => Str::password(24)]);
for ($attempt = 0; $attempt < 6; $attempt++) {
    app(AbuseSignals::class)->observe('verification-failure', $subject->public_id, $subject->id);
}
$risk = DB::table('registration_cases')->where('subject_id', $subject->id)->value('public_id');
Queue::connection('database')->push(new RecordQueueProbe($window), '', 'portal-system');
$probe = DB::table('queue_history')->where('job_type', 'probe')->latest('id')->value('correlation');
$failed = (string) Str::uuid();
DB::table('failed_jobs')->insert(['uuid' => $failed, 'connection' => 'database', 'queue' => 'portal-system', 'exception' => 'Syntetyczny przypadek',
    'payload' => json_encode(['displayName' => RecordQueueProbe::class, 'data' => ['commandName' => RecordQueueProbe::class]], JSON_THROW_ON_ERROR), 'failed_at' => now()]);
echo json_encode(compact('admin', 'moderator', 'advertiser', 'customer', 'destination', 'campaign', 'risk', 'probe', 'failed', 'document')
    + ['order' => $sale->public_id, 'paid' => $paid->public_id, 'paidUrl' => $paid->url(), 'valid' => $good->public_id,
        'invalid' => $bad->public_id, 'pending' => $pending->public_id, 'snapshot' => $snapshot(),
        'product' => DB::table('finance_products')->where('kind', 'publication')->value('id'),
        'tax' => $tax,
        'priceDate' => now('Europe/Warsaw')->addDays(3)->format('Y-m-d\TH:i')], JSON_THROW_ON_ERROR);
