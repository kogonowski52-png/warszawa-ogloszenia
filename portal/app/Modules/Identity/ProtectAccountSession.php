<?php

namespace App\Modules\Identity;

use App\Modules\Users\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

final class ProtectAccountSession
{
    public function __construct(private AccountSessions $sessions) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user instanceof User) {
            return $next($request);
        }

        if ($user->isAvailable() && Auth::viaRemember()) {
            if ($user->two_factor_secret) {
                Auth::logoutCurrentDevice();
                if ($request->isMethod('GET')) {
                    $request->session()->put('url.intended', $request->fullUrl());
                }

                return $this->sessions->challenge($request, $user, true);
            }
            $this->sessions->stamp($request, $user);
        }

        if (! $user->isAvailable() || $request->session()->get('identity.version') !== $user->auth_version) {
            $this->sessions->end($request);
        }

        return $next($request);
    }
}
