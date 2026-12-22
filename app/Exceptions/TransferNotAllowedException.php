<?php

namespace App\Exceptions;

use Exception;

class TransferNotAllowedException extends Exception
{
    public static function sameAccount(): self
    {
        return new self('The source and destination accounts must be different.');
    }
}
