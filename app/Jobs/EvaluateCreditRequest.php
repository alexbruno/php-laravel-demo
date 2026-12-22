<?php

namespace App\Jobs;

use App\Actions\CreditRequests\DecideCreditRequest;
use App\Enums\CreditRequestStatus;
use App\Models\CreditRequest;
use App\Services\CreditScoring;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class EvaluateCreditRequest implements ShouldQueue
{
    use Queueable;

    public function __construct(public CreditRequest $creditRequest) {}

    /**
     * Execute the job.
     */
    public function handle(CreditScoring $creditScoring, DecideCreditRequest $decideCreditRequest): void
    {
        $creditRequest = $this->creditRequest->fresh();

        if ($creditRequest === null || ! $creditRequest->status->isPending()) {
            return;
        }

        $decision = $creditScoring->evaluate($creditRequest);

        $decideCreditRequest->handle(
            $creditRequest,
            $decision['approved'] ? CreditRequestStatus::Approved : CreditRequestStatus::Rejected,
            $decision['reason'],
        );
    }
}
