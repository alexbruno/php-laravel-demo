<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Accounts\OpenAccount;
use App\Http\Controllers\Concerns\ResolvesPerPage;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\OpenAccountRequest;
use App\Http\Resources\AccountResource;
use App\Models\Account;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AccountController extends Controller
{
    use ResolvesPerPage;

    /**
     * List accounts with optional filters.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $accounts = Account::query()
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

        return AccountResource::collection($accounts);
    }

    /**
     * Open a new credit account for a customer.
     */
    public function store(OpenAccountRequest $request, OpenAccount $openAccount): JsonResponse
    {
        $customer = Customer::query()->findOrFail($request->integer('customer_id'));

        $account = $openAccount->handle($customer, [
            'credit_limit_cents' => $request->integer('credit_limit_cents', 0),
            'initial_deposit_cents' => $request->integer('initial_deposit_cents', 0),
            'currency' => $request->validated('currency', 'BRL'),
        ]);

        return (new AccountResource($account->load('customer')))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Show a single account.
     */
    public function show(Account $account): AccountResource
    {
        return new AccountResource($account->load('customer'));
    }
}
