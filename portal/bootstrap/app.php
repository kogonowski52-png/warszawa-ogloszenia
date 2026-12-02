<?php

use App\Modules\Security\PortalHeaders;
use App\Modules\Security\VerifyFormOrigin;
use App\Modules\System\RunPortalCron;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php')
    ->withCommands([RunPortalCron::class])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustHosts(subdomains: false, at: static function (): array {
            $host = parse_url((string) config('app.url'), PHP_URL_HOST);

            return is_string($host) ? ['^'.preg_quote($host, '/').'$'] : [];
        });
        $middleware->web(replace: [PreventRequestForgery::class => VerifyFormOrigin::class]);
        $middleware->append(PortalHeaders::class);
        $middleware->redirectGuestsTo(static fn () => route('home'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->respond(static fn (Response $response, Throwable $error, Request $request): Response => PortalHeaders::apply($response, $request));
    })
    ->create();
