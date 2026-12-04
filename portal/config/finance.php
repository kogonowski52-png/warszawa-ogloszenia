<?php

return [
    'mode' => env('FINANCE_MODE', 'DISABLED'),
    'live_approved' => env('FINANCE_LIVE_APPROVED', false),
    'test_key' => env('FINANCE_TEST_KEY'),
    'providers' => [
        'p24' => [
            'SANDBOX' => [
                'merchant' => env('FINANCE_P24_SANDBOX_MERCHANT'),
                'pos' => env('FINANCE_P24_SANDBOX_POS'),
                'key' => env('FINANCE_P24_SANDBOX_KEY'),
                'crc' => env('FINANCE_P24_SANDBOX_CRC'),
            ],
            'LIVE' => [
                'merchant' => env('FINANCE_P24_LIVE_MERCHANT'),
                'pos' => env('FINANCE_P24_LIVE_POS'),
                'key' => env('FINANCE_P24_LIVE_KEY'),
                'crc' => env('FINANCE_P24_LIVE_CRC'),
            ],
        ],
        'payu' => [
            'SANDBOX' => [
                'merchant' => env('FINANCE_PAYU_SANDBOX_POS'),
                'secret' => env('FINANCE_PAYU_SANDBOX_CLIENT_SECRET'),
                'signature' => env('FINANCE_PAYU_SANDBOX_SECOND_KEY'),
            ],
            'LIVE' => [
                'merchant' => env('FINANCE_PAYU_LIVE_POS'),
                'secret' => env('FINANCE_PAYU_LIVE_CLIENT_SECRET'),
                'signature' => env('FINANCE_PAYU_LIVE_SECOND_KEY'),
            ],
        ],
    ],
    'ksef' => [
        'test_token' => env('FINANCE_KSEF_TEST_TOKEN'),
        'production_token' => env('FINANCE_KSEF_PRODUCTION_TOKEN'),
        'production_approved' => env('FINANCE_KSEF_PRODUCTION_APPROVED', false),
    ],
];
