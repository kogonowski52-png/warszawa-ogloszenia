<?php

return [
    'default' => env('CACHE_STORE', 'file'),
    'prefix' => 'warszawa_uslugi_',
    'stores' => [
        'array' => ['driver' => 'array', 'serialize' => false],
        'file' => ['driver' => 'file', 'path' => storage_path('framework/cache/data')],
        'database' => ['driver' => 'database', 'table' => 'cache', 'lock_table' => 'cache_locks'],
    ],
];
