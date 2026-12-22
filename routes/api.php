<?php

use App\Http\Controllers\Api\V1\AccountController;
use App\Http\Controllers\Api\V1\AccountStatementController;
use App\Http\Controllers\Api\V1\AuthTokenController;
use App\Http\Controllers\Api\V1\CreditRequestController;
use App\Http\Controllers\Api\V1\CreditRequestDecisionController;
use App\Http\Controllers\Api\V1\CustomerController;
use App\Http\Controllers\Api\V1\DepositController;
use App\Http\Controllers\Api\V1\MeController;
use App\Http\Controllers\Api\V1\TransferController;
use App\Http\Controllers\Api\V1\WithdrawalController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::post('auth/tokens', [AuthTokenController::class, 'store'])
        ->middleware('throttle:5,1')
        ->name('api.v1.auth.tokens.store');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::delete('auth/tokens/current', [AuthTokenController::class, 'destroy'])
            ->name('api.v1.auth.tokens.destroy');

        Route::get('me', MeController::class)->name('api.v1.me');

        Route::apiResource('customers', CustomerController::class)
            ->only(['index', 'store', 'show'])
            ->names([
                'index' => 'api.v1.customers.index',
                'store' => 'api.v1.customers.store',
                'show' => 'api.v1.customers.show',
            ]);

        Route::apiResource('accounts', AccountController::class)
            ->only(['index', 'store', 'show'])
            ->names([
                'index' => 'api.v1.accounts.index',
                'store' => 'api.v1.accounts.store',
                'show' => 'api.v1.accounts.show',
            ]);

        Route::get('accounts/{account}/statement', [AccountStatementController::class, 'index'])
            ->name('api.v1.accounts.statement');

        Route::post('accounts/{account}/deposits', [DepositController::class, 'store'])
            ->name('api.v1.accounts.deposits.store');

        Route::post('accounts/{account}/withdrawals', [WithdrawalController::class, 'store'])
            ->name('api.v1.accounts.withdrawals.store');

        Route::post('transfers', [TransferController::class, 'store'])
            ->name('api.v1.transfers.store');

        Route::apiResource('credit-requests', CreditRequestController::class)
            ->only(['index', 'store', 'show'])
            ->parameters(['credit-requests' => 'creditRequest'])
            ->names([
                'index' => 'api.v1.credit-requests.index',
                'store' => 'api.v1.credit-requests.store',
                'show' => 'api.v1.credit-requests.show',
            ]);

        Route::post('credit-requests/{creditRequest}/decision', [CreditRequestDecisionController::class, 'store'])
            ->name('api.v1.credit-requests.decision.store');
    });
});
