<?php

return [
    'name' => env('APP_NAME', 'Warszawa Usługi'),
    'env' => env('APP_ENV', 'production'),
    'debug' => (bool) env('APP_DEBUG', false),
    'url' => env('APP_URL', 'https://warszawa-uslugi.pl/ogloszenia'),
    'timezone' => 'UTC',
    'locale' => 'pl',
    'fallback_locale' => 'pl',
    'faker_locale' => 'pl_PL',
    'cipher' => 'AES-256-CBC',
    'key' => env('APP_KEY'),
    'previous_keys' => array_filter(explode(',', (string) env('APP_PREVIOUS_KEYS', ''))),
    'maintenance' => ['driver' => 'file'],
];
