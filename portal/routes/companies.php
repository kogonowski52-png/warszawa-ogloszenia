<?php

use App\Modules\Companies\BusinessController;
use App\Modules\Companies\CompanyAdmin;
use App\Modules\Companies\CompanyCases;
use App\Modules\Companies\CompanyEntries;
use App\Modules\Companies\CompanyInbox;
use App\Modules\Companies\CompanyPublic;
use App\Modules\Companies\CompanyReviewController;
use Illuminate\Support\Facades\Route;

Route::prefix('firmy')->name('companies.')->group(function (): void {
    Route::get('/', [CompanyPublic::class, 'index'])->middleware('throttle:market-search')->name('index');
    Route::get('/kategoria/{category}/{location?}', [CompanyPublic::class, 'category'])->middleware('throttle:market-search')->name('category');
    Route::get('/lokalizacja/{location}', [CompanyPublic::class, 'location'])->middleware('throttle:market-search')->name('location');
    Route::get('/mapa', [CompanyPublic::class, 'map'])->middleware('throttle:market-map')->name('map');
    Route::get('/zasady-opinii', [CompanyReviewController::class, 'policy'])->name('policy');
    Route::get('/{company}/zdjecie/{asset}/{size}', [CompanyPublic::class, 'image'])->whereUlid(['company', 'asset'])
        ->whereIn('size', ['miniatura', 'podglad'])->middleware('throttle:communication-media')->name('image');
    Route::post('/{company}/zdarzenie', [CompanyPublic::class, 'track'])->whereUlid('company')->middleware('throttle:market-suggest')->name('track');
    Route::get('/{company}/realizacja/{entry}', [CompanyPublic::class, 'detail'])->where('company', '[a-z0-9-]+-[0-7][0-9A-HJKMNP-TV-Z]{25}')
        ->whereUlid('entry')->middleware('throttle:market-search')->name('detail');
    Route::get('/{company}', [CompanyPublic::class, 'show'])->where('company', '[a-z0-9-]+-[0-7][0-9A-HJKMNP-TV-Z]{25}')
        ->middleware('throttle:market-search')->name('show');
    Route::prefix('{company}')->where(['company' => '[0-7][0-9A-HJKMNP-TV-Z]{25}'])->middleware(['auth', 'identity:verified'])->group(function (): void {
        Route::get('/kontakt', [CompanyInbox::class, 'form'])->name('inquiry');
        Route::post('/kontakt', [CompanyInbox::class, 'contact'])->middleware('throttle:communication-upload')->name('contact');
        Route::get('/opinia', [CompanyReviewController::class, 'form'])->name('review');
        Route::post('/opinia', [CompanyReviewController::class, 'save'])->middleware('throttle:listing-report')->name('review.save');
        Route::post('/opinia/zdjecie', [CompanyReviewController::class, 'upload'])->middleware('throttle:communication-upload')->name('review.upload');
        Route::get('/opinia/zdjecie/{asset}/{size}', [CompanyReviewController::class, 'image'])->whereUlid('asset')->whereIn('size', ['miniatura', 'podglad'])->name('review.image');
        Route::delete('/opinia/zdjecie/{asset}', [CompanyReviewController::class, 'deleteImage'])->whereUlid('asset')->middleware('throttle:communication-write')->name('review.image.delete');
        Route::get('/zgloszenie', [CompanyReviewController::class, 'reportForm'])->name('report');
        Route::post('/zgloszenie', [CompanyReviewController::class, 'report'])->middleware('throttle:listing-report')->name('report.save');
        Route::post('/ulubione', [CompanyPublic::class, 'favorite'])->middleware('throttle:account-write')->name('favorite');
    });
});
Route::get('/sitemap-firm.xml', [CompanyPublic::class, 'sitemap'])->name('companies.sitemap');
Route::get('/sitemap-firm/{page}.xml', [CompanyPublic::class, 'sitemapPage'])->whereNumber('page')->name('companies.sitemap.page');
Route::get('/zaproszenie-firmowe/{invite}', [CompanyReviewController::class, 'invite'])->whereUlid('invite')->name('companies.invite');
Route::post('/zaproszenie-firmowe/{invite}', [CompanyReviewController::class, 'accept'])->whereUlid('invite')
    ->middleware(['auth', 'identity:verified', 'throttle:account-write'])->name('companies.invite.accept');

Route::middleware(['auth', 'identity:verified'])->group(function (): void {
    Route::get('/konto/firmy-ulubione', [CompanyPublic::class, 'favorites'])->name('companies.favorites');
    Route::get('/konto/zgloszenia-firmowe', [CompanyReviewController::class, 'myCases'])->name('companies.myCases');
    Route::prefix('konto/biznes')->name('business.')->controller(BusinessController::class)->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'start')->middleware('throttle:account-write')->name('start');
        Route::prefix('{company}')->where(['company' => '[0-7][0-9A-HJKMNP-TV-Z]{25}'])->group(function (): void {
            Route::get('/', 'dashboard')->name('dashboard');
            Route::get('/wizytowka/{step}', 'wizard')->whereNumber('step')->name('wizard');
            Route::post('/wizytowka/{step}', 'save')->whereNumber('step')->middleware('throttle:account-write')->name('wizard.save');
            Route::get('/zawartosc/{kind}/{entry?}', 'entries')->whereIn('kind', array_keys(CompanyEntries::KINDS))->whereUlid('entry')->name('entries');
            Route::post('/zawartosc/{kind}/{entry?}', 'saveEntry')->whereIn('kind', array_keys(CompanyEntries::KINDS))->whereUlid('entry')->middleware('throttle:account-write')->name('entries.save');
            Route::delete('/zawartosc/{kind}/{entry}', 'removeEntry')->whereIn('kind', array_keys(CompanyEntries::KINDS))->whereUlid('entry')->middleware('throttle:account-write')->name('entries.remove');
            Route::post('/zdjecia', 'upload')->middleware('throttle:communication-upload')->name('image.upload');
            Route::get('/zdjecia/{asset}/{size}', 'image')->whereUlid('asset')->whereIn('size', ['miniatura', 'podglad'])->name('image');
            Route::post('/zdjecia/{asset}', 'changeAsset')->whereUlid('asset')->middleware('throttle:account-write')->name('image.change');
            Route::get('/zespol', 'team')->name('team');
            Route::post('/zapros', 'invite')->middleware('throttle:listing-report')->name('team.invite');
            Route::post('/zespol/{member}', 'member')->whereUlid('member')->middleware(['identity:confirmed', 'throttle:account-write'])->name('team.member');
            Route::get('/opinie', 'reviews')->name('reviews');
            Route::post('/opinie/{review}', 'answer')->whereUlid('review')->middleware('throttle:account-write')->name('reviews.answer');
            Route::get('/weryfikacja', 'verification')->name('verification');
            Route::post('/weryfikacja', 'submitVerification')->middleware('throttle:listing-report')->name('verification.submit');
            Route::post('/weryfikacja/{case}', 'dispute')->whereUlid('case')
                ->middleware(['identity:confirmed', 'throttle:listing-report'])->name('verification.dispute');
            Route::get('/statystyki', 'statistics')->name('statistics');
            Route::get('/statystyki.csv', 'export')->middleware('throttle:account-write')->name('statistics.export');
            Route::get('/ogloszenia', 'listings')->name('listings');
            Route::post('/ogloszenia', 'createListing')->middleware('throttle:account-write')->name('listings.create');
            Route::get('/skrzynka', [CompanyInbox::class, 'index'])->name('inbox');
            Route::post('/skrzynka/szablon', [CompanyInbox::class, 'template'])->middleware('throttle:communication-write')->name('inbox.template');
            Route::prefix('skrzynka/{thread}')->where(['thread' => '[0-7][0-9A-HJKMNP-TV-Z]{25}'])->group(function (): void {
                Route::get('/', [CompanyInbox::class, 'index'])->name('inbox.show');
                Route::get('/nowe', [CompanyInbox::class, 'poll'])->middleware('throttle:communication-read')->name('inbox.poll');
                Route::post('/odczyt', [CompanyInbox::class, 'seen'])->middleware('throttle:communication-write')->name('inbox.seen');
                Route::post('/odpowiedz', [CompanyInbox::class, 'reply'])->middleware('throttle:communication-write')->name('inbox.reply');
                Route::post('/obsluga', [CompanyInbox::class, 'actions'])->middleware('throttle:communication-write')->name('inbox.actions');
                Route::get('/plik/{asset}/{size}', [CompanyInbox::class, 'file'])->whereUlid('asset')->whereIn('size', ['miniatura', 'podglad', 'pobierz'])
                    ->middleware('throttle:communication-media')->name('inbox.file');
            });
        });
    });
});

Route::prefix('admin/firmy')->name('admin.companies.')->controller(CompanyAdmin::class)
    ->middleware(['auth', 'identity:verified', 'can:portal-admin', 'identity:admin'])->group(function (): void {
        Route::middleware('can:companies.moderate')->group(function (): void {
            Route::get('/', 'index')->name('index');
            Route::get('/{company}', 'show')->whereUlid('company')->name('show');
            Route::get('/{company}/zdjecie/{asset}/{size}', 'image')->whereUlid(['company', 'asset'])->whereIn('size', ['miniatura', 'podglad'])->name('image');
            Route::get('/opinie', 'reviewQueue')->name('reviews');
            Route::get('/opinie/{review}', 'review')->whereUlid('review')->name('review');
            Route::get('/opinie/{review}/zdjecie/{asset}/{size}', 'reviewImage')->whereUlid(['review', 'asset'])
                ->whereIn('size', ['miniatura', 'podglad'])->name('review.image');
            Route::post('/opinie/{review}', 'judgeReview')->whereUlid('review')->middleware(['identity:confirmed', 'throttle:account-write'])->name('review.decision');
            Route::post('/{company}/decyzja', 'moderate')->whereUlid('company')->middleware(['identity:confirmed', 'throttle:account-write'])->name('moderate');
        });
        Route::post('/{company}/pakiet', 'grant')->whereUlid('company')->middleware(['can:companies.grants', 'identity:confirmed', 'throttle:account-write'])->name('grant');
        Route::get('/sprawy/{kind}', 'cases')->whereIn('kind', array_keys(CompanyCases::KINDS))->name('cases');
        Route::get('/sprawa/{case}', 'caseView')->whereUlid('case')->name('case');
        Route::post('/sprawa/{case}', 'judgeCase')->whereUlid('case')->middleware(['identity:confirmed', 'throttle:account-write'])->name('case.decision');
        Route::middleware('can:companies.manage')->group(function (): void {
            Route::get('/ustawienia', 'settings')->name('settings');
            Route::get('/raport', 'report')->name('report');
            Route::get('/raport.csv', 'export')->middleware('identity:confirmed')->name('export');
            Route::middleware(['identity:confirmed', 'throttle:account-write'])->group(function (): void {
                Route::post('/ustawienia', 'saveSettings')->name('settings.save');
                Route::post('/ustawienia/kategoria', 'category')->name('settings.category');
                Route::post('/ustawienia/{tier}', 'tier')->whereIn('tier', ['free', 'premium', 'business', 'pro'])->name('settings.tier');
            });
        });
    });
