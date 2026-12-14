<?php

$installation = require __DIR__.'/installation.php';

return [
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => $installation['url'].'/logowanie/google/powrot',
    ],
];
