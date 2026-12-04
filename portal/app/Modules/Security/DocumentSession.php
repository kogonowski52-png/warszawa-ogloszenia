<?php

namespace App\Modules\Security;

use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Session\SessionManager;

final class DocumentSession extends StartSession
{
    public function __construct(SessionManager $manager, CacheFactory $cache)
    {
        parent::__construct($manager, static fn () => $cache);
    }

    protected function storeCurrentUrl(Request $request, $session): void
    {
        $destination = $request->headers->get('Sec-Fetch-Dest');
        if (($destination !== null && $destination !== 'document' && $destination !== 'iframe')
            || $request->expectsJson()
            || $request->routeIs('*.image', '*.file', 'ads.media', 'ads.media.public', 'admin.ads.media', 'messages.badges', 'companies.map', 'search.map', 'jobs.map')) {
            return;
        }

        parent::storeCurrentUrl($request, $session);
    }
}
