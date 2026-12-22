<?php

namespace Database\Factories;

use App\Enums\AccountStatus;
use App\Models\Account;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Account>
 */
class AccountFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'number' => 'AC-'.Str::upper(Str::random(10)),
            'currency' => 'BRL',
            'balance_cents' => 0,
            'credit_limit_cents' => 0,
            'status' => AccountStatus::Active,
        ];
    }

    /**
     * Indicate that the account is frozen.
     */
    public function frozen(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => AccountStatus::Frozen,
        ]);
    }

    /**
     * Indicate that the account has a credit limit.
     */
    public function withCreditLimit(int $cents): static
    {
        return $this->state(fn (array $attributes) => [
            'credit_limit_cents' => $cents,
        ]);
    }

    /**
     * Indicate that the account has a balance.
     */
    public function withBalance(int $cents): static
    {
        return $this->state(fn (array $attributes) => [
            'balance_cents' => $cents,
        ]);
    }
}
