<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Concerns\ResolvesPerPage;
use App\Http\Controllers\Controller;
use App\Http\Resources\LedgerEntryResource;
use App\Models\Account;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;

class AccountStatementController extends Controller
{
    use ResolvesPerPage;

    /**
     * Paginated ledger statement for an account, with a period summary.
     */
    public function index(Account $account, Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
        ]);

        $from = isset($validated['from']) ? Carbon::parse($validated['from'])->startOfDay() : null;
        $to = isset($validated['to']) ? Carbon::parse($validated['to'])->endOfDay() : null;

        $query = $account->ledgerEntries()
            ->getQuery()
            ->when($from !== null, fn (Builder $query) => $query->where('created_at', '>=', $from))
            ->when($to !== null, fn (Builder $query) => $query->where('created_at', '<=', $to));

        $summary = [
            'credits_cents' => (int) (clone $query)->where('amount_cents', '>', 0)->sum('amount_cents'),
            'debits_cents' => (int) (clone $query)->where('amount_cents', '<', 0)->sum('amount_cents'),
        ];
        $summary['net_cents'] = $summary['credits_cents'] + $summary['debits_cents'];

        $entries = $query
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($this->perPage($request))
            ->withQueryString();

        return LedgerEntryResource::collection($entries)->additional([
            'summary' => $summary,
        ]);
    }
}
