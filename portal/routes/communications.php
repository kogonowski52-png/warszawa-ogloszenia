<?php

use App\Modules\Messaging\MessageTools;
use App\Modules\Messaging\MessagingController;
use App\Modules\Notifications\CommunicationAdmin;
use App\Modules\Notifications\NotificationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'identity:verified'])->group(function (): void {
    Route::get('/wiadomosc/{offer}', [MessagingController::class, 'compose'])->whereUlid('offer')->name('messages.compose');
    Route::post('/wiadomosc/{offer}', [MessagingController::class, 'start'])->whereUlid('offer')->middleware('throttle:communication-write')->name('messages.start');
    Route::prefix('konto/wiadomosci')->name('messages.')->group(function (): void {
        Route::get('/', [MessagingController::class, 'index'])->name('index');
        Route::get('/liczniki', [MessagingController::class, 'badges'])->middleware('throttle:communication-read')->name('badges');
        Route::get('/zmiany', [MessagingController::class, 'updates'])->middleware('throttle:communication-read')->name('updates');
        Route::get('/blokady', [MessageTools::class, 'blocked'])->name('blocked');
        Route::delete('/blokady/{peer}', [MessageTools::class, 'unblock'])->whereUlid('peer')->middleware('throttle:communication-write')->name('unblock');
        Route::get('/szablony', [MessageTools::class, 'templates'])->name('templates');
        Route::post('/szablony', [MessageTools::class, 'saveTemplate'])->middleware('throttle:communication-write')->name('templates.save');
        Route::delete('/szablony/{template}', [MessageTools::class, 'deleteTemplate'])->whereNumber('template')->middleware('throttle:communication-write')->name('templates.delete');
        Route::prefix('{threadId}')->where(['threadId' => '[0-7][0-9A-HJKMNP-TV-Z]{25}'])->group(function (): void {
            Route::get('/', [MessagingController::class, 'show'])->name('show');
            Route::get('/nowe', [MessagingController::class, 'poll'])->middleware('throttle:communication-read')->name('poll');
            Route::get('/plik/{fileId}/{variant}', [MessagingController::class, 'file'])->whereUlid('fileId')->whereIn('variant', ['miniatura', 'podglad', 'pobierz'])->middleware('throttle:communication-media')->name('file');
            Route::get('/zglos', [MessageTools::class, 'reportForm'])->name('report.form');
            Route::post('/zglos', [MessageTools::class, 'report'])->middleware('throttle:listing-report')->name('report');
            Route::middleware('throttle:communication-write')->controller(MessagingController::class)->group(function (): void {
                Route::post('/wyslij', 'send')->name('send');
                Route::post('/odczyt', 'seen')->name('seen');
                Route::post('/ustawienia', 'settings')->name('settings');
            });
            Route::post('/zalacznik', [MessagingController::class, 'upload'])->middleware('throttle:communication-upload')->name('upload');
            Route::delete('/zalacznik/{fileId}', [MessagingController::class, 'discard'])->whereUlid('fileId')->middleware('throttle:communication-write')->name('discard');
        });
    });
    Route::prefix('konto/powiadomienia')->name('notifications.')->controller(NotificationController::class)->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::get('/ustawienia', 'preferences')->name('preferences');
        Route::middleware('throttle:communication-write')->group(function (): void {
            Route::post('/ustawienia', 'save')->name('save');
            Route::post('/przeczytane', 'markAll')->name('all');
            Route::post('/{noticeId}/otworz', 'open')->whereUlid('noticeId')->name('open');
            Route::post('/{noticeId}/archiwum', 'archive')->whereUlid('noticeId')->name('archive');
        });
    });
});

Route::prefix('admin/komunikacja')->name('admin.communications.')->middleware(['auth', 'identity:verified', 'can:portal-admin', 'identity:admin'])->group(function (): void {
    Route::get('/', [CommunicationAdmin::class, 'index'])->middleware('can:communications.monitor')->name('index');
    Route::get('/zgloszenia', [MessageTools::class, 'moderation'])->middleware('can:messages.moderate')->name('reports');
    Route::get('/zgloszenia/{reportId}', [MessageTools::class, 'evidence'])->whereUlid('reportId')->middleware('can:messages.moderate')->name('evidence');
    Route::get('/zgloszenia/{reportId}/zdjecie/{fileId}', [MessageTools::class, 'evidenceFile'])->whereUlid(['reportId', 'fileId'])->middleware('can:messages.moderate')->name('evidence.file');
    Route::post('/zgloszenia/{reportId}', [MessageTools::class, 'resolve'])->whereUlid('reportId')->middleware(['can:messages.moderate', 'identity:confirmed', 'throttle:communication-write'])->name('resolve');
    Route::get('/ustawienia', [CommunicationAdmin::class, 'settings'])->middleware('can:communications.configure')->name('settings');
    Route::post('/ustawienia', [CommunicationAdmin::class, 'saveSettings'])->middleware(['can:communications.configure', 'identity:confirmed', 'throttle:communication-write'])->name('save');
    Route::post('/szablony', [CommunicationAdmin::class, 'template'])->middleware(['can:communications.configure', 'identity:confirmed', 'throttle:communication-write'])->name('template');
    Route::get('/komunikaty', [CommunicationAdmin::class, 'announcements'])->middleware('can:communications.announce')->name('announcements');
    Route::post('/komunikaty', [CommunicationAdmin::class, 'draft'])->middleware(['can:communications.announce', 'throttle:communication-write'])->name('draft');
    Route::post('/komunikaty/{announcement}', [CommunicationAdmin::class, 'dispatch'])->whereUlid('announcement')->middleware(['can:communications.announce', 'identity:confirmed', 'throttle:communication-write'])->name('dispatch');
});
