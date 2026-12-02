<?php

use App\Modules\Catalog\AttributeAdministration;
use App\Modules\Catalog\CatalogAdministration;
use App\Modules\Catalog\CatalogLanding;
use App\Modules\Categories\CategoryController;
use App\Modules\Search\SavedSearches;
use App\Modules\Search\SearchAdministration;
use App\Modules\Search\SearchController;
use App\Modules\Search\SearchHistory;
use App\Modules\Search\SearchSuggestions;
use Illuminate\Support\Facades\Route;

Route::get('/kategorie/menu', [CategoryController::class, 'menu'])->middleware('throttle:market-suggest')->name('catalog.menu');
Route::get('/kategoria/{slug}', [CatalogLanding::class, 'category'])->where('slug', '[a-z0-9-]{1,100}')->name('catalog.category');
Route::get('/kategoria/{slug}/grafika', [CatalogLanding::class, 'image'])->where('slug', '[a-z0-9-]{1,100}')->name('catalog.image');
Route::get('/kategoria/{category}/lokalizacja/{location}', [CatalogLanding::class, 'combination'])
    ->where(['category' => '[a-z0-9-]{1,100}', 'location' => '[a-z0-9-]{1,100}'])->name('catalog.combination');
Route::get('/lokalizacje', [CatalogLanding::class, 'places'])->name('catalog.locations');
Route::get('/lokalizacja/{slug}', [CatalogLanding::class, 'location'])->where('slug', '[a-z0-9-]{1,100}')->name('catalog.location');
Route::get('/sitemap-katalog.xml', [CatalogLanding::class, 'sitemap'])->name('catalog.sitemap');

Route::get('/szukaj/podpowiedzi', SearchSuggestions::class)->middleware('throttle:market-suggest')->name('search.suggest');
Route::get('/szukaj/mapa', [SearchController::class, 'map'])->middleware('throttle:market-map')->name('search.map');
Route::post('/szukaj/interakcja', [SearchController::class, 'track'])->middleware('throttle:market-suggest')->name('search.track');
Route::get('/historia-wyszukiwania', [SearchHistory::class, 'show'])->name('search.history');
Route::post('/historia-wyszukiwania', [SearchHistory::class, 'change'])->middleware('throttle:account-write')->name('search.history.change');
Route::prefix('konto/wyszukiwania')->middleware(['auth', 'identity:verified'])->controller(SavedSearches::class)->group(function (): void {
    Route::get('/', 'index')->name('search.saved');
    Route::post('/', 'create')->middleware('throttle:account-write')->name('search.saved.create');
    Route::patch('/{searchId}', 'update')->whereUlid('searchId')->middleware('throttle:account-write')->name('search.saved.update');
    Route::delete('/{searchId}', 'remove')->whereUlid('searchId')->middleware('throttle:account-write')->name('search.saved.remove');
});

Route::prefix('admin')->middleware(['auth', 'identity:verified', 'can:portal-admin', 'identity:admin'])->group(function (): void {
    Route::prefix('katalog')->name('admin.catalog.')->group(function (): void {
        Route::get('/{surface}', [CatalogAdministration::class, 'index'])->whereIn('surface', ['category', 'location'])->name('tree');
        Route::post('/{surface}', [CatalogAdministration::class, 'store'])->whereIn('surface', ['category', 'location'])->middleware('throttle:account-write')->name('save');
        Route::post('/{surface}/kolejnosc', [CatalogAdministration::class, 'order'])->whereIn('surface', ['category', 'location'])->middleware('throttle:account-write')->name('order');
        Route::get('/location/import', [CatalogAdministration::class, 'importForm'])->name('import');
        Route::post('/location/import', [CatalogAdministration::class, 'import'])->middleware(['identity:confirmed', 'throttle:account-write'])->name('import.run');
        Route::get('/location/eksport', [CatalogAdministration::class, 'export'])->name('export');
        Route::post('/location/polacz', [CatalogAdministration::class, 'merge'])->middleware(['identity:confirmed', 'throttle:account-write'])->name('merge');
        Route::middleware('can:catalog.attributes')->controller(AttributeAdministration::class)->group(function (): void {
            Route::get('/atrybuty', 'index')->name('attributes');
            Route::post('/atrybuty', 'store')->middleware('throttle:account-write')->name('attributes.save');
            Route::post('/atrybuty/przypisz', 'assign')->middleware('throttle:account-write')->name('attributes.assign');
            Route::match(['get', 'post'], '/slowniki', 'dictionary')->middleware('throttle:account-write')->name('dictionaries');
        });
    });
    Route::prefix('wyszukiwanie')->middleware('can:search.reports')->controller(SearchAdministration::class)->group(function (): void {
        Route::get('/', 'index')->name('admin.search');
        Route::post('/zasieg', 'settings')->middleware('throttle:account-write')->name('admin.search.settings');
        Route::post('/podpowiedzi', 'suggestion')->middleware('throttle:account-write')->name('admin.search.suggestion');
    });
});
