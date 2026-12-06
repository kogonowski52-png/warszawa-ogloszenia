<?php

use App\Modules\Finance\Finance;
use App\Modules\Identity\Role;
use App\Modules\Identity\Totp;
use App\Modules\Listings\Listing;
use App\Modules\Listings\ListingMedia;
use App\Modules\Users\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

require '/app/vendor/autoload.php';
$app = require '/app/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

if (PHP_SAPI !== 'cli' || ! $app->environment('local') || ! config('adsense.test_enabled')
    || config('adsense.live_approved') || Finance::mode() !== 'DISABLED'
    || config('database.connections.mysql.database') !== 'wu_preview' || DB::table('users')->exists()) {
    throw new RuntimeException('Dane demonstracyjne można załadować tylko do pustej bazy podglądu.');
}

$credentials = [];
$create = static function (string $name, string $address, string $role) use (&$credentials): User {
    $password = Str::password(24);
    $factor = $role === 'administrator' ? app(Totp::class)->secret() : null;
    $user = User::forceCreate([
        'name' => $name, 'email' => $address, 'password' => $password, 'email_verified_at' => now(),
        'account_type' => $role === 'firma' ? 'company' : 'private', 'two_factor_secret' => $factor,
    ]);
    $user->roles()->attach(Role::query()->where('slug', $role)->firstOrFail());
    $credentials[] = [$name, $address, $password, $factor];

    return $user;
};

DB::transaction(function () use ($create): void {
    $create('Administrator podglądu', 'administrator@warszawa.example.test', 'administrator');
    $owner = $create('Alicja z Warszawy', 'alicja@warszawa.example.test', 'prywatny');
    $company = $create('Warsztat na Woli', 'firma@warszawa.example.test', 'firma');

    foreach ([
        ['Mieszkanie z balkonem na Powiślu', 'nieruchomosci', 'srodmiescie', 'mieszkanie.webp', 429000, 'mieszkanie-na-powislu'],
        ['Montaż i przegląd instalacji elektrycznej', 'elektrycy', 'mokotow', 'elektryk.webp', 18000, 'montaz-instalacji'],
        ['Samochód miejski · serwisowany', 'motoryzacja', 'wola', 'auto.webp', 2780000, 'samochod-miejski'],
    ] as [$title, $category, $location, $image, $price, $slug]) {
        $listing = Listing::forceCreate([
            'public_id' => (string) Str::ulid(), 'owner_id' => $owner->id, 'title' => $title, 'slug' => $slug,
            'category_id' => DB::table('categories')->where('slug', $category)->value('id'),
            'location_id' => DB::table('locations')->where('slug', $location)->value('id'),
            'description' => 'Ogłoszenie demonstracyjne Warszawa Usługi. Przykład prezentacji oferty, galerii zdjęć oraz lokalizacji.',
            'kind' => 'other', 'visibility' => 'public', 'status' => 'draft', 'price_grosze' => $price,
        ]);
        app(ListingMedia::class)->upload($listing, $owner, new UploadedFile('/demo-media/'.$image, $image, 'image/webp', UPLOAD_ERR_OK, true));
        $listing->refresh()->forceFill(['status' => 'published', 'moderation_status' => 'approved',
            'published_at' => now()->subMinutes(2), 'expires_at' => now()->addDays(30)])->save();
    }

    $location = DB::table('locations')->where('slug', 'wola')->value('id');
    $category = DB::table('categories')->where('slug', 'elektrycy')->value('id');
    DB::table('company_sites')->insert([
        'public_id' => (string) Str::ulid(), 'owner_id' => $company->id, 'nip' => '0000000000',
        'registry' => '{}', 'slug' => 'warsztat-na-woli', 'name' => 'Warsztat na Woli · demo', 'state' => 'published',
        'draft_data' => '{}', 'public_data' => '{"description":"Demonstracyjna wizytówka warszawskiej firmy."}',
        'category_id' => $category, 'location_id' => $location, 'published_version' => 1,
        'search_text' => 'warsztat usługi Wola', 'published_at' => now(), 'created_at' => now(), 'updated_at' => now(),
    ]);

    DB::table('adsense_settings')->where('id', 1)->update(['mode' => 'test']);
    DB::table('adsense_routes')->where('route', 'home')->update(['enabled' => true]);
    $slot = DB::table('ad_placements')->where('code', 'home')->value('id');
    DB::table('adsense_placements')->where('placement_id', $slot)->update(['enabled' => true, 'unit' => '1']);
});
echo "# Konta demonstracyjne Warszawa Usługi\n\n";
echo "Adres logowania: ".config('app.url')."/logowanie\n\n";
foreach ($credentials as [$name, $address, $password, $factor]) {
    echo "$name\nLogin: $address\nHasło: $password\n";
    if ($factor) {
        echo "Klucz TOTP do aplikacji uwierzytelniającej: $factor\n";
    }
    echo "\n";
}
