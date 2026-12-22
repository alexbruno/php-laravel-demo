<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\CreditRequests\SubmitCreditRequest;
use App\Http\Controllers\Concerns\ResolvesPerPage;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreCreditRequest;
use App\Http\Resources\CreditRequestResource;
use App\Models\CreditRequest;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CreditRequestController extends Controller
{
    use ResolvesPerPage;

    /**
     * List credit requests with optional filters.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $creditRequests = CreditRequest::query()
            ->with('customer')
            ->when(
                $request->filled('customer_id'),
                fn (Builder $query) => $query->where('customer_id', $request->integer('customer_id')),
            )
            ->when(
                $request->filled('status'),
                fn (Builder $query) => $query->where('status', $request->string('status')->toString()),
            )
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($this->perPage($request))
            ->withQueryString();

        return CreditRequestResource::collection($creditRequests);
    }

    /**
     * Submit a new credit request. Analysis runs asynchronously.
     */
    public function store(StoreCreditRequest $request, SubmitCreditRequest $submitCreditRequest): JsonResponse
    {
        $customer = Customer::query()->findOrFail($request->integer('customer_id'));

        $creditRequest = $submitCreditRequest->handle(
            $customer,
            $request->integer('amount_cents'),
            $request->integer('installments'),
        );

        return (new CreditRequestResource($creditRequest->load('customer')))
            ->response()
            ->setStatusCode(202);
    }

    /**
     * Show a single credit request.
     */
    public function show(CreditRequest $creditRequest): CreditRequestResource
    {
        return new CreditRequestResource($creditRequest->load('customer'));
    }
}
