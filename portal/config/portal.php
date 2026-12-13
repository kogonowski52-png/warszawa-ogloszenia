<?php

$installation = require __DIR__.'/installation.php';

return [
    'logo_asset' => $installation['id'] === 'warszawa' ? 'assets/logo.svg' : $installation['logo'],
    'contact_email' => env('PORTAL_CONTACT_EMAIL'),
    'demo' => env('APP_ENV') === 'local' && (bool) env('PORTAL_DEMO', false),
    'currency' => $installation['currency'],
    'display_timezone' => $installation['display_timezone'],
    'upload' => ['photos' => 12, 'max_kib' => 8192],
    'features' => [
        'registration' => (bool) env('PORTAL_REGISTRATION', false),
        'advertising' => (bool) env('PORTAL_ADVERTISING', false),
        'ad_sales' => (bool) env('PORTAL_AD_SALES', false),
    ],
    'seo' => [
        'index' => (bool) env('PORTAL_INDEX', false),
        'description' => $installation['description'],
    ],
    'integrations' => [
        'payment_provider' => env('PORTAL_PAYMENT_PROVIDER'),
        'geocoding_provider' => env('PORTAL_GEOCODING_PROVIDER'),
        'adsense_publisher' => env('PORTAL_ADSENSE_PUBLISHER'),
    ],
];
