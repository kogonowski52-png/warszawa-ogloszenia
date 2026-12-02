<?php

namespace App\Modules\Security;

use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;

final class VerifyFormOrigin extends PreventRequestForgery
{
    // Blade forms carry the session token. The portal uses its own session cookie.
    protected $addHttpCookie = false;
}
