<?php

namespace Database\Factories;

use App\Enums\LedgerEntryType;
use App\Models\Account;
use App\Models\LedgerEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LedgerEntry>
 */
class LedgerEntryFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $amountCents = fake()->numberBetween(1000, 50000);

        return [
            'account_id' => Account::factory(),
            'type' => LedgerEntryType::Deposit,
            'amount_cents' => $amountCents,
            'balance_after_cents' => $amountCents,
            'description' => fake()->sentence(3),
            'reference' => null,
            'idempotency_key' => null,
        ];
    }
}
