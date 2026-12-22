<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Accounts\TransferFunds;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\TransferRequest;
use App\Http\Resources\AccountResource;
use App\Http\Resources\LedgerEntryResource;
use App\Models\Account;
use App\Models\LedgerEntry;
use Illuminate\Http\JsonResponse;

class TransferController extends Controller
{
    /**
     * Transfer funds between two accounts atomically.
     */
    public function store(TransferRequest $request, TransferFunds $transferFunds): JsonResponse
    {
        $source = Account::query()->findOrFail($request->integer('source_account_id'));
        $destination = Account::query()->findOrFail($request->integer('destination_account_id'));

        $result = $transferFunds->handle(
            $source,
            $destination,
            $request->integer('amount_cents'),
            $request->validated('description'),
            $request->validated('idempotency_key'),
        );

        $isReplay = collect($result['entries'])
            ->every(fn (LedgerEntry $entry): bool => ! $entry->wasRecentlyCreated);

        return response()->json([
            'reference' => $result['reference'],
            'data' => LedgerEntryResource::collection($result['entries']),
            'source' => new AccountResource($result['source']),
            'destination' => new AccountResource($result['destination']),
        ], $isReplay ? 200 : 201);
    }
}
