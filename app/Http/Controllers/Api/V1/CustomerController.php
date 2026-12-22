<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\CustomerStatus;
use App\Http\Controllers\Concerns\ResolvesPerPage;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreCustomerRequest;
use App\Http\Resources\CustomerResource;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CustomerController extends Controller
{
    use ResolvesPerPage;

    /**
     * List customers with optional search.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $customers = Customer::query()
            ->withCount('accounts')
            ->search($request->string('q')->toString())
            ->orderBy('name')
            ->orderBy('id')
            ->paginate($this->perPage($request))
            ->withQueryString();

        return CustomerResource::collection($customers);
    }

    /**
     * Register a new customer.
     */
    public function store(StoreCustomerRequest $request): JsonResponse
    {
        $customer = Customer::create([
            ...$request->validated(),
            'status' => CustomerStatus::Active,
        ]);

        return (new CustomerResource($customer->refresh()))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Show a customer and its accounts.
     */
    public function show(Customer $customer): CustomerResource
    {
        return new CustomerResource($customer->load('accounts'));
    }
}
