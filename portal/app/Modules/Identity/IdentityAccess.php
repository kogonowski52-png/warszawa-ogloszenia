<?php

namespace App\Modules\Identity;

use App\Modules\Users\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class IdentityAccess
{
    public function __construct(private AccountSessions $sessions) {}

    public function handle(Request $request, Closure $next, string $requirement): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->isAvailable(), 403);

        if ($requirement === 'verified' && ! $user->email_verified_at) {
            if ($request->isMethod('GET')) {
                $request->session()->put('url.intended', $request->fullUrl());
            }

            return to_route('email.notice');
        }

        if ($requirement === 'admin') {
            if (! $user->two_factor_secret) {
                return to_route('security.index')->with('notice', 'Włącz weryfikację dwuetapową, aby otworzyć administrację.');
            }
            $last = $request->session()->get('identity.admin_last', now()->timestamp);
            if (! $request->session()->get('identity.factor') || $last < now()->subMinutes((int) config('accounts.admin_idle_minutes'))->timestamp) {
                $this->sessions->end($request);
                if ($request->isMethod('GET')) {
                    $request->session()->put('url.intended', $request->fullUrl());
                }

                return to_route('login')->with('notice', 'Zaloguj się ponownie, aby otworzyć administrację.');
            }
            $request->session()->put('identity.admin_last', now()->timestamp);
        }

        if ($requirement === 'confirmed' && (int) $request->session()->get('identity.confirmed') < now()->subMinutes((int) config('accounts.admin_confirmation_minutes'))->timestamp) {
            $adminReturn = $request->routeIs('admin.cms.*') ? 'admin.cms.index' : ($user->can('users.read') ? 'admin.users.index' : 'admin.home');
            $return = $request->routeIs('guest.claim.*') ? 'guest.index' : 'security.index';
            $request->session()->put('security.return', $request->routeIs('admin.*') ? $adminReturn : $return);

            return to_route('security.confirm')->with('notice', 'Potwierdź tożsamość i ponów operację.');
        }

        return $next($request);
    }
}
