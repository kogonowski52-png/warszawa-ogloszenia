<?php

$installation = require __DIR__.'/installation.php';
$demo = env('APP_ENV') === 'local' && (bool) env('PORTAL_DEMO', false);

return [
    'default' => $demo ? 'array' : 'smtp',
    'mailers' => [
        'array' => ['transport' => 'array'],
        'smtp' => [
            'transport' => 'smtp',
            'scheme' => env('MAIL_SCHEME', 'smtps'),
            'host' => env('MAIL_HOST', 'localhost'),
            'port' => (int) env('MAIL_PORT', 465),
            'username' => env('MAIL_USERNAME'),
            'password' => env('MAIL_PASSWORD'),
            'timeout' => 8,
        ],
    ],
    'from' => ['address' => env('MAIL_FROM_ADDRESS', $demo ? 'portal@preview.example.test' : null), 'name' => env('MAIL_FROM_NAME', $installation['name'])],
];
