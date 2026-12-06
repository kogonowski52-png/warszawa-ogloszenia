<?php

namespace App\Modules\Advertising\AdSense;

use App\Modules\Advertising\AdDelivery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use stdClass;

final class Settings
{
    public const GOOGLE_SCRIPT = 'https://pagead2.googlesyndication.com';

    public static function get(): stdClass
    {
        return DB::table('adsense_settings')->where('id', 1)->firstOrFail();
    }

    public static function mode(stdClass $settings, Request $request, bool $respectPreference = true): string
    {
        if (! AdDelivery::browserAllowed($request)
            || ($respectPreference && Privacy::choices($request)['ads'] === false)
            || str_contains(strtolower($request->header('Sec-Purpose', '').' '.$request->header('Purpose', '')), 'prefetch')) {
            return 'off';
        }

        return match ($settings->mode) {
            'test' => config('adsense.test_enabled') && app()->environment('local', 'testing') ? 'test' : 'off',
            'live' => config('adsense.live_approved') && app()->environment('production') && $request->isSecure()
                && $request->getHost() === config('adsense.live_host') && self::publisher($settings->publisher)
                && $settings->cmp_id && self::cmpUrl($settings) ? 'live' : 'off',
            default => 'off',
        };
    }

    public static function publisher(?string $value): bool
    {
        return $value !== null && preg_match('/\Apub-\d{16}\z/', $value) === 1;
    }

    public static function cmpUrl(stdClass $settings): ?string
    {
        $origin = config('adsense.cmp_origin');
        $path = $settings->cmp_path;
        if (! is_string($origin) || ! preg_match('#\Ahttps://[a-z0-9]+(?:[.-][a-z0-9]+)+\z#', $origin)
            || ! is_string($path) || ! preg_match('#\A/[a-zA-Z0-9_-][a-zA-Z0-9/._?=&%-]{0,249}\z#', $path)) {
            return null;
        }

        return $origin.$path;
    }
}
