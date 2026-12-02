<?php

namespace App\Modules\Core;

use App\Modules\Listings\Listing;
use App\Modules\Listings\ListingPolicy;
use App\Modules\Users\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

final class PortalServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(Listing::class, ListingPolicy::class);
        Gate::define('portal-admin', static fn (User $user): bool => $user->hasPermission('portal-admin'));
        RateLimiter::for('market-search', static fn (Request $request): Limit => Limit::perMinute(60)->by((string) $request->ip()));
    }
}
