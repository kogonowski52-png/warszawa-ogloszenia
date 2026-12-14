<?php

use App\Modules\GuestPublications\GuestListings;
use App\Modules\GuestPublications\GuestPortal;
use App\Modules\Listings\ListingMediaController;
use App\Modules\Listings\ListingWizardController;
use App\Modules\Listings\OwnerListingsController;
use Illuminate\Support\Facades\Route;

Route::prefix('bez-konta')->name('guest.')->group(function (): void {
    Route::get('/', [GuestPortal::class, 'index'])->name('index');
    Route::view('/zasady', 'guest.terms')->name('terms');
    Route::post('/odzyskaj', [GuestPortal::class, 'recover'])->middleware('throttle:support-contact')->name('recover');
    Route::get('/dostep', [GuestPortal::class, 'token'])->name('token');
    Route::post('/dostep', [GuestPortal::class, 'exchange'])->middleware('throttle:guest-verify')->name('exchange');
    Route::post('/zakoncz', [GuestPortal::class, 'end'])->name('end');

    Route::prefix('ogloszenia')->name('listing.')->group(function (): void {
        Route::post('/', [GuestListings::class, 'create'])->middleware('throttle:support-contact')->name('create');
        Route::prefix('{listing:public_id}')->whereUlid('listing')->group(function (): void {
            Route::get('/', [GuestListings::class, 'panel'])->name('panel');
            Route::get('/edytuj/{step?}', [ListingWizardController::class, 'edit'])->where('step', '[1-9]')->name('wizard');
            Route::patch('/edytuj/{step}', [ListingWizardController::class, 'save'])->where('step', '[1-8]')->middleware('throttle:listings')->name('save');
            Route::post('/link', [GuestListings::class, 'send'])->middleware('throttle:support-contact')->name('link');
            Route::post('/email', [GuestListings::class, 'correct'])->middleware('throttle:support-contact')->name('email');
            Route::post('/moderacja', [ListingWizardController::class, 'submit'])->middleware('throttle:listing-report')->name('submit');
            Route::post('/akcja', [GuestListings::class, 'act'])->middleware('throttle:listings')->name('act');
            Route::get('/statystyki', [OwnerListingsController::class, 'statistics'])->name('statistics');
            Route::get('/zdjecia/{image}/{size}', [ListingMediaController::class, 'privateImage'])->whereNumber(['image', 'size'])->name('image.private');
            Route::post('/zdjecia', [ListingMediaController::class, 'upload'])->middleware('throttle:communication-upload')->name('image.upload');
            Route::put('/zdjecia', [ListingMediaController::class, 'reorder'])->middleware('throttle:listings')->name('image.reorder');
            Route::post('/zdjecia/{image}', [ListingMediaController::class, 'change'])->whereNumber('image')->middleware('throttle:communication-upload')->name('image.change');
        });
    });
});
