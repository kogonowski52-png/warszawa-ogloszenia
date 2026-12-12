<?php

return [
    'logo_asset' => 'assets/logo.svg',
    'contact_email' => env('PORTAL_CONTACT_EMAIL'),
    'demo' => env('APP_ENV') === 'local' && (bool) env('PORTAL_DEMO', false),
    'currency' => 'PLN',
    'display_timezone' => 'Europe/Warsaw',
    'upload' => ['photos' => 12, 'max_kib' => 8192],
    'features' => [
        'registration' => (bool) env('PORTAL_REGISTRATION', false),
        'advertising' => (bool) env('PORTAL_ADVERTISING', false),
        'ad_sales' => (bool) env('PORTAL_AD_SALES', false),
    ],
    'seo' => [
        'index' => (bool) env('PORTAL_INDEX', false),
        'description' => 'Ogłoszenia, usługi i kategorie z Warszawy i okolic.',
    ],
    'integrations' => [
        'payment_provider' => env('PORTAL_PAYMENT_PROVIDER'),
        'geocoding_provider' => env('PORTAL_GEOCODING_PROVIDER'),
        'adsense_publisher' => env('PORTAL_ADSENSE_PUBLISHER'),
    ],
];
