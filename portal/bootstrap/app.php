<?php

use App\Modules\Core\InstallationAvailability;
use App\Modules\Identity\IdentityAccess;
use App\Modules\Identity\ProtectAccountSession;
use App\Modules\Security\DocumentSession;
use App\Modules\Security\PortalHeaders;
use App\Modules\Security\VerifyFormOrigin;
use App\Modules\System\RunPortalCron;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', api: __DIR__.'/../routes/cms-api.php')
    ->withCommands([RunPortalCron::class])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustHosts(subdomains: false, at: static function (): array {
            $host = parse_url((string) config('app.url'), PHP_URL_HOST);

            return is_string($host) ? ['^'.preg_quote($host, '/').'$'] : [];
        });
        $middleware->alias(['identity' => IdentityAccess::class]);
        $middleware->web(append: [ProtectAccountSession::class, InstallationAvailability::class], replace: [StartSession::class => DocumentSession::class, PreventRequestForgery::class => VerifyFormOrigin::class]);
        $middleware->append(PortalHeaders::class);
        $middleware->redirectGuestsTo(static fn () => route('login'));
        $middleware->redirectUsersTo(static fn () => route('account'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['token', 'secret', 'code', 'cf-turnstile-response', 'phone', 'contact', 'body', 'note', 'resolution', 'buyer', 'seller', 'reason', 'decision', 'statement', 'subject', 'message']);
        $exceptions->report(static function (QueryException $error): bool {
            Log::error('Błąd operacji bazy danych.', ['code' => $error->getCode()]);

            return false;
        });
        $exceptions->respond(static fn (Response $response, Throwable $error, Request $request): Response => PortalHeaders::apply($response, $request));
    })
    ->create();
