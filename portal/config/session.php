<?php

return [
    'driver' => env('APP_ENV') === 'testing' ? env('SESSION_DRIVER', 'array') : 'portal-database',
    'lifetime' => 90,
    'table' => 'sessions',
    'connection' => 'mysql',
    'expire_on_close' => false,
    'encrypt' => true,
    'files' => storage_path('framework/sessions'),
    'lottery' => [0, 100],
    'cookie' => 'warszawa_uslugi_session',
    'path' => rtrim((string) parse_url((string) env('APP_URL', 'https://warszawa-uslugi.pl/ogloszenia'), PHP_URL_PATH), '/').'/',
    'domain' => null,
    'secure' => (bool) env('SESSION_SECURE_COOKIE', true),
    'http_only' => true,
    'same_site' => 'lax',
    'partitioned' => false,
];
