<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Accounts\RecordWithdrawal;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\WithdrawalRequest;
use App\Http\Resources\AccountResource;
use App\Http\Resources\LedgerEntryResource;
use App\Models\Account;
use Illuminate\Http\JsonResponse;

class WithdrawalController extends Controller
{
    /**
     * Record a withdrawal from an account.
     */
    public function store(WithdrawalRequest $request, Account $account, RecordWithdrawal $recordWithdrawal): JsonResponse
    {
        $entry = $recordWithdrawal->handle(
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
