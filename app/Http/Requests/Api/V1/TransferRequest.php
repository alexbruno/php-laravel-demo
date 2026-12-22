<?php

namespace App\Http\Requests\Api\V1;

use App\Http\Requests\Concerns\MergesIdempotencyKey;
use Illuminate\Foundation\Http\FormRequest;

class TransferRequest extends FormRequest
{
    use MergesIdempotencyKey;

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'source_account_id' => ['required', 'integer', 'exists:accounts,id'],
            'destination_account_id' => ['required', 'integer', 'exists:accounts,id', 'different:source_account_id'],
            'amount_cents' => ['required', 'integer', 'min:1', 'max:10000000000'],
            'description' => ['nullable', 'string', 'max:140'],
            ...$this->idempotencyRules(),
        ];
    }
}
