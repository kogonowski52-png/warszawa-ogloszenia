<?php

use App\Modules\Administration\SystemController;
use App\Modules\Categories\CategoryController;
use App\Modules\Core\HomeController;
use App\Modules\Listings\ListingController;
use App\Modules\Search\SearchController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/kategorie', CategoryController::class)->name('categories');
Route::get('/szukaj', SearchController::class)->middleware('throttle:market-search')->name('search');
Route::get('/oferta/{publicId}', ListingController::class)->whereUlid('publicId')->name('listing');

Route::get('/sitemap.xml', static fn () => response()->view('market.sitemap', [
    'urls' => config('portal.seo.index') ? [rtrim(route('home'), '/').'/', route('categories')] : [],
], headers: ['Content-Type' => 'application/xml; charset=UTF-8']))->name('sitemap');

Route::middleware('auth')->group(function (): void {
    Route::view('/konto', 'account.index')->name('account');

    Route::prefix('admin')->name('admin.')->middleware('can:portal-admin')->group(function (): void {
        Route::get('/', [SystemController::class, 'dashboard'])->name('home');
        Route::get('/kolejka', [SystemController::class, 'queues'])->name('queues');
        Route::get('/audyt', [SystemController::class, 'audit'])->name('audit');
        Route::get('/ustawienia', [SystemController::class, 'settings'])->name('settings');
    });
});
