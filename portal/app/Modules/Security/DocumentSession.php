<?php

namespace App\Modules\Security;

use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;

final class DocumentSession extends StartSession
{
    protected function storeCurrentUrl(Request $request, $session): void
    {
        $destination = $request->headers->get('Sec-Fetch-Dest');
        if (($destination !== null && $destination !== 'document' && $destination !== 'iframe')
            || $request->expectsJson()
            || $request->routeIs('*.image', '*.file', 'messages.badges', 'companies.map', 'search.map', 'jobs.map')) {
            return;
        }

        parent::storeCurrentUrl($request, $session);
    }
}
