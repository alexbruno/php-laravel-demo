<?php

namespace App\Exceptions;

use App\Models\Account;
use App\Support\Money;
use Exception;

class InsufficientFundsException extends Exception
{
    public static function forAccount(Account $account, int $requestedCents): self
    {
        return new self(sprintf(
            'Insufficient funds: requested %s, but only %s is available.',
            Money::toDecimal($requestedCents),
            Money::toDecimal($account->availableLimitCents()),
        ));
    }
}
