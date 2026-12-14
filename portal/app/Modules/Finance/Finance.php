<?php

namespace App\Modules\Finance;

use App\Modules\Monetization\FinancialRollups;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use stdClass;

final class Finance
{
    public const PERMISSIONS = ['orders', 'payments', 'documents', 'products', 'prices', 'coupons', 'refund_request',
        'refund_approve', 'reconcile', 'corrections', 'tax', 'providers', 'ksef', 'export'];

    public const DELIVERY = ['publication', 'company', 'leads', 'renewal', 'listing_package', 'subscription', 'listing_promo', 'company_promo', 'bundle', 'photo_package', 'ad_campaign', 'sponsored_article'];

    public const MAX_GROSS = 100_000_000;

    public static function mode(): string
    {
        $mode = config('finance.mode');

        return match (true) {
            $mode === 'AUTOMATED_TEST' && app()->environment('testing') && strlen((string) config('finance.test_key')) >= 32 => $mode,
            $mode === 'SANDBOX' && app()->environment(['local', 'staging']) && self::secureUrl() => $mode,
            $mode === 'LIVE' && app()->environment('production') && config('finance.live_approved') === true && self::secureUrl()
                && parse_url((string) config('app.url'), PHP_URL_HOST) === config('installation.production_host') => $mode,
            default => 'DISABLED',
        };
    }

    /** @return array<string,mixed> */
    public static function settings(): array
    {
        return self::decode((string) DB::table('finance_settings')->where('id', 1)->value('options'));
    }

    public static function seller(string $mode): ?stdClass
    {
        $version = DB::table('finance_sellers')->where('effective_at', '<=', now())->orderByDesc('effective_at')->first();
        if (! $version || ! $version->approved_at) {
            return null;
        }
        $version->profile = self::unseal($version->profile_cipher);

        if (($version->profile['environment'] ?? null) !== $mode || ($mode === 'LIVE' && (
            empty($version->profile['legal_review']) || ($version->profile['ksef'] === 'company'
                && (config('finance.ksef.production_approved') !== true || strlen((string) config('finance.ksef.production_token')) < 12))
        ))) {
            return null;
        }

        return $version;
    }

    public static function outboundUrl(string $route, mixed $parameters = []): string
    {
        return rtrim((string) config('app.url'), '/').'/'.ltrim(route($route, $parameters, false), '/');
    }

    public static function secureUrl(): bool
    {
        $origin = parse_url((string) config('app.url'));

        return ($origin['scheme'] ?? null) === 'https' && isset($origin['host']) && ! isset($origin['user']) && ! isset($origin['pass'])
            && rtrim($origin['path'] ?? '', '/') === '/ogloszenia' && ! isset($origin['query']) && ! isset($origin['fragment']);
    }

    public static function json(mixed $value): string
    {
        return json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /** @return array<string,mixed> */
    public static function decode(string $value): array
    {
        return json_decode($value, true, depth: 24, flags: JSON_THROW_ON_ERROR);
    }

    /** @param array<string,mixed> $value */
    public static function seal(array $value): string
    {
        return Crypt::encryptString(self::json($value));
    }

    /** @return array<string,mixed> */
    public static function unseal(string $value): array
    {
        return self::decode(Crypt::decryptString($value));
    }

    public static function zl(int $grosze): string
    {
        return str_replace('.', ',', self::decimal($grosze)).' zł';
    }

    public static function decimal(int $grosze): string
    {
        return ($grosze < 0 ? '-' : '').intdiv(abs($grosze), 100).'.'.str_pad((string) (abs($grosze) % 100), 2, '0', STR_PAD_LEFT);
    }

    public static function rounded(int $numerator, int $denominator): int
    {
        return intdiv($numerator + intdiv($denominator, 2), $denominator);
    }

    /** @param array<string,mixed> $details */
    public static function audit(string $event, ?int $order = null, ?int $actor = null, ?int $entity = null, array $details = []): void
    {
        $id = DB::table('finance_audit')->insertGetId(['order_id' => $order, 'actor_id' => $actor, 'entity_id' => $entity,
            'event' => $event, 'details' => self::json($details), 'created_at' => now()]);
        FinancialRollups::auditEvent($event, $order);
        if ($order !== null && isset(FinanceWork::NOTICES[$event])) {
            FinanceWork::queue('notify', $id);
        }
    }

    /** @param array<string,mixed> $details */
    public static function issue(string $key, string $kind, ?int $order = null, array $details = []): void
    {
        DB::table('finance_issues')->insertOrIgnore(['issue_key' => $key, 'order_id' => $order, 'kind' => $kind,
            'details' => self::json($details), 'created_at' => now()]);
    }

    public static function fail(string $message, string $field = 'cart'): never
    {
        throw ValidationException::withMessages([$field => $message]);
    }
}
