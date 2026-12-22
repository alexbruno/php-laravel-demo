<?php

namespace App\Actions\Accounts;

use App\Enums\AccountStatus;
use App\Enums\LedgerEntryType;
use App\Exceptions\AccountNotActiveException;
use App\Exceptions\InsufficientFundsException;
use App\Models\Account;
use App\Models\LedgerEntry;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RecordWithdrawal
{
    public function handle(
        Account $account,
        int $amountCents,
        ?string $description = null,
        ?string $idempotencyKey = null,
    ): LedgerEntry {
        if ($amountCents <= 0) {
            throw new InvalidArgumentException('The withdrawal amount must be greater than zero.');
        }

        return DB::transaction(function () use ($account, $amountCents, $description, $idempotencyKey): LedgerEntry {
            $lockedAccount = Account::query()
                ->whereKey($account->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($idempotencyKey !== null) {
                $existingEntry = $lockedAccount->ledgerEntries()
                    ->where('idempotency_key', $idempotencyKey)
                    ->first();

                if ($existingEntry !== null) {
                    return $existingEntry;
                }
            }

            if ($lockedAccount->status !== AccountStatus::Active) {
                throw AccountNotActiveException::forAccount($lockedAccount);
            }

            if ($lockedAccount->availableLimitCents() < $amountCents) {
                throw InsufficientFundsException::forAccount($lockedAccount, $amountCents);
            }

            $lockedAccount->balance_cents -= $amountCents;
            $lockedAccount->save();

            return $lockedAccount->ledgerEntries()->create([
                'type' => LedgerEntryType::Withdrawal,
                'amount_cents' => -$amountCents,
                'balance_after_cents' => $lockedAccount->balance_cents,
                'description' => $description,
                'idempotency_key' => $idempotencyKey,
            ]);
        });
    }
}
