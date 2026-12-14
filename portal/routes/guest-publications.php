<?php

use App\Modules\Finance\ShopController;
use App\Modules\GuestPublications\GuestAdmin;
use App\Modules\GuestPublications\GuestClaims;
use App\Modules\GuestPublications\GuestConversations;
use App\Modules\GuestPublications\GuestJobs;
use App\Modules\GuestPublications\GuestListings;
use App\Modules\GuestPublications\GuestPortal;
use App\Modules\GuestPublications\GuestPurchases;
use App\Modules\Listings\ListingMediaController;
use App\Modules\Listings\ListingWizardController;
use App\Modules\Listings\OwnerListingsController;
use App\Modules\ServiceRequests\RequestCustomer;
use App\Modules\ServiceRequests\RequestWizard;
use Illuminate\Support\Facades\Route;

Route::prefix('bez-konta')->name('guest.')->group(function (): void {
    Route::get('/', [GuestPortal::class, 'index'])->name('index');
    Route::view('/zasady', 'guest.terms')->name('terms');
    Route::post('/odzyskaj', [GuestPortal::class, 'recover'])->middleware('throttle:support-contact')->name('recover');
    Route::get('/dostep', [GuestPortal::class, 'token'])->name('token');
    Route::post('/dostep', [GuestPortal::class, 'exchange'])->middleware('throttle:guest-verify')->name('exchange');
    Route::post('/zakoncz', [GuestPortal::class, 'end'])->name('end');
    Route::post('/uniewaznij', [GuestPortal::class, 'revoke'])->middleware('throttle:account-write')->name('revoke');
    Route::get('/kontakt/{listing}', [GuestConversations::class, 'form'])->whereUlid('listing')->name('contact.form');
    Route::post('/kontakt/{listing}', [GuestConversations::class, 'start'])->whereUlid('listing')->middleware('throttle:support-contact')->name('contact.start');
    Route::get('/rozmowy/{thread}', [GuestConversations::class, 'show'])->whereUlid('thread')->name('conversation.show');
    Route::post('/rozmowy/{thread}', [GuestConversations::class, 'reply'])->whereUlid('thread')->middleware('throttle:communication-write')->name('conversation.reply');
    Route::post('/rozmowy/{thread}/zgloszenie', [GuestConversations::class, 'report'])->whereUlid('thread')->middleware('throttle:listing-report')->name('conversation.report');

    Route::prefix('przypisanie')->name('claim.')->controller(GuestClaims::class)
        ->middleware(['auth', 'identity:verified', 'identity:confirmed', 'throttle:account-write'])->group(function (): void {
            Route::post('/link', 'send')->name('send');
            Route::get('/', 'review')->name('review');
            Route::post('/', 'apply')->name('apply');
        });

    Route::name('finance.')->group(function (): void {
        Route::get('/ogloszenia/{listing:public_id}/zakup/{sku}', [GuestPurchases::class, 'quote'])
            ->whereUlid('listing')->where('sku', '[a-z0-9-]{1,60}')->middleware('throttle:account-write')->name('quote');
        Route::post('/ogloszenia/{listing:public_id}/zakup/{sku}', [GuestPurchases::class, 'place'])
            ->whereUlid('listing')->where('sku', '[a-z0-9-]{1,60}')->middleware('throttle:account-write')->block()->name('place');
        Route::prefix('zakupy/{order}')->whereUlid('order')->controller(ShopController::class)->group(function (): void {
            Route::get('/', 'order')->name('order');
            Route::get('/dokument/{document}/{format}', 'document')->whereUlid('document')->whereIn('format', ['pdf', 'xml', 'upo'])->name('document');
            Route::middleware('throttle:account-write')->group(function (): void {
                Route::get('/platnosc', 'pay')->name('pay');
                Route::post('/proforma', 'proforma')->name('proforma');
                Route::post('/reklamacja', 'claim')->name('claim');
                Route::post('/zwrot', 'refund')->name('refund');
                if (app()->environment('testing')) {
                    Route::get('/test', 'testForm')->name('test.form');
                    Route::post('/test', 'testConfirm')->name('test.confirm');
                }
            });
        });
    });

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

    Route::prefix('zlecenia')->name('job.')->group(function (): void {
        Route::post('/', [GuestJobs::class, 'begin'])->middleware('throttle:support-contact')->name('create');
        Route::prefix('{id}')->whereUlid('id')->group(function (): void {
            Route::get('/', [GuestJobs::class, 'panel'])->name('panel');
            Route::post('/link', [GuestJobs::class, 'send'])->middleware('throttle:support-contact')->name('link');
            Route::post('/email', [GuestJobs::class, 'correct'])->middleware('throttle:support-contact')->name('email');
            Route::post('/moderacja', [RequestWizard::class, 'submit'])->middleware('throttle:listing-report')->name('submit');
            Route::controller(RequestCustomer::class)->group(function (): void {
                Route::get('/porownanie', 'compare')->name('compare');
                Route::get('/zdjecie/{photo}/{size}', 'image')->whereUlid('photo')->whereIn('size', ['240', '1280'])
                    ->middleware('throttle:communication-media')->name('customer.image');
                Route::prefix('oferta/{offer}')->whereUlid('offer')->name('offer.')->group(function (): void {
                    Route::get('/', 'offer')->name('show');
                    Route::get('/kosztorys', 'print')->name('print');
                    Route::get('/wybor', 'preview')->name('preview');
                    Route::middleware('throttle:account-write')->group(function (): void {
                        Route::post('/wybor', 'choose')->name('choose');
                        Route::post('/notatka', 'note')->name('note');
                        Route::post('/odrzucenie', 'reject')->name('reject');
                        Route::post('/rozmowa', 'thread')->name('thread');
                    });
                });
                Route::post('/dzialanie/{action}', 'lifecycle')->whereIn('action',
                    ['pause', 'close', 'reopen', 'cancel', 'archive', 'finish', 'withdraw', 'propose', 'agree'])
                    ->middleware('throttle:account-write')->name('lifecycle');
                Route::post('/udostepnij/{company}', 'consent')->whereUlid('company')->middleware('throttle:account-write')->name('consent');
                Route::post('/zapros/{company}', 'invite')->whereUlid('company')->middleware('throttle:account-write')->name('invite');
                Route::post('/sprawa', 'case')->middleware('throttle:listing-report')->name('case');
            });
        });
    });
});

Route::prefix('admin/publikacje-gosci')->name('admin.guests.')->controller(GuestAdmin::class)
    ->middleware(['auth', 'identity:verified', 'can:portal-admin', 'identity:admin'])->group(function (): void {
        Route::get('/', 'index')->middleware('can:admin.settings')->name('index');
        Route::post('/', 'save')->middleware(['can:admin.settings', 'identity:confirmed', 'throttle:account-write'])->name('save');
        Route::prefix('rozmowy')->middleware('can:messages.moderate')->group(function (): void {
            Route::get('/', 'reports')->name('reports');
            Route::get('/{thread}', 'review')->whereUlid('thread')->name('review');
            Route::post('/{thread}', 'resolve')->whereUlid('thread')->middleware(['identity:confirmed', 'throttle:account-write'])->name('resolve');
        });
    });
