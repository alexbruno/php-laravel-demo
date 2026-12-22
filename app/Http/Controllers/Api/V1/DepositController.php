<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Accounts\RecordDeposit;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\DepositRequest;
use App\Http\Resources\AccountResource;
use App\Http\Resources\LedgerEntryResource;
use App\Models\Account;
use Illuminate\Http\JsonResponse;

class DepositController extends Controller
{
    /**
     * Record a deposit into an account.
     */
    public function store(DepositRequest $request, Account $account, RecordDeposit $recordDeposit): JsonResponse
    {
        $entry = $recordDeposit->handle(
            $account,
            $request->integer('amount_cents'),
            $request->validated('description'),
            $request->validated('idempotency_key'),
        );

        return response()->json([
            'data' => new LedgerEntryResource($entry),
            'account' => new AccountResource($account->refresh()),
        ], $entry->wasRecentlyCreated ? 201 : 200);
    }
}
