<?php

namespace App\Modules\Monetization;

use App\Modules\Advertising\AdOrders;
use App\Modules\Cms\CmsSponsored;
use App\Modules\Finance\Finance;
use Illuminate\Validation\ValidationException;

final class Catalogue
{
    public const LISTING_PROMOTIONS = [
        'bump' => [], 'highlight' => ['highlight'], 'search' => ['search'], 'category' => ['category'],
        'location' => ['location'], 'home' => ['home'], 'combo' => ['highlight', 'search', 'category', 'location', 'home'],
    ];

    public const COMPANY_PROMOTIONS = [
        'directory' => ['directory'], 'specialty' => ['specialty'], 'company_location' => ['company_location'],
        'company_home' => ['company_home'], 'service' => ['service'],
    ];

    public static function target(string $kind, array $options): string
    {
        return match ($kind) {
            'publication', 'renewal', 'listing_promo' => 'listing',
            'ad_campaign' => 'campaign',
            'sponsored_article' => 'brief',
            'listing_package', 'bundle', 'photo_package' => $options['scope'] ?? 'personal',
            default => 'company',
        };
    }

    public static function options(string $kind, array $data): array
    {
        $allowed = match ($kind) {
            'company' => ['tier'],
            'leads' => ['kind', 'units'],
            'listing_package' => ['scope', 'units', 'accounts', 'categories', 'active_limit'],
            'subscription' => ['tier', 'months', 'answers', 'contacts'],
            'listing_promo', 'company_promo' => ['variant'],
            'photo_package' => ['extra'],
            'ad_campaign' => ['model', 'sale_mode', 'pack_units', 'cpm_grosze', 'max_budget', 'listing_promo_units', 'company_promo_units', 'pro_days'],
            'sponsored_article' => ['photos', 'featured_days', 'banner', 'places', 'terms'],
            'bundle' => ['scope', 'components'],
            default => [],
        };

        return array_intersect_key($data, array_flip($allowed));
    }

    public static function validate(string $kind, array $data, int $days): void
    {
        $scope = $data['scope'] ?? '';
        $variant = is_string($data['variant'] ?? null) ? $data['variant'] : '';
        $units = $data['units'] ?? 0;
        $valid = match ($kind) {
            'publication', 'renewal' => true,
            'ad_campaign' => AdOrders::valid($data),
            'sponsored_article' => CmsSponsored::valid($data, $days),
            'company' => in_array($data['tier'] ?? '', ['premium', 'business', 'pro'], true),
            'leads' => in_array($data['kind'] ?? '', ['answer', 'contact'], true) && self::integer($units, 1, 500),
            'listing_package' => in_array($scope, ['personal', 'category', 'company'], true)
                && in_array($units, [5, 10, 25, 50, 100, 250], true) && self::packageLimits($data),
            'subscription' => self::term($data, $days),
            'listing_promo' => isset(self::LISTING_PROMOTIONS[$variant]) && self::promoDays($data, $days),
            'company_promo' => isset(self::COMPANY_PROMOTIONS[$variant]) && self::promoDays($data, $days),
            'photo_package' => self::integer($data['extra'] ?? null, 1, 10),
            'bundle' => in_array($scope, ['personal', 'company'], true) && self::bundle($data),
            default => false,
        };
        if (! $valid) {
            throw ValidationException::withMessages(['product' => 'Nieprawidłowa definicja uprawnień produktu.']);
        }
    }

    private static function packageLimits(array $data): bool
    {
        $accounts = $data['accounts'] ?? ['private', 'company'];
        $categories = $data['categories'] ?? [];

        return is_array($accounts) && array_is_list($accounts) && $accounts !== []
            && count(array_filter($accounts, fn ($type) => in_array($type, ['private', 'company'], true))) === count($accounts)
            && is_array($categories) && array_is_list($categories) && count($categories) <= 30
            && count(array_filter($categories, fn ($id) => self::integer($id, 1, PHP_INT_MAX))) === count($categories)
            && self::integer($data['active_limit'] ?? 120, 1, 120);
    }

    private static function promoDays(array $data, int $days): bool
    {
        return in_array($days, [1, 3, 7, 14, 30], true) && (($data['variant'] ?? '') !== 'bump' || $days === 1);
    }

    private static function term(array $data, int $days): bool
    {
        $months = $data['months'] ?? null;

        return in_array($data['tier'] ?? '', ['premium', 'business', 'pro'], true)
            && in_array($months, [0, 3, 6, 12], true)
            && ($months !== 0 || $days === 30)
            && self::integer($data['answers'] ?? 0, 0, 250)
            && self::integer($data['contacts'] ?? 0, 0, 250);
    }

    private static function bundle(array $data): bool
    {
        $components = $data['components'] ?? null;
        if (! is_array($components) || ! array_is_list($components) || count($components) < 2 || count($components) > 8) {
            return false;
        }
        $plans = 0;
        foreach ($components as $component) {
            if (! is_array($component) || ! self::integer($component['days'] ?? null, 1, 730)) {
                return false;
            }
            $kind = $component['kind'] ?? '';
            $hours = $component['hours'] ?? 0;
            $variant = is_string($component['variant'] ?? null) ? $component['variant'] : '';
            $company = $data['scope'] === 'company';
            $units = self::integer($component['units'] ?? null, 1, 250);
            $valid = match ($kind) {
                'publication' => $units,
                'photos' => $units && self::integer($component['extra'] ?? null, 1, 10),
                'listing_promo', 'company_promo' => $units && is_int($hours) && $hours % 24 === 0
                    && self::promoDays($component, intdiv($hours, 24))
                    && ($kind === 'listing_promo' ? isset(self::LISTING_PROMOTIONS[$variant]) : $company && isset(self::COMPANY_PROMOTIONS[$variant])),
                'subscription' => $company && ++$plans === 1 && self::term($component, $component['days']),
                'leads' => $company && $units && in_array($component['credit_kind'] ?? '', ['answer', 'contact'], true),
                default => false,
            };
            if (! $valid) {
                return false;
            }
        }

        return true;
    }

    private static function integer(mixed $value, int $min, int $max): bool
    {
        return is_int($value) && $value >= $min && $value <= $max;
    }

    public static function schedule(?string $value): ?string
    {
        if (! $value) {
            return null;
        }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value, new \DateTimeZone('Europe/Warsaw'));
        if (! $date || $date->format('Y-m-d\TH:i') !== $value || $date > now()->addDays(90)) {
            Finance::fail('Wybierz prawidłowy termin promocji w ciągu najbliższych 90 dni.');
        }

        return $date->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s');
    }
}
