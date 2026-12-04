<?php

use App\Modules\Advertising\AdAdmin;
use App\Modules\Advertising\AdEvents;
use App\Modules\Advertising\AdSalesReport;
use App\Modules\Advertising\AdvertiserController;
use Illuminate\Support\Facades\Route;

Route::name('ads.')->group(function (): void {
    Route::get('/reklama', [AdvertiserController::class, 'offer'])->name('offer');
    Route::post('/reklama/prywatnosc', [AdvertiserController::class, 'privacy'])->middleware('throttle:account-write')->name('privacy');
    Route::get('/reklama/material', [AdEvents::class, 'media'])->middleware('throttle:180,1')->name('media.public');
    Route::get('/reklama/przejdz', [AdEvents::class, 'click'])->name('click');
    Route::post('/reklama/zdarzenie', [AdEvents::class, 'beacon'])->middleware('throttle:120,1')->name('event');

    Route::prefix('konto/reklamy')->middleware(['auth', 'identity:verified'])->controller(AdvertiserController::class)->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::get('/kalendarz', 'calendar')->name('calendar');
        Route::get('/material/{creative}', 'media')->whereUlid('creative')->name('media');
        Route::get('/{id}/krok/{step}', 'wizard')->whereUlid('id')->whereNumber('step')->name('wizard');
        Route::get('/{id}/raport', 'report')->whereUlid('id')->name('report');
        Route::get('/{id}', 'details')->whereUlid('id')->name('details');
        Route::middleware('throttle:account-write')->group(function (): void {
            Route::post('/ustawienia', 'enroll')->name('enroll');
            Route::post('/', 'create')->name('create');
            Route::post('/{id}/krok/{step}', 'save')->whereUlid('id')->whereNumber('step')->name('save');
            Route::post('/{id}/materialy', 'upload')->whereUlid('id')->name('upload');
            Route::post('/{id}/materialy/podlacz', 'attach')->whereUlid('id')->name('attach');
            Route::post('/{id}/operacja', 'act')->whereUlid('id')->name('act');
        });
    });
});

Route::prefix('admin/reklamy')->name('admin.ads.')->controller(AdAdmin::class)
    ->middleware(['auth', 'identity:verified', 'can:portal-admin', 'identity:admin'])->group(function (): void {
        Route::get('/material/{creative}', 'media')->whereUlid('creative')->middleware('can:advertising.moderate')->name('media');
        Route::get('/raport', 'report')->middleware('can:advertising.reports')->name('report');
        Route::get('/sprzedaz', AdSalesReport::class)->middleware(['can:advertising.reports', 'can:finance.orders'])->name('sales');
        Route::get('/{tab?}', 'index')->whereIn('tab', array_keys(AdAdmin::TABS))->name('index');
        Route::post('/{action}', 'mutate')->whereIn('action', array_keys(AdAdmin::ACTIONS))
            ->middleware(['identity:confirmed', 'throttle:account-write'])->name('mutate');
    });
