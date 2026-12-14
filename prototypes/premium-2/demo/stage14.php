<?php

use App\Modules\Companies\CompanyData;
use App\Modules\Core\InstallationProfile;
use App\Modules\Finance\Finance;
use App\Modules\Identity\Totp;
use App\Modules\Listings\Listing;
use App\Modules\Listings\ListingImage;
use App\Modules\Security\SafeImageEncoder;
use App\Modules\Users\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require getcwd().'/vendor/autoload.php';
$app = require getcwd().'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
$profile = InstallationProfile::current();
if (! config('portal.demo') || config('database.connections.mysql.database') !== 'wu14_'.$profile->id
    || Finance::mode() !== 'DISABLED' || config('adsense.live_approved') || config('adsense.test_enabled')) {
    throw new RuntimeException('Dane demonstracyjne można wczytać wyłącznie do oddzielnych baz Etapu 14.');
}

$create = static function (string $label, string $login, string $role): User {
    $password = Str::password(24);
    $factor = in_array($role, ['superadministrator', 'moderator', 'operator-reklam'], true) ? app(Totp::class)->secret() : null;
    $user = User::forceCreate([
        'name' => $label, 'email' => $login, 'password' => $password, 'email_verified_at' => now(),
        'two_factor_secret' => $factor, 'account_type' => $role === 'firma' ? 'company' : 'private',
    ]);
    $user->roles()->attach(DB::table('roles')->where('slug', $role)->value('id'));
    printf("%s\nLogin: %s\nHasło: %s\n", $label, $login, $password);
    if ($factor !== null) {
        printf("Klucz TOTP: %s\n", $factor);
    }
    echo "\n";

    return $user;
};

$populate = static function () use ($profile, $create): void {
    $ensured = 'operator@'.$profile->id.'.preview.test';
    if (User::query()->where('email', $ensured)->exists()) {
        throw new RuntimeException('Dodatkowe konta tego podglądu już istnieją.');
    }
    echo '# Konta panelu · '.$profile->name."\n\n";
    $create('Operator techniczny podglądu', $ensured, 'superadministrator');
    $create('Moderator podglądu', 'moderator@'.$profile->id.'.preview.test', 'moderator');
    $create('Operator reklam podglądu', 'reklamy@'.$profile->id.'.preview.test', 'operator-reklam');
    $seller = $create('Właściciel ofert demonstracyjnych', 'wystawca@'.$profile->id.'.preview.test', 'firma');
    $category = DB::table('categories')->where('slug', 'uslugi')->value('id');
    $location = DB::table('locations')->where('slug', $profile->citySlug)->value('id');
    $listingArgs = ['owner_id' => $seller->id, 'category_id' => $category, 'location_id' => $location, 'kind' => 'service',
        'description' => 'Przykładowa oferta w izolowanym podglądzie. Dane służą wyłącznie do sprawdzenia portalu.',
        'price_grosze' => 15500, 'visibility' => 'public'];
    foreach (['Przegląd instalacji elektrycznej', 'Montaż i serwis oświetlenia'] as $label) {
        Listing::forceCreate($listingArgs + ['public_id' => (string) Str::ulid(), 'status' => 'awaiting_moderation',
            'moderation_status' => 'pending', 'title' => $label, 'slug' => Str::slug($label)]);
    }
    if ($profile->id !== 'ostroleka') {
        return;
    }
    $now = now();
    $source = __DIR__.'/photos/';
    foreach (['Serwis rowerów w Ostrołęce', 'Pracownia remontowa nad Narwią', 'Porządki w domu i biurze', 'Przegląd klimatyzacji'] as $index => $label) {
        $listing = Listing::forceCreate($listingArgs + ['public_id' => (string) Str::ulid(), 'status' => 'published',
            'moderation_status' => 'approved', 'title' => $label, 'slug' => Str::slug($label),
            'published_at' => $now->copy()->subHours($index), 'expires_at' => $now->copy()->addDays(30)]);
        $image = $source.sprintf('studio-%02d.webp', [14, 6, 12, 16][$index]);
        $photo = app(SafeImageEncoder::class)->encode($image, 'image/webp', storage_path('app/private/listing-images'), config('listings.media.sizes'), 4600, 9_000_000, 82);
        $cover = ListingImage::forceCreate($photo + ['listing_id' => $listing->id, 'position' => 1,
            'digest' => hash_file('sha256', $image), 'created_at' => $now]);
        $listing->forceFill(['cover_image_id' => $cover->id])->save();
    }
    $data = CompanyData::json(['tagline' => 'Dom i usługi w okolicy', 'description' => 'Przykładowa firma w podglądzie Ostrołęki.']);
    $company = DB::table('company_sites')->insertGetId([
        'public_id' => (string) Str::ulid(), 'slug' => 'pracownia-narew', 'owner_id' => $seller->id,
        'name' => 'Pracownia Narew', 'nip' => '0000000000', 'registry' => '{}', 'category_id' => $category, 'location_id' => $location,
        'state' => 'published', 'draft_data' => $data, 'public_data' => $data, 'published_version' => 1,
        'published_at' => $now, 'created_at' => $now, 'updated_at' => $now, 'search_text' => 'Pracownia Narew',
    ]);
    DB::table('company_topics')->insert(['company_id' => $company, 'category_id' => $category]);
    $label = 'Malowanie mieszkania w Ostrołęce';
    $job = CompanyData::json(['title' => $label, 'description' => 'Zlecenie demonstracyjne na odmalowanie dwóch pokoi.',
        'budget' => ['mode' => 'max', 'low' => null, 'high' => 350000], 'schedule' => 'flexible']);
    DB::table('service_requests')->insert([
        'public_id' => (string) Str::ulid(), 'owner_id' => $seller->id, 'creation_key' => (string) Str::uuid(),
        'state' => 'active', 'published_version' => 1, 'draft_data' => $job, 'public_data' => $job,
        'title' => $label, 'slug' => Str::slug($label), 'category_id' => $category, 'location_id' => $location,
        'search_text' => $label, 'budget_public_high' => 350000, 'schedule' => 'flexible',
        'published_at' => $now, 'closes_at' => $now->copy()->addDays(30), 'created_at' => $now, 'updated_at' => $now,
    ]);
};
try {
    DB::transaction($populate);
} catch (Throwable $error) {
    fwrite(STDERR, 'Nie udało się utworzyć danych Etapu 14 · '.$error::class.PHP_EOL);
    exit(1);
}
