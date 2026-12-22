<?php

namespace App\Exceptions;

use App\Models\CreditRequest;
use Exception;

class CreditRequestAlreadyDecidedException extends Exception
{
    public static function forRequest(CreditRequest $creditRequest): self
    {
        return new self(sprintf(
            'Credit request %d was already %s.',
            $creditRequest->getKey(),
            $creditRequest->status->value,
        ));
    }
}
