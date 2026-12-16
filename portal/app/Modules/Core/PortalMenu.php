<?php

namespace App\Modules\Core;

use App\Modules\Advertising\AdMedia;
use App\Modules\Catalog\CatalogTree;
use App\Modules\Cms\CmsRead;
use Illuminate\Support\Facades\Route;

final class PortalMenu
{
    public const AREAS = [
        'main' => 'Menu główne', 'categories' => 'Odnośniki w megamenu', 'mobile' => 'Nawigacja mobilna',
        'utility' => 'Menu dodatkowe', 'portal' => 'Stopka · Portal', 'users' => 'Stopka · Dla użytkowników',
        'business' => 'Stopka · Dla firm', 'info' => 'Stopka · Informacje',
    ];

    public const TARGETS = [
        'home' => ['Start', 'home'], 'search' => ['Ogłoszenia', 'search'], 'companies.index' => ['Firmy', 'building'],
        'categories' => ['Kategorie', 'list'], 'services' => ['Usługi', 'tools'], 'jobs.index' => ['Zlecenia', 'clipboard'],
        'monetization.prices' => ['Cennik', 'star'], 'business.index' => ['Dla przedsiębiorców', 'building'],
        'ads.offer' => ['Reklama w serwisie', 'megaphone'], 'help' => ['Pomoc i kontakt', 'chat'],
        'portal.about' => ['O portalu', 'home'], 'data' => ['Prawa do danych', 'shield'],
        'catalog.locations' => ['Lokalizacje', 'pin'], 'favorites' => ['Ulubione', 'heart'],
        'account' => ['Moje konto', 'user'], 'messages.index' => ['Wiadomości', 'chat'],
        'notifications.index' => ['Powiadomienia', 'bell'], 'privacy.center' => ['Centrum prywatności', 'shield'],
        'listings.start' => ['Dodaj ogłoszenie', 'plus'], 'jobs.start' => ['Dodaj zlecenie', 'plus'],
        'category' => ['Wybrana kategoria', 'list'], 'location' => ['Wybrana lokalizacja', 'pin'],
        'external' => ['Adres HTTPS', 'arrow'],
        'cms-news' => ['Aktualności', 'list'], 'cms-page' => ['Opublikowana strona CMS', 'arrow'],
    ];

    private const DEFAULTS = [
        'main' => ['search', 'companies.index', 'services', 'jobs.index', 'monetization.prices'],
        'categories' => [], 'mobile' => ['home', 'search', 'listings.start', 'messages.index', 'account'],
        'utility' => ['business.index', 'ads.offer', 'help'],
        'portal' => ['search', 'companies.index', 'services', 'jobs.index', 'categories'],
        'users' => ['account', 'favorites', 'messages.index', 'notifications.index', 'help'],
        'business' => ['business.index', 'monetization.prices', 'ads.offer'],
        'info' => ['portal.about', 'data'],
    ];

    public static function defaults(string $area): array
    {
        return array_map(static fn (string $key): array => ['target' => $key, 'label' => self::TARGETS[$key][0], 'argument' => '', 'visible' => 'all'], self::DEFAULTS[$area]);
    }

    public static function url(string $target, ?string $argument = null): ?string
    {
        return match ($target) {
            'external' => is_string($argument) && AdMedia::safeUrl($argument) ? $argument : null,
            'category' => self::catalogUrl('category', $argument),
            'location' => self::catalogUrl('location', $argument),
            'cms-news' => route('cms.index', 'aktualnosci'),
            'cms-page' => $argument ? self::page($argument) : null,
            'services' => self::catalogUrl('category', 'uslugi'),
            'help' => route('portal.about').'#pomoc',
            'data' => route('portal.about').'#dane',
            'home' => rtrim(route('home'), '/').'/',
            default => isset(self::TARGETS[$target]) && Route::has($target) ? route($target) : null,
        };
    }

    public static function links(string $area): ?array
    {
        $rows = Appearance::get()['menu'][$area] ?? null;
        if ($rows === null) {
            return null;
        }
        $authenticated = auth()->check();
        $links = [];
        foreach ($rows as $row) {
            if ($row['visible'] === 'hidden' || ($row['visible'] === 'guest' && $authenticated)
                || ($row['visible'] === 'user' && ! $authenticated)) {
                continue;
            }
            $url = self::url($row['target'], $row['argument'] ?? null);
            if ($url !== null) {
                $links[] = $row + ['url' => $url, 'icon' => self::TARGETS[$row['target']][1]];
            }
        }

        return $links;
    }

    private static function catalogUrl(string $kind, ?string $slug): ?string
    {
        if ($slug === null || ! preg_match('/\A[a-z0-9-]{1,100}\z/', $slug)) {
            return null;
        }
        $tree = app(CatalogTree::class);

        return $tree->find($kind, $slug) === null ? null : route('catalog.'.$kind, $slug);
    }

    private static function page(string $argument): ?string
    {
        if (! preg_match('/\A[a-z0-9][a-z0-9-]{0,89}\z/D', $argument)) {
            return null;
        }
        $article = CmsRead::find('strony', $argument);

        return $article ? CmsRead::url($article) : null;
    }
}
