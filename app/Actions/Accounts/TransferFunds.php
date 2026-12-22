<?php

namespace App\Actions\Accounts;

use App\Enums\AccountStatus;
use App\Enums\LedgerEntryType;
use App\Exceptions\AccountNotActiveException;
use App\Exceptions\InsufficientFundsException;
use App\Exceptions\TransferNotAllowedException;
use App\Models\Account;
use App\Models\LedgerEntry;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class TransferFunds
{
    /**
     * @return array{reference: string, source: Account, destination: Account, entries: array<int, LedgerEntry>}
     */
    public function handle(
        Account $source,
        Account $destination,
        int $amountCents,
        ?string $description = null,
        ?string $idempotencyKey = null,
    ): array {
        if ($amountCents <= 0) {
            throw new InvalidArgumentException('The transfer amount must be greater than zero.');
        }

        if ($source->is($destination)) {
            throw TransferNotAllowedException::sameAccount();
        }

        return DB::transaction(function () use ($source, $destination, $amountCents, $description, $idempotencyKey): array {
            $accounts = Account::query()
                ->whereKey([$source->getKey(), $destination->getKey()])
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            /** @var Account $lockedSource */
            $lockedSource = $accounts->get($source->getKey());
            /** @var Account $lockedDestination */
            $lockedDestination = $accounts->get($destination->getKey());

            if ($idempotencyKey !== null) {
                $existingEntry = $lockedSource->ledgerEntries()
                    ->where('idempotency_key', $idempotencyKey)
                    ->first();

                if ($existingEntry !== null) {
                    return $this->replay($existingEntry, $lockedSource, $lockedDestination);
                }
            }

            if ($lockedSource->status !== AccountStatus::Active) {
                throw AccountNotActiveException::forAccount($lockedSource);
            }

            if ($lockedDestination->status !== AccountStatus::Active) {
                throw AccountNotActiveException::forAccount($lockedDestination);
            }

            if ($lockedSource->availableLimitCents() < $amountCents) {
                throw InsufficientFundsException::forAccount($lockedSource, $amountCents);
            }

            $reference = (string) Str::uuid();

            $lockedSource->balance_cents -= $amountCents;
            $lockedSource->save();

            $lockedDestination->balance_cents += $amountCents;
            $lockedDestination->save();

            $outEntry = $lockedSource->ledgerEntries()->create([
                'type' => LedgerEntryType::TransferOut,
                'amount_cents' => -$amountCents,
                'balance_after_cents' => $lockedSource->balance_cents,
                'description' => $description ?? 'Transfer to '.$lockedDestination->number,
                'reference' => $reference,
                'idempotency_key' => $idempotencyKey,
            ]);

            $inEntry = $lockedDestination->ledgerEntries()->create([
                'type' => LedgerEntryType::TransferIn,
                'amount_cents' => $amountCents,
                'balance_after_cents' => $lockedDestination->balance_cents,
                'description' => $description ?? 'Transfer from '.$lockedSource->number,
                'reference' => $reference,
            ]);

            return [
                'reference' => $reference,
                'source' => $lockedSource,
                'destination' => $lockedDestination,
                'entries' => [$outEntry, $inEntry],
            ];
        });
    }

    /**
     * @return array{reference: string, source: Account, destination: Account, entries: array<int, LedgerEntry>}
     */
    private function replay(LedgerEntry $existingEntry, Account $source, Account $destination): array
    {
        $entries = LedgerEntry::query()
            ->where('reference', $existingEntry->reference)
            ->orderBy('id')
            ->get()
            ->all();

        return [
            'reference' => (string) $existingEntry->reference,
            'source' => $source,
            'destination' => $destination,
            'entries' => $entries,
        ];
    }
}
