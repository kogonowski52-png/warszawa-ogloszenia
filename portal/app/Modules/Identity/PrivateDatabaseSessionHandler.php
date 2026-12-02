<?php

namespace App\Modules\Identity;

use Illuminate\Session\DatabaseSessionHandler;

final class PrivateDatabaseSessionHandler extends DatabaseSessionHandler
{
    protected function addRequestInformation(&$payload)
    {
        $agent = strtolower((string) $this->container?->make('request')->userAgent());
        $browser = match (true) {
            str_contains($agent, 'edg') => 'Edge',
            str_contains($agent, 'chrome'), str_contains($agent, 'crios') => 'Chrome',
            str_contains($agent, 'firefox'), str_contains($agent, 'fxios') => 'Firefox',
            str_contains($agent, 'safari') => 'Safari',
            default => 'Przeglądarka',
        };
        $platform = match (true) {
            str_contains($agent, 'android') => 'Android',
            str_contains($agent, 'iphone'), str_contains($agent, 'ipad') => 'iOS',
            str_contains($agent, 'windows') => 'Windows',
            str_contains($agent, 'macintosh') => 'macOS',
            str_contains($agent, 'linux') => 'Linux',
            default => 'inne urządzenie',
        };
        $payload['user_agent'] = $browser.' · '.$platform;

        return $this;
    }
}
