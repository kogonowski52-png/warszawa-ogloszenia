<?php

use App\Modules\Cms\CmsIntegration;
use Illuminate\Support\Facades\Route;

Route::prefix('v1/cms')->name('cms.api.')->controller(CmsIntegration::class)->middleware('throttle:cms-api')->group(function (): void {
    Route::get('/topics', 'topics')->name('topics');
    Route::post('/drafts', 'create')->name('draft');
    Route::get('/drafts/{entry}', 'status')->whereUlid('entry')->name('status');
    Route::patch('/drafts/{entry}', 'update')->whereUlid('entry')->name('update');
    Route::post('/drafts/{entry}/review', 'submit')->whereUlid('entry')->name('submit');
});
