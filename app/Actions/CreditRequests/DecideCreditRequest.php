<?php

namespace App\Actions\CreditRequests;

use App\Enums\CreditRequestStatus;
use App\Exceptions\CreditRequestAlreadyDecidedException;
use App\Models\CreditRequest;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class DecideCreditRequest
{
    public function handle(CreditRequest $creditRequest, CreditRequestStatus $status, ?string $reason = null): CreditRequest
    {
        if (! in_array($status, [CreditRequestStatus::Approved, CreditRequestStatus::Rejected], true)) {
            throw new InvalidArgumentException('A credit request can only be approved or rejected.');
        }

        return DB::transaction(function () use ($creditRequest, $status, $reason): CreditRequest {
            $lockedRequest = CreditRequest::query()
                ->whereKey($creditRequest->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedRequest->status->isPending()) {
                throw CreditRequestAlreadyDecidedException::forRequest($lockedRequest);
            }

            if ($status === CreditRequestStatus::Approved) {
                $account = $lockedRequest->customer->accounts()
                    ->active()
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->first();

                if ($account !== null) {
                    $account->credit_limit_cents += $lockedRequest->amount_cents;
                    $account->save();
                }
            }

            $lockedRequest->forceFill([
                'status' => $status,
                'reason' => $reason,
                'decided_at' => now(),
            ])->save();

            return $lockedRequest;
        });
    }
}
