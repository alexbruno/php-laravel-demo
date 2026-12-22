<?php

namespace App\Actions\CreditRequests;

use App\Enums\CreditRequestStatus;
use App\Jobs\EvaluateCreditRequest;
use App\Models\CreditRequest;
use App\Models\Customer;

class SubmitCreditRequest
{
    public function handle(Customer $customer, int $amountCents, int $installments): CreditRequest
    {
        $creditRequest = $customer->creditRequests()->create([
            'amount_cents' => $amountCents,
            'installments' => $installments,
            'status' => CreditRequestStatus::Pending,
        ]);

        EvaluateCreditRequest::dispatch($creditRequest);

        return $creditRequest;
    }
}
