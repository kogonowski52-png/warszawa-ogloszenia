<?php

use App\Modules\Advertising\AdSense\Admin;
use App\Modules\Advertising\AdSense\Delivery;
use App\Modules\Advertising\AdSense\Privacy;
use Illuminate\Support\Facades\Route;

Route::get('/prywatnosc', [Privacy::class, 'show'])->name('privacy.center');
Route::post('/prywatnosc', [Privacy::class, 'save'])->middleware('throttle:account-write')->name('privacy.save');
Route::post('/reklama/kwalifikacja', [Delivery::class, 'permit'])->middleware('throttle:40,1')->name('adsense.permit');

Route::prefix('admin/adsense')->name('admin.adsense.')->controller(Admin::class)
    ->middleware(['auth', 'identity:verified', 'can:portal-admin', 'identity:admin'])
    ->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::get('/ads.txt', 'adsTxt')->middleware('can:adsense.configure')->name('ads-txt');
        Route::post('/raport/{source}', 'report')->whereIn('source', ['api', 'csv'])
            ->middleware(['can:adsense.reports', 'identity:confirmed', 'throttle:account-write'])->name('report');
        Route::post('/{action}', 'update')->whereIn('action', ['settings', 'placement', 'route', 'category', 'review'])
            ->middleware(['identity:confirmed', 'throttle:account-write'])->name('update');
    });
