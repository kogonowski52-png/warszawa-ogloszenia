<?php

use App\Modules\Security\RegistrationReview;
use App\Modules\Support\SupportAdmin;
use App\Modules\Support\SupportController;
use Illuminate\Support\Facades\Route;

Route::prefix('pomoc')->name('support.')->controller(SupportController::class)->group(function (): void {
    Route::get('/', 'index')->name('index');
    Route::post('/', 'create')->middleware('throttle:support-contact')->name('create');
    Route::get('/{ticket}/dostep', 'access')->whereUlid('ticket')->name('access');
    Route::post('/{ticket}/dostep', 'confirm')->whereUlid('ticket')->middleware('throttle:support-verify')->name('confirm');
    Route::post('/{ticket}/link', 'resend')->whereUlid('ticket')->middleware('throttle:support-contact')->name('resend');
    Route::get('/{ticket}', 'show')->whereUlid('ticket')->name('show');
    Route::post('/{ticket}/odpowiedz', 'reply')->whereUlid('ticket')->middleware('throttle:support-contact')->name('reply');
    Route::post('/{ticket}/status', 'transition')->whereUlid('ticket')->middleware('throttle:support-contact')->name('transition');
    Route::get('/{ticket}/plik/{post}', 'file')->whereUlid(['ticket', 'post'])->middleware('throttle:communication-media')->name('file');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'identity:verified', 'can:portal-admin', 'identity:admin'])->group(function (): void {
    Route::prefix('pomoc')->name('support.')->controller(SupportAdmin::class)->middleware('can:support.manage')->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::get('/{ticket}', 'show')->whereUlid('ticket')->name('show');
        Route::get('/{ticket}/plik/{post}', 'file')->whereUlid(['ticket', 'post'])->middleware('throttle:communication-media')->name('file');
        Route::post('/{ticket}/odpowiedz', 'reply')->whereUlid('ticket')->middleware('throttle:communication-write')->name('reply');
        Route::post('/{ticket}/status', 'update')->whereUlid('ticket')->middleware(['identity:confirmed', 'throttle:account-write'])->name('update');
    });
    Route::prefix('rejestracje')->name('registrations.')->controller(RegistrationReview::class)->middleware('can:users.registration-risk')->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::get('/{case}', 'show')->whereUlid('case')->name('show');
        Route::post('/{case}', 'decide')->whereUlid('case')->middleware(['identity:confirmed', 'throttle:account-write'])->name('decide');
    });
});
