<?php

$installation = require __DIR__.'/installation.php';

return [
    'test_enabled' => (bool) env('PORTAL_ADSENSE_TEST', false),
    'live_approved' => (bool) env('PORTAL_ADSENSE_LIVE_APPROVED', false),
    'live_host' => env('PORTAL_ADSENSE_LIVE_HOST', $installation['production_host']),
    'cmp_origin' => env('PORTAL_CMP_ORIGIN'),
    'oauth' => [
        'client_id' => env('PORTAL_ADSENSE_OAUTH_CLIENT_ID'),
        'client_secret' => env('PORTAL_ADSENSE_OAUTH_CLIENT_SECRET'),
        'refresh_token' => env('PORTAL_ADSENSE_OAUTH_REFRESH_TOKEN'),
    ],
];
