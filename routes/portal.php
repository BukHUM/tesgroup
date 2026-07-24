<?php

use App\Http\Controllers\Portal\PortalAuthController;
use App\Http\Controllers\Portal\PortalContactController;
use App\Http\Controllers\Portal\PortalContractController;
use App\Http\Controllers\Portal\PortalDashboardController;
use App\Http\Controllers\Portal\PortalHospitalController;
use App\Http\Controllers\Portal\PortalPdpaController;
use App\Http\Controllers\Portal\PortalPinController;
use App\Http\Controllers\Portal\PortalStatsController;
use App\Http\Controllers\Portal\PortalTrackingController;
use App\Http\Controllers\Portal\PortalTransactionConfirmController;
use App\Http\Controllers\Portal\PortalTransactionController;
use Illuminate\Support\Facades\Route;

Route::prefix('portal')->name('portal.')->middleware(['web'])->group(function () {
    Route::get('/login', [PortalAuthController::class, 'showLogin'])->name('login');
    Route::get('/denied', [PortalAuthController::class, 'denied'])->name('denied');
    Route::get('/pdpa/policy', [PortalPdpaController::class, 'policy'])->name('pdpa.policy');

    Route::middleware(['throttle:portal-auth'])->group(function () {
        Route::get('/auth/line/redirect', [PortalAuthController::class, 'redirectLine'])->name('auth.line.redirect');
        Route::get('/auth/line/callback', [PortalAuthController::class, 'callbackLine'])->name('auth.line.callback');
        Route::post('/auth/line/liff', [PortalAuthController::class, 'loginLiff'])->name('auth.line.liff');
        Route::post('/auth/web', [PortalAuthController::class, 'loginWeb'])->name('auth.web');
        Route::post('/auth/dev', [PortalAuthController::class, 'devLogin'])->name('auth.dev');
    });

    Route::middleware(['portal.authenticated'])->group(function () {
        Route::post('/logout', [PortalAuthController::class, 'logout'])->name('logout');
        Route::get('/pdpa/consent', [PortalPdpaController::class, 'consent'])->name('pdpa.consent');
        Route::post('/pdpa/accept', [PortalPdpaController::class, 'accept'])->name('pdpa.accept');

        Route::middleware(['portal.pdpa'])->group(function () {
            Route::get('/hospitals/select', [PortalHospitalController::class, 'select'])->name('hospitals.select');
            Route::post('/hospitals/{hospital}/select', [PortalHospitalController::class, 'choose'])->name('hospitals.choose');

            Route::middleware(['portal.hospital', 'throttle:portal', 'portal.access.log'])->group(function () {
                Route::get('/', [PortalDashboardController::class, 'index'])->name('dashboard');
                Route::get('/transactions', [PortalTransactionController::class, 'index'])->name('transactions.index');
                Route::get('/transactions/{transaction}', [PortalTransactionController::class, 'show'])
                    ->whereNumber('transaction')
                    ->name('transactions.show');
                Route::post('/transactions/{transaction}/confirm', [PortalTransactionConfirmController::class, 'confirm'])
                    ->whereNumber('transaction')
                    ->name('transactions.confirm');
                Route::get('/transactions/{transaction}/receipt', [PortalTransactionConfirmController::class, 'receipt'])
                    ->whereNumber('transaction')
                    ->name('transactions.receipt');
                Route::get('/transactions/{transaction}/receipt/image', [PortalTransactionConfirmController::class, 'receiptImage'])
                    ->whereNumber('transaction')
                    ->name('transactions.receipt.image');
                Route::get('/transactions/{transaction}/receipt/download', [PortalTransactionConfirmController::class, 'receiptDownload'])
                    ->whereNumber('transaction')
                    ->name('transactions.receipt.download');
                Route::get('/stats', [PortalStatsController::class, 'index'])->name('stats');
                Route::get('/stats/export', [PortalStatsController::class, 'export'])->name('stats.export');
                Route::get('/tracking', [PortalTrackingController::class, 'index'])->name('tracking.index');
                Route::get('/tracking/data', [PortalTrackingController::class, 'data'])->name('tracking.data');
                Route::get('/contract', [PortalContractController::class, 'show'])->name('contract.show');
                Route::get('/contract/download', [PortalContractController::class, 'download'])->name('contract.download');
                Route::get('/contact', [PortalContactController::class, 'show'])->name('contact');
                Route::post('/contact', [PortalContactController::class, 'store'])->name('contact.store');
                Route::get('/pin', [PortalPinController::class, 'edit'])->name('pin.edit');
                Route::post('/pin', [PortalPinController::class, 'update'])
                    ->middleware('throttle:6,1')
                    ->name('pin.update');
            });
        });
    });
});
