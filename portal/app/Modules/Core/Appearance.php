<?php

namespace App\Modules\Core;

use App\Modules\Administration\AppearanceVersions;
use JsonException;

final class Appearance
{
    public const CATEGORIES = [
        'uslugi' => 'Usługi',
        'budownictwo-i-remonty' => 'Budownictwo i remonty',
        'nieruchomosci' => 'Nieruchomości',
        'motoryzacja' => 'Motoryzacja',
        'praca' => 'Praca',
        'dom-i-ogrod' => 'Dom i ogród',
        'elektronika' => 'Elektronika',
        'zdrowie-i-uroda' => 'Zdrowie i uroda',
        'firmy-i-przemysl' => 'Dla firm',
        'zlecenia' => 'Zlecenia',
    ];

    public const DISTRICTS = [
        'mokotow' => 'Mokotów',
        'srodmiescie' => 'Śródmieście',
        'wola' => 'Wola',
        'zoliborz' => 'Żoliborz',
        'wilanow' => 'Wilanów',
        'ursynow' => 'Ursynów',
        'praga-poludnie' => 'Praga-Południe',
        'bemowo' => 'Bemowo',
    ];

    public const SECTIONS = [
        'categories' => 'Kategorie',
        'recommendations' => 'Polecane ogłoszenia i promocja portalu',
        'local-business' => 'Firmy i zlecenia',
        'districts' => 'Dzielnice',
        'more' => 'Najnowsze oferty, branże i okolice',
        'benefits' => 'Korzyści',
    ];

    public const HEROES = ['panorama' => 'Warszawa wieczorem', 'city' => 'Warszawa w dzień'];

    public const LOGOS = ['premium' => 'Metropolitan Premium', 'original' => 'Pierwotne logo Warszawa Usługi'];

    public const SOCIAL = ['facebook' => 'Facebook', 'instagram' => 'Instagram', 'youtube' => 'YouTube', 'linkedin' => 'LinkedIn', 'tiktok' => 'TikTok'];

    /** @return array<string, mixed> */
    public static function defaults(): array
    {
        $profile = InstallationProfile::current();
        $warsaw = $profile->id === 'warszawa';

        return [
            'logo' => 'premium',
            'hero' => $warsaw ? 'panorama' : 'river',
            'brand_name' => $profile->name,
            'colors' => [],
            'heading' => 'Wszystko, czego szukasz',
            'accent' => $profile->cityLocative,
            'intro' => 'Ogłoszenia, usługi, firmy i zlecenia w jednym miejscu.',
            'popular' => $warsaw ? ['Elektryk', 'Remonty', 'Mieszkanie na Mokotowie', 'Samochody', 'Sprzątanie', 'Klimatyzacja']
                : ['Elektryk', 'Remonty', 'Samochody', 'Sprzątanie', 'Klimatyzacja'],
            'categories' => array_keys(self::CATEGORIES),
            'districts' => array_keys(self::localAreas()),
            'sections' => array_keys(self::SECTIONS),
            'listing_limit' => 4,
            'marketing' => true,
            'marketing_title' => 'Promuj swoją firmę w '.$profile->cityLocative,
            'marketing_action' => 'Sprawdź możliwości',
            'footer' => 'Ogłoszenia, usługi, firmy i zlecenia z '.$profile->genitiveArea.'.',
            'social' => [],
        ];
    }

    /** @return array<string, mixed> */
    public static function get(): array
    {
        $attributes = request()->attributes;
        $preview = $attributes->get('portal.appearance.preview');
        if (is_array($preview)) {
            return array_replace(self::defaults(), $preview);
        }
        if (! $attributes->has('portal.appearance.published')) {
            $attributes->set('portal.appearance.published', self::published());
        }

        return $attributes->get('portal.appearance.published');
    }

    /** @return array<string, mixed> */
    private static function published(): array
    {
        $published = AppearanceVersions::current();
        if ($published !== null) {
            return array_replace(self::defaults(), $published);
        }
        $contents = @file_get_contents(self::path());
        if ($contents === false) {
            return self::defaults();
        }

        try {
            $saved = json_decode($contents, true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            return self::defaults();
        }

        return is_array($saved) ? array_replace(self::defaults(), $saved) : self::defaults();
    }

    public static function brandName(): string
    {
        return (string) self::get()['brand_name'];
    }

    public static function logo(bool $dark = false): string
    {
        $profile = InstallationProfile::current();
        if ($dark) {
            return $profile->lightLogo;
        }

        return $profile->id === 'warszawa' && self::get()['logo'] === 'original' ? 'assets/logo.svg' : $profile->logo;
    }

    public static function mediaUrl(?string $id, int $size): ?string
    {
        if ($id === null) {
            return null;
        }

        if (request()->routeIs('admin.appearance.preview')) {
            return route('admin.media.preview', [request()->route('version'), $id, $size]);
        }

        return route('portal.media.file', [$id, $size]);
    }

    /** @return array<string, string> */
    public static function localAreas(): array
    {
        return InstallationProfile::current()->id === 'warszawa' ? self::DISTRICTS : [
            'ostroleka' => 'Ostrołęka', 'rzekun' => 'Rzekuń', 'lelis' => 'Lelis', 'olszewo-borki' => 'Olszewo-Borki',
        ];
    }

    /** @return array<string, string> */
    public static function heroes(): array
    {
        return InstallationProfile::current()->id === 'warszawa' ? self::HEROES : ['river' => 'Narew o zmierzchu'];
    }

    /** @return array<string, string> */
    public static function logos(): array
    {
        return InstallationProfile::current()->id === 'warszawa' ? self::LOGOS : ['premium' => 'Znak Xostroleka.pl'];
    }

    /** @return array<string, string> */
    public static function search(string $label): array
    {
        return match ($label) {
            'Elektryk' => ['kategoria' => 'elektrycy'],
            'Remonty' => ['kategoria' => 'budownictwo-i-remonty'],
            'Mieszkanie na Mokotowie' => InstallationProfile::current()->id === 'warszawa'
                ? ['kategoria' => 'mieszkania', 'lokalizacja' => 'mokotow'] : ['q' => $label],
            'Samochody' => ['kategoria' => 'motoryzacja'],
            'Sprzątanie' => ['kategoria' => 'sprzatanie'],
            default => ['q' => $label],
        };
    }

    private static function path(): string
    {
        return storage_path('app/private/premium-appearance.json');
    }
}
