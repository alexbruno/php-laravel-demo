<?php

namespace App\Http\Resources;

use App\Models\CreditRequest;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin CreditRequest
 */
class CreditRequestResource extends JsonResource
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
            'amount_cents' => $this->amount_cents,
            'amount' => Money::toDecimal($this->amount_cents),
            'installments' => $this->installments,
            'status' => $this->status->value,
            'reason' => $this->reason,
            'decided_at' => $this->decided_at?->toIso8601String(),
            'customer' => new CustomerResource($this->whenLoaded('customer')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
