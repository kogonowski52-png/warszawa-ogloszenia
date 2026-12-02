<?php

return [
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => rtrim((string) env('APP_URL', 'https://warszawa-uslugi.pl/ogloszenia'), '/').'/logowanie/google/powrot',
    ],
];
