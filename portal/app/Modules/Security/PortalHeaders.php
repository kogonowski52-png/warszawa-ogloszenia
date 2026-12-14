<?php

namespace App\Modules\Security;

use App\Modules\Advertising\AdDelivery;
use App\Modules\Advertising\AdSense\Settings as AdSenseSettings;
use App\Modules\GuestPublications\GuestCaptcha;
use App\Modules\Identity\GoogleController;
use App\Modules\Search\MapSettings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class PortalHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        return self::apply($next($request), $request);
    }

    public static function apply(Response $response, Request $request): Response
    {
        $destinations = GoogleController::enabled() ? "'self' https://accounts.google.com" : "'self'";
        $mapOrigin = $request->routeIs('search', 'companies.index', 'companies.category', 'companies.location', 'companies.show', 'jobs.index', 'jobs.landing') && config('search.maps.enabled') ? MapSettings::client()['origin'] : null;
        $cmpUrl = $request->attributes->get('adsense.cmp');
        $live = $request->attributes->getBoolean('adsense.live_surface');
        $cmp = is_string($cmpUrl) ? ' https://'.parse_url($cmpUrl, PHP_URL_HOST) : '';
        $provider = $live ? ' '.AdSenseSettings::GOOGLE_SCRIPT.' https://*.g.doubleclick.net https://*.googlesyndication.com' : '';
        $captcha = $request->attributes->getBoolean('guest.captcha') ? ' '.GuestCaptcha::ORIGIN : '';
        $video = $request->routeIs('cms.show') && $request->attributes->getBoolean('cms.video')
            ? ' https://www.youtube-nocookie.com https://player.vimeo.com' : '';
        $integrations = $cmp !== '' || $live || $captcha !== '' || $video !== ''
            ? "; script-src 'self'$cmp$provider$captcha; connect-src 'self'$cmp$provider$captcha; frame-src 'self'$cmp$provider$captcha$video"
            : '';
        $response->headers->set('Content-Security-Policy', "default-src 'self'; base-uri 'self'; frame-ancestors 'none'; form-action $destinations; object-src 'none'; img-src 'self' data:".($mapOrigin ? " $mapOrigin" : '').$cmp.$provider.$integrations);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation='.($request->routeIs('search', 'home') ? '(self)' : '()'));
        if (AdDelivery::hasSurface($request->route()?->getName() ?? '') || $request->routeIs('privacy.*', 'adsense.permit')) {
            $response->headers->set('Cache-Control', 'private, no-store');
        }
        if ($request->routeIs('guest.*', 'support.*', 'cms.newsletter.*', 'cms.api.*', 'cms.comments.*', 'search.history', 'catalog.menu', 'messages.*', 'notifications.*', 'companies.inquiry', 'companies.contact', 'companies.review*', 'companies.report*', 'companies.invite*', 'companies.favorite', 'companies.map', 'jobs.map', 'jobs.start', 'jobs.begin', 'jobs.editor', 'jobs.save',
            'finance.webhook.*', 'jobs.image', 'jobs.draft.*', 'jobs.upload', 'jobs.photo.*', 'jobs.submit', 'jobs.bookmark', 'jobs.report') || ($request->routeIs('search') && $request->has('edycja')) || $request->is('konto', 'konto/*', 'admin', 'admin/*', 'logowanie', 'logowanie/*', 'rejestracja', 'odzyskaj-haslo', 'potwierdz-email', 'potwierdzenie/*', 'instalacja/*', 'wylogowanie', 'dodaj', 'ulubione', 'ulubione/*', 'kontakt/*', 'zgloszenie/*')) {
            $response->headers->set('Cache-Control', 'private, no-store');
            $response->headers->set('Referrer-Policy', 'no-referrer');
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        } elseif (! config('portal.seo.index') || $request->routeIs('search', 'search.*', 'cms.search', 'catalog.combination') || $response->isClientError()
            || ($request->routeIs('cms.show') && ! $request->attributes->get('cms.presentation')?->is_indexable)) {
            $response->headers->set('X-Robots-Tag', 'noindex, follow');
        }

        return $response;
    }
}
