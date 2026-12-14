<?php

namespace App\Modules\Core;

use App\Modules\Administration\AccountPolicy;
use App\Modules\Administration\AdminNavigation;
use App\Modules\Cms\Cms;
use App\Modules\Cms\CmsFeedFetcher;
use App\Modules\Cms\CmsHttpsFeed;
use App\Modules\Companies\CompanyAccess;
use App\Modules\Finance\Finance;
use App\Modules\Identity\PrivateDatabaseSessionHandler;
use App\Modules\Identity\Registration;
use App\Modules\Listings\Listing;
use App\Modules\Listings\ListingPolicy;
use App\Modules\Monetization\Monetization;
use App\Modules\Security\AbuseSignals;
use App\Modules\System\QueueHistory;
use App\Modules\Users\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Container\Container;
use Illuminate\Http\Request;
use Illuminate\Queue\Events\JobFailed;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Queue\Events\JobQueued;
use Illuminate\Queue\Events\JobReleasedAfterException;
use Illuminate\Queue\Events\JobTimedOut;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

final class PortalServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(InstallationProfile::class, InstallationProfile::configured(...));
        $this->app->singleton(AdminNavigation::class);
        $this->app->bind(CmsFeedFetcher::class, CmsHttpsFeed::class);
    }

    public function boot(): void
    {
        Event::listen(JobQueued::class, [QueueHistory::class, 'queued']);
        Event::listen([JobProcessing::class, JobProcessed::class, JobFailed::class, JobReleasedAfterException::class, JobTimedOut::class], [QueueHistory::class, 'worked']);
        View::composer('*', static function (\Illuminate\View\View $view): void {
            $view->with('installation', InstallationProfile::current());
        });
        Gate::policy(Listing::class, ListingPolicy::class);
        Gate::policy(User::class, AccountPolicy::class);
        foreach (['portal-admin', 'users.read', 'users.private', 'users.status', 'users.roles', 'users.permissions', 'users.sessions', 'admin.audit', 'admin.queue', 'admin.settings', 'listings.manage', 'listings.review', 'listings.rules', 'listings.reports', 'listings.transfer', 'catalog.categories', 'catalog.attributes', 'catalog.locations', 'search.reports', 'messages.moderate', 'communications.configure', 'communications.announce', 'communications.monitor', 'companies.moderate', 'companies.verify', 'companies.manage', 'companies.grants', 'requests.moderate', 'requests.configure', 'requests.evidence', 'requests.credits'] as $permission) {
            Gate::define($permission, static fn (User $user): bool => $user->hasPermission($permission));
        }
        foreach (Finance::PERMISSIONS as $finance) {
            Gate::define('finance.'.$finance, static fn (User $user): bool => $user->hasPermission('finance.'.$finance));
        }
        foreach (Cms::PERMISSIONS as $permission) {
            Gate::define('cms.'.$permission, static fn (User $user): bool => $user->hasPermission('cms.'.$permission));
        }
        foreach (Monetization::PERMISSIONS as $permission) {
            Gate::define('monetization.'.$permission, static fn (User $user): bool => $user->hasPermission('monetization.'.$permission));
        }
        foreach (['inventory', 'prices', 'moderate', 'reports'] as $permission) {
            Gate::define('advertising.'.$permission, static fn (User $user): bool => $user->hasPermission('advertising.'.$permission));
        }
        foreach (['configure', 'moderate', 'reports'] as $permission) {
            Gate::define('adsense.'.$permission, static fn (User $user): bool => $user->hasPermission('adsense.'.$permission));
        }
        foreach (['portal.appearance', 'portal.media', 'admin.maintenance', 'admin.backups', 'admin.audit.export', 'admin.queue.retry', 'admin.metrics', 'users.registration-risk', 'support.manage', 'listings.control'] as $permission) {
            Gate::define($permission, static fn (User $user): bool => $user->hasPermission($permission));
        }
        Gate::define('company.resource', static fn (User $user, \stdClass $site, string $ability): bool => CompanyAccess::permitted($site, $user, $ability));
        Session::extend('portal-database', fn (Container $app) => new PrivateDatabaseSessionHandler(DB::connection('mysql'), 'sessions', (int) config('session.lifetime'), $app));

        RateLimiter::for('market-search', static fn (Request $request): Limit => Limit::perMinute(60)->by((string) $request->ip()));
        RateLimiter::for('market-suggest', static fn (Request $request): Limit => Limit::perMinute(35)->by((string) $request->ip()));
        RateLimiter::for('market-map', static fn (Request $request): Limit => Limit::perMinute(24)->by((string) $request->ip()));
        RateLimiter::for('account-login', static fn (Request $request): Limit => Limit::perMinute(10)->by((string) $request->ip()));
        RateLimiter::for('account-address', static function (Request $request): array {
            $input = $request->input('email');
            $address = is_string($input) ? Registration::email(mb_substr($input, 0, 254)) : '';

            $limits = [Limit::perMinute(20)->by('ip:'.$request->ip()), Limit::perMinutes(5, 6)->by('address:'.$request->route()?->getName().':'.hash('sha256', $address))];
            if ($request->routeIs('register.submit')) {
                foreach ($limits as $limit) {
                    $limit->response(static function (Request $request, array $headers) {
                        app(AbuseSignals::class)->observe('register-throttle', (string) $request->ip());
                        abort(429, 'Zbyt wiele prób. Spróbuj ponownie później.', $headers);
                    });
                }
            }

            return $limits;
        });
        RateLimiter::for('account-factor', static fn (Request $request): array => [
            Limit::perMinute(18)->by('ip:'.$request->ip()),
            Limit::perMinutes(5, 6)->by('account:'.($request->user()->id ?? $request->session()->get('identity.challenge.user', $request->ip()))),
        ]);
        RateLimiter::for('account-install', static fn (Request $request): Limit => Limit::perMinutes(10, 12)->by((string) $request->ip()));
        RateLimiter::for('listings', static fn (Request $request): Limit => Limit::perMinute(45)->by((string) ($request->user()->id ?? $request->ip())));
        RateLimiter::for('listing-upload', static fn (Request $request): Limit => Limit::perMinute(18)->by((string) $request->user()->id));
        RateLimiter::for('listing-contact', static fn (Request $request): array => [
            Limit::perMinute(18)->by('ip:'.$request->ip()), Limit::perHour(45)->by('actor:'.($request->user()->id ?? $request->ip())),
        ]);
        RateLimiter::for('listing-report', static fn (Request $request): Limit => Limit::perHour(12)->by((string) ($request->user()->id ?? $request->ip())));
        foreach (['communication-read' => 28, 'communication-write' => 40, 'communication-upload' => 8, 'communication-media' => 100] as $name => $perMinute) {
            RateLimiter::for($name, static fn (Request $request): Limit => Limit::perMinute($perMinute)->by((string) ($request->user()->id ?? $request->ip())));
        }
        RateLimiter::for('jobs-contact', static fn (Request $request): Limit => Limit::perHour(30)->by((string) ($request->user()->id ?? $request->ip())));
        RateLimiter::for('support-contact', static function (Request $request): array {
            $address = $request->input('email');
            $actor = is_string($address) ? Str::lower(mb_substr($address, 0, 254)) : (string) ($request->user()->id ?? $request->ip());

            return [Limit::perMinute(15)->by('ip:'.$request->ip()),
                Limit::perHour($request->routeIs('support.create', 'support.resend') ? 5 : 20)
                    ->by($request->route()?->getName().':'.AbuseSignals::key('support-limit', $actor))];
        });
        RateLimiter::for('support-verify', static fn (Request $request): array => [
            Limit::perMinute(10)->by('ip:'.$request->ip()),
            Limit::perMinutes(10, 8)->by('case:'.$request->route('ticket')),
        ]);
        RateLimiter::for('guest-verify', static fn (Request $request): Limit => Limit::perMinute(12)
            ->by(AbuseSignals::key('guest-verify', (string) $request->ip())));
        RateLimiter::for('cms-api', static fn (Request $request): array => [
            Limit::perMinute(40)->by('origin:'.$request->ip()),
            Limit::perMinute(24)->by('key:'.hash('sha256', substr((string) $request->bearerToken(), 0, 100))),
        ]);
        RateLimiter::for('account-write', static fn (Request $request): Limit => Limit::perMinute(30)->by((string) ($request->user()->id ?? $request->ip())));
    }
}
