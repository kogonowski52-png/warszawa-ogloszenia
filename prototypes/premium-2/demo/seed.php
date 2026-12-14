<?php

use App\Modules\Companies\CompanyData;
use App\Modules\Companies\CompanyReviews;
use App\Modules\Finance\Finance;
use App\Modules\Identity\Role;
use App\Modules\Identity\Totp;
use App\Modules\Listings\Listing;
use App\Modules\Listings\ListingImage;
use App\Modules\Messaging\Conversations;
use App\Modules\Monetization\Promotions;
use App\Modules\Security\SafeImageEncoder;
use App\Modules\Users\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

if (PHP_SAPI !== 'cli') {
    exit(1);
}

$private = getcwd();
require $private.'/vendor/autoload.php';
$app = require $private.'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$stage14 = config('database.connections.mysql.database') === 'wu14_warszawa';
if (! $app->environment('local') || ! in_array(config('database.connections.mysql.database'), ['wu_premium_review', 'wu14_warszawa'], true)
    || Finance::mode() !== 'DISABLED' || config('adsense.live_approved') || config('adsense.test_enabled')
    || DB::table('users')->when($stage14, fn ($query) => $query->where('email', 'not like', '%@warszawa.preview.test'))->exists()
    || DB::table('listings')->when($stage14, fn ($query) => $query->where('status', '<>', 'awaiting_moderation'))->exists()) {
    throw new RuntimeException('Katalog demonstracyjny wymaga pustej, izolowanej bazy podglądu z wyłączonymi integracjami.');
}

function photo(string $source, string $bucket, array $sizes): array
{
    static $prepared = [];
    $folder = storage_path('app/private/'.$bucket);
    if (! isset($prepared[$bucket][$source])) {
        return $prepared[$bucket][$source] = app(SafeImageEncoder::class)->encode(
            $source, 'image/webp', $folder, $sizes, 4800, 10_000_000, 84,
        );
    }

    $reference = $prepared[$bucket][$source];
    $key = bin2hex(random_bytes(16));
    $shard = $folder.'/'.substr($key, 0, 2);
    if (! is_dir($shard)) {
        mkdir($shard, 0775, true);
    }
    foreach ($sizes as $size) {
        $from = $folder.'/'.substr($reference['file_key'], 0, 2).'/'.$reference['file_key'].'-'.$size.'.webp';
        $to = $shard.'/'.$key.'-'.$size.'.webp';
        if (! link($from, $to)) {
            throw new RuntimeException('Nie zapisano wariantu zdjęcia demonstracyjnego.');
        }
    }

    return ['file_key' => $key] + $reference;
}

function createAccount(string $name, string $email, string $role, bool $visible = false): User
{
    static $roleIds;
    $roleIds ??= Role::query()->pluck('id', 'slug');
    $password = Str::password(24);
    $factor = $role === 'administrator' ? app(Totp::class)->secret() : null;
    $user = User::forceCreate([
        'name' => $name, 'email' => $email, 'password' => $password, 'email_verified_at' => now(),
        'account_type' => $role === 'firma' ? 'company' : 'private',
        'two_factor_secret' => $factor,
    ]);
    $user->roles()->attach($roleIds->get($role));
    if ($visible) {
        fwrite(STDOUT, $name."\nLogin: ".$email."\nHasło: ".$password."\n");
        if ($factor) {
            fwrite(STDOUT, "Klucz TOTP: ".$factor."\n");
        }
        fwrite(STDOUT, "\n");
    }

    return $user;
}

function promotion(string $variant, int $sequence, User $owner, ?int $listing, ?int $company, int $category, int $place): void
{
    $start = now()->subDay();
    $end = now()->addDays(18);
    $id = DB::table('mon_promotions')->insertGetId([
        'public_id' => (string) Str::ulid(), 'source_key' => 'demo-premium:'.$sequence,
        'authority_id' => $owner->id, 'listing_id' => $listing, 'company_id' => $company,
        'variant' => $variant, 'duration_hours' => 456, 'state' => 'running',
        'requested_at' => $start, 'starts_at' => $start, 'ends_at' => $end, 'next_check_at' => $end,
        'category_id' => $category, 'location_id' => $place, 'created_at' => $start,
    ]);
    foreach (Promotions::surfaces($variant) as $surface) {
        DB::table('mon_promotion_slots')->insert([
            'promotion_id' => $id, 'surface' => $surface, 'rotation' => 100_000 * $sequence,
            'category_id' => $category, 'location_id' => $place,
        ]);
        DB::table('mon_promotion_daily')->insert([
            'promotion_id' => $id, 'surface' => $surface, 'day' => $start->toDateString(),
            'impressions' => 32 + 3 * $sequence, 'clicks' => 2 + $sequence % 7,
        ]);
    }
}

$catalog = require __DIR__.'/catalog.php';
$categories = DB::table('categories')->where('is_active', true)->pluck('id', 'slug');
$places = DB::table('locations')->where('is_active', true)->whereIn('kind', ['district', 'town'])
    ->orderByDesc('popular')->orderBy('id')->get()->keyBy('slug');
$districts = $places->values();
$date = now();
$photoRoot = __DIR__.'/photos/';
$previous = dirname(__DIR__, 2).'/concept-d/cards/';
$sample = static fn (int $number): string => $photoRoot.sprintf('studio-%02d.webp', $number);
$listMedia = config('listings.media.sizes');

$populate = static function () use ($catalog, $categories, $places, $districts, $date, $photoRoot, $previous, $sample, $listMedia): void {
    echo "# Konta demonstracyjne Warszawa Usługi Premium\n\n";
    $admin = createAccount('Administrator podglądu', 'admin@premium.example.test', 'administrator', true);
    $consumer = createAccount('Alicja z Warszawy', 'alicja@premium.example.test', 'prywatny', true);
    $business = createAccount('Pracownia na Woli', 'firma@premium.example.test', 'firma', true);
    $sellers = [$consumer];
    foreach (['Katarzyna', 'Michał', 'Zofia', 'Marcin', 'Kamila', 'Piotr', 'Magdalena', 'Ewa', 'Tomasz', 'Julia', 'Anna', 'Paweł'] as $index => $name) {
        $sellers[] = createAccount($name.' · demo', 'sasiad-'.$index.'@premium.example.test', 'prywatny');
    }

    $companies = [];
    for ($i = 0; $i < 100; $i++) {
        $family = $catalog['companies'][$i % count($catalog['companies'])];
        $place = $districts[$i % $districts->count()];
        $owner = $i === 0 ? $business : createAccount($family['name'].' · konto demo', 'firma-'.$i.'@premium.example.test', 'firma');
        $name = $family['name'].($i < count($catalog['companies']) ? '' : ' · '.$place->name.' '.(intdiv($i, count($catalog['companies'])) + 1));
        $category = $categories->get($family['category']);
        $profile = [
            'tagline' => $family['service'].' w Warszawie i okolicach',
            'description' => $family['text'].' Profil i opinie mają charakter demonstracyjny.',
        ];
        $id = DB::table('company_sites')->insertGetId([
            'public_id' => (string) Str::ulid(), 'slug' => Str::slug($name), 'owner_id' => $owner->id,
            'name' => $name, 'nip' => str_pad((string) $i, 10, '0', STR_PAD_LEFT), 'registry' => '{}',
            'category_id' => $category, 'location_id' => $place->id, 'state' => 'published',
            'draft_data' => CompanyData::json($profile), 'public_data' => CompanyData::json($profile), 'published_version' => 1,
            'has_portfolio' => true, 'published_at' => $date->copy()->subDays(30),
            'views_count' => 1000 - 8 * $i, 'search_text' => $name.' '.$family['service'].' '.$place->name,
            'created_at' => $date, 'updated_at' => $date,
        ]);
        DB::table('company_topics')->insert(['company_id' => $id, 'category_id' => $category]);

        $projectId = null;
        foreach (['service' => $family['service'], 'project' => $family['project']] as $type => $title) {
            $content = CompanyData::json(['title' => $title, 'description' => $family['text']]);
            $entry = DB::table('company_entries')->insertGetId([
                'company_id' => $id, 'public_id' => (string) Str::ulid(), 'kind' => $type, 'title' => $title,
                'draft_data' => $content, 'public_data' => $content, 'category_id' => $category, 'location_id' => $place->id,
                'created_at' => $date, 'updated_at' => $date,
            ]);
            if ($type === 'project') {
                $projectId = $entry;
            }
        }
        foreach (['cover' => $family['photo'], 'entry' => $family['portfolio']] as $kind => $number) {
            DB::table('company_assets')->insert([
                'company_id' => $id, 'public_id' => (string) Str::ulid(), 'uploader_id' => $owner->id,
                'kind' => $kind, 'entry_id' => $kind === 'entry' ? $projectId : null,
                'label' => 'main', 'public_label' => 'main', 'public_position' => 0,
                'published_at' => $date, 'created_at' => $date,
            ] + photo($sample($number), 'company-images', [240, 1280]));
        }
        foreach ($catalog['reviews'] as $j => $text) {
            $reviewer = $sellers[($i + 2 * $j) % count($sellers)];
            $rating = ($i + $j) % 6 === 0 ? 4 : 5;
            DB::table('company_reviews')->insert([
                'company_id' => $id, 'public_id' => (string) Str::ulid(), 'user_id' => $reviewer->id,
                'state' => 'published', 'basis' => 'account', 'rating' => $rating, 'body' => $text,
                'scores' => CompanyData::json(['quality' => $rating, 'communication' => $rating, 'timing' => $rating]),
                'fingerprint' => hash('sha256', 'premium:'.$id.':'.$j),
                'published_at' => $date->copy()->subDays($j + 1), 'created_at' => $date, 'updated_at' => $date,
            ]);
        }
        CompanyReviews::rebuild($id);
        if ($i < 20) {
            DB::table('company_grants')->insert([
                'company_id' => $id, 'tier' => $i % 3 === 0 ? 'pro' : 'business',
                'actor_id' => $admin->id, 'reason' => 'Abonament demonstracyjny',
                'starts_at' => $date->copy()->subDays(7), 'ends_at' => $date->copy()->addMonths(2),
                'origin' => 'subscription', 'term_months' => 3,
            ]);
        }
        if ($i < 6) {
            promotion('company_home', $i + 1, $owner, null, $id, $category, $place->id);
        }
        $companies[] = ['id' => $id, 'user' => $owner];
    }

    $firstOffer = null;
    $groups = $catalog['listings'];
    for ($i = 0; $i < 500; $i++) {
        [$title, $categorySlug, $kind, $priceMode, $price, $picture, $alternate, $text] = $groups[$i % count($groups)];
        $first = $i === 0;
        $round = intdiv($i, count($groups));
        $place = $first ? $places['srodmiescie'] : $districts[($i * 3 + $round) % $districts->count()];
        $category = $categories->get($categorySlug);
        $firm = $kind === 'service' || $kind === 'job' ? $companies[$i % count($companies)] : null;
        $owner = $firm['user'] ?? $sellers[($i + 1) % count($sellers)];
        $label = $round === 0 ? $title : $title.' · '.$place->name.' · '.($round + 1);
        $published = $date->copy()->subMinutes($i * 34 + 5);
        $parameters = $categorySlug === 'mieszkania' ? ['area' => 48 + $round, 'rooms' => 2] : [];
        $listing = Listing::forceCreate([
            'public_id' => (string) Str::ulid(), 'owner_id' => $owner->id, 'category_id' => $category,
            'company_site_id' => $firm['id'] ?? null, 'location_id' => $place->id,
            'kind' => $kind, 'title' => $label, 'slug' => Str::slug($label), 'description' => $text."\n\nPrzykładowe ogłoszenie w podglądzie Warszawa Usługi.",
            'visibility' => 'public', 'status' => 'published', 'moderation_status' => 'approved',
            'price_mode' => $priceMode, 'price_grosze' => $price * 100 + (int) round($price * ($round % 6) * 1.5),
            'product_condition' => $kind === 'sell' ? 'used' : null,
            'published_at' => $published, 'expires_at' => $date->copy()->addDays(120),
            'popularity' => 600 - $i, 'parameters' => $parameters,
        ]);
        $sources = [$first ? $photoRoot.'powisle-salon.webp' : ($round % 2 && $alternate ? $previous.$alternate.'.webp' : $sample($picture))];
        if ($first) {
            $sources[] = $photoRoot.'powisle-sypialnia.webp';
            $sources[] = $sample(1);
        }
        foreach ($sources as $j => $source) {
            $image = ListingImage::forceCreate([
                'listing_id' => $listing->id, 'position' => $j + 1,
                'digest' => hash_file('sha256', $source), 'created_at' => $published,
            ] + photo($source, 'listing-images', $listMedia));
            if ($j === 0) {
                $listing->forceFill(['cover_image_id' => $image->id])->save();
            }
        }
        if (in_array($i, [0, 2, 4, 6, 8, 10, 12, 14], true)) {
            promotion('combo', 120 + $i, $owner, $listing->id, null, $category, $place->id);
        }
        $firstOffer ??= $listing;
    }

    for ($i = 0; $i < 100; $i++) {
        [$title, $category, $budget] = $catalog['jobs'][$i % count($catalog['jobs'])];
        $place = $districts[($i + 3) % $districts->count()];
        $label = $title.' · '.$place->name;
        $dates = $date->copy()->subHours($i + 1);
        $budgetMode = ['mode' => 'max', 'low' => null, 'high' => $budget * 100];
        $public = CompanyData::json([
            'title' => $label, 'description' => 'Szukam wykonawcy z Warszawy. Proszę o wycenę i dostępny termin. Zlecenie demonstracyjne.',
            'budget' => $budgetMode, 'schedule' => $i % 4 === 0 ? 'urgent' : 'flexible',
        ]);
        DB::table('service_requests')->insert([
            'public_id' => (string) Str::ulid(), 'owner_id' => $sellers[$i % count($sellers)]->id,
            'creation_key' => (string) Str::uuid(), 'state' => 'active', 'published_version' => 1,
            'draft_data' => $public, 'public_data' => $public, 'title' => $label, 'slug' => Str::slug($label),
            'category_id' => $categories->get($category), 'location_id' => $place->id,
            'search_text' => $label, 'budget_public_high' => $budget * 100,
            'schedule' => $i % 4 === 0 ? 'urgent' : 'flexible',
            'published_at' => $dates, 'closes_at' => $date->copy()->addDays(80), 'created_at' => $dates, 'updated_at' => $dates,
        ]);
    }

    $conversations = app(Conversations::class);
    $thread = $conversations->start($firstOffer, $consumer);
    $conversations->send($conversations->find($thread, $consumer), $consumer, (string) Str::uuid(), 'Dzień dobry, czy można obejrzeć mieszkanie w sobotę?', null, []);
    $conversations->send($conversations->find($thread, $sellers[1]), $sellers[1], (string) Str::uuid(), 'Dzień dobry. W podglądzie demonstracyjnym proponuję sobotę o 11.00.', null, []);
    require __DIR__.'/campaigns.php';

    fwrite(STDERR, json_encode([
        'listings' => Listing::publicCatalog()->count(),
        'companies' => CompanyData::publicQuery()->count(),
        'jobs' => DB::table('service_requests')->count(),
        'reviews' => DB::table('company_reviews')->count(),
        'detail' => [$firstOffer->public_id, $firstOffer->slug],
    ], JSON_THROW_ON_ERROR).PHP_EOL);
};
try {
    DB::transaction($populate);
} catch (Throwable $error) {
    fwrite(STDERR, 'Nie udało się utworzyć katalogu demonstracyjnego · '.$error::class.PHP_EOL);
    exit(1);
}
