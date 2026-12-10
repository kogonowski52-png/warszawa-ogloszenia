<?php

namespace App\Modules\Core;

use Illuminate\Support\Facades\File;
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
        return [
            'logo' => 'premium',
            'hero' => 'panorama',
            'heading' => 'Wszystko, czego szukasz',
            'accent' => 'Warszawie',
            'intro' => 'Ogłoszenia, usługi, firmy i zlecenia w jednym miejscu.',
            'popular' => ['Elektryk', 'Remonty', 'Mieszkanie na Mokotowie', 'Samochody', 'Sprzątanie', 'Klimatyzacja'],
            'categories' => array_keys(self::CATEGORIES),
            'districts' => array_keys(self::DISTRICTS),
            'sections' => array_keys(self::SECTIONS),
            'listing_limit' => 4,
            'marketing' => true,
            'marketing_title' => 'Promuj swoją firmę w Warszawie',
            'marketing_action' => 'Sprawdź możliwości',
            'footer' => 'Ogłoszenia, usługi, firmy i zlecenia z Warszawy i okolic.',
            'social' => [],
        ];
    }

    /** @return array<string, mixed> */
    public static function get(): array
    {
        return once(static function (): array {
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
        });
    }

    /** @param array<string, mixed> $settings */
    public static function save(array $settings): void
    {
        File::ensureDirectoryExists(dirname(self::path()));
        File::replace(self::path(), json_encode($settings, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), 0640);
    }

    public static function logo(bool $dark = false): string
    {
        if ($dark) {
            return 'assets/premium/logo-light.svg';
        }

        return self::get()['logo'] === 'original' ? 'assets/logo.svg' : 'assets/premium/logo.svg';
    }

    /** @return array<string, string> */
    public static function search(string $label): array
    {
        return match ($label) {
            'Elektryk' => ['kategoria' => 'elektrycy'],
            'Remonty' => ['kategoria' => 'budownictwo-i-remonty'],
            'Mieszkanie na Mokotowie' => ['kategoria' => 'mieszkania', 'lokalizacja' => 'mokotow'],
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
