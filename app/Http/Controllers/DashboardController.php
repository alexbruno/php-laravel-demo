<?php

namespace App\Http\Controllers;

use App\Http\Resources\AccountResource;
use App\Http\Resources\CreditRequestResource;
use App\Http\Resources\LedgerEntryResource;
use App\Models\Account;
use App\Models\CreditRequest;
use App\Models\Customer;
use App\Models\LedgerEntry;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Show the operations dashboard.
     */
    public function __invoke(): Response
    {
        $accounts = Account::query()
            ->with('customer')
            ->orderByDesc('balance_cents')
            ->orderBy('id')
            ->limit(5)
            ->get();

        $recentEntries = LedgerEntry::query()
            ->with('account.customer')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(8)
            ->get();

        $creditRequests = CreditRequest::query()
            ->with('customer')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return Inertia::render('dashboard', [
            'metrics' => [
                'total_balance_cents' => (int) Account::query()->sum('balance_cents'),
                'total_credit_limit_cents' => (int) Account::query()->sum('credit_limit_cents'),
                'accounts_count' => Account::query()->count(),
                'customers_count' => Customer::query()->count(),
                'pending_credit_requests' => CreditRequest::query()->pending()->count(),
            ],
            'accounts' => AccountResource::collection($accounts)->resolve(),
            'recentEntries' => LedgerEntryResource::collection($recentEntries)->resolve(),
            'creditRequests' => CreditRequestResource::collection($creditRequests)->resolve(),
        ]);
    }
}
