<?php

namespace App\Exceptions;

use App\Models\Account;
use Exception;

class AccountNotActiveException extends Exception
{
    public static function forAccount(Account $account): self
    {
        return new self(sprintf(
            'Account %s is %s and cannot be used for new transactions.',
            $account->number,
            $account->status->value,
        ));
    }
}
