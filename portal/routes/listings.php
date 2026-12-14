<?php

use App\Modules\Listings\AdminListingChanges;
use App\Modules\Listings\ListingController;
use App\Modules\Listings\ListingInteractions;
use App\Modules\Listings\ListingMediaController;
use App\Modules\Listings\ListingModerationController;
use App\Modules\Listings\ListingReports;
use App\Modules\Listings\ListingTransfer;
use App\Modules\Listings\ListingWizardController;
use App\Modules\Listings\OwnerListingsController;
use Illuminate\Support\Facades\Route;

Route::get('/oferta/{publicId}/{slug?}', ListingController::class)->whereUlid('publicId')->where('slug', '[a-z0-9-]{1,170}')->name('listing');
Route::get('/zdjecie/{publicId}/{image}/{size}', [ListingMediaController::class, 'publicImage'])->whereUlid('publicId')->whereNumber(['image', 'size'])->name('listing.image');
Route::get('/sitemap.xml', [ListingController::class, 'sitemap'])->name('sitemap');
Route::get('/sitemap-oferty/{page}.xml', [ListingController::class, 'sitemapPage'])->whereNumber('page')->name('listing.sitemap');
Route::get('/sitemap-strony.xml', static function () {
    abort_unless(config('portal.seo.index'), 404);

    return response()->view('market.sitemap', ['urls' => [rtrim(route('home'), '/').'/', route('categories')]], headers: ['Content-Type' => 'application/xml; charset=UTF-8']);
})->name('listing.sitemap.base');

Route::get('/ulubione', [ListingInteractions::class, 'favorites'])->name('favorites');
Route::post('/ulubione/{publicId}', [ListingInteractions::class, 'favorite'])->whereUlid('publicId')->middleware('throttle:listings')->name('favorites.add');
Route::delete('/ulubione/{listing:public_id}', [ListingInteractions::class, 'removeFavorite'])->whereUlid('listing')->middleware('throttle:listings')->name('favorites.remove');
Route::post('/kontakt/{publicId}', [ListingInteractions::class, 'reveal'])->whereUlid('publicId')
    ->middleware(['auth', 'identity:verified', 'throttle:listing-contact'])->name('listing.contact');
Route::post('/interakcja/{publicId}/{event}', [ListingInteractions::class, 'engagement'])->whereUlid('publicId')->whereIn('event', ['calls', 'shares'])
    ->middleware('throttle:listing-contact')->name('listing.engagement');
Route::get('/zgloszenie/nowe/{publicId}', [ListingReports::class, 'form'])->whereUlid('publicId')->name('reports.form');
Route::post('/zgloszenie/nowe/{publicId}', [ListingReports::class, 'store'])->whereUlid('publicId')->middleware('throttle:listing-report')->name('reports.store');
Route::get('/zgloszenie/{reportId}', [ListingReports::class, 'show'])->whereUlid('reportId')->name('reports.show');
Route::post('/zgloszenie/{reportId}/dostep', [ListingReports::class, 'unlock'])->whereUlid('reportId')->middleware('throttle:listing-report')->name('reports.unlock');
Route::post('/zgloszenie/{reportId}/odwolanie', [ListingReports::class, 'appeal'])->whereUlid('reportId')->middleware('throttle:listing-report')->name('reports.appeal');

Route::middleware(['auth', 'identity:verified'])->group(function (): void {
    Route::get('/dodaj', [ListingWizardController::class, 'start'])->name('listings.start');
    Route::post('/dodaj', [ListingWizardController::class, 'create'])->middleware('throttle:listings')->name('listings.create');
    Route::get('/konto/zgloszenia', [ListingReports::class, 'index'])->name('reports.mine');
    Route::prefix('konto/ogloszenia')->name('listings.')->group(function (): void {
        Route::get('/', [OwnerListingsController::class, 'index'])->name('mine');
        Route::post('/zbiorczo', [OwnerListingsController::class, 'bulk'])->middleware('throttle:listings')->name('bulk');
        Route::prefix('dane')->controller(ListingTransfer::class)->middleware('can:listings.transfer')->group(function (): void {
            Route::get('/', 'form')->name('transfer');
            Route::get('/eksport', 'export')->middleware('throttle:listing-report')->name('export');
            Route::post('/podglad', 'preview')->middleware('throttle:listing-report')->name('import.preview');
            Route::post('/{batch}', 'import')->whereUlid('batch')->middleware('throttle:listings')->name('import');
        });
        Route::prefix('{listing:public_id}')->whereUlid('listing')->group(function (): void {
            Route::get('/edytuj/{step?}', [ListingWizardController::class, 'edit'])->where('step', '[1-9]')->name('wizard');
            Route::patch('/edytuj/{step}', [ListingWizardController::class, 'save'])->where('step', '[1-8]')->middleware('throttle:listings')->name('save');
            Route::post('/wyslij', [ListingWizardController::class, 'submit'])->middleware('throttle:listings')->name('submit');
            Route::get('/statystyki', [OwnerListingsController::class, 'statistics'])->name('statistics');
            Route::post('/akcja', [OwnerListingsController::class, 'action'])->middleware('throttle:listings')->name('action');
            Route::post('/kopiuj', [OwnerListingsController::class, 'copy'])->middleware('throttle:listings')->name('copy');
            Route::get('/zdjecia/{image}/{size}', [ListingMediaController::class, 'privateImage'])->whereNumber(['image', 'size'])->name('image.private');
            Route::post('/zdjecia', [ListingMediaController::class, 'upload'])->middleware('throttle:listing-upload')->name('image.upload');
            Route::put('/zdjecia', [ListingMediaController::class, 'reorder'])->middleware('throttle:listings')->name('image.reorder');
            Route::post('/zdjecia/{image}', [ListingMediaController::class, 'change'])->whereNumber('image')->middleware('throttle:listing-upload')->name('image.change');
        });
    });
});

Route::prefix('admin/ogloszenia')->name('admin.listings.')->middleware(['auth', 'identity:verified', 'can:portal-admin', 'identity:admin'])
    ->controller(ListingModerationController::class)->group(function (): void {
        Route::get('/', 'index')->middleware('can:listings.manage')->name('index');
        Route::get('/eksport', 'export')->middleware(['can:listings.manage', 'throttle:listing-report'])->name('export');
        Route::post('/zbiorczo/podglad', 'bulkPreview')->middleware(['can:listings.review', 'can:listings.manage', 'throttle:listings'])->name('bulk.preview');
        Route::post('/zbiorczo', 'bulk')->middleware(['can:listings.review', 'can:listings.manage', 'identity:confirmed', 'throttle:listings'])->name('bulk');
        Route::prefix('przeniesienie')->name('category.')->controller(AdminListingChanges::class)
            ->middleware(['can:listings.manage', 'can:listings.control'])->group(function (): void {
                Route::post('/podglad', 'preview')->middleware('throttle:listing-report')->name('preview');
                Route::get('/{batch}', 'show')->whereUlid('batch')->name('show');
                Route::post('/{batch}', 'run')->whereUlid('batch')->middleware(['identity:confirmed', 'throttle:listings'])->name('run');
                Route::get('/{batch}/raport', 'export')->whereUlid('batch')->middleware('throttle:listing-report')->name('export');
            });
        Route::post('/{listing:public_id}/widocznosc', [AdminListingChanges::class, 'visibility'])->whereUlid('listing')
            ->middleware(['can:listings.manage', 'can:listings.control', 'identity:confirmed', 'throttle:listings'])->name('visibility');
        Route::get('/polityka', 'policyForm')->middleware('can:listings.rules')->name('policy');
        Route::post('/polityka', 'policy')->middleware(['can:listings.rules', 'identity:confirmed', 'throttle:listings'])->name('policy.save');
        Route::get('/zgloszenia', 'reports')->middleware('can:listings.reports')->name('reports');
        Route::post('/zgloszenia/{reportId}', 'resolveReport')->whereUlid('reportId')->middleware(['can:listings.reports', 'throttle:listings'])->name('reports.resolve');
        Route::get('/{listing:public_id}', 'show')->whereUlid('listing')->middleware('can:listings.manage')->name('show');
        Route::post('/{listing:public_id}/decyzja', 'decision')->whereUlid('listing')->middleware(['can:listings.review', 'throttle:listings'])->name('decision');
        Route::get('/{listing:public_id}/zdjecia/{image}/{size}', [ListingMediaController::class, 'reviewImage'])
            ->whereUlid('listing')->whereNumber(['image', 'size'])->middleware('can:listings.manage')->name('image');
    });
