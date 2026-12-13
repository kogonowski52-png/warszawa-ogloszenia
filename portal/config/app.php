<?php

$installation = require __DIR__.'/installation.php';

return [
    'name' => $installation['name'],
    'env' => env('APP_ENV', 'production'),
    'debug' => (bool) env('APP_DEBUG', false),
    'url' => $installation['url'],
    'timezone' => 'UTC',
    'locale' => $installation['locale'],
    'fallback_locale' => 'pl',
    'faker_locale' => 'pl_PL',
    'cipher' => 'AES-256-CBC',
    'key' => env('APP_KEY'),
    'previous_keys' => array_filter(explode(',', (string) env('APP_PREVIOUS_KEYS', ''))),
    'maintenance' => ['driver' => 'file'],
];
