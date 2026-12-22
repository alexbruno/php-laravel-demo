<?php

namespace App\Actions\Accounts;

use App\Enums\AccountStatus;
use App\Models\Account;
use App\Models\Customer;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OpenAccount
{
    public function __construct(private RecordDeposit $recordDeposit) {}

    /**
     * @param  array{credit_limit_cents?: int, initial_deposit_cents?: int, currency?: string}  $attributes
     */
    public function handle(Customer $customer, array $attributes = []): Account
    {
        return DB::transaction(function () use ($customer, $attributes): Account {
            $account = $customer->accounts()->create([
                'number' => $this->generateNumber(),
                'currency' => $attributes['currency'] ?? 'BRL',
                'balance_cents' => 0,
                'credit_limit_cents' => $attributes['credit_limit_cents'] ?? 0,
                'status' => AccountStatus::Active,
            ]);

            $initialDepositCents = $attributes['initial_deposit_cents'] ?? 0;

            if ($initialDepositCents > 0) {
                $this->recordDeposit->handle($account, $initialDepositCents, 'Initial deposit');
            }

            return $account->refresh();
        });
    }

    private function generateNumber(): string
    {
        do {
            $number = 'AC-'.Str::upper(Str::random(10));
        } while (Account::query()->where('number', $number)->exists());

        return $number;
    }
}
