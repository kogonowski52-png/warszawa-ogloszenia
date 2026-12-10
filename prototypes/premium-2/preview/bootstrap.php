<?php

use App\Modules\Catalog\CatalogTree;
use App\Modules\Companies\CompanyData;
use App\Modules\Listings\Listing;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

return static function (string $publicPath, string $variant): void {
    $private = dirname(__DIR__);
    define('LARAVEL_START', microtime(true));
    require $private.'/vendor/autoload.php';
    $app = require $private.'/bootstrap/app.php';
    $app->usePublicPath($publicPath);
    $app->booted(static function (Application $app) use ($variant): void {
        $config = $app->make('config');
        abort_unless($app->environment('local') && $config->get('database.connections.mysql.database') === 'wu_premium_review', 404);
        $config->set('session.cookie', 'warszawa_premium_review_session');

        $views = $app->make('view');
        $views->addNamespace('premium', __DIR__.'/views');
        $views->share('premiumVariant', $variant);
        $views->share('premiumNames', [
            'a' => 'Metropolitan Premium',
            'b' => 'Marketplace Pro',
            'c' => 'Business & Local',
        ]);
        foreach ([
            'market.home' => 'home',
            'components.layouts.public' => 'layout',
            'components.market.card' => 'card',
        ] as $original => $replacement) {
            $views->creator($original, static function (View $view) use ($replacement): void {
                if (request()->routeIs('home', 'search', 'listing')) {
                    $view->setPath(__DIR__.'/views/'.$replacement.'.blade.php');
                }
            });
        }

        $views->composer('market.home', static function (View $view): void {
            $promoted = $view->getData()['sponsored']->pluck('item.id');
            $latest = Listing::publicCatalog()->whereNotIn('id', $promoted)->orderByDesc('published_at')->orderByDesc('id')->limit(8)->get();
            $companies = CompanyData::publicQuery()
                ->leftJoin('locations', 'locations.id', '=', 'c.location_id')
                ->leftJoin('categories', 'categories.id', '=', 'c.category_id')
                ->addSelect('locations.name as place', 'categories.name as specialty')
                ->where('c.has_portfolio', true)->orderByDesc('c.views_count')->limit(4)->get();
            $covers = DB::table('company_assets')->whereIn('company_id', $companies->pluck('id'))
                ->where('kind', 'cover')->whereNotNull('published_at')->whereNull('removed_at')->get()->keyBy('company_id');
            $byCategory = Listing::publicCatalog()->withoutEagerLoads()->selectRaw('category_id, count(*) as total')
                ->groupBy('category_id')->pluck('total', 'category_id');
            $tree = app(CatalogTree::class);
            $counts = $tree->roots()->mapWithKeys(static fn ($category) => [
                $category->slug => array_sum(array_map(static fn ($id) => (int) $byCategory->get($id), $tree->descendants('category', $category->id))),
            ]);
            $view->with(compact('latest', 'companies', 'covers', 'counts'));
        });

        $views->composer('components.market.card', static function (View $view): void {
            if (! request()->routeIs('home', 'search', 'listing')) {
                return;
            }
            $favorites = request()->attributes->get('premium.favorites');
            if ($favorites === null) {
                $favorites = auth()->check()
                    ? DB::table('listing_favorites')->where('user_id', auth()->id())->pluck('listing_id')->all()
                    : session()->get('listings.favorites', []);
                request()->attributes->set('premium.favorites', $favorites);
            }
            $view->with('premiumFavorites', $favorites);
        });

        if ($variant === 'c') {
            $views->composer('market.search', static function (View $view): void {
                $filter = $view->getData()['filter'];
                $view->with('filter', $filter + ['widok' => 'lista']);
            });
        }
    });
    $app->handleRequest(Request::capture());
};
