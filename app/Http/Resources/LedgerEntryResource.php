<?php

namespace App\Http\Resources;

use App\Models\LedgerEntry;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin LedgerEntry
 */
class LedgerEntryResource extends JsonResource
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
            'account_id' => $this->account_id,
            'type' => $this->type->value,
            'type_label' => $this->type->label(),
            'direction' => $this->isCredit() ? 'credit' : 'debit',
            'amount_cents' => $this->amount_cents,
            'amount' => Money::toDecimal($this->amount_cents),
            'balance_after_cents' => $this->balance_after_cents,
            'balance_after' => Money::toDecimal($this->balance_after_cents),
            'description' => $this->description,
            'reference' => $this->reference,
            'account' => new AccountResource($this->whenLoaded('account')),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
