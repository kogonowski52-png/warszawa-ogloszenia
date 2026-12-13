<?php

namespace App\Modules\Core;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use stdClass;

final class PortalInstallation
{
    private const CACHE = 'portal.installation.state';

    public static function state(): stdClass
    {
        $state = Cache::remember(self::CACHE, 30, static fn (): stdClass => DB::table('portal_installation')->where('id', 1)->firstOrFail());
        abort_unless($state->profile_key === InstallationProfile::current()->id, 503);

        return $state;
    }

    public static function lock(): stdClass
    {
        $state = DB::table('portal_installation')->where('id', 1)->lockForUpdate()->firstOrFail();
        abort_unless($state->profile_key === InstallationProfile::current()->id, 503);

        return $state;
    }

    public static function forget(): void
    {
        Cache::forget(self::CACHE);
    }
}
