<?php

use App\Modules\ServiceRequests\RequestAdmin;
use App\Modules\ServiceRequests\RequestBusiness;
use App\Modules\ServiceRequests\RequestCustomer;
use App\Modules\ServiceRequests\RequestPublic;
use App\Modules\ServiceRequests\RequestWizard;
use Illuminate\Support\Facades\Route;

$ulid = '[0-7][0-9A-HJKMNP-TV-Z]{25}';
$label = '[a-z0-9][a-z0-9-]{0,89}';

Route::name('jobs.')->group(function () use ($ulid, $label): void {
    Route::prefix('zlecenia')->group(function () use ($ulid, $label): void {
        Route::get('/', [RequestPublic::class, 'index'])->middleware('throttle:market-search')->name('index');
        Route::get('/mapa', [RequestPublic::class, 'map'])->middleware('throttle:market-map')->name('map');
        Route::get('/{id}/zdjecie/{photo}/{size}', [RequestPublic::class, 'image'])->whereUlid(['id', 'photo'])
            ->whereIn('size', ['240', '1280'])->middleware('throttle:communication-media')->name('image');
        Route::get('/{slug}', [RequestPublic::class, 'show'])->where('slug', $label.'-'.$ulid)->middleware('throttle:market-search')->name('show');
        Route::middleware(['auth', 'identity:verified'])->prefix('{id}')->where(['id' => $ulid])->group(function (): void {
            Route::post('/zapisz', [RequestPublic::class, 'bookmark'])->middleware('throttle:account-write')->name('bookmark');
            Route::post('/zglos', [RequestPublic::class, 'report'])->middleware('throttle:listing-report')->name('report');
        });
        Route::prefix('dodaj')->controller(RequestWizard::class)->group(function () use ($ulid): void {
            Route::get('/', 'start')->name('start');
            Route::post('/', 'begin')->middleware('throttle:listings')->name('begin');
            Route::prefix('{id}')->where(['id' => $ulid])->group(function (): void {
                Route::get('/{step}', 'edit')->whereIn('step', range(1, 10))->name('editor');
                Route::post('/{step}', 'save')->whereIn('step', range(1, 9))->middleware('throttle:listings')->name('save');
                Route::post('/zdjecia', 'upload')->middleware('throttle:communication-upload')->name('upload');
                Route::post('/zdjecia/{photo}', 'imageAction')->whereUlid('photo')->middleware('throttle:listings')->name('photo.action');
                Route::get('/zdjecia/{photo}/{size}', 'image')->whereUlid('photo')->whereIn('size', ['240', '1280'])
                    ->middleware('throttle:communication-media')->name('draft.image');
                Route::post('/moderacja', 'submit')->middleware(['auth', 'identity:verified', 'throttle:listing-report'])->name('submit');
            });
        });
        Route::get('/{landing}/{location?}', [RequestPublic::class, 'landing'])->where(['landing' => $label, 'location' => $label])
            ->middleware('throttle:market-search')->name('landing');
    });
    Route::get('/sitemap-zlecen.xml', [RequestPublic::class, 'sitemap'])->name('sitemap');
    Route::get('/sitemap-zlecen/{page}.xml', [RequestPublic::class, 'sitemapPage'])->whereNumber('page')->name('sitemap.page');
    Route::middleware(['auth', 'identity:verified'])->group(function () use ($ulid): void {
        Route::prefix('konto/zlecenia')->controller(RequestCustomer::class)->group(function () use ($ulid): void {
            Route::get('/', 'index')->name('mine');
            Route::prefix('{id}')->where(['id' => $ulid])->group(function () use ($ulid): void {
                Route::get('/', 'show')->name('customer');
                Route::get('/porownanie', 'compare')->name('compare');
                Route::get('/zdjecie/{photo}/{size}', 'image')->whereUlid('photo')->whereIn('size', ['240', '1280'])
                    ->middleware('throttle:communication-media')->name('customer.image');
                Route::prefix('oferta/{offer}')->where(['offer' => $ulid])->name('offer.')->group(function (): void {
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
        Route::prefix('konto/biznes/{company}/zlecenia')->where(['company' => $ulid])->name('business.')->controller(RequestBusiness::class)
            ->group(function () use ($ulid): void {
                Route::get('/', 'index')->name('index');
                Route::post('/preferencje', 'preferences')->middleware('throttle:account-write')->name('preferences');
                Route::prefix('{id}')->where(['id' => $ulid])->group(function (): void {
                    Route::get('/', 'offer')->name('offer');
                    Route::post('/', 'save')->middleware('throttle:account-write')->name('save');
                    Route::post('/rozmowa', 'thread')->middleware('throttle:account-write')->name('thread');
                    Route::post('/dzialanie/{action}', 'action')->whereIn('action',
                        ['ignore', 'waiting', 'withdrawn', 'acknowledge', 'report', 'withdraw', 'propose', 'agree'])
                        ->middleware('throttle:account-write')->name('action');
                    Route::post('/sprawa', 'case')->middleware('throttle:listing-report')->name('case');
                    Route::get('/kontakt', 'contact')->middleware('throttle:jobs-contact')->name('contact');
                    Route::post('/kontakt', 'unlock')->middleware('throttle:jobs-contact')->name('unlock');
                    Route::get('/kontakt/{photo}/{size}', 'image')->whereUlid('photo')->whereIn('size', ['240', '1280'])
                        ->middleware('throttle:communication-media')->name('contact.image');
                });
            });
    });
    Route::prefix('admin/zlecenia')->name('admin.')->controller(RequestAdmin::class)
        ->middleware(['auth', 'identity:verified', 'can:portal-admin', 'identity:admin'])->group(function (): void {
            Route::middleware('can:requests.moderate')->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::get('/{id}', 'show')->whereUlid('id')->name('show');
                Route::get('/{id}/zdjecie/{photo}/{size}', 'image')->whereUlid(['id', 'photo'])->whereIn('size', ['240', '1280'])
                    ->middleware('throttle:communication-media')->name('image');
                Route::get('/sprawa/{case}', 'case')->whereUlid('case')->name('case');
                Route::middleware(['identity:confirmed', 'throttle:account-write'])->group(function (): void {
                    Route::post('/{id}/decyzja', 'moderate')->whereUlid('id')->name('moderate');
                    Route::post('/sprawa/{case}', 'decide')->whereUlid('case')->name('decide');
                    Route::post('/sprawa/{case}/dowody', 'evidence')->whereUlid('case')->middleware('can:requests.evidence')->name('evidence');
                });
            });
            Route::middleware('can:requests.configure')->group(function (): void {
                Route::get('/ustawienia', 'settings')->name('settings');
                Route::get('/statystyki', 'stats')->name('stats');
                Route::get('/statystyki.csv', 'export')->middleware('identity:confirmed')->name('export');
                Route::middleware(['identity:confirmed', 'throttle:account-write'])->group(function (): void {
                    Route::post('/ustawienia', 'configure')->name('configure');
                    Route::post('/formularze', 'form')->name('form');
                    Route::post('/cennik/{code}', 'product')->where('code', '[a-z0-9-]{1,40}')->name('product');
                });
            });
            Route::middleware('can:requests.credits')->group(function (): void {
                Route::get('/kredyty', 'credits')->name('credits');
                Route::middleware(['identity:confirmed', 'throttle:account-write'])->group(function (): void {
                    Route::post('/kredyty/{company}', 'grant')->whereUlid('company')->name('grant');
                    Route::post('/kredyty/{company}/{grant}', 'adjust')->whereUlid('company')->whereNumber('grant')->name('adjust');
                });
            });
        });
});
