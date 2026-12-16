<?php

use App\Modules\Administration\PortalMediaController;
use App\Modules\Cms\Cms;
use App\Modules\Cms\CmsWorkflow;
use App\Modules\Core\InstallationProfile;
use App\Modules\Finance\Finance;
use App\Modules\Identity\Totp;
use App\Modules\Security\SafeImageEncoder;
use App\Modules\Users\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\UploadedFile;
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
    || Finance::mode() !== 'DISABLED' || config('adsense.live_approved') || config('adsense.test_enabled') || config('cms.test_mail')) {
    throw new RuntimeException('Wymagany odrębny podgląd z wyłączonymi integracjami.');
}

$login = 'redakcja-etap15@'.$profile->id.'.preview.test';
if (User::query()->where('email', $login)->exists()) {
    throw new RuntimeException('Dane CMS tego podglądu już istnieją.');
}
$admin = User::query()->where('email', 'operator@'.$profile->id.'.preview.test')->firstOrFail();
$photos = $argv[1] ?? '';
$topics = [
    ['Życie lokalne', 'miasto', 'Jak korzystać z lokalnej biblioteki', 'Co warto sprawdzić w swoim sąsiedztwie', 'O informacjach w okolicy', 'Otwarta kreatywna sobota'],
    ['Dom i remont', 'remonty', 'Jak uzgodnić zakres małego remontu', 'Kosztorys i warunki zlecenia', 'Rozmowa o utrzymaniu mieszkania', 'Warsztaty konserwacji mebli'],
    ['Zieleń i rekreacja', 'zielen', 'Plan pielęgnacji zieleni', 'Sąsiedzka wymiana sadzonek', 'Przygotowanie przydomowego ogrodu', 'Zielone spotkanie przy stole'],
    ['Przedsiębiorcy', 'firmy', 'Jak wybrać sprawdzonego wykonawcę', 'Współpraca z lokalnymi firmami', 'Rozmowa o praktyce rzemiosła', 'Otwarte spotkanie w pracowni'],
    ['Usługi w praktyce', 'uslugi', 'Jak opisać ofertę lokalnej usługi', 'Odpowiedzialne zamawianie usług', 'Warsztat roboczy od kuchni', 'Poranek z praktycznymi poradami'],
];
$images = [$profile->id === 'ostroleka' ? 'ostroleka/river.webp' : 'premium/panorama-mid.webp',
    'premium/category-budownictwo-i-remonty.webp', 'premium/category-dom-i-ogrod.webp',
    'premium/category-firmy-i-przemysl.webp', 'premium/category-uslugi.webp'];
$covers = [];
foreach ($images as $index => $image) {
    $label = 'Ilustracja CMS · '.$topics[$index][0];
    $cover = DB::table('portal_media')->where('label', $label)->whereNull('removed_at')->first();
    if ($cover === null) {
        app(PortalMediaController::class)->storeImage($admin, new UploadedFile($photos.'/'.$image, basename($image), 'image/webp', null, true),
            ['kind' => 'image', 'label' => $label, 'alt_text' => match ($index) {
                0 => 'Widok zabudowy miasta', 1 => 'Kask i plan remontu', 2 => 'Ogród z tarasem',
                3 => 'Biurko z wyposażeniem', 4 => 'Specjalista w odzieży roboczej',
            }, 'credit' => 'Projekt Marketplace Premium', 'licence' => 'Ilustracja należąca do projektu'], app(SafeImageEncoder::class));
        $cover = DB::table('portal_media')->where('label', $label)->firstOrFail();
    }
    $covers[] = $cover;
}

$password = Str::password(24);
$factor = app(Totp::class)->secret();
DB::transaction(function () use ($profile, $admin, $login, $password, $factor, $topics, $covers): void {
    $author = User::forceCreate([
        'name' => 'Redakcja demonstracyjna · '.$profile->city, 'email' => $login, 'password' => $password,
        'two_factor_secret' => $factor, 'email_verified_at' => now(), 'account_type' => 'private',
    ]);
    $author->roles()->attach(DB::table('roles')->where('slug', 'cms-autor')->value('id'));
    $byline = DB::table('cms_authors')->insertGetId(['user_id' => $author->id,
        'display_name' => $author->name, 'slug' => 'redakcja-demonstracyjna',
        'biography' => 'Przykładowy profil redakcji na potrzeby podglądu portalu.',
        'avatar_id' => $covers[0]->id, 'specialty' => 'Praktyczne poradniki i lokalne usługi', 'links' => '[]', 'visible' => true]);
    $tag = DB::table('cms_tags')->insertGetId(['slug' => 'material-demonstracyjny', 'label' => 'Materiał demonstracyjny']);
    $location = DB::table('locations')->where('slug', $profile->citySlug)->value('id');
    $catalog = DB::table('categories')->where('slug', 'uslugi')->value('id');
    $workflow = app(CmsWorkflow::class);
    $make = function (string $type, string $title, int $category, string $cover, array $extras = []) use ($workflow, $author, $admin, $profile, $byline, $tag, $location): void {
        $state = $extras['demo_state'] ?? 'published';
        unset($extras['demo_state']);
        $body = $extras + ['title' => $title, 'lead' => 'Materiał demonstracyjny · '.$profile->city.'. Przykład treści o usługach i życiu w okolicy.',
            'author_id' => $byline, 'category_id' => $category, 'location_id' => $location, 'cover' => $cover, 'tags' => [$tag],
            'blocks' => [
                ['type' => 'paragraph', 'text' => 'Przygotuj krótki opis swojej sprawy i sprawdź usługi w okolicy. Zapisz ważne terminy i porównaj warunki przed podjęciem decyzji.'],
                ['type' => 'heading', 'level' => 2, 'text' => 'Od czego zacząć'],
                ['type' => 'list', 'items' => ['Zbierz informacje o zakresie i terminie.', 'Poproś o potwierdzenie warunków.', 'Zachowaj uzgodnienia i termin rozliczenia.']],
            ]];
        $row = $workflow->create($author, $type, $body, ['origin' => 'demo']);
        if ($state === 'draft') {
            return;
        }
        $workflow->change($author, $row->public_id, 1, 'submit');
        $workflow->change($admin, $row->public_id, 1, 'approve');
        if ($state === 'scheduled') {
            $workflow->change($admin, $row->public_id, 1, 'schedule', at: now()->toImmutable()->addDays(6));

            return;
        }
        $workflow->change($admin, $row->public_id, 1, 'publish');
    };
    $areas = $profile->id === 'ostroleka'
        ? ['nad Narwią', 'przy Starym Mieście', 'w Wojciechowicach', 'w Śródmieściu', 'w okolicy parku', 'na osiedlu Leśnym', 'na osiedlu Stacja', 'po sąsiedzku', 'w okolicy rynku', 'na prawym brzegu', 'w centrum', 'w okolicy miasta']
        : ['na Mokotowie', 'na Woli', 'w Śródmieściu', 'na Żoliborzu', 'na Ursynowie', 'na Pradze-Południe', 'na Bemowie', 'na Ochocie', 'na Bielanach', 'w Wilanowie', 'na Targówku', 'w Wawrze'];
    $date = fn (int $offset, int $hour): string => now('Europe/Warsaw')->addDays($offset)->setTime($hour, 0)->format('Y-m-d\TH:i');
    foreach ($topics as $index => [$label, $slug, $guide, $news, $story, $event]) {
        $cover = $covers[$index];
        $category = DB::table('cms_categories')->insertGetId(['slug' => $slug, 'label' => $label,
            'description' => 'Materiały przykładowe · '.$label.'.',
            'catalog_category_id' => $catalog, 'media_id' => $cover->id, 'position' => $index + 1]);
        foreach ($areas as $number => $area) {
            $make($number % 2 ? 'article' : 'news', ($number % 2 ? $story : $news).' '.$area, $category, $cover->public_id,
                ['featured' => $number === 0, 'local_related' => $number === 0]);
        }
        foreach (array_slice($areas, 0, 8) as $area) {
            $make('guide', $guide.' '.$area, $category, $cover->public_id);
        }
        foreach (array_slice($areas, 0, 4) as $number => $area) {
            $day = 1 + $index * 4 + $number;
            $make('event', $event.' '.$area, $category, $cover->public_id,
                ['event' => ['organizer' => 'Przykładowa pracownia sąsiedzka', 'venue' => 'Przykładowe miejsce spotkań',
                    'starts' => $date($day, 11), 'ends' => $date($day, 14), 'price' => 'Przykład bezpłatnego wydarzenia',
                    'status' => $number === 3 ? 'cancelled' : 'upcoming'],
                    'sources' => [['name' => 'Ilustracyjny wpis do kalendarza', 'url' => 'https://example.test/']]]);
        }
        foreach ([$areas[$index], $areas[$index + 5]] as $area) {
            $make('company', $label.' · Prezentacja małej pracowni '.$area, $category, $cover->public_id);
            $make('sponsored', $label.' · Materiał partnerski '.$area, $category, $cover->public_id);
        }
        $make('article', 'Szkic demonstracyjny · '.$label, $category, $cover->public_id, ['demo_state' => 'draft']);
        $make('news', 'Kolejny numer demonstracyjny · '.$label, $category, $cover->public_id, ['demo_state' => 'scheduled']);
    }
    foreach (['Przegląd lokalny', 'Porady usługowe', 'Wydarzenia w okolicy'] as $subject) {
        DB::table('cms_newsletters')->insert(['public_id' => (string) Str::ulid(), 'created_by' => $admin->id,
            'subject' => 'Wydanie demonstracyjne · '.$subject, 'template' => 'digest',
            'body' => Cms::json(['Wydanie przykładowe bez odbiorców przeznaczone do otwarcia w edytorze.']), 'created_at' => now()]);
    }
});
printf("# Konto autora Etapu 15 · %s\n\nLogin: %s\nHasło: %s\nKlucz TOTP: %s\n", $profile->name, $login, $password, $factor);
