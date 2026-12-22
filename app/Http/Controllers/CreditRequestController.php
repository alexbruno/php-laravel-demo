<?php

namespace App\Http\Controllers;

use App\Actions\CreditRequests\DecideCreditRequest;
use App\Actions\CreditRequests\SubmitCreditRequest;
use App\Enums\CreditRequestStatus;
use App\Exceptions\CreditRequestAlreadyDecidedException;
use App\Http\Requests\Api\V1\DecideCreditRequestRequest;
use App\Http\Requests\Api\V1\StoreCreditRequest;
use App\Http\Resources\CreditRequestResource;
use App\Models\CreditRequest;
use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class CreditRequestController extends Controller
{
    /**
     * List credit requests and the form data to create new ones.
     */
    public function index(Request $request): Response
    {
        $creditRequests = CreditRequest::query()
            ->with('customer')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        $customers = Customer::query()
            ->active()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Customer $customer): array => [
                'id' => $customer->id,
                'name' => $customer->name,
            ])
            ->all();

        return Inertia::render('credit-requests/index', [
            'creditRequests' => CreditRequestResource::collection($creditRequests)->response()->getData(true),
            'customers' => $customers,
            'canDecide' => $request->user()->isAdmin(),
        ]);
    }

    /**
     * Submit a new credit request for analysis.
     */
    public function store(StoreCreditRequest $request, SubmitCreditRequest $submitCreditRequest): RedirectResponse
    {
        $customer = Customer::query()->findOrFail($request->integer('customer_id'));

        $submitCreditRequest->handle(
            $customer,
            $request->integer('amount_cents'),
            $request->integer('installments'),
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Credit request submitted and queued for analysis.',
        ]);

        return to_route('credit-requests.index');
    }

    /**
     * Approve or reject a pending credit request.
     */
    public function decide(
        DecideCreditRequestRequest $request,
        CreditRequest $creditRequest,
        DecideCreditRequest $decideCreditRequest,
    ): RedirectResponse {
        Gate::authorize('decide', $creditRequest);

        $status = $request->validated('decision') === 'approve'
            ? CreditRequestStatus::Approved
            : CreditRequestStatus::Rejected;

        try {
            $decideCreditRequest->handle($creditRequest, $status, $request->validated('reason'));
        } catch (CreditRequestAlreadyDecidedException $exception) {
            return back()->withErrors(['decision' => $exception->getMessage()]);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $status === CreditRequestStatus::Approved
                ? 'Credit request approved.'
                : 'Credit request rejected.',
        ]);

        return to_route('credit-requests.index');
    }
}
