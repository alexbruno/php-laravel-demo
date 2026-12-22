<?php

namespace App\Http\Controllers;

use App\Actions\Accounts\RecordDeposit;
use App\Actions\Accounts\RecordWithdrawal;
use App\Exceptions\AccountNotActiveException;
use App\Exceptions\InsufficientFundsException;
use App\Http\Requests\Api\V1\DepositRequest;
use App\Http\Requests\Api\V1\WithdrawalRequest;
use App\Http\Resources\AccountResource;
use App\Http\Resources\LedgerEntryResource;
use App\Models\Account;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AccountController extends Controller
{
    /**
     * List accounts with an optional customer search.
     */
    public function index(Request $request): Response
    {
        $search = $request->string('q')->toString();

        $accounts = Account::query()
            ->with('customer')
            ->when($search !== '', fn (Builder $query) => $query->whereHas(
                'customer',
                fn (Builder $query) => $query->search($search),
            ))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString();

        return Inertia::render('accounts/index', [
            'accounts' => AccountResource::collection($accounts)->response()->getData(true),
            'filters' => ['q' => $search],
        ]);
    }

    /**
     * Show an account with its statement.
     */
    public function show(Account $account): Response
    {
        $account->load('customer');

        $entries = $account->ledgerEntries()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('accounts/show', [
            'account' => (new AccountResource($account))->resolve(),
            'entries' => LedgerEntryResource::collection($entries)->response()->getData(true),
        ]);
    }

    /**
     * Record a deposit from the dashboard.
     */
    public function deposit(DepositRequest $request, Account $account, RecordDeposit $recordDeposit): RedirectResponse
    {
        try {
            $recordDeposit->handle(
                $account,
                $request->integer('amount_cents'),
                $request->validated('description'),
            );
        } catch (AccountNotActiveException $exception) {
            return back()->withErrors(['amount_cents' => $exception->getMessage()]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Deposit recorded.']);

        return to_route('accounts.show', $account);
    }

    /**
     * Record a withdrawal from the dashboard.
     */
    public function withdraw(WithdrawalRequest $request, Account $account, RecordWithdrawal $recordWithdrawal): RedirectResponse
    {
        try {
            $recordWithdrawal->handle(
                $account,
                $request->integer('amount_cents'),
                $request->validated('description'),
            );
        } catch (AccountNotActiveException|InsufficientFundsException $exception) {
            return back()->withErrors(['amount_cents' => $exception->getMessage()]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Withdrawal recorded.']);

        return to_route('accounts.show', $account);
    }
}
