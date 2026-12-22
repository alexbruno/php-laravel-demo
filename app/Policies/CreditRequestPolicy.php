<?php

namespace App\Policies;

use App\Models\CreditRequest;
use App\Models\User;

class CreditRequestPolicy
{
    /**
     * Determine whether the user can decide on the credit request.
     */
    public function decide(User $user, CreditRequest $creditRequest): bool
    {
        return $user->isAdmin() && $creditRequest->status->isPending();
    }
}
