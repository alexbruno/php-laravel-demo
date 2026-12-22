<?php

namespace App\Services;

use App\Enums\CustomerStatus;
use App\Models\Account;
use App\Models\CreditRequest;

class CreditScoring
{
    public const int MaxInstallments = 12;

    /**
     * Evaluate a credit request using simple, deterministic policy rules.
     *
     * @return array{approved: bool, reason: string}
     */
    public function evaluate(CreditRequest $creditRequest): array
    {
        $customer = $creditRequest->customer;

        if ($customer->status !== CustomerStatus::Active) {
            return [
                'approved' => false,
                'reason' => 'Customer is blocked.',
            ];
        }

        if ($creditRequest->installments > self::MaxInstallments) {
            return [
                'approved' => false,
                'reason' => sprintf('Maximum of %d installments exceeded.', self::MaxInstallments),
            ];
        }

        $availableCents = (int) $customer->accounts()
            ->active()
            ->get()
            ->sum(fn (Account $account): int => $account->availableLimitCents());

        if ($creditRequest->amount_cents > $availableCents) {
            return [
                'approved' => false,
                'reason' => 'Requested amount exceeds the available credit limit.',
            ];
        }

        return [
            'approved' => true,
            'reason' => 'Approved by automated analysis.',
        ];
    }
}
