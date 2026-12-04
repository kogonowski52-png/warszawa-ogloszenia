<?php

use App\Modules\Monetization\MonetizationAdmin;
use App\Modules\Monetization\MonetizationController;
use App\Modules\Monetization\PromotionAnalytics;
use Illuminate\Support\Facades\Route;

Route::get('/cennik', [MonetizationController::class, 'prices'])->name('monetization.prices');
Route::get('/promocja/{id}/{surface}', [PromotionAnalytics::class, 'click'])->whereUlid('id')
    ->where('surface', '[a-z_]{1,24}')->middleware('throttle:90,1')->name('monetization.promotion.click');
Route::post('/promocja/{id}/{surface}/wyswietlenie', [PromotionAnalytics::class, 'view'])->whereUlid('id')
    ->where('surface', '[a-z_]{1,24}')->middleware(['signed:relative', 'throttle:90,1'])->name('monetization.promotion.impression');

Route::name('monetization.')->middleware(['auth', 'identity:verified'])->controller(MonetizationController::class)->group(function (): void {
    Route::get('/konto/pakiety', 'wallet')->name('wallet');
    Route::get('/konto/biznes/{company}/abonament', 'company')->whereUlid('company')->name('company');
    Route::middleware('throttle:account-write')->group(function (): void {
        Route::post('/konto/pakiety/{listing}/uzyj', 'useListingCredit')->whereUlid('listing')->name('credit.listing');
        Route::post('/konto/biznes/{company}/promocja', 'useCompanyCredit')->whereUlid('company')->name('credit.company');
        Route::post('/konto/biznes/{company}/abonament/rezygnacja', 'cancel')->whereUlid('company')->name('cancel');
        Route::post('/konto/biznes/{company}/abonament/proba', 'trial')->whereUlid('company')->name('trial');
        Route::post('/konto/biznes/{company}/ogloszenia/{listing}/publikuj', 'publishCompanyListing')->whereUlid(['company', 'listing'])->name('company.publish');
        Route::post('/konto/pakiety/polecenie', 'referral')->name('referral');
    });
});

Route::prefix('admin/monetyzacja')->name('admin.monetization.')
    ->middleware(['auth', 'identity:verified', 'can:portal-admin', 'identity:admin'])->controller(MonetizationAdmin::class)->group(function (): void {
        Route::get('/{tab?}', 'index')->whereIn('tab', array_keys(MonetizationAdmin::TABS))->name('index');
        Route::post('/{action}', 'mutate')->whereIn('action', array_keys(MonetizationAdmin::ACTIONS))
            ->middleware(['identity:confirmed', 'throttle:account-write'])->name('mutate');
    });
