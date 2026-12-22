<?php

namespace App\Models;

use App\Enums\CreditRequestStatus;
use Database\Factories\CreditRequestFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $customer_id
 * @property int $amount_cents
 * @property int $installments
 * @property CreditRequestStatus $status
 * @property string|null $reason
 * @property Carbon|null $decided_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['customer_id', 'amount_cents', 'installments', 'status', 'reason', 'decided_at'])]
class CreditRequest extends Model
{
    /** @use HasFactory<CreditRequestFactory> */
    use HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'installments' => 'integer',
            'status' => CreditRequestStatus::class,
            'decided_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * @param  Builder<CreditRequest>  $query
     * @return Builder<CreditRequest>
     */
    #[Scope]
    protected function pending(Builder $query): Builder
    {
        return $query->where('status', CreditRequestStatus::Pending->value);
    }
}
