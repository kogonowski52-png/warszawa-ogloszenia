<?php

use App\Modules\Cms\Cms;
use App\Modules\Cms\CmsAdmin;
use App\Modules\Cms\CmsComments;
use App\Modules\Cms\CmsCommercial;
use App\Modules\Cms\CmsNewsletterAdmin;
use App\Modules\Cms\CmsNewsletterController;
use App\Modules\Cms\CmsPublic;
use App\Modules\Cms\CmsSettingsController;
use App\Modules\Cms\CmsSources;
use App\Modules\Cms\CmsTaxonomy;
use Illuminate\Support\Facades\Route;

$slug = '[a-z0-9][a-z0-9-]{0,89}';

Route::name('cms.')->group(function () use ($slug): void {
    Route::get('/szukaj-tresci', [CmsPublic::class, 'search'])->middleware('throttle:market-search')->name('search');
    Route::get('/pomoc/poradniki', [CmsPublic::class, 'guides'])->name('help');
    Route::get('/tematy/{slug}', [CmsPublic::class, 'topic'])->where('slug', $slug)->name('topic');
    Route::get('/tagi/{slug}', [CmsPublic::class, 'tag'])->where('slug', $slug)->name('tag');
    Route::get('/autorzy', [CmsPublic::class, 'authors'])->name('authors');
    Route::get('/autorzy/{slug}', [CmsPublic::class, 'author'])->where('slug', $slug)->name('author');
    Route::get('/wydarzenia/kalendarz', [CmsPublic::class, 'calendar'])->name('calendar');
    Route::get('/redakcja/obrazy/{asset}/{size}', [CmsPublic::class, 'media'])->whereUlid('asset')
        ->whereIn('size', ['320', '760', '1600'])->middleware('throttle:communication-media')->name('media');
    Route::get('/sitemap-redakcja.xml', [CmsPublic::class, 'sitemap'])->name('sitemap');
    Route::get('/sitemap-redakcja/{page}.xml', [CmsPublic::class, 'sitemap'])->whereNumber('page')->name('sitemap.page');
    Route::get('/{section}', [CmsPublic::class, 'index'])->whereIn('section', array_keys(Cms::SECTIONS))->name('index');
    Route::get('/{section}/{slug}', [CmsPublic::class, 'show'])->whereIn('section', array_keys(Cms::SECTIONS))
        ->where('slug', $slug)->middleware('throttle:market-search')->name('show');

    Route::prefix('newsletter')->name('newsletter.')->controller(CmsNewsletterController::class)->group(function (): void {
        Route::get('/', 'form')->name('form');
        Route::post('/', 'subscribe')->middleware('throttle:account-address')->name('subscribe');
        Route::get('/potwierdzenie', 'token')->name('token');
        Route::post('/potwierdzenie', 'exchange')->middleware('throttle:guest-verify')->name('exchange');
        Route::post('/preferencje', 'preferences')->middleware('throttle:account-write')->name('preferences');
    });
    Route::prefix('redakcja/komentarze')->name('comments.')->controller(CmsComments::class)
        ->middleware(['auth', 'identity:verified', 'throttle:listing-report'])->group(function (): void {
            Route::post('/{entry}', 'post')->whereUlid('entry')->name('post');
            Route::post('/{comment}/{kind}', 'report')->whereUlid('comment')->whereIn('kind', ['report', 'appeal'])->name('report');
        });
});

Route::prefix('admin/redakcja')->name('admin.cms.')->middleware(['auth', 'identity:verified', 'can:cms.access', 'identity:admin'])
    ->group(function (): void {
        Route::controller(CmsAdmin::class)->group(function (): void {
            Route::get('/', 'dashboard')->name('index');
            Route::get('/materialy', 'index')->name('entries');
            Route::get('/nowy', 'create')->middleware('can:cms.author')->name('create');
            Route::post('/materialy', 'store')->middleware(['can:cms.author', 'throttle:account-write'])->name('store');
            Route::get('/kalendarz', 'calendar')->name('calendar');
            Route::get('/materialy/{entry}', 'edit')->whereUlid('entry')->name('edit');
            Route::post('/materialy/{entry}', 'update')->whereUlid('entry')->middleware('throttle:listings')->name('update');
            Route::post('/materialy/{entry}/zadanie', 'plan')->whereUlid('entry')->middleware(['can:cms.edit', 'throttle:account-write'])->name('plan');
            Route::get('/materialy/{entry}/podglad/{version}', 'preview')->whereUlid('entry')->whereNumber('version')->name('preview');
            Route::get('/materialy/{entry}/podglad/{version}/{asset}/{size}', 'media')
                ->whereUlid(['entry', 'asset'])->whereNumber('version')->whereIn('size', ['320', '760', '1600'])
                ->middleware('throttle:communication-media')->name('preview.media');
            Route::get('/materialy/{entry}/porownaj/{version}', 'compare')->whereUlid('entry')->whereNumber('version')->name('compare');
            Route::post('/materialy/{entry}/przywroc/{source}', 'restore')->whereUlid('entry')->whereNumber('source')
                ->middleware('throttle:account-write')->name('restore');
            Route::post('/materialy/{entry}/obieg/{action}', 'change')->whereUlid('entry')->whereIn('action', ['submit', 'note', 'approve', 'changes'])
                ->middleware('throttle:account-write')->name('change');
            Route::post('/materialy/{entry}/wydanie/{action}', 'change')->whereUlid('entry')->whereIn('action', ['legal', 'schedule', 'publish', 'pause', 'archive', 'reopen'])
                ->middleware(['identity:confirmed', 'throttle:account-write'])->name('release');
        });
        Route::middleware('can:cms.taxonomy')->controller(CmsTaxonomy::class)->group(function (): void {
            Route::get('/slowniki/{kind}', 'index')->whereIn('kind', ['kategorie', 'tagi', 'autorzy'])->name('taxonomy');
            Route::post('/slowniki/{kind}', 'save')->whereIn('kind', ['kategorie', 'tagi', 'autorzy'])
                ->middleware(['identity:confirmed', 'throttle:account-write'])->name('taxonomy.save');
        });
    });

Route::prefix('konto/reklama/artykuly')->name('cms.commercial.')->controller(CmsCommercial::class)
    ->middleware(['auth', 'identity:verified'])->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::get('/{identifier}', 'show')->whereUlid('identifier')->name('show');
        Route::post('/', 'create')->middleware('throttle:account-write')->name('create');
        Route::post('/{identifier}/zdjecia', 'upload')->whereUlid('identifier')->middleware('throttle:listing-upload')->name('upload');
        Route::get('/{identifier}/zdjecia/{asset}', 'photo')->whereUlid(['identifier', 'asset'])->middleware('throttle:communication-media')->name('photo');
        Route::post('/{identifier}/wyslij', 'submit')->whereUlid('identifier')->middleware('throttle:account-write')->name('submit');
    });

Route::prefix('admin/redakcja/artykuly-sponsorowane')->name('admin.cms.')->controller(CmsCommercial::class)
    ->middleware(['auth', 'identity:verified', 'can:cms.access', 'identity:admin'])->group(function (): void {
        Route::get('/', 'moderate')->middleware('can:cms.edit')->name('sponsorship');
        Route::post('/brief/{identifier}', 'editorial')->whereUlid('identifier')
            ->middleware(['can:cms.edit', 'identity:confirmed', 'throttle:account-write'])->name('sponsorship.review');
        Route::post('/pakiet/{identifier}', 'package')->whereUlid('identifier')
            ->middleware(['can:cms.settings', 'can:advertising.prices', 'identity:confirmed', 'throttle:account-write'])->name('sponsorship.package');
    });

Route::prefix('admin/redakcja')->name('admin.cms.')->middleware(['auth', 'identity:verified', 'can:cms.access', 'identity:admin'])
    ->group(function (): void {
        Route::prefix('zrodla')->controller(CmsSources::class)->middleware('can:cms.sources')->group(function (): void {
            Route::get('/', 'index')->name('sources');
            Route::post('/', 'save')->middleware(['identity:confirmed', 'throttle:account-write'])->name('sources.save');
            Route::post('/{source}/odczyt', 'pull')->whereNumber('source')->middleware('throttle:6,1')->name('sources.pull');
            Route::post('/tematy', 'plan')->middleware('throttle:account-write')->name('sources.plan');
            Route::post('/tematy/{topic}', 'draft')->whereNumber('topic')->middleware(['can:cms.author', 'throttle:account-write'])->name('sources.draft');
        });
        Route::prefix('newsletter')->controller(CmsNewsletterAdmin::class)->middleware('can:cms.newsletters')->group(function (): void {
            Route::get('/', 'index')->name('newsletters');
            Route::post('/', 'store')->middleware('throttle:account-write')->name('newsletters.store');
            Route::post('/wykluczenia', 'exclude')->middleware(['identity:confirmed', 'throttle:account-write'])->name('newsletters.exclude');
            Route::get('/{identifier}', 'preview')->whereUlid('identifier')->name('newsletters.preview');
            Route::post('/{identifier}/{action}', 'action')->whereUlid('identifier')->whereIn('action', ['test', 'schedule', 'cancel'])
                ->middleware(['identity:confirmed', 'throttle:6,1'])->name('newsletters.action');
        });
        Route::prefix('ustawienia')->controller(CmsSettingsController::class)->middleware('can:cms.settings')->group(function (): void {
            Route::get('/', 'index')->name('settings');
            Route::post('/', 'save')->middleware(['identity:confirmed', 'throttle:account-write'])->name('settings.save');
            Route::post('/token', 'issue')->middleware(['identity:confirmed', 'throttle:6,1'])->name('settings.issue');
            Route::post('/token/{token}/uniewaznij', 'revoke')->whereUlid('token')
                ->middleware(['identity:confirmed', 'throttle:account-write'])->name('settings.revoke');
        });
        Route::prefix('komentarze')->controller(CmsComments::class)->middleware('can:cms.comments')->group(function (): void {
            Route::get('/', 'index')->name('comments');
            Route::post('/{comment}', 'decide')->whereUlid('comment')->middleware(['identity:confirmed', 'throttle:account-write'])->name('comments.decide');
        });
    });

Route::get('/konto/komentarze-redakcji', [CmsComments::class, 'own'])->middleware(['auth', 'identity:verified'])->name('cms.comments.own');
