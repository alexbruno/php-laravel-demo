<?php

namespace App\Http\Resources;

use App\Models\Account;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Account
 */
class AccountResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'number' => $this->number,
            'currency' => $this->currency,
            'balance_cents' => $this->balance_cents,
            'balance' => Money::toDecimal($this->balance_cents),
            'credit_limit_cents' => $this->credit_limit_cents,
            'credit_limit' => Money::toDecimal($this->credit_limit_cents),
            'available_limit_cents' => $this->availableLimitCents(),
            'available_limit' => Money::toDecimal($this->availableLimitCents()),
            'status' => $this->status->value,
            'customer' => new CustomerResource($this->whenLoaded('customer')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
