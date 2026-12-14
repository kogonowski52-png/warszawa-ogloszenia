<?php

namespace App\Modules\Core;

use App\Modules\Users\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

final class InstallationAvailability
{
    public function handle(Request $request, Closure $next): Response
    {
        $state = PortalInstallation::state();
        $end = $state->maintenance_ends_at === null ? null : Carbon::parse($state->maintenance_ends_at, 'UTC');
        if (! $state->maintenance_enabled || $end?->isPast()
            || $request->routeIs('finance.webhook.*', 'login', 'login.attempt', 'factor.challenge', 'factor.pass', 'logout')) {
            return $next($request);
        }
        $actor = $request->user();
        if ($actor instanceof User && $actor->isAvailable() && $actor->can('portal-admin')
            && ($request->routeIs('admin.*', 'jobs.admin.*', 'security.*', 'factor.*') || $request->is('admin', 'admin/*'))) {
            return $next($request);
        }
        $message = $state->maintenance_message ?? 'Przywracamy dostęp do portalu.';
        $headers = ['Cache-Control' => 'private, no-store', 'X-Robots-Tag' => 'noindex',
            'Retry-After' => (string) min(86400, max(1, $end === null ? 300 : $end->timestamp - now()->timestamp))];

        return $request->expectsJson()
            ? response()->json(['message' => $message], 503, $headers)
            : response()->view('market.maintenance', compact('message', 'end'), 503, $headers);
    }
}
