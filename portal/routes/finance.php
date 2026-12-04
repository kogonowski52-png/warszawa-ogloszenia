<?php

use App\Modules\Finance\FinanceAdminController;
use App\Modules\Finance\PaymentWebhook;
use App\Modules\Finance\ShopController;
use App\Modules\Identity\ProtectAccountSession;
use App\Modules\Security\DocumentSession;
use App\Modules\Security\VerifyFormOrigin;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

Route::get('/sklep', [ShopController::class, 'shop'])->name('finance.shop');
Route::middleware(['auth', 'identity:verified'])->controller(ShopController::class)->name('finance.')->group(function (): void {
    Route::get('/konto/koszyk', 'cart')->name('cart');
    Route::get('/konto/zakup', 'checkout')->name('checkout');
    Route::get('/konto/zakupy', 'orders')->name('orders');
    Route::get('/konto/zakupy/{order}', 'order')->whereUlid('order')->name('order');
    Route::get('/konto/zakupy/{order}/dokument/{document}/{format}', 'document')->whereUlid(['order', 'document'])
        ->whereIn('format', ['pdf', 'xml', 'upo'])->name('document');
    Route::get('/konto/biznes/{company}/rozliczenia', 'company')->whereUlid('company')->name('company');
    Route::get('/konto/biznes/{company}/rozliczenia.csv', 'companyCsv')->whereUlid('company')->middleware('throttle:10,1')->name('company.csv');
    Route::middleware('throttle:account-write')->group(function (): void {
        Route::post('/konto/koszyk/dodaj', 'add')->block()->name('cart.add');
        Route::post('/konto/koszyk/pozycja', 'update')->block()->name('cart.update');
        Route::post('/konto/koszyk/kupon', 'coupon')->block()->name('cart.coupon');
        Route::post('/konto/zakup', 'place')->block()->name('place');
        Route::delete('/konto/dane-rozliczeniowe', 'forgetBuyer')->name('buyer.forget');
        Route::get('/konto/zakupy/{order}/platnosc', 'pay')->whereUlid('order')->name('pay');
        Route::post('/konto/zakupy/{order}/proforma', 'proforma')->whereUlid('order')->name('proforma');
        Route::post('/konto/zakupy/{order}/reklamacja', 'claim')->whereUlid('order')->name('claim');
        Route::post('/konto/zakupy/{order}/zwrot', 'refund')->whereUlid('order')->name('refund');
        if (app()->environment('testing')) {
            Route::get('/konto/zakupy/{order}/test', 'testForm')->whereUlid('order')->name('test.form');
            Route::post('/konto/zakupy/{order}/test', 'testConfirm')->whereUlid('order')->name('test.confirm');
        }
    });
});

$callbacks = [
    ['przelewy24', 'p24', 'payment', 'p24'],
    ['przelewy24/zwrot', 'p24', 'refund', 'p24.refund'],
    ['payu', 'payu', 'payment', 'payu'],
];
if (app()->environment('testing')) {
    $callbacks[] = ['test', 'test', 'payment', 'test'];
}
foreach ($callbacks as [$path, $operator, $kind, $name]) {
    Route::post('/platnosci/powiadomienia/'.$path, PaymentWebhook::class)
        ->defaults('operator', $operator)->defaults('kind', $kind)->name('finance.webhook.'.$name)
        ->withoutMiddleware([VerifyFormOrigin::class, DocumentSession::class, ProtectAccountSession::class, ShareErrorsFromSession::class])
        ->middleware('throttle:120,1');
}

Route::prefix('admin/finanse')->name('admin.finance.')->middleware(['auth', 'identity:verified', 'can:portal-admin', 'identity:admin'])
    ->controller(FinanceAdminController::class)->group(function (): void {
        Route::get('/', 'dashboard')->middleware('can:finance.orders')->name('dashboard');
        Route::get('/zamowienie/{order}', 'order')->whereUlid('order')->middleware('can:finance.orders')->name('order');
        Route::get('/dokument/{document}/{format}', 'document')->whereUlid('document')->whereIn('format', ['pdf', 'xml', 'upo'])
            ->middleware(['can:finance.documents', 'identity:confirmed'])->name('document');
        Route::get('/eksport/{section}', 'csv')->whereIn('section', ['orders', 'payments', 'refunds', 'documents', 'issues', 'settlements'])
            ->middleware(['can:finance.export', 'identity:confirmed', 'throttle:10,1'])->name('csv');
        Route::get('/{section}', 'section')->whereIn('section', FinanceAdminController::SECTIONS)->name('section');
        Route::post('/operacja/{action}', 'mutate')->whereIn('action', array_keys(FinanceAdminController::ACTIONS))
            ->middleware(['identity:confirmed', 'throttle:account-write'])->name('mutate');
    });
