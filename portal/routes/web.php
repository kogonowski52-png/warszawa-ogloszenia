<?php

use App\Modules\Administration\AdminLookupController;
use App\Modules\Administration\AppearanceController;
use App\Modules\Administration\AppearanceMenuController;
use App\Modules\Administration\HomepageController;
use App\Modules\Administration\HostingStatus;
use App\Modules\Administration\InstallationController;
use App\Modules\Administration\OperationsController;
use App\Modules\Administration\PortalMediaController;
use App\Modules\Administration\QueueAdminController;
use App\Modules\Administration\SystemController;
use App\Modules\Administration\UserAdminController;
use App\Modules\Categories\CategoryController;
use App\Modules\Core\HomeController;
use App\Modules\Core\ThemeStyles;
use App\Modules\Identity\AccountSecurityController;
use App\Modules\Identity\AccountTokens;
use App\Modules\Identity\AuthenticationController;
use App\Modules\Identity\FactorController;
use App\Modules\Identity\FirstAdministratorController;
use App\Modules\Identity\GoogleController;
use App\Modules\Search\SearchController;
use App\Modules\Users\AccountController;
use App\Modules\Users\PublicProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/motyw.css', ThemeStyles::class)->name('portal.theme');
Route::get('/grafika/{asset}/{size}', [PortalMediaController::class, 'publicFile'])->whereUlid('asset')
    ->whereIn('size', ['320', '760', '1600'])->name('portal.media.file');
Route::view('/o-portalu', 'market.about')->name('portal.about');
Route::get('/kategorie', CategoryController::class)->name('categories');
Route::get('/szukaj', SearchController::class)->middleware('throttle:market-search')->name('search');
Route::get('/uzytkownik/{publicId}', [PublicProfileController::class, 'show'])->whereUlid('publicId')->name('profile.public');
Route::get('/uzytkownik/{publicId}/awatar', [PublicProfileController::class, 'avatar'])->whereUlid('publicId')->name('profile.avatar');

require __DIR__.'/listings.php';
require __DIR__.'/catalog.php';
require __DIR__.'/communications.php';
require __DIR__.'/companies.php';
require __DIR__.'/jobs.php';
require __DIR__.'/finance.php';
require __DIR__.'/monetization.php';
require __DIR__.'/advertising.php';
require __DIR__.'/adsense.php';
require __DIR__.'/support.php';
require __DIR__.'/guest-publications.php';
require __DIR__.'/cms.php';

Route::controller(AuthenticationController::class)->group(function (): void {
    Route::get('/logowanie', 'login')->name('login');
    Route::post('/logowanie', 'authenticate')->middleware(['guest', 'throttle:account-login', 'throttle:account-address'])->name('login.attempt');
    Route::post('/wylogowanie', 'logout')->middleware('auth')->name('logout');
    Route::middleware('guest')->group(function (): void {
        Route::get('/rejestracja', 'registerForm')->name('register');
        Route::post('/rejestracja', 'register')->middleware('throttle:account-address')->name('register.submit');
    });
    Route::get('/potwierdz-email', 'emailNotice')->name('email.notice');
    Route::post('/potwierdz-email', 'resend')->middleware('throttle:account-address')->name('email.resend');
    Route::get('/odzyskaj-haslo', 'forgotForm')->name('password.request');
    Route::post('/odzyskaj-haslo', 'forgot')->middleware('throttle:account-address')->name('password.request.submit');
    Route::get('/potwierdzenie/{purpose}/{publicId}', 'showToken')->whereIn('purpose', AccountTokens::PURPOSES)->whereUlid('publicId')->name('tokens.show');
    Route::post('/potwierdzenie/{purpose}/{publicId}', 'useToken')->whereIn('purpose', AccountTokens::PURPOSES)->whereUlid('publicId')
        ->middleware('throttle:account-write')->name('tokens.consume');
});

Route::post('/logowanie/google', [GoogleController::class, 'start'])->middleware('throttle:account-write')->name('google.start');
Route::get('/logowanie/google/powrot', [GoogleController::class, 'callback'])->middleware('throttle:account-write')->name('google.callback');
Route::get('/logowanie/kod', [FactorController::class, 'challenge'])->middleware('guest')->name('factor.challenge');
Route::post('/logowanie/kod', [FactorController::class, 'pass'])->middleware(['guest', 'throttle:account-factor'])->name('factor.pass');
Route::prefix('instalacja/administrator')->middleware('throttle:account-install')->controller(FirstAdministratorController::class)->name('installation.')->group(function (): void {
    Route::get('/', 'form')->name('admin');
    Route::post('/', 'begin')->name('begin');
    Route::get('/kod', 'enroll')->name('factor');
    Route::post('/kod', 'complete')->name('complete');
});

Route::prefix('konto')->middleware(['auth', 'identity:verified'])->group(function (): void {
    Route::controller(AccountController::class)->group(function (): void {
        Route::get('/', 'index')->name('account');
        Route::get('/profil', 'profile')->name('account.profile');
        Route::get('/preferencje', 'settings')->name('account.preferences');
        Route::get('/firma', 'company')->name('account.company');
        Route::get('/awatar', 'avatar')->name('account.avatar');
        Route::get('/logo', 'logo')->name('account.logo');
        Route::middleware('throttle:account-write')->group(function (): void {
            Route::post('/profil', 'saveProfile')->name('account.profile.save');
            Route::post('/preferencje', 'saveSettings')->name('account.preferences.save');
            Route::post('/firma', 'saveCompany')->name('account.company.save');
            Route::post('/awatar', 'uploadAvatar')->name('account.avatar.save');
            Route::delete('/awatar', 'deleteAvatar')->name('account.avatar.delete');
            Route::post('/logo', 'uploadLogo')->name('account.logo.save');
        });
    });
    Route::prefix('bezpieczenstwo')->group(function (): void {
        Route::get('/', [AccountSecurityController::class, 'index'])->name('security.index');
        Route::get('/potwierdz', [AccountSecurityController::class, 'confirmForm'])->name('security.confirm');
        Route::post('/potwierdz', [AccountSecurityController::class, 'confirm'])->middleware('throttle:account-factor')->name('security.confirm.submit');
        Route::post('/google/potwierdz', [GoogleController::class, 'confirm'])->middleware('throttle:account-write')->name('google.confirm');
        Route::middleware(['identity:confirmed', 'throttle:account-write'])->group(function (): void {
            Route::post('/haslo', [AccountSecurityController::class, 'password'])->name('security.password');
            Route::post('/email', [AccountSecurityController::class, 'email'])->name('security.email');
            Route::post('/sesje', [AccountSecurityController::class, 'revokeOthers'])->name('security.revoke');
            Route::post('/google', [GoogleController::class, 'link'])->name('google.link');
            Route::delete('/google', [GoogleController::class, 'disconnect'])->name('google.disconnect');
            Route::post('/2fa', [FactorController::class, 'start'])->name('factor.start');
            Route::get('/2fa', [FactorController::class, 'setup'])->name('factor.setup');
            Route::post('/2fa/aktywuj', [FactorController::class, 'enable'])->middleware('throttle:account-factor')->name('factor.enable');
            Route::delete('/2fa', [FactorController::class, 'disable'])->name('factor.disable');
            Route::post('/2fa/odzyskiwanie', [FactorController::class, 'regenerate'])->name('factor.regenerate');
            Route::post('/dane', [AccountSecurityController::class, 'export'])->name('security.export');
            Route::post('/zamkniecie', [AccountSecurityController::class, 'close'])->name('security.close');
        });
    });
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'identity:verified', 'can:portal-admin', 'identity:admin'])->group(function (): void {
    Route::get('/', [SystemController::class, 'dashboard'])->name('home');
    Route::get('/operacje', [OperationsController::class, 'index'])->name('operations');
    Route::get('/operacje/{source}/{key}', [OperationsController::class, 'show'])->where(['source' => '[a-z-]+', 'key' => '[0-9A-HJKMNP-TV-Z]{1,26}'])->name('operations.show');
    Route::post('/operacje/{source}/{key}', [OperationsController::class, 'update'])->where(['source' => '[a-z-]+', 'key' => '[0-9A-HJKMNP-TV-Z]{1,26}'])
        ->middleware(['identity:confirmed', 'throttle:account-write'])->name('operations.update');
    Route::get('/szukaj', AdminLookupController::class)->name('lookup');
    Route::post('/szukaj', AdminLookupController::class)->middleware('throttle:account-write')->name('lookup.submit');
    Route::get('/kolejka', [QueueAdminController::class, 'show'])->middleware('can:admin.queue')->name('queues');
    Route::get('/kolejka/{uuid}', [QueueAdminController::class, 'detail'])->whereUuid('uuid')->middleware('can:admin.queue')->name('queues.detail');
    Route::post('/kolejka/{uuid}/anuluj', [QueueAdminController::class, 'cancel'])->whereUuid('uuid')
        ->middleware(['can:admin.queue', 'can:admin.queue.retry', 'identity:confirmed', 'throttle:account-write'])->name('queues.cancel');
    Route::post('/kolejka/{uuid}/proba', [QueueAdminController::class, 'retryProbe'])->whereUuid('uuid')
        ->middleware(['can:admin.queue', 'can:admin.queue.retry', 'identity:confirmed', 'throttle:account-write'])->name('queues.probe');
    Route::get('/audyt', [SystemController::class, 'audit'])->middleware('can:admin.audit')->name('audit');
    Route::get('/audyt/eksport', [SystemController::class, 'auditExport'])
        ->middleware(['can:admin.audit', 'can:admin.audit.export', 'identity:confirmed', 'throttle:10,1'])->name('audit.export');
    Route::get('/ustawienia', [SystemController::class, 'settings'])->middleware('can:admin.settings')->name('settings');
    Route::get('/diagnostyka', HostingStatus::class)->middleware('can:admin.settings')->name('diagnostics');
    Route::get('/konserwacja', [InstallationController::class, 'show'])->middleware('can:admin.maintenance')->name('maintenance');
    Route::post('/konserwacja', [InstallationController::class, 'save'])
        ->middleware(['can:admin.maintenance', 'identity:confirmed', 'throttle:account-write'])->name('maintenance.save');
    Route::get('/kopie', [InstallationController::class, 'backups'])->middleware('can:admin.backups')->name('backups');
    Route::post('/kopie', [InstallationController::class, 'registerBackup'])
        ->middleware(['can:admin.backups', 'identity:confirmed', 'throttle:account-write'])->name('backups.store');
    Route::get('/wyglad', [AppearanceController::class, 'show'])->middleware('can:portal.appearance')->name('appearance');
    Route::get('/wyglad/menu', [AppearanceMenuController::class, 'show'])->middleware('can:portal.appearance')->name('menu');
    Route::post('/wyglad/menu', [AppearanceMenuController::class, 'save'])->middleware(['can:portal.appearance', 'identity:confirmed', 'throttle:account-write'])->name('menu.save');
    Route::get('/wyglad/sekcje', [HomepageController::class, 'show'])->middleware('can:portal.appearance')->name('homepage');
    Route::post('/wyglad/sekcje', [HomepageController::class, 'save'])->middleware(['can:portal.appearance', 'identity:confirmed', 'throttle:account-write'])->name('homepage.save');
    Route::post('/wyglad', [AppearanceController::class, 'save'])->middleware(['can:portal.appearance', 'identity:confirmed', 'throttle:account-write'])->name('appearance.save');
    Route::get('/wyglad/podglad/{version}', [AppearanceController::class, 'preview'])->whereNumber('version')->middleware('can:portal.appearance')->name('appearance.preview');
    Route::post('/wyglad/wersja/{version}', [AppearanceController::class, 'restore'])->whereNumber('version')
        ->middleware(['can:portal.appearance', 'identity:confirmed', 'throttle:account-write'])->name('appearance.restore');
    Route::post('/wyglad/domyslny', [AppearanceController::class, 'defaults'])
        ->middleware(['can:portal.appearance', 'identity:confirmed', 'throttle:account-write'])->name('appearance.defaults');
    Route::get('/wyglad/kolory/{version}', ThemeStyles::class)->whereNumber('version')->middleware('can:portal.appearance')->name('appearance.colors');
    Route::get('/media', [PortalMediaController::class, 'index'])->middleware('can:portal.media')->name('media.index');
    Route::post('/media', [PortalMediaController::class, 'upload'])->middleware(['can:portal.media', 'identity:confirmed', 'throttle:listing-upload'])->name('media.upload');
    Route::delete('/media/{asset}', [PortalMediaController::class, 'remove'])->whereUlid('asset')
        ->middleware(['can:portal.media', 'identity:confirmed', 'throttle:account-write'])->name('media.remove');
    Route::get('/media/{asset}/{size}', [PortalMediaController::class, 'privateFile'])->whereUlid('asset')
        ->whereIn('size', ['320', '760', '1600'])->middleware('can:portal.media')->name('media.file');
    Route::get('/wyglad/{version}/grafika/{asset}/{size}', [PortalMediaController::class, 'previewFile'])->whereNumber('version')->whereUlid('asset')
        ->whereIn('size', ['320', '760', '1600'])->middleware('can:portal.appearance')->name('media.preview');
    Route::prefix('uzytkownicy')->controller(UserAdminController::class)->name('users.')->middleware('can:users.read')->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::get('/{publicId}', 'show')->whereUlid('publicId')->name('show');
        foreach (['status', 'roles', 'permissions', 'revoke'] as $action) {
            Route::post('/{publicId}/'.$action, $action)->whereUlid('publicId')->middleware(['identity:confirmed', 'throttle:account-write'])->name($action);
        }
    });
});
