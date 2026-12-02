<?php

return [
    'maps' => [
        'enabled' => (bool) env('PORTAL_MAP_ENABLED', true),
        'tiles' => env('PORTAL_MAP_TILE_URL'),
        'attribution' => env('PORTAL_MAP_ATTRIBUTION', '© OpenStreetMap contributors'),
        'attribution_url' => env('PORTAL_MAP_ATTRIBUTION_URL', 'https://www.openstreetmap.org/copyright'),
        'max_zoom' => 17,
    ],
    'alerts' => (bool) env('PORTAL_SEARCH_ALERTS', true),
    'metrics' => (bool) env('PORTAL_SEARCH_METRICS', true),
];
