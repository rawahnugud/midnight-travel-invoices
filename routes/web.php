<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BankLetterController;
use App\Http\Controllers\BankSignatureController;
use App\Http\Controllers\BusinessSettingsController;
use App\Http\Controllers\ClientStatementController;
use App\Http\Controllers\CustomerBalanceController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\TeamReportController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ItineraryController;
use Illuminate\Support\Facades\Route;

Route::get('/v/{id}', \App\Http\Controllers\VerifyInvoiceController::class)
    ->whereNumber('id')->name('invoice.verify');

Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:5,1');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

Route::get('/locale/{locale}', function (string $locale) {
    if (in_array($locale, ['en', 'ar'], true)) {
        session()->put('locale', $locale);
    }
    return redirect()->back();
})->name('locale.switch');

Route::middleware('auth')->group(function () {
    Route::get('/', fn () => redirect()->route('dashboard'));
    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/invoices/customer-balance', CustomerBalanceController::class)->name('invoices.customer-balance');
    Route::match(['get', 'post'], '/invoices/combined-statement', [ClientStatementController::class, 'select'])
        ->name('invoices.select-statement');
    Route::post('/invoices/combined-statement/preview', [ClientStatementController::class, 'preview'])
        ->name('invoices.preview-statement');
    Route::get('/invoices/{invoice}/statement', ClientStatementController::class)
        ->name('invoices.statement');
    Route::get('/invoices/{invoice}/print', [InvoiceController::class, 'print'])->name('invoices.print');
    Route::get('/invoices/{invoice}/payments/{payment}', [PaymentController::class, 'show'])
        ->scopeBindings()->name('invoices.payments.show');
    Route::middleware('role:admin,staff')->group(function () {
        Route::get('/bank-letters/{letter}/copy', [BankLetterController::class, 'copy'])->name('letters.copy');
        Route::get('/bank-letters/{letter}/print', [BankLetterController::class, 'print'])->name('letters.print');
        Route::get('/bank-letters', [BankLetterController::class, 'index'])->name('letters.index');
        Route::get('/letters/general/create', [BankLetterController::class, 'general'])->name('letters.general');
        Route::get('/bank-letters/create', [BankLetterController::class, 'create'])->name('letters.create');
        Route::post('/bank-letters', [BankLetterController::class, 'store'])->name('letters.store');
        Route::get('/bank-letters/{letter}/edit', [BankLetterController::class, 'edit'])->name('letters.edit');
        Route::delete('/bank-letters/{letter}', [BankLetterController::class, 'destroy'])->name('letters.destroy');
        Route::post('/bank-letters/{letter}/restore', [BankLetterController::class, 'restore'])->withTrashed()->name('letters.restore');
        Route::put('/bank-letters/{letter}', [BankLetterController::class, 'update'])->name('letters.update');

        Route::get('/departures', [ItineraryController::class, 'departures'])->name('departures.index');
        Route::post('/departures/{id}', [ItineraryController::class, 'followUp'])->whereNumber('id')->name('departures.check');
        Route::get('/itineraries', fn () => view('itinerary', [
            'pageTitle' => app()->getLocale() === 'ar' ? 'برامج السفر' : 'Itineraries',
        ]))->name('itineraries.index');
        Route::post('/itineraries', [ItineraryController::class, 'store'])->name('itineraries.store');
        Route::post('/itineraries/history/change', [ItineraryController::class, 'changeHistory'])->name('itineraries.change');
        Route::post('/itineraries/history', [ItineraryController::class, 'history'])->name('itineraries.history');
        Route::get('/itineraries/{id}/invoice', [ItineraryController::class, 'invoice'])->whereNumber('id')->name('itineraries.invoice');
        Route::get('/itineraries/{id}', [ItineraryController::class, 'show'])->whereNumber('id')->name('itineraries.show');
        Route::get('/invoice-checks', \App\Http\Controllers\InvoiceCheckController::class)->name('invoices.checks');
        Route::post('/invoices/{invoice}/payments', [PaymentController::class, 'store'])
            ->name('invoices.payments.store');
        Route::resource('invoices', InvoiceController::class)->except(['index', 'show']);
    });
    Route::resource('invoices', InvoiceController::class)->only(['index', 'show']);

    Route::middleware('role:admin')->group(function () {
        Route::get('/settings', fn () => view('settings'))->name('settings');
        Route::get('/recycle-bin', [InvoiceController::class, 'recycleBin'])->name('invoices.bin');
        Route::post('/invoices/{invoice}/restore', [InvoiceController::class, 'restore'])->name('invoices.restore');
        Route::get('/settings/bank-signature', [BankSignatureController::class, 'edit'])->name('letters.signature');
        Route::post('/settings/bank-signature', [BankSignatureController::class, 'update'])->name('letters.signature.update');
        Route::delete('/settings/bank-signature', [BankSignatureController::class, 'destroy'])->name('letters.signature.remove');
        Route::post('/bank-letters/{letter}/signature', [BankSignatureController::class, 'apply'])->name('letters.signature.apply');
        Route::delete('/letters/recycle-bin', [BankLetterController::class, 'emptyBin'])->name('letters.emptyBin');
        Route::delete('/letters/recycle-bin/{letter}', [BankLetterController::class, 'purge'])->withTrashed()->name('letters.purge');
        Route::put('/letters/access/{member}', [BankLetterController::class, 'access'])->name('letters.access');
        Route::post('/invoices/{invoice}/payments/{payment}/reverse', [PaymentController::class, 'reverse'])
            ->scopeBindings()->name('invoices.payments.reverse');
        Route::post('/invoices/{invoice}/cancel', [InvoiceController::class, 'cancel'])->name('invoices.cancel');
        Route::get('/reports/team', TeamReportController::class)->name('reports.team');
        Route::resource('users', UserController::class)->except(['show', 'create', 'edit'])->names('users');
        Route::get('/settings/business', [BusinessSettingsController::class, 'edit'])->name('settings.business.edit');
        Route::put('/settings/business/branches/{branch}', [BusinessSettingsController::class, 'updateBranch'])
            ->whereIn('branch', ['AE', 'GB'])->name('settings.branch.update');
        Route::put('/settings/business', [BusinessSettingsController::class, 'update'])->name('settings.business.update');
        Route::get('/settings/design', [BusinessSettingsController::class, 'editDesign'])->name('settings.design.edit');
        Route::put('/settings/design', [BusinessSettingsController::class, 'updateDesign'])->name('settings.design.update');
    });
});

Route::fallback(fn () => response()->view('404', [], 404)->header('Content-Type', 'text/html'));
