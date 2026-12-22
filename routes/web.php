<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\CreditRequestController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'welcome')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('accounts', [AccountController::class, 'index'])->name('accounts.index');
    Route::get('accounts/{account}', [AccountController::class, 'show'])->name('accounts.show');
    Route::post('accounts/{account}/deposits', [AccountController::class, 'deposit'])->name('accounts.deposits.store');
    Route::post('accounts/{account}/withdrawals', [AccountController::class, 'withdraw'])->name('accounts.withdrawals.store');

    Route::get('credit-requests', [CreditRequestController::class, 'index'])->name('credit-requests.index');
    Route::post('credit-requests', [CreditRequestController::class, 'store'])->name('credit-requests.store');
    Route::post('credit-requests/{creditRequest}/decision', [CreditRequestController::class, 'decide'])
        ->name('credit-requests.decide');
});

require __DIR__.'/settings.php';
