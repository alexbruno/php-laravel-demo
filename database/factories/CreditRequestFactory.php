<?php

namespace Database\Factories;

use App\Enums\CreditRequestStatus;
use App\Models\CreditRequest;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CreditRequest>
 */
class CreditRequestFactory extends Factory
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
            'amount_cents' => fake()->numberBetween(10000, 500000),
            'installments' => fake()->numberBetween(1, 12),
            'status' => CreditRequestStatus::Pending,
            'reason' => null,
            'decided_at' => null,
        ];
    }

    /**
     * Indicate that the request was approved.
     */
    public function approved(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => CreditRequestStatus::Approved,
            'reason' => 'Approved by automated analysis.',
            'decided_at' => now(),
        ]);
    }

    /**
     * Indicate that the request was rejected.
     */
    public function rejected(string $reason = 'Requested amount exceeds the available credit limit.'): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => CreditRequestStatus::Rejected,
            'reason' => $reason,
            'decided_at' => now(),
        ]);
    }
}
