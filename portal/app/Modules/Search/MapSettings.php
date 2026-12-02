<?php

namespace App\Modules\Search;

final class MapSettings
{
    /** @return array{tiles:?string,origin:?string,attribution:string,attributionUrl:?string,maxZoom:int} */
    public static function client(): array
    {
        $template = (string) config('search.maps.tiles');
        $origin = null;
        if ($template !== '' && preg_match('~\Ahttps://([a-z0-9][a-z0-9.-]+)(/[^\s<>"\']+)\z~iD', $template, $parts)
            && str_contains($parts[2], '{z}') && str_contains($parts[2], '{x}') && str_contains($parts[2], '{y}')) {
            $origin = 'https://'.$parts[1];
        }
        $attribution = (string) config('search.maps.attribution_url');

        return ['tiles' => $origin ? $template : null, 'origin' => $origin,
            'attribution' => (string) config('search.maps.attribution'),
            'attributionUrl' => preg_match('~\Ahttps://[a-z0-9.-]+/[^\s<>"\']*\z~iD', $attribution) ? $attribution : null,
            'maxZoom' => (int) config('search.maps.max_zoom')];
    }
}
