<?php

use App\Modules\Finance\Finance;
use App\Modules\Finance\FinanceWork;
use App\Modules\GuestPublications\GuestSettings;
use App\Modules\GuestPublications\GuestOwner;
use App\Modules\GuestPublications\GuestAccess;
use App\Modules\Identity\Role;
use App\Modules\Identity\Totp;
use App\Modules\Listings\ListingDrafts;
use App\Modules\Listings\Listing;
use App\Modules\Users\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

require getcwd().'/vendor/autoload.php';
$app = require getcwd().'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (PHP_SAPI !== 'cli' || ! $app->environment('testing') || Finance::mode() !== 'AUTOMATED_TEST'
    || ! str_starts_with((string) config('database.connections.mysql.database'), 'wu14_1_')
    || parse_url((string) config('app.url'), PHP_URL_HOST) !== '127.0.0.1') {
    throw new RuntimeException('Wymagana odizolowana baza odbioru i kontrolowany tryb testowy.');
}

$action = $argv[1] ?? '';
if ($action === 'settings') {
    DB::table('guest_publication_settings')->where('id', 1)->update([
        'options' => json_encode(array_replace(GuestSettings::DEFAULTS, ['payments' => true]), JSON_THROW_ON_ERROR),
    ]);
    exit;
}
if ($action === 'work') {
    app(FinanceWork::class)->tick(hrtime(true) + 10_000_000_000, 30);
    exit;
}
if ($action === 'old-link') {
    $item = Listing::query()->where('public_id', $argv[2])->firstOrFail();
    $owner = GuestOwner::findOrFail($item->guest_owner_id);
    GuestAccess::issue($owner, 'manage', 'listing:'.$item->id);
    exit;
}
if ($action === 'race') {
    $email = 'rownolegle-'.Str::lower(Str::random(8)).'@example.test';
    $owner = GuestAccess::address($email);
    $owner->forceFill(['email_verified_at' => now()])->save();
    $settings = array_replace(GuestSettings::get(), ['daily' => 1]);
    DB::table('guest_publication_settings')->where('id', 1)->update(['options' => json_encode($settings, JSON_THROW_ON_ERROR)]);
    $drafts = [];
    foreach ([1, 2] as $i) {
        $draft = app(ListingDrafts::class)->create($owner, [
            'category_id' => (int) DB::table('categories')->where('slug', 'uslugi')->value('id'),
            'location_id' => (int) DB::table('locations')->where('slug', 'mokotow')->value('id'),
            'kind' => 'service', 'price_mode' => 'quote', 'visibility' => 'public', 'guest_contact_name' => 'Laboratorium',
            'title' => 'Próba równoległej publikacji '.$i, 'description' => 'Przygotowanie naprawy i sprawdzenie urządzenia przez specjalistę.',
            'parameters' => ['service_type' => 'Montaż i naprawa'],
        ], (string) Str::ulid(), 9);
        $draft->forceFill(['guest_verified_at' => now(), 'status' => 'approved', 'moderation_status' => 'approved'])->save();
        $drafts[] = $draft->public_id;
    }
    GuestAccess::issue($owner, 'recover', 'mailbox');
    echo json_encode(['email' => $email, 'drafts' => $drafts], JSON_THROW_ON_ERROR);
    exit;
}
if ($action === 'evidence') {
    $item = DB::table('finance_orders')->where('public_id', $argv[2])->firstOrFail();
    $payment = DB::table('finance_payments')->where('order_id', $item->id)->firstOrFail();
    $itemIds = DB::table('finance_items')->where('order_id', $item->id)->select('id');
    $body = Finance::json(['reference' => $payment->reference, 'remote_id' => $payment->remote_id,
        'gross' => $payment->gross, 'currency' => $payment->currency]);
    echo json_encode([
        'state' => $item->status,
        'promotions' => DB::table('mon_promotions')->whereIn('finance_item_id', $itemIds)->count(),
        'webhook' => $body,
        'signature' => hash_hmac('sha256', $body, (string) config('finance.test_key')),
    ], JSON_THROW_ON_ERROR);
    exit;
}
if ($action !== 'seed') {
    throw new RuntimeException('Nieznana operacja fixture.');
}
$account = static function (string $role, string $address): array {
    $pwd = 'Test-'.Str::random(26).'!7';
    $secret = $role === 'administrator' ? app(Totp::class)->secret() : null;
    $user = User::forceCreate([
        'name' => $role === 'firma' ? 'Wykonawca testowy' : 'Moderator testowy', 'email' => $address, 'password' => $pwd,
        'email_verified_at' => now(), 'account_type' => $role === 'firma' ? 'company' : 'private',
        'two_factor_secret' => $secret,
    ]);
    $user->roles()->attach(Role::query()->where('slug', $role)->firstOrFail());

    return [$user, ['email' => $address, 'password' => $pwd, 'secret' => $secret]];
};
[$operator, $admin] = $account('administrator', 'moderator-stage-14-1@example.test');
[$entrepreneur, $business] = $account('firma', 'firma-stage-14-1@example.test');
$category = (int) DB::table('categories')->where('slug', 'montaz-ogrodzen')->value('id');
$location = DB::table('locations')->where('slug', 'mokotow')->firstOrFail();
$company = (string) Str::ulid();
$site = DB::table('company_sites')->insertGetId([
    'public_id' => $company, 'owner_id' => $entrepreneur->id, 'nip' => '9918002307',
    'name' => 'Warsztat Testowy', 'slug' => 'warsztat-testowy', 'state' => 'published',
    'registry' => '{}', 'draft_data' => '{}', 'public_data' => '{}', 'search_text' => 'warsztat',
    'category_id' => $category, 'location_id' => $location->id, 'verified_until' => now()->addMonth(),
    'published_at' => now(), 'created_at' => now(), 'updated_at' => now(),
]);
DB::table('company_topics')->insert(['company_id' => $site, 'category_id' => $category]);
DB::table('finance_sellers')->insert([
    'effective_at' => now()->subDay(), 'created_by' => $operator->id, 'approved_by' => $operator->id, 'approved_at' => now(),
    'profile_cipher' => Finance::seal([
        'environment' => 'AUTOMATED_TEST', 'name' => 'Sprzedawca testowy', 'nip' => '9918002307', 'line' => 'Laboratorium 10',
        'postal' => '00-010', 'city' => 'Warszawa', 'vat' => 'active', 'invoice' => 'both', 'ksef' => 'none',
        'bank' => str_repeat('0', 26), 'contact' => 'test@example.test',
        'terms_version' => 'test-14.1', 'terms_url' => route('guest.terms'),
    ]),
]);
$tax = DB::table('finance_tax_rates')->insertGetId(['code' => '23', 'basis_points' => 2300, 'effective_at' => now()->subDay()]);
$sku = 'listing-highlight-7d';
$product = DB::table('finance_products')->where('sku', $sku)->firstOrFail();
DB::table('finance_products')->where('id', $product->id)->update(['state' => 'active']);
DB::table('finance_prices')->insert(['product_id' => $product->id, 'tax_id' => $tax, 'gross' => 1230, 'starts_at' => now()->subDay()]);
DB::table('guest_publication_settings')->where('id', 1)->update([
    'options' => json_encode(array_replace(GuestSettings::DEFAULTS, ['payments' => true]), JSON_THROW_ON_ERROR),
]);

echo json_encode(['admin' => $admin, 'business' => $business, 'company' => $company, 'sku' => $sku], JSON_THROW_ON_ERROR);
