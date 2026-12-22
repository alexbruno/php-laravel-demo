<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\CreditRequests\DecideCreditRequest;
use App\Enums\CreditRequestStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\DecideCreditRequestRequest;
use App\Http\Resources\CreditRequestResource;
use App\Models\CreditRequest;
use Illuminate\Support\Facades\Gate;

class CreditRequestDecisionController extends Controller
{
    /**
     * Approve or reject a pending credit request.
     */
    public function store(
        DecideCreditRequestRequest $request,
        CreditRequest $creditRequest,
        DecideCreditRequest $decideCreditRequest,
    ): CreditRequestResource {
        Gate::authorize('decide', $creditRequest);

        $status = $request->validated('decision') === 'approve'
            ? CreditRequestStatus::Approved
            : CreditRequestStatus::Rejected;

        $creditRequest = $decideCreditRequest->handle(
            $creditRequest,
            $status,
            $request->validated('reason'),
        );

        return new CreditRequestResource($creditRequest->load('customer'));
    }
}
