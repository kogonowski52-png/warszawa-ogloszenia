<?php

return [
    'legal' => [
        'terms' => ['url' => env('PORTAL_TERMS_URL'), 'version' => env('PORTAL_TERMS_VERSION')],
        'privacy' => ['url' => env('PORTAL_PRIVACY_URL'), 'version' => env('PORTAL_PRIVACY_VERSION')],
    ],
    'installation_file' => storage_path('app/private/admin-install.sha256'),
    'session_minutes' => 90,
    'admin_idle_minutes' => 25,
    'admin_confirmation_minutes' => 10,
    'google_enabled' => (bool) env('GOOGLE_ENABLED', false),
    'security_retention_days' => 180,
];
