<?php

use App\Modules\Users\User;

return [
    'defaults' => ['guard' => 'warszawa_uslugi', 'passwords' => 'users'],
    'guards' => ['warszawa_uslugi' => ['driver' => 'session', 'provider' => 'users']],
    'providers' => ['users' => ['driver' => 'eloquent', 'model' => User::class]],
];
